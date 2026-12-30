<?php
declare(strict_types=1);

/**
 * The Orders screen: only an office order is delivered. A webshop or counter order is collected at the shop, so it has
 * neither a delivery nor a round to place, even though TF Buddy hands back every order of the day as a candidate.
 */

$root = dirname(__DIR__, 2);
require_once $root . '/public/vendor/autoload.php';
require_once $root . '/core/ApiClient.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://orders-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

date_default_timezone_set('Europe/Brussels');
$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

$api = new class extends ApiClient {
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        return ['code' => 200, 'data' => [], 'type' => 'application/json'];
    }
};
ShopDashboard::open($api, 3, 7);

$date = '2026-12-31'; $now = $date . ' 07:00';
$order = static fn (int $id, string $hour, array $more = []): array => $more + ['id' => $id, 'id_client' => 100 + $id,
    'client' => ['id' => 100 + $id, 'surname' => 'Client'], 'pick_up_datetime' => $date . ' ' . $hour . ':00',
    'total_value' => 10.0, 'id_order_status' => 1, 'order_status' => 'new', 'fulfilment_mode' => 'collect'];
$raw = [
    $order(1, '08:00', ['is_webshop' => true]),
    $order(2, '09:00'),
    $order(3, '10:00', ['id_client_department' => 5, 'fulfilment_mode' => 'office']),
    $order(4, '11:00', ['is_webshop' => true, 'fulfilment_mode' => 'delivery']),
];
// TF Buddy counts every order of the day as one it could deliver, the collections included.
$toDeliver = [1 => true, 2 => true, 3 => true, 4 => true];
$tfb = ['auto' => false, 'bureauDe' => [], 'siteDe' => [], 'aLivrer' => $toDeliver, 'tourneesDemain' => []];

$day = SD\pcoJournee($raw, [], [], $date, $now, $tfb);
$byId = array_column($day['commandes'], null, 'id');
$check($byId[1]['canal'] === 'webshop' && !$byId[1]['livraison'] && !$byId[1]['sansTournee'], 'A webshop order is collected');
$check($byId[2]['canal'] === 'comptoir' && !$byId[2]['livraison'] && !$byId[2]['sansTournee'], 'A counter order is collected');
$check($byId[4]['canal'] === 'webshop' && !$byId[4]['sansTournee'], 'The channel decides, not the mode of the panel');
$check($byId[3]['canal'] === 'bureau' && $byId[3]['livraison'] && $byId[3]['sansTournee'], 'An office order is a delivery to place');
$check([$day['totaux']['livrer']['n'], $day['totaux']['retirer']['n'], $day['totaux']['sansTournee']] === [1, 3, 1],
    'The day: one to deliver, three to collect: ' . json_encode($day['totaux']));

// What the shop puts in a round by hand stays there, whatever the channel.
$round = [['id' => 7, 'nom' => 'LLN', 'depart' => '08:00', 'retour' => '12:00', 'livreur' => '', 'vehicule' => '', 'jours' => '1234567', 'bureaux' => []]];
$byHand = array_column(SD\pcoJournee($raw, $round, [2 => 7], $date, $now, $tfb)['commandes'], null, 'id');
$check($byHand[2]['tournee'] === 7 && $byHand[2]['mode'] === 'manuel', 'A counter order placed by hand keeps its round');

// Without TF Buddy, the round of the client only takes its office orders.
$auto = [['id' => 8, 'nom' => 'Auto', 'depart' => '08:00', 'retour' => '12:00', 'livreur' => '', 'vehicule' => '', 'jours' => '1234567',
    'bureaux' => [['client' => 102, 'nom' => 'Bureau A'], ['client' => 103, 'nom' => 'Bureau B']]]];
$alone = array_column(SD\pcoJournee($raw, $auto, [], $date, $now, [])['commandes'], null, 'id');
$check($alone[2]['tournee'] === null && !$alone[2]['sansTournee'], 'A counter order does not enter the round of its client');
$check($alone[3]['tournee'] === 8, 'The office order enters its round');

// The week counts as the day.
$period = SD\pcoPeriode($raw, [], [], '2026-12-28', '2027-01-03', $now, ['auto' => false, 'bureauDe' => [], 'siteDe' => [], 'aLivrer' => $toDeliver, 'roule' => [], 'noms' => []]);
$check([$period['totaux']['livrer']['n'], $period['totaux']['retirer']['n'], $period['totaux']['sansTournee']] === [1, 3, 1],
    'The week: one to deliver, three to collect: ' . json_encode($period['totaux']));

echo "PASS: $checks order delivery channel checks\n";
