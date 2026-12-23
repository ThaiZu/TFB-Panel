<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/dashboard_marketing.php, marketing/app/api/src/Service/CatalogueOrderFormService.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 *
 * The calendar of the year, the order form to print and the business card. The dashboard keeps its campaigns, its media library
 * and the choices of the shop in its marketing application; here the campaigns, the seasons, the products and the shop record
 * come from TF Buddy, and the choices of a printed form stay in the browser.
 */

/** The colours of the network on what a shop prints. */
const PRINT_COLORS = ['primary' => '#8D1D2C', 'secondary' => '#F5EFE4', 'accent' => '#B0792A', 'ink' => '#241C1A', 'rule' => '#F2C9A0'];

/** A name without the pictogram TF Buddy puts in front of its seasons. */
function plainName(mixed $v): string
{
    $t = (string) preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u', '', is_scalar($v) ? (string) $v : '');
    return trim((string) preg_replace('/\s+/u', ' ', $t));
}

/** The seasons and the products of the shop in each one; null when TF Buddy does not answer. */
function seasonProducts(int $shop): ?array
{
    return keptReadings('seasons', ['s' => ['/shops/' . $shop . '/products/available?include=availability_periods', date('Y-m-d')]], static function (array $r): array {
        $out = [];
        foreach (achListe($r) as $p) {
            $id = (int) ($p['id'] ?? 0);
            if ($id <= 0) { continue; }
            $price = pdtNb($p['portion_price_gross'] ?? $p['portion_price'] ?? null);
            $periods = [];
            foreach ((array) ($p['availability_periods'] ?? []) as $x) { if (is_array($x) && (int) ($x['id'] ?? 0) > 0) { $periods[] = (int) $x['id']; } }
            $out[] = ['id' => $id, 'nom' => pclTexte($p['name'] ?? '') ?: 'produit n° ' . $id, 'categorie' => pclTexte($p['category_name'] ?? ''), 'prix' => $price > 0 ? $price : null, 'periodes' => $periods];
        }
        return $out;
    })['s'] ?? null;
}

/** GET /dashboard/marketing/annee?annee=2026: the campaigns that touch the year. The drafts stay in the list below the calendar. */
function ep_marketing_annee(int $shop): array
{
    $year = max(2020, min(2100, (int) ($_GET['annee'] ?? date('Y'))));
    $from = $year . '-01-01'; $to = $year . '-12-31'; $today = date('Y-m-d');
    [$list, $failed] = cpgCampagnes($shop);
    if ($list === null) { return $failed; }
    $out = [];
    foreach ($list as $c) {
        $a = (string) ($c['debut'] ?? ''); $b = (string) ($c['fin'] ?? '') ?: $a;
        if ((!$c['reseau'] && !$c['local']) || $c['statut'] === 'draft' || $a === '' || $a > $to || $b < $from) { continue; }
        $out[] = ['id' => $c['id'], 'nom' => $c['nom'], 'type' => $c['cibleNom'], 'reseau' => $c['reseau'], 'debut' => $a, 'fin' => $b,
            'phase' => $c['statut'] === 'done' || $b < $today ? 'terminee' : ($a > $today ? 'a_venir' : 'en_cours')];
    }
    usort($out, static fn (array $x, array $y): int => [$x['debut'], $x['fin']] <=> [$y['debut'], $y['fin']]);
    return ['shop' => $shop, 'annee' => $year, 'campagnes' => $out];
}

