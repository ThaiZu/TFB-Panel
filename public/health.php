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

    http_response_code(204);
} catch (Throwable $e) {
    http_response_code(503);
}
