<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
$root = dirname(__DIR__, 2);
$base = '<!doctype html><html lang="{{ lang_code }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/ui.css"></head><body class="fb-ui fb-order-hub" style="padding:16px"><div id="main" style="margin:0"><div id="main-content">{% block content %}{% endblock %}</div></div>{% block scripts %}{% endblock %}</body></html>';
$twig = new Twig\Environment(new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['layouts/base.twig' => $base]),
    new Twig\Loader\FilesystemLoader($root . '/views'),
]), ['autoescape' => 'html', 'strict_variables' => true]);
$checks = 0;
$check = function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) throw new RuntimeException($message);
    $checks++;
};
$line = ['id_product' => 1300003, 'name' => 'Bagietka', 'quantity' => '1.000',
    'unit_gross_price' => '2.50', 'item_discount_value' => '0.50', 'total_gross_value_after_discount' => '2.00',
    'is_piece_based' => true, 'item_tax_perc' => '6.00', 'total_tax_value_after_discount' => '0.11',
    'note' => '<img src=x onerror=alert(1)>', 'options' => [['name' => 'Dodatek <script>', 'value' => 'Ser & masło']]];
$order = ['id' => 11392, 'client_name' => 'Current customer', 'pick_up_datetime' => '2026-09-18 08:30:00',
    'id_order_status' => 1, 'order_status' => 'new', 'channel' => 'webshop', 'webshop_reference' => 'WEB-TEST-REF',
    'webshop_payment_method' => 'company_invoice', 'webshop_payment_status' => 'pending',
    'total_value' => '2.00', 'comment' => 'Please call before delivery', 'products' => [$line],
    'order_details' => [
        'customer' => ['id' => 11846, 'name' => 'Historical customer', 'email' => 'buyer@example.test', 'phone' => '+48123456789', 'source' => 'snapshot'],
        'payer' => ['id' => 11845, 'mode' => 'company', 'name' => 'Firma & partnerzy', 'tax_number' => 'PL1234567890', 'email' => 'billing@example.test', 'source' => 'snapshot',
            'address' => ['street' => 'Firmowa', 'street_number' => '1', 'postal_code' => '01-234', 'city' => 'Warszawa', 'country' => 'PL']],
        'shopping_context' => ['mode' => 'office_offer', 'office_id' => 13, 'office_name' => 'Centrala', 'offer_id' => 1, 'offer_name' => 'Spotkanie zespołu', 'labels_source' => 'current'],
        'fulfilment' => ['mode' => 'delivery', 'slot_label' => '08:00–09:00', 'address' => ['street' => 'Odbioru', 'street_number' => '2', 'postal_code' => '02-345', 'city' => 'Warszawa', 'country' => 'PL']],
        'payment' => ['method' => 'company_invoice', 'status' => 'pending', 'source' => 'webshop'],
        'created_at' => '2026-09-11 09:00:00', 'po_number' => 'PO-EXAMPLE', 'transaction' => ['id' => 51, 'ticket_key' => '1020002609180001'], 'invoice' => ['id' => 7],
        'discount' => ['source' => 'OFFICE_OFFER', 'amount' => '0.50', 'voucher_code' => null],
        'totals' => ['gross' => '2.00', 'net' => '1.89', 'tax' => '0.11', 'discount' => '0.50'],
    ]];
$legacy = ['id' => 10, 'client_name' => 'Legacy customer', 'pick_up_datetime' => '2026-09-18 10:00:00', 'id_order_status' => 1,
    'order_status' => 'new', 'total_value' => '2.00', 'comment' => '', 'products' => [array_diff_key($line, array_flip(['item_tax_perc', 'total_tax_value_after_discount', 'note', 'options']))]];
$vars = ['root' => '/panel', 'date' => '2026-09-18', 'dateFrom' => '2026-09-18', 'dateTo' => '2026-09-18', 'isDateRange' => false, 'errorKey' => null, 'csrf' => 'test-only-not-authentication', 'currency_symbol' => '€',
    'orders' => [$order, $legacy], 'summary' => ['orders' => 2, 'new' => 2],
    'selectedSources' => ['webshop', 'internal'],
    'settings' => ['configured' => false, 'cutoff_time' => null, 'timezone' => null, 'version' => 0],
    'timezoneOptions' => ['Europe/Brussels' => 'Europe / Brussels'], 'delivery' => ['invalid_assignments' => 0, 'routes' => [], 'unassigned' => []]];
