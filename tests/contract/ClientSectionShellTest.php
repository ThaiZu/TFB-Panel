<?php
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require $root . '/core/functions.php';
chdir($root . '/public');
define('ROOT', '/panel');
define('SHARED_FILES_URL', '/shared');
define('APP_CURRENCY_SYMBOL', '€');
define('THEME_CONFIG_PATH', sys_get_temp_dir() . '/panel-client-shell-fixture');
GlobalRegistry::set('lang_code', 'pl');
$controller = new App\User\Controllers\Controller();
function checkClientShell($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
foreach (['panel','pwa'] as $mode) {
    GlobalRegistry::set('appMode', $mode);
    foreach ([['sale/transaction', null], ['client/b2c', null], ['client/b2c', 'new'], ['client/offer', null], ['client/offer', 'new'], ['document/invoice', 'pending'], ['document/invoice','overview'], ['document/deferral','pending']] as [$view, $action]) {
        $_POST = ['name' => 'Test customer'];
        $data = ['action'=>$action,'clients'=>[],'b2b_clients'=>[],'b2c_clients'=>[],'products'=>[],'rows'=>[], 'invoice_dates'=>[],'invoice_year_months'=>[],'invoice_years'=>[],'unique_b2b_clients'=>[]];
        ob_start();
        try { $controller->view($view, $data); $html = ob_get_contents(); } finally { ob_end_clean(); }
        checkClientShell(substr_count(strtolower($html),'<!doctype html>') === 1, "$view: one document shell");
        checkClientShell(str_contains($html,'fb-clients') && str_contains($html,'clients.css?v='), "$view: shared styles");
        checkClientShell(substr_count($html, '/assets/js/bootstrap.bundle.min.js') === 1, "$view: Bootstrap loaded once");
        if ($view === 'client/b2c' && $action === 'new') {
            checkClientShell(str_contains($html,'value="Test customer"'), 'Keep posted values after validation errors');
        }
        if ($view === 'client/offer' && $action === 'new') {
            checkClientShell(str_contains($html,'const productPrices = []') && str_contains($html,'const productCosts = []'), 'Empty catalogue still initializes offer JS');
        }
        if ($view === 'sale/transaction') {
            checkClientShell(strpos($html,'/assets/js/bootstrap.bundle.min.js') < strpos($html,'new bootstrap.Modal'), 'Dependencies load before customer view scripts');
        }
    }
}
echo "PASS: 16 legacy customer screens, shared shell, script order, posted values and empty offer catalogue\n";
