<?php
// Products of the online shop: the Panel's side of GET/PUT /panel/shops/{shop}/webshop-products. No request leaves this test.
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';

use App\User\Core\ApiClient;
use App\User\Repositories\Webshop\{SettingsApiException, SettingsRepository};
use App\User\Services\Webshop\SettingsService;

$client = new class extends ApiClient {
    public array $calls = [];
    public array $response = [];
    public function __construct() {}
    public function get($endpoint, $decode_json = true) { $this->calls[] = ['GET', $endpoint]; return $this->response; }
    public function put($endpoint, $data) { $this->calls[] = ['PUT', $endpoint, $data]; return $this->response; }
};
$service = new SettingsService(new SettingsRepository($client));
$check = static function (bool $value, string $what): void { if (!$value) throw new LogicException('FAIL: ' . $what); };
$refused = static function (callable $call, int $code, string $what) use ($check): Throwable {
    try { $call(); } catch (LogicException $e) { throw $e; } catch (Throwable $e) { $check($e->getCode() === $code, $what . ' (code ' . $e->getCode() . ')'); return $e; }
    throw new LogicException('FAIL: ' . $what . ' was accepted');
};
$row = ['id_product' => 1610006, 'name' => 'Croissant', 'network' => ['webshop_active' => true], 'shop' => ['webshop_active' => true]];

// Reading: with the envelope, without it, and as a plain list.
foreach ([['success' => true, 'data' => ['products' => [$row]]], ['products' => [$row]], ['success' => true, 'data' => [$row]], [$row]] as $i => $body) {
    $client->response = ['success' => true, 'code' => 200, 'data' => $body];
    $check($service->products(2) === ['products' => [$row]], "List read, shape $i");
}
$check($client->calls[0] === ['GET', '/panel/shops/2/webshop-products'], 'Address of the list');
$client->response = ['success' => true, 'code' => 200, 'data' => ['success' => true, 'data' => ['products' => []]]];
$check($service->products(2) === ['products' => []], 'An empty list is a list');

// TF Buddy does not know the address yet: no list, and no error either, so that the tab stays hidden.
$client->response = ['success' => false, 'code' => 404, 'data' => []];
$check($service->products(2) === ['products' => null], 'Unknown address: no list');
$client->response = ['success' => false, 'code' => 503, 'data' => [], 'description' => 'Unavailable'];
$refused(static fn() => $service->products(2), 503, 'TF Buddy down is an error');
$client->response = ['success' => true, 'code' => 200, 'data' => null];
$refused(static fn() => $service->products(2), 502, 'An unreadable list is an error');

// Writing: only the three values of the shop, as booleans, for the shop of the session.
$client->calls = [];
$client->response = ['success' => true, 'code' => 200, 'data' => ['id_product' => 7, 'shop' => ['webshop_active' => false]]];
$saved = $service->product(2, 7, ['webshop_active' => false, '_csrf' => 'x', 'is_mandatory_assortment' => true, 'shop_id' => 99, 'price_gross' => 1]);
$check($client->calls === [['PUT', '/panel/shops/2/webshop-products/7', ['webshop_active' => false]]], 'Only the known value is sent');
$check($saved === ['id_product' => 7, 'shop' => ['webshop_active' => false]], 'The answer of TF Buddy is given back');
$service->product(2, 7, ['click_and_collect' => true, 'office_delivery' => false]);
$check($client->calls[1][2] === ['click_and_collect' => true, 'office_delivery' => false], 'Pickup and delivery');

$service->product(2, 7, ['webshop_active'=>false, 'confirm_mandatory'=>true]);
$check($client->calls[2][2] === ['webshop_active'=>false, 'confirm_mandatory'=>true], 'Confirmation for a mandatory product');
$service->product(2, 7, ['webshop_active'=>false, 'confirm_mandatory'=>'true']);
$check($client->calls[3][2] === ['webshop_active'=>false], 'No implicit confirmation');

$client->calls = [];
foreach ([[], ['price_gross' => 1], ['webshop_active' => 'false'], ['webshop_active' => 0], ['office_delivery' => null]] as $data) {
    $refused(static fn() => $service->product(2, 7, $data), 422, 'Refused ' . json_encode($data));
}
$refused(static fn() => $service->products(0), 403, 'List without a shop');
$refused(static fn() => $service->product(0, 7, ['webshop_active' => true]), 403, 'Change without a shop');
$check($client->calls === [], 'Nothing was sent for a refused change');

$client->response = ['success' => false, 'code' => 422, 'description' => 'PRODUCT_MANDATORY', 'errors' => ['field' => 'webshop_active']];
$e = $refused(static fn() => $service->product(2, 7, ['webshop_active' => false]), 422, 'Refusal of TF Buddy');
$check($e instanceof SettingsApiException && $e->getMessage() === 'PRODUCT_MANDATORY', 'The reason of TF Buddy is kept');
$client->response = ['success' => false, 'code' => 404, 'description' => null, 'errors' => []];
$refused(static fn() => $service->product(2, 7, ['webshop_active' => false]), 404, 'A product that is gone is an error');

// The addresses of the Panel.
$routes = FastRoute\simpleDispatcher(require dirname(__DIR__, 2) . '/core/Routes/Webshop/SettingsRoutes.php');
$check($routes->dispatch('GET', '/ajax/webshop/products')[1]['method'] === 'products', 'GET the list');
$check($routes->dispatch('PUT', '/ajax/webshop/products/7')[1]['method'] === 'products', 'PUT a product');
foreach ([['PUT', '/ajax/webshop/products'], ['GET', '/ajax/webshop/products/7'], ['DELETE', '/ajax/webshop/products/7'], ['PUT', '/ajax/webshop/products/7x']] as [$method, $path]) {
    $check($routes->dispatch($method, $path)[0] !== FastRoute\Dispatcher::FOUND, "No $method $path");
}
echo "PASS: webshop products proxy: shapes of the list, unknown address, whitelist, refusals and routes\n";
