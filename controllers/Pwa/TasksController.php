<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\TaskService;
use GlobalRegistry;

class TasksController extends Controller
{
    public function __construct(private TaskService $taskService) {}

    public function index(): void
    {
        $date   = $this->request['date'] ?? date('Y-m-d');
        $userId = GlobalRegistry::get('user')?->getId();

        $tasks = $userId ? $this->safeFetch(
            [$this->taskService, 'getForEmployeeByDate'],
            $this->errors,
            [$userId, $date],
            []
        ) : [];

        $data['tasks']          = $tasks ?? [];
        $data['date']           = $date;
        $data['pwa_active_nav'] = 'tasks';
        $this->view('pwa/tasks/index', $data);
    }

    public function ajaxTasks(): void
    {
        $date   = $this->request['date'] ?? date('Y-m-d');
        $userId = GlobalRegistry::get('user')?->getId();

        $tasks = $userId ? $this->safeFetch(
            [$this->taskService, 'getForEmployeeByDate'],
            $this->errors,
            [$userId, $date],
            []
        ) : [];

        $this->json([
            'success' => true,
            'data'    => $tasks ?? [],
            'date'    => $date,
        ])->send();
    }
}
