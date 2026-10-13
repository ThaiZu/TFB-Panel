<?php
declare(strict_types=1);
// In-process real production service/repository with ApiClient spy only; no HTTP or DB.
$root=dirname(__DIR__,2);
require $root.'/public/vendor/autoload.php';
foreach(['core/ApiClient.php','repositories/Production/ProductionRepository.php','services/Production/ProductionService.php'] as $file)require $root.'/'.$file;
require __DIR__.'/PanelShopProductionWorkspaceFixture.php';
use App\User\Core\ApiClient;
use App\User\Repositories\Production\ProductionRepository;
use App\User\Services\Production\ProductionService;
$checks=0;$check=static function(bool $ok,string $message)use(&$checks):void{$checks++;if(!$ok)throw new RuntimeException($message);};
$refuse=static function(int $status,callable $action)use($check):void{try{$action();throw new RuntimeException('Accepted invalid evidence');}catch(RuntimeException $e){$check($e->getCode()===$status,'Expected safe refusal '.$status);}};
$api=new class extends ApiClient {
    public array $calls=[];public array $data=[];public function __construct(){}
    public function post($endpoint,$body,?int $timeoutMs=null){$this->calls[]=[$endpoint,$body];return ['success'=>true,'data'=>$this->data];}
    public function get($endpoint,$decode_json=true){return ['success'=>true,'data'=>$this->data];}
};
$fixture=shopProductionWorkspaceFixture();$receipt=$fixture['plans']['receipts'][0];$repo=new ProductionRepository($api);$service=new ProductionService($repo);
$inventory=['id_product'=>101,'id_product_movement'=>'9007199254743333','stock_before'=>'2.1250','stock_after'=>'2.1250','last_movement_id'=>'9007199254743333'];
$reply=['shop_id'=>7,'date'=>'2026-10-05','id_receipt'=>$receipt['id'],'id_plan'=>$receipt['id_plan'],'plan_revision'=>5,'day_revision'=>7,'receipt'=>$receipt,'inventory'=>$inventory,'warnings'=>[],
    'id_cycle_line'=>$receipt['id_cycle_line'],'quantity'=>'1.0000','received_at'=>$receipt['received_at'],'actor'=>$receipt['actor'],'replayed'=>false]+$inventory;
$base=['request_id'=>'receipt-count-explicit','reason'=>'Operator verified later physical count','expected_revision'=>4,'expected_day_revision'=>6,'expected_stock'=>'2.1250','expected_last_movement_id'=>'9007199254740996','corrected_quantity'=>'1.0000'];
$api->data=$reply;
foreach(['id_count','count_movement_id'] as $key)foreach([true,false] as $flag){
    $body=$base+['later_count_resolution'=>[$key=>'9007199254741999','count_included_change'=>$flag]];
    $service->command(7,'receipt-correction',$body,$receipt['id']);$service->command(7,'receipt-correction',$body,$receipt['id']);
    $check(array_slice($api->calls,-2)===[['/panel/shops/7/production/receipts/'.$receipt['id'].'/corrections',$body],['/panel/shops/7/production/receipts/'.$receipt['id'].'/corrections',$body]],'Exact XOR BIGINT/boolean/body/target preserved throughout retry');
}
foreach([$base,$base+['later_count_resolution'=>null]] as $body){$service->command(7,'receipt-correction',$body,$receipt['id']);$check(end($api->calls)[1]===$body,'Legacy absent/null body is not silently altered');}
foreach([[],['id_count'=>'1'],['id_count'=>1,'count_included_change'=>true],['id_count'=>'1','count_included_change'=>'true'],['id_count'=>'1','count_movement_id'=>'2','count_included_change'=>false],['count_movement_id'=>'1','count_included_change'=>true,'actor'=>9]] as $bad){
    $before=count($api->calls);$refuse(422,fn()=>$service->command(7,'receipt-correction',$base+['later_count_resolution'=>$bad],$receipt['id']));$check(count($api->calls)===$before,'Invalid evidence never forwarded');
}
$table=['id_count'=>'9007199254741999','counted_at'=>'2026-10-05T06:00:00Z','confirmed_at'=>'2026-10-05T06:01:00Z'];
$legacy=['id_count'=>null,'count_movement_id'=>'9007199254742999','counted_at'=>null,'confirmed_at'=>'2026-10-05T06:01:00Z','provenance'=>'configureFromPanel','time_confidence'=>'legacy_server_clock_not_physical'];
foreach([null,$table,$legacy] as $boundary){$api->data=$fixture['plans'];$api->data['receipts'][0]['later_count_boundary']=$boundary;$check($repo->readDay(7,'plans','2026-10-05')['receipts'][0]['later_count_boundary']===$boundary,'Read-only count evidence preserved without invented physical timestamp');}
foreach([$table+['count_movement_id'=>'1'],array_replace($legacy,['counted_at'=>$table['counted_at']]),array_replace($legacy,['count_movement_id'=>9007199254742999]),array_replace($legacy,['time_confidence'=>'physical']),array_replace($table,['confirmed_at'=>null])] as $bad){$api->data=$fixture['plans'];$api->data['receipts'][0]['later_count_boundary']=$bad;$refuse(502,fn()=>$repo->readDay(7,'plans','2026-10-05'));}
echo "PASS $checks receipt correction count checks: actual panel transport/read DTO, ApiClient spy only; no HTTP/DB\n";
