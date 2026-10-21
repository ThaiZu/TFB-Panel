<?php
declare(strict_types=1);
namespace App\User\Services\Production;

use App\User\Repositories\Production\ProductionRepository;
use RuntimeException;

class ProductionService
{
    public function __construct(private ProductionRepository $repository) {}

    public function get(int $shop): array
    {
        if ($shop < 1) throw new RuntimeException('access', 403);
        return ['settings'=>$this->repository->read($shop, 'settings'), 'resources'=>null];
    }

    public function save(int $shop, string $section, mixed $command): array
    {
        if ($shop < 1) throw new RuntimeException('access', 403);
        if (!is_array($command) || array_diff(array_keys($command), ['request_id','expected_revision','config'])
            || count($command) !== 3 || !is_string($command['request_id'] ?? null)
            || !preg_match('/^[A-Za-z0-9._:-]{1,80}$/D', $command['request_id'])
            || !is_int($command['expected_revision'] ?? null) || $command['expected_revision'] < 0
            || !is_array($command['config'] ?? null) || array_is_list($command['config'])) throw new RuntimeException('invalid', 422);
        // Business validation belongs to the API. Do not recalculate or coerce decimal strings here.
        return $this->repository->save($shop, $section, $command);
    }

    public function workspace(int $shop, string $page, mixed $date): array
    {
        if (!in_array($page,['plan','tracking','closing','ovens'],true)) throw new RuntimeException('page',404);
        if ($page==='tracking') {
            if ($date!==null) self::date($date);
            return $this->repository->readTrackingWorkspace($shop,$date);
        }
        if ($page==='closing') {
            if ($date!==null) self::date($date);
            return $this->repository->readClosingWorkspace($shop,$date);
        }
        $settings = $page==='plan' ? $this->repository->readPlanSettings($shop) : $this->repository->readOperationalSettings($shop);
        if ($date === null) {
            try { $date = (new \DateTimeImmutable('now',new \DateTimeZone($settings['timezone'])))->format('Y-m-d'); }
            catch (\Throwable) { throw new RuntimeException('unavailable',502); }
        }
        self::date($date);
        $data = ['date'=>$date,'settings'=>$settings,'readiness'=>$this->repository->readDay($shop,'readiness',$date)];
        $sections = match ($page) {
            'plan'=>['plans'],
            'ovens'=>['plans','schedule'],
        };
        foreach ($sections as $section) $data[$section] = $this->repository->readDay($shop,$section,$date);
        if ($page==='plan') { $data['forecast']=$data['plans']['forecast']; unset($data['plans']['forecast']); }
        if ($page==='plan') $data['resources']=$this->repository->readPlanResources($shop);
        elseif ($page==='ovens') $data['resources']=$this->repository->read($shop,'resources');
        return $data;
    }

    public function events(int $shop, mixed $date, mixed $cursor): array
    {
        self::date($date);
        if ($cursor !== null && !ProductionRepository::bigId($cursor)) throw new RuntimeException('cursor',422);
        return $this->repository->readDay($shop,'events',$date,$cursor);
    }

    /** @return array{pdf:string,filename:string} */
    public function weeklyPlanPdf(int $shop,mixed $date): array
    {
        if ($shop<1) throw new RuntimeException('access',403);
        self::date($date);
        return $this->repository->weeklyPlanPdf($shop,$date);
    }

    public function returnSales(int $shop,mixed $date,mixed $cursor): array
    {
        self::date($date);
        if ($cursor!==null && !ProductionRepository::bigId($cursor)) throw new RuntimeException('cursor',422);
        return $this->repository->returnSales($shop,$date,$cursor);
    }

