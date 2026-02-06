<?php
namespace App\User\Middleware;

use App\User\Core\CookieManager;
use App\User\Services\AuthService;
use DateTime;

class AuthMiddleware {
    private $authService;


    public function __construct(
        AuthService $authService) {
        $this->authService = $authService;
    }

    public function handle()
    {
        if ($this->authService->ensureValidSession()) {
            return;
        }

        $this->authService->logout();
        Redirect("Auth");
        exit;
    }
}