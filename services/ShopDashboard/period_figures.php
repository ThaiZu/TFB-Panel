<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * « La semaine », « Le mois » and « L'année »: same answers as the shop dashboard (GET /exploitation/periode,
 * /exploitation/rentabilite, /ventes/semaines, /ventes/mensuel, /stores/perf, /plan).
 *
 * The targets are the revenue targets set for the shop in TF Buddy; the consultant's budget, ramp and notes stay out.
 */

/** The asked week or month: [view, day asked, first day, last day, last day already lived]. */
function askedPeriod(): array
{
    $day = askedDay(); $view = ($_GET['vue'] ?? '') === 'mois' ? 'mois' : 'semaine';
    [$from, $to] = $view === 'mois' ? [substr($day, 0, 7) . '-01', date('Y-m-t', strtotime($day))] : [ptfSemaine($day)[0], ptfSemaine($day)[6]];
    return [$view, $day, $from, $to, min($to, date('Y-m-d'))];
}

/** What each lived day brought: takings with and without VAT, tickets, material, waste, staff, overheads, net. */
function dayResults(int $shop, array $days, ?array &$unread = null): array
{
    $reports = dayReports($shop, $days); $unread = array_values(array_filter($days, static fn ($d) => !isset($reports[$d]))); $hours = dayHours($shop, $days, true);
    $first = $days[0]; $last = end($days);
    $needsEstimate = array_filter($reports, static fn (array $r): bool => $r['z'] > 0 && $r['mat'] === null);
    $sales = $needsEstimate ? (productSales($shop, ['p' => [$first, $last]])['p'] ?? null) : null;
    $net = 0.0; foreach ($sales ?? [] as $x) { $net += lineNet($x, null); }
    // A day whose recipes are not all costed takes the food cost of the period, measured on the products with a known cost.
    $estimate = materialEstimate($sales, $net); $foodRate = $estimate !== null && $net > 0 ? $estimate / $net : null;
    $out = [];
    foreach ($days as $d) {
        $r = $reports[$d] ?? null;
        if ($r === null || $r['z'] <= 0) { continue; }
        $ht = $r['z'] * (1 - ($r['tva'] ?? 0.06 / 1.06));
        $material = $r['mat'] ?? ($foodRate !== null ? $ht * $foodRate : null);
        $out[$d] = ['ca' => $r['z'], 'ht' => $ht, 'tickets' => array_sum(array_column($hours[$d] ?? [], 'tickets')), 'mat' => $material, 'matLu' => $r['mat'] !== null, 'lab' => $r['lab'], 'oh' => $r['oh']];
    }
    return $out;
}

