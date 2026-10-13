<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\MaterialInventoryService;
use App\User\Services\UnitService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;

class InventoryController extends Controller
{
    private MaterialInventoryService $inventoryService;
    private UnitService $unitService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->inventoryService = $serviceFactory->createMaterialInventoryService();
        $this->unitService = $serviceFactory->createUnitService();
    }

    public function overview()
    {
        $this->view('inventory/inventory', [
            'rows' => $this->inventoryService->getStockLevelsSplittedByCategory(),
            'units' => $this->unitService->getAll(),
        ]);
    }

    public function legacyOverview()
    {
        return new RedirectResponse(ROOT . '/materials/inventory');
    }

    public function updateMinimum($idMaterial)
    {
        $request = Request::createFromGlobals();
        try {
            $data = $request->toArray();
        } catch (\Symfony\Component\HttpFoundation\Exception\JsonException $exception) {
            return $this->json(['success' => false, 'description' => 'INVALID_DATA'], 422);
        }
        $minimum = $data['minimum_quantity_per_day'] ?? null;
        if (!is_numeric($minimum) || !is_finite((float) $minimum) || (float) $minimum < 0) {
            return $this->json(['success' => false, 'description' => 'INVALID_DATA'], 422);
        }
        $response = $this->inventoryService->patch((int) $idMaterial, [
            'id_material' => (int) $idMaterial,
            'minimum_quantity_per_day' => (float) $minimum,
        ]);
        return $this->json($response, $response['code'] ?? 200);
    }

    public function eraseInventory()
    {
        $response = $this->inventoryService->eraseInventory();
        return $this->json($response, $response['code'] ?? 200);
    }
}
