<?php
declare(strict_types=1);

namespace App\User\Services\Client;

use App\User\Repositories\Client\Order\OrderListRepository;
use function App\User\Services\ShopDashboard\{pcoCanal, pcoLivree, pcoPaiement};

require_once dirname(__DIR__) . '/ShopDashboard/order_state.php';
require_once dirname(__DIR__) . '/ShopDashboard/orders.php';

/**
 * The three printed lists of the customer order hub, one group per pick-up day:
 *  - clients: one line per order, in alphabetical order, numbered from 1 each day;
 *  - products: totals per category and product, with the numbers of the client list;
 *  - production: one sheet per production area, without any client data.
 */
class OrderListService
{
    public const KINDS = ['clients', 'products', 'production'];
    public const CHANNELS = ['all', 'webshop', 'counter', 'office'];

    private const STATUSES = [1 => 'new', 5 => 'in_production', 2 => 'completed', 3 => 'picked_up', 4 => 'unpicked'];
    /** id_production_area of a product category; keys of the ol_area_* translations. */
    private const AREAS = [2 => 'bakery', 1 => 'pastry', 5 => 'kitchen', 3 => 'sales'];
    /** Categories without a production area in TF Buddy (Bûches, Mignardise): made by the pastry team. */
    private const AREA_OF_CATEGORY = [41000 => 'pastry', 15500 => 'pastry'];
    private const PORTIONS = ['ONE_HALF' => ['1/2', 1 / 2], 'ONE_THIRD' => ['1/3', 1 / 3], 'TWO_THIRDS' => ['2/3', 2 / 3], 'ONE_QUARTER' => ['1/4', 1 / 4],
        'THREE_QUARTERS' => ['3/4', 3 / 4], 'ONE_SIXTH' => ['1/6', 1 / 6], 'ONE_EIGHTH' => ['1/8', 1 / 8]];

    public function __construct(private OrderListRepository $repository) {}

    /**
     * @param list<string> $sources webshop, internal
     * @param string $status a status of the hub; "orders" keeps them all
     * @param ?string $channel one of CHANNELS: the orders of the dashboard screen, by its rule and without the cancelled ones; null: the hub
     * @return list<array> one entry per day that has orders
     */
    public function days(string $kind, int $shop, string $from, string $to, array $sources, string $status, ?string $channel = null): array
    {
        $data = $this->repository->read($shop, $from, $to, $kind !== 'clients');
        $byDay = [];
        foreach ($data['orders'] as $order) {
            $state = self::STATUSES[(int)($order['id_order_status'] ?? 0)] ?? 'unknown';
            if (!in_array(empty($order['is_webshop']) ? 'internal' : 'webshop', $sources, true)) continue;
            if ($status !== 'orders' && $status !== $state) continue;
            $row = $this->order($order) + ['office' => false];
            if ($channel !== null) {
                $own = ['webshop' => 'webshop', 'comptoir' => 'counter', 'bureau' => 'office'][pcoCanal($order)];
                if (($order['non_collection_id_reason'] ?? null) !== null || ($channel !== 'all' && $channel !== $own)) continue;
                $row = ['office' => $own === 'office', 'delivery' => pcoLivree($order)] + $row;
            }
            $byDay[substr($order['pick_up_datetime'], 0, 10)][] = $row;
        }
        ksort($byDay);

        $days = [];
        foreach ($byDay as $date => $orders) {
            usort($orders, static fn(array $a, array $b): int => [$a['sort'], $a['pickup'], $a['id']] <=> [$b['sort'], $b['pickup'], $b['id']]);
            foreach ($orders as $i => &$order) $order['number'] = $i + 1;
            unset($order);
            $times = array_column($orders, 'pickup');
            $days[] = ['date' => $date, 'first' => min($times), 'last' => max($times), 'count' => count($orders),
                'webshop' => count(array_filter($orders, static fn(array $o): bool => $o['webshop'] && !$o['office'])),
                'office' => count(array_filter($orders, static fn(array $o): bool => $o['office']))]
                + match ($kind) {
                    'clients' => $this->clients($orders),
                    'products' => $this->products($orders, $data['catalogue']),
                    'production' => $this->production($orders, $data['catalogue']),
                };
        }
        return $days;
    }

