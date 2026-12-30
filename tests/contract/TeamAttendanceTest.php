<?php
/** Clockings of the shop: what the screen receives, before and after TF Buddy has the routes, and what is sent. The answers are fixtures of docs/integrations/shop-attendance-api.md. */
ob_start();
error_reporting(E_ALL & ~E_WARNING);
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
define('API_BASE_URL', 'https://fixture-' . bin2hex(random_bytes(4)) . '.test');
require $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once "$root/services/ShopDashboard/$class.php";
use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard\ShopDashboard;
use function App\User\Services\ShopDashboard\{ptgVue, ptgHeures, ptgServices};

$checks = 0;
$check = function (bool $ok, string $message) use (&$checks): void { if (!$ok) { ob_end_clean(); fwrite(STDERR, "FAILED: $message\n"); exit(1); } $checks++; };

$api = new class extends ApiClient {
    public array $attendance = [404, null];
    public array $shifts = [];
    public array $write = [200, ['day' => []]];
    public array $writes = [];
    public array $reads = [];
    public function __construct() {}
    private function answer(string $path): array
    {
        $this->reads[] = $path;
        if (str_contains($path, '/attendance?')) return $this->attendance;
        if (preg_match('~/schedule\?date=(.+)$~', $path, $m)) return array_key_exists($m[1], $this->shifts) ? $this->shifts[$m[1]] : [200, []];
        if (str_ends_with($path, '/employees')) return [200, [['id' => 1, 'id_shop' => 3, 'name' => 'Ana', 'surname' => 'Un'], ['id' => 2, 'id_shop' => 3, 'name' => 'Bob', 'surname' => 'Deux']]];
        return [200, []];
    }
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        if ($method !== 'GET') { $this->writes[] = [$method, $endpoint, $body]; [$code, $data] = $this->write; } else { [$code, $data] = $this->answer($endpoint); }
        return ['code' => $code, 'type' => '', 'data' => $data];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array { [$code, $data] = $this->answer($path); return ['success' => $code === 200 && is_array($data), 'data' => $data, 'code' => $code]; }, $endpoints);
    }
};
$D = date('Y-m-d', strtotime('-3 days'));
$shift = static fn (int $employee, string $de, string $a, string $day): array => ['id_schedule' => $employee, 'id_employee' => $employee, 'id_shop' => 3, 'display_name' => "P$employee", 'work_date' => $day, 'start_hour' => "$de:00", 'end_hour' => "$a:00"];
$session = static fn (int $id, int $employee, string $in, ?string $out, array $more = []): array => $more + ['id' => $id, 'employee_id' => $employee, 'employee_name' => "Nom $employee", 'shop_id' => 3, 'work_date' => substr($in, 0, 10),
    'clocked_in_at' => $in, 'clocked_out_at' => $out, 'state' => $out ? 'closed' : 'open', 'arrival_status' => 'a_l_heure', 'late_minutes' => 0, 'version' => "s$id", 'correction' => null];
$answer = static fn (array $days, array $sessions, array $absences = [], array $more = []): array => $more + ['shop_id' => 3, 'timezone' => 'UTC', 'permissions' => ['correct' => true, 'validate' => true],
    'days' => array_map(static fn ($d) => ['date' => $d, 'status' => 'open', 'version' => "d-$d"], $days), 'sessions' => $sessions, 'absences' => $absences];
$read = function (array $query) use ($api): array { ShopDashboard::open($api, 3, null); $_GET = $query + ['shop' => '3']; return ShopDashboard::handle('GET', '/dashboard/equipe/pointages'); };
$lines = static fn (array $day): array => array_column($day['lignes'], 'etat', 'employe');

// 1. The routes do not exist yet: an empty 404. The planning alone, nothing deduced, nothing to press.
$api->shifts = [$D => [200, [$shift(1, '06:00', '13:00', $D), $shift(2, '09:00', '17:00', $D)]]];
$r = $read(['du' => $D]); $day = $r['jours'][0];
$check($r['lu'] === false && $r['motif'] === 'absent' && str_contains($r['texte'], 'pas encore'), 'Missing route: said');
$check($day['prevu'] === 900 && $day['pointe'] === null && $day['aCorriger'] === null && $day['retards'] === null, 'Planned hours only');
$check(array_unique(array_column($day['lignes'], 'etat')) === [null] && $day['validable'] === false && $day['statut'] === null, 'Nobody is called missing');
$check(array_column($day['lignes'], 'nom') === ['Ana Un', 'Bob Deux'], 'The names of the team');
$check($r['droits'] === ['corriger' => false, 'valider' => false], 'No action');
// A refused shop and a failure are other things.
$api->attendance = [404, ['error' => 'ORDER_NOT_FOUND']]; $check($read(['du' => $D])['motif'] === 'refus', 'A refusal is not a missing route');
$api->attendance = [403, ['error' => 'forbidden']]; $check($read(['du' => $D])['motif'] === 'refus', 'Forbidden');
foreach ([[500, null], [503, ['error' => 'x']], [0, null], [200, null], [200, ['sessions' => []]]] as $bad) { $api->attendance = $bad; $check($read(['du' => $D])['motif'] === 'panne', 'Failure ' . $bad[0]); }
$api->attendance = [200, $answer([$D], [], [], ['shop_id' => 4])]; $check($read(['du' => $D])['lu'] === false, 'The answer of another shop is not shown');

