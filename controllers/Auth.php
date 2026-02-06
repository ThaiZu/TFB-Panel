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

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $errors = LoginValidator::validate($_POST);

            if (!empty($errors)) {
                $this->view("login/login", ['errors' => $errors]);
            }

            $user = $this->authService->login($_POST);

            //TODO:  redirect na dashboard, wyświetlić dane sesyjne w navbarze
            if ($user) {
                if(GlobalRegistry::get("appMode") == "pwa") {
                    redirect("Pwa/Dashboard");
                } else {
                    redirect("Statistic/sales");
                }
            }
        }

        $this->view("login/login");
    }

    public function logout() {
        $this->authService->logout();
        redirect('Auth');
    }
}