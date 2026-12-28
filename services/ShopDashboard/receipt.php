<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;
use Throwable;

/*
 * The receipt of a ticket, written by the Panel on its shared sheet (documents.php).
 * TF Buddy's own file is kept whenever the ticket cannot be written exactly: see receiptData().
 */

const RECEIPT_TEXTS = [
    'fr' => ['titre' => 'Ticket de caisse', 'paye' => 'Total payé', 'prix' => 'Prix TTC', 'a' => 'à', 'paiements' => [1 => 'Espèces', 2 => 'Carte', 7 => 'Payonic', 15 => 'Webshop']],
    'nl' => ['titre' => 'Kassaticket', 'paye' => 'Totaal betaald', 'prix' => 'Prijs incl.', 'a' => 'om', 'paiements' => [1 => 'Contant', 2 => 'Kaart', 7 => 'Payonic', 15 => 'Webshop']],
    'en' => ['titre' => 'Receipt', 'paye' => 'Total paid', 'prix' => 'Price incl.', 'a' => 'at', 'paiements' => [1 => 'Cash', 2 => 'Card', 7 => 'Payonic', 15 => 'Webshop']],
];

/**
 * What the sheet shows of a ticket (`/transactions/{id}?include=products`), or the reason why it cannot be written.
 * Pure function.
 *
 * The VAT is worked out per rate from the prices, VAT included. The VAT fields of TF Buddy (`tax_amount_after_discount`,
 * `total_tax_value_after_discount`) are never read: they hold price × rate (3.18 for 53.00 at 6 %, instead of 3.00).
 *
 * @param array<int,float> $rates the rate of the lines that do not carry theirs, by line id (receiptRates)
 */
function receiptData(array $t, array $rates = []): array|string
{
    $total = pclNombre($t['total_gross_amount_after_discount'] ?? null);
    $number = achTxt($t['ticket_key'] ?? '', 40);
    $time = (string) ($t['insert_timestamp'] ?? $t['insert_time'] ?? '');
    $day = caiJour($time);
    $products = achListe($t['products'] ?? []);
    if ($total === null || $number === '' || $day === '' || $products === []) { return 'incomplete-ticket'; }

    $lines = []; $gross = [];
    foreach ($products as $p) {
        [$q, $price, $sum] = array_map(static fn (string $k): ?float => pclNombre($p[$k] ?? null), ['quantity', 'unit_gross_price', 'total_gross_value_after_discount']);
        $rate = pclNombre($p['item_tax_perc'] ?? null) ?? $rates[(int) ($p['id'] ?? 0)] ?? null;
        if ($q === null || $price === null || $sum === null) { return 'incomplete-line'; }
        if ($rate === null || $rate < 0 || $rate > 30) { return 'no-vat-rate'; }
        // The personal discount counts only when it explains the price of the line.
        $discount = (float) ($p['item_discount_value'] ?? 0);
        $both = $discount + (float) ($p['personal_discount_value'] ?? 0);
        if (abs($q * $price - $both - $sum) < 0.015) { $discount = $both; }
        $lines[] = ['nom' => caiNomPortion((string) ($p['product_name'] ?? ''), (string) ($p['product_portion_label'] ?? '')), 'q' => $q, 'pu' => $price,
            'remise' => round($discount, 2), 'total' => round($sum, 2)];
        $gross[(string) $rate] = ($gross[(string) $rate] ?? 0.0) + round($sum, 2);
    }
    if (abs(array_sum($gross) - $total) > 0.025) { return 'other-total'; }

    ksort($gross, SORT_NUMERIC);
    $vat = [];
    foreach ($gross as $rate => $sum) { $base = round($sum * 100 / (100 + (float) $rate), 2); $vat[] = ['taux' => (float) $rate, 'base' => $base, 'taxe' => round($sum - $base, 2)]; }

    return ['numero' => $number, 'jour' => $day, 'heure' => caiHeure($time), 'total' => round($total, 2), 'net' => round(array_sum(array_column($vat, 'base')), 2), 'tva' => $vat,
        'paiement' => is_numeric($t['id_payment_type'] ?? null) ? (int) $t['id_payment_type'] : null, 'client' => achTxt($t['client_name'] ?? ''), 'lignes' => $lines];
}