    private function clients(array $orders): array
    {
        $paid = array_sum(array_map(static fn(array $o): float => $o['paid'] ? $o['total'] : 0.0, $orders));
        $invoiced = array_sum(array_map(static fn(array $o): float => $o['invoiced'] ? $o['total'] : 0.0, $orders));
        return ['orders' => $orders, 'paid' => $paid, 'invoiced' => $invoiced, 'due' => array_sum(array_column($orders, 'total')) - $paid - $invoiced];
    }

    private function products(array $orders, array $catalogue): array
    {
        $categories = [];
        $pieces = 0.0;
        foreach ($orders as $order) {
            foreach ($order['products'] as $product) {
                $category = self::clean($catalogue[$product['id']]['category']['name'] ?? '');
                $line = &$categories[$category][$product['id'] . '|' . $product['label'] . '|' . $product['configuration']];
                $line ??= ['label' => $product['label'], 'slots' => [0.0, 0.0, 0.0], 'orders' => []];
                $line['slots'][$order['slot']] += $product['quantity'];
                $line['orders'][$order['number']] = ($line['orders'][$order['number']] ?? 0) + $product['quantity'];
                $pieces += $product['quantity'];
                unset($line);
            }
        }
        $different = array_sum(array_map('count', $categories));
        return ['categories' => $this->sorted($categories), 'pieces' => self::number($pieces), 'different' => $different,
            'remarks' => array_values(array_filter($orders, static fn(array $o): bool => $o['remark'] !== ''))];
    }

    private function production(array $orders, array $catalogue): array
    {
        $areas = [];
        foreach ($orders as $order) {
            foreach ($order['products'] as $product) {
                $category = $catalogue[$product['id']]['category'] ?? [];
                $key = self::AREAS[(int)($category['id_production_area'] ?? 0)] ?? self::AREA_OF_CATEGORY[(int)($category['id'] ?? 0)] ?? 'other';
                $area = &$areas[$key];
                $area ??= ['key' => $key, 'first' => $order['pickup'], 'pieces' => 0.0, 'categories' => [], 'remarks' => []];
                $area['first'] = min($area['first'], $order['pickup']);
                $line = &$area['categories'][self::clean($category['name'] ?? '')][$product['id'] . '|' . $product['weight'] . '|' . $product['configuration']];
                $line ??= ['label' => $product['whole'], 'slots' => [0.0, 0.0, 0.0], 'notes' => []];
                // Halves are added to the whole product: 1 + 1/2 is one and a half to make.
                $quantity = $product['quantity'] * $product['fraction'];
                $line['slots'][$order['slot']] += $quantity;
                $area['pieces'] += $quantity;
                if ($product['note'] !== '') $line['notes'][] = ['quantity' => self::fraction($quantity), 'text' => $product['note']];
                if ($order['remark'] !== '') {
                    // The remark of an order with a single product can only be about that product.
                    if (count($order['products']) === 1) $line['notes'][] = ['quantity' => self::fraction($quantity), 'text' => $order['remark']];
                    else $area['remarks'][$order['id']] = ['pickup' => $order['pickup'], 'text' => $order['remark'], 'products' => $order['products']];
                }
                unset($area, $line);
            }
        }
        $sheets = [];
        foreach ([...array_values(self::AREAS), 'other'] as $key) {
            if (!isset($areas[$key])) continue;
            $area = $areas[$key];
            $area['different'] = array_sum(array_map('count', $area['categories']));
            $area['categories'] = $this->sorted($area['categories']);
            $area['pieces'] = self::fraction($area['pieces']);
            usort($area['remarks'], static fn(array $a, array $b): int => $a['pickup'] <=> $b['pickup']);
            $sheets[] = $area;
        }
        return ['areas' => $sheets];
    }

