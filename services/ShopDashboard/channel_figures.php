<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The counter, click & collect and deliveries, what was thrown away, the stock and the QR codes: same answers as the shop
 * dashboard (GET /exploitation/canaux, canaux-mois, invendus, /ventes/stock, /dashboard/marketing/qr-codes).
 */

/** The customer orders to collect since a day: no name, no telephone; null when TF Buddy does not answer. */
function channelOrders(int $shop, string $since): ?array
{
    $path = '/shops/' . $shop . '/client-orders?date_from=' . $since;
    $kept = ReadingStore::get('orders|' . $path, readingAge(date('Y-m-d')));
    if ($kept !== null) { return $kept; }
    $r = pclTf('GET', $path, null, 40);
    // TF Buddy answers 404 when there is no order at all: that is an answer, not a failure.
    $none = pcoAucuneCommande($r['code'], $r['corps']);
    if (!$none && ($r['code'] < 200 || $r['code'] >= 300 || !is_array($r['corps']))) { return null; }
    $out = []; $now = cmdEtatMaintenant();
    foreach ($none ? [] : analyseListe($r['corps']) as $c) {
        $when = is_array($c) ? str_replace('T', ' ', substr((string) ($c['pick_up_datetime'] ?? ''), 0, 16)) : '';
        if ($when === '' || substr($when, 0, 10) < $since) { continue; }
        $channel = coCanal($c); $state = coStatut($c, $channel, $when, $now);
        if ($state === 'annulée') { continue; }
        $quantities = array_column(array_filter((array) ($c['products'] ?? []), 'is_array'), 'quantity');
        $out[] = ['quand' => $when, 'canal' => $channel, 'montant' => round((float) ($c['total_value'] ?? 0), 2), 'articles' => $quantities === [] ? null : round((float) array_sum($quantities), 1),
            'statut' => $state, 'encaissee' => (int) ($c['id_transaction'] ?? 0) > 0, 'tx' => (int) ($c['id_transaction'] ?? 0), 'pro' => !empty($c['is_client_b2b'])];
    }
    usort($out, static fn ($a, $b) => strcmp($a['quand'], $b['quand']));
    ReadingStore::put('orders|' . $path, $out);
    return $out;
}

/** The tickets of the days, read only when a webshop order was paid: they say which day it was. */
function channelTickets(int $shop, array $days, array $orders): array
{
    return array_filter($orders, static fn ($c) => $c['canal'] !== 'compt' && $c['encaissee']) === [] ? [] : dayTickets($shop, $days);
}

/**
 * The till and the webshop day by day. An order counts for the webshop the day it is collected; it leaves the till the day
 * of its ticket, which an online payment makes at once. On a day whose tickets are not read, it leaves the till the day it
 * is collected.
 *
 * @param array<string, array> $tickets  day => the tickets of dayTickets()
 */
function channelDays(int $shop, array $days, array $orders, array $tickets): array
{
    $today = date('Y-m-d'); $hours = dayHours($shop, $days, true); $W = []; $none = ['cc' => [0, 0.0], 'liv' => [0, 0.0], 'enc' => 0.0]; $paidOn = [];
    foreach ($tickets as $j => $list) { foreach ($list as $t) { $paidOn[$t[4]] = $j; } }
    foreach ($orders as $c) {
        if ($c['canal'] === 'compt') { continue; }
        $j = substr($c['quand'], 0, 10); $W[$j] ??= $none;
        $W[$j][$c['canal']][0]++; $W[$j][$c['canal']][1] += $c['montant'];
        if (!$c['encaissee']) { continue; }
        $paid = $paidOn[$c['tx']] ?? (isset($tickets[$j]) ? null : $j);
        if ($paid !== null) { $W[$paid] ??= $none; $W[$paid]['enc'] += $c['montant']; }
    }
    return array_map(static function (string $j) use ($hours, $W, $none, $today): array {
        $w = $W[$j] ?? $none; $read = $j <= $today && isset($hours[$j]);
        $till = $read ? array_sum(array_column($hours[$j], 'ca')) : null;
        return ['j' => $j, 'lu' => $read, 'caisse' => $till === null ? null : round($till, 2), 'tickets' => $read ? array_sum(array_column($hours[$j], 'tickets')) : null,
            'comptoir' => $till === null ? null : round(max(0.0, $till - $w['enc']), 2), 'cc' => round($w['cc'][1], 2), 'liv' => round($w['liv'][1], 2), 'ccN' => $w['cc'][0], 'livN' => $w['liv'][0], 'enc' => $w['enc']];
    }, $days);
}

