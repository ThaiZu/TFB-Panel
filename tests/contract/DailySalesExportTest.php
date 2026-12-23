<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/core/functions.php';
use App\User\Controllers\Document\SalesReportController;
use App\User\Core\ApiClient;
use App\User\Repositories\Report\DailySalesExportRepository;
use App\User\Services\Report\DailySalesExportService;
use App\User\Services\Report\DailySalesWorkbook;
use App\User\Services\Report\SalesExportStore;

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) throw new RuntimeException($message);
    $checks++;
};
/** Every file of a workbook, read from the ZIP bytes. */
$unzip = static function (string $bytes): array {
    $files = [];
    for ($at = 0; substr($bytes, $at, 4) === "PK\x03\x04";) {
        $h = unpack('vversion/vflags/vmethod/vtime/vdate/Vcrc/Vpacked/Vsize/vname/vextra', substr($bytes, $at + 4, 26));
        $content = gzinflate(substr($bytes, $at + 30 + $h['name'], $h['packed']));
        if (crc32($content) !== $h['crc']) throw new RuntimeException('Broken archive');
        $files[substr($bytes, $at + 30, $h['name'])] = $content;
        $at += 30 + $h['name'] + $h['packed'];
    }
    return $files;
};

// Fictitious sales, with the row shapes of the API.
class DailySalesApi extends ApiClient
{
    public array $answers = [];
    public array $read = [];
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        $out = [];
        foreach ($endpoints as $key => $endpoint) {
            $this->read[] = $endpoint;
            $data = $this->answers[strtok($endpoint, '?') . (str_contains($endpoint, '/transactions?') ? '?' . parse_url($endpoint, PHP_URL_QUERY) : '')] ?? null;
            $out[$key] = ['success' => is_array($data) && !isset($data['description']), 'data' => is_array($data) ? $data : null, 'code' => is_array($data) && !isset($data['description']) ? 200 : (is_int($data) ? $data : 404)];
        }
        return $out;
    }
}
$day = DailySalesExportService::shiftDay(date('Y-m-d'), -3);
$before = DailySalesExportService::shiftDay($day, -7);
$product = static fn (int $id, string $name, string $category, array $groups, float $price, ?string $cost, int $vat) => ['id' => $id, 'name' => $name, 'category_name' => $category,
    'category' => ['name' => $category, 'groups' => $groups], 'is_divisible' => 0, 'portion_size' => '1', 'portion_price_gross' => (string)$price, 'portion_price_net' => (string)($price / (1 + $vat / 100)), 'recipe_cost_net' => $cost, 'tax_value_percent' => $vat];
