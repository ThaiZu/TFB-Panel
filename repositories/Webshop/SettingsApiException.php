<?php

namespace App\User\Repositories\Webshop;

final class SettingsApiException extends \RuntimeException
{
    /** @param array<string,mixed> $errors */
    public function __construct(string $message, int $code, public readonly array $errors = [])
    {
        parent::__construct($message, $code);
    }
}
