<?php
namespace App\User\Core {
    function setcookie(string $name,string $value,array $options):bool { return true; }
}
namespace {
    require_once __DIR__.'/../../public/vendor/autoload.php';
    require_once __DIR__.'/../../core/FranchiseCsrf.php';
    require_once __DIR__.'/../../core/GlobalRegistry.php';
    require_once __DIR__.'/../../core/CookieManager.php';
    require_once __DIR__.'/../../services/AuthService.php';
    $repository=new class extends \App\User\Repositories\LoginRepository {
        public bool $fail=false;
        public function __construct() {}
        public function request(string $operation,array $data=[]): array {
            if ($this->fail) return ['status'=>403];
            return ['status'=>200,'token'=>'fixture-access','refresh_token'=>'fixture-refresh','expires_at'=>time()+43200];
        }
    };
    $jwt=new class extends \App\User\Core\JwtService {
        public function getTokenData($token) {return ['logged_user'=>$this->getLoggedUserObj(), 'expiry_token_date'=>$this->getExpiryTokenDate($token)];}
        public function getExpiryTokenDate($token) {return '2030-01-01 00:00:00';}
        public function getLoggedUserObj() { return new class { public function getLanguageCode(){return 'pl';} }; }
    };
    $cookies=new \App\User\Core\CookieManager();
    $service=new \App\User\Services\AuthService($repository,$cookies,$jwt);
    $token=\App\User\Core\FranchiseCsrf::token();
    $repository->fail=true;
    if ($service->begin([])['status']!==403 || !\App\User\Core\FranchiseCsrf::validate($token)) throw new \RuntimeException('Failed login must preserve form');
    $repository->fail=false;
    if ($service->begin([])['status']!==200 || \App\User\Core\FranchiseCsrf::validate($token)) throw new \RuntimeException('Successful login must discard previous context');
    $token=\App\User\Core\FranchiseCsrf::token();
    if (!$service->refreshTokens('fixture-refresh') || !\App\User\Core\FranchiseCsrf::validate($token)) throw new \RuntimeException('JWT refresh must preserve existing forms');
    $service->logout();
    if (\App\User\Core\FranchiseCsrf::validate($token)) throw new \RuntimeException('Logout must invalidate old forms');
    echo "panel CSRF login/refresh/logout: PASS\n";
}
