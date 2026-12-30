<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;
use DateTimeZone;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/preparation_tfb.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** `id_order_status` de TF Buddy → [clé, texte] : les passages et le journal ; l'état montré vient de cmdEtat. */
const PRP_ETATS = [1 => ['nouvelle', 'à préparer'], 5 => ['production', 'en production'], 2 => ['prete', 'prête'], 3 => ['remise', 'remise'], 4 => ['nonretiree', 'pas retirée']];

/** Les passages que TF Buddy permet (`preparation-status`). */
const PRP_PASSAGES = ['1>5', '5>2', '2>5', '5>1'];

const PRP_PAIEMENTS = ['shop' => 'au retrait', 'pay_at_pickup' => 'au retrait', 'company_invoice' => 'sur facture', 'online' => 'en ligne', 'stripe' => 'en ligne'];

const PRP_MAX_LIGNES = 80;

function prpN($v): ?float { return is_numeric($v) ? round((float) $v, 4) : null; }

/** Une date et heure de retrait (« 2026-12-03 11:30:00 ») → « 2026-12-03 11:30 », sinon null. */
function prpRetrait($v): ?string
{
    $v = trim(is_scalar($v) ? (string) $v : '');
    if (!preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/', $v, $m)) { return null; }
    return achDate($m[1]) !== null ? $m[1] . ' ' . $m[2] : null;
}

/** Une ligne d'une commande. */
function prpLigne(array $p): array
{
    $opt = [];
    foreach ((array) ($p['options'] ?? []) as $o) {
        if (!is_array($o)) { continue; }
        $n = pclTexte($o['name'] ?? ''); $v = pclTexte($o['value'] ?? '');
        if ($n !== '' || $v !== '') { $opt[] = $n . ($v !== '' ? ' : ' . $v : ''); }
    }
    $piece = !array_key_exists('is_piece_based', $p) || !empty($p['is_piece_based']);
    $portion = pclTexte($p['product_portion_label'] ?? $p['portion_label'] ?? $p['product_portion_type'] ?? '');
    return ['id' => (int) ($p['id'] ?? 0) ?: null, 'produit' => (int) ($p['id_product'] ?? 0), 'portionId' => (int) ($p['id_product_portion'] ?? 0) ?: null,
        'portion' => $portion !== '' ? prpPortion($portion) : null, 'nom' => pclTexte($p['name'] ?? $p['product_name'] ?? '') ?: 'produit n° ' . (int) ($p['id_product'] ?? 0),
        'quantite' => prpN($p['quantity'] ?? null) ?? 0.0, 'piece' => $piece, 'poids' => is_numeric($p['weight_grams'] ?? null) ? (int) round((float) $p['weight_grams']) : null,
        ...(!empty($p['composition_snapshot']) ? ['composition' => array_column($p['composition_snapshot'], 'id_product')] : []),
        'options' => $opt, 'note' => pclTexte($p['note'] ?? '') ?: null, 'prix' => prpN($p['unit_gross_price'] ?? null), 'remise' => prpN($p['item_discount_value'] ?? null) ?? 0.0,
        'montant' => prpN($p['total_gross_value_after_discount'] ?? null), 'tva' => prpN($p['item_tax_perc'] ?? null),
        'tvaMontant' => prpN($p['total_tax_value_after_discount'] ?? null),
        'portionType' => pclTexte($p['product_portion_type'] ?? '') ?: null, 'poidsBrut' => is_numeric($p['weight'] ?? null) ? (float) $p['weight'] : null];
}

/** Le nom d'une portion de TF Buddy, en français. */
function prpPortion(string $t): string
{
    return ['ONE_HALF' => '1/2', 'ONE_QUARTER' => '1/4', 'ONE_THIRD' => '1/3', 'ONE_SIXTH' => '1/6', 'ONE_EIGHTH' => '1/8', 'THREE_QUARTERS' => '3/4', 'TWO_THIRDS' => '2/3', 'WHOLE' => 'entier', 'WEIGHT' => 'au poids',
        'SLICE' => 'part', 'PIECE' => 'pièce'][strtoupper($t)] ?? $t;
}

/** Une adresse de TF Buddy (rue, numéro, code postal, ville) en une ligne. */
function prpAdresse($a): ?string
{
    if (!is_array($a)) { return null; }
    $t = trim(implode(' ', array_filter([pclTexte($a['street'] ?? ''), pclTexte($a['street_number'] ?? ''), pclTexte($a['postal_code'] ?? $a['zip'] ?? ''), pclTexte($a['city'] ?? '')])));
    return $t !== '' ? $t : null;
}

/**
 * Le fil d'une commande : ce qui lui est arrivé, dans l'ordre, et par qui. Une étape que TF Buddy n'horodate pas n'y
 * figure pas, sauf celle où la commande se trouve, qui ferme le fil sans heure. TF Buddy ne nomme l'employé que pour la
 * prise et la remise (`accepting_employee_display_name`, `issuing_employee_display_name`) : ailleurs le fil dit « — »
 * plutôt que d'inventer un nom. Le jour où il enverra l'heure de la mise en production et l'employé de chaque passage,
 * les lignes se rempliront d'elles-mêmes, sans rien changer ici.
 * → [['quand' => « AAAA-MM-JJ HH:MM » | null, 'quoi', 'par' => nom | null, 'note' => texte | null], …].
 */
function prpFil(array $o, array $d, string $canal, string $etat, bool $livree): array
{
    $nom = static fn ($v): ?string => pclTexte($v) ?: null;
    $F = [];
    $prise = prpRetrait($o['accepting_timestamp'] ?? null) ?? prpRetrait($d['created_at'] ?? null);
    if ($prise !== null) {
        $F[] = ['quand' => $prise, 'quoi' => $canal === 'webshop' ? 'Commande reçue du webshop' : 'Prise au comptoir',
            // Une commande du web porte le compte par défaut du magasin : personne ne l'a prise.
            'par' => $canal === 'webshop' ? null : $nom($o['accepting_employee_display_name'] ?? null), 'note' => null];
    }
    foreach (['production_started_at', 'in_production_timestamp', 'production_timestamp'] as $cle) {
        if (($t = prpRetrait($o[$cle] ?? null)) !== null) {
            $F[] = ['quand' => $t, 'quoi' => 'Mise en production', 'par' => $nom($o['production_employee_display_name'] ?? null), 'note' => null];
            break;
        }
    }
    if (($t = prpRetrait($o['completion_timestamp'] ?? null)) !== null) {
        $F[] = ['quand' => $t, 'quoi' => 'Prête', 'par' => $nom($o['completion_employee_display_name'] ?? null), 'note' => null];
    }
    if (($t = prpRetrait($o['issuing_timestamp'] ?? null)) !== null) {
        $F[] = ['quand' => $t, 'quoi' => $livree ? 'Livrée' : 'Remise', 'par' => $nom($o['issuing_employee_display_name'] ?? null), 'note' => null];
    }
    usort($F, static fn ($a, $b) => $a['quand'] <=> $b['quand']);
    if (($o['non_collection_id_reason'] ?? null) !== null) {
        $F[] = ['quand' => null, 'quoi' => 'Pas retirée', 'par' => null, 'note' => $nom($o['non_collection_comment'] ?? null)];
    }
    // La commande en est là, et personne ne l'a horodaté (une remise déduite de l'encaissement, une production que TF
    // Buddy ne date pas) : le fil se ferme sur son état, sans heure.
    $ici = ['production' => 'En production', 'prete' => 'Prête', 'remise' => $livree ? 'Livrée' : 'Remise', 'nonretiree' => 'Pas retirée'][$etat] ?? null;
    if ($ici !== null && !in_array($ici, array_column($F, 'quoi'), true)) {
        $F[] = ['quand' => null, 'quoi' => $ici, 'par' => null, 'note' => null];
    }
    return $F;
}

/** Une commande de TF Buddy, mise en forme ; null si elle n'est pas de ce magasin. `$now` : « AAAA-MM-JJ HH:MM ». */
function prpCommande(array $o, int $shop, ?string $now = null): ?array
{
    $id = (int) ($o['id'] ?? 0);
    if ($id <= 0 || (int) ($o['id_shop'] ?? $shop) !== $shop) { return null; }
    $d = is_array($o['order_details'] ?? null) ? $o['order_details'] : [];
    $st = (int) ($o['id_order_status'] ?? 0);
    $canal = ($o['channel'] ?? 'internal') === 'webshop' ? 'webshop' : 'magasin';
    $methode = pclTexte($d['payment']['method'] ?? $o['webshop_payment_method'] ?? '');
    $pStatut = pclTexte($d['payment']['status'] ?? $o['webshop_payment_status'] ?? '');
    $retraitLu = prpRetrait($o['pick_up_datetime'] ?? null);
    $mode = pclTexte($d['fulfilment']['mode'] ?? $o['webshop_fulfilment_mode'] ?? '');
    $E = cmdEtat($o, $retraitLu ?? '', $now ?? cmdEtatMaintenant(), $mode === 'delivery');
    $attente = $E['etat'] === 'attente';
    $ctx = is_array($d['shopping_context'] ?? null) ? $d['shopping_context'] : [];
    $payeur = is_array($d['payer'] ?? null) && ($d['payer']['mode'] ?? 'person') === 'company' ? (pclTexte($d['payer']['name'] ?? '') ?: null) : null;
    $cu = is_array($d['customer'] ?? null) ? $d['customer'] : [];
    $retrait = $retraitLu;
    $ticket = (int) ($d['transaction']['id'] ?? $o['id_transaction'] ?? 0) ?: null;
    $L = array_values(array_map(prpLigne(...), array_filter((array) ($o['products'] ?? []), 'is_array')));
    $montant = prpN($o['total_value'] ?? null) ?? round(array_sum(array_map(static fn ($l) => $l['montant'] ?? 0, $L)), 2);
    // source d'achat, le n° du ticket, les totaux et la remise (sa source, le bon d'achat). Des textes et des nombres.
    $py = is_array($d['payer'] ?? null) ? $d['payer'] : [];
    $tt = is_array($d['totals'] ?? null) ? $d['totals'] : [];
    $rm = is_array($d['discount'] ?? null) ? $d['discount'] : [];
    $srcRemise = ['office_offer' => 'offre du bureau', 'voucher' => 'bon d’achat', 'personal' => 'remise personnelle', 'personal_discount' => 'remise personnelle', 'b2b' => 'remise B2B', 'b2b_web_discount' => 'remise B2B'];
    return ['id' => $id, 'statut' => $st, 'etat' => $E['etat'], 'etatTexte' => $E['texte'], 'ton' => $E['ton'], 'aPreparer' => $E['aPreparer'], 'retard' => $E['retard'], 'canal' => $canal, 'ref' => pclTexte($o['webshop_reference'] ?? '') ?: null,
        'client' => pclTexte($cu['name'] ?? '') ?: (pclTexte($o['client_name'] ?? '') ?: 'client sans nom'), 'clientId' => (int) ($o['id_client'] ?? 0) ?: null,
        'payeur' => $payeur, 'tva' => $payeur !== null ? (pclTexte($d['payer']['tax_number'] ?? '') ?: null) : null,
        'bureau' => !empty($ctx['office_id']) ? (pclTexte($ctx['office_name'] ?? '') ?: 'bureau n° ' . (int) $ctx['office_id']) : null,
        'offre' => !empty($ctx['offer_id']) ? (pclTexte($ctx['offer_name'] ?? '') ?: 'offre n° ' . (int) $ctx['offer_id']) : null,
        'retrait' => $retrait, 'heure' => $retrait !== null ? substr($retrait, 11, 5) : null, 'montant' => $montant,
        'paiement' => PRP_PAIEMENTS[$methode] ?? null, 'attente' => $attente, 'payee' => $ticket !== null, 'ticket' => $ticket,
        'facture' => (int) ($d['invoice']['id'] ?? 0) ?: null, 'bon' => pclTexte($d['po_number'] ?? $o['po_hash'] ?? '') ?: null,
        'commentaire' => pclTexte($o['comment'] ?? '') ?: null, 'cree' => prpRetrait($d['created_at'] ?? null),
        'fil' => prpFil($o, $d, $canal, $E['etat'], $mode === 'delivery'),
        'contact' => ['email' => pclTexte($cu['email'] ?? '') ?: null, 'tel' => pclTexte($cu['phone'] ?? '') ?: null, 'adresse' => prpAdresse($cu['address'] ?? null)],
        'payeurContact' => $payeur !== null ? ['email' => pclTexte($py['email'] ?? '') ?: null, 'adresse' => prpAdresse($py['address'] ?? null)] : null,
        'source' => ['standard' => 'commande ordinaire', 'office_catalog' => 'catalogue du bureau', 'office_offer' => 'offre du bureau'][pclTexte($ctx['mode'] ?? '')] ?? null,
        'ticketN' => pclTexte($d['transaction']['ticket_key'] ?? '') ?: null,
        'totaux' => ['net' => prpN($tt['net'] ?? null), 'tva' => prpN($tt['tax'] ?? null), 'remise' => prpN($tt['discount'] ?? null),
            'remiseSource' => $srcRemise[strtolower(pclTexte($rm['source'] ?? ''))] ?? null, 'bonAchat' => pclTexte($rm['voucher_code'] ?? '') ?: null],
        'livraison' => ['mode' => $mode === 'delivery' ? 'livraison' : ($mode === 'collect' ? 'retrait' : null), 'creneau' => pclTexte($d['fulfilment']['slot_label'] ?? '') ?: null,
            'adresse' => prpAdresse($d['fulfilment']['address'] ?? null)],
        'lignes' => $L, 'modifiable' => $canal === 'magasin' && in_array($st, [1, 5], true) && $E['aPreparer']];
}

/** Le résumé : chaque état, ce qui reste à préparer (cmdEtatAPreparer, le calcul de la Liste et du rail). Un paiement en
 *  ligne en attente ne compte pas comme une commande. */
function prpResume(array $C): array
{
    $r = ['commandes' => 0, 'nouvelle' => 0, 'production' => 0, 'prete' => 0, 'remise' => 0, 'nonretiree' => 0, 'attente' => 0, 'inconnu' => 0, 'aPreparer' => cmdEtatAPreparer($C), 'montant' => 0.0];
    foreach ($C as $c) {
        $r[$c['etat']] = ($r[$c['etat']] ?? 0) + 1;
        if ($c['etat'] === 'attente') { continue; }
        $r['commandes']++;
        $r['montant'] += (float) $c['montant'];
    }
    $r['montant'] = round($r['montant'], 2);
    return $r;
}

/**
 * « À produire » : les lignes des commandes à préparer (la règle commune),
 * additionnées par produit, portion, options et poids. Une commande encaissée l'heure passée (remise pour la règle) n'y
 * est plus, même si TF Buddy la garde dans sa propre liste.
 */
function prpAProduireDe(array $C): array
{
    $P = [];
    foreach ($C as $c) {
        if (empty($c['aPreparer'])) { continue; }
        foreach ($c['lignes'] as $l) {
            $k = $l['produit'] . '|' . $l['portion'] . '|' . $l['poids'] . '|' . implode('·', $l['options']) . '|' . implode(',', $l['composition'] ?? []);
            $P[$k] ??= ['produit' => $l['produit'], 'nom' => $l['nom'], 'portion' => $l['portion'], 'quantite' => 0.0, 'piece' => $l['piece'], 'poids' => $l['poids'], 'options' => $l['options']];
            $P[$k]['quantite'] = round($P[$k]['quantite'] + $l['quantite'], 4);
        }
    }
    $P = array_values($P);
    usort($P, static fn ($a, $b) => strcoll(mb_strtolower($a['nom']), mb_strtolower($b['nom'])) ?: strcmp((string) $a['portion'], (string) $b['portion']));
    return $P;
}

/** La journée lue (`franchise/dashboard?date=`) : [journée | null, réponse]. */
function prpJourLu(int $shop, string $date): array
{
    [$d, $r] = achLire('/panel/shops/' . $shop . '/franchise/dashboard?date=' . $date, 40);
    $o = is_array($d) && isset($d['orders']) ? $d : (is_array($d['data'] ?? null) ? $d['data'] : null);
    if (!is_array($o) || !is_array($o['orders'] ?? null)) { return [null, $r + ['refus' => $r['refus'] ?? false]]; }
    if (isset($o['date']) && $o['date'] !== $date) { return [null, ['code' => 502, 'corps' => null, 'refus' => false]]; }
    $C = [];
    $now = cmdEtatMaintenant();
    foreach ($o['orders'] as $x) { if (is_array($x) && ($c = prpCommande($x, $shop, $now)) !== null) { $C[] = $c; } }
    usort($C, static fn ($a, $b) => [$a['retrait'] ?? '9', $a['id']] <=> [$b['retrait'] ?? '9', $b['id']]);
    // À préparer et à produire : la règle commune (cmdEtat), plus les listes de TF Buddy (`preparation_orders`, `production`).
    $prep = array_values(array_map(static fn ($c) => $c['id'], array_filter($C, static fn ($c) => $c['aPreparer'])));
    $P = prpAProduireDe($C);
    $s = is_array($o['settings'] ?? null) ? $o['settings'] : [];
    $T = [];
    foreach ((array) ($o['delivery']['routes'] ?? []) as $t) {
        if (!is_array($t) || (int) ($t['id'] ?? 0) <= 0) { continue; }
        $B = [];
        foreach ((array) ($t['sites'] ?? []) as $si) {
            foreach ((array) ($si['offices'] ?? []) as $of) {
                if (!is_array($of)) { continue; }
                $B[] = ['id' => (int) ($of['id'] ?? 0) ?: null, 'site' => (int) ($of['site_id'] ?? $si['id'] ?? 0) ?: null, 'nom' => pclTexte($of['name'] ?? '') ?: 'bureau',
                    'adresse' => pclTexte($of['address'] ?? '') ?: null, 'n' => count((array) ($of['orders'] ?? []))];
            }
        }
        $T[] = ['id' => (int) $t['id'], 'nom' => pclTexte($t['name'] ?? '') ?: 'tournée n° ' . (int) $t['id'], 'depart' => substr(pclTexte($t['start_time'] ?? ''), 0, 5) ?: null,
            'n' => (int) ($t['order_count'] ?? array_sum(array_column($B, 'n'))), 'bureaux' => $B];
    }
    return [['date' => $date, 'commandes' => $C, 'resume' => prpResume($C), 'production' => $P, 'aPreparerIds' => $prep,
        'reglages' => ['configure' => !empty($s['configured']), 'heure' => substr(pclTexte($s['cutoff_time'] ?? ''), 0, 5) ?: null,
            'fuseau' => pclTexte($s['timezone'] ?? '') ?: 'Europe/Brussels', 'version' => (int) ($s['version'] ?? 0), 'passee' => !empty($s['cutoff_passed'])],
        'tournees' => $T, 'aPlacer' => count((array) ($o['delivery']['unassigned'] ?? [])), 'invalides' => (int) ($o['delivery']['invalid_assignments'] ?? 0)], $r];
}

/** Le catalogue du jour de retrait (`products/available?include=portions`) : [clé => variante] ; null si TF Buddy ne répond pas. */
function prpCatalogue(int $shop, string $date): ?array
{
    [$d] = achLire('/shops/' . $shop . '/products/available?' . http_build_query(['include' => 'portions', 'date' => $date]), 40);
    if ($d === null) { return null; }
    $V = [];
    foreach (achListe($d) as $p) {
        $id = (int) ($p['id'] ?? 0);
        if ($id <= 0) { continue; }
        $nom = pclTexte($p['name'] ?? '') ?: 'produit n° ' . $id;
        $tva = prpN($p['tax_val_perc'] ?? null) ?? 6.0;
        $piece = (int) ($p['is_piece_based'] ?? 1) === 1 && empty($p['is_divisible']);
        $por = array_values(array_filter((array) ($p['portions'] ?? []), static fn ($v) => is_array($v) && (int) ($v['id'] ?? 0) > 0 && (!isset($v['is_active']) || !empty($v['is_active']))));
        if ($por !== []) {
            foreach ($por as $v) {
                $prix = prpN($v['shop_price'] ?? $v['shop_price_gross'] ?? null);
                if (empty($v['is_ready_for_sale']) || $prix === null || $prix < 0) { continue; }
                $t = pclTexte($v['label'] ?? '') ?: prpPortion(pclTexte($v['portion_type'] ?? ''));
                $V[$id . ':' . (int) $v['id']] = ['cle' => $id . ':' . (int) $v['id'], 'produit' => $id, 'portionId' => (int) $v['id'], 'portionType' => pclTexte($v['portion_type'] ?? '') ?: null,
                    'nom' => $nom, 'portion' => $t, 'categorie' => pclTexte($p['category_name'] ?? '') ?: null, 'prix' => round($prix, 2), 'tva' => $tva, 'piece' => true];
            }
            continue;
        }
        $prix = prpN($p['portion_price'] ?? $p['portion_price_gross'] ?? null);
        if ($prix === null || $prix < 0) { continue; }
        $V[(string) $id] = ['cle' => (string) $id, 'produit' => $id, 'portionId' => null, 'portionType' => null, 'nom' => $nom, 'portion' => null,
            'categorie' => pclTexte($p['category_name'] ?? '') ?: null, 'prix' => round($prix, 2), 'tva' => $tva, 'piece' => $piece];
    }
    uasort($V, static fn ($a, $b) => strcoll(mb_strtolower($a['nom']), mb_strtolower($b['nom'])) ?: strcmp((string) $a['portion'], (string) $b['portion']));
    return $V;
}

/** Une commande à changer, relue et gardée : [commande de l'éditeur | null, erreur | null]. */
function prpGarde(int $shop, int $id): array
{
    if ($id <= 0) { http_response_code(400); return [null, ['error' => 'commande manquante']]; }
    [$d, $r] = achLire('/panel/shops/' . $shop . '/franchise/orders/' . $id, 30);
    $o = is_array($d) && isset($d['id']) ? $d : (is_array($d['data'] ?? null) ? $d['data'] : null);
    if ($o === null) {
        if ((int) ($r['code'] ?? 0) === 404 && empty($r['refus'])) { return [null, caiPasAMoi('Cette commande n’est pas de ce magasin, ou n’est plus à préparer.')]; }
        if ((int) ($r['code'] ?? 0) === 409 && empty($r['refus'])) { http_response_code(409); return [null, ['error' => 'Cette commande n’est plus à préparer : elle ne se change plus ici.', 'relire' => true]]; }
        return [null, achEchec($r, 'la lecture de la commande')];
    }
    $c = prpCommande($o, $shop);
    if ($c === null || $c['id'] !== $id) { return [null, caiPasAMoi('Cette commande n’est pas de ce magasin.')]; }
    if ($c['canal'] === 'webshop') { http_response_code(409); return [null, ['error' => 'Une commande du webshop ne se change pas ici (ses réservations, son créneau et son paiement ne suivraient pas).']]; }
    if (!in_array($c['statut'], [1, 5], true)) { http_response_code(409); return [null, ['error' => 'Cette commande est ' . $c['etatTexte'] . ' : elle ne se change plus.', 'relire' => true]]; }
    [$e, $r2] = achLire('/client-orders/' . $id . '?include=products', 30);
    $e = is_array($e) && isset($e['id']) ? $e : (is_array($e['data'] ?? null) ? $e['data'] : null);
    if ($e === null) { return [null, achEchec($r2, 'la lecture de la commande')]; }
    if ((int) ($e['id_shop'] ?? 0) !== $shop || (int) ($e['id'] ?? 0) !== $id) { return [null, caiPasAMoi('Cette commande n’est pas de ce magasin.')]; }
    $e['_lignes'] = array_values(array_map(prpLigne(...), array_filter((array) ($e['products'] ?? []), 'is_array')));
    $e['_payee'] = ($e['id_transaction'] ?? null) !== null;
    $e['_commande'] = $c;
    return [$e, null];
}

/** GET /dashboard/preparation/jour?date= — les commandes du jour, la production, les tournées, l'heure limite. */
function ep_preparation_jour(int $shop): array
{
    @set_time_limit(60);
    $date = achDate($_GET['date'] ?? '') ?? date('Y-m-d');
    [$J, $r] = prpJourLu($shop, $date);
    if ($J === null) { return achIllisible($r, 'les commandes à préparer'); }
    return ['ok' => true] + $J + ['magasin' => caiMagasin()];
}

/** GET /dashboard/preparation/clients?q= — les clients du magasin (particuliers et entreprises) qui répondent à la recherche. */
function ep_preparation_clients(int $shop): array
{
    $q = achTxt($_GET['q'] ?? '', 80);
    if (mb_strlen($q) < 2) { return ['ok' => true, 'clients' => []]; }
    $out = [];
    foreach (['b2c', 'b2b'] as $type) {
        $L = pclListe($shop, $type);
        if ($L === null) { continue; }
        foreach (array_slice(pclChercher($L, $q), 0, 15) as $c) {
            $out[] = ['id' => $c['id'], 'nom' => $c['nom'], 'type' => $type === 'b2b' ? 'entreprise' : 'particulier', 'tel' => $c['tel'] !== '' ? pclMasqueTel($c['tel']) : null,
                'ville' => $c['ville'] ?: null];
        }
    }
    usort($out, static fn ($a, $b) => strcoll(mb_strtolower($a['nom']), mb_strtolower($b['nom'])));
    return ['ok' => true, 'clients' => array_slice($out, 0, 20)];
}

/** GET /dashboard/preparation/produits?date= — le catalogue du jour de retrait, au prix du magasin. */
function ep_preparation_produits(int $shop): array
{
    $date = achDate($_GET['date'] ?? '') ?? date('Y-m-d');
    $V = prpCatalogue($shop, $date);
    if ($V === null) { return ['ok' => false, 'refus' => false, 'motif' => 'TF Buddy ne rend pas les produits en vente ce jour-là.']; }
    return ['ok' => true, 'date' => $date, 'produits' => array_values($V)];
}

/** GET /dashboard/preparation/commande?id= — une commande du magasin à modifier (ses lignes, avec leur identifiant). */
function ep_preparation_commande(int $shop): array
{
    [$e, $err] = prpGarde($shop, (int) ($_GET['id'] ?? 0));
    if ($err !== null) { return $err; }
    return ['ok' => true, 'commande' => $e['_commande'], 'lignes' => $e['_lignes'], 'payee' => $e['_payee'],
        'retrait' => prpRetrait($e['pick_up_datetime'] ?? null), 'commentaire' => pclTexte($e['comment'] ?? '') ?: '', 'bon' => pclTexte($e['po_hash'] ?? '') ?: ''];
}

/** Le client choisi : un client de ce magasin (particulier ou entreprise) ; [id, nom] ou null. */
function prpClient(int $shop, $id): ?array
{
    $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) { return null; }
    foreach (['b2c', 'b2b'] as $t) { $L = pclListe($shop, $t); if (isset($L[$id])) { return [$id, $L[$id]['nom']]; } }
    return null;
}