    /** Categories and products in alphabetical order, quantities ready to print. */
    private function sorted(array $categories): array
    {
        $result = [];
        foreach ($categories as $name => $lines) {
            foreach ($lines as &$line) {
                $line['total'] = self::fraction(array_sum($line['slots']));
                $line['slots'] = array_map(static fn(float $q): string => $q > 0 ? self::fraction($q) : '', $line['slots']);
                foreach ($line['orders'] ?? [] as $number => $quantity) $line['orders'][$number] = self::number($quantity);
            }
            unset($line);
            usort($lines, static fn(array $a, array $b): int => self::sortKey($a['label']) <=> self::sortKey($b['label']));
            $result[] = ['name' => (string)$name, 'lines' => $lines];
        }
        usort($result, static fn(array $a, array $b): int => [$a['name'] === '', self::sortKey($a['name'])] <=> [$b['name'] === '', self::sortKey($b['name'])]);
        return $result;
    }

    private function order(array $order): array
    {
        $webshop = !empty($order['is_webshop']);
        [$last, $first] = self::clientName(is_array($order['client'] ?? null) ? $order['client'] : [], $webshop);
        $comment = self::clean($order['comment'] ?? '');
        $pickup = substr($order['pick_up_datetime'], 11, 5);
        $hour = (int)$pickup;
        $paid = self::isPaid($order, $comment);
        return [
            'id' => (int)$order['id'],
            'last' => $last,
            'first' => $first,
            'sort' => self::sortKey("$last $first"),
            'phone' => self::phone(self::clean($order['client']['phone'] ?? '')),
            'webshop' => $webshop,
            'delivery' => ($order['fulfilment_mode'] ?? '') === 'delivery',
            'pickup' => $pickup,
            'slot' => $hour < 10 ? 0 : ($hour < 12 ? 1 : 2),
            'taken' => $order['accepting_timestamp'] ?? null,
            // Web orders carry the default account of the shop: nobody took them.
            'taker' => $webshop ? '' : self::clean($order['accepting_employee_display_name'] ?? ''),
            'comment' => $comment,
            // Production has no use for "paid".
            'remark' => trim((string)preg_replace('/\s*(?<![\p{L}\d])pay[eé]e?(?![\p{L}\d])/iu', '', $comment)),
            'paid' => $paid,
            // A client on deferred payment gets an invoice later: nothing to collect, as on the dashboard screen.
            'invoiced' => !$paid && pcoPaiement($order)['code'] === 'facture',
            'total' => (float)($order['total_value'] ?? 0),
            'products' => array_map($this->product(...), array_values($order['products'] ?? [])),
        ];
    }

    private function product(array $product): array
    {
        $type = (string)($product['product_portion_type'] ?? '');
        $weight = (int)($product['weight_grams'] ?? 0);
        // The fonts of the documents have no "⌀".
        $name = str_replace(['⌀', '∅'], 'Ø', self::clean($product['name'] ?? '')) . ($weight > 0 ? " ({$weight} g)" : '');
        // Each printed quantity already counts trays. Group by the recorded
        // pieces, never by the outer quantity or the current catalogue.
        $pieces = [];
        $labels = [];
        foreach ($product['composition_snapshot'] ?? [] as $piece) {
            $pieces[(int)$piece['id_product']] = (int)$piece['quantity'];
            $labels[] = (int)$piece['quantity'] . ' × ' . self::clean($piece['name']);
        }
        $detail = $labels ? implode(', ', $labels) : self::clean($product['configuration_text'] ?? '');
        if ($detail !== '') $name .= ' · ' . $detail;
        $configuration = json_encode([$pieces, $detail], JSON_THROW_ON_ERROR);
        [$portion, $fraction] = self::PORTIONS[$type] ?? ['', 1.0];
        return ['id' => (int)($product['id_product'] ?? 0), 'whole' => $name, 'label' => $name . ($portion !== '' ? " ($portion)" : ''), 'weight' => $weight,
            'configuration' => $configuration, 'fraction' => $fraction, 'quantity' => (float)($product['quantity'] ?? 0), 'printed' => self::number((float)($product['quantity'] ?? 0)),
            'note' => self::clean($product['note'] ?? '')];
    }

