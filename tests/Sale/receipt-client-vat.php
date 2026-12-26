<?php
// Renders the transactions screen with two B2B clients and one B2C client, for receipt-client-vat-ui.cjs.
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require $root . '/core/functions.php';
chdir($root . '/public');
define('ROOT', '/panel');
define('SHARED_FILES_URL', '/shared');
define('APP_CURRENCY_SYMBOL', '€');
define('THEME_CONFIG_PATH', sys_get_temp_dir() . '/panel-receipt-client-fixture');
GlobalRegistry::set('lang_code', $argv[1] ?? 'fr');
GlobalRegistry::set('appMode', 'panel');
$client = static fn(array $data) => new App\User\Models\ClientModel($data);
(new App\User\Controllers\Controller())->view('sale/transaction', [
    'b2b_clients' => [$client(['id' => 11, 'company_name' => 'Exemple Un SRL']), $client(['id' => 12, 'company_name' => 'Exemple Deux SA'])],
    'b2c_clients' => [$client(['id' => 21, 'name' => 'Client', 'surname' => 'Test'])],
]);
