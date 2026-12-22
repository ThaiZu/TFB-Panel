<?php

namespace App\User\Controllers\Client;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class OfferController extends Controller
{
    private $clientOfferService;
    private $productService;
    private $clientService;
    private $emailService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->clientOfferService = $serviceFactory->createClientOfferService();
        $this->productService = $serviceFactory->createProductService();
        $this->clientService = $serviceFactory->createClientService();
        $this->emailService = $serviceFactory->createEmailService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function newOffer()
    {
        $data['products'] = $this->productService->getAvailableToSale();
        $data['clients'] = $this->clientService->getB2BClients();

        $this->view("client/offer/new", $data);
    }

    public function details($idOffer)
    {
        $data['offer'] = $this->safeFetch(
            [$this->clientOfferService, 'getById'],
            $this->errors,
            [$idOffer, true, true],
            null
        );

        if (!$data['offer']) {
            $this->errors[] = panelMessage('offer_not_found');
        }

        $this->view("client/offer/details", $data);
    }


    public function getOfferDocument($idOffer)
    {
        $language = $_GET['lang'] ?? null;
        if (array_key_exists('lang', $_GET) && (!is_string($language) || !in_array($language, ['pl','fr','nl','en','it'], true))) return $this->json(['success'=>false,'message'=>'INVALID_OFFER_LANGUAGE'],422);
        $resp = $this->clientOfferService->getPDFData($idOffer, $language);
        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            return $this->json($resp, ($resp['code'] ?? $resp['error'] ?? 503));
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

    public function sendOfferByEmail($idOffer)
    {
        $resp = $this->emailService->sendOffer($idOffer);
        return $this->json($resp, $resp['code']);
    }

    public function insertOffer()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->clientOfferService->insert($data);
        return $this->json($resp, $resp['code']);
    }

    public function convertToOrder($idOffer)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->clientOfferService->convertToOrder($idOffer, $data);
        return $this->json($resp, $resp['code']);
    }
}
