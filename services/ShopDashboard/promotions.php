<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Promotions: what runs now in the shop, and the bundles that would raise the margin.
 * The rules of the bundles are ported unchanged from the shop dashboard (consultant_BO: panel/src/bundles.php); the
 * page works out the pairs, the price and the sheet. Creating the promotion needs a right a shop does not have yet.
 */

const BND_JOURS = 30;
/** %: the product that brings the margin. */
const BND_MARGE_HAUTE = 78.0;
/** € with VAT at most: the product that attracts. */
const BND_PRIX_X = 8.0;
const BND_REMISE = 0.10;
const BND_REMISE_CONSEIL = [8, 12];
const BND_REMISE_TROP = 15;
/** One buyer out of ten takes the bundle; set on the page. */
const BND_PRISE = 0.10;
const BND_COUPLES = 6;
/** A product that brings the margin serves in two pairs at most. */
const BND_Y_MAX_FOIS = 2;
const BND_CRENEAUX = ['matin' => 'le matin', 'midi' => 'le midi', 'apres' => 'l’après-midi'];
const BND_DUREES = ['2s' => '2 semaines', '1m' => '1 mois', '2m' => '2 mois'];
const BND_CANAUX = ['tous' => 'au comptoir et sur le webshop', 'comptoir' => 'au comptoir', 'webshop' => 'sur le webshop'];

/** The products sold whose price and recipe cost are known, by pieces sold. */
function bndProduits(array $ventes, array $prod, array $creneaux = []): array
{
    $P = [];
    foreach ($ventes as $x) {
        $pid = (int) $x[0];
        $f = $prod[$pid] ?? null;
        if ($f === null || !is_numeric($f['prixHt'] ?? null) || !is_numeric($f['cout'] ?? null) || !is_numeric($f['prixTtc'] ?? null) || (float) $f['prixHt'] <= 0 || (float) $f['prixTtc'] <= 0) { continue; }


        if ((float) $f['cout'] <= 0 || (float) $f['cout'] >= (float) $f['prixHt'] || (float) $f['cout'] < 0.05 * (float) $f['prixHt']) { continue; }
        $P[$pid] ??= ['id' => $pid, 'nom' => (string) $f['nom'], 'cat' => (string) ($f['categorie'] ?? ''), 'q' => 0.0, 'v' => 0.0,
            'ttc' => (float) $f['prixTtc'], 'ht' => (float) $f['prixHt'], 'cout' => (float) $f['cout'], 'creneaux' => []];
        $P[$pid]['q'] += (float) $x[3];
        $P[$pid]['v'] += (float) $x[4];
    }
    foreach ($creneaux as $k => $L) {
        foreach ($L as $x) { if (isset($P[(int) $x[0]])) { $P[(int) $x[0]]['creneaux'][$k] = ($P[(int) $x[0]]['creneaux'][$k] ?? 0.0) + (float) $x[3]; } }
    }
    foreach ($P as &$p) {
        $p['m'] = round(100 * ($p['ht'] - $p['cout']) / $p['ht'], 1);
        $p['me'] = round($p['ht'] - $p['cout'], 4);
        $p['vht'] = $p['v'] * $p['ht'] / $p['ttc'];
        $t = array_sum($p['creneaux']);
        $p['parts'] = $t > 0 ? array_map(static fn ($n) => $n / $t, $p['creneaux']) : [];
        $p['q'] = round($p['q'], 1);
    }
    unset($p);
    uasort($P, static fn ($a, $b) => $b['q'] <=> $a['q']);
    return $P;
}

/** The margin of all the sales, and what pulls it down. */
function bndBase(array $P): array
{
    $ht = 0.0; $mg = 0.0; $q = 0.0;
    foreach ($P as $p) { $ht += $p['vht']; $mg += $p['vht'] * $p['m'] / 100; $q += $p['q']; }
    $base = $ht > 0 ? 100 * $mg / $ht : 0.0;
    $sous = 0.0; $haut = 0.0;
    foreach ($P as $p) { if ($p['m'] < $base) { $sous += $p['q']; } if ($p['m'] >= BND_MARGE_HAUTE) { $haut += $p['q']; } }
    return ['base' => round($base, 1), 'ventesHt' => round($ht, 2), 'marge' => round($mg, 2), 'pieces' => (int) round($q), 'produits' => count($P),
        'sousPct' => $q > 0 ? round(100 * $sous / $q, 1) : 0.0, 'hautPct' => $q > 0 ? round(100 * $haut / $q, 1) : 0.0];
}

