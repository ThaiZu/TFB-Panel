<?php
namespace App\User\Services\Webshop;
use App\User\Repositories\Webshop\SettingsRepository;
final class SettingsService
{
    public function __construct(private SettingsRepository $repository) {}
    public function request(int $shop,?array $data=null):array
    {
        if($shop<=0)throw new \RuntimeException('Forbidden',403);
        if($data!==null)unset($data['_csrf']);return $this->repository->request($shop,$data);
    }
    public function mail(int $shop, ?array $data=null, bool $test=false): array
    {
        if($shop<=0)throw new \RuntimeException('Forbidden',403);
        if($data!==null)unset($data['_csrf']);
        return $this->repository->mail($shop,$data,$test);
    }
    public function pickupCutoffs(int $shop, ?array $data = null, ?int $id = null, string $method = 'GET'): array
    {
        if($shop<=0)throw new \RuntimeException('Forbidden',403);
        if($data!==null)unset($data['_csrf']);
        return $this->repository->pickupCutoffs($shop,$data,$id,$method);
    }
    public function weekdayDiscounts(int $shop, ?array $data = null): array
    {
        if($shop<=0)throw new \RuntimeException('Forbidden',403);
        if($data!==null)unset($data['_csrf']);
        return $this->repository->weekdayDiscounts($shop,$data);
    }
}
