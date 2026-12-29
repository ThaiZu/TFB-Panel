<?php
namespace App\User\Controllers\Benchmark;


use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\Benchmark\CompetitorService;
use App\User\Services\KnowledgeBase\KnowledgeBaseResourceCategoryService;
use App\User\Services\KnowledgeBase\KnowledgeBaseResourceService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use App\User\Services\ShopService;
use Symfony\Component\HttpFoundation\Request;

class CompetitorController extends Controller
{
    public function __construct(
        private CompetitorService $competitorService
    ){}

    #[Route('GET', '/benchmarks/competitors')]
    public function overview()
    {
        if ($screen = ShopDashboardScreen::data('competition', 'pdb_competition')) {
            $this->view('shop-dashboard/index', $screen);
            return;
        }
        $competitors = $this->competitorService->getByShop(['observations']);
        $data['competitors'] = $this->competitorService->fillCompetitorData($competitors);
        $data['drawer'] = ShopDashboardScreen::data('competitors', 'pdb_competition', 'liste');

        $this->view("benchmark/competitor/overview", $data);
    }

    #[Route('GET', '/benchmarks/competitors/{id:\d+}')]
    public function single($id)
    {
        $data['competitor'] = $this->competitorService->getById($id);

        $this->view("benchmark/competitor/overview", $data);
    }

    #[Route('POST', '/benchmarks/competitors')]
    public function ajaxInsert()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $resp = $this->competitorService->insert($data);
        return $this->json($resp, $resp['code']);
    }

    #[Route('PATCH', '/ajax/benchmarks/competitors/{id:\d+}')]
    public function ajaxUpdate($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $resp = $this->competitorService->update($id, $data);
        return $this->json($resp, $resp['code']);
    }

    #[Route('DELETE', '/ajax/benchmarks/competitors/{id:\d+}')]
    public function ajaxDelete($id)
    {
        $resp = $this->competitorService->delete($id);
        return $this->json($resp);
    }
}