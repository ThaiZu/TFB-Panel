<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;

class DashboardController extends Controller {

    public function index() {
        $this->view("pwa/dashboard");
    }

}