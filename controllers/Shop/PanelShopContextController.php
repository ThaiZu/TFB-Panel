<?php
namespace App\User\Controllers\Shop;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Core\ServiceFactory;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\JsonResponse;

final class PanelShopContextController extends Controller
{
    public function __construct(private ServiceFactory $factory) {}

    public function current(): JsonResponse
    {
        return $this->json(['context'=>GlobalRegistry::get('panel_shop_context')]);
    }

    public function switchShop(): JsonResponse
    {
        $context = GlobalRegistry::get('panel_shop_context');
        if (!$context || !$context['is_supervisor'] || !FranchiseCsrf::validate($_POST['_csrf'] ?? null)) {
            return $this->json(['error'=>'FORBIDDEN'], 403);
        }
        $target = filter_var($_POST['shop_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$target) return $this->json(['error'=>'INVALID_SHOP'], 422);
        $status = $this->factory->createAuthService()->switchShop($target, $context['context_version']);
        if ($status !== 200) return $this->json(['error'=>'SHOP_SWITCH_FAILED'], $status);
        $active = GlobalRegistry::get('panel_shop_context');
        header('X-Panel-Context: '.$active['marker']);
        return $this->json(['context'=>$active]);
    }
}
