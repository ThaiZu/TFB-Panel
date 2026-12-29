<?php
/** The team list of one shop is refused by TF Buddy: the reason is said, the planning stays usable, the other shops change nothing. TF Buddy's answers are fixtures. */
ob_start();
error_reporting(E_ALL & ~E_WARNING);
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
define('API_BASE_URL', 'https://fixture-' . bin2hex(random_bytes(4)) . '.test');
require $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once "$root/services/ShopDashboard/$class.php";
use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = function (bool $ok, string $message) use (&$checks): void { if (!$ok) { ob_end_clean(); fwrite(STDERR, "FAILED: $message\n"); exit(1); } $checks++; };
$today = date('Y-m-d');
$day = static fn (int $n): string => date('Y-m-d', strtotime("$today $n days"));

$api = new class extends ApiClient {
    public array $list = [];      // shop => [code, body] of the plain list
    public array $positions = []; // shop => [code, body] of the list with positions
    public array $shifts = [];    // shop => date => rows
    public array $writes = [];
    public int $reads = 0;
    public function __construct() {}
    private function answer(string $path): array
    {
        $this->reads++;
        if (preg_match('~^/shops/(\d+)/employees(\?include=positions)?$~', $path, $m)) return isset($m[2]) ? $this->positions[$m[1]] : $this->list[$m[1]];
        if (preg_match('~^/shops/(\d+)/schedule\?date=(.+)$~', $path, $m)) return [200, $this->shifts[$m[1]][$m[2]] ?? []];
        if (str_contains($path, 'workstations')) return [200, [['id' => 1, 'name' => 'Vente', 'sector_id' => 1]]];
        return [200, []];
    }
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        if ($method !== 'GET') { $this->writes[] = [$method, $endpoint, $body]; return ['code' => 201, 'type' => '', 'data' => ['inserted_id' => 900]]; }
        [$code, $data] = $this->answer($endpoint);
        return ['code' => $code, 'type' => '', 'data' => $data];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array { [$code, $data] = $this->answer($path); return ['success' => $code === 200 && is_array($data), 'data' => $data, 'code' => $code]; }, $endpoints);
    }
};
$shift = static fn (int $id, int $employee, string $name, string $date, int $shop): array => ['id_schedule' => $id, 'id_employee' => $employee, 'id_shop' => $shop, 'display_name' => $name, 'work_date' => $date, 'start_hour' => '08:00:00', 'end_hour' => '12:00:00'];
$team = static fn (int $shop): array => [['id' => 11, 'id_shop' => $shop, 'name' => 'Ana', 'surname' => 'Test', 'money_per_hour' => 15, 'workstations' => [['id' => 1, 'name' => 'Vente']]]];
$api->list = [2 => [200, $team(2)], 4 => [500, ['description' => 'FIXTURE_REASON']]];
$api->positions = $api->list;
$api->shifts = [4 => [$day(0) => [$shift(1, 21, 'Sara', $day(0), 4), $shift(2, 99, 'Ailleurs', $day(0), 9)], $day(-20) => [$shift(3, 22, 'Nathan', $day(-20), 4)], $day(-40) => [$shift(4, 23, 'Ancien', $day(-40), 4)]]];
$get = function (int $shop, string $path, array $query = []) use ($api): array { ShopDashboard::open($api, $shop, null); $_GET = $query + ['shop' => (string) $shop]; return ShopDashboard::handle('GET', $path); };
$planning = fn (int $shop): array => $get($shop, '/dashboard/equipe/planning', ['du' => $GLOBALS['today'], 'jours' => 1]);

// The shop whose list is read: as before.
$ok = $planning(2);
$check(!isset($ok['error']) && $ok['equipeSecours'] === null && array_column($ok['employes'], 'taux') === [15.0], 'A shop whose list is read keeps its team and rates');
$check(!isset($get(2, '/dashboard/equipe/carte')['error']), 'And its map');

// The shop whose list is refused.
$map = $get(4, '/dashboard/equipe/carte');
$check(str_contains($map['error'] ?? '', 'HTTP 500 : FIXTURE_REASON'), 'The map says why: ' . ($map['error'] ?? 'no error'));
$refused = $planning(4);
$check(!isset($refused['error']), 'The planning opens: ' . ($refused['error'] ?? ''));
$check(str_contains((string) $refused['equipeSecours'], 'HTTP 500 : FIXTURE_REASON'), 'And says why the list is missing');
$check(array_column($refused['employes'], 'nom') === ['Nathan', 'Sara'], 'The people of the last four weeks, this shop only: ' . implode(', ', array_column($refused['employes'], 'nom')));
$check(array_unique(array_column($refused['employes'], 'actif')) === [true], 'They can be planned');
$check($refused['jours'][0]['ca'] === null && $refused['jours'][0]['objectif'] === null, 'No staff cost share without the hourly rates');

// Writes.
$write = function (string $method, array $body) use ($api): array {
    $_GET = []; $api->writes = [];
    ShopDashboard::open($api, 4, null, $body + ['date' => $GLOBALS['today']]);
    return ShopDashboard::handle($method, '/dashboard/equipe/service');
};
$added = $write('POST', ['employe' => 22, 'de' => '13:00', 'a' => '17:00']);
$check(($added['ok'] ?? false) === true, 'A shift is added: ' . ($added['error'] ?? ''));
$check($api->writes === [['POST', '/schedule', ['id_employee' => 22, 'work_date' => $today, 'start_hour' => '13:00:00', 'end_hour' => '17:00:00']]], 'Once, with the usual body');
foreach ([23, 99, 404] as $who) { $no = $write('POST', ['employe' => $who, 'de' => '13:00', 'a' => '17:00']); $check(isset($no['error']) && $api->writes === [], "Not of the recent team: $who"); }
$no = $write('POST', ['employe' => 21, 'de' => '09:00', 'a' => '10:00']); $check(($no['motif'] ?? '') === 'chevauchement' && $api->writes === [], 'Two shifts still may not overlap');
$check(($write('PATCH', ['id' => 1, 'de' => '08:00', 'a' => '13:00'])['ok'] ?? false) === true && $api->writes[0][1] === '/schedule/1', 'A shift is changed without the list');
$check(($write('DELETE', ['id' => 1])['ok'] ?? false) === true && $api->writes[0][0] === 'DELETE', 'And removed');

// Every way the list can be missing has its own words.
foreach (['HTTP 403 : NOPE' => [403, ['description' => 'NOPE']], 'HTTP 200, réponse vide ou illisible' => [200, null], 'pas de réponse' => [0, null]] as $words => $answer) {
    $api->list[4] = $api->positions[4] = $answer;
    $check(str_contains($get(4, '/dashboard/equipe/carte')['error'] ?? '', $words), "Said: $words");
}
// Only the positions fail: the plain list is enough.
$api->list[4] = [200, $team(4)]; $api->positions[4] = [500, null];
$plain = $planning(4);
$check($plain['equipeSecours'] === null && in_array(15.0, array_column($plain['employes'], 'taux'), true), 'The plain list replaces the one with positions');
$check(!isset($get(4, '/dashboard/equipe/carte')['error']), 'For the map too');
// Nobody known at all: an error, not an empty team.
$api->list[6] = $api->positions[6] = [500, null];
$check(str_contains($planning(6)['error'] ?? '', 'HTTP 500'), 'Without the list and without a schedule, the reason');

ob_end_clean();
echo "Team list refused: $checks checks passed\n";
