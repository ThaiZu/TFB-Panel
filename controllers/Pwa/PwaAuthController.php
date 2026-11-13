<?php
namespace App\User\Controllers\Pwa;
class PwaAuthController extends \App\User\Controllers\Auth
{
    public function index(): void { $this->screen(true); }
}
