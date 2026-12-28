<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use Throwable;

/*
 * Rapports › Période: the sales of a period against the same period a year earlier, on the screen and in files.
 *
 * The takings are the « Z » of the till report, before corrections, as in Rapports › Mois; the tickets come from
 * statistics/sales/kpis, whose own takings are not those of the till report (Sombreffe, November 2026: 70 821,62 € for 69 774,45 €).
 *
 * A line TF Buddy did not answer is said « pas lue »: it is never shown as a zero, and no file leaves without it.
 */

/** Day by day, two readings a day: the same limit as Ventes et marge. */
const COMPARISON_DAYS_MAX = 62;

/** How long one answer may keep reading, in seconds. What is read is kept: « Relire » goes on from there. */
const COMPARISON_SECONDS = 30;

const COMPARISON_MODES = ['dates' => 'mêmes dates', 'jours' => 'mêmes semaines', 'sans' => ''];

const COMPARISON_MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

const COMPARISON_MONTH_NAMES = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

/** The question of the page: [period, mode, detail] or the reason of the refusal. The day in progress is left out. */
function comparisonAsked(array $q): array
{
    [$from, $to, $error] = rptPeriode($q['du'] ?? '', $q['au'] ?? '');
    if ($error !== null) { return ['erreur' => $error]; }
    $today = rptAujourdhui();
    if ($from === $today) { return ['erreur' => 'la journée est en cours : choisissez une période qui commence avant aujourd’hui']; }
    $mode = is_string($q['cmp'] ?? null) && isset(COMPARISON_MODES[$q['cmp']]) ? $q['cmp'] : 'dates';
    $by = in_array($q['par'] ?? null, ['jour', 'semaine', 'mois', 'categorie'], true) ? $q['par'] : 'semaine';
    $end = $to === $today ? dayPlus($today, -1) : $to;
    if ($by === 'jour' && count(daysBetween($from, $end)) > COMPARISON_DAYS_MAX) { return ['erreur' => 'jour par jour : ' . COMPARISON_DAYS_MAX . ' jours au plus']; }
    return ['du' => $from, 'au' => $to, 'fin' => $end, 'cmp' => $mode, 'par' => $by, 'n1' => $mode === 'sans' ? null : yearBefore($from, $end, $mode)];
}

/**
 * The same period a year earlier: the same dates, or the same weeks: Monday against Monday, week 45 against week 45.
 * The year of the last week decides (`$end`, the last day of the whole period): 364 days, or 371 after a year of 53 weeks.
 * Week 53 against a year of 52 falls on the week that follows.
 * A 29 February alone has no counterpart: null. A period that ends with February ends with it a year earlier too.
 */
function yearBefore(string $from, string $to, string $mode, ?string $end = null): ?array
{
    if ($mode === 'jours') {
        $shift = -7 * (int) date('W', strtotime(((int) date('o', strtotime($end ?? $to)) - 1) . '-12-28'));
        return [dayPlus($from, $shift), dayPlus($to, $shift)];
    }
    $year = static fn (string $d): string => sprintf('%04d', (int) substr($d, 0, 4) - 1);
    $first = $year($from) . (substr($from, 5) === '02-29' ? '-03-01' : substr($from, 4));
    $last = substr($to, 5) === '02-29' ? $year($to) . '-02-28' : $year($to) . substr($to, 4);
    if (substr($to, 5) === '02-28' && $from < $to && checkdate(2, 29, (int) $year($to))) { $last = $year($to) . '-02-29'; }
    return $first <= $last ? [$first, $last] : null;
}

/** « S45 »: the number of the week of a day. */
function comparisonWeek(string $d): string { return 'S' . (int) date('W', strtotime($d)); }

function comparisonDay(string $d): string { return (int) substr($d, 8) . ' ' . COMPARISON_MONTHS[(int) substr($d, 5, 2) - 1]; }

/** « 2 – 8 nov. », « 28 déc. – 3 janv. », with the year when asked: « 1 – 30 nov. 2026 ». */
function comparisonSpan(string $from, string $to, bool $year = false): string
{
    $end = comparisonDay($to) . ($year ? ' ' . substr($to, 0, 4) : '');
    if ($from === $to) { return $end; }
    if (substr($from, 0, 7) === substr($to, 0, 7)) { return (int) substr($from, 8) . ' – ' . $end; }
    return comparisonDay($from) . ($year && substr($from, 0, 4) !== substr($to, 0, 4) ? ' ' . substr($from, 0, 4) : '') . ' – ' . $end;
}

