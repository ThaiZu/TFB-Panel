<?php
/** Commande automatique SL Food : éteinte par défaut, allumée en TEST seulement, dates, lignes, page et textes. */
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/functions.php';
require_once $root . '/core/AutoReplenishment.php';
require_once $root . '/services/Order/AutoReplenishmentService.php';
require_once $root . '/controllers/Material/AutoReplenishmentController.php';
use App\User\Controllers\Material\AutoReplenishmentController;
use App\User\Core\AutoReplenishment;
use App\User\Models\RequisitionItemModel;
use App\User\Services\AutoReplenishmentService;
$check = function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };

// 1. L'interrupteur : même règle que le nouveau tableau de bord.
putenv('PANEL_AUTO_REPLENISHMENT'); unset($_ENV['PANEL_AUTO_REPLENISHMENT']);
$dir = sys_get_temp_dir() . '/panel-auto-' . bin2hex(random_bytes(6));
mkdir($dir . '/config', 0700, true);
$check(!AutoReplenishment::enabled('panel', $dir), 'Éteint par défaut');
touch($dir . '/' . AutoReplenishment::MARKER);
$check(AutoReplenishment::enabled('panel', $dir), 'Le fichier repère allume');
$check(!AutoReplenishment::enabled('pwa', $dir), 'Jamais dans l’application téléphone');
putenv('PANEL_AUTO_REPLENISHMENT=0');
$check(!AutoReplenishment::enabled('panel', $dir), '=0 gagne sur le fichier');
unlink($dir . '/' . AutoReplenishment::MARKER);
putenv('PANEL_AUTO_REPLENISHMENT=1');
$check(AutoReplenishment::enabled('panel', $dir), '=1 allume');
putenv('PANEL_AUTO_REPLENISHMENT=yes');
$check(!AutoReplenishment::enabled('panel', $dir), 'Toute autre valeur reste éteinte');
putenv('PANEL_AUTO_REPLENISHMENT'); rmdir($dir . '/config'); rmdir($dir);
$check(str_contains((string)file_get_contents($root . '/.gitignore'), '/' . AutoReplenishment::MARKER), 'Le fichier repère ne se commite pas');
$check(str_contains(file_get_contents($root . '/.github/workflows/deploy-test.yml'), 'touch ' . AutoReplenishment::MARKER), 'TEST allume l’onglet');
$check(!str_contains(file_get_contents($root . '/.github/workflows/deploy-production.yml'), AutoReplenishment::MARKER), 'La production ne l’allume pas');

// 2. Les dates : règle de l'assistant (date ≥ maintenant + délai), dernier moment = lendemain − délai − 1 min.
$monday = new DateTimeImmutable('2027-01-11 10:00');
$s = AutoReplenishmentService::schedule($monday, [1, 4], 48, 3);
$check(array_column($s, 'date') === ['2027-01-14', '2027-01-18', '2027-01-21'], 'Lundi 10:00 + 48 h : jeudi, lundi, jeudi');
$check($s[0]['cutoff'] === '2027-01-12 23:59', 'Jeudi se valide jusqu’à mardi 23:59 avec 48 h de délai');
$check(AutoReplenishmentService::schedule(new DateTimeImmutable('2027-01-13 00:00'), [1, 4], 48, 1)[0]['date'] === '2027-01-18', 'Mercredi 00:00 : jeudi n’est plus possible');
$check(AutoReplenishmentService::schedule($monday, [], 48, 3) === [] && AutoReplenishmentService::schedule($monday, [9], 0, 3) === [], 'Sans jour valable, pas de calendrier');
$check(AutoReplenishmentService::schedule($monday, [1], 0, 1)[0]['date'] === '2027-01-11', 'Sans délai, aujourd’hui compte');
$check(AutoReplenishmentService::daysBetween('2027-01-14', '2027-01-18') === 4, 'Jeudi → lundi = 4 jours');

