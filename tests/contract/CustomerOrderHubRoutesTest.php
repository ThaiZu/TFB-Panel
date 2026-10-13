<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
$root = dirname(__DIR__, 2);
$dispatcher = FastRoute\simpleDispatcher(function (FastRoute\RouteCollector $r) use ($root) {
    foreach (['Client/OrderRoutes.php', 'Franchise/FranchiseRoutes.php', 'Franchise/DeliveryRoutes.php'] as $route) (require $root . '/core/Routes/' . $route)($r);
});
$expected = [
    ['GET', '/client-orders', 'dashboard'], ['GET', '/client-orders/new', 'newOrder'],
    ['GET', '/client-orders/manage', 'manage'],
    ['GET', '/ajax/client-orders/17/editor', 'getEditorById'],
    ['GET', '/ajax/client-orders/17', 'getById'],
    ['GET', '/ajax/client-orders/editor-options', 'editorOptions'],
    ['GET', '/franchise/dashboard', 'redirectToHub'], ['GET', '/franchise/preparation', 'redirectToHub'],
    ['GET', '/client-orders/settings', 'settings'], ['POST', '/client-orders/settings', 'saveSettings'],
    ['GET', '/client-orders/production-sheet', 'productionSheet'], ['GET', '/client-orders/completion-batch', 'batchSheet'],
    ['GET', '/client-orders/route-production-sheet', 'routeProductionSheet'], ['GET', '/client-orders/route-production-sheet/pdf', 'routeProductionSheetPdf'],
    ['GET', '/client-orders/route-office-production-sheet', 'routeOfficeProductionSheet'], ['GET', '/client-orders/route-office-production-sheet/pdf', 'routeOfficeProductionSheetPdf'],
    ['GET', '/client-orders/route-office-production-list', 'routeOfficeProductionList'], ['GET', '/client-orders/route-office-production-list/pdf', 'routeOfficeProductionListPdf'],
    ['GET', '/client-orders/17/completion-sheet', 'completionSheet'], ['POST', '/client-orders/17/preparation-status', 'transition'],
    ['GET', '/client-orders/delivery-routes', 'index'], ['POST', '/client-orders/delivery-routes', 'save'],
    ['GET', '/client-orders/delivery-routes/print', 'printPlan'],
    ['POST', '/franchise/orders/17/preparation-status', 'transition'], ['PATCH', '/ajax/client-orders/17', 'update'],
];
foreach ($expected as [$verb, $path, $method]) {
    $match = $dispatcher->dispatch($verb, $path);
    if ($match[0] !== FastRoute\Dispatcher::FOUND || $match[1]['method'] !== $method) throw new RuntimeException("Invalid route $verb $path");
}
if ($dispatcher->dispatch('GET', '/client-orders/17/preparation-status')[0] !== FastRoute\Dispatcher::METHOD_NOT_ALLOWED) throw new RuntimeException('Read must not mutate preparation');
echo 'PASS: ' . count($expected) . " customer order routing checks\n";
