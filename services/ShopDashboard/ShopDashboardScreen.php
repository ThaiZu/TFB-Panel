<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use App\User\Core\FranchiseCsrf;
use App\User\Core\PanelDashboard;
use GlobalRegistry;

/** What views/shop-dashboard/index.twig needs, or null when the previous page of the Panel must be shown. */
final class ShopDashboardScreen
{
    private const ASSETS = ['css/shop-dashboard/dashboard.css', 'css/shop-dashboard/panel.css'];
    private const SCRIPTS = [
        'orders' => ['document', 'preparation', 'orders'],
        'deliveries' => ['document', 'offices', 'deliveries'],
        'production' => ['document', 'production'],
        'till' => ['document', 'till'],
        'invoices' => ['document', 'invoices'],
        'costs' => ['costs'],
        'royalties' => ['document', 'royalties'],
        'reports' => ['document', 'reports'],
    ];
    /** Tabs drawn by a screen → the Panel address of each one, kept in the address bar. */
    private const TABS = [
        'till' => ['tickets' => '/transactions', 'corrections' => '/sales-corrections', 'controle' => '/sales-anomalies'],
        'invoices' => ['afacturer' => '/Document/invoice/pending', 'emises' => '/invoices/generated', 'differes' => '/Document/deferral/pending',
            'documents' => '/Document/invoice/overview', 'peppol' => '/invoices/peppol-status'],
        'reports' => ['jour' => '/reports/sales/daily', 'mois' => '/reports/sales/monthly', 'periode' => '/reports/sales/range', 'marge' => '/reports/sales/margin',
            'efficacite' => '/analysis/revenue', 'objectifs' => '/analysis/targets', 'reseau' => '/analysis/insights'],
    ];
    /** Names of the delivery tabs in the Panel links → pages of the screen. */
    private const DELIVERY_PAGES = ['sites' => 'sites', 'offices' => 'bureaux', 'clients' => 'membres'];

    /**
     * Null while the switch is off, for a language these screens are not written in yet (French only),
     * without a shop, and on ?classic=1, which keeps the previous page one click away.
     */
    /** The forms of the previous pages send these back to the same address: their answer (a list, a PDF) stays theirs. */
    private const PREVIOUS_FILTERS = ['date_from', 'date_to', 'created_from', 'created_to', 'sale_from', 'sale_to',
        'refund_payment_type', 'match_type', 'payment_mismatch', 'per_page', 'ticket_key', 'payment'];

    public static function data(string $screen, string $title, string $page = ''): ?array
    {
        $user = GlobalRegistry::get('user');
        $shop = is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;
        if (!PanelDashboard::enabled(GlobalRegistry::get('appMode') ?? 'panel') || $shop <= 0 || isset($_GET['classic'])
            || array_intersect_key($_GET, array_flip(self::PREVIOUS_FILTERS)) !== []
            || !str_starts_with(strtolower((string)GlobalRegistry::get('lang_code')), 'fr')) return null;

        header('Cache-Control: private, no-store');
        $date = $_GET['date'] ?? null;
        $route = $_GET['route'] ?? null;
        $assets = static fn(array $files): array => array_map(static fn(string $file): string
            => $file . '?v=' . substr(hash_file('sha256', __DIR__ . '/../../public/assets/' . $file), 0, 12), $files);
        return [
            'screenTitle' => $title,
            'screenStyles' => $assets(self::ASSETS),
            'screenScripts' => $assets(array_map(static fn(string $name): string => 'js/shop-dashboard/' . $name . '.js', ['panel', ...self::SCRIPTS[$screen]])),
            'screenClassic' => http_build_query(['classic' => 1] + array_intersect_key($_GET, ['tab' => 1])),
            'screenConfig' => [
                'screen' => $screen, 'page' => $page, 'shop' => $shop, 'csrf' => FranchiseCsrf::token(),
                'date' => is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) ? $date : null,
                'route' => is_string($route) && preg_match('/^[1-9]\d{0,9}$/D', $route) ? (int)$route : null,
                'new' => isset($_GET['new']),
                'api' => ROOT . '/ajax/shop-dashboard',
                'urls' => ['commandes' => ROOT . '/client-orders', 'tournees' => ROOT . '/client-orders/delivery-routes?tab=tournees',
                    'caisse' => ROOT . '/sales-corrections', 'clients' => ROOT . '/b2b/clients',
                    'export' => ROOT . '/reports/sales/daily?classic=1'],
                'tabs' => array_map(static fn(string $url): string => ROOT . $url, self::TABS[$screen] ?? []),
            ],
        ];
    }

    public static function deliveries(mixed $tab): ?array
    {
        $page = is_string($tab) ? self::DELIVERY_PAGES[$tab] ?? 'tournees' : 'tournees';
        return self::data('deliveries', ['tournees' => 'pdb_routes', 'sites' => 'pdb_sites', 'bureaux' => 'pdb_offices', 'membres' => 'pdb_members'][$page], $page);
    }
}
