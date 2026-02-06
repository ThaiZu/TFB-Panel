<?php
namespace App\User\Controllers\Benchmark;


use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\Benchmark\CompetitorService;
use App\User\Services\Benchmark\ObservationItemService;
use App\User\Services\Benchmark\ObservationService;
use App\User\Services\KnowledgeBase\KnowledgeBaseResourceCategoryService;
use App\User\Services\KnowledgeBase\KnowledgeBaseResourceService;
use App\User\Services\ProductService;
use App\User\Services\ShopService;
use Symfony\Component\HttpFoundation\Request;

class ObservationItemController extends Controller
{
    public function __construct(
        private ObservationService $observationService,
        private ObservationItemService $observationItemService,
        private ProductService $productService
    ){}

    #[Route('GET', '/benchmarks/observations/{id:\d+}/items')]
    public function itemsByObservationId($id)
    {
        $data['observation'] = $this->observationService->getById($id, ['items']);
        $data['products'] = $this->productService->getAvailableToSale();
        $data['unique_categories'] = $this->productService->getUniqueCategories($data['products']);

        $this->view("benchmark/observation/items", $data);
    }

    #[Route('POST', '/ajax/benchmarks/observations/{observationId:\d+}/items')]
    public function ajaxInsert($competitorId, $observationId)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $resp = $this->observationItemService->insert($competitorId, $observationId, $data);
        return $this->json($resp, $resp['code']);
    }

    #[Route('PATCH', '/ajax/benchmarks/observations/{observationId:\d+}/items/{itemId:\d+}')]
    public function ajaxUpdate($observationId, $itemId)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $resp = $this->observationItemService->update($observationId, $itemId, $data);
        return $this->json($resp, $resp['code']);
    }


    #[Route('DELETE', '/ajax/benchmarks/observations/{observationId:\d+}/items/{itemId:\d+}')]
    public function ajaxDelete($observationId, $itemId)
    {
        $resp = $this->observationItemService->delete($observationId, $itemId);
        return $this->json($resp);
    }

}