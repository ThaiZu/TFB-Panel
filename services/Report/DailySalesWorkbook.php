<?php

namespace App\User\Services\Report;

/** The files of the sales export of a day or a period: the Excel workbook with eleven sheets (the orders and their products alone when nothing was sold) and the CSV of the sold lines. */
class DailySalesWorkbook
{
    public const SHEETS = ['summary', 'tickets', 'lines', 'sellers', 'hours', 'products', 'customers', 'cash', 'orders', 'ordered', 'ordered_total'];
    private const ORDER_SHEETS = ['orders', 'ordered', 'ordered_total'];
    private const DECIMALS = ['en' => ['.', ','], 'nl' => [',', '.'], 'it' => [',', '.']];

    public function __construct(private array $labels, private string $currency, private string $language) {}

    public function xlsx(array $sales, string $shop): string
    {
        return XlsxWriter::write($this->sheets($sales, $shop), $this->currency);
    }

    public function filename(string $shop, array $period, string $extension): string
    {
        $name = preg_replace('/^\s*L[\'’]\s*Atelier\s+By\s*/iu', '', $shop);
        $name = trim((string)preg_replace('/[^A-Za-z0-9]+/', '-', (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$name)), '-');
        return $this->text($extension === 'csv' ? 'file_lines' : 'file_sales') . '-' . ($name !== '' ? substr($name, 0, 40) : 'shop') . '-' . implode('_', array_unique([$period[0], end($period)])) . ".$extension";
    }

