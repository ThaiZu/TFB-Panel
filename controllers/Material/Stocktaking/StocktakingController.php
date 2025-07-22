<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class StocktakingController extends Controller
{
    private $materialStocktakingService;
    private $materialInventoryService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialStocktakingService = $serviceFactory->createMaterialStocktakingService();
        $this->materialInventoryService = $serviceFactory->createMaterialInventoryService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }


    public function manual()
    {
        $this->view("material/stocktaking/manual", []);
    }

    public function scanner()
    {
        $this->view("material/stocktaking/scanner", []);
    }

    public function history()
    {
        $data['stocktakings'] = $this->materialStocktakingService->getAll();

        $this->view("material/stocktaking/history", $data);
    }

    public function verifyCodes()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialStocktakingService->verifyCodes($data);
        return $this->json($resp, $resp['code']);
    }

    public function acceptScannerStocktaking()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialStocktakingService->acceptStocktaking($data, "SCANNER");
        return $this->json($resp, $resp['code']);
    }

    public function acceptManualStocktaking()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialStocktakingService->acceptStocktaking($data, "MANUAL");
        return $this->json($resp, $resp['code']);
    }

    public function getStocktakingDocument($idStocktaking)
    {
        $resp = $this->materialStocktakingService->getPDFData($idStocktaking);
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