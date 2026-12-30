<?php
use App\User\Controllers\Franchise\ShopDashboardController;
use App\User\Controllers\Franchise\ShopFiguresController;
use FastRoute\RouteCollector;

return function (RouteCollector $r): void {
    $r->addRoute('GET', '/ajax/shop-dashboard/dashboard/{module:preparation|production}/document', ['controller' => ShopDashboardController::class, 'method' => 'document']);
    $r->addRoute(['GET', 'POST', 'PATCH', 'DELETE'], '/ajax/shop-dashboard/dashboard/{path:[a-z/-]+}', ['controller' => ShopDashboardController::class, 'method' => 'data']);
    $r->addRoute(['GET', 'POST', 'PATCH', 'DELETE'], '/ajax/shop-dashboard/exploitation/{path:[a-z/-]+}', ['controller' => ShopDashboardController::class, 'method' => 'offers']);
    $r->addRoute('GET', '/ajax/shop-dashboard/{area:ventes|analyse|stores|production|pwa|fidelite}/{path:[a-z/-]+}', ['controller' => ShopDashboardController::class, 'method' => 'figures']);
    $r->addRoute('GET', '/ajax/shop-dashboard/plan', ['controller' => ShopDashboardController::class, 'method' => 'yearPlan']);
    foreach (['/statistics/week' => 'week', '/statistics/month' => 'month', '/statistics/year' => 'year', '/statistics/idle-times' => 'idle',
        '/products/growth' => 'growth', '/analysis/products' => 'analysis', '/marketing/qr-codes' => 'qrCodes',
        '/production/sales-orders' => 'productionNeeds', '/tasks/today' => 'tasks', '/tasks/action-plan' => 'actionPlan', '/statistics/briefing' => 'briefing',
        '/clients/loyalty' => 'loyalty', '/clients/cards' => 'loyaltyCards', '/products/promotions' => 'promotions', '/team/absences' => 'absences', '/team/rotations' => 'rotations',
        '/team/bonus' => 'bonuses', '/finance/cash' => 'cash', '/finance/budget' => 'budget', '/finance/vault' => 'vault',
        '/marketing/order-form' => 'orderForm', '/marketing/business-cards' => 'businessCards', '/marketing/social' => 'social', '/marketing/catalogue' => 'catalogue',
        '/mailbox' => 'mailbox', '/settings/mailbox' => 'mailboxSettings', '/settings/email-footer' => 'emailFooter', '/settings/messages' => 'messages', '/training' => 'training'] as $url => $method) {
        $r->addRoute('GET', $url, ['controller' => ShopFiguresController::class, 'method' => $method]);
    }
};
