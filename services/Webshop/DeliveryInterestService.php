<?php
namespace App\User\Services\Webshop;
use App\User\Repositories\Webshop\DeliveryInterestRepository;
final class DeliveryInterestService
{
    public function __construct(private DeliveryInterestRepository $repository) {}
    public function list(int $shop): array
    {
        if($shop<=0)throw new \RuntimeException('Forbidden',403);
        return $this->repository->list($shop);
    }
    public function updateStatus(int $shop,int $id,string $status): array
    {
        if($shop<=0)throw new \RuntimeException('Forbidden',403);
        if($id<=0||!in_array($status,['new','reviewing','contacted','closed'],true))throw new \RuntimeException('Invalid',422);
        return $this->repository->updateStatus($shop,$id,$status);
    }
}