$api = new DailySalesApi();
$tickets = [
    ['id' => 501, 'id_shop' => 3, 'ticket_key' => 'T501', 'insert_time' => "$day 11:40:00", 'total_gross_amount_after_discount' => '12.70', 'id_payment_type' => 2, 'id_employee' => 7, 'id_device' => 1,
        'id_client' => 900, 'client_name' => 'Bureau Delta SRL', 'is_client_b2b' => 1, 'discount_total_value' => '0.50', 'client_email' => 'compta@delta.test', 'client_phone' => '+32470000000'],
    ['id' => 500, 'id_shop' => 3, 'ticket_key' => 'T500', 'insert_time' => "$day 07:05:00", 'total_gross_amount_after_discount' => '5.30', 'id_payment_type' => 1, 'id_employee' => 7, 'id_device' => 1],
    ['id' => 502, 'id_shop' => 3, 'ticket_key' => 'T502', 'insert_time' => "$day 11:55:00", 'total_gross_amount_after_discount' => '8.00', 'id_payment_type' => 1, 'id_employee' => 145, 'id_device' => 2, 'id_client' => 31, 'client_name' => 'Camille Exemple', 'is_client_b2b' => 0],
    ['id' => 999, 'id_shop' => 4, 'ticket_key' => 'OTHER', 'insert_time' => "$day 11:56:00", 'total_gross_amount_after_discount' => '1000', 'id_payment_type' => 1],
];
$complete = [
    "/shops/3/transactions?date=$day" => ['data' => $tickets],
    "/shops/3/transactions?date=$before" => ['data' => [['id' => 400, 'total_gross_amount_after_discount' => '20.00'], ['id' => 401, 'total_gross_amount_after_discount' => '0']]],
    '/shops/3/statistics/daily-summary' => ['correction_financials' => ['gross' => ['sales_before_corrections' => '26.00']]],
    '/shops/3/employees' => [['id' => 7, 'display_name' => 'Lina K.']],
    '/shops/3/sales-corrections' => ['data' => ['items' => [
        ['id' => 1, 'created_at' => "$day 15:10:00", 'original_ticket_key' => 'T500', 'gross_delta' => '-1.40', 'id_refund_payment_type' => 1, 'status' => 'SETTLED', 'reason' => 'croissant tombé'],
        ['id' => 2, 'created_at' => "$day 16:00:00", 'original_ticket_key' => 'T501', 'gross_delta' => '-3', 'id_refund_payment_type' => 2, 'status' => 'CANCELLED']]]],
    '/shops/3/products/available' => [$product(10, 'Croissant', 'Viennoiseries', [['name' => 'Boulangerie'], ['name' => 'Matin']], 1.4, '0.40', 6), $product(11, 'Cappuccino', 'Boissons', [], 2.5, '0.60', 12)],
    '/shops/3/statistics/sales/product-category-groups' => [['product_id' => 20, 'category_name' => 'Tartes', 'group_name' => 'Pâtisserie']],
    '/transactions/500' => ['data' => ['id' => 500, 'id_shop' => 3, 'products' => [
        ['id_product' => 10, 'product_name' => 'Croissant', 'quantity' => '2', 'unit_gross_price' => '1.40', 'total_gross_value_after_discount' => '2.80', 'item_tax_perc' => 6],
        ['id_product' => 11, 'product_name' => 'Cappuccino', 'product_portion_label' => 'Grand', 'quantity' => '1', 'unit_gross_price' => '2.50', 'total_gross_value_after_discount' => '2.50']]]],
    '/transactions/501' => ['id' => 501, 'id_shop' => 3, 'products' => [
        ['id_product' => 20, 'product_name' => '=Tarte; "maison"', 'quantity' => '1', 'unit_gross_price' => '13.20', 'item_discount_value' => '0.50', 'total_gross_value_after_discount' => '12.70', 'item_tax_perc' => 6]]],
    // 502: its lines cannot be read.
];
$api->answers = $complete;
$directory = sys_get_temp_dir() . '/sales-export-test-' . bin2hex(random_bytes(6));
register_shutdown_function(static function () use ($directory): void {
    array_map('unlink', glob("$directory/*") ?: []);
    if (is_dir($directory)) rmdir($directory);
});
$service = new DailySalesExportService(new DailySalesExportRepository($api), new SalesExportStore($directory));
$read = static function (array $period, array $labels) use ($service): ?array {
    foreach ($period as $day) $service->readDay(3, 'key', $period, $day);
    return $service->sales(3, 'key', $period, $labels, true);
};
$labels = loadTranslations('page', 'fr', 'report');
$sales = $read([$day], $labels);
$summary = $sales['summary'];

$check(array_column($sales['tickets'], 'key') === ['T500', 'T501', 'T502'], 'Tickets of this shop only, by time');
$check(!in_array('/transactions/999?include=products', $api->read, true), 'A ticket of another shop is not read');
$check($summary['gross'] === 26.0 && $summary['reconciled'] && $summary['difference'] === 0.0, 'Total matches the register report');
$check($summary['withoutLines'] === 1 && $summary['net'] === null && $sales['tickets'][2]['items'] === null && $sales['tickets'][2]['gross'] === 8.0, 'Unread lines are unknown, not zero');
$check($sales['tickets'][2]['seller'] === 'Vendeur n° 145' && $sales['sellers'][0]['name'] === 'Lina K.', 'Sellers');
$check($summary['change'] === 0.3 && $summary['ticketsBefore'] === 2 && $summary['busiestHour'] === '11:00 – 12:00', 'Week before and busiest hour');
$check(array_column($sales['customers'], 'type') === ['business', 'private', 'counter'], 'Customers in order');
$check(count($sales['corrections']) === 1 && $sales['corrections'][0]['amount'] === 1.4 && $sales['corrections'][0]['refund'] === 'Espèces', 'Settled corrections only');
$sold = array_column($sales['products'], null, 'name');
$check(abs($sold['Croissant']['cost'] - 0.8) < 1e-9 && $sold['Croissant']['family'] === 'Boulangerie', 'Recipe cost and family');
$check($sold['Cappuccino · Grand']['family'] === 'Autres' && abs($sold['Cappuccino · Grand']['net'] - 2.5 / 1.12) < 1e-9, 'Portion, missing family, VAT of the catalogue');
$check($sold['=Tarte; "maison"']['cost'] === null && $sold['=Tarte; "maison"']['category'] === 'Tartes', 'Withdrawn product: category of the statistics, unknown cost');

