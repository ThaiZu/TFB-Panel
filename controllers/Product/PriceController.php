<?php
namespace App\User\Controllers\Product;
use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\AvailabilityPeriodService;
use App\User\Services\Benchmark\AnalysisService;
use App\User\Services\Product\CategoryService;
use App\User\Services\ProductService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
class PriceController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private AnalysisService $analysisService,
        private AvailabilityPeriodService $availabilityPeriodService,
        private CategoryService $categoryService
    ) {}

    #[Route('GET', '/products/price-list')]
    public function priceManage(): void
    {
        if ($screen = ShopDashboardScreen::data('products', 'pdb_products', 'tarifs')) { $this->view('shop-dashboard/index', $screen); return; }
        $dateTo   = $_GET['date'] ?? date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime($dateTo . ' -180 days'));

        $data['dateTo']    = $dateTo;
        $data['dateFrom']  = $dateFrom;

        $breakdown = $this->analysisService->getBreakdownByCompetitorAndProduct($dateFrom, $dateTo);
        $data['breakdown']            = $breakdown;
        $data['products']             = $this->productService->getAvailableToSale(['date' => $dateTo, 'include' => ['availability_periods', 'current_period', 'portions', 'economics']]);
//        $data['categories']           = $this->productService->getUniqueCategories($data['products']);
        $data['categories']           = $this->categoryService->getUsed();
        $data['category_price_coefficients'] = [];
        foreach ($data['categories'] as $category) {
            $data['category_price_coefficients'][$category->getId()] = $category->getPriceCoefficient();
        }
        try {
            $data['saleStatuses'] = $this->productService->getSaleStatuses();
        } catch (\Exception $error) {
            error_log('Panel price list sale diagnostics unavailable');
            $data['saleStatuses'] = [];
        }
        $data['periods']              = $this->availabilityPeriodService->getAll();
        $data['active_periods']              = $this->getActivePeriodsFromProducts($data['products']);

        // O(n) — jeden przebieg przez breakdown, dostęp do produktu O(1) via array-key
        $data['competitorPriceIndex'] = $this->buildCompetitorPriceIndex($breakdown);

        // O(n) — statystyki per kategoria (ile produktów ma dane konkurencji)
        $data['categoryCompetitorStats'] = $this->buildCategoryCompetitorStats(
            $data['products'],
            $data['competitorPriceIndex']
        );

        $this->view('product/price/manage', $data);
    }

    /**
     * Wyciąga unikalne okresy dostępności które faktycznie występują w produktach.
     * Zwraca tylko aktywne okresy (is_active = 1).
     * @param array $products
     * @return array
     */
    private function getActivePeriodsFromProducts(array $products): array
    {
        $periodsMap = [];

        foreach ($products as $product) {
            $availabilityPeriods = $product->getAvailabilityPeriods();
            if (empty($availabilityPeriods)) {
                continue;
            }

            foreach ($availabilityPeriods as $period) {
                // Filtruj tylko aktywne okresy
                if (!$period->isActive()) {
                    continue;
                }

                $periodId = $period->getId();
                if (!isset($periodsMap[$periodId])) {
                    $periodsMap[$periodId] = $period;
                }
            }
        }

        // Zwróć jako array indeksowany numerycznie
        return array_values($periodsMap);
    }

    /**
     * Buduje mapę: productId => [
     *   'min'         => float,
     *   'max'         => float,
     *   'count'       => int,
     *   'competitors' => [['name' => string, 'price' => float|null, 'lastSeen' => string|null]]
     * ]
     * Złożoność O(n) względem liczby rekordów breakdown.
     */
    private function buildCompetitorPriceIndex(array $breakdown): array
    {
        $index = [];
        foreach ($breakdown as $row) {
            $pid   = $row->getMyProductId();
            $price = $row->getCompetitorPriceUsed(); // ?float
            $name  = $row->getCompetitorName();
            $seen  = $row->getLastSeen();

            if (!isset($index[$pid])) {
                $index[$pid] = [
                    'min'          => $price ?? 0.0,
                    'max'          => $price ?? 0.0,
                    'count'        => 1,
                    'min_entry'    => ['name' => $name, 'price' => $price, 'lastSeen' => $seen],
                    'max_entry'    => ['name' => $name, 'price' => $price, 'lastSeen' => $seen],
                    'competitors'  => [],
                ];
            } else {
                $index[$pid]['count']++;
                if ($price !== null) {
                    if ($price < $index[$pid]['min']) {
                        $index[$pid]['min']       = $price;
                        $index[$pid]['min_entry'] = ['name' => $name, 'price' => $price, 'lastSeen' => $seen];
                    }
                    if ($price > $index[$pid]['max']) {
                        $index[$pid]['max']       = $price;
                        $index[$pid]['max_entry'] = ['name' => $name, 'price' => $price, 'lastSeen' => $seen];
                    }
                }
            }
            $index[$pid]['competitors'][] = [
                'name'     => $name,
                'price'    => $price,
                'lastSeen' => $seen,
            ];
        }
        // Mediana cen konkurencji — punkt odniesienia dla indeksacji cen.
        foreach ($index as &$entry) {
            $prices = array_values(array_filter(
                array_column($entry['competitors'], 'price'),
                static fn ($price) => $price !== null
            ));
            sort($prices);
            $count = count($prices);
            if ($count === 0) {
                $entry['median'] = null;
                continue;
            }
            $middle = intdiv($count, 2);
            $entry['median'] = $count % 2 === 1
                ? (float) $prices[$middle]
                : round(((float) $prices[$middle - 1] + (float) $prices[$middle]) / 2, 2);
        }
        unset($entry);
        return $index;
    }
    /**
     * Buduje mapę: categoryId => ['total' => int, 'with_data' => int, ...]
     * Jeden przebieg O(n) po produktach.
     */
    private function buildCategoryCompetitorStats(array $products, array $competitorPriceIndex): array
    {
        $stats = [];
        foreach ($products as $product) {
            $catId = $product->getIdCategory();
            if (!isset($stats[$catId])) {
                $stats[$catId] = [
                    'total'          => 0,
                    'with_data'      => 0,
                    'marge_sum'      => 0.0,
                    'marge_count'    => 0,
                    'avg_marge'      => null,
                    'below_expected' => 0,
                ];
            }
            $stats[$catId]['total']++;
            if (isset($competitorPriceIndex[$product->getId()])) {
                $stats[$catId]['with_data']++;
            }
            $marge    = $product->calcMarge();
            $expected = $product->getExpectedMargin();
            if ($marge !== null) {
                $stats[$catId]['marge_sum']   += $marge;
                $stats[$catId]['marge_count'] += 1;
            }
            if ($marge !== null && $expected !== null && $marge < (float)$expected) {
                $stats[$catId]['below_expected']++;
            }
        }
        // Oblicz średnią marżę per kategoria
        foreach ($stats as &$s) {
            if ($s['marge_count'] > 0) {
                $s['avg_marge'] = round($s['marge_sum'] / $s['marge_count'], 1);
            }
        }
        unset($s);
        return $stats;
    }
    public function ajaxUpdatePrice(int $idProduct): Response
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);
        if (empty($data)) {
            return $this->json([], 404);
        }
        $resp = $this->productService->updateSalesPrice($idProduct, $data);
        return $this->json($resp, $resp['code']);
    }
    public function ajaxUpdatePortionPrice(int $idProductPortion): Response
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);
        if (empty($data)) {
            return $this->json([], 404);
        }
        $resp = $this->productService->updatePortionSalesPrice($idProductPortion, $data);
        return $this->json($resp, $resp['code']);
    }

    public function ajaxCostBreakdown(int $idProduct): Response
    {
        $response = $this->productService->getCostBreakdown($idProduct);
        return $this->json($response, (int) ($response['code'] ?? 500));
    }

    public function ajaxGeneratePriceListDocument(): Response
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);
        $resp = $this->productService->getPriceList($data);
        if (!$resp['success']) {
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
