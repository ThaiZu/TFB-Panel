<?php
namespace App\User\Services\Assistant;

use App\User\Core\ApiClient;
use GlobalRegistry;
use Throwable;

final class AssistantConversationLogger
{
    public function __construct(private ApiClient $api) {}

    public function record(string $question, array $answer): void
    {
        try {
            $user = GlobalRegistry::get('user');
            $shopId = (int)$user?->getIdShop();
            $userId = (int)$user?->getId();
            if ($shopId < 1 || $userId < 1) return;
            if (session_status() !== PHP_SESSION_ACTIVE && !@session_start()) {
                throw new \RuntimeException('Session unavailable');
            }
            $scope = $shopId . ':' . $userId;
            $now = time();
            $conversation = $_SESSION['assistant_conversation'] ?? [];
            if (($conversation['scope'] ?? '') !== $scope || $now - ($conversation['last_at'] ?? 0) >= 1800) {
                $conversation = ['scope' => $scope, 'key' => bin2hex(random_bytes(16))];
            }
            $conversation['last_at'] = $now;
            $_SESSION['assistant_conversation'] = $conversation;
            $result = $this->api->post('/panel/shops/' . $shopId . '/assistant/exchanges', [
                'conversation_key' => $conversation['key'],
                'exchange_key' => bin2hex(random_bytes(16)),
                'question' => $question,
                'answer' => $answer['answer'] ?? '',
                'links' => $answer['links'] ?? [],
                'source' => $answer['source'] ?? 'unknown',
            ], 2000);
            if (!($result['success'] ?? false)) {
                $reason = $result['description'] ?? '';
                $reason = is_string($reason) && preg_match('/^ASSISTANT_LOG_[A-Z_]+$/D', $reason)
                    ? $reason : 'UNKNOWN';
                error_log('Assistant log unavailable; HTTP ' . (int)($result['code'] ?? 0) . '; ' . $reason);
            }
        } catch (Throwable $e) {
            error_log('Assistant log unavailable: ' . get_class($e));
        }
    }
}