/** The lines of the table: [label, precision, first day, last day], the weeks from Monday to Sunday. */
function comparisonLines(string $from, string $to, string $by): array
{
    $groups = [];
    foreach (daysBetween($from, $to) as $d) {
        $key = $by === 'jour' ? $d : ($by === 'mois' ? substr($d, 0, 7) : dayPlus($d, 1 - (int) date('N', strtotime($d))));
        $groups[$key] ??= [$d, $d];
        $groups[$key][1] = $d;
    }
    $out = [];
    foreach ($groups as [$a, $b]) {
        if ($by === 'jour') { $out[] = [substr(weekdayName($a), 0, 3) . '. ' . comparisonDay($a), '', $a, $b]; continue; }
        if ($by === 'semaine') { $out[] = [comparisonSpan($a, $b), '', $a, $b]; continue; }
        $whole = substr($a, 8) === '01' && $b === date('Y-m-t', strtotime($a));
        $out[] = [COMPARISON_MONTH_NAMES[(int) substr($a, 5, 2) - 1] . ' ' . substr($a, 0, 4), $whole ? '' : comparisonSpan($a, $b), $a, $b];
    }
    return $out;
}

/**
 * The tickets of several periods: « first_last » => their number, null without any sale. A period TF Buddy did not
 * answer is left out. What is read is kept as it comes, so that a long table is never read twice.
 *
 * @param list<array{0: string, 1: string}> $periods
 */
function comparisonTickets(int $shop, array $periods): array
{
    $out = []; $missing = [];
    foreach ($periods as [$from, $to]) {
        $name = $from . '_' . $to;
        $path = comparisonPath($shop, $from, $to);
        $kept = ReadingStore::get('period|' . $path, readingAge($to));
        if ($kept !== null) { $out[$name] = $kept; } else { $missing[$name] = $path; }
    }
    // A reading that failed is tried once more, unless TF Buddy answers none of them.
    for ($try = 0; $try < 2 && $missing !== []; $try++) {
        $before = count($missing);
        foreach (array_chunk($missing, 24, true) as $some) {
            foreach (tfaParallele($some, 40) as $name => $answer) {
                $sales = is_array($answer) ? salesKpis($answer) ?? comparisonNoSale($answer) : null;
                if ($sales === null) { continue; }
                ReadingStore::put('period|' . $some[$name], $sales);
                $out[$name] = $sales; unset($missing[$name]);
            }
        }
        if (count($missing) === $before) { break; }
    }
    return array_map(static fn (array $s): ?int => comparisonIsEmpty($s) ? null : $s['tickets'], $out);
}

function comparisonPath(int $shop, string $from, string $to): string
{
    return '/shops/' . $shop . '/statistics/sales/kpis?' . http_build_query(['date_from' => $from, 'date_to' => $to]);
}

function comparisonIsEmpty(array $sales): bool { return $sales['tickets'] === 0 && abs((float) $sales['ca']) < 0.005; }

/**
 * The takings of several periods: « first_last » => the « Z ». A period that lacks a day or a month is left out.
 *
 * A whole month is read at once, the other days one by one. With `$short`, most of a month is the month less its other
 * days: twelve months against the same weekdays a year earlier take a few readings, not 365.
 *
 * @param list<array{0: string, 1: string}> $periods
 */
