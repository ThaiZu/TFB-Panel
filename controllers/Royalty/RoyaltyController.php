<?php

namespace App\User\Controllers\Royalty;

use App\User\Controllers\Controller;
use App\User\Repositories\Royalty\RoyaltyRepository;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

/**
 * Kontroler UI panelu dla faktur royalties franczyzobiorcy.
 */
class RoyaltyController extends Controller
{
    public function __construct(
        private RoyaltyRepository $royaltyRepository
    ) {}

    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('royalties', 'pdb_c_royalties', '')) { $this->view('shop-dashboard/index', $screen); return; }
        $result = $this->safeFetch(
            [$this->royaltyRepository, 'getInvoices'],
            $this->warnings,
            null,
            []
        );

        $invoices = $result['data']['data']['invoices'] ?? [];
        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        $paymentFilter = trim((string) ($_GET['payment'] ?? ''));

        if ($statusFilter !== '') {
            $invoices = array_values(array_filter($invoices, fn($invoice) => ($invoice['status'] ?? '') === $statusFilter));
        }

        if ($paymentFilter !== '') {
            $invoices = array_values(array_filter($invoices, fn($invoice) => ($invoice['payment_status'] ?? '') === $paymentFilter));
        }

        $billingStatus = $this->royaltyRepository->getBillingStatus();

        $this->view('royalties/index', [
            'invoices'      => $invoices,
            'billingStatus' => $billingStatus,
            'filters'       => [
                'status'  => $statusFilter,
                'payment' => $paymentFilter,
            ],
            'success'       => $_GET['success'] ?? null,
            'error'         => $_GET['error'] ?? null,
        ]);
    }

    public function show(int $id): void
    {
        $result = $this->safeFetch(
            [$this->royaltyRepository, 'getInvoice'],
            $this->warnings,
            [$id],
            []
        );

        $invoice    = $result['data']['data']['invoice']    ?? null;
        $settlement = $result['data']['data']['settlement'] ?? null;
        $payments   = $result['data']['data']['payments']   ?? [];
        $lines      = $result['data']['data']['lines']      ?? [];

        if (!$invoice) {
            $this->errors[] = 'Faktura nie zostala znaleziona.';
        }

        if (is_string($invoice['seller_snapshot'] ?? null)) {
            $decoded = json_decode($invoice['seller_snapshot'], true);
            $invoice['seller_snapshot'] = is_array($decoded) ? $decoded : [];
        }

        if (is_string($invoice['buyer_snapshot'] ?? null)) {
            $decoded = json_decode($invoice['buyer_snapshot'], true);
            $invoice['buyer_snapshot'] = is_array($decoded) ? $decoded : [];
        }

        $paymentProcessing = (isset($_GET['payment']) && $_GET['payment'] === 'processing')
            || (($invoice['payment_status'] ?? null) === 'pending');
        $paymentCancelled  = isset($_GET['payment']) && $_GET['payment'] === 'cancelled';
        $paymentRefreshed  = isset($_GET['payment']) && $_GET['payment'] === 'refreshed';

        $this->view('royalties/detail', [
            'invoice'           => $invoice,
            'settlement'        => $settlement,
            'payments'          => $payments,
            'lines'             => $lines,
            'paymentProcessing' => $paymentProcessing,
            'paymentCancelled'  => $paymentCancelled,
            'paymentRefreshed'  => $paymentRefreshed,
            'error'             => $_GET['error'] ?? null,
            'pdfUrl'            => '/royalties/invoices/' . $id . '/pdf',
        ]);
    }

    public function downloadPdf(int $id): void
    {
        $result = $this->safeFetch(
            [$this->royaltyRepository, 'getInvoicePdf'],
            $this->warnings,
            [$id],
            []
        );

        $pdfData = $result['data'] ?? null;
        $filename = (string) ($result['filename'] ?? ('royalty_invoice_' . $id . '.pdf'));
        $filename = preg_replace('/[^\w\-.]+/u', '_', $filename) ?: ('royalty_invoice_' . $id . '.pdf');

        if (!$pdfData) {
            $this->errors[] = panelMessage('pdf_failed');
            $this->show($id);
            return;
        }

        header('Cache-Control: public');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfData));

        echo $pdfData;
        exit;
    }

    public function pay(int $id): void
    {
        $result = $this->safeFetch(
            [$this->royaltyRepository, 'initiatePayment'],
            $this->warnings,
            [$id],
            []
        );

        $checkoutUrl = $result['data']['checkout_url'] ?? null;

        if ($checkoutUrl) {
            header('Location: ' . $checkoutUrl, true, 303);
            exit;
        }

        $this->errors[] = panelMessage('payment_failed');
        $this->show($id);
    }

    public function paymentReturn(int $id): void
    {
        $sessionId = $_GET['session_id'] ?? null;

        if (!$sessionId) {
            redirect('/royalties/invoices/' . $id . '?error=' . rawurlencode(panelMessage('royalty_session_missing')));
        }

        $result = $this->safeFetch(
            [$this->royaltyRepository, 'reconcilePayment'],
            $this->warnings,
            [$id, $sessionId],
            []
        );

        $status = $result['data']['payment_status'] ?? null;

        if ($status === 'paid') {
            redirect('/royalties/invoices/' . $id . '?payment=refreshed');
        }

        redirect('/royalties/invoices/' . $id . '?payment=processing');
    }

    public function refreshPaymentStatus(int $id): void
    {
        $result = $this->safeFetch(
            [$this->royaltyRepository, 'reconcilePayment'],
            $this->warnings,
            [$id, null],
            []
        );

        $status = $result['data']['payment_status'] ?? null;

        if ($status === 'paid') {
            redirect('/royalties/invoices/' . $id . '?payment=refreshed');
        }

        redirect('/royalties/invoices/' . $id . '?payment=processing');
    }
}
