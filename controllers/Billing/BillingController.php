<?php
namespace App\User\Controllers\Billing;

use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use App\User\Repositories\Billing\BillingRepository;

/**
 * Kontroler modułu Billing — subskrypcja i platnosci Stripe.
 */
class BillingController extends Controller
{
    public function __construct(
        private BillingRepository $billingRepository
    ) {}

    /**
     * GET /billing
     * Strona subskrypcji: status licencji + kafelki z planami.
     */
    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('settings', 'pdb_settings', 'abonnement')) { $this->view('shop-dashboard/index', $screen); return; }
        $status   = $this->safeFetch([$this->billingRepository, 'getStatus'],   $this->warnings, null, []);
        $invoices = $this->safeFetch([$this->billingRepository, 'getInvoices'], $this->warnings, null, []);

        $invoices['data']['data'] = array_filter($invoices['data']['data'] ?? [], function ($inv) {
            return $inv['package_code'] == "sklep" && $inv['external_id'] == \GlobalRegistry::get('user')->getIdShop();
        });

        $this->view('billing/subscription', [
            'status'   => $status['data'],
            'invoices' => $invoices['data'],
            'query'    => $_GET,
        ]);
    }

    /**
     * POST /ajax/billing/checkout-session
     * Tworzy sesje Stripe Checkout i zwraca URL do przekierowania.
     */
    public function ajaxCheckoutSession(): void
    {
        $root       = ROOT;
        $successUrl = $root . '/billing/return?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl  = $root . '/billing?cancelled=1';

        $result = $this->billingRepository->createCheckoutSession([
            'success_url' => $successUrl,
            'cancel_url'  => $cancelUrl,
        ]);

        $url = $result['data']['url'] ?? null;
        if ($url) {
            $this->json(['url' => $url])->send();
        } else {
            $message = $result['description'] ?? ($result['data']['message'] ?? 'Nie udało się utworzyć sesji płatności.');
            $this->json(['error' => $message], 422)->send();
        }
        exit;
    }

    /**
     * POST /ajax/billing/portal-session
     * Otwiera Stripe Customer Portal (zarzadzanie subskrypcja).
     */
    public function ajaxPortalSession(): void
    {
        $returnUrl = ROOT . '/billing';

        $result = $this->billingRepository->createPortalSession([
            'return_url' => $returnUrl,
        ]);

        $url = $result['data']['url'] ?? null;
        if ($url) {
            $this->json(['url' => $url])->send();
        } else {
            $message = $result['description'] ?? ($result['data']['message'] ?? 'Nie udało się otworzyć portalu płatności.');
            $this->json(['error' => $message], 422)->send();
        }
        exit;
    }

    /**
     * GET /ajax/billing/status
     * Lekki endpoint dla JS banera — zwraca status licencji i date waznosci.
     */
    public function ajaxStatus(): void
    {
        $status = $this->safeFetch([$this->billingRepository, 'getStatus'], $this->warnings, null, []);

        $licenseStatus = $status['data']['data']['license_status'] ?? 'unknown';
        $validUntil    = $status['data']['data']['valid_until']    ?? null;
        $trialEnd      = $status['data']['data']['trial_end']      ?? null;

        $this->json([
            'license_status' => $licenseStatus,
            'valid_until'    => $validUntil,
            'trial_end'      => $trialEnd,
        ])->send();
        exit;
    }
    /**
     * GET /billing/return?session_id=...
     * Powrót z Stripe Checkout — wymusza reconcile i przekierowuje na /billing.
     */
    public function return(): void
    {
        $sessionId = $_GET['session_id'] ?? null;

        if (!$sessionId) {
            header('Location: ' . ROOT . '/billing?error=missing_session');
            exit;
        }

        $result = $this->billingRepository->reconcile($sessionId);
        $data   = $result['data'] ?? [];
        $status = $data['status'] ?? null;

        if (in_array($status, ['active', 'trialing'], true)) {
            header('Location: ' . ROOT . '/billing?renewed=1');
            exit;
        }

        $err = $result['description']
            ?? ($result['data']['message'] ?? null)
            ?? ($result['error'] ?? 'reconcile_failed');
        header('Location: ' . ROOT . '/billing?error=' . urlencode($err));
        exit;
    }

}