$reference = loadTranslations('page', 'fr', 'report');
$keys = array_values(array_filter(array_keys($reference), static fn ($key) => str_starts_with($key, 'dse_')));
foreach (['fr', 'nl', 'en', 'it', 'pl'] as $language) {
    $texts = loadTranslations('page', $language, 'report');
    foreach ($keys as $key) {
        $check(is_string($texts[$key] ?? null) && $texts[$key] !== '', "$language: $key");
        preg_match_all('/\{\w+\}|\|/', $texts[$key], $found);
        preg_match_all('/\{\w+\}|\|/', $reference[$key], $expected);
        sort($found[0]); sort($expected[0]);
        $check($found[0] === $expected[0], "$language: placeholders and columns of $key");
    }
    $workbook = new DailySalesWorkbook($texts, '€', $language);
    $localized = $read([$day], $texts);
    $files = $unzip($workbook->xlsx($localized, "L’Atelier & <Test>"));
    $check(count(preg_grep('~^xl/worksheets/~', array_keys($files))) === 11, "$language: eleven sheets");
    foreach ($files as $name => $content) $check((new DOMDocument())->loadXML($content), "$language: XML of $name");
    $all = implode('', $files) . $workbook->csv($localized);
    $check(!str_contains($all, 'delta.test') && !str_contains($all, '470000000'), "$language: no customer contact details");
    $check(!preg_match('/\{\w+\}/', $all), "$language: no placeholder left");
    foreach ($workbook->sheets($localized, 'Test') as $sheet) {
        $check(mb_strlen($sheet['name']) <= 31 && count($sheet['headers']) <= count($sheet['widths']), "$language: {$sheet['name']}");
        foreach ([...$sheet['rows'], $sheet['total'] ?? $sheet['headers']] as $row) $check(count($row) === count($sheet['headers']), "$language: columns of {$sheet['name']}");
    }
}
$workbook = new DailySalesWorkbook($labels, '€', 'fr');
$csv = $workbook->csv($sales);
$check(str_starts_with($csv, "\u{FEFF}N° ticket;Heure;") && str_contains($csv, ';2,8;') && str_contains($csv, '"\'=Tarte; ""maison"""'), 'CSV: BOM, decimal comma, no formula');
$check($workbook->filename('L’Atelier By Gosselies', ['2026-12-15'], 'xlsx') === 'Ventes-Gosselies-2026-12-15.xlsx' && $workbook->filename("L'Atelier By Gosselies", ['2026-12-15', '2026-12-16', '2026-12-17'], 'csv') === 'Lignes-Gosselies-2026-12-15_2026-12-17.csv', 'File names');

$api->answers = array_diff_key($complete, ['/shops/3/sales-corrections' => 1, '/shops/3/statistics/daily-summary' => 1]);
$partial = $read([$day], $labels);
$text = implode('', $unzip($workbook->xlsx($partial, 'Test')));
$check($partial['corrections'] === null && str_contains($text, 'n’ont pas pu être lues') && !str_contains($text, 'Aucune correction') && str_contains($text, 'rapport de caisse illisible'), 'Unread is not none');

// What stays on the server between two requests: no contact details, files of the owner only, an hour at most.
$kept = glob("$directory/*");
$check(count($kept) === 1 && (fileperms($kept[0]) & 0077) === 0 && !preg_match('/delta\.test|470000000/', gzuncompress(file_get_contents($kept[0]))), 'Kept day');
$store = new SalesExportStore($directory);
$store->put('other', $day, ['a' => 1]);
$check($store->get('other', $day) === ['a' => 1] && $store->get('another', $day) === null, 'Kept by key');
foreach (glob("$directory/*") as $file) touch($file, time() - 3601);
$check($store->get('other', $day) === null && glob("$directory/*") === [], 'Forgotten after an hour');

