<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/caisse.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** Les modes de paiement (`id_payment_type`), dans les mots de la liste. 7 : Payonic, le nom que TF Buddy lui donne dans son
 *  rapport du jour ; « autre (7) »
 *  avant. Un numéro inconnu reste « autre (N) ». */
const CAI_PAIEMENTS = [0 => 'non payé', 1 => 'espèces', 2 => 'carte', 7 => 'payonic', 15 => 'webshop'];

/** Les remboursements que TF Buddy accepte (SalesCorrectionService::REFUND_PAYMENT_TYPES). */
const CAI_REMBOURSEMENTS = [1, 2, 15];

const CAI_DISPOSITIONS = ['WASTE', 'CUSTOMER_KEEPS_PRODUCT', 'RETURN_TO_STOCK'];

const CAI_STATUTS = ['NEW', 'REVIEWED', 'FALSE_POSITIVE', 'CONFIRMED', 'IGNORED'];

const CAI_TYPES = ['EXACT_PRODUCTS_AND_QUANTITIES' => 'exact', 'SAME_PRODUCTS_DIFFERENT_QUANTITIES' => 'qte', 'ONE_PRODUCT_DIFFERENCE' => 'un'];

/** « Rattacher » montre au plus ce nombre de clients ; au-delà, préciser. */
const CAI_CLIENTS_MAX = 40;

/** Une analyse ou une liste du Contrôle couvre au plus ce nombre de jours. */
const CAI_JOURS_MAX = 31;

const CAI_ERREURS = [
    'TRANSACTION_ALREADY_INVOICED' => 'le ticket est déjà facturé : il se corrige par une note de crédit (Factures)',
    'TRANSACTION_WILL_BE_INVOICED' => 'le ticket est marqué « facture requise » : retirez la marque, ou il se corrige par une note de crédit une fois facturé (Factures)',
    'DEFERRAL_PAYMENT_CORRECTION_NOT_SUPPORTED' => 'un ticket en paiement différé ne se corrige pas ici : une note de crédit, dans Factures',
    'TRANSACTION_FULLY_CORRECTED' => 'tout le ticket a déjà été rendu',
    'CORRECTION_QTY_EXCEEDED' => 'une quantité dépasse ce qui reste à rendre : le ticket se relit',
    'QUANTITY_EXCEEDS_AVAILABLE' => 'une quantité dépasse ce qui reste à rendre : le ticket se relit',
    'CORRECTION_REASON_REQUIRED' => 'le motif est obligatoire',
    'CORRECTION_EMPTY' => 'rien à rendre : choisissez au moins une quantité',
    'LOYALTY_INVALID_SNAPSHOT' => 'la répartition payées / offertes ne tient pas : des unités entières, dans ce qui reste ; le ticket se relit',
    'LOYALTY_CORRECTION_ALLOCATION_REQUIRED' => 'la répartition payées / offertes ne tient pas : des unités entières, dans ce qui reste ; le ticket se relit',
    'CORRECTION_ALREADY_CANCELLED' => 'cette correction est déjà annulée',
    'IDEMPOTENCY_KEY_REUSED' => 'cette correction a déjà été enregistrée',
];

const CAI_CODES_PAIEMENT = ['CASH' => 1, 'CARD' => 2, 'PAYONIC' => 7, 'WEBSHOP' => 15];

/** Le filtre « paiement » du Contrôle, dans les mots de TF Buddy (sales_anomalies.twig, `payment_mismatch`). */
const CAI_PAIEMENT_FILTRE = ['pm' => 'same_products_quantities_different_payment', 'mp' => 'same_products_quantities_same_payment'];

/** Le libellé d'un mode de paiement ; un ticket en paiement différé est « différé », quel que soit son mode. */
function caiPaiement($id, bool $differe = false): string
{
    if ($differe) { return 'différé'; }
    return is_numeric($id) && isset(CAI_PAIEMENTS[(int) $id]) ? CAI_PAIEMENTS[(int) $id] : (is_numeric($id) ? 'autre (' . (int) $id . ')' : '—');
}

function caiNomPortion(string $nom, string $portion): string
{
    $nom = trim($nom); $portion = trim($portion);
    return $portion === '' || ($nom !== '' && mb_strpos($nom, $portion) !== false) ? $nom : $nom . ' · ' . $portion;
}

function caiPaiementDe($p, ?int $id = null): array
{
    $p = is_array($p) ? $p : [];
    if ($id === null && is_numeric($p['id'] ?? null)) { $id = (int) $p['id']; }
    $code = strtoupper(trim((string) ($p['code'] ?? $p['name'] ?? '')));
    if ($id === null && isset(CAI_CODES_PAIEMENT[$code])) { $id = CAI_CODES_PAIEMENT[$code]; }
    if ($id !== null && isset(CAI_PAIEMENTS[$id])) { return [$id, CAI_PAIEMENTS[$id]]; }
    $nom = trim((string) ($p['name'] ?? ''));
    return [$id, $nom !== '' ? mb_strtolower($nom) : ($id !== null ? caiPaiement($id) : '')];
}

/** L'heure « HH:MM » d'un horodatage de TF Buddy. */
function caiHeure($v): string { return preg_match('/(\d{2}:\d{2})/', (string) $v, $m) ? $m[1] : ''; }

/** Le jour « AAAA-MM-JJ » d'un horodatage de TF Buddy. */
function caiJour($v): string { return preg_match('/^(\d{4}-\d{2}-\d{2})/', trim((string) $v), $m) ? $m[1] : ''; }

/** Un objet JSON que TF Buddy rend tantôt décodé (`explanation`), tantôt en texte (`explanation_json`). */
function caiJson($v): array
{
    if (is_array($v)) { return $v; }
    if (is_string($v) && $v !== '') { $d = json_decode($v, true); return is_array($d) ? $d : []; }
    return [];
}

/** Un ticket de la liste `/shops/{s}/transactions?date=`, réduit à ce que l'écran montre. */
function caiTicket(array $t): array
{
    $ts = (string) ($t['insert_time'] ?? $t['insert_timestamp'] ?? '');
    $differe = !empty($t['deferral_payment']);
    $idPaie = is_numeric($t['id_payment_type'] ?? null) ? (int) $t['id_payment_type'] : null;
    $f = is_array($t['correction_flags'] ?? null) ? $t['correction_flags'] : [];
    $actives = (int) ($t['active_corrections_count'] ?? $t['corrections_count'] ?? 0);
    $idCl = (int) ($t['id_client'] ?? 0);
    return [
        'id' => (int) ($t['id'] ?? 0), 'n' => 0, 'cle' => (string) ($t['ticket_key'] ?? ''), 'jour' => caiJour($ts), 'h' => caiHeure($ts),
        'total' => round((float) ($t['total_gross_amount_after_discount'] ?? $t['total_gross_amount'] ?? 0), 2),
        'remise' => round((float) ($t['discount_total_value'] ?? 0), 2),
        'idPaiement' => $idPaie, 'paiement' => caiPaiement($idPaie, $differe), 'differe' => $differe,
        'client' => $idCl > 0 ? ['id' => $idCl, 'nom' => trim((string) ($t['client_name'] ?? '')) ?: 'client n° ' . $idCl, 'pro' => !empty($t['is_client_b2b'])] : null,
        'facture' => !empty($t['will_be_invoiced']), 'facturee' => (int) ($t['id_invoice'] ?? 0) ?: null,
        'remarque' => trim((string) ($t['remark'] ?? '')),
        'corrige' => !empty($f['is_fully_corrected']) ? 'tout' : ($actives > 0 ? 'partie' : null),
        'surPlace' => isset($t['id_serving_method']) && is_numeric($t['id_serving_method']) ? (int) $t['id_serving_method'] === 0 : null,
        'employe' => (int) ($t['id_employee'] ?? 0) ?: null, 'caisse' => (int) ($t['id_device'] ?? 0) ?: null,
    ];
}

