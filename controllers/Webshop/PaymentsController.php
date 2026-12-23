<?php
namespace App\User\Controllers\Webshop;

use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use App\User\Core\FranchiseCsrf;
use App\User\Services\Webshop\PaymentsService;
use GlobalRegistry;

final class PaymentsController extends Controller
{
    public function __construct(private PaymentsService $service) {}

    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('webshop', 'pdb_webshop', 'paiements')) { $this->view('shop-dashboard/index', $screen); return; }
        header('Cache-Control: private, no-store');
        $this->view('webshop-payments/index', [
            'csrf' => FranchiseCsrf::token(),
            'asset_version' => substr(hash_file('sha256', __DIR__ . '/../../public/assets/js/webshop-payments.js'), 0, 12),
        ]);
    }

    public function data(string $action): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $input = [];
            if ($action !== 'status') {
                $input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($input)) throw new \RuntimeException('Invalid input', 422);
                if (!FranchiseCsrf::validate($input['_csrf'] ?? null)) throw new \RuntimeException('Forbidden', 403);
            }
            $user = GlobalRegistry::get('user');
            $shop = is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;
            return $this->json(['success' => true, 'data' => $this->service->request($shop, $action, $input)]);
        } catch (\Throwable $e) {
            $code = $e instanceof \JsonException ? 422 : (in_array($e->getCode(), [401,403,409,422,503], true) ? $e->getCode() : 502);
            $allowed = ['migration_required', 'stripe_not_configured', 'seller_data_missing',
                'seller_confirmation_required', 'stripe_return_url_invalid', 'stripe_creation_reconciliation_required',
                'stripe_platform_setup_required', 'stripe_provider_unavailable', 'stripe_account_missing', 'stripe_unavailable',
                'stripe_retry_confirmation_required', 'stripe_attempt_in_progress', 'stripe_creation_result_unknown'];
            $reason = in_array($e->getMessage(), $allowed, true) ? $e->getMessage()
                : match ($code) {401,403 => 'denied', 409 => 'conflict', 422 => 'invalid', default => 'failed'};
            return $this->json(['success' => false, 'reason' => $reason], $code);
        }
    }
}
