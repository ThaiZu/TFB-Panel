<?php
// Offline rendering only; no bootstrap, API, session or database.
$root=dirname(__DIR__,2);
require_once $root.'/public/vendor/autoload.php';
if (!defined('ROOT')) define('ROOT','/panel');
function navigationCheck(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message); }
$twig=new \Twig\Environment(new \Twig\Loader\FilesystemLoader($root.'/views'),['autoescape'=>'html']);
foreach (['pl','en','fr','it','nl'] as $lang) {
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/page_components.json'),true,512,JSON_THROW_ON_ERROR);
    navigationCheck(!empty($translations['franchise_campaigns']),'Translated label');
    foreach (['web','pwa'] as $mode) {
        $html=$twig->render('page_components/sidebar.twig',['root'=>ROOT,'appMode'=>$mode,'translations'=>$translations]);
        navigationCheck(substr_count($html,'href="/panel/franchise/campaigns"')===1,'One visible campaign entry in '.$mode);
        navigationCheck(!str_contains($html,'/franchise/crm'),'No retired CRM navigation in '.$mode);
        navigationCheck(str_contains($html,htmlspecialchars($translations['franchise_campaigns'],ENT_QUOTES,'UTF-8')),'Label rendered');
    }
    // Legacy template uses the same translated entry; inspect its isolated new line.
    $legacy=file_get_contents($root.'/views/page_components/sidebar.view.php');
    navigationCheck(!str_contains($legacy,'/franchise/crm'),'No retired CRM navigation in legacy menu');
    navigationCheck(str_contains($legacy,'href="<?=ROOT?>/franchise/campaigns"'),'Legacy menu target');
    navigationCheck(str_contains($legacy,"htmlspecialchars(\$translations['franchise_campaigns']"),'Legacy label escaped');
}
echo "PASS: campaign menu link, web/PWA, five languages and legacy template\n";