    public function sheets(array $sales, string $shop): array
    {
        // Nothing sold in the period, or not yet: the orders alone.
        $orderSheets = ['orders' => $this->orderSheet($sales['orders'] ?? null), 'ordered' => $this->orderedSheet($sales['orders'] ?? null), 'ordered_total' => $this->orderedTotalSheet($sales['orders'] ?? null)];
        if (!isset($sales['summary'])) return array_map(fn ($key) => $this->named($key, $sales['period'], $shop) + $orderSheets[$key], self::ORDER_SHEETS);
        $summary = $sales['summary'];
        $tickets = $sales['tickets'];
        $lines = $sales['lines'];
        $products = $sales['products'];
        $count = $summary['tickets'];
        $items = $summary['items'];
        $total = $this->text('total');
        $moment = count($summary['days']) > 1 ? self::moment(...) : static fn (string $value) => substr($value, 11);
        $round = self::round(...);
        $sum = static fn (array $rows, string $key) => $round((float)array_sum(array_column($rows, $key)));
        $costed = array_filter($products, static fn ($product) => $product['margin'] !== null);
        $cost = (float)array_sum(array_column($costed, 'cost'));
        $costedNet = (float)array_sum(array_column($costed, 'net'));

        $wide = count($summary['days']) > 1 ? 17 : 14;

        $sheets = [
            'summary' => ['rows' => $this->summaryRows($summary, $sales['corrections']), 'widths' => [30, 34, 70], 'filter' => false],
            'tickets' => [
                'rows' => array_map(static fn ($t) => [$t['key'], $t['hour'], $t['register'], $t['seller'], $t['customer'], $t['customerId'], $t['typeLabel'], $t['payment'],
                    $t['items'], $t['discount'], $t['gross'], $round($t['net']), $round($t['vat'])], $tickets),
                'formats' => [8 => 'text', 'money', 'money', 'money', 'money'],
                'widths' => [12, 7, 12, 16, 24, 9, 11, 14, 8, 10, 11, 11, 10],
                'total' => [$total, null, null, null, null, null, null, null, $items, $summary['discounts'], $summary['gross'], $summary['net'],
                    $summary['net'] === null ? null : $round($summary['gross'] - $summary['net'])],
            ],
            'lines' => [
                'rows' => array_map(static fn ($l) => [$l['ticket'], $l['hour'], $l['seller'], $l['customer'], $l['family'], $l['category'], $l['name'], $l['quantity'],
                    $l['unitPrice'], $l['discount'], $l['gross'], $l['vat'] === null ? null : $l['vat'] / 100, $round($l['net'])], $lines),
                'formats' => [8 => 'money', 'money', 'money', 'rate', 'money'],
                'widths' => [12, 7, 16, 24, 13, 22, 30, 9, 9, 9, 11, 7, 11],
                'total' => [$total, null, null, null, null, null, null, (float)array_sum(array_column($lines, 'quantity')), null, $sum($lines, 'discount'), $sum($lines, 'gross'), null, $sum($lines, 'net')],
            ],
            'sellers' => [
                'rows' => array_map(static fn ($s) => [$s['name'], $s['tickets'], $s['items'], $round($s['gross']), $round($s['net']), $round($s['average']), $s['share'], $moment($s['first']), $moment($s['last'])], $sales['sellers']),
                'formats' => ['text', 'integer', 'text', 'money', 'money', 'money', 'percent'],
                'widths' => [20, 9, 9, 12, 12, 13, 11, $wide, $wide],
                'total' => [$total, $count, $items, $summary['gross'], $summary['net'], $summary['average'], 1, $moment($summary['first']), $moment($summary['last'])],
            ],
            'hours' => [
                'rows' => array_map(fn ($h) => [$h['label'] ?? $this->text('unknown_hour'), $h['tickets'], $round($h['gross']), $round($h['average']), $h['share']], $sales['hours']),
                'formats' => ['text', 'integer', 'money', 'money', 'percent'],
                'widths' => [16, 9, 12, 13, 11],
                'total' => [$total, $count, $summary['gross'], $summary['average'], 1],
            ],
            'products' => [
                'rows' => array_map(static fn ($p) => [$p['family'], $p['category'], $p['name'], $p['quantity'], $round($p['gross']), $round($p['net']), $round($p['cost']), $round($p['margin']), $p['foodCost'], $p['share']], $products),
                'formats' => [4 => 'money', 'money', 'money', 'money', 'percent', 'percent'],
                'widths' => [13, 24, 30, 9, 11, 11, 12, 12, 10, 10],
                'total' => [$total, null, null, (float)array_sum(array_column($products, 'quantity')), $sum($products, 'gross'), $sum($products, 'net'), $round($cost), $round($costedNet - $cost),
                    $costedNet > 0 ? $cost / $costedNet : null, $products ? 1 : null],
            ],
            'customers' => [
                'rows' => array_map(static fn ($c) => [$c['name'], $c['id'], $c['typeLabel'], $c['tickets'], $round($c['gross']), $round($c['average']), $moment($c['last'])], $sales['customers']),
                'formats' => [3 => 'integer', 'money', 'money'],
                'widths' => [30, 10, 12, 9, 12, 13, max(15, $wide)],
                'total' => [$total, null, null, $count, $summary['gross'], $summary['average'], null],
            ],
            'cash' => [
                'rows' => array_map(static fn ($p) => [$p['name'], $p['tickets'], $round($p['amount']), $p['share']], $sales['payments']),
                'formats' => ['text', 'integer', 'money', 'percent'],
                'widths' => [24, 12, 30, 14, 14],
                'total' => [$this->text('total_payments'), $count, $summary['gross'], 1],
                'after' => $this->correctionRows($sales['corrections'], $summary),
            ],
        ];
        $sheets += $orderSheets;
        $days = $summary['days'];
        $range = count($days) > 1;
        // Over several days, each ticket, line and correction starts with its date.
        if ($range) {
            $sheets['cash']['widths'] = [24, 12, 14, 30, 16, 12];
            foreach (['tickets', 'lines'] as $key) {
                foreach ($sheets[$key]['rows'] as $i => &$row) array_unshift($row, self::date($sales[$key][$i]['day']));
                unset($row);
                $sheets[$key]['formats'] = array_combine(array_map(static fn ($i) => $i + 1, array_keys($sheets[$key]['formats'])), $sheets[$key]['formats']);
                array_unshift($sheets[$key]['widths'], 12);
                array_splice($sheets[$key]['total'], 1, 0, [null]);
            }
        }
        $named = [];
        foreach (self::SHEETS as $key) {
            // The orders go on after the last day with sales.
            $named[] = $this->named($key, in_array($key, self::ORDER_SHEETS, true) ? $sales['period'] ?? $days : $days, $shop) + $sheets[$key];
        }
        return $named;
    }