/** Les tickets d'un jour, rangés par heure et numérotés dans la journée (n° 1 le premier). */
function caiRanger(array $T): array
{
    usort($T, static fn ($a, $b) => [$a['h'], $a['id']] <=> [$b['h'], $b['id']]);
    foreach ($T as $i => &$t) { $t['n'] = $i + 1; }
    unset($t);
    return $T;
}

/** Le résumé d'un jour : le nombre, le chiffre, le panier, les paiements, ce que filtrent les boutons. */
function caiResume(array $T): array
{
    $p = ['espèces' => 0.0, 'carte' => 0.0, 'webshop' => 0.0, 'payonic' => 0.0, 'différé' => 0.0, 'autre' => 0.0];
    $tot = 0.0;
    foreach ($T as $t) {
        $tot += $t['total'];
        $k = array_key_exists($t['paiement'], $p) ? $t['paiement'] : 'autre';
        $p[$k] += $t['total'];
    }
    return ['n' => count($T), 'total' => round($tot, 2), 'panier' => $T ? round($tot / count($T), 2) : null,
        'paiements' => array_map(static fn ($v) => round($v, 2), $p),
        'clients' => count(array_filter($T, static fn ($t) => $t['client'] !== null)),
        'aFacturer' => count(array_filter($T, static fn ($t) => $t['facture'] && !$t['facturee'])),
        'differes' => count(array_filter($T, static fn ($t) => $t['differe'])),
        'remises' => count(array_filter($T, static fn ($t) => $t['remise'] > 0)),
        'corriges' => count(array_filter($T, static fn ($t) => $t['corrige'] !== null))];
}

/** Une ligne d'un ticket (`/transactions/{id}?include=products`). */
function caiLigne(array $p): array
{
    return ['nom' => caiNomPortion((string) ($p['product_name'] ?? ''), (string) ($p['product_portion_label'] ?? '')), 'q' => (float) ($p['quantity'] ?? 0), 'pu' => round((float) ($p['unit_gross_price'] ?? 0), 2),
        'remise' => round((float) ($p['item_discount_value'] ?? 0), 2), 'total' => round((float) ($p['total_gross_value_after_discount'] ?? 0), 2)];
}

/** Pourquoi un ticket ne se corrige pas ici (null : il se corrige). Les règles du panel (create.twig). */
function caiBloque(array $flags): ?string
{
    if (!empty($flags['is_fully_corrected'])) { return 'tout le ticket a déjà été rendu'; }
    if (!empty($flags['has_invoice'])) { return 'facturé : il se corrige par une note de crédit (Factures)'; }
    if (!empty($flags['will_be_invoiced'])) { return 'à facturer : il se corrige par une note de crédit, une fois facturé (Factures)'; }
    if (!empty($flags['is_deferred_payment'])) { return 'en paiement différé : il se corrige par une note de crédit (Factures)'; }
    return null;
}

/** Ce qui reste à rendre d'un ticket (`/transactions/{id}/correction-state`). */
function caiEtat(array $s): array
{
    $t = is_array($s['transaction'] ?? null) ? $s['transaction'] : [];
    $f = is_array($s['flags'] ?? null) ? $s['flags'] : [];
    $L = [];
    foreach (achListe($s['items'] ?? []) as $i) {
        $id = (int) ($i['id_transaction_product'] ?? 0);
        if ($id <= 0) { continue; }
        $reste = (float) ($i['quantity_available'] ?? 0);
        $valeur = (float) ($i['gross_available'] ?? 0);
        $a = is_array($i['return_allocation'] ?? null) ? $i['return_allocation'] : null;
        $paye = $a !== null ? (float) ($a['paid_available'] ?? 0) : $reste;
        $L[] = ['id' => $id, 'nom' => caiNomPortion((string) ($i['product_name_snapshot'] ?? $i['product_name'] ?? ''), (string) ($i['product_portion_label'] ?? '')), 'pu' => round((float) ($i['unit_gross_price_snapshot'] ?? 0), 2),
            'tva' => (float) ($i['item_tax_perc_snapshot'] ?? 0), 'vendu' => (float) ($i['quantity_sold'] ?? 0), 'rendu' => (float) ($i['quantity_corrected'] ?? 0),
            'reste' => $reste, 'valeurReste' => round($valeur, 2),
            // Ce que rend une unité payée : la valeur qui reste, partagée sur les unités payées (une unité offerte rend 0 €).
            // Pour l'affichage seulement : la valeur rendue se calcule sur la valeur qui reste (caiValeur), sans arrondir
            'parUnite' => $paye > 0 ? round($valeur / $paye, 2) : 0.0,
            'paye' => $paye, 'offert' => $a !== null ? (float) ($a['gift_available'] ?? 0) : 0.0, 'repartition' => $a !== null];
    }
    $emp = $t['employee'] ?? null;
    [$idPay, $pay] = caiPaiementDe($t['payment'] ?? null);
    $tot = is_array($t['totals'] ?? null) ? $t['totals'] : [];
    return ['cle' => (string) ($t['ticket_key'] ?? ''), 'le' => (string) ($t['insert_timestamp'] ?? ''),
        'employe' => achPersonne(is_array($emp) ? $emp : ($t['employee_name'] ?? '')), 'paiement' => $pay,
        'idPaiement' => $idPay,
        'total' => round((float) ($tot['gross'] ?? 0), 2), 'bloque' => caiBloque($f), 'lignes' => $L];
}

/**
 * Les lignes d'une correction, vérifiées contre ce qui reste à rendre : [items pour TF Buddy, erreur | null].
 * $choix : [id_transaction_product => quantité]. Une ligne qui a des unités offertes rend d'abord les unités payées
 * (return_allocation), comme le panel le propose.
 */
