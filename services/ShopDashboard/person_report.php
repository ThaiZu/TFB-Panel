<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The yearly report of one person (page /employees/{id}/report), read month by month so that the table fills as it is read.
 *
 * The hours are the planned shifts: TF Buddy does not give the clockings of a shop yet (docs/integrations/shop-attendance-api.md).
 * The day in progress is left out: its sales would be set against hours that are not worked yet.
 */

/** Fewer tickets in a month: not a seller, so not part of what a seller is compared with. */
const PERSON_REPORT_SELLER_TICKETS = 30;

function personReportRoute(string $method, string $path): ?array
{
    return match ($method . ' ' . $path) {
        'GET /dashboard/equipe/personne/rapport' => ep_person_report(),
        'GET /dashboard/equipe/personne/rapport/mois' => ep_person_report_month(),
        default => null,
    };
}

/** GET /dashboard/equipe/personne/rapport?id=: the evaluations, and whether the sales can be told from those of a namesake. */
function ep_person_report(): array
{
    [$shop, $id, $team, $error] = personReportAsked();
    if ($error !== null) { return $error; }
    return personReportRecord($id, $team);
}

/** The evaluations of a person, the latest first; `lues` is false when TF Buddy refuses them. */
function personReportRecord(int $id, array $team): array
{
    [$rows] = tfaLire('/employees/' . $id . '/evaluations');
    $names = []; $till = [];
    foreach ($team as $e) {
        $names[(int) $e['id']] = eqpPersonne($e)['nom'];
        $till[(int) $e['id']] = trim((string) ($e['display_name'] ?? ''));
    }
    $notes = [];
    foreach (analyseListe($rows) as $x) { if (is_array($x) && (int) ($x['id_employee'] ?? $id) === $id) { $notes[] = eqfEvaluation($x, $names); } }
    usort($notes, static fn ($a, $b) => strcmp($b['date'] . $b['de'], $a['date'] . $a['de']));
    return ['lues' => $rows !== null, 'evaluations' => $notes, 'homonyme' => $till[$id] !== '' && count(array_keys($till, $till[$id], true)) > 1];
}

