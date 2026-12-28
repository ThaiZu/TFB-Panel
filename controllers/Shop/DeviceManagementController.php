<?php
namespace App\User\Controllers\Shop;

use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Shop\PrintAssignmentRepository;
use GlobalRegistry;

final class DeviceManagementController extends Controller
{
    public function __construct(private PrintAssignmentRepository $repository) {}
    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('settings', 'pdb_settings', 'appareils')) { $this->view('shop-dashboard/index', $screen); return; }
        header('Cache-Control: private, no-store');
        $this->view('shop/devices', ['csrf' => FranchiseCsrf::token(), 'asset_version' => substr(hash_file('sha256', __DIR__.'/../../public/assets/js/shop-devices.js'), 0, 12)]);
    }
    public function data(): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $user = GlobalRegistry::get('user');
            $shop = is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;
            $assignment = null;
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($body) || !FranchiseCsrf::validate($body['_csrf'] ?? null)) throw new \RuntimeException('Forbidden', 403);
                $assignment = self::assignment($body);
            }
            return $this->json(['success' => true, 'data' => $this->repository->request($shop, $assignment)], 200);
        } catch (\Throwable $e) {
            $code = in_array($e->getCode(), [401,403,409,422], true) ? $e->getCode() : 502;
            error_log('[Print assignments] Device configuration failed ('.$code.')');
            return $this->json(['success' => false], $code);
        }
    }

    private static function assignment(array $body): array
    {
        $modes = [
            'product_label' => ['device', 'paused'],
            'webshop_order' => ['device'],
            'recipe_ticket' => ['device', 'paused', 'inherit_webshop'],
            'order_list' => ['device', 'paused', 'local'],
            'order_product_list' => ['device', 'paused', 'local'],
            'pickup_list' => ['device', 'paused', 'local'],
        ];
        $type = $body['type'] ?? null;
        $mode = $body['mode'] ?? null;
        $id = $body['device_id'] ?? null;
        if (!is_string($type) || !in_array($mode, $modes[$type] ?? [], true)
            || ($mode === 'device' ? !is_int($id) || $id < 1 : $id !== null)) {
            throw new \RuntimeException('Invalid print assignment', 422);
        }
        $assignment = ['type' => $type, 'mode' => $mode, 'device_id' => $id];
        if (array_key_exists('auto_receipts', $body)) {
            if ($type !== 'product_label' || !is_bool($body['auto_receipts'])) {
                throw new \RuntimeException('Invalid automatic label setting', 422);
            }
            $assignment['auto_receipts'] = $body['auto_receipts'];
        }
        return $assignment;
    }
}
