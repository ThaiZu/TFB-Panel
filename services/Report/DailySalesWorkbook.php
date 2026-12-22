<?php

namespace App\User\Services\Report;

/** The files of the daily sales export: the Excel workbook with eight sheets and the CSV of the sold lines. */
class DailySalesWorkbook
{
    public const SHEETS = ['summary', 'tickets', 'lines', 'sellers', 'hours', 'products', 'customers', 'cash'];
    private const DECIMALS = ['en' => ['.', ','], 'nl' => [',', '.'], 'it' => [',', '.']];

    public function __construct(private array $labels, private string $currency, private string $language) {}

    public function xlsx(array $sales, string $shop): string
    {
        return XlsxWriter::write($this->sheets($sales, $shop), $this->currency);
    }

    public function filename(string $shop, string $day, string $extension): string
    {
        $name = preg_replace('/^\s*L[\'’]\s*Atelier\s+By\s*/iu', '', $shop);
        $name = trim((string)preg_replace('/[^A-Za-z0-9]+/', '-', (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$name)), '-');
        return $this->text($extension === 'csv' ? 'file_lines' : 'file_sales') . '-' . ($name !== '' ? substr($name, 0, 40) : 'shop') . "-$day.$extension";
    }

    public function sheets(array $sales, string $shop): array
    {
        $summary = $sales['summary'];
        $tickets = $sales['tickets'];
        $lines = $sales['lines'];
        $products = $sales['products'];
        $count = $summary['tickets'];
        $items = $summary['items'];
        $total = $this->text('total');
        $round = self::round(...);
        $sum = static fn (array $rows, string $key) => $round((float)array_sum(array_column($rows, $key)));
        $costed = array_filter($products, static fn ($product) => $product['margin'] !== null);
        $cost = (float)array_sum(array_column($costed, 'cost'));
        $costedNet = (float)array_sum(array_column($costed, 'net'));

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
                'rows' => array_map(static fn ($s) => [$s['name'], $s['tickets'], $s['items'], $round($s['gross']), $round($s['net']), $round($s['average']), $s['share'], $s['first'], $s['last']], $sales['sellers']),
                'formats' => ['text', 'integer', 'text', 'money', 'money', 'money', 'percent'],
                'widths' => [20, 9, 9, 12, 12, 13, 11, 14, 14],
                'total' => [$total, $count, $items, $summary['gross'], $summary['net'], $summary['average'], 1, $summary['first'], $summary['last']],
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
                'rows' => array_map(static fn ($c) => [$c['name'], $c['id'], $c['typeLabel'], $c['tickets'], $round($c['gross']), $round($c['average']), $c['last']], $sales['customers']),
                'formats' => [3 => 'integer', 'money', 'money'],
                'widths' => [30, 10, 12, 9, 12, 13, 15],
                'total' => [$total, null, null, $count, $summary['gross'], $summary['average'], null],
            ],
            'cash' => [
                'rows' => array_map(static fn ($p) => [$p['name'], $p['tickets'], $round($p['amount']), $p['share']], $sales['payments']),
                'formats' => ['text', 'integer', 'money', 'percent'],
                'widths' => [24, 12, 30, 14, 14],
                'total' => [$this->text('total_payments'), $count, $summary['gross'], 1],
                'after' => $this->correctionRows($sales['corrections']),
            ],
        ];
        $day = $this->day($summary['day'], true);
        $named = [];
        foreach (self::SHEETS as $key) {
            $name = $this->text("sheet_$key");
            $named[] = ['name' => $name, 'title' => ($shop !== '' ? "$shop · " : '') . "$day · $name", 'note' => $this->text("note_$key"),
                'headers' => explode('|', $this->text("headers_$key"))] + $sheets[$key];
        }
        return $named;
    }

    /** Semicolons, decimal commas and a BOM: it opens as is in Excel. */
    public function csv(array $sales): string
    {
        $rows = [str_replace('|', ';', $this->text('headers_csv'))];
        foreach ($sales['lines'] as $l) {
            $rows[] = implode(';', array_map(self::csvValue(...), [$l['ticket'], $l['hour'], $l['seller'], $l['customer'], $l['customerId'], $l['family'], $l['category'], $l['name'],
                $l['quantity'], $l['unitPrice'], $l['discount'], $l['gross'], $l['vat'], self::round($l['net'])]));
        }
        return "\u{FEFF}" . implode("\r\n", $rows) . "\r\n";
    }

    private function summaryRows(array $s, ?array $corrections): array
    {
        $money = static fn (?float $value) => ['value' => $value, 'format' => 'money'];
        $integer = static fn (int|float $value) => ['value' => $value, 'format' => 'integer'];
        $before = $this->day(DailySalesExportService::shiftDay($s['day'], -7), false);
        $rows = [
            [$this->text('gross_sales'), $money($s['gross']), $s['change'] === null ? '' : $this->text('versus_amount', ['{change}' => $this->percent($s['change']), '{day}' => $before, '{amount}' => $this->money($s['grossBefore'])])],
            [$this->text('net_sales'), $money($s['net'] ?? $s['netKnown']), $s['net'] === null ? $this->text('net_partial') : ''],
        ];
        foreach ($s['vat'] as $rate) {
            $rows[] = [$this->text('vat_rate', ['{rate}' => str_replace('.', $this->separators()[0], (string)$rate['rate'])]), $money($rate['vat']), $this->text('vat_base', ['{amount}' => $this->money($rate['net'])])];
        }
        $rows[] = [$this->text('sheet_tickets'), $integer($s['tickets']), $s['ticketsBefore'] === null ? '' : $this->text('versus', ['{change}' => sprintf('%+d', $s['tickets'] - $s['ticketsBefore']), '{day}' => $before])];
        $rows[] = [$this->text('average_ticket'), $money($s['average']), ''];
        $rows[] = [$this->text('items_sold'), $integer($s['items']), ''];
        $rows[] = [$this->text('discounts'), $money($s['discounts']), ''];
        $rows[] = $corrections === null ? [$this->text('corrections'), '—', $this->text('corrections_unreadable')]
            : [$this->text('corrections'), $money($s['corrections']), $this->text(count($corrections) > 1 ? 'corrections_many' : 'corrections_one', ['{n}' => (string)count($corrections)])];
        $rows[] = [$this->text('busiest_hour'), $s['busiestHour'] ?? '—', ''];
        $state = $s['register'] === null ? 'unreadable' : ($s['reconciled'] ? 'reconciled' : 'difference');
        $amounts = ['{difference}' => $this->money($s['difference']), '{tickets}' => $this->money($s['gross']), '{register}' => $this->money($s['register'])];
        $rows[] = [$this->text('check'), $this->text("check_$state", $amounts), $this->text("check_{$state}_detail", $amounts)];
        if ($s['withoutLines'] > 0) $rows[] = [$this->text('without_lines'), $integer($s['withoutLines']), $this->text('without_lines_detail')];
        return $rows;
    }

    private function correctionRows(?array $corrections): array
    {
        $rows = [['type' => 'empty'], ['type' => 'section', 'values' => [$this->text('corrections')]]];
        if ($corrections === null) {
            $rows[] = ['type' => 'row', 'values' => [$this->text('corrections_unreadable')]];
        } else {
            $rows[] = ['type' => 'header', 'values' => explode('|', $this->text('headers_corrections'))];
            foreach ($corrections as $c) {
                $rows[] = ['type' => 'row', 'values' => [$c['hour'], $c['ticket'], $c['reason'], $c['refund'], $c['amount']], 'formats' => [4 => 'money']];
            }
            if ($corrections === []) $rows[] = ['type' => 'row', 'values' => [$this->text('no_corrections')]];
        }
        return [...$rows, ['type' => 'empty'], ['type' => 'note', 'values' => [$this->text('no_withdrawals')], 'merge' => 5]];
    }

    private function text(string $key, array $values = []): string
    {
        return strtr($this->labels["dse_$key"], $values);
    }

    private function day(string $day, bool $year): string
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