function comparisonTakings(int $shop, array $periods, bool $short, float $until): array
{
    $parts = []; $months = []; $days = []; $today = rptAujourdhui();
    foreach ($periods as [$from, $to]) {
        $name = $from . '_' . $to; $parts[$name] = [];
        for ($first = substr($from, 0, 7) . '-01'; $first <= $to; $first = dayPlus($last, 1)) {
            $last = date('Y-m-t', strtotime($first)); $month = substr($first, 0, 7);
            $in = daysBetween(max($from, $first), min($to, $last)); $rest = array_values(array_diff(daysBetween($first, $last), $in));
            $whole = $last < $today && ($rest === [] || ($short && count($rest) < count($in)));
            if ($whole) { $parts[$name][$month] = 1; $months[$month] = true; }
            foreach ($whole ? $rest : $in as $d) { $parts[$name][$d] = $whole ? -1 : 1; $days[$d] = true; }
        }
    }
    $Z = comparisonMonths($shop, array_keys($months), $until) + comparisonDays($shop, array_keys($days), $until);
    $out = [];
    foreach ($parts as $name => $signs) {
        if (array_diff_key($signs, $Z) !== []) { continue; }
        $sum = 0.0;
        foreach ($signs as $k => $sign) { $sum += $sign * $Z[$k]; }
        $out[$name] = round($sum, 2);
    }
    return $out;
}

/**
 * The takings of whole months: « YYYY-MM » => the « Z », 0 for a month without sales. TF Buddy takes 3 to 5 seconds a
 * month: only those of the table are asked, not the ones between the two years.
 */
function comparisonMonths(int $shop, array $months, float $until): array
{
    $asked = []; $out = [];
    foreach ($months as $m) { $asked[$m] = ['/shops/' . $shop . '/statistics/monthly-summary?' . http_build_query(['date_from' => $m, 'date_to' => $m]), date('Y-m-t', strtotime($m . '-01'))]; }
    foreach (array_chunk($asked, 4, true) as $some) {
        if (microtime(true) > $until) { break; }
        $missing = [];
        $read = keptReadings('months', $some, static fn (array $r): ?array => monthsOfAnswer($r), 20);
        foreach ($some as $m => [, $last]) { if (isset($read[$m][$m])) { $out[$m] = (float) $read[$m][$m]['ca']; } else { $missing[$m] = [$m . '-01', $last]; } }
        $out += comparisonWithoutSale($shop, $missing);
    }
    return $out;
}

/** The takings of days: « YYYY-MM-DD » => the « Z », 0 for a closed day. */
function comparisonDays(int $shop, array $days, float $until): array
{
    $out = []; $missing = [];
    foreach ($days as $d) {
        $kept = ReadingStore::get('period|' . comparisonPath($shop, $d, $d), readingAge($d));
        if ($kept !== null && comparisonIsEmpty($kept)) { $out[$d] = 0.0; } else { $missing[$d] = [$d, $d]; }
    }
    foreach (array_chunk($missing, 24, true) as $some) {
        if (microtime(true) > $until) { break; }
        $read = array_map(static fn (array $r): float => (float) $r['z'], dayReports($shop, array_keys($some)));
        $out += $read + comparisonWithoutSale($shop, array_diff_key($some, $read));
    }
    return $out;
}

/** Among periods whose takings were not given, those without any sale: name => 0. The others stay unread. */
function comparisonWithoutSale(int $shop, array $periods): array
{
    if ($periods === []) { return []; }
    $tickets = comparisonTickets($shop, array_values($periods)); $out = [];
    foreach ($periods as $name => [$from, $to]) { if (array_key_exists($from . '_' . $to, $tickets) && $tickets[$from . '_' . $to] === null) { $out[$name] = 0.0; } }
    return $out;
}

/** An answer whose takings are there but empty: a period without any sale. Another shape is not an answer. */
function comparisonNoSale(array $r): ?array
{
    $o = achObjet($r) ?? [];
    foreach (['ca', 'total_sales', 'sales', 'turnover'] as $k) {
        if (array_key_exists($k, $o) && ($o[$k] === null || (float) $o[$k] === 0.0)) { return ['ca' => 0.0, 'tickets' => 0, 'articles' => null, 'pro' => null, 'proN' => 0]; }
    }
    return null;
}