// 2. The states of a day.
$t = static fn (string $h, ?string $d = null): string => ($d ?? $GLOBALS['D']) . 'T' . $h . ':00Z';
$api->shifts[$D] = [200, [$shift(1, '06:00', '13:00', $D), $shift(2, '09:00', '17:00', $D), $shift(4, '07:30', '15:30', $D), $shift(5, '13:00', '18:30', $D), $shift(6, '13:00', '18:30', $D)]];
$api->attendance = [200, $answer([$D], [$session(1, 1, $t('06:17'), $t('13:02'), ['arrival_status' => 'retard', 'late_minutes' => 17]), $session(2, 2, $t('08:57'), $t('17:06')),
    $session(3, 3, $t('14:00'), $t('18:00'), ['arrival_status' => 'hors_planning']), $session(4, 4, $t('07:28'), null, ['state' => 'missed_exit'])], [['id' => 1, 'employee_id' => 6, 'employee_name' => 'Nom 6', 'date' => $D]])];
$r = $read(['du' => $D]); $day = $r['jours'][0];
$check($lines($day) === [1 => 'retard', 4 => 'depart_oublie', 2 => 'a_l_heure', 6 => 'absence', 5 => 'pas_pointe', 3 => 'hors_planning'], 'States: ' . json_encode($lines($day)));
$check([$day['prevu'], $day['pointe'], $day['retards'], $day['aCorriger'], $day['validable']] === [420 + 480 + 480 + 330 + 330, 405 + 489 + 240, 1, 2, false], 'Totals, and no validation');
$check(array_column($day['lignes'], 'nom', 'employe')[3] === 'Nom 3', 'Someone outside the team keeps a name');
$check(count(array_filter($api->reads, fn ($p) => str_contains($p, '/attendance?from=' . $D . '&to=' . $D))) > 0, 'The period asked');
// Corrected and noted absent: ready. Lateness and work outside the planning do not block.
$api->attendance[1]['sessions'][3] = $session(4, 4, $t('07:28'), $t('15:34'), ['correction' => ['reason' => 'oubli']]);
$api->attendance[1]['absences'][] = ['employee_id' => 5, 'date' => $D];
$day = $read(['du' => $D])['jours'][0];
$check($lines($day)[4] === 'corrige' && $lines($day)[5] === 'absence' && $day['aCorriger'] === 0 && $day['validable'] === true, 'Ready to validate');
$kept = $api->attendance;
$api->attendance[1]['permissions']['validate'] = false; $check($read(['du' => $D])['jours'][0]['validable'] === false, 'Not without the right');
$api->attendance = $kept; $api->attendance[1]['days'][0]['status'] = 'validated'; $day = $read(['du' => $D])['jours'][0]; $check($day['statut'] === 'valide' && !$day['validable'], 'A validated day');
$api->attendance = $kept; $plan = $api->shifts[$D]; $api->shifts[$D] = [500, null]; $r = $read(['du' => $D]);
$check($r['nonLus'] === [$D] && $r['jours'][0]['validable'] === false && $r['jours'][0]['prevu'] === null && $lines($r['jours'][0])[2] === 'a_l_heure', 'Without the planning, a missing person would go unseen, and nobody is called outside it');
$api->shifts[$D] = $plan;

