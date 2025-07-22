<?php

namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    private $productService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->productService = $serviceFactory->createProductService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage()
    {
        $data['products'] = $this->productService->getAvailableToSale();

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view("product/manage", $data);
    }

    public function getAllergensDocument()
    {
        $resp = $this->productService->getAllergenSummaryDocument();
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