<?php
declare(strict_types=1);

/** Clients › Entreprises B2B: twelve months of revenue from the invoices, VAT included (services/ShopDashboard/offices.php). */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
// Its own address: the readings kept by this test are never those of a real server.
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://b2b-revenue-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

$api = new class extends ApiClient {
    public array $calls = [];
    public array $codes = [];
    public array $invoices = [];
    public ?Closure $tickets = null;
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        $this->calls[] = $endpoint;
        $client = static fn (int $id, string $name, int $orders, float $revenue, ?string $last): array => ['id' => $id, 'company_name' => $name, 'orders_12m' => $orders, 'ca_12m' => $revenue, 'last_order_at' => $last, 'peppol_identifier' => ''];
        return ['code' => 200, 'data' => ['data' => [$client(1, 'Invoiced only', 0, 0, '2025-08-06'), $client(2, 'Orders only', 3, 210.5, '2026-09-15'),
            $client(3, 'Both', 4, 400, '2026-12-01'), $client(4, 'Nothing', 0, 0, null), $client(5, 'More orders than invoices', 9, 900, '2026-12-20')]]];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array {
            $this->calls[] = $path;
            if (preg_match('~/transactions\?date=(\d{4}-\d{2}-\d{2})~', $path, $m)) return ['success' => true, 'code' => 200, 'data' => ['data' => ($this->tickets)($m[1])]];
            $year = substr($path, -4);
            $code = $this->codes[$year] ?? 200;
            return ['success' => $code === 200, 'code' => $code, 'data' => $code === 200 ? ['data' => $this->invoices[$year] ?? []] : null];
        }, $endpoints);
    }
};
$id = 0;
$invoice = static function (int $client, string $date, float $value, ?float $after = null, int $shop = 3) use (&$id): array {
    return ['id' => ++$id, 'id_shop' => $shop, 'id_client' => $client, 'invoiced_date' => $date, 'invoice_value' => $value, 'invoice_value_after_corrections' => $after ?? $value];
};

// 1. The rule on its own, at a fixed day: twelve months, credit notes taken off, one shop.
ShopDashboard::open($api, 3, 7);
$rows = [$invoice(1, '2025-12-27', 1000), $invoice(1, '2025-12-28', 10), $invoice(1, '2026-12-28', 20.25), $invoice(1, '2026-12-29', 5000),
    $invoice(1, '2026-06-01', 100, 40), $invoice(1, '2026-06-02', 80, 0), $invoice(1, '2026-06-03', 70, null, 4), $invoice(0, '2026-06-03', 70), ['id' => 99, 'id_client' => 1, 'invoice_value' => 70]];
$sums = SD\pclFacturesParClient($rows, 3, '2025-12-28', '2026-12-28');
$check($sums === [1 => ['n' => 3, 'ca' => 70.25, 'dernier' => '2026-12-28', 'cycle' => 183, 'mois' => ['2025-12' => 1010.0, '2026-12' => 20.25, '2026-06' => 40.0]]], 'Twelve months, credit notes taken off, this shop only: ' . json_encode($sums));

$check(SD\pclMois('2026-12-28')[0] === '2025-12' && count(SD\pclMois('2026-12-28')) === 13 && SD\pclMois('2026-03-31')[12] === '2026-03', 'Thirteen months, up to the current one');

$check(SD\pclCycle(['2026-01-01', '2026-01-08', '2026-01-08', '2026-01-15', '2026-03-01']) === 7 && SD\pclCycle(['2026-01-01', '2026-01-08']) === null, 'Days between two purchases, the median; not from two of them');

