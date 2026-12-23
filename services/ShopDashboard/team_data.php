<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * What the team planning and the sales of a person are measured against, read from TF Buddy.
 *
 * The shop dashboard kept these figures in its own database. Here a past day that no longer moves is kept in the
 * session of the signed-in user; everything else is read again.
 */

/** The days TF Buddy may still correct are read again; older ones are kept for the session. */
const DAY_SETTLED_AFTER = 3;

/**
 * One value per day, read in parallel; a settled day is read once per session.
 *
 * @param list<string> $days
 * @param callable(string): string $path  the address for a day
 * @param callable(array, string): mixed $value  what is kept of the answer; null is not kept
 * @return array<string, mixed>
 */
function dailyValues(string $name, int $shop, array $days, callable $path, callable $value): array
{
    $key = 'shop_dashboard_' . $name;
    $kept = is_array($_SESSION[$key][$shop] ?? null) ? $_SESSION[$key][$shop] : [];
    $today = date('Y-m-d');
    $missing = [];
    foreach ($days as $day) { if ($day <= $today && !array_key_exists($day, $kept)) { $missing[$day] = $path($day); } }
    $out = array_intersect_key($kept, array_flip($days));
    $settled = date('Y-m-d', strtotime($today . ' -' . DAY_SETTLED_AFTER . ' days'));
    foreach (tfaParallele($missing) as $day => $answer) {
        $v = is_array($answer) ? $value($answer, (string) $day) : null;
        if ($v === null) { continue; }
        $out[$day] = $v;
        if ($day < $settled) { $kept[$day] = $v; }
    }
    ksort($kept);
    $_SESSION[$key] = [$shop => array_slice($kept, -120, null, true)];
    return $out;
}

/** The takings of each day, VAT included: the « Z » of the till report. A day without sales is left out. */
function dailyTakings(int $shop, array $days): array
{
    $z = dailyValues('takings', $shop, $days, static fn (string $d): string => '/shops/' . $shop . '/statistics/daily-summary?date=' . $d,
        static fn (array $r): ?float => resZ($r));
    return array_filter($z, static fn ($v): bool => $v > 0);
}

/** The time of each sale of a day, in seconds: what the opening hours and the quiet moments are read from. */
function tmJours(int $shop, array $days, int $budget = 0): array
{
    return array_replace(array_fill_keys($days, null),
        dailyValues('sales_times', $shop, $days, static fn (string $d): string => '/shops/' . $shop . '/transactions?date=' . $d,
            static fn (array $r, string $d): array => tmDuListe($r, $d)));
}

/** A past day: what the till took. Today: the same once the target is passed. A day to come: nothing, the screen shows the target. */
function eqpCaDuJour(int $shop, string $day, string $today, ?float $taken, ?float $target): array
{
    if ($taken === null || $day > $today) { return [null, null]; }
    if ($day < $today) { return [round($taken, 2), 'reel']; }
    return $target === null || $taken >= $target ? [round($taken, 2), 'encours'] : [null, null];
}

/**
 * The target of each day: the monthly revenue target set in TF Buddy, shared out by weekday the way the last four weeks sold.
 *
 * @return array{jours: array<string, ?float>, source: ?string, motif: ?string}
 */
function resObjectifsJours(int $shop, array $days): array
{
    $out = ['jours' => array_fill_keys($days, null), 'source' => null, 'motif' => null];
    $targets = [];
    foreach (array_unique(array_map(static fn ($d) => substr($d, 0, 7), $days)) as $month) {
        [$measures] = rptObjectifsLus($shop, $month);
        foreach ($measures ?? [] as $m) {
            if ($m['cle'] === 'revenue' && ($m['seuils'][0] ?? 0) > 0) { $targets[$month] = (float) $m['seuils'][0]; }
        }
    }
    if ($targets === []) { $out['motif'] = 'aucun objectif de chiffre d’affaires dans TF Buddy pour ces mois'; return $out; }
    $past = array_map(static fn (int $i) => date('Y-m-d', strtotime('-' . $i . ' days')), range(1, 28));
    $sums = [];
    foreach (dailyTakings($shop, $past) as $d => $v) { $sums[(int) date('N', strtotime($d))][] = $v; }
    $weight = $sums === [] ? array_fill(1, 7, 1.0) : array_map(static fn (array $l): float => array_sum($l) / count($l), $sums);
    foreach ($days as $d) {
        $month = substr($d, 0, 7);
        $w = $weight[(int) date('N', strtotime($d))] ?? 0.0;
        if (!isset($targets[$month]) || $w <= 0) { continue; }
        $total = 0.0;
        for ($i = 1, $n = (int) date('t', strtotime($month . '-01')); $i <= $n; $i++) {
            $total += $weight[(int) date('N', strtotime(sprintf('%s-%02d', $month, $i)))] ?? 0.0;
        }
        $out['jours'][$d] = round($targets[$month] * $w / $total, 2);
    }
    $out['source'] = 'budget';
    return $out;
}

/** The staff cost over takings, in %: on target, high, too high (the thresholds of the shop dashboard). */
function personnelPaliers(): array { return ['cible' => 17.0, 'rouge' => 20.0, 'noir' => 22.0, 'source' => 'départ']; }

