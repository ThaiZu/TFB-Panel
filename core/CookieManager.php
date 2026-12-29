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
            'samesite' => 'Lax',
        ]);

        if(!$res_access) return false;
        $_COOKIE['user_access_token'] = $jwtObj->getToken();

        $res_expiry = setcookie('user_access_token_expiry', $expiry_token_date, [
            'expires' => strtotime($expiry_token_date), // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if(!$res_expiry) return false;
        $_COOKIE['user_access_token_expiry'] = $expiry_token_date;

        return true;
    }

    public function setRefreshCookie(JWTModel $jwtObj, $expiry_token_date)
    {
        $res_access = setcookie('user_refresh_token', $jwtObj->getRefreshToken(), [
            'expires' => strtotime($expiry_token_date), // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if(!$res_access) return false;
        $_COOKIE['user_refresh_token'] = $jwtObj->getRefreshToken();

        $res_expiry = setcookie('user_refresh_token_expiry', $expiry_token_date, [
            'expires' => strtotime($expiry_token_date), // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if(!$res_expiry) return false;
        $_COOKIE['user_refresh_token_expiry'] = $expiry_token_date;

        return true;
    }

    /** @param bool $keepMailbox the session only ended: the mailbox of the shop stays sealed on the device for the same account */
    public function unsetCookies(bool $keepMailbox = false)
    {
        require_once __DIR__.'/FranchiseCsrf.php';
        FranchiseCsrf::clear();
        require_once __DIR__.'/MailboxCookie.php';
        if (!$keepMailbox) MailboxCookie::clear();
        setcookie('user_refresh_token', '', [
            'expires' => time() - 3600, // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        setcookie('user_refresh_token_expiry', '', [
            'expires' => time() - 3600, // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        setcookie('user_access_token', '', [
            'expires' => time() - 3600, // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        setcookie('user_access_token_expiry', '', [
            'expires' => time() - 3600, // Poprawiony timestamp
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',]);

        unset(
            $_COOKIE['user_refresh_token'],
            $_COOKIE['user_refresh_token_expiry'],
            $_COOKIE['user_access_token'],
            $_COOKIE['user_access_token_expiry']
        );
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
