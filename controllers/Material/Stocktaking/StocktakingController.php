<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\MaterialStocktakingService;
use App\User\Core\ServiceFactory;
use App\User\Routing\Route;
use App\User\Services\MaterialInventoryService;
use App\User\Services\MaterialService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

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

    #[Route('GET', '/stocktakings/manual')]
    public function manual()
    {
        if ($screen = ShopDashboardScreen::data('stock', 'pdb_stock', 'inventaire')) { $this->view('shop-dashboard/index', $screen); return; }

        $data['materials_in_inventory'] = $this->materialInventoryService->getStockLevelsSplittedByCategory();
        $data['categories'] = $this->materialInventoryService->getUniqueCategories($data['materials_in_inventory']);
        $data['materials'] = $this->materialService->getAll();
        $data['pack_options'] = $this->materialService->getPackOptionsForAll();

        $this->view("material/stocktaking/manual", $data);
    }

    #[Route('GET', '/stocktakings/scanner')]
    public function scanner()
    {
        if ($screen = ShopDashboardScreen::data('stock', 'pdb_stock', 'scanner')) { $this->view('shop-dashboard/index', $screen); return; }
        $this->view("material/stocktaking/scanner", []);
    }

    #[Route('GET', '/stocktakings/{idStocktaking:\d+}/edit/scanner')]
    public function editStocktakingByScanner($idStocktaking)
    {
        $data['stocktaking'] = $this->materialStocktakingService->getById($idStocktaking);
        $this->view("material/stocktaking/scanner_edit", $data);
    }


//100302110000000001000020250101
    #[Route('GET', '/stocktakings/history')]
    public function history()
    {
        if ($screen = ShopDashboardScreen::data('stock', 'pdb_stock', 'historique')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['stocktakings'] = $this->materialStocktakingService->getAll();
        $this->view("material/stocktaking/history", $data);
    }

    #[Route('GET', '/ajax/materials/stocktaking/verify-codes')]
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

    #[Route('GET', '/ajax/materials/stocktaking/accept-stocktaking/scanner')]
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

    #[Route('GET', '/ajax/stocktakings/{idStocktaking:\d+}/scanner')]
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

    #[Route('POST', '/ajax/materials/stocktaking/accept-stocktaking/manual')]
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

    #[Route('GET', '/ajax/stocktakings/revert-last')]
    public function ajaxRevertLastStocktaking()
    {
        $resp = $this->materialStocktakingService->revertLastStocktaking();
        return $this->json($resp, $resp['code']);
    }

    #[Route('GET', '/ajax/materials/stocktaking/{idStocktaking:\d+}/document')]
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