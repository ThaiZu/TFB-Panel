<?php
declare(strict_types=1);
namespace App\User\Repositories\Production;

use App\User\Core\ApiClient;
use RuntimeException;

final class ProductionValidationException extends RuntimeException
{
    public function __construct(public readonly array $validationErrors)
    {
        parent::__construct('invalid',422);
    }
}

class ProductionRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function read(int $shop, string $section): array
    {
        return $this->aggregate($this->apiClient->get($this->path($shop, $section)), $shop, $section);
    }

    public function readPlanSettings(int $shop): array
    {
        if ($shop < 1) throw new RuntimeException('access',403);
        return $this->aggregate($this->apiClient->get('/panel/shops/'.$shop.'/production/settings?scope=plan'),$shop,'settings');
    }

    public function readOperationalSettings(int $shop): array
    {
        if ($shop < 1) throw new RuntimeException('access',403);
        return $this->aggregate($this->apiClient->get('/panel/shops/'.$shop.'/production/settings?scope=operational'),$shop,'settings');
    }

    public function readPlanResources(int $shop): array
    {
        if ($shop < 1) throw new RuntimeException('access',403);
        return $this->aggregate($this->apiClient->get('/panel/shops/'.$shop.'/production/resources?scope=plan'),$shop,'resources');
    }

    /** @return array{pdf:string,filename:string} */
    public function weeklyPlanPdf(int $shop,string $date): array
    {
        if ($shop<1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)) throw new RuntimeException('invalid',422);
        $response=$this->apiClient->get('/panel/shops/'.$shop.'/production/weekly-plan.pdf?'.http_build_query(['date'=>$date]),false);
        if (!($response['success'] ?? false) || !is_string($response['data'] ?? null) || !str_starts_with($response['data'],'%PDF-')) {
            $code=(int)($response['code'] ?? 502);throw new RuntimeException('upstream',in_array($code,[401,403,404,422,503],true) ? $code : 502);
        }
        $filename=(string)($response['filename'] ?? '');
        return ['pdf'=>$response['data'],'filename'=>$filename!=='' ? $filename : 'weekly-production-plan-'.$date.'.pdf'];
    }

    public function save(int $shop, string $section, array $command): array
    {
        return $this->aggregate($this->apiClient->put($this->path($shop, $section), $command), $shop, $section);
    }

    public function readDay(int $shop, string $section, string $date, ?string $cursor = null): array
    {
        if ($shop < 1 || !in_array($section, ['forecast','plans','tracking','events','closing','schedule','readiness'], true)) throw new RuntimeException('access', 403);
        $path = '/panel/shops/'.$shop.'/production/'.$section;
        if ($section !== 'readiness') $path .= '?'.http_build_query(['date'=>$date]+($cursor === null ? [] : ['cursor'=>$cursor,'limit'=>50]));
        return $this->dayData($this->unwrap($this->apiClient->get($path)),$shop,$section,$date);
    }

    private function dayData(array $data,int $shop,string $section,string $date): array
    {
        if (($data['shop_id'] ?? null) !== $shop || ($section !== 'readiness' && ($data['date'] ?? null) !== $date)) throw new RuntimeException('invalid_response', 502);
        $arrays = match ($section) {
            'forecast'=>['lines','plan_products','orders','basis','opening_stock','prepare_tomorrow','excluded_products','warnings'],
            'plans'=>['cycles','lines','receipts','unallocated_receipts','excluded_products','warnings','forecast'],
            'tracking'=>['lines','alerts','warnings'], 'events'=>['events'], 'closing'=>['lines','warnings','execution_gaps','unallocated_receipts','execution_exceptions'],
            'schedule'=>['tasks','loads','warnings'], 'readiness'=>['blockers','warnings'],
        };
        foreach ($arrays as $field) if (!is_array($data[$field] ?? null)) throw new RuntimeException('invalid_response', 502);
        foreach (match ($section) { 'plans'=>['revision','day_revision','settings_revision','resources_revision'], 'tracking'=>['day_revision','plan_revision'], 'closing'=>['day_revision','closing_revision'], 'schedule'=>['revision','plan_revision','resources_revision'], 'readiness'=>['revision'], default=>[] } as $field) {
            if (!is_int($data[$field] ?? null) || $data[$field] < 0) throw new RuntimeException('invalid_response', 502);
        }
        if (in_array($section,['forecast','plans','tracking','closing'],true) && (!is_string($data['today'] ?? null) || !is_string($data['timezone'] ?? null))) throw new RuntimeException('invalid_response', 502);
        if ($section === 'readiness' && (!in_array($data['state'] ?? null,['NEVER_ACTIVE','ACTIVE','PAUSED'],true) || !is_bool($data['ready'] ?? null) || !is_bool($data['ledger_active'] ?? null))) throw new RuntimeException('invalid_response', 502);
        if (in_array($section,['plans','schedule'],true) && (!is_bool($data['exists'] ?? null) || !array_key_exists('id',$data) || ($data['id'] !== null && !self::bigId($data['id'])))) throw new RuntimeException('invalid_response', 502);
        if ($section === 'events' && (!array_key_exists('next_cursor',$data) || ($data['next_cursor'] !== null && !self::bigId($data['next_cursor'])))) throw new RuntimeException('invalid_response', 502);
        if ($section==='closing') foreach ($data['lines'] as $line) {
            if (!is_array($line) || !array_key_exists('later_count_boundary',$line)) throw new RuntimeException('invalid_response',502);
            self::countBoundary($line['later_count_boundary']);
        }
        if($section==='plans')foreach($data['receipts'] as $receipt){if(!is_array($receipt))throw new RuntimeException('invalid_response',502);if(array_key_exists('later_count_boundary',$receipt))self::countBoundary($receipt['later_count_boundary']);}
        return $data;
    }

    public function readTrackingWorkspace(int $shop,?string $date): array
    {
        if ($shop<1) throw new RuntimeException('access',403);
        $path='/panel/shops/'.$shop.'/production/tracking/workspace';
        if ($date!==null) $path.='?'.http_build_query(['date'=>$date]);
        $data=$this->unwrap($this->apiClient->get($path));
        $actual=$data['date']??null;
        if (!is_string($actual) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$actual,$parts)
            || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1]) || ($date!==null && $actual!==$date)) throw new RuntimeException('invalid_response',502);
        foreach (['settings','readiness','plans','tracking','events','physical_return_sales'] as $section) if (!is_array($data[$section]??null)) throw new RuntimeException('invalid_response',502);
        $this->aggregate(['success'=>true,'data'=>$data['settings']],$shop,'settings');
        foreach (['readiness','plans','tracking','events'] as $section) $this->dayData($data[$section],$shop,$section,$actual);
        $this->salesData($data['physical_return_sales'],$shop,$actual);
        self::trackingHours($data['tracking']);
        return $data;
    }

    public function readClosingWorkspace(int $shop,?string $date): array
    {
        if ($shop<1) throw new RuntimeException('access',403);
        $path='/panel/shops/'.$shop.'/production/closing/workspace';
        if ($date!==null) $path.='?'.http_build_query(['date'=>$date]);
        $data=$this->unwrap($this->apiClient->get($path));
        $actual=$data['date']??null;
        if (!is_string($actual) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$actual,$parts)
            || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1]) || ($date!==null && $actual!==$date)) throw new RuntimeException('invalid_response',502);
        foreach (['settings','readiness','closing','events'] as $section) if (!is_array($data[$section]??null)) throw new RuntimeException('invalid_response',502);
        $this->aggregate(['success'=>true,'data'=>$data['settings']],$shop,'settings');
        foreach (['readiness','closing','events'] as $section) $this->dayData($data[$section],$shop,$section,$actual);
        return $data;
    }

    private static function trackingHours(array $tracking): void
    {
        if (($tracking['hourly_format']??null)!=='grid-v1' || !is_array($tracking['hourly_grid']??null) || !array_is_list($tracking['hourly_grid']) || count($tracking['hourly_grid'])>100000) throw new RuntimeException('invalid_response',502);
        foreach ($tracking['hourly_grid'] as $interval) {
            if (!is_array($interval) || !array_is_list($interval) || count($interval)!==3 || !is_string($interval[0]) || !is_string($interval[1]) || !in_array($interval[2],['actual','projected'],true)) throw new RuntimeException('invalid_response',502);
            foreach ([$interval[0],$interval[1]] as $instant) if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}[+-][0-9]{2}:[0-9]{2}$/D',$instant) || strtotime($instant)===false) throw new RuntimeException('invalid_response',502);
            if (strtotime($interval[0])>=strtotime($interval[1])) throw new RuntimeException('invalid_response',502);
        }
        foreach ($tracking['lines'] as $line) {
            if (!is_array($line) || !is_array($line['hourly']??null) || !array_is_list($line['hourly'])) throw new RuntimeException('invalid_response',502);
            foreach ($line['hourly'] as $row) {
                if (!is_array($row) || !array_is_list($row) || count($row)!==7 || !is_int($row[0]) || !isset($tracking['hourly_grid'][$row[0]])) throw new RuntimeException('invalid_response',502);
                foreach (array_slice($row,1) as $value) if ($value!==null && (!is_string($value) || !preg_match('/^-?[0-9]+\.[0-9]{4}$/D',$value))) throw new RuntimeException('invalid_response',502);
            }
        }
    }

    private static function countBoundary(mixed $boundary): void
    {
        if ($boundary!==null) {
            if (!is_array($boundary) || !self::utc($boundary['confirmed_at'] ?? null)) throw new RuntimeException('invalid_response',502);
            $tableCount=self::bigId($boundary['id_count'] ?? null) && !array_key_exists('count_movement_id',$boundary)
                && self::utc($boundary['counted_at'] ?? null);
            $legacyCount=array_key_exists('id_count',$boundary) && $boundary['id_count']===null
                && self::bigId($boundary['count_movement_id'] ?? null) && array_key_exists('counted_at',$boundary) && $boundary['counted_at']===null
                && in_array($boundary['provenance'] ?? null,['configureFromPanel','countFromKitchen'],true)
                && ($boundary['time_confidence'] ?? null)==='legacy_server_clock_not_physical';
            if (!$tableCount && !$legacyCount) throw new RuntimeException('invalid_response',502);
        }
    }

    public function command(int $shop, string $operation, array $body, ?string $id, ?string $date): array
    {
        if ($shop < 1) throw new RuntimeException('access', 403);
        $suffix = match ($operation) {
            'plan'=>'plans?'.http_build_query(['date'=>$date]), 'recalculate'=>'plans/'.$id.'/recalculate', 'regenerate'=>'plans/'.$id.'/regenerate',
            'receipt'=>'receipts', 'receipt-correction'=>'receipts/'.$id.'/corrections', 'assignment'=>'receipts/'.$id.'/assignment',
            'cycle-receipt'=>'receipts/cycle',
            'sale-retry'=>'sales/retry',
            'physical-return'=>'physical-returns',
            'waste'=>'waste', 'closing'=>'closing', 'closing-correction'=>'closing/'.$id.'/corrections',
            'simulate'=>'simulate', 'schedule'=>'schedule?'.http_build_query(['date'=>$date]),
            default=>throw new RuntimeException('access',403),
        };
        $path = '/panel/shops/'.$shop.'/production/'.$suffix;
        $response = in_array($operation,['plan','schedule'],true) ? $this->apiClient->put($path,$body) : $this->apiClient->post($path,$body,$operation==='sale-retry' ? 90000 : null);
        $data = $this->unwrap($response);
        if (isset($data['shop_id']) && $data['shop_id'] !== $shop) throw new RuntimeException('invalid_response',502);
        if (isset($data['date']) && $date !== null && $data['date'] !== $date) throw new RuntimeException('invalid_response',502);
        if ($operation !== 'simulate' && !is_bool($data['replayed'] ?? null)) throw new RuntimeException('invalid_response',502);
        $required = match ($operation) {
            'plan','recalculate','regenerate'=>['id','revision','cycles','lines'],
            'receipt','receipt-correction','assignment'=>['shop_id','date','id_receipt','id_plan','plan_revision','day_revision','receipt','inventory','warnings'],
            'cycle-receipt'=>['shop_id','date','id_plan','id_cycle','plan_revision','day_revision','receipts','warnings'],
            'sale-retry'=>['shop_id','date','applied','new_movements','shared_movements','excluded','skipped','remaining','day_revision','day_status'],
            'physical-return'=>['shop_id','date','sale_movement_id','quantity','disposition','reason','actor','day_revision','inventory'],
            'waste'=>['id_document','day_revision','lines'], 'closing','closing-correction'=>['id_closing','closing_revision','day_revision','lines'],
            'simulate','schedule'=>['tasks','loads','persisted','feasible','revision'],
        };
        foreach ($required as $field) if (!array_key_exists($field,$data)) throw new RuntimeException('invalid_response',502);
        if ($operation==='sale-retry') {
            if ($data['shop_id']!==$shop || $data['date']!==$body['date'] || !in_array($data['day_status'],['open','reconciliation_required'],true)
                || !is_array($data['skipped']) || !array_is_list($data['skipped'])) throw new RuntimeException('invalid_response',502);
            foreach (['applied','new_movements','shared_movements','excluded','remaining','day_revision'] as $field)
                if (!is_int($data[$field]) || $data[$field]<0) throw new RuntimeException('invalid_response',502);
            if ($data['applied']!==$data['new_movements']+$data['shared_movements']+$data['excluded']) throw new RuntimeException('invalid_response',502);
            foreach ($data['skipped'] as $event) if (!is_array($event) || !self::bigId($event['id_event']??null)
                || !is_int($event['id_product']??null) || $event['id_product']<1 || !is_string($event['code']??null)
                || !preg_match('/^[A-Z][A-Z0-9_]{0,95}$/D',$event['code'])) throw new RuntimeException('invalid_response',502);
        }
        if ($operation==='physical-return') {
            if ($data['date']!==$body['date'] || $data['sale_movement_id']!==$body['sale_movement_id']
                || !is_int($data['day_revision']) || $data['day_revision']<0 || !is_array($data['actor'])
                || !is_string($data['quantity']) || !in_array($data['disposition'],['resalable','discarded'],true)
                || !is_array($data['inventory'])) throw new RuntimeException('invalid_response',502);
            foreach (['id_product','id_product_movement','stock_before','stock_after','last_movement_id'] as $field) {
                if (!array_key_exists($field,$data['inventory'])) throw new RuntimeException('invalid_response',502);
            }
            foreach (['id_product_movement','last_movement_id'] as $field) if (!self::bigId($data['inventory'][$field])) throw new RuntimeException('invalid_response',502);
            if (!is_int($data['inventory']['id_product']) || $data['inventory']['id_product']<1
                || !is_string($data['inventory']['stock_before']) || !is_string($data['inventory']['stock_after'])) throw new RuntimeException('invalid_response',502);
        }
        if (in_array($operation,['receipt','receipt-correction','assignment'],true)) {
            if (!is_array($data['receipt']) || ($data['receipt']['id'] ?? null) !== $data['id_receipt'] || ($id !== null && $data['id_receipt'] !== $id)
                || !is_int($data['plan_revision']) || !is_int($data['day_revision']) || !is_array($data['warnings'])) throw new RuntimeException('invalid_response',502);
            foreach (['id_plan','id_cycle_line','original_id_cycle_line','id_product','quantity','corrected_quantity','received_at','plan_revision','actor','id_product_movement','corrections','assignment'] as $field) {
                if (!array_key_exists($field,$data['receipt'])) throw new RuntimeException('invalid_response',502);
            }
            if ($operation === 'assignment') {
                if ($data['inventory'] !== null) throw new RuntimeException('invalid_response',502);
            } else {
                if (!is_array($data['inventory'])) throw new RuntimeException('invalid_response',502);
                foreach (['id_product','id_product_movement','stock_before','stock_after','last_movement_id'] as $field) if (!array_key_exists($field,$data['inventory']) || !array_key_exists($field,$data)) throw new RuntimeException('invalid_response',502);
                foreach (['id_cycle_line','quantity','received_at','actor'] as $field) if (!array_key_exists($field,$data)) throw new RuntimeException('invalid_response',502);
            }
        }
        if ($operation==='cycle-receipt') {
            if (!self::bigId($data['id_plan']) || !self::bigId($data['id_cycle']) || !is_int($data['plan_revision']) || !is_int($data['day_revision'])
                || !is_array($data['receipts']) || !is_array($data['warnings'])) throw new RuntimeException('invalid_response',502);
            $expected=array_column($body['lines'],'id_cycle_line'); $actual=[];
            foreach ($data['receipts'] as $receipt) {
                if (!is_array($receipt) || !self::bigId($receipt['id_receipt']??null) || !self::bigId($receipt['id_cycle_line']??null)
                    || !is_int($receipt['id_product']??null) || !is_string($receipt['quantity']??null) || !is_array($receipt['receipt']??null) || !is_array($receipt['inventory']??null)) throw new RuntimeException('invalid_response',502);
                $actual[]=$receipt['id_cycle_line'];
            }
            sort($expected,SORT_STRING);sort($actual,SORT_STRING);
            if ($actual!==$expected) throw new RuntimeException('invalid_response',502);
        }
        foreach (['id','id_receipt','id_plan','id_closing','id_document','last_movement_id','id_product_movement','sale_movement_id'] as $field) if (isset($data[$field]) && !self::bigId($data[$field])) throw new RuntimeException('invalid_response',502);
        return $data;
    }

    public function returnSales(int $shop,string $date,?string $cursor): array
    {
        if ($shop<1) throw new RuntimeException('access',403);
        $data=$this->unwrap($this->apiClient->get('/panel/shops/'.$shop.'/production/physical-returns/sales?'.http_build_query(['date'=>$date,'limit'=>100]+($cursor===null ? [] : ['cursor'=>$cursor]))));
        return $this->salesData($data,$shop,$date);
    }

    private function salesData(array $data,int $shop,string $date): array
    {
        if (($data['shop_id'] ?? null)!==$shop || ($data['date'] ?? null)!==$date
            || !is_array($data['sales'] ?? null) || !array_is_list($data['sales']) || count($data['sales'])>100
            || !array_key_exists('next_cursor',$data) || ($data['next_cursor']!==null && !self::bigId($data['next_cursor']))) throw new RuntimeException('invalid_response',502);
        $seen=[];
        foreach ($data['sales'] as $sale) {
            if (!is_array($sale) || !self::bigId($sale['sale_movement_id'] ?? null) || isset($seen[$sale['sale_movement_id']])
                || !is_int($sale['id_product'] ?? null) || $sale['id_product']<1
                || !self::utc($sale['occurred_at'] ?? null)) throw new RuntimeException('invalid_response',502);
            foreach (['issued_quantity','returned_quantity','remaining_quantity'] as $field) {
                if (!is_string($sale[$field] ?? null) || !preg_match('/^(?:0|[1-9][0-9]{0,7})\.[0-9]{4}$/D',$sale[$field])) throw new RuntimeException('invalid_response',502);
            }
            if ($sale['issued_quantity']==='0.0000' || $sale['remaining_quantity']==='0.0000') throw new RuntimeException('invalid_response',502);
            $seen[$sale['sale_movement_id']]=true;
        }
        return $data;
    }

    public static function bigId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[1-9][0-9]{0,19}$/D',$id) && (strlen($id)<20 || strcmp($id,'18446744073709551615')<=0);
    }

    private static function utc(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]{1,6})?Z$/D',$value)===1;
    }

    private function unwrap(array $response): array
    {
        if (($response['success'] ?? false) !== true) {
            $status = $response['code'] ?? 0;
            if ($status===422) throw new ProductionValidationException(self::validationErrors($response['errors'] ?? []));
            $code = $response['data']['description'] ?? $response['description'] ?? 'upstream';
            throw new RuntimeException(is_string($code) && preg_match('/^[A-Z][A-Z0-9_]{0,95}$/D',$code) ? $code : 'upstream', in_array($status,[401,403,404,409,413,422,500,503],true) ? $status : 502);
        }
        if (!is_array($response['data'] ?? null) || $response['data'] === [] || array_is_list($response['data'])) throw new RuntimeException('invalid_response',502);
        return $response['data'];
    }

    private function path(int $shop, string $section): string
    {
        if ($shop < 1 || !in_array($section, ['settings', 'resources'], true)) throw new RuntimeException('access', 403);
        return '/panel/shops/' . $shop . '/production/' . $section;
    }

    private function aggregate(array $response, int $shop, string $section): array
    {
        if (($response['success'] ?? false) !== true) {
            $code = $response['code'] ?? 0;
            if ($code===422) throw new ProductionValidationException(self::validationErrors($response['errors'] ?? []));
            throw new RuntimeException('upstream', in_array($code, [401,403,404,409,422,500,503], true) ? $code : 502);
        }
        $data = $response['data'] ?? null;
        if (!is_array($data) || ($data['shop_id'] ?? null) !== $shop || !is_int($data['revision'] ?? null)
            || $data['revision'] < 0 || ($data['schema_version'] ?? null) !== 1 || !is_bool($data['persisted'] ?? null)
            || !is_array($data['config'] ?? null) || !is_array($data['warnings'] ?? null)) throw new RuntimeException('invalid_response', 502);
        $fields = $section === 'settings' ? ['rules','cycles','weekdays','categories','products','history_days'] : ['ovens','operators','categories','products'];
        foreach ($fields as $field) if (!is_array($data['config'][$field] ?? null)) throw new RuntimeException('invalid_response', 502);
        if ($section === 'settings') {
            if (!is_string($data['timezone'] ?? null) || !is_array($data['catalog'] ?? null)) throw new RuntimeException('invalid_response', 502);
            foreach (['products','categories','sales_dayparts'] as $field) if (!is_array($data['catalog'][$field] ?? null)) throw new RuntimeException('invalid_response', 502);
        } else {
            if (!is_array($data['technology'] ?? null)) throw new RuntimeException('invalid_response', 502);
            foreach (['paths','steps','batch_groups'] as $field) if (!is_array($data['technology'][$field] ?? null)) throw new RuntimeException('invalid_response', 502);
        }
        return $data;
    }

    /** Only bounded field-level validation data may return to the panel browser. */
    private static function validationErrors(mixed $errors): array
    {
        if (!is_array($errors)) return [];
        $safe=[];
        foreach ($errors as $field=>$message) {
            if (count($safe)>=12 || !is_string($field) || !preg_match('/^[a-z][a-z0-9_]{0,63}$/D',$field)
                || !is_string($message) || mb_strlen($message)>160 || preg_match('/[\x00-\x1f]/',$message)) continue;
            $safe[$field]=$message;
        }
        return $safe;
    }
}