/** The advised price: both products less the discount, to ten cents. */
function bndPrixConseille(float $separes): float
{
    return round(round($separes * (1 - BND_REMISE) * 10) / 10, 2);
}

/** A pair at a price: the margin of the bundle, what it adds, per ticket and per month. */
function bndCouple(array $X, array $Y, float $prix, float $prise = BND_PRISE): array
{
    $sep = round($X['ttc'] + $Y['ttc'], 2);
    $htB = $prix * ($X['ht'] + $Y['ht']) / ($X['ttc'] + $Y['ttc']);
    $mB = $htB - $X['cout'] - $Y['cout'];
    $gain = $mB - $X['me'];
    return ['x' => $X['id'], 'y' => $Y['id'], 'separes' => $sep, 'prix' => round($prix, 2), 'remise' => round($sep - $prix, 2),
        'remisePct' => $sep > 0 ? round(100 * ($sep - $prix) / $sep, 1) : 0.0, 'prixY' => round($prix - $X['ttc'], 2),
        'margeBundle' => round($mB, 2), 'margeBundlePct' => $htB > 0 ? round(100 * $mB / $htB, 1) : 0.0,
        'margeXSeul' => round($X['me'], 2), 'margeXSeulPct' => $X['m'], 'gainTicket' => round($gain, 2),
        'bundlesMois' => (int) round($prise * $X['q'] * 30 / BND_JOURS), 'gainMois' => round($prise * $X['q'] * 30 / BND_JOURS * $gain, 2)];
}

