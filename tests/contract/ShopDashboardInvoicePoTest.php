<?php
/** Les bons de commande réunis sur un paiement différé (facPo) : plusieurs bons tiennent sur une facture, dans l'ordre des tickets. */
$root = dirname(__DIR__, 2);
require_once $root . '/services/ShopDashboard/invoices.php';

use function App\User\Services\ShopDashboard\facPo;

$check = function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$tickets = static fn (array $po) => array_map(static fn ($p) => ['po' => $p], $po);

$check(facPo([]) === [null, null], 'Sans ticket : pas de bon');
$check(facPo($tickets([null, ''])) === [null, null], 'Des tickets sans bon : pas de bon');
$check(facPo($tickets(['14146'])) === ['14146', null], 'Un seul bon');
$check(facPo($tickets(['14145', '14146'])) === ['14145, 14146', null], 'Deux bons sur la même facture');
$check(facPo($tickets(['14146', null, '14146', '14145'])) === ['14146, 14145', null], 'Chaque bon une fois, dans l’ordre des tickets');
$check(facPo($tickets([' 14146 '])) === ['14146', null], 'Le bon est détouré');

[$po, $err] = facPo($tickets(array_map(static fn ($i) => 'BON-' . str_pad((string) $i, 6, '0', STR_PAD_LEFT), range(1, 20))));
$check($po === null && is_string($err) && str_contains($err, 'trop de bons de commande'), 'Au-delà du champ de TF Buddy : refus expliqué');

echo "ShopDashboardInvoicePoTest: ok\n";
