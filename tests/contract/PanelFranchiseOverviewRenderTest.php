<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
$root = dirname(__DIR__, 2);
$twig = new Twig\Environment(new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['layouts/base.twig' => '<html><head><meta charset="utf-8"></head><body class="fb-shell {% block ui_class %}{% endblock %}"><div id="main"><div id="main-content">{% block content %}{% endblock %}</div></div>{% block scripts %}{% endblock %}</body></html>']),
    new Twig\Loader\FilesystemLoader($root . '/views'),
]), ['autoescape' => 'html', 'strict_variables' => true]);
$product = ['id_product' => 1, 'name' => '<script>product</script>', 'quantity' => '1.500',
    'unit_gross_price'=>'4.00','item_discount_value'=>'0.50','total_gross_value_after_discount'=>'5.50','is_piece_based'=>1,
    'weight_grams' => 125, 'product_portion_type' => 'portion', 'id_product_portion' => 2];
$order = ['total_value'=>'5.50', 'id' => 9, 'client_name' => '<script>client</script>', 'comment' => '<img src=x>',
    'pick_up_datetime' => '2026-09-07 12:00:00', 'id_order_status' => 1, 'order_status' => 'new', 'products' => [$product]];
foreach (['pl','en','fr','it','nl'] as $lang) {
    $vars = ['root' => '/panel', 'lang_code' => $lang, 'shopContext' => null, 'date' => '2026-09-07', 'dateFrom' => '2026-09-07', 'dateTo' => '2026-09-07', 'isDateRange' => false, 'errorKey' => null,
        'timezoneOptions'=>['Europe/Brussels'=>'Europe / Brussels','Europe/Warsaw'=>'Europe / Warsaw','Europe/Paris'=>'Europe / Paris','UTC'=>'UTC'],
        'currency_symbol'=>'€', 'csrf' => 'test', 'orders' => [$order], 'production' => [$product],
        'summary' => ['orders' => 1, 'new' => 1],
        'settings' => ['configured' => false, 'cutoff_time' => null, 'timezone' => null, 'version' => 0],
        'delivery' => ['invalid_assignments' => 1, 'unassigned' => [$order], 'routes' => [
            [
                'id' => 1, 'name' => '<script>route</script>', 'start_time' => '06:00', 'order_count' => 1,
                'sites' => [[
                    'name' => 'Site', 'address' => '<img src=x>', 'orders' => [$order],
                    'offices' => [['id' => 14, 'site_id' => 2, 'name' => 'Office', 'address' => '<img src=x>', 'orders' => [$order]]],
                ]],
            ],
        ]],
        'route' => ['id' => 1, 'name' => '<script>route</script>', 'start_time' => '06:00', 'order_count' => 1,
            'office_count' => 1, 'offices' => [['name' => 'Office', 'address' => '<img src=x>', 'orders' => [$order]]]],
        'translations' => json_decode(file_get_contents($root . '/public/resources/lang/page/' . $lang . '/franchise.json'), true, 512, JSON_THROW_ON_ERROR)];
    foreach (['dashboard','production-sheet','route-production-sheet','office-production-list','completion-batch','settings'] as $view) {
        $viewVars = $view === 'office-production-list' ? array_replace($vars, [
            'office' => ['id' => 14, 'site_id' => 2, 'name' => 'Office', 'address' => '<img src=x>', 'orders' => [$order]],
            'production' => [$product],
        ]) : $vars;
        $html = $twig->render('franchise/' . $view . '.twig', $viewVars);
        if (str_contains($html, '<script>client') || str_contains($html, '<script>product') || str_contains($html, '<script>route') || str_contains($html, '<img src=x>')) throw new RuntimeException('Unescaped ' . $view);
        if (!str_contains($html, '/panel/client-orders')) throw new RuntimeException('Navigation missing');
        $twig->render('franchise/' . $view . '.twig', array_replace($viewVars, ['errorKey' => 'franchise_load_error']));
        if ($view === 'dashboard') {
            if (!preg_match('/<td[^>]+data-order-value>/', $html) || !str_contains($html, 'colspan="6"')) throw new RuntimeException('Order amount must have its own column');
            if (!str_contains($html, 'customer-order-editor.js?v=') || str_contains($html, 'data-product-search')) throw new RuntimeException('Versioned editor and single product search required');
            if (!str_contains($html, 'data-order-filter="new"') || !str_contains($html, 'data-order-state="new"')) throw new RuntimeException('Missing order filters or rows');
            if (!str_contains($html, '/panel/client-orders/route-production-sheet?date=')) throw new RuntimeException('Missing route production sheet link');
            if (!str_contains($html, '/panel/client-orders/route-office-production-sheet?date=')) throw new RuntimeException('Missing route office production sheet link');
            if (!str_contains($html, '/panel/client-orders/route-office-production-list?date=')) throw new RuntimeException('Missing route office production list link');
            if (!str_contains($html, '/panel/client-orders/9/preparation-status') || !str_contains($html, '1.500')) throw new RuntimeException('Missing preparation action or quantity');
            if ($lang === 'pl') {
                $more = array_replace($order, ['id' => 10, 'client_name' => 'Jan Testowy', 'id_order_status' => 2]);
                $fixture = $twig->render('franchise/dashboard.twig', array_replace($vars, ['orders' => [$order, $more], 'summary' => ['orders' => 2, 'new' => 1, 'completed' => 1, 'in_production' => 0], 'selectedStatus' => 'orders']));
                file_put_contents('/tmp/tfb-order-hub.html', $fixture);
            }
            if (!str_contains($html, '5,50') || !str_contains($html, '0,50') || !str_contains($html, 'data-order-operation="create"')) throw new RuntimeException('Financial values or create trigger missing');
            $closed = array_replace($order, ['id_order_status'=>2]);
            $lockedHtml = $twig->render('franchise/dashboard.twig', array_replace($vars,['orders'=>[$closed]]));
            if (!preg_match('/data-order-operation="edit"[^>]+disabled/', $lockedHtml) || !str_contains($lockedHtml, 'name="target_status" value="5"')) throw new RuntimeException('Completion lock or rollback missing');
            $filtered = $twig->render('franchise/dashboard.twig', array_replace($vars, ['selectedStatus' => 'completed']));
            if (!preg_match('/data-order-search="[^"]*" hidden/', $filtered)) throw new RuntimeException('No-JS status filter failed');
        }

        if ($view === 'route-production-sheet') {
            if (!str_contains($html, '/panel/client-orders/route-production-sheet/pdf?date=') || !str_contains($html, 'Office')) {
                throw new RuntimeException('Route production sheet content or PDF link missing');
            }
            $officeHtml = $twig->render('franchise/route-production-sheet.twig', array_replace($vars, [
                'office' => ['id' => 14, 'site_id' => 2, 'name' => 'Office', 'address' => '1 Main Street', 'orders' => [$order]],
            ]));
            if (!str_contains($officeHtml, '/panel/client-orders/route-office-production-sheet/pdf?date=')) {
                throw new RuntimeException('Route office production PDF link missing');
            }
        }
        if ($view === 'office-production-list' && !str_contains($html, '/panel/client-orders/route-office-production-list/pdf?date=')) {
            throw new RuntimeException('Office production list PDF link missing');
        }

    }
}
echo "PASS: franchise overview, settings and documents rendered in five languages with escaped data\n";
