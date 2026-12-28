<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * What the offers screen needs around the offers themselves: the products with their cost, the clients, the PDF.
 */

/** A write of an offer: {code, corps, erreur}; `erreur` is null once TF Buddy accepted it. */
function offerWrite(string $method, string $path, ?array $body = null): array
{
    $r = pclTf($method, $path, $body, 40);
    $ok = $r['code'] >= 200 && $r['code'] < 300;
    return ['code' => $r['code'], 'corps' => $r['corps'],
        'erreur' => $ok ? null : (!empty($r['incertain']) ? 'pas de réponse, issue incertaine : relisez la liste avant de recommencer' : pclMotif($r))];
}

/** The products of the shop, with the price of the whole piece and its recipe cost without VAT; null when unreadable. */
function offerProducts(int $shop): ?array
{
    static $read = [];
    if (array_key_exists($shop, $read)) { return $read[$shop]; }
    [$d] = tfaLire('/shops/' . $shop . '/products/available', 40);
    if ($d === null) { return $read[$shop] = null; }
    $out = [];
    foreach (achListe($d) as $p) {
        $id = (int) ($p['id'] ?? 0);
        if ($id < 1 || (isset($p['is_active']) && !(int) $p['is_active'])) { continue; }
        // A product sold by the portion carries the price of the portion; the recipe cost is that of the whole piece.
        $size = pdtNb($p['portion_size'] ?? null);
        $part = !empty($p['is_divisible']) && $size > 0 && $size <= 1 ? $size : 1.0;
        $vat = pdtNb($p['tax_value_percent'] ?? $p['tax_val_perc'] ?? null);
        $gross = pdtNb($p['portion_price_gross'] ?? $p['portion_price'] ?? null);
        $net = pdtNb($p['portion_price_net'] ?? null);
        if (!($net > 0) && $gross > 0 && $vat !== null) { $net = $gross / (1 + $vat / 100); }
        $cost = pdtNb($p['recipe_cost_net'] ?? null);
        $out[] = ['id' => $id, 'nom' => pclTexte($p['name'] ?? '') ?: 'produit n° ' . $id, 'catId' => (int) ($p['id_category'] ?? 0),
            'cat' => pclTexte($p['category_name'] ?? $p['category']['name'] ?? ''), 'prixTtc' => $gross > 0 ? round($gross / $part, 4) : null,
            'prixHt' => $net > 0 ? round($net / $part, 4) : null, 'tva' => $vat, 'cout' => $cost > 0 ? round($cost, 4) : null,
            'source' => $cost > 0 ? 'magasin' : null, 'part' => $part];
    }
    return $read[$shop] = $out;
}

/** GET /exploitation/promos-magasin/produits */
function ep_offer_products(int $shop): array
{
    $products = offerProducts($shop);
    if ($products === null) { http_response_code(502); return ['error' => 'les produits du magasin ne se lisent pas dans TF Buddy']; }
    return ['shop' => (string) $shop, 'produits' => $products];
}

/** The products whose photos are read in one request. */
const OC_PHOTOS = 30;

/**
 * GET /exploitation/offres-client/photos?ids=1,2: [product => address of its photo], the products without one left out.
 * The photo of the webshop when the product carries it, else that of its recipe, as on the record of the product.
 */
