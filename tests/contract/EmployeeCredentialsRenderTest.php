<?php
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require_once dirname(__DIR__,2).'/models/EmployeeModel.php';
$root=dirname(__DIR__,2);
$layout='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="https://panel.test/assets/css/bootstrap.css">{% block head %}{% endblock %}{% block page_styles %}{% endblock %}</head><body><main style="padding:24px">{% block content %}{% endblock %}</main><script>window.calls=[];window.api=async function(url,options){window.calls.push({url,...options});return {success:false,message:"EMPLOYEE_IDENTITY_ALREADY_EXISTS"}};window.Swal={fire:async function(){}};</script>{% block scripts %}{% endblock %}</body></html>';
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$layout]),new Twig\Loader\FilesystemLoader($root.'/views')]),['autoescape'=>'html']);
$twig->addFunction(new Twig\TwigFunction('old',fn()=>''));
$employee=new App\User\Models\EmployeeModel(['id'=>7,'id_shop'=>2,'name'=>'Anna','surname'=>'Test','display_name'=>'Anna Test','phone'=>'0470 12 34 56','phone_e164'=>'+32470123456','phone_issue'=>'ok','pin_set'=>true,'login'=>'anna','lang_code'=>'fr','soft_delete'=>0]);
$shop=new class { public function getName(){return 'Test shop';} };
$output=$argv[1] ?? (getenv('EMPLOYEE_PANEL_RENDER_DIR') ?: sys_get_temp_dir().'/employee-panel-credentials');
if (!is_dir($output)) mkdir($output,0700,true);
$checks=0;
foreach (['pl','en','fr','nl','it'] as $lang) {
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/employee.json'),true);
    foreach (['new','edit','overview'] as $view) {
        $html=$twig->render('employee/'.$view.'.twig',['root'=>'','shop'=>$shop,'employee'=>$employee,'employees'=>[$employee],'workstations'=>[],'translations'=>$translations,'shellAssetVersions'=>['operations'=>'test']]);
        if (str_contains($html,'value="2580"') || str_contains($html,'type="number" id="pin"')) throw new RuntimeException('PIN exposure or numeric input');
        if ($view!=='overview' && (!str_contains($html,'id="phone-country"') || !str_contains($html,'inputmode="numeric"'))) throw new RuntimeException('Credential controls missing');
        file_put_contents($output.'/'.$lang.'-'.$view.'.html',$html);$checks++;
    }
}
$bad=new App\User\Models\EmployeeModel(['id'=>8,'soft_delete'=>0,'phone'=>'+32 incomplete']);
if (!$bad->hasPhoneIssue() || $employee->hasPhoneIssue()) throw new RuntimeException('Issue status');$checks++;
$deleted=new App\User\Models\EmployeeModel(['id'=>9,'soft_delete'=>1]);
if ($deleted->hasPhoneIssue()) throw new RuntimeException('Deleted employee included');$checks++;
foreach (['base','mobile_base'] as $shell) {
    if (!str_contains(file_get_contents($root.'/views/layouts/'.$shell.'.twig'), "include 'employee/phone-alert.twig'")) throw new RuntimeException('Missing phone alert in '.$shell);
    $checks++;
}
echo "PASS $checks Panel rendering/model checks; fixtures: $output\n";
