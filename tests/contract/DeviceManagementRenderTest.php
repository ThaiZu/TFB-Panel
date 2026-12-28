<?php
require getenv('TFB_PANEL_TEST_AUTOLOAD') ?: dirname(__DIR__,2).'/public/vendor/autoload.php';
$root = dirname(__DIR__,2);
$twig = new Twig\Environment(new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['layouts/base.twig'=>'<html><body>{% block page_heading %}{% endblock %}{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>']),
    new Twig\Loader\FilesystemLoader($root.'/views'),
]), ['strict_variables'=>true, 'autoescape'=>'html']);
foreach (['pl','en','fr','nl','it'] as $lang) {
    $translations = json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/shop.json'), true, 512, JSON_THROW_ON_ERROR);
    $html = $twig->render('shop/devices.twig', ['root'=>'/panel','csrf'=>'<test-token>','asset_version'=>'test','translations'=>$translations]);
    if (!str_contains($html, 'data-print-assignments') || !str_contains($html, 'data-devices') || !str_contains($html,'/panel/assets/js/shop-devices.js?v=test')) throw new RuntimeException('Missing device form');
    if (str_contains($html, 'data-csrf="<test-token>"')) throw new RuntimeException('CSRF attribute must be escaped');
    $dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
    if ($xpath->query('//form[@data-type]//select[@required]')->length !== 6 || $xpath->query('//p[@role="status"]')->length !== 1) throw new RuntimeException('Form accessibility contract');
    foreach (['product_label','webshop_order','recipe_ticket','order_list','order_product_list','pickup_list'] as $type) {
        if ($xpath->query('//form[@data-type="'.$type.'"]//label[@for="device-'.$type.'"]')->length !== 1) throw new RuntimeException('Missing print type');
    }
    if ($lang === 'pl' && getenv('PANEL_PRINT_HTML')) file_put_contents(getenv('PANEL_PRINT_HTML'), $html);
    $nav = json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/page_components.json'), true, 512, JSON_THROW_ON_ERROR);
    if (empty($nav['od_title'])) throw new RuntimeException('Missing navigation translation');
}
$dispatcher = FastRoute\simpleDispatcher(require $root.'/core/Routes/routes.php');
foreach ([['GET','/shops/devices','index'],['GET','/ajax/shops/devices','data'],['PUT','/ajax/shops/devices','data']] as [$verb,$url,$method]) {
    $match = $dispatcher->dispatch($verb,$url);
    if ($match[0] !== FastRoute\Dispatcher::FOUND || $match[1]['controller'] !== App\User\Controllers\Shop\DeviceManagementController::class || $match[1]['method'] !== $method) throw new RuntimeException('Device management route');
}
if ($dispatcher->dispatch('DELETE','/ajax/shops/devices')[0] !== FastRoute\Dispatcher::METHOD_NOT_ALLOWED) throw new RuntimeException('No destructive route');
echo "PASS: device management rendering in five languages, escaping and routes\n";