// A period: the day before the busy one is closed, the day after has one ticket.
$closed = DailySalesExportService::shiftDay($day, -1);
$next = DailySalesExportService::shiftDay($day, 1);
$period = DailySalesExportService::period($closed, $next, date('Y-m-d'));
$check($period === [$closed, $day, $next] && DailySalesExportService::daysBack(1) === 7 && DailySalesExportService::daysBack(7) === 7 && DailySalesExportService::daysBack(8) === 14 && DailySalesExportService::daysBack(31) === 35, 'Period and comparison');
$api->answers = $complete + [
    "/shops/3/transactions?date=$closed" => ['data' => []],
    '/shops/3/transactions?date=' . DailySalesExportService::shiftDay($closed, -7) => ['data' => []],
    "/shops/3/transactions?date=$next" => ['data' => [['id' => 600, 'id_shop' => 3, 'ticket_key' => 'T600', 'insert_time' => "$next 08:30:00", 'total_gross_amount_after_discount' => '1.40', 'id_payment_type' => 1, 'id_employee' => 7, 'id_client' => 900, 'client_name' => 'Bureau Delta SRL', 'is_client_b2b' => 1]]],
    '/shops/3/transactions?date=' . DailySalesExportService::shiftDay($next, -7) => ['data' => [['id' => 410, 'total_gross_amount_after_discount' => '5.00']]],
    '/transactions/600' => ['id' => 600, 'id_shop' => 3, 'products' => [['id_product' => 10, 'product_name' => 'Croissant', 'quantity' => '1', 'unit_gross_price' => '1.40', 'total_gross_value_after_discount' => '1.40', 'item_tax_perc' => 6]]],
];
// The till report is asked by day; the double answers by path, so each day gets its own here.
$registers = [$closed => '0', $day => '26.00', $next => '3.40'];
foreach ($period as $one) {
    $api->answers['/shops/3/statistics/daily-summary'] = ['correction_financials' => ['gross' => ['sales_before_corrections' => $registers[$one]]]];
    $service->readDay(3, 'key', $period, $one);
}
$sales = $service->sales(3, 'key', $period, $labels);
$summary = $sales['summary'];
$check($summary['gross'] === 27.4 && $summary['register'] === 29.4 && !$summary['reconciled'] && $summary['differences'] === [$next => -2.0], 'Total of the period, the day that differs is named');
$check($summary['grossBefore'] === 25.0 && $summary['ticketsBefore'] === 3, 'Same weekdays before');
$check(array_column($sales['tickets'], 'key') === ['T500', 'T501', 'T502', 'T600'] && count($sales['corrections']) === 1, 'By day, then by time; a correction is counted once');
$delta = array_column($sales['customers'], null, 'id')[900];
$check($delta['tickets'] === 2 && $delta['last'] === "$next 08:30" && array_column($sales['products'], null, 'name')['Croissant']['quantity'] === 3.0, 'Grouped over the period');
$files = $unzip($workbook->xlsx($sales, 'Test'));
$serial = (int)round((strtotime("$day UTC") - strtotime('1899-12-30 UTC')) / 86400);
$check(str_contains($files['xl/worksheets/sheet2.xml'], '<c r="A4" s="14"><v>' . $serial . '</v></c>') && str_contains($files['xl/worksheets/sheet2.xml'], '>Date<'), 'Tickets start with a real date');
$sheets = $workbook->sheets($sales, 'Test');
foreach ($sheets as $sheet) {
    $check(count($sheet['headers']) <= count($sheet['widths']), "Period: {$sheet['name']}");
    foreach ([...$sheet['rows'], $sheet['total'] ?? $sheet['headers']] as $row) $check(count($row) === count($sheet['headers']), "Period: columns of {$sheet['name']}");
}
$check($sheets[1]['formats'][11] === 'money' && $sheets[1]['total'][11] === 27.4 && $sheets[2]['formats'][12] === 'rate', 'Formats and totals follow the date column');
$check(str_contains($files['xl/worksheets/sheet1.xml'], '(−2,00 €)') && !str_contains(implode('', $files), 'ce jour-là'), 'Texts of a period');
$csv = $workbook->csv($sales);
$check(str_starts_with($csv, "\u{FEFF}Date;N° ticket;") && str_contains($csv, "\r\n$next;T600;08:30;"), 'CSV of a period');
$count = count($api->read);
$service->sales(3, 'key', $period, $labels);
$check(count($api->read) === $count + 2, 'A second file does not read the tickets again');
$missing = static function (int $shop, string $key, array $period) use ($service, $labels): int {
    try { $service->sales($shop, $key, $period, $labels); } catch (RuntimeException $e) { return $e->getCode(); }
    return 0;
};
$check($missing(4, 'key', $period) === 409 && $missing(3, 'stranger', $period) === 409 && $missing(3, 'key', [$day, $next]) === 409, 'Another shop, session or period has nothing');
unset($api->answers['/shops/3/sales-corrections'], $api->answers['/shops/3/transactions?date=' . DailySalesExportService::shiftDay($next, -7)]);
$sales = $read($period, $labels);
$check($sales['corrections'] === null && count($sales['summary']['unreadCorrections']) === 3 && $sales['summary']['grossBefore'] === null, 'Unread days: no partial comparison, no partial corrections');
$check(str_contains(implode('', $unzip($workbook->xlsx($sales, 'Test'))), 'Corrections de vente illisibles'), 'Unread corrections are said');

