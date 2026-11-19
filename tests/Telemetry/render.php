<?php
require __DIR__ . '/../../public/vendor/autoload.php';
require __DIR__ . '/../../core/BrowserTelemetry.php';
use App\User\Core\BrowserTelemetry;
$twig=new Twig\Environment(new Twig\Loader\FilesystemLoader(__DIR__.'/../../views'),['autoescape'=>'html','strict_variables'=>true]);
if(trim($twig->render('page_components/browser_telemetry.twig',[]))!=='')throw new RuntimeException('Default must render nothing');
putenv('PANEL_TELEMETRY_ENABLED=1');putenv('PANEL_TELEMETRY_DSN=https://aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@errors.example.invalid/2');putenv('PANEL_TELEMETRY_RELEASE=panel@abc123');
$config=BrowserTelemetry::configuration('report/sale/monthly');
$vars=['panelTelemetryJson'=>BrowserTelemetry::json($config),'panelTelemetryVersion'=>BrowserTelemetry::assetVersion(),'root'=>'/panel'];
$html=$twig->render('page_components/browser_telemetry.twig',$vars);
if(substr_count($html,'id="panel-telemetry-config"')!==1 || !str_contains($html,'defer') || !str_contains($html,'/panel/assets/js/panel-telemetry.js?v='))throw new RuntimeException('Twig config mismatch');
$panelTelemetryJson=$vars['panelTelemetryJson'];$panelTelemetryVersion=$vars['panelTelemetryVersion'];define('ROOT','/panel');ob_start();require __DIR__.'/../../views/page_components/browser_telemetry.php';$legacy=ob_get_clean();
if(!str_contains($legacy,'id="panel-telemetry-config"') || !str_contains($legacy,'defer'))throw new RuntimeException('Legacy mismatch');
foreach(['layouts/base.twig','layouts/mobile_base.twig','login/panel_auth.twig','login/pwa_login.twig'] as $template){
 $source=file_get_contents(__DIR__.'/../../views/'.$template);
 if(substr_count($source,"include 'page_components/browser_telemetry.twig'")!==1)throw new RuntimeException('Missing/duplicate '.$template);
}
echo "PASS: disabled Twig, enabled Twig/legacy, shared desktop/mobile/login layouts\n";
