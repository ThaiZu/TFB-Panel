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
            'source' => $cost > 0 ? 'magasin' : null];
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

/** GET /exploitation/offres-client/photos: [product => address of its webshop photo]; empty when TF Buddy does not give them. */
function ep_offer_photos(int $shop): array
{
    [$d] = tfaLire('/panel/shops/' . $shop . '/webshop-products');
    $d = is_array($d['data'] ?? null) ? $d['data'] : $d;
    $photos = [];
    foreach (is_array($d['products'] ?? null) ? $d['products'] : [] as $p) {
        $id = (int) ($p['id_product'] ?? $p['id'] ?? 0);
        $url = is_array($p['webshop_image'] ?? null) ? ($p['webshop_image']['url'] ?? null) : ($p['webshop_image'] ?? null);
        if ($id > 0 && is_string($url) && preg_match('~^https://[^\s"\'<>]+$~D', $url)) { $photos[$id] = $url; }
    }
    return ['shop' => (string) $shop, 'photos' => (object) $photos];
}

/** GET /exploitation/promos-magasin/clients?type=b2b|particulier&q=, or ?id= for one client with its VAT number and address. */
function ep_offer_clients(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $r = pclTf('GET', '/shops/' . $shop . '/clients/' . $id);
        $c = is_array($r['corps']['client'] ?? null) ? $r['corps']['client'] : $r['corps'];
        if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($c)) { http_response_code($r['code'] === 404 ? 404 : 502); return ['error' => 'fiche illisible : ' . pclMotif($r)]; }
        return ['shop' => (string) $shop, 'client' => array_intersect_key(pclCourt($c + ['id' => $id]), array_flip(['id', 'b2b', 'nom', 'tva', 'rue', 'cp', 'ville', 'email', 'tel']))];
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
        'GET /exploitation/offres-client/photos' => ep_offer_photos(ShopDashboard::shop()),
        'GET /exploitation/offres-client/pdf' => ep_offres_client_pdf(),
        'GET /exploitation/promos-magasin/produits' => ep_offer_products(ShopDashboard::shop()),
        'GET /exploitation/promos-magasin/clients' => ep_offer_clients(ShopDashboard::shop()),
        default => null,
    };
}