function caiCorrectionItems(array $etat, array $choix, array $offerts = []): array
{
    $par = [];
    foreach ($etat['lignes'] as $l) { $par[$l['id']] = $l; }
    $items = [];
    foreach ($choix as $id => $q) {
        $id = (int) $id;
        if (!is_numeric($q)) { return [[], 'une quantité n’est pas un nombre']; }
        $q = (float) $q;
        if ($q <= 0) { continue; }
        if (!isset($par[$id])) { return [[], 'une ligne n’est pas sur ce ticket']; }
        $l = $par[$id];
        if (abs($q * 1000 - round($q * 1000)) > 1e-6) { return [[], 'une quantité rendue a trois décimales au plus (0,001)']; }
        $q = round($q, 3);
        if ($q > $l['reste'] + 1e-9) { return [[], 'on ne rend pas plus de ' . $l['nom'] . ' qu’il n’en reste (' . rtrim(rtrim(number_format($l['reste'], 3, '.', ''), '0'), '.') . ')']; }
        $it = ['id_transaction_product' => $id, 'quantity' => caiQ($q)];
        if ($l['repartition']) {
            // `return_allocation {paid, gift}`) ; sans choix, les unités payées d'abord, comme avant.
            if (array_key_exists($id, $offerts) && $offerts[$id] !== '' && $offerts[$id] !== null) {
                if (!is_numeric($offerts[$id]) || (float) $offerts[$id] < 0) { return [[], 'le nombre d’unités offertes de ' . $l['nom'] . ' n’est pas un nombre']; }
                $offert = round(min((float) $offerts[$id], $q), 3); $paye = round($q - $offert, 3);
                if ($paye > $l['paye'] + 1e-9) { return [[], 'on ne rend pas plus de ' . $l['nom'] . ' payés qu’il n’en reste (' . caiQ($l['paye']) . ')']; }
            } else {
                $paye = round(min($q, $l['paye']), 3); $offert = round($q - $paye, 3);
            }
            if ($offert > $l['offert'] + 1e-9) { return [[], 'la répartition payé / offert de ' . $l['nom'] . ' ne tient pas']; }
            $it['return_allocation'] = ['paid' => caiQ($paye), 'gift' => caiQ($offert)];
        }
        $items[] = $it;
    }
    return $items === [] ? [[], 'rien à rendre : choisissez au moins une quantité'] : [$items, null];
}

/** Une quantité envoyée à TF Buddy : un entier s'il l'est (comme avant), sinon trois décimales. */
function caiQ(float $q): int|float { return abs($q - round($q)) < 1e-9 ? (int) round($q) : round($q, 3); }

/** Ce que la correction rendra, d'après ce qui reste à rendre (TF Buddy fait le compte exact). */
function caiValeur(array $etat, array $items): float
{
    $par = [];
    foreach ($etat['lignes'] as $l) { $par[$l['id']] = $l; }
    $v = 0.0;
    foreach ($items as $it) {
        $l = $par[$it['id_transaction_product']] ?? null;
        if ($l === null) { continue; }
        $payes = isset($it['return_allocation']) ? $it['return_allocation']['paid'] : $it['quantity'];
        // La valeur qui reste × les unités payées rendues / les unités payées qui restent (le panel), l'unité non arrondie.
        $v += $l['paye'] > 0 ? $l['valeurReste'] * $payes / $l['paye'] : 0.0;
    }
    return round($v, 2);
}

/** Une correction de la liste `/shops/{s}/sales-corrections`. */
function caiCorrection(array $c): array
{
    $st = strtoupper((string) ($c['status'] ?? ''));
    $rb = is_numeric($c['id_refund_payment_type'] ?? null) ? (int) $c['id_refund_payment_type'] : null;
    return ['id' => (int) ($c['id'] ?? 0), 'numero' => (string) ($c['correction_number'] ?? ''), 'le' => substr((string) ($c['created_at'] ?? ''), 0, 16),
        'ticket' => (string) ($c['original_ticket_key'] ?? ''), 'venteLe' => substr((string) ($c['original_insert_timestamp'] ?? ''), 0, 16),
        'par' => trim((string) ($c['employee_name'] ?? '')), 'montant' => round(abs((float) ($c['gross_delta'] ?? 0)), 2),
        'rendu' => $rb !== null ? caiPaiement($rb) : '—', 'idRendu' => $rb,
        'statut' => $st === 'CANCELLED' ? 'annulee' : ($st === 'SETTLED' ? 'reglee' : strtolower($st))];
}

/** Le résumé des corrections d'un mois : celles qui sont réglées, ce qu'elles ont rendu, par mode. */
function caiResumeCorrections(array $C): array
{
    $reg = array_values(array_filter($C, static fn ($c) => $c['statut'] === 'reglee'));
    $par = [];
    foreach ($reg as $c) { $par[$c['rendu']] = round(($par[$c['rendu']] ?? 0) + $c['montant'], 2); }
    return ['reglees' => count($reg), 'annulees' => count(array_filter($C, static fn ($c) => $c['statut'] === 'annulee')),
        'rendu' => round(array_sum(array_column($reg, 'montant')), 2), 'parMode' => $par];
}

/** Une correction en détail (`/sales-corrections/{id}`). */
function caiCorrectionDetail(array $d): array
{
    $h = is_array($d['header'] ?? null) ? $d['header'] : [];
    $o = is_array($d['original_sale_snapshot'] ?? null) ? $d['original_sale_snapshot'] : [];
    $p = is_array($d['payment_snapshot'] ?? null) ? $d['payment_snapshot'] : [];
    $t = is_array($d['totals'] ?? null) ? $d['totals'] : [];
    $E = array_map(static fn ($e) => ['le' => substr((string) ($e['created_at'] ?? ''), 0, 16), 'type' => strtoupper((string) ($e['event_type'] ?? '')),
        'employe' => (int) ($e['id_employee'] ?? 0) ?: null, 'effet' => round((float) ($e['gross_effect'] ?? 0), 2), 'motif' => trim((string) ($e['reason'] ?? ''))], achListe($d['events'] ?? []));
    $motif = '';
    foreach ($E as $e) { if ($e['type'] === 'CREATED' && $e['motif'] !== '') { $motif = $e['motif']; break; } }
    $L = array_map(static function ($i) {
        $a = is_array($i['return_allocation'] ?? null) ? $i['return_allocation'] : null;
        return ['nom' => caiNomPortion((string) ($i['product_name_snapshot'] ?? ''), (string) ($i['product_portion_label'] ?? '')), 'pu' => round((float) ($i['unit_gross_price_snapshot'] ?? 0), 2),
            'vendu' => (float) ($i['original_quantity'] ?? 0), 'rendu' => (float) ($i['quantity_corrected'] ?? 0), 'montant' => round(abs((float) ($i['gross_delta'] ?? 0)), 2),
            'offert' => $a !== null ? (float) ($a['gift'] ?? 0) : 0.0,
            'tva' => is_numeric($i['item_tax_perc_snapshot'] ?? null) ? (float) $i['item_tax_perc_snapshot'] : null,
            'net' => is_numeric($i['net_delta'] ?? null) ? round(abs((float) $i['net_delta']), 2) : null,
            'arrondi' => is_numeric($i['rounding_adjustment'] ?? null) ? round((float) $i['rounding_adjustment'], 2) : 0.0];
    }, achListe($d['items'] ?? []));
    $st = strtoupper((string) ($h['status'] ?? ''));
    // L'auteur, ce que devient le produit, l'annulation : qui, quand, pourquoi (confort 17). Des noms, rien d'autre.
    $au = is_array($d['author'] ?? null) ? $d['author'] : [];
    $an = is_array($d['cancellation'] ?? null) ? $d['cancellation'] : [];
    $annule = ($an['cancelled_at'] ?? null) ? ['le' => substr((string) $an['cancelled_at'], 0, 16), 'par' => trim((string) ($an['cancelled_by_employee_name'] ?? '')),
        'motif' => trim((string) ($an['cancel_reason'] ?? ''))] : null;
    $disp = strtoupper((string) ($d['disposition'] ?? ''));
    // Payé en, rendu en : les mots de la liste (« espèces », pas « CASH ») ; le mode de remboursement par son numéro s'il est là.
    $rb = $d['id_refund_payment_type'] ?? $h['id_refund_payment_type'] ?? null;
    [, $payeEn] = caiPaiementDe($p['original'] ?? null);
    [, $rendu] = caiPaiementDe($p['refund'] ?? null, is_numeric($rb) ? (int) $rb : null);
    return ['id' => (int) ($h['id'] ?? 0), 'numero' => (string) ($h['correction_number'] ?? ''), 'le' => substr((string) ($h['created_at'] ?? ''), 0, 16),
        'statut' => $st === 'CANCELLED' ? 'annulee' : ($st === 'SETTLED' ? 'reglee' : strtolower($st)),
        'transaction' => (int) ($o['id_original_transaction'] ?? 0), 'ticket' => (string) ($o['ticket_key'] ?? ''), 'venteLe' => substr((string) ($o['insert_timestamp'] ?? ''), 0, 16),
        'payeEn' => $payeEn, 'rendu' => $rendu,
        'montant' => round(abs((float) ($t['gross_delta'] ?? 0)), 2), 'tva' => round(abs((float) ($t['tax_delta'] ?? 0)), 2),
        'net' => is_numeric($t['net_delta'] ?? null) ? round(abs((float) $t['net_delta']), 2) : null,
        'remise' => is_numeric($t['discount_delta'] ?? null) ? round(abs((float) $t['discount_delta']), 2) : null,
        'par' => trim((string) ($au['name'] ?? '')), 'produit' => in_array($disp, CAI_DISPOSITIONS, true) ? $disp : null, 'annulee' => $annule,
        'motif' => trim((string) ($d['reason'] ?? '')) ?: $motif, 'lignes' => $L, 'historique' => $E];
}