// The orders of the period: with a ticket of the period, of another day, unreadable or none.
$order = static fn (int $id, string $planned, array $more = []) => $more + ['id' => $id, 'id_shop' => 3, 'id_client' => 31, 'pick_up_datetime' => $planned, 'id_order_status' => 1, 'order_status' => 'new', 'is_webshop' => false, 'total_value' => 10,
    'client' => ['id' => 31, 'name' => 'Camille', 'surname' => 'Exemple', 'email' => 'camille@delta.test', 'phone' => '+32470000000', 'can_deferral' => 0]];
$api->answers = $complete + ['/shops/3/client-orders' => ['data' => [
    $order(9, "$day 16:00:00", ['total_value' => 5.3, 'id_transaction' => 500]),
    $order(8, "$day 08:00:00", ['id_transaction' => 450, 'id_payment_type' => 0, 'id_client' => 900, 'client' => ['company_name' => 'Bureau Delta SRL', 'is_b2b' => 1]]),
    $order(7, "$day 09:00:00", ['total_value' => 27.5, 'products' => [['name' => 'Tarte aux pommes', 'quantity' => '2.000', 'product_portion_type' => 'ONE_HALF', 'unit_gross_price' => '11.90', 'item_discount_value' => '0.00', 'total_gross_value_after_discount' => '23.80'],
        ['name' => 'Fromage', 'quantity' => '1.000', 'weight_grams' => 250, 'unit_gross_price' => '4.20', 'item_discount_value' => '0.50', 'total_gross_value_after_discount' => '3.70']]]),
    $order(6, "$day 10:00:00", ['id_transaction' => 451, 'id_payment_type' => 0, 'order_status' => 'unpicked', 'id_order_status' => 4]),
    $order(5, "$day 11:00:00", ['is_webshop' => true, 'payment_status' => 'pending']),
    $order(4, "$day 12:00:00", ['is_webshop' => true, 'payment_status' => 'paid']),
    $order(3, "$day 13:00:00", ['non_collection_id_reason' => 2]),
    $order(2, "$day 13:00:00", ['id_shop' => 4]),
    $order(1, "$next 13:00:00"),
]], '/transactions/450' => ['id' => 450, 'id_shop' => 3, 'ticket_key' => 'T450', 'insert_timestamp' => "$before 10:00:00", 'deferral_payment' => 1, 'id_payment_type' => 0, 'products' => []]];
$api->read = [];
$sales = $read([$day], $labels);
$orders = array_column($sales['orders'], null, 'id');
$check(array_keys($orders) === [8, 7, 6, 5, 4, 9], 'Orders of this shop and period, not cancelled, by time');
$check(array_column($orders, 'state', 'id') === [8 => 'Remise', 7 => 'Nouvelle', 6 => 'Pas retirée', 5 => 'Paiement en attente', 4 => 'Remise', 9 => 'Remise'], 'States of the orders');
$check(array_column($orders, 'paid', 'id') === [8 => 'Différé', 7 => 'Non', 6 => '—', 5 => 'Non', 4 => 'Oui', 9 => 'Oui'] && $workbook->sheets($sales, 'Test')[8]['rows'][0][7] === 'Différé', 'Paid, not paid, deferred or unknown');
$check([$orders[8]['ticket'], $orders[8]['ticketDay'], $orders[8]['payment'], $orders[8]['customer'], $orders[8]['typeLabel']] === ['T450', $before, 'Différé', 'Bureau Delta SRL', 'Entreprise'], 'Ticket of another day');
$check([$orders[9]['ticket'], $orders[9]['ticketDay'], $orders[9]['payment']] === ['T500', $day, 'Espèces'] && count(preg_grep('~/transactions/500~', $api->read)) === 1, 'Ticket of the period, not read again');
$check([$orders[6]['ticket'], $orders[6]['ticketDay'], $orders[6]['payment'], $orders[6]['hasTicket']] === ['—', null, '—', true], 'Unread ticket');
$check($orders[7]['ticket'] === null && $orders[7]['payment'] === null && $orders[4]['payment'] === 'Webshop' && !$orders[4]['hasTicket'], 'No ticket');
$check($sales['summary']['gross'] === 26.0 && count($sales['tickets']) === 3, 'Orders do not change the sales');
$sheet = $workbook->sheets($sales, 'Test')[8];
$check($sheet['name'] === 'Commandes' && $sheet['total'][11] === 72.8 && $sheet['after'][0]['values'][0] === 'Avec un ticket (3) : déjà dans les ventes' && $sheet['after'][0]['values'][11]['value'] === 25.3 && $sheet['after'][1]['values'][11]['value'] === 47.5, 'Totals of the orders');
foreach ([...$sheet['rows'], $sheet['total'], $sheet['after'][0]['values']] as $row) $check(count($row) === count($sheet['headers']) && count($row) === count($sheet['widths']), 'Columns of the orders');
$check($sheet['rows'][1][12] === '2 × Tarte aux pommes · 1/2, 1 × Fromage · 250 g' && $sheet['rows'][0][12] === '—' && count(preg_grep('~client-orders.*include=products~', $api->read)) === 1, 'Products in the orders');
$ordered = $workbook->sheets($sales, 'Test')[9];
$check(array_column($ordered['rows'], 0) === [7, 7] && $ordered['rows'][0][4] === 'Non' && $ordered['rows'][0][5] === 'Tarte aux pommes · 1/2' && $ordered['total'][6] === 3.0 && $ordered['total'][8] === 0.5 && $ordered['total'][9] === 27.5, 'One row per ordered product');
foreach ([...$ordered['rows'], $ordered['total']] as $row) $check(count($row) === count($ordered['headers']) && count($row) === count($ordered['widths']), 'Columns of the ordered products');
$check(!preg_match('/delta\.test|470000000/', implode('', $unzip($workbook->xlsx($sales, 'Test')))), 'Orders: no contact details');
// The same products of several orders are added up, by category; portions and weights stay apart.
$items = static fn (array ...$rows) => ['products' => array_map(static fn ($row) => ['id_product' => $row[0], 'name' => $row[1], 'quantity' => $row[2]] + ($row[3] ?? []), $rows)];
$cumulated = [$order(31, "$day 09:00:00", $items([10, 'Croissant', '2.000'], [20, 'Tarte', '1.000'], [99, 'Bûche', '1.000'])),
    $order(32, "$day 10:00:00", $items([10, 'Croissant', '3.000'], [20, 'Tarte', '2.000', ['product_portion_type' => 'ONE_HALF']], [11, 'Cappuccino', '1.500'])),
    $order(33, "$day 11:00:00", $items([10, 'Croissant', '50.000']) + ['non_collection_id_reason' => 2])];
