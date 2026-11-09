<?php
// Real PATCH response decoding, fake cURL transport; no HTTP or customer writes.
namespace App\User\Core {
    function curl_init($url) { return new \stdClass(); }
    function curl_setopt($handle, $option, $value) { return true; }
    function curl_exec($handle) { return json_encode($GLOBALS['patch_fixture_body']); }
    function curl_getinfo($handle) { return ['http_code' => $GLOBALS['patch_fixture_status']]; }
}
namespace {
    require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
    $client = (new ReflectionClass(App\User\Core\ApiClient::class))->newInstanceWithoutConstructor();
    foreach (['baseUrl'=>'https://api.example.invalid','cookieManager'=>new class {public function getAccessToken(){return null;}},
        'userHeaderProvider'=>new class {public function getLanguage(){return null;}}] as $name=>$value) {
        (new ReflectionProperty($client,$name))->setValue($client,$value);
    }
    foreach ([
        [422,['description'=>'INVALID_PHONE_NUMBER','errors'=>['phone'=>'Invalid']],'INVALID_PHONE_NUMBER'],
        [500,['success'=>false,'message'=>'INVALID_PHONE_NUMBER'],'INVALID_PHONE_NUMBER'],
        [403,['description'=>'Forbidden'],'Forbidden'],
        [401,['error'=>['message'=>'Session expired']],'Session expired'],
    ] as [$status,$body,$message]) {
        $GLOBALS['patch_fixture_status']=$status;$GLOBALS['patch_fixture_body']=$body;
        $result=$client->patch('/panel/shops/2/b2b/clients/42',['can_deferral'=>1]);
        if($result['success']!==false||$result['code']!==$status||$result['message']!==$message)throw new RuntimeException('PATCH error was lost');
        if(($body['errors']??[])!==$result['errors'])throw new RuntimeException('Validation details were lost');
    }
    echo "PASS: PATCH preserves validation, legacy message, permission and session errors\n";
}