/** Les lignes comparées des deux tickets d'une paire (SalesAnomalyService::buildComparisonRows). */
function caiComparer(array $x): array
{
    $rows = [];
    $cle = static fn ($p) => (string) ($p['id_product'] ?? '') . '|' . mb_strtolower((string) ($p['product_name'] ?? ''));
    $q = static fn ($p, $k) => (float) ($p[$k] ?? 0);
    foreach (achListe($x['common_products'] ?? []) as $p) {
        $rows[$cle($p)] = [$p, $q($p, 'transaction_1_quantity') === $q($p, 'transaction_2_quantity') ? 'pareil' : 'autre'];
    }
    foreach (achListe($x['quantity_differences'] ?? []) as $p) { $rows[$cle($p)] = [$p, 'autre']; }
    foreach (achListe($x['different_products'] ?? []) as $p) {
        $rows[$cle($p)] = [$p, $q($p, 'transaction_1_quantity') <= 0 && $q($p, 'transaction_2_quantity') > 0 ? 'plus' : 'moins'];
    }
    $out = array_map(static fn ($r) => ['nom' => trim((string) ($r[0]['product_name'] ?? '')), 'q1' => $q($r[0], 'transaction_1_quantity'), 'q2' => $q($r[0], 'transaction_2_quantity'), 'diff' => $r[1]], array_values($rows));
    usort($out, static fn ($a, $b) => strcasecmp($a['nom'], $b['nom']));
    return $out;
}

function caiAlerte(array $a): array
{
    $x = caiJson($a['explanation'] ?? $a['explanation_json'] ?? null);
    $m = caiJson($a['metadata'] ?? $a['metadata_json'] ?? null);
    $pay = is_array($x['payment'] ?? null) ? $x['payment'] : [];
    $t1 = is_numeric($a['transaction_1_payment_type_id'] ?? null) ? (int) $a['transaction_1_payment_type_id'] : null;
    $t2 = is_numeric($a['transaction_2_payment_type_id'] ?? null) ? (int) $a['transaction_2_payment_type_id'] : null;
    $nom = static fn ($n, $id) => trim((string) $n) !== '' ? mb_strtolower(trim((string) $n)) : ($id !== null ? caiPaiement($id) : '—');
    $diff = array_key_exists('mismatch', $pay) ? !empty($pay['mismatch'])
        : ($t1 !== null && $t2 !== null ? $t1 !== $t2 : (($pay['transaction_1'] ?? null) !== null && ($pay['transaction_1'] ?? null) !== ($pay['transaction_2'] ?? null)));
    $type = strtoupper((string) ($a['match_type'] ?? ''));
    return ['id' => (int) ($a['id'] ?? 0), 'type' => CAI_TYPES[$type] ?? 'autre', 'jour' => caiJour($a['business_date'] ?? ''),
        't1' => ['id' => (int) ($a['transaction_id_1'] ?? 0), 'paiement' => $nom($a['transaction_1_payment_name'] ?? '', $t1)],
        't2' => ['id' => (int) ($a['transaction_id_2'] ?? 0), 'paiement' => $nom($a['transaction_2_payment_name'] ?? '', $t2)],
        'paiementDifferent' => $diff, 'ecart' => is_numeric($x['time_difference_seconds'] ?? null) ? (int) $x['time_difference_seconds'] : null,
        'par' => trim((string) ($a['employee_display_name'] ?? '')), 'caisse' => trim((string) ($a['device_name'] ?? '')),
        'statut' => in_array(strtoupper((string) ($a['status'] ?? '')), CAI_STATUTS, true) ? strtoupper((string) $a['status']) : 'NEW',
        'score' => is_numeric($a['severity_score'] ?? null) ? (int) $a['severity_score'] : null, 'resume' => trim((string) ($x['summary'] ?? '')),
        'idPar' => (int) ($a['id_employee'] ?? 0) ?: null, 'detecteLe' => substr(trim((string) ($a['detected_at'] ?? '')), 0, 16) ?: null,
        'especes' => !empty($pay['both_cash']),
        'lignes' => caiComparer($x), 'points' => is_array($m['scoring']['breakdown'] ?? null) ? $m['scoring']['breakdown'] : []];
}

/** Les alertes d'une réponse du Contrôle, quelle que soit son enveloppe (`data.alerts`, `data.data.alerts`). */
function caiAlertes($c): array
{
    if (!is_array($c)) { return []; }
    if (isset($c['alerts']) && is_array($c['alerts'])) { return achListe($c['alerts']); }
    if (isset($c['data']) && is_array($c['data'])) { return array_is_list($c['data']) ? achListe($c['data']) : caiAlertes($c['data']); }
    return array_is_list($c) ? achListe($c) : [];
}

/**
 * Les filtres de l'écran du Contrôle, reçus avec le rapport. `cf` : nv (à vérifier), pm (paiement différent), mp (même paiement),
 * tout ; `statut`, `ressemblance` (exact, qte, un), `par` (le nom du vendeur) et son `idPar`, `score` (0, 50, 70, 90).
 * Une valeur inconnue est ignorée. Fonction pure.
 */
