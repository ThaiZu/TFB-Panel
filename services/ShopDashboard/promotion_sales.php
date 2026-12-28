<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Ventes par catégorie › Promotions: what was sold with a discount, by promotion and by product.
 * The recognition is that of the shop dashboard (consultant_BO: marketing/src/promos_ventes.php).
 *
 * TF Buddy does not write on a ticket line which promotion discounted it: a line goes to the promotion that explains
 * its discount to the cent. A shop account reads the scheduled discounts that run now; « X + Y » promotions and bundles
 * are kept for administrators, so their discounts are counted together under « Autres remises ».
 */

/** Days of tickets read in one request at most; the page asks again for the rest. */
const PROMOTION_DAYS_PER_REQUEST = 8;

/**
 * The discounted lines of each day, ticket by ticket: [product, quantity, unit price, discount, total].
 * `$without` becomes true when TF Buddy gives the tickets but not their lines.
 *
 * @return array{0: array<string, list<list<array>>>, 1: int} the days known, and how many are still to be read
 */
function dayDiscounts(int $shop, array $days, ?bool &$without = null): array
{
    $without = false; $out = []; $missing = [];
    $path = static fn (string $d): string => '/shops/' . $shop . '/transactions?date=' . $d . '&include=products';
    foreach (array_reverse($days) as $d) {
        $kept = ReadingStore::get('discounts|' . $path($d), readingAge($d));
        if ($kept !== null) { $out[$d] = $kept; } else { $missing[] = $d; }
    }
    if ($missing !== []) {
        $out += dailyValues('discounts', $shop, array_slice($missing, 0, PROMOTION_DAYS_PER_REQUEST), $path, static function (array $answer) use (&$without): ?array {
            $tickets = [];
            foreach (analyseListe($answer) as $t) {
                if (!is_array($t)) { continue; }
                if (!is_array($t['products'] ?? null)) { $without = true; return null; }
                $lines = [];
                foreach ($t['products'] as $l) {
                    if (!is_array($l)) { continue; }
                    $id = (int) ($l['id_product'] ?? 0); $q = (float) ($l['quantity'] ?? 0); $discount = round((float) ($l['item_discount_value'] ?? 0), 2);
                    if ($id <= 0 || $q <= 0 || $discount < 0.01) { continue; }
                    $total = round((float) ($l['total_gross_value_after_discount'] ?? 0), 2);
                    $lines[] = [$id, round($q, 3), round((float) ($l['unit_gross_price'] ?? ($total + $discount) / $q), 2), $discount, $total];
                }
                if ($lines !== []) { $tickets[] = $lines; }
            }
            return $tickets;
        });
    }
    return [$out, count($days) - count($out)];
}

/**
 * The products or categories a promotion points at. TF Buddy says them as numbers or as records, and a record names
 * its product `id_product` or `product_id`; `id` alone may be that of the record.
 *
 * @return array{0: int[], 1: bool}  their numbers, and whether some are portions only
 */
function promotionTargets(mixed $list): array
{
    $ids = []; $portions = false;
    foreach (is_array($list) ? $list : [] as $x) {
        if (is_array($x) && (int) ($x['id_product_portion'] ?? $x['product_portion_id'] ?? 0) > 0) { $portions = true; }
        $ids[] = is_array($x) ? (int) ($x['id_product'] ?? $x['product_id'] ?? $x['id_category'] ?? $x['category_id'] ?? $x['id'] ?? 0) : (int) $x;
    }
    return [array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0))), $portions];
}

/** The scheduled discounts a shop account may read, as the recognition uses them. */
function discountRules(mixed $answer): array
{
    $ids = static fn (mixed $L): array => promotionTargets($L)[0];
    $day = static fn (mixed $v): ?string => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', $v) ? substr($v, 0, 10) : null;
    $out = [];
    foreach (achListe($answer) as $p) {
        if (!is_array($p) || (int) ($p['id'] ?? 0) <= 0 || !is_numeric($p['discount_value'] ?? null)) { continue; }
        $out[] = ['id' => (int) $p['id'], 'nom' => trim((string) ($p['name'] ?? '')) ?: 'Sans nom', 'texte' => trim(promotionGain($p) . ' · ' . promotionHours($p['schedule'] ?? null), ' ·'),
            'type' => (string) ($p['discount_type'] ?? ''), 'valeur' => (float) $p['discount_value'], 'du' => $day($p['valid_from'] ?? null), 'au' => $day($p['valid_to'] ?? null),
            'p' => $ids($p['reward_product_ids'] ?? null), 'c' => $ids($p['reward_category_ids'] ?? null), 'x' => $ids($p['excluded_product_ids'] ?? null)];
    }
    return $out;
}

