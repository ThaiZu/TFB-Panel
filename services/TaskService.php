<?php
namespace App\User\Services;

use App\User\Repositories\TaskRepository;

class TaskService
{
    public function __construct(private TaskRepository $taskRepository) {}

    public function getForEmployeeByDate(int $idEmployee, string $date): array
    {
        return $this->taskRepository->getByEmployeeAndDate($idEmployee, $date);
    }
}
