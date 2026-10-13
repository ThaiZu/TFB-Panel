<?php
namespace App\User\Services\Webshop;

use App\User\Repositories\Webshop\PaymentsRepository;

final class PaymentsService
{
    public function __construct(private PaymentsRepository $repository) {}

    public function request(int $shop, string $action, array $input = []): array
    {
        if ($shop <= 0) throw new \RuntimeException('Forbidden', 403);
        if (!in_array($action, ['status', 'onboarding', 'refresh'], true)) throw new \RuntimeException('Invalid action', 422);
        $payload = [];
        if ($action === 'onboarding') {
            if (($input['confirm_seller'] ?? false) !== true) throw new \RuntimeException('Confirm seller', 422);
            $base = rtrim(ROOT, '/') . '/webshop/payments';
            $payload = ['confirm_seller' => true, 'return_url' => $base . '?stripe=return', 'refresh_url' => $base . '?stripe=refresh'];
            if (($input['retry_confirmed'] ?? false) === true) $payload['retry_confirmed'] = true;
        }
        return $this->repository->request($shop, $action, $payload);
    }
}
