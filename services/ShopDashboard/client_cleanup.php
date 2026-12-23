<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use InvalidArgumentException;

/*
 * « Nettoyer la base »: the names typed in capitals at the till and the e-mails are put in order, after a preview.
 * The rules are ported unchanged from the shop dashboard (consultant_BO: panel/src/clients_nettoyage.php).
 *
 * The page sends numbers only: every correction is worked out again here, from the records read again. Nothing is kept
 * on the server: the page keeps the previous form as long as it is open, and an undo is accepted only when the rules
 * turn that previous form into what the record says now.
 */

/** Records written in one call; the page chains the calls and shows the progress. */
const PCN_LOT_MAX = 25;

/** The particles of a family name, in small letters when they are not its first word. */
const PCN_PARTICULES = ['van', 'de', 'den', 'der', 'du', 'des', 'la', 'le', 'von', 'het', 'ter', 'ten', 'op', 'in', "'t", 'te'];

function pcnEspaces(string $v): string
{
    return trim(preg_replace('/\s+/u', ' ', $v) ?? $v);
}

/** A first or family name in proper case, when it was all capitals or all small letters. */
function pcnNomPropre(string $v, bool $famille): string
{
    $v = pcnEspaces($v);
    if (preg_match('/\p{L}/u', $v) !== 1) { return $v; }
    if (preg_match('/\p{Lu}/u', $v) === 1 && preg_match('/\p{Ll}/u', $v) === 1) { return $v; }
    $mots = explode(' ', mb_strtolower($v, 'UTF-8'));
    foreach ($mots as $i => $m) {
        if ($famille && $i > 0 && in_array($m, PCN_PARTICULES, true)) { continue; }
        $mots[$i] = preg_replace_callback("/(^|[-'’])(\p{Ll})/u", static fn ($x) => $x[1] . mb_strtoupper($x[2], 'UTF-8'), $m) ?? $m;
    }
    return implode(' ', $mots);
}

/** The e-mail in small letters, without spaces; unchanged when no valid address comes out of it. */
function pcnEmail(string $v): string
{
    if (trim($v) === '') { return $v; }
    $e = mb_strtolower(preg_replace('/\s+/u', '', $v) ?? $v, 'UTF-8');
    return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : $v;
}

/** A field as TF Buddy gives it, spaces included. */
function pcnTexte($v): string
{
    return is_scalar($v) ? (string) $v : '';
}

/** What the cleaning would change on a record, or null when it is already in order. */
function pcnProposer(array $c): ?array
{
    $avant = ['name' => pcnTexte($c['name'] ?? ''), 'surname' => pcnTexte($c['surname'] ?? ''), 'email' => pcnTexte($c['email'] ?? '')];
    $apres = ['name' => pcnNomPropre($avant['name'], false), 'surname' => pcnNomPropre($avant['surname'], true), 'email' => pcnEmail($avant['email'])];
    $av = []; $ap = [];
    foreach ($apres as $k => $v) {
        if ($v === $avant[$k] || $v === '') { continue; }
        $av[$k] = $avant[$k]; $ap[$k] = $v;
    }
    if (!$ap) { return null; }
    return ['id' => (int) ($c['id'] ?? 0), 'nom' => pcnEspaces($avant['name'] . ' ' . $avant['surname']),
        'nomApres' => pcnEspaces(($ap['name'] ?? $avant['name']) . ' ' . ($ap['surname'] ?? $avant['surname'])), 'avant' => $av, 'apres' => $ap,
        'incomplet' => !pclNomComplet($avant['name'], $avant['surname'])];
}

/** The private clients of the shop as TF Buddy gives them, read again each time: [id => record], or null. */
function clientRecords(int $shop): ?array
{
    $r = pclTf('GET', '/shops/' . $shop . '/clients?type=b2c', null, 40);
    if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($r['corps'])) { return null; }
    $out = [];
    foreach (pclItems($r['corps']) as $x) {
        if (!is_array($x) || (int) ($x['id'] ?? 0) <= 0 || !empty($x['is_b2b']) || !empty($x['merged_into_id']) || !empty($x['blocked']) || (isset($x['active']) && !$x['active'])) { continue; }
        $out[(int) $x['id']] = $x;
    }
    return $out;
}