/** GET /exploitation/periode?vue=semaine|mois&date=: the period of the shop against its target, day by day. */
function ep_exploitation_periode(int $shop): array
{
    [$view, $day, $from, $to, $until] = askedPeriod();
    $today = date('Y-m-d'); $all = daysBetween($from, $to); $lived = daysBetween($from, $until);
    $out = ['vue' => $view, 'date' => $day, 'du' => $from, 'au' => $to, 'aujourdhui' => $today, 'jusqua' => $until, 'enCours' => $to >= $today,
        'seuils' => figureThresholds(), 'magasins' => [], 'reseau' => null];
    // The date strip reads only Z and the target. Avoid payroll, costs, tickets and the period P&L.
    if (($_GET['projection'] ?? '') === 'calendar') {
        $takings = dashboardReadings($shop, $lived, 'calendar', resZ(...));
        if ($lived && !$takings) return notRead('les ventes de cette période');
        $line = ['shopId' => (string) $shop, 'magasin' => ''];
        if ($until < $today && !array_filter($takings, static fn ($z) => $z > 0)) {
            return ['magasins' => [$line + ['ouvert' => false, 'motif' => 'aucune vente lue sur la période']]] + $out;
        }
        $targets = resObjectifsJours($shop, $all)['jours'];
        foreach ($all as $date) {
            $ca = ($takings[$date] ?? 0) > 0 ? $takings[$date] : null;
            $line['jours'][] = ['date' => $date, 'objectif' => $targets[$date] ?? null, 'ca' => $ca,
                'ferme' => $date < $today && $ca === null, 'nonLu' => $date <= $until && !isset($takings[$date])];
        }
        return ['magasins' => [$line]] + $out;
    }
    $D = dayResults($shop, $lived, $unread);
    if ($lived !== [] && count($unread) === count($lived)) { return notRead('les ventes de cette période'); }
    $targets = resObjectifsJours($shop, $all); $T = $targets['jours'];
    if ($D === [] && $until < $today) { return ['magasins' => [['shopId' => (string) $shop, 'magasin' => '', 'ouvert' => false, 'motif' => 'aucune vente lue sur la période']]] + $out; }

    $part = 1.0;   // the part of today that is usually sold at this hour
    if (isset($T[$today]) && $until === $today) {
        [$profile] = hourProfile($shop, $today); $sum = array_sum($profile);
        if ($sum > 0) { $part = array_sum(array_filter($profile, static fn ($h) => $h < (int) date('G'), ARRAY_FILTER_USE_KEY)) / $sum; }
    }
    $target = $due = 0.0; $days = []; $months = [];
    foreach ($all as $d) {
        $x = $D[$d] ?? null; $t = $T[$d] ?? null; $past = $d <= $until; $missing = in_array($d, $unread, true);
        if ($t !== null) { $target += $t; $due += $past && !$missing ? $t * ($d === $today ? $part : 1.0) : 0.0; }
        if ($targets['source'] === null || $t === null) { $months[substr($d, 0, 7)] = true; }
        $days[] = ['date' => $d, 'jour' => (int) date('N', strtotime($d)), 'court' => substr(weekdayName($d), 0, 3) . '. ' . (int) substr($d, 8, 2), 'objectif' => $t, 'ferme' => $past && $x === null && $d !== $today, 'nonLu' => $missing,
            'passe' => $past, 'aujourdhui' => $d === $today, 'ca' => $x === null ? null : round($x['ca'], 2), 'caHt' => $x === null ? null : round($x['ht'], 2), 'tickets' => $x['tickets'] ?? null];
    }
    $col = static fn (string $k): array => array_filter(array_column($D, $k), 'is_numeric');
    $ca = array_sum($col('ca')); $ht = array_sum($col('ht')); $tickets = (int) array_sum($col('tickets')); $n = count($D);
    // A cost missing for some days (TF Buddy writes it late) is brought to all the days sold.
    $full = static fn (array $v): ?float => $v === [] ? null : array_sum($v) / count($v) * $n;
    $waste = wasteSummary(wasteLines($shop, ['p' => [$from, $until]])['p'] ?? null);
    $pnl = phPnl($ca, $ca > 0 ? 1 - $ht / $ca : 0.0, $full($col('mat')), $waste['cout'] ?? null, $full($col('lab')), $full($col('oh')), null);
    $p = periodSales($shop, ['p' => [$from, $until]])['p'] ?? null;
    $split = counterSplit($ca, $tickets, $p['pro'] ?? null, $p['proN'] ?? null);
    $has = $target > 0;
    $gap = $has ? round($ca - $due, 2) : null;
    $line = ['shopId' => (string) $shop, 'magasin' => '', 'ouvert' => true, 'objectif' => $has ? round($target, 2) : null, 'objectifSource' => $targets['source'], 'sansBudget' => $has ? [] : array_keys($months),
        'attendu' => $has ? round($due, 2) : null, 'prevu' => $has ? round($target - $due, 2) : null, 'realise' => round($ca, 2), 'reste' => $has ? round(max(0.0, $target - $ca), 2) : null,
        'ecart' => $gap, 'atteinte' => $has && $due > 0 ? round($ca / $due, 4) : null, 'tickets' => $tickets, 'panier' => $tickets > 0 ? round($ca / $tickets, 2) : null,
        'clientsManquants' => $gap !== null && $split['panierRetenu'] > 0 ? (int) round(-$gap / $split['panierRetenu']) : null, 'clientsBase' => $split['panierBase'],
        'ecartComptoir' => $gap !== null && isset($split['caPro']) ? round($gap - $split['caPro'], 2) : null, 'realiseHt' => $pnl['caHt'], 'tvaSource' => 'rapport de caisse', 'pnlBase' => 'ht',
        'coutMatiereSource' => count(array_filter(array_column($D, 'matLu'))) === $n ? 'TF Buddy' : 'recettes au coût connu', 'invendus' => $waste['cout'] ?? null, 'invendusPieces' => $waste['pieces'] ?? null,
        'invendusDeclare' => $waste['declare'] ?? null, 'invendusSource' => 'TF Buddy', 'labourSource' => $pnl['labour'] === null ? null : 'coût du personnel de TF Buddy, jour par jour', 'fraisAIndiquer' => 0, 'fraisSource' => 'frais du mois',
        'motifNet' => $pnl['net'] !== null ? null : ($pnl['coutMatiere'] === null ? 'coût matière inconnu : les recettes vendues n’ont pas de coût dans TF Buddy'
            : ($pnl['labour'] === null ? 'coût du personnel absent de TF Buddy' : 'frais généraux absents de TF Buddy')),
        'joursOuverts' => array_values(array_unique(array_map(static fn ($d) => (int) date('N', strtotime($d)), array_keys($D)))), 'jours' => $days] + $pnl + $split;
    return ['magasins' => [$line]] + $out;
}