/** GET /dashboard/marketing/saisons: the seasons on sale, without the ones that last all year, and their products. */
function ep_marketing_saisons(int $shop): array
{
    $read = tfaParallele(['p' => '/product-availability-periods'], 40)['p'] ?? null;
    if ($read === null) { return notRead('les saisons des produits'); }
    $products = seasonProducts($shop); $today = date('Y-m-d'); $by = [];
    foreach ($products ?? [] as $p) { foreach ($p['periodes'] as $id) { $by[$id][] = array_diff_key($p, ['periodes' => 1]); } }
    $out = [];
    foreach (achListe($read) as $raw) {
        $p = pdtPeriode($raw, $today);
        // Longer than a year: a range kept on sale, not a season.
        if (!$p['recurrente'] && $p['du'] !== null && $p['au'] !== null && daJours($p['du'], $p['au']) > 366) { continue; }
        // A season of a single day in January and « all year » are not seasons: TF Buddy writes both this way for a range always on sale.
        if ($p['id'] <= 0 || !$p['active'] || $p['toujours'] || $p['du'] === null || $p['au'] === null || ($p['recurrente'] && $p['du'] === $p['au'] && $p['du'] === '01-01')) { continue; }
        $out[] = ['id' => $p['id'], 'nom' => plainName($p['nom']) ?: $p['nom'], 'debut' => $p['du'], 'fin' => $p['au'], 'recurrente' => $p['recurrente'], 'produits' => $by[$p['id']] ?? []];
    }
    return ['shop' => $shop, 'saisons' => $out, 'produitsLus' => $products !== null];
}

/** GET /dashboard/marketing/ventes-periode?saison=&du=&au=: what the products of a season did between two dates. */
function ep_marketing_ventes(int $shop): array
{
    $from = (string) ($_GET['du'] ?? ''); $to = (string) ($_GET['au'] ?? ''); $season = (int) ($_GET['saison'] ?? 0);
    if ($season <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $to) || $to < $from) { return tfaErreur(400, 'saison, du et au (AAAA-MM-JJ) attendus'); }
    if (daJours($from, $to) > 400) { return tfaErreur(422, 'une période de 400 jours au plus'); }
    $products = seasonProducts($shop);
    if ($products === null) { return notRead('les produits de la saison'); }
    $ids = array_column(array_filter($products, static fn (array $p): bool => in_array($season, $p['periodes'], true)), 'id');
    $read = min($to, date('Y-m-d'));
    $sales = apTranches2([[$shop, $from, $read]], true)[$shop . ':' . $from] ?? null;
    if (!is_array($sales)) { return notRead('les ventes de la période'); }
    $prices = adPrixCatalogue($shop); $rates = daTaux($prices, [$sales]);
    foreach (apCoutsIncomplets([$sales]) as $id => $_) { if (isset($prices[$id])) { $prices[$id]['incomplet'] = true; } }
    $out = []; $sum = ['q' => 0.0, 'ca' => 0.0, 'caHt' => 0.0, 'marge' => 0.0, 'sansMarge' => 0]; $known = 0.0;
    foreach ($ids as $id) {
        $q = (float) ($sales[$id][2] ?? 0); $gross = (float) ($sales[$id][3] ?? 0);
        [$net, $margin, $why, $how] = daMarge($q, $gross, $prices[$id] ?? null, $rates[$id] ?? null);
        $out[(string) $id] = ['q' => round($q, 1), 'ca' => round($gross, 2), 'caHt' => $net !== null ? round($net, 2) : null, 'marge' => $margin !== null ? round($margin, 2) : null,
            'margePct' => $margin !== null && $net ? round(100 * $margin / $net, 1) : null, 'motif' => $why, 'methode' => $how];
        $sum['q'] += $q; $sum['ca'] += $gross; $sum['caHt'] += (float) $net;
        if ($margin !== null) { $sum['marge'] += $margin; $known += (float) $net; } elseif ($q > 0) { $sum['sansMarge']++; }
    }
    $sum = array_map(static fn (float|int $v): float|int => is_float($v) ? round($v, 2) : $v, $sum);
    return ['du' => $from, 'au' => $to, 'auLu' => $read, 'produits' => (object) $out, 'total' => $sum + ['margePct' => $known > 0 ? round(100 * $sum['marge'] / $known, 1) : null]];
}

