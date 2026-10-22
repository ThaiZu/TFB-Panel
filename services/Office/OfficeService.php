<?php
namespace App\User\Services\Office;

use App\User\Repositories\Office\OfficeRepository;
use RuntimeException;

class OfficeService
{
    public function __construct(private OfficeRepository $repository) {}

    public function read(int $shop, string $path, array $query = []): array
    {
        if(preg_match('~^/[1-9][0-9]*/print-batches$~D',$path)){
            $before=$query['before']??null;
            if($before!==null&&(!is_string($before)||!preg_match('/^[1-9][0-9]{0,19}$/D',$before)))throw new RuntimeException('Invalid cursor',422);
            return $this->repository->request($shop,'GET',$path.($before!==null?'?'.http_build_query(['before'=>$before]):''));
        }
        if (preg_match('~^/geo/(autocomplete|place|postcodes)$~D', $path, $match)) {
            $keys = match ($match[1]) { 'autocomplete' => ['query','country','lang'], 'place' => ['id','lang'], 'postcodes' => ['country','postal_code'] };
            $filtered = array_intersect_key($query, array_flip($keys));
            foreach ($filtered as $value) if (!is_scalar($value)) throw new RuntimeException('Invalid query', 422);
            return $this->repository->request($shop, 'GET', $path . ($filtered ? '?' . http_build_query($filtered, '', '&', PHP_QUERY_RFC3986) : ''));
        }
        if (preg_match('~^/[1-9][0-9]*/members/search$~D', $path)) {
            $value = $query['query'] ?? '';
            if (!is_scalar($value)) throw new RuntimeException('Invalid query', 422);
            return $this->repository->request($shop, 'GET', $path . '?' . http_build_query(['query' => (string)$value], '', '&', PHP_QUERY_RFC3986));
        }
        if (!preg_match('~^(?:|/options|/webshop-url|/[1-9][0-9]*(?:/(?:assortment|offers|members|members/search|sites|departments|contacts|vouchers|staff|invite|delivery-settings))?)$~D', $path)) throw new RuntimeException('Invalid path', 422);
        return $this->repository->request($shop, 'GET', $path);
    }

    public function write(int $shop, string $method, string $path, array $data): array
    {
        $valid = match ($method) {
            'POST' => preg_match('~^(?:|/onboard|/vies|/[1-9][0-9]*/(?:offers|members|members/invite|sites|departments|contacts|vouchers|staff|invite))$~D', $path),
            'PATCH' => preg_match('~^/[1-9][0-9]*(?:/editor|/(?:offers|sites|departments|contacts|staff)/[1-9][0-9]*)?$~D', $path),
            'DELETE' => preg_match('~^/[1-9][0-9]*(?:/invite|/(?:offers|members|sites|departments|contacts|vouchers|staff)/[1-9][0-9]*)?$~D', $path),
            'PUT' => preg_match('~^(?:/webshop-url|/[1-9][0-9]*/(?:assortment|catalog|settings|delivery-settings|offers/[1-9][0-9]*/products))$~D', $path),
            default => false,
        };
        if (!$valid) throw new RuntimeException('Invalid operation', 422);
        unset($data['_csrf'], $data['id_shop'], $data['shop_id'], $data['id_employee']);
        return $this->repository->request($shop, $method, $path, $data);
    }
}
