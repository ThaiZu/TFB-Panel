<?php
// Saving the webshop hours: what the page receives when TF Buddy refuses. Real controller, no request leaves this test.
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
foreach (['GlobalRegistry', 'Controller', 'FranchiseCsrf'] as $file) require_once dirname(__DIR__, 2) . '/core/' . $file . '.php';
require_once dirname(__DIR__, 2) . '/services/ShopDashboard/ShopDashboard.php';

use App\User\Controllers\Webshop\SettingsController;
use App\User\Core\{ApiClient, FranchiseCsrf};
use App\User\Repositories\Webshop\SettingsRepository;
use App\User\Services\ShopDashboard\ShopDashboard;
use App\User\Services\Webshop\SettingsService;

// The controller reads php://input, which is empty on the command line.
final class RequestBody
{
    public static string $json = '';
    public $context;
    private int $at = 0;
    public function stream_open(string $path): bool { return $path === 'php://input'; }
    public function stream_read(int $count): string { $part = substr(self::$json, $this->at, $count); $this->at += strlen($part); return $part; }
    public function stream_eof(): bool { return $this->at >= strlen(self::$json); }
    public function stream_stat(): array { return []; }
}

$client = new class extends ApiClient {
    public array $calls = [];
    public array $response = [];
    public function __construct() {}
    public function put($endpoint, $data) { $this->calls[] = [$endpoint, $data]; return $this->response; }
    // The shop dashboard: the code and the body of TF Buddy, as they came.
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array { $this->calls[] = [$endpoint, $body]; return $this->response; }
};
$controller = (new ReflectionClass(SettingsController::class))->newInstance(new SettingsService(new SettingsRepository($client)));
GlobalRegistry::set('user', new class { public function getIdShop(): int { return 2; } });
$_COOKIE['__Host-panel_csrf'] = str_repeat('a', 64);
$_SERVER['REQUEST_METHOD'] = 'POST';
$csrf = hash_hmac('sha256', 'panel.franchise.csrf.v1', hex2bin(str_repeat('a', 64)));
$log = tempnam(sys_get_temp_dir(), 'webshop-settings-log-');
register_shutdown_function(static fn() => @unlink($log));

$check = static function (bool $value, string $what): void { if (!$value) throw new LogicException('FAIL: ' . $what); };
$save = static function (array $response, ?string $token = null) use ($client, $controller, $csrf, $log): array {
    $client->response = $response;
    RequestBody::$json = json_encode(['scope' => 'collect', 'settings' => [], 'slots' => ['collect' => []], '_csrf' => $token ?? $csrf]);
    $before = ini_set('error_log', $log);
    stream_wrapper_unregister('php');
    stream_wrapper_register('php', RequestBody::class);
    try { $answer = $controller->data(); } finally { stream_wrapper_restore('php'); ini_set('error_log', (string) $before); }
    return [$answer->getStatusCode(), json_decode($answer->getContent(), true)];
};

// A removed slot still used by a pickup restriction: the page needs the reason, the slot and the products to say so.
$errors = ['slot_label' => '17:00–18:00', 'products' => ['Croissant', 'Pains']];
[$code, $body] = $save(['success' => false, 'code' => 409, 'description' => 'WEBSHOP_PICKUP_SLOT_IN_USE', 'errors' => $errors]);
$check($code === 409 && $body['success'] === false, 'A slot in use is refused');
$check($body['reason'] === 'WEBSHOP_PICKUP_SLOT_IN_USE', 'The reason of TF Buddy reaches the page, got ' . $body['reason']);
$check(($body['errors'] ?? null) === $errors, 'The slot and the products reach the page');

// A refused value keeps naming its field.
[$code, $body] = $save(['success' => false, 'code' => 422, 'description' => 'collect_slots', 'errors' => []]);
$check($code === 422 && $body['reason'] === 'invalid' && $body['field'] === 'collect_slots', 'A refused value names its field');

