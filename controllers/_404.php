<?php
namespace App\User\Controllers;


class _404 extends Controller
{

    public function index()
    {
        $this->view('404', []);
    }
}
