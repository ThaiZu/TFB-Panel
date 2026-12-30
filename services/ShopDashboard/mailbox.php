<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use App\User\Core\MailboxCookie;
use RuntimeException;
use SensitiveParameter;

/*
 * The mailbox of the shop, read and written from the Panel.
 *
 * Ported from the shop dashboard. There the server kept the password; here it only lives in a sealed cookie of the
 * device (MailboxCookie), and each request opens its own session at the mail server. Nothing is ever erased for good.
 */

const BM_PREFIXE = '/dashboard/boite';
const BM_IMAP_OVH = 'ssl0.ovh.net:993:ssl';
const BM_SMTP_OVH = 'ssl0.ovh.net:465:ssl';
const BM_PAGE = 50;
const BM_ESSAIS = 8;             // refused passwords in BM_ESSAIS_DUREE seconds
const BM_ESSAIS_DUREE = 900;
const BM_GESTE_MAX = 3000;
const BM_TAILLE_MAX = 25000000;  // above it, only the headers of an e-mail are read
const BM_IMAGES_MAX = 30000000;  // all the pictures shown in one e-mail, each time they are
/** The folders the Panel creates when the mailbox lacks them: [name, announced use], the names of the OVH webmail. */
const BM_ROLES_CREES = ['archive' => ['Archive', '\\Archive'], 'trash' => ['Trash', '\\Trash'], 'sent' => ['Sent', '\\Sent'], 'junk' => ['Junk', '\\Junk']];

function bmErreur(int $code, string $message, array $more = []): array
{
    http_response_code($code);
    return ['error' => $message] + $more;
}

function mailRoute(string $method, string $path): ?array
{
    if ($path !== BM_PREFIXE && !str_starts_with($path, BM_PREFIXE . '/')) { return null; }
    $route = $method . ' ' . substr($path, strlen(BM_PREFIXE));
    if (!MailboxCookie::available() && $route !== 'GET /service') { return null; }   // no key on this server: the mailbox does not exist here
    $shop = ShopDashboard::shop(); $employee = ShopDashboard::employee();
    if ($shop <= 0 || $employee === null) { return bmErreur(403, 'Votre compte n’ouvre pas la boîte du magasin.'); }
    @ini_set('display_errors', '0');   // a warning (a line cut by the mail server) goes to the log: printed, it would spoil the answer
    // The mail server can be slow: the other calls of the page do not wait for this one.
    if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
    if ($route === 'GET /service') { return bmService($shop); }
    $b = ShopDashboard::$body;
    if ($route === 'POST /ouvrir') { return bmOuvrir($shop, $employee, $b); }
    if ($route === 'POST /fermer') { MailboxCookie::clear(); return ['ok' => true]; }
    if ($route === 'GET ') { return bmEtat($shop, $employee); }

    $c = bmCompte($shop, $employee);
    if ($c === null) { return bmErreur(401, 'Ouvrez la boîte avec son mot de passe.', ['etat' => 'fermee']); }
    // The numbers of e-mails only mean something in their own mailbox: a page left on another one acts on nothing.
    $believed = bmTexteDe($method === 'GET' ? $_GET : $b, 'boite', $c['adresse']);
    if ($believed !== $c['adresse']) { return bmErreur(409, 'Une autre boîte est ouverte sur cet appareil : ' . $c['adresse'] . '.', ['etat' => 'autre']); }
    try {
        return match ($route) {
            'GET /messages' => bmMessages($c),
            'GET /tri' => bmTri($c),
            'GET /message' => bmMessage($c),
            'GET /piece' => bmPiece($c),
            'POST /geste' => bmGeste($c, $b),
            'GET /modeles' => ['modeles' => BM_MODELES],
            'GET /contacts' => bmContacts($shop),
            'POST /envoyer' => bmEnvoyer($shop, $c, $b),
            default => bmErreur(404, 'route inconnue'),
        };
    } catch (BmRefus) {
        MailboxCookie::clear();
        return bmErreur(401, BM_REFUSEE, ['etat' => 'refusee']);
    } catch (RuntimeException $e) {
        return bmErreur(502, bmPhrase($e));
    }
}

const BM_REFUSEE = 'Le serveur mail refuse le mot de passe gardé sur cet appareil : il a sans doute changé. Tapez le nouveau.';

