<?php
namespace App\User\Middleware;

use App\User\Core\ApiClient;
use App\User\Services\AuthService;

class AuthMiddleware
{
    private $authService;
    private $apiClient;

    public function __construct(AuthService $authService, ApiClient $apiClient)
    {
        $this->authService = $authService;
        $this->apiClient   = $apiClient;
    }

    public function handle(): void
    {

        try { $valid = $this->authService->ensureValidSession(); }
        catch (\RuntimeException) { http_response_code(503);header('Cache-Control: no-store');echo 'Service temporarily unavailable';exit; }
        if ($valid) {
            $uri = '/' . trim($_GET['url'] ?? '', '/');
            $context = \GlobalRegistry::get('panel_shop_context');
            $expected = $_SERVER['HTTP_X_PANEL_CONTEXT'] ?? $_POST['_panel_context'] ?? $_GET['_panel_context'] ?? null;
            require_once __DIR__.'/../PanelShopContext.php';
            if (!\App\User\Core\PanelShopContext::acceptsRequest($context, $_SERVER['REQUEST_METHOD'], $expected)) {
                \App\User\Core\PanelShopContext::rejectStaleRequest();
            }
            unset($_POST['_panel_context'], $_GET['_panel_context'], $_REQUEST['_panel_context']);
            if ($context) {
                header('X-Panel-Context: ' . $context['marker']);
                header('Cache-Control: private, no-store');
            }
            if (in_array($uri, ['/shop-context', '/shop-context/switch'], true)) return;
            $this->checkLicense();
            $this->checkRoyaltyBlocking();
            return;
        }

        $this->authService->logout(true);

        $appMode = \GlobalRegistry::get('appMode');
        if ($appMode === 'pwa') {
            Redirect('pwa/login');
        } else {
            // Preserve current URL so user is redirected back after login
            $uri   = '/' . trim($_GET['url'] ?? '', '/');
            $extra = [];
            foreach ($_GET as $k => $v) {
                if ($k !== 'url') {
                    $extra[] = urlencode($k) . '=' . urlencode($v);
                }
            }
            $next = $uri . ($extra ? '?' . implode('&', $extra) : '');
            Redirect('Auth?next=' . urlencode($next));
        }
        exit;
    }

    /**
     * Sprawdza status licencji przy każdym żądaniu (bezstanowo — bez sesji, bez cache).
     * Jeżeli licencja jest nieaktywna i użytkownik nie jest na /billing — przekierowuje tam.
     */
    private function checkLicense(): void
    {
        $uri = '/' . trim($_GET['url'] ?? '', '/');

        // Pomiń sprawdzanie na stronie billing i jej AJAX-endpointach (unikaj pętli przekierowań)
        if (str_starts_with($uri, '/billing') || str_starts_with($uri, '/ajax/billing')) {
            return;
        }

        $response      = $this->apiClient->get('/panel/billing/status');

        $licenseStatus = $response['data']['data']['license_status']
            ?? $response['license_status']
            ?? 'unknown';

        if (!in_array($licenseStatus, ['active', 'trialing'], true)) {
            Redirect('billing');
            exit;
        }
    }

    /**
     * Blokuje dostep do aplikacji przy niezaplaconych fakturach royalties po terminie.
     * Wyjatki: strony royalties potrzebne do podgladu i oplacenia faktury oraz wylogowanie.
     */
    private function checkRoyaltyBlocking(): void
    {
        $uri = '/' . trim($_GET['url'] ?? '', '/');
        $uriLower = strtolower($uri);

        if ($this->isRoyaltyRouteAllowedWhileBlocked($uriLower)) {
            return;
        }

        $response = $this->apiClient->get('/panel/royalties/billing-status');
        $status = $response['data']['data'] ?? $response['data'] ?? [];

        if (empty($status['is_blocked'])) {
            return;
        }

        $targetInvoiceId = $status['overdue_invoice_ids'][0] ?? null;
        if ($targetInvoiceId) {
            Redirect('royalties/invoices/' . (int) $targetInvoiceId);
            exit;
        }

        Redirect('royalties');
        exit;
    }

    private function isRoyaltyRouteAllowedWhileBlocked(string $uri): bool
    {
        if ($uri === '/auth/logout') {
            return true;
        }

        if ($uri === '/royalties' || str_starts_with($uri, '/royalties/')) {
            return true;
        }

        return false;
    }
}
