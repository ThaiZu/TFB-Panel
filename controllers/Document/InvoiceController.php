<?php

namespace App\User\Controllers\Document;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\EmailService;
use App\User\Services\InvoiceService;
use App\User\Services\ProductService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class InvoiceController extends Controller
{

    public function __construct(
    private ProductService $productService,
    private InvoiceService $invoiceService,
    private EmailService $emailService,
    ) {}

    public function generated()
    {
        if ($screen = ShopDashboardScreen::data('invoices', 'pdb_invoices', 'emises')) { $this->view('shop-dashboard/index', $screen); return; }
        $clients = $this->invoiceService->getSplittedClientsWithInvoice();

        $data['unique_b2b_clients'] = $clients['b2b_client'];
        $data['unique_b2c_clients'] = $clients['b2c_client'];

        $invoice_dates = $this->invoiceService->getInvoiceDates();
        $data['invoice_dates'] = $invoice_dates['dates'] ?? [];
        $data['invoice_year_months'] = $invoice_dates['year_months'] ?? [];
        $data['invoice_years'] = $invoice_dates['years'] ?? [];

        $this->view("document/invoice/generated", $data);
    }

    public function peppolStatusOverview()
    {
        if ($screen = ShopDashboardScreen::data('invoices', 'pdb_invoices', 'peppol')) { $this->view('shop-dashboard/index', $screen); return; }
        $invoice_dates = $this->invoiceService->getInvoiceDates();
        $data['invoice_years'] = $invoice_dates['years'];

        $this->view("document/invoice/peppol_status", $data);
    }
    public function getInvoiceDocument($idInvoice)
    {
        $resp = $this->invoiceService->getDeferralDocument($idInvoice);

        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            return $this->json($resp, $resp['code']);
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function creditNoteCreator($idInvoice)
    {
        $data['invoiceData'] = $this->invoiceService->getForCorrection($idInvoice);
        $data['products'] = $this->productService->getSortedByNameAvailableToSale();

        $this->view("document/invoice/credit_note_creator", $data);
    }

    public function generateInvoiceFromDeferral()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->invoiceService->generateFromDeferral($data);
        return $this->json($resp, $resp['code']);
    }

    public function ajaxGetInvoiceData($idInvoice)
    {
        $resp = $this->invoiceService->getById($idInvoice, [], false);
        return $this->json($resp);
    }

    public function sendSoftPaymentReminder($idClient)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->emailService->sendSoftReminder($idClient, $data);
        return $this->json($resp, $resp['code']);
    }

    public function sendHardPaymentReminder($idClient)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->emailService->sendHardReminder($idClient, $data);
        return $this->json($resp, $resp['code']);
    }

    public function ajaxUpdateInvoice($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->invoiceService->patch($id, $data);
        return $this->json($resp, $resp['code']);
    }

    public function ajaxSaveInvoiceCorrection($idInvoice)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->invoiceService->saveInvoiceCorrection($idInvoice, $data);
        return $this->json($resp, $resp['code']);
    }

    public function ajaxGenerateInvoice($idInvoice)
    {
        $language = $_GET['lang'] ?? null;
        if ($language !== null && (!is_string($language) || !in_array($language, ['pl', 'fr', 'nl', 'en', 'it'], true))) {
            return $this->json(['success' => false, 'message' => 'INVALID_INVOICE_LANGUAGE'], 422);
        }

        $resp = $this->invoiceService->generateInvoicePDF($idInvoice, $language);

        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            return $this->json($resp, $resp['code']);
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function ajaxGenerateCorrection($id)
    {
        $language = $_GET['lang'] ?? null;
        if ($language !== null && (!is_string($language) || !in_array($language, ['pl', 'fr', 'nl', 'en', 'it'], true))) {
            return $this->json(['success' => false, 'message' => 'INVALID_INVOICE_LANGUAGE'], 422);
        }

        $resp = $this->invoiceService->generateCorrectionPDF($id, $language);

        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            return $this->json($resp, $resp['code']);
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function ajaxGetB2BInvoicesByDate()
    {
        $date      = $_GET['date']  ?? null;
        $yearMonth = $_GET['month'] ?? null;

        if ($date) {
            // Walidacja YYYY-MM-DD
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return $this->json(['success' => false, 'message' => 'Invalid date format'], 400);
            }
            $invoices = $this->invoiceService->getB2BInvoicesByDate($date);
        } elseif ($yearMonth) {
            // Walidacja YYYY-MM
            if (!preg_match('/^\d{4}-\d{2}$/', $yearMonth)) {
                return $this->json(['success' => false, 'message' => 'Invalid month format'], 400);
            }
            $invoices = $this->invoiceService->getB2BInvoicesByYearMonth($yearMonth);
        } else {
            return $this->json(['success' => false, 'message' => 'Missing date or month parameter'], 400);
        }

        $data = array_map(fn($inv) => $inv->jsonSerialize(), $invoices);
        return $this->json(['success' => true, 'data' => $data]);
    }

    public function ajaxGetClientInvoices($idClient)
    {
        $resp = $this->invoiceService->getClientInvoices($idClient);
        return $this->json($resp);
    }

    public function ajaxGetClientsWithUnpaidInvoices()
    {
        $data = $this->invoiceService->getB2BClientsWithUnpaidCount();
        return $this->json(['success' => true, 'data' => $data]);
    }

    public function ajaxGetIssuedDocuments($idInvoice)
    {
        $resp = $this->invoiceService->getById($idInvoice, [], true);

        return $this->json($resp);
    }

    public function ajaxInvoiceDeliveryChannel(int $id): Response
    {
        $result = $this->invoiceService->invoiceDeliveryChannel($id);
        $channel = $result['data']['channel'] ?? null;
        if (!$result['success'] || !in_array($channel, ['PEPPOL', 'PDF', 'REVIEW'], true)) {
            return $this->archiveError($result);
        }
        $response = $this->json(['success'=>true, 'data'=>['channel'=>$channel]]);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }

    public function ajaxPeppolHistory(int $id): Response
    {
        $result = $this->invoiceService->peppolArchive($id);
        if (!$result['success'] || !is_array($result['data']) || !array_is_list($result['data'])) {
            return $this->archiveError($result);
        }
        $response = $this->json(['success'=>true, 'data'=>$result['data']]);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }

    private function archiveError(array $result): Response
    {
        $code = $result['code'] ?? 0;
        $status = in_array($code, [401, 403, 404], true) ? $code : 503;
        $response = $this->json(['success'=>false, 'data'=>[]], $status);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }

    public function downloadPeppolXml(int $id, int $attempt): Response
    {
        $result = $this->invoiceService->peppolArchive($id, $attempt);
        if (!$result['success'] || !is_string($result['data']) || trim($result['data']) === ''
            || ($result['filename'] ?? '') !== "peppol-$id-$attempt.xml") {
            return $this->archiveError($result);
        }
        return new Response($result['data'], 200, [
            'Content-Type'=>'application/xml',
            'Content-Disposition'=>'attachment; filename="peppol-'.$id.'-'.$attempt.'.xml"',
            'Cache-Control'=>'private, no-store',
            'X-Content-Type-Options'=>'nosniff'
        ]);
    }

    public function ajaxSendInvoiceByPeppol($id)
    {
        $resp = $this->invoiceService->sendInvoiceByPeppol($id);

        return $this->json($resp);
    }

    public function ajaxSendCorrectionByPeppol($id)
    {
        $resp = $this->invoiceService->sendCorrectionByPeppol($id);

        return $this->json($resp);
    }

    public function ajaxGetAllInvoices()
    {
        $date_from = $_GET['date_from'] ?? null;
        $date_to   = $_GET['date_to']   ?? null;

        if ($date_from || $date_to) {
            // Walidacja formatów YYYY-MM-DD
            if ($date_from && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
                return $this->json(['success' => false, 'message' => 'Invalid date_from format'], 400);
            }
            if ($date_to && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
                return $this->json(['success' => false, 'message' => 'Invalid date_to format'], 400);
            }
            $invoices = $this->invoiceService->getAllInvoices($date_from, $date_to);
        } else {
            // Domyślnie: ostatni rok
            $invoices = $this->invoiceService->getLastYearInvoices();
        }

        $data = array_map(fn($inv) => $inv->jsonSerialize(), $invoices);
        return $this->json(['success' => true, 'data' => $data]);
    }

    public function ajaxGetTransactions($id)
    {
        $resp = $this->invoiceService->getTransactions($id);

        return $this->json($resp);
    }
}