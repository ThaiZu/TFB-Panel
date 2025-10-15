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

    public function __construct(ServiceFactory $serviceFactory) {
        $this->clientOfferService = $serviceFactory->createClientOfferService();
        $this->productService = $serviceFactory->createProductService();
        $this->clientService = $serviceFactory->createClientService();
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


    public function getOfferDocument($idOffer)
    {
        $resp = $this->clientOfferService->getPDFData($idOffer);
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