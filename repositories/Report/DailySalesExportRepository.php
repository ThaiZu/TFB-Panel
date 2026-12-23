<?php

namespace App\User\Repositories\Report;

use App\User\Core\ApiClient;

/** Reads of the sales export. Only rows of the given shop are kept. */
class DailySalesExportRepository
{
    private const PARALLEL = 4;

    public function __construct(private ApiClient $apiClient) {}

    /**
     * A day without its ticket lines. A value is null when it could not be read.
     *
     * @throws \RuntimeException when the tickets of the day cannot be read (code: HTTP status)
     */
    public function day(int $shop, string $day, string $dayBefore): array
    {
        $responses = $this->read([
            'tickets' => "/shops/$shop/transactions?date=$day",
            'ticketsBefore' => "/shops/$shop/transactions?date=$dayBefore",
            'summary' => "/shops/$shop/statistics/daily-summary?date=$day",
            'corrections' => "/shops/$shop/sales-corrections?" . http_build_query(['created_from' => $day, 'created_to' => $day, 'per_page' => 100, 'page' => 1]),
            'soldProducts' => "/shops/$shop/statistics/sales/product-category-groups?date_from=$day&date_to=$day",
        ], 40);
        if (!$responses['tickets']['success']) {
            throw new \RuntimeException('Tickets unavailable', $responses['tickets']['code']);
        }
        $tickets = static fn (?array $list) => $list === null ? null
            : array_values(array_filter($list, static fn ($row) => (int)($row['id'] ?? 0) > 0 && self::ofShop($row, $shop)));
        $summary = $responses['summary']['success'] ? $responses['summary']['data'] : null;

        return [
            'tickets' => $tickets(self::rowsOf($responses['tickets'])),
            'ticketsBefore' => $tickets(self::rowsOf($responses['ticketsBefore'])),
            'summary' => is_array($summary['data'] ?? null) ? $summary['data'] : $summary,
            'corrections' => self::rowsOf($responses['corrections']),
            'soldProducts' => self::rowsOf($responses['soldProducts']),
        ];
    }

    /** What does not depend on the day; null when it could not be read. */
    public function shop(int $shop): array
    {
        return array_map(self::rowsOf(...), $this->read(['employees' => "/shops/$shop/employees", 'catalogue' => "/shops/$shop/products/available"], 40));
    }

    /** The products of the shop; null when they could not be read. */
    public function catalogue(int $shop): ?array
    {
        return self::rowsOf($this->read(['catalogue' => "/shops/$shop/products/available"], 40)['catalogue']);
    }

    /** Tickets with their products, by id. A ticket that could not be read is absent. */
    public function ticketDetails(int $shop, array $ids): array
    {
        $endpoints = [];
        foreach ($ids as $id) $endpoints[(int)$id] = '/transactions/' . (int)$id . '?include=products';
        $details = [];
        foreach ($this->read($endpoints, 20) as $id => $response) {
            if (!$response['success']) continue;
            $ticket = is_array($response['data']['data'] ?? null) ? $response['data']['data'] : $response['data'];
            if (self::ofShop($ticket, $shop)) $details[$id] = $ticket;
        }
        return $details;
    }

    /** Orders planned from $from to $to, with their products; null when they could not be read. */
    public function orders(int $shop, string $from, string $to): ?array
    {
        $response = $this->read(['orders' => "/shops/$shop/client-orders?" . http_build_query(['date_from' => $from, 'date_to' => $to, 'include' => 'products'])], 40)['orders'];
        // The API answers "none" with a 404.
        if ($response['code'] === 404 && str_starts_with((string)($response['data']['description'] ?? ''), 'NO_ORDERS')) return [];
        $orders = self::rowsOf($response);
        return $orders === null ? null : array_values(array_filter($orders, static fn ($row) => (int)($row['id'] ?? 0) > 0 && self::ofShop($row, $shop)));
    }

    /** Parallel reads; those that got no usable answer are asked once more. */
    private function read(array $endpoints, int $timeoutSeconds): array
    {
        $responses = $this->apiClient->getMany($endpoints, $timeoutSeconds, self::PARALLEL);
        $failed = array_filter($responses, static fn ($response) => !$response['success'] && ($response['code'] < 400 || $response['code'] === 429 || $response['code'] >= 500));
        // Nothing answered: the API is down, do not insist.
        if ($failed && count($failed) < count($responses)) {
            $responses = array_replace($responses, $this->apiClient->getMany(array_intersect_key($endpoints, $failed), $timeoutSeconds, self::PARALLEL));
        }
        return $responses;
    }

    private static function rowsOf(array $response): ?array
    {
        return $response['success'] ? self::rows($response['data']) : null;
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