function caiFiltresControle(array $q): array
{
    $st = strtoupper(trim((string) ($q['statut'] ?? '')));
    $ty = (string) ($q['ressemblance'] ?? '');
    $sc = (int) ($q['score'] ?? 0);
    $par = mb_substr(trim((string) ($q['par'] ?? '')), 0, 80);
    return ['cf' => in_array($q['cf'] ?? '', ['nv', 'pm', 'mp'], true) ? (string) $q['cf'] : 'tout', 'statut' => in_array($st, CAI_STATUTS, true) ? $st : '',
        'type' => in_array($ty, CAI_TYPES, true) ? $ty : '', 'par' => $par, 'idPar' => $par !== '' && preg_match('/^[1-9]\d{0,9}$/', (string) ($q['idPar'] ?? '')) ? (int) $q['idPar'] : null,
        'score' => in_array($sc, [50, 70, 90], true) ? $sc : 0];
}

/** Les mêmes filtres, dans les mots de `report.pdf` de TF Buddy (ceux que le panel lui passe : SalesAnomalyService::normalizeFilters). */
function caiFiltresTfb(array $f): array
{
    $o = [];
    $st = $f['statut'] !== '' ? $f['statut'] : ($f['cf'] === 'nv' ? 'NEW' : '');
    if ($st !== '') { $o['status'] = $st; }
    if ($f['type'] !== '') { $o['match_type'] = (string) array_search($f['type'], CAI_TYPES, true); }
    if (isset(CAI_PAIEMENT_FILTRE[$f['cf']])) { $o['payment_mismatch'] = CAI_PAIEMENT_FILTRE[$f['cf']]; }
    if ($f['idPar'] !== null) { $o['id_employee'] = $f['idPar']; }
    if ($f['score'] > 0) { $o['min_severity_score'] = $f['score']; }
    return $o;
}

/** Une période [du, au, jours] valide, au plus CAI_JOURS_MAX jours (par défaut : aujourd'hui) ; null sinon. */
function caiPeriode($du, $au, string $aujourdhui): ?array
{
    $au = achDate($au) ?? $aujourdhui; $du = achDate($du) ?? $au;
    if ($du > $au) { [$du, $au] = [$au, $du]; }
    $j = (int) (new DateTimeImmutable($du))->diff(new DateTimeImmutable($au))->days + 1;
    return $j > CAI_JOURS_MAX ? null : [$du, $au, $j];
}

/** Le premier et le dernier jour d'un mois « AAAA-MM ». */
function caiMois($v, string $aujourdhui): array
{
    $m = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $v) ? (string) $v : substr($aujourdhui, 0, 7);
    return [$m, $m . '-01', (new DateTimeImmutable($m . '-01'))->modify('last day of this month')->format('Y-m-d')];
}

/** Une clé d'idempotence reçue de l'écran (un uuid, pour qu'un second envoi ne fasse pas deux corrections), sinon une neuve. */
function caiCle($v): string
{
    $v = strtolower(trim((string) $v));
    return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $v) ? $v : achUuid();
}

/** Les tickets d'un jour, rangés et numérotés : [liste | null, réponse]. */
function caiTicketsDuJour(int $shop, string $jour): array
{
    [$d, $r] = achLire('/shops/' . $shop . '/transactions?date=' . $jour, 40);
    if ($d === null) { return [null, $r]; }
    $T = array_values(array_filter(array_map(caiTicket(...), achListe($d)), static fn ($t) => $t['id'] > 0));
    return [caiRanger($T), $r];
}

/** Un ticket du magasin : [objet brut | null, réponse]. Un ticket d'un autre magasin n'est pas lu d'ici. */
function caiTicketBrut(int $shop, int $id, bool $produits = true): array
{
    [$d, $r] = achLire('/transactions/' . $id . ($produits ? '?include=products' : ''), 20);
    $o = achObjet($d);
    return [$o !== null && achAMoi($o, $shop) ? $o : null, $r];
}

/** GET /dashboard/caisse/tickets?date= — les tickets d'un jour et son résumé. */
function ep_caisse_tickets(int $shop): array
{
    $jour = achDate($_GET['date'] ?? '') ?? date('Y-m-d');
    [$T, $r] = caiTicketsDuJour($shop, $jour);
    if ($T === null) { return achIllisible($r, 'les tickets du ' . substr($jour, 8, 2) . '/' . substr($jour, 5, 2)); }
    return ['ok' => true, 'jour' => $jour, 'tickets' => $T, 'resume' => caiResume($T), 'magasin' => caiMagasin()];
}

/** GET /dashboard/caisse/ticket?id= — un ticket, ses lignes, et ce qui en reste à rendre. */
function ep_caisse_ticket(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); return ['error' => 'ticket manquant']; }
    [$o, $r] = caiTicketBrut($shop, $id);
    if ($o === null) { return $r['code'] >= 200 && $r['code'] < 300 ? ['ok' => false, 'refus' => false, 'motif' => 'Ce ticket n’est pas celui du magasin.'] : achIllisible($r, 'ce ticket'); }
    $P = achParallele(['etat' => '/transactions/' . $id . '/correction-state'], 20);
    $e = achObjet($P['etat'] ?? null);
    return ['ok' => true, 'ticket' => caiTicket($o), 'lignes' => array_map(caiLigne(...), achListe($o['products'] ?? [])),
        'etat' => $e !== null ? caiEtat($e) : null, 'magasin' => caiMagasin()];
}

/** GET /dashboard/caisse/a-corriger?id= — ce qui reste à rendre d'un ticket, ligne par ligne. */
function ep_caisse_a_corriger(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); return ['error' => 'ticket manquant']; }
    [$o, $r] = caiTicketBrut($shop, $id, false);
    if ($o === null) { return $r['code'] >= 200 && $r['code'] < 300 ? ['ok' => false, 'refus' => false, 'motif' => 'Ce ticket n’est pas celui du magasin.'] : achIllisible($r, 'ce ticket'); }
    [$d, $r] = achLire('/transactions/' . $id . '/correction-state', 20);
    $e = achObjet($d);
    if ($e === null) { return achIllisible($r, 'ce qui reste à rendre de ce ticket'); }
    return ['ok' => true, 'ticket' => caiTicket($o), 'etat' => caiEtat($e), 'magasin' => caiMagasin()];
}

/** GET /dashboard/caisse/clients?type=b2b|b2c&q= — les clients du magasin (la liste de Vendre › Clients). */
function ep_caisse_clients(int $shop): array
{
    $type = ($_GET['type'] ?? 'b2b') === 'b2c' ? 'b2c' : 'b2b';
    $L = pclListe($shop, $type);
    if ($L === null) { return ['ok' => false, 'refus' => false, 'motif' => 'TF Buddy ne rend pas les clients du magasin.']; }
    $q = achTxt($_GET['q'] ?? '', 80);
    $T = pclChercher($L, $q);
    return ['ok' => true, 'type' => $type, 'total' => count($T), 'clients' => array_map(static fn ($c) => ['id' => $c['id'], 'nom' => $c['nom'], 'tva' => $c['tva'],
        'ville' => $c['ville'], 'differe' => $c['differe']], array_slice($T, 0, CAI_CLIENTS_MAX))];
}