/** GET /exploitation/rentabilite?periode=mois: the net result of each day of the current month, today left out. */
function ep_exploitation_rentabilite(int $shop): array
{
    $today = date('Y-m-d'); $from = substr($today, 0, 7) . '-01'; $to = dayPlus($today, -1);
    $out = ['du' => $from, 'au' => $to, 'magasins' => []];
    if ($to < $from) { return $out; }
    $D = dayResults($shop, daysBetween($from, $to), $unread);
    if (count($unread) === count(daysBetween($from, $to))) { return notRead('les ventes des jours'); }
    $L = []; $net = 0.0; $base = 0.0;
    foreach (daysBetween($from, date('Y-m-t', strtotime($today))) as $d) {
        $x = $D[$d] ?? null;
        $n = $x === null || $x['mat'] === null || $x['lab'] === null || $x['oh'] === null ? null : $x['ht'] - $x['mat'] - $x['lab'] - $x['oh'];
        if ($n !== null) { $net += $n; $base += $x['ht']; }
        $L[] = ['date' => $d, 'ouvert' => $x !== null, 'ca' => $x === null ? null : round($x['ca'], 2), 'net' => $n === null ? null : round($n, 2), 'netPct' => $n === null || $x['ht'] <= 0 ? null : round(100 * $n / $x['ht'], 1)];
    }
    return ['magasins' => [['id' => (string) $shop, 'jours' => $L, 'total' => ['net' => $base > 0 ? round($net, 2) : null, 'netPct' => $base > 0 ? round(100 * $net / $base, 1) : null], 'sourceJour' => 'résumé du jour de TF Buddy']]] + $out;
}

/** One period of the traffic, as the screens read it. */
function trafficFigures(?array $p): array
{
    if ($p === null) { return ['source' => null, 'ca' => null, 'tickets' => null, 'articles' => null, 'panier' => null]; }
    $s = counterSplit($p['ca'], $p['tickets'], $p['pro'], $p['proN']);
    return ['source' => 'TF Buddy', 'ca' => $p['ca'], 'tickets' => $p['tickets'], 'articles' => $p['articles'], 'panier' => $p['tickets'] > 0 ? round($p['ca'] / $p['tickets'], 2) : null,
        'caComptoir' => $s['caComptoir'] ?? null, 'ticketsComptoir' => $s['ticketsComptoir'] ?? null];
}

/**
 * Le CA net et les ETP de chaque mois : le CA hors TVA du rapport mensuel, et les heures du personnel ramenées à
 * 168 h pour un ETP. TF Buddy ne rend pas encore les heures, donc `etp` reste null et la mesure reste muette ; on ne
 * déduit pas des heures d'un coût. Le mois que le rapport ne rend pas n'a pas de ligne du tout.
 */
function ep_mois_caNet(int $shop, array $months): array
{
    $months = array_values(array_unique(array_filter($months, static fn ($m) => (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $m))));
    if ($months === []) { return []; }
    $heuresEtp = eqpEtp()['heuresMois'] ?: 168.0;
    $out = [];
    foreach (readReportMonths($shop, $months) as $month => $m) {
        $heures = $m['heures'] ?? null;
        $out[$month] = ['caNet' => round($m['ca'] - $m['tva'], 2), 'etp' => $heures !== null && $heures > 0 ? round($heures / $heuresEtp, 3) : null];
    }
    return $out;
}

/**
 * GET /ventes/semaines: the last weeks (13), the last months (`vue=mois`, 13) or the year (`vue=annee`), each against the
 * same period a year earlier: a week 364 days before, a month with the same number of days.
 */
