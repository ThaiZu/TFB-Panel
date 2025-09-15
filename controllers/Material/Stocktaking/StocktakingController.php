<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\MaterialStocktakingService;
use App\User\Core\ServiceFactory;
use App\User\Services\MaterialInventoryService;
use App\User\Services\MaterialService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class StocktakingController extends Controller
{
    private MaterialStocktakingService $materialStocktakingService;
    private MaterialInventoryService $materialInventoryService;
    private MaterialService $materialService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialStocktakingService = $serviceFactory->createMaterialStocktakingService();
        $this->materialInventoryService = $serviceFactory->createMaterialInventoryService();
        $this->materialService = $serviceFactory->createMaterialService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }


    public function manual()
    {
        $data['materials_in_inventory'] = $this->materialInventoryService->getStockLevelsSplittedByCategory();
        $data['categories'] = $this->materialInventoryService->getUniqueCategories($data['materials_in_inventory']);
        $data['materials'] = $this->materialService->getAll();

        $this->view("material/stocktaking/manual", $data);
    }

    public function scanner()
    {
        $this->view("material/stocktaking/scanner", []);
    }

    public function editStocktakingByScanner($idStocktaking)
    {
        $data['stocktaking'] = $this->materialStocktakingService->getById($idStocktaking);
        $this->view("material/stocktaking/scanner_edit", $data);
    }
//100302110000000001000020250101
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

    public function ajaxEditStocktakingByScanner($idStocktaking)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialStocktakingService->editStocktaking($idStocktaking, $data, "SCANNER");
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

    public function ajaxRevertLastStocktaking()
    {
        $resp = $this->materialStocktakingService->revertLastStocktaking();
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
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }



}