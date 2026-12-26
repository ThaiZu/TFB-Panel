<?php
/** Belgian companies: official data behind the VAT check of the client and invoice screens. Fake answers, no request leaves this test. */
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/services/B2B/BelgianCompanyRegister.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
use App\User\Core\ApiClient;
use App\User\Repositories\B2B\B2BClientRepository;
use App\User\Services\B2B\{B2BClientService, BelgianCompanyRegister};
use App\User\Services\ShopDashboard\ShopDashboard;

ini_set('display_errors', 'stderr'); ini_set('error_log', '/dev/null'); // The refused answers below are logged on purpose.
$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { if (!$ok) throw new LogicException('FAIL: ' . $what); $checks++; };

// 1. The number.
foreach (['1033.022.383', '1033022383', 'BE1033022383', 'be 1033.022.383', 'BE-1033-022-383'] as $n) $check(BelgianCompanyRegister::number($n) === '1033022383', "Number $n");
foreach (['', '1033022384', 'BE0123456789', 'FR1033022383', 'NL123456789B01', '103302238', '2033022383'] as $n) $check(BelgianCompanyRegister::number($n) === null, "Not a Belgian number: $n");
$check(BelgianCompanyRegister::vat('1033.022.383') === 'BE1033022383', 'A bare number becomes a VAT number');
$check(BelgianCompanyRegister::vat(' fr 12.345-678901 ') === 'FR12345678901' && BelgianCompanyRegister::vat('BE0123456789') === 'BE0123456789', 'Other numbers are only cleaned');

// 2. The answer.
$record = ['enterpriseNumber' => '1033.022.383', 'name' => 'Société Test', 'statusCode' => 'AC',
    'addressDetail' => ['street' => 'Rue Haute', 'houseNumber' => '1', 'box' => '2', 'zipcode' => '1000', 'city' => 'Bruxelles'],
    'phone' => '+32 460 00 00 00', 'mobile' => '+32484000000', 'email' => 'info@example.com', 'contactSources' => ['email' => 'BCE', 'phone' => 'BCE', 'mobile' => 'ENRICHED']];
$sent = [];
$answer = [200, ['success' => true, 'data' => $record]];
$send = static function (string $url, array $headers) use (&$sent, &$answer): array { $sent[] = [$url, $headers]; return $answer; };
$register = new BelgianCompanyRegister('pk', 'sk', $send);
$c = $register->find('BE1033022383');
$check($c === ['company_name' => 'Société Test', 'tax_number' => 'BE1033022383', 'street' => 'Rue Haute', 'street_number' => '1 bte 2', 'zip' => '1000', 'city' => 'Bruxelles',
    'phone' => '+32460000000', 'email' => 'info@example.com', 'active' => true], 'The company, got ' . json_encode($c, JSON_UNESCAPED_UNICODE));
$check($sent === [['https://companybelgium.be/api/v2/enterprise/1033022383', ['X-API-Key: pk', 'X-API-Secret: sk', 'Accept: application/json']]], 'The request');

$answer[1]['data'] = ['contactSources' => ['email' => 'ENRICHED', 'phone' => 'ENRICHED', 'mobile' => 'ENRICHED']] + $record;
$c = $register->find('BE1033022383');
$check($c['phone'] === '' && $c['email'] === '', 'Guessed contact details are dropped');
$answer[1]['data'] = ['phone' => null, 'contactSources' => ['mobile' => 'BCE']] + $record;
$check($register->find('BE1033022383')['phone'] === '+32484000000', 'The official mobile when there is no phone');
$answer[1]['data'] = ['phone' => '022024111', 'email' => 'not an address'] + $record;
$c = $register->find('BE1033022383');
$check($c['phone'] === '022024111' && $c['email'] === '', 'An unusable e-mail is dropped');
$answer[1]['data'] = ['statusCode' => 'ST'] + $record;
$check($register->find('BE1033022383')['active'] === false, 'A company that stopped');
$answer[1]['data'] = array_diff_key($record, ['statusCode' => 1]);
$check($register->find('BE1033022383')['active'] === true, 'No status: no warning');
foreach ([[0, null], [401, []], [404, ['success' => false]], [429, ['success' => false]], [500, null], [200, null], [200, ['success' => true, 'data' => ['name' => ' ']]], [200, ['success' => true, 'data' => 'x']]] as $bad) {
    $answer = $bad;
    $check($register->find('BE1033022383') === null, 'No company on ' . json_encode($bad));
}
$sent = [];
$check($register->find('FR12345678901') === null && (new BelgianCompanyRegister('', '', $send))->find('BE1033022383') === null && (new BelgianCompanyRegister('pk', '', $send))->find('BE1033022383') === null && $sent === [], 'No request for a foreign number or without both keys');