function ep_ventes_semaines(int $shop): array
{
    $view = in_array($_GET['vue'] ?? '', ['mois', 'annee'], true) ? $_GET['vue'] : 'semaine';
    $asked = achDate($_GET['date'] ?? '') ?? date('Y-m-d'); $today = date('Y-m-d');
    $day = $view === 'annee' ? $asked : min($asked, $today);
    $n = $view === 'annee' ? 12 : max(1, min(26, (int) ($_GET['n'] ?? 13)));
    $rows = []; $periods = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        if ($view === 'semaine') {
            $from = dayPlus(ptfSemaine($day)[0], -7 * $i); $to = dayPlus($from, 6); $n1 = dayPlus($from, -364);
        } else {
            $from = rptMoisPlus(substr($day, 0, 7), -$i) . '-01'; $to = date('Y-m-t', strtotime($from)); $n1 = rptMoisPlus(substr($from, 0, 7), -12) . '-01';
        }
        $live = $from <= $today && $to >= $today; $future = $from > $today;
        $end = min($to, $today); $n1End = $view === 'semaine' ? dayPlus($n1, 6) : date('Y-m-t', strtotime($n1));
        if ($live) { $n1End = min($n1End, dayPlus($n1, (int) round((strtotime($end) - strtotime($from)) / 86400))); }
        $rows[$i] = ['iso' => $view === 'semaine' ? (int) date('W', strtotime($from)) : (int) substr($from, 5, 2), 'lab' => $view === 'semaine' ? null : strtok(rptMoisCourt($from), ' '), 'du' => $from, 'au' => $to, 'enCours' => $live, 'futur' => $future,
            'joursServis' => $live ? (int) round((strtotime($end) - strtotime($from)) / 86400) + 1 : null, 'n1Du' => $n1];
        if (!$future) { $periods['a' . $i] = [$from, $end]; $periods['b' . $i] = [$n1, $n1End]; }
    }
    $R = $view === 'annee' ? yearKpis($shop, $periods) : periodSales($shop, $periods);
    if ($periods !== [] && $R === []) { return notRead('les ventes de ces périodes'); }
    $net = [];
    if ($view === 'mois') {
        $asked = [];
        foreach ($rows as $w) { $asked[] = substr($w['du'], 0, 7); $asked[] = substr($w['n1Du'], 0, 7); }
        $net = ep_mois_caNet($shop, $asked);
    }
    $out = [];
    foreach ($rows as $i => $w) {
        $before = $R['b' . $i] ?? null;
        if ($before !== null && $before['ca'] <= 0) { $before = null; }
        $n1Du = $w['n1Du']; unset($w['n1Du']);
        $out[] = $w + trafficFigures($R['a' . $i] ?? null) + ($net[substr($w['du'], 0, 7)] ?? [])
            + ['n1' => ['du' => $n1Du] + trafficFigures($before) + ($net[substr($n1Du, 0, 7)] ?? [])];
    }
    $answer = ['shop' => (string) $shop, 'vue' => $view, 'semaines' => $out, 'source' => 'TF Buddy',
        'n1Motif' => array_filter($out, static fn ($w) => $w['n1']['ca'] !== null) === [] ? 'TF Buddy ne rend aucune vente un an plus tôt' : null];
    if ($view === 'mois') { $answer['etpMinimum'] = eqpEtp()['caNetMinimum']; }
    return $answer;
}

/** « nov. 2026 ». */
function rptMoisCourt(string $day): string
{
    return ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int) substr($day, 5, 2) - 1] . ' ' . substr($day, 0, 4);
}

/** GET /ventes/mensuel?mois=30: takings and food cost month by month, from the first month with sales. */
function ep_ventes_mensuel(int $shop): array
{
    $n = max(1, min(36, (int) ($_GET['mois'] ?? 30))); $now = date('Y-m');
    $M = monthReports($shop, rptMoisPlus($now, 1 - $n), $now);
    if ($M === null) { http_response_code(502); return ['error' => 'TF Buddy ne rend pas les ventes des mois']; }
    ksort($M); $out = [];
    foreach ($M as $k => $m) {
        if ($out === [] && $m['ca'] <= 0) { continue; }
        $ht = $m['ca'] - $m['tva'];
        $out[] = ['mois' => $k, 'ca' => round($m['ca'], 2), 'tickets' => $m['tickets'] ?: null, 'fc' => $m['matiereMontant'] !== null && $ht > 0 ? round(100 * $m['matiereMontant'] / $ht, 2) : null,
            'jours' => $k === $now ? (int) date('j') : (int) date('t', strtotime($k . '-01'))];
    }
    return ['shop' => (string) $shop, 'ouverture' => null, 'mois' => $out];
}

