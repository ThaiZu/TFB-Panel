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

/** A read, in the language of the session or in another one: TF Buddy names the products in it. */
function offerRead(string $path, ?string $lang, int $timeout = 30): array
{
    $r = ShopDashboard::api()->exchange('GET', $path, null, $timeout, true, $lang);
    return ['code' => $r['code'], 'corps' => $r['data'], 'erreur' => null, 'compte' => 'magasin'];
}

/** The products of the shop, with the price of the whole piece, its recipe cost without VAT and the photo of the webshop; null when unreadable. */
function offerProducts(int $shop, ?string $lang = null): ?array
{
    static $read = [];
    $kept = $shop . $lang;
    if (array_key_exists($kept, $read)) { return $read[$kept]; }
    $r = offerRead('/shops/' . $shop . '/products/available?include=webshop', $lang, 40);
    if ($r['code'] < 200 || $r['code'] >= 300) { return $read[$kept] = null; }
    $d = $r['corps'] ?? [];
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
        // The photo the clients see on the webshop; never that of the recipe, which can be of another format of the product.
        $photo = $p['webshop_image']['url'] ?? null;
        $out[] = ['id' => $id, 'nom' => pclTexte($p['name'] ?? '') ?: 'produit n° ' . $id, 'catId' => (int) ($p['id_category'] ?? 0),
            'cat' => pclTexte($p['category_name'] ?? $p['category']['name'] ?? ''), 'prixTtc' => $gross > 0 ? round($gross / $part, 4) : null,
            'prixHt' => $net > 0 ? round($net / $part, 4) : null, 'tva' => $vat, 'cout' => $cost > 0 ? round($cost, 4) : null,
            'source' => $cost > 0 ? 'magasin' : null, 'part' => $part,
            'menu' => !empty($p['has_menu_options']), 'photo' => is_string($photo) && preg_match('~^https://[^\s"\'<>]+$~D', $photo) ? $photo : null];
    }
    return $read[$kept] = $out;
}

/** GET /exploitation/promos-magasin/produits */
function ep_offer_products(int $shop): array
{
    $products = offerProducts($shop);
    if ($products === null) { http_response_code(502); return ['error' => 'les produits du magasin ne se lisent pas dans TF Buddy']; }
    return ['shop' => (string) $shop, 'produits' => $products, 'vendeur' => offerSeller(dmMagasin($shop), 'fr')];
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

/** The products whose menus are read in one request. */
const OC_MENU_PRODUCTS = 120;

/** The promotions of one page of /shops/{shop}/promotions, and the pages read at most. */
const OC_PROMOTIONS_PAGE = 100;
const OC_PROMOTION_PAGES = 10;

/**
 * The promotions of the shop in one read (listShopPromotions): the four kinds together, with their whole definition,
 * for an account that does not manage them. Page by page, in the order TF Buddy gives: the priority first, then the
 * oldest. `complet` is false when a page did not answer or when there are more than OC_PROMOTION_PAGES of them.
 * null when the read itself is not there: the caller then reads the four administrative lists.
 *
 * @return array{0: array<string, array>, 1: bool}|null  [« type:id » => promotion], and whether the list is whole
 */
function offerShopPromotions(int $shop): ?array
{
    $path = static fn (int $page): string => '/shops/' . $shop . '/promotions?status=ACTIVE&activation_mode=AUTOMATIC&page=' . $page . '&limit=' . OC_PROMOTIONS_PAGE;
    [$first] = tfaLire($path(1), 40);
    if ($first === null) { return null; }
    $pages = (int) (achObjet($first)['pagination']['pages'] ?? $first['pagination']['pages'] ?? 0);
    $lists = [$first];
    $whole = true;
    if ($pages > 1) {
        $ask = [];
        foreach (range(2, min($pages, OC_PROMOTION_PAGES)) as $page) { $ask[$page] = $path($page); }
        foreach (tfaParallele($ask, 40) as $d) {
            // A page that does not answer: the list is said to be short rather than priced as if it were whole.
            if ($d === null) { $whole = false; } else { $lists[] = $d; }
        }
        if ($pages > OC_PROMOTION_PAGES) { $whole = false; }
    }
    $out = [];
    foreach ($lists as $d) {
        foreach (achListe($d) as $p) {
            // The number of a promotion is that of its own kind: two kinds may share one.
            $id = (int) ($p['id'] ?? 0);
            if ($id > 0) { $out[((string) ($p['promotion_type'] ?? '?')) . ':' . $id] ??= $p; }
        }
    }
    uasort($out, static fn (array $a, array $b): int => ((int) ($b['priority'] ?? 0) <=> (int) ($a['priority'] ?? 0)) ?: ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0)));
    return [$out, $whole];
}

