<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The sales of the shop as TF Buddy gives them, day by day or for a period, for the screens « Les chiffres ».
 *
 * A past day that no longer moves is read once and kept (ReadingStore); today is read again after a minute.
 */

/** The days TF Buddy may still correct are read again; older ones are kept. */
const DAY_SETTLED_AFTER = 3;

/** VAT part of a recipe cost, which TF Buddy gives with VAT for the waste. */
const WASTE_COST_VAT = 1.06;

function dayPlus(string $day, int $n): string { return date('Y-m-d', strtotime($day . ' 12:00:00 ' . sprintf('%+d', $n) . ' days')); }

/** @return list<string> every day from the first to the last, both included */
function daysBetween(string $from, string $to): array
{
    $out = [];
    for ($d = $from; $d <= $to; $d = dayPlus($d, 1)) { $out[] = $d; }
    return $out;
}

/** The day asked by the page, today at the latest. */
function askedDay(string $key = 'date'): string
{
    $today = date('Y-m-d');
    $day = achDate($_GET[$key] ?? '') ?? $today;
    return min($day, $today);
}

/** The answer of a page when TF Buddy gave nothing to show: never a zero that nobody sold. */
function notRead(string $what): array
{
    http_response_code(502);
    return ['error' => 'TF Buddy ne rend pas ' . $what . '. Relisez dans un instant ; si cela continue, votre compte n’y a pas accès.'];
}

/** How long a reading that ends on this day may be used again, in seconds. */
function readingAge(string $lastDay): int
{
    $today = date('Y-m-d');
    if ($lastDay >= $today) { return 60; }
    return $lastDay < dayPlus($today, -DAY_SETTLED_AFTER) ? 35 * 86400 : 900;
}

/**
 * Several readings at once, each kept for as long as its last day allows.
 *
 * @param array<string, array{0: string, 1: string}> $asked  name => [address, last day of the reading]
 * @param callable(mixed, string): mixed $value  what is kept of the answer; null is not kept
 * @return array<string, mixed> the readings TF Buddy answered
 */
function keptReadings(string $kind, array $asked, callable $value, int $timeout = 40): array
{
    $out = []; $missing = [];
    foreach ($asked as $name => [$path, $last]) {
        $kept = ReadingStore::get($kind . '|' . $path, readingAge($last));
        if ($kept !== null) { $out[$name] = $kept; } else { $missing[$name] = $path; }
    }
    if (!$missing) return $out;
    $heavy = in_array($kind, ['products', 'categories', 'months'], true);
    $read = static function () use ($kind, $value, $asked, $missing, $timeout, $heavy): array {
        $found = [];
        if ($heavy) {
            foreach ($missing as $name => $path) {
                $cached = ReadingStore::get($kind . '|' . $path, readingAge($asked[$name][1]));
                if ($cached !== null) {
                    $found[$name] = $cached;
                    unset($missing[$name]);
                }
            }
        }
        if (!$missing) return $found;
        foreach (tfaParallele($missing, $timeout) as $name => $answer) {
            if (!is_array($answer)) continue;
            $v = $value($answer, (string) $name);
            if ($v === null) continue;
            $found[$name] = $v;
            ReadingStore::put($kind . '|' . $missing[$name], $v);
        }
        return $found;
    };
    return $out + ($heavy ? ReadingStore::sharedRead($kind . '|' . implode('|', $missing), $read) : $read());
}

/**
 * One value per day; a day to come is left out.
 *
 * @param list<string> $days
 * @param callable(string): string $path  the address for a day
 * @param callable(array, string): mixed $value  what is kept of the answer; null is not kept
 * @return array<string, mixed>
 */
function dailyValues(string $name, int $shop, array $days, callable $path, callable $value): array
{
    $asked = []; $today = date('Y-m-d');
    foreach ($days as $day) { if ($day <= $today) { $asked[$day] = [$path($day), $day]; } }
    return keptReadings($name, $asked, $value);
}

/**
 * Request at most one date range per calendar month. Cache each day separately so that
 * refreshing today does not force the rest of the month to be read again.
 */
