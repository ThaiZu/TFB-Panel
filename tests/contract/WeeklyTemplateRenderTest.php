<?php
declare(strict_types=1);
require __DIR__.'/../../public/vendor/autoload.php';
$panel=dirname(__DIR__,2);$admin=dirname($panel).'/TFB-Admin';$out=$argv[1]??sys_get_temp_dir();
if(!is_dir($out))throw new RuntimeException('Output directory missing');
$layout='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">{% block page_styles %}{% endblock %}</head><body>{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>';
$event=['id'=>1,'scope_shop'=>0,'name'=>'Holiday <script>window.calendarXss=1</script>','event_date'=>'2026-11-02','comparison_date'=>'2025-11-03','is_active'=>true,'revision'=>1];
$model=['shop_id'=>2,'week'=>'2026-11-02','timezone'=>'Europe/Warsaw','events'=>[$event],'batch_size'=>300,'products'=>[
    ['id_product'=>101,'name'=>'Bread <img src=x onerror="window.planningXss=1">','id_category'=>10,'revision'=>0,'weekdays'=>null,'overrides'=>new stdClass()],
    ['id_product'=>102,'name'=>'Baguette','id_category'=>10,'revision'=>1,'weekdays'=>[3,3,3,3,3],'overrides'=>['2026-11-02'=>0]],
    ['id_product'=>103,'name'=>'Roll','id_category'=>10,'revision'=>0,'weekdays'=>null,'overrides'=>new stdClass()],
]];
$checks=0;
foreach(['pl','en','fr','nl','it'] as $language){
    $labels=json_decode(file_get_contents($panel.'/public/resources/lang/page/'.$language.'/production-planning.json'),true,64,JSON_THROW_ON_ERROR);
    foreach([[$panel,'production-planning/weekly.twig','weekly-template'],[$admin,'production-planning/calendar.twig','planning-calendar']] as [$app,$template,$name]){
        $twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$layout]),new Twig\Loader\FilesystemLoader($app.'/views')]),['strict_variables'=>true,'autoescape'=>'html']);
        $variables=['root'=>'/panel','model'=>$model,'events'=>[$event],'failed'=>false,'csrf'=>'fixture-csrf','page'=>'weekly','assetVersion'=>'test','translations'=>$labels,'year'=>2026,'shellAssetVersions'=>['operations'=>'test']];
        $html=$twig->render($template,$variables);if(str_contains($html,'<img src=x')||str_contains($html,'<script>window.calendarXss'))throw new RuntimeException('Unsafe render');$checks++;
        if(file_put_contents($out.'/'.$name.'-'.$language.'.html',$html)===false)throw new RuntimeException('Fixture output failed');
        $failure=$twig->render($template,array_replace($variables,['failed'=>true,'model'=>null,'events'=>[]]));
        if(!str_contains($failure,'role="alert"')||str_contains($failure,'data-event-form')||str_contains($failure,'data-body'))throw new RuntimeException('Unsafe unavailable state');$checks++;
    }
}
echo "Weekly planning Twig: $checks checks PASS (five locales, both views, escaping and failure states)\n";
