<?php
namespace App\User\Repositories\Franchise;

use App\User\Core\ApiClient;
use RuntimeException;

/** Read-only transport. Order rules and shop authorization belong to API. */
class FranchiseOrderRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function getOrders(int $shopId, string $date): array
    {
        $data = $this->fetch($shopId, '?' . http_build_query(['date' => $date]));
        if (($data['date'] ?? null) !== $date || !isset($data['orders']) || !is_array($data['orders'])) {
            throw new RuntimeException('Invalid order response', 502);
        }
        foreach ($data['orders'] as $order) {
            $this->validateOrder($order, $shopId);
        }
        return $data;
    }

    public function getOrdersForRange(int $shopId, string $dateFrom, string $dateTo): array
    {
        $data = $this->fetch($shopId, '?' . http_build_query(['date_from' => $dateFrom, 'date_to' => $dateTo]));
        if (($data['date_from'] ?? null) !== $dateFrom || ($data['date_to'] ?? null) !== $dateTo
            || !is_array($data['orders'] ?? null) || !is_array($data['summary'] ?? null)
            || !is_array($data['production'] ?? null)) {
            throw new RuntimeException('Invalid order range response', 502);
        }
        foreach ($data['orders'] as $order) $this->validateOrder($order, $shopId);
        return $data;
    }

    public function getOrder(int $shopId, int $id): array
    {
        if ($id <= 0) {
            throw new RuntimeException('Invalid order identifier', 404);
        }
        $data = $this->fetch($shopId, '/' . $id);
        $this->validateOrder($data, $shopId);
        if ((int)$data['id'] !== $id) {
            throw new RuntimeException('Invalid order response', 502);
        }
        return $data;
    }

    public function getOverview(int $shopId, string $date, bool $dashboard = false): array
    {
        if ($shopId <= 0) throw new RuntimeException('Shop access required', 403);
        $resource = $dashboard ? 'dashboard' : 'preparation';
        $response = $this->apiClient->get("/panel/shops/{$shopId}/franchise/{$resource}?" . http_build_query(['date' => $date]));
        if (!($response['success'] ?? false)) {
            $code = (int)($response['code'] ?? 502);
            throw new RuntimeException('Unable to read preparation', in_array($code, [401, 403, 404, 422], true) ? $code : 502);
        }
        $data = $response['data'] ?? null;
        if (!is_array($data) || ($data['date'] ?? null) !== $date || !is_array($data['orders'] ?? null)
            || !is_array($data['summary'] ?? null) || !is_array($data['production'] ?? null)) {
            throw new RuntimeException('Invalid preparation response', 502);
        }
        foreach ($data['orders'] as $order) $this->validateOrder($order, $shopId);
        if ($dashboard && (!is_array($data['delivery']['routes'] ?? null) || !is_array($data['delivery']['unassigned'] ?? null))) {
            throw new RuntimeException('Invalid dashboard response', 502);
        }
        return $data;
    }

    public function getRouteProductionSheet(int $shopId, string $date, int $routeId): array
    {
        if ($routeId <= 0) throw new RuntimeException('Invalid route identifier', 422);
        if ($shopId <= 0) throw new RuntimeException('Shop access required', 403);
        $response = $this->apiClient->get('/panel/shops/' . $shopId . '/franchise/routes/' . $routeId . '/production-sheet?' . http_build_query(['date' => $date]));
        if (!($response['success'] ?? false) || !is_array($response['data'] ?? null)) {
            throw new RuntimeException('Unable to read route production sheet', (int)($response['code'] ?? 502));
        }
        $data = $response['data'];
        if (($data['date'] ?? null) !== $date || !is_array($data['route'] ?? null)) {
            throw new RuntimeException('Invalid route production sheet response', 502);
        }
        if ((int)($data['route']['id'] ?? 0) !== $routeId || !is_array($data['route']['offices'] ?? null)) {
            throw new RuntimeException('Route not found', 404);
        }
        return $data;
    }

    public function getRouteProductionSheetPdf(int $shopId, string $date, int $routeId): array
    {
        if ($routeId <= 0) throw new RuntimeException('Invalid route identifier', 422);
        $response = $this->apiClient->get('/panel/shops/' . $shopId . '/franchise/routes/' . $routeId . '/production-sheet.pdf?' . http_build_query(['date' => $date]), false);
        if (!($response['success'] ?? false) || !is_string($response['data'] ?? null) || !str_starts_with($response['data'], '%PDF-')) {
            throw new RuntimeException('Route production sheet unavailable', (int)($response['code'] ?? 502));
        }
        return ['pdf' => $response['data'], 'filename' => $response['filename'] ?: 'delivery-route-' . $routeId . '-' . $date . '.pdf'];
    }

    public function getRouteOfficeProductionSheet(int $shopId, string $date, int $routeId, int $officeId, int $siteId): array
    {
        if ($routeId <= 0 || $officeId <= 0 || $siteId <= 0) throw new RuntimeException('Invalid route office identifier', 422);
        if ($shopId <= 0) throw new RuntimeException('Shop access required', 403);
        $path = '/panel/shops/' . $shopId . '/franchise/routes/' . $routeId . '/offices/' . $officeId . '/sites/' . $siteId . '/production-sheet?'
            . http_build_query(['date' => $date]);
        $response = $this->apiClient->get($path);
        if (!($response['success'] ?? false) || !is_array($response['data'] ?? null)) {
            throw new RuntimeException('Unable to read route office production sheet', (int)($response['code'] ?? 502));
        }
        $data = $response['data'];
        if (($data['date'] ?? null) !== $date || (int)($data['route']['id'] ?? 0) !== $routeId
            || (int)($data['office']['id'] ?? 0) !== $officeId || (int)($data['office']['site_id'] ?? 0) !== $siteId
            || !is_array($data['office']['orders'] ?? null)) {
            throw new RuntimeException('Invalid route office production sheet response', 502);
        }
        return $data;
    }

    public function getRouteOfficeProductionSheetPdf(int $shopId, string $date, int $routeId, int $officeId, int $siteId): array
    {
        if ($routeId <= 0 || $officeId <= 0 || $siteId <= 0) throw new RuntimeException('Invalid route office identifier', 422);
        $path = '/panel/shops/' . $shopId . '/franchise/routes/' . $routeId . '/offices/' . $officeId . '/sites/' . $siteId . '/production-sheet.pdf?'
            . http_build_query(['date' => $date]);
        $response = $this->apiClient->get($path, false);
        if (!($response['success'] ?? false) || !is_string($response['data'] ?? null) || !str_starts_with($response['data'], '%PDF-')) {
            throw new RuntimeException('Route office production sheet unavailable', (int)($response['code'] ?? 502));
        }
        return ['pdf' => $response['data'], 'filename' => $response['filename'] ?: 'delivery-route-' . $routeId . '-office-' . $officeId . '-' . $date . '.pdf'];
    }

    public function getRouteOfficeProductionList(int $shopId, string $date, int $routeId, int $officeId, int $siteId): array
    {
        if ($routeId <= 0 || $officeId <= 0 || $siteId <= 0) throw new RuntimeException('Invalid route office identifier', 422);
        $path = '/panel/shops/' . $shopId . '/franchise/routes/' . $routeId . '/offices/' . $officeId . '/sites/' . $siteId . '/production-list?'
            . http_build_query(['date' => $date]);
        $response = $this->apiClient->get($path);
        if (!($response['success'] ?? false) || !is_array($response['data'] ?? null)) {
            throw new RuntimeException('Unable to read route office production list', (int)($response['code'] ?? 502));
        }
        $data = $response['data'];
        if (($data['date'] ?? null) !== $date || (int)($data['route']['id'] ?? 0) !== $routeId
            || (int)($data['office']['id'] ?? 0) !== $officeId || (int)($data['office']['site_id'] ?? 0) !== $siteId
            || !is_array($data['production'] ?? null)) {
            throw new RuntimeException('Invalid route office production list response', 502);
        }
        return $data;
    }

    public function getRouteOfficeProductionListPdf(int $shopId, string $date, int $routeId, int $officeId, int $siteId): array
    {
        if ($routeId <= 0 || $officeId <= 0 || $siteId <= 0) throw new RuntimeException('Invalid route office identifier', 422);
        $path = '/panel/shops/' . $shopId . '/franchise/routes/' . $routeId . '/offices/' . $officeId . '/sites/' . $siteId . '/production-list.pdf?'
            . http_build_query(['date' => $date]);
        $response = $this->apiClient->get($path, false);
        if (!($response['success'] ?? false) || !is_string($response['data'] ?? null) || !str_starts_with($response['data'], '%PDF-')) {
            throw new RuntimeException('Route office production list unavailable', (int)($response['code'] ?? 502));
        }
        return ['pdf' => $response['data'], 'filename' => $response['filename'] ?: 'delivery-route-' . $routeId . '-office-' . $officeId . '-production-' . $date . '.pdf'];
    }

    private function fetch(int $shopId, string $suffix): array
    {
        if ($shopId <= 0) {
            throw new RuntimeException('Shop access required', 403);
        }
        $response = $this->apiClient->get("/panel/shops/{$shopId}/franchise/orders{$suffix}");
        if (!($response['success'] ?? false)) {
            $code = (int)($response['code'] ?? 502);
            throw new RuntimeException('Unable to read orders', in_array($code, [401, 403, 404, 409, 422], true) ? $code : 502);
        }
        $data = $response['data'] ?? null;
        if (!is_array($data)) {
            throw new RuntimeException('Invalid order response', 502);
        }
        return $data;
    }

    public function transition(int $shopId, int $id, int $expected, int $target): void
    {
        if ($shopId <= 0) throw new RuntimeException('Shop access required', 403);
        $response = $this->apiClient->post("/panel/shops/{$shopId}/franchise/orders/{$id}/preparation-status",
            ['expected_status' => $expected, 'target_status' => $target]);
        if (!($response['success'] ?? false)) {
            $code = (int)($response['code'] ?? 502);
            throw new RuntimeException('Unable to change preparation status', in_array($code, [401, 403, 404, 409, 422], true) ? $code : 502);
        }
    }

    public function settings(int $shop): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop access required', 403);
        $response = $this->apiClient->get("/panel/shops/{$shop}/franchise/preparation-settings");
        if (!($response['success'] ?? false) || !is_array($response['data'] ?? null)) throw new RuntimeException('Settings unavailable', 502);
        return $response['data'];
    }

    public function saveSettings(int $shop, array $data): void
    {
        if ($shop <= 0) throw new RuntimeException('Shop access required', 403);
        $response = $this->apiClient->post("/panel/shops/{$shop}/franchise/preparation-settings", $data);
        if (!($response['success'] ?? false)) throw new RuntimeException('Settings unavailable', (int)($response['code'] ?? 502));
    }

    private function validateOrder(mixed $order, int $shopId): void
    {
        if (!is_array($order) || (int)($order['id'] ?? 0) <= 0
            || (int)($order['id_shop'] ?? 0) !== $shopId
            || !isset($order['products']) || !is_array($order['products'])) {
            throw new RuntimeException('Invalid order response', 502);
        }
        foreach ($order['products'] as $product) {
            if (!is_array($product) || !isset($product['name'], $product['quantity'])
                || !is_string($product['name']) || !is_numeric($product['quantity'])) {
                throw new RuntimeException('Invalid order line response', 502);
            }
        }
    }
}
