<?php
namespace App\User\Controllers;

use App\User\Core\ServiceFactory;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class Shop extends Controller
{
    private $shopCostService;
    private $costService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->shopCostService = $serviceFactory->createShopCostService();
        $this->costService = $serviceFactory->createCostService();
    }

    public function maintenance($action = null, $id = null)
    {
        if ($screen = ShopDashboardScreen::data('costs', 'pdb_c_costs', '')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['action'] = $action;

        $data['cost_types'] = $this->costService->getAll();


        $this->view("shop/costs", $data);
    }

    public function addCost()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->shopCostService->insert($data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function updateCost($id)
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->shopCostService->update($id, $data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function deleteCost($id)
    {
        $response = $this->shopCostService->delete($id);
        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function loadCostData($month_year)
    {
        $response = $this->shopCostService->getCostsForMonthYear($month_year);
        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function copyCosts()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->shopCostService->copyFromPreviousMonth($data['target_period'] ?? '');
        header('Content-Type: application/json');
        echo json_encode($response);
    }


}