function ep_offer_photos(int $shop): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? ''))), static fn (int $id): bool => $id > 0)));
    if ($ids === [] || count($ids) > OC_PHOTOS) { http_response_code(400); return ['error' => 'de 1 à ' . OC_PHOTOS . ' produits']; }
    $photos = $recipes = [];
    foreach (tfaParallele(array_combine($ids, array_map(static fn (int $id): string => '/shops/' . $shop . '/products/' . $id, $ids))) as $id => $d) {
        $p = achObjet($d);
        if ($p === null || (isset($p['id']) && (int) $p['id'] !== $id)) { continue; }
        $url = is_array($p['webshop_image'] ?? null) ? ($p['webshop_image']['url'] ?? null) : ($p['webshop_image'] ?? null);
        if (is_string($url) && preg_match('~^https://[^\s"\'<>]+$~D', $url)) { $photos[$id] = $url; }
        elseif ((int) ($p['id_recipe'] ?? 0) > 0) { $recipes[$id] = '/recipes/' . (int) $p['id_recipe']; }
    }
    foreach (tfaParallele($recipes) as $id => $d) {
        $r = achObjet($d) ?? [];
        foreach (['main_photo_path', 'shop_photo_path', 'photo_1_path', 'photo_2_path', 'photo_3_path'] as $k) {
            if (($url = pdtPhotoUrl($r[$k] ?? null)) !== null) { $photos[$id] = $url; break; }
        }
    }
    return ['shop' => (string) $shop, 'photos' => (object) $photos];
}

/** The menus whose content is read in one request. */
const OC_MENUS = 40;

/** A menu (bundle) of TF Buddy as an offer can carry it: whole products and one price; null when it is not one. */
function offerMenu(array $m, string $today): ?array
{
    $price = pdtNb($m['bundle_promotion']['bundle_price'] ?? $m['bundle_price'] ?? null);
    $items = [];
    foreach ((array) ($m['items'] ?? $m['bundle_items'] ?? $m['bundle_promotion']['items'] ?? []) as $x) {
        $id = is_array($x) ? (int) ($x['id_product'] ?? $x['product_id'] ?? 0) : 0;
        $n = is_array($x) ? pdtNb($x['quantity'] ?? null) : null;
        // A line of an offer has no portion.
        if ($id < 1 || !($n > 0) || (int) ($x['id_product_portion'] ?? $x['product_portion_id'] ?? 0) > 0) { return null; }
        $items[$id] = ['id' => $id, 'qte' => ($items[$id]['qte'] ?? 0) + $n];
    }
    $from = substr((string) ($m['valid_from'] ?? ''), 0, 10); $to = substr((string) ($m['valid_to'] ?? ''), 0, 10);
    if (!($price > 0) || $items === [] || strtoupper((string) ($m['status'] ?? 'ACTIVE')) !== 'ACTIVE' || ($m['activation_mode'] ?? '') === 'VOUCHER_ONLY'
        || ($from !== '' && $from > $today) || ($to !== '' && $to < $today)) { return null; }
    return ['id' => (int) ($m['id'] ?? 0), 'nom' => pclTexte($m['name'] ?? '') ?: 'Menu', 'prix' => round($price, 2), 'produits' => array_values($items)];
}

/** GET /exploitation/offres-client/formules: the promotions and the menus of the shop; empty for an account that may not read them. */
function ep_offer_deals(int $shop): array
{
    $read = tfaParallele(['promos' => '/shops/' . $shop . '/scheduled-product-discounts/active', 'menus' => '/admin/promotions/bundles?id_shop=' . $shop . '&status=ACTIVE&limit=' . OC_MENUS]);
    $menus = $ask = [];
    foreach (array_slice(achListe($read['menus']), 0, OC_MENUS) as $m) {
        $id = (int) ($m['id'] ?? 0);
        if ($id < 1) { continue; }
        if (isset($m['items']) || isset($m['bundle_items']) || isset($m['bundle_promotion']['items'])) { $menus[$id] = $m; } else { $menus[$id] = null; $ask[$id] = '/admin/promotions/bundles/' . $id; }
    }
    foreach ($ask === [] ? [] : tfaParallele($ask) as $id => $d) { $menus[$id] = achObjet($d); }
    $today = date('Y-m-d');
    return ['shop' => (string) $shop, 'promos' => discountRules($read['promos']),
        'menus' => array_values(array_filter(array_map(static fn (?array $m): ?array => $m === null ? null : offerMenu($m, $today), $menus)))];
}