/** « le serveur ne répond plus » → « Le serveur ne répond plus. » */
function bmPhrase(\Throwable $e): string { $t = $e->getMessage(); return mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1) . '.'; }

/* The account */

/** A server set by the environment of the Panel (tests), else OVH. Never one of the request. */
function bmServeurDe(string $name, string $default): array
{
    $value = getenv($name);
    return bmServeur($value === false ? (string) ($_ENV[$name] ?? '') : $value, $default);
}

/** What this server has to open mailboxes: the two mail servers, called now, and its key. */
function bmService(int $shop): array
{
    $calls = static function (array $server): array {
        try { fclose(bmConnecter($server, 5)); $ok = true; } catch (RuntimeException) { $ok = false; }
        return ['serveur' => $server['hote'] . ':' . $server['port'], 'ok' => $ok];
    };
    return ['lecture' => $calls(bmServeurDe('PANEL_MAILBOX_IMAP', BM_IMAP_OVH)), 'envoi' => $calls(bmServeurDe('PANEL_MAILBOX_SMTP', BM_SMTP_OVH)), 'cle' => MailboxCookie::available(), 'confirmations' => bmConfirmations($shop)];
}

/** Does the shop send the messages of its webshop from its own mailbox? null when TF Buddy does not say. */
function bmConfirmations(int $shop): array
{
    $r = btqMagasin('GET', btqChemin($shop, 'webshop-mail-settings'), null, 8);
    if (!btqOk($r)) { return ['ok' => null, 'adresse' => '']; }
    $m = btqMailDe($r['corps']);
    return ['ok' => $m['configuree'] && $m['enregistree'] && $m['active'], 'adresse' => $m['expediteur']];
}

/** The mailbox open on this device for this account and this shop; null when it is closed. */
function bmCompte(int $shop, int $employee): ?array
{
    $kept = MailboxCookie::read($shop, $employee);
    return $kept === null ? null : ['adresse' => $kept['address'], 'motDePasse' => $kept['password'],
        'imap' => bmServeurDe('PANEL_MAILBOX_IMAP', BM_IMAP_OVH), 'smtp' => bmServeurDe('PANEL_MAILBOX_SMTP', BM_SMTP_OVH)];
}

/** The name on the e-mails of the shop. */
function bmNomMagasin(?array $printed): string { return ($printed['name'] ?? '') === '' ? '' : 'L’Atelier By ' . $printed['name']; }

