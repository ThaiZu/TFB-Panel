<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/achats.php, panel/src/doc_magasin.php, panel/src/tfb_appel.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** Les refus de TF Buddy qui ont un nom, dits au magasin. */
const ACH_ERREURS = [
    'DELIVERY_SHIPMENT_UPDATED' => 'le fournisseur a modifié l’envoi entre-temps : la commande se relit, vérifiez les lignes avant de réceptionner',
    'MISSING_DATA' => 'il manque une donnée à la demande',
    'MANUAL_DELIVERY_UNIT_NOT_SUPPORTED' => 'l’unité choisie n’est pas de la famille de l’unité de la matière (masse, volume ou pièce) : choisissez une unité de sa famille',
];

function achShop(?array $b = null): int { return (int) (($b ?? $_GET)['shop'] ?? 0); }

function achDate($v): ?string
{
    $v = trim((string) $v);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { return null; }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v ? $v : null;
}

function achTxt($v, int $max = 190): string { return mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $max); }

/** Une liste de TF Buddy, quelle que soit son enveloppe (`{data: […]}`, `{items: […]}` ou la liste elle-même). */
function achListe($c): array
{
    if (!is_array($c)) { return []; }
    if (array_is_list($c)) { return array_values(array_filter($c, 'is_array')); }
    foreach (['data', 'items', 'results'] as $k) { if (is_array($c[$k] ?? null)) { return achListe($c[$k]); } }
    return [];
}

/** Une lecture : [données, réponse] ; données null si TF Buddy ne répond pas 2xx (tfaLire). */
function achLire(string $chemin, int $timeout = 25): array { return tfaLire($chemin, $timeout); }

/** Des lectures menées de front, le compte du magasin d'abord (tfaParallele). */
function achParallele(array $chemins, int $timeout = 25): array { return tfaParallele($chemins, $timeout); }

function achEmploye(): ?int { return tfaDuJeton(['sub', 'id_owner', 'id_employee', 'employee_id']); }

/** Une écriture sans compte du magasin : le panel la signe d'un employé, on ne l'envoie pas. */
function achSansMagasin(string $quoi): array
{
    return tfaRefusMagasin('Pour ' . $quoi . ', connectez le compte TF Buddy du magasin (téléphone, PIN, code SMS) : TF Buddy l’inscrit au nom de la personne connectée.');
}

/** Un refus ou une erreur de TF Buddy sur une écriture, dit au magasin. */
function achEchec(array $r, string $quoi): array
{
    // Sans réponse : l'écriture a pu passer. On ne la renvoie pas, on demande de relire avant de recommencer.
    if (!empty($r['incertain'])) {
        http_response_code(504);
        return ['error' => 'TF Buddy n’a pas répondu pour ' . $quoi . ' : issue incertaine, relisez avant de recommencer.', 'incertain' => true, 'relire' => true];
    }
    if (!empty($r['refus'])) { http_response_code(403); $x = pclRefusDit($r, $quoi); return $x + ['error' => $x['texte']]; }
    $c = $r['corps'] ?? null;
    $nom = tfaNomErreur($r);
    $code = (int) ($r['code'] ?? 0);
    http_response_code($code === 409 ? 409 : ($code >= 400 && $code < 500 ? 422 : 502));
    $out = isset(ACH_ERREURS[$nom]) ? ['error' => 'TF Buddy refuse ' . $quoi . ' : ' . ACH_ERREURS[$nom] . '.', 'relire' => true]
        : ['error' => 'TF Buddy refuse ' . $quoi . ' (' . pclMotif($r) . ').'];
    // Des produits du fournisseur que TF Buddy ne relie à aucune matière : la réception se confirme en les laissant de côté.
    $sans = is_array($c) ? ($c['errors']['unmapped_products'] ?? null) : null;
    if (is_array($sans) && $sans !== []) {
        $out['nonRelies'] = array_values(array_map(static fn ($p) => is_array($p) ? achTxt($p['material_name'] ?? $p['name'] ?? $p['supplier_sku'] ?? '') : achTxt($p), $sans));
        $out['error'] = 'TF Buddy ne relie pas ' . count($sans) . ' produit(s) de l’envoi à une matière du magasin : confirmez pour les laisser de côté.';
    }
    return $out;
}