    public function command(int $shop, string $operation, mixed $body, mixed $id = null, mixed $date = null): array
    {
        if ($shop < 1) throw new RuntimeException('access',403);
        $fields = match ($operation) {
            'plan'=>['request_id','expected_revision','expected_settings_revision','expected_resources_revision','source_digest','cycles'],
            'recalculate'=>['request_id','expected_revision','expected_settings_revision','expected_resources_revision'],
            'regenerate'=>['request_id','expected_revision','expected_settings_revision','expected_resources_revision','confirm_replace'],
            'receipt'=>['request_id','date','id_plan','id_cycle_line','expected_revision','expected_day_revision','id_product','quantity','received_at','expected_stock','expected_last_movement_id'],
            'cycle-receipt'=>['request_id','date','id_plan','id_cycle','expected_revision','expected_day_revision','received_at','lines'],
            'receipt-correction'=>['request_id','reason','expected_revision','expected_day_revision','expected_stock','expected_last_movement_id','corrected_quantity'],
            'sale-retry'=>['request_id','date','expected_day_revision'],
            'physical-return'=>['request_id','date','expected_day_revision','sale_movement_id','quantity','disposition','reason','expected_stock','expected_last_movement_id'],
            'assignment'=>['request_id','expected_revision','expected_day_revision','id_cycle_line'],
            'waste'=>['request_id','date','expected_day_revision','lines','comment'],
            'closing'=>['request_id','date','expected_day_revision','lines','comment'],
            'closing-correction'=>['request_id','reason','expected_day_revision','expected_closing_revision','lines','event_resolutions'],
            'simulate'=>['date','id_plan','expected_plan_revision','plan','resources'],
            'schedule'=>['request_id','expected_revision','expected_plan_revision','expected_resources_revision'],
            default=>throw new RuntimeException('operation',404),
        };
        $optional=match($operation){'closing'=>['execution_exceptions','event_resolutions'],'receipt-correction'=>['later_count_resolution'],default=>[]};
        if (!is_array($body) || array_is_list($body) || array_diff(array_keys($body),[...$fields,...$optional]) || array_diff($fields,array_keys($body))) throw new RuntimeException('invalid',422);
        if ($operation !== 'simulate' && (!is_string($body['request_id']) || !preg_match('/^[A-Za-z0-9._:-]{1,80}$/D',$body['request_id']))) throw new RuntimeException('invalid',422);
        foreach ($body as $key=>$value) {
            if (str_starts_with($key,'expected_') && str_ends_with($key,'revision') && !($operation==='simulate' && $value===null) && (!is_int($value) || $value<0 || $value>4294967295)) throw new RuntimeException('invalid',422);
            if (in_array($key,['id_plan','id_cycle','id_cycle_line','sale_movement_id','expected_last_movement_id'],true) && $value!==null && !ProductionRepository::bigId($value)) throw new RuntimeException('invalid',422);
            if (in_array($key,['quantity','corrected_quantity','expected_stock'],true) && (!is_string($value) || !preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,4})?$/D',$value))) throw new RuntimeException('invalid',422);
        }
        if ($operation==='cycle-receipt') {
            if (!array_is_list($body['lines']) || $body['lines']===[] || count($body['lines'])>2000) throw new RuntimeException('invalid',422);
            $seen=[];
            foreach ($body['lines'] as $line) {
                if (!is_array($line) || array_is_list($line) || array_diff(array_keys($line),['id_cycle_line','id_product','quantity','expected_stock','expected_last_movement_id'])
                    || !ProductionRepository::bigId($line['id_cycle_line']??null) || !is_int($line['id_product']??null) || $line['id_product']<1
                    || !is_string($line['quantity']??null) || !preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,4})?$/D',$line['quantity'])
                    || !is_string($line['expected_stock']??null) || !preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,4})?$/D',$line['expected_stock'])
                    || (($line['expected_last_movement_id']??null)!==null && !ProductionRepository::bigId($line['expected_last_movement_id']))) throw new RuntimeException('invalid',422);
                if (isset($seen[$line['id_cycle_line']])) throw new RuntimeException('invalid',422);
                $seen[$line['id_cycle_line']]=true;
            }
            if (!is_string($body['received_at']) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]{1,6})?Z$/D',$body['received_at'])) throw new RuntimeException('invalid',422);
        }
        if (in_array($operation,['recalculate','regenerate','receipt-correction','assignment','closing-correction'],true) && !ProductionRepository::bigId($id)) throw new RuntimeException('invalid',422);
        if($operation==='receipt-correction' && ($body['later_count_resolution']??null)!==null){
            $resolution=$body['later_count_resolution'];$key=is_array($resolution)&&array_key_exists('count_movement_id',$resolution)?'count_movement_id':'id_count';
            if(!is_array($resolution)||array_is_list($resolution)||count($resolution)!==2||array_diff(array_keys($resolution),[$key,'count_included_change'])
                ||!ProductionRepository::bigId($resolution[$key]??null)||!is_bool($resolution['count_included_change']??null))throw new RuntimeException('invalid',422);
        }
        if (in_array($operation,['plan','schedule'],true)) self::date($date);
        if (array_key_exists('date',$body)) self::date($body['date']);
        return $this->repository->command($shop,$operation,$body,$id,$date);
    }

    public static function date(mixed $date): void
    {
        if (!is_string($date) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$date,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) throw new RuntimeException('date',422);
    }
}
