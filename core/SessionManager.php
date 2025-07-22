<?php
namespace App\Core;

class SessionManager {
    public function __construct() {

        if (session_status() == PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', 15);
            session_start();
        }
    }

    public function set($key, $value) {
        $_SESSION[$key] = $value;
    }

    public function get($key) {
        return $_SESSION[$key] ?? null;
    }

    public function delete($key) {
        unset($_SESSION[$key]);
    }

    public function destroy() {
        session_unset();
        session_destroy();
    }

    public function setCurrentUser($data){
        $this->set('current_user', [
            'id' => $data['id'],
            'id_shop' => $data['id_shop'] ?? null,
            'display_name' => $data['display_name'],
            'role' => $data['role'],
            'language' => $data['language'],
            'head_role' => $data['head_role'],
            'permissions' => $data['permissions']
        ]);
    }

    public function setToken($type, $token, $exp)
    {
        $_SESSION[$type]['token'] = $token;
        $_SESSION[$type]['exp_at'] = $exp;
//        $_SESSION[$type]['exp'] = $exp;
    }

    public function getToken()
    {
        return $_SESSION['token']['token'] ?? null;
    }

    public function getRefreshToken()
    {
        return $_SESSION['refresh_token']['token'] ?? null;
    }

    public function getTokenExpiryDate()
    {
        return $_SESSION['token']['exp_at'] ?? null;
    }

    public function getLanguage()
    {
        if(!isset($_SESSION['current_user']['language'])) return "en";

        return $_SESSION['current_user']['language'];
    }

}