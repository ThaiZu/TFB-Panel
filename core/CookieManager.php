<?php
namespace App\User\Core;

class CookieManager {


    public function setAuthCookie(JWTModel $jwtObj, $expiry_token_date)
    {

        $res_access = setcookie('user_access_token', $jwtObj->getToken(), [
            'expires' => strtotime($expiry_token_date), // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        if(!$res_access) return false;

        $res_expiry = setcookie('user_access_token_expiry', $expiry_token_date, [
            'expires' => strtotime($expiry_token_date), // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        if(!$res_expiry) return false;

        return true;
    }

    public function setRefreshCookie(JWTModel $jwtObj, $expiry_token_date)
    {
        $res_access = setcookie('user_refresh_token', $jwtObj->getRefreshToken(), [
            'expires' => strtotime($expiry_token_date), // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        if(!$res_access) return false;

        $res_expiry = setcookie('user_refresh_token_expiry', $expiry_token_date, [
            'expires' => strtotime($expiry_token_date), // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        if(!$res_expiry) return false;

        return true;
    }

    public function unsetCookies()
    {
        setcookie('user_refresh_token', '', [
            'expires' => time() - 3600, // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        setcookie('user_refresh_token_expiry', '', [
            'expires' => time() - 3600, // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        setcookie('user_access_token', '', [
            'expires' => time() - 3600, // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        setcookie('user_access_token_expiry', '', [
            'expires' => time() - 3600, // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',]);
    }


    public function getAccessToken()
    {
        return $_COOKIE['user_access_token'] ?? null;
    }

    public function getRefreshToken()
    {
        return $_COOKIE['user_refresh_token'] ?? null;
    }

    public function getAccessTokenExpiryTime()
    {
        return $_COOKIE['user_access_token_expiry'] ?? null;
    }

    public function getRefreshTokenExpiryTime()
    {
        return $_COOKIE['user_refresh_token_expiry'] ?? null;
    }

    public function setAppModeCookie($appMode)
    {
        setcookie('app_mode', $appMode, [
            'expires' => time() + (30 * 24 * 60 * 60), // 30 dni
            'path' => '/',
            'secure' => true,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }

}