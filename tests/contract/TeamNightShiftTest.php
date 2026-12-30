<?php
/** Night shifts in the team planning: a service that crosses midnight belongs to the day it starts, lasts 12 h at most, and the day view reads the day before. Fictitious team. */
ob_start();
error_reporting(E_ALL & ~E_WARNING);
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
define('API_BASE_URL', 'https://fixture-' . bin2hex(random_bytes(4)) . '.test');
require $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once "$root/services/ShopDashboard/$class.php";
use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard\ShopDashboard;
use function App\User\Services\ShopDashboard\{eqpServices, eqpPlanningDonnees};

$api = new class extends ApiClient {
    /** @var array<string, array{int, mixed}> planning par date */
    public array $shifts = [];
    public array $write = [200, ['id_schedule' => 99]];
    public array $writes = [];
    public array $reads = [];
    public function __construct() {}
    private function answer(string $path): array
    {
        $this->reads[] = $path;
        if (preg_match('~/schedule\?date=(.+)$~', $path, $m)) { return $this->shifts[$m[1]] ?? [200, []]; }
        if (str_contains($path, '/employees')) { return [200, [['id' => 7, 'id_shop' => 3, 'name' => 'Nuit', 'surname' => 'Un'], ['id' => 8, 'id_shop' => 3, 'name' => 'Jour', 'surname' => 'Deux']]]; }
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
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) { ob_end_clean(); fwrite(STDERR, "FAILED: $message\n"); exit(1); } $checks++; };
ShopDashboard::open($api, 3, null);

/* ── La lecture garde la nuit ─────────────────────────────────────────────────────────────────────────────────── */
$sv = static fn (int $id, int $emp, string $de, string $a): array => ['id_schedule' => $id, 'id_employee' => $emp, 'id_shop' => 3, 'work_date' => '2026-12-29', 'start_hour' => $de, 'end_hour' => $a];
$rep = [
    $sv(1, 7, '22:00:00', '06:00:00'),   // la nuit du fournil
    $sv(2, 8, '22:00:00', '23:59:59'),   // minuit du panel : pas une nuit
    $sv(3, 9, '23:55:00', '00:05:00'),   // dix minutes à cheval sur minuit
    $sv(4, 9, '08:00:00', '08:00:00'),   // vingt-quatre heures : jeté
    $sv(5, 9, '22:00:00', '11:00:00'),   // treize heures : jeté
];
$L = eqpServices($rep, 3, '2026-12-29');
$check(count($L) === 3, 'Trois services gardés sur cinq, les deux impossibles jetés');
$check(array_column($L, 'id') === [1, 2, 3], 'Triés sur l’heure de début');

$n = $L[0];
$check($n['de'] === '22:00' && $n['a'] === '06:00', 'La nuit garde ses heures d’horloge');
$check($n['lendemain'] === true && $n['fin'] === 1800, 'La nuit finit le lendemain, 1800 minutes après le début du jour');
$check($n['fin'] - 1320 === 480, 'La nuit dure huit heures');

$m = $L[1];
$check($m['a'] === '24:00' && $m['lendemain'] === false && $m['fin'] === 1440, 'Minuit du panel clôt la journée, ce n’est pas une nuit');
$check($m['fin'] - 1320 === 120, 'De 22:00 à minuit, deux heures');

$c = $L[2];
$check($c['de'] === '23:55' && $c['a'] === '00:05' && $c['lendemain'] === true, 'La courte nuit garde ses heures d’horloge');
$check($c['fin'] === 1445 && $c['fin'] - 1435 === 10, 'De 23:55 à 00:05, dix minutes et non moins mille quatre cent trente');

$check(eqpServices([$sv(6, 7, '22:00:00', '06:00:00')], 3, '2026-12-28') === [], 'Un service d’un autre jour reste dehors');

/* ── L'écriture accepte la nuit ───────────────────────────────────────────────────────────────────────────────── */
$D = date('Y-m-d', strtotime('+3 days'));
$V = date('Y-m-d', strtotime('+2 days'));
$ecrire = static function (string $methode, array $corps) use ($api): array { ShopDashboard::open($api, 3, null, $corps); return ShopDashboard::handle($methode, '/dashboard/equipe/service'); };
$dernier = static fn (): array => $api->writes ? end($api->writes) : [];

$api->shifts = [];
$r = $ecrire('POST', ['employe' => 7, 'date' => $D, 'de' => '22:00', 'a' => '06:00']);
$check(($r['ok'] ?? false) === true, 'Une nuit de 22:00 à 06:00 s’écrit');
[$meth, , $corps] = $dernier();
$check($meth === 'POST' && $corps['work_date'] === $D, 'Elle est écrite sur le jour où elle commence');
$check($corps['start_hour'] === '22:00:00' && $corps['end_hour'] === '06:00:00', 'TF Buddy reçoit les heures d’horloge : ' . json_encode($corps));

$r = $ecrire('POST', ['employe' => 7, 'date' => $D, 'de' => '22:00', 'a' => '11:00']);
$check(($r['motif'] ?? '') === 'duree' && str_contains($r['error'] ?? '', '12 h'), 'Treize heures : refusé, et la durée est dite — ' . json_encode($r));