/** Ce qui ne se lit pas, dit à l'écran (refus d'accès : « connectez le compte du magasin »). */
function achIllisible(array $r, string $quoi): array
{
    if (!empty($r['refus'])) { return pclRefusDit($r, $quoi); }
    return ['ok' => false, 'refus' => false, 'motif' => 'TF Buddy ne rend pas ' . $quoi . ' (' . pclMotif($r) . ').'];
}

function achMauvaisShop(): array { http_response_code(400); return ['error' => 'shop manquant']; }

function dmDate(?string $iso): string { $t = $iso ? strtotime($iso) : false; return $t === false ? '' : date('d/m/Y', $t); }

function tfaEcrireMagasin(string $methode, string $chemin, array $corps, int $timeout = 30): array
{
    $r = tfaMagasin($methode, $chemin, $corps, $timeout);
    if ($r === null) { return [false, ['code' => 0, 'corps' => null, 'erreur' => 'compte TF Buddy du magasin absent', 'compte' => null, 'refus' => true, 'sansMagasin' => true]]; }
    $code = (int) $r['code'];
    $r += ['refus' => $code !== 0 && pclRefus($code, $r['corps'] ?? null), 'magasinExpire' => $code === 401];
    if ($code === 0 && $methode !== 'GET') { $r['incertain'] = true; }
    $ok = tfaOk($r);
    $c = $r['corps'] ?? null;
    if (!$ok && $code >= 200 && $code < 300) { $r['code'] = (int) (is_array($c) && is_numeric($c['code'] ?? null) ? $c['code'] : 422); }
    return [$ok, $r];
}

/** Une réponse 2xx de TF Buddy, et pas un `success: false`. */
function tfaOk(?array $r): bool
{
    $c = is_array($r['corps'] ?? null) ? $r['corps'] : [];
    return $r !== null && $r['code'] >= 200 && $r['code'] < 300 && !(array_key_exists('success', $c) && $c['success'] === false);
}

/** Le nom d'erreur que TF Buddy met dans sa réponse (`description`, `message` ou `code`), en majuscules ; '' sinon. */
function tfaNomErreur(array $r): string
{
    $c = $r['corps'] ?? null;
    return is_array($c) ? strtoupper(pclTexte($c['description'] ?? $c['message'] ?? $c['code'] ?? '')) : '';
}

/**
 * Un refus de TF Buddy sur une écriture, dit au magasin : ses refus nommés d'abord (`$nommes` : nom → texte ; 409,
 * relire), puis un conflit de version (`$conflit` : le texte d'un 409 ; relire), sinon le refus commun (achEchec : un
 * droit → « connectez le compte du magasin », sinon la raison de TF Buddy).
 */
function tfaEchec(array $r, string $quoi, array $nommes = [], ?string $conflit = null): array
{
    if (empty($r['refus'])) {
        $nom = tfaNomErreur($r);
        if (isset($nommes[$nom])) { http_response_code(409); return ['error' => 'TF Buddy refuse ' . $quoi . ' : ' . $nommes[$nom] . '.', 'relire' => true]; }
        if ($conflit !== null && (int) ($r['code'] ?? 0) === 409) { http_response_code(409); return ['error' => 'TF Buddy refuse ' . $quoi . ' : ' . $conflit, 'relire' => true]; }
    }
    return achEchec($r, $quoi);
}

function tfaEchecMagasin(array $r, string $quoi, array $nommes = [], ?string $conflit = null): array
{
    if (!empty($r['magasinExpire'])) { return tfaRefusMagasin('La session TF Buddy du magasin a expiré : reconnectez-vous, puis recommencez.') + ['magasinExpire' => true]; }
    return tfaEchec($r, $quoi, $nommes, $conflit);
}
