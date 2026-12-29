<?php
declare(strict_types=1);

/** The confirmation e-mail of a webshop order: its state on the order, and sending it again (docs/integrations/order-confirmation-email-api.md). */

$root = dirname(__DIR__, 2);
require_once $root . '/public/vendor/autoload.php';
require_once $root . '/core/ApiClient.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://confirmation-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

date_default_timezone_set('Europe/Brussels');
$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

$api = new class extends ApiClient {
    public array $answer = [200, []];
    public array $calls = [];
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        $this->calls[] = [$method, $endpoint, $body];
        return ['code' => $this->answer[0], 'data' => $this->answer[1], 'type' => 'application/json'];
    }
};
ShopDashboard::open($api, 3, 7);

// 1. The state on the order.
$order = static fn (array $more): ?array => SD\pcoNormaliser($more + ['id' => 5, 'pick_up_datetime' => '2026-12-29 10:00:00', 'is_webshop' => 1, 'id_order_status' => 1], '2026-12-29 08:00');
$state = static fn (mixed $c, array $more = []): ?array => $order($more + ['confirmation_email' => $c])['confirmation'];
$check($order([])['confirmation'] === null, 'TF Buddy says nothing yet: nothing is shown');
foreach (['sent', [], ['status' => 'opened'], ['status' => ['sent']], null] as $odd) $check($state($odd) === null, 'What is not understood is not shown');
$check($state(['status' => 'sent'], ['is_webshop' => 0]) === null, 'An order of the counter has none');
$check($state(['status' => 'sent', 'to' => 'lea@example.be', 'sent_at' => '2026-12-28T23:05:00Z', 'attempts' => 1, 'can_resend' => true])
    === ['etat' => 'envoyee', 'a' => 'lea@example.be', 'le' => '2026-12-29 00:05', 'raison' => null, 'renvoyer' => true], 'Sent, in the time of the shop');
$check($state(['status' => 'pending'])['etat'] === 'attente' && $state(['status' => 'none'])['etat'] === 'aucune', 'Waiting, none');
$check($state(['status' => 'sent', 'sent_at' => 'demain'])['le'] === null && $state(['status' => 'sent', 'sent_at' => ['x']])['le'] === null, 'A date that is none is left out');
$check($state(['status' => 'sent', 'can_resend' => 'false'])['renvoyer'] === false, 'Only a real yes opens « Renvoyer »');
foreach (['recipient_refused' => 'adresse', 'mailbox_refused' => 'mot de passe', 'mailbox_off' => 'webshop', 'server_unreachable' => 'répond'] as $code => $word)
    $check(str_contains((string) $state(['status' => 'failed', 'last_error' => $code])['raison'], $word), 'The reason in plain words: ' . $code);
$secret = $state(['status' => 'failed', 'last_error' => '535 login halle@example.be / S3cret refused']);
$check($secret['etat'] === 'echec' && !str_contains(json_encode($secret), 'S3cret'), 'The raw answer of a mail server never reaches the screen');

// 2. Sending it again.
$send = static function (array $body, array $answer) use ($api): array {
    http_response_code(200); $api->calls = []; $api->answer = $answer; $_GET = [];
    ShopDashboard::open($api, 3, 7, $body);
    $r = ShopDashboard::handle('POST', '/dashboard/commandes/confirmation');
    return [http_response_code(), $r];
};
$body = ['shop' => 3, 'commande' => 5];
[$code, $r] = $send($body, [200, ['confirmation_email' => ['status' => 'sent', 'to' => 'lea@example.be', 'sent_at' => '2026-12-29T09:00:00Z', 'can_resend' => false]]]);
$check($code === 200 && $r['ok'] === true && $r['confirmation']['etat'] === 'envoyee' && $r['confirmation']['le'] === '2026-12-29 10:00', 'Sent again, with its new state');
$check(count($api->calls) === 1 && $api->calls[0][0] === 'POST' && $api->calls[0][1] === '/panel/shops/3/franchise/orders/5/confirmation-email', 'One call, on the shop of the session');
[$code, $r] = $send($body, [200, []]); $check($code === 200 && $r['ok'] === true && $r['confirmation'] === null, 'Without a state, the day is read again');
[$code, $r] = $send($body, [429, ['retry_after' => 42]]); $check($code === 429 && str_contains($r['error'], '42 secondes'), 'Too soon: how long to wait');
[$code, $r] = $send($body, [0, null]); $check($code >= 400 && !empty($r['error']), 'No answer is not a success');
[$code] = $send($body, [404, null]); $check($code >= 400, 'No such route yet: refused');
$send(['shop' => 4] + $body, [200, []]); $check(str_starts_with($api->calls[0][1], '/panel/shops/3/'), 'Always the shop of the session, whatever the browser says');
[$code] = $send(['shop' => 3], [200, []]); $check($code === 422 && $api->calls === [], 'An order is needed');

// 3. The line of the settings: does the shop send the messages of its webshop itself?
$line = static function (array $answer) use ($api): array { $api->answer = $answer; $api->calls = []; return SD\bmConfirmations(3); };
$on = ['enabled' => 1, 'configured' => true, 'host' => 'ssl0.ovh.net', 'username' => 'halle@example.be', 'from_email' => 'halle@example.be', 'updated_at' => '2026-12-01'];
$check($line([200, $on]) === ['ok' => true, 'adresse' => 'halle@example.be'], 'On, with its address');
$check($api->calls === [['GET', '/panel/shops/3/webshop-mail-settings', null]], 'One reading');
$check($line([200, ['enabled' => 0] + $on])['ok'] === false && $line([200, []])['ok'] === false && $line([200, ['configured' => false] + $on])['ok'] === false, 'Off, never filled in, or without its password');
$check($line([500, null])['ok'] === null && $line([403, null])['ok'] === null, 'Not read is not « off »');

echo "PASS: $checks order confirmation checks\n";
