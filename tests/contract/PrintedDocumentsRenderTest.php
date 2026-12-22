<?php
/** The six printed sheets share one layout: logo, type and reference on top, plain tables, readable dates. */
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
$root = dirname(__DIR__, 2);
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/views'), ['autoescape' => 'html']);
$out = $argv[1] ?? null;
$checks = 0;
$check = function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) throw new RuntimeException($message);
    $checks++;
};

$product = ['id_product' => 42, 'name' => 'Tarte au sucre', 'quantity' => '2', 'weight_grams' => 750,
    'product_portion_type' => 'HALF', 'id_product_portion' => 3, 'options' => [['name' => 'Texte', 'value' => 'Bravo']]];
$plain = ['id_product' => 7, 'name' => 'Croissant au beurre', 'quantity' => '12', 'weight_grams' => null,
    'product_portion_type' => null, 'id_product_portion' => null];
$order = ['id' => 9, 'client_name' => 'Camille Exemple', 'comment' => 'Sans noix', 'pick_up_datetime' => '2026-09-07 12:00:00',
    'id_order_status' => 5, 'order_status' => 'IN_PRODUCTION', 'products' => [$product, $plain]];
$office = ['id' => 14, 'site_id' => 2, 'name' => 'Bureau Horizon', 'address' => 'Avenue du Parc 12, Corbais', 'orders' => [$order]];
$route = ['id' => 1, 'name' => 'Tournée Centre', 'start_time' => '06:30', 'order_count' => 1, 'office_count' => 1, 'offices' => [$office]];
$plan = ['routes' => [
        ['id' => 1, 'name' => 'Tournée Centre', 'start_time' => '06:30', 'active' => 1, 'vehicle' => 'Camionnette', 'depot_address' => 'Grand Route 20', 'weekdays' => '1,2,3,4,5', 'site_ids' => [1, 2]],
    ],
    'sites' => [
        ['id' => 1, 'name' => 'Parc Horizon', 'address' => 'Avenue du Parc 12', 'access_minutes' => 5],
        ['id' => 2, 'name' => 'Zoning Nord', 'address' => 'Rue du Nord 3', 'access_minutes' => 10],
    ],
    'assignments' => [['id_order' => 9, 'route_id' => 1, 'site_id' => 1, 'pick_up_datetime' => '2026-09-07 12:00:00', 'stale' => false]],
];

foreach (['fr', 'nl', 'en', 'it', 'pl'] as $lang) {
    $words = [];
    foreach (['franchise', 'franchise_delivery'] as $file) {
        $words += json_decode(file_get_contents("$root/public/resources/lang/page/$lang/$file.json"), true, 512, JSON_THROW_ON_ERROR);
    }
    $vars = ['root' => '/panel', 'lang_code' => $lang, 'translations' => $words, 'errorKey' => null, 'date' => '2026-09-07',
        'shopContext' => ['shop_name' => 'Magasin <test>', 'is_supervisor' => false, 'context_version' => 1]];
    $sheets = [
        'franchise/production-sheet' => ['production' => [$product, $plain]],
        'franchise/completion-sheet' => ['order' => $order],
        'franchise/completion-batch' => ['orders' => [$order, array_replace($order, ['id' => 10])]],
        'franchise/route-production-sheet' => ['route' => $route],
        'franchise/office-production-list' => ['route' => $route, 'office' => $office, 'production' => [$product, $plain]],
        'franchise_delivery/print' => $plan,
    ];
    foreach ($sheets as $view => $data) {
        $at = "$view ($lang)";
        $html = $twig->render("$view.twig", $data + $vars);
        if ($out) file_put_contents("$out/" . str_replace('/', '-', $view) . "-$lang.html", $html);
        $documents = $view === 'franchise/completion-batch' ? 2 : 1;
        $check(substr_count($html, 'document-logo.png') === $documents, "$at: the logo opens every document");
        $check(substr_count($html, '<h1') === $documents, "$at: one title per document");
        $check(str_contains($html, 'Magasin &lt;test&gt;'), "$at: the shop is named and escaped");
        $check(str_contains($html, '07/09/2026'), "$at: dates are written day first");
        $text = html_entity_decode(strip_tags(preg_replace('~<head.*?</head>~s', '', $html)));
        $check(!str_contains($text, '2026-09-07'), "$at: no raw date is printed");
        $check(!str_contains($text, '12:00:00'), "$at: no seconds are printed");
        $check(!str_contains($html, 'border-left'), "$at: no coloured stripe");

        $failed = $twig->render("$view.twig", ['errorKey' => str_contains($view, 'delivery') ? 'delivery_error' : 'franchise_load_error', 'date' => '', 'order' => null, 'route' => null, 'office' => null] + $data + $vars);
        $check(!str_contains($failed, date('d/m/Y')), "$at: a failed load does not invent today's date");
        $check(!str_contains($failed, 'window.print()'), "$at: a failed load cannot be printed");
    }
    $html = $twig->render('franchise_delivery/print.twig', $plan + $vars);
    $check(!str_contains($html, '1,2,3,4,5'), "delivery plan ($lang): weekday numbers are not printed");
    $check(substr_count($html, 'document-check') === 2, "delivery plan ($lang): one box to tick per stop");
    $check(!empty($words['delivery_no_orders']) && str_contains($html, htmlspecialchars($words['delivery_no_orders'], ENT_QUOTES)), "delivery plan ($lang): a stop without order says so");
}

$css = file_get_contents($root . '/public/assets/css/franchise-ui/print.css');
$check(!str_contains($css, 'Vank'), 'print.css: one typeface');
$check(!str_contains($css, '999px'), 'print.css: no pill');
$check(str_contains($css, 'counter(page)'), 'print.css: pages are numbered');
$check(is_file($root . '/public/assets/images/document-logo.png'), 'the document logo is in the repository');
echo "PASS: $checks printed document checks in five languages\n";