/** GET /exploitation/promos-magasin/clients?type=b2b|particulier&q=, or ?id= for one client with its VAT number and address. */
function ep_offer_clients(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $r = pclTf('GET', '/shops/' . $shop . '/clients/' . $id);
        $c = is_array($r['corps']['client'] ?? null) ? $r['corps']['client'] : $r['corps'];
        if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($c)) { http_response_code($r['code'] === 404 ? 404 : 502); return ['error' => 'fiche illisible : ' . pclMotif($r)]; }
        return ['shop' => (string) $shop, 'client' => array_intersect_key(pclCourt($c + ['id' => $id]), array_flip(['id', 'b2b', 'nom', 'tva', 'rue', 'cp', 'ville', 'email', 'tel'])) + ['langue' => ocLangue($c)]];
    }
    $type = ($_GET['type'] ?? '') === 'b2b' ? 'b2b' : 'b2c';
    $q = mb_substr(pclTexte($_GET['q'] ?? ''), 0, 80);
    $all = pclListe($shop, $type);
    if ($all === null) { http_response_code(502); return ['error' => 'les clients du magasin ne se lisent pas dans TF Buddy']; }
    $found = $type === 'b2b' || mb_strlen($q) >= 2 ? pclChercher(array_values($all), $q) : [];
    return ['shop' => (string) $shop, 'total' => count($all), 'trouves' => count($found),
        'clients' => array_map(static fn (array $c): array => ['id' => $c['id'], 'nom' => $c['nom'], 'b2b' => $c['b2b'], 'ville' => $c['ville'] ?: null,
            'tva' => $c['b2b'] && $c['tva'] !== '' ? $c['tva'] : null, 'contact' => pclMasqueTel($c['tel']) ?: null], array_slice($found, 0, 30))];
}

/** GET /exploitation/offres-client/pdf: the offer as TF Buddy prints it. */
function ep_offres_client_pdf(): array
{
    $lang = in_array($_GET['lang'] ?? 'fr', ['fr', 'nl', 'en', 'it', 'pl'], true) ? (string) ($_GET['lang'] ?? 'fr') : 'fr';
    $id = (int) ($_GET['id'] ?? 0);
    [$offer, $code, $error] = ocMienne(ShopDashboard::shop(), $id);
    if ($offer === null) { return fileError($code, (string) $error); }
    if (!$offer['client'] || !$offer['lignes']) { return fileError(422, 'Le PDF demande un client et au moins un produit sur l’offre.'); }
    [$code, $bytes] = tfaBinaire('/offers/' . $id . '/document?lang=' . $lang, 60);
    if ($code !== 200 || !is_string($bytes) || !str_starts_with($bytes, '%PDF')) { return fileError(502, 'TF Buddy ne rend pas le PDF de l’offre (HTTP ' . $code . ').'); }
    sendFile($bytes, 'application/pdf', dmFichier('Offre', (string) $id, (string) $offer['client']['nom']) . '.pdf', empty($_GET['telecharger']));
}

function offerRoute(string $method, string $path): ?array
{
    return match ($method . ' ' . $path) {
        'GET /exploitation/offres-client' => ep_offres_client(),
        'POST /exploitation/offres-client' => wr_offres_client(),
        'GET /exploitation/offres-client/employes' => ep_offres_client_employes(),
        'GET /exploitation/offres-client/email' => ep_offer_email(ShopDashboard::shop()),
        'GET /exploitation/offres-client/formules' => ep_offer_deals(ShopDashboard::shop()),
        'GET /exploitation/offres-client/photos' => ep_offer_photos(ShopDashboard::shop()),
        'GET /exploitation/offres-client/pdf' => ep_offres_client_pdf(),
        'GET /exploitation/promos-magasin/produits' => ep_offer_products(ShopDashboard::shop()),
        'GET /exploitation/promos-magasin/clients' => ep_offer_clients(ShopDashboard::shop()),
        default => null,
    };
}
