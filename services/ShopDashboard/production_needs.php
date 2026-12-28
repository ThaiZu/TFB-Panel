<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use Throwable;

/*
 * Production › Ventes et commandes: what left the shop between two dates, product by product, and what to plan for the
 * days ahead (the usual sale at the counter, plus what the clients already ordered).
 *
 * TF Buddy counts an order paid in advance as sold on the day it is paid. For the production it counts on the day it is
 * collected: it is taken out of the first day and put on the second (Gosselies, 12 December 2026: 9 galettes « sold »,
 * all of them orders to collect later). Quantities are whole products: two halves of a tart are one tart.
 *
 * Nothing is shown while a day is missing. A long period is read in several answers: what is read is kept.
 */

/** Day by day, one reading each: the same limit as Ventes et marge. */
const NEEDS_DAYS_MAX = 62;
const NEEDS_AHEAD_MAX = 14;
/** The usual sale: the average of the same weekdays of the last four weeks. */
const NEEDS_REFERENCE_DAYS = 28;
/** An order paid in the period and collected later is looked for this far. */
const NEEDS_COLLECTED_WITHIN = 45;
/** How long one answer may keep reading, in seconds. */
const NEEDS_SECONDS = 18;
/** Days read at the same time: a day of product sales is heavy for TF Buddy (3 to 5 s at Gosselies), which also serves the tills. */
const NEEDS_PARALLEL = 2;

const NEEDS_PORTIONS = ['ONE_HALF' => 1 / 2, 'ONE_THIRD' => 1 / 3, 'TWO_THIRDS' => 2 / 3, 'ONE_QUARTER' => 1 / 4, 'THREE_QUARTERS' => 3 / 4, 'ONE_SIXTH' => 1 / 6, 'ONE_EIGHTH' => 1 / 8];
const NEEDS_WITHOUT_FAMILY = 'Autres';

/** The question of the page, or the reason of the refusal. `ref`: the days whose sales are read. */
function needsAsked(array $q): array
{
    [$from, $to] = array_map(static fn (string $k): ?string => is_string($q[$k] ?? null) ? achDate($q[$k]) : null, ['du', 'au']); $today = rptAujourdhui();
    $family = is_string($q['fam'] ?? null) ? mb_substr(trim($q['fam']), 0, 120) : '';
    if ($from === null || $to === null) { return ['erreur' => 'deux dates, du… au…']; }
    if ($from > $to) { return ['erreur' => 'la date de début vient après celle de fin']; }
    $n = (int) round((strtotime($to . ' 12:00:00') - strtotime($from . ' 12:00:00')) / 86400) + 1;
    if (($q['vue'] ?? '') === 'prevoir') {
        if ($from < $today) { return ['erreur' => 'à prévoir : à partir d’aujourd’hui']; }
        if ($n > NEEDS_AHEAD_MAX) { return ['erreur' => 'à prévoir : ' . NEEDS_AHEAD_MAX . ' jours au plus']; }
        return ['vue' => 'prevoir', 'du' => $from, 'au' => $to, 'fam' => $family, 'ref' => [dayPlus($today, -NEEDS_REFERENCE_DAYS), dayPlus($today, -1)]];
    }
    if ($to >= $today) { return ['erreur' => 'ce qui s’est vendu : jusqu’à hier']; }
    if ($n > NEEDS_DAYS_MAX) { return ['erreur' => 'ce qui s’est vendu : ' . NEEDS_DAYS_MAX . ' jours au plus']; }
    return ['vue' => 'vendu', 'du' => $from, 'au' => $to, 'fam' => $family, 'ref' => [$from, $to]];
}

/**
 * The sales of each day: day => [product => [whole products, name, family, category]]; a closed day is []. A day not
 * read is left out. A round without a single answer ends the reading: TF Buddy is not pressed any further.
 */
