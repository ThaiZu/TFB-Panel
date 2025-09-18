<?php
namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class PriceController extends Controller
{
    private $productService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->productService = $serviceFactory->createProductService();
    }

    public function priceManage()
    {
        $data['products'] = $this->productService->getAvailableToSale();
        $data['categories'] = $this->productService->getUniqueCategories($data['products']);
        $this->view('product/price/manage', $data);
    }

    public function ajaxUpdatePrice($idProduct)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->productService->updateSalesPrice($idProduct, $data);
        return $this->json($resp, $resp['code']);
    }

    public function ajaxGeneratePriceListDocument()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $resp = $this->productService->getPriceList($data);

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