// 3. Today, nights, change of clocks, week.
$zone = new DateTimeZone('Europe/Brussels');
$view = static fn (array $days, array $data, array $shifts, string $now): array => ptgVue($days, ['lu' => true, 'motif' => null, 'texte' => null, 'zone' => $zone, 'd' => $data], $shifts, [], new DateTimeImmutable($now, new DateTimeZone('UTC')));
$plan = static fn (int $e, string $de, string $a): array => ptgServices([['id_employee' => $e, 'display_name' => "P$e", 'start_hour' => "$de:00", 'end_hour' => $a === '24:00' ? '23:59:59' : "$a:00"]], 3, '2026-01-01')[0];
$day = $view(['2026-12-18'], $answer(['2026-12-18'], [$session(1, 1, '2026-12-18T05:00:00Z', null)]), ['2026-12-18' => [$plan(1, '06:00', '13:00'), $plan(2, '08:00', '12:00'), $plan(3, '14:00', '18:00')]], '2026-12-18T09:00:00Z')['jours'][0];
$check($lines($day) === [1 => 'en_cours', 2 => 'pas_pointe', 3 => 'a_venir'] && $day['enCours'] === 2 && !$day['validable'], 'Today: at work, late to clock in, not yet expected');
$check($day['lignes'][0]['pointages'][0]['de'] === '06:00', 'The hours are those of the shop');
$night = $view(['2026-12-17'], $answer(['2026-12-17'], [$session(1, 1, '2026-12-17T21:00:00Z', '2026-12-18T05:00:00Z'), $session(2, 2, '2026-12-17T21:00:00Z', null)]), ['2026-12-17' => []], '2026-12-18T09:00:00Z')['jours'][0];
$check($night['lignes'][0]['minutes'] === 480 && $night['lignes'][0]['pointages'][0]['lendemain'] === true, 'A night belongs to the day it starts');
$check($lines($night)[2] === 'en_cours', 'Still at work after midnight');
$check($lines($view(['2026-12-17'], $answer(['2026-12-17'], [$session(2, 2, '2026-12-17T07:00:00Z', null)]), ['2026-12-17' => []], '2026-12-18T09:00:00Z')['jours'][0])[2] === 'depart_oublie', 'Open for more than sixteen hours: forgotten');
$check($view(['2026-10-24'], $answer(['2026-10-24'], [$session(1, 1, '2026-10-24T20:00:00Z', '2026-10-25T05:00:00Z')]), ['2026-10-24' => []], '2026-12-18T09:00:00Z')['jours'][0]['pointe'] === 540, 'The hour that comes twice is counted');
$split = $view(['2026-12-18'], $answer(['2026-12-18'], [$session(1, 1, '2026-12-18T05:00:00Z', '2026-12-18T09:00:00Z')]), ['2026-12-18' => [$plan(1, '06:00', '10:00'), $plan(1, '16:00', '20:00')]], '2026-12-18T12:00:00Z')['jours'][0];
$check($split['enCours'] === 1 && !$split['validable'], 'A second shift still to come');
$nights = $view(['2026-12-17'], $answer(['2026-12-17'], [$session(1, 1, '2026-12-17T21:00:00Z', '2026-12-18T05:00:00Z')]), ['2026-12-17' => [$plan(1, '22:00', '06:00'), $plan(2, '22:00', '06:00'), $plan(3, '16:00', '24:00')]], '2026-12-19T09:00:00Z')['jours'][0];
$check($lines($nights) === [3 => 'pas_pointe', 1 => 'a_l_heure', 2 => 'pas_pointe'] && $nights['prevu'] === 1440 && $nights['aCorriger'] === 2, 'Planned nights are expected too');
$check($nights['lignes'][0]['services'] === [['de' => '16:00', 'a' => '00:00', 'lendemain' => true]], 'Midnight can be typed again');
$monday = date('Y-m-d', strtotime($D . ' -' . ((int) date('N', strtotime($D)) - 1) . ' days'));
$week = $read(['du' => $monday, 'jours' => '7']); $check(count($week['jours']) === 7 && $week['du'] === $monday, 'A week');
foreach (['x', '2026-02-31', ['a'], '2019-01-01'] as $bad) $check(isset($read(['du' => $bad])['error']), 'Date refused');
$check(ptgHeures(['date' => '2026-07-01', 'de' => '06:00', 'a' => '13:00'], $zone) === ['clocked_in_at' => '2026-07-01T04:00:00Z', 'clocked_out_at' => '2026-07-01T11:00:00Z'], 'Summer time');
$check(ptgHeures(['date' => '2026-12-01', 'de' => '22:00', 'a' => '06:00'], $zone) === ['clocked_in_at' => '2026-12-01T21:00:00Z', 'clocked_out_at' => '2026-12-02T05:00:00Z'], 'A night typed');
$check(ptgHeures(['date' => '2026-10-25', 'de' => '02:30', 'a' => '10:00'], $zone, ['clocked_in_at' => '2026-10-25T00:30:00Z', 'clocked_out_at' => null])['clocked_in_at'] === '2026-10-25T00:30:00Z', 'An hour left as it was keeps its instant');
$check(is_array(ptgHeures(['date' => '2026-12-01', 'de' => '14:00', 'a' => '06:00'], $zone)), 'Sixteen hours crossing midnight');
$check(is_string(ptgHeures(['date' => '2026-03-29', 'de' => '02:30', 'a' => '06:00'], $zone)), 'Missing spring hour');
$check(is_string(ptgHeures(['date' => '2026-10-24', 'de' => '14:00', 'a' => '06:00'], $zone)), 'Seventeen actual hours');
$check(is_array(ptgHeures(['date' => '2026-03-28', 'de' => '13:00', 'a' => '06:00'], $zone)), 'Sixteen real hours in spring');
$fold = ['date' => '2026-10-25', 'de' => '02:50', 'a' => '02:15'];
$expectedFold = ['clocked_in_at' => '2026-10-25T00:50:00Z', 'clocked_out_at' => '2026-10-25T01:15:00Z'];
$check(ptgHeures($fold, $zone) === $expectedFold, 'The same night has two local hours numbered 02');
$check(ptgHeures(['de' => '02:45'] + $fold, $zone, $expectedFold)['clocked_in_at'] === '2026-10-25T00:45:00Z', 'Keep the earlier occurrence on minute correction');
$check(ptgHeures(['occurrence_a' => '1', 'de' => '01:45'] + $fold, $zone)['clocked_out_at'] === '2026-10-25T00:15:00Z', 'First passage');
$check(ptgHeures(['occurrence_a' => '2', 'de' => '01:45'] + $fold, $zone)['clocked_out_at'] === '2026-10-25T01:15:00Z', 'Second passage');
$check(is_string(ptgHeures(['occurrence_de' => '2'] + $fold, $zone)), 'Cannot go back in real time');
$check(is_string(ptgHeures(['occurrence_de' => '2', 'de' => '01:20'] + $fold, $zone)), 'No invented passage for ordinary hours');
$check(ptgHeures(['occurrence_de' => '1'] + $fold, $zone, ['clocked_in_at' => '2026-10-25T00:50:41Z'])['clocked_in_at'] === '2026-10-25T00:50:41Z', 'Preserve seconds on the same passage');
$after = $view(['2026-12-18'], $answer(['2026-12-18'], [$session(1, 1, '2026-12-18T05:00:59Z', '2026-12-18T09:00:00Z')]), ['2026-12-18' => [$plan(1, '06:00', '10:00'), $plan(1, '16:00', '20:00')]], '2026-12-19T12:00:00Z')['jours'][0];
$check($after['validable'] && $after['aCorriger'] === 0 && $after['pointe'] === 239, 'One person worked only the first shift, with actual whole minutes');
foreach ([['13:59', '06:00'], ['08:00', '08:00'], ['8:00', '12:00'], ['25:00', '26:00']] as [$de, $a]) $check(is_string(ptgHeures(['date' => '2026-12-01', 'de' => $de, 'a' => $a], $zone)), "Hours refused: $de–$a");
$check(is_string(ptgHeures(['date' => date('Y-m-d', strtotime('+2 days')), 'de' => '08:00', 'a' => '09:00'], $zone)), 'Not an hour to come');

