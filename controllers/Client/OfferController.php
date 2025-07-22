<?php

namespace App\User\Controllers\Client;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class OfferController extends Controller
{
    private $clientOfferService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->clientOfferService = $serviceFactory->createClientOfferService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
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
                'Content-Disposition' => "attachment; filename={$filename}.pdf",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }
}