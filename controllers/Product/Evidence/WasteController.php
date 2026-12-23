<?php
namespace App\User\Controllers\Product\Evidence;

use App\User\Controllers\Controller;
use App\User\Services\Product\Evidence\WasteService;
use App\User\Services\ProductService;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class WasteController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private WasteService $wasteService
    )
    {
    }

    public function overview()
    {
        if ($screen = ShopDashboardScreen::data('products', 'pdb_products', 'pertes')) { $this->view('shop-dashboard/index', $screen); return; }
        $dateFrom = date('Y-m-d');
        $dateTo = date('Y-m-d');

        if (!empty($_GET['date_from'])) {
            $dateFrom = $_GET['date_from'];
        }

        if (!empty($_GET['date_to'])) {
            $dateTo = $_GET['date_to'];
        }

        $data['date_from'] = $dateFrom;
        $data['date_to'] = $dateTo;
        $data['app_currency_symbol'] = APP_CURRENCY_SYMBOL;

        $data['evidence'] = $this->wasteService->getAll($dateFrom, $dateTo);

        $this->view("product/evidence/waste/overview", $data);
    }

    public function ajaxGetGeneralSummaryPDF()
    {
        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo = $_GET['date_to'] ?? null;

        $resp = $this->wasteService->getGeneralSummaryPDF($dateFrom, $dateTo);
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

    public function ajaxGetFullSummaryPDF()
    {
        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo = $_GET['date_to'] ?? null;

        $resp = $this->wasteService->getFullSummaryPDF($dateFrom, $dateTo);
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