/** Un retrait saisi (« 2026-12-04 11:30 ») → « 2026-12-04 11:30:00 », sinon null. */
function prpRetraitSaisi($v): ?string
{
    $v = trim(str_replace('T', ' ', is_scalar($v) ? (string) $v : ''));
    if (!preg_match('/^(\d{4}-\d{2}-\d{2}) ([01]\d|2[0-3]):([0-5]\d)$/', $v, $m) || achDate($m[1]) === null) { return null; }
    return $v . ':00';
}

/** L'heure du magasin, maintenant (« 2026-12-03 14:32 »). */
function prpMaintenant(): string { return (new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels')))->format('Y-m-d H:i'); }

/**
 * Modifier : un retrait déplacé vers un moment passé est refusé, comme à la création ; un retrait inchangé passe, pour qu'une
 * commande d'hier se corrige encore. Les moments : « AAAA-MM-JJ HH:MM ».
 */
function prpRetraitPasse(string $neuf, ?string $avant, string $maintenant): bool
{
    $neuf = substr($neuf, 0, 16);
    return $neuf !== $avant && $neuf < $maintenant;
}

/**
 * Les lignes saisies → les lignes envoyées à TF Buddy. Une ligne nouvelle vient du catalogue du jour (nom, TVA, prix par
 * défaut) ; une ligne qui existe garde son produit et sa portion. [lignes | null, erreur | null].
 */
function prpLignesSaisies($E, ?array $V, array $avant): array
{
    if (!is_array($E) || $E === [] || !array_is_list($E)) { return [null, 'au moins un produit']; }
    if (count($E) > PRP_MAX_LIGNES) { return [null, 'au plus ' . PRP_MAX_LIGNES . ' lignes']; }
    $parId = [];
    foreach ($avant as $l) { if ($l['id'] !== null) { $parId[$l['id']] = $l; } }
    $out = [];
    foreach ($E as $i => $e) {
        if (!is_array($e)) { return [null, 'ligne ' . ($i + 1) . ' illisible']; }
        $lid = (int) ($e['id'] ?? 0);
        if ($lid > 0) {
            $a = $parId[$lid] ?? null;
            if ($a === null) { return [null, 'une ligne n’est pas de cette commande : relisez']; }
            $base = ['id' => $lid, 'id_product' => $a['produit'], 'name' => $a['nom'], 'id_product_portion' => $a['portionId'], 'product_portion_type' => $a['portionType'] ?? null,
                'item_tax_perc' => $a['tva'], 'prix' => $a['prix'] ?? 0.0, 'piece' => $a['piece'], 'weight_grams' => $a['poids'], 'weight' => $a['poidsBrut'] ?? null,
                'remise' => max(0.0, (float) ($a['remise'] ?? 0))];
            unset($parId[$lid]);
        } else {
            $v = $V[(string) ($e['cle'] ?? '')] ?? null;
            if ($v === null) { return [null, 'un produit n’est pas en vente ce jour-là : choisissez-le à nouveau']; }
            $base = ['id_product' => $v['produit'], 'name' => $v['nom'], 'id_product_portion' => $v['portionId'], 'product_portion_type' => $v['portionType'],
                'item_tax_perc' => $v['tva'], 'prix' => $v['prix'], 'piece' => $v['piece'], 'weight_grams' => null, 'weight' => null, 'remise' => 0.0];
        }
        [$q, $err] = prpSaisie($e['quantite'] ?? '', $base['piece']);
        if ($err !== null) { return [null, $base['name'] . ' : ' . $err]; }
        $prix = $base['prix'];
        if (array_key_exists('prix', $e) && $e['prix'] !== null && $e['prix'] !== '') {
            $t = str_replace(',', '.', trim((string) $e['prix']));
            if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $t)) { return [null, $base['name'] . ' : un prix, 0 ou plus, deux décimales au plus']; }
            $prix = (float) $t;
        }
        $sous = round($q * $prix, 2);
        if ($base['remise'] > $sous + 0.001) {
            return [null, $base['name'] . ' : sa remise (' . number_format($base['remise'], 2, ',', ' ') . ' €) dépasse le montant de la ligne ; gardez une quantité ou un prix plus haut'];
        }
        $l = ['id_product' => $base['id_product'], 'name' => $base['name'], 'quantity' => $q, 'unit_gross_price' => round($prix, 2), 'item_tax_perc' => $base['item_tax_perc'],
            'item_discount_value' => round($base['remise'], 2), 'total_gross_value_after_discount' => max(0.0, round($sous - $base['remise'], 2)), 'id_product_portion' => $base['id_product_portion'],
            'product_portion_type' => $base['product_portion_type'], 'weight' => $base['weight'], 'weight_grams' => $base['weight_grams']];
        $out[] = isset($base['id']) ? ['id' => $base['id']] + $l : $l;
    }
    return [$out, null];
}