/** The pieces of a line whose discount this promotion explains to the cent; null when it does not. */
function discountedPieces(array $rule, array $line, string $day, ?int $category): ?float
{
    [$id, $q, $price, $discount] = $line;
    if (($rule['du'] !== null && $day < $rule['du']) || ($rule['au'] !== null && $day > $rule['au']) || in_array($id, $rule['x'], true)
        || !(in_array($id, $rule['p'], true) || ($category !== null && in_array($category, $rule['c'], true)))) { return null; }
    $unit = match ($rule['type']) { 'FIXED_PRICE' => $price - $rule['valeur'], 'FIXED_AMOUNT_DISCOUNT' => $rule['valeur'], 'PERCENTAGE_DISCOUNT' => $price * $rule['valeur'] / 100, default => 0.0 };
    if ($unit <= 0.004) { return null; }
    // The whole line first: it may be a weight or a share of a piece.
    if (abs($q * $unit - $discount) <= 0.02) { return $q; }
    $n = (int) round($discount / $unit);
    return $n >= 1 && $n <= $q && abs($n * $unit - $discount) <= 0.02 + 0.005 * $n ? (float) $n : null;
}

/** The discounts of several days, by promotion and by product. */
function promotionTotals(array $days, array $rules, array $categories): array
{
    $byRule = []; $products = []; $tickets = 0;
    $byId = array_column($rules, null, 'id');
    foreach ($days as $day => $list) {
        foreach ($list as $lines) {
            $tickets++; $seen = [];
            foreach ($lines as $line) {
                [$id, $q, $price, $discount, $total] = $line;
                $rule = 'x'; $pieces = $q; $sold = $total;
                foreach ($rules as $r) {
                    $n = discountedPieces($r, $line, (string) $day, $categories[$id] ?? null);
                    if ($n !== null) { $rule = $r['id']; $pieces = $n; $sold = $n * $price - $discount; break; }
                }
                $byRule[$rule] ??= ['fois' => 0, 'tickets' => 0, 'q' => 0.0, 'v' => 0.0, 'r' => 0.0];
                $a = &$byRule[$rule];
                $a['fois']++; $a['q'] += $pieces; $a['v'] += $sold; $a['r'] += $discount;
                if (!isset($seen[$rule])) { $seen[$rule] = true; $a['tickets']++; }
                unset($a);
                $p = $products[$id][$rule] ?? [0.0, 0.0, 0.0, 0];
                $products[$id][$rule] = [$p[0] + $pieces, $p[1] + $sold, $p[2] + $discount, $p[3] + 1];
            }
        }
    }
    $out = [];
    foreach ($byRule as $id => $a) {
        $out[] = ['id' => $id, 'nom' => $byId[$id]['nom'] ?? 'Autres remises', 'texte' => $byId[$id]['texte'] ?? 'Remises dont TF Buddy ne donne pas le nom à votre compte : X achetés + Y, bundles, remises à la main',
            'fois' => $a['fois'], 'tickets' => $a['tickets'], 'q' => round($a['q'], 1), 'v' => round($a['v'], 2), 'r' => round($a['r'], 2)];
    }
    usort($out, static fn ($a, $b) => (($a['id'] === 'x') <=> ($b['id'] === 'x')) ?: $b['v'] <=> $a['v']);
    $products = array_map(static fn (array $L): array => array_map(static fn (array $x): array => [round($x[0], 2), round($x[1], 2), round($x[2], 2), $x[3]], $L), $products);
    return ['regles' => $out, 'produits' => (object) $products, 'tickets' => $tickets, 'v' => round(array_sum(array_column($out, 'v')), 2),
        'r' => round(array_sum(array_column($out, 'r')), 2), 'q' => round(array_sum(array_column($out, 'q')), 1)];
}

/** GET /ventes/promotions?vue=jour|semaine|mois&date=: what was sold with a discount over the period of /ventes/stats. */
function ep_ventes_promotions(int $shop): array
{
    [, , $from, $to] = salesPeriod();
    [$days, $left] = dayDiscounts($shop, daysBetween($from, $to), $without);
    if ($without) { return ['error' => 'TF Buddy ne donne pas les lignes de chaque ticket : les promotions ne se lisent pas.']; }
    if ($days === []) { return notRead('les tickets de cette période'); }
    // Without them the discounts are still counted, under « Autres remises ».
    $path = '/shops/' . $shop . '/scheduled-product-discounts/active';
    $rules = discountRules(tfaParallele(['r' => $path])['r']);
    $categories = [];
    if (array_filter(array_column($rules, 'c')) !== []) {
        foreach (shopCatalogue($shop) as $p) { $categories[(int) ($p['id'] ?? $p['product_id'] ?? $p['id_product'] ?? 0)] = (int) ($p['id_category'] ?? 0); }
    }
    return ['shop' => (string) $shop, 'du' => $from, 'au' => $to, 'aLire' => $left, 'joursLus' => count($days)] + promotionTotals($days, $rules, $categories);
}