function dashboardReadings(int $shop, array $days, string $mode, callable $project): array
{
    $out = $months = [];
    $prefix = 'dashboard|' . $shop . '|' . $mode . '|';
    $today = date('Y-m-d');
    foreach (array_unique($days) as $day) {
        if ($day > $today) continue;
        $cached = ReadingStore::get($prefix . $day, readingAge($day));
        if ($cached !== null) { $out[$day] = $cached; continue; }
        $months[substr($day, 0, 7)][] = $day;
    }
    foreach ($months as $month => $dates) {
        $out += ReadingStore::sharedRead($prefix . $month, static function () use ($shop, $mode, $prefix, $dates, $project): array {
            $found = $missing = [];
            foreach ($dates as $day) {
                $cached = ReadingStore::get($prefix . $day, readingAge($day));
                if ($cached !== null) { $found[$day] = $cached; } else { $missing[] = $day; }
            }
            if (!$missing) return $found;
            $path = '/shops/' . $shop . '/statistics/daily-summary?' . http_build_query([
                'date' => min($missing), 'through' => max($missing), 'dashboard' => $mode,
            ]);
            $answer = ShopDashboard::api()->getMany(['range' => $path], 40, 1)['range'] ?? null;
            if (empty($answer['success']) || !is_array($answer['data']['days'] ?? null)) return $found;
            foreach ($missing as $day) {
                $raw = $answer['data']['days'][$day] ?? null;
                if (!is_array($raw)) continue;
                $value = $project($raw);
                if ($value === null) continue;
                $found[$day] = $value;
                ReadingStore::put($prefix . $day, $value);
            }
            return $found;
        });
    }
    $ordered = [];
    foreach ($days as $day) {
        if (isset($out[$day])) $ordered[$day] = $out[$day];
    }
    return $ordered;
}

/**
 * The day as the till report closes it: takings (« Z », VAT included), VAT part, costs.
 *
 * TF Buddy writes the VAT as « takings × rate » instead of « takings × rate ÷ (1 + rate) »: the part is brought back to
 * the right one, as in Rapports › Efficacité. The material cost is null when a recipe has no known cost.
 */
function dayReports(int $shop, array $days): array
{
    return dashboardReadings($shop, $days, 'days',
        static function (array $r): ?array {
            $o = achObjet($r) ?? [];
            if (!isset($o['cost_complete'], $o['sales_after_corrections'], $o['tax'])
                || !array_key_exists('material_cost', $o) || !array_key_exists('employee_cost', $o)
                || !array_key_exists('shop_cost', $o)) return null;
            $z = resZ($o);
            if ($z === null) { return null; }
            $after = rptM($o['sales_after_corrections'] ?? null) ?? $z; $tax = rptM($o['tax'] ?? null);
            $cost = static fn (string $k): ?float => is_numeric($o[$k] ?? null) && (float) $o[$k] > 0 ? round((float) $o[$k], 2) : null;
            return ['z' => $z, 'tva' => $tax !== null && $tax > 0 && $after > 0 ? round($tax / ($after + $tax), 4) : null,
                'lab' => $cost('employee_cost'), 'oh' => $cost('shop_cost'),
                'mat' => ($o['cost_complete'] ?? true) ? $cost('material_cost') : null];
        });
}

/** The takings of each day, VAT included: the « Z » of the till report. A day without sales is left out. */
function dailyTakings(int $shop, array $days): array
{
    return array_filter(dashboardReadings($shop, $days, 'calendar', resZ(...)), static fn (float $v): bool => $v > 0);
}

