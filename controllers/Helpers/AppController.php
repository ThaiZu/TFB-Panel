<?php
namespace App\User\Controllers\Helpers;

use App\User\Controllers\Controller;
use App\User\Core\CookieManager;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\Request;

class AppController extends Controller
{
    public function __construct(
        private CookieManager $cookieManager
    )
    {
    }

    public function setAppMode()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (isset($data['appMode'])) {
            $appMode = $data['appMode'];
            $this->cookieManager->setAppModeCookie($appMode);
            GlobalRegistry::set('appMode', $appMode);

            return $this->json(['status' => 'success', 'message' => 'App mode set to ' . $appMode], 200);
        } else {
            return $this->json(['status' => 'error', 'message' => 'appMode not provided'], 400);
        }
    }
}