/** The shop as it is printed: never its bank, nor the password of its mailbox, which TF Buddy puts in the same record. */
function printedShop(int $shop): ?array
{
    [$d] = achLire('/shops/' . $shop, 15);
    $s = is_array($d) ? (achObjet($d) ?? []) : [];
    if (!isset($s['id']) || (int) $s['id'] !== $shop) { return null; }
    $t = static fn (string $k): string => is_scalar($s[$k] ?? null) ? trim((string) $s[$k]) : '';
    $known = $t('representative_name') !== '' ? $t('representative_name') : $t('name');
    // « Atelier by … - Gosselies » → « … - Gosselies »: the brand is printed in front of it.
    $name = trim((string) preg_replace('/^(l[\'’]\s*)?atelier\s+by\b[\s\-–—:]*/iu', '', $known)) ?: $known;
    $address = implode(', ', array_filter([trim($t('street') . ' ' . $t('street_num')), trim($t('zip') . ' ' . $t('city'))]));
    $time = static fn (string $k): ?string => is_numeric($s[$k . '_hour'] ?? null) && (int) $s[$k . '_hour'] < 24 ? sprintf('%d:%02d', (int) $s[$k . '_hour'], (int) ($s[$k . '_minute'] ?? 0)) : null;
    $open = $time('opening'); $close = $time('closing');
    return ['name' => $name, 'address' => $address, 'phone' => $t('phone'), 'email' => filter_var($t('email'), FILTER_VALIDATE_EMAIL) ? $t('email') : '',
        'hours' => $open !== null && $close !== null && $open !== $close ? $open . ' – ' . $close : '', 'qrUrl' => WEBSHOP_ADDRESS . $shop,
        'mapsUrl' => $address === '' ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode("L'Atelier By " . $name . ', ' . $address)];
}

/** GET /dashboard/marketing/carte: the shop and the colours of its business card. */
function ep_marketing_carte(int $shop): array
{
    $s = printedShop($shop);
    return $s === null ? notRead('la fiche du magasin') : ['shop' => $s, 'colors' => PRINT_COLORS];
}

