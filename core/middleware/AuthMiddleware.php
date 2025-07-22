<?php
namespace App\User\Middleware;

use App\User\Core\CookieManager;
use App\User\Services\AuthService;
use DateTime;

class AuthMiddleware {
    private $authService;
    private $cookieManager;


    public function __construct(
        AuthService $authService,
        CookieManager $cookieManager) {
        $this->authService = $authService;
        $this->cookieManager = $cookieManager;
    }

    public function handle()
    {
        $access_token = $this->cookieManager->getAccessToken();
        $refreshToken = $this->cookieManager->getRefreshToken();
        $access_token_expiry_date_parsed = null;
        $refresh_token_expiry_date_parsed = null;
        if (!empty($this->cookieManager->getAccessTokenExpiryTime())) {
            $access_token_expiry_date_parsed = new DateTime($this->cookieManager->getAccessTokenExpiryTime());
        }
        if (!empty($this->cookieManager->getRefreshTokenExpiryTime())) {
            $refresh_token_expiry_date_parsed = new DateTime($this->cookieManager->getRefreshTokenExpiryTime());
        }

        if($access_token_expiry_date_parsed == null || $refresh_token_expiry_date_parsed == null){
            Redirect("Auth");
            exit;
        }

        if (
            isset($access_token) &&
            isset($refreshToken) &&
            $access_token_expiry_date_parsed > new DateTime() &&
            $refresh_token_expiry_date_parsed > new DateTime()
        ) {

            return;
        }

        if (!isset($refreshToken) || $refresh_token_expiry_date_parsed < new DateTime()) {
            Redirect("Auth");
            exit;
        }

        if (!$this->authService->refreshTokens($refreshToken)) {
            $this->authService->logout();
            Redirect("Auth");
            exit();
        } else {
            // Przekierowanie do bieżącej strony
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        }

    }
}