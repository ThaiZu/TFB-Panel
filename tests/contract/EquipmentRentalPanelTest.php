<?php
declare(strict_types=1);

use App\User\Controllers\Rental\EquipmentRentalController;
use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;

$root = dirname(__DIR__, 2);
require $root.'/public/vendor/autoload.php';
require_once $root.'/core/GlobalRegistry.php';
require_once $root.'/core/FranchiseCsrf.php';
require_once $root.'/controllers/Rental/EquipmentRentalController.php';
define('ROOT', '/panel');

GlobalRegistry::set('user', new class {
    public function getIdShop(): int { return 73; }
});
$api = new class extends ApiClient {
    public array $writes = [];
    public function __construct() {}
    public function get($endpoint, $decode_json = true) {
        if ($endpoint !== '/shops/73/rental-equipment/7') {
            throw new LogicException('Read must be scoped to the authenticated shop.');
        }
        return ['success' => true, 'data' => ['data' => [
            'id' => 7,
            'deposit_cents' => 2500,
            'photo_url' => 'https://example.test/mixer.jpg',
            'version' => 8,
        ]]];
    }
    public function put($endpoint, $data) {
        $this->writes[] = [$endpoint, $data];
        return ['success' => true];
    }
    public function post($endpoint, $data, ?int $timeoutMs = null) {
        $this->writes[] = [$endpoint, $data];
        return ['success' => true];
    }
};
$controller = new EquipmentRentalController($api);
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    '_csrf' => FranchiseCsrf::token(),
    'name' => 'Mikser',
    'description' => '',
    'deposit' => '30,05',
    'duration_value' => '24',
    'duration_unit' => 'hours',
    'expected_version' => '5',
    'shop_id' => '100', // must not override the active shop
];
$controller->edit(7);
$expected = [
    'name' => 'Mikser',
    'description' => '',
    'duration_value' => 24,
    'duration_unit' => 'hours',
    'deposit_cents' => 3005,
    'photo_url' => 'https://example.test/mixer.jpg',
    'expected_version' => 5, // must not overwrite edits using the version from the latest GET
];
if ($api->writes !== [['/shops/73/rental-equipment/7', $expected]]) {
    throw new RuntimeException('Editing must preserve shop, photo, integer cents and the submitted revision.');
}

$_POST['remove_photo'] = '1';
$controller->edit(7);
if ($api->writes[1][1]['photo_url'] !== null) {
    throw new RuntimeException('Explicit photo removal must reach the API.');
}

$_POST['inspected'] = '1';
$controller->releaseInspection(7);
if ($api->writes[2] !== ['/shops/73/rental-equipment/7/release-inspection', ['expected_version' => 5]]) {
    throw new RuntimeException('Release must target the inspected item and revision.');
}
$_POST['open_ended'] = '1';
unset($_POST['duration_value'], $_POST['duration_unit']);
$controller->edit();
$payload = $api->writes[3][1];
if ($payload['duration_value'] !== null || $payload['duration_unit'] !== null || $payload['deposit_cents'] !== 3005) {
    throw new RuntimeException('An open-ended rental must save without duration controls and retain its deposit.');
}
echo "PASS: shop-scoped equipment form, cents, revisions, photo retention/removal and inspection release\n";
