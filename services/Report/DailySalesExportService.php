<?php

namespace App\User\Services\Report;

use App\User\Repositories\Report\DailySalesExportRepository;

/**
 * All sales of a past day or period: tickets, sold lines and their totals by seller, hour, product, customer and payment.
 * From today on a period has no sales yet, only the orders planned.
 * Same figures and rules as the daily sales export of the franchisee dashboard. A customer is a name and a number,
 * never an e-mail address or a phone number.
 */
class DailySalesExportService
{
    public const MAX_AGE_DAYS = 400;
    /** Past days of a period: each of them is read ticket by ticket. */
    public const MAX_DAYS = 31;
    /** How far ahead the orders go. */
    public const MAX_AHEAD_DAYS = 60;
    private const PORTIONS = ['ONE_HALF' => '1/2', 'ONE_THIRD' => '1/3', 'TWO_THIRDS' => '2/3', 'ONE_QUARTER' => '1/4', 'THREE_QUARTERS' => '3/4'];
    private const PAYMENTS = [0 => 'dse_unpaid', 1 => 'dse_cash', 2 => 'dse_card', 7 => 'dse_payonic', 15 => 'dse_webshop'];

    public function __construct(private DailySalesExportRepository $repository, private SalesExportStore $store) {}

    public static function shiftDay(string $day, int $days): string
    {
        return (new \DateTimeImmutable($day . ' 12:00:00'))->modify(sprintf('%+d day', $days))->format('Y-m-d');
    }

    /** A day at most MAX_AGE_DAYS old and at most MAX_AHEAD_DAYS ahead; null otherwise. */
    public static function validDay(string $day, string $today): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        return $date && $date->format('Y-m-d') === $day && $day <= self::shiftDay($today, self::MAX_AHEAD_DAYS) && $day >= self::shiftDay($today, -self::MAX_AGE_DAYS) ? $day : null;
    }

    /** The days from $from to $to, at most MAX_DAYS of them past; null when the period is not valid. */
    public static function period(string $from, string $to, string $today): ?array
    {
        if (self::validDay($from, $today) === null || self::validDay($to, $today) === null || $from > $to) return null;
        $days = [];
        for ($day = $from; $day <= $to; $day = self::shiftDay($day, 1)) {
            $days[] = $day;
        }
        return count(self::pastDays($days, $today)) > self::MAX_DAYS ? null : $days;
    }

    /** The days of a period with sales to read: today is not over yet. */
    public static function pastDays(array $period, string $today): array
    {
        return array_values(array_filter($period, static fn ($day) => $day < $today));
    }

    /** How far back the comparison is: whole weeks, so that the weekdays are the same and no day is in both periods. */
    public static function daysBack(int $days): int
    {
        return 7 * (int)ceil($days / 7);
    }

    /**
     * Reads a day of the period and keeps it for file().
     *
     * @throws \RuntimeException when the tickets, or the lines of all of them, cannot be read
     */
    public function readDay(int $shop, string $key, array $period, string $day, ?string $today = null): void
    {
        if ($shop < 1) throw new \RuntimeException('Unknown shop', 403);
        $data = $this->repository->day($shop, $day, self::shiftDay($day, -self::daysBack(count(self::pastDays($period, $today ?? date('Y-m-d'))))));
        $data['details'] = $this->repository->ticketDetails($shop, array_column($data['tickets'], 'id'));
        if ($data['tickets'] && !$data['details']) throw new \RuntimeException('Ticket lines unavailable', 502);
        $this->store->put(self::storeKey($shop, $key, $period), $day, self::useful($data));
    }

    /**
     * The sales of a period whose past days were all read; null when there is nothing to export.
     * With $withOrders, also the orders planned in the period (null when unreadable), alone when nothing was sold.
     *
     * @throws \RuntimeException when a past day is missing (code 409), or when the orders are unreadable and nothing was sold
     */
    public function sales(int $shop, string $key, array $period, array $labels, bool $withOrders = false, ?string $today = null): ?array
    {
        if ($shop < 1) throw new \RuntimeException('Unknown shop', 403);
        $today ??= date('Y-m-d');
        $days = [];
        $sold = false;
        foreach (self::pastDays($period, $today) as $day) {
            $days[$day] = $this->store->get(self::storeKey($shop, $key, $period), $day) ?? throw new \RuntimeException('Day not read', 409);
            $sold = $sold || $days[$day]['tickets'];
        }
        if (!$sold) {
            if (!$withOrders) return null;
            $orders = $this->orders($shop, $period, [], null, $labels, $today) ?? throw new \RuntimeException('Orders unavailable', 502);
            return $orders ? ['period' => $period, 'orders' => $orders] : null;
        }
        $data = $this->repository->shop($shop);
        $sales = self::compute($days, $data, $labels);
        if (!$withOrders) return $sales;
        return $sales + ['period' => $period, 'orders' => $this->orders($shop, $period, $sales['tickets'], self::products($data['catalogue'] ?? [], self::soldProducts($days)), $labels, $today)];
    }

    /**
     * An order has the number of its ticket only as an id: a ticket of another day is read on its own.
     *
     * @param array|null $products products() of the shop; null to read its catalogue here
     */
    private function orders(int $shop, array $period, array $tickets, ?array $products, array $labels, string $today): ?array
    {
        $rows = $this->repository->orders($shop, $period[0], end($period));
        if ($rows === null) return null;
        $rows = array_filter($rows, static fn ($row) => ($row['non_collection_id_reason'] ?? null) === null
            && in_array(substr((string)($row['pick_up_datetime'] ?? ''), 0, 10), $period, true));
        $tickets = array_column($tickets, null, 'id');
        $elsewhere = array_diff(array_unique(array_filter(array_map(static fn ($row) => (int)($row['id_transaction'] ?? 0), $rows))), array_keys($tickets));
        foreach ($this->repository->ticketDetails($shop, $elsewhere) as $id => $row) {
            $day = substr((string)($row['insert_timestamp'] ?? $row['insert_time'] ?? ''), 0, 10);
            $tickets[$id] = self::ticket(preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) ? $day : '', ['id' => $id] + $row, $labels);
        }
        if ($rows) $products ??= self::products($this->repository->catalogue($shop) ?? [], []);
        $orders = array_map(static fn ($row) => self::order($row, $tickets, $products, $labels, $today), $rows);
        usort($orders, static fn ($a, $b) => [$a['planned'], $a['id']] <=> [$b['planned'], $b['id']]);
        return $orders;
    }

    private static function storeKey(int $shop, string $key, array $period): string
    {
        return implode('|', [$key, $shop, $period[0], end($period)]);
    }

    /** Only the fields of the export are kept between two requests: no e-mail address, no phone number. */
    private static function useful(array $data): array
    {
        $only = static fn (?array $rows, string $fields) => $rows === null ? null
            : array_map(static fn ($row) => array_intersect_key($row, array_flip(explode(' ', $fields))), $rows);
        $amounts = 'total_gross_amount_after_discount total_gross_amount';
        return [
            'tickets' => $only($data['tickets'], "id ticket_key insert_time insert_timestamp $amounts discount_total_value id_payment_type deferral_payment id_client client_name is_client_b2b id_employee id_device"),
            'ticketsBefore' => $only($data['ticketsBefore'], $amounts),
            'details' => array_map(static fn ($ticket) => ['products' => $only(array_filter((array)($ticket['products'] ?? []), 'is_array'),
                'id_product product_id product_name product_portion_label quantity unit_gross_price item_discount_value total_gross_value_after_discount item_tax_perc')], $data['details']),
            'summary' => ['sales_before_corrections' => self::registerTotal($data['summary'])],
            'corrections' => $only($data['corrections'], 'id created_at original_ticket_key reason correction_reason id_refund_payment_type status gross_delta'),
            'soldProducts' => $only($data['soldProducts'], 'product_id category_name group_name'),
        ];
    }

    /**
     * The sales of the days (day => raw rows of the API). A null amount is unknown, never zero.
     *
     * @param array $shop employees and catalogue of the shop, null when unreadable
     */
    public static function compute(array $days, array $shop, array $labels): array
    {
        $employees = self::employees($shop['employees'] ?? []);
        $products = self::products($shop['catalogue'] ?? [], self::soldProducts($days));
        $tickets = $corrections = $checks = $unreadCorrections = [];
        $grossBefore = 0.0;
        $ticketsBefore = 0;
        foreach ($days as $day => $data) {
            $ofDay = array_map(static fn ($row) => self::ticket($day, $row, $labels), $data['tickets']);
            array_push($tickets, ...$ofDay);
            $register = self::registerTotal($data['summary'] ?? null);
            $checks[$day] = ['register' => $register, 'difference' => $register === null ? null : round(self::total($ofDay, 'gross') - $register, 2)];
            if ($data['corrections'] === null) $unreadCorrections[] = $day;
            else array_push($corrections, ...self::corrections($day, $data['corrections'], $labels));
            // One unreadable day before: no comparison at all.
            if ($data['ticketsBefore'] === null) $grossBefore = null;
            if ($grossBefore === null) continue;
            $ticketsBefore += count($data['ticketsBefore']);
            foreach ($data['ticketsBefore'] as $row) $grossBefore += self::grossOf($row);
        }
        if ($unreadCorrections) $corrections = null;
        if ($ticketsBefore === 0) $grossBefore = null;
        usort($tickets, static fn ($a, $b) => [$a['moment'], $a['id']] <=> [$b['moment'], $b['id']]);
        $details = array_replace(...array_map(static fn ($data) => $data['details'] ?? [], array_values($days)));

        $lines = [];
        $vat = [];
        $withoutLines = 0;
        foreach ($tickets as &$ticket) {
            $employee = $ticket['employee'];
            $ticket['seller'] = $employee === null ? '—' : ($employees[$employee] ?? self::fill($labels['dse_seller_number'], $employee));
            $items = array_filter((array)($details[$ticket['id']]['products'] ?? []), 'is_array');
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
                $lines[] = ['day' => $ticket['day'], 'ticket' => $ticket['key'], 'hour' => $ticket['hour'], 'seller' => $ticket['seller'],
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
        $registers = array_column($checks, 'register');
        $register = in_array(null, $registers, true) ? null : round(array_sum($registers), 2);
        $wrong = array_filter($checks, static fn ($check) => $check['difference'] !== null && abs($check['difference']) >= 0.01);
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
                'days' => array_keys($days),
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
                'difference' => $register === null ? null : round($gross - $register, 2),
                'reconciled' => $register !== null && !$wrong,
                'differences' => array_map(static fn ($check) => $check['difference'], $wrong),
                'unreadRegisters' => array_keys(array_filter($checks, static fn ($check) => $check['register'] === null)),
                'unreadCorrections' => $unreadCorrections,
                'grossBefore' => $grossBefore === null ? null : round($grossBefore, 2),
                'ticketsBefore' => $grossBefore === null ? null : $ticketsBefore,
                'change' => $grossBefore > 0 ? round($gross / $grossBefore - 1, 4) : null,
                'busiestHour' => $busiest['label'] ?? null,
                'first' => $tickets[0]['moment'],
                'last' => $tickets[$count - 1]['moment'],
            ],
        ];
    }

    private static function soldProducts(array $days): array
    {
        return array_merge(...array_map(static fn ($data) => $data['soldProducts'] ?? [], array_values($days)));
    }

    private static function grossOf(array $row): float
    {
        return (float)($row['total_gross_amount_after_discount'] ?? $row['total_gross_amount'] ?? 0);
    }

    private static function ticket(string $day, array $row, array $labels): array
    {
        $id = (int)$row['id'];
        $key = (string)($row['ticket_key'] ?? '');
        $customer = (int)($row['id_client'] ?? 0) ?: null;
        $device = (int)($row['id_device'] ?? 0);
        $type = $customer === null ? 'counter' : (empty($row['is_client_b2b']) ? 'private' : 'business');
        $hour = preg_match('/\d{2}:\d{2}/', (string)($row['insert_time'] ?? $row['insert_timestamp'] ?? ''), $match) ? $match[0] : '';
        return [
            'id' => $id,
            'day' => $day,
            'moment' => "$day $hour",
            'key' => $key !== '' ? $key : (string)$id,
            'hour' => $hour,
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

    /** An order planned in the period. The ticket gives its number, its day and the payment. */
    private static function order(array $row, array $tickets, array $products, array $labels, string $today): array
    {
        $ticketId = (int)($row['id_transaction'] ?? 0);
        $ticket = $tickets[$ticketId] ?? null;
        $client = is_array($row['client'] ?? null) ? $row['client'] : [];
        $company = trim((string)($client['company_name'] ?? ''));
        $customer = (int)($row['id_client'] ?? $client['id'] ?? 0) ?: null;
        $name = $company !== '' ? $company : trim(($client['name'] ?? '') . ' ' . ($client['surname'] ?? ''));
        $webshop = !empty($row['is_webshop']);
        $paidOnline = $webshop && strtolower((string)($row['payment_status'] ?? '')) === 'paid';
        if ($ticket !== null) $payment = $ticket['payment'];
        elseif ($paidOnline) $payment = $labels['dse_webshop'];
        else $payment = $ticketId > 0 ? self::payment(($row['id_payment_type'] ?? null) ?: null, $labels) : null;
        return [
            'id' => (int)$row['id'],
            'planned' => substr(str_replace('T', ' ', (string)$row['pick_up_datetime']), 0, 16),
            'customer' => $name !== '' ? $name : ($customer === null ? $labels['dse_counter'] : self::fill($labels['dse_customer_number'], $customer)),
            'customerId' => $customer,
            'typeLabel' => $labels[$company !== '' || !empty($client['is_b2b']) ? 'dse_business' : 'dse_private'],
            'channel' => $labels[$webshop ? 'dse_webshop' : 'dse_counter'],
            'state' => $labels['dse_order_' . self::orderState($row, ($ticketId > 0 || $paidOnline) && substr((string)$row['pick_up_datetime'], 0, 10) < $today)],
            'paid' => self::paidLabel($row, $ticket, $paidOnline, $labels),
            'payment' => $payment,
            'hasTicket' => $ticketId > 0,
            'ticket' => $ticketId > 0 ? ($ticket['key'] ?? '—') : null,
            'ticketDay' => ($ticket['day'] ?? '') ?: null,
            'gross' => round((float)($row['total_value'] ?? 0), 2),
            'products' => array_values(array_map(static fn ($item) => self::orderedProduct($item, $products, $labels), array_filter((array)($row['products'] ?? []), 'is_array'))),
        ];
    }

    /** Yes, no, or deferred: whether the invoice of a deferred ticket was paid since is not known here. */
    private static function paidLabel(array $row, ?array $ticket, bool $paidOnline, array $labels): string
    {
        if ($ticket !== null && $ticket['payment'] === $labels['dse_deferred']) return $labels['dse_deferred'];
        if ($paidOnline) return $labels['dse_yes'];
        if ((int)($row['id_transaction'] ?? 0) < 1) return $labels['dse_no'];
        $type = $row['id_payment_type'] ?? null;
        if ((int)$type > 0) return $labels['dse_yes'];
        if ($ticket === null || $ticket['payment'] === '—') return '—';
        return $labels[$ticket['payment'] === $labels['dse_unpaid'] ? 'dse_no' : 'dse_yes'];
    }

    private static function orderedProduct(array $item, array $products, array $labels): array
    {
        $portion = self::PORTIONS[strtoupper((string)($item['product_portion_type'] ?? ''))] ?? '';
        $grams = (float)($item['weight_grams'] ?? 0);
        return [
            'category' => $products[(int)($item['id_product'] ?? $item['product_id'] ?? 0)]['category'] ?? $labels['dse_no_category'],
            'name' => implode(' · ', array_filter([trim((string)($item['name'] ?? $item['product_name'] ?? '')), $portion, $grams > 0 ? (string)round($grams) . ' g' : ''])),
            'quantity' => (float)($item['quantity'] ?? 0),
            'unitPrice' => round((float)($item['unit_gross_price'] ?? 0), 2),
            'discount' => round((float)($item['item_discount_value'] ?? 0), 2),
            'gross' => round((float)($item['total_gross_value_after_discount'] ?? 0), 2),
        ];
    }

    /** Same rule as the orders of the franchisee dashboard: once paid, an order of a past day was handed over. */
    private static function orderState(array $row, bool $paidAndPast): string
    {
        $status = strtolower((string)($row['order_status'] ?? ''));
        $id = (int)($row['id_order_status'] ?? 0);
        if (($row['issuing_timestamp'] ?? null) !== null || $status === 'picked_up' || $id === 3) return 'handed_over';
        if ($status === 'unpicked' || $id === 4) return 'not_collected';
        if ($paidAndPast) return 'handed_over';
        if ($status === 'completed' || $id === 2 || ($row['completion_timestamp'] ?? null) !== null) return 'ready';
        if ($status === 'in_production' || $id === 5) return 'in_production';
        if ($status === 'new' || $id === 1 || ($status === '' && $id === 0)) {
            return !empty($row['is_webshop']) && strtolower((string)($row['payment_status'] ?? '')) === 'pending' ? 'payment_pending' : 'new';
        }
        return 'unknown';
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
            $moments = array_column($group, 'moment');
            $sellers[] = ['name' => (string)$name, 'tickets' => count($group), 'items' => self::total($group, 'items'), 'gross' => $gross,
                'net' => in_array(null, array_column($group, 'net'), true) ? null : self::total($group, 'net'),
                'average' => $gross / count($group), 'share' => $share($gross), 'first' => min($moments), 'last' => max($moments)];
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
                'average' => $gross / count($group), 'last' => max(array_column($group, 'moment'))];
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
            $corrections[] = ['day' => $day, 'hour' => substr($created, 11, 5), 'ticket' => (string)($row['original_ticket_key'] ?? ''),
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
