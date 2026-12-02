<?php
namespace App\User\Core;

/** Context attached to a document, including the session, so an old form cannot target a new login. */
final class PanelShopContext
{
    public static function fromSession(array $context, int $sessionId): array
    {
        $shop = (int)$context['shop_id'];
        $version = (int)$context['context_version'];
        return [
            'shop_id' => $shop,
            'shop_name' => (string)$context['shop_name'],
            'context_version' => $version,
            'is_supervisor' => (bool)$context['is_supervisor'],
            'shops' => $context['shops'],
            'marker' => hash('sha256', json_encode([$sessionId, $shop, $version, $context['is_supervisor'], $context['shops']], JSON_THROW_ON_ERROR)),
        ];
    }

    public static function rejectStaleRequest(): never
    {
        http_response_code(409);
        header('Cache-Control: no-store');
        header('X-Panel-Context-Changed: 1');
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') && empty($_SERVER['HTTP_X_PANEL_CONTEXT'])) {
            $labels = loadTranslations('page', \GlobalRegistry::get('lang_code'), 'page_components');
            $home = ROOT . (\GlobalRegistry::get('appMode') === 'pwa' ? '/pwa' : '/statistics/sales');
            header('Content-Type: text/html; charset=UTF-8');
            echo '<p>', htmlspecialchars($labels['shop_context_changed']), '</p><a href="',
                htmlspecialchars($home, ENT_QUOTES), '">', htmlspecialchars($labels['shop_context_open']), '</a>';
        } else {
            header('Content-Type: application/json');
            echo '{"error":"PANEL_CONTEXT_CHANGED"}';
        }
        exit;
    }

    public static function acceptsRequest(?array $context, string $method, mixed $expected): bool
    {
        if ($expected !== null) {
            return $context !== null && is_string($expected) && hash_equals($context['marker'], $expected);
        }
        // Unmarked HTML navigation takes a fresh snapshot. Old clients retain ordinary account behaviour.
        return in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) || !$context
            || (!$context['is_supervisor'] && $context['context_version'] <= 1);
    }
}
