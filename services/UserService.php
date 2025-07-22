<?php
namespace App\User\Services;

use App\User\Core\JwtService;
use App\User\Repositories\UserRepository;

class UserService {
    private $userRepository;
    private $jwtService;

    public function __construct(UserRepository $userRepository, JWTService $jwtService) {
        $this->userRepository = $userRepository;
        $this->jwtService = $jwtService;
    }


}