function needsSales(int $shop, array $days, float $until): array
{
    $out = []; $missing = [];
    $path = static fn (string $d): string => '/shops/' . $shop . '/statistics/sales/product-category-groups?' . http_build_query(['date_from' => $d, 'date_to' => $d, 'projection' => 'quantities']);
    foreach ($days as $d) {
        $kept = ReadingStore::get('needs|' . $path($d), readingAge($d));
        if ($kept !== null) { $out[$d] = $kept; } else { $missing[] = $d; }
    }
    foreach (array_chunk($missing, NEEDS_PARALLEL) as $some) {
        if (microtime(true) > $until) { break; }
        $answers = ShopDashboard::api()->getMany(array_combine($some, array_map($path, $some)), 30, NEEDS_PARALLEL); $read = 0;
        foreach ($some as $d) {
            $r = $answers[$d] ?? null;
            // A 404 is a day without sales, as for the orders; anything else is a day not read.
            if (!is_array($r) || !(($r['success'] && is_array($r['data'])) || (int) $r['code'] === 404)) { continue; }
            $out[$d] = needsProducts($r['success'] ? $r['data'] : []); $read++;
            ReadingStore::put('needs|' . $path($d), $out[$d]);
        }
        if ($read === 0) { break; }
    }
    return $out;
}

function needsProducts(array $answer): array
{
    $out = [];
    foreach (analyseListe($answer) as $l) {
        $id = is_array($l) ? (int) ($l['product_id'] ?? 0) : 0;
        if ($id <= 0) { continue; }
        $q = is_numeric($l['full_product_equivalent'] ?? null) ? $l['full_product_equivalent'] : ($l['sold_qty'] ?? 0);
        $out[$id] ??= [0.0, trim((string) ($l['product_name'] ?? '')) ?: 'Produit ' . $id, trim((string) ($l['group_name'] ?? '')) ?: NEEDS_WITHOUT_FAMILY, trim((string) ($l['category_name'] ?? ''))];
        $out[$id][0] = round($out[$id][0] + (float) $q, 4);
    }
    return $out;
}

/**
 * The orders to collect between two days, without the cancelled ones: [collected, taken, ticket, state, [[product, whole
 * products, name]…]]. Null when TF Buddy does not answer. No name of a client is kept.
 */
function needsOrders(int $shop, string $from, string $to): ?array
{
    $path = '/shops/' . $shop . '/client-orders?' . http_build_query(['date_from' => $from, 'date_to' => $to, 'include' => 'products']);
    $kept = ReadingStore::get('needs-orders|' . $path, 120);
    if ($kept !== null) { return $kept; }
    $r = pclTf('GET', $path, null, 40);
    if ($r['code'] !== 200 && !pcoAucuneCommande($r['code'], $r['corps'])) { return null; }
    $out = []; $now = cmdEtatMaintenant();
    foreach ($r['code'] === 200 ? analyseListe($r['corps']) : [] as $o) {
        $at = is_array($o) && (int) ($o['id_shop'] ?? $shop) === $shop ? prpRetrait($o['pick_up_datetime'] ?? null) : null;
        if ($at === null || ($state = cmdEtat($o, $at, $now)['etat']) === 'annulee') { continue; }
        $lines = [];
        foreach (array_filter((array) ($o['products'] ?? []), 'is_array') as $p) {
            $id = (int) ($p['id_product'] ?? 0);
            if ($id <= 0) { continue; }
            $lines[] = [$id, round((float) ($p['quantity'] ?? 0) * (NEEDS_PORTIONS[strtoupper((string) ($p['product_portion_type'] ?? ''))] ?? 1), 4), trim((string) ($p['name'] ?? '')) ?: 'Produit ' . $id];
        }
        $out[] = [substr($at, 0, 10), achDate(substr((string) ($o['accepting_timestamp'] ?? ''), 0, 10)) ?? substr($at, 0, 10), (int) ($o['id_transaction'] ?? 0), $state, $lines];
    }
    ReadingStore::put('needs-orders|' . $path, $out);
    return $out;
}

/**
 * The day each paid order was paid: position => day. An order is paid when it is taken, or when it is collected. The
 * tickets follow each other in time: with a ticket later than the one of an order taken on a later day, it was not paid
 * the day it was taken.
 */
function needsPaidDays(array $orders): array
{
    $paid = array_filter($orders, static fn (array $o): bool => $o[2] > 0);
    uasort($paid, static fn (array $a, array $b): int => $a[2] <=> $b[2]);
    $latest = ''; $out = [];
    foreach ($paid as $i => [$collected, $taken]) {
        $out[$i] = $taken < $latest ? max($collected, $latest) : $taken;
        $latest = max($latest, $taken);
    }
    return $out;
}

