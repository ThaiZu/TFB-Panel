<?php
namespace App\User\Repositories\Shop;

use App\User\Core\ApiClient;

final class OrderPrinterRepository
{
    public function __construct(private ApiClient $api) {}
    public function request(int $shop, ?int $device = null): array
    {
        if ($shop <= 0) throw new \RuntimeException('Forbidden', 403);
        $path = '/panel/shops/'.$shop.'/order-printer';
        $response = $device === null ? $this->api->get($path) : $this->api->put($path, ['device_id' => $device]);
        if (!($response['success'] ?? false) || !is_array($response['data'] ?? null)) {
            $code = (int)($response['code'] ?? 502);
            throw new \RuntimeException('Device configuration unavailable', in_array($code, [401,403,409,422], true) ? $code : 502);
        }
        $data = $response['data'];
        if (($data['success'] ?? false) === true && is_array($data['data'] ?? null)) $data = $data['data'];
        return $data;
    }
}
