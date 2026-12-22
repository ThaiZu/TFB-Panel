<?php

declare(strict_types=1);

namespace App\User\Controllers\Production;

use App\User\Controllers\Controller;
use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\JsonResponse;

final class ProductionReconciliationController extends Controller
{
    public function __construct(private ApiClient $api)
    {
    }

    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('production', 'pdb_production', 'retours')) { $this->view('shop-dashboard/index', $screen); return; }
        $this->view('production-reconciliation/index', [
            'shop_id' => $this->shop(),
            'csrf' => FranchiseCsrf::token(),
            'asset_version' => hash_file('sha256', __DIR__ . '/../../public/assets/js/production-reconciliation.js'),
        ]);
    }

    public function data(): JsonResponse
    {
        header('Cache-Control: private, no-store');
        $shop = $this->shop();
        if ($shop < 1) {
            return $this->json(['success' => false], 403);
        }
        $date = $_GET['date'] ?? '';
        if (!is_string($date)) {
            return $this->json(['success' => false], 422);
        }
        $query = $date === '' ? '' : '?' . http_build_query(['date' => $date]);
        return $this->respond($this->api->get($this->path($shop) . $query), true);
    }

    public function approve(): JsonResponse
    {
        header('Cache-Control: private, no-store');
        $shop = $this->shop();
        if ($shop < 1 || !FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            return $this->json(['success' => false], 403);
        }

        $raw = file_get_contents('php://input', false, null, 0, 2097153);
        if (!is_string($raw) || strlen($raw) > 2097152) {
            return $this->json(['success' => false], 413);
        }
        $body = json_decode($raw, true, 64);
        if (!is_array($body) || array_is_list($body)) {
            return $this->json(['success' => false], 422);
        }

        return $this->respond($this->api->post($this->path($shop) . '/approve', $body));
    }

    private function shop(): int
    {
        $user = GlobalRegistry::get('user');
        return is_object($user) && method_exists($user, 'getIdShop') ? (int) $user->getIdShop() : 0;
    }

    private function path(int $shop): string
    {
        return '/shops/' . $shop . '/production-reconciliation';
    }

    private function respond(array $result, bool $read = false): JsonResponse
    {
        if (($result['success'] ?? false) === true) {
            $data = $result['data'] ?? null;
            if ($read && is_array($data)) {
                $data = $data['data'] ?? null;
            }
            if (is_array($data)) {
                return $this->json(['success' => true, 'data' => $data]);
            }
        }

        $status = (int) ($result['code'] ?? $result['error'] ?? 502);
        if (!in_array($status, [400, 401, 403, 404, 409, 413, 422, 503], true)) {
            $status = 502;
        }
        return $this->json(['success' => false], $status);
    }
}