// 4. The writes.
$op = str_repeat('ab12', 10);
$write = function (string $method, string $path, array $body, array $answer = [200, ['day' => []]]) use ($api): array {
    $_GET = []; $api->writes = []; $api->write = $answer; http_response_code(200);
    ShopDashboard::open($api, 3, null, $body); return ShopDashboard::handle($method, '/dashboard/equipe/pointages' . $path);
};
$api->attendance = $kept;
$fix = ['id' => 4, 'version' => 's4', 'date' => $D, 'de' => '07:28', 'a' => '15:34', 'motif' => 'oubli', 'operation' => $op];
$check($write('PATCH', '', $fix) === ['ok' => true] && $api->writes === [['PATCH', '/attendance/4', ['operation_id' => $op, 'version' => 's4', 'clocked_in_at' => $t('07:28'), 'clocked_out_at' => $t('15:34'), 'reason' => 'oubli']]], 'A correction');
$check(isset($write('PATCH', '', ['id' => 99] + $fix)['error']) && $api->writes === [], 'Not a clocking of this shop: nothing is sent');
foreach ([['motif' => 'autre'], ['operation' => 'court'], ['date' => 'x'], ['a' => '07:28'], ['de' => '<b>']] as $bad) $check(isset($write('PATCH', '', $bad + $fix)['error']) && $api->writes === [], 'Refused before TF Buddy: ' . key($bad));
$check($write('POST', '', ['employe' => 5, 'date' => $D, 'de' => '13:00', 'a' => '18:30', 'motif' => 'panne', 'operation' => $op], [201, []]) === ['ok' => true]
    && $api->writes === [['POST', '/shops/3/attendance', ['operation_id' => $op, 'employee_id' => 5, 'date' => $D, 'clocked_in_at' => $t('13:00'), 'clocked_out_at' => $t('18:30'), 'reason' => 'panne']]], 'A forgotten clocking');
