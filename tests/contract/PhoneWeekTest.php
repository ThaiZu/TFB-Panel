<?php
declare(strict_types=1);

/** Semaine on the phone: tasks and waste day by day (services/ShopDashboard/tasks.php, ep_exploitation_semaine_jours). */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
// Its own address: the readings kept by this test are never those of a real server.
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://week-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

$api = new class extends ApiClient {
    public array $calls = [];
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array { $this->calls[] = $path; return ['success' => false, 'data' => null, 'code' => 503]; }, $endpoints);
    }
};
ShopDashboard::open($api, 7, null);
$ask = static fn (string $path): array => ShopDashboard::handle('GET', $path);
// Nothing readable: seven days, no invented zero.
$_GET = ['date' => '2026-11-18']; $answer = $ask('/exploitation/semaine-jours');
$body = $answer['body'] ?? $answer[1] ?? $answer;
if (is_string($body)) $body = json_decode($body, true);
$check(count($body['jours'] ?? []) === 7 && $body['jours'][0]['date'] === '2026-11-16' && $body['jours'][6]['date'] === '2026-11-22', 'Monday to Sunday of the asked day');
foreach ($body['jours'] as $day) $check($day['controles'] === null && $day['poubelle'] === null, 'What TF Buddy does not give stays unknown, never zero');
$check($api->calls !== [] && !array_filter($api->calls, static fn (string $c): bool => preg_match('~shops?/(?!7\b)\d+~', $c) === 1), 'Only the shop of the account is read');
echo "PASS ($checks checks)\n";
