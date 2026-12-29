<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Ported from the shop dashboard (consultant_BO: consultant/src/invendus.php, marketing/src/canaux_offres.php, panel/src/stats_ventes.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** Le libellé d'un motif du panel. */
function invMotif(?string $m): string
{
    $l = ['expiration' => 'fin de journée', 'damage' => 'casse', 'tasting' => 'dégustation', 'quality' => 'qualité', 'carryover' => 'reporté au lendemain'];
    $m = strtolower(trim((string) $m));
    return $m === '' ? 'sans motif' : ($l[$m] ?? $m);
}

/** Une ligne du panel, normalisée : jamais rien d'autre que le produit. */
function invLigneDe(array $p): ?array
{
    $pid = (int) ($p['id_product'] ?? 0);
    $q = (float) ($p['waste_qty'] ?? 0);
    if ($pid <= 0 || $q <= 0) { return null; }
    return ['pid' => $pid, 'nom' => (string) ($p['product_name'] ?? ''), 'cat' => (string) ($p['category_name'] ?? ''),
        'pieces' => $q, 'coutBrut' => round((float) ($p['recipe_waste_gross'] ?? 0), 2), 'caPerdu' => round((float) ($p['ca_waste_net'] ?? 0), 2),
        'motif' => strtolower(trim((string) ($p['top_reason'] ?? ''))), 'motifN' => (float) ($p['top_reason_count'] ?? 0)];
}

/** La réponse brute du panel → les lignes ; null si ce n'est pas une réponse. */
function invLignesDe(mixed $r): ?array
{
    if (!is_array($r) || !isset($r['products']) || !is_array($r['products'])) { return null; }
    $out = [];
    foreach ($r['products'] as $p) { if (is_array($p) && ($l = invLigneDe($p)) !== null) { $out[] = $l; } }
    return $out;
}

function invChemin(int $sid, string $du, string $au): string
{
    return '/shops/' . $sid . '/products/waste?' . http_build_query(['date_from' => $du, 'date_to' => $au, 'from' => $du, 'to' => $au]);
}

/** Le canal d'une commande : comptoir (précommande au magasin), cc (webshop, retrait), liv (webshop, livraison). */
function coCanal(array $c): string
{
    $fm = strtolower(trim((string) ($c['fulfilment_mode'] ?? $c['fulfillment_mode'] ?? $c['mode'] ?? '')));
    $liv = preg_match('/deliv|livr|ship|office/', $fm) === 1;
    $web = !empty($c['is_webshop']) || $liv;
    if (!$web) { return 'compt'; }
    return $liv ? 'liv' : 'cc';
}

/**
 * L'état lisible d'une commande, dans son canal : celui de l'écran Commandes (cmdEtat), avec « en route » pour une livraison
 * partie. Le ticket d'un paiement en ligne ne dit pas que la commande est remise. `$quand` et `$now` : « AAAA-MM-JJ HH:MM ».
 */
function coStatut(array $c, string $canal, string $quand, string $now): string
{
    $E = cmdEtat($c, $quand, $now, $canal === 'liv');
    if (in_array($E['etat'], ['annulee', 'remise', 'nonretiree'], true)) { return $E['texte']; }
    if (preg_match('/ship|transit|route|out_for/', strtolower((string) ($c['order_status'] ?? ''))) === 1) { return 'en route'; }
    return $E['etat'] === 'production' ? 'en préparation' : $E['texte'];
}

/** Une ligne d'heure normalisée depuis hourly-distribution. */
function svLigneHeure(array $r): ?array
{
    $h = (int) substr((string) ($r['hour_from'] ?? ''), 0, 2);
    if ($h < 0 || $h > 23) { return null; }
    $ca = round((float) ($r['income'] ?? 0), 2);
    // Le coût matière de l'heure : null quand le panel ne le connaît pas (material_cost absent,
    // margin_status COST_INCOMPLETE) — pas zéro, qui ferait une marge de 100 %. Il se recompose
    // ensuite depuis les tickets (svMatiereJour).
    $matConnu = isset($r['material_cost']) && is_numeric($r['material_cost']);
    $mat = $matConnu ? round((float) $r['material_cost'], 2) : null;
    $trav = round((float) ($r['employee_cost'] ?? 0), 2);
    return ['h' => $h, 'tickets' => (int) ($r['transactions_qty'] ?? 0), 'ca' => $ca, 'mat' => $mat, 'matConnu' => $matConnu,
        'trav' => $trav, 'poste' => (int) ($r['employee_qty'] ?? 0),
        'marge' => isset($r['total_margin']) && is_numeric($r['total_margin']) ? round((float) $r['total_margin'], 2) : ($mat !== null ? round($ca - $mat - $trav, 2) : null)];
}
