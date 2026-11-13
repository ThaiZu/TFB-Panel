<?php

namespace App\User\Core;

class JWTModel{
    private $token;
    private int $sessionExpiresAt;
    private $refresh_token;

    public function __construct($data)
    {
        $this->sessionExpiresAt = (int)($data['expires_at'] ?? 0);
        $this->token = $data['token'];
        $this->refresh_token = $data['refresh_token'] ?? null;
    }

    public function getSessionExpiresAt(): int { return $this->sessionExpiresAt; }

    public function getToken() {
        return $this->token;
    }

    public function getRefreshToken() {
        return $this->refresh_token;
    }


}