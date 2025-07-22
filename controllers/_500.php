<?php
namespace App\User\Controllers;

class _500 extends Controller
{

    public function index()
    {
        $this->view('500', []);
    }
}
