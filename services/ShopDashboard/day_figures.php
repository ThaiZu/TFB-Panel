<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * « La journée en direct »: the day of the shop, its hours, its channels, its team and its display.
 *
 * Same answers as the shop dashboard (GET /exploitation/jour, /ventes/stats, /exploitation/canaux, equipe-heures,
 * /production/flux/suivi), from the readings a shop account may make. The other shops are not read: no network figures.
 */

/** The food cost, staff and overhead thresholds of the shop dashboard, in % of the takings without VAT. */
function figureThresholds(): array
{
    return ['food' => 32.0, 'labour' => 17.0, 'overhead' => 13.5, 'personnel' => ['cible' => 17.0, 'rouge' => 20.0, 'noir' => 22.0]];
}

/** « jeudi », « jeudis ». */
function weekdayName(string $day, bool $plural = false): string
{
    return ['', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'][(int) date('N', strtotime($day))] . ($plural ? 's' : '');
}

/** The same weekday, one to n weeks earlier. */
function sameWeekdays(string $day, int $n): array { return array_map(static fn (int $i): string => dayPlus($day, -7 * $i), range(1, $n)); }

/** The sums of a list of tickets up to a second of the day: [takings, tickets, business takings, business tickets]. */
function ticketSums(array $tickets, int $until = 86400): array
{
    $s = [0.0, 0, 0.0, 0];
    foreach ($tickets as [$t, $amount, $pro]) {
        if ($t > $until) { break; }
        $s[0] += $amount; $s[1]++;
        if ($pro) { $s[2] += $amount; $s[3]++; }
    }
    return [round($s[0], 2), $s[1], round($s[2], 2), $s[3]];
}

/** The takings and tickets without the business clients, and the basket the screens show. */
function counterSplit(?float $takings, ?int $tickets, ?float $pro, ?int $proTickets): array
{
    $basket = $tickets > 0 && $takings !== null ? round($takings / $tickets, 2) : null;
    if ($takings === null || $tickets === null || $pro === null) { return ['panierBase' => 'tous', 'panierRetenu' => $basket]; }
    $ca = round(max(0.0, $takings - $pro), 2); $n = max(0, $tickets - (int) $proTickets);
    $counter = $n > 0 ? round($ca / $n, 2) : null;
    return ['caPro' => $pro, 'ticketsPro' => $proTickets, 'caComptoir' => $ca, 'ticketsComptoir' => $n, 'panierComptoir' => $counter,
        'partPro' => $takings > 0 ? round(100 * $pro / $takings, 1) : null, 'proComplet' => true,
        'panierBase' => $counter !== null ? 'comptoir' : 'tous', 'panierRetenu' => $counter ?? $basket];
}

/** The material cost of a period from the products with a known recipe, brought to all its sales without VAT; null when none is known. */
function materialEstimate(?array $products, float $net): ?float
{
    $known = 0.0; $cost = 0.0;
    foreach ($products ?? [] as $x) { if (($x[7] ?? 0) > 0) { $known += lineNet($x, null); $cost += $x[7]; } }
    return $known > 0 && $net > 0 ? round($cost / $known * $net, 2) : null;
}

/** The planned shifts of a day, with their cost: [lines, hours, cost, owner hours, owners, without a rate]. */
function dayPlanning(int $shop, string $day): array
{
    $R = tfaParallele(['sch' => '/shops/' . $shop . '/schedule?date=' . $day, 'emp' => '/shops/' . $shop . '/employees?include=positions']);
    $team = [];
    foreach (analyseListe($R['emp'] ?? null) as $e) { if (is_array($e) && ($p = eqpPersonne($e))['id'] > 0) { $team[$p['id']] = $p; } }
    $lines = [];
    foreach (is_array($R['sch'] ?? null) ? eqpServices($R['sch'], $shop, $day) : [] as $s) {
        $p = $team[$s['employe']] ?? null;
        // Une nuit appartient au jour où elle commence : sa fin est de l'autre côté de minuit.
        $hours = round(((int) ($s['fin'] ?? eqpMinutes($s['a'])) - eqpMinutes($s['de'])) / 60, 2);
        if ($hours <= 0) { continue; }
        $owner = (bool) ($p['franchise'] ?? false); $rate = $p['taux'] ?? null;
        $lines[] = ['nom' => $p['nom'] ?? ($s['nom'] ?: 'Employé ' . $s['employe']), 'debut' => $s['de'], 'fin' => $s['a'], 'h' => $hours,
            'franchise' => $owner, 'horsPnl' => $owner, 'cout' => $rate !== null ? round($hours * $rate, 2) : null, 'taux' => $rate,
            'postes' => array_values(array_column($p['postes'] ?? [], 'nom')), 'idEmp' => $s['employe']];
    }
    usort($lines, static fn ($a, $b) => $a['debut'] <=> $b['debut']);
    $of = static fn (callable $f): array => array_values(array_filter($lines, $f));
    $owners = $of(static fn ($l) => $l['franchise']); $blank = $of(static fn ($l) => !$l['franchise'] && $l['cout'] === null);
    return ['planning' => $lines, 'planningSource' => is_array($R['sch'] ?? null) ? 'TF Buddy' : null,
        'planningHeures' => round(array_sum(array_column($lines, 'h')), 1),
        'planningCout' => round(array_sum(array_column($of(static fn ($l) => !$l['franchise']), 'cout')), 2),
        'planningHeuresFranchise' => round(array_sum(array_column($owners, 'h')), 1), 'planningCoutFranchise' => 0,
        'planningFranchiseNoms' => array_values(array_unique(array_column($owners, 'nom'))),
        'planningHeuresZero' => round(array_sum(array_column($blank, 'h')), 1), 'planningZeroNoms' => array_values(array_unique(array_column($blank, 'nom')))];
}

/** The sellers of a day: name, takings, tickets. */
function daySellers(int $shop, string $day): array
{
    return dailyValues('sellers', $shop, [$day], static fn (string $d): string => '/shops/' . $shop . '/statistics/sales/employees/' . $d,
        static function (array $r): array {
            $out = [];
            foreach (analyseListe($r) as $x) {
                $name = is_array($x) ? trim((string) ($x['display_name'] ?? '')) : '';
                if ($name !== '') { $out[] = ['nom' => $name, 'ca' => round((float) ($x['total_receipt_value'] ?? 0), 2), 'tickets' => (int) ($x['transactions_qty'] ?? 0), 'articles' => null]; }
            }
            return $out;
        })[$day] ?? [];
}

/** What the last days of the same name sold hour by hour: [hour => average takings]. */
function hourProfile(int $shop, string $day, int $n = 4): array
{
    $sum = []; $days = array_filter(dayHours($shop, sameWeekdays($day, $n), true));
    foreach ($days as $hours) { foreach ($hours as $x) { $sum[$x['h']] = ($sum[$x['h']] ?? 0.0) + $x['ca']; } }
    ksort($sum);
    return [array_map(static fn (float $v): float => round($v / max(1, count($days)), 2), $sum), count($days)];
}

/** GET /exploitation/jour?date=: the day of the shop, against the last four same weekdays. */
function ep_exploitation_jour(int $shop): array
{
    $day = askedDay(); $today = date('Y-m-d'); $live = $day === $today; $now = date('H:i');
    $refs = sameWeekdays($day, 4); $week = $refs[0];
    $until = $live ? 3600 * (int) date('G') + 60 * (int) date('i') + 59 : 86400;
    // Only the selected day and last week's comparison need cost data.
    $reports = dayReports($shop, [$day]);
    $tickets = dayTickets($shop, array_merge([$day], $refs));
    $out = ['date' => $day, 'aujourdhui' => $today, 'estAujourdhui' => $live, 'relu' => $now, 'seuils' => figureThresholds(),
        'reference' => ['libelle' => 'moyenne des ' . count($refs) . ' derniers ' . weekdayName($day, true), 'jours' => $refs,
            'jourSemaine' => weekdayName($day), 'nom' => weekdayName($day, true)], 'magasins' => [], 'reseau' => null];
    $r = $reports[$day] ?? null; $list = $tickets[$day] ?? null;
    $sum = $list === null ? null : ticketSums($list);
    $takings = $r['z'] ?? $sum[0] ?? null;
    $closed = ['shopId' => (string) $shop, 'magasin' => '', 'ouvert' => false];
    if ($r === null && $list === null) { return ['magasins' => [$closed + ['motif' => 'TF Buddy ne rend pas les ventes de ce jour']]] + $out; }
    $targets = resObjectifsJours($shop, [$day]);
    $plan = dayPlanning($shop, $day);
    if ((float) $takings <= 0) {
        return ['magasins' => [$closed + ['motif' => $live ? 'aucune vente encore aujourd’hui' : 'aucune vente ce jour-là', 'objectifJour' => $targets['jours'][$day]] + $plan]] + $out;
    }

    $count = $sum[1] ?? 0;
    $hours = dayHours($shop, [$day], true);
    $products = productSales($shop, ['j' => [$day, $day]])['j'] ?? null;
    $pieces = $products === null ? null : round(array_sum(array_column($products, 2)), 1);
    $refZ = array_filter(dashboardReadings($shop, $refs, 'calendar', resZ(...)));
    $refN = array_filter(array_map(static fn (string $d) => isset($tickets[$d]) ? count($tickets[$d]) : null, $refs));
    $mean = static fn (array $v): ?float => $v === [] ? null : array_sum($v) / count($v);
    $gap = static fn (?float $v, ?float $ref): ?float => $v !== null && $ref > 0 ? round(100 * ($v / $ref - 1), 1) : null;

    // Costs: the VAT part of the day, the material of the recipes, the planned hours already done, the overheads of the elapsed day.
    [$profile, $profileDays] = hourProfile($shop, $day);
    $elapsed = null;
    if ($live && $profile !== []) { $elapsed = phPartJournee((float) date('G') + (int) date('i') / 60, min(array_keys($profile)), max(array_keys($profile)) + 1); }
    $provisional = phProvisoire($live, $elapsed);
    $vat = $r['tva'] ?? 0.06 / 1.06;
    $net = $takings * (1 - $vat);
    $material = $r['mat'] ?? materialEstimate($products, $net);
    $staff = $r['lab'] ?? ($plan['planningCout'] > 0 ? $plan['planningCout'] : null); $overhead = $r['oh'] ?? null;
    if ($provisional) {
        $staff = phLabourFait($plan['planning'], (float) date('G') + (int) date('i') / 60) ?? ($elapsed !== null && $staff !== null ? $staff * $elapsed : $staff);
        if ($elapsed !== null && $overhead !== null) { $overhead *= $elapsed; }
    }
    $waste = wasteSummary(wasteLines($shop, ['j' => [$day, $day]])['j'] ?? null);
    $pnl = phPnl((float) $takings, $vat, $material, $waste['cout'] ?? null, $staff, $overhead, null);
    $motif = $pnl['net'] !== null ? null : ($material === null ? 'coût matière inconnu : les recettes vendues n’ont pas de coût dans TF Buddy'
        : ($staff === null ? 'coût du personnel absent de TF Buddy pour ce jour' : 'frais généraux absents de TF Buddy pour ce mois'));

    // The end of the day: what is sold, plus what the last same weekdays sold after this hour.
    $last = $hours[$day] ?? []; $last = $last === [] ? -1 : max(array_column($last, 'h'));
    $total = array_sum($profile);
    $done = $total > 0 ? 100 * array_sum(array_filter($profile, static fn ($h) => $h <= $last, ARRAY_FILTER_USE_KEY)) / $total : 0.0;
    $rest = array_sum(array_filter($profile, static fn ($h) => $h > $last, ARRAY_FILTER_USE_KEY));
    $known = $live && $done >= 30;
    $target = $targets['jours'][$day]; $projection = $known ? round($takings + $rest, 2) : null;

    $week7 = null;
    if (isset($tickets[$week])) {
        [$c, $n, $p, $pn] = ticketSums($tickets[$week], $until); [$cj, $nj, $pj, $pnj] = ticketSums($tickets[$week]);
        $now7 = counterSplit($c, $n, $p, $pn); $full7 = counterSplit($cj, $nj, $pj, $pnj);
        $byHour = [];
        foreach ($tickets[$week] as [$t, $amount, $pro]) {
            $h = intdiv($t, 3600); $byHour[$h] ??= ['h' => $h, 'ca' => 0.0, 'tickets' => 0, 'pro' => 0.0, 'proN' => 0];
            $byHour[$h]['ca'] += $amount; $byHour[$h]['tickets']++;
            if ($pro) { $byHour[$h]['pro'] += $amount; $byHour[$h]['proN']++; }
        }
        ksort($byHour);
        $r7 = dayReports($shop, [$week])[$week] ?? null;
        $n7 = $cj * (1 - ($r7['tva'] ?? $vat));
        $m7 = $r7['mat'] ?? materialEstimate(productSales($shop, ['s' => [$week, $week]])['s'] ?? null, $n7);
        $week7 = ['date' => $week, 'moment' => $live ? $now : null, 'tickets' => $n, 'ca' => $c, 'ticketsJour' => $nj, 'caJour' => $cj,
            'mb' => $m7 !== null && $cj > 0 ? round(($cj - $m7) * $c / $cj, 2) : null, 'mbJour' => $m7 !== null ? round($cj - $m7, 2) : null,
            'heures' => array_map(static fn ($x) => ['ca' => round($x['ca'], 2), 'pro' => round($x['pro'], 2)] + $x, array_values($byHour)),
            'caComptoir' => $now7['caComptoir'] ?? null, 'ticketsComptoir' => $now7['ticketsComptoir'] ?? null, 'caComptoirJour' => $full7['caComptoir'] ?? null,
            'ticketsComptoirJour' => $full7['ticketsComptoir'] ?? null, 'caPro' => $p, 'ticketsPro' => $pn, 'caProJour' => $pj, 'ticketsProJour' => $pnj,
            'panierBase' => $now7['panierBase'], 'panierRetenu' => $now7['panierRetenu'], 'panierRetenuJour' => $full7['panierRetenu']];
    }
    $proHours = [];
    foreach ($list ?? [] as [$t, $amount, $pro]) {
        if (!$pro) { continue; }
        $h = intdiv($t, 3600); $proHours[$h] ??= ['h' => $h, 'ca' => 0.0, 'n' => 0];
        $proHours[$h]['ca'] = round($proHours[$h]['ca'] + $amount, 2); $proHours[$h]['n']++;
    }
    $usual = array_filter(array_map(static function (string $d) use ($tickets): ?float { [$c, , $p] = ticketSums($tickets[$d] ?? []); return $c > 0 ? 100 * $p / $c : null; }, $refs), 'is_float');
    $split = $sum === null ? counterSplit((float) $takings, $count, null, null) : counterSplit((float) $takings, $count, $sum[2], $sum[3]);
    $basket = $split['panierRetenu'];
    $line = ['shopId' => (string) $shop, 'magasin' => '', 'ouvert' => true, 'heures' => array_map(static fn ($x) => ['h' => $x['h'], 'ca' => $x['ca']], $hours[$day] ?? []),
        'vendeurs' => daySellers($shop, $day), 'ca' => round((float) $takings, 2), 'refCa' => ($m = $mean($refZ)) !== null ? round($m, 2) : null, 'refJours' => count($refZ), 'caDelta' => $live ? null : $gap((float) $takings, $m),
        'tickets' => $count, 'refTickets' => ($m = $mean($refN)) !== null ? round($m) : null, 'ticketsDelta' => $live ? null : $gap((float) $count, $m), 'j7' => $week7,
        'heuresPro' => array_values($proHours), 'partProHabituelle' => $usual === [] ? null : round($mean($usual), 1), 'partProJours' => count($usual),
        'panier' => $count > 0 ? round($takings / $count, 2) : null, 'produits' => $pieces, 'produitsParClient' => $pieces !== null && $count > 0 ? round($pieces / $count, 1) : null,
        'tvaSource' => isset($r['tva']) ? 'rapport de caisse' : '6 % par défaut', 'coutMatiereSource' => isset($r['mat']) ? 'TF Buddy' : ($material !== null ? 'recettes au coût connu' : null),
        'invendus' => $waste['cout'] ?? null, 'invendusPieces' => $waste['pieces'] ?? null, 'invendusDeclare' => $waste['declare'] ?? null, 'invendusSource' => 'TF Buddy',
        'labourSource' => $staff === null ? null : 'planning de TF Buddy', 'overheadSource' => $overhead === null ? null : 'frais du mois dans TF Buddy',
        'provisoire' => $provisional, 'provisoirePart' => $elapsed !== null ? round($elapsed, 3) : null,
        'objectifJour' => $target, 'objectifSource' => $targets['source'], 'objectifMois' => monthTargets($shop, [substr($day, 0, 7)])[substr($day, 0, 7)] ?? null,
        'objectifBase' => 'profil', 'objectifJoursVus' => count($refZ), 'objectifProfil' => weekdayName($day, true), 'objectifJourNom' => weekdayName($day),
        'objectifAtteinte' => $target > 0 ? round($takings / $target, 4) : null,
        'projection' => $projection, 'projectionPart' => $live ? round($done, 1) : null, 'projectionHeure' => $live ? $last : null, 'projectionJours' => $profileDays,
        'projectionMotif' => !$live || $known ? null : ($profile === [] ? 'profil horaire indisponible' : 'moins de 30 % de la journée écoulée'),
        'projectionReste' => $live ? round($rest, 2) : null, 'projectionRythme' => $known ? round($takings / $done * 100, 2) : null,
        'projectionAtteinte' => $projection !== null && $target > 0 ? round($projection / $target, 4) : null,
        'motifNet' => $motif, 'categories' => [], 'pnlBase' => 'ht'] + $plan + $pnl + $split;
    if ($target > 0 && $basket > 0) { $line['clientsManquants'] = (int) round(($target - $takings) / $basket); $line['clientsBase'] = $split['panierBase']; }
    return ['magasins' => [$line]] + $out;
}

/** The sales by part of the day: before 6 h counts as the morning, after 19 h as the afternoon. */
function svPeriodes(array $heures): array
{
    $bornes = [['matin', 'Matin', 6, 10], ['midi', 'Midi', 11, 14], ['aprem', 'Après-midi', 15, 19]];
    $de = static function (int $h) use ($bornes): string {
        foreach ($bornes as $b) { if ($h >= $b[2] && $h <= $b[3]) { return $b[0]; } }
        return $h < $bornes[0][2] ? $bornes[0][0] : $bornes[2][0];
    };
    $vide = static fn () => ['ca' => 0.0, 'tickets' => 0, 'mb' => 0.0, 'res' => 0.0];
    $jours = [];
    ksort($heures);
    foreach ($heures as $date => $hs) {
        $j = ['matin' => $vide(), 'midi' => $vide(), 'aprem' => $vide()];
        foreach ($hs as $l) {
            $k = $de((int) $l['h']);
            $j[$k]['ca'] += (float) $l['ca']; $j[$k]['tickets'] += (int) $l['tickets'];
            $j[$k]['mb'] += (float) $l['ca'] - (float) $l['mat']; $j[$k]['res'] += (float) $l['marge'];
        }
        foreach ($j as &$x) { $x['ca'] = round($x['ca'], 2); $x['mb'] = round($x['mb'], 2); $x['res'] = round($x['res'], 2); }
        unset($x);
        $jours[(string) $date] = $j;
    }
    return ['bornes' => array_map(static fn ($b) => ['cle' => $b[0], 'nom' => $b[1], 'de' => $b[2], 'a' => $b[3]], $bornes), 'jours' => $jours];
}

/** The period asked by ?vue=jour|semaine|mois&date=, today at the latest: [view, day, first day, last day]. */
function salesPeriod(): array
{
    $day = askedDay(); $view = in_array($_GET['vue'] ?? '', ['semaine', 'mois'], true) ? $_GET['vue'] : 'jour';
    return [$view, $day, ...match ($view) {
        'semaine' => [ptfSemaine($day)[0], min(ptfSemaine($day)[6], date('Y-m-d'))],
        'mois' => [substr($day, 0, 7) . '-01', min(date('Y-m-t', strtotime($day)), date('Y-m-d'))],
        default => [$day, $day],
    }];
}

/** GET /ventes/stats?vue=jour|semaine|mois&date=: the hours of the day and the sales by category and product. */
function ep_ventes_stats(int $shop): array
{
    [$view, $day, $from, $to] = salesPeriod();
    $days = daysBetween($from, $to);
    $H = []; $read = dayHours($shop, $days);
    $products = productSales($shop, ['p' => [$from, $to]])['p'] ?? null;
    if ($read === [] && $products === null) { http_response_code(502); return ['error' => 'TF Buddy ne rend pas les ventes de cette période']; }
    // An hour whose recipes TF Buddy does not price takes the share of material of what was sold over the period.
    $priced = array_filter($products ?? [], static fn ($x) => isset($x[7]) && $x[3] > 0);
    $share = ($v = array_sum(array_column($priced, 3))) > 0 ? array_sum(array_column($priced, 7)) / $v : null;
    foreach ($read as $day0 => $list) {
        foreach ($list as $i => $x) {
            $material = $x['matConnu'] ? (float) $x['mat'] : ($share === null ? null : $x['ca'] * $share);
            $x = ['mat' => $material, 'marge' => $x['matConnu'] ? $x['marge'] : ($material === null ? null : $x['ca'] - $material - $x['trav'])] + $x;
            $read[$day0][$i] = $x;
            $H[$x['h']] ??= ['h' => $x['h'], 'ca' => 0.0, 'tickets' => 0, 'mat' => 0.0, 'trav' => 0.0, 'poste' => 0, 'marge' => 0.0, 'n' => 0];
            $L = &$H[$x['h']];
            foreach (['ca', 'tickets', 'trav', 'poste'] as $k) { $L[$k] += $x[$k]; }
            foreach (['mat', 'marge'] as $k) { $L[$k] = $L[$k] === null || $x[$k] === null ? null : $L[$k] + $x[$k]; }
            $L['n']++;
            unset($L);
        }
    }
    ksort($H);
    $open = max(1, count(array_filter($read)));
    $money = static fn (?float $v): ?float => $v === null ? null : round($v, 2);
    $percent = static fn (?float $v, float $of): ?float => $v === null || $of <= 0 ? null : round(100 * $v / $of, 1);
    $hours = array_map(static function (array $x) use ($open, $money, $percent): array {
        $gross = $x['mat'] === null ? null : $x['ca'] - $x['mat'];
        return ['h' => $x['h'], 'ca' => round($x['ca'], 2), 'tickets' => $x['tickets'], 'mat' => $money($x['mat']), 'mb' => $money($gross), 'mbPct' => $percent($gross, $x['ca']),
            'trav' => round($x['trav'], 2), 'poste' => round($x['poste'] / $x['n'], 1), 'res' => $money($x['marge']), 'resPct' => $percent($x['marge'], $x['ca']),
            'panier' => $x['tickets'] > 0 ? round($x['ca'] / $x['tickets'], 2) : null, 'jours' => $x['n'],
            // The average of an open day: a week or a month reads like one day.
            'moy' => ['tickets' => round($x['tickets'] / $open, 1), 'ca' => round($x['ca'] / $open, 2), 'mat' => $money($x['mat'] === null ? null : $x['mat'] / $open),
                'mb' => $money($gross === null ? null : $gross / $open), 'trav' => round($x['trav'] / $open, 2), 'res' => $money($x['marge'] === null ? null : $x['marge'] / $open)]];
    }, array_values($H));
    $ranked = array_values(array_filter($hours, static fn ($x) => $x['ca'] > 0 && $x['res'] !== null));
    usort($ranked, static fn ($a, $b) => $b['res'] <=> $a['res']);
    $edge = static fn (?array $x): ?array => $x === null ? null : ['h' => $x['h'], 'res' => $x['res'], 'moy' => $x['moy']['res']];
    $sum = static fn (string $k): ?float => in_array(null, array_column($hours, $k), true) ? null : round((float) array_sum(array_column($hours, $k)), 2);
    $takings = round(array_sum(array_column($hours, 'ca')), 2);
    if ($takings <= 0 && $products !== null) { $takings = round(array_sum(array_column($products, 3)), 2); }
    return ['shop' => (string) $shop, 'vue' => $view, 'date' => $day, 'du' => $from, 'au' => $to,
        'totaux' => ['ca' => $takings, 'tickets' => array_sum(array_column($hours, 'tickets')), 'jours' => count($read), 'mat' => $sum('mat'), 'mb' => $sum('mb'),
            'mbPct' => $percent($sum('mb'), $takings), 'trav' => $sum('trav'), 'res' => $sum('res'), 'resPct' => $percent($sum('res'), $takings)],
        'nJoursOuverts' => count(array_filter($read)), 'joursServis' => array_keys($read), 'periodes' => svPeriodes($read),
        'heures' => $hours, 'categories' => saleCategories($products ?? []), 'meilleure' => $edge($ranked[0] ?? null), 'pire' => $edge($ranked === [] ? null : $ranked[count($ranked) - 1]),
        'produits' => ['aSuivre' => false], 'aCompleter' => null, 'portions' => null];
}

/** The categories of a period, and their products: takings, share, material and margin of the known recipes. */
function saleCategories(array $products): array
{
    $C = []; $total = array_sum(array_column($products, 3));
    foreach ($products as $id => $x) {
        if ($x[3] <= 0 && $x[2] <= 0) { continue; }
        $name = $x[1] !== '' ? $x[1] : 'Sans catégorie';
        $C[$name] ??= ['nom' => $name, 'groupe' => ($x[6] ?? '') ?: 'Autres', 'L' => []];
        $net = lineNet($x, null); $cost = $x[7] ?? null;
        $C[$name]['L'][] = ['id' => (string) $id, 'nom' => $x[0], 'q' => round($x[2], 1), 'v' => round($x[3], 2), 'c' => $cost, 'm' => $cost !== null ? round($net - $cost, 2) : null,
            'taux' => $cost !== null && $net > 0 ? round(100 * ($net - $cost) / $net, 1) : null, 'vHt' => round($net, 2), 'mHt' => $cost !== null ? round($net - $cost, 2) : null,
            'tauxHt' => $cost !== null && $net > 0 ? round(100 * ($net - $cost) / $net, 1) : null];
    }
    $out = [];
    foreach ($C as $c) {
        usort($c['L'], static fn ($a, $b) => $b['v'] <=> $a['v']);
        $v = array_sum(array_column($c['L'], 'v'));
        $K = array_filter($c['L'], static fn ($p) => $p['c'] !== null); $S = array_filter($c['L'], static fn ($p) => $p['c'] === null);
        $kv = array_sum(array_column($K, 'v')); $kn = array_sum(array_column($K, 'vHt')); $cost = array_sum(array_column($K, 'c'));
        $rate = $kn > 0 ? round(100 * ($kn - $cost) / $kn, 1) : null; $margin = $K === [] ? null : round($kn - $cost, 2);
        $out[] = ['nom' => $c['nom'], 'groupe' => $c['groupe'], 'v' => round($v, 2), 'part' => $total > 0 ? round(100 * $v / $total, 1) : null, 'c' => $K === [] ? null : round($cost, 2), 'm' => $margin,
            'taux' => $rate, 'refs' => count($c['L']), 'q' => round(array_sum(array_column($c['L'], 'q')), 1), 'vChiffre' => round($kv, 2), 'nSans' => count($S), 'vSans' => round(array_sum(array_column($S, 'v')), 2),
            'vHt' => round(array_sum(array_column($c['L'], 'vHt')), 2), 'mHt' => $margin, 'tauxHt' => $rate, 'vChiffreHt' => round($kn, 2), 'vSansHt' => round(array_sum(array_column($S, 'vHt')), 2),
            'produits' => array_map(static fn ($p) => $p + ['part' => $v > 0 ? round(100 * $p['v'] / $v, 1) : null], $c['L'])];
    }
    usort($out, static fn ($a, $b) => $b['v'] <=> $a['v']);
    return $out;
}

/** GET /exploitation/equipe-heures?date=: takings and tickets of each person hour by hour. */
function ep_exploitation_equipe_heures(int $shop): array
{
    $day = askedDay();
    $list = dayTickets($shop, [$day])[$day] ?? null;
    if ($list === null) { return ['shop' => (string) $shop, 'date' => $day, 'indispo' => true, 'motif' => 'TF Buddy n’a pas rendu les tickets du jour']; }
    $names = invOperateurs($shop); $P = [];
    foreach ($list as [$t, $amount, , $who]) {
        if ($who <= 0) { continue; }
        $n = $names[(string) $who] ?? 'Employé ' . $who; $h = 'h' . intdiv($t, 3600);
        $P[$n][$h] ??= [0.0, 0, 0, 0];
        $P[$n][$h][0] = round($P[$n][$h][0] + $amount, 2); $P[$n][$h][1]++;
    }
    return ['shop' => (string) $shop, 'date' => $day, 'lu' => date('H:i'), 'aLire' => 0, 'personnes' => (object) $P];
}

/**
 * GET /production/flux/suivi?date=: the display, product by product.
 *
 * What went out is the quantity of the weekly production plan; what was sold is the day's own count. TF Buddy gives no
 * product sales by hour: the hours follow the rhythm of the shop that day.
 */
function ep_production_suivi(int $shop): array
{
    $day = askedDay(); $live = $day === date('Y-m-d');
    [$model, $r] = ptfModeleLu($shop, $day);
    if ($model === null) { http_response_code(502); return ['error' => 'TF Buddy ne rend pas le plan de production (' . pclMotif($r) . ')']; }
    $refs = sameWeekdays($day, 4); $periods = ['j' => [$day, $day]];
    foreach ($refs as $d) { $periods[$d] = [$d, $d]; }
    $sales = productSales($shop, $periods, true); $sold = $sales['j'] ?? [];
    $past = array_intersect_key($sales, array_flip($refs));
    [$profile] = hourProfile($shop, $day); $sum = array_sum($profile);
    $hours = $profile === [] ? range(7, 18) : range(min(array_keys($profile)), max(array_keys($profile)));
    $share = []; foreach ($hours as $h) { $share[$h] = $sum > 0 ? ($profile[$h] ?? 0) / $sum : 1 / count($hours); }
    $now = $live ? (float) date('G') + (int) date('i') / 60 : 24.0;
    $byHour = array_column(dayHours($shop, [$day], true)[$day] ?? [], 'ca', 'h'); $sumDay = array_sum($byHour);
    $i = (int) date('N', strtotime($day)) - 1; $out = []; $T = ['sorti' => 0, 'vendu' => 0, 'stock' => 0];
    foreach ($model['produits'] as $p) {
        $plan = ptfQuantiteDu($p, $day, $i);
        if ($plan === null || $plan <= 0) { continue; }
        $id = $p['id']; $q = round((float) ($sold[$id][2] ?? 0), 1);
        $usual = $past === [] ? 0.0 : array_sum(array_map(static fn ($s) => (float) ($s[$id][2] ?? 0), $past)) / count($past);
        $prev = []; $cases = []; $stock = $plan - $q; $run = (float) $stock; $left = (float) $plan; $missing = null; $rest = 0.0;
        foreach ($hours as $h) {
            $prev[$h] = round($usual * $share[$h], 1);
            if ($h + 1 <= $now) {
                $v = $sumDay > 0 ? $q * ($byHour[$h] ?? 0) / $sumDay : 0.0; $left -= $v;
                $cases[] = ['h' => $h, 'q' => round($left, 1), 'v' => round($v, 1), 'reel' => true, 'prev' => $prev[$h]];
                continue;
            }
            $need = $prev[$h] * min(1.0, $h + 1 - $now); $rest += $need; $run -= $need;
            if ($missing === null && $run < -0.5) { $missing = ['h' => $h, 'q' => 0.0]; }
            $cases[] = ['h' => $h, 'q' => round($run, 1), 'prev' => round($need, 1), 'reel' => false]
                + ($h < $now ? ['v' => round($sumDay > 0 ? $q * ($byHour[$h] ?? 0) / $sumDay : 0.0, 1)] : []);
        }
        $short = max(0.0, $rest - max(0.0, $stock));
        if ($missing !== null) { $missing['q'] = round($short, 1); }
        $verdict = $live && $stock <= 0.5 && $rest > 0.5 ? 'rupture' : ($missing !== null ? 'manque' : ($usual > 0 && $run > 0.4 * $usual && $run >= 2 ? 'trop' : 'ok'));
        $out[] = ['pid' => $id, 'nom' => $p['nom'], 'cat' => $p['categorie'], 'groupe' => ($sold[$id][6] ?? '') ?: ($p['secteur'] ?? $p['categorie']), 'vie' => ['MSL' => 'M', 'LSL' => 'L'][$p['duree'] ?? ''] ?? 'S',
            'oblig' => $p['obligatoire'], 'prix' => $q > 0 ? round($sold[$id][3] / $q, 2) : null, 'sorti' => $plan, 'vendu' => $q, 'stock' => round($stock, 1), 'finJour' => round($run, 1),
            'prevJ' => round($usual, 1), 'moyJ' => round($usual, 1), 'prevH' => (object) $prev, 'cases' => $cases, 'verdict' => $verdict, 'manque' => $missing,
            'conseil' => in_array($verdict, ['rupture', 'manque'], true) ? ['pieces' => max(1, (int) ceil($short)), 'plaque' => null] : null];
        $T['sorti'] += $plan; $T['vendu'] += $q; $T['stock'] += max(0, $stock);
    }
    return ['shop' => (string) $shop, 'date' => $day, 'jourNom' => weekdayName($day), 'maintenant' => $live ? date('H:i') : null, 'heures' => $hours,
        'base' => ['lus' => count($past), 'semaines' => count($refs)], 'cuissons' => [], 'produits' => $out, 'totaux' => $T];
}
