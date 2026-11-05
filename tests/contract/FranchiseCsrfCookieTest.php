<?php
// Offline tests. Cookie headers and clock are captured, not sent to a browser.
namespace App\User\Core {
    function setcookie(string $name, string $value, array $options): bool {
        $GLOBALS['csrfCookies'][] = compact('name','value','options');
        return $GLOBALS['csrfCookieWriteAllowed'] ?? true;
    }
    function headers_sent(): bool { return false; }
    function time(): int { return $GLOBALS['csrfNow']; }
}
namespace {
    require_once __DIR__.'/../../public/vendor/autoload.php';
    require_once __DIR__.'/../../core/FranchiseCsrf.php';
    require_once __DIR__.'/../../core/CookieManager.php';
    use App\User\Core\FranchiseCsrf;
    $checks=0;
    $check=static function(bool $ok,string $message)use(&$checks):void {
        if (!$ok) throw new \RuntimeException($message);
        $checks++;
    };
    $GLOBALS['csrfNow']=time();$_COOKIE=[];$_SESSION=[];$GLOBALS['csrfCookies']=[];
    $name='__Host-panel_csrf';
    foreach ([null,'',[],str_repeat('a',64)] as $bad) $check(!FranchiseCsrf::validate($bad),'No proof without cookie');
    $check($GLOBALS['csrfCookies']===[],'Validation never creates cookies');
    $token=FranchiseCsrf::token();$key=$_COOKIE[$name];$first=end($GLOBALS['csrfCookies']);
    $check(strlen($token)===64 && strlen($key)===64 && $token!==$key,'Only proof is exposed to form');
    $check(FranchiseCsrf::validate($token),'Valid proof accepted');
    $check(session_status()===PHP_SESSION_NONE && $_SESSION===[],'No PHP session is created or written');
    $check($first['name']===$name && str_starts_with($name,'__Host-'),'Host-prefixed cookie');
    $check($first['options']['path']==='/' && $first['options']['secure']===true
        && $first['options']['httponly']===true && $first['options']['samesite']==='Lax'
        && !isset($first['options']['domain']),'Cookie cannot be injected from sibling subdomain');
    $check($first['options']['expires']===$GLOBALS['csrfNow']+5184000,'Cookie lasts sixty days');
    foreach ([null,'',[],[$token],strtoupper($token),str_repeat('f',63),$key] as $bad) {
        $check(!FranchiseCsrf::validate($bad),'Reject malformed proof or raw cookie key');
    }
    $tampered=$token;$tampered[0]=$tampered[0]==='a'?'b':'a';
    $check(!FranchiseCsrf::validate($tampered),'Reject modified proof');
    // Simulate another HTTP request: PHP session state has disappeared.
    $_SESSION=[];$GLOBALS['csrfNow']+=3600;
    $_COOKIE['user_access_token']='rotated-access-token';$_COOKIE['user_refresh_token']='rotated-refresh-token';
    $check(FranchiseCsrf::validate($token),'One-hour-old form survives lost PHP session and JWT refresh');
    $check(FranchiseCsrf::token()===$token && $_COOKIE[$name]===$key,'Second tab reuses existing proof');
    $renewed=end($GLOBALS['csrfCookies']);
    $check($renewed['options']['expires']===$GLOBALS['csrfNow']+5184000,'Lifetime renewed without rotating proof');
    $_COOKIE[$name]=str_repeat('b',64);
    $check(!FranchiseCsrf::validate($token),'Another browser cookie rejects copied proof');
    $_COOKIE[$name]=$key;
    FranchiseCsrf::clear();$expired=end($GLOBALS['csrfCookies']);
    $check(!isset($_COOKIE[$name]) && !FranchiseCsrf::validate($token),'Clearing invalidates old form');
    $check($expired['options']['expires']<$GLOBALS['csrfNow'] && $expired['options']['path']==='/','Clearing expires same cookie');
    $next=FranchiseCsrf::token();
    $check($next!==$token && !FranchiseCsrf::validate($token),'New login context has different proof');
    // Real CookieManager logout path must clear the CSRF context too.
    (new App\User\Core\CookieManager())->unsetCookies();
    $check(!isset($_COOKIE[$name]) && !FranchiseCsrf::validate($next),'Logout clears browser proof');
    $GLOBALS['csrfCookieWriteAllowed']=false;
    try { FranchiseCsrf::token(); throw new \RuntimeException('Cookie failure was ignored'); }
    catch (\RuntimeException $error) { $check($error->getMessage()==='Unable to set form protection cookie','Cookie failure fails closed'); }
    $check(!isset($_COOKIE[$name]),'Failed write never creates server-only cookie');
    echo "FranchiseCsrf: $checks checks PASS\n";
}
