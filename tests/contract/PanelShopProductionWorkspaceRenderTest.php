<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require __DIR__.'/PanelShopProductionWorkspaceFixture.php';
$apiRoot=is_dir(dirname(__DIR__,3).'/TFB-Api') ? dirname(__DIR__,3).'/TFB-Api' : dirname(__DIR__,3).'/api';
require_once $apiRoot.'/app/Services/Production/ProductionTrackingWorkspaceService.php';
$root=dirname(__DIR__,2); $fixture=shopProductionWorkspaceFixture(); $trackingReference=shopProductionTrackingReferenceFixture(); $checks=0; $keys=null;
$layout='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">{% block page_styles %}{% endblock %}</head><body>{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>';
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$layout]),new Twig\Loader\FilesystemLoader($root.'/views')]),['strict_variables'=>true,'autoescape'=>'html']);
foreach (['pl','en','fr','it','nl'] as $language) {
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$language.'/shop-production.json'),true,512,JSON_THROW_ON_ERROR);
    $current=array_keys($translations); sort($current); $keys??=$current;
    if ($keys!==$current || in_array('',array_values($translations),true)) throw new RuntimeException('Locale parity'); $checks++;
    foreach (['plan','tracking','closing','ovens'] as $page) {
        $pageFixture=$fixture;
        if ($page==='closing') $pageFixture=array_intersect_key($fixture,array_flip(['date','settings','readiness','closing','events']));
        if ($page==='tracking') $pageFixture['tracking']=\App\Api\Services\Production\ProductionTrackingWorkspaceService::compactHours($pageFixture['tracking']);
        $vars=['page'=>$page,'workspace'=>$pageFixture,'root'=>'/panel','loaded'=>true,'errorKey'=>null,'csrf'=>'fixture-csrf','draftScope'=>'workspace-test-scope','assetVersion'=>'test','translations'=>$translations,'shellAssetVersions'=>['operations'=>'test','shopOperations'=>'test']];
        $html=$twig->render('shop-production/workspace.twig',$vars);
        if (str_contains($html,'<img src=x') || !str_contains($html,'\\u003C\/script\\u003E') || !str_contains($html,'class="production-navigation"')) throw new RuntimeException('Escape/navigation'); $checks++;
        if (str_contains($html,'data-sale-retry')!==in_array($page,['tracking','closing'],true)) throw new RuntimeException('Sale retry placement'); $checks++;
        preg_match('~<script type="application/json" id="sp-workspace-bootstrap">(.*?)</script>~s',$html,$match); $seed=json_decode($match[1],true,512,JSON_THROW_ON_ERROR);
        if (($page!=='closing' && $seed['workspace']['plans']['id']!=='9007199254740993') || $seed['workspace']!==$pageFixture) throw new RuntimeException('DTO altered'); $checks++;
        foreach (['session','access','conflict','invalid','unavailable'] as $error) {
            $failure=$twig->render('shop-production/workspace.twig',array_replace($vars,['loaded'=>false,'workspace'=>null,'errorKey'=>$error]));
            if (str_contains($failure,'sp-workspace-bootstrap') || str_contains($failure,'data-date-form') || !str_contains($failure,'role="alert"')) throw new RuntimeException('Failure substituted data'); $checks++;
        }
        file_put_contents(sys_get_temp_dir().'/panel-shop-production-workspace-'.$page.'-'.$language.'.html',$html);
        if ($page==='tracking' && $language==='en') {
            $trackingReference['tracking']=\App\Api\Services\Production\ProductionTrackingWorkspaceService::compactHours($trackingReference['tracking']);
            $referenceHtml=$twig->render('shop-production/workspace.twig',array_replace($vars,['workspace'=>$trackingReference]));
            preg_match('~<script type="application/json" id="sp-workspace-bootstrap">(.*?)</script>~s',$referenceHtml,$referenceMatch);
            $referenceSeed=json_decode($referenceMatch[1],true,512,JSON_THROW_ON_ERROR);
            if (count($referenceSeed['workspace']['tracking']['lines'])!==3 || count($referenceSeed['workspace']['plans']['cycles'])!==2) throw new RuntimeException('Tracking reference DTO altered'); $checks++;
            file_put_contents(sys_get_temp_dir().'/panel-shop-production-workspace-tracking-reference-en.html',$referenceHtml);
        }
    }
}
echo "PASS $checks checks: four actual views/five locales/strict Twig/escaping/BIGINT/error pages; synthetic fixtures only\n";