/** GET /dashboard/equipe/personne/rapport/mois?id=&mois=AAAA-MM */
function ep_person_report_month(): array
{
    $month = $_GET['mois'] ?? '';
    if (!is_string($month) || !preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D', $month)) { return eqpErreur(400, 'mois : AAAA-MM'); }
    $last = min(date('Y-m-t', strtotime($month . '-01')), dayPlus(date('Y-m-d'), -1));
    if ($last < $month . '-01') { return eqpErreur(422, 'ce mois n’a pas encore de journée finie'); }
    [$shop, $id, $team, $error] = personReportAsked();
    if ($error !== null) { return $error; }
    return ['mois' => $month] + personReportMonths($shop, $id, $team, [$month])[$month];
}

/**
 * Several months at once, up to yesterday: month => personMonth().
 *
 * @param list<string> $months  AAAA-MM
 */
function personReportMonths(int $shop, int $id, array $team, array $months): array
{
    $yesterday = dayPlus(date('Y-m-d'), -1); $days = $paths = [];
    foreach ($months as $month) {
        $days[$month] = daysBetween($month . '-01', min(date('Y-m-t', strtotime($month . '-01')), $yesterday));
        $paths[$month] = '/shops/' . $shop . '/schedule?' . http_build_query(['start_date' => $days[$month][0], 'end_date' => end($days[$month])]);
    }
    $answers = tfaParallele($paths); $sales = sellerSales($shop, array_merge(...array_values($days)), $team); $out = [];
    foreach ($months as $month) {
        $answer = $answers[$month] ?? null; $shifts = null;
        if ($answer !== null) {
            $shifts = [];
            foreach ($days[$month] as $day) {
                foreach (ptgServices($answer, $shop, $day) as $s) { $shifts[$day][$s['employe']][] = $s['fin'] - $s['debut']; }
            }
        }
        $out[$month] = personMonth($id, $days[$month], $shifts, array_intersect_key($sales, array_flip($days[$month])));
    }
    return $out;
}

/** @return array{0: int, 1: int, 2: array, 3: ?array} shop, person, team of the shop, refusal */
function personReportAsked(): array { return personReportTeam(eqpShop(), eqfId()); }

/** @return array{0: int, 1: int, 2: array, 3: ?array} the same for this shop and this person */
function personReportTeam(int $shop, int $id): array
{
    if ($shop <= 0 || $id <= 0) { return [0, 0, [], eqpErreur(400, 'magasin et personne attendus')]; }
    $team = eqpLire($shop, ['emp'])['emp'];
    if ($team === null) { return [0, 0, [], eqpErreur(502, 'TF Buddy ne rend pas l’équipe du magasin')]; }
    $team = array_values(array_filter($team, static fn (array $e): bool => (int) ($e['id_shop'] ?? 0) === $shop && (int) ($e['id'] ?? 0) > 0));
    if (!in_array($id, array_map(static fn (array $e): int => (int) $e['id'], $team), true)) {
        return [0, 0, [], eqpErreur(404, 'cette personne n’est pas de l’équipe du magasin', ['motif' => 'employe_inconnu'])];
    }
    return [$shop, $id, $team, null];
}

/**
 * The month of a person next to the sellers of the shop. Sums only: the page adds the months, then divides.
 *
 * Takings per hour are `caHeures` ÷ `minutesVente`: the hours of the days whose sales were read, and the takings of the days
 * with a shift. A sale on a day without a shift stays in `ca`, but no hour stands against it.
 *
 * @param list<string> $days
 * @param array<string, array<int, list<int>>>|null $shifts  day => [person => minutes of each shift]; null: planning not read
 * @param array<string, array<int, array{t: int, ca: float}>> $sales  day => [person => tickets, takings]; a missing day was not read
 */
function personMonth(int $id, array $days, ?array $shifts, array $sales): array
{
    $zero = ['minutes' => 0, 'services' => 0, 'ca' => 0.0, 'tickets' => 0, 'caHeures' => 0.0, 'minutesVente' => 0];
    $all = [$id => $zero]; $unread = 0;
    foreach ($days as $day) {
        $sold = $sales[$day] ?? null; $planned = $shifts[$day] ?? [];
        // A closed day has no sales to give: only a day this person worked is missing from the report.
        if ($sold === null && ($shifts === null || isset($planned[$id]))) { $unread++; }
        foreach (array_keys($planned + ($sold ?? [])) as $who) {
            $x = $all[$who] ?? $zero; $minutes = array_sum($planned[$who] ?? []);
            $x['minutes'] += $minutes; $x['services'] += count($planned[$who] ?? []);
            if ($sold !== null) {
                $taken = $sold[$who]['ca'] ?? 0.0;
                $x['minutesVente'] += $minutes; $x['ca'] += $taken; $x['tickets'] += $sold[$who]['t'] ?? 0;
                if ($minutes > 0) { $x['caHeures'] += $taken; }
            }
            $all[$who] = $x;
        }
    }
    $team = ['ca' => 0.0, 'tickets' => 0, 'caHeures' => 0.0, 'minutesVente' => 0];
    foreach ($all as $x) {
        if ($x['tickets'] < PERSON_REPORT_SELLER_TICKETS) { continue; }
        foreach ($team as $k => $v) { $team[$k] = $v + $x[$k]; }
    }
    $cents = static fn (array $x): array => ['ca' => round($x['ca'], 2), 'caHeures' => round($x['caHeures'], 2)] + $x;
    return ['planningLu' => $shifts !== null, 'ventesLues' => $sales !== [], 'nonLus' => $unread] + $cents($all[$id]) + ['equipe' => $cents($team)];
}