/** GET /dashboard/clients/nettoyage: what would change, record by record. */
function ep_client_cleanup(int $shop): array
{
    $records = clientRecords($shop);
    if ($records === null) { return notRead('les particuliers du magasin'); }
    $changes = array_values(array_filter(array_map(pcnProposer(...), $records)));
    usort($changes, static fn (array $a, array $b): int => strcmp(mb_strtolower($a['nom']), mb_strtolower($b['nom'])) ?: $a['id'] <=> $b['id']);
    return ['shop' => $shop, 'total' => count($records), 'propositions' => $changes, 'lotMax' => PCN_LOT_MAX,
        'regles' => ['noms' => count(array_filter($changes, static fn (array $p): bool => isset($p['apres']['name']) || isset($p['apres']['surname']))),
            'emails' => count(array_filter($changes, static fn (array $p): bool => isset($p['apres']['email'])))]];
}

/** Writes one record: true, or why TF Buddy refused it. */
function writeClientNames(int $id, array $fields): bool|string
{
    try { $body = pclCoordonnees($fields, ['name', 'surname', 'email']); } catch (InvalidArgumentException $e) { return $e->getMessage(); }
    $r = pclTf('PATCH', '/clients/' . $id, $body);
    return tfaOk($r) ? true : (!empty($r['incertain']) ? 'TF Buddy n’a pas répondu : relisez la liste avant de recommencer.' : pclMotif($r));
}

/** POST /dashboard/clients/nettoyage: {action: appliquer, ids} or {action: annuler, fiches: [{id, avant}]}. */
function wr_client_cleanup(int $shop): array
{
    $b = body(); $undo = ($b['action'] ?? '') === 'annuler';
    if (!$undo && ($b['action'] ?? '') !== 'appliquer') { http_response_code(422); return ['error' => 'Action inconnue.']; }
    $asked = []; $L = $b[$undo ? 'fiches' : 'ids'] ?? null;
    foreach (is_array($L) ? $L : [] as $x) {
        $id = $undo ? (is_array($x) ? $x['id'] ?? null : null) : $x;
        if (is_int($id) && $id > 0) { $asked[$id] = $undo && is_array($x['avant'] ?? null) ? array_filter(array_intersect_key($x['avant'], ['name' => 1, 'surname' => 1, 'email' => 1]), 'is_string') : []; }
    }
    if ($asked === [] || count($asked) > PCN_LOT_MAX) { http_response_code(422); return ['error' => 'Choisissez de 1 à ' . PCN_LOT_MAX . ' fiches par envoi.']; }
    $records = clientRecords($shop);
    if ($records === null) { return notRead('les particuliers du magasin'); }
    $done = []; $refused = []; $skipped = 0;
    foreach ($asked as $id => $before) {
        $now = $records[$id] ?? null; $change = $now === null ? null : pcnProposer($undo ? $before + $now : $now);
        if ($undo && $change !== null) { foreach (['avant', 'apres'] as $k) { $change[$k] = array_intersect_key($change[$k], $before); } }
        // An undo only gives back the previous form of what the cleaning wrote: a record changed since is left alone.
        if ($change === null || ($undo && ($before === [] || array_diff_key($before, $change['avant']) !== []
            || array_filter($change['apres'], static fn (string $v, string $k): bool => pcnTexte($now[$k] ?? '') !== $v, ARRAY_FILTER_USE_BOTH) !== []))) { $skipped++; continue; }
        $r = writeClientNames($id, $undo ? $change['avant'] : $change['apres']);
        if ($r === true) { $done[] = $undo ? $id : ['id' => $id, 'avant' => $change['avant']]; } else { $refused[] = ['id' => $id, 'nom' => $change['nom'], 'motif' => $r]; }
    }
    return ['ok' => true, 'faits' => $done, 'echecs' => $refused, 'ignores' => $skipped];
}
