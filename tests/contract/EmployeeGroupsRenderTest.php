<?php
// Renders the employee list with several workstations; employee-groups-ui.cjs drives the result in a browser.
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require_once dirname(__DIR__,2).'/models/EmployeeModel.php';
$root=dirname(__DIR__,2);
$output=$argv[1] ?? sys_get_temp_dir().'/employee-groups';
if (!is_dir($output)) mkdir($output,0700,true);
$css=implode('',array_map(fn($f)=>'<link rel="stylesheet" href="https://panel.test/assets/'.$f.'">',['css/bootstrap.css','vendors/bootstrap-icons/bootstrap-icons.css','css/app.css','css/franchise-ui/tokens.css','css/franchise-ui/ui.css']));
$layout='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'.$css.'{% block head %}{% endblock %}{% block page_styles %}{% endblock %}</head><body class="fb-ui fb-operations"><main style="padding:16px">{% block content %}{% endblock %}</main>'
    .'<script>window.bootstrap={Modal:class{show(){}hide(){}}};window.toasts=[];window.Swal={fire:o=>{window.toasts.push(o);return Promise.resolve({})}};'
    .'window.api=async u=>{const r=await fetch("https://panel.test"+u);const d=await r.json();return {ok:r.ok,status:r.status,data:d,...d}};</script>{% block scripts %}{% endblock %}</body></html>';
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$layout]),new Twig\Loader\FilesystemLoader($root.'/views')]),['autoescape'=>'html']);
$twig->addFunction(new Twig\TwigFunction('old',fn()=>''));
$w=[1=>['id'=>1,'name'=>'Production Boulangerie'],2=>['id'=>2,'name'=>'Vente'],3=>['id'=>3,'name'=>'Nettoyage'],4=>['id'=>4,'name'=>'Production Traiteur'],5=>['id'=>5,'name'=>'Four <b>1</b>']];
$people=[['Boris','Bakker',45,[1],0],['Dora','Dubois',23,[2],0],['Rita','Roux',25,[3],0],['Lola','Durand',42,[4,2],0],['Zoe','Zeller',16,[2],0],['Paul','Petit',18,[5],0],['Nina','Noel',17,[],0],['Omar','Old',15,[3],1]];
$employees=[];
foreach ($people as $i=>[$name,$surname,$pay,$ids,$deleted]) $employees[]=new App\User\Models\EmployeeModel(['id'=>$i+1,'id_shop'=>2,'name'=>$name,'surname'=>$surname,'display_name'=>$name,'login'=>strtolower($name),
    'phone_e164'=>'+3247000000'.$i,'phone_issue'=>'ok','pin_set'=>true,'lang_code'=>'fr','soft_delete'=>$deleted,'money_per_hour'=>$pay,'workstations'=>array_map(fn($id)=>$w[$id],$ids)]);
$stations=array_map(fn($row)=>new App\User\Models\OperationalFramework\Structure\WorkstationModel($row),array_values($w));
$shop=new class { public function getName(){return 'Test shop';} };
$checks=0;
foreach (['pl','en','fr','nl','it'] as $lang) {
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/employee.json'),true);
    foreach (['group_by','group_workstation','group_section','group_counter','group_no_workstation','group_sections_unavailable'] as $key) if (empty($translations[$key])) throw new RuntimeException("Missing $key in $lang");
    $html=$twig->render('employee/overview.twig',['root'=>'','shop'=>$shop,'employees'=>$employees,'workstations'=>$stations,'translations'=>$translations,'shellAssetVersions'=>['operations'=>'test']]);
    if (substr_count($html,'data-group-by="')!==2 || str_contains($html,'Four <b>')) throw new RuntimeException('Toggle or escaping');
    file_put_contents($output.'/'.$lang.'.html',$html);$checks++;
}
echo "PASS $checks employee group renders; fixtures: $output\n";