/** The tickets of each day, sorted: [seconds since midnight, amount, business client?, seller, collected later?]. */
function dayTickets(int $shop, array $days): array
{
    return dailyValues('tickets', $shop, $days, static fn (string $d): string => '/shops/' . $shop . '/transactions?date=' . $d,
        static function (array $r, string $day): array {
            $out = [];
            foreach (analyseListe($r) as $t) {
                if (!is_array($t) || !preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/', (string) ($t['insert_timestamp'] ?? ''), $m) || $m[1] !== $day) { continue; }
                $amount = $t['total_gross_amount_after_discount'] ?? $t['total_value_after_discount'] ?? 0;
                $out[] = [3600 * (int) $m[2] + 60 * (int) $m[3] + (int) ($m[4] ?? 0), round((float) $amount, 2), empty($t['is_client_b2b']) ? 0 : 1,
                    (int) ($t['id_employee'] ?? 0), (int) ($t['id'] ?? 0)];
            }
            sort($out);
            return $out;
        });
}

/** The time of each sale of a day: what the opening hours and the quiet moments are read from. */
function tmJours(int $shop, array $days, int $budget = 0): array
{
    return array_replace(array_fill_keys($days, null), array_map(static fn (array $t): array => ['t' => array_column($t, 0),
        'pro' => array_sum(array_column($t, 2))], dayTickets($shop, $days)));
}

/** The day hour by hour: tickets, takings, material, staff cost, people at work. An hour without sales is left out. */
function dayHours(int $shop, array $days, bool $salesOnly = false): array
{
    return dashboardReadings($shop, $days, $salesOnly ? 'turnover-hours' : 'hours',
        static function (array $r) use ($salesOnly): ?array {
            if (!array_is_list($r)) return null;
            foreach ($r as $hour) {
                if (!isset($hour['hour_from'], $hour['transactions_qty']) || !array_key_exists('income', $hour)
                    || (!$salesOnly && !array_key_exists('material_cost', $hour))) return null;
            }
            $out = [];
            foreach (analyseListe($r) as $x) {
                if (!is_array($x) || !preg_match('/^(\d{1,2})/', (string) ($x['hour_from'] ?? $x['hour'] ?? ''), $m) || (int) $m[1] > 23) { continue; }
                $l = svLigneHeure(['hour_from' => sprintf('%02d', (int) $m[1])] + $x);
                if ($l !== null && ($l['ca'] > 0 || $l['tickets'] > 0)) { $out[] = $l; }
            }
            usort($out, static fn ($a, $b) => $a['h'] <=> $b['h']);
            return $out;
        });
}

/**
 * The sales by product of several periods: name => [product => [name, category, quantity, takings, incomplete cost?, VAT %,
 * takings without VAT of the known costs, material cost]].
 *
 * @param array<string, array{0: string, 1: string}> $periods
 */
function productSales(int $shop, array $periods, bool $quantitiesOnly = false): array
{
    $asked = [];
    foreach ($periods as $k => [$from, $to]) {
        $asked[$k] = ['/shops/' . $shop . '/statistics/sales/product-category-groups?' . http_build_query(['date_from' => $from, 'date_to' => $to,
            'projection' => $quantitiesOnly ? 'quantities' : null]), $to];
    }
    return keptReadings('products', $asked, static function (array $r): array {
        $out = apCondense($r); $known = [];
        foreach (analyseListe($r) as $l) {
            $id = (int) ($l['product_id'] ?? 0);
            if (!isset($out[$id])) { continue; }
            $out[$id][6] ??= trim((string) ($l['group_name'] ?? ''));
            if (!empty($l['cost_unknown']) || !is_numeric($l['total_cost'] ?? null) || (float) $l['total_cost'] <= 0) { continue; }
            $known[$id] = ($known[$id] ?? 0.0) + (float) $l['total_cost'];
        }
        foreach ($known as $id => $cost) { if (($out[$id][4] ?? 0) !== 1) { $out[$id][7] = round($cost, 2); } }
        return $out;
    }, 60);
}

/** Takings without VAT of one product line: its own rate, the catalogue's, else 6 %. */
function lineNet(array $x, ?float $rate): float { return (float) $x[3] / (1 + ($rate ?? $x[5] ?? 6.0) / 100); }

/** The sales by product of the periods of the analysis, by « shop:first day » as its rules expect them. */
function apTranches2(array $couples, bool $withStatus = false): array
{
    $periods = [];
    foreach ($couples as [$shop, $from, $to]) { $periods[$shop . ':' . $from] = [$from, $to]; }
    return array_replace(array_fill_keys(array_keys($periods), null), productSales(ShopDashboard::shop(), $periods));
}

/** The family of each category, as the sales carry it. Filled by the readings of the request. */
function svGroupes(): array
{
    static $out = null;
    if ($out !== null) { return $out; }
    $out = [];
    $today = date('Y-m-d');
    foreach (productSales(ShopDashboard::shop(), ['q' => [dayPlus($today, -90), dayPlus($today, -1)]], true)['q'] ?? [] as $x) {
        if (($x[6] ?? '') !== '' && $x[1] !== '') { $out[$x[1]] = $x[6]; }
    }
    return $out;
}

/** The sales carry the category of each product: no other catalogue is needed. */
function svCategories(): array { return []; }

/** What was thrown away in several periods: name => lines (product, pieces, cost, sales value, reason). */
function wasteLines(int $shop, array $periods): array
{
    $asked = [];
    foreach ($periods as $k => [$from, $to]) { $asked[$k] = [invChemin($shop, $from, $to), $to]; }
    return keptReadings('waste', $asked, static fn (array $r): ?array => invLignesDe(achObjet($r)));
}

/** The waste of a period: pieces, net cost, products and reasons; null when TF Buddy does not answer. */
function wasteSummary(?array $lines): ?array
{
    if ($lines === null) { return null; }
    $products = []; $reasons = []; $pieces = 0.0; $cost = 0.0; $lost = 0.0; $without = 0;
    foreach ($lines as $l) {
        $c = round($l['coutBrut'] / WASTE_COST_VAT, 2);
        if ($c <= 0) { $without++; }
        $m = $l['motif'];
        $reasons[$m] ??= ['motif' => $m, 'lib' => invMotif($m), 'pieces' => 0.0, 'cout' => 0.0];
        $reasons[$m]['pieces'] += $l['pieces']; $reasons[$m]['cout'] += $c;
        $products[] = ['pid' => $l['pid'], 'nom' => $l['nom'], 'categorie' => $l['cat'], 'pieces' => round($l['pieces'], 1), 'cout' => $c, 'coutSource' => 'TF Buddy',
            'coutBrut' => $l['coutBrut'], 'caPerdu' => $l['caPerdu'], 'caPerduSource' => 'TF Buddy', 'motif' => $m, 'motifLib' => invMotif($m), 'motifPieces' => round($l['motifN'], 1)];
        $pieces += $l['pieces']; $cost += $c; $lost += $l['caPerdu'];
    }
    usort($products, static fn ($a, $b) => $b['cout'] <=> $a['cout'] ?: $b['pieces'] <=> $a['pieces']);
    $reasons = array_map(static fn ($x) => ['pieces' => round($x['pieces'], 1), 'cout' => round($x['cout'], 2)] + $x, array_values($reasons));
    usort($reasons, static fn ($a, $b) => $b['cout'] <=> $a['cout']);
    return ['declare' => $products !== [], 'pieces' => round($pieces, 1), 'cout' => round($cost, 2), 'caPerdu' => round($lost, 2), 'produits' => $products,
        'parMotif' => $reasons, 'references' => count($products), 'sansCout' => $without, 'coutSource' => $products === [] ? null : 'TF Buddy'];
}

/** The months of the shop: « YYYY-MM » => the figures of Rapports › Efficacité (rptMoisVentes); null when TF Buddy does not answer. */
function monthReports(int $shop, string $from, string $to): ?array
{
    $to = min($to, date('Y-m'));
    $path = '/shops/' . $shop . '/statistics/monthly-summary?' . http_build_query(['date_from' => $from, 'date_to' => $to]);
    return keptReadings('months', ['m' => [$path, date('Y-m-t', strtotime($to . '-01'))]], static fn (array $r): ?array => monthsOfAnswer($r))['m'] ?? null;
}

/** What monthReports keeps of an answer; null without any month. */
function monthsOfAnswer(array $r): ?array
{
    $out = [];
    foreach (achListe($r) as $x) { if (is_array($x) && ($m = rptMoisVentes($x)) !== null) { $out[$m['mois']] = $m; } }
    return $out === [] ? null : $out;
}

/** The sales of several periods: name => takings, tickets, products; a period TF Buddy does not give is left out. */
function periodSales(int $shop, array $periods): array
{
    $asked = [];
    foreach ($periods as $k => [$from, $to]) {
        $asked[$k] = ['/shops/' . $shop . '/statistics/sales/kpis?' . http_build_query(['date_from' => $from, 'date_to' => $to]), $to];
    }
    return keptReadings('period', $asked, static fn (array $r): ?array => salesKpis($r));
}

/** The sales of one period as TF Buddy answers them; null when the answer carries no takings or no tickets. */
function salesKpis(array $r): ?array
{
    $o = achObjet($r) ?? [];
    $n = static function (array $keys) use ($o): ?float { foreach ($keys as $k) { if (is_numeric($o[$k] ?? null)) { return (float) $o[$k]; } } return null; };
    $ca = $n(['ca', 'total_sales', 'sales', 'turnover']); $tk = $n(['tickets', 'ticket_count', 'transactions_count', 'transactions']);
    if ($ca === null || $tk === null) { return null; }
    $q = $n(['products', 'product_count', 'products_count']) ?? (($p = $n(['products_per_ticket', 'products_per_client', 'avg_products_per_transaction'])) !== null ? $p * $tk : null);
    $b = $n(['b2b_total_sales']); $bn = $n(['b2b_transactions_count']);
    return ['ca' => round($ca, 2), 'tickets' => (int) $tk, 'articles' => $q === null ? null : round($q, 1), 'pro' => $b === null || $bn === null ? null : round($b, 2), 'proN' => (int) $bn];
}

/** The monthly revenue target set in TF Buddy, or null. */
function monthTargets(int $shop, array $months): array
{
    $asked = [];
    foreach (array_unique($months) as $m) {
        $asked[$m] = ['/panel/shops/' . $shop . '/targets/evaluation?' . http_build_query(['year' => (int) substr($m, 0, 4), 'month' => (int) substr($m, 5, 2)]), date('Y-m-d')];
    }
    return array_filter(array_map(static fn ($v): float => (float) $v, keptReadings('target', $asked, static function (array $r): float {
        foreach (achListe($r) as $x) {
            $m = is_array($x) ? rptMesure($x) : null;
            if ($m !== null && $m['cle'] === 'revenue') { return (float) ($m['seuils'][0] ?? 0); }
        }
        return 0.0;
    })), static fn (float $v): bool => $v > 0);
}
