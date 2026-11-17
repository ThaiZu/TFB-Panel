<?php
namespace App\User\Repositories\Shop;

use App\User\Core\ApiClient;

final class TaskReminderRepository
{
    public function __construct(private ApiClient $api) {}

    public function snapshot(int $shop): array
    {
        if ($shop < 1) throw new \RuntimeException('Forbidden', 403);
        $response = $this->api->taskReminders($shop);
        if (!($response['success'] ?? false)) {
            throw new \RuntimeException('Task reminders unavailable', in_array($response['code'] ?? 0, [401,403], true) ? $response['code'] : 503);
        }
        return self::validate($response['data'] ?? null, $shop);
    }

    public static function validate(mixed $data, int $shop): array
    {
        if (!is_array($data) || ($data['shop_id'] ?? null) !== $shop ||
            !is_int($data['overdue_count'] ?? null) || !is_array($data['tasks'] ?? null) ||
            !array_is_list($data['tasks']) || $data['overdue_count'] !== count($data['tasks'])) {
            throw new \RuntimeException('Invalid task snapshot', 503);
        }
        try {
            $expiry = new \DateTimeImmutable($data['valid_until'] ?? 'invalid');
            $zone = new \DateTimeZone($data['timezone'] ?? 'invalid');
        } catch (\Throwable) { throw new \RuntimeException('Invalid task snapshot', 503); }
        if ($expiry->getTimestamp() <= time()) throw new \RuntimeException('Expired task snapshot', 503);
        $tasks = [];
        foreach ($data['tasks'] as $task) {
            if (!is_array($task) || !is_int($task['task_id'] ?? null) || $task['task_id'] < 1 ||
                !is_string($task['name'] ?? null) || !is_string($task['due_at'] ?? null) ||
                !is_string($task['status'] ?? null) || $task['status'] === 'DONE') {
                throw new \RuntimeException('Invalid task snapshot', 503);
            }
            try { $due = new \DateTimeImmutable($task['due_at']); }
            catch (\Throwable) { throw new \RuntimeException('Invalid task deadline', 503); }
            $tasks[] = ['name'=>$task['name'], 'due'=>$due->setTimezone($zone)->format('d.m.Y H:i')];
        }
        return ['count'=>count($tasks), 'tasks'=>$tasks, 'valid_until'=>$expiry->format(DATE_ATOM)];
    }
}