/** The family of a category: its first word, without accents. */
function bndFamille(string $cat): string
{
    $m = strtolower(strtr(trim($cat), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ô' => 'o', 'û' => 'u', 'ç' => 'c', 'É' => 'e']));
    return (string) (preg_split('/[^a-z0-9]+/', $m, -1, PREG_SPLIT_NO_EMPTY)[0] ?? '');
}

/** How much two products sell at the same time of the day, and when. */
function bndMoment(array $X, array $Y): array
{
    $ov = 0.0; $meilleur = null; $max = -1.0;
    foreach (BND_CRENEAUX as $k => $c) {
        $a = $X['parts'][$k] ?? 0.0; $b = $Y['parts'][$k] ?? 0.0;
        $ov += min($a, $b);
        if ($a + $b > $max) { $max = $a + $b; $meilleur = $k; }
    }
    return [$X['parts'] === [] || $Y['parts'] === [] ? 0.5 : $ov, $meilleur];
}

/** The pairs that raise the margin, each at its advised price. */
function bndCouples(array $P, float $base, int $n = BND_COUPLES): array
{
    $q = array_sum(array_column($P, 'q'));
    $qMin = max(20.0, 0.01 * $q);
    $X = array_slice(array_values(array_filter($P, static fn ($p) => $p['m'] < $base && $p['q'] >= $qMin && $p['ttc'] <= BND_PRIX_X)), 0, 10);
    $Y = array_values(array_filter($P, static fn ($p) => $p['m'] >= BND_MARGE_HAUTE && $p['q'] >= 1 && $p['ttc'] >= 1.0));
    $cands = [];
    foreach ($X as $x) {
        foreach ($Y as $y) {

            if ($x['id'] === $y['id'] || $y['ttc'] > max(3.5, 2 * $x['ttc']) || bndFamille($x['cat']) === bndFamille($y['cat'])) { continue; }
            $c = bndCouple($x, $y, bndPrixConseille($x['ttc'] + $y['ttc']));
            if ($c['gainTicket'] <= 0 || $c['margeBundlePct'] <= $x['m']) { continue; }
            [$ov, $moment] = bndMoment($x, $y);
            $c['moment'] = $moment !== null ? BND_CRENEAUX[$moment] : null;
            $c['score'] = $c['gainMois'] * (0.5 + $ov);
            $cands[] = $c;
        }
    }
    usort($cands, static fn ($a, $b) => $b['score'] <=> $a['score']);
    $out = []; $xs = []; $ys = [];
    foreach ($cands as $c) {
        if (isset($xs[$c['x']]) || ($ys[$c['y']] ?? 0) >= BND_Y_MAX_FOIS) { continue; }
        $xs[$c['x']] = true; $ys[$c['y']] = ($ys[$c['y']] ?? 0) + 1;
        unset($c['score']);
        $out[] = $c;
        if (count($out) >= $n) { break; }
    }
    usort($out, static fn ($a, $b) => $b['gainMois'] <=> $a['gainMois']);
    return $out;
}

/** The products of the last thirty days with their price, recipe cost and moments: [products, days still to read]; null when the sales did not come. */
function bundleProducts(int $shop, string $from, string $to): ?array
{
    $sales = productSales($shop, ['b' => [$from, $to]])['b'] ?? null;
    if ($sales === null) { return null; }
    $known = []; $rows = [];
    foreach (adPrixCatalogue($shop) as $id => $c) {
        if (!isset($sales[$id]) || ($sales[$id][4] ?? 0) === 1) { continue; }
        $known[$id] = ['nom' => $sales[$id][0], 'categorie' => $sales[$id][1], 'prixTtc' => $c['ttc'], 'prixHt' => $c['ht'], 'cout' => $c['cout']];
    }
    foreach ($sales as $id => $x) { $rows[] = [$id, $x[0], $x[1], $x[2], $x[3]]; }
    [$days, $left] = dayBaskets($shop, $from, $to); $slots = [];
    foreach ($days as $d) { foreach ($d['p'] as $k => $L) { foreach ($L as $id => $q) { $slots[$k][$id] = ($slots[$k][$id] ?? 0) + $q; } } }
    foreach ($slots as $k => $L) { $slots[$k] = array_map(static fn ($id, $q): array => [$id, '', '', $q, 0], array_keys($L), $L); }
    return [bndProduits($rows, $known, $slots), $left];
}

/** GET /dashboard/promotions/bundles: the margin of the shop, the products and the pairs that would raise it. */
function ep_bundles(int $shop): array
{
    $to = dayPlus(date('Y-m-d'), -1); $from = dayPlus($to, -(BND_JOURS - 1));
    $read = bundleProducts($shop, $from, $to);
    if ($read === null) { return notRead('les ventes par produit'); }
    [$products, $left] = $read;
    if ($products === []) { return ['error' => 'aucun produit vendu en ' . BND_JOURS . ' jours n’a son prix et son coût de recette dans TF Buddy : la marge ne se calcule pas encore.', 'vide' => true]; }
    $base = bndBase($products);
    return ['shop' => $shop, 'magasin' => shopName($shop), 'periode' => ['du' => $from, 'au' => $to, 'jours' => BND_JOURS], 'base' => $base,
        'produits' => array_map(static fn (array $p): array => array_intersect_key($p, array_flip(['id', 'nom', 'cat', 'q', 'ttc', 'ht', 'cout', 'm', 'me'])), array_values($products)),
        'couples' => array_map(static fn (array $c): array => $c + ['xNom' => $products[$c['x']]['nom'], 'yNom' => $products[$c['y']]['nom']], bndCouples($products, $base['base'])), 'aLire' => $left,
        'regles' => ['margeHaute' => BND_MARGE_HAUTE, 'remiseConseil' => BND_REMISE_CONSEIL, 'remiseTrop' => BND_REMISE_TROP, 'prise' => BND_PRISE, 'durees' => BND_DUREES, 'canaux' => BND_CANAUX]];
}

/** What the client gets: « − 20 % », « 1,00 € », « − 0,50 € »; empty when TF Buddy does not say it. */
function promotionGain(array $p): string
{
    $v = $p['discount_value'] ?? null; $type = (string) ($p['discount_type'] ?? '');
    if (!is_numeric($v) || (float) $v <= 0) { return ''; }
    $price = number_format((float) $v, 2, ',', "\u{202F}") . ' €';
    return match ($type) { 'PERCENTAGE_DISCOUNT' => '− ' . rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',') . ' %', 'FIXED_PRICE' => $price, 'FIXED_AMOUNT_DISCOUNT' => '− ' . $price, default => '' };
}

/** The days and hours of a promotion: « lun. au ven. · 14:00 à 18:00 »; « toute la journée » without any. */
function promotionHours(mixed $schedule): string
{
    $days = ['', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.']; $by = [];
    foreach (is_array($schedule) ? $schedule : [] as $x) {
        $d = is_array($x) ? (int) ($x['day_of_week'] ?? 0) : 0;
        if ($d < 1 || $d > 7) { continue; }
        $a = substr((string) ($x['time_from'] ?? ''), 0, 5); $b = substr((string) ($x['time_to'] ?? ''), 0, 5);
        $by[$a <= '00:00' && $b >= '23:59' ? 'toute la journée' : $a . ' à ' . $b][] = $d;
    }
    $out = [];
    foreach ($by as $hours => $L) {
        $L = array_values(array_unique($L)); sort($L); $n = count($L);
        $out[] = ($n === 7 ? 'tous les jours' : ($n > 2 && $L[$n - 1] - $L[0] === $n - 1 ? $days[$L[0]] . ' au ' . $days[$L[$n - 1]] : implode(', ', array_map(static fn (int $d): string => $days[$d], $L)))) . ' · ' . $hours;
    }
    return $out === [] ? 'tous les jours · toute la journée' : implode(' ; ', $out);
}

/** GET /dashboard/promotions: the discounts that run now, at the till and by day on the webshop. */
function ep_promotions(int $shop): array
{
    $today = date('Y-m-d');
    $read = tfaParallele(['till' => '/shops/' . $shop . '/scheduled-product-discounts/active', 'web' => '/panel/shops/' . $shop . '/webshop-weekday-discounts']);
    if ($read['till'] === null && $read['web'] === null) { return notRead('les promotions'); }
    $names = array_map(static fn (array $x): string => $x[0], productSales($shop, ['q' => [dayPlus($today, -90), dayPlus($today, -1)]], true)['q'] ?? []);
    $day = static fn (mixed $v): ?string => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', $v) ? substr($v, 0, 10) : null; $rows = [];
    foreach (achListe($read['till']) as $p) {
        $ids = array_map(static fn ($x): int => is_array($x) ? (int) ($x['id'] ?? $x['product_id'] ?? 0) : (int) $x, (array) ($p['reward_product_ids'] ?? []));
        $products = array_values(array_unique(array_map(static fn (int $id): string => $names[$id] ?? 'produit ' . $id, array_filter($ids))));
        $rows[] = ['id' => (int) ($p['id'] ?? 0), 'nom' => trim((string) ($p['name'] ?? '')) ?: 'Sans nom', 'gain' => promotionGain($p), 'fixe' => ($p['discount_type'] ?? '') === 'FIXED_PRICE',
            'produits' => $products, 'categories' => count((array) ($p['reward_category_ids'] ?? [])), 'exclus' => count((array) ($p['excluded_product_ids'] ?? [])),
            'du' => $day($p['valid_from'] ?? null), 'au' => $day($p['valid_to'] ?? null), 'cren' => promotionHours($p['schedule'] ?? null), 'reseau' => ($p['shop_scope_type'] ?? '') === 'ALL_SHOPS'];
    }
    $web = [];
    foreach (is_array($read['web']) ? (achObjet($read['web'])['discounts'] ?? []) : [] as $x) {
        if (is_array($x) && (float) ($x['discount_percent'] ?? 0) > 0) { $web[] = ['jour' => (int) ($x['weekday'] ?? 0), 'pct' => (float) $x['discount_percent'], 'min' => (float) ($x['minimum_cart_gross'] ?? 0)]; }
    }
    return ['shop' => $shop, 'lu' => date('H:i'), 'caisse' => $read['till'] === null ? null : $rows, 'webshop' => $read['web'] === null ? null : $web];
}