/** The sums of several days of channelDays(). */
function channelTotals(array $rows): array
{
    $s = static fn (string $k): float => round((float) array_sum(array_column($rows, $k)), 2);
    $web = $s('cc') + $s('liv'); $total = $s('comptoir') + $web;
    return ['joursLus' => count(array_filter(array_column($rows, 'lu'))), 'jours' => count($rows), 'caisse' => $s('caisse'), 'tickets' => (int) $s('tickets'), 'comptoir' => $s('comptoir'),
        'cc' => ['n' => (int) $s('ccN'), 'ca' => $s('cc')], 'liv' => ['n' => (int) $s('livN'), 'ca' => $s('liv')], 'webshop' => round($web, 2), 'encaisse' => $s('enc'), 'total' => round($total, 2),
        'part' => $total > 0 ? round(100 * $web / $total, 1) : null, 'indispo' => false];
}

/** The orders paid at the till on a day, at the time of their ticket. */
function ordersPaidOn(array $orders, ?array $tickets): ?array
{
    if ($tickets === null) { return null; }
    $T = array_column($tickets, null, 4); $out = [];
    foreach ($orders as $c) {
        $t = $c['tx'] > 0 ? $T[$c['tx']] ?? null : null;
        if ($t !== null) { $out[] = ['heure' => sprintf('%02d:%02d', intdiv($t[0], 3600), intdiv($t[0] % 3600, 60)), 'canal' => $c['canal'], 'montant' => $c['montant'], 'pro' => (bool) $t[2], 'retrait' => substr($c['quand'], 0, 10)]; }
    }
    usort($out, static fn ($a, $b) => strcmp($a['heure'], $b['heure']));
    return $out;
}

/** GET /exploitation/canaux?date= or ?du=&au=: the sales by channel of a day or a period. */
function ep_exploitation_canaux(int $shop): array
{
    $today = date('Y-m-d'); $from = achDate($_GET['du'] ?? ''); $to = achDate($_GET['au'] ?? '');
    if ($from !== null && $to !== null && $from <= $to && $from <= $today) { return channelPeriod($shop, $from, min($to, dayPlus($from, 61))); }
    $day = askedDay(); $before = dayPlus($day, -7); $days = daysBetween(dayPlus($day, -13), $day);
    $orders = channelOrders($shop, $days[0]);
    $L = $orders ?? []; $tickets = dayTickets($shop, [$day, $before]); $rows = channelDays($shop, $days, $L, $tickets);
    $of = static fn (string $j): array => array_map(static fn ($c) => ['heure' => substr($c['quand'], 11, 5), 'differe' => false] + $c, array_values(array_filter($L, static fn ($c) => substr($c['quand'], 0, 10) === $j)));
    $list = $of($day); $next = $of(dayPlus($day, 1));
    return ['shop' => (string) $shop, 'date' => $day, 'jour' => channelTotals([end($rows)]), 'serie' => $rows, 'quatorze' => channelTotals($rows), 'liste' => $list,
        'nWebshop' => count(array_filter($list, static fn ($c) => $c['canal'] !== 'compt')), 'aPreparer' => count(array_filter($list, static fn ($c) => in_array($c['statut'], ['à préparer', 'en préparation'], true))),
        'demain' => ['n' => count($next), 'ca' => round(array_sum(array_column($next, 'montant')), 2)], 'caisseCmd' => ordersPaidOn($L, $tickets[$day] ?? null),
        'j7' => ['date' => $before, 'liste' => $of($before), 'caisseCmd' => ordersPaidOn($L, $tickets[$before] ?? null)], 'indispo' => $orders === null, 'source' => $orders === null ? 'TF Buddy muet' : 'commandes de TF Buddy + tickets caisse'];
}

