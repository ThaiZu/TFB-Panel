<?php
namespace App\User\Repositories\Office;

use App\User\Core\ApiClient;
use RuntimeException;

class OfficeRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function request(int $shop, string $method, string $path = '', array $data = []): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop required', 403);
        $url = '/panel/shops/' . $shop . '/offices' . $path;
        $response = match ($method) {
            'GET' => $this->apiClient->get($url),
            'POST' => $this->apiClient->post($url, $data),
            'PATCH' => $this->apiClient->patch($url, $data),
            'PUT' => $this->apiClient->put($url, $data),
            'DELETE' => $this->apiClient->delete($url),
            default => throw new RuntimeException('Invalid method', 422),
        };
        if (!($response['success'] ?? false)) {
            $code = (int)($response['code'] ?? 502);
            $description = (string)($response['description'] ?? 'Office request failed');
            throw new RuntimeException($description, in_array($code, [400,401,403,404,409,422,503], true) ? $code : 502);
        }
        $result = $response['data'] ?? [];
        if (!is_array($result)) throw new RuntimeException('Invalid response', 502);
        return $result;
    }
}
