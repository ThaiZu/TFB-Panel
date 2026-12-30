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
    public function products(int $shop): array
    {
        if($shop<=0)throw new \RuntimeException('Forbidden',403);
        return $this->repository->products($shop);
    }
    /** The shop's own choices for one product: nothing else of the product can be changed from here. */
    public function product(int $shop, int $id, array $data): array
    {
        if($shop<=0)throw new \RuntimeException('Forbidden',403);
        $values=array_intersect_key($data,array_flip(['webshop_active','click_and_collect','office_delivery']));
        if($id<=0||$values===[]||array_filter($values,static fn($value)=>!is_bool($value))!==[])throw new \RuntimeException('Invalid',422);
        if(($values['webshop_active']??null)===false&&($data['confirm_mandatory']??null)===true){
            $values['confirm_mandatory']=true;
        }
        return $this->repository->product($shop,$id,$values);
    }
}