/** What left the shop each day: day => [product => [at the counter, orders collected]]. */
function needsLeft(array $sales, array $orders): array
{
    $paid = []; $collected = [];
    foreach (needsPaidDays($orders) as $i => $day) { foreach ($orders[$i][4] as [$id, $q]) { $paid[$day][$id] = ($paid[$day][$id] ?? 0.0) + $q; } }
    foreach ($orders as [$day, , , $state, $lines]) {
        if ($state !== 'remise') { continue; }
        foreach ($lines as [$id, $q]) { $collected[$day][$id] = ($collected[$day][$id] ?? 0.0) + $q; }
    }
    $out = [];
    foreach ($sales as $day => $products) {
        $out[$day] = [];
        foreach (array_keys($products + ($collected[$day] ?? [])) as $id) {
            $out[$day][$id] = [round(max(0.0, ($products[$id][0] ?? 0.0) - ($paid[$day][$id] ?? 0.0)), 4), round($collected[$day][$id] ?? 0.0, 4)];
        }
    }
    return $out;
}

/** Name and family of each product: from the sales, else from the orders and the waste. */
function needsNames(array $sales, array $orders, array $waste): array
{
    $out = []; $families = [];
    ksort($sales);
    foreach ($sales as $products) { foreach ($products as $id => [, $name, $family, $category]) { $out[$id] = [$name, $family]; $families[$category] = $family; } }
    foreach ($waste as $l) { $out[$l['pid']] ??= [$l['nom'] !== '' ? $l['nom'] : 'Produit ' . $l['pid'], $families[$l['cat']] ?? NEEDS_WITHOUT_FAMILY]; }
    foreach ($orders as $o) { foreach ($o[4] as [$id, , $name]) { $out[$id] ??= [$name, NEEDS_WITHOUT_FAMILY]; } }
    return $out;
}

/** The days of a list by weekday, 1 (Monday) to 7, without the closed days. */
function needsOpenDays(array $left): array
{
    $out = array_fill(1, 7, []);
    foreach ($left as $day => $products) { if ($products !== []) { $out[(int) date('N', strtotime($day))][] = $day; } }
    return $out;
}

/** What was sold: the lines, by product, with the average of each weekday (null: the shop was never open that day). */
function needsSold(array $left, array $waste): array
{
    $open = needsOpenDays($left); $lines = [];
    $new = static fn (): array => ['vendu' => 0.0, 'cmd' => 0.0, 'jete' => 0.0, 'jours' => array_map(static fn (array $d): ?float => $d === [] ? null : 0.0, array_values($open))];
    foreach ($left as $day => $products) {
        $w = (int) date('N', strtotime($day)) - 1;
        foreach ($products as $id => [$counter, $collected]) {
            $lines[$id] ??= $new();
            $lines[$id]['vendu'] += $counter + $collected; $lines[$id]['cmd'] += $collected; $lines[$id]['jours'][$w] += $counter + $collected;
        }
    }
    foreach ($waste as $l) { $lines[$l['pid']] ??= $new(); $lines[$l['pid']]['jete'] += $l['pieces']; }
    foreach ($lines as &$l) {
        foreach ($l['jours'] as $w => $q) { if ($q !== null) { $l['jours'][$w] = $q / count($open[$w + 1]); } }
    }
    unset($l);
    return array_filter($lines, static fn (array $l): bool => $l['vendu'] > 0 || $l['jete'] > 0);
}

/** What to plan: each day, the usual sale at the counter rounded to the piece, plus the orders to collect that day. */
function needsAhead(array $left, array $orders, array $days): array
{
    $open = needsOpenDays($left); $sum = []; $ordered = []; $lines = [];
    foreach ($left as $day => $products) { foreach ($products as $id => [$counter]) { $w = (int) date('N', strtotime($day)); $sum[$id][$w] = ($sum[$id][$w] ?? 0.0) + $counter; } }
    foreach ($orders as [$day, , , $state, $products]) {
        if (in_array($state, ['attente', 'nonretiree'], true)) { continue; }
        foreach ($products as [$id, $q]) { $ordered[$id][$day] = ($ordered[$id][$day] ?? 0.0) + $q; }
    }
    foreach (array_keys($sum + $ordered) as $id) {
        $l = ['comptoir' => 0.0, 'cmd' => 0.0, 'total' => 0.0, 'jours' => []];
        foreach ($days as $day) {
            $w = (int) date('N', strtotime($day));
            $usual = $open[$w] === [] ? 0.0 : round(($sum[$id][$w] ?? 0.0) / count($open[$w])); $c = round($ordered[$id][$day] ?? 0.0, 2);
            $l['jours'][] = [$usual + $c, $c];
            $l['comptoir'] += $usual; $l['cmd'] += $c; $l['total'] += $usual + $c;
        }
        $lines[$id] = $l;
    }
    return $lines;
}