/** One session at the mail server. */
function bmImap(#[SensitiveParameter] array $c): object
{
    return (ShopDashboard::$mailbox ?? BmImap::ouvrir(...))($c['imap'], $c['adresse'], $c['motDePasse']);
}

/** Counts one attempt before it is made; false when there were too many. $mark tells it apart, to take it back. */
function bmEssai(int $shop, string $mark, bool $keep = true): bool
{
    $key = 'mailbox-attempts:' . $shop;
    [$allowed] = ReadingStore::sharedRead($key, static function () use ($key, $mark, $keep): array {
        $tries = array_filter((array) (ReadingStore::get($key, BM_ESSAIS_DUREE) ?? []), static fn ($t, $m) => $t > time() - BM_ESSAIS_DUREE && $m !== $mark, ARRAY_FILTER_USE_BOTH);
        if ($keep && count($tries) >= BM_ESSAIS) { return [false]; }
        ReadingStore::put($key, $keep ? $tries + [$mark => time()] : $tries);
        return [true];
    });
    return $allowed;
}

/** Opens the mailbox on this device: the address and the password are tried at the mail server first. */
function bmOuvrir(int $shop, int $employee, #[SensitiveParameter] array $b): array
{
    $address = is_string($b['adresse'] ?? null) ? strtolower(trim($b['adresse'])) : '';
    $password = is_string($b['motDePasse'] ?? null) ? $b['motDePasse'] : '';
    if (!filter_var($address, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 256 || preg_match('/[\x00-\x1F\x7F]/', $password)) {
        return bmErreur(422, 'Tapez l’adresse e-mail et le mot de passe de la boîte.');
    }
    $mark = bin2hex(random_bytes(6));
    if (!bmEssai($shop, $mark)) { return bmErreur(429, 'Trop d’essais. Réessayez dans un quart d’heure.'); }
    try { bmImap(['imap' => bmServeurDe('PANEL_MAILBOX_IMAP', BM_IMAP_OVH), 'adresse' => $address, 'motDePasse' => $password]); }
    catch (BmRefus $e) {
        return bmErreur(401, 'Adresse ou mot de passe refusé par le serveur mail.' . ($password !== trim($password) ? ' Il se termine ou commence par un espace.' : ''), ['serveur' => bmReponse($e->reponse, $password)]);
    }
    catch (RuntimeException $e) { bmEssai($shop, $mark, false); return bmErreur(502, bmPhrase($e)); }
    bmEssai($shop, $mark, false);
    MailboxCookie::write($shop, $employee, $address, $password);
    return ['ok' => true];
}

/** The words of the mail server, fit for the page; nothing when they repeat the password. */
function bmReponse(string $said, #[SensitiveParameter] string $password): string
{
    if (str_contains($said, $password)) { return ''; }
    return mb_substr(trim((string) preg_replace(['/^\[[^\]]*\]/', '/[\x00-\x1F\x7F]+/'], ['', ' '], mb_scrub($said, 'UTF-8'))), 0, 160);
}

/** The mailbox: open or closed; open, its folders with their unread e-mails. */
function bmEtat(int $shop, int $employee): array
{
    $printed = printedShop($shop);
    $c = bmCompte($shop, $employee);
    $out = ['ouverte' => $c !== null, 'adresse' => $c['adresse'] ?? ($printed['email'] ?? ''), 'nom' => bmNomMagasin($printed), 'pied' => pdeInMailbox($shop), 'dossiers' => []];
    if ($c === null) { return $out; }
    try {
        $s = bmImap($c);
        $order = ['inbox' => 0, 'drafts' => 1, 'sent' => 2, 'archive' => 3, 'junk' => 4, 'trash' => 5];
        $folders = $s->dossiers();
        usort($folders, static fn ($a, $b) => [$order[$a['role']] ?? 9, $a['nom']] <=> [$order[$b['role']] ?? 9, $b['nom']]);
        foreach ($folders as $f) {
            $out['dossiers'][] = ['brut' => $f['brut'], 'nom' => BmImap::nomCourt($f['nom']), 'role' => $f['role'],
                'nonLus' => in_array($f['role'], ['inbox', 'junk'], true) ? $s->etat($f['brut'])['nonLus'] : null];
        }
    } catch (BmRefus) {
        MailboxCookie::clear();
        $out['ouverte'] = false; $out['erreur'] = BM_REFUSEE;
    } catch (RuntimeException $e) {
        $out['erreur'] = bmPhrase($e);
    }
    return $out;
}

/* The address book: who the shop writes to */

/** At most this many people per kind, and suppliers whose contacts are read. */
const BM_CONTACTS_MAX = 6;

/**
 * GET /dashboard/boite/contacts?q= — the people of the shop whose record holds these words, with their e-mail:
 * its clients (TF Buddy, b2c), its companies (b2b) and its suppliers with their contacts. Nothing before two letters.
 *
 * The search runs again on every letter typed, so the three lists are read together, not one after the other: one wait
 * at TF Buddy instead of three. « muet »: not one of them answered, which the field says instead of showing nothing.
 */
function bmContacts(int $shop): array
{
    $q = mb_substr(trim(bmTexteDe($_GET, 'q')), 0, 80);
    if (mb_strlen($q) < 2) { return ['groupes' => [], 'muet' => false]; }
    $lus = achParallele(['b2c' => '/shops/' . $shop . '/clients?type=b2c', 'b2b' => '/shops/' . $shop . '/clients?type=b2b',
        'f' => '/shops/' . $shop . '/material-suppliers'], 20);
    $groupes = [];
    foreach ([['b2c', 'Clients'], ['b2b', 'Sociétés']] as [$type, $nom]) {
        $gens = bmClients($lus[$type] ?? null, $type, $q);
        if ($gens !== []) { $groupes[] = ['nom' => $nom, 'gens' => $gens]; }
    }
    $gens = bmFournisseurs($shop, $lus['f'] ?? null, $q);
    if ($gens !== []) { $groupes[] = ['nom' => 'Fournisseurs', 'gens' => $gens]; }
    $muet = ($lus['b2c'] ?? null) === null && ($lus['b2b'] ?? null) === null && ($lus['f'] ?? null) === null;
    return ['groupes' => $groupes, 'muet' => $muet];
}

/** The clients of one kind that the search finds, those with an e-mail; nothing when TF Buddy does not answer. */
function bmClients(mixed $liste, string $type, string $q): array
{
    $all = pclListeDe($liste, $type);
    if ($all === []) { return []; }
    $gens = [];
    foreach (pclChercher(array_values($all), $q) as $c) {
        if (($c['email'] ?? '') === '') { continue; }
        $gens[] = ['nom' => $c['nom'], 'ou' => (string) ($c['ville'] ?? ''), 'email' => $c['email']];
        if (count($gens) >= BM_CONTACTS_MAX) { break; }
    }
    return $gens;
}

/** Does every word of the search stand in this text? */
function bmTrouve(string $texte, array $mots): bool
{
    $cle = mb_strtolower($texte);
    foreach ($mots as $m) { if (!str_contains($cle, $m)) { return false; } }
    return true;
}

/** The suppliers the search finds, then the people of those suppliers; a supplier without an e-mail comes by its contacts. */
function bmFournisseurs(int $shop, mixed $d, string $q): array
{
    $mots = array_values(array_filter(preg_split('/\s+/', mb_strtolower($q)) ?: [], static fn ($m) => $m !== ''));
    if ($d === null) { [$d] = achLire('/material-suppliers', 15); }
    $F = [];
    foreach (achListe($d) as $f) {
        $x = achFournisseur($f);
        if ($x['id'] > 0 && bmTrouve($x['nom'] . ' ' . $x['email'], $mots)) { $F[] = $x; }
        if (count($F) >= BM_CONTACTS_MAX) { break; }
    }
    if ($F === []) { return []; }
    $chemins = [];
    foreach ($F as $f) { $chemins['p' . $f['id']] = '/shops/' . $shop . '/material-suppliers/' . $f['id'] . '/contacts'; }
    $P = achParallele($chemins, 15);
    $gens = [];
    foreach ($F as $f) {
        if ($f['email'] !== '') { $gens[] = ['nom' => $f['nom'], 'ou' => '', 'email' => $f['email']]; }
        foreach (achListe($P['p' . $f['id']] ?? null) as $c) {
            $p = achContact($c);
            if ($p['nom'] !== '' && $p['email'] !== '' && $p['email'] !== $f['email']) { $gens[] = ['nom' => $p['nom'], 'ou' => $f['nom'], 'email' => $p['email']]; }
        }
    }
    return array_slice($gens, 0, BM_CONTACTS_MAX);
}

/* Reading */

/** A text of the address (« ?dossier=… »), never an array. */
function bmTexteDe(array $from, string $key, string $default = ''): string { return is_string($from[$key] ?? null) ? $from[$key] : $default; }

/** The folder asked for, only when the mailbox has it. */
function bmDossierDemande(object $s, string $raw): string
{
    $raw = $raw === '' ? 'INBOX' : $raw;
    foreach ($s->dossiers() as $f) { if ($f['brut'] === $raw) { return $raw; } }
    throw new RuntimeException('ce dossier n’est plus dans la boîte');
}

/**
 * The folder that holds a role: [raw name, created now?]. A new OVH mailbox often has only its inbox: the folder is then
 * created under the name of the OVH webmail, next to the ones that are there, so that phones and the webmail use the same.
 */
function bmDossierRole(object $s, string $role): array
{
    $folders = $s->dossiers();
    foreach ($folders as $f) { if ($f['role'] === $role) { return [$f['brut'], false]; } }
    $parent = null;
    foreach ($folders as $f) {
        if ($f['role'] === null || $f['role'] === 'inbox') { continue; }
        $i = strrpos($f['brut'], $s->separateur);
        $parent = $i === false ? '' : substr($f['brut'], 0, $i + 1);
        break;
    }
    return [$s->creerDossier(BM_ROLES_CREES[$role][0], BM_ROLES_CREES[$role][1], $parent), true];
}

/** An attachment in the IMAP structure: a file name, or a part announced as attached. */
function bmStructurePj(mixed $structure): bool
{
    if (!is_array($structure)) { return false; }
    foreach ($structure as $i => $x) {
        if (is_string($x) && in_array(strtoupper($x), ['ATTACHMENT', 'FILENAME', 'NAME'], true) && $i % 2 === 0) { return true; }
        if (is_array($x) && bmStructurePj($x)) { return true; }
    }
    return false;
}

/** The date of an e-mail in ISO: its header, else its arrival in the mailbox. */
function bmDate(?string $header, ?string $arrival): ?string
{
    foreach ([$header, $arrival] as $v) {
        $t = $v ? strtotime((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $v)) : false;
        if ($t !== false) { return date('c', $t); }
    }
    return null;
}

/** What UID SEARCH receives; e-mails that another program marked « deleted » are left out. */
function bmCriteres(string $q): array
{
    $q = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', mb_substr($q, 0, 120)));
    return $q === '' ? ['UNDELETED'] : ['UNDELETED', ' TEXT ', ['ch' => $q]];
}

/** @return string[] the flags in lower case */
function bmDrapeaux(array $m): array { return array_map('strtolower', array_map('strval', (array) ($m['FLAGS'] ?? []))); }

/**
 * The e-mails of the open folder that a search and a kind leave, the latest first, and the highest number of the folder then.
 * $until: that number as the list gave it. What came later is left out before the kinds look at the latest ones.
 */
function bmChoisis(object $s, array $c, string $folder, string $q, string $tri, int $until = PHP_INT_MAX): array
{
    $old = static fn (array $l): array => array_values(array_filter($l, static fn ($u) => $u <= $until));
    $uids = $old($s->recents(bmCriteres($q)));
    $kind = array_search($tri, BM_GENRES, true);
    if ($kind === false) { return [$uids, $uids ? max($uids) : 0]; }
    $every = trim($q) === '' ? $uids : $old($s->recents(['UNDELETED']));
    $kinds = bmTrier($s, $c, $folder, $every);
    return [array_values(array_filter($uids, static fn ($u) => ($kinds[$u] ?? null) === $kind)), $every ? max($every) : 0];
}

function bmMessages(array $c): array
{
    $s = bmImap($c);
    $folder = bmDossierDemande($s, bmTexteDe($_GET, 'dossier'));
    $s->ouvrirDossier($folder);
    [$uids, $last] = bmChoisis($s, $c, $folder, bmTexteDe($_GET, 'q'), bmTexteDe($_GET, 'tri'));
    $page = max(1, min(100000, (int) (is_scalar($_GET['page'] ?? null) ? $_GET['page'] : 1)));
    $slice = array_slice($uids, ($page - 1) * BM_PAGE, BM_PAGE);
    $read = $s->lire($slice, 'UID FLAGS INTERNALDATE BODYSTRUCTURE BODY.PEEK[HEADER.FIELDS (TO DATE ' . BM_TRI_ENTETES . ')]');
    $list = [];
    foreach ($slice as $uid) {
        $m = $read[$uid] ?? null;
        if ($m === null) { continue; }
        [$e] = bmMimeCouper((string) ($m['BODY[HEADER]'] ?? ''));
        $flags = bmDrapeaux($m);
        $list[] = ['uid' => $uid, 'de' => bmAdresses($e['from'] ?? '')[0] ?? null, 'a' => bmAdresses($e['to'] ?? ''), 'objet' => bmEntete($e['subject'] ?? ''),
            'date' => bmDate($e['date'] ?? null, isset($m['INTERNALDATE']) ? (string) $m['INTERNALDATE'] : null),
            'lu' => in_array('\\seen', $flags, true), 'repondu' => in_array('\\answered', $flags, true), 'pj' => bmStructurePj($m['BODYSTRUCTURE'] ?? null), 'genre' => bmGenre($e, $c['adresse'])];
    }
    return ['dossier' => $folder, 'page' => $page, 'parPage' => BM_PAGE, 'total' => count($uids), 'dernier' => $last, 'messages' => $list];
}

/** Taking a heavy e-mail apart, or writing one, holds it several times in memory. */
function bmMemoire(): void
{
    $memory = ini_parse_quantity((string) ini_get('memory_limit'));
    if ($memory > 0 && $memory < 384 * 1024 * 1024) { @ini_set('memory_limit', '384M'); }
}

/** The e-mail asked for: [session, folder, uid, what the server says of it (null: gone), too heavy to be read whole?]. */
function bmDemande(array $c, array $from): array
{
    $s = bmImap($c);
    $folder = bmDossierDemande($s, bmTexteDe($from, 'dossier'));
    $uid = (int) (is_scalar($from['uid'] ?? null) ? $from['uid'] : 0);
    $s->ouvrirDossier($folder);
    $m = $uid > 0 ? ($s->lire([$uid], 'UID FLAGS INTERNALDATE RFC822.SIZE')[$uid] ?? null) : null;
    $size = (int) ($m['RFC822.SIZE'] ?? 0);
    if ($size > 5000000 && $size <= BM_TAILLE_MAX) { bmMemoire(); }
    return [$s, $folder, $uid, $m, $size > BM_TAILLE_MAX];
}

const BM_PARTI = 'Cet e-mail n’est plus dans ce dossier.';

/** One e-mail, marked as read; its HTML is cleaned. */
function bmMessage(array $c): array
{
    [$s, $folder, $uid, $m, $heavy] = bmDemande($c, $_GET);
    if ($m === null) { return bmErreur(404, BM_PARTI); }
    $raw = (string) ($s->lire([$uid], $heavy ? 'UID BODY.PEEK[HEADER]' : 'UID BODY.PEEK[]')[$uid][$heavy ? 'BODY[HEADER]' : 'BODY[]'] ?? '');
    $read = bmMimeLire($raw); $e = $read['entetes'];
    $content = $heavy ? ['texte' => '', 'html' => null, 'pieces' => [], 'cids' => []] : bmMimeContenu($read);
    $flags = bmDrapeaux($m);
    if (!in_array('\\seen', $flags, true)) { $s->drapeaux([$uid], '+', '\\Seen'); }
    // The embedded pictures travel inside the HTML: its frame has no access to the Panel, not even to ask for them.
    if ($content['cids']) { bmMemoire(); }
    $parts = array_column($read['feuilles'], null, 'id'); $left = BM_IMAGES_MAX;
    $picture = static function (string $id) use ($parts, &$left): string {
        $f = $parts[$id]; $left -= strlen($f['octets']);
        return $left < 0 || !preg_match('#^image/[\w.+-]+$#D', $f['type']) ? '' : 'data:' . $f['type'] . ';base64,' . base64_encode($f['octets']);
    };
    $html = $content['html'] !== null ? bmHtmlPropre($content['html'], $content['cids'], $picture) : '';
    $from = bmAdresses($e['from'] ?? '')[0] ?? null;
    return ['uid' => $uid, 'dossier' => $folder, 'objet' => bmEntete($e['subject'] ?? ''), 'de' => $from, 'repondreA' => bmAdresses($e['reply-to'] ?? '')[0] ?? $from,
        'a' => bmAdresses($e['to'] ?? ''), 'cc' => bmAdresses($e['cc'] ?? ''), 'date' => bmDate($e['date'] ?? null, isset($m['INTERNALDATE']) ? (string) $m['INTERNALDATE'] : null),
        'texte' => $content['texte'], 'html' => $html !== '' ? $html : null, 'lourd' => $heavy, 'pieces' => $content['pieces'],
        'repondu' => in_array('\\answered', $flags, true), 'moi' => $c['adresse']];
}

/** The headers of a file of an e-mail: pictures and PDF can be shown, everything else is only downloaded. */
function bmFichier(array $f, bool $download): array
{
    $type = strtolower($f['type']);
    $shown = $type === 'application/pdf' || preg_match('#^image/(png|jpe?g|gif|webp)$#D', $type) === 1;
    $name = bmUneLigne($f['nom']) !== '' ? bmUneLigne($f['nom']) : ($type === 'message/rfc822' ? 'e-mail.eml' : 'piece-' . $f['id']);
    return ['Content-Type' => $shown ? $type : 'application/octet-stream', 'Content-Length' => (string) strlen($f['octets']), 'X-Content-Type-Options' => 'nosniff',
        'Content-Disposition' => ($shown && !$download ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^\w.\-]/', '_', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name)]
        + ($type === 'application/pdf' ? [] : ['Content-Security-Policy' => "default-src 'none'; sandbox"]);   // the PDF reader of the browser does not open in a sandbox
}

/** Sends one file of an e-mail and ends the request, or answers with the error. */
function bmPiece(array $c): array
{
    [$s, , $uid, $m, $heavy] = bmDemande($c, $_GET);
    if ($m === null) { return bmErreur(404, BM_PARTI); }
    if ($heavy) { return bmErreur(413, 'Cet e-mail est trop lourd pour le Panel : ouvrez-le dans votre messagerie.'); }
    $part = bmTexteDe($_GET, 'partie');
    foreach (bmMimeLire((string) ($s->lire([$uid], 'UID BODY.PEEK[]')[$uid]['BODY[]'] ?? ''))['feuilles'] as $f) {
        if ($f['id'] !== $part) { continue; }
        foreach (bmFichier($f, !empty($_GET['telecharger'])) as $name => $value) { header($name . ': ' . $value); }
        echo $f['octets'];
        exit;
    }
    return bmErreur(404, 'Cette pièce jointe n’est plus dans l’e-mail.');
}

/* Filing away */

/**
 * A gesture on e-mails of one folder: `uids`, or `tout` {q, tri, dernier, total}: all those the list shows, up to its latest
 * one (what came in since then was not seen, so it stays), and only while there are as many as it showed: pressed again after
 * a lost answer, older ones must not go in their place. What was moved comes back with its new folder and numbers, to undo it.
 */
function bmGeste(array $c, array $b): array
{
    $action = bmTexteDe($b, 'action');
    if (!in_array($action, ['lu', 'nonlu', 'archiver', 'corbeille', 'spam', 'reception', 'deplacer', 'effacer'], true)) { return bmErreur(422, 'geste inconnu'); }
    $uids = array_values(array_unique(array_filter(array_map(static fn ($u) => is_scalar($u) ? (int) $u : 0, is_array($b['uids'] ?? null) ? $b['uids'] : []), static fn ($u) => $u > 0)));
    $all = is_array($b['tout'] ?? null) ? $b['tout'] : null;
    $last = is_int($all['dernier'] ?? null) ? $all['dernier'] : 0; $shown = is_int($all['total'] ?? null) ? $all['total'] : 0; $kind = bmTexteDe($all ?? [], 'tri');
    if ($all === null ? !$uids || count($uids) > BM_GESTE_MAX : $last < 1 || $shown < 1 || ($kind !== '' && !in_array($kind, BM_GENRES, true))) { return bmErreur(422, 'Choisissez de 1 à ' . BM_GESTE_MAX . ' e-mails.'); }
    $new = trim(bmTexteDe($b, 'nouveau')); $to = bmTexteDe($b, 'vers');
    if ($action === 'deplacer' && $new === '' && $to === '') { return bmErreur(422, 'Choisissez un dossier.'); }
    if ($action === 'deplacer' && $new !== '' && !preg_match('/^[\p{L}\p{N} _&\'’()-]{1,40}$/uD', $new)) { return bmErreur(422, 'Le nom d’un dossier : 40 lettres et chiffres au plus, sans point ni barre.'); }

    @set_time_limit(120);
    $s = bmImap($c);
    $folder = bmDossierDemande($s, bmTexteDe($b, 'dossier'));
    $folders = $s->dossiers(); $before = array_column($folders, 'brut');
    if ($action === 'effacer' && !in_array(array_column($folders, 'role', 'brut')[$folder] ?? null, ['trash', 'junk'], true)) { return bmErreur(409, 'On n’efface que depuis la corbeille ou les indésirables.'); }
    $role = ['archiver' => 'archive', 'corbeille' => 'trash', 'spam' => 'junk'][$action] ?? null;
    if ($action === 'reception') { $to = 'INBOX'; } elseif ($role !== null) { [$to] = bmDossierRole($s, $role); }
    elseif ($action === 'deplacer') { $to = $new !== '' ? $s->creerDossier($new) : bmDossierDemande($s, $to); } else { $to = null; }
    if ($to === $folder) { return bmErreur(409, 'Ces e-mails y sont déjà.'); }

    $s->ouvrirDossier($folder);
    if ($all !== null) {
        [$uids] = bmChoisis($s, $c, $folder, bmTexteDe($all, 'q'), $kind, $last);
        if (count($uids) !== $shown) { return bmErreur(409, 'La liste a changé : choisissez à nouveau.'); }
        $uids = array_slice($uids, 0, BM_GESTE_MAX);
    }
    $moved = null;
    if ($to !== null) { $moved = $s->deplacer($uids, $to); }
    elseif ($action === 'effacer') { $s->effacer($uids); }
    else { $s->drapeaux($uids, $action === 'lu' ? '+' : '-', '\\Seen'); }
    return ['ok' => true, 'n' => count($uids), 'vers' => $to, 'uids' => $moved,
        'cree' => $to !== null && !in_array($to, $before, true) ? ($role !== null ? BM_ROLES_CREES[$role][0] : $new) : null] + ($all !== null ? ['pris' => $uids] : []);
}