$api->answers['/shops/3/client-orders'] = ['data' => $cumulated];
$sheet = $workbook->sheets($read([$day], $labels), 'Test')[10];
$check($sheet['name'] === 'Cumul produits commandés' && $sheet['headers'] === ['Catégorie', 'Produit', 'Quantité'] && $sheet['rows'] === [['Boissons', 'Cappuccino', 1.5], ['Sans catégorie', 'Bûche', 1.0],
    ['Tartes', 'Tarte', 1.0], ['Tartes', 'Tarte · 1/2', 2.0], ['Viennoiseries', 'Croissant', 5.0]] && $sheet['total'] === ['Total', null, 10.5], 'Ordered products added up by category');
$api->answers['/shops/3/client-orders'] = ['status' => 'error', 'description' => 'NO_ORDERS_FOR_PICKUP_DATE'];
$check(str_contains(implode('', $unzip($workbook->xlsx($read([$day], $labels), 'Test'))), 'Aucune commande prévue'), 'No orders');
$api->answers['/shops/3/client-orders'] = 503;
$sales = $read([$day], $labels);
$check($sales['orders'] === null && str_contains(implode('', $unzip($workbook->xlsx($sales, 'Test'))), 'Les commandes n’ont pas pu être lues'), 'Unread orders are not "none"');
$count = count($api->read);
$service->sales(3, 'key', [$day], $labels);
$check(!preg_grep('~client-orders~', array_slice($api->read, $count)), 'The CSV does not read the orders');

