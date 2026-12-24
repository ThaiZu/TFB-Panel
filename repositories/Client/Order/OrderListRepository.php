<?php
declare(strict_types=1);

namespace App\User\Repositories\Client\Order;

use App\User\Core\ApiClient;
use RuntimeException;

/** Reads of the printed order lists. Only rows of the given shop are kept. */
class OrderListRepository
{
    private const TIMEOUT_SECONDS = 40;

    public function __construct(private ApiClient $apiClient) {}

    /**
     * Orders to pick up from $from to $to (both included) with their products and, when asked, the products of the shop
     * by id: an order line does not carry its category.
     * The API leaves out webshop orders whose online payment is not confirmed.
     *
     * @return array{orders: list<array>, catalogue: array<int, array>}
     */
    public function read(int $shop, string $from, string $to, bool $withCatalogue): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop access required', 403);
        $endpoints = ['orders' => "/shops/$shop/client-orders?" . http_build_query(['date_from' => $from, 'date_to' => $to, 'include' => 'products'])];
        if ($withCatalogue) $endpoints['catalogue'] = "/shops/$shop/products/available";
        $responses = $this->apiClient->getMany($endpoints, self::TIMEOUT_SECONDS);

        // The API answers "none" with a 404.
        $none = $responses['orders']['code'] === 404
            && str_starts_with((string)($responses['orders']['data']['description'] ?? ''), 'NO_ORDERS');
        $orders = $none ? [] : self::rows($responses['orders']);
        $orders = array_values(array_filter($orders, static function (array $order) use ($shop, $from, $to): bool {
            $day = substr((string)($order['pick_up_datetime'] ?? ''), 0, 10);
            return (int)($order['id_shop'] ?? 0) === $shop && $day >= $from && $day <= $to;
        }));

        return ['orders' => $orders, 'catalogue' => $withCatalogue ? array_column(self::rows($responses['catalogue']), null, 'id') : []];
    }

    private static function rows(array $response): array
    {
        $body = $response['data'];
        $rows = is_array($body) && !array_is_list($body) ? ($body['data'] ?? null) : $body;
        if (!$response['success'] || !is_array($rows)) {
            $code = (int)$response['code'];
            throw new RuntimeException('Unable to read orders', in_array($code, [401, 403], true) ? $code : 502);
        }
        return array_values(array_filter($rows, 'is_array'));
    }
}
