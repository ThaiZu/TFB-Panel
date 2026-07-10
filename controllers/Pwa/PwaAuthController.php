<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\Validators\LoginValidator;

class PwaAuthController extends Controller
{
    private $authService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->authService = $serviceFactory->createAuthService();
    }

    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = LoginValidator::validate($_POST);
            if (!empty($errors)) {
                $this->view('login/pwa_login', ['errors' => $errors]);
                return;
            }
            $user = $this->authService->login($_POST);
            if ($user) {
                Redirect("pwa");
                exit;
            }
            $this->view('login/pwa_login', ['errors' => ['Nieprawidlowy login lub haslo']]);
            return;
        }

        $this->view('login/pwa_login');
    }
}