/** The sales by category of several periods, with the rules of Ventes et marge: name => ['tot' => …, 'cats' => [name => …]]. */
function comparisonCategories(int $shop, array $periods): array
{
    $asked = [];
    foreach ($periods as $k => [$from, $to]) {
        $asked[$k] = ['/shops/' . $shop . '/statistics/sales/product-category-groups?' . http_build_query(['date_from' => $from, 'date_to' => $to]), $to];
    }
    return keptReadings('categories', $asked, static function (array $r) use ($shop): ?array {
        $lines = rptMargeLignes($r, rptTauxTva($shop));
        if ($lines === null) { return null; }
        $of = static function (array $products): array { $t = rptMargeTotal($products); return ['ca' => $t['ca'], 'qte' => $t['qte'], 'marge' => $t['pct']]; };
        $by = [];
        foreach ($lines as $p) { $by[$p['cat']][] = $p; }
        return ['tot' => $lines === [] ? null : $of($lines), 'cats' => array_map($of, $by)];
    }, RPT_DELAI_MARGE);
}

/** The gap between two figures: [amount, %], null when one of them is missing (no % from a zero). */
function comparisonGap(int|float|null $now, int|float|null $before): array
{
    if ($now === null || $before === null) { return [null, null]; }
    return [round($now - $before, 2), abs($before) < 0.005 ? null : round(100 * ($now - $before) / abs($before), 1)];
}

/** One line, or the total: the figures of the period, of the year before, and their gaps. */
function comparisonRow(?array $now, ?array $before): array
{
    $gaps = [];
    foreach (array_keys(($now ?? []) + ($before ?? [])) as $k) { $gaps[$k] = comparisonGap($now[$k] ?? null, $before[$k] ?? null); }
    return ['n' => $now, 'p' => $before, 'e' => (object) $gaps];
}

/** The table asked, or null when TF Buddy does not give the period itself. */
function comparisonTable(int $shop, array $asked): ?array
{
    $span = [$asked['du'], $asked['fin']]; $before = $asked['n1'];
    $out = ['ok' => true, 'du' => $asked['du'], 'au' => $asked['au'], 'fin' => $asked['fin'], 'cmp' => $asked['cmp'], 'par' => $asked['par'],
        'texte' => comparisonSpan(...[...$span, true]) . ($before !== null ? ' face à ' . comparisonSpan(...[...$before, true]) : ''),
        'sansAujourdhui' => $asked['fin'] !== $asked['au'], 'nonLues' => 0];
    if ($asked['par'] === 'categorie') {
        $read = comparisonCategories($shop, ['n' => $span] + ($before !== null ? ['p' => $before] : []));
        if (!isset($read['n'])) { return null; }
        $now = $read['n']; $past = $read['p'] ?? ['tot' => null, 'cats' => []];
        $lines = [];
        foreach (array_keys($now['cats'] + $past['cats']) as $name) { $lines[] = ['lib' => (string) $name, 'sous' => ''] + comparisonRow($now['cats'][$name] ?? null, $past['cats'][$name] ?? null); }
        usort($lines, static fn ($a, $b) => ($b['n']['ca'] ?? 0) <=> ($a['n']['ca'] ?? 0) ?: ($b['p']['ca'] ?? 0) <=> ($a['p']['ca'] ?? 0) ?: strcmp($a['lib'], $b['lib']));
        return ['nonLues' => $before !== null && !isset($read['p']) ? 1 : 0, 'total' => comparisonRow($now['tot'], $past['tot']), 'lignes' => $lines] + $out;
    }
    $until = microtime(true) + COMPARISON_SECONDS;
    $key = static fn (array $p): string => $p[0] . '_' . $p[1];
    $tickets = comparisonTickets($shop, array_values(array_filter([$span, $before])));
    if (!array_key_exists($key($span), $tickets)) { return null; }
    $lines = comparisonLines($asked['du'], $asked['fin'], $asked['par']); $periods = [$key($span) => $span] + ($before !== null ? [$key($before) => $before] : []); $past = [];
    foreach ($lines as $i => [, , $a, $b]) {
        $periods[$key([$a, $b])] = [$a, $b];
        $past[$i] = $before === null ? null : yearBefore($a, $b, $asked['cmp'], $asked['fin']);
        if ($past[$i] !== null) { $periods[$key($past[$i])] = $past[$i]; }
    }
    $tickets += comparisonTickets($shop, array_values(array_diff_key($periods, $tickets)));
    $sold = array_filter($tickets, static fn (?int $n): bool => $n !== null);
    $takings = comparisonTakings($shop, array_values(array_intersect_key($periods, $sold)), $asked['par'] === 'mois', $until);
    if ($sold !== [] && $takings === []) { return null; }
    // The figures of a period: null without sales; its takings are null when TF Buddy did not give them.
    $of = static function (?array $p) use ($key, $tickets, $takings): ?array {
        $n = $p === null ? null : $tickets[$key($p)] ?? null;
        if ($n === null) { return null; }
        $ca = $takings[$key($p)] ?? null;
        return ['ca' => $ca, 'tickets' => $n, 'panier' => $ca !== null && $n > 0 ? round($ca / $n, 2) : null];
    };
    $unread = static fn (?array $p): bool => $p !== null && (!array_key_exists($key($p), $tickets) || ($tickets[$key($p)] !== null && !isset($takings[$key($p)])));
    $rows = []; $count = $unread($span) || $unread($before) ? 1 : 0;
    foreach ($lines as $i => [$label, $note, $a, $b]) {
        $missing = $unread([$a, $b]) || $unread($past[$i]);
        $count += $missing ? 1 : 0;
        // Week against week: the number of each week, and its days under it.
        $weeks = $asked['par'] === 'semaine' && $asked['cmp'] === 'jours'; $other = '';
        if ($past[$i] !== null && $asked['par'] === 'jour') { $other = substr(weekdayName($past[$i][0]), 0, 3) . '. ' . comparisonDay($past[$i][0]); }
        if ($weeks) { $note = $label; $label = comparisonWeek($a); $other = comparisonWeek($past[$i][0]) . ' · ' . comparisonSpan(...$past[$i]); }
        $rows[] = ['lib' => $label, 'sous' => $note, 'du' => $a, 'au' => $b, 'nonLu' => $missing, 'n1Jour' => $other]
            + comparisonRow($of([$a, $b]), $of($past[$i]));
    }
    return ['nonLues' => $count, 'total' => comparisonRow($of($span), $of($before)), 'lignes' => $rows] + $out;
}

