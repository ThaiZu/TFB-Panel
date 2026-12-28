<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The addresses of the screens « Les chiffres », and what the analysis needs around its ported rules (analysis.php).
 *
 * A shop account reads its own shop only: the parts of the analysis that compare it with the network answer that the
 * comparison is not there yet.
 */

/** The webshop of the network, opened on this shop. */
const WEBSHOP_ADDRESS = 'https://webshop.atelierby.be/?shop=';

const NO_NETWORK = 'Votre compte ne lit que les ventes de votre magasin.';

/** The products on sale in the shop, with their price and recipe cost. */
function shopCatalogue(int $shop): array
{
    return keptReadings('catalogue', ['c' => ['/shops/' . $shop . '/products/available', date('Y-m-d')]], static fn (array $r): array => array_map(
        static fn (array $l): array => array_intersect_key($l, array_flip(['id', 'product_id', 'id_product', 'id_category', 'portion_size', 'is_divisible', 'portion_price_gross', 'portion_price', 'portion_price_net', 'tax_value_percent', 'tax_val_perc', 'recipe_cost_net'])),
        achListe($r)))['c'] ?? [];
}

function shopName(int $shop): string { return dmMagasin($shop)['nom'] ?? 'Magasin ' . $shop; }

/** What was thrown away on each day: day => lines, null when TF Buddy does not answer. */
function daInvendusJours(int $shop, array $days): array
{
    $periods = []; foreach ($days as $d) { $periods[$d] = [$d, $d]; }
    return array_replace(array_fill_keys($days, null), wasteLines($shop, $periods));
}

/** The last thirteen weeks and their sales by product: [weeks, sales by first day]. */
function lastWeeks(int $shop): array
{
    $weeks = array_slice(apTranches(3), -13); $periods = [];
    foreach ($weeks as [$from, $to]) { $periods[$from] = [$from, $to]; }
    return [$weeks, productSales($shop, $periods, true)];
}

/** The frame of an answer week by week. */
function weekFrame(array $weeks, array $sales): array
{
    return ['tranches' => array_column($weeks, 2), 'bornes' => array_map(static fn ($t) => [$t[0], $t[1]], $weeks), 'jours' => array_map(static fn ($t) => daJours($t[0], $t[1]), $weeks),
        'muettes' => array_keys(array_filter($weeks, static fn ($t) => !isset($sales[$t[0]]))), 'magasins' => 1];
}

/** GET /analyse/produits/magasin?pid=: thirteen weeks of a product. */
function ep_analyse_produit_magasin(int $shop): array
{
    $id = (int) ($_GET['pid'] ?? 0);
    if ($id <= 0) { http_response_code(400); return ['error' => 'produit manquant']; }
    [$weeks, $sales] = lastWeeks($shop); $name = null; $category = ''; $L = [];
    foreach ($weeks as [$from]) {
        $x = $sales[$from][$id] ?? null;
        if ($x !== null) { [$name, $category] = $x; }
        $L[] = isset($sales[$from]) ? round((float) ($x[2] ?? 0), 1) : null;
    }
    $none = array_fill(0, count($weeks), null);
    return ['pid' => $id, 'shop' => $shop, 'nom' => $name ?? 'Produit ' . $id, 'cat' => $category, 'semaines' => weekFrame($weeks, $sales) + ['magasin' => $L, 'reseau' => $none, 'anDernier' => $none], 'prix' => null, 'prixMotif' => NO_NETWORK];
}

/** Is a product line in the asked category or family? */
function inCategory(array $x, string $level, string $name): bool
{
    return ($level === 'categorie' ? $x[1] : daGroupeDe($x[1], svGroupes())) === $name;
}

