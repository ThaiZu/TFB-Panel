<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/reclamations_magasin.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** Les statuts du panel qui disent que le fournisseur a décidé (l'ERP pousse ACCEPTED ou REJECTED). */
const RC_DECIDEES = ['ACCEPTED', 'REJECTED', 'RESOLVED', 'CLOSED'];

/**
 * Une réclamation est ouverte tant que le fournisseur ne l'a pas décidée (NEW, IN_REVIEW…). Acceptée, elle est réglée,
 * avec ou sans texte de réponse : l'ERP accepte souvent sans écrire.
 */
function rcOuverte(array $c): bool
{
    return !in_array(strtoupper((string) ($c['status'] ?? '')), RC_DECIDEES, true);
}

/** Les pièces jointes d'une réclamation, en liste blanche : [{uuid, nom}]. */
function rcPieces($a): array
{
    $out = [];
    foreach ((array) $a as $p) {
        $u = is_array($p) ? (string) ($p['uuid'] ?? '') : '';
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $u)) { continue; }
        $out[] = ['uuid' => $u, 'nom' => mb_substr(trim((string) ($p['original_name'] ?? $p['name'] ?? '')), 0, 120) ?: 'pièce jointe'];
    }
    return $out;
}

/** Le plafond dit à l'écran, tiré de rcLigneLivree : la quantité, l'unité de la ligne, les colis (livrés, sinon commandés). */
function rcPlafondDe(array $r): array
{
    $p = (array) ($r['ligne'] ?? []);
    $livre = (float) ($p['delivered_pack_qty'] ?? 0);
    $t = (float) ($p['pack_size_in_base_unit'] ?? 1);
    return ['ok' => true, 'plafond' => (float) $r['plafond'], 'unite' => is_scalar($p['unit_name'] ?? null) ? (string) $p['unit_name'] : '',
        'colis' => $livre > 0 ? $livre : (float) ($p['ordered_pack_qty'] ?? 0), 'taille' => $t > 0 ? $t : 1.0, 'livre' => $livre > 0];
}

/**
 * Combien de pièces une réponse d'envoi a gardées : `inserted_id.uploaded` (Swagger de test : {success, uploaded[], failed[]}),
 * sinon, pour une réponse 2xx qui ne le dit pas, le nombre envoyé (`$envoyees`).
 */
function rcPiecesPassees(array $r, int $envoyees): int
{
    if ($r['code'] < 200 || $r['code'] >= 300) { return 0; }
    $d = is_array($r['data'] ?? null) ? $r['data'] : [];
    $x = is_array($d['inserted_id'] ?? null) ? $d['inserted_id'] : (is_array($d['data']['inserted_id'] ?? null) ? $d['data']['inserted_id'] : null);
    return is_array($x) && is_array($x['uploaded'] ?? null) ? count($x['uploaded']) : $envoyees;
}

/** La réclamation `$id` dans une réponse du panel, quelle que soit son enveloppe (`data`, `shops[].complaints`…). */
function rcTrouverReclamation(mixed $corps, int $id): ?array
{
    $pile = [$corps];
    while ($pile) {
        $x = array_pop($pile);
        if (!is_array($x)) { continue; }
        if ((int) ($x['id'] ?? 0) === $id && (isset($x['complaint_key']) || isset($x['attachments']) || isset($x['id_material']))) { return $x; }
        foreach ($x as $v) { if (is_array($v)) { $pile[] = $v; } }
    }
    return null;
}