/** The table asked; `encours` while days are still to read; null when TF Buddy does not give the orders or the waste. */
function needsTable(int $shop, array $asked): ?array
{
    $until = microtime(true) + NEEDS_SECONDS;
    $ahead = $asked['vue'] === 'prevoir'; $ref = $asked['ref']; $days = daysBetween(...$ref);
    $orders = needsOrders($shop, $ref[0], max($asked['au'], dayPlus($ref[1], NEEDS_COLLECTED_WITHIN)));
    $waste = $ahead ? [] : wasteLines($shop, ['w' => $ref])['w'] ?? null;
    if ($orders === null || $waste === null) { return null; }
    $sales = needsSales($shop, $days, $until);
    if (count($sales) < count($days)) { return ['ok' => true, 'encours' => true, 'lus' => count($sales), 'jours' => count($days)]; }

    $left = needsLeft($sales, $orders); $names = needsNames($sales, $orders, $waste); $asDays = daysBetween($asked['du'], $asked['au']);
    $lines = $ahead ? needsAhead($left, $orders, $asDays) : needsSold($left, $waste);
    // The products sold less than once a day are not to plan; they are counted, not hidden.
    $few = $ahead ? count(array_filter($lines, static fn (array $l): bool => $l['total'] <= 0)) : 0;
    if ($ahead) { $lines = array_filter($lines, static fn (array $l): bool => $l['total'] > 0); }
    $key = $ahead ? 'total' : 'vendu'; $sums = $ahead ? ['comptoir', 'cmd', 'total'] : ['vendu', 'cmd', 'jete'];
    $groups = [];
    foreach ($lines as $id => $l) { $groups[$names[$id][1]][] = ['id' => $id, 'nom' => $names[$id][0]] + $l; }
    $weight = array_map(static fn (array $g): float => array_sum(array_column($g, $key)), $groups);
    uksort($groups, static fn ($a, $b): int => [$a === NEEDS_WITHOUT_FAMILY, $weight[$b], $a] <=> [$b === NEEDS_WITHOUT_FAMILY, $weight[$a], $b]);
    $families = array_map('strval', array_keys($groups));
    if ($asked['fam'] !== '') { $groups = array_intersect_key($groups, [$asked['fam'] => 1]); }

    $all = array_merge([], ...array_values($groups)); $total = [];
    foreach ($sums as $k) { $total[$k] = (float) array_sum(array_column($all, $k)); }
    $total['jours'] = array_map(static function (int $i) use ($all, $ahead): float|array|null {
        $of = array_column(array_column($all, 'jours'), $i);
        if ($ahead) { return [array_sum(array_column($of, 0)), array_sum(array_column($of, 1))]; }
        return $of === [] || $of[0] === null ? null : array_sum($of);
    }, array_keys($ahead ? $asDays : range(1, 7)));
    $round = static function (array $l) use ($ahead): array {
        foreach ($l as $k => $v) { if (is_float($v)) { $l[$k] = round($v, 2); } }
        $l['jours'] = array_map(static fn ($v) => is_array($v) ? array_map(static fn ($x) => round((float) $x, 2), $v) : ($v === null ? null : round((float) $v, 2)), $l['jours']);
        return $ahead ? $l : $l + ['pct' => $l['vendu'] + $l['jete'] > 0 ? round(100 * $l['jete'] / ($l['vendu'] + $l['jete']), 1) : null];
    };
    $collected = array_filter($orders, static fn (array $o): bool => $o[0] >= $asked['du'] && $o[0] <= $asked['au'] && ($ahead ? !in_array($o[3], ['attente', 'nonretiree'], true) : $o[3] === 'remise'));
    $lines = [];
    foreach ($groups as $name => $g) {
        usort($g, static fn (array $a, array $b): int => $b[$key] <=> $a[$key] ?: strcmp($a['nom'], $b['nom']));
        $lines[] = ['nom' => (string) $name, 'lignes' => array_map($round, $g)];
    }
    return ['ok' => true, 'encours' => false, 'vue' => $asked['vue'], 'du' => $asked['du'], 'au' => $asked['au'], 'fam' => $asked['fam'], 'texte' => comparisonSpan($asked['du'], $asked['au'], true),
        'familles' => $families, 'groupes' => $lines, 'total' => $round($total), 'commandes' => count($collected), 'peu' => $asked['fam'] === '' ? $few : 0, 'n' => count($asDays),
        'jours' => $ahead ? array_map(static fn (string $d): array => [$d, mb_convert_case(substr(weekdayName($d), 0, 3), MB_CASE_TITLE) . ' ' . (int) substr($d, 8), ucfirst(weekdayName($d)) . ' ' . comparisonDay($d), mb_convert_case(substr(weekdayName($d), 0, 3), MB_CASE_TITLE) . '. ' . comparisonDay($d)], $asDays) : null];
}