/** The months of one or two years with their target: what the month and year tables show. */
function monthFigures(int $shop, array $years, bool $annualPlan = false): ?array
{
    $now = date('Y-m');
    $keys = []; foreach ($years as $y) { for ($m = 1; $m <= 12; $m++) { $keys[] = sprintf('%04d-%02d', $y, $m); } }
    $elapsed = array_filter($keys, static fn ($month) => $month <= $now);
    // The year screen always opens the plan together with N and N-1. Either request can win the lock.
    $range = $annualPlan && $elapsed ? reportMonths(($years[0] - 1) . '-01', end($elapsed)) : $elapsed;
    $M = array_intersect_key(readReportMonths($shop, $range, $versions), array_flip($elapsed));
    if (!$M || count($M) !== count($elapsed)) return null;
    $targets = monthTargets($shop, $keys);
    $needed = array_keys(array_filter($M, static fn ($row) => $row['ca'] > 0 && $row['matiereMontant'] === null));
    $products = monthProducts($shop, $needed, $versions, date('Y-m-d'), condensedSales(...));
    $out = [];
    foreach ($keys as $k) {
        $m = $k <= $now ? $M[$k] ?? null : null; $target = $targets[$k] ?? null;
        if ($m !== null && $m['ca'] <= 0) { $m = null; }
        $row = ['storeId' => $shop, 'annee' => (int) substr($k, 0, 4), 'mois' => (int) substr($k, 5, 2), 'ca' => null, 'tickets' => null, 'caBudget' => $target, 'caTheorique' => null, 'panierMoyen' => null, 'foodCostPct' => null,
            'labourCostPct' => null, 'overheadPct' => null, 'margeNette' => null, 'margePct' => null, 'sansPlanning' => 0, 'coutsManque' => false];
        if ($m !== null) {
            $ht = $m['ca'] - $m['tva']; $pct = static fn (?float $v): ?float => $v !== null && $ht > 0 ? round(100 * $v / $ht, 1) : null;
            $material = $m['matiereMontant'] ?? materialEstimate($products[$k] ?? null, $ht);
            $net = $material !== null && $m['personnelMontant'] !== null && $m['fraisMontant'] !== null ? $ht - $material - (float) $m['pertesMontant'] - $m['personnelMontant'] - $m['fraisMontant'] : null;
            $row = ['ca' => round($m['ca'], 2), 'tickets' => $m['tickets'], 'panierMoyen' => $m['panier'], 'foodCostPct' => $pct($material), 'labourCostPct' => $pct($m['personnelMontant']), 'overheadPct' => $pct($m['fraisMontant']),
                'margeNette' => $net === null ? null : round($net, 2), 'margePct' => $net === null || $ht <= 0 ? null : round($net / $ht, 4), 'coutsManque' => $net === null]
                + counterSplit($m['ca'], $m['tickets'], $m['b2b'], $m['b2bTickets']) + $row;
        }
        $out[$k] = $row;
    }
    return $out;
}

/** GET /stores/perf?annees=2025,2026: the months of the shop, without the empty ones. */
function ep_stores_perf(int $shop): array
{
    $years = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_GET['annees'] ?? ''))), static fn ($y) => $y >= 2000 && $y <= 2100))), 0, 2);
    $F = monthFigures($shop, $years ?: [(int) date('Y')]);
    if ($F === null) { return notRead('les ventes des mois'); }
    return array_values(array_filter($F, static fn ($r) => $r['ca'] !== null || $r['caBudget'] !== null));
}

