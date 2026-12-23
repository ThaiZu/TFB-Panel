<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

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
 * What the sheet shows of a ticket (`/transactions/{id}?include=products`), or null when something is missing or when
 * the lines or the VAT do not add up to the totals of TF Buddy. Pure function.
 */
function receiptData(array $t): ?array
{
    $total = pclNombre($t['total_gross_amount_after_discount'] ?? null);
    $tax = pclNombre($t['tax_amount_after_discount'] ?? null);
    $number = achTxt($t['ticket_key'] ?? '', 40);
    $time = (string) ($t['insert_timestamp'] ?? $t['insert_time'] ?? '');
    $day = caiJour($time);
    $products = achListe($t['products'] ?? []);
    if ($total === null || $tax === null || $number === '' || $day === '' || $products === []) { return null; }

    $lines = []; $gross = [];
    foreach ($products as $p) {
        [$q, $price, $rate, $sum] = array_map(static fn (string $k): ?float => pclNombre($p[$k] ?? null), ['quantity', 'unit_gross_price', 'item_tax_perc', 'total_gross_value_after_discount']);
        if ($q === null || $price === null || $rate === null || $sum === null) { return null; }
        // What the customer did not pay on this line: it must be the discount TF Buddy gives.
        $discount = round($q * $price - $sum, 2);
        $item = (float) ($p['item_discount_value'] ?? 0);
        $known = array_filter([$item, $item + (float) ($p['personal_discount_value'] ?? 0)], static fn (float $d): bool => abs($d - $discount) < 0.015);
        if ($known === []) { return null; }
        $lines[] = ['nom' => caiNomPortion((string) ($p['product_name'] ?? ''), (string) ($p['product_portion_label'] ?? '')), 'q' => $q, 'pu' => $price,
            'remise' => abs($discount) < 0.015 && abs($item) < 0.005 ? 0.0 : $discount, 'total' => round($sum, 2)];
        $gross[(string) $rate] = ($gross[(string) $rate] ?? 0.0) + $sum;
    }
    if (abs(array_sum($gross) - $total) > 0.015) { return null; }

    ksort($gross, SORT_NUMERIC);
    $vat = [];
    foreach ($gross as $rate => $sum) { $vat[] = ['taux' => (float) $rate, 'brut' => $sum, 'taxe' => round($sum * (float) $rate / (100 + (float) $rate), 2)]; }
    // TF Buddy may round the VAT line by line: a cent per line at most, put on the largest rate.
    $gap = round($tax - array_sum(array_column($vat, 'taxe')), 2);
    if (abs($gap) > 0.01 * count($lines) + 0.001) { return null; }
    $largest = array_search(max(array_column($vat, 'brut')), array_column($vat, 'brut'), true);
    $vat[$largest]['taxe'] = round($vat[$largest]['taxe'] + $gap, 2);

    return ['numero' => $number, 'jour' => $day, 'heure' => caiHeure($time), 'total' => round($total, 2), 'net' => round($total - $tax, 2),
        'tva' => array_map(static fn (array $v): array => ['taux' => $v['taux'], 'base' => round($v['brut'] - $v['taxe'], 2), 'taxe' => $v['taxe']], $vat),
        'paiement' => is_numeric($t['id_payment_type'] ?? null) ? (int) $t['id_payment_type'] : null, 'client' => achTxt($t['client_name'] ?? ''), 'lignes' => $lines];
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
        'pied' => dmPied($shop, $R['titre'] . ' ' . $data['numero'], $lang),
        'css' => '.rc td{vertical-align:bottom}.rc-total{font-size:24px;line-height:1.1;font-weight:500;white-space:nowrap}',
        'corps' => $summary . dmParties(dmEmetteur($shop, $lang, $T['magasin']), $data['client'] !== '' ? dmPartie($T['client'], $data['client'], receiptCustomer($customer ?? [], $T['tvaNo'])) : '')
            . dmTable($columns, $lines) . dmTotaux($totals)]);
}

/** Sends the receipt and ends the request; returns when TF Buddy's own file must be sent instead. $ticket is read with its products. */
function sendReceiptSheet(int $shop, array $ticket, string $lang): void
{
    if (!isset(RECEIPT_TEXTS[$lang]) || (int) ($ticket['id_invoice'] ?? 0) > 0 || !empty($ticket['deferral_payment'])) { return; }
    $data = receiptData($ticket);
    $seller = $data === null ? [] : dmMagasin($shop);
    // Without the name and the VAT number of the shop, it is not a receipt.
    if (!isset($seller['nom'], $seller['tva'])) { return; }
    $client = (int) ($ticket['id_client'] ?? 0);
    dmSortie(receiptSheet($data, $seller, $client > 0 ? facEntreprise($shop, $client) : null, $lang), dmFichier('Ticket', $data['numero']), '', $lang);
}
