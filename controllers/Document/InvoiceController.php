<?php

namespace App\User\Controllers\Document;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\ProductService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    private $invoiceService;
    private $emailService;

    public function __construct(ServiceFactory $serviceFactory,
    private ProductService $productService) {
        $this->invoiceService = $serviceFactory->createInvoiceService();
        $this->emailService = $serviceFactory->createEmailService();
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
        $data['invoice'] = $this->invoiceService->getForCorrection($idInvoice);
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
        $resp = $this->invoiceService->generateInvoicePDF($idInvoice);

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
}