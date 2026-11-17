<?php
namespace App\User\Core {
    function curl_init($url){$GLOBALS['capturedUrl']=$url;$GLOBALS['options']=[];return new \stdClass;}
    function curl_setopt($handle,$option,$value){$GLOBALS['options'][$option]=$value;return true;}
    function curl_exec($handle){return '{"overdue_count":0}';}
    function curl_getinfo($handle,$option){return $option===CURLINFO_HTTP_CODE?200:0;}
    function curl_close($handle){}
}
namespace {
require __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../core/ApiClient.php';
$checks=0;function check($condition){global $checks;if(!$condition)throw new RuntimeException('Transport check failed');$checks++;}
$cookie=new class extends App\User\Core\CookieManager {public string $token='fixture-token-a';public function getAccessToken(){return $this->token;}};
GlobalRegistry::set('user',new class{function getIdShop(){return 7;}});GlobalRegistry::set('lang_code','pl');
$api=new App\User\Core\ApiClient('https://fixture.invalid/api/v1',$cookie,new App\User\Core\UserHeaderProvider);
$api->taskReminders(7);check($GLOBALS['capturedUrl']==='https://fixture.invalid/api/v1/shops/7/task-reminders?shop_id=7');check($GLOBALS['options'][CURLOPT_TIMEOUT]===5);check($GLOBALS['options'][CURLOPT_CONNECTTIMEOUT]===3);check(in_array('Authorization: Bearer fixture-token-a',$GLOBALS['options'][CURLOPT_HTTPHEADER],true));
$cookie->token='fixture-token-b';$api->taskReminders(7);check(in_array('Authorization: Bearer fixture-token-b',$GLOBALS['options'][CURLOPT_HTTPHEADER],true));check(in_array('Accept-Language: pl',$GLOBALS['options'][CURLOPT_HTTPHEADER],true));
$api->get('/existing');check(!isset($GLOBALS['options'][CURLOPT_TIMEOUT]));check(!isset($GLOBALS['options'][CURLOPT_CONNECTTIMEOUT]));check($GLOBALS['capturedUrl']==='https://fixture.invalid/api/v1/existing?shop_id=7');
echo "PASS $checks bounded transport/current-token/shared-GET regression checks\n";
}
