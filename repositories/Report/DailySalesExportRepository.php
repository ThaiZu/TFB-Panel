<?php

namespace App\User\Repositories\Report;

use App\User\Core\ApiClient;

/** Reads of the daily sales export. Only rows of the given shop are kept. */
class DailySalesExportRepository
{
    private const PARALLEL = 4;

    public function __construct(private ApiClient $apiClient) {}

    /**
     * Everything except the ticket lines. A value is null when it could not be read.
     *
     * @throws \RuntimeException when the tickets of the day cannot be read (code: HTTP status)
     */
    public function day(int $shop, string $day, string $weekBefore): array
    {
        $responses = $this->apiClient->getMany([
            'tickets' => "/shops/$shop/transactions?date=$day",
            'ticketsBefore' => "/shops/$shop/transactions?date=$weekBefore",
            'summary' => "/shops/$shop/statistics/daily-summary?date=$day",
            'employees' => "/shops/$shop/employees",
            'corrections' => "/shops/$shop/sales-corrections?" . http_build_query(['created_from' => $day, 'created_to' => $day, 'per_page' => 100, 'page' => 1]),
            'catalogue' => "/shops/$shop/products/available",
            'soldProducts' => "/shops/$shop/statistics/sales/product-category-groups?date_from=$day&date_to=$day",
        ], 40, self::PARALLEL);
        if (!$responses['tickets']['success']) {
            throw new \RuntimeException('Tickets unavailable', $responses['tickets']['code']);
        }
        $rows = static fn (string $key) => $responses[$key]['success'] ? self::rows($responses[$key]['data']) : null;
        $tickets = static fn (?array $list) => $list === null ? null
            : array_values(array_filter($list, static fn ($row) => (int)($row['id'] ?? 0) > 0 && self::ofShop($row, $shop)));
        $summary = $responses['summary']['success'] ? $responses['summary']['data'] : null;

        return [
            'tickets' => $tickets($rows('tickets')),
            'ticketsBefore' => $tickets($rows('ticketsBefore')),
            'summary' => is_array($summary['data'] ?? null) ? $summary['data'] : $summary,
            'employees' => $rows('employees'),
            'corrections' => $rows('corrections'),
            'catalogue' => $rows('catalogue'),
            'soldProducts' => $rows('soldProducts'),
        ];
    }

    /** Tickets with their products, by id. A ticket that could not be read is absent. */
    public function ticketDetails(int $shop, array $ids): array
    {
        $endpoints = [];
        foreach ($ids as $id) $endpoints[(int)$id] = '/transactions/' . (int)$id . '?include=products';
        $details = [];
        foreach ($this->apiClient->getMany($endpoints, 20, self::PARALLEL) as $id => $response) {
            if (!$response['success']) continue;
            $ticket = is_array($response['data']['data'] ?? null) ? $response['data']['data'] : $response['data'];
            if (self::ofShop($ticket, $shop)) $details[$id] = $ticket;
        }
        return $details;
    }

    private static function ofShop(array $row, int $shop): bool
    {
        return !isset($row['id_shop']) || (int)$row['id_shop'] === $shop;
    }

    /** The rows of a list, bare or under data / items / results. */
    private static function rows(array $body): array
    {
        if (array_is_list($body)) return array_values(array_filter($body, 'is_array'));
        foreach (['data', 'items', 'results'] as $key) {
            if (is_array($body[$key] ?? null)) return self::rows($body[$key]);
        }
        return [];
    }
}
