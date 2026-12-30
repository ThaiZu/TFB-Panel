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
    // Bound the detailed sales exports and multi-period margin reports as well as the dashboard.
    $parallel = 4;
    foreach ($chemins as $path) {
        if (str_contains($path, '/statistics/sales/product-category-groups') || str_contains($path, '/statistics/monthly-summary')) {
            $parallel = 2;
            break;
        }
    }
    return array_map(static fn ($r) => $r['success'] ? $r['data'] : null, ShopDashboard::api()->getMany($chemins, $timeout, $parallel));
}

/** Several reads at once, each with what its code means: [key => [data | null, answer]], as tfaLire. */
function tfaLectures(array $chemins, int $timeout = 25): array
{
    return array_map(static function (array $r): array {
        $a = ['code' => (int) $r['code'], 'corps' => $r['data'], 'erreur' => null, 'compte' => 'magasin'];
        $a += ['refus' => $a['code'] !== 0 && ($a['code'] < 200 || $a['code'] >= 300) && pclRefus($a['code'], $a['corps']), 'magasinExpire' => $a['code'] === 401];
        // An answer cut on the way counts as no answer.
        if (!$r['success'] && $a['code'] >= 200 && $a['code'] < 300) { $a['code'] = 0; }
        return [$r['success'] ? $r['data'] : null, $a];
    }, ShopDashboard::api()->getMany($chemins, $timeout));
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
function pclListe(int $shop, string $type, bool $frais = false, ?int &$lu = null): ?array
{
    $lu = time();
    static $lues = [];
    $cle = $shop . ':' . $type;
    if (isset($lues[$cle])) { return $lues[$cle]; }
    $r = pclTf('GET', '/shops/' . $shop . '/clients?type=' . $type, null, 40);
    if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($r['corps'])) { return null; }
    return $lues[$cle] = pclListeDe($r['corps'], $type);
}

/** The answer to `/shops/{s}/clients`, kept as the Clients screen keeps it: [id => short record]. */
function pclListeDe(mixed $corps, string $type): array
{
    if (!is_array($corps)) { return []; }
    $out = [];
    foreach (pclItems($corps) as $x) {
        if (!is_array($x) || (int) ($x['id'] ?? 0) <= 0 || !empty($x['merged_into_id']) || !empty($x['blocked']) || (isset($x['active']) && !$x['active'])) { continue; }
        if (!empty($x['is_b2b']) !== ($type === 'b2b')) { continue; }
        $out[(int) $x['id']] = pclCourt($x);
    }
    return $out;
}

/** Nothing is kept from one request to the next. */
function pclOublier(int $shop): void {}

/**
 * Clients whose record holds every word of the search, by name; without a search, the latest created first.
 * « 0471 » also finds « +32 471 … ». `$filtre`: a discount, or an incomplete name; `$compte`: with or without an online account.
 */
function pclChercher(array $liste, string $q, string $filtre = '', string $compte = ''): array
{
    $mots = array_values(array_filter(preg_split('/\s+/', mb_strtolower(trim($q))) ?: [], static fn ($m) => $m !== ''));
    $out = array_values(array_filter($liste, static function (array $c) use ($mots, $filtre, $compte): bool {
        if ($filtre === 'remise' && !(($c['remise'] ?? 0) > 0)) { return false; }
        if ($filtre === 'incomplet' && pclNomComplet($c['prenom'] ?? '', $c['nomFam'] ?? '')) { return false; }
        if ($compte !== '' && (($c['connexion'] ?? '') !== '') !== ($compte === 'en_ligne')) { return false; }
        $cle = pclCle($c);
        foreach ($mots as $m) {
            if (!str_contains($cle, $m) && !(preg_match('/^\+?\d{3,}$/', $m) && str_contains($cle, ltrim(ltrim($m, '+'), '0')))) { return false; }
        }
        return true;
    }));
    usort($out, $mots === []
        ? static fn ($a, $b) => strcmp($b['cree'], $a['cree']) ?: $b['id'] <=> $a['id']
        : static fn ($a, $b) => strcmp(mb_strtolower($a['nom']), mb_strtolower($b['nom'])));
    return $out;
}

function analyseListe(mixed $r): array { return is_array($r) ? pclItems($r) : []; }

/** The same call as tfaMagasin(); a write without an answer is marked uncertain. */
function btqMagasin(string $m, string $chemin, ?array $corps = null, int $timeout = 30): ?array
{
    $r = tfaMagasin($m, $chemin, $corps, $timeout);
    return $m !== 'GET' && $r['code'] === 0 ? $r + ['incertain' => true] : $r;
}

/** The VAT rate of each product on sale: [product => %]. Empty when TF Buddy does not answer. */
function phTvaProduits(int $shop): array
{
    static $lus = [];
    if (isset($lus[$shop])) { return $lus[$shop]; }
    [$d] = tfaLire('/shops/' . $shop . '/products/available', 40);
    $out = [];
    foreach (achListe($d) as $l) {
        $id = (int) ($l['id'] ?? $l['product_id'] ?? $l['id_product'] ?? 0);
        $t = $l['tax_value_percent'] ?? $l['tax_val_perc'] ?? null;
        if ($id > 0 && is_numeric($t) && $t >= 0 && $t <= 30) { $out[$id] = (float) $t; }
    }
    return $lus[$shop] = $out;
}