/**
 * La période des corrections : un mois (`mois`), ou du … au … (366 jours au plus) ;
 * `selon` vente : la date de la vente d'origine (`sale_from`, `sale_to`), sinon celle de la correction. Fonction pure.
 * → [mois, du, au, selon] ; null si la période ne tient pas.
 */
function caiPeriodeCorrections(array $q, string $aujourdhui): ?array
{
    [$mois, $du, $au] = caiMois($q['mois'] ?? '', $aujourdhui);
    $d1 = achDate($q['du'] ?? ''); $d2 = achDate($q['au'] ?? '');
    if ($d1 !== null || $d2 !== null) {
        $du = $d1 ?? $d2; $au = $d2 ?? $d1;
        if ($du > $au) { [$du, $au] = [$au, $du]; }
        if ((new DateTimeImmutable($du))->diff(new DateTimeImmutable($au))->days > 365) { return null; }
        $mois = substr($du, 0, 7) === substr($au, 0, 7) && $du === substr($du, 0, 7) . '-01' && $au === (new DateTimeImmutable($du))->modify('last day of this month')->format('Y-m-d') ? substr($du, 0, 7) : null;
    }
    return [$mois, $du, $au, ($q['selon'] ?? '') === 'vente' ? 'vente' : 'correction'];
}

/** GET /dashboard/caisse/corrections?mois=|du=&au=&selon=&statut=&rendu=&ticket= — les corrections d'une période. */
function ep_caisse_corrections(int $shop): array
{
    $P = caiPeriodeCorrections($_GET, date('Y-m-d'));
    if ($P === null) { http_response_code(400); return ['error' => 'une période d’un an au plus']; }
    [$mois, $du, $au, $selon] = $P;
    $f = $selon === 'vente' ? ['sale_from' => $du, 'sale_to' => $au, 'per_page' => 100] : ['created_from' => $du, 'created_to' => $au, 'per_page' => 100];
    $st = strtoupper((string) ($_GET['statut'] ?? ''));
    if (in_array($st, ['SETTLED', 'CANCELLED'], true)) { $f['status'] = $st; }
    $rb = (int) ($_GET['rendu'] ?? 0);
    if (in_array($rb, CAI_REMBOURSEMENTS, true)) { $f['refund_payment_type'] = $rb; }
    $tk = substr(preg_replace('/\D+/', '', (string) ($_GET['ticket'] ?? '')) ?? '', 0, 40);
    // cherchait que dans le mois chargé).
    if ($tk !== '') { $f['ticket_key'] = $tk; unset($f['created_from'], $f['created_to'], $f['sale_from'], $f['sale_to']); }
    // le dit à l'écran (le résumé ne compte que ce qui est lu).
    $C = []; $r = null; $tronque = false;
    for ($page = 1; $page <= 5; $page++) {
        [$d, $r] = achLire('/shops/' . $shop . '/sales-corrections?' . http_build_query($f + ['page' => $page]), 30);
        if ($d === null) { if ($page === 1) { return achIllisible($r, 'les corrections du magasin'); } $tronque = true; break; }
        $o = achObjet($d) ?? [];
        foreach (achListe($o['items'] ?? $d) as $c) { $x = caiCorrection($c); if ($x['id'] > 0) { $C[] = $x; } }
        $tp = (int) ($o['pagination']['total_pages'] ?? 1);
        if ($page >= $tp) { break; }
        if ($page === 5) { $tronque = true; }
    }
    usort($C, static fn ($a, $b) => strcmp($b['le'], $a['le']) ?: $b['id'] <=> $a['id']);
    return ['ok' => true, 'mois' => $mois ?? substr($du, 0, 7), 'du' => $du, 'au' => $au, 'selon' => $selon, 'rendu' => $f['refund_payment_type'] ?? null,
        'ticket' => $tk !== '' ? $tk : null, 'corrections' => $C, 'resume' => caiResumeCorrections($C), 'tronque' => $tronque, 'magasin' => caiMagasin()];
}

/** Une correction du magasin : [détail | null, réponse]. Son ticket d'origine dit à quel magasin elle appartient. */
function caiCorrectionLue(int $shop, int $id): array
{
    [$d, $r] = achLire('/sales-corrections/' . $id, 20);
    $o = achObjet($d);
    if ($o === null) { return [null, $r]; }
    $c = caiCorrectionDetail($o);
    if ($c['transaction'] > 0) {
        [$t, $rt] = caiTicketBrut($shop, $c['transaction'], false);
        if ($t === null) { return [null, $rt['code'] >= 200 && $rt['code'] < 300 ? ['code' => 404, 'corps' => null, 'autre' => true] : $rt]; }
    }
    return [$c, $r];
}

/** GET /dashboard/caisse/correction?id= — une correction en détail. */
function ep_caisse_correction(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); return ['error' => 'correction manquante']; }
    [$c, $r] = caiCorrectionLue($shop, $id);
    if ($c === null) { return !empty($r['autre']) ? ['ok' => false, 'refus' => false, 'motif' => 'Cette correction n’est pas celle du magasin.'] : achIllisible($r, 'cette correction'); }
    return ['ok' => true, 'correction' => $c];
}

/** Les paires d'une période : [alertes | null, réponse]. */
function caiControleLu(string $du, string $au, array $f = []): array
{
    [$d, $r] = achLire('/panel/sales-anomalies?' . http_build_query(['date_from' => $du, 'date_to' => $au] + $f), 30);
    if ($d === null) { return [null, $r]; }
    return [array_values(array_filter(array_map(caiAlerte(...), caiAlertes($d)), static fn ($a) => $a['id'] > 0)), $r];
}

