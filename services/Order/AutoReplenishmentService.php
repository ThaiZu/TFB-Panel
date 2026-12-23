<?php
declare(strict_types=1);

namespace App\User\Services;

use App\User\Repositories\MaterialSupplierOrderConfigRepository;
use DateInterval;
use DateTimeImmutable;

/**
 * Commande automatique SL Food (version TEST, derrière AutoReplenishment::enabled()).
 *
 * Rien n'est calculé ici en dehors des dates : la proposition vient de l'API, la même que l'assistant
 * « Nouvelle commande » (/shops/{id}/material-suppliers/{id}/stock-minimum-items), pour la période qui va de la
 * prochaine livraison à la suivante. Ce service ajoute :
 *  - le calendrier du fournisseur central : jours de livraison et délai (delivery-terms), même règle que
 *    l'assistant (une date est possible si elle tombe au plus tôt le jour de « maintenant + délai ») ;
 *  - les commandes déjà passées à ce fournisseur (calendrier et volumes des 8 dernières semaines) ;
 *  - le minimum de commande du fournisseur (order-config), vérifié avant l'envoi comme dans l'assistant.
 * Les quantités restent en pièces ; seule la commande passe en emballages, arrondie au-dessus.
 * La commande validée part par l'envoi existant de l'assistant (POST /ajax/material-suppliers/{id}/orders/new).
 */
class AutoReplenishmentService
{
    public const WEEKS = 8;

    public function __construct(
        private MaterialSupplierService $suppliers,
        private MaterialRequisitionService $requisitions,
        private MaterialOrderService $orders,
        private MaterialSupplierOrderConfigRepository $config,
    ) {
    }

    /** Données de la page, ou ['error' => clé de traduction] quand la commande ne peut pas être proposée. */
    public function build(?int $supplierId, DateTimeImmutable $now): array
    {
        $central = array_values(array_filter($this->suppliers->getAll(), fn($s) => $s->isCentral()));
        if ($central === []) return ['error' => 'auto_no_central_supplier'];
        $supplier = $central[0];
        foreach ($central as $candidate) {
            if ((int)$candidate->getId() === $supplierId) $supplier = $candidate;
        }

        $terms = $this->suppliers->getDeliveryTerms($supplier->getId());
        $days = $terms ? array_map('intval', $terms->getDeliveryDayNumbers()) : [];
        $lead = $terms ? (int)$terms->getLeadTimeHours() : 0;
        $schedule = self::schedule($now, $days, $lead, 16);
        if (count($schedule) < 2) return ['error' => 'auto_no_delivery_days', 'supplier' => self::supplier($supplier)];

        $first = $schedule[0]['date'];
        $periodDays = self::daysBetween($first, $schedule[1]['date']);
        $params = ['requisition_period_days' => $periodDays, 'beginning_of_period' => $first, 'sales_forecast' => 100];
        $lines = self::lines($this->requisitions->getStockMinimumBySupplier((int)$supplier->getId(), $params));

        $orders = array_values(array_filter(
            $this->orders->getByStatus(['NEW', 'IN_TRANSIT', 'DELIVERED']) ?: [],
            fn($o) => (int)$o->getIdSupplier() === (int)$supplier->getId()
        ));

        $config = $this->config->getOrderConfig((int)$supplier->getId());

        return [
            'supplier' => self::supplier($supplier),
            'min_order_value' => round((float)($config['min_order_value'] ?? 0), 2),
            'today' => $now->format('Y-m-d'),
            'lead_time_hours' => $lead,
            'delivery_days' => $days,
            'schedule' => $schedule,
            'period_days' => $periodDays,
            'order_params' => $params,
            'lines' => $lines,
            'orders' => self::orderEvents($orders),
            'weeks' => self::weekly($orders, $now),
        ];
    }

    /**
     * Prochaines livraisons possibles et, pour chacune, le dernier moment pour commander.
     * Règle de l'assistant « Nouvelle commande » : la date doit être au plus tôt la date de (maintenant + délai).
     * Dernier moment = début du lendemain de la livraison − délai, moins une minute.
     * @param list<int> $isoDays 1 = lundi … 7 = dimanche
     * @return list<array{date: string, cutoff: string}>
     */
    public static function schedule(DateTimeImmutable $now, array $isoDays, int $leadHours, int $count): array
    {
        $isoDays = array_values(array_unique(array_filter($isoDays, fn($d) => $d >= 1 && $d <= 7)));
        if ($isoDays === [] || $count <= 0) return [];
        $min = $now->add(new DateInterval('PT' . max(0, $leadHours) . 'H'))->setTime(0, 0);
        $out = [];
        for ($day = $min, $i = 0; count($out) < $count && $i < 7 * ($count + 2); $day = $day->modify('+1 day'), $i++) {
            if (!in_array((int)$day->format('N'), $isoDays, true)) continue;
            $cutoff = $day->modify('+1 day')->sub(new DateInterval('PT' . max(0, $leadHours) . 'H'))->modify('-1 minute');
            $out[] = ['date' => $day->format('Y-m-d'), 'cutoff' => $cutoff->format('Y-m-d H:i')];
        }
        return $out;
    }

