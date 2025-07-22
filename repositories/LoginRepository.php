<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Core\JWTModel;

class LoginRepository{
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function login($data)
    {
        $response = $this->apiClient->login("/employee/authenticate", $data);

        if (isset($response['token']) && isset($response['refresh_token'])) {
            return new JWTModel($response);
        }
        return null;
    }

    public function refresh($refreshToken) {
        $response = $this->apiClient->login('/employee/refresh', ['refresh_token' => $refreshToken]);

        if (isset($response['token']) && isset($response['refresh_token'])) {
            return new JWTModel($response);
        }
        return null;
    }
}