/** GET /dashboard/caisse/controle?du=&au= — les paires de tickets semblables, avec l'heure et le montant des deux tickets. */
function ep_caisse_controle(int $shop): array
{
    @set_time_limit(60);
    $p = caiPeriode($_GET['du'] ?? '', $_GET['au'] ?? '', date('Y-m-d'));
    if ($p === null) { http_response_code(400); return ['error' => 'une période de ' . CAI_JOURS_MAX . ' jours au plus']; }
    [$du, $au] = $p;
    if (!caiMagasin()) {
        return ['ok' => false, 'refus' => true, 'magasin' => false, 'texte' => 'Le Contrôle ne répond qu’au compte TF Buddy du magasin : connectez-le (téléphone, PIN, code SMS).'];
    }
    // Le jeton d'un autre magasin aurait rendu ses paires sous le nom de celui-ci : il est refusé avant toute lecture.
    if (($x = tfaBonMagasin($shop, 'le Contrôle')) !== null) { return $x; }
    [$A, $r] = caiControleLu($du, $au);
    if ($A === null) { return achIllisible($r, 'le Contrôle'); }
    // L'heure, le numéro du jour et le montant des deux tickets : la liste des tickets de chaque jour des paires.
    // (`joursSansDetail`) et l'écran le dit.
    $jours = array_values(array_unique(array_filter(array_column($A, 'jour'))));
    rsort($jours);
    $sansDetail = max(0, count($jours) - 14);
    $jours = array_slice($jours, 0, 14);
    $T = [];
    if ($jours !== []) {
        $P = achParallele(array_combine($jours, array_map(static fn ($j) => '/shops/' . $shop . '/transactions?date=' . $j, $jours)), 30);
        foreach ($P as $L) {
            foreach (caiRanger(array_values(array_filter(array_map(caiTicket(...), achListe($L)), static fn ($t) => $t['id'] > 0))) as $t) {
                $T[$t['id']] = ['n' => $t['n'], 'h' => $t['h'], 'total' => $t['total'], 'caisse' => $t['caisse']];
            }
        }
    }
    foreach ($A as &$a) { $a['t1'] += $T[$a['t1']['id']] ?? []; $a['t2'] += $T[$a['t2']['id']] ?? []; }
    unset($a);
    usort($A, static fn ($x, $y) => [$y['jour'], $x['t1']['h'] ?? '', $x['id']] <=> [$x['jour'], $y['t1']['h'] ?? '', $y['id']]);
    return ['ok' => true, 'du' => $du, 'au' => $au, 'paires' => $A, 'nouvelles' => count(array_filter($A, static fn ($a) => $a['statut'] === 'NEW')),
        'paiementDifferent' => count(array_filter($A, static fn ($a) => $a['paiementDifferent'])), 'joursSansDetail' => $sansDetail, 'magasin' => true];
}

/** GET /dashboard/caisse/compte — les paires à vérifier des 30 derniers jours (le rail) ; rien sans le compte du magasin. */
function ep_caisse_compte(int $shop): array
{
    if (!caiMagasin()) { return ['ok' => true, 'aVerifier' => null]; }
    if (tfaBonMagasin($shop, 'le Contrôle') !== null) { http_response_code(200); return ['ok' => true, 'aVerifier' => null]; }
    [$A] = caiControleLu(date('Y-m-d', strtotime('-29 days')), date('Y-m-d'), ['status' => 'NEW']);
    return ['ok' => true, 'aVerifier' => $A === null ? null : count(array_filter($A, static fn ($a) => $a['statut'] === 'NEW'))];
}

