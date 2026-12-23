<?php
namespace App\User\Controllers\Me;

use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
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
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $screen = ShopDashboardScreen::data('settings', 'pdb_settings', 'profil')) { $this->view('shop-dashboard/index', $screen); return; }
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

    /** The same change for the settings screen: JSON in, the sentence to show out. */
    public function changePinJson(): mixed
    {
        header('Cache-Control: private, no-store');
        if (!FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) return $this->json(['error' => 'Cette page est ouverte depuis trop longtemps : rechargez-la, puis recommencez.'], 403);
        $input = json_decode((string)file_get_contents('php://input', false, null, 0, 1024), true);
        $input = is_array($input) ? array_intersect_key($input, ['current_pin' => 1, 'new_pin' => 1, 'pin_confirm' => 1]) : [];
        try { $result = $this->authService->changePin($input); }
        catch (\Throwable $error) { error_log('PIN change: ' . $error::class); $result = ['status' => 503]; }
        if (($result['status'] ?? 0) === 200) return $this->json(['ok' => true, 'texte' => 'Votre PIN est changé.'], 200);
        [$code, $text] = match ($result['error'] ?? '') {
            'PANEL_PIN_CURRENT_INVALID' => [422, 'Le PIN actuel n’est pas le bon.'],
            'PANEL_PIN_INVALID' => [422, 'TF Buddy refuse ce nouveau PIN : quatre chiffres, différents de l’actuel, saisis deux fois à l’identique.'],
            'PANEL_AUTH_LIMIT' => [429, 'Trop d’essais : attendez quelques minutes avant de recommencer.'],
            default => [503, 'Le PIN n’a pas pu être changé. Réessayez dans un moment.'],
        };
        return $this->json(['error' => $text], $code);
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
