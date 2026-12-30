<?php
/**
 * L'écran Analyse › Tous les produits pour tests/browser/analysis-counter-orders.cjs : le vrai code de l'analyse
 * (services/ShopDashboard/analysis.php) et le vrai écran (public/assets/js/shop-dashboard/analysis.js), sur une page
 * d'essai. Les réponses de TF Buddy sont des exemples, et aucun client n'y est nommé.
 * Lancé avec : php -S 127.0.0.1:<port> tests/fixtures/analysis-panel.php, et pour cette machine seulement.
 */
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(404); exit; }
$root = dirname(__DIR__, 2);
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($path, '/assets/')) {
    $file = realpath($root . '/public' . $path);
    if (!$file || !str_starts_with($file, $root . '/public/assets/')) { http_response_code(404); exit; }
    header('Content-Type: ' . (['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'woff2' => 'font/woff2'][pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    readfile($file); exit;
}
ini_set('display_errors', '1');
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) { require_once $root . '/services/ShopDashboard/' . $class . '.php'; }
// Sous /ajax-muet, TF Buddy ne répond pas sur les commandes : ses lectures sont gardées à part de celles de /ajax.
$sansCommandes = str_starts_with($path, '/ajax-muet/');
if ($sansCommandes) { $path = substr($path, 10); }
if (!defined('API_BASE_URL')) { define('API_BASE_URL', 'https://api.test/' . getenv('ANALYSIS_RUN') . ($sansCommandes ? '/muet' : '')); }
if (!defined('ROOT')) { define('ROOT', '/panel'); }

/** Les produits de l'exemple : [id, nom, famille, catégorie, pièces par jour, prix TTC, coût de la recette, pièces commandées par semaine]. */
const EXAMPLE_PRODUCTS = [
    [1, 'Club', 'Traiteur', 'Sandwiches garnis', 22.6, 5.69, 1.55, 0],
    [2, 'Italien', 'Traiteur', 'Sandwiches garnis', 13.4, 6.09, 2.07, 0],
    [3, 'Plateau Raclette - Classique', 'Traiteur', 'Plateaux', 1.2, 39.00, 14.80, 7.0],
    [4, 'Américain Maison', 'Traiteur', 'Sandwiches garnis', 8.1, 6.10, 2.00, 0],
    [5, 'Cougnou - Sucre', 'Boulangerie', 'Pains de fête', 4.4, 7.50, 2.30, 22.0],
    [6, 'Pain gris 800 g', 'Boulangerie', 'Pains', 31.0, 3.20, 0.92, 1.0],
    [7, 'Galette Frangipane', 'Pâtisserie', 'Galettes', 2.6, 24.90, 8.40, 12.0],
    [8, 'Éclair au chocolat', 'Pâtisserie', 'Pâtisseries', 9.3, 3.40, 1.10, 0],
];

final class ExampleApi extends App\User\Core\ApiClient
{
    public function __construct() {}

    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        $answer = $this->answer($endpoint);
        return ['code' => $answer === null ? 404 : 200, 'type' => 'application/json', 'data' => $answer];
    }

    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $e): array { $r = $this->exchange('GET', $e); return ['success' => $r['code'] === 200, 'code' => $r['code'], 'data' => $r['data']]; }, $endpoints);
    }

    private function answer(string $endpoint): ?array
    {
        parse_str((string) parse_url($endpoint, PHP_URL_QUERY), $q);
        // Sous /ajax-muet, TF Buddy ne répond pas sur les commandes : l'écran sans la répartition.
        if (!empty($GLOBALS['sansCommandes']) && str_contains($endpoint, '/client-orders')) { return null; }
        $path = (string) parse_url($endpoint, PHP_URL_PATH);
        if ($path === '/shops/3') { return ['id' => 3, 'name' => 'Atelier by Max - Halle', 'email' => 'halle@example.be', 'street' => 'rue du Four', 'street_num' => '1', 'zip' => '1500', 'city' => 'Halle']; }
        if ($path === '/shops/3/products/available') {
            return ['data' => array_map(static fn (array $p): array => ['id' => $p[0], 'name' => $p[1], 'category_name' => $p[3],
                'portion_price_gross' => $p[5], 'portion_price_net' => round($p[5] / 1.06, 6), 'tax_value_percent' => 6, 'recipe_cost_net' => $p[6]], EXAMPLE_PRODUCTS)];
        }
        if ($path === '/shops/3/statistics/sales/product-category-groups') { return ['data' => $this->sales($q['date_from'] ?? '', $q['date_to'] ?? '')]; }
        if ($path === '/shops/3/client-orders') { return $this->orders($q['date_from'] ?? '', $q['date_to'] ?? ''); }
        return null;
    }

    /** Les ventes d'une tranche : chaque produit, ses pièces et son chiffre, du jour au jour. */
    private function sales(string $from, string $to): array
    {
        $days = max(1, (int) round((strtotime($to) - strtotime($from)) / 86400) + 1);
        $out = [];
        foreach (EXAMPLE_PRODUCTS as [$id, $name, $family, $category, $perDay, $price, $cost]) {
            $pieces = round($perDay * $days, 1);
            if ($pieces <= 0) { continue; }
            $out[] = ['product_id' => $id, 'product_name' => $name, 'group_name' => $family, 'category_name' => $category,
                'sold_qty' => $pieces, 'sales_value' => round($pieces * $price, 2), 'sales_net' => round($pieces * $price / 1.06, 2),
                'total_cost' => round($pieces * $cost, 2), 'margin_status' => $id === 4 ? 'COST_INCOMPLETE' : 'COMPLETE'];
        }
        return $out;
    }

    /** Les commandes remises de la période : une par semaine et par produit commandé ; aucun client n'y est nommé. */
    private function orders(string $from, string $to): ?array
    {
        $out = []; $n = 0;
        for ($day = $from; $day <= $to; $day = date('Y-m-d', strtotime($day . ' +7 day'))) {
            $lines = [];
            foreach (EXAMPLE_PRODUCTS as [$id, $name, , , , , , $perWeek]) {
                if ($perWeek > 0) { $lines[] = ['id_product' => $id, 'name' => $name, 'quantity' => $perWeek]; }
            }
            if (!$lines) { continue; }
            $n++;
            // Le nom tenu par TF Buddy est là pour montrer que l'analyse ne le garde ni ne l'écrit nulle part.
            $out[] = ['id' => 5000 + $n, 'id_shop' => 3, 'id_order_status' => 3, 'order_status' => 'picked_up', 'client' => ['name' => 'Secretnom', 'surname' => 'Secretprenom'],
                'pick_up_datetime' => $day . ' 11:00:00', 'issuing_timestamp' => $day . ' 11:05:00', 'id_transaction' => 9000 + $n, 'products' => $lines];
        }
        return $out === [] ? null : $out;
    }
}