/** GET /plan?exercice=2026: the year and its quarters against the monthly targets of TF Buddy. */
function ep_plan(int $shop): array
{
    $year = (int) ($_GET['exercice'] ?? 0); if ($year < 2000 || $year > 2100) { $year = (int) date('Y'); }
    $today = date('Y-m-d'); $now = date('Y-m'); $F = monthFigures($shop, [$year], true);
    if ($F === null) { return notRead('les ventes des mois'); }
    $elapsed = (int) date('j') / (int) date('t');
    $quarters = []; $Y = ['objectif' => 0.0, 'attendu' => 0.0, 'realise' => 0.0]; $complete = true;
    for ($q = 1; $q <= 4; $q++) {
        $months = range(3 * $q - 2, 3 * $q); $R = array_map(static fn ($m) => $F[sprintf('%04d-%02d', $year, $m)], $months);
        $target = 0.0; $due = 0.0; $done = 0.0; $lived = 0; $tickets = 0; $sum = ['f' => 0.0, 'l' => 0.0, 'n' => 0.0]; $base = 0.0; $counter = [0.0, 0];
        foreach ($R as $i => $r) {
            $k = sprintf('%04d-%02d', $year, $months[$i]); $t = (float) $r['caBudget'];
            if ($r['caBudget'] === null) { $complete = false; }
            $target += $t; $due += $k < $now ? $t : ($k === $now ? $t * $elapsed : 0.0);
            if ($r['ca'] === null) { continue; }
            $done += $r['ca']; $lived++; $tickets += $r['tickets']; $counter[0] += $r['caComptoir'] ?? $r['ca']; $counter[1] += $r['ticketsComptoir'] ?? $r['tickets'];
            if ($r['margePct'] !== null) { $base += $r['ca']; $sum['f'] += $r['ca'] * $r['foodCostPct']; $sum['l'] += $r['ca'] * $r['labourCostPct']; $sum['n'] += $r['ca'] * 100 * $r['margePct']; }
        }
        $first = sprintf('%04d-%02d-01', $year, $months[0]); $last = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $months[2])));
        $basket = $counter[1] > 0 ? round($counter[0] / $counter[1], 2) : null; $gap = $due > 0 && $lived > 0 ? round($done - $due, 2) : null;
        $pct = static fn (float $v): ?float => $base > 0 ? round($v / $base, 1) : null;
        $quarters[] = ['t' => $q, 'label' => 'T' . $q . ' ' . $year, 'mois' => $months, 'clos' => $last < $today, 'enCours' => $first <= $today && $last >= $today, 'futur' => $first > $today,
            'objectif' => $target > 0 ? round($target, 2) : null, 'attendu' => $due > 0 ? round($due, 2) : null, 'realise' => $lived > 0 ? round($done, 2) : null, 'moisRealises' => $lived, 'ecart' => $gap,
            'ecartPct' => $gap !== null ? round(100 * $gap / $due, 1) : null, 'clients' => $gap !== null && $basket > 0 ? (int) round(-$gap / $basket) : null, 'panier' => $tickets > 0 ? round($done / $tickets, 2) : null,
            'food' => $pct($sum['f']), 'labour' => $pct($sum['l']), 'netPct' => $pct($sum['n']), 'notes' => (object) [], 'revue' => null, 'panierBase' => 'comptoir', 'panierRetenu' => $basket];
        $Y['objectif'] += $target; $Y['attendu'] += $due; $Y['realise'] += $done;
    }
    $has = $Y['objectif'] > 0; $part = $has && $complete ? $Y['attendu'] / $Y['objectif'] : ($year < (int) date('Y') ? 1.0 : ((int) date('z') + 1) / 365);
    return ['shop' => (string) $shop, 'magasin' => '', 'exercice' => $year, 'aujourdhui' => $today, 'rampe' => ['potentiel' => null, 'anneeExploitation' => null, 'annees' => []], 'engagements' => (object) [],
        'annee' => ['objectif' => $has ? round($Y['objectif'], 2) : null, 'objectifSource' => $has ? 'TF Buddy' : null, 'rampe' => null, 'realise' => round($Y['realise'], 2), 'attendu' => $Y['attendu'] > 0 ? round($Y['attendu'], 2) : null,
            'partEcoulee' => round(100 * min(1.0, $part), 1), 'ecart' => $Y['attendu'] > 0 ? round($Y['realise'] - $Y['attendu'], 2) : null,
            'projection' => $part >= 0.05 && $Y['realise'] > 0 ? round($Y['realise'] / min(1.0, $part), 2) : null, 'budgetMensuelTotal' => $has ? round($Y['objectif'], 2) : null, 'moisSansObjectif' => !$complete],
        'actions' => [], 'trimestres' => $quarters, 'historique' => [], 'trimestreCourant' => $year === (int) date('Y') ? (int) ceil((int) date('n') / 3) : null, 'voix' => (object) []];
}