/** One full-time post is 168 planned hours a month; takings expected and minimum for each. */
function eqpEtp(): array { return ['heuresMois' => 168.0, 'caCible' => 13000.0, 'caCritique' => 10000.0]; }

/** Not kept by TF Buddy, so not in the Panel: the week assistant, tasks on the planning, rotations, copying a week, cuts. */
function eqpOptions(int $shop): array
{
    return ['assistant' => false, 'taches' => false, 'matrice' => false, 'recopie' => false, 'coupes' => false];
}

function eqpGetParallele(array $paths, int $parallel = 6): array { return tfaParallele($paths); }
function eqpBonMagasin(int $shop, string $what): ?array { return btqBonMagasin($shop, $what); }

/** GET /dashboard/equipe/personne/ventes: the sales of a person over the last four full weeks, next to the team's. */
function ep_equipe_personne_ventes(): array
{
    $shop = eqpShop(); $id = eqfId();
    if ($shop <= 0 || $id <= 0) { return eqpErreur(400, 'magasin et personne attendus'); }
    $team = eqpLire($shop, ['emp'])['emp'];
    if ($team === null) { return eqpErreur(502, 'TF Buddy ne rend pas l’équipe du magasin'); }
    $person = null; $ids = [];
    foreach ($team as $e) {
        if ((int) ($e['id_shop'] ?? 0) !== $shop) { continue; }
        if ((int) $e['id'] === $id) { $person = $e; }
        $ids[trim((string) ($e['display_name'] ?? ''))] = (int) $e['id'];
    }
    if ($person === null) { return eqpErreur(404, 'cette personne n’est pas de l’équipe du magasin', ['motif' => 'employe_inconnu']); }
    $weeks = eqfSemaines(date('Y-m-d'), 4);
    $days = [];
    foreach ($weeks as $monday) { for ($k = 0; $k < 7; $k++) { $days[] = date('Y-m-d', strtotime($monday . ' +' . $k . ' days')); } }
    // TF Buddy names the seller of a day without a number: the name shown at the till is the link.
    $sales = dailyValues('seller_sales', $shop, $days, static fn (string $d): string => '/shops/' . $shop . '/statistics/sales/employees/' . $d,
        static function (array $r): array {
            $out = [];
            foreach (analyseListe($r) as $x) {
                $name = is_array($x) ? trim((string) ($x['display_name'] ?? '')) : '';
                if ($name !== '') { $out[$name] = ['t' => (int) ($x['transactions_qty'] ?? 0), 'ca' => round((float) ($x['total_receipt_value'] ?? 0), 2)]; }
            }
            return $out;
        });
    $byId = [];
    foreach ($sales as $day => $sellers) {
        $byId[$day] = [];
        foreach ($sellers as $name => $x) { if (isset($ids[$name])) { $byId[$day][$ids[$name]] = $x; } }
    }
    return ['personne' => eqpPersonne($person)['nom']] + eqfVentesAgreger($id, $weeks, $byId, [])
        + ['cibles' => ['panier' => 13.0, 'pieces' => 3.6]];
}

/** GET /dashboard/equipe/planning/pdf: the printed planning, a landscape page per week (and per department). */
function ep_equipe_planning_pdf(): array
{
    $shop = eqpShop();
    $from = (string) ($_GET['du'] ?? ''); $days = (int) ($_GET['jours'] ?? 7); $by = (string) ($_GET['presentation'] ?? 'magasin');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $from) || !eqpDansLAn($from)) { return eqpErreur(422, 'une date à un an au plus'); }
    if (!in_array($days, [7, 14], true) || !in_array($by, ['magasin', 'departements'], true)) { return eqpErreur(422, 'une ou deux semaines, pour le magasin ou par département'); }
    $planning = eqpPlanningDonnees($shop, $from, $days);
    if (isset($planning['error'])) { return $planning; }
    $m = dmMagasin($shop);
    $html = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Planning</title><style>' . dmCss() . eqpPdfCss()
        . '</style></head><body>' . eqpPlanningPdfHtml($planning, $by, dmCourt($m)) . '</body></html>';
    dmSortie($html, dmFichier('Planning', dmCourt($m), $from), dmPied($m, 'Planning de l’équipe', 'fr'), 'fr', true);
}

/** The team of the shop: [id => « Prénom N. »]. */
function invOperateurs(int $shop): array
{
    [$d] = tfaLire('/shops/' . $shop . '/employees');
    $out = [];
    foreach (analyseListe($d) as $e) {
        if (!is_array($e) || (int) ($e['id'] ?? 0) < 1 || (isset($e['id_shop']) && (int) $e['id_shop'] !== $shop) || !pstEstActive($e)) { continue; }
        $first = trim((string) ($e['name'] ?? '')); $last = trim((string) ($e['surname'] ?? ''));
        $out[(string) (int) $e['id']] = trim($first . ($last !== '' ? ' ' . mb_strtoupper(mb_substr($last, 0, 1)) . '.' : '')) ?: 'Employé ' . (int) $e['id'];
    }
    return $out;
}