/* Files */

/** A file of TF Buddy: [code, bytes, content type]. */
function tfaBinaire(string $chemin, int $timeout = 60): array
{
    $r = ShopDashboard::api()->exchange('GET', $chemin, null, $timeout, false);
    return [$r['code'], $r['data'], $r['type']];
}

function tfaBinairePost(string $chemin, array $corps, int $timeout = 90, ?string $langue = null): array
{
    $r = ShopDashboard::api()->exchange('POST', $chemin, $corps, $timeout, false, $langue);
    return [$r['code'], $r['data'], $r['type']];
}

/** Sends a file and ends the request. */
function sendFile(string $bytes, string $type, string $name, bool $inline = false): never
{
    http_response_code(200);
    header('Content-Type: ' . $type);
    header('Content-Length: ' . strlen($bytes));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"');
    echo $bytes;
    exit;
}

function dmCsvSortie(string $csv, string $fichier): void { sendFile($csv, 'text/csv; charset=utf-8', $fichier . '.csv'); }
function facZipSortie(array $z): void { sendFile($z['octets'], 'application/zip', $z['nom']); }

/** A document written here: a page, which the document viewer shows and prints. */
function dmSortie(string $html, string $fichier, string $pied, string $lang, bool $paysage = false): void 
{
    $page = '<style>@page{size:A4' . ($paysage ? ' landscape' : '') . ';margin:14mm}@media screen{body{padding:28px 32px}}</style></head>';
    sendFile(preg_replace('~</head>~', $page, $html, 1), 'text/html; charset=utf-8', $fichier . '.html', true);
}

function dmLogo(): string
{
    return 'data:image/png;base64,' . base64_encode((string) file_get_contents(__DIR__ . '/../../public/assets/images/document-logo.png'));
}

/** The fonts of a document written here: the Panel's, at their address. */
function dmPolices(): string
{
    $css = '';
    foreach (['Gotham_Light.otf' => 200, 'Gotham_Medium.otf' => 500] as $file => $weight) {
        $css .= "@font-face{font-family:'GothamDoc';src:url('" . ROOT . '/assets/fonts/franchise-ui/' . $file . "') format('opentype');font-weight:" . $weight . ';font-style:normal}';
    }
    return $css;
}

/** A document written by TF Buddy, sent as it is; ends the request, with an error in JSON when there is none. */
function dmOriginal(string $chemin, string $fichier, ?callable $refaire = null): never
{
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(sendOriginalPdf($chemin, $fichier), JSON_UNESCAPED_UNICODE));
}

/** A write TF Buddy signs with an employee, asked by an account that has none. */
function achSansMagasin(string $quoi): array
{
    return tfaRefusMagasin('Pour ' . $quoi . ', TF Buddy demande un employé, et votre session n’en porte pas : reconnectez-vous.');
}

/** The photo of a product: an address on TF Buddy's own host, a signed one of its storage at Cloudflare, or a path on this Panel's host; nothing else. */
function pdtPhotoUrl(mixed $path): ?string
{
    if (!is_string($path) || ($path = trim($path)) === '') { return null; }
    $host = (string) parse_url(API_BASE_URL, PHP_URL_HOST);
    if (preg_match('#^https?://#i', $path)) {
        $of = strtolower((string) parse_url($path, PHP_URL_HOST));
        if (preg_match('/^[0-9a-f]{32}\.r2\.cloudflarestorage\.com$/D', $of)) { return preg_match('#^https://[^/\s"\'<>]+/tfbuddy-[^\s"\'<>]+$#iD', $path) ? $path : null; }
        return $of === strtolower($host) || $of === 'tfbuddy.com' || str_ends_with($of, '.tfbuddy.com') ? $path : null;
    }
    return preg_match('#^/?[\w][\w./ -]*$#', $path) && !str_contains($path, '..') ? '/' . ltrim($path, '/') : null;
}

/** GET /dashboard/bureaux-dev/hors-zone: the webshop's requests from outside the delivery area. */
function outOfAreaRequests(int $shop): array
{
    $r = btqMagasin('GET', btqChemin($shop, 'webshop-delivery-interests'));
    $ok = btqOk($r);
    $rows = bdvHorsZoneFusion($ok ? btqDemandesDe($r['corps']) : null, []);
    return ['ok' => true, 'shop' => $shop, 'tfbuddy' => $ok ? 'ok' : 'erreur',
        'texte' => $ok ? '' : 'TF Buddy ne donne pas les demandes de livraison (HTTP ' . (int) ($r['code'] ?? 0) . ').',
        'lignes' => $rows, 'nombre' => ['ouvertes' => count(array_filter($rows, static fn (array $l): bool => $l['ouverte']))],
        'statuts' => array_map(static fn ($k, $v): array => ['cle' => $k, 'nom' => $v], array_keys(BTQ_STATUTS), BTQ_STATUTS)];
}
