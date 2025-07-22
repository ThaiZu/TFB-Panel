<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\UserModel;

class UserRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function findByToken($tokenData) {

        return new UserModel([
            'id' => $tokenData['sub'],
            'id_shop' => $tokenData['id_shop'],
            'display_name' => $tokenData['owner_name'],
            'role' => $tokenData['owner_role'],
            'language' => $tokenData['owner_lang'],
            'head_role' => $tokenData['owner_head_role'],
            'permissions' => $tokenData['permissions']
        ]);
    }
}