$GLOBALS['sansCommandes'] = $sansCommandes;
$api = new ExampleApi();
if (str_starts_with($path, '/ajax/')) {
    \App\User\Services\ShopDashboard\ShopDashboard::open($api, 3, null);
    // Le document écrit lui-même sa réponse (dmSortie) ; les autres sont du JSON.
    $json = !str_ends_with($path, '/document');
    if ($json) { header('Content-Type: application/json'); }
    $answer = \App\User\Services\ShopDashboard\ShopDashboard::handle('GET', substr($path, 5));
    if ($json) { echo json_encode($answer, JSON_UNESCAPED_UNICODE); }
    exit;
}
if ($path !== '/' && $path !== '/analyse') { http_response_code(404); exit; }
header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Analyse — Tous les produits</title>'
    . '<link rel="stylesheet" href="/assets/css/shop-dashboard/dashboard.css">'
    . '<style>body{margin:0;background:var(--fond,#F7F4EF)}#sd{padding:22px 26px}</style></head><body>'
    . '<div id="sd"><div data-sd-screen></div></div>'
    . '<script>window.DashTfb={fetch:(u,o)=>fetch(u,o)};</script>'
    . '<script src="/assets/js/shop-dashboard/columns.js"></script>'
    . '<script src="/assets/js/shop-dashboard/analysis.js"></script>'
    . '<script>document.querySelector("[data-sd-screen]").appendChild(window.DashAnalyse.racine(3,{apiBase:location.search.includes("muet")?"/ajax-muet/ajax":"/ajax"}));'
    . 'window.DashAnalyse.ouvrir({onglet:"tous"});</script></body></html>';
