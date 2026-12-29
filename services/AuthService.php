<?php
namespace App\User\Services;
use App\User\Core\CookieManager;
use App\User\Core\JWTModel;
use App\User\Repositories\LoginRepository;
use App\User\Core\JWTService;
use App\User\Core\FranchiseCsrf;

class AuthService
{
    public function __construct(private LoginRepository $loginRepository,private CookieManager $cookieManager,private JwtService $jwtService) {}
    private function cookie(string $name,string $value,int $expires): void
    {
        if (!setcookie($name,$value,['expires'=>$expires,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax'])) throw new \RuntimeException('Authentication cookie unavailable');
        if ($value==='') unset($_COOKIE[$name]);else $_COOKIE[$name]=$value;
    }
    public function pending(): bool { return is_string($_COOKIE['panel_login_challenge'] ?? null) && preg_match('/^[a-f0-9]{64}$/D',$_COOKIE['panel_login_challenge']); }
    public function cancelChallenge(): void { $this->cookie('panel_login_challenge','',time()-3600);$this->cookie('panel_login_expires_at','',time()-3600); }
    public function begin(array $data): array
    {
        $result=$this->loginRepository->login(['phone'=>$data['phone'] ?? null,'pin'=>$data['pin'] ?? null]);
        if (($result['status'] ?? 0)===200) {
            if (!$this->save($result)) return ['status'=>503,'error'=>'PANEL_AUTH_UNAVAILABLE'];
            $this->cancelChallenge();
            FranchiseCsrf::clear();
            return $result;
        }
        if (($result['status'] ?? 0)===202 && is_string($result['challenge'] ?? null)) {
            $end=(int)($result['expires_at'] ?? time()+300);
            $this->cookie('panel_login_challenge',$result['challenge'],$end);
            $this->cookie('panel_login_expires_at',(string)$end,$end);
        }
        return $result;
    }
    public function confirm(string $code): array
    {
        $result=$this->loginRepository->request('confirm',['challenge'=>$_COOKIE['panel_login_challenge'] ?? '', 'code'=>$code]);
        if (($result['status'] ?? 0)===200) {
            if (!$this->save($result)) return ['status'=>503,'error'=>'PANEL_AUTH_UNAVAILABLE'];
            $this->cancelChallenge();FranchiseCsrf::clear();
        }
        return $result;
    }
    public function resend(): array { return $this->loginRepository->request('resend',['challenge'=>$_COOKIE['panel_login_challenge'] ?? '']); }
    public function login($data): bool { $this->begin($data);return false; } // Password alone never creates a session.
    private function save(array $result): bool
    {
        if (!is_string($result['token'] ?? null) || !is_string($result['refresh_token'] ?? null) || (int)($result['expires_at'] ?? 0)<=time()) return false;
        $jwt = new JWTModel($result);
        $end = $jwt->getSessionExpiresAt();
        $decoded = $this->jwtService->getTokenData($jwt->getToken());
        $user = $decoded['logged_user'] ?? null;
        if (!$user || empty($decoded['expiry_token_date'])) return false;
        $context = null;
        if (isset($result['context'])) {
            require_once __DIR__.'/../core/PanelShopContext.php';
            $snapshot = $result['context'];
            if (!is_array($snapshot) || $user->getPanelSessionId() < 1 || (int)$user->getIdShop() !== (int)($snapshot['shop_id'] ?? 0)
                || !isset($snapshot['context_version'], $snapshot['shop_name'], $snapshot['is_supervisor'])
                || !is_array($snapshot['shops'] ?? null)) return false;
            $context = \App\User\Core\PanelShopContext::fromSession($snapshot, $user->getPanelSessionId());
        }
        if (!$this->cookieManager->setAuthCookie($jwt, $decoded['expiry_token_date'])) return false;
        if (!$this->cookieManager->setRefreshCookie($jwt, date('Y-m-d H:i:s', $end))) return false;
        $this->cookie('panel_session_deadline', (string)$end, $end);
        \GlobalRegistry::set('panel_shop_context', $context);
        \GlobalRegistry::set('user', $user);
        \GlobalRegistry::set('lang_code', $user->getLanguageCode());
        return true;
    }
    public function switchShop(int $shop, int $version): int
    {
        $result = $this->loginRepository->request('switch-shop', [
            'refresh_token' => $this->cookieManager->getRefreshToken(),
            'shop_id' => $shop,
            'context_version' => $version,
        ]);
        if (($result['status'] ?? 503) !== 200) return (int)($result['status'] ?? 503);
        return isset($result['context']) && $this->save($result) ? 200 : 503;
    }

    public function changePin(array $data): array
    {
        $result=$this->loginRepository->request('change-pin',[
            'refresh_token'=>$this->cookieManager->getRefreshToken(),
            'current_pin'=>$data['current_pin'] ?? null,'new_pin'=>$data['new_pin'] ?? null,'pin_confirm'=>$data['pin_confirm'] ?? null,
        ]);
        if (($result['status'] ?? 0)===200 && !$this->save($result)) return ['status'=>503,'error'=>'PANEL_AUTH_UNAVAILABLE'];
        return $result;
    }
    /** @param bool $expired the session came to its end by itself, nobody signed out */
    public function logout(bool $expired = false): void
    {
        $refresh=$this->cookieManager->getRefreshToken();
        try { if ($refresh) $this->loginRepository->request('logout',['refresh_token'=>$refresh]); }
        finally { $this->cookieManager->unsetCookies($expired);$this->cookie('panel_session_deadline','',time()-3600);$this->cancelChallenge();\GlobalRegistry::set('user',null); }
    }
    public function refreshTokens($refreshToken): bool { return $this->accept($this->loginRepository->refresh($refreshToken)); }
    public function isAuthenticated(): bool { return $this->ensureValidSession(); }
    public function ensureValidSession(): bool
    {
        $token=$this->cookieManager->getRefreshToken();
        if (!is_string($token) || $token==='') return false;
        // Cookies/decoded JWTs are never proof that the server-side session is still active.
        return $this->accept($this->loginRepository->request('session',['refresh_token'=>$token]));
    }
    private function accept(array $result): bool
    {
        $status=(int)($result['status'] ?? 503);
        if ($status>=500 || $status===429 || $status===0) throw new \RuntimeException('Panel authentication temporarily unavailable');
        return $status===200 && $this->save($result);
    }
}
