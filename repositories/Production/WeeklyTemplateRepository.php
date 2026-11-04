<?php
declare(strict_types=1);
namespace App\User\Repositories\Production;
use App\User\Core\ApiClient;
use RuntimeException;

final class WeeklyTemplateRepository
{
    public function __construct(private ApiClient $apiClient) {}
    public function overview(int $shop,?string $date): array
    {
        return $this->unwrap($this->apiClient->get($this->path($shop).($date===null?'':'?'.http_build_query(['date'=>$date]))),$shop);
    }
    public function pdf(int $shop,array $query): string
    {
        $response=$this->apiClient->get($this->path($shop).'/pdf?'.http_build_query($query),false);
        if(!($response['success']??false)||!is_string($response['data']??null)||!str_starts_with($response['data'],'%PDF-')) {
            $status=(int)($response['code']??502);
            throw new RuntimeException('pdf',in_array($status,[401,403,404,422,503],true)?$status:502);
        }
        return $response['data'];
    }
    public function statistics(int $shop,array $query): array
    {
        return $this->unwrap($this->apiClient->get($this->path($shop).'/statistics?'.http_build_query($query)),$shop);
    }
    public function save(int $shop,int $product,array $body): array
    {
        return $this->unwrap($this->apiClient->put($this->path($shop).'/products/'.$product,$body),$shop);
    }
    private function path(int $shop): string {if($shop<1)throw new RuntimeException('access',403);return '/panel/shops/'.$shop.'/production/weekly-template';}
    private function unwrap(array $response,int $shop): array
    {
        $data=$response['data']??null;
        if(!($response['success']??false)||!is_array($data)||($data['shop_id']??null)!==$shop){$status=(int)($response['code']??502);if($status===422&&($response['description']??$data['description']??null)==='PRODUCTION_MANDATORY_MINIMUM')throw new RuntimeException('mandatory_minimum',422);throw new RuntimeException('upstream',in_array($status,[401,403,404,409,413,422,503],true)?$status:502);}
        return $data;
    }
}