// Anything else stays general on the page, without the text of the server, which goes to the log.
file_put_contents($log, '');
[$code, $body] = $save(['success' => false, 'code' => 500, 'description' => 'SQLSTATE private detail', 'errors' => []]);
$check($code === 502 && $body['reason'] === 'failed' && !str_contains(json_encode($body), 'SQLSTATE'), 'A server error stays general');
$check($body['code'] === 'HTTP 500', 'A server error gives its code, got ' . json_encode($body['code'] ?? null));
$check(str_contains((string) file_get_contents($log), '[Webshop settings]') && str_contains((string) file_get_contents($log), '500'), 'A server error leaves a trace');
[$code, $body] = $save(['success' => false, 'code' => 503, 'description' => 'WEBSHOP_SCHEMA_OUTDATED', 'errors' => []]);
$check($code === 503 && $body['code'] === 'HTTP 503 WEBSHOP_SCHEMA_OUTDATED', 'The code word of TF Buddy goes with it');
[$code, $body] = $save(['success' => false, 'code' => 409, 'description' => 'WEBSHOP_OTHER_CONFLICT', 'errors' => []]);
$check($code === 409 && $body['code'] === 'HTTP 409 WEBSHOP_OTHER_CONFLICT', 'A conflict the page has no words for gives its code');
[$code, $body] = $save(['success' => false, 'code' => 409, 'description' => 'SQLSTATE[23000] private@example.com', 'errors' => ['debug' => '/var/private.php', 'products' => ['Pain', ['private']]]]);
$check($code === 409 && $body['reason'] === 'failed' && $body['code'] === 'HTTP 409' && !str_contains(json_encode($body), 'private'), 'A conflict in free text keeps its text, got ' . json_encode($body));
[$code, $body] = $save(['success' => false, 'code' => 422, 'description' => 'SQL private detail', 'errors' => []]);
$check($code === 422 && $body['reason'] === 'invalid' && $body['field'] === null, 'A refused value in free text names no field');
[$code, $body] = $save(['success' => true, 'code' => 200, 'data' => true]);
$check($code === 200 && $body === ['success' => true, 'data' => []], 'A save confirmed without the settings is a save, got ' . json_encode($body));
[$code, $body] = $save(['success' => false, 'code' => 0, 'description' => 'Could not resolve host: private.example', 'errors' => []]);
$check($code === 502 && $body['code'] === 'NO_ANSWER' && !str_contains(json_encode($body), 'private'), 'No answer is said as such');
[$code, $body] = $save(['success' => false, 'code' => 403, 'description' => 'FORBIDDEN', 'errors' => []]);
$check($code === 403 && $body['reason'] === 'denied', 'A refused shop is said as such');

