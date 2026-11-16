<?php
namespace App\User\Core {
 function setcookie(string $name,string $value,array $options):bool {$GLOBALS['cookieWrites'][$name]=['value'=>$value,'options'=>$options];return true;}
}
namespace App\User\Services {
 function setcookie(string $name,string $value,array $options):bool {$GLOBALS['cookieWrites'][$name]=['value'=>$value,'options'=>$options];return true;}
 function time():int{return $GLOBALS['sessionNow'];}
}
namespace App\User\Controllers {
 function redirect($path){$GLOBALS['redirects'][]=$path;}
}
namespace {
 $root=dirname(__DIR__,2);require $root.'/public/vendor/autoload.php';
 foreach(['core/GlobalRegistry.php','core/Controller.php','core/CookieManager.php','core/JWTModel.php','core/JwtService.php','core/FranchiseCsrf.php','repositories/LoginRepository.php','services/AuthService.php','controllers/Auth.php'] as $file)require_once $root.'/'.$file;
 $GLOBALS['sessionNow']=time();$end=$GLOBALS['sessionNow']+43200;
 $repo=new class extends App\User\Repositories\LoginRepository {
  public array $calls=[];public array $answer=[];
  public function __construct(){}
  public function request(string $operation,array $data=[]):array {$this->calls[]=[$operation,$data];return $this->answer;}
 };
 $jwt=new class extends App\User\Core\JwtService {
  public function getExpiryTokenDate($token){return date('Y-m-d H:i:s',$GLOBALS['sessionNow']+300);}
  public function getLoggedUserObj(){return (object)['id'=>7];}
 };
 $service=new App\User\Services\AuthService($repo,new App\User\Core\CookieManager(),$jwt);
 $screen=new class($service) extends App\User\Controllers\Auth {
  public array $shown=[];
  public function __construct($service){$this->authService=$service;}
  public function view($name,$data=[]){$this->shown[]=$data;}
  public function run(bool $mobile=false):void{$this->screen($mobile);}
 };
 $checks=0;$check=static function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
 $repo->answer=['status'=>200,'token'=>'fixture-access','refresh_token'=>str_repeat('a',64),'expires_at'=>$end];
 $_COOKIE=['panel_login_challenge'=>str_repeat('b',64)];$GLOBALS['cookieWrites']=[];
 $check($service->confirm('123456')['status']===200,'Login must establish session');
 foreach(['user_refresh_token','user_refresh_token_expiry','panel_session_deadline'] as $name){
  $cookie=$GLOBALS['cookieWrites'][$name];$check($cookie['options']['expires']===$end,'Persistent cookie retains original 12h deadline');
  $check($cookie['options']['secure']&&$cookie['options']['httponly']&&$cookie['options']['samesite']==='Lax','Cookie flags preserved');
 }
 // Reopened browser: access token and all transient state are gone; persistent refresh survives.
 $_COOKIE=['user_refresh_token'=>str_repeat('a',64)];$_SESSION=[];$GLOBALS['sessionNow']+=600;
 $_SERVER['REQUEST_METHOD']='GET';$_GET=[];$GLOBALS['redirects']=[];$repo->calls=[];
 $screen->run();
 $check($GLOBALS['redirects']===['statistics/sales']&&$screen->shown===[],'Landing resumes desktop session instead of rendering login');
 $check($repo->calls===[['session',['refresh_token'=>str_repeat('a',64)]]],'Resume must use authoritative session endpoint without access token');
 $check(isset($_COOKIE['user_access_token']),'Resume restores short-lived access cookie');
 $check($GLOBALS['cookieWrites']['user_refresh_token']['options']['expires']===$end,'Resume must not slide the 12h deadline');
 $_GET=['next'=>'/production/weekly-template'];$screen->run();$check(end($GLOBALS['redirects'])==='/production/weekly-template','Safe next destination retained');
 foreach(['//external.example','https://external.example',"/bad\npath",'/bad\\path'] as $next){$_GET=['next'=>$next];$screen->run();$check(end($GLOBALS['redirects'])==='statistics/sales','Unsafe next rejected');}
 $_GET=['next'=>'/me'];$screen->run(true);$check(end($GLOBALS['redirects'])==='pwa','PWA resumes into PWA');
 $repo->answer=['status'=>401];$GLOBALS['sessionNow']=$end+1;$before=count($GLOBALS['redirects']);$screen->run();
 $check(count($GLOBALS['redirects'])===$before&&end($screen->shown)['auth_error']===null,'Expired/revoked server session requires login');
 $repo->answer=['status'=>503];$refresh=$_COOKIE['user_refresh_token'];$screen->run();
 $check(http_response_code()===503&&end($screen->shown)['auth_error']==='unavailable','Unavailable API shows retryable failure');
 $check($_COOKIE['user_refresh_token']===$refresh,'API failure must retain refresh cookie');
 unset($_COOKIE['user_refresh_token']);$calls=count($repo->calls);http_response_code(200);$screen->run();
 $check(count($repo->calls)===$calls,'New visitor does not call API session endpoint');
 echo "PASS: $checks persistent-cookie and desktop/PWA session resume checks\n";
}
