<?php
declare(strict_types=1);

/** The yearly report of a person (services/ShopDashboard/person_report.php): hours of the planning, sales, and the sellers of the shop. */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
// Its own address: the readings kept by this test are never those of a real server.
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://person-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$same = static function (mixed $expected, mixed $actual, string $what) use (&$checks): void {
    $checks++;
    if ($expected !== $actual) throw new RuntimeException($what . ': ' . json_encode($actual) . ' instead of ' . json_encode($expected));
};

$api = new class extends ApiClient {
    public array $calls = [];
    /** The start of an address => its answer; null: refused. */
    public array $answers = [];
    public function __construct() {}
    private function answer(string $path): array
    {
        $this->calls[] = $path;
        foreach ($this->answers as $start => $data) {
            if (str_starts_with($path, $start)) return ['success' => $data !== null, 'data' => $data, 'code' => $data !== null ? 200 : 403];
        }
        return ['success' => true, 'data' => [], 'code' => 200];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array { return array_map($this->answer(...), $endpoints); }
    public function exchange(string $method, string $endpoint, ?array $data = null, int $timeoutSeconds = 30, bool $json = true, ?string $language = null): array
    {
        $r = $this->answer($endpoint);
        return ['code' => $r['code'], 'data' => $r['data'], 'type' => 'application/json'];
    }
};
ShopDashboard::open($api, 7, null);
$ask = static function (string $path, array $query): array {
    $_GET = ['shop' => '7'] + $query; http_response_code(200);
    return ShopDashboard::handle('GET', '/dashboard/equipe/personne/rapport' . $path);
};

$year = (int) date('Y') - 1; $m = $year . '-05';
$person = static fn (int $id, string $name, int $shop = 7): array => ['id' => $id, 'id_shop' => $shop, 'name' => $name, 'surname' => 'Test', 'display_name' => $name . ' T.', 'soft_delete' => 0];
$shift = static fn (int $id, string $day, string $from, string $to, int $shop = 7): array => ['id_schedule' => 1, 'id_employee' => $id, 'id_shop' => $shop, 'work_date' => $day, 'start_hour' => $from, 'end_hour' => $to];
$sold = static fn (string $name, int $tickets, float $taken): array => ['display_name' => $name, 'transactions_qty' => $tickets, 'total_receipt_value' => $taken];
$team = '/shops/7/employees'; $sales = '/shops/7/statistics/sales/employees/'; $planning = '/shops/7/schedule';
$api->answers = [
    $team => [$person(1, 'Anna'), $person(2, 'Bob'), $person(3, 'Chris'), $person(9, 'Else', 8)],
    $sales . $m . '-04' => [$sold('Anna T.', 40, 400.0), $sold('Bob T.', 60, 900.0), $sold('Chris T.', 5, 50.0)],
    $sales . $m . '-05' => [$sold('Anna T.', 10, 100.0)],
    $sales . $m . '-06' => null, $sales . $m . '-07' => null,
    $planning => [
        // A split day is two shifts; the night belongs to the day it starts; another shop never counts.
        $shift(1, $m . '-04', '08:00:00', '12:00:00'), $shift(1, $m . '-04', '14:00:00', '16:00:00'), $shift(1, $m . '-06', '22:00:00', '02:00:00'),
        $shift(2, $m . '-04', '08:00:00', '17:00:00'), $shift(3, $m . '-04', '04:00:00', '12:00:00'), $shift(1, $m . '-08', '08:00:00', '18:00:00', 8),
    ],
];

$r = $ask('/mois', ['id' => '1', 'mois' => $m]);
$same([600, 3], [$r['minutes'], $r['services']], 'Hours and shifts of the month');
$same([500.0, 50], [$r['ca'], $r['tickets']], 'Every sale of the person');
$same([400.0, 360], [$r['caHeures'], $r['minutesVente']], 'Takings per hour: neither a day without a shift, nor hours whose sales were not read');
$same(1, $r['nonLus'], 'Of the two days not read, only the one this person worked is missing');
$same(['ca' => 1400.0, 'caHeures' => 1300.0, 'tickets' => 110, 'minutesVente' => 900], $r['equipe'], 'The sellers of the shop, without the baker who rang up five tickets');
$same([true, true], [$r['planningLu'], $r['ventesLues']], 'Both readings came');
$asked = array_values(array_filter($api->calls, static fn (string $c): bool => str_starts_with($c, $planning)));
$same([$planning . '?start_date=' . $m . '-01&end_date=' . $m . '-31'], $asked, 'One reading of the planning for the month');
$same([], array_values(array_filter($api->calls, static fn (string $c): bool => preg_match('~shops/(?!7\b)\d+~', $c) === 1)), 'Only the shop of the account is read');

$before = count($api->calls); $ask('/mois', ['id' => '2', 'mois' => $m]);
$again = array_filter(array_slice($api->calls, $before), static fn (string $c): bool => str_starts_with($c, $sales));
$same(2, count($again), 'The sales already read serve the next person: only the two refused days are asked again');

$api->answers[$planning] = null;
$r = $ask('/mois', ['id' => '1', 'mois' => $m]);
$same([false, 0, 500.0, 0], [$r['planningLu'], $r['minutes'], $r['ca'], $r['minutesVente']], 'Without the planning: the sales stay, no hours are invented');

$same(400, [$ask('/mois', ['id' => '1', 'mois' => $year . '-13']), http_response_code()][1], 'A month that does not exist');
$same(422, [$ask('/mois', ['id' => '1', 'mois' => ((int) date('Y') + 1) . '-02']), http_response_code()][1], 'A month to come');
$same(404, [$ask('/mois', ['id' => '9', 'mois' => $m]), http_response_code()][1], 'A person of another shop');

$note = static fn (int $id, string $day, int $rating): array => ['id' => $id, 'id_employee' => 1, 'id_schedule' => $id, 'evaluated_date' => $day, 'start_hour' => '08:00:00', 'end_hour' => '12:00:00', 'rating' => $rating, 'note' => ' Bien ', 'evaluated_by' => 2];
$api->answers = ['/employees/1/evaluations' => ['data' => [$note(5, $m . '-04', 4), $note(6, $m . '-09', 5)]]] + $api->answers;
$r = $ask('', ['id' => '1']);
$same([true, false, [6, 5]], [$r['lues'], $r['homonyme'], array_column($r['evaluations'], 'id')], 'The evaluations, the latest first');
$same(['Bien', 'Bob Test', 5], [$r['evaluations'][0]['mot'], $r['evaluations'][0]['par'], $r['evaluations'][0]['note']], 'The word, the author and the rating');
$api->answers['/employees/1/evaluations'] = null;
$api->answers[$team][] = ['id' => 4, 'soft_delete' => 1] + $person(4, 'Anna');
$r = $ask('', ['id' => '1']);
$same([false, true, []], [$r['lues'], $r['homonyme'], $r['evaluations']], 'Refused evaluations are said, and so is a namesake at the till');
echo "PASS ($checks checks)\n";