$r = $ecrire('POST', ['employe' => 7, 'date' => $D, 'de' => '22:00', 'a' => '22:00']);
$check(isset($r['error']) && !isset($r['ok']), 'Un service de vingt-quatre heures reste refusé — ' . json_encode($r));

// Une nuit de la veille mord sur le matin : c'est un chevauchement, même si les deux services ne sont pas du même jour.
$nuit = [['id_schedule' => 21, 'id_employee' => 7, 'id_shop' => 3, 'work_date' => $V, 'start_hour' => '22:00:00', 'end_hour' => '06:00:00']];
$api->shifts = [$V => [200, $nuit]];
$r = $ecrire('POST', ['employe' => 7, 'date' => $D, 'de' => '05:00', 'a' => '12:00']);
$check(($r['motif'] ?? '') === 'chevauchement', 'Le matin qui mord sur la nuit de la veille est refusé — ' . json_encode($r));

$r = $ecrire('POST', ['employe' => 7, 'date' => $D, 'de' => '07:00', 'a' => '12:00']);
$check(($r['ok'] ?? false) === true, 'Après la fin de la nuit, le matin passe');

$r = $ecrire('POST', ['employe' => 8, 'date' => $D, 'de' => '05:00', 'a' => '12:00']);
$check(($r['ok'] ?? false) === true, 'La nuit d’une autre personne ne gêne personne');

// Et dans l'autre sens : une nuit qui mordrait sur le lendemain matin déjà planifié.
$api->shifts = [date('Y-m-d', strtotime('+4 days')) => [200, [['id_schedule' => 22, 'id_employee' => 7, 'id_shop' => 3, 'work_date' => date('Y-m-d', strtotime('+4 days')), 'start_hour' => '05:00:00', 'end_hour' => '12:00:00']]]];
$r = $ecrire('POST', ['employe' => 7, 'date' => $D, 'de' => '22:00', 'a' => '06:00']);
$check(($r['motif'] ?? '') === 'chevauchement', 'La nuit qui mord sur le matin du lendemain est refusée — ' . json_encode($r));

// La veille illisible ne bloque pas l'écriture.
$api->shifts = [$V => [500, null]];
$r = $ecrire('POST', ['employe' => 7, 'date' => $D, 'de' => '05:00', 'a' => '12:00']);
$check(($r['ok'] ?? false) === true, 'Une veille illisible ne fait pas refuser à tort');

/* ── La vue Jour lit la veille ────────────────────────────────────────────────────────────────────────────────── */
$J = date('Y-m-d', strtotime('+10 days'));
$JV = date('Y-m-d', strtotime('+9 days'));
$api->shifts = [$JV => [200, [['id_schedule' => 31, 'id_employee' => 7, 'id_shop' => 3, 'work_date' => $JV, 'start_hour' => '22:00:00', 'end_hour' => '06:00:00'],
                             ['id_schedule' => 32, 'id_employee' => 8, 'id_shop' => 3, 'work_date' => $JV, 'start_hour' => '09:00:00', 'end_hour' => '17:00:00']]]];
$api->reads = [];
ShopDashboard::open($api, 3, null);
$P = eqpPlanningDonnees(3, $J, 1);
$rep = $P['jours'][0]['reports'] ?? null;
$check(is_array($rep) && count($rep) === 1, 'Un seul report : la nuit de la veille, pas la journée de 9 à 17 — ' . json_encode($rep));
$check($rep[0]['employe'] === 7 && $rep[0]['de'] === -120 && $rep[0]['fin'] === 360, 'Le report est ramené sur l’axe du jour : −120 → 360');
$check($rep[0]['a'] === '06:00' && $rep[0]['source'] === $JV, 'Il garde son heure de fin et dit d’où il vient');
$check($P['jours'][0]['services'] === [], 'La nuit de la veille n’est pas un service du jour');
$check(in_array('/shops/3/schedule?date=' . $JV, $api->reads, true), 'La veille a bien été lue');

// Une veille illisible n'empêche pas le jour de s'afficher.
$api->shifts = [$JV => [500, null]];
ShopDashboard::open($api, 3, null);
$P = eqpPlanningDonnees(3, $J, 1);
$check(($P['jours'][0]['reports'] ?? null) === [] && ($P['jours'][0]['lu'] ?? null) === true, 'Veille illisible : aucun report, le jour reste lu');

// Sur plusieurs jours, la veille d'un jour est le jour d'avant, déjà lu.
$api->shifts = [$J => [200, [['id_schedule' => 33, 'id_employee' => 7, 'id_shop' => 3, 'work_date' => $J, 'start_hour' => '23:00:00', 'end_hour' => '05:00:00']]]];
ShopDashboard::open($api, 3, null);
$P = eqpPlanningDonnees(3, $J, 2);
$check(count($P['jours'][1]['reports']) === 1 && $P['jours'][1]['reports'][0]['de'] === -60, 'Le deuxième jour reporte la nuit du premier');

ob_end_clean();
fwrite(STDOUT, "Team night shift: $checks checks passed\n");
