<?php
namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\AvailabilityPeriodService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class AvailabilityPeriodController extends Controller
{
    private AvailabilityPeriodService $availabilityPeriodService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->availabilityPeriodService = $serviceFactory->createAvailabilityPeriodService();
    }

    public function overview()
    {
        if ($screen = ShopDashboardScreen::data('products', 'pdb_products', 'periodes')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['periods'] = $this->safeFetch([$this->availabilityPeriodService, 'getAll'], $this->warnings);
        $this->view("product/availability_period/overview", $data);
    }

    public function ajaxGenerateDocumentForProductsByPeriod($idPeriod)
    {
        $resp = $this->availabilityPeriodService->generateDocumentForProductsByPeriod($idPeriod);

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

    public function ajaxGenerateBulkDocumentForProductsByPeriod()
    {
        $request = Request::createFromGlobals();
        $data = $this->getJson($request);

        $ids = $data['ids'] ?? [];

        if(empty($ids)){
            return $this->json(['success' => false, 'message' => 'No periods selected'], 400);
        }

        $resp = $this->availabilityPeriodService->generateBulkDocumentForProductsByPeriod(['ids' => $ids]);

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
