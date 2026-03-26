<?php
namespace App\User\Controllers\Material\Price;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\Material\Price\PriceListService;

class PriceChangeController extends Controller
{
    private PriceListService $priceListService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->priceListService = $serviceFactory->createPriceListService();
    }

    /**
     * GET /price-changes/{idNotification}
     * Widok 2: szczegóły batcha zmian cen + lock on open
     */
    public function batchDetails($batchId)
    {
        $batchId = (int)$batchId;
        $data['batch']           = $this->safeFetch([$this->priceListService, 'getBatchDetails'], $this->warnings, [$batchId]);
        $data['id_notification'] = $batchId;
        $this->view("material/price/price_change_batch", $data);
    }

    /**
     * POST /ajax/price-changes/{idNotification}/confirm
     * Potwierdza przeczytanie batcha
     */
    public function ajaxConfirmRead($batchId)
    {
        $batchId = (int)$batchId;
        $result = $this->priceListService->confirmBatchRead($batchId);
        return $this->json(['success' => $result]);
    }
}