$check($write('POST', '/absence', ['employe' => 5, 'date' => $D, 'operation' => $op], [201, []]) === ['ok' => true] && $api->writes === [['POST', '/shops/3/absences', ['operation_id' => $op, 'employee_id' => 5, 'date' => $D]]], 'An absence');
$check($write('POST', '/jour', ['date' => $D, 'version' => 'd1', 'statut' => 'valide', 'operation' => $op, 'shop' => 9]) === ['ok' => true]
    && $api->writes === [['PUT', "/shops/3/attendance/days/$D", ['operation_id' => $op, 'version' => 'd1', 'status' => 'validated']]], 'A day, always of the shop of the session');
$write('POST', '/jour', ['date' => $D, 'version' => 'd2', 'statut' => 'ouvert', 'operation' => $op]); $check($api->writes[0][2]['status'] === 'open', 'Opened again');
$check(isset($write('POST', '/jour', ['date' => $D, 'version' => '', 'statut' => 'valide', 'operation' => $op])['error']) && $api->writes === [], 'Not without the version seen');
$no = $write('PATCH', '', $fix, [409, ['error' => 'state_changed']]); $check($no['relire'] === true && $no['motif'] === 'state_changed' && http_response_code() === 409, 'Changed in between: read again');
$no = $write('PATCH', '', $fix, [409, ['error' => 'attendance_overlap']]); $check($no['relire'] === false && str_contains($no['error'], 'chevauchent'), 'Overlap');
$no = $write('PATCH', '', $fix, [0, null]); $check(($no['incertain'] ?? false) === true, 'No answer: uncertain');
foreach ([500, 502, 504] as $code) $check(($write('PATCH', '', $fix, [$code, null])['incertain'] ?? false) === true, "Cut on the way ($code): uncertain");
$no = $write('PATCH', '', $fix, [503, ['error' => 'migration_missing']]); $check(empty($no['incertain']), 'A refusal with words is a refusal');
$no = $write('POST', '/absence', ['employe' => 5, 'date' => $D, 'operation' => $op], [422, ['error' => 'employee_not_in_shop']]);
$check($no['relire'] && str_contains($no['error'], 'planning'), 'A changed schedule needs a fresh read');
$no = $write('POST', '/absence', ['employe' => 5, 'date' => $D, 'operation' => $op], [404, null]); $check(($no['motif'] ?? '') === 'absent', 'The route is not there yet');
$no = $write('PATCH', '', $fix, [401, ['error' => 'unauthorized']]); $check(($no['magasinExpire'] ?? false) === true, 'Session expired');
$api->attendance = [502, null]; $check(($write('PATCH', '', $fix)['incertain'] ?? false) === true && $api->writes === [], 'A retry that cannot read first keeps its number');
$api->attendance = [404, null]; $no = $write('PATCH', '', $fix); $check(isset($no['error']) && $api->writes === [], 'No write without the clockings');

// A later shop move cannot change the wall time in the edit form or the correction sent to the API.
$api->attendance = [200,$answer([$D],[$session(4,4,$t('07:28'),$t('15:34'),['attendance_timezone'=>'Asia/Tokyo'])])];
$historic = $read(['du'=>$D]);
$row = array_column($historic['jours'][0]['lignes'],null,'employe')[4]['pointages'][0];
$check($row['de']==='16:28' && $row['a']==='00:34' && $row['lendemain'] && $row['fuseau']==='Asia/Tokyo', 'Historical hours');
$check($row['offsets'][0][1] === 32400 && $historic['fuseau'] === 'UTC', 'Historical form offsets are separate from new entries');
$write('PATCH', '', ['de'=>'16:29','a'=>'00:34']+$fix);
$check($api->writes[0][2]['clocked_in_at']===$t('07:29') && $api->writes[0][2]['clocked_out_at']===$t('15:34'), 'Correction uses the saved timezone');

ob_end_clean();
echo "Team attendance: $checks checks passed\n";