/** GET /dashboard/rapports/periode?du=&au=&cmp=dates|jours|sans&par=jour|semaine|mois|categorie */
function ep_rapports_periode(int $shop): array
{
    $asked = comparisonAsked($_GET);
    if (isset($asked['erreur'])) { http_response_code(400); return ['error' => $asked['erreur']]; }
    return comparisonTable($shop, $asked) ?? notRead('les ventes de la période');
}

/* Files: the table of the screen */

/** The columns: [title, figure, what of it (n, p, amount, %), format, title in a file]. */
function comparisonColumns(string $by, bool $with): array
{
    $figures = $by === 'categorie' ? [['CA HT', 'ca', 'eur'], ['Quantité', 'qte', 'q'], ['Marge', 'marge', 'pct']]
        : [['CA TTC', 'ca', 'eur'], ['Tickets', 'tickets', 'q'], ['Panier moyen', 'panier', 'eur']];
    $out = [];
    foreach ($figures as [$title, $key, $format]) {
        $out[] = [$title, $key, 'n', $format, $title];
        if (!$with) { continue; }
        $out[] = ['N-1', $key, 'p', $format, $title . ' N-1'];
        if ($key === 'ca') { $out[] = ['Écart', $key, 'e', $format, $title . ' écart']; }
        $out[] = $key === 'marge' ? ['Écart', $key, 'e', 'pt', 'Marge écart (points)'] : ['%', $key, 'e%', 'pct', $title . ' écart %'];
    }
    return $out;
}

/** The figure of a line for one column, or null. */
function comparisonValue(array $row, array $column): int|float|null
{
    [, $key, $what] = $column;
    if ($what === 'n' || $what === 'p') { return $row[$what][$key] ?? null; }
    return (((array) $row['e'])[$key] ?? [null, null])[$what === 'e' ? 0 : 1];
}

function comparisonSigned(int|float $v, string $text): string { return ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . ltrim($text, '-−'); }

/** The first columns of a line in a spreadsheet: real dates, which can be sorted. */
function comparisonHead(string $by, string $mode): array
{
    if ($by === 'semaine' && $mode === 'jours') { return [['Semaine', 'Du', 'Au', 'Semaine N-1'], ['txt', 'date', 'date', 'txt'], [10, 12, 12, 24]]; }
    return match ($by) { 'categorie' => [['Catégorie'], ['txt'], [28]], 'jour' => [['Date', 'Jour'], ['date', 'txt'], [12, 11]], default => [['Du', 'Au'], ['date', 'date'], [12, 12]] };
}