// 1 bis. The months of a client without invoice: from the orders, only when they are all there.
$order = static fn (string $day, float $amount, int $status = 3): array => ['date' => $day, 'amount' => $amount, 'id_order_status' => $status];
$orders = [$order('2026-12-02 10:00:00', 30), $order('2026-12-01', 20), $order('2026-05-01', 9, 4), $order('2025-12-03', 7), $order('2025-11-30', 99)];
$check(SD\pclMoisCommandes($orders, 3, '2025-12-28', '2026-12-28') === ['2026-12' => 50.0, '2026-05' => 9.0, '2025-12' => 7.0], 'Every order of the window counted by TF Buddy');
$check(SD\pclMoisCommandes($orders, 2, '2025-12-28', '2026-12-28') === ['2026-12' => 50.0, '2025-12' => 7.0], 'TF Buddy leaves out the orders nobody collected: so do the months');
$check(SD\pclMoisCommandes($orders, 8, '2025-12-28', '2026-12-28') === null, 'Some orders are missing: no half-drawn line');

// 2. The list: the invoices when they weigh more, the orders otherwise, never the two added.
$today = date('Y-m-d'); $year = substr($today, 0, 4);
$api->invoices = [$year => [$invoice(1, $today, 150.5), $invoice(1, $today, 49.5), $invoice(3, $today, 650), $invoice(5, $today, 300)]];
$_GET = ['shop' => '3'];
$list = static function () use (&$answer): array { http_response_code(200); $answer = SD\ep_clients_entreprises(); return array_column($answer['entreprises'], null, 'id'); };
$c = $list();
$check($answer['facturesLues'] === true, 'The invoices were read');
$check([$c[1]['n12'], $c[1]['ca12'], $c[1]['origine'], $c[1]['dernier']] === [2, 200.0, 'factures', $today], 'A client who is only invoiced has a revenue');
$check([$c[2]['n12'], $c[2]['ca12'], $c[2]['origine'], $c[2]['dernier']] === [3, 210.5, 'commandes', '2026-09-15'], 'A client without invoice keeps the orders');
$check([$c[3]['ca12'], $c[3]['origine']] === [650.0, 'factures'] && [$c[5]['ca12'], $c[5]['origine']] === [900.0, 'commandes'], 'The larger of the two, never their sum');
$check($c[1]['mois'] === [substr($today, 0, 7) => 200.0] && $c[2]['mois'] === null && $answer['mois'] === SD\pclMois($today), 'The months of the invoices, with the list');
$check($c[4]['ca12'] === 0.0 && $c[4]['n12'] === 0, 'No purchase stays at zero');
$years = array_values(array_filter($api->calls, static fn ($p) => str_contains($p, '/invoices?date=')));
$check($years === ['/shops/3/invoices?date=' . ((int) $year - 2), '/shops/3/invoices?date=' . ((int) $year - 1), '/shops/3/invoices?date=' . $year], 'One read per year: ' . implode(' ', $years));

// 3. Kept a quarter of an hour; « relire » reads again.
$count = static fn (): int => count(array_filter($api->calls, static fn ($p) => str_contains($p, '/invoices?date=')));
$list(); $check($count() === 3, 'Kept from one page to the next');
$_GET['frais'] = '1'; $list(); $check($count() === 6, 'Read again on request');

// 4. A year without any invoice is not a failure; a year that cannot be read is said, and nothing half-read is kept.
$api->codes = [(string) ((int) $year - 1) => 404];
$check($list()[1]['ca12'] === 200.0 && $answer['facturesLues'] === true, 'A year without invoice (404) counts as empty');
$api->codes = []; $before = date('Y-m-d', strtotime($today . ' -12 months -1 day')); $api->invoices[substr($before, 0, 4)][] = $invoice(1, $before, 160);
$c = $list(); $check($c[1]['ca12'] === 200.0 && $c[1]['avant'] === 160.0, 'The twelve months before, apart: ' . json_encode($c[1]));
$api->codes = [(string) ((int) $year - 2) => 500];
$check($list()[1]['avant'] === null && $answer['facturesLues'] === true, 'The year before is only a comparison: not read, the revenue stays');
$api->codes = [$year => 500];
$c = $list();
$check($answer['facturesLues'] === false && $c[1]['ca12'] === 0.0 && $c[2]['ca12'] === 210.5, 'Invoices not read: the orders, and it is said');
unset($_GET['frais']); $api->codes = [];
$check($list()[1]['ca12'] === 200.0, 'The failure did not replace what was kept');