foreach (['pl', 'en', 'fr', 'it', 'nl'] as $language) {
    $translations = json_decode(file_get_contents($root . '/public/resources/lang/page/' . $language . '/franchise.json'), true, 512, JSON_THROW_ON_ERROR);
    $context = $vars + ['lang_code' => $language, 'translations' => $translations];
    $html = $twig->render('franchise/dashboard.twig', $context);
    $check(str_contains($html, $translations['od_company_invoice']), 'Company billing label: ' . $language);
    $check(str_contains($html, $translations['od_snapshot_data']) && str_contains($html, $translations['od_current_data']), 'Historical/current attribution: ' . $language);
    $check(str_contains($html, '<dt>' . $translations['od_discount_source'] . '</dt>'), 'Uppercase API discount source translated');
    foreach (['Historical customer', 'buyer@example.test', '+48123456789', 'Firma &amp; partnerzy', 'PL1234567890', 'billing@example.test', 'Firmowa', '01-234', 'Odbioru', '02-345', 'Centrala', 'Spotkanie zespołu', '08:00–09:00', 'PO-EXAMPLE', '1020002609180001', '1,89', '0,11', '6%'] as $text) {
        $check(str_contains($html, $text), 'Operational data missing: ' . $text . ' / ' . $language);
    }
    $check(!str_contains($html, '<img src=x') && !str_contains($html, 'Dodatek <script>'), 'Unescaped line options/note');
    $check(str_contains($html, 'data-order-operation="edit" data-order-id="10"') && !str_contains($html, 'data-order-operation="edit" data-order-id="11392"'), 'Legacy edit / webshop lock preserved');
    $check(str_contains($html, '/panel/ajax/transactions/51/receipt'), 'Paid order exposes receipt PDF download');
    $check(substr_count($html, '/receipt') === 1, 'Unpaid or unlinked orders do not expose receipt download');
    preg_match('/data-order-row="11392"[^>]+/', $html, $row);
    $check(str_contains($row[0], 'PL1234567890') && str_contains($row[0], 'Centrala') && str_contains($row[0], 'Spotkanie zespołu'), 'Search includes payer and office context');
    $check(str_contains($row[0], 'data-order-channel="webshop"'), 'Webshop channel exposed for source filter');
    $check(str_contains($html, 'data-order-source') && str_contains($html, $translations['hub_order_source_store']), 'Source filter controls rendered');
    $check(str_contains($html, 'sources=webshop%2Cinternal'), 'Source filter persists in status links');
    foreach (['shop', 'pay_at_pickup'] as $method) {
        $pickup = $order;
        $pickup['order_details']['payment']['method'] = $method;
        $pickupHtml = $twig->render('franchise/dashboard.twig', array_replace($context, ['orders' => [$pickup]]));
        $check(str_contains($pickupHtml, $translations['franchise_payment_at_pickup']), 'Pickup compatibility: ' . $method);
    }
    $missingTax = $order;
    $missingTax['order_details']['totals']['net'] = null;
    $missingTax['order_details']['totals']['tax'] = null;
    $missingTax['products'][0]['item_tax_perc'] = null;
    $missingTax['products'][0]['total_tax_value_after_discount'] = null;
    $missingTax['order_details']['customer']['source'] = 'mixed';
    $missingHtml = $twig->render('franchise/dashboard.twig', array_replace($context, ['orders' => [$missingTax]]));
    $check(!str_contains($missingHtml, '<dt>' . $translations['od_net'] . '</dt>') && !str_contains($missingHtml, '<dt>' . $translations['od_vat_value'] . '</dt>'), 'Missing VAT/net not invented');
    $check(str_contains($missingHtml, '<td>—</td>') && str_contains($missingHtml, '2,00') && str_contains($missingHtml, '0,50'), 'Unknown line tax placeholder with stored amounts preserved');
    $check(str_contains($missingHtml, $translations['od_mixed_data']), 'Mixed source attribution');
    if ($language === 'pl') file_put_contents('/tmp/panel-order-details-fixture.html', $html);
}
$onlyWebshop = $twig->render('franchise/dashboard.twig', array_replace($context, ['selectedSources' => ['webshop']]));
preg_match('/<tr[^>]*data-order-row="11392"[^>]*>/', $onlyWebshop, $webshopRow);
preg_match('/<tr[^>]*data-order-row="10"[^>]*>/', $onlyWebshop, $internalRow);
$check(!str_contains($webshopRow[0], 'hidden') && str_contains($internalRow[0], 'hidden'), 'Server rendering respects selected source');
$unpaid = $order;
$unpaid['channel'] = 'webshop';
$unpaid['id_order_status'] = 1;
$unpaid['order_details']['payment'] = ['method' => 'stripe', 'status' => 'pending'];
foreach (['orders', 'new', 'unpaid'] as $filter) {
    $filtered = $twig->render('franchise/dashboard.twig', array_replace($context, [
        'orders' => [$unpaid, $legacy], 'summary' => ['orders' => 2, 'new' => 2], 'selectedStatus' => $filter,
    ]));
    preg_match('/<tr[^>]*data-order-row="' . $unpaid['id'] . '"[^>]*>/', $filtered, $unpaidRow);
    preg_match('/<tr[^>]*data-order-row="10"[^>]*>/', $filtered, $legacyRow);
    $check(str_contains($unpaidRow[0], 'data-order-state="unpaid"'), 'Pending Stripe classified separately');
    $check(str_contains($unpaidRow[0], 'hidden') === ($filter !== 'unpaid'), 'Unpaid visibility: ' . $filter);
    $check(str_contains($legacyRow[0], 'hidden') === ($filter === 'unpaid'), 'Legacy visibility: ' . $filter);
    foreach (['orders' => 1, 'new' => 1, 'unpaid' => 1] as $key => $count) {
        $check((bool)preg_match('/data-order-filter="' . $key . '"[^>]*>.*?<strong>' . $count . '<\/strong>/s', $filtered), 'Tile count: ' . $key);
    }
}
// The tiles count the selected sources only: the summary of the API covers every source.
$remitted = array_replace($legacy, ['id' => 11, 'id_order_status' => 3, 'order_status' => 'picked_up']);
$mixed = ['orders' => [$order, array_replace($unpaid, ['id' => 12]), $legacy, $remitted],
    'summary' => ['orders' => 4, 'new' => 3, 'in_production' => 0, 'picked_up' => 1, 'unknown' => 0]];