/** A description of the webshop as plain text; null when it says nothing more than the name. */
function printedText(mixed $v, string $name): ?string
{
    if (!is_string($v)) { return null; }
    $t = html_entity_decode(strip_tags((string) preg_replace('#<\s*(br|/p|/div|/li)\b[^>]*>#i', ' ', $v)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = trim((string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $t));
    $t = trim((string) preg_replace('/^(ingr[ée]dients?|ingredi[ëe]nten)\s*[:\-–—]\s*/iu', '', $t), " \t,;");
    if (preg_match('/[\p{L}\p{N}]/u', $t) !== 1 || mb_strtolower($t) === mb_strtolower($name)) { return null; }
    $t = mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
    return mb_strlen($t) > 260 ? rtrim(mb_substr($t, 0, 259)) . '…' : $t;
}

/** « 80 g », « 1,2 kg »; null when TF Buddy does not say the weight of a piece. */
function printedWeight(mixed $v): ?string
{
    if (!is_numeric($v) || (float) $v < 1) { return null; }
    $g = (int) round((float) $v);
    return $g >= 1000 && $g % 100 === 0 ? rtrim(rtrim(number_format($g / 1000, 1, ',', ''), '0'), ',') . ' kg' : $g . ' g';
}

/** The promotions that run all day, every day: product or category => their name and dates. The others have hours a form cannot carry. */
function printedOffers(mixed $read): array
{
    $date = static fn (mixed $v): string => is_string($v) && preg_match('/^\d{4}-(\d{2})-(\d{2})/', $v, $m) ? (int) $m[2] . '/' . (int) $m[1] : '';
    $out = [];
    foreach (achListe($read) as $p) {
        if (promotionHours($p['schedule'] ?? null) !== 'tous les jours · toute la journée') { continue; }
        $ids = static fn (string $k): array => array_values(array_filter(array_map(static fn ($x): int => is_array($x) ? (int) ($x['id'] ?? $x['product_id'] ?? $x['category_id'] ?? 0) : (int) $x, (array) ($p[$k] ?? []))));
        $a = $date($p['valid_from'] ?? null); $b = $date($p['valid_to'] ?? null);
        $name = plainName($p['name'] ?? '') ?: promotionGain($p);
        if ($name === '') { continue; }
        $out[] = ['name' => $name, 'from' => $a, 'to' => $b, 'productIds' => $ids('reward_product_ids'), 'categoryIds' => $ids('reward_category_ids'), 'excludedIds' => $ids('excluded_product_ids')];
    }
    return $out;
}

/** GET /dashboard/marketing/bon: the shop, the products of its webshop in both languages and the promotions of the moment. */
function ep_marketing_bon(int $shop): array
{
    $path = static fn (string $lang): string => '/shops/' . $shop . '/products/available?webshop_active=1&alias_type=webshop&include=webshop,portions&lang_code=' . $lang;
    $read = tfaParallele(['fr' => $path('fr'), 'nl' => $path('nl'), 'offers' => '/shops/' . $shop . '/scheduled-product-discounts/active'], 60);
    if ($read['fr'] === null) { return notRead('les produits du webshop'); }
    $s = printedShop($shop);
    if ($s === null) { return notRead('la fiche du magasin'); }
    $dutch = [];
    foreach (achListe($read['nl']) as $p) { $dutch[(int) ($p['id'] ?? 0)] = $p; }
    $category = static fn (array $p): string => plainName($p['category']['name'] ?? $p['category_name'] ?? '');
    $products = []; $categories = [];
    foreach (achListe($read['fr']) as $p) {
        $id = (int) ($p['id'] ?? 0); $name = plainName($p['name'] ?? ''); $cat = $category($p);
        // The boxes sold to companies are not on a form handed to a client.
        if ($id <= 0 || $name === '' || (isset($p['is_active']) && !(int) $p['is_active']) || (isset($p['webshop_active']) && !(int) $p['webshop_active']) || preg_match('/^b\.?\s?2\.?\s?b\b/i', $cat) === 1) { continue; }
        $web = is_array($p['webshop'] ?? null) ? $p['webshop'] : [];
        $price = pdtNb($web['price_gross'] ?? null) ?: pdtNb($p['portion_price_gross'] ?? $p['portion_price'] ?? null);
        if (!$price || $price <= 0) { continue; }
        $n = $dutch[$id] ?? null; $nWeb = is_array($n['webshop'] ?? null) ? $n['webshop'] : [];
        $nameNl = $n === null ? $name : (plainName($n['name'] ?? '') ?: $name);
        $text = static fn (array $w, array $row, string $k, string $title): ?string => printedText($w[$k] ?? null, $title) ?? printedText($row[$k] ?? null, $title) ?? printedText($w['ingredients'] ?? null, $title) ?? printedText($row['ingredients'] ?? null, $title);
        $idCat = (int) ($p['id_category'] ?? $p['category']['id'] ?? 0); $key = $idCat > 0 ? (string) $idCat : 'n:' . $cat;
        $categories[$key] ??= ['id' => $key, 'name' => $cat ?: 'Autres produits', 'nameNl' => ($n === null ? '' : $category($n)) ?: ($cat ?: 'Andere producten')];
        $products[] = ['id' => $id, 'name' => $name, 'nameNl' => $nameNl, 'categoryId' => $key, 'priceCents' => (int) round($price * 100), 'format' => printedWeight($p['single_weight'] ?? null),
            'description' => $text($web, $p, 'information_1', $name), 'descriptionNl' => $n === null ? null : $text($nWeb, $n, 'information_2', $nameNl)];
    }
    usort($products, static fn (array $a, array $b): int => strcoll(mb_strtolower($a['name']), mb_strtolower($b['name'])));
    $categories = array_values($categories);
    usort($categories, static fn (array $a, array $b): int => strcoll(mb_strtolower($a['name']), mb_strtolower($b['name'])));
    return ['shop' => $s, 'colors' => PRINT_COLORS, 'categories' => $categories, 'products' => $products, 'offers' => $read['offers'] === null ? null : printedOffers($read['offers']), 'dutch' => $read['nl'] !== null, 'date' => date('Y-m-d')];
}

function marketingRoute(string $method, string $path): ?array
{
    if ($method !== 'GET') { return null; }
    $shop = ShopDashboard::shop();
    return match ($path) {
        '/dashboard/marketing/annee' => ep_marketing_annee($shop),
        '/dashboard/marketing/saisons' => ep_marketing_saisons($shop),
        '/dashboard/marketing/ventes-periode' => ep_marketing_ventes($shop),
        '/dashboard/marketing/carte' => ep_marketing_carte($shop),
        '/dashboard/marketing/bon' => ep_marketing_bon($shop),
        default => null,
    };
}
