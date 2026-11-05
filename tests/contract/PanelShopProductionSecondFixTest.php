<?php
declare(strict_types=1);
// Actual controller/CSRF/service/repository; loopback server and ApiClient spy only.
$root=dirname(__DIR__,2);
if (PHP_SAPI==='cli-server') {
    if (getenv('T08_SECOND_FIX_TEST')!=='1' || !in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)) {http_response_code(404);exit;}
    require $root.'/public/vendor/autoload.php';
    foreach (['core/ApiClient.php','core/Controller.php','core/GlobalRegistry.php','core/FranchiseCsrf.php','repositories/Production/ProductionRepository.php','services/Production/ProductionService.php','controllers/Production/ProductionController.php'] as $file) require $root.'/'.$file;
    if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)==='/csrf') {
        header('Content-Type: application/json');echo json_encode(['csrf'=>App\User\Core\FranchiseCsrf::token()]);return;
    }
    GlobalRegistry::set('user',new class {public function getIdShop():int{return 7;}public function getId():int{return 2;}});
    $api=new class extends App\User\Core\ApiClient {
        public function __construct() {}
        public function post($endpoint,$data,?int $timeoutMs=null) {
            $common=['shop_id'=>7,'date'=>'2026-10-05','day_revision'=>7,'replayed'=>false,'forwarded_hash'=>hash('sha256',json_encode($data,JSON_THROW_ON_ERROR)),'forwarded_exceptions'=>count($data['execution_exceptions']??[])];
            return ['success'=>true,'data'=>$common+(str_ends_with($endpoint,'/waste') ? ['id_document'=>'9007199254740993','lines'=>[]] : ['id_closing'=>'9007199254740993','closing_revision'=>1,'lines'=>[]])];
        }
        public function put($endpoint,$data) {require __DIR__.'/PanelShopProductionWorkspaceFixture.php';return ['success'=>true,'data'=>shopProductionWorkspaceFixture()['settings']];}
    };
    $controller=new App\User\Controllers\Production\ProductionController(new App\User\Services\Production\ProductionService(new App\User\Repositories\Production\ProductionRepository($api)));
    match (parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)) {
        '/closing'=>$controller->closeDay(),'/correction'=>$controller->correctClosing('9007199254740993'),'/waste'=>$controller->waste(),'/settings'=>$controller->saveSettings(),default=>http_response_code(404),
    };exit;
}
if (PHP_SAPI!=='cli') exit(1);
require $root.'/public/vendor/autoload.php';
foreach (['core/ApiClient.php','repositories/Production/ProductionRepository.php'] as $file) require $root.'/'.$file;
require __DIR__.'/PanelShopProductionWorkspaceFixture.php';
use App\User\Core\ApiClient;
use App\User\Repositories\Production\ProductionRepository;
$checks=0;
$check=static function(bool $ok,string $message)use(&$checks):void {$checks++;if(!$ok)throw new RuntimeException($message);};
$api=new class extends ApiClient {public array $response=[];public function __construct() {}public function get($endpoint,$decode_json=true){return ['success'=>true,'data'=>$this->response];}};
$repo=new ProductionRepository($api);$closing=shopProductionWorkspaceFixture()['closing'];
$table=['id_count'=>'9007199254741333','counted_at'=>'2026-10-06T04:00:00Z','confirmed_at'=>'2026-10-06T04:01:00Z'];
$legacy=['id_count'=>null,'count_movement_id'=>'9007199254741999','counted_at'=>null,'confirmed_at'=>'2026-10-06T04:01:00Z','provenance'=>'configureFromPanel','time_confidence'=>'legacy_server_clock_not_physical'];
foreach ([$table,$legacy,array_replace($legacy,['provenance'=>'countFromKitchen'])] as $boundary) {
    $closing['lines'][0]['later_count_boundary']=$boundary;$api->response=$closing;
    $check($repo->readDay(7,'closing','2026-10-05')['lines'][0]['later_count_boundary']===$boundary,'Exact owned count namespace and unknown physical time preserved');
}
foreach ([$table+['count_movement_id'=>$legacy['count_movement_id']],array_replace($legacy,['id_count'=>$table['id_count']]),array_replace($legacy,['counted_at'=>$table['counted_at']]),array_replace($legacy,['count_movement_id'=>9007199254741999]),array_replace($legacy,['provenance'=>'client']),array_replace($legacy,['time_confidence'=>'physical']),array_replace($legacy,['confirmed_at'=>null])] as $bad) {
    $closing['lines'][0]['later_count_boundary']=$bad;$api->response=$closing;
    try {$repo->readDay(7,'closing','2026-10-05');throw new RuntimeException('Accepted malformed boundary');}
    catch (RuntimeException $error) {$check($error->getCode()===502,'Invalid mixed/guessed count DTO fails closed');}
}
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);if(!$socket)throw new RuntimeException('No loopback port');
$address=stream_socket_get_name($socket,false);fclose($socket);
$sessions=sys_get_temp_dir().'/t08-second-fix-'.bin2hex(random_bytes(6));mkdir($sessions,0700);
$environment=getenv();$environment['T08_SECOND_FIX_TEST']='1';$environment['T08_SECOND_FIX_SESSION_PATH']=$sessions;
$process=proc_open([PHP_BINARY,'-S',$address,__FILE__],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root,$environment);
if(!is_resource($process))throw new RuntimeException('No PHP loopback process');
try {
    stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
    $ready=false;for($i=0;$i<50;$i++){if($connection=@stream_socket_client('tcp://'.$address,$errno,$error,0.1)){fclose($connection);$ready=true;break;}usleep(20000);}
    if(!$ready)throw new RuntimeException('Loopback not ready');
    $proof=json_decode(file_get_contents('http://'.$address.'/csrf'),true,512,JSON_THROW_ON_ERROR);
    $cookie=null;foreach($http_response_header as $header)if(preg_match('/^Set-Cookie: (__Host-panel_csrf=[^;]+)/i',$header,$match))$cookie=$match[1];
    if(!is_string($cookie))throw new RuntimeException('CSRF cookie missing');
    $send=static function(string $endpoint,array $body,?int $size=null,?string $csrf=null)use($address,$proof,$cookie):array {
        $csrf ??= $proof['csrf'];
        $raw=json_encode($body,JSON_THROW_ON_ERROR);if($size!==null)$raw.=str_repeat(' ',max(0,$size-strlen($raw)));
        $context=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\nX-CSRF-Token: $csrf\r\nCookie: $cookie\r\n",'content'=>$raw,'ignore_errors'=>true,'timeout'=>15]]);
        $response=file_get_contents('http://'.$address.$endpoint,false,$context);preg_match('/ ([0-9]{3}) /',$http_response_header[0],$status);
        return ['bytes'=>strlen($raw),'status'=>(int)$status[1],'body'=>json_decode($response,true,512,JSON_THROW_ON_ERROR)];
    };
    $full=['request_id'=>'full-catalog-second-fix','date'=>'2026-10-05','expected_day_revision'=>0,'lines'=>[],'comment'=>null,'execution_exceptions'=>[],'event_resolutions'=>[]];
    for($product=1;$product<=2000;$product++) {
        $full['lines'][]=['id_product'=>$product,'expected_stock'=>'0.0000','expected_last_movement_id'=>null,'counted_quantity'=>'0.0000','keep_quantity'=>'0.0000','new_waste_quantity'=>'0.0000','reason'=>null];
        for($cycle=0;$cycle<6;$cycle++)$full['execution_exceptions'][]=['id_cycle_line'=>(string)(9007199254740993+$cycle*2000+$product),'id_product'=>$product,'reason'=>str_repeat('a',300)];
    }
    require dirname($root).'/api/vendor/autoload.php';
    foreach(['ProductionInput','ProductionSettingsValidator','ProductionClosingValidator'] as $class)require dirname($root).'/api/app/Services/Production/'.$class.'.php';
    $validated=(new App\Api\Services\Production\ProductionClosingValidator())->close($full);
    $check(count($validated['lines'])===2000 && count($validated['execution_exceptions'])===12000,'Actual pure API validator accepts full catalog without truncation');
    $reply=$send('/closing',$full);$check($reply['bytes']>2097152 && $reply['bytes']<8388608 && $reply['status']===200,'Real full catalog passes actual panel controller');
    $check($reply['body']['data']['forwarded_exceptions']===12000 && $reply['body']['data']['forwarded_hash']===hash('sha256',json_encode($full,JSON_THROW_ON_ERROR)),'All validated fields forwarded unchanged');
    $correction=['request_id'=>'correction-second-fix','reason'=>'Audited amendment','expected_day_revision'=>0,'expected_closing_revision'=>0,'lines'=>[],'event_resolutions'=>[]];
    foreach([['/closing',$full],['/correction',$correction]] as [$endpoint,$body]) {
        $reply=$send($endpoint,$body,8388608);$check($reply['status']===200 && $reply['body']['success']===true,'Exact8MiB closing boundary accepted '.$endpoint);
        $reply=$send($endpoint,$body,8388609);$check($reply['status']===413 && $reply['body']['success']===false,'Above8MiB rejected beforedecode '.$endpoint);
    }
    $waste=['request_id'=>'waste-second-fix','date'=>'2026-10-05','expected_day_revision'=>0,'lines'=>[],'comment'=>null];
    $settings=['request_id'=>'settings-second-fix','expected_revision'=>0,'config'=>['rules'=>[]]];
    foreach([['/waste',$waste],['/settings',$settings]] as [$endpoint,$body]) {
        $check($send($endpoint,$body,2097152)['status']===200,'Other operation exact2MiB unchanged '.$endpoint);
        $check($send($endpoint,$body,2097153)['status']===413,'Other operation above2MiB stillreject '.$endpoint);
    }
    $check($send('/closing',$full,null,'forged-csrf')['status']===403,'CSRF stillchecked before enlarged read');
    echo "PASS $checks second-fix boundary/DTO checks, actual loopback panel +ApiClient spy and pure validator; no DB/API\n";
} finally {
    proc_terminate($process);foreach($pipes as $pipe)fclose($pipe);proc_close($process);
    foreach(new DirectoryIterator($sessions) as $entry)if($entry->isFile())unlink($entry->getPathname());rmdir($sessions);
}