/** The channels of a week or a month, day by day and week by week. */
function channelPeriod(int $shop, string $from, string $to): array
{
    $orders = channelOrders($shop, $from); $L = $orders ?? []; $today = date('Y-m-d'); $now = date('Y-m-d H:i');
    $days = daysBetween($from, $to); $rows = channelDays($shop, $days, $L, channelTickets($shop, $days, $L));
    $lived = array_values(array_filter($rows, static fn ($r) => $r['j'] <= $today));
    $byDay = []; $list = []; $n = $web = $toDo = 0; $coming = ['n' => 0, 'ca' => 0.0];
    foreach ($days as $j) { $byDay[$j] = ['j' => $j, 'lu' => $j <= $today, 'n' => 0, 'compt' => 0, 'ccN' => 0, 'cc' => 0.0, 'livN' => 0, 'liv' => 0.0, 'aPreparer' => 0]; }
    foreach ($L as $c) {
        $j = substr($c['quand'], 0, 10);
        if (!isset($byDay[$j])) { continue; }
        $n++; $byDay[$j]['n']++;
        if ($c['canal'] === 'compt') { $byDay[$j]['compt']++; } else { $web++; $byDay[$j][$c['canal'] . 'N']++; $byDay[$j][$c['canal']] = round($byDay[$j][$c['canal']] + $c['montant'], 2); }
        if ($c['quand'] > $now) { $coming['n']++; $coming['ca'] = round($coming['ca'] + $c['montant'], 2); }
        elseif (in_array($c['statut'], ['à préparer', 'en préparation'], true)) { $byDay[$j]['aPreparer']++; $toDo++; }
        if (count($days) <= 7) { $list[] = ['jour' => $j, 'heure' => substr($c['quand'], 11, 5)] + $c; }
    }
    $weeks = [];
    if (count($days) > 15) {
        $W = []; foreach ($rows as $r) { $W[ptfSemaine($r['j'])[0]][] = $r; }
        foreach ($W as $R) {
            $t = channelTotals($R);
            $weeks[] = ['du' => $R[0]['j'], 'au' => end($R)['j'], 'joursLus' => $t['joursLus'], 'caisse' => $t['caisse'], 'comptoir' => $t['comptoir'], 'ccN' => $t['cc']['n'], 'cc' => $t['cc']['ca'],
                'livN' => $t['liv']['n'], 'liv' => $t['liv']['ca'], 'webshop' => $t['webshop'], 'part' => $t['joursLus'] ? $t['part'] : null];
        }
    }
    return ['shop' => (string) $shop, 'du' => $from, 'au' => $to, 'periode' => channelTotals($lived) + ['du' => $from, 'au' => $to, 'joursEcoules' => count($lived)], 'serie' => $rows, 'parJour' => array_values($byDay), 'parSemaine' => $weeks,
        'liste' => $list, 'nCommandes' => $n, 'nWebshop' => $web, 'aPreparer' => $toDo, 'aVenir' => $coming, 'indispo' => $orders === null, 'source' => $orders === null ? 'TF Buddy muet' : 'commandes de TF Buddy + tickets caisse'];
}

/** GET /exploitation/canaux-mois?mois=&n=6: the channels month by month, the last two day by day. */
function ep_exploitation_canaux_mois(int $shop): array
{
    $today = date('Y-m-d'); $now = substr($today, 0, 7); $asked = (string) ($_GET['mois'] ?? '');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $asked) || $asked > $now) { $asked = $now; }
    $n = max(2, min(12, (int) ($_GET['n'] ?? 6))); $before = rptMoisPlus($asked, -1);
    $months = array_map(static fn (int $i): string => rptMoisPlus($asked, $i), range(1 - $n, 0));
    $orders = channelOrders($shop, $months[0] . '-01'); $L = $orders ?? []; $M = monthReports($shop, $months[0], $asked) ?? [];
    $end = static fn (string $m): string => min(date('Y-m-t', strtotime($m . '-01')), $today);
    $D = [];
    foreach ([$before, $asked] as $m) {
        $days = daysBetween($m . '-01', $end($m)); $tickets = dayTickets($shop, $days);
        $D[$m] = array_map(static function (array $r) use ($tickets): array {
            [, , $pro, $proN] = isset($tickets[$r['j']]) ? ticketSums($tickets[$r['j']]) : [0, 0, null, null];
            return $r + ['pro' => $pro, 'ticketsPro' => $proN];
        }, channelDays($shop, $days, $L, $tickets));
    }
    $history = [];
    foreach ($months as $m) {
        $length = (int) date('t', strtotime($m . '-01')); $r = $M[$m] ?? null; $web = ['cc' => [0, 0.0], 'liv' => [0, 0.0], 'enc' => 0.0];
        foreach ($L as $c) {
            if ($c['canal'] === 'compt' || substr($c['quand'], 0, 7) !== $m || substr($c['quand'], 0, 10) > $today) { continue; }
            $web[$c['canal']][0]++; $web[$c['canal']][1] += $c['montant']; $web['enc'] += $c['encaissee'] ? $c['montant'] : 0.0;
        }
        // The two months read day by day know the day of each ticket; for the older ones, the month of collection stands for it.
        if (isset($D[$m])) { $web['enc'] = array_sum(array_column($D[$m], 'enc')); }
        $elapsed = $m === $now ? (int) date('j') : $length; $till = $r !== null && $r['ca'] > 0 ? $r['ca'] : null;
        $h = ['comptoir' => $till === null ? null : round(max(0.0, $till - $web['enc']), 2), 'tickets' => $till === null ? null : $r['tickets'], 'joursLus' => $till === null ? 0 : $elapsed, 'joursEcoules' => $elapsed,
            'pro' => $till === null ? null : round($r['b2b'], 2), 'proJours' => $till === null ? 0 : $elapsed, 'ticketsPro' => $till === null ? null : $r['b2bTickets'],
            'cc' => round($web['cc'][1], 2), 'ccN' => $web['cc'][0], 'liv' => round($web['liv'][1], 2), 'livN' => $web['liv'][0]];
        $history[] = ['m' => $m, 'jours' => $length, 'enCours' => $m === $now] + $h + ['total' => $h['comptoir'] === null ? null : round($h['comptoir'] + $h['cc'] + $h['liv'], 2)];
    }
    return ['shop' => (string) $shop, 'mois' => $asked, 'precedent' => $before, 'historique' => $history, 'jours' => ['courant' => $D[$asked], 'precedent' => $D[$before]], 'proDepuis' => null, 'indispo' => $orders === null,
        'source' => $orders === null ? 'TF Buddy muet : le webshop manque' : 'commandes et caisse de TF Buddy'];
}