function comparisonHeadOf(array $row, string $by, string $mode): array
{
    if ($by === 'semaine' && $mode === 'jours') { return [$row['lib'], $row['du'], $row['au'], $row['n1Jour']]; }
    return match ($by) { 'categorie' => [$row['lib']], 'jour' => [$row['du'], weekdayName($row['du'])], default => [$row['du'], $row['au']] };
}

/** The sheet of the workbook, for xlsxClasseur(). */
function comparisonSheet(array $T, string $shopName): array
{
    $columns = comparisonColumns($T['par'], $T['cmp'] !== 'sans');
    [$titles, $formats, $widths] = comparisonHead($T['par'], $T['cmp']);
    $figures = static fn (array $row): array => array_map(static function (array $c) use ($row): int|float|null {
        $v = comparisonValue($row, $c);
        return $v !== null && $c[3] === 'pct' ? round($v / 100, 4) : $v;
    }, $columns);
    return ['nom' => 'Ventes', 'titre' => 'Ventes · ' . $shopName, 'note' => comparisonNote($T),
        'entetes' => [...$titles, ...array_column($columns, 4)],
        'formats' => [...$formats, ...array_map(static fn (array $c): string => ['eur' => 'eur', 'q' => $c[1] === 'tickets' ? 'int' : 'txt', 'pct' => 'pct', 'pt' => 'txt'][$c[3]], $columns)],
        'largeurs' => [...$widths, ...array_fill(0, count($columns), 14)],
        'lignes' => array_map(static fn (array $row): array => [...comparisonHeadOf($row, $T['par'], $T['cmp']), ...$figures($row)], $T['lignes']),
        'total' => [...array_pad(['Total'], count($titles), null), ...$figures($T['total'])]];
}

/** The lines of the CSV: [titles, lines]. The % are written as they are read: 5,7 for 5,7 %. */
function comparisonCsv(array $T): array
{
    $columns = comparisonColumns($T['par'], $T['cmp'] !== 'sans');
    [$titles, $formats] = comparisonHead($T['par'], $T['cmp']);
    $head = static fn (array $row): array => array_map(static fn ($v, string $f) => $f === 'date' ? dmDate((string) $v) : $v, comparisonHeadOf($row, $T['par'], $T['cmp']), $formats);
    $figures = static fn (array $row): array => array_map(static fn (array $c) => comparisonValue($row, $c), $columns);
    $lines = array_map(static fn (array $row): array => [...$head($row), ...$figures($row)], $T['lignes']);
    $lines[] = [...array_pad(['Total'], count($titles), null), ...$figures($T['total'])];
    return [[...$titles, ...array_column($columns, 4)], $lines];
}

function comparisonNote(array $T): string
{
    return $T['texte'] . (COMPARISON_MODES[$T['cmp']] !== '' ? ' (' . COMPARISON_MODES[$T['cmp']] . ')' : '') . ($T['sansAujourdhui'] ? ' · sans aujourd’hui' : '')
        . ($T['par'] === 'categorie' ? ' · CA hors TVA, marge sur les produits au coût connu' : '');
}

