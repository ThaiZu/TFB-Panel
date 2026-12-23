<?php
/** The receipt written by the Panel: its amounts, its columns, and when TF Buddy's own file is kept. Fictitious tickets. */
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
require $root . '/public/vendor/autoload.php';
foreach (['gateway', 'common', 'till', 'offices', 'purchases', 'documents', 'receipt'] as $module) require_once $root . "/services/ShopDashboard/$module.php";
use function App\User\Services\ShopDashboard\{receiptData, receiptPdf, receiptSheet};
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$line = static fn (string $name, float $price, float $q, int $vat, float $discount = 0) => ['product_name' => $name, 'unit_gross_price' => (string) $price, 'quantity' => (string) $q,
    'item_tax_perc' => (string) $vat, 'item_discount_value' => (string) $discount, 'total_gross_value_after_discount' => (string) round($price * $q - $discount, 2)];
$ticket = ['id' => 9, 'ticket_key' => '1020002612230001', 'insert_timestamp' => '2026-12-23 11:19:42', 'id_payment_type' => 2, 'id_client' => 5, 'client_name' => 'Claire Test',
    'total_gross_amount_after_discount' => '53.00', 'tax_amount_after_discount' => '3.18', 'products' => [$line('Duo <Framboise>', 26.5, 1, 6), $line('Duo Chocolat', 26.5, 1, 6)]];
$shop = ['nom' => 'Atelier by Test - Ville', 'raison' => 'Test SRL', 'adresse' => 'Rue Haute 1', 'cpVille' => '1000 Bruxelles', 'tva' => 'BE0123456789', 'tel' => '010 00 00 00'];
$text = static fn (string $html): string => str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags(preg_replace(['~<style>.*?</style>~s', '~<[^>]+>~'], ['', '$0 '], $html)), ENT_QUOTES));

$data = receiptData($ticket);
$check(is_array($data) && $data['total'] === 53.0 && $data['net'] === 50.0 && $data['tva'] === [['taux' => 6.0, 'base' => 50.0, 'taxe' => 3.0]], 'One VAT rate');
$html = receiptSheet($data, $shop, ['zip' => '1450'], 'fr');
$page = preg_replace('/\s+/', ' ', $text($html));
foreach (['Ticket de caisse', 'N° 1020002612230001', 'Total payé 53,00 €', 'Paiement Carte', '23/12/2026 à 11:19', 'Test SRL', 'BE0123456789', 'Claire Test', 'TVA 6 % sur 50,00 € 3,00 €', 'Total TTC 53,00 €'] as $part) $check(str_contains($page, $part), "Missing: $part");
$check(!str_contains($page, 'Remise') && !str_contains($page, '1450'), 'No empty discount column, no lone postcode');
$check(str_contains($html, 'Duo &lt;Framboise&gt;'), 'Names are escaped');
$check(str_contains($text(receiptSheet($data, $shop, ['street' => 'Rue Basse', 'street_num' => '2', 'zip' => '1450', 'city' => 'Chastre', 'tax_number' => 'BE0999'], 'fr')), '1450 Chastre'), 'A complete address is shown');
$check(str_contains($text(receiptSheet($data, $shop, null, 'nl')), 'Kaart') && str_contains($text(receiptSheet($data, $shop, null, 'en')), 'Card'), 'Dutch and English');

// TF Buddy writes the VAT as price x rate (3.18 for 53.00): it must neither be shown nor stop the sheet.
$check(!str_contains($page, '3,18') && receiptData(['tax_amount_after_discount' => null] + $ticket) === $data, 'The VAT of TF Buddy is not read');
$noRate = ['products' => [['id' => 71, 'item_tax_perc' => null] + $line('A', 53, 1, 6)]] + $ticket;
$check(receiptData($noRate) === 'no-vat-rate' && receiptData($noRate, [71 => 6.0])['net'] === 50.0, 'A missing rate comes from correction-state');

// Two rates and a discount.
$two = ['products' => [$line('Tarte', 10.6, 2, 6, 1.2), $line('Vin', 12.1, 1, 21)], 'total_gross_amount_after_discount' => '32.10', 'tax_amount_after_discount' => '3.74'] + $ticket;
$data = receiptData($two);
$check(is_array($data) && count($data['tva']) === 2 && round(array_sum(array_column($data['tva'], 'taxe')), 2) === 3.23 && $data['net'] === 28.87, 'Two rates');
$check(round(array_sum(array_column($data['tva'], 'base')), 2) === 28.87, 'Bases add up to the net total');
$check(str_contains($text(receiptSheet($data, $shop, null, 'fr')), 'Remise') && str_contains($text(receiptSheet($data, $shop, null, 'fr')), '1,20 €'), 'Discount column');

$unpaid = receiptSheet(receiptData(['id_payment_type' => 0] + $ticket), $shop, null, 'fr');
$check(!str_contains($text($unpaid), 'Total payé') && str_contains($text($unpaid), 'À payer'), 'An unpaid ticket is not called paid');
$check(!str_contains($text(receiptSheet(receiptData(['id_payment_type' => 99] + $ticket), $shop, null, 'fr')), 'Paiement'), 'An unknown payment is not written');

// TF Buddy's file is kept when the ticket cannot be written exactly.
foreach (['incomplete-ticket' => [['products' => []], ['ticket_key' => ''], ['insert_timestamp' => '']], 'other-total' => [['total_gross_amount_after_discount' => '50.00']]] as $reason => $changes)
    foreach ($changes as $change) $check(receiptData($change + $ticket) === $reason, "Kept: $reason");
$pdf = receiptPdf(receiptSheet(receiptData($ticket), $shop, null, 'fr'), 'Test SRL', 'fr');
$check(str_starts_with($pdf, '%PDF-') && str_contains($pdf, 'Gotham'), 'A PDF with the fonts of the Panel');
echo "receipt sheet: $checks checks\n";