/**
 * A condition an offer cannot hold, or '' when there is none: the offer is written in the shop and priced line by line,
 * so a promotion kept for the webshop, or owed to the whole receipt, is set aside with its reason rather than priced.
 */
function offerCannotHold(array $p): string
{
    if (strtoupper((string) ($p['sales_channel_scope'] ?? '')) === 'WEB_SHOP') { return 'réservée au webshop'; }
    if ((float) ($p['minimum_receipt_gross'] ?? 0) > 0) { return 'montant minimum'; }
    return '';
}

/**
 * The menus of the webshop (« Menu Lunch »): a dish, then a choice at each step. TF Buddy gives them dish by dish;
 * the dishes of one menu are put together, each with the price of the menu before the supplements of its steps.
 *
 * @param array<int, mixed> $read  product => the answer of /webshop/shops/{shop}/products/{product}/menus
 */
function offerSetMenus(array $read): array
{
    $out = [];
    foreach ($read as $id => $menus) {
        foreach (is_array($menus) ? $menus : [] as $m) {
            $base = is_array($m) ? pdtNb($m['base_total'] ?? null) : null;
            // A line of an offer holds whole products only.
            if (!($base > 0) || (int) ($m['base_portion_id'] ?? 0) > 0) { continue; }
            $steps = [];
            foreach ((array) ($m['slots'] ?? []) as $x) {
                $choices = [];
                foreach ((array) ($x['choices'] ?? []) as $c) {
                    if ((int) ($c['product_id'] ?? 0) > 0 && (int) ($c['product_portion_id'] ?? 0) < 1) { $choices[] = ['id' => (int) $c['product_id'], 'plus' => (float) (pdtNb($c['delta'] ?? null) ?? 0)]; }
                }
                $least = max((int) ($x['min_select'] ?? 0), empty($x['required']) ? 0 : 1);
                if ($least > 1 || ($least === 1 && $choices === [])) { continue 2; }
                if ($choices !== []) { $steps[] = ['nom' => trim(pclTexte($x['label'] ?? ''), " &?\u{00A0}"), 'requis' => $least === 1, 'choix' => $choices]; }
            }
            if ($steps === []) { continue; }
            // As on the webshop: without a compulsory step, the first one is; the menu would else be the dish alone.
            if (!in_array(true, array_column($steps, 'requis'), true)) { $steps[0]['requis'] = true; }
            $name = pclTexte($m['menu_name'] ?? '') ?: 'Menu';
            $key = substr(md5((string) json_encode([$m['menu_id'] ?? 0, $name, $steps])), 0, 8);
            $out[$key] ??= ['id' => $key, 'nom' => $name, 'etapes' => $steps, 'plats' => []];
            $out[$key]['plats'][] = ['id' => (int) $id, 'prix' => round($base, 2)];
        }
    }
    return array_values($out);
}

/** What a list of promotions leaves out of one of them is read apart; the vouchers and those that do not run are left out. */
function offerPromotions(mixed $answer, string $path, callable $whole): array
{
    $out = $ask = [];
    foreach (array_slice(achListe($answer), 0, OC_MENUS) as $p) {
        $id = (int) ($p['id'] ?? 0);
        if ($id < 1 || ($p['activation_mode'] ?? '') === 'VOUCHER_ONLY' || strtoupper((string) ($p['status'] ?? 'ACTIVE')) !== 'ACTIVE') { continue; }
        $out[$id] = $p;
        if (!$whole($p)) { $ask[$id] = $path . '/' . $id; }
    }
    foreach ($ask === [] ? [] : tfaParallele($ask) as $id => $d) { $out[$id] = array_merge($out[$id], achObjet($d) ?? []); }
    return $out;
}