/** Une quantité saisie : entière pour une pièce, sinon trois décimales au plus ; au-dessus de 0, au plus 9 999. */
function prpSaisie($v, bool $piece): array
{
    $t = str_replace(',', '.', trim(is_scalar($v) ? (string) $v : ''));
    if (preg_match('/^\d+(\.\d+)?$/', $t) && (float) $t > 9999) { return [null, $piece ? '9 999 pièces au plus' : 'une quantité de 9 999 au plus']; }
    if (!preg_match($piece ? '/^\d{1,4}$/' : '/^\d{1,4}(\.\d{1,3})?$/', $t)) { return [null, $piece ? 'un nombre entier de pièces' : 'une quantité, trois décimales au plus']; }
    $q = (float) $t;
    return $q <= 0 ? [null, 'une quantité au-dessus de 0'] : [$q, null];
}

/** POST /dashboard/preparation/{action}. */
function wr_preparation(string $action): array
{
    $b = body();
    $shop = achShop($b);
    if ($shop <= 0) { return achMauvaisShop(); }
    $mal = static function (string $m): array { http_response_code(400); return ['error' => $m]; };
    $emp = achEmploye();
    @set_time_limit(60);
    switch ($action) {
        case 'statut': {
            $id = (int) ($b['id'] ?? 0);
            $de = (int) ($b['de'] ?? 0); $vers = (int) ($b['vers'] ?? 0);
            if ($id <= 0) { return $mal('commande manquante'); }
            if (!in_array($de . '>' . $vers, PRP_PASSAGES, true)) { return $mal('ce passage n’existe pas (nouvelle → en production → prête, un pas en arrière)'); }
            if ($emp === null) { return achSansMagasin('changer l’état d’une commande'); }
            if (($x = tfaBonMagasin($shop, 'changer l’état d’une commande')) !== null) { return $x; }
            [$ok, $r] = tfaEcrireMagasin('POST', '/panel/shops/' . $shop . '/franchise/orders/' . $id . '/preparation-status', ['expected_status' => $de, 'target_status' => $vers]);
            if (!$ok) { return tfaEchecMagasin($r, 'ce changement', [], 'la commande a changé d’état depuis la lecture : relisez.'); }
            tfaJournal('commandes', $shop, 'commande n° ' . $id . ' : ' . PRP_ETATS[$de][1] . ' → ' . PRP_ETATS[$vers][1]);
            return ['ok' => true, 'id' => $id, 'statut' => $vers, 'etat' => PRP_ETATS[$vers][0], 'etatTexte' => PRP_ETATS[$vers][1]];
        }
        case 'creer': {
            $retrait = prpRetraitSaisi($b['retrait'] ?? '');
            if ($retrait === null) { return $mal('le jour et l’heure du retrait'); }
            if (substr($retrait, 0, 16) < prpMaintenant()) { return $mal('le retrait est déjà passé : choisissez un moment à venir'); }
            $comment = achTxt($b['commentaire'] ?? '', 500);
            $bon = achTxt($b['bon'] ?? '', 128);
            if ($emp === null) { return achSansMagasin('créer une commande'); }
            if (($x = tfaBonMagasin($shop, 'créer une commande')) !== null) { return $x; }
            $cl = prpClient($shop, $b['client'] ?? null);
            if ($cl === null) { return $mal('choisissez un client du magasin'); }
            $V = prpCatalogue($shop, substr($retrait, 0, 10));
            if ($V === null) { http_response_code(502); return ['error' => 'TF Buddy ne rend pas les produits en vente ce jour-là : réessayez.']; }
            [$L, $err] = prpLignesSaisies($b['lignes'] ?? null, $V, []);
            if ($err !== null) { return $mal($err); }
            $corps = ['id_shop' => $shop, 'id_accepting_employee' => $emp, 'id_client' => $cl[0], 'pick_up_datetime' => $retrait, 'comment' => $comment,
                'po_hash' => $bon !== '' ? $bon : null, 'products' => $L];
            [$ok, $r] = tfaEcrireMagasin('POST', '/client-orders', $corps, 40);
            if (!$ok) { return tfaEchecMagasin($r, 'cette commande'); }
            $c = $r['corps'] ?? null;
            $nid = (int) (is_array($c) ? ($c['id'] ?? $c['data']['id'] ?? $c['id_order'] ?? 0) : 0) ?: null;
            $tot = round(array_sum(array_column($L, 'total_gross_value_after_discount')), 2);
            tfaJournal('commandes', $shop, 'nouvelle commande' . ($nid ? ' n° ' . $nid : '') . ' pour ' . $cl[1] . ', retrait le ' . dmDate(substr($retrait, 0, 10)) . ' à ' . substr($retrait, 11, 5) . ' (' . count($L) . ' ligne' . (count($L) > 1 ? 's' : '') . ', ' . number_format($tot, 2, ',', ' ') . ' €)');
            return ['ok' => true, 'id' => $nid, 'client' => $cl[1], 'retrait' => substr($retrait, 0, 16), 'montant' => $tot];
        }
        case 'modifier': case 'client': case 'bon': case 'supprimer': {
            $id = (int) ($b['id'] ?? 0);
            if ($id <= 0) { return $mal('commande manquante'); }
            $quoi = $action === 'supprimer' ? 'supprimer une commande' : 'changer une commande';
            if ($emp === null) { return achSansMagasin($quoi); }
            if (($x = tfaBonMagasin($shop, $quoi)) !== null) { return $x; }
            [$e, $err] = prpGarde($shop, $id);
            if ($err !== null) { return $err; }
            if ($action === 'supprimer') {
                if ($e['_payee']) { http_response_code(409); return ['error' => 'Cette commande est payée : elle ne se supprime pas (passez par la caisse).']; }
                [$ok, $r] = tfaEcrireMagasin('DELETE', '/client-orders/' . $id, []);
                if (!$ok) { return tfaEchecMagasin($r, 'cette suppression'); }
                tfaJournal('commandes', $shop, 'commande n° ' . $id . ' de ' . $e['_commande']['client'] . ' supprimée');
                return ['ok' => true, 'id' => $id];
            }
            $corps = [];
            if ($action === 'client') {
                $cl = prpClient($shop, $b['client'] ?? null);
                if ($cl === null) { return $mal('choisissez un client du magasin'); }
                $corps = ['id_client' => $cl[0]];
            } elseif ($action === 'bon') {
                $corps = ['po_hash' => achTxt($b['bon'] ?? '', 128) ?: null];
            } else {
                $retrait = prpRetraitSaisi($b['retrait'] ?? '');
                if ($retrait === null) { return $mal('le jour et l’heure du retrait'); }
                if (prpRetraitPasse($retrait, prpRetrait($e['pick_up_datetime'] ?? null), prpMaintenant())) { return $mal('le retrait est déjà passé : choisissez un moment à venir'); }
                $corps = ['pick_up_datetime' => $retrait, 'comment' => achTxt($b['commentaire'] ?? '', 500)];
                if (array_key_exists('lignes', $b) && $b['lignes'] !== null) {
                    if ($e['_payee']) { http_response_code(409); return ['error' => 'Cette commande est payée : ses lignes ne changent plus (la date et le commentaire, oui).']; }
                    $neuves = array_filter((array) $b['lignes'], static fn ($l) => is_array($l) && (int) ($l['id'] ?? 0) <= 0);
                    $V = $neuves !== [] ? prpCatalogue($shop, substr($retrait, 0, 10)) : [];
                    if ($V === null) { http_response_code(502); return ['error' => 'TF Buddy ne rend pas les produits en vente ce jour-là : réessayez.']; }
                    [$L, $err] = prpLignesSaisies($b['lignes'], $V, $e['_lignes']);
                    if ($err !== null) { return $mal($err); }
                    $corps['products'] = $L;
                }
            }
            [$ok, $r] = tfaEcrireMagasin('PATCH', '/client-orders/' . $id, $corps);
            if (!$ok) { return tfaEchecMagasin($r, 'ce changement'); }
            tfaJournal('commandes', $shop, 'commande n° ' . $id . ' : ' . ['modifier' => 'modifiée', 'client' => 'client changé', 'bon' => 'bon de commande changé'][$action]);
            return ['ok' => true, 'id' => $id];
        }
        case 'reglages': {
            $h = (string) ($b['heure'] ?? '');
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h)) { return $mal('une heure, comme 16:00'); }
            $tz = (string) ($b['fuseau'] ?? 'Europe/Brussels');
            if (!in_array($tz, DateTimeZone::listIdentifiers(), true)) { return $mal('fuseau horaire inconnu'); }
            if (!is_numeric($b['version'] ?? null) || (int) $b['version'] < 0) { return $mal('version manquante : relisez'); }
            if ($emp === null) { return achSansMagasin('changer l’heure limite des commandes'); }
            if (($x = tfaBonMagasin($shop, 'changer l’heure limite des commandes')) !== null) { return $x; }
            [$ok, $r] = tfaEcrireMagasin('POST', '/panel/shops/' . $shop . '/franchise/preparation-settings', ['cutoff_time' => $h, 'timezone' => $tz, 'version' => (int) $b['version']]);
            if (!$ok) { return tfaEchecMagasin($r, 'cette heure limite', [], 'quelqu’un l’a changée depuis la lecture : relisez.'); }
            tfaJournal('commandes', $shop, 'heure limite des commandes : ' . $h . ' (' . $tz . ')');
            return ['ok' => true, 'heure' => $h, 'fuseau' => $tz];
        }
    }
    http_response_code(404);
    return ['error' => 'action inconnue'];
}

function prpRoute(string $method, string $path): ?array
{
    if (!str_starts_with($path, '/dashboard/preparation/')) { return null; }
    if ($method === 'GET' && preg_match('#^/dashboard/preparation/(jour|clients|produits|commande)$#', $path, $m)) {
        $shop = achShop();
        if ($shop <= 0) { return achMauvaisShop(); }
        return match ($m[1]) { 'jour' => ep_preparation_jour($shop), 'clients' => ep_preparation_clients($shop), 'produits' => ep_preparation_produits($shop), 'commande' => ep_preparation_commande($shop) };
    }
    if ($method === 'POST' && preg_match('#^/dashboard/preparation/(statut|creer|modifier|client|bon|supprimer|reglages)$#', $path, $m)) { return wr_preparation($m[1]); }
    http_response_code(404);
    return ['error' => 'route inconnue'];
}
