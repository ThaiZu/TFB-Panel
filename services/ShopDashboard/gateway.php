<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The only way from the ported dashboard modules to TF Buddy.
 *
 * In the shop dashboard these functions chose between three accounts (shop, consultant, administrator) and kept a
 * journal in its own database. In the Panel there is one account, the signed-in user's: every read and every write
 * uses it, for the shop of the session only. A write is sent once; without an answer it is reported as uncertain.
 */

/** The JSON body of the request. The shop is always the shop of the session. */
function body(): array { return ['shop' => ShopDashboard::shop()] + ShopDashboard::$body; }

/** TF Buddy keeps its own history of these writes; the Panel adds none. */
function journalAdd(string $actor, string $kind, ?string $project, string $message): void {}
function tfaJournal(string $module, int $shop, string $msg): void {}
function pcoJournal(int $shop, string $msg): void {}

/* The signed-in account */

function tfaAvecMagasin(): bool { return true; }
function caiMagasin(): bool { return true; }
/** The ported modules only ask the session token for the employee. */
function tfaDuJeton(array $cles): ?int { return ShopDashboard::employee(); }

/** Null when the write targets the shop of the session; a refusal otherwise. */
function btqBonMagasin(int $shop, string $quoi): ?array
{
    return $shop > 0 && $shop === ShopDashboard::shop() ? null
        : tfaRefusMagasin('Votre session est ouverte sur un autre magasin : rechargez la page.');
}
function tfaBonMagasin(int $shop, string $quoi): ?array { return btqBonMagasin($shop, $quoi); }
function btqSansMagasin(string $quoi): array { return tfaRefusMagasin('Votre compte n’a pas accès ' . pclA($quoi) . '.'); }

function tfaRefusMagasin(string $t): array
{
    http_response_code(403);
    return ['ok' => false, 'refus' => true, 'magasin' => true, 'texte' => $t, 'error' => $t];
}

/** What cannot be read, said on the screen: no answer, session over, or a right the account does not have. */
function pclRefusDit(array $r, string $quoi): array
{
    $expire = !empty($r['magasinExpire']);
    $muet = !$expire && empty($r['refus']) && (int) ($r['code'] ?? 0) === 0;
    return ['ok' => false, 'refus' => !$muet, 'quoi' => $quoi, 'motif' => pclMotif($r), 'magasin' => true, 'magasinExpire' => $expire]
        + ($muet ? ['injoignable' => true] : [])
        + ['texte' => $muet ? 'TF Buddy ne répond pas pour ' . $quoi . ' : réessayez dans un moment.'
            : ($expire ? 'Votre session a expiré : reconnectez-vous pour lire ' . $quoi . '.'
            : 'Votre compte n’a pas accès ' . pclA($quoi) . ' de ce magasin.')];
}

function caiPasAMoi(string $t): array { http_response_code(404); return ['error' => $t]; }

/* Reads and writes */

/** One call with the signed-in account: {code, corps, erreur, compte}. */
function tfaMagasin(string $m, string $chemin, ?array $corps = null, int $timeout = 30): ?array
{
    $r = ShopDashboard::api()->exchange($m, $chemin, $corps, $timeout);
    return ['code' => $r['code'], 'corps' => $r['data'], 'erreur' => null, 'compte' => 'magasin'];
}

/** The same call, with what its code means: refused, session over, or uncertain (a write without an answer). */
function pclTf(string $methode, string $chemin, ?array $corps = null, int $timeout = 25): array
{
    $r = tfaMagasin($methode, $chemin, $corps, $timeout);
    if ($r['code'] === 0 && $methode !== 'GET') { return $r + ['refus' => false, 'incertain' => true]; }
    return $r + ['refus' => $r['code'] !== 0 && ($r['code'] < 200 || $r['code'] >= 300) && pclRefus($r['code'], $r['corps']),
        'magasinExpire' => $r['code'] === 401];
}

/** A read: [data | null, answer]. */
function tfaLire(string $chemin, int $timeout = 25): array
{
    $r = pclTf('GET', $chemin, null, $timeout);
    return [$r['code'] >= 200 && $r['code'] < 300 ? ($r['corps'] ?? []) : null, $r];
}

/** Several reads at once: [key => data | null]. */
function tfaParallele(array $chemins, int $timeout = 25): array
{
    if ($chemins === []) { return []; }
    return array_map(static fn ($r) => $r['success'] ? $r['data'] : null, ShopDashboard::api()->getMany($chemins, $timeout));
}

/** The orders between two collection days: [list, read?, reason]. TF Buddy answers 404 NO_ORDERS… on a day without any. */
function pcoLireCommandes(int $shop, string $du, string $au, int $timeout): array
{
    $r = pclTf('GET', '/shops/' . $shop . '/client-orders?date_from=' . $du . '&date_to=' . $au, null, $timeout);
    if ($r['code'] === 200) { return [analyseListe($r['corps']), true, null]; }
    if (pcoAucuneCommande($r['code'], $r['corps'])) { return [[], true, null]; }
    return [[], false, $r['code'] === 0 ? 'TF Buddy ne répond pas' : 'TF Buddy ne rend pas les commandes (' . $r['code'] . ')'];
}

/** The shop's clients of one kind (« b2b », « b2c »): [id => short record]; null when TF Buddy does not answer. */
function pclListe(int $shop, string $type): ?array
{
    static $lues = [];
    $cle = $shop . ':' . $type;
    if (isset($lues[$cle])) { return $lues[$cle]; }
    $r = pclTf('GET', '/shops/' . $shop . '/clients?type=' . $type, null, 40);
    if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($r['corps'])) { return null; }
    $out = [];
    foreach (pclItems($r['corps']) as $x) {
        if (!is_array($x) || (int) ($x['id'] ?? 0) <= 0 || !empty($x['merged_into_id']) || !empty($x['blocked']) || (isset($x['active']) && !$x['active'])) { continue; }
        if (!empty($x['is_b2b']) !== ($type === 'b2b')) { continue; }
        $out[(int) $x['id']] = pclCourt($x);
    }
    return $lues[$cle] = $out;
}

/** Clients whose record holds every word of the search, by name. « 0471 » also finds « +32 471 … ». */
function pclChercher(array $liste, string $q): array
{
    $mots = array_values(array_filter(preg_split('/\s+/', mb_strtolower(trim($q))) ?: [], static fn ($m) => $m !== ''));
    $out = array_values(array_filter($liste, static function (array $c) use ($mots): bool {
        $cle = pclCle($c);
        foreach ($mots as $m) {
            if (!str_contains($cle, $m) && !(preg_match('/^\+?\d{3,}$/', $m) && str_contains($cle, ltrim(ltrim($m, '+'), '0')))) { return false; }
        }
        return true;
    }));
    usort($out, static fn ($a, $b) => strcmp(mb_strtolower($a['nom']), mb_strtolower($b['nom'])));
    return $out;
}

function analyseListe(mixed $r): array { return is_array($r) ? pclItems($r) : []; }
