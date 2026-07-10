<?php
namespace App\User\Repositories\Billing;

use App\User\Core\ApiClient;

/**
 * Proxy do API billing — dostęp do statusu subskrypcji i sesji Stripe.
 */
class BillingRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Pobiera status licencji (subskrypcji) dla bieżącego tenanta.
     */
    public function getStatus(): array
    {
        $response = $this->apiClient->get('/panel/billing/status');
        return is_array($response) ? $response : [];
    }

    /**
     * Tworzy sesję Stripe Checkout — zwraca {"url": "..."}.
     */
    public function createCheckoutSession(array $data = []): array
    {
        $response = $this->apiClient->post('/panel/billing/checkout-session', $data);
        return is_array($response) ? $response : [];
    }

    /**
     * Tworzy sesję Stripe Customer Portal — zwraca {"url": "..."}.
     */
    public function createPortalSession(array $data = []): array
    {
        $response = $this->apiClient->post('/panel/billing/portal-session', $data);
        return is_array($response) ? $response : [];
    }

    /**
     * Lista licencji tenanta.
     */
    public function getLicenses(): array
    {
        $response = $this->apiClient->get('/panel/billing/licenses');
        return is_array($response) ? $response : [];
    }

    /**
     * Lista faktur tenanta.
     */
    public function getInvoices(): array
    {
        $response = $this->apiClient->get('/panel/billing/invoices');
        return is_array($response) ? $response : [];
    }
    /**
     * Wymusza reconcile licencji po powrocie z Checkout (pull stanu ze Stripe).
     */
    public function reconcile(?string $checkoutSessionId = null): array
    {
        $response = $this->apiClient->post('/panel/billing/reconcile', [
            'checkout_session_id' => $checkoutSessionId,
        ]);
        return is_array($response) ? $response : [];
    }

}
