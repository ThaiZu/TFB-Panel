<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera

class Schedule extends Controller
{

    public function index()
    {



        $this->view("dashboard/dashboard");
    }
}