// 3. Les lignes : en cartons, arrondies au carton supérieur, matières inactives écartées.
$item = fn(array $over) => RequisitionItemModel::fromArray(array_replace([
    'id_material' => 1, 'material_name' => 'Croissant', 'id_category' => 2, 'category_name' => 'Viennoiserie', 'usage_period' => 48,
    'forecasted_usage' => 60, 'in_stock_quantity' => 24, 'minimum_quantity' => 12, 'qty_to_order' => 50, 'in_order' => 0, 'id_unit' => 5, 'unit_name' => 'szt',
    'supplier_product_active' => true, 'catalog_position_id' => 7, 'supplier_sku' => 'SL-1',
], $over), [], new App\User\Models\MaterialPackExtendedModel(['id' => 3, 'id_material' => 1, 'package_size_in_base_unit' => 12, 'pack_price_net' => 9.6]));
$lines = AutoReplenishmentService::lines([
    $item([]),
    $item(['id_material' => 2, 'material_name' => 'Ancien produit', 'supplier_product_active' => false]),
    $item(['id_material' => 3, 'material_name' => 'Assez', 'qty_to_order' => 0]),
]);
$check(count($lines) === 2, 'La matière inactive chez SL Food est écartée');
$check($lines[0]['id_material'] === 1 && $lines[1]['id_material'] === 3, 'Les matières à commander passent en premier');
$first = $lines[0];
$check($first['has_pack'] && $first['need'] === 50.0 && $first['proposed'] === 5 && $first['pack_size'] === 12.0, 'Besoin 50 pièces en emballages de 12 → 5 emballages');
$check($first['stock'] === 24.0 && $first['forecast'] === 60.0 && $first['minimum'] === 12.0, 'Stock, consommation et minimum restent en pièces');
// Toujours arrondi au-dessus, sans être trompé par le bruit des nombres à virgule.
foreach ([[0, 12, 0], [-3, 12, 0], [1, 12, 1], [12, 12, 1], [12.01, 12, 2], [36, 12, 3], [0.1 + 0.2, 0.3, 1], [24.5, 24, 2], [10000.5, 10000, 2]] as [$p, $size, $packs]) {
    $check(AutoReplenishmentService::packsFor((float)$p, (float)$size) === $packs, "$p pièces en emballages de $size → $packs");
}
$check($first['pack_price_net'] === 9.6 && $first['catalog_position_id'] === 7 && $first['supplier_sku'] === 'SL-1', 'Prix et références du carton pour l’envoi');
$bare = AutoReplenishmentService::lines([RequisitionItemModel::fromArray(['id_material' => 4, 'material_name' => 'Vrac', 'qty_to_order' => 2.5, 'base_unit_price_net' => 3])])[0];
$check(!$bare['has_pack'] && $bare['proposed'] === 3 && $bare['pack_price_net'] === 3.0, 'Sans emballage : unités arrondies au-dessus, prix unitaire');
$check($lines[1]['proposed'] === 0, 'Rien à commander : 0');

// 4. La route et l'écran : 404 éteint, la page et ses données allumé.
$dispatcher = FastRoute\simpleDispatcher(require $root . '/core/Routes/routes.php');
$match = $dispatcher->dispatch('GET', '/material-orders/auto');
$check($match[0] === FastRoute\Dispatcher::FOUND && $match[1]['controller'] === AutoReplenishmentController::class && $match[1]['method'] === 'index', 'Route /material-orders/auto');

class AutoServiceFixture extends AutoReplenishmentService {
    public int $calls = 0;
    public function __construct() {}
    public function build(?int $supplierId, DateTimeImmutable $now): array { $this->calls++; return ['supplier' => ['id' => 9, 'name' => 'SL Food'], 'lines' => []]; }
}
class AutoControllerFixture extends AutoReplenishmentController {
    public array $rendered = [];
    public function view($name, $data = []) { $this->rendered = [$name, $data]; }
}
define('ROOT', '/panel'); define('SHARED_FILES_URL', '/shared'); define('APP_CURRENCY_SYMBOL', '€'); define('THEME_CONFIG_PATH', '/tmp/no-theme-fixture');
GlobalRegistry::set('lang_code', 'fr'); GlobalRegistry::set('appMode', 'panel');
chdir($root . '/public'); // les vues se lisent depuis public/, comme sur le serveur
$service = new AutoServiceFixture();
$controller = new AutoControllerFixture($service);
putenv('PANEL_AUTO_REPLENISHMENT=0');
ob_start(); $controller->index(); ob_end_clean();
$check($service->calls === 0 && http_response_code() === 404, 'Éteint : 404 sans appel à TF Buddy');
putenv('PANEL_AUTO_REPLENISHMENT=1');
$_GET = ['supplier' => '9'];
$controller->index();
$check($service->calls === 1 && $controller->rendered[0] === 'order/auto_replenishment' && $controller->rendered[1]['auto']['supplier']['id'] === 9, 'Allumé : la page reçoit la proposition');
$check(preg_match('/^[0-9a-f]{12}$/', $controller->rendered[1]['autoAssets']['js'] ?? '') === 1, 'Le script porte sa version');

