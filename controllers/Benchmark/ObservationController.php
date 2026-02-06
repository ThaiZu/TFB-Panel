<?php
namespace App\User\Controllers\Benchmark;


use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\Benchmark\CompetitorService;
use App\User\Services\Benchmark\ObservationService;
use App\User\Services\KnowledgeBase\KnowledgeBaseResourceCategoryService;
use App\User\Services\KnowledgeBase\KnowledgeBaseResourceService;
use App\User\Services\ShopService;
use Symfony\Component\HttpFoundation\Request;

class ObservationController extends Controller
{
    public function __construct(
        private CompetitorService $competitorService,
        private ObservationService $observationService
    ){}

    #[Route('GET', '/benchmarks/competitors/{id:\d+}/observations')]
    public function observationByCompetitor($id)
    {
        $data['competitor'] = $this->competitorService->getById($id);
        $data['observations'] = $this->observationService->getByCompetitorId($id, ['items']);
        $this->view("benchmark/observation/overview_by_competitor", $data);
    }


    #[Route('POST', '/ajax/benchmarks/competitors/{competitorId:\d+}/observations')]
    public function ajaxInsert($competitorId)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $resp = $this->observationService->insert($competitorId, $data);
        return $this->json($resp, $resp['code']);
    }

    #[Route('GET', '/ajax/benchmarks/competitors/{competitorId:\d+}/observations/last')]
    public function ajaxGetLastByCompetitorId($competitorId)
    {
        $resp = $this->observationService->getLast($competitorId);
        return $this->json($resp, $resp['code']);
    }

    #[Route('DELETE', '/ajax/benchmarks/observations/{id:\d+}')]
    public function ajaxDelete($id)
    {
        $resp = $this->observationService->delete($id);
        return $this->json($resp);
    }
}