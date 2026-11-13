<?php
namespace App\User\Repositories;
use App\User\Core\ApiClient;
class LoginRepository
{
    public function __construct(private ApiClient $apiClient) {}
    public function request(string $operation,array $data=[]): array { return $this->apiClient->panelAuth($operation,$data); }
    public function login($data): array { return $this->request('login',$data); }
    public function refresh($token): array { return $this->request('refresh',['refresh_token'=>$token]); }
}
