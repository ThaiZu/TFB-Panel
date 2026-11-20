<?php
namespace App\User\Controllers\Me;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Routing\Route;
use App\User\Services\EmployeeService;
use App\User\Services\ShopService;

class ProfileController extends Controller
{

    public function __construct(
        private EmployeeService $employeeService,
        private ShopService $shopService,
        private \App\User\Services\AuthService $authService,
    )
    {
    }

    #[Route('GET', '/me')]
    public function overview()
    {
        $data['me'] = $this->employeeService->getById(\GlobalRegistry::get('user')->getId(), ['positions', 'competencies']);
        $data['shop'] = $this->shopService->getCurrent();

        $data['pin_csrf'] = FranchiseCsrf::token();
        $data['language_error'] = $this->languageError;
        $data['pin_result']=$this->pinResult;
        $this->view('me/overview', $data);
    }

    private ?string $pinResult=null;
    #[Route('POST', '/me/pin')]
    public function changePin()
    {
        if (!\App\User\Core\FranchiseCsrf::validate($_POST['_csrf'] ?? null)) {
            http_response_code(403);$this->pinResult='csrf';
        } else {
            $result=$this->authService->changePin($_POST);
            $this->pinResult=($result['status'] ?? 0)===200 ? 'success' : match($result['error'] ?? '') {
                'PANEL_PIN_CURRENT_INVALID'=>'current','PANEL_PIN_INVALID'=>'invalid','PANEL_AUTH_LIMIT'=>'limit',default=>'unavailable',
            };
        }
        unset($_POST['current_pin'],$_POST['new_pin'],$_POST['pin_confirm']);
        $this->overview();
    }

    private bool $languageError = false;

    #[Route('POST', '/me/settings')]
    public function saveSettings(): void
    {
        $language = $_POST['lang_code'] ?? null;
        if (!FranchiseCsrf::validate($_POST['_csrf'] ?? null)) {
            http_response_code(403);
        } elseif (!in_array($language, ['pl', 'en', 'fr', 'nl', 'it'], true)) {
            http_response_code(422);
        } else {
            $employeeId = \GlobalRegistry::get('user')->getId();
            $result = $this->employeeService->patch($employeeId, ['lang_code' => $language]);
            if (($result['success'] ?? false) === true) {
                header('Location: ' . ROOT . '/me', true, 303);
                return;
            }
            http_response_code(502);
        }

        $this->languageError = true;
        $this->overview();
    }
}
