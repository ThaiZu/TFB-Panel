<?php
namespace App\User\Core {
    function setcookie(string $name,string $value,array $options):bool { return true; }
}
namespace {
    require_once __DIR__.'/../../public/vendor/autoload.php';
    require_once __DIR__.'/../../core/FranchiseCsrf.php';
    require_once __DIR__.'/../../core/CookieManager.php';
    require_once __DIR__.'/../../services/AuthService.php';
    $repository=new class extends \App\User\Repositories\LoginRepository {
        public bool $fail=false;
        public function __construct() {}
        public function login($data) { return $this->fail?null:new \App\User\Core\JWTModel(['token'=>'fixture-access','refresh_token'=>'fixture-refresh']); }
        public function refresh($refreshToken) { return new \App\User\Core\JWTModel(['token'=>'fixture-access','refresh_token'=>'fixture-refresh']); }
    };
    $jwt=new class extends \App\User\Core\JwtService {
        public function getExpiryTokenDate($token) {return '2030-01-01 00:00:00';}
        public function getExpiryRefreshTokenDate($token) { return '2030-01-01 00:00:00'; }
    };
    $cookies=new \App\User\Core\CookieManager();
    $service=new \App\User\Services\AuthService($repository,$cookies,$jwt);
    $token=\App\User\Core\FranchiseCsrf::token();
    $repository->fail=true;
    if ($service->login([])!==false || !\App\User\Core\FranchiseCsrf::validate($token)) throw new \RuntimeException('Failed login must preserve form');
    $repository->fail=false;
    if (!$service->login([]) || \App\User\Core\FranchiseCsrf::validate($token)) throw new \RuntimeException('Successful login must discard previous context');
    $token=\App\User\Core\FranchiseCsrf::token();
    if (!$service->refreshTokens('fixture-refresh') || !\App\User\Core\FranchiseCsrf::validate($token)) throw new \RuntimeException('JWT refresh must preserve existing forms');
    $service->logout();
    if (\App\User\Core\FranchiseCsrf::validate($token)) throw new \RuntimeException('Logout must invalidate old forms');
    echo "panel CSRF login/refresh/logout: PASS\n";
}