/** POST /dashboard/caisse/{action}. */
function wr_caisse(string $action): array
{
    $b = body();
    $shop = achShop($b);
    if ($shop <= 0) { return achMauvaisShop(); }
    $mal = static function (string $m): array { http_response_code(400); return ['error' => $m]; };
    $emp = achEmploye();
    @set_time_limit(60);
    $id = (int) ($b['id'] ?? 0);
    switch ($action) {
        case 'rattacher':
        case 'facture':
        case 'remarque': {
            if ($id <= 0) { return $mal('ticket manquant'); }
            $quoi = ['rattacher' => 'rattacher ce ticket à un client', 'facture' => 'changer « facture requise »', 'remarque' => 'noter une remarque'][$action];
            if ($emp === null) { return achSansMagasin($quoi); }
            if (($x = tfaBonMagasin($shop, $quoi)) !== null) { return $x; }
            [$o, $r] = caiTicketBrut($shop, $id, false);
            if ($o === null) { return $r['code'] >= 200 && $r['code'] < 300 ? caiPasAMoi('Ce ticket n’est pas celui du magasin.') : achEchec($r, 'la lecture du ticket'); }
            if ($action !== 'remarque' && (int) ($o['id_invoice'] ?? 0) > 0) { http_response_code(409); return ['error' => 'Ce ticket est déjà facturé : son client et sa facture ne changent plus.']; }
            if ($action === 'rattacher') {
                $cl = (int) ($b['client'] ?? 0);
                if ($cl < 0) { return $mal('client inconnu'); }
                if ($cl > 0) {
                    $connu = static fn (bool $frais) => isset((pclListe($shop, 'b2b', $frais) ?? [])[$cl]) || isset((pclListe($shop, 'b2c', $frais) ?? [])[$cl]);
                    if (!$connu(false) && !$connu(true)) { return $mal('ce client n’est pas un client du magasin'); }
                }
                // Sans client, « facture requise » tombe d'abord : un ticket à facturer n'est jamais laissé sans client.
                $wbi = array_key_exists('facture', $b) ? (!empty($b['facture']) && $cl > 0 ? 1 : 0) : null;
                if ($wbi !== null && $wbi === (empty($o['will_be_invoiced']) ? 0 : 1)) { $wbi = null; }
                $envois = $cl > 0 ? array_merge([['id_client' => $cl]], $wbi !== null ? [['will_be_invoiced' => $wbi]] : [])
                    : array_merge($wbi !== null ? [['will_be_invoiced' => 0]] : [], [['id_client' => null]]);
            } elseif ($action === 'facture') {
                if (!empty($b['facture']) && (int) ($o['id_client'] ?? 0) <= 0) { return $mal('rattachez d’abord le ticket à un client'); }
                $envois = [['will_be_invoiced' => !empty($b['facture']) ? 1 : 0]];
            } else {
                $envois = [['remark' => achTxt($b['remarque'] ?? '', 255)]];
            }
            $fait = [];
            foreach ($envois as $corps) {
                [$ok, $r] = tfaEcrireMagasin('PATCH', '/transactions/' . $id, $corps);
                if (!$ok) {
                    $e = tfaEchecMagasin($r, $quoi, CAI_ERREURS);
                    if ($fait === []) { return $e; }
                    // La première écriture est faite, la seconde non : le dire, sans la rejouer.
                    tfaJournal('caisse', $shop, $action . ' ticket ' . $id . ' ' . json_encode(array_merge(...$fait), JSON_UNESCAPED_UNICODE) . ' (en partie)');
                    $deja = array_key_exists('id_client', $fait[0]) ? 'Le ticket est rattaché à son client ; « facture requise » n’a pas changé. ' : '« Facture requise » est retirée ; le ticket garde son client. ';
                    return array_merge($e, ['error' => $deja . ($e['error'] ?? ''), 'relire' => true]);
                }
                $fait[] = $corps;
            }
            $corps = array_merge(...$fait);
            tfaJournal('caisse', $shop, $action . ' ticket ' . $id . ' ' . json_encode($corps, JSON_UNESCAPED_UNICODE));
            [$o2] = caiTicketBrut($shop, $id, false);
            return ['ok' => true, 'ticket' => caiTicket($o2 ?? array_merge($o, $corps))];
        }
        case 'corriger': {
            if ($id <= 0) { return $mal('ticket manquant'); }
            $motif = achTxt($b['motif'] ?? '', 500);
            if (mb_strlen($motif) < 3) { return $mal('le motif est obligatoire'); }
            $rb = (int) ($b['rembourse'] ?? 0);
            if (!in_array($rb, CAI_REMBOURSEMENTS, true)) { return $mal('rembourser en espèces, carte ou webshop'); }
            $disp = strtoupper((string) ($b['produit'] ?? 'WASTE'));
            if (!in_array($disp, CAI_DISPOSITIONS, true)) { return $mal('ce que devient le produit est inconnu'); }
            if ($emp === null) { return achSansMagasin('corriger un ticket'); }
            if (($x = tfaBonMagasin($shop, 'corriger un ticket')) !== null) { return $x; }
            [$o, $r] = caiTicketBrut($shop, $id, false);
            if ($o === null) { return $r['code'] >= 200 && $r['code'] < 300 ? caiPasAMoi('Ce ticket n’est pas celui du magasin.') : achEchec($r, 'la lecture du ticket'); }
            [$d, $r] = achLire('/transactions/' . $id . '/correction-state', 20);
            $e = achObjet($d);
            if ($e === null) { return achEchec($r, 'la lecture de ce qui reste à rendre'); }
            $etat = caiEtat($e);
            if ($etat['bloque'] !== null) { http_response_code(409); return ['error' => 'Ce ticket ne se corrige pas ici : ' . $etat['bloque'] . '.', 'relire' => true]; }
            [$items, $err] = caiCorrectionItems($etat, is_array($b['lignes'] ?? null) ? $b['lignes'] : [], is_array($b['offerts'] ?? null) ? $b['offerts'] : []);
            if ($err !== null) { return $mal($err); }
            $corps = ['reason' => $motif, 'id_refund_payment_type' => $rb, 'disposition' => $disp, 'idempotency_key' => caiCle($b['cle'] ?? ''), 'items' => $items];
            [$ok, $r] = tfaEcrireMagasin('POST', '/transactions/' . $id . '/corrections', $corps);
            if (!$ok) { return tfaEchecMagasin($r, 'cette correction', CAI_ERREURS); }
            $c = achObjet($r['corps'] ?? null) ?? [];
            $h = is_array($c['header'] ?? null) ? $c['header'] : $c;
            tfaJournal('caisse', $shop, 'correction du ticket ' . $id . ' (' . count($items) . ' ligne(s), ' . caiPaiement($rb) . ') : ' . $motif);
            return ['ok' => true, 'correction' => ['id' => (int) ($h['id'] ?? $h['id_sales_correction'] ?? 0), 'numero' => (string) ($h['correction_number'] ?? '')],
                'montant' => caiValeur($etat, $items)];
        }
        case 'annuler': {
            if ($id <= 0) { return $mal('correction manquante'); }
            $motif = achTxt($b['motif'] ?? '', 500);
            if (mb_strlen($motif) < 3) { return $mal('le motif est obligatoire'); }
            if ($emp === null) { return achSansMagasin('annuler une correction'); }
            if (($x = tfaBonMagasin($shop, 'annuler une correction')) !== null) { return $x; }
            [$c, $r] = caiCorrectionLue($shop, $id);
            if ($c === null) { return !empty($r['autre']) ? caiPasAMoi('Cette correction n’est pas celle du magasin.') : achEchec($r, 'la lecture de la correction'); }
            if ($c['statut'] !== 'reglee') { http_response_code(409); return ['error' => 'Cette correction est déjà annulée.', 'relire' => true]; }
            [$ok, $r] = tfaEcrireMagasin('POST', '/sales-corrections/' . $id . '/cancel', ['reason' => $motif]);
            if (!$ok) { return tfaEchecMagasin($r, 'l’annulation de cette correction', CAI_ERREURS); }
            tfaJournal('caisse', $shop, 'correction ' . ($c['numero'] ?: $id) . ' annulée : ' . $motif);
            return ['ok' => true, 'numero' => $c['numero']];
        }
        case 'analyser': {
            $p = caiPeriode($b['du'] ?? '', $b['au'] ?? '', date('Y-m-d'));
            if ($p === null) { return $mal('une période de ' . CAI_JOURS_MAX . ' jours au plus'); }
            $fen = (int) ($b['fenetre'] ?? 3);
            if ($fen < 1 || $fen > 60) { return $mal('une fenêtre de 1 à 60 minutes'); }
            if ($emp === null) { return achSansMagasin('lancer l’analyse'); }
            if (($x = tfaBonMagasin($shop, 'lancer l’analyse')) !== null) { return $x; }
            [$ok, $r] = tfaEcrireMagasin('POST', '/panel/sales-anomalies/detect', ['date_from' => $p[0], 'date_to' => $p[1], 'window_minutes' => $fen, 'dry_run' => false], 90);
            if (!$ok) { return tfaEchecMagasin($r, 'l’analyse'); }
            $c = is_array($r['corps'] ?? null) ? $r['corps'] : [];
            $s = $c['data']['data']['summary'] ?? $c['data']['summary'] ?? $c['summary'] ?? [];
            tfaJournal('caisse', $shop, 'analyse du Contrôle du ' . $p[0] . ' au ' . $p[1] . ' (' . $fen . ' min)');
            return ['ok' => true, 'du' => $p[0], 'au' => $p[1], 'trouvees' => (int) ($s['detected'] ?? 0), 'nouvelles' => (int) ($s['created'] ?? 0),
                'dejaVues' => (int) ($s['duplicates_skipped'] ?? 0), 'comparees' => (int) ($s['pairs_evaluated'] ?? 0)];
        }
        case 'statut': {
            if ($id <= 0) { return $mal('paire manquante'); }
            $st = strtoupper((string) ($b['statut'] ?? ''));
            if (!in_array($st, CAI_STATUTS, true)) { return $mal('statut inconnu'); }
            if ($emp === null) { return achSansMagasin('changer le statut d’une paire'); }
            if (($x = tfaBonMagasin($shop, 'changer le statut d’une paire')) !== null) { return $x; }
            [$ok, $r] = tfaEcrireMagasin('PATCH', '/panel/sales-anomalies/' . $id . '/status', ['status' => $st]);
            if (!$ok) { return tfaEchecMagasin($r, 'ce statut'); }
            tfaJournal('caisse', $shop, 'paire ' . $id . ' : ' . $st);
            return ['ok' => true, 'id' => $id, 'statut' => $st];
        }
    }
    http_response_code(404);
    return ['error' => 'action inconnue'];
}

function caiRoute(string $method, string $path): ?array
{
    if (!str_starts_with($path, '/dashboard/caisse/')) { return null; }
    if ($method === 'GET' && preg_match('#^/dashboard/caisse/(tickets|ticket|a-corriger|clients|corrections|correction|controle|compte)$#', $path, $m)) {
        $shop = achShop();
        if ($shop <= 0) { return achMauvaisShop(); }
        return match ($m[1]) {
            'tickets' => ep_caisse_tickets($shop), 'ticket' => ep_caisse_ticket($shop), 'a-corriger' => ep_caisse_a_corriger($shop),
            'clients' => ep_caisse_clients($shop), 'corrections' => ep_caisse_corrections($shop), 'correction' => ep_caisse_correction($shop),
            'controle' => ep_caisse_controle($shop), 'compte' => ep_caisse_compte($shop),
        };
    }
    if ($method === 'POST' && preg_match('#^/dashboard/caisse/(rattacher|facture|remarque|corriger|annuler|analyser|statut)$#', $path, $m)) {
        return wr_caisse($m[1]);
    }
    http_response_code(404);
    return ['error' => 'route inconnue'];
}
