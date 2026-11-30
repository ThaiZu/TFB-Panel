<?php

namespace App\User\Controllers\Shop;

use App\User\Controllers\Controller;
use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;
use GlobalRegistry;

final class MenuAvailabilityController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function data(): mixed
    {
        header('Cache-Control: private, no-store');
        $user = GlobalRegistry::get('user');
        $shop = is_object($user) ? (int)$user->getIdShop() : 0;
        if ($shop < 1) return $this->json(['success' => false], 403);

        $path = '/shops/'.$shop.'/product-menu-availability';
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
                $input = json_decode(file_get_contents('php://input'));
                if (!$input instanceof \stdClass || !FranchiseCsrf::validate($input->_csrf ?? null)) {
                    return $this->json(['success' => false], 403);
                }
                if (!is_array($input->menu_available_days ?? null)) {
                    return $this->json(['success' => false], 422);
                }
                $response = $this->api->put($path, ['menu_available_days' => $input->menu_available_days]);
            } else {
                $response = $this->api->get($path);
            }
            if (!($response['success'] ?? false) || !is_array($response['data']['menu_available_days'] ?? null)) {
                $code = (int)($response['code'] ?? 0);
                return $this->json(['success' => false], in_array($code, [401, 403, 404, 422], true) ? $code : 502);
            }
            return $this->json(['success' => true, 'data' => $response['data']]);
        } catch (\Throwable $e) {
            error_log('[Product menu availability] Request failed: '.$e->getCode());
            return $this->json(['success' => false], 502);
        }
    }
}