/** GET /dashboard/production/besoins?vue=vendu|prevoir&du=&au=&fam= */
function ep_production_besoins(int $shop): array
{
    $asked = needsAsked($_GET);
    if (isset($asked['erreur'])) { http_response_code(400); return ['error' => $asked['erreur']]; }
    return needsTable($shop, $asked) ?? notRead($asked['vue'] === 'prevoir' ? 'les commandes' : 'les commandes ou les produits jetés de la période');
}

/* Files: the table of the screen */

/** [titles, formats, widths, lines, total]: the same columns in the CSV and in the workbook. `$part`: 0 all, 1 the orders only. */
function needsColumns(array $T, int $part = 0): array
{
    $ahead = $T['vue'] === 'prevoir';
    $days = $ahead ? array_map(static fn (array $d): string => $d[2], $T['jours']) : array_map(static fn (string $d): string => 'Moyenne ' . $d, ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche']);
    $titles = $ahead ? [...$days, ...($part === 1 ? ['Commandé'] : ['Comptoir', 'Commandé', 'Total'])] : ['Vendu', 'Dont commandes', 'Jeté', 'Jeté %', ...$days];
    $of = static function (array $l) use ($ahead, $part): array {
        if (!$ahead) { return [$l['vendu'], $l['cmd'], $l['jete'], $l['pct'], ...array_map(static fn (?float $v): ?float => $v === null ? null : round($v, 1), $l['jours'])]; }
        $d = array_column($l['jours'], $part);
        return $part === 1 ? [...$d, $l['cmd']] : [...$d, $l['comptoir'], $l['cmd'], $l['total']];
    };
    $lines = [];
    foreach ($T['groupes'] as $g) { foreach ($g['lignes'] as $l) { if ($part === 0 || $l['cmd'] > 0) { $lines[] = [$g['nom'], $l['nom'], ...$of($l)]; } } }
    return [['Famille', 'Produit', ...$titles], array_fill(0, count($titles) + 2, 'txt'), [20, 38, ...array_fill(0, count($titles), 13)], $lines, ['Total', null, ...$of($T['total'])]];
}

function needsNote(array $T): string
{
    return $T['texte'] . ($T['fam'] !== '' ? ' · ' . $T['fam'] : '') . ($T['vue'] === 'prevoir' ? ' · vente moyenne au comptoir des quatre dernières semaines, plus les commandes' : ' · une commande compte le jour de son retrait')
        . ' · en produits entiers';
}

function needsSheets(array $T, string $shopName): array
{
    $sheet = static function (string $name, array $c) use ($T, $shopName): array {
        [$titles, $formats, $widths, $lines, $total] = $c;
        return ['nom' => $name, 'titre' => $name . ' · ' . $shopName, 'note' => needsNote($T), 'entetes' => $titles, 'formats' => $formats, 'largeurs' => $widths, 'lignes' => $lines, 'total' => $total];
    };
    return $T['vue'] === 'prevoir' ? [$sheet('À prévoir', needsColumns($T)), $sheet('Dont commandes', needsColumns($T, 1))] : [$sheet('Vendu', needsColumns($T))];
}

/** The printed document: the table of the screen, one page after the other. */
function needsPage(array $T, array $m): string
{
    $ahead = $T['vue'] === 'prevoir'; $t = $T['total'];
    $q = static fn (?float $v): string => dmQ($v === null ? null : round($v, $ahead ? 2 : 1));
    if ($ahead) {
        $columns = [...array_map(static fn (array $d): array => [$d[1], 'num'], $T['jours']), ['Comptoir', 'num'], ['Commandé', 'num'], ['Total', 'num']];
        $cells = static fn (array $l): array => [...array_map(static fn (array $d): array => ['t' => $q($d[0]), 's' => $d[1] > 0 ? 'cdé ' . $q($d[1]) : ''], $l['jours']), $q($l['comptoir']), $q($l['cmd']), ['t' => $q($l['total']), 'b' => true]];
        $tiles = [['À prévoir', $q($t['total']) . ' pièces'], ['Comptoir', $q($t['comptoir']) . ' pièces'], ['Commandé', $q($t['cmd']) . ' pièces']];
    } else {
        $columns = [['Vendu', 'num'], ['Dont cdes', 'num'], ['Jeté', 'num'], ['%', 'num'], ...array_map(static fn (string $d): array => [$d, 'num'], ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'])];
        $cells = static fn (array $l): array => [$q($l['vendu']), $q($l['cmd']), $q($l['jete']), dmPct($l['pct']), ...array_map($q, $l['jours'])];
        $tiles = [['Vendu', $q($t['vendu']) . ' pièces'], ['Dont commandes', $q($t['cmd']) . ' pièces'], ['Jeté', $q($t['jete']) . ' pièces'], ['Part jetée', dmPct($t['pct'])]];
    }
    $lines = [];
    foreach ($T['groupes'] as $g) { $lines[] = ['groupe' => $g['nom']]; foreach ($g['lignes'] as $l) { $lines[] = [$l['nom'], ...$cells($l)]; } }
    if ($lines !== []) { $lines[] = ['total' => ['Total', ...$cells($t)]]; }
    $type = $ahead ? 'À prévoir' : 'Ventes et commandes';
    return dmDoc(['type' => $type, 'refs' => dmCourt($m) . ' · ' . $T['texte'], 'paysage' => true,
        'corps' => dmTuiles($tiles) . dmTable([['Produit', ''], ...$columns], $lines, $ahead ? 'Rien à prévoir sur ces jours.' : 'Aucune vente sur la période.')
            . dmNote(needsNote($T) . '. ' . ($ahead ? '' : 'De lundi à dimanche : la moyenne de chaque jour. ') . 'Lu dans TF Buddy le ' . date('d/m/Y à H:i') . '.'),
        'pied' => dmPied($m, $type . ' · ' . $T['texte'], 'fr'), 'titre' => $type . ' ' . dmCourt($m) . ' ' . $T['du'] . ' ' . $T['au']]);
}

/** GET /dashboard/production/besoins/document?format=pdf|csv|xlsx: sends the file and ends the request, or answers with the error to show. */
function needsDocument(int $shop): array
{
    $format = $_GET['format'] ?? '';
    if (!in_array($format, ['pdf', 'csv', 'xlsx'], true)) { return fileError(400, 'document inconnu'); }
    $asked = needsAsked($_GET);
    if (isset($asked['erreur'])) { return fileError(400, $asked['erreur']); }
    $T = needsTable($shop, $asked);
    if ($T === null || $T['encours']) { return fileError(502, 'TF Buddy n’a pas rendu toutes les ventes de la période : le fichier serait incomplet. Réessayez dans un instant.'); }
    $m = dmMagasin($shop);
    $name = dmFichier($asked['vue'] === 'prevoir' ? 'A-prevoir' : 'Ventes-et-commandes', dmCourt($m), $asked['du'], $asked['au'], $asked['fam']);
    if ($format === 'csv') { [$titles, , , $lines, $total] = needsColumns($T); dmCsv($name, $titles, [...$lines, $total]); }
    if ($format === 'xlsx') {
        try { $bytes = xlsxClasseur(needsSheets($T, dmCourt($m))); } catch (Throwable $e) { return fileError(503, 'Le classeur ne s’écrit pas sur le serveur (' . $e->getMessage() . ').'); }
        sendFile($bytes, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $name . '.xlsx');
    }
    dmSortie(needsPage($T, $m), $name, '', 'fr', true);
}