/** GET /exploitation/invendus and /exploitation/invendus/detail: what was thrown away in a day or a period. */
function ep_exploitation_invendus(int $shop): array
{
    $day = askedDay(); $from = achDate($_GET['du'] ?? '') ?? $day; $to = min(achDate($_GET['au'] ?? '') ?? $day, date('Y-m-d'));
    if ($from > $to || $from < dayPlus($to, -92)) { http_response_code(422); return ['error' => 'une période de 92 jours au plus']; }
    $w = wasteSummary(wasteLines($shop, ['p' => [$from, $to]])['p'] ?? null);
    return ['shop' => (string) $shop, 'du' => $from, 'au' => $to, 'lu' => $w !== null] + ($w ?? wasteSummary([])) + ['lignes' => $w['produits'] ?? [], 'saisies' => [], 'saisiesPieces' => 0, 'parOperateur' => [],
        'journal' => ['dispo' => false, 'couvre' => false, 'motif' => 'TF Buddy ne rend pas la personne ni l’heure de chaque saisie'], 'remarques' => [], 'motifsQualite' => ['quality'], 'source' => 'invendus de TF Buddy, par produit'];
}

/** GET /ventes/stock: the materials of the shop, those under their minimum first. */
function ep_ventes_stock(int $shop): array
{
    [$d, $r] = tfaLire('/shops/' . $shop . '/material-inventory');
    if ($d === null) { return ['shop' => (string) $shop, 'indispo' => true, 'motif' => 'TF Buddy ne rend pas l’inventaire (' . pclMotif($r) . ')', 'lignes' => []]; }
    $L = [];
    foreach (analyseListe($d) as $m) {
        if ((int) ($m['exist_in_inventory'] ?? 0) !== 1) { continue; }
        $stock = (float) ($m['current_quantity'] ?? 0); $min = (float) ($m['minimum_quantity_per_day'] ?? 0);
        $L[] = ['ref' => trim((string) ($m['material_name'] ?? '')), 'categorie' => (string) ($m['category_name'] ?? ''), 'stock' => round($stock, 3), 'mini' => round($min, 3), 'unite' => (string) ($m['unit_name'] ?? ''),
            'modif' => substr((string) ($m['last_modified'] ?? ''), 0, 19), 'alerte' => $stock < 0 || ($min > 0 && $stock < $min), 'manque' => $min > 0 && $stock < $min ? round($min - $stock, 3) : 0.0];
    }
    usort($L, static fn ($a, $b) => [$b['alerte'], $b['manque'], $a['categorie'], $a['ref']] <=> [$a['alerte'], $a['manque'], $b['categorie'], $b['ref']]);
    $n = static fn (callable $f): int => count(array_filter($L, $f));
    return ['shop' => (string) $shop, 'references' => count($L), 'alertes' => $n(static fn ($m) => $m['alerte']), 'ruptures' => $n(static fn ($m) => $m['stock'] <= 0 && $m['mini'] > 0), 'negatifs' => $n(static fn ($m) => $m['stock'] < 0),
        'dernierComptage' => $L === [] ? '' : max(array_column($L, 'modif')), 'quand' => date('c'), 'lignes' => $L];
}
