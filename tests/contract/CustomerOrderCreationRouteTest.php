<?php
namespace App\User\Controllers\Client {
    function header(string $value, bool $replace=true, int $code=0): void { $GLOBALS['creation_redirect']=[$value,$code]; }
}
namespace {
    require dirname(__DIR__,2).'/public/vendor/autoload.php';
    define('ROOT','/panel');
    $controller=(new ReflectionClass(App\User\Controllers\Client\OrderController::class))->newInstanceWithoutConstructor();
    $_GET=['date'=>'2026-10-20'];$controller->newOrder();
    if($GLOBALS['creation_redirect']!==['Location: /panel/client-orders?new=1&date=2026-10-20',302])throw new RuntimeException('Legacy create route must open hub modal');
    $_GET=[];$controller->newOrder();
    if($GLOBALS['creation_redirect']!==['Location: /panel/client-orders?new=1',302])throw new RuntimeException('Default create redirect');
    echo "PASS: creation redirect preserves date and opens hub modal\n";
}