    /**
     * Paid online, or already rung up at the till: the order then has a ticket. Some shops only write "PAYE" in the remark;
     * such an order must not be collected twice.
     */
    private static function isPaid(array $order, string $comment): bool
    {
        if (($order['payment_status'] ?? null) === 'paid' || ($order['id_transaction'] ?? null) !== null) return true;
        return preg_match('/(?<![\p{L}\d])pay[eé]e?(?![\p{L}\d])/iu', $comment) === 1
            && preg_match('/(?<![\p{L}\d])(non|pas|not|niet)[\s-]+pay[eé]/iu', $comment) !== 1;
    }

    /** @return array{string, string} last name or company, first name */
    private static function clientName(array $client, bool $webshop): array
    {
        $company = self::clean($client['company_name'] ?? '');
        if ($company !== '') return [$company, ''];
        $last = self::clean($client['surname'] ?? '');
        $first = self::clean($client['name'] ?? '');
        // At the till the two fields are sometimes inverted: surname "MARIE", name "Exemple".
        if (!$webshop && $first !== '' && self::isUpper($last) && !self::isUpper($first)) [$last, $first] = [$first, $last];
        if ($last === '') [$last, $first] = [$first, ''];
        return [mb_strtoupper($last), mb_convert_case($first, MB_CASE_TITLE)];
    }

    private static function isUpper(string $text): bool
    {
        return preg_match('/\p{L}/u', $text) === 1 && mb_strtoupper($text) === $text;
    }

    /** Belgian numbers as people read them: +32486123456 becomes 0486 12 34 56. Others stay as typed; "0" or "." is no number. */
    private static function phone(string $phone): string
    {
        $digits = (string)preg_replace('/^(\+32|0032)0?/', '0', (string)preg_replace('~[ ./-]~', '', $phone));
        if (preg_match('/^(04\d\d)(\d\d)(\d\d)(\d\d)$/', $digits, $m) || preg_match('/^(0\d\d)(\d\d)(\d\d)(\d\d)$/', $digits, $m)) {
            return implode(' ', array_slice($m, 1));
        }
        return trim($digits, '0') === '' ? '' : $phone;
    }

    /** One line of text; a field that only holds punctuation is empty. */
    private static function clean(mixed $text): string
    {
        $text = trim((string)preg_replace('/\s+/u', ' ', is_scalar($text) ? (string)$text : ''));
        return preg_match('/[\p{L}\d]/u', $text) === 1 ? $text : '';
    }

    /** Case, accents and punctuation are ignored. */
    private static function sortKey(string $text): string
    {
        $plain = (string)preg_replace('/&([a-z]{1,2})(?:acute|grave|circ|uml|tilde|cedil|ring|slash|lig|caron);/i', '$1', htmlentities($text, ENT_NOQUOTES, 'UTF-8'));
        return trim((string)preg_replace('/[^a-z0-9 ]/', '', strtolower($plain)));
    }

    private static function number(float $value): string
    {
        return str_replace('.', ',', (string)round($value, 3));
    }

    /** 1.5 becomes 1½. */
    private static function fraction(float $value): string
    {
        $whole = (int)floor($value + 1e-6);
        $sign = ['0.25' => '¼', '0.5' => '½', '0.75' => '¾'][(string)round($value - $whole, 3)] ?? null;
        return $sign === null ? self::number($value) : ($whole ?: '') . $sign;
    }
}