// From today on: orders only, nothing to read by day. A paid order is not handed over before its day.
$today = date('Y-m-d');
$ahead = DailySalesExportService::shiftDay($today, 60);
$api->answers = $complete + ['/shops/3/client-orders' => ['data' => [
    $order(21, "$day 09:00:00", ['is_webshop' => true, 'payment_status' => 'paid']),
    $order(22, "$ahead 09:00:00", ['is_webshop' => true, 'payment_status' => 'paid', 'total_value' => 40]),
    $order(23, "$today 23:30:00", ['id_transaction' => 450, 'id_payment_type' => 2, 'order_status' => 'in_production', 'id_order_status' => 5]),
]], '/transactions/450' => ['id' => 450, 'id_shop' => 3, 'ticket_key' => 'T450', 'insert_timestamp' => "$before 10:00:00", 'id_payment_type' => 2, 'products' => []]];
$api->read = [];
$period = DailySalesExportService::period($today, $ahead, $today);
$sales = $service->sales(3, 'key', $period, $labels, true);
$check(!isset($sales['summary']) && array_column($sales['orders'], 'state', 'id') === [23 => 'En production', 22 => 'Nouvelle'] && array_column($sales['orders'], 'paid') === ['Oui', 'Oui'] && !preg_grep('~/transactions\?|daily-summary|/employees~', $api->read), 'Coming orders, no sales read');
$check(count(preg_grep('~client-orders.*' . $today . '.*' . $ahead . '~', $api->read)) === 1, 'Orders of the whole period in one read');
$sheets = $workbook->sheets($sales, 'Test');
$check(count($sheets) === 3 && $sheets[0]['name'] === 'Commandes' && $sheets[1]['name'] === 'Produits commandés' && $sheets[0]['total'][11] === 50.0 && str_contains($sheets[0]['title'], $workbook->dayLabel($ahead, true)), 'Workbook with the orders alone');
$check(count(preg_grep('~^xl/worksheets/~', array_keys($unzip($workbook->xlsx($sales, 'Test'))))) === 3, 'Three sheets in the file');
$check($service->sales(3, 'key', $period, $labels) === null, 'No line for the CSV');
$api->answers['/shops/3/client-orders'] = ['data' => [$order(41, "$today 09:00:00", $items([10, 'Croissant', '2'])), $order(42, "$ahead 09:00:00", $items([10, 'Croissant', '4']))]];
$sheet = $workbook->sheets($service->sales(3, 'key', $period, $labels, true), 'Test')[2];
$check($sheet['name'] === 'Cumul produits commandés' && $sheet['rows'] === [['Viennoiseries', 'Croissant', 6.0]], 'Coming orders added up, with the category of the catalogue');
$api->answers['/shops/3/client-orders'] = ['data' => [$order(21, "$day 09:00:00", ['is_webshop' => true, 'payment_status' => 'paid']), $order(22, "$ahead 09:00:00", ['is_webshop' => true, 'payment_status' => 'paid', 'total_value' => 40]),
    $order(23, "$today 23:30:00", ['id_transaction' => 450, 'id_payment_type' => 2, 'order_status' => 'in_production', 'id_order_status' => 5])]];
$period = DailySalesExportService::period($day, $ahead, $today);
foreach (DailySalesExportService::pastDays($period, $today) as $one) {
    $api->answers["/shops/3/transactions?date=$one"] ??= ['data' => []];
    $service->readDay(3, 'key', $period, $one);
}
$sales = $service->sales(3, 'key', $period, $labels, true);
$sheets = $workbook->sheets($sales, 'Test');
$check($sales['summary']['gross'] === 26.0 && end($sales['summary']['days']) === DailySalesExportService::shiftDay($today, -1) && array_column($sales['orders'], 'state', 'id') === [21 => 'Remise', 23 => 'En production', 22 => 'Nouvelle'], 'Past sales and coming orders together');
$check(count($sheets) === 11 && !str_contains($sheets[0]['title'], $workbook->dayLabel($ahead, true)) && str_contains($sheets[8]['title'], $workbook->dayLabel($ahead, true)) && str_contains($sheets[10]['title'], $workbook->dayLabel($ahead, true)), 'Each sheet names its own days');
$api->answers['/shops/3/client-orders'] = 503;
$failed = 0;
try { $service->sales(3, 'key', [$today], $labels, true); } catch (RuntimeException $e) { $failed = $e->getCode(); }
$check($failed === 502, 'Unread orders are an error when there is nothing else');

// A read without an answer is asked once more; a refusal is not.
$flaky = new class extends DailySalesApi {
    public int $calls = 0;
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        $out = parent::getMany($endpoints, $timeoutSeconds, $parallel);
        if (++$this->calls === 1) $out[500] = ['success' => false, 'data' => null, 'code' => 0];
        return $out;
    }
};
$flaky->answers = $complete;
$check(array_keys((new DailySalesExportRepository($flaky))->ticketDetails(3, [500, 501, 502])) === [500, 501] && $flaky->calls === 2 && count($flaky->read) === 4, 'One more try');

// The page actions.
$check(DailySalesExportService::validDay('2027-02-20', '2026-12-22') === '2027-02-20' && DailySalesExportService::validDay('2027-02-21', '2026-12-22') === null && DailySalesExportService::validDay('2026-02-30', '2026-12-22') === null
    && DailySalesExportService::validDay('2025-11-17', '2026-12-22') === '2025-11-17' && DailySalesExportService::validDay('2025-11-16', '2026-12-22') === null, 'Days, 400 back and 60 ahead at most');
$check(DailySalesExportService::period('2026-11-01', '2026-12-01', '2026-12-22') !== null && DailySalesExportService::period('2026-10-31', '2026-12-01', '2026-12-22') === null
    && DailySalesExportService::period('2026-12-02', '2026-12-01', '2026-12-22') === null && count(DailySalesExportService::period('2026-11-21', '2027-02-20', '2026-12-22')) === 92
    && DailySalesExportService::period('2026-11-20', '2027-02-20', '2026-12-22') === null && DailySalesExportService::pastDays(['2026-12-21', '2026-12-22', '2026-12-23'], '2026-12-22') === ['2026-12-21'], '31 past days at most, in order, then up to 60 days ahead');