// 5. The radars: the tickets of the companies only, over ninety days, read by month.
$api->tickets = static fn (string $day): array => $day === $today ? [
    ['id' => 1, 'id_client' => 1, 'is_client_b2b' => 1, 'insert_timestamp' => "$day 09:00:00", 'total_gross_amount_after_discount' => 150, 'source' => 'pos', 'products' => [['id_product' => 7, 'quantity' => 2, 'total_gross_value_after_discount' => 90], ['id_product' => 9, 'quantity' => 50, 'total_gross_value_after_discount' => 60]]],
    ['id' => 2, 'id_client' => 2, 'is_client_b2b' => 1, 'insert_timestamp' => "$day 10:00:00", 'total_gross_amount_after_discount' => 450, 'source' => 'webshop', 'products' => []],
    ['id' => 3, 'id_client' => 8, 'is_client_b2b' => 0, 'insert_timestamp' => "$day 11:00:00", 'total_gross_amount_after_discount' => 30, 'source' => 'pos', 'products' => []]] : [];
$_GET = ['shop' => '3', 'id' => '1']; $left = [];
do { $p = ShopDashboard::handle('GET', '/dashboard/clients/profil'); $left[] = $p['aLire']; } while ($p['aLire'] > 0 && count($left) < 6);
$check($left === [59, 28, 0], 'Three requests for ninety days: ' . json_encode($left));
$a = $p['achats'];
$check($p['entreprises'] === 2 && $a['tickets'] === 1 && $a['panier'] === 150.0 && $a['panierMoyen'] === 300.0 && $a['canaux']['comptoir'] === 1 && array_sum($a['parJour']) === 1, 'The companies only: ' . json_encode($p));
$check($a['euros'] === true && array_column($a['produits'], 'v') === [90.0, 60.0] && $a['parts']['autre'] === 100, 'The products by amount, not by quantity; what has no category is said: ' . json_encode($a));
$check($p['places'] === ['frequence' => [100, 100], 'panier' => [50, 75], 'gamme' => [100, 100]], 'The place among the companies: ' . json_encode($p['places']));
$check(array_map(SD\companyNeed(...), ['Viennoiseries', 'Pains spéciaux', 'Sandwichs', 'Plateaux sandwichs', 'Boissons chaudes', 'Tartes', '', 'Divers'], ['Pain au chocolat', 'Gris', 'Club', '', '', '', 'Baguette', 'Sac'])
    === ['petitdej', 'pain', 'lunch', 'plateaux', 'boissons', 'desserts', 'pain', null], 'What a company buys for');
$bought = SD\companyPurchases([$today => ['b' => [[1, 5, '09:00', 100.0, null, [1 => 1, 2 => 30], [1 => 75.0, 2 => 25.0]]]]], [1 => ['Plateau', 'Plateaux'], 2 => ['Croissant', 'Viennoiseries']]);
$check(SD\companyShares($bought[5]) === ['petitdej' => 25, 'lunch' => 0, 'plateaux' => 75, 'pain' => 0, 'desserts' => 0, 'boissons' => 0, 'autre' => 0], 'Shares of the amount');
$_GET['id'] = '4'; $check(ShopDashboard::handle('GET', '/dashboard/clients/profil')['achats'] === null, 'A company without ticket is said');
[$days] = SD\dayBaskets(3, $today, $today); $check(array_column($days[$today]['c'], 1) === [8], 'Fidélité still leaves the companies out');

$_GET = ['shop' => '3', 'client' => '8']; $f = ShopDashboard::handle('GET', '/fidelite/client');
$check($f['tk'] === 1 && $f['eur'] === 30.0 && $f['moments']['midi'] + $f['moments']['matin'] === 1 && $f['canaux']['comptoir'] === 1 && array_sum($f['parJour']) === 1 && $f['articles'] === [] && count($f['tickets']) === 1, 'The page of a private client keeps its habits: ' . json_encode($f));

echo "PASS: $checks checks\n";
