<?php

namespace App\User\Controllers\Shop;

use App\User\Controllers\Controller;
use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\JsonResponse;

final class CombinedProductSettingsController extends Controller
{
    private const SIZES = ['L', 'XL', 'XXL'];
    private const ERRORS = [
        'COMBINED_PRODUCT_PILOT_ALREADY_ENABLED',
        'COMBINED_PRODUCT_PRICE_INVALID',
        'COMBINED_PRODUCT_INVENTORY_REQUIRED',
    ];

    public function __construct(private ApiClient $api) {}

    public function data(): JsonResponse
    {
        header('Cache-Control: private, no-store');
        $user = GlobalRegistry::get('user');
        $shopId = is_object($user) ? (int) $user->getIdShop() : 0;
        if ($shopId < 1) {
            return $this->json(['success' => false], 403);
        }

        $path = '/shops/' . $shopId . '/combined-product-settings';
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
                $input = json_decode(file_get_contents('php://input'));
                if (!$input instanceof \stdClass || !FranchiseCsrf::validate($input->_csrf ?? null)) {
                    return $this->json(['success' => false], 403);
                }
                $prices = $this->parsePrices($input->prices ?? null);
                if (!is_bool($input->enabled ?? null) || $prices === null
                    || ($input->enabled && in_array(null, $prices, true))) {
                    return $this->json(['success' => false, 'error' => 'COMBINED_PRODUCT_PRICE_INVALID'], 422);
                }

                $response = $this->api->put($path, ['enabled' => $input->enabled, 'prices' => $prices]);
            } else {
                $response = $this->api->get($path);
            }

            if (!($response['success'] ?? false)) {
                $status = (int) ($response['code'] ?? 0);
                $error = $response['description'] ?? null;
                return $this->json(
                    ['success' => false, 'error' => in_array($error, self::ERRORS, true) ? $error : null],
                    in_array($status, [401, 403, 404, 409, 422], true) ? $status : 502
                );
            }

            $data = $response['data'];
            if (!is_bool($data['enabled'] ?? null) || !is_bool($data['can_manage'] ?? null)
                || !is_bool($data['inventory_ready'] ?? null) || !is_array($data['prices'] ?? null)
                || $this->parsePrices((object) $data['prices']) === null) {
                return $this->json(['success' => false], 502);
            }

            return $this->json(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            error_log('[Combined product settings] Request failed: ' . $e->getCode());
            return $this->json(['success' => false], 502);
        }
    }

    private function parsePrices(mixed $input): ?array
    {
        if (!$input instanceof \stdClass || count((array) $input) !== count(self::SIZES)) {
            return null;
        }
        $prices = [];
        foreach (self::SIZES as $size) {
            if (!property_exists($input, $size)) {
                return null;
            }
            $value = $input->{$size};
            if ($value !== null && (!is_string($value) || preg_match('/\A[0-9]+(?:\.[0-9]{1,2})?\z/', $value) !== 1
                || strspn($value, '0.') === strlen($value))) {
                return null;
            }
            $prices[$size] = $value;
        }

        return $prices;
    }
}
