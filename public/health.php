<?php

declare(strict_types=1);

header('Cache-Control: no-store');

try {
    require __DIR__ . '/vendor/autoload.php';

    $required = [
        'APP_DESC',
        'CURRENCY',
        'CURRENCY_SYMBOL',
        'TAX_RATES',
    ];

    foreach ($required as $key) {
        $value = $_ENV[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') {
            throw new RuntimeException('Missing configuration');
        }
    }

    // Whether the shop mailbox has its key on this server.
    require_once __DIR__ . '/../core/MailboxCookie.php';
    header('X-Panel-Mailbox: ' . (App\User\Core\MailboxCookie::available() ? 'on' : 'off'));

    http_response_code(204);
} catch (Throwable $e) {
    http_response_code(503);
}