/** The VAT rate of each line of a ticket whose lines do not all carry theirs, as `correction-state` keeps it: [line id => rate]. */
function receiptRates(array $ticket): array
{
    $missing = array_filter(achListe($ticket['products'] ?? []), static fn (array $p): bool => !is_numeric($p['item_tax_perc'] ?? null));
    if ($missing === []) { return []; }
    [$d] = achLire('/transactions/' . (int) ($ticket['id'] ?? 0) . '/correction-state', 20);
    $rates = [];
    foreach (achListe((achObjet($d) ?? [])['items'] ?? []) as $i) {
        if (is_numeric($i['item_tax_perc_snapshot'] ?? null)) { $rates[(int) ($i['id_transaction_product'] ?? 0)] = (float) $i['item_tax_perc_snapshot']; }
    }
    return $rates;
}

/** The address of the customer only when it is complete, and the VAT number of a company. */
function receiptCustomer(array $c, string $vatLabel): array
{
    $t = static fn (string $k): string => pclTexte($c[$k] ?? '');
    $address = [$t('invoice_address'), $t('invoice_postal_code'), $t('invoice_city')];
    if (in_array('', $address, true)) { $address = [$t('street') === '' ? '' : trim($t('street') . ' ' . $t('street_num')), $t('zip'), $t('city')]; }
    $lines = in_array('', $address, true) ? [] : [$address[0], $address[1] . ' ' . $address[2]];
    if ($t('tax_number') !== '') { $lines[] = $vatLabel . ' ' . $t('tax_number'); }
    return $lines;
}

/** The sheet. $data from receiptData(), $shop from dmMagasin(), $customer the record of the customer or null. */
function receiptSheet(array $data, array $shop, ?array $customer, string $lang): string
{
    $T = dmT($lang);
    $R = RECEIPT_TEXTS[$lang];
    $unpaid = $data['paiement'] === 0;
    $payment = $R['paiements'][$data['paiement']] ?? '';
    $cell = static fn (string $label, string $value, string $class): string => '<td><div class="lab">' . dmE($label) . '</div><div class="' . $class . '">' . dmE($value) . '</div></td>';
    $summary = '<table class="refs rc" cellpadding="0" cellspacing="0"><tr>' . $cell($unpaid ? $T['aPayer'] : $R['paye'], dmEur($data['total']), 'rc-total')
        . ($payment !== '' ? $cell($T['paiement'], $payment, 'v') : '')
        . $cell($T['date'], dmDate($data['jour']) . ($data['heure'] !== '' ? ' ' . $R['a'] . ' ' . $data['heure'] : ''), 'v') . '</tr></table>';

    $discounts = array_filter(array_column($data['lignes'], 'remise')) !== [];
    $columns = [[$T['produit'], '', null], [$T['qte'], 'num', 18], [$R['prix'], 'num', 28]];
    if ($discounts) { $columns[] = [$T['remise'], 'num', 26]; }
    $columns[] = [$T['totalTtc'], 'num', 32];
    $lines = array_map(static fn (array $l): array => array_merge([$l['nom'], dmQ($l['q']), dmEur($l['pu'])],
        $discounts ? [$l['remise'] != 0 ? dmEur($l['remise']) : ''] : [], [dmEur($l['total'])]), $data['lignes']);

    $totals = [[$T['totalHt'], dmEur($data['net'])]];
    foreach ($data['tva'] as $v) { $totals[] = [$T['tva'] . ' ' . dmQ($v['taux']) . "\u{00A0}% " . $T['sur'] . ' ' . dmEur($v['base']), dmEur($v['taxe'])]; }
    $totals[] = [$T['totalTtc'], dmEur($data['total']), true];

    return dmDoc(['lang' => $lang, 'type' => $R['titre'], 'titre' => $R['titre'] . ' ' . $data['numero'], 'refs' => 'N° ' . $data['numero'],
        'css' => '.rc td{vertical-align:bottom}.rc-total{font-size:24px;line-height:1.1;font-weight:500;white-space:nowrap}',
        'corps' => $summary . dmParties(dmEmetteur($shop, $lang, $T['magasin']), $data['client'] !== '' ? dmPartie($T['client'], $data['client'], receiptCustomer($customer ?? [], $T['tvaNo'])) : '')
            . dmTable($columns, $lines) . dmTotaux($totals)]);
}