$route = FastRoute\simpleDispatcher(require dirname(__DIR__, 2) . '/core/Routes/routes.php')->dispatch('GET', '/ajax/reports/sales/daily/export');
$check($route[0] === FastRoute\Dispatcher::FOUND && $route[1] === ['controller' => SalesReportController::class, 'method' => 'getDailySalesExport'], 'Route');
$route = FastRoute\simpleDispatcher(require dirname(__DIR__, 2) . '/core/Routes/routes.php')->dispatch('GET', '/ajax/reports/sales/daily/export/day');
$check($route[0] === FastRoute\Dispatcher::FOUND && $route[1]['method'] === 'readDailySalesExportDay', 'Route of a day');
if (!defined('APP_CURRENCY_SYMBOL')) define('APP_CURRENCY_SYMBOL', '€');
GlobalRegistry::set('user', new class { public function getIdShop() { return 3; } });
GlobalRegistry::set('lang_code', 'nl');
GlobalRegistry::set('panel_shop_context', ['shop_name' => "L'Atelier By Gosselies"]);
$controller = (new ReflectionClass(SalesReportController::class))->newInstanceWithoutConstructor();
(new ReflectionProperty(SalesReportController::class, 'dailySalesExportService'))->setValue($controller, $service);
$request = static function (array $query, string $method = 'getDailySalesExport') use ($controller) { $_GET = $query; return $controller->$method(); };
$message = static fn ($response) => json_decode($response->getContent(), true)['message'];
$api->answers = $complete + ['/shops/3/client-orders' => ['status' => 'error', 'description' => 'NO_ORDERS_FOR_PICKUP_DATE']];
$one = ['date_from' => $day, 'date_to' => $day, 'key' => 'page'];
$check($request($one)->getStatusCode() === 409, 'Nothing read yet');
$check($request($one + ['date' => $day], 'readDailySalesExportDay')->getStatusCode() === 200, 'Read a day');
$response = $request($one + ['shop' => '4']);
$check($response->getStatusCode() === 200 && $response->headers->get('Content-Disposition') === "attachment; filename=\"Verkoop-Gosselies-$day.xlsx\"" && str_contains($response->headers->get('Cache-Control'), 'no-store'), 'Excel download');
$check(str_starts_with($request($one + ['format' => 'csv'])->headers->get('Content-Type'), 'text/csv'), 'CSV download');
$count = count($api->read);
foreach ([[], ['date_from' => $day, 'date_to' => DailySalesExportService::shiftDay(date('Y-m-d'), 61)], ['date_from' => $day, 'date_to' => $closed], $one + ['format' => 'pdf']] as $query) $check($request($query)->getStatusCode() === 422, 'Invalid request');
$check($request($one + ['date' => $next], 'readDailySalesExportDay')->getStatusCode() === 422 && count($api->read) === $count, 'An invalid request reads nothing');
$api->answers["/shops/3/transactions?date=$day"] = ['data' => []];
$check($request($one + ['date' => $day], 'readDailySalesExportDay')->getStatusCode() === 200, 'A closed day is read');
$response = $request($one);
$check($response->getStatusCode() === 404 && $message($response) === 'Geen verkoop in deze periode.', 'No sales');
$coming = ['date_from' => $today, 'date_to' => $ahead, 'key' => 'page'];
$response = $request($coming);
$check($response->getStatusCode() === 404 && $message($response) === 'Geen bestellingen gepland in deze periode.' && $message($request($coming + ['format' => 'csv'])) === 'Geen verkoop in deze periode.', 'No orders');
$check($request($coming + ['date' => $today], 'readDailySalesExportDay')->getStatusCode() === 422, 'Today is not read by day');
$log = ini_set('error_log', '/dev/null');
$api->answers["/shops/3/transactions?date=$day"] = 503;
$response = $request($one + ['date' => $day], 'readDailySalesExportDay');
$check($response->getStatusCode() === 502 && str_contains($message($response), (new DailySalesWorkbook(loadTranslations('page', 'nl', 'report'), '€', 'nl'))->dayLabel($day, false)), 'Unreadable tickets are an error that names the day');
$api->answers["/shops/3/transactions?date=$day"] = 401;
$check($request($one + ['date' => $day], 'readDailySalesExportDay')->getStatusCode() === 401, 'Expired session');
ini_set('error_log', (string)$log);
echo "PASS: $checks daily sales export checks\n";