    public static function daysBetween(string $from, string $to): int
    {
        return max(1, (int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days);
    }

    /**
     * Lignes de la proposition. Tout se calcule en pièces (unité de base de la matière) ; seule la commande
     * se traduit en emballages : besoin en pièces ÷ pièces par emballage, toujours arrondi au-dessus.
     */
    public static function lines(array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            if (!$item->getSupplierProductActive()) continue;
            $pack = $item->getDefaultPack();
            $size = $pack && (float)$pack->getPackageSizeInBaseUnit() > 0 ? (float)$pack->getPackageSizeInBaseUnit() : 1.0;
            $pieces = fn(?float $v) => $v === null ? null : round($v, 3);
            $need = max(0.0, round((float)$item->getQtyToOrder(), 3));
            $lines[] = [
                'id_material' => (int)$item->getIdMaterial(),
                'name' => (string)$item->getMaterialName(),
                'category' => (string)$item->getCategoryName(),
                'unit' => (string)$item->getUnitName(),
                'id_unit' => $item->getIdUnit(),
                'pack_size' => $size,
                'has_pack' => $pack !== null,
                'pack_price_net' => $pack ? (float)$pack->getPackPriceNet() : (float)$item->getBaseUnitPriceNet(),
                'catalog_position_id' => $item->getCatalogPositionId(),
                'supplier_sku' => $item->getSupplierSku(),
                'stock' => $pieces($item->getInStockQuantity()) ?? 0.0,
                'used_last_period' => $pieces($item->getUsagePeriod()),
                'forecast' => $pieces($item->getForecastedUsage()) ?? 0.0,
                'minimum' => $pieces($item->getMinimumQuantity()) ?? 0.0,
                'in_order' => $pieces($item->getInOrder()) ?? 0.0,
                'need' => $need,
                'proposed' => self::packsFor($need, $size),
            ];
        }
        usort($lines, fn($a, $b) => [$b['proposed'] > 0, $a['category'], $a['name']] <=> [$a['proposed'] > 0, $b['category'], $b['name']]);
        return $lines;
    }

    /** Emballages pour couvrir un besoin en pièces : toujours arrondi au-dessus (12,01 pièces en boîtes de 12 → 2). */
    public static function packsFor(float $pieces, float $packSize): int
    {
        if ($pieces <= 0) return 0;
        // 1e-9 absorbe seulement le bruit des nombres à virgule (36 / 12 = 3,0000000001) : tout reste réel arrondit au-dessus.
        return (int)ceil($pieces / ($packSize > 0 ? $packSize : 1.0) - 1e-9);
    }

    /** Commandes au fournisseur, posées sur leur date de livraison (prévue ou réelle). */
    public static function orderEvents(array $orders): array
    {
        $events = [];
        foreach ($orders as $o) {
            $delivered = strtoupper((string)$o->getStatus()) === 'DELIVERED';
            $date = $delivered ? $o->getDeliveredOnDate() : ($o->getPlannedDeliveryDate() ?: $o->getExpectedDate());
            if (!$date) continue;
            $events[] = ['date' => substr((string)$date, 0, 10), 'delivered' => $delivered, 'value' => round((float)$o->getApproximateValueNet(), 2)];
        }
        return $events;
    }

    /** Valeur nette livrée par semaine (lundi), pour les 8 dernières semaines, la semaine en cours comprise. */
    public static function weekly(array $orders, DateTimeImmutable $now): array
    {
        $monday = $now->setTime(0, 0)->modify('monday this week');
        $weeks = [];
        for ($i = self::WEEKS - 1; $i >= 0; $i--) {
            $start = $monday->modify("-$i week");
            $weeks[$start->format('Y-m-d')] = ['start' => $start->format('Y-m-d'), 'label' => 'S' . (int)$start->format('W'), 'value' => 0.0];
        }
        foreach (self::orderEvents($orders) as $e) {
            if (!$e['delivered']) continue;
            $key = (new DateTimeImmutable($e['date']))->modify('monday this week')->format('Y-m-d');
            if (isset($weeks[$key])) $weeks[$key]['value'] = round($weeks[$key]['value'] + $e['value'], 2);
        }
        return array_values($weeks);
    }

    private static function supplier($supplier): array
    {
        return ['id' => (int)$supplier->getId(), 'name' => (string)$supplier->getName()];
    }
}
