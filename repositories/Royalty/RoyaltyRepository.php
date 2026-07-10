<?php

namespace App\User\Repositories\Royalty;

use App\User\Core\ApiClient;

/**
 * Proxy do API — faktury royalties i platnosci dla sklepu/franczyzobiorcy.
 */
class RoyaltyRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /** Lista faktur royalties dla zalogowanego sklepu. */
    public function getInvoices(): array
    {
        $response = $this->apiClient->get('/panel/royalties/invoices');
        return is_array($response) ? $response : [];
    }

    /** Szczegoly faktury royalties. */
    public function getInvoice(int $id): array
    {
        $response = $this->apiClient->get('/panel/royalties/invoices/' . $id);
        return is_array($response) ? $response : [];
    }

    /** Pobiera wygenerowany PDF faktury royalties. */
    public function getInvoicePdf(int $id): array
    {
        $response = $this->apiClient->get('/panel/royalties/invoices/' . $id . '/pdf', false);
        return is_array($response) ? $response : [];
    }

    /**
     * Inicjuje platnosc Stripe Checkout dla faktury.
     * Zwraca {'data': {'checkout_url': '...', 'payment_id': ...}}.
     */
    public function initiatePayment(int $id): array
    {
        $response = $this->apiClient->post('/panel/royalties/invoices/' . $id . '/pay', []);

        return is_array($response) ? $response : [];
    }

    /**
     * Wymusza odswiezenie statusu platnosci royalties.
     */
    public function reconcilePayment(int $id, ?string $checkoutSessionId = null): array
    {
        $response = $this->apiClient->post('/panel/royalties/invoices/' . $id . '/reconcile', [
            'checkout_session_id' => $checkoutSessionId,
        ]);

        return is_array($response) ? $response : [];
    }

    /**
     * Status dostep sklepu - czy jest zablokowany z powodu zaleglosci royalties.
     */
    public function getBillingStatus(): array
    {
        $response = $this->apiClient->get('/panel/royalties/billing-status');
        return is_array($response) ? ($response['data'] ?? []) : [];
    }

    /**
     * Lekki status royalties do navbaru i banerow panelu.
     */
    public function getNavbarStatus(): array
    {
        $response = $this->apiClient->get('/panel/royalties/billing-status');
        return is_array($response) ? $response : [];
    }
}