foreach ([
    'webshop' => [['webshop'], ['orders' => 1, 'new' => 1, 'in_production' => 0, 'picked_up' => 0, 'unknown' => 0, 'unpaid' => 1]],
    'internal' => [['internal'], ['orders' => 2, 'new' => 1, 'in_production' => 0, 'picked_up' => 1, 'unknown' => 0, 'unpaid' => 0]],
    'both' => [['webshop', 'internal'], ['orders' => 3, 'new' => 2, 'in_production' => 0, 'picked_up' => 1, 'unknown' => 0, 'unpaid' => 1]],
] as $name => [$sources, $counts]) {
    $bySource = $twig->render('franchise/dashboard.twig', array_replace($context, $mixed, ['selectedSources' => $sources]));
    foreach ($counts as $key => $count) {
        $check((bool)preg_match('/data-order-filter="' . $key . '"[^>]*>\s*<div>[^<]*<\/div><strong>' . $count . '<\/strong>/', $bySource), 'Tile count for ' . $name . ': ' . $key);
    }
    $check((bool)preg_match('/data-unpaid-notice\s+hidden/', $bySource) === ($counts['unpaid'] === 0), 'Unpaid notice for ' . $name);
    if ($name === 'both') file_put_contents('/tmp/panel-order-sources-fixture.html', $bySource);
}
echo "PASS: {$checks} order-detail rendering assertions in five languages\n";
