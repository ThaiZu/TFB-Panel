<?php
namespace App\User\Controllers;
use App\User\Core\ServiceFactory;
use App\Validators\LoginValidator;
use GlobalRegistry;
require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
class Auth extends Controller
{
    private $authService;
    public function __construct(ServiceFactory $serviceFactory) {
        $this->authService = $serviceFactory->createAuthService();
    }
    public function index() {
        $isPwa = GlobalRegistry::get("appMode") === "pwa";
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = LoginValidator::validate($_POST);
            if (!empty($errors)) {
                $view = $isPwa ? "login/pwa_login" : "login/login";
                $this->view($view, ['errors' => $errors]);
                return;
            }
            $user = $this->authService->login($_POST);
            if ($user) {
                if ($isPwa) {
                    redirect("pwa");
                } else {
                    redirect("Statistic/sales");
                }
            }
        }
        $view = $isPwa ? "login/pwa_login" : "login/login";
        $this->view($view);
    }
    public function logout() {
        $this->authService->logout();
        redirect('Auth');
    }
}
