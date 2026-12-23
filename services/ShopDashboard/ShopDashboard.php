<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use App\User\Core\ApiClient;
use LogicException;

/**
 * The shop dashboard screens of the Panel (orders, preparation, delivery routes, offices, production, till, invoices, costs, royalties, reports, products, purchases, complaints).
 *
 * The modules next to this file are ported from the shop dashboard with their rules unchanged; gateway.php replaces
 * its connection to TF Buddy with the Panel session. One request, one shop: the shop of the signed-in user.
 */
final class ShopDashboard
{
    private static ?ApiClient $api = null;
    private static int $shop = 0;
    private static ?int $employee = null;
    /** @var array<string, mixed> body of the current request */
    public static array $body = [];

    public static function open(ApiClient $api, int $shop, ?int $employee, array $body = []): void
    {
        foreach (['gateway', 'common', 'order_state', 'offices', 'orders', 'preparation', 'deliveries', 'production',
            'till', 'invoices', 'royalties', 'reports', 'report_files', 'documents', 'costs', 'cost_screen', 'products',
            'purchases', 'complaint_rules', 'complaints', 'files'] as $module) {
            require_once __DIR__ . '/' . $module . '.php';
        }
        self::$api = $api;
        self::$shop = $shop;
        self::$employee = $employee;
        unset($body['shop']);
        self::$body = $body;
        // The modules read the shop from the request; whatever the browser sent, it is the shop of the session.
        $_GET['shop'] = (string) $shop;
    }

    public static function api(): ApiClient { return self::$api ?? throw new LogicException('Shop dashboard not opened'); }
    public static function shop(): int { return self::$shop; }
    /** The signed-in employee, whom TF Buddy records on an order. */
    public static function employee(): ?int { return self::$employee; }

    /** The answer to one call of a screen; the HTTP code is set with http_response_code(). */
    public static function handle(string $method, string $path): array
    {
        foreach ([pcoRoute(...), livRoute(...), prpRoute(...), ptfRoute(...), self::offices(...), self::documents(...),
            caiRoute(...), facRoute(...), costRoute(...), redRoute(...), rptRoute(...),
            pdtRoute(...), achRoute(...), rcRoute(...)] as $module) {
            $answer = $module($method, $path);
            if ($answer !== null) return $answer;
        }
        http_response_code(404);
        return ['error' => 'route inconnue'];
    }

    /** Each of these sends its file and ends the request, or answers with the error to show. */
    private static function documents(string $method, string $path): ?array
    {
        return match ($method . ' ' . $path) {
            'GET /dashboard/caisse/document' => tillDocument(self::$shop),
            'GET /dashboard/factures/document' => invoiceDocument(self::$shop),
            'GET /dashboard/rapports/document' => reportDocument(self::$shop),
            'GET /dashboard/produits/document' => ep_produits_document(),
            'GET /dashboard/achats/document' => ep_achats_document(),
            default => null,
        };
    }

    private static function offices(string $method, string $path): ?array
    {
        return match ($method . ' ' . $path) {
            'GET /dashboard/clients/bureaux' => ep_clients_bureaux(),
            'POST /dashboard/clients/bureaux' => wr_clients_bureaux(),
            'GET /dashboard/clients/tournees/depart' => ep_clients_tournees_depart(),
            'GET /dashboard/clients/tournees/codes' => ep_clients_tournees_codes(),
            'POST /dashboard/clients/tournees' => wr_clients_tournees(),
            'POST /dashboard/clients/tournees/apercu' => wr_clients_tournees_apercu(),
            'POST /dashboard/clients/tva' => wr_clients_tva(),
            default => null,
        };
    }
}
