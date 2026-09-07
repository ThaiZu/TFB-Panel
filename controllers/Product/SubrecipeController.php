<?php

namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\Product\SubrecipeService;
use Symfony\Component\HttpFoundation\Response;

class SubrecipeController extends Controller
{
    private SubrecipeService $subrecipeService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->subrecipeService = $serviceFactory->createSubrecipeService();
    }

    public function manage()
    {
        $data['subrecipes'] = $this->subrecipeService->getAll();

        $this->view('product/subrecipe/manage', $data);
    }

    public function downloadTechnicalSheet(int $id): Response
    {
        $response = $this->subrecipeService->getTechnicalSheet($id);

        if (!($response['success'] ?? false)) {
            return $this->json($response, $response['code'] ?? 500);
        }

        $filename = htmlspecialchars($response['filename'] ?: "subrecipe-{$id}-technical-sheet.pdf");
        $pdfData = $response['data'];

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length' => strlen($pdfData),
            ]
        );
    }
}
