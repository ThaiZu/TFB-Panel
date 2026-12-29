<?php
namespace App\User\Controllers;
use App\User\Core\ServiceFactory;
use App\User\Core\FranchiseCsrf;
class Auth extends Controller
{
    protected $authService;
    public function __construct(ServiceFactory $serviceFactory) { $this->authService=$serviceFactory->createAuthService(); }
    public function index() { $this->screen(\GlobalRegistry::get('appMode')==='pwa'); }
    protected function screen(bool $mobile): void
    {
        header('Cache-Control: no-store');$message=null;$notice=null;
        if ($_SERVER['REQUEST_METHOD']==='GET') {
            try {
                if ($this->authService->ensureValidSession()) {
                    redirect($this->authenticatedDestination($mobile));return;
                }
            } catch (\RuntimeException) {
                // A transport failure is not a revoked session. Retain persistent cookies.
                http_response_code(503);$message='unavailable';
            }
        }
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            if (!FranchiseCsrf::validate($_POST['_csrf'] ?? null)) { http_response_code(403);$message='csrf'; }
            else {
                $action=$_POST['action'] ?? 'login';
                if ($action==='cancel') $this->authService->cancelChallenge();
                else {
                    $result=match($action){'login'=>$this->authService->begin($_POST),'confirm'=>$this->authService->confirm(is_string($_POST['code'] ?? null)?$_POST['code']:''),'resend'=>$this->authService->resend(),default=>['status'=>422]};
                    $status=(int)($result['status'] ?? 503);
                    if (in_array($action, ['login', 'confirm'], true) && $status===200) {
                        redirect($this->authenticatedDestination($mobile));return;
                    }
                    if ($status===202 || ($action==='resend' && $status===200)) $notice='sent';
                    else $message=$status===429?'limit':($status>=500?'unavailable':($action==='login'?'invalid':'code_invalid'));
                }
            }
        }
        $this->view('login/panel_auth',['pending'=>$this->authService->pending(),'auth_error'=>$message,'auth_notice'=>$notice,'auth_csrf'=>FranchiseCsrf::token(),'mobile_login'=>$mobile,'pending_deadline'=>(int)($_COOKIE['panel_login_expires_at'] ?? 0)]);
    }
    protected function authenticatedDestination(bool $mobile): string
    {
        $next=$_GET['next'] ?? null;
        if (!$mobile && is_string($next) && preg_match('~^/(?!/)[^\\x00-\\x20\\\\]*$~D',$next) && !str_contains($next,'://')) return $next;
        return $mobile?'pwa':'statistics/sales';
    }
    public function logout() { $this->authService->logout(($_GET['expired'] ?? '') === '1');redirect(\GlobalRegistry::get('appMode')==='pwa'?'pwa/login':'Auth'); }
}
