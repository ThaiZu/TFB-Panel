<?php
namespace App\User\Repositories\Webshop;

use App\User\Core\ApiClient;

final class PaymentsRepository
{
    public function __construct(private ApiClient $api) {}

    public function request(int $shop, string $action, array $payload = []): array
    {
        $path = '/panel/shops/' . $shop . '/webshop-stripe/' . $action;
        $response = $action === 'status' ? $this->api->get($path) : $this->api->post($path, $payload);
        if (!($response['success'] ?? false) || !is_array($response['data'] ?? null)) {
            $reason = $response['description'] ?? '';
            $allowed = ['migration_required', 'stripe_not_configured', 'seller_data_missing',
                'seller_confirmation_required', 'stripe_return_url_invalid', 'stripe_creation_reconciliation_required',
                'stripe_platform_setup_required', 'stripe_provider_unavailable', 'stripe_account_missing', 'stripe_unavailable',
                'stripe_retry_confirmation_required', 'stripe_attempt_in_progress', 'stripe_creation_result_unknown'];
            throw new \RuntimeException(is_string($reason) && in_array($reason, $allowed, true) ? $reason : 'failed', (int)($response['code'] ?? 502));
        }
        return $response['data'];
    }
}