/** The printed document: the totals, then the table of the screen. `$margin`: the total of the categories, or null. */
function comparisonPage(array $T, ?array $margin, array $m): string
{
    $with = $T['cmp'] !== 'sans'; $columns = comparisonColumns($T['par'], $with);
    $text = static function (array $row, array $c): array {
        $v = comparisonValue($row, $c);
        if ($v === null) { return ['t' => '—', 'c' => 'mut']; }
        $t = match ($c[3]) { 'eur' => dmEur($v), 'q' => dmQ($v), 'pt' => number_format($v, 1, ',', ' ') . "\u{00A0}pt", default => dmPct($v) };
        if ($c[2] === 'n') { return ['t' => $t]; }
        return $c[2] === 'p' ? ['t' => $t, 'c' => 'mut'] : ['t' => comparisonSigned($v, $t), 'c' => $v > 0 ? 'ok' : ($v < 0 ? 'ko' : 'mut')];
    };
    $tile = static function (string $label, array $row, string $key, string $format, string $gap) use ($text, $with): array {
        $before = $text($row, ['', $key, 'p', $format])['t'];
        return [$label, $text($row, ['', $key, 'n', $format])['t'], null, $with ? 'N-1 ' . $before . ($before !== '—' ? ' · ' . $text($row, ['', $key, $gap, $gap === 'e' ? 'pt' : 'pct'])['t'] : '') : ''];
    };
    $total = $T['total'];
    $tiles = $T['par'] === 'categorie' ? [$tile('CA HT', $total, 'ca', 'eur', 'e%'), $tile('Quantité', $total, 'qte', 'q', 'e%')]
        : [$tile('CA TTC', $total, 'ca', 'eur', 'e%'), $tile('Tickets', $total, 'tickets', 'q', 'e%'), $tile('Panier moyen', $total, 'panier', 'eur', 'e%')];
    if ($margin !== null) { $tiles[] = $tile('Marge', $margin, 'marge', 'pct', 'e'); }
    $lines = array_map(static fn (array $row): array => [['t' => $row['lib'], 's' => $row['sous']], ...array_map(static fn (array $c): array => $text($row, $c)
        + ($c[1] === 'ca' && $c[2] === 'p' ? ['s' => $row['n1Jour'] ?? ''] : []), $columns)], $T['lignes']);
    $lines[] = ['total' => ['Total', ...array_map(static fn (array $c): array => $text($total, $c), $columns)]];
    $title = ['jour' => 'Jour', 'semaine' => 'Semaine', 'mois' => 'Mois', 'categorie' => 'Catégorie'][$T['par']];
    return dmDoc(['type' => $with ? 'Ventes et N-1' : 'Ventes', 'refs' => dmCourt($m) . ' · ' . $T['texte'], 'paysage' => true,
        'corps' => dmTuiles($tiles) . dmTable([[$title, ''], ...array_map(static fn (array $c): array => [$c[0] === 'Panier moyen' ? 'Panier' : $c[0], 'num'], $columns)], $T['total']['n'] === null && $T['total']['p'] === null ? [] : $lines, 'Aucune vente sur la période.')
            . dmNote(comparisonNote($T) . '. Ventes de TF Buddy lues le ' . date('d/m/Y à H:i') . '.'),
        'pied' => dmPied($m, 'Ventes · ' . $T['texte'], 'fr'), 'titre' => 'Ventes ' . dmCourt($m) . ' ' . $T['du'] . ' ' . $T['fin']]);
}

/** Sends the PDF page, the CSV or the workbook, and ends the request; or answers with the error to show. */
function comparisonDocument(int $shop, string $format): array
{
    if (!in_array($format, ['pdf', 'csv', 'xlsx'], true)) { return fileError(400, 'document inconnu'); }
    $asked = comparisonAsked($_GET);
    if (isset($asked['erreur'])) { return fileError(400, $asked['erreur']); }
    $T = comparisonTable($shop, $asked);
    if ($T === null || $T['nonLues'] > 0) { return fileError(502, 'TF Buddy n’a pas rendu toutes les ventes de la période : le fichier serait incomplet. Réessayez dans un instant.'); }
    $m = dmMagasin($shop);
    $name = dmFichier('Ventes', dmCourt($m), $asked['du'], $asked['fin'], $asked['cmp'] === 'sans' ? '' : 'N-1', $asked['par']);
    if ($format === 'csv') { dmCsv($name, ...comparisonCsv($T)); }
    if ($format === 'xlsx') {
        try { $bytes = xlsxClasseur([comparisonSheet($T, dmCourt($m))]); } catch (Throwable $e) { return fileError(503, 'Le classeur ne s’écrit pas sur le serveur (' . $e->getMessage() . ').'); }
        sendFile($bytes, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $name . '.xlsx');
    }
    $margin = $asked['par'] === 'categorie' ? $T : comparisonTable($shop, ['par' => 'categorie'] + $asked);
    dmSortie(comparisonPage($T, $margin === null || $margin['nonLues'] > 0 ? null : $margin['total'], $m), $name, '', 'fr', true);
}
