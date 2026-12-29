<?php
/** The mailbox password on the device: sealed, for one device, one account and one shop. */
namespace App\User\Core {
    function setcookie(string $name, string $value, array $options): bool { $GLOBALS['cookies'][] = compact('name', 'value', 'options'); return $GLOBALS['cookieAllowed'] ?? true; }
    function headers_sent(): bool { return false; }
    function time(): int { return $GLOBALS['now']; }
}
namespace {
    require_once __DIR__ . '/../../public/vendor/autoload.php';
    foreach (['FranchiseCsrf', 'MailboxCookie', 'CookieManager'] as $class) require_once __DIR__ . '/../../core/' . $class . '.php';
    use App\User\Core\{CookieManager, MailboxCookie};
    define('ROOT', 'https://panel.test/panel');
    $checks = 0;
    $check = static function (bool $ok, string $what) use (&$checks): void { if (!$ok) throw new RuntimeException('FAIL: ' . $what); $checks++; };
    $key = static function (?string $v): void { unset($_ENV['PANEL_MAILBOX_KEY']); $v === null ? putenv('PANEL_MAILBOX_KEY') : putenv('PANEL_MAILBOX_KEY=' . $v); };
    $good = base64_encode(str_repeat('k', 32));
    $GLOBALS['now'] = 1800000000; $GLOBALS['cookies'] = []; $_COOKIE = [];
    $name = '__Secure-panel_mailbox';
    $log = tempnam(sys_get_temp_dir(), 'key'); ini_set('error_log', $log);

    foreach ([null, '', 'short', base64_encode(str_repeat('k', 31)), base64_encode(str_repeat('k', 33)), str_repeat('*', 44)] as $bad) {
        $key($bad); $check(!MailboxCookie::available() && MailboxCookie::read(3, 7) === null, 'No usable key: ' . $bad);
        try { MailboxCookie::write(3, 7, 'a@b.be', 'x'); $check(false, 'Nothing is written without a key'); } catch (RuntimeException $e) { $check($e->getMessage() !== 'FAIL: Nothing is written without a key', 'Refused'); }
    }
    $check($GLOBALS['cookies'] === [], 'No cookie without a key');
    $key(null); $_ENV['PANEL_MAILBOX_KEY'] = $good; $check(MailboxCookie::available(), 'The key of the .env file');
    $key($good); $check(MailboxCookie::available(), 'The key of the server');

    $check(MailboxCookie::read(3, 7) === null, 'Closed at first');
    MailboxCookie::write(3, 7, 'halle@example.be', 'S3cret! é"');
    $cookie = end($GLOBALS['cookies']);
    $check(MailboxCookie::read(3, 7) === ['address' => 'halle@example.be', 'password' => 'S3cret! é"'], 'Opens for its owner');
    $check(MailboxCookie::read(3, 8) === null && MailboxCookie::read(4, 7) === null && MailboxCookie::read(37, 0) === null, 'Closed for another account or shop');
    $sealed = base64_decode(strtr($cookie['value'], '-_', '+/'));
    $check(!str_contains($cookie['value'], 'S3cret') && !str_contains($sealed, 'halle@') && preg_match('/^[\w-]+$/D', $cookie['value']) === 1, 'Nothing readable');
    $check($cookie['name'] === $name && $cookie['options'] === ['expires' => 1800000000 + 2592000, 'path' => '/panel/ajax/shop-dashboard/dashboard/boite', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict'], 'Cookie options');
    MailboxCookie::write(3, 7, 'halle@example.be', 'S3cret! é"');
    $check(end($GLOBALS['cookies'])['value'] !== $cookie['value'], 'Never sealed twice the same way');

    for ($i = 0; $i < strlen($sealed); $i += 9) {
        $altered = $sealed; $altered[$i] = chr(ord($altered[$i]) ^ 1);
        $_COOKIE[$name] = rtrim(strtr(base64_encode($altered), '+/', '-_'), '=');
        $check(MailboxCookie::read(3, 7) === null, 'One changed byte closes it');
    }
    foreach (['', 'x', str_repeat('A', 30), '%%%', [$cookie['value']]] as $bad) { $_COOKIE[$name] = $bad; $check(MailboxCookie::read(3, 7) === null, 'Malformed cookie'); }
    $_COOKIE[$name] = $cookie['value'];
    $GLOBALS['now'] += 2592000 - 1; $check(MailboxCookie::read(3, 7) !== null, 'Still open on the last day');
    $GLOBALS['now'] += 2; $check(MailboxCookie::read(3, 7) === null, 'A browser that keeps the cookie longer does not keep the mailbox open');
    $GLOBALS['now'] = 1800000000;
    $key(base64_encode(str_repeat('z', 32))); $check(MailboxCookie::read(3, 7) === null, 'Another key closes every mailbox');
    $key($good); $check(MailboxCookie::read(3, 7) !== null, 'The first key opens it again');

    // The session of the Panel ends every twelve hours: the mailbox waits for the same account, thirty days.
    $before = count($GLOBALS['cookies']);
    (new CookieManager())->unsetCookies(true);
    $check(MailboxCookie::read(3, 7) !== null && !in_array($name, array_column(array_slice($GLOBALS['cookies'], $before), 'name'), true) && count($GLOBALS['cookies']) > $before, 'An ended session keeps the mailbox');

    // A key that is badly written is said once in the log, without its value.
    $key(str_repeat('*', 44)); MailboxCookie::available(); $key($good);
    $written = (string) file_get_contents($log); unlink($log); ini_set('error_log', '');
    $check(substr_count($written, 'PANEL_MAILBOX_KEY') === 1 && !str_contains($written, '***'), 'A badly written key: ' . $written);

    (new CookieManager())->unsetCookies();
    $cleared = array_values(array_filter($GLOBALS['cookies'], static fn ($c) => $c['name'] === $name && $c['value'] === ''));
    $check(MailboxCookie::read(3, 7) === null && count($cleared) === 1 && $cleared[0]['options']['path'] === $cookie['options']['path'] && $cleared[0]['options']['expires'] < 1800000000, 'Signing out closes it');
    $GLOBALS['cookieAllowed'] = false;
    try { MailboxCookie::write(3, 7, 'a@b.be', 'Hidden1'); $failed = ''; } catch (RuntimeException $e) { $failed = (string) $e; }
    $check($failed !== '' && !str_contains($failed, 'Hidden1') && !isset($_COOKIE[$name]), 'A cookie that cannot be written is said, without the password');
    echo "MailboxCookie: $checks checks PASS\n";
}
