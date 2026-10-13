<?php
namespace App\User\Repositories\Franchise;

use App\User\Core\ApiClient;
use RuntimeException;

class CampaignRepository
{
    public function __construct(private ApiClient $api) {}
    public function read(int $shop): array { return $this->request($shop,null); }
    public function save(int $shop,array $data): array { return $this->request($shop,$data); }
    public function builder(int $shop): array { return $this->request($shop,null,'/builder'); }
    public function image(int $shop,int $id,string $image): array { return $this->request($shop,['image'=>$image],'/'.$id.'/images'); }
    public function analysis(int $shop,array $brief): array { return $this->request($shop,['brief'=>$brief],'/analysis'); }
    public function detail(int $shop,int $id): array { return $this->request($shop,null,'/'.$id); }
    private function request(int $shop,?array $data,string $suffix=""): array
    {
        if ($shop<=0) { throw new RuntimeException('CAMPAIGN_ACCESS',403); }
        $url="/panel/shops/$shop/franchise/campaigns";
        $url .= $suffix;
        $response=$data===null?$this->api->get($url):$this->api->post($url,$data);
        if (!($response['success']??false) || !is_array($response['data']??null)) {
            $status=(int)($response['code']??0);
            throw new RuntimeException('CAMPAIGN_UNAVAILABLE',in_array($status,[401,403,404,409,413,422],true)?$status:502);
        }
        if (str_ends_with($suffix,'/images')) {
            if (!is_string($response['data']['url']??null) || !str_starts_with($response['data']['url'],'https://')) throw new RuntimeException('CAMPAIGN_UNAVAILABLE',502);
        } elseif ($suffix === '/analysis') {
            if (!isset($response['data']['suggestions']) || !is_array($response['data']['suggestions'])) throw new RuntimeException('CAMPAIGN_UNAVAILABLE',502);
        } elseif ($data===null) {
            $key = $suffix === '/builder' ? 'definition' : ($suffix === '' ? 'campaigns' : 'campaign');
            if (!isset($response['data'][$key]) || !is_array($response['data'][$key])) {
                throw new RuntimeException('CAMPAIGN_UNAVAILABLE',502);
            }
        } else {
            foreach (['id','version'] as $field) {
                $value=$response['data'][$field]??null;
                if ((!is_int($value) && !is_string($value)) || filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])===false) {
                    throw new RuntimeException('CAMPAIGN_UNAVAILABLE',502);
                }
            }
        }
        return $response['data'];
    }
}
