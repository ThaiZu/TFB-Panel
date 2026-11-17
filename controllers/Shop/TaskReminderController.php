<?php
namespace App\User\Controllers\Shop;

use App\User\Controllers\Controller;
use App\User\Repositories\Shop\TaskReminderRepository;
use GlobalRegistry;

final class TaskReminderController extends Controller
{
    public function __construct(private TaskReminderRepository $repository) {}

    public function data(): mixed
    {
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        $user = GlobalRegistry::get('user');
        $shop = is_object($user) ? (int)$user->getIdShop() : 0;
        // Scope comes only from the authenticated session, never query/body data.
        if ($shop < 1) return $this->json(['success'=>false], 403);
        try {
            return $this->json(['success'=>true, 'data'=>$this->repository->snapshot($shop)]);
        } catch (\Throwable $error) {
            error_log('[Task reminders] Request failed: '.(int)$error->getCode());
            return $this->json(['success'=>false], in_array($error->getCode(), [401,403], true) ? $error->getCode() : 503);
        }
    }
}