/** GET /analyse/categories/magasin?niveau=&nom=: thirteen weeks of a category or a family. */
function ep_analyse_categorie_magasin(int $shop): array
{
    $level = ($_GET['niveau'] ?? '') === 'groupe' ? 'groupe' : 'categorie'; $name = trim((string) ($_GET['nom'] ?? ''));
    if ($name === '') { http_response_code(400); return ['error' => 'catégorie manquante']; }
    [$weeks, $sales] = lastWeeks($shop); $V = $Q = $cats = [];
    foreach ($weeks as [$from]) {
        $L = array_filter($sales[$from] ?? [], static fn ($x) => inCategory($x, $level, $name));
        foreach ($L as $x) { if ($level === 'groupe') { $cats[$x[1]] = true; } }
        $V[] = isset($sales[$from]) ? round(array_sum(array_column($L, 3)), 2) : null; $Q[] = isset($sales[$from]) ? round(array_sum(array_column($L, 2)), 1) : null;
    }
    ksort($cats); $none = array_fill(0, count($weeks), null);
    return ['shop' => $shop, 'niveau' => $level, 'nom' => $name, 'groupe' => $level === 'categorie' && isset(svGroupes()[$name]) ? daGroupeDe($name, svGroupes()) : null, 'categories' => array_map('strval', array_keys($cats)),
        'semaines' => weekFrame($weeks, $sales) + ['magasin' => $V, 'reseau' => $none, 'magasinQ' => $Q, 'reseauQ' => $none]];
}

/** GET /dashboard/marketing/qr-codes: the webshop of the shop; the Google addresses are not in TF Buddy. */
function ep_dashboard_qr_codes(int $shop): array
{
    $m = dmMagasin($shop);
    return ['magasin' => ['id' => (string) $shop, 'nom' => $m['nom'] ?? '', 'ville' => trim((string) preg_replace('/^[\d ]+/', '', $m['cpVille'] ?? ''))], 'webshop' => ['url' => WEBSHOP_ADDRESS . $shop], 'google' => null,
        'raison' => 'En construction : TF Buddy ne connaît pas encore la fiche Google de votre magasin.'];
}

/** The figures of the shop; null when the address is not one of them. */
function figureRoute(string $method, string $path): ?array
{
    if ($method !== 'GET') { return null; }
    $s = ShopDashboard::shop(); $notYet = static fn (string $why): array => ['indispo' => true, 'enConstruction' => true, 'motif' => $why];
    return match ($path) {
        '/exploitation/jour' => ep_exploitation_jour($s),
        '/exploitation/periode' => ep_exploitation_periode($s),
        '/exploitation/semaine-jours' => ep_exploitation_semaine_jours($s),
        '/exploitation/rentabilite' => ep_exploitation_rentabilite($s),
        '/exploitation/equipe-heures' => ep_exploitation_equipe_heures($s),
        '/exploitation/canaux' => ep_exploitation_canaux($s),
        '/exploitation/canaux-mois' => ep_exploitation_canaux_mois($s),
        '/exploitation/invendus', '/exploitation/invendus/detail' => ep_exploitation_invendus($s),
        '/exploitation/temps-morts' => ep_temps_morts(),
        '/ventes/stats' => ep_ventes_stats($s),
        '/ventes/promotions' => ep_ventes_promotions($s),
        '/ventes/semaines' => ep_ventes_semaines($s),
        '/ventes/mensuel' => ep_ventes_mensuel($s),
        '/ventes/stock' => ep_ventes_stock($s),
        '/stores/perf' => ep_stores_perf($s),
        '/plan' => ep_plan($s),
        '/production/flux/suivi' => ep_production_suivi($s),
        '/analyse/developpement/magasin' => ep_analyse_developpement_magasin(),
        '/analyse/produits/magasin' => ep_analyse_produit_magasin($s),
        '/analyse/categories/magasin' => ep_analyse_categorie_magasin($s),
        '/analyse/categories/journee' => $notYet('TF Buddy ne donne pas encore les ventes d’un produit heure par heure.'),
        '/dashboard/analyse/periode' => ep_dashboard_analyse_periode(),
        '/dashboard/analyse/mois' => ep_dashboard_analyse_mois(),
        '/dashboard/analyse/jours' => ep_dashboard_analyse_jours(),
        '/dashboard/analyse/reseau' => $notYet(NO_NETWORK),
        '/dashboard/analyse/document' => ep_dashboard_analyse_document(),
        '/dashboard/marketing/qr-codes' => ep_dashboard_qr_codes($s),
        default => null,
    };
}
