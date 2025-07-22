<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
use App\User\Core\ServiceFactory;

class Dashboard extends Controller
{

    private $dashboardService;

    public function __construct(ServiceFactory $serviceFactory)
    {
    }

    public function index()
    {
    }

    public function statistics($action = null, $id = null)
    {
        $this->view("dashboard/dashboard");
    }
}