/** The products of one side of « buy X, get Y », wherever TF Buddy puts them: in the side, beside it, or in the items of the promotion. */
function offerSide(array $p, string $role): array
{
    $side = is_array($p[$role] ?? null) ? $p[$role] : [];
    $first = static function (array $L): array { foreach ($L as $x) { if (is_array($x) && $x !== []) { return $x; } } return []; };
    $items = array_filter(array_filter((array) ($p['items'] ?? []), 'is_array'), static fn (array $x): bool => in_array($x['role'] ?? '', [$role, 'trigger_and_reward'], true));
    return ['quantity' => $side['quantity'] ?? $p[$role . '_quantity'] ?? null, 'quantity_unit' => $side['quantity_unit'] ?? null, 'delivery_mode' => $side['delivery_mode'] ?? null,
        'type' => $side['type'] ?? $p[$role . '_type'] ?? null, 'value' => $side['value'] ?? $p[$role . '_value'] ?? null,
        'product_ids' => $first([$side['product_ids'] ?? null, $side['products'] ?? null, $side['items'] ?? null, $p[$role . '_product_ids'] ?? null, $items]),
        'category_ids' => $first([$side['category_ids'] ?? null, $side['categories'] ?? null, $p[$role . '_category_ids'] ?? null]), 'excluded_product_ids' => $side['excluded_product_ids'] ?? null];
}

/**
 * « Buy X, get Y » as the form uses it: what is bought, what is given and at which price. TF Buddy keeps it in two places:
 * buy-x-get-y (two sides) and quantity (« 3 for 2 », one side). When an offer cannot hold it, `non` says why.
 */
function offerGift(array $p): array
{
    $name = ['nom' => pclTexte($p['name'] ?? '') ?: 'Sans nom']; $no = static fn (string $why): array => $name + ['non' => $why];
    if (($why = offerCannotHold($p)) !== '') { return $no($why); }
    $q = $p['quantity_promotion'] ?? null;
    if (is_array($q)) {
        // The kind of a quantity promotion: TF Buddy names it BUY_N_GET_M_FREE, the administrative list said BUY_X_GET_Y.
        $how = strtoupper((string) ($q['mechanism_type'] ?? ''));
        if ($how === 'BUY_N_FOR_FIXED_PRICE') { return $no('plusieurs pièces à prix fixe'); }
        if (!in_array($how, ['BUY_N_GET_M_FREE', 'BUY_X_GET_Y'], true)) { return $no('forme non reconnue'); }
        $free = (float) ($q['free_quantity'] ?? 0);
        $side = ['product_ids' => $p['eligible_product_ids'] ?? $p['eligible_products'] ?? [], 'category_ids' => $p['eligible_category_ids'] ?? $p['eligible_categories'] ?? []];
        $buy = $side + ['quantity' => (float) ($q['bundle_quantity'] ?? 0) - $free]; $give = $side + ['quantity' => $free, 'type' => 'FREE'];
    } else { $buy = offerSide($p, 'trigger'); $give = offerSide($p, 'reward'); }
    if (($give['delivery_mode'] ?? '') === 'VOUCHER') { return $no('bon à utiliser plus tard'); }
    $count = static fn (array $x): int => is_numeric($x['quantity'] ?? null) && (float) $x['quantity'] >= 1 && floor((float) $x['quantity']) === (float) $x['quantity'] ? (int) $x['quantity'] : 0;
    $type = (string) ($give['type'] ?? ''); $value = (float) (pdtNb($give['value'] ?? null) ?? 0);
    if ($count($buy) < 1 || $count($give) < 1 || !in_array($buy['quantity_unit'] ?? 'ITEM', ['ITEM', 'PIECE_FRACTION'], true) || !in_array($type, ['FREE', 'PERCENTAGE_DISCOUNT', 'FIXED_AMOUNT_DISCOUNT', 'FIXED_PRICE'], true)
        || ($type !== 'FREE' && $type !== 'FIXED_PRICE' && $value <= 0)) { return $no('forme non reconnue'); }
    // A line of an offer holds whole products: the portions are left out, and said when nothing else is left.
    $whole = static fn (mixed $L): array => promotionTargets(array_filter(is_array($L) ? $L : [], static fn ($x): bool => !promotionTargets([$x])[1]))[0];
    $part = static fn (array $x): array => ['qte' => $count($x), 'p' => $whole($x['product_ids'] ?? null), 'x' => $whole($x['excluded_product_ids'] ?? null), 'c' => promotionTargets($x['category_ids'] ?? null)[0]];
    $day = static fn (mixed $v): ?string => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', $v) ? substr($v, 0, 10) : null;
    $a = $part($buy); $b = $part($give);
    foreach ([[$a, $buy], [$b, $give]] as [$side, $raw]) {
        if ($side['p'] === [] && $side['c'] === []) { return $no(promotionTargets($raw['product_ids'] ?? null)[1] ? 'sur des portions' : 'sans produit'); }
    }
    $most = (int) ($p['max_applications_per_transaction'] ?? 0);
    return $name + ['horaire' => promotionHours($p['schedule'] ?? null), 'du' => $day($p['valid_from'] ?? null), 'au' => $day($p['valid_to'] ?? null),
        'achat' => $a, 'cadeau' => $b + ['type' => $type, 'valeur' => $value], 'max' => array_key_exists('is_repeatable', $p) && !$p['is_repeatable'] ? 1 : ($most > 0 ? $most : null)];
}

