<?php
// Development/test router only. Never configure this as a production entrypoint.
$panel=dirname(__DIR__,2);
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path==='/api/test-failure' || preg_match('~^/panel/ajax/products/[0-9]+/document$~D',$path)){http_response_code(503);header('Content-Type: application/json');echo '{"error":"CANARY_BODY_PASSWORD"}';return;}
if($path==='/api/test-success'){header('Content-Type: application/json');echo '{"ok":true}';return;}
if($path==='/assets/js/telemetry-fixture.js'){
 header('Content-Type: application/javascript');readfile(__DIR__.'/fixture.js');return;
}
if(preg_match('~^/panel/assets/(.+)$~D',$path,$m)){
 $file=realpath($panel.'/public/assets/'.$m[1]);$base=realpath($panel.'/public/assets').DIRECTORY_SEPARATOR;
 if(!$file || !str_starts_with($file,$base) || !is_file($file) || str_ends_with($file,'.map')){http_response_code(404);return;}
 $extension=pathinfo($file,PATHINFO_EXTENSION);
 header('Content-Type: '.(['js'=>'application/javascript','json'=>'application/json','css'=>'text/css','svg'=>'image/svg+xml','woff2'=>'font/woff2'][$extension]??'application/octet-stream'));
 readfile($file);return;
}
if($path==='/panel/auth'){
 $_SERVER['SERVER_NAME']='tfb-panel.local';$_GET['url']='auth';
 chdir($panel.'/public');require $panel.'/public/index.php';return;
}
if(!in_array($path,['/fixtures/products','/fixtures/orders','/fixtures/disabled'],true)){
 http_response_code(404);return;
}
require $panel.'/public/vendor/autoload.php';
require $panel.'/core/BrowserTelemetry.php';
use App\User\Core\BrowserTelemetry;
$twig=new Twig\Environment(new Twig\Loader\FilesystemLoader($panel.'/views'),['autoescape'=>'html']);
$screen=$path==='/fixtures/products'?'product/manage':'order/pending';
$config=$path==='/fixtures/disabled'?null:BrowserTelemetry::configuration($screen);
echo '<!doctype html><html><head><meta charset="utf-8"><title>Panel diagnostics local fixture</title>';
echo $twig->render('page_components/browser_telemetry.twig',['panelTelemetryJson'=>$config?BrowserTelemetry::json($config):null,'panelTelemetryVersion'=>BrowserTelemetry::assetVersion(),'root'=>'/panel']);
echo '</head><body><h1>Local Panel template diagnostics fixture</h1><p>CANARY_PERSON@example.invalid</p><input name="password" value="CANARY_PASSWORD"><input name="token" value="CANARY_TOKEN"><a href="/fixtures/orders?token=CANARY_URL" data-ops-action="navigate">CANARY_LINK_TEXT</a><button data-ops-action="save">CANARY_BUTTON_TEXT</button><script src="/assets/js/telemetry-fixture.js"></script></body></html>';
