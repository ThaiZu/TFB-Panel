<?php
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require_once dirname(__DIR__,2).'/services/AuthService.php';
$repo=new class extends App\User\Repositories\LoginRepository {
 public array $sent=[];
 public function __construct(){}
 public function login($data):array{$this->sent=$data;return ['status'=>202,'challenge'=>str_repeat('a',64),'expires_at'=>time()+300];}
};
$jwt=(new ReflectionClass(App\User\Core\JwtService::class))->newInstanceWithoutConstructor();
$service=new App\User\Services\AuthService($repo,new App\User\Core\CookieManager(),$jwt);
$result=$service->begin(['phone'=>'+32470123456','pin'=>'0080','password'=>'not-forwarded']);
if($result['status']!==202||$repo->sent!==['phone'=>'+32470123456','pin'=>'0080']||!$service->pending())throw new RuntimeException('Phone/PIN payload failed');
$root=dirname(__DIR__,2);$checks=1;
$twig=new Twig\Environment(new Twig\Loader\ArrayLoader(['login'=>file_get_contents($root.'/views/login/panel_auth.twig'),'layouts/pwa/pwa_head_meta.twig'=>'']),['autoescape'=>'html']);
foreach(['pl','en','fr','nl','it'] as $lang)foreach([false,true] as $mobile)foreach([false,true] as $pending){
 $tr=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/login.json'),true,512,JSON_THROW_ON_ERROR);
 $html=$twig->render('login',['translations'=>$tr,'lang_code'=>$lang,'root'=>'/panel','pending'=>$pending,'mobile_login'=>$mobile,'auth_csrf'=>'fixture','pending_deadline'=>0]);
 if(str_contains($html,'name="password"'))throw new RuntimeException('Password field still present');
 if(!$pending && !str_contains($html,'name="pin"'))throw new RuntimeException('PIN field missing');
 if(!str_contains($html,$pending?'name="code"':'name="phone"'))throw new RuntimeException('Required login step missing');$checks++;
}
echo "PASS: $checks PIN+SMS payload and desktop/PWA render checks across five languages\n";
