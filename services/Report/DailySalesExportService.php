<?php

namespace App\User\Services\Report;

use App\User\Repositories\Report\DailySalesExportRepository;

/**
 * All sales of a past day: tickets, sold lines and their totals by seller, hour, product, customer and payment.
 * Same figures and rules as the daily sales export of the franchisee dashboard. A customer is a name and a number,
 * never an e-mail address or a phone number.
 */
class DailySalesExportService
{
    public const MAX_AGE_DAYS = 400;
    private const PAYMENTS = [0 => 'dse_unpaid', 1 => 'dse_cash', 2 => 'dse_card', 7 => 'dse_payonic', 15 => 'dse_webshop'];

    public function __construct(private DailySalesExportRepository $repository) {}

    public static function shiftDay(string $day, int $days): string
    {
        return (new \DateTimeImmutable($day . ' 12:00:00'))->modify(sprintf('%+d day', $days))->format('Y-m-d');
    }

    /** A day before today, at most MAX_AGE_DAYS old; null otherwise. */
    public static function validDay(string $day, string $today): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        return $date && $date->format('Y-m-d') === $day && $day < $today && $day >= self::shiftDay($today, -self::MAX_AGE_DAYS) ? $day : null;
    }

    /**
     * Reads and computes a day; null when nothing was sold.
     *
     * @throws \RuntimeException when the tickets cannot be read
     */
    public function read(int $shop, string $day, array $labels): ?array
    {
        if ($shop < 1) throw new \RuntimeException('Unknown shop', 403);
        $data = $this->repository->day($shop, $day, self::shiftDay($day, -7));
        if ($data['tickets'] === []) return null;
        $data['details'] = $this->repository->ticketDetails($shop, array_column($data['tickets'], 'id'));
        if ($data['details'] === []) throw new \RuntimeException('Ticket lines unavailable', 502);
        return self::compute($day, $data, $labels);
    }

    /** The sales of a day from the raw rows of the API. A null amount is unknown, never zero. */
    public static function compute(string $day, array $data, array $labels): array
    {
        $employees = self::employees($data['employees'] ?? []);
        $products = self::products($data['catalogue'] ?? [], $data['soldProducts'] ?? []);
        $tickets = array_map(static fn ($row) => self::ticket($row, $labels), $data['tickets']);
        usort($tickets, static fn ($a, $b) => [$a['hour'], $a['id']] <=> [$b['hour'], $b['id']]);

        $lines = [];
        $vat = [];
        $withoutLines = 0;
        foreach ($tickets as &$ticket) {
            $employee = $ticket['employee'];
            $ticket['seller'] = $employee === null ? '—' : ($employees[$employee] ?? self::fill($labels['dse_seller_number'], $employee));
            $items = array_filter((array)($data['details'][$ticket['id']]['products'] ?? []), 'is_array');
            if ($items === []) {
                $withoutLines++;
                continue;
            }
            $ticket['items'] = 0.0;
            $net = 0.0;
            foreach ($items as $item) {
                $line = self::line($item, $products, $labels);
                $ticket['items'] += $line['quantity'];
                $net = $net === null || $line['net'] === null ? null : $net + $line['net'];
                if ($line['vat'] !== null) {
                    $rate = (string)$line['vat'];
                    $vat[$rate]['net'] = ($vat[$rate]['net'] ?? 0.0) + $line['net'];
                    $vat[$rate]['vat'] = ($vat[$rate]['vat'] ?? 0.0) + $line['gross'] - $line['net'];
                }
                $lines[] = ['ticket' => $ticket['key'], 'hour' => $ticket['hour'], 'seller' => $ticket['seller'],
                    'customer' => $ticket['customer'], 'customerId' => $ticket['customerId']] + $line;
            }
            $ticket['net'] = $net;
            $ticket['vat'] = $net === null ? null : $ticket['gross'] - $net;
        }
        unset($ticket);

        $gross = array_sum(array_column($tickets, 'gross'));
        $count = count($tickets);
        $netComplete = !in_array(null, array_column($tickets, 'net'), true);
        $netKnown = self::total($tickets, 'net');
        $share = static fn (float $amount) => $gross > 0 ? $amount / $gross : null;
        $hours = self::byHour($tickets, $share);
        $corrections = $data['corrections'] === null ? null : self::corrections($day, $data['corrections'], $labels);
        $register = self::registerTotal($data['summary'] ?? null);
        $difference = $register === null ? null : round($gross - $register, 2);
        $before = $data['ticketsBefore'] ?: null;
        $grossBefore = $before === null ? null : array_sum(array_map(static fn ($row) => self::grossOf($row), $before));
        ksort($vat, SORT_NUMERIC);
        $rates = [];
        foreach ($vat as $rate => $amounts) $rates[] = ['rate' => (float)$rate, 'net' => round($amounts['net'], 2), 'vat' => round($amounts['vat'], 2)];
        $busiest = null;
        foreach ($hours as $hour) {
            if ($hour['known'] && ($busiest === null || $hour['gross'] > $busiest['gross'])) $busiest = $hour;
        }

        return [
            'tickets' => $tickets,
            'lines' => $lines,
            'sellers' => self::bySeller($tickets, $share),
            'hours' => $hours,
            'products' => self::byProduct($lines, $products, $share),
            'customers' => self::byCustomer($tickets, $labels),
            'payments' => self::byPayment($tickets, $share),
            'corrections' => $corrections,
            'summary' => [
                'day' => $day,
                'gross' => round($gross, 2),
                'net' => $netComplete ? round($netKnown, 2) : null,
                'netKnown' => round($netKnown, 2),
                'vat' => $rates,
                'tickets' => $count,
                'average' => round($gross / $count, 2),
                'items' => self::total($tickets, 'items'),
                'discounts' => round(self::total($tickets, 'discount'), 2),
                'corrections' => $corrections === null ? null : round(self::total($corrections, 'amount'), 2),
                'withoutLines' => $withoutLines,
                'register' => $register,
                'difference' => $difference,
                'reconciled' => $difference !== null && abs($difference) < 0.01,
                'grossBefore' => $grossBefore === null ? null : round($grossBefore, 2),
                'ticketsBefore' => $before === null ? null : count($before),
                'change' => $grossBefore > 0 ? round($gross / $grossBefore - 1, 4) : null,
                'busiestHour' => $busiest['label'] ?? null,
                'first' => $tickets[0]['hour'],
                'last' => $tickets[$count - 1]['hour'],
            ],
        ];
    }

    private static function grossOf(array $row): float
    {
        return (float)($row['total_gross_amount_after_discount'] ?? $row['total_gross_amount'] ?? 0);
    }

    private static function ticket(array $row, array $labels): array
    {
        $id = (int)$row['id'];
        $key = (string)($row['ticket_key'] ?? '');
        $customer = (int)($row['id_client'] ?? 0) ?: null;
        $device = (int)($row['id_device'] ?? 0);
        $type = $customer === null ? 'counter' : (empty($row['is_client_b2b']) ? 'private' : 'business');
        return [
            'id' => $id,
            'key' => $key !== '' ? $key : (string)$id,
            'hour' => preg_match('/\d{2}:\d{2}/', (string)($row['insert_time'] ?? $row['insert_timestamp'] ?? ''), $match) ? $match[0] : '',
            'register' => $device > 0 ? self::fill($labels['dse_register_number'], $device) : '—',
            'employee' => (int)($row['id_employee'] ?? 0) ?: null,
            'customer' => $customer === null ? $labels['dse_counter']
                : (trim((string)($row['client_name'] ?? '')) ?: self::fill($labels['dse_customer_number'], $customer)),
            'customerId' => $customer,
            'type' => $type,
            'typeLabel' => $labels['dse_' . $type],
            'payment' => empty($row['deferral_payment']) ? self::payment($row['id_payment_type'] ?? null, $labels) : $labels['dse_deferred'],
            'items' => null,
            'discount' => round((float)($row['discount_total_value'] ?? 0), 2),
            'gross' => round(self::grossOf($row), 2),
            'net' => null,
            'vat' => null,
        ];
    }

    private static function payment(mixed $type, array $labels): string
    {
        if (!is_numeric($type)) return '—';
        return isset(self::PAYMENTS[(int)$type]) ? $labels[self::PAYMENTS[(int)$type]] : self::fill($labels['dse_other_payment'], (int)$type);
    }

    /** A sold line. VAT: the rate of the line, else the one of the catalogue. */
    private static function line(array $item, array $products, array $labels): array
    {
        $id = (int)($item['id_product'] ?? $item['product_id'] ?? 0);
        $name = trim((string)($item['product_name'] ?? ''));
        $portion = trim((string)($item['product_portion_label'] ?? ''));
        if ($portion !== '' && ($name === '' || !str_contains($name, $portion))) $name .= ' · ' . $portion;
        $gross = round((float)($item['total_gross_value_after_discount'] ?? 0), 2);
        $rate = is_numeric($item['item_tax_perc'] ?? null) ? self::rate($item['item_tax_perc']) : ($products[$id]['vat'] ?? null);
        return [
            'family' => $products[$id]['family'] ?? $labels['dse_other_family'],
            'category' => $products[$id]['category'] ?? $labels['dse_no_category'],
            'name' => $name,
            'productId' => $id,
            'quantity' => (float)($item['quantity'] ?? 0),
            'unitPrice' => round((float)($item['unit_gross_price'] ?? 0), 2),
            'discount' => round((float)($item['item_discount_value'] ?? 0), 2),
            'gross' => $gross,
            'vat' => $rate,
            'net' => $rate === null ? null : $gross / (1 + $rate / 100),
        ];
    }

    private static function rate(mixed $value): ?float
    {
        return is_numeric($value) && $value >= 0 && $value <= 30 ? (float)$value : null;
    }

    /** Product id => category, family, VAT rate, prices and recipe cost of a whole product. */
    private static function products(array $catalogue, array $soldProducts): array
    {
        $positive = static fn (mixed $value) => is_numeric($value) && $value > 0 ? (float)$value : null;
        $products = [];
        foreach ($catalogue as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id < 1) continue;
            $portion = $positive($row['portion_size'] ?? null);
            $size = (int)($row['is_divisible'] ?? 0) === 1 && $portion !== null && $portion <= 1 ? $portion : 1.0;
            $rate = self::rate($row['tax_value_percent'] ?? $row['tax_val_perc'] ?? null);
            $gross = $positive($row['portion_price_gross'] ?? $row['portion_price'] ?? null);
            $net = $positive($row['portion_price_net'] ?? null) ?? ($gross !== null && $rate !== null ? $gross / (1 + $rate / 100) : null);
            $products[$id] = [
                'category' => trim((string)($row['category_name'] ?? $row['category']['name'] ?? '')) ?: null,
                'family' => trim((string)($row['category']['groups'][0]['name'] ?? '')) ?: null,
                'vat' => $rate,
                'gross' => $gross === null ? null : $gross / $size,
                'net' => $net === null ? null : $net / $size,
                'cost' => $positive($row['recipe_cost_net'] ?? null),
            ];
        }
        // A product withdrawn from sale since then is no longer in the catalogue: the statistics of the day still know it.
        foreach ($soldProducts as $row) {
            $id = (int)($row['product_id'] ?? 0);
            if ($id < 1) continue;
            $products[$id] ??= ['category' => null, 'family' => null, 'vat' => null, 'gross' => null, 'net' => null, 'cost' => null];
            $products[$id]['category'] ??= trim((string)($row['category_name'] ?? '')) ?: null;
            $products[$id]['family'] ??= trim((string)($row['group_name'] ?? '')) ?: null;
        }
        return $products;
    }

    private static function employees(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            $name = trim((string)($row['display_name'] ?? '')) ?: trim(($row['name'] ?? '') . ' ' . ($row['surname'] ?? ''));
            if ($name !== '') $names[(int)($row['id'] ?? 0)] = $name;
        }
        return $names;
    }

    /** The total of the register report (Z), before corrections. */
    private static function registerTotal(?array $summary): ?float
    {
        $financials = $summary['correction_financials'] ?? [];
        $total = $financials['gross']['sales_before_corrections'] ?? $summary['sales_before_corrections'] ?? $financials['sales_before_corrections'] ?? null;
        return is_numeric($total) ? round((float)$total, 2) : null;
    }

    private static function bySeller(array $tickets, callable $share): array
    {
        $sellers = [];
        foreach (self::group($tickets, 'seller') as $name => $group) {
            $gross = self::total($group, 'gross');
            $hours = array_column($group, 'hour');
            $sellers[] = ['name' => (string)$name, 'tickets' => count($group), 'items' => self::total($group, 'items'), 'gross' => $gross,
                'net' => in_array(null, array_column($group, 'net'), true) ? null : self::total($group, 'net'),
                'average' => $gross / count($group), 'share' => $share($gross), 'first' => min($hours), 'last' => max($hours)];
        }
        usort($sellers, static fn ($a, $b) => $b['gross'] <=> $a['gross'] ?: strcmp($a['name'], $b['name']));
        return $sellers;
    }

    private static function byHour(array $tickets, callable $share): array
    {
        $groups = [];
        foreach ($tickets as $ticket) $groups[substr($ticket['hour'], 0, 2) ?: '??'][] = $ticket;
        ksort($groups, SORT_STRING);
        $hours = [];
        foreach ($groups as $hour => $group) {
            $known = is_numeric($hour);
            $gross = self::total($group, 'gross');
            $hours[] = ['known' => $known, 'label' => $known ? sprintf('%02d:00 – %02d:00', $hour, ($hour + 1) % 24) : null,
                'tickets' => count($group), 'gross' => $gross, 'average' => $gross / count($group), 'share' => $share($gross)];
        }
        return $hours;
    }

    private static function byProduct(array $lines, array $products, callable $share): array
    {
        foreach ($lines as &$line) $line['group'] = $line['productId'] > 0 ? 'p' . $line['productId'] : 'n' . $line['name'];
        unset($line);
        $sold = [];
        foreach (self::group($lines, 'group') as $group) {
            $first = $group[0];
            $quantity = self::total($group, 'quantity');
            $gross = self::total($group, 'gross');
            $net = in_array(null, array_column($group, 'net'), true) ? null : self::total($group, 'net');
            $cost = self::cost($quantity, $gross, $first['vat'], $products[$first['productId']] ?? null);
            $known = $cost !== null && $net !== null;
            $sold[] = ['family' => $first['family'], 'category' => $first['category'], 'name' => $first['name'], 'quantity' => $quantity,
                'gross' => $gross, 'net' => $net, 'cost' => $cost, 'margin' => $known ? $net - $cost : null,
                'foodCost' => $known && $net > 0 ? $cost / $net : null, 'share' => $share($gross)];
        }
        usort($sold, static fn ($a, $b) => [$a['family'], $a['category']] <=> [$b['family'], $b['category']]
            ?: $b['gross'] <=> $a['gross'] ?: strcmp($a['name'], $b['name']));
        return $sold;
    }

    /**
     * Material cost of what was sold, from the recipe. Null when the recipe has no cost or a doubtful one (below 5% of
     * the net price, or not below it). Sold far from the catalogue price (portions), the cost follows the net price.
     */
    private static function cost(float $quantity, float $gross, ?float $rate, ?array $product): ?float
    {
        if ($quantity <= 0 || !isset($product['net'], $product['cost'])) return null;
        if ($product['cost'] >= $product['net'] || $product['cost'] < 0.05 * $product['net']) return null;
        if ($rate !== null) $net = $gross / (1 + $rate / 100);
        elseif ($product['gross'] !== null) $net = $gross * $product['net'] / $product['gross'];
        else return null;
        return $product['gross'] !== null && abs($gross / $quantity / $product['gross'] - 1) <= 0.15
            ? $quantity * $product['cost'] : $net * $product['cost'] / $product['net'];
    }

    /** Businesses, then recognised private customers, then the counter. */
    private static function byCustomer(array $tickets, array $labels): array
    {
        $customers = [];
        foreach (self::group($tickets, 'customerId') as $group) {
            $first = $group[0];
            $gross = self::total($group, 'gross');
            $customers[] = ['name' => $first['customerId'] === null ? $labels['dse_counter_unknown'] : $first['customer'], 'id' => $first['customerId'],
                'type' => $first['type'], 'typeLabel' => $first['typeLabel'], 'tickets' => count($group), 'gross' => $gross,
                'average' => $gross / count($group), 'last' => max(array_column($group, 'hour'))];
        }
        $order = ['business' => 0, 'private' => 1, 'counter' => 2];
        usort($customers, static fn ($a, $b) => $order[$a['type']] <=> $order[$b['type']] ?: $b['gross'] <=> $a['gross'] ?: strcmp($a['name'], $b['name']));
        return $customers;
    }

    private static function byPayment(array $tickets, callable $share): array
    {
        $payments = [];
        foreach (self::group($tickets, 'payment') as $name => $group) {
            $gross = self::total($group, 'gross');
            $payments[] = ['name' => (string)$name, 'tickets' => count($group), 'amount' => $gross, 'share' => $share($gross)];
        }
        usort($payments, static fn ($a, $b) => $b['amount'] <=> $a['amount']);
        return $payments;
    }

    /** Settled corrections made that day; a cancelled one refunds nothing. */
    private static function corrections(string $day, array $rows, array $labels): array
    {
        $corrections = [];
        foreach ($rows as $row) {
            $created = (string)($row['created_at'] ?? '');
            if ((int)($row['id'] ?? 0) < 1 || strtoupper((string)($row['status'] ?? '')) !== 'SETTLED' || substr($created, 0, 10) !== $day) continue;
            $corrections[] = ['hour' => substr($created, 11, 5), 'ticket' => (string)($row['original_ticket_key'] ?? ''),
                'reason' => mb_substr(trim(strip_tags((string)($row['reason'] ?? $row['correction_reason'] ?? ''))), 0, 120),
                'refund' => self::payment($row['id_refund_payment_type'] ?? null, $labels), 'amount' => round(abs((float)($row['gross_delta'] ?? 0)), 2)];
        }
        usort($corrections, static fn ($a, $b) => strcmp($a['hour'], $b['hour']));
        return $corrections;
    }

    private static function group(array $rows, string $key): array
    {
        $groups = [];
        foreach ($rows as $row) $groups[$row[$key] ?? ''][] = $row;
        return $groups;
    }

    private static function total(array $rows, string $key): float
    {
        return (float)array_sum(array_column($rows, $key));
    }

    private static function fill(string $label, int $number): string
    {
        return str_replace('{n}', (string)$number, $label);
    }
}
