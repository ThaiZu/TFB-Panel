<?php
namespace App\User\Services;

use App\User\Core\CookieManager;
use App\User\Core\JWTModel;
use App\User\Repositories\LoginRepository;
use App\User\Core\JWTService;
use DateTime;

class AuthService {
    private $loginRepository;
    private $cookieManager;
    private $jwtService;

    public function __construct(
        LoginRepository $loginRepository,
        CookieManager $cookieManager,
        JwtService $jwtService) {
        $this->loginRepository = $loginRepository;
        $this->jwtService = $jwtService;
        $this->cookieManager = $cookieManager;
    }

//    public function login($data) {
//        $jwtObj = $this->loginRepository->login($data);
//
//        return $this->doToken($jwtObj);
//    }

    public function login($data) {
        $jwtObj = $this->loginRepository->login($data);
        if(is_null($jwtObj)) return false;

        $logged = $this->setCookiesProcedure($jwtObj);
        if ($logged) {
            require_once __DIR__.'/../core/FranchiseCsrf.php';
            \App\User\Core\FranchiseCsrf::clear();
        }
        return $logged;
    }

    private function setCookiesProcedure(JWTModel $jwtObj){

        $expiryTokenDate = $this->jwtService->getExpiryTokenDate($jwtObj->getToken());
        $expiryRefreshTokenDate = $this->jwtService->getExpiryRefreshTokenDate($jwtObj->getRefreshToken());

        if(!$this->cookieManager->setAuthCookie($jwtObj, $expiryTokenDate)) return false;
        if(!$this->cookieManager->setRefreshCookie($jwtObj, $expiryRefreshTokenDate)) return false;

        return true;
    }

    public function logout() {
        $this->cookieManager->unsetCookies();
    }

    public function refreshTokens($refreshToken){
        $jwtObj = $this->loginRepository->refresh($refreshToken);

        if(!$jwtObj) return false;

        return $this->setCookiesProcedure($jwtObj);
    }

    public function isAuthenticated(): bool
    {
        $accessExpiry = $this->cookieManager->getAccessTokenExpiryTime();
        $refreshExpiry = $this->cookieManager->getRefreshTokenExpiryTime();

        if (!$accessExpiry || !$refreshExpiry) {
            return false;
        }

        $now = new DateTime();

        // access token nadal ważny
        if (new DateTime($accessExpiry) > $now) {
            return true;
        }

        // access wygasł, ale refresh nadal ważny
        if (new DateTime($refreshExpiry) > $now) {
            return true;
        }

        return false;
    }

    private function hasValidAccessToken(): bool
    {
        $expiry = $this->cookieManager->getAccessTokenExpiryTime();
        return $expiry && new DateTime($expiry) > new DateTime();
    }

    private function canRefreshToken(): bool
    {
        $expiry = $this->cookieManager->getRefreshTokenExpiryTime();
        return $expiry && new DateTime($expiry) > new DateTime();
    }

    public function ensureValidSession(): bool
    {
        if ($this->hasValidAccessToken()) {
            return true;
        }

        if ($this->canRefreshToken()) {
            return $this->refreshTokens($this->cookieManager->getRefreshToken());
        }

        return false;
    }

//    public function doToken($jwtObj){
//        if($jwtObj){
//            $decodedTokenObj = $this->jwtService->getDecodedTokenObj($jwtObj->getToken());
//            $decodedRefreshTokenObj = $this->jwtService->getDecodedRefreshTokenObj($jwtObj->getRefreshToken());
//            $this->sessionManager->setToken('token', $jwtObj->getToken(), $decodedTokenObj->getExpiryDate());
//            $this->sessionManager->setToken('refresh_token', $jwtObj->getRefreshToken(), $decodedRefreshTokenObj->getExpiryDate());
//
//            $this->sessionManager->setCurrentUser([
//                'id' => $decodedTokenObj->getIdOwner(),
//                'id_shop' => $decodedTokenObj->getOwnerIdShop(),
//                'display_name' => $decodedTokenObj->getOwnerName(),
//                'role' => $decodedTokenObj->getOwnerRole(),
//                'language' => $decodedTokenObj->getOwnerLang(),
//                'head_role' => $decodedTokenObj->getOwnerHearRole(),
//                'permissions' => $decodedTokenObj->getOwnerPermissions()
//            ]);
//            return true;
//        }
//        return null;
//    }

//    public function logout() {
//        $this->sessionManager->destroy();
//    }
//
//    public function refreshToken($refreshToken)
//    {
//        return $this->loginRepository->refresh($refreshToken);
//    }

}