    private function named(string $key, array $days, string $shop): array
    {
        $range = count($days) > 1;
        $name = $this->text("sheet_$key");
        $title = $this->dayLabel($days[0], true) . ($range ? ' – ' . $this->dayLabel(end($days), true) : '');
        return ['name' => $name, 'title' => ($shop !== '' ? "$shop · " : '') . "$title · $name", 'note' => $this->text($range && in_array($key, ['summary', 'cash'], true) ? "note_{$key}_range" : "note_$key"),
            'headers' => [...($range && in_array($key, ['tickets', 'lines'], true) ? [$this->text('date_column')] : []), ...explode('|', $this->text("headers_$key"))]];
    }

    /** The orders planned in the period (null when unreadable), apart from the sales: those with a ticket are already in them. */
    private function orderSheet(?array $orders): array
    {
        $sheet = ['formats' => [11 => 'money'], 'widths' => [13, 17, 24, 10, 12, 11, 15, 9, 12, 12, 15, 14, 60]];
        if (!$orders) return $sheet + ['rows' => [], 'filter' => false, 'after' => [['type' => 'row', 'values' => [$this->text($orders === null ? 'orders_unreadable' : 'no_orders')]]]];
        $sum = static fn (array $rows) => round((float)array_sum(array_column($rows, 'gross')), 2);
        $with = array_filter($orders, static fn ($o) => $o['hasTicket']);
        $without = array_filter($orders, static fn ($o) => !$o['hasTicket']);
        $blank = array_fill(0, 10, null);
        $line = fn (string $key, array $rows) => ['type' => 'row', 'values' => [$this->text($key, ['{n}' => (string)count($rows)]), ...$blank, ['value' => $sum($rows), 'format' => 'money'], null]];
        return $sheet + [
            'rows' => array_map(static fn ($o) => [$o['id'], self::moment($o['planned']), $o['customer'], $o['customerId'], $o['typeLabel'], $o['channel'], $o['state'], $o['paid'], $o['payment'],
                $o['ticket'], $o['ticketDay'] === null ? null : self::date($o['ticketDay']), $o['gross'],
                implode(', ', array_map(static fn ($p) => str_replace('.', ',', (string)round($p['quantity'], 3)) . ' × ' . $p['name'], $o['products'])) ?: '—'], $orders),
            'total' => [$this->text('total'), ...$blank, $sum($orders), null],
            'after' => [$line('orders_with_ticket', $with), $line('orders_without_ticket', $without)],
        ];
    }

    /** One row per product of the orders, to filter and to add up. */
    private function orderedSheet(?array $orders): array
    {
        $sheet = ['formats' => [7 => 'money', 'money', 'money'], 'widths' => [13, 17, 24, 15, 9, 44, 9, 10, 10, 12]];
        $rows = [];
        foreach ($orders ?? [] as $o) {
            foreach ($o['products'] as $p) $rows[] = [$o['id'], self::moment($o['planned']), $o['customer'], $o['state'], $o['paid'], $p['name'], $p['quantity'], $p['unitPrice'], $p['discount'], $p['gross']];
        }
        if (!$rows) return $sheet + ['rows' => [], 'filter' => false, 'after' => [['type' => 'row', 'values' => [$this->text($orders === null ? 'orders_unreadable' : 'no_orders')]]]];
        $sum = static fn (int $column) => round((float)array_sum(array_column($rows, $column)), 2);
        return $sheet + ['rows' => $rows, 'total' => [$this->text('total'), null, null, null, null, null, $sum(6), null, $sum(8), $sum(9)]];
    }

