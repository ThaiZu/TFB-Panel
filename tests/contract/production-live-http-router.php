<?php
declare(strict_types=1);

// Test-only authenticated-session fixture, not a login/middleware replacement.
// Requires the coordinator's exclusive dedicated-database lease on every request.
if (PHP_SAPI!=='cli-server' || getenv('TFB_RUN_PRODUCTION_HTTP_TESTS')!=='1'
    || !in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)) {http_response_code(404);exit;}
try {
    $owner=getenv('TFB_PRODUCTION_HTTP_LEASE_OWNER');$secret=getenv('TFB_PANEL_FIXTURE_NONCE');
    $base=getenv('TFB_PANEL_FIXTURE_API');$path=getenv('TFB_PANEL_FIXTURE_SESSIONS');
    if (!is_string($owner) || !is_string($secret) || strlen($secret)<64
        || !is_string($base) || !preg_match('~^http://127\.0\.0\.1:[0-9]+/api/v1$~D',$base)
        || !is_string($path) || !is_dir($path) || !str_starts_with($path,sys_get_temp_dir().'/production-panel-fixture-')) throw new RuntimeException('Invalid fixture guard');
    $transport=getenv('TFB_PRODUCTION_HTTP_TEST_PASS');
    if (!is_string($transport) || !str_starts_with($transport,'v1:') || ($password=base64_decode(substr($transport,3),true))===false) throw new RuntimeException('Missing explicit fixture password');
    putenv('TEST_DB_PASS='.$password);unset($password,$transport);
    $root=dirname(__DIR__,3);
    require_once $root.'/api/vendor/autoload.php';
    require_once $root.'/api/tests/Support/ProductionPersistentDatabase.php';
    $db=\Tests\Support\ProductionPersistentDatabase::workerConnection($owner);
    require_once $root.'/panel/public/vendor/autoload.php';
    foreach (['core/GlobalRegistry.php','core/LoggedUserModel.php','core/Controller.php','core/CookieManager.php','core/UserHeaderProvider.php','core/ApiClient.php','core/FranchiseCsrf.php',
        'repositories/Production/ProductionRepository.php','services/Production/ProductionService.php','controllers/Production/ProductionController.php'] as $file) require_once $root.'/panel/'.$file;
    session_save_path($path);session_name('production_fixture_session');
    if (!session_start(['use_strict_mode'=>true,'cookie_httponly'=>true,'cookie_samesite'=>'Lax'])) throw new RuntimeException('Fixture session unavailable');
    $uri=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
    header('Cache-Control: private, no-store');header('Content-Type: application/json');
    if ($uri==='/__fixture/session') {
        if ($_SERVER['REQUEST_METHOD']!=='POST' || !hash_equals($secret,$_SERVER['HTTP_X_FIXTURE_NONCE']??'')) {http_response_code(403);echo '{}';exit;}
        // Explicitly injected authenticated session; no claim that real login ran.
        $_SESSION['fixture_user']=['id_owner'=>(int)getenv('TFB_PANEL_FIXTURE_USER'),'owner_id_shop'=>(int)getenv('TFB_PANEL_FIXTURE_SHOP'),
            'owner_name'=>'Synthetic operator','owner_role'=>'USER','owner_lang_code'=>'pl','permissions'=>[]];
        $_SESSION['fixture_access_token']=(string)getenv('TFB_PANEL_FIXTURE_TOKEN');
        echo json_encode(['csrf'=>\App\User\Core\FranchiseCsrf::token()],JSON_THROW_ON_ERROR);exit;
    }
    if (!isset($_SESSION['fixture_user'],$_SESSION['fixture_access_token'])) {http_response_code(403);echo '{}';exit;}
    // Serve an exact allowlist only, after the same lease/session guard. No
    // filesystem path supplied by the request is ever used for file access.
    $assets=['/assets/js/shop-production-workspace.js'=>'js/shop-production-workspace.js',
        '/assets/js/shop-production.js'=>'js/shop-production.js','/assets/css/shop-production.css'=>'css/shop-production.css',
        '/assets/css/franchise-ui/operations.css'=>'css/franchise-ui/operations.css',
        '/assets/css/franchise-ui/shop-operations.css'=>'css/franchise-ui/shop-operations.css'];
    if (isset($assets[$uri]) && $_SERVER['REQUEST_METHOD']==='GET') {
        header('Content-Type: '.(str_ends_with($assets[$uri],'.js')?'application/javascript':'text/css'));
        readfile($root.'/panel/public/assets/'.$assets[$uri]);exit;
    }
    $user=new \LoggedUserModel($_SESSION['fixture_user']);\GlobalRegistry::set('user',$user);\GlobalRegistry::set('lang_code','pl');
    $_COOKIE['user_access_token']=$_SESSION['fixture_access_token'];
    $api=new \App\User\Core\ApiClient($base,new \App\User\Core\CookieManager(),new \App\User\Core\UserHeaderProvider());
    // The shell is the only rendering seam. Actual index(), its real workspace
    // reads, module Twig, translations and shipped JS remain under test. This
    // does not prove the unrelated navigation/login/notification shell.
    $controller=new class(new \App\User\Services\Production\ProductionService(new \App\User\Repositories\Production\ProductionRepository($api))) extends \App\User\Controllers\Production\ProductionController {
        public function view($name,$data=[]) {
            $panel=dirname(__DIR__,2);
            $layout='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">{% block page_styles %}{% endblock %}</head><body>{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>';
            $twig=new \Twig\Environment(new \Twig\Loader\ChainLoader([new \Twig\Loader\ArrayLoader(['layouts/base.twig'=>$layout]),new \Twig\Loader\FilesystemLoader($panel.'/views')]),['strict_variables'=>true,'autoescape'=>'html']);
            $data+=['root'=>'','translations'=>json_decode(file_get_contents($panel.'/public/resources/lang/page/pl/shop-production.json'),true,512,JSON_THROW_ON_ERROR),
                'shellAssetVersions'=>['operations'=>'fixture','shopOperations'=>'fixture']];
            header('Content-Type: text/html; charset=UTF-8');
            echo $twig->render($name.'.twig',$data);
        }
    };
    $dispatcher=\FastRoute\simpleDispatcher(require $root.'/panel/core/Routes/Production/ShopProductionRoutes.php');
    $route=$dispatcher->dispatch($_SERVER['REQUEST_METHOD'],$uri);
    if ($route[0]!==\FastRoute\Dispatcher::FOUND) {http_response_code(404);echo '{}';exit;}
    $method=$route[1]['method'];$controller->$method(...array_values($route[2]));
} catch (Throwable $error) {
    http_response_code(503);header('Content-Type: application/json');
    echo json_encode(['error'=>'PANEL_TEST_HARNESS_UNAVAILABLE','class'=>get_class($error),'location'=>basename($error->getFile()).':'.$error->getLine()],JSON_THROW_ON_ERROR);
}