// 3. The dashboard: clients and invoices ask the same address.
$client = new class extends ApiClient {
    public array $calls = [];
    public array $answers = [];
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    { $this->calls[] = [$endpoint, $body]; [$code, $data] = $this->answers[$endpoint] ?? [404, null]; return ["code" => $code, "type" => "application/json", "data" => $data]; }
    public function post($endpoint, $data, ?int $timeoutMs = null) { $this->calls[] = [$endpoint, $data]; return ['success' => true, 'data' => ['company_name' => 'De VIES']]; }
};
$lookup = '/shops/2/clients/vat-lookup';
$ask = static function (string $number, bool $refresh = false) use ($client, $register): array {
    http_response_code(200); $client->calls = [];
    ShopDashboard::open($client, 2, null, ['tva' => $number] + ($refresh ? ['vies' => 1] : []));
    ShopDashboard::$companies = $register;
    return ShopDashboard::handle('POST', '/dashboard/clients/tva');
};
$ok = [200, ['success' => true, 'data' => $record]];

$answer = $ok;
$client->answers = [$lookup => [200, ['found' => true, 'source' => 'vies', 'client_exists' => false, 'data' => ['company_name' => 'SRL TEST', 'street' => 'RUE HAUTE 1']]]];
$d = $ask('1033.022.383');
$check($client->calls === [[$lookup, ['vat_number' => 'BE1033022383']]], 'TF Buddy is asked first, with the VAT number');
$check($d['trouve'] && $d['source'] === 'BCE' && $d['societe']['company_name'] === 'Société Test' && $d['societe']['zip'] === '1000' && $d['tvaConfirmee'] === true && $d['inactive'] === false, 'New company, got ' . json_encode($d));
$check(!array_key_exists('active', $d['societe']), 'Only client fields in the company');

$client->answers[$lookup] = [200, ['found' => true, 'source' => 'local', 'client_exists' => true, 'assigned_to_shop' => true, 'data' => ['id' => 9, 'company_name' => 'Test', 'phone' => '010', 'email' => '']]];
$d = $ask('BE1033022383');
$check($d['existe'] && $d['rattache'] && $d['societe']['id'] === 9 && $d['societe']['phone'] === '010' && $d['societe']['email'] === 'info@example.com', 'An existing client stays one, with its own phone');
$check($d['tvaConfirmee'] === null, 'Nothing is said about VAT when VIES was not asked');

$client->answers[$lookup] = [404, ['found' => false]];
$d = $ask('BE1033022383');
$check($d['trouve'] && $d['tvaConfirmee'] === false, 'In the register, unknown to VIES');
$answer = [200, ['success' => true, 'data' => ['statusCode' => 'ST'] + $record]];
$check($ask('BE1033022383')['inactive'] === true, 'A company that stopped is said');

$answer = [429, null];
$d = $ask('BE1033022383');
$check(!$d['trouve'] && $d['societe'] === [], 'Over the quota: the answer of TF Buddy');
$client->answers = ['/vies/lookup' => [200, ['valid' => true, 'data' => ['name' => 'De VIES', 'city' => 'Paris']]]];
$d = $ask('FR12345678901');
$check($d['source'] === 'vies' && $d['societe']['company_name'] === 'De VIES' && $d['tvaConfirmee'] === true, 'A foreign number goes to VIES');

$answer = $ok; $client->answers = [];
$d = $ask('BE1033022383');
$check($d['trouve'] && $d['source'] === 'BCE' && $d['tvaConfirmee'] === null, 'TF Buddy and VIES silent: the register still answers');
$d = $ask('BE1033022383', true);
$check($d['source'] === 'BCE' && $client->calls === [] && $d['societe']['street_number'] === '1 bte 2', 'Refreshing a client reads the register');
$check(isset($ask('12345')['error']), 'An unreadable number is refused');

// The number typed without BE is also accepted when the client is created.
$answer = $ok; $client->calls = []; $client->answers = ['/shops/2/clients' => [201, ['data' => ['id' => 12]]]];
ShopDashboard::open($client, 2, null, ['action' => 'creer', 'entreprise' => true, 'champs' => ['tax_number' => '1033.022.383', 'company_name' => 'Société Test']]);
$d = ShopDashboard::handle('POST', '/dashboard/clients/client');
$check(($d['id'] ?? 0) === 12 && $client->calls[0][1]['vat_number'] === 'BE1033022383', 'Created with the VAT number');

// 4. The current B2B page.
$service = new B2BClientService(new B2BClientRepository($client), $register);
$client->calls = [];
$d = $service->viesFetch(2, '1033.022.383');
$check($d['success'] && $d['data']['company_name'] === 'Société Test' && $d['data']['active'] === true && $client->calls === [], 'The current page reads the register');
$answer = [500, null];
$check($service->viesFetch(2, '1033.022.383')['data']['company_name'] === 'De VIES' && $client->calls[0][1] === ['vat_number' => 'BE1033022383'], 'and VIES when it does not answer');

echo "PASS: Belgian companies: $checks checks\n";