    /** The quantity of each product over all the orders, by category. */
    private function orderedTotalSheet(?array $orders): array
    {
        $sheet = ['widths' => [28, 48, 12]];
        $rows = [];
        foreach ($orders ?? [] as $o) {
            foreach ($o['products'] as $p) {
                $key = $p['category'] . "\n" . $p['name'];
                $rows[$key] ??= [$p['category'], $p['name'], 0.0];
                $rows[$key][2] = round($rows[$key][2] + $p['quantity'], 3);
            }
        }
        if (!$rows) return $sheet + ['rows' => [], 'filter' => false, 'after' => [['type' => 'row', 'values' => [$this->text($orders === null ? 'orders_unreadable' : 'no_orders')]]]];
        usort($rows, static fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        return $sheet + ['rows' => $rows, 'total' => [$this->text('total'), null, round((float)array_sum(array_column($rows, 2)), 3)]];
    }

    /** Semicolons, decimal commas and a BOM: it opens as is in Excel. */
    public function csv(array $sales): string
    {
        $range = count($sales['summary']['days']) > 1;
        $rows = [($range ? $this->text('date_column') . ';' : '') . str_replace('|', ';', $this->text('headers_csv'))];
        foreach ($sales['lines'] as $l) {
            $rows[] = ($range ? $l['day'] . ';' : '') . implode(';', array_map(self::csvValue(...), [$l['ticket'], $l['hour'], $l['seller'], $l['customer'], $l['customerId'], $l['family'], $l['category'], $l['name'],
                $l['quantity'], $l['unitPrice'], $l['discount'], $l['gross'], $l['vat'], self::round($l['net'])]));
        }
        return "\u{FEFF}" . implode("\r\n", $rows) . "\r\n";
    }

    private function summaryRows(array $s, ?array $corrections): array
    {
        $money = static fn (?float $value) => ['value' => $value, 'format' => 'money'];
        $integer = static fn (int|float $value) => ['value' => $value, 'format' => 'integer'];
        $days = $s['days'];
        $range = count($days) > 1;
        $back = DailySalesExportService::daysBack(count($days));
        $before = ['{day}' => $this->dayLabel(DailySalesExportService::shiftDay($days[0], -$back), false), '{to}' => $this->dayLabel(DailySalesExportService::shiftDay(end($days), -$back), false)];
        $versus = $range ? '_range' : '';
        $rows = [
            [$this->text('gross_sales'), $money($s['gross']), $s['change'] === null ? '' : $this->text("versus_amount$versus", ['{change}' => $this->percent($s['change']), '{amount}' => $this->money($s['grossBefore'])] + $before)],
            [$this->text('net_sales'), $money($s['net'] ?? $s['netKnown']), $s['net'] === null ? $this->text('net_partial') : ''],
        ];
        foreach ($s['vat'] as $rate) {
            $rows[] = [$this->text('vat_rate', ['{rate}' => str_replace('.', $this->separators()[0], (string)$rate['rate'])]), $money($rate['vat']), $this->text('vat_base', ['{amount}' => $this->money($rate['net'])])];
        }
        $rows[] = [$this->text('sheet_tickets'), $integer($s['tickets']), $s['ticketsBefore'] === null ? '' : $this->text("versus$versus", ['{change}' => sprintf('%+d', $s['tickets'] - $s['ticketsBefore'])] + $before)];
        $rows[] = [$this->text('average_ticket'), $money($s['average']), ''];
        $rows[] = [$this->text('items_sold'), $integer($s['items']), ''];
        $rows[] = [$this->text('discounts'), $money($s['discounts']), ''];
        $rows[] = $corrections === null ? [$this->text('corrections'), '—', $this->unreadCorrections($s)]
            : [$this->text('corrections'), $money($s['corrections']), $this->text(count($corrections) > 1 ? 'corrections_many' : 'corrections_one', ['{n}' => (string)count($corrections)])];
        $rows[] = [$this->text('busiest_hour'), $s['busiestHour'] ?? '—', ''];
        $state = $s['register'] === null ? 'unreadable' : ($s['reconciled'] ? 'reconciled' : 'difference');
        $amounts = ['{difference}' => $this->money($s['difference']), '{tickets}' => $this->money($s['gross']), '{register}' => $this->money($s['register'])];
        $rows[] = [$this->text('check'), $this->text("check_$state", $amounts), $range ? $this->checkedDays($s) : $this->text("check_{$state}_detail", $amounts)];
        if ($s['withoutLines'] > 0) $rows[] = [$this->text('without_lines'), $integer($s['withoutLines']), $this->text('without_lines_detail')];
        return $rows;
    }

    /** The days whose register report differs or cannot be read. */
    private function checkedDays(array $s): string
    {
        $parts = [];
        if ($s['differences']) {
            $days = array_map(fn ($day, $difference) => $this->dayLabel($day, false) . ' (' . $this->money($difference) . ')', array_keys($s['differences']), $s['differences']);
            $parts[] = $this->text('check_difference_days', ['{days}' => implode(', ', $days)]);
        }
        if ($s['unreadRegisters']) $parts[] = $this->text('check_unreadable_days', ['{days}' => $this->dayList($s['unreadRegisters'])]);
        return $parts ? implode(' ', $parts) : $this->text('check_reconciled_days');
    }

    private function unreadCorrections(array $s): string
    {
        return count($s['days']) > 1 ? $this->text('corrections_unreadable_days', ['{days}' => $this->dayList($s['unreadCorrections'])]) : $this->text('corrections_unreadable');
    }

    private function dayList(array $days): string
    {
        return implode(', ', array_map(fn ($day) => $this->dayLabel($day, false), $days));
    }

    private function correctionRows(?array $corrections, array $s): array
    {
        $rows = [['type' => 'empty'], ['type' => 'section', 'values' => [$this->text('corrections')]]];
        if ($corrections === null) {
            $rows[] = ['type' => 'row', 'values' => [$this->unreadCorrections($s)]];
        } else {
            $range = count($s['days']) > 1;
            $rows[] = ['type' => 'header', 'values' => [...($range ? [$this->text('date_column')] : []), ...explode('|', $this->text('headers_corrections'))]];
            foreach ($corrections as $c) {
                $rows[] = ['type' => 'row', 'values' => [...($range ? [self::date($c['day'])] : []), $c['hour'], $c['ticket'], $c['reason'], $c['refund'], ['value' => $c['amount'], 'format' => 'money']]];
            }
            if ($corrections === []) $rows[] = ['type' => 'row', 'values' => [$this->text($range ? 'no_corrections_range' : 'no_corrections')]];
        }
        return [...$rows, ['type' => 'empty'], ['type' => 'note', 'values' => [$this->text('no_withdrawals')], 'merge' => 5]];
    }

    private function text(string $key, array $values = []): string
    {
        return strtr($this->labels["dse_$key"], $values);
    }

    /** A date cell. Excel counts the days since 30/12/1899. */
    private static function date(string $day): array
    {
        return ['value' => intdiv(gmmktime(0, 0, 0, (int)substr($day, 5, 2), (int)substr($day, 8, 2), (int)substr($day, 0, 4)), 86400) + 25569, 'format' => 'date'];
    }

    /** A date and time cell, from "2026-12-08 11:40"; the date alone when the time is unknown. */
    private static function moment(string $moment): array
    {
        $date = self::date(substr($moment, 0, 10));
        $hour = substr($moment, 11);
        return $hour === '' ? $date : ['value' => $date['value'] + ((int)substr($hour, 0, 2) * 60 + (int)substr($hour, 3)) / 1440, 'format' => 'datetime'];
    }

    public function dayLabel(string $day, bool $year): string
    {
        $time = strtotime("$day 12:00:00");
        return strtr($this->labels['dse_date'], ['{weekday}' => explode('|', $this->labels['dse_weekdays'])[(int)date('w', $time)], '{day}' => date('j', $time),
            '{month}' => explode('|', $this->labels['dse_months'])[(int)date('n', $time) - 1]]) . ($year ? date(' Y', $time) : '');
    }

    private function separators(): array
    {
        return self::DECIMALS[$this->language] ?? [',', "\u{202F}"];
    }

    private function money(?float $amount): string
    {
        return $amount === null ? '—' : str_replace('-', '−', number_format($amount, 2, ...$this->separators())) . ' ' . $this->currency;
    }

    private function percent(float $ratio): string
    {
        return ($ratio >= 0 ? '+' : '−') . number_format(abs($ratio) * 100, 1, $this->separators()[0], '') . ' %';
    }

    private static function round(?float $amount): ?float
    {
        return $amount === null ? null : round($amount, 2);
    }

    /** Text never starts a formula. */
    private static function csvValue(string|int|float|null $value): string
    {
        if (is_float($value)) return str_replace('.', ',', rtrim(rtrim(sprintf('%.4F', $value), '0'), '.'));
        $text = str_replace(["\r\n", "\r", "\n"], ' ', (string)$value);
        if ($text !== '' && str_contains("=+-@\t", $text[0])) $text = "'" . $text;
        return strpbrk($text, ';"') === false ? $text : '"' . str_replace('"', '""', $text) . '"';
    }
}
