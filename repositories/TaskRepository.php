<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\OperationalFramework\OperationalActivities\TaskModel;

class TaskRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function getByEmployeeAndDate(int $idEmployee, string $date): array
    {
        $response = $this->apiClient->get("/employees/{$idEmployee}/tasks?date={$date}");
        if (empty($response['data']) || !is_array($response['data'])) {
            return [];
        }
        return array_map(fn($row) => new TaskModel($row), $response['data']);
    }
}
