<?php
namespace App\User\Controllers\Shop;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Shop\OrderPrinterRepository;
use GlobalRegistry;

final class DeviceManagementController extends Controller
{
    public function __construct(private OrderPrinterRepository $repository) {}
    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $this->view('shop/devices', ['csrf' => FranchiseCsrf::token(), 'asset_version' => substr(hash_file('sha256', __DIR__.'/../../public/assets/js/shop-devices.js'), 0, 12)]);
    }
    public function data(): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $user = GlobalRegistry::get('user');
            $shop = is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;
            $device = null;
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($body) || !FranchiseCsrf::validate($body['_csrf'] ?? null)) throw new \RuntimeException('Forbidden', 403);
                if (!is_int($body['device_id'] ?? null) || $body['device_id'] <= 0) throw new \RuntimeException('Invalid device', 422);
                $device = $body['device_id'];
            }
            return $this->json(['success' => true, 'data' => $this->repository->request($shop, $device)], 200);
        } catch (\Throwable $e) {
            $code = in_array($e->getCode(), [401,403,409,422], true) ? $e->getCode() : 502;
            error_log('[Order printer] Device configuration failed ('.$code.')');
            return $this->json(['success' => false], $code);
        }
    }
}