/**
 * The sheet as a PDF, with $foot and the page numbers at the bottom. Nothing is read from the network: the fonts are the
 * Panel's Gotham in TrueType, which dompdf needs, and the logo is a JPEG: a PNG would need the GD extension.
 *
 * @throws Throwable when the PDF cannot be written
 */
function receiptPdf(string $html, string $foot, string $lang): string
{
    return sheetPdf($html, $foot, dmT($lang)['page'], dirname(__DIR__, 2) . '/public/assets/images/document-logo-print.jpg');
}

/** The same for any sheet of dmDoc(), with the word for « page » and this logo, a JPEG. */
function sheetPdf(string $html, string $foot, string $page, string $logo): string
{
    $assets = dirname(__DIR__, 2) . '/public/assets';
    // dompdf keeps the metrics of the fonts between two receipts.
    $cache = sys_get_temp_dir() . '/panel-receipt-fonts-' . (function_exists('posix_geteuid') ? posix_geteuid() : 'web');
    if (!is_dir($cache) && !@mkdir($cache, 0700) && !is_dir($cache)) { throw new RuntimeException('No font cache'); }
    $fonts = '';
    foreach (['Light' => 200, 'Medium' => 500] as $name => $weight) {
        $fonts .= "@font-face{font-family:'GothamDoc';src:url('file://$assets/fonts/documents/GothamDocument-$name.ttf') format('truetype');font-weight:$weight;font-style:normal}";
    }
    $logo = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($logo));
    $html = str_replace([dmPolices(), dmLogo(), '</head>'], [$fonts, $logo, '<style>@page{margin:14mm 14mm 20mm}</style></head>'], $html);

    $pdf = new Dompdf(new Options(['chroot' => $assets, 'fontDir' => $cache, 'fontCache' => $cache, 'tempDir' => sys_get_temp_dir(),
        'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false, 'defaultPaperSize' => 'a4']));
    $pdf->loadHtml($html, 'UTF-8');
    $pdf->render();
    $canvas = $pdf->getCanvas();
    $font = $pdf->getFontMetrics()->getFont('GothamDoc', 200);
    $grey = array_map(static fn (string $c): float => hexdec($c) / 255, str_split(ltrim(DOC_MUTED, '#'), 2));
    $side = 14 / 25.4 * 72; $y = $canvas->get_height() - $side;
    $canvas->page_text($side, $y, dmTexte($foot), $font, 6.5, $grey);
    $canvas->page_text($canvas->get_width() - $side - 34, $y, $page . ' {PAGE_NUM} / {PAGE_COUNT}', $font, 6.5, $grey);
    return (string) $pdf->output();
}

/**
 * Downloads the receipt and ends the request; returns when TF Buddy's own file must be sent instead, with the reason in
 * the X-Receipt-Original header. $ticket is read with its products.
 */
function sendReceiptSheet(int $shop, array $ticket, string $lang): void
{
    if (!isset(RECEIPT_TEXTS[$lang])) { header('X-Receipt-Original: language'); return; }
    if ((int) ($ticket['id_invoice'] ?? 0) > 0 || !empty($ticket['deferral_payment'])) { return; }
    $data = receiptData($ticket, receiptRates($ticket));
    if (is_string($data)) { header('X-Receipt-Original: ' . $data); return; }
    $seller = dmMagasin($shop);
    // Without the name and the VAT number of the shop, it is not a receipt.
    if (!isset($seller['nom'], $seller['tva'])) { header('X-Receipt-Original: shop-record'); return; }
    $client = (int) ($ticket['id_client'] ?? 0);
    try {
        $pdf = receiptPdf(receiptSheet($data, $seller, $client > 0 ? facEntreprise($shop, $client) : null, $lang),
            dmPied($seller, RECEIPT_TEXTS[$lang]['titre'] . ' ' . $data['numero'], $lang), $lang);
    } catch (Throwable $e) {
        error_log('Receipt PDF: ' . $e->getMessage());
        header('X-Receipt-Original: pdf');
        return;
    }
    sendFile($pdf, 'application/pdf', dmFichier('Ticket', $data['numero']) . '.pdf');
}