$client->calls = [];
[$code, $body] = $save(['success' => true, 'code' => 200, 'data' => []], 'wrong');
$check($code === 403 && $client->calls === [], 'Nothing is sent without the form proof');
[$code, $body] = $save(['success' => true, 'code' => 200, 'data' => ['settings' => ['timezone' => 'Europe/Brussels']]]);
$check($code === 200 && $body === ['success' => true, 'data' => ['settings' => ['timezone' => 'Europe/Brussels']]], 'A save is confirmed');
$check($client->calls === [['/panel/shops/2/webshop-settings', ['scope' => 'collect', 'settings' => [], 'slots' => ['collect' => []]]]], 'The form goes to the shop of the session, without the form proof');
// The same on the shop dashboard (services/ShopDashboard/webshop.php).
$dashboard = static function (int $code, ?array $data, string $path = 'mode', ?array $form = null) use ($client, $log): array {
    $client->response = ['code' => $code, 'type' => 'application/json', 'data' => $data];
    ShopDashboard::open($client, 2, null, $form ?? ['mode' => 'collect', 'actif' => false, 'jours' => [], 'delai' => 0, 'capacite' => 10, 'duree' => 60, 'creneaux' => []]);
    file_put_contents($log, '');
    $before = ini_set('error_log', $log);
    try { $answer = ShopDashboard::handle('POST', '/dashboard/boutique/' . $path); } finally { ini_set('error_log', (string) $before); }
    return [$answer, (string) file_get_contents($log)];
};
[$answer] = $dashboard(409, ['success' => false, 'description' => 'WEBSHOP_PICKUP_SLOT_IN_USE', 'errors' => $errors]);
$check(!$answer['ok'] && str_contains($answer['error'], '17:00–18:00') && str_contains($answer['error'], 'Croissant, Pains'), 'Dashboard: the slot and the products are named');
[$answer, $trace] = $dashboard(500, ['success' => false, 'description' => 'SQLSTATE private detail']);
$check(str_contains($answer['error'], 'HTTP 500') && !str_contains($answer['error'], 'private'), 'Dashboard: a server error gives its code only');
$check(str_contains($trace, '[Webshop settings]') && str_contains($trace, '500'), 'Dashboard: a server error leaves a trace');
[$answer] = $dashboard(503, ['success' => false, 'description' => 'WEBSHOP_SCHEMA_OUTDATED']);
$check(str_contains($answer['error'], 'HTTP 503 WEBSHOP_SCHEMA_OUTDATED'), 'Dashboard: the code word of TF Buddy goes with it, got ' . $answer['error']);
[$answer] = $dashboard(409, ['success' => false, 'description' => 'WEBSHOP_OTHER_CONFLICT']);
$check(str_contains($answer['error'], 'WEBSHOP_OTHER_CONFLICT'), 'Dashboard: a conflict without words gives its code');
[$answer, $trace] = $dashboard(409, ['success' => false, 'description' => 'SQLSTATE[23000] private@example.com']);
$check(str_contains($answer['error'], 'HTTP 409') && !str_contains($answer['error'], 'private') && str_contains($trace, '409'), 'Dashboard: a conflict in free text stays in the log, got ' . $answer['error']);
[$answer, $trace] = $dashboard(422, ['success' => false, 'description' => 'collect_slots']);
$check(str_contains($answer['error'], 'collect_slots') && $trace === '', 'Dashboard: a refused value names its field');
[$answer, $trace] = $dashboard(422, ['success' => false, 'description' => 'Slots of private@example.com overlap']);
$check(!str_contains($answer['error'], 'private') && str_contains($answer['error'], 'une valeur non valable') && str_contains($trace, 'overlap'), 'Dashboard: a refused value in free text stays in the log, got ' . $answer['error']);
[$answer] = $dashboard(422, ['success' => false, 'description' => 'Slots of private@example.com overlap', 'errors' => ['field' => 'collect_slots']]);
$check(!str_contains($answer['error'], 'private') && str_contains($answer['error'], 'collect_slots'), 'Dashboard: the field is named next to a free text, got ' . $answer['error']);
$client->calls = [];
[$answer] = $dashboard(200, ['success' => true], 'fuseau', ['fuseau' => 'Europe/Paris']);
$check($answer['ok'] === true && json_encode($client->calls) === '[["\\/panel\\/shops\\/2\\/webshop-settings",{"scope":"timezone","settings":{"timezone":"Europe\\/Paris"},"slots":{}}]]', 'Dashboard: the time zone is saved, got ' . json_encode($client->calls));
[$answer] = $dashboard(200, ['success' => true]);
$check($answer['ok'] === true, 'Dashboard: a save confirmed without the settings is a save');
[$answer] = $dashboard(403, ['success' => false, 'description' => 'FORBIDDEN']);
$check(($answer['refus'] ?? false) === true, 'Dashboard: a refused shop is said as such');
// The mailbox of the shop: only the fields left empty are named, and nothing is written.
$mailbox = ['active' => true, 'serveur' => 'smtp.example.test', 'port' => 465, 'chiffrement' => 'smtps', 'utilisateur' => 'shop@example.test', 'expediteur' => 'shop@example.test'];
foreach ([[[], 'Il faut le mot de passe SMTP.'], [['serveur' => ''], 'Il faut le serveur SMTP et le mot de passe SMTP.'], [['motdepasse' => 'secret', 'serveur' => ''], 'Il faut le serveur SMTP.'],
    [['serveur' => '', 'utilisateur' => '', 'expediteur' => ''], 'Il faut le serveur SMTP, le nom d’utilisateur, le mot de passe SMTP et l’adresse d’expédition.']] as [$change, $said]) {
    $client->calls = [];
    [$answer] = $dashboard(200, ['success' => true, 'data' => []], 'mail', $change + $mailbox);
    $check($answer['ok'] === false && $answer['error'] === $said && count($client->calls) === 1, 'Dashboard: the empty fields of the mailbox are named, got ' . json_encode($answer, JSON_UNESCAPED_UNICODE));
}
$client->calls = [];
[$answer] = $dashboard(200, ['success' => true, 'data' => ['configured' => true]], 'mail', $mailbox);
$check($answer['ok'] === true && count($client->calls) === 2, 'Dashboard: a mailbox that has its password is saved without it, got ' . json_encode($answer));
echo "PASS: webshop settings refusals: slot in use, refused value, server error, shop, form proof, save, shop dashboard\n";
