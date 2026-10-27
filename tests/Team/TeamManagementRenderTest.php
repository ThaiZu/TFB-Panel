<?php
declare(strict_types=1);
require __DIR__.'/../../public/vendor/autoload.php';
require __DIR__.'/../../services/Employee/TeamResponsibilityMap.php';
require __DIR__.'/TeamFixture.php';
$root=dirname(__DIR__,2);
$base='<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/ui.css"><script src="/panel/assets/js/bootstrap.bundle.min.js"></script>{% block head %}{% endblock %}{% block page_styles %}{% endblock %}</head><body class="{% block ui_class %}{% endblock %}"><main id="main" style="margin:0"><div id="main-content"><div class="fb-page-header">{% block page_heading %}{% endblock %}</div>{% block content %}{% endblock %}</div></main>{% block scripts %}{% endblock %}</body></html>';
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$base]),new Twig\Loader\FilesystemLoader($root.'/views')]),['autoescape'=>'html']);
$checks=0;$keys=null;
foreach (['pl','en','fr','nl','it'] as $lang) {
    $copy=json_decode(file_get_contents("$root/public/resources/lang/page/$lang/team.json"),true,512,JSON_THROW_ON_ERROR);
    $currentKeys=array_keys($copy);sort($currentKeys);$keys??=$currentKeys;
    if ($keys!==$currentKeys || in_array('',array_values($copy),true)) throw new RuntimeException('Translation parity');
    $navigation=$twig->render('page_components/navigation_items.twig',['root'=>'/panel','isPwa'=>false,'permissions'=>[],
        'translations'=>json_decode(file_get_contents("$root/public/resources/lang/page/$lang/page_components.json"),true)]);
    foreach (['employees','responsibility','schedule'] as $target) {
        if (!str_contains($navigation,'/team/manage?tab='.$target)) throw new RuntimeException('Missing team sidebar tab');
    }
    if (str_contains($navigation,'href="/panel/team/manage"')) throw new RuntimeException('Old management link remains');
    if (!str_contains($navigation,htmlspecialchars($copy['responsibility'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'))
        || !str_contains($navigation,htmlspecialchars($copy['shift'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'))) throw new RuntimeException('Sidebar translations missing');
    if ($lang==='pl' && getenv('TFB_TEAM_FIXTURES')) file_put_contents(getenv('TFB_TEAM_FIXTURES').'/team-sidebar.html','<div id="sidebar" class="active">'.$navigation.'</div>');
    $fixture=teamFixture();
    $map=(new App\User\Services\Employee\TeamResponsibilityMap())->build(1,...array_values($fixture));
    $data=['root'=>'/panel','team_copy'=>$copy,'team_map'=>$map,'team_loaded'=>true,'team_csrf'=>'fixture-token','selected_employee'=>10,
        'team_asset_version'=>'test','shellAssetVersions'=>['operations'=>'test'],'schedule_copy'=>[],
        'translations'=>array_merge(json_decode(file_get_contents("$root/public/resources/lang/page/$lang/page_components.json"),true),json_decode(file_get_contents("$root/public/resources/lang/page/$lang/employee.json"),true)),
        'employees'=>array_map(static fn($row)=>new App\User\Models\EmployeeModel($row),$fixture['employees']),
        'workstations'=>array_map(static fn($row)=>new App\User\Models\OperationalFramework\Structure\WorkstationModel($row),$fixture['workstations']),
        'user'=>['idShop'=>1],'shop'=>null,'shop_currency_symbol'=>'zł'];
    foreach (['employees','responsibility','schedule'] as $tab) {
        $data['team_tab']=$tab;
        $data['schedule_copy']=$tab==='schedule' ? json_decode(file_get_contents("$root/public/resources/lang/page/$lang/schedule.json"),true) : [];
        $html=$twig->render('employee/team/management.twig',$data);
        if (substr_count($html,'aria-current="page"')!==1 || !str_contains($html,'team-management.css')) throw new RuntimeException('Shared navigation/style missing: '.$tab);
        foreach (['employees','responsibility','schedule'] as $link) if (!str_contains($html,"/team/manage?tab=$link")) throw new RuntimeException('Missing tab');
        if ($tab==='employees' && (!str_contains($html,'id="emp_tbody"') || !str_contains($html,'id="filter_rating"') || !str_contains($html,'id="filter_workstation"'))) throw new RuntimeException('Legacy employee features lost');
        if ($tab==='schedule' && (!str_contains($html,'id="calendar"') || !str_contains($html,'daypilot-all.min.js') || !str_contains($html,'id="modalEvaluation"'))) throw new RuntimeException('Legacy schedule features lost');
        if ($tab==='responsibility' && (str_contains($html,'<script>window.bad=true</script>') || !str_contains($html,'tm-data'))) throw new RuntimeException('Unsafe map data');
        if ($lang==='pl' && getenv('TFB_TEAM_FIXTURES')) {
            file_put_contents(getenv('TFB_TEAM_FIXTURES').'/team-'.$tab.'.html',$html);
            if ($tab==='responsibility') {
                $after=teamFixture(true);
                $data['team_map']=(new App\User\Services\Employee\TeamResponsibilityMap())->build(1,...array_values($after));
                file_put_contents(getenv('TFB_TEAM_FIXTURES').'/team-responsibility-updated.html',$twig->render('employee/team/management.twig',$data));
                $data['team_map']=$map;
            }
        }
        $data['team_loaded']=false;
        $failed=$twig->render('employee/team/management.twig',$data);
        if (str_contains($failed,'id="team-map"') || str_contains($failed,'id="calendar"') || str_contains($failed,'id="emp_tbody"')) throw new RuntimeException('Failed source must not render misleading data');
        $data['team_loaded']=true;
        ++$checks;
    }
}
echo "PASS: $checks tab/locale combinations, legacy features, safe rendering and source failure states\n";
