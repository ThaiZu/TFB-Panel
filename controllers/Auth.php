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
                    // Redirect back to the page the user was on before being sent to login
                    $next = $_GET['next'] ?? null;
                    if ($next && str_starts_with($next, '/') && !str_contains($next, '//') && !str_contains($next, 'javascript:')) {
                        header('Location: ' . ROOT . $next);
                        die;
                    }
                    redirect("statistics/sales");
                }
            }
        }
        $view = $isPwa ? "login/pwa_login" : "login/login";
        $this->view($view);
    }
    public function logout() {
        $this->authService->logout();
        $appMode = GlobalRegistry::get("appMode");
        if ($appMode === "pwa") {
            redirect('pwa/login');
        } else {
            redirect('Auth');
        }
    }
}
