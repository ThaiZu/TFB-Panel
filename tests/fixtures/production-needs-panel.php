<?php
/**
 * L'écran Production › Ventes et commandes pour tests/browser/production-columns.cjs : le vrai calcul
 * (services/ShopDashboard/production_needs.php) et le vrai écran (public/assets/js/shop-dashboard/production-needs.js),
 * sur une page d'essai. Les réponses de TF Buddy sont des exemples, et aucun client n'y est nommé.
 * Lancé avec : php -S 127.0.0.1:<port> tests/fixtures/production-needs-panel.php, et pour cette machine seulement.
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
if (!defined('API_BASE_URL')) { define('API_BASE_URL', 'https://api.test/' . getenv('NEEDS_RUN')); }
if (!defined('ROOT')) { define('ROOT', '/panel'); }

/** Les produits de l'exemple : [id, nom, famille, catégorie, pièces un jour ordinaire, jetées par semaine, pièces commandées par jour]. */
const EXAMPLE_PRODUCTS = [
    [1, 'Pain gris 800 g', 'Boulangerie', 'Pains', 62.0, 9.0, 1.0],
    [2, 'Baguette', 'Boulangerie', 'Pains', 48.0, 14.0, 0.0],
    [3, 'Cougnou - Sucre', 'Boulangerie', 'Pains de fête', 7.0, 1.0, 6.0],
    [4, 'Croissant', 'Viennoiserie', 'Viennoiseries', 95.0, 22.0, 2.0],
    [5, 'Pain au chocolat', 'Viennoiserie', 'Viennoiseries', 71.0, 16.0, 1.0],
    [6, 'Éclair au chocolat', 'Pâtisserie', 'Pâtisseries', 18.0, 3.0, 0.0],
    [7, 'Galette Frangipane', 'Pâtisserie', 'Galettes', 4.0, 0.0, 3.0],
    [8, 'Club', 'Traiteur', 'Sandwiches garnis', 23.0, 2.0, 0.0],
    [9, 'Plateau Raclette - Classique', 'Traiteur', 'Plateaux', 1.0, 0.0, 2.0],
];

final class ExampleApi extends App\User\Core\ApiClient
{
    public function __construct() {}

    /** Le jour de la semaine pèse sur les ventes : le samedi est gros, le dimanche est fermé. */
    private function weight(string $day): float
    {
        return [1 => 0.9, 2 => 0.95, 3 => 1.0, 4 => 1.0, 5 => 1.15, 6 => 1.45, 7 => 0.0][(int) date('N', strtotime($day))];
    }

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
        $path = (string) parse_url($endpoint, PHP_URL_PATH);
        if ($path === '/shops/3') { return ['id' => 3, 'name' => 'Atelier by Max - Halle']; }
        if (str_contains($path, '/statistics/sales/product-category-groups')) {
            $day = (string) ($q['date_from'] ?? ''); $w = $this->weight($day);
            if ($w <= 0) { return null; }                       // fermé : TF Buddy répond 404
            $lines = [];
            foreach (EXAMPLE_PRODUCTS as [$id, $nom, $fam, $cat, $jour]) {
                $n = round($jour * $w * (1 + (($id * 7 + (int) date('j', strtotime($day))) % 9 - 4) / 100), 1);
                if ($n > 0) { $lines[] = ['product_id' => $id, 'product_name' => $nom, 'group_name' => $fam, 'category_name' => $cat, 'sold_qty' => $n, 'full_product_equivalent' => $n]; }
            }
            return ['data' => $lines];
        }
        if (str_contains($path, '/products/waste')) {
            $du = (string) ($q['date_from'] ?? ''); $au = (string) ($q['date_to'] ?? '');
            $semaines = max(1.0, (strtotime($au) - strtotime($du)) / 604800);
            $out = [];
            foreach (EXAMPLE_PRODUCTS as [$id, $nom, , $cat, , $jetes]) {
                if ($jetes > 0) { $out[] = ['id_product' => $id, 'product_name' => $nom, 'category_name' => $cat, 'waste_qty' => round($jetes * $semaines, 1)]; }
            }
            return ['products' => $out];
        }
        if (str_contains($path, '/client-orders')) {
            $du = (string) ($q['date_from'] ?? ''); $au = (string) ($q['date_to'] ?? '');
            $orders = []; $n = 0;
            for ($d = $du; $d <= $au; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                if ($this->weight($d) <= 0) { continue; }
                $lignes = [];
                foreach (EXAMPLE_PRODUCTS as [$id, $nom, , , , , $cmd]) {
                    if ($cmd > 0) { $lignes[] = ['id_product' => $id, 'name' => $nom, 'quantity' => (string) $cmd]; }
                }
                $orders[] = ['id' => ++$n, 'id_shop' => 3, 'id_order_status' => 1, 'order_status' => 'new', 'accepting_timestamp' => date('Y-m-d', strtotime($d . ' -2 days')) . ' 10:00:00',
                    'pick_up_datetime' => $d . ' 09:00:00', 'id_transaction' => 500 + $n, 'client' => ['name' => 'Secretnom', 'surname' => 'Secretprenom'], 'products' => $lignes];
            }
            return $orders;
        }
        return null;
    }
}

if (str_starts_with($path, '/ajax/')) {
    App\User\Services\ShopDashboard\ShopDashboard::open(new ExampleApi(), 3, null);
    $answer = App\User\Services\ShopDashboard\ShopDashboard::handle('GET', substr($path, 5));
    if (str_ends_with($path, '/document')) { exit; }            // dmSortie a déjà écrit la réponse
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($answer === null ? ['error' => 'inconnu'] : $answer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if ($path !== '/') { http_response_code(404); exit; }
header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Production — Ventes et commandes</title>'
    . '<link rel="stylesheet" href="/assets/css/shop-dashboard/dashboard.css">'
    . '<link rel="stylesheet" href="/assets/css/shop-dashboard/panel.css">'
    . '<style>body{margin:0;background:var(--fond,#F7F4EF)}#sd{padding:22px 26px}</style></head><body>'
    . '<div id="sd"><div data-sd-screen></div></div>'
    . '<script>(function(){var esc=function(s){return String(s==null?"":s).replace(/[&<>"\']/g,function(c){return {"&":"&amp;","<":"&lt;",">":"&gt;","\\"":"&quot;","\'":"&#39;"}[c];});};'
    . 'window.DashTfb={esc:esc,fetch:function(u,o){return fetch(u,o);},entetes:function(){return Promise.resolve({});},'
    . 'client:function(st){return {esc:esc,entetes:function(){return Promise.resolve({});},'
    . 'get:function(p,prm){return fetch(st.api+p+"?"+new URLSearchParams(prm||{}).toString(),{headers:{Accept:"application/json"}}).then(function(r){return r.json();});},'
    . 'attente:function(t){return "<div class=\\"cai-vide card\\">"+esc(t)+"</div>";},'
    . 'refus:function(t){return "<section class=\\"card cai-refus\\"><p>"+esc(t)+"</p></section>";}};}};'
    . 'window.DashDoc={ouvrir:function(){},telecharger:function(){},_nomDe:function(){return "x";}};})();</script>'
    . '<script src="/assets/js/shop-dashboard/columns.js"></script>'
    . '<script src="/assets/js/shop-dashboard/production-needs.js"></script>'
    . '<script>document.querySelector("[data-sd-screen]").appendChild(window.DashBesoins.racine(3,{apiBase:"/ajax"}));</script></body></html>';