/**
 * GET /exploitation/offres-client/formules?produits=1,2: the promotions, the bundles and the menus of the webshop, those of these products.
 * The promotions come from the one read of the shop (offerShopPromotions); where TF Buddy has not got it yet, from the four
 * administrative lists, which a shop account may not read. What the account may not read is left out; `promosLues` tells
 * whether the promotions were read, and `completes` whether the list that was read is whole.
 */
function ep_offer_deals(int $shop): array
{
    $products = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_GET['produits'] ?? ''))), static fn (int $id): bool => $id > 0))), 0, OC_MENU_PRODUCTS);
    $today = date('Y-m-d');
    $kept = static fn (array $p): bool => ($p['activation_mode'] ?? '') !== 'VOUCHER_ONLY' && strtoupper((string) ($p['status'] ?? 'ACTIVE')) === 'ACTIVE';
    $one = offerShopPromotions($shop);
    $toutLu = true;
    if ($one !== null) {
        // The four kinds in one read, whole: nothing more to ask for, and a shop account reads them without managing them.
        [$all, $toutLu] = $one;
        $kinds = ['SCHEDULED_PRODUCT_DISCOUNT' => [], 'BUY_X_GET_Y' => [], 'QUANTITY_PROMOTION' => [], 'BUNDLE_PROMOTION' => []];
        foreach ($all as $p) {
            $type = (string) ($p['promotion_type'] ?? '');
            $id = (int) ($p['id'] ?? 0);
            if ($id > 0 && isset($kinds[$type]) && $kept($p)) { $kinds[$type][$id] = $p; }
        }
        [$promos, $menus, $byKind] = [$kinds['SCHEDULED_PRODUCT_DISCOUNT'], $kinds['BUNDLE_PROMOTION'], ['x' => $kinds['BUY_X_GET_Y'], 'q' => $kinds['QUANTITY_PROMOTION']]];
        $promosLues = $cadeauxLus = true;
    } else {
        // Without that read: the four administrative lists, and what each of them leaves out asked for apart.
        // A shop account reads the promotions that run now; one that manages them also reads those to come.
        $read = tfaParallele(['promos' => '/shops/' . $shop . '/scheduled-product-discounts/active', 'toutes' => '/admin/promotions/scheduled-product-discount?id_shop=' . $shop . '&status=ACTIVE&limit=100',
            'menus' => '/admin/promotions/bundles?id_shop=' . $shop . '&status=ACTIVE&limit=' . OC_MENUS,
            'xy' => '/admin/promotions/buy-x-get-y?id_shop=' . $shop . '&status=ACTIVE&limit=' . OC_MENUS, 'quantite' => '/admin/promotions/quantity?id_shop=' . $shop . '&status=ACTIVE&limit=' . OC_MENUS]);
        $byKind = ['x' => offerPromotions($read['xy'], '/admin/promotions/buy-x-get-y', static fn (array $p): bool => offerSide($p, 'trigger')['product_ids'] + offerSide($p, 'trigger')['category_ids'] !== [] && offerSide($p, 'reward')['product_ids'] + offerSide($p, 'reward')['category_ids'] !== []),
            'q' => offerPromotions($read['quantite'], '/admin/promotions/quantity', static fn (array $p): bool => isset($p['quantity_promotion']) && (isset($p['eligible_product_ids']) || isset($p['eligible_category_ids'])))];
        $menus = $ask = [];
        foreach (array_slice(achListe($read['menus']), 0, OC_MENUS) as $m) {
            $id = (int) ($m['id'] ?? 0);
            if ($id < 1) { continue; }
            if (isset($m['items']) || isset($m['bundle_items']) || isset($m['bundle_promotion']['items'])) { $menus[$id] = $m; } else { $menus[$id] = null; $ask[$id] = '/admin/promotions/bundles/' . $id; }
        }
        foreach ($ask === [] ? [] : tfaParallele($ask) as $id => $d) { $menus[$id] = achObjet($d); }
        $promos = [];
        foreach ([...achListe($read['promos']), ...achListe($read['toutes'])] as $p) {
            if (is_array($p) && $kept($p)) { $promos[(int) ($p['id'] ?? 0)] ??= $p; }
        }
        $promosLues = $read['promos'] !== null || $read['toutes'] !== null;
        $cadeauxLus = $read['xy'] !== null || $read['quantite'] !== null;
    }
    $gifts = $others = $asked = [];
    foreach ($byKind as $from => $L) {
        foreach ($L as $id => $p) { $g = offerGift($p); if (isset($g['non'])) { $others[] = $g; } else { $gifts[] = ['id' => $from . $id] + $g; } }
    }
    foreach ($products as $id) { $asked[$id] = ['/webshop/shops/' . $shop . '/products/' . $id . '/menus?lang_code=fr', dayPlus($today, -1)]; }
    // A condition the offer cannot hold is said apart rather than priced; offerGift() does the same for the gifts.
    foreach ($promos as $id => $p) {
        if (($why = offerCannotHold($p)) !== '') { $others[] = ['nom' => pclTexte($p['name'] ?? '') ?: 'Sans nom', 'non' => $why]; unset($promos[$id]); }
    }
    foreach ($menus as $id => $m) {
        if (is_array($m) && ($why = offerCannotHold($m)) !== '') { $others[] = ['nom' => pclTexte($m['name'] ?? '') ?: 'Menu', 'non' => $why]; $menus[$id] = null; }
    }
    foreach ($menus as $id => $m) {
        if ($m !== null && ($m['activation_mode'] ?? '') !== 'VOUCHER_ONLY' && strtoupper((string) ($m['status'] ?? 'ACTIVE')) === 'ACTIVE' && promotionTargets($m['items'] ?? $m['bundle_items'] ?? $m['bundle_promotion']['items'] ?? null)[1]) { $others[] = ['nom' => pclTexte($m['name'] ?? '') ?: 'Menu', 'non' => 'sur des portions']; }
    }
    $rules = discountRules(array_values($promos));
    foreach (array_diff_key($promos, array_column($rules, null, 'id')) as $p) { $others[] = ['nom' => pclTexte($p['name'] ?? '') ?: 'Sans nom', 'non' => 'forme non reconnue']; }
    // A discount on portions only: its products are sold whole here.
    foreach ($rules as $i => $r) {
        $raw = $promos[$r['id']]['reward_product_ids'] ?? [];
        $whole = promotionTargets(array_filter(is_array($raw) ? $raw : [], static fn ($x): bool => !promotionTargets([$x])[1]))[0];
        if ($whole === [] && $r['c'] === []) { $others[] = ['nom' => $r['nom'], 'non' => $r['p'] !== [] ? 'sur des portions' : 'sans produit']; unset($rules[$i]); } else { $rules[$i]['p'] = $whole; }
    }
    $sets = $asked === [] ? [] : keptReadings('menus', $asked, static fn (mixed $answer): ?array => is_array($answer) && array_is_list($answer) ? $answer : (is_array($answer['data'] ?? null) ? $answer['data'] : null));
    ksort($sets);
    return ['shop' => (string) $shop, 'promos' => array_values($rules), 'autres' => $others, 'promosLues' => $promosLues,
        'cadeaux' => $gifts, 'cadeauxLus' => $cadeauxLus, 'completes' => $toutLu,
        'menus' => array_values(array_filter(array_map(static fn (?array $m): ?array => $m === null ? null : offerMenu($m, $today), $menus))), 'compo' => offerSetMenus($sets)];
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