// 5. Le rendu complet : onglet dans les commandes fournisseurs, données lisibles par le script, sans HTML injecté.
$data = ['auto' => ['supplier' => ['id' => 9, 'name' => '</script><b>SL'], 'today' => '2027-01-11', 'schedule' => [], 'lines' => []], 'autoAssets' => ['css' => 'x', 'js' => 'y']];
ob_start(); (new App\User\Controllers\Controller())->view('order/auto_replenishment', $data); $html = ob_get_clean();
$check(str_contains($html, 'id="ar-root"') && str_contains($html, '/material-orders/auto"') && str_contains($html, 'mo-test-tag'), 'Page et onglet TEST rendus');
$check(!str_contains($html, '</script><b>SL'), 'Le nom du fournisseur ne casse pas le bloc de données');
$dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
$json = json_decode($dom->getElementById('ar-data')->textContent, true);
$check(($json['supplier']['name'] ?? '') === '</script><b>SL', 'Les données arrivent entières au script');
$text = json_decode($dom->getElementById('ar-text')->textContent, true);
$check(($text['auto_validate'] ?? '') !== '' && !isset($text['pending_orders']), 'Seuls les textes auto_ partent au script');
putenv('PANEL_AUTO_REPLENISHMENT=0');
ob_start(); (new App\User\Controllers\Controller())->view('order/auto_replenishment', $data); $off = ob_get_clean();
$check(!str_contains($off, '/material-orders/auto"'), 'Éteint : pas d’onglet');
putenv('PANEL_AUTO_REPLENISHMENT');

// 6. Chaque texte du script existe dans les cinq langues, et le menu de TEST a son libellé.
$js = file_get_contents($root . '/public/assets/js/material-orders/auto-replenishment.js');
preg_match_all("~\\bt\\('([a-z_]+)'[,)]~", $js, $m);
// Clés composées dans le script (messages d'état, erreurs du service) et clés lues par les gabarits.
$keys = array_unique(array_merge($m[1], ['msg_low', 'msg_high', 'msg_ok', 'unit_szt', 'unit_opak', 'unit_kpl', 'unit_para', 'unit_but', 'unit_kart', 'unit_worek', 'unit_rolka', 'no_central_supplier', 'no_delivery_days', 'load_error', 'tab', 'test_tag', 'title', 'noscript']));
$check(count($keys) > 60, 'Les textes du script sont trouvés');
foreach (['fr', 'nl', 'pl', 'en', 'it'] as $lang) {
    $t = json_decode(file_get_contents("$root/public/resources/lang/page/$lang/order.json"), true, 512, JSON_THROW_ON_ERROR);
    foreach ($keys as $key) $check(trim($t['auto_' . $key] ?? '') !== '', "Texte manquant en $lang : auto_$key");
    $p = json_decode(file_get_contents("$root/public/resources/lang/page/$lang/page_components.json"), true, 512, JSON_THROW_ON_ERROR);
    $check(trim($p['pdb_so_auto'] ?? '') !== '', "Libellé de menu manquant en $lang");
}

preg_match_all("~: '(unit_[a-z]+)'~", $js, $u);
$check(array_diff(array_unique($u[1]), $keys) === [], 'Chaque unité traduite a son texte');
$fr = json_decode(file_get_contents("$root/public/resources/lang/page/fr/order.json"), true);
$check($fr['auto_unit_szt'] === 'pièces', 'szt s’affiche « pièces » en français');

echo "PASS: commande automatique SL Food — interrupteur TEST, dates, lignes, page et textes en 5 langues\n";
