<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use App\User\Core\FranchiseCsrf;
use App\User\Core\MailboxCookie;
use App\User\Core\PanelDashboard;
use GlobalRegistry;

/** What views/shop-dashboard/index.twig needs, or null when the previous page of the Panel must be shown. */
final class ShopDashboardScreen
{
    private const ASSETS = ['css/shop-dashboard/dashboard.css', 'css/shop-dashboard/panel.css'];
    private const SCRIPTS = [
        'orders' => ['document', 'preparation', 'orders'],
        'deliveries' => ['document', 'offices', 'deliveries'],
        'production' => ['document', 'production', 'production-needs'],
        'till' => ['document', 'till'],
        'invoices' => ['document', 'invoices'],
        'costs' => ['costs'],
        'royalties' => ['document', 'royalties'],
        'reports' => ['document', 'reports'],
        'products' => ['document', 'products'],
        'materials' => ['document', 'purchases'],
        'supplier-orders' => ['document', 'purchases'],
        'stock' => ['document', 'purchases'],
        'complaints' => ['document', 'purchases', 'complaints'],
        'clients' => ['document', 'radar', 'offices'],
        'offers' => ['document', 'offers'],
        'competitors' => ['competitors'],
        'competition' => ['document', 'competitors', 'competition'],
        'team' => ['document', 'staff', 'attendance', 'team'],
        'marketing' => ['calendar', 'campaigns'],
        'webshop' => ['webshop'],
        'support' => ['support'],
        'settings' => ['mailbox', 'email-footer', 'settings'],
        'figures' => ['figures'],
        'growth' => ['document', 'products', 'figures'],
        'analysis' => ['document', 'analysis'],
        'qr' => ['qrcodes'],
        'tasks' => ['tasks'],
        'action-plan' => ['action-plan'],
        'briefing' => ['briefing'],
        'loyalty' => ['radar', 'loyalty'],
        'promotions' => ['promotions'],
        'order-form' => ['order-form'],
        'cards' => ['cards'],
        'mailbox' => ['mailbox'],
        'previews' => ['previews'],
        'phone' => ['figures', 'tasks', 'previews'],
    ];
    /** The screens the phone opens besides its own six tabs; the others keep their previous page there. */
    private const ON_PHONE = ['phone', 'orders', 'deliveries', 'clients', 'products', 'analysis', 'till', 'webshop', 'royalties', 'support', 'complaints', 'stock', 'competition'];
    /** The six tabs of the phone. */
    public const PHONE_PAGES = ['ops', 'exp', 'ctrl', 'tach', 'sem', 'prim'];
    /** Pages without a previous version in the Panel; the day keeps its own. */
    private const NEW_PAGES = ['semaine', 'mois', 'annee', 'morts', 'developpement', 'besoins', 'attendance'];
    private const NEW_SCREENS = ['analysis', 'qr', 'tasks', 'action-plan', 'briefing', 'loyalty', 'promotions', 'order-form', 'cards', 'mailbox', 'previews'];
    /** Tabs drawn by a screen → the Panel address of each one, kept in the address bar. */
    private const TABS = [
        'till' => ['tickets' => '/transactions', 'corrections' => '/sales-corrections', 'controle' => '/sales-anomalies'],
        'invoices' => ['afacturer' => '/Document/invoice/pending', 'emises' => '/invoices/generated', 'differes' => '/Document/deferral/pending',
            'documents' => '/Document/invoice/overview', 'peppol' => '/invoices/peppol-status'],
        'reports' => ['jour' => '/reports/sales/daily', 'mois' => '/reports/sales/monthly', 'periode' => '/reports/sales/range', 'marge' => '/reports/sales/margin',
            'efficacite' => '/analysis/revenue', 'objectifs' => '/analysis/targets', 'reseau' => '/analysis/insights'],
        'products' => ['developpement' => '/products/growth', 'tarifs' => '/products/price-list', 'caisse' => '/products/sale-diagnostics', 'periodes' => '/product-availability-periods',
            'stock' => '/products/stock', 'pertes' => '/products/waste'],
        'materials' => ['matieres' => '/materials', 'tarifs' => '/materials/price-list'],
        'supplier-orders' => ['cours' => '/material-orders/pending', 'nouvelle' => '/material-orders/new', 'recues' => '/material-orders/realised',
            'demandes' => '/materials/requisitions'],
        'stock' => ['stock' => '/materials/inventory', 'inventaire' => '/stocktakings/manual', 'historique' => '/stocktakings/history'],
        'complaints' => ['produits' => '/material-complaints', 'hors' => '/material-complaints/non-product'],
        'clients' => ['b2c' => '/clients/b2c', 'b2b' => '/b2b/clients', 'an' => '/analysis/b2b'],
        'team' => ['resp' => '/team/manage?tab=responsibility', 'planning' => '/team/manage?tab=schedule', 'pointages' => '/team/manage?tab=attendance'],
        'webshop' => ['reglages' => '/webshop/settings', 'produits' => '/webshop/settings?tab=produits', 'paiements' => '/webshop/payments'],
        'support' => ['demandes' => '/cases/requests', 'reseau' => '/cases/requests?tab=reseau', 'consultants' => '/cases/team', 'reunions' => '/meetings/schedule'],
        'settings' => ['appareils' => '/shops/devices', 'etiquettes' => '/shops/product-label-printer', 'vente' => '/sales/settings',
            'modeles' => '/email-templates/invoice', 'pied' => '/settings/email-footer', 'boite' => '/settings/mailbox', 'profil' => '/me', 'abonnement' => '/billing'],
        'loyalty' => ['p' => '/clients/loyalty', 'c' => '/clients/cards'],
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
        $mode = GlobalRegistry::get('appMode') ?? 'panel';
        $phone = PanelDashboard::phone($mode) && in_array($screen, self::ON_PHONE, true);
        if (!($phone || PanelDashboard::enabled($mode)) || $shop <= 0 || isset($_GET['classic'])
            || array_intersect_key($_GET, array_flip(self::PREVIOUS_FILTERS)) !== []
            || !str_starts_with(strtolower((string)GlobalRegistry::get('lang_code')), 'fr')) return null;

        header('Cache-Control: private, no-store');
        $date = $_GET['date'] ?? null;
        $route = $_GET['route'] ?? null;
        $assets = static fn(array $files): array => array_map(static fn(string $file): string
            => $file . '?v=' . substr(hash_file('sha256', __DIR__ . '/../../public/assets/' . $file), 0, 12), $files);
        return [
            'screenTitle' => $title,
            'phone' => $phone,
            'screenStyles' => $assets([...self::ASSETS, ...(in_array($screen, ['mailbox', 'settings'], true) ? ['css/shop-dashboard/mailbox.css'] : []), ...($phone ? ['css/shop-dashboard/phone.css'] : [])]),
            'screenScripts' => $assets([...($screen === 'webshop' ? ['js/webshop-special-days.js', 'js/webshop-products.js'] : []),
                ...array_map(static fn(string $name): string => 'js/shop-dashboard/' . $name . '.js', ['panel', ...self::SCRIPTS[$screen], ...($phone ? ['phone'] : [])])]),
            'specialDays' => $screen === 'webshop' ? loadTranslations('page', 'fr', 'webshop-settings') : null,
            'screenClassic' => in_array($screen . $page, ['settingsboite', 'settingspied'], true) || in_array($page, self::NEW_PAGES, true) || in_array($screen, self::NEW_SCREENS, true) ? null : http_build_query(['classic' => 1] + array_intersect_key($_GET, ['tab' => 1])),
            'screenConfig' => [
                'screen' => $screen, 'page' => $page, 'phone' => $phone, 'shop' => $shop, 'csrf' => FranchiseCsrf::token(),
                'date' => is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) ? $date : null,
                'route' => is_string($route) && preg_match('/^[1-9]\d{0,9}$/D', $route) ? (int)$route : null,
                'new' => isset($_GET['new']),
                'api' => ROOT . '/ajax/shop-dashboard',
                'urls' => ($phone ? self::phoneUrls() : []) + ['commandes' => ROOT . '/client-orders', 'tournees' => ROOT . '/client-orders/delivery-routes?tab=tournees',
                    'caisse' => ROOT . '/sales-corrections', 'tickets' => ROOT . '/transactions', 'clients' => ROOT . '/b2b/clients', 'particuliers' => ROOT . '/clients/b2c',
                    'offres' => ROOT . '/Offer/manage', 'factures' => ROOT . '/invoices/generated', 'boutique' => ROOT . '/webshop/settings',
                    'produits' => ROOT . '/products', 'reclamation' => ROOT . '/material-complaints', 'stock' => ROOT . '/materials/inventory',
                    'inventaire' => ROOT . '/stocktakings/manual', 'pertes' => ROOT . '/products/waste', 'frais' => ROOT . '/Shop/maintenance',
                    'analyse' => ROOT . '/analysis/products', 'developpement' => ROOT . '/products/growth', 'taches' => ROOT . '/tasks/today',
                    'reseau' => ROOT . '/analysis/insights',
                    'export' => ROOT . '/reports/sales/daily?classic=1', 'planning' => ROOT . '/team/manage?tab=schedule', 'absences' => ROOT . '/team/absences', 'boite' => ROOT . '/mailbox', 'pied' => ROOT . '/settings/email-footer',
                    'roulements' => ROOT . '/team/rotations', 'primes' => ROOT . '/team/bonus', 'aide' => ROOT . '/cases/new'],
                'pin' => ROOT . '/ajax/me/pin', 'logo' => ROOT . '/assets/images/document-logo.png', 'shopLogo' => self::shopLogo($shop),
                'reader' => ROOT . '/assets/vendors/zxing/', 'assets' => ROOT . '/assets/',
                'tabs' => array_map(static fn(string $url): string => ROOT . $url,
                    ($page === 'scanner' ? ['inventaire' => '/stocktakings/scanner'] : []) + (self::TABS[$screen === 'growth' ? 'products' : $screen] ?? [])),
            ] + ($screen === 'settings' ? ['mailbox' => MailboxCookie::available()] : []),
        ];
    }

    /** The mailbox of the shop, or its preview while this server has no key for it: [screen, title, page]. */
    public static function mailbox(): array
    {
        return MailboxCookie::available() ? ['mailbox', 'pdb_mailbox', ''] : ['previews', 'pdb_mailbox', 'boite'];
    }

    /** Settings › Boîte mail: the same form as the page of the mailbox, and what this server still needs to open it. */
    public static function mailboxSettings(): array
    {
        return ['settings', 'pdb_settings', 'boite'];
    }

    /** The logo of the shop, « by … » included: public/assets/images/shop-logos/{shop}.png; null for a shop without one, which keeps that of the network. */
    public static function shopLogo(int $shop): ?string
    {
        $file = '/assets/images/shop-logos/' . $shop . '.png';
        return is_file(__DIR__ . '/../../public' . $file) ? ROOT . $file : null;
    }

    /** The tab a link asks for; the day in progress otherwise. */
    public static function phonePage(mixed $tab): string
    {
        return in_array($tab, self::PHONE_PAGES, true) ? $tab : 'ops';
    }

    /** On a phone the tasks and the bonuses are tabs, and the pages of the application stay reachable. */
    private static function phoneUrls(): array
    {
        return array_map(static fn(string $url): string => ROOT . $url, ['telephone' => '/pwa', 'taches' => '/pwa?onglet=tach', 'primes' => '/pwa?onglet=prim',
            'produits' => '/products/price-list', 'concurrence' => '/benchmarks/competitors', 'bureaux' => '/client-orders/delivery-routes?tab=offices', 'redevances' => '/royalties', 'demandes' => '/cases/requests',
            'horaires' => '/pwa/schedule', 'employes' => '/pwa/employees', 'notifications' => '/pwa/notifications', 'reseau' => '/pwa/insight', 'profil' => '/pwa/me',
            'sortie' => '/Auth/logout', 'ordinateur' => '/statistics/sales']);
    }

    public static function deliveries(mixed $tab): ?array
    {
        $page = is_string($tab) ? self::DELIVERY_PAGES[$tab] ?? 'tournees' : 'tournees';
        return self::data('deliveries', ['tournees' => 'pdb_routes', 'sites' => 'pdb_sites', 'bureaux' => 'pdb_offices', 'membres' => 'pdb_members'][$page], $page);
    }
}