/** GET /exploitation/offres-client/pdf: the page just written by wr_offer_pdf (`cle`), otherwise the offer as TF Buddy prints it. */
/** The name of the PDF of an offer of this shop: [name, 200, ''], or [null, HTTP code, why it has none]. */
function offerPdfName(int $shop, int $id): array
{
    [$offer, $code, $error] = ocMienne($shop, $id);
    if ($offer === null) { return [null, $code, (string) $error]; }
    if (!$offer['client'] || !$offer['lignes']) { return [null, 422, 'Le PDF demande un client et au moins un produit sur l’offre.']; }
    return [dmFichier('Offre', (string) $id, (string) $offer['client']['nom']) . '.pdf', 200, ''];
}

/** The PDF of an offer of this shop, with its logo: [bytes or null, name, HTTP code, error]. $name: already checked. */
function offerPdf(int $shop, int $id, string $lang, ?string $name = null): array
{
    if ($name === null) {
        [$name, $code, $error] = offerPdfName($shop, $id);
        if ($name === null) { return [null, '', $code, $error]; }
    }
    [$code, $bytes] = tfaBinaire('/offers/' . $id . '/document?lang=' . $lang, 60);
    if ($code !== 200 || !is_string($bytes) || !str_starts_with($bytes, '%PDF')) { return [null, $name, 502, 'TF Buddy ne rend pas le PDF de l’offre (HTTP ' . $code . ').']; }
    return [offerPdfWithLogo($bytes, offerLogo($shop)), $name, 200, ''];
}

