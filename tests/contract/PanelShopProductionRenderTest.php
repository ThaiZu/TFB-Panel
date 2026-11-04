<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require __DIR__.'/PanelShopProductionFixture.php';
$root=dirname(__DIR__,2);
// Only the shared outer shell is reduced; real shop_operations + operations inheritance and production templates execute.
$layout='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">{% block page_styles %}{% endblock %}</head><body>{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>';
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$layout]),new Twig\Loader\FilesystemLoader($root.'/views')]),['strict_variables'=>true,'autoescape'=>'html']);
$fixture=shopProductionFixture(); $fixture['resources']=null; $reference=null; $checks=0;
foreach (['pl','en','fr','nl','it'] as $language) {
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$language.'/shop-production.json'),true,512,JSON_THROW_ON_ERROR);
    $keys=array_keys($translations); sort($keys); $reference??=$keys;
    if ($keys!==$reference || in_array('',array_values($translations),true)) throw new RuntimeException('Translation parity'); $checks++;
    $vars=$fixture+['root'=>'/panel','loaded'=>true,'errorKey'=>null,'csrf'=>'fixture-csrf','draftScope'=>'synthetic-session-user-scope','assetVersion'=>'test','translations'=>$translations,'shellAssetVersions'=>['operations'=>'test','shopOperations'=>'test']];
    $html=$twig->render('shop-production/params.twig',$vars);
    if (str_contains($html,'<img src=x') || !str_contains($html,'\\u003C\/script\\u003E') || !str_contains($html,htmlspecialchars($translations['title'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'))) throw new RuntimeException('Escape/render '.$language); $checks++;
    $nav = new DOMDocument(); @$nav->loadHTML($html); $xpath = new DOMXPath($nav);
    $links = $xpath->query('//nav[@class="production-navigation"]/a');
    if ($links->length !== 2 || $links->item(0)->getAttribute('href') !== '/panel/production?page=params' || $links->item(0)->getAttribute('aria-current') !== 'page' || $links->item(1)->getAttribute('href') !== '/panel/production/weekly-template' || $links->item(1)->hasAttribute('aria-current')) throw new RuntimeException('Parameters navigation order/active state'); $checks++;
    preg_match('~<script type="application/json" id="sp-bootstrap">(.*?)</script>~s',$html,$match);
    $decoded=json_decode($match[1],true,512,JSON_THROW_ON_ERROR);
    if ($decoded['settings']!==$fixture['settings'] || $decoded['resources']!==$fixture['resources']) throw new RuntimeException('DTO loss'); $checks++;
    foreach (['session','access','conflict','invalid','unavailable'] as $error) {
        $failure=$twig->render('shop-production/params.twig',array_replace($vars,['loaded'=>false,'settings'=>null,'resources'=>null,'errorKey'=>$error]));
        if (str_contains($failure,'data-save') || str_contains($failure,'sp-bootstrap') || !str_contains($failure,'role="alert"')) throw new RuntimeException('Error not actionable empty state'); $checks++;
    }
    $file=sys_get_temp_dir().'/panel-shop-production-'.$language.'.html'; file_put_contents($file,$html);
}
echo "PASS $checks checks: real strict Twig, five locales, script breakout/HTML escaping, error pages. Synthetic HTML fixtures in /tmp.\n";
