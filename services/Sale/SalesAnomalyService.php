<?php

namespace App\User\Services\Sale;

use App\User\Repositories\Sale\SalesAnomalyRepository;

class SalesAnomalyService
{
    private const STATUSES = [
        'NEW',
        'REVIEWED',
        'FALSE_POSITIVE',
        'CONFIRMED',
        'IGNORED',
    ];

    private const MATCH_TYPES = [
        'EXACT_PRODUCTS_AND_QUANTITIES',
        'SAME_PRODUCTS_DIFFERENT_QUANTITIES',
        'ONE_PRODUCT_DIFFERENCE',
    ];

    public function __construct(private SalesAnomalyRepository $salesAnomalyRepository)
    {
    }

    public function getAvailableStatuses(): array
    {
        return self::STATUSES;
    }

    public function getAvailableMatchTypes(): array
    {
        return self::MATCH_TYPES;
    }

    public function normalizeFilters(array $input): array
    {
        return [
            'date_from' => trim((string)($input['date_from'] ?? '')),
            'date_to' => trim((string)($input['date_to'] ?? '')),
            'status' => $this->normalizeCsvValue($input['status'] ?? ''),
            'match_type' => $this->normalizeCsvValue($input['match_type'] ?? ''),
            'payment_mismatch' => trim((string)($input['payment_mismatch'] ?? '')),
            'id_employee' => trim((string)($input['id_employee'] ?? '')),
            'min_severity_score' => trim((string)($input['min_severity_score'] ?? '')),
        ];
    }

    public function getDefaultScanValues(array $filters): array
    {
        $today = date('Y-m-d');

        return [
            'date_from' => $filters['date_from'] ?: $today,
            'date_to' => $filters['date_to'] ?: $today,
            'window_minutes' => 3,
        ];
    }

    public function getAlerts(array $filters): array
    {
        $response = $this->salesAnomalyRepository->getAlerts($this->stripEmptyFilters($filters));

        return [
            'success' => $response['success'] ?? false,
            'alerts' => $this->hydrateAlerts($response['data']['alerts'] ?? []),
            'description' => $response['description'] ?? null,
            'code' => $response['code'] ?? 500,
        ];
    }

    public function getAlert(int $id): array
    {
        $response = $this->salesAnomalyRepository->getAlert($id);
        $alert = $this->hydrateAlert($response['data']['alert'] ?? null);

        return [
            'success' => ($response['success'] ?? false) && !empty($alert),
            'alert' => $alert,
            'description' => $response['description'] ?? null,
            'code' => $response['code'] ?? 500,
        ];
    }

    public function downloadReportPdf(array $filters): array
    {
        return $this->salesAnomalyRepository->downloadReportPdf($this->stripEmptyFilters($filters));
    }

    public function detect(array $payload): array
    {
        $normalized = [
            'date_from' => trim((string)($payload['date_from'] ?? '')),
            'date_to' => trim((string)($payload['date_to'] ?? '')),
            'window_minutes' => (int)($payload['window_minutes'] ?? 3),
            'dry_run' => (bool)($payload['dry_run'] ?? false),
        ];

        $response = $this->salesAnomalyRepository->detect($normalized);
        $response['data'] = $response['data'] ?? [];

        return $response;
    }

    public function updateStatus(int $id, string $status): array
    {
        return $this->salesAnomalyRepository->updateStatus($id, trim($status));
    }

    public function buildComparisonRows(?array $alert): array
    {
        if (empty($alert)) {
            return [];
        }

        $explanation = $alert['explanation'] ?? [];
        $rows = [];

        foreach (($explanation['common_products'] ?? []) as $product) {
            $product = $this->normalizeProduct($product);
            $product['difference_type'] = ((float)$product['transaction_1_quantity'] === (float)$product['transaction_2_quantity'])
                ? 'SAME'
                : 'QUANTITY_DIFFERENT';
            $rows[$this->buildProductMapKey($product)] = $product;
        }

        foreach (($explanation['quantity_differences'] ?? []) as $product) {
            $product = $this->normalizeProduct($product);
            $product['difference_type'] = 'QUANTITY_DIFFERENT';
            $rows[$this->buildProductMapKey($product)] = $product;
        }

        foreach (($explanation['different_products'] ?? []) as $product) {
            $product = $this->normalizeProduct($product);
            $product['difference_type'] = ((float)$product['transaction_1_quantity'] <= 0 && (float)$product['transaction_2_quantity'] > 0)
                ? 'ADDED'
                : 'MISSING';
            $rows[$this->buildProductMapKey($product)] = $product;
        }

        $rows = array_values($rows);

        usort($rows, static function (array $left, array $right) {
            return strcasecmp((string)$left['product_name'], (string)$right['product_name']);
        });

        return $rows;
    }

    public function extractTransactionProducts(array $comparisonRows, string $quantityField): array
    {
        $products = [];

        foreach ($comparisonRows as $row) {
            if ((float)($row[$quantityField] ?? 0) <= 0) {
                continue;
            }

            $products[] = [
                'id_product' => $row['id_product'] ?? null,
                'product_name' => $row['product_name'] ?? '',
                'quantity' => $row[$quantityField],
                'difference_type' => $row['difference_type'] ?? 'SAME',
            ];
        }

        return $products;
    }

    public function extractScoreBreakdown(?array $alert): array
    {
        return $alert['metadata']['scoring']['breakdown'] ?? [];
    }

    public function extractSkippedScoringComponents(?array $alert): array
    {
        return $alert['metadata']['scoring']['skipped_components'] ?? [];
    }

    private function hydrateAlerts(array $alerts): array
    {
        return array_map(fn (array $alert) => $this->hydrateAlert($alert), $alerts);
    }

    private function hydrateAlert(?array $alert): ?array
    {
        if (empty($alert)) {
            return null;
        }

        $alert['explanation'] = $this->ensureArray($alert['explanation'] ?? ($alert['explanation_json'] ?? []));
        $alert['metadata'] = $this->ensureArray($alert['metadata'] ?? ($alert['metadata_json'] ?? []));

        return $alert;
    }

    private function ensureArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function normalizeCsvValue(mixed $value): string
    {
        if (is_array($value)) {
            $value = implode(',', array_filter(array_map('trim', $value)));
        }

        return trim((string)$value);
    }

    private function stripEmptyFilters(array $filters): array
    {
        return array_filter($filters, static fn ($value) => $value !== null && $value !== '');
    }

    private function normalizeProduct(array $product): array
    {
        return [
            'id_product' => $product['id_product'] ?? null,
            'product_name' => $product['product_name'] ?? '',
            'transaction_1_quantity' => $product['transaction_1_quantity'] ?? 0,
            'transaction_2_quantity' => $product['transaction_2_quantity'] ?? 0,
        ];
    }

    private function buildProductMapKey(array $product): string
    {
        return (string)($product['id_product'] ?? $product['product_name']);
    }
}
