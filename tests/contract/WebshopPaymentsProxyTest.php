<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
define('ROOT', 'https://panel.test/panel');

$client = new class extends App\User\Core\ApiClient {
    public array $calls = [];
    public array $response = ['success' => true, 'data' => ['status' => 'pending']];
    public function __construct() {}
    public function get($endpoint, $decode_json = true) { $this->calls[] = [$endpoint, []]; return $this->response; }
    public function post($endpoint, $data, ?int $timeoutMs = null) { $this->calls[] = [$endpoint, $data]; return $this->response; }
};
$service = new App\User\Services\Webshop\PaymentsService(new App\User\Repositories\Webshop\PaymentsRepository($client));
$check = static function (bool $value): void { if (!$value) throw new RuntimeException('Assertion failed'); };
$service->request(2, 'status');
$check($client->calls[0][0] === '/panel/shops/2/webshop-stripe/status');
$service->request(2, 'onboarding', ['confirm_seller' => true, 'shop_id' => 99, 'return_url' => 'https://evil.test', 'refresh_url' => 'https://evil.test']);
$check($client->calls[1] === ['/panel/shops/2/webshop-stripe/onboarding', ['confirm_seller' => true, 'return_url' => ROOT . '/webshop/payments?stripe=return', 'refresh_url' => ROOT . '/webshop/payments?stripe=refresh']]);
foreach ([[0, 'status', []], [2, 'arbitrary', []], [2, 'onboarding', []], [2, 'onboarding', ['confirm_seller' => 'true']]] as $args) {
    try { $service->request(...$args); throw new LogicException('Expected refusal'); }
    catch (RuntimeException $e) { $check(in_array($e->getCode(), [403,422], true)); }
}
$check(count($client->calls) === 2);
foreach ([true, false, 'true'] as $confirmation) {
    $service->request(2, 'onboarding', ['confirm_seller' => true, 'retry_confirmed' => $confirmation]);
    $payload = $client->calls[array_key_last($client->calls)][1];
    $check(($payload['retry_confirmed'] ?? false) === ($confirmation === true));
}
foreach (['stripe_retry_confirmation_required' => 422, 'stripe_attempt_in_progress' => 503] as $reason => $code) {
    $client->response = ['success' => false, 'code' => $code, 'description' => $reason];
    try { $service->request(2, 'refresh'); throw new LogicException('Expected safe recovery error'); }
    catch (RuntimeException $e) { $check($e->getCode() === $code && $e->getMessage() === $reason); }
}
$client->response = ['success' => false, 'code' => 503, 'description' => 'stripe_platform_setup_required'];
try { $service->request(2, 'refresh'); throw new LogicException('Expected error'); }
catch (RuntimeException $e) { $check($e->getCode() === 503 && $e->getMessage() === 'stripe_platform_setup_required'); }
$client->response['description'] = 'Private provider error';
try { $service->request(2, 'refresh'); throw new LogicException('Expected error'); }
catch (RuntimeException $e) { $check($e->getMessage() === 'failed'); }
$router = FastRoute\simpleDispatcher(require dirname(__DIR__, 2) . '/core/Routes/routes.php');
$check($router->dispatch('GET', '/ajax/webshop/payments/onboarding')[0] === FastRoute\Dispatcher::METHOD_NOT_ALLOWED);
echo "PASS: webshop payments proxy scope, fixed callback URLs, confirmation, error filtering and POST-only onboarding\n";
