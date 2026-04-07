<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;

class TasksController extends Controller
{
    public function index(): void
    {
        $data['pwa_active_nav'] = 'tasks';
        $this->view('pwa/tasks/index', $data);
    }
}