function ep_offres_client_pdf(): array
{
    $lang = in_array($_GET['lang'] ?? 'fr', ['fr', 'nl', 'en', 'it', 'pl'], true) ? (string) ($_GET['lang'] ?? 'fr') : 'fr';
    $id = (int) ($_GET['id'] ?? 0);
    [$name, $code, $error] = offerPdfName(ShopDashboard::shop(), $id);
    if ($name === null) { return fileError($code, $error); }
    $key = is_string($_GET['cle'] ?? null) && preg_match('/^[0-9a-f]{32}$/D', $_GET['cle']) ? $_GET['cle'] : '';
    $bytes = $key !== '' ? @file_get_contents(offerPdfFile(ShopDashboard::shop(), $id, $key)) : false;
    if (is_string($bytes) && str_starts_with($bytes, '%PDF')) { sendFile($bytes, 'application/pdf', $name, true); }
    [$bytes, , $code, $error] = offerPdf(ShopDashboard::shop(), $id, $lang, $name);
    if ($bytes === null) { return fileError($code, $error); }
    sendFile($bytes, 'application/pdf', $name, empty($_GET['telecharger']));
}

function offerRoute(string $method, string $path): ?array
{
    return match ($method . ' ' . $path) {
        'GET /exploitation/offres-client' => ep_offres_client(),
        'POST /exploitation/offres-client' => wr_offres_client(),
        'GET /exploitation/offres-client/employes' => ep_offres_client_employes(),
        'GET /exploitation/offres-client/email' => ep_offer_email(ShopDashboard::shop()),
        'GET /exploitation/offres-client/formules' => ep_offer_deals(ShopDashboard::shop()),
        'GET /exploitation/offres-client/pdf' => ep_offres_client_pdf(),
        'POST /exploitation/offres-client/pdf' => wr_offer_pdf(ShopDashboard::shop()),
        'GET /exploitation/offres-client/photo' => ep_offer_photo(),
        'GET /exploitation/promos-magasin/produits' => ep_offer_products(ShopDashboard::shop()),
        'GET /exploitation/promos-magasin/clients' => ep_offer_clients(ShopDashboard::shop()),
        default => null,
    };
}
