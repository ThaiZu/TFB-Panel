<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DOMDocument;
use DOMElement;
use DOMNode;
use RuntimeException;
use SensitiveParameter;

/*
 * The mailbox of the shop: the protocols, without a library (the server has neither the imap extension nor a mail package).
 *
 *   BmImap      one IMAP session (RFC 3501). The literals {n} are read byte for byte.
 *   bmMime…     a raw e-mail → its parts, its text, its HTML, its attachments.
 *   bmComposer  an e-mail to send: text and HTML, answer to another one, attachments.
 *   BmSmtp      sending through the server of the mailbox.
 *
 * Ported from the shop dashboard. The messages of the exceptions are in French and never hold the password.
 */

/** The address or the password is refused; a server that is down is a plain RuntimeException. */
final class BmRefus extends RuntimeException
{
    /** $reponse: the words of the server, as they came. */
    public function __construct(string $message, public readonly string $reponse = '') { parent::__construct($message); }
}
/** Sent, but not to everybody. */
final class BmPartiel extends RuntimeException {}
/** The message was handed over and the server did not answer: it may have left. Never send it again on your own. */
final class BmIncertain extends RuntimeException {}

/** A server « host:port:ssl|tls|aucune ». « aucune » (no encryption) only exists for this very machine, in the tests. */
function bmServeur(string $value, string $default): array
{
    $p = explode(':', trim($value) !== '' ? trim($value) : $default);
    $host = strtolower(trim($p[0]));
    $port = (int) ($p[1] ?? 0);
    $security = in_array($p[2] ?? '', ['ssl', 'tls', 'aucune'], true) ? $p[2] : 'ssl';
    if ($security === 'aucune' && !in_array($host, ['127.0.0.1', 'localhost'], true)) { $security = 'ssl'; }
    return ['hote' => $host, 'port' => $port > 0 ? $port : 993, 'securite' => $security];
}

/** @return resource an open line; the certificate is always checked */
function bmConnecter(array $server, int $timeout = 12)
{
    $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $server['hote'], 'SNI_enabled' => true]]);
    $line = @stream_socket_client(($server['securite'] === 'ssl' ? 'ssl://' : 'tcp://') . $server['hote'] . ':' . $server['port'], $errno, $error, $timeout, STREAM_CLIENT_CONNECT, $context);
    if ($line === false) {
        error_log('Mailbox: ' . $server['hote'] . ':' . $server['port'] . ' cannot be reached: ' . trim($error ?: (string) $errno));
        throw new RuntimeException('le serveur mail ne répond pas. Réessayez dans un moment');
    }
    stream_set_timeout($line, 30);
    return $line;
}

/* IMAP */

final class BmImap
{
    /** @var resource */
    private $fp;
    private int $n = 0;
    public array $caps = [];
    public ?string $dossier = null;
    /** The separator of the folder names, from the last LIST. */
    public string $separateur = '.';
    /** E-mails handled by one command: a long list of numbers would not fit on the line of every server. */
    private const LOT = 500;
    /** The numbers of the e-mails of the open folder only hold while this one stays the same. */
    public int $validite = 0;

    public static function ouvrir(array $server, string $user, #[SensitiveParameter] string $password): self
    {
        $s = new self();
        $s->fp = bmConnecter($server);
        if (!preg_match('/^\* (OK|PREAUTH)/', $s->ligne())) { throw new RuntimeException('le serveur de la boîte refuse la connexion'); }
        if ($server['securite'] === 'tls') {
            [$st] = $s->cmd('STARTTLS');
            if ($st !== 'OK' || !@stream_socket_enable_crypto($s->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { throw new RuntimeException('le chiffrement (STARTTLS) a échoué'); }
        }
        [$st, $text] = $s->cmdParts(['LOGIN ', ['ch' => $user], ' ', ['ch' => $password]]);
        // RFC 5530: these answers speak of the server, not of the password.
        if ($st !== 'OK' && preg_match('/^\[(UNAVAILABLE|LIMIT|INUSE|SERVERBUG|CONTACTADMIN)/i', $text)) { throw new RuntimeException('la boîte n’est pas disponible pour le moment'); }
        if ($st !== 'OK') { throw new BmRefus('la boîte refuse l’adresse ou le mot de passe', $text); }
        $s->lireCapacites($text);
        if (!$s->caps) { foreach ($s->cmd('CAPABILITY')[2] as [$t]) { $s->lireCapacites('[' . $t . ']'); } }
        return $s;
    }

    public function __destruct()
    {
        if (is_resource($this->fp ?? null)) { @fwrite($this->fp, 'Z' . ($this->n + 1) . " LOGOUT\r\n"); @fclose($this->fp); }
    }

    private function lireCapacites(string $text): void
    {
        if (preg_match('/\[CAPABILITY ([^\]]+)\]/i', $text, $m)) { $this->caps = array_map('strtoupper', preg_split('/\s+/', trim($m[1]))); }
    }

    /** A whole line, however long (a list of e-mails can be longer than the buffer). */
    private function ligne(): string
    {
        $l = '';
        do {
            $b = @fgets($this->fp, 1 << 16);
            if ($b === false) { throw new RuntimeException('le serveur de la boîte ne répond plus'); }
            $l .= $b;
        } while (!str_ends_with($l, "\n"));
        return $l;
    }

    /** An IMAP string: an atom when possible, else quoted, else a literal (8 bits, line breaks). */
    private static function chaine(string $v): array|string
    {
        if (preg_match('/^[\x21\x23\x24\x26\x27\x2B-\x5A\x5E-\x7A\x7C\x7E]+$/D', $v)) { return $v; }
        if (preg_match('/^[\x20-\x7E]*$/D', $v)) { return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $v) . '"'; }
        return ['lit' => $v];
    }

    public function cmd(string $c): array { return $this->cmdParts([$c]); }

    /**
     * One command, in pieces: raw text, ['ch' => string to quote], ['lit' => bytes sent as a literal].
     * Returns [OK | NO | BAD, text of the status, untagged answers [[text, literals]]].
     */
    public function cmdParts(#[SensitiveParameter] array $parts): array
    {
        $tag = 'A' . (++$this->n);
        $plus = in_array('LITERAL+', $this->caps, true);
        $buffer = $tag . ' ';
        foreach ($parts as $p) {
            if (is_array($p) && array_key_exists('ch', $p)) { $p = self::chaine((string) $p['ch']); }
            if (!is_array($p)) { $buffer .= $p; continue; }
            $bytes = (string) $p['lit'];
            $this->ecrire($buffer . '{' . strlen($bytes) . ($plus ? '+' : '') . "}\r\n");
            $buffer = '';
            if (!$plus) {
                $l = $this->ligne();
                if (!str_starts_with($l, '+')) { return ['BAD', trim($l), []]; }
            }
            $this->ecrire($bytes);
        }
        $this->ecrire($buffer . "\r\n");
        return $this->lireReponse($tag);
    }

    private function ecrire(#[SensitiveParameter] string $bytes): void
    {
        if (@fwrite($this->fp, $bytes) !== strlen($bytes)) { throw new RuntimeException('le serveur de la boîte ne répond plus'); }
    }

    /** Reads up to the tagged line; the literals of each answer « * … » are kept apart (marks \x01n\x02). */
    private function lireReponse(string $tag): array
    {
        $untagged = [];
        while (true) {
            $l = $this->ligne();
            $text = ''; $literals = [];
            while (preg_match('/\{(\d+)\+?\}\r?\n$/', $l, $m)) {
                $text .= substr($l, 0, -strlen($m[0])) . "\x01" . count($literals) . "\x02";
                $bytes = '';
                while (strlen($bytes) < (int) $m[1]) {
                    $b = @fread($this->fp, min(1 << 16, (int) $m[1] - strlen($bytes)));
                    if ($b === false || $b === '') { throw new RuntimeException('le serveur de la boîte a coupé la lecture'); }
                    $bytes .= $b;
                }
                $literals[] = $bytes;
                $l = $this->ligne();
            }
            $text .= rtrim($l, "\r\n");
            if (str_starts_with($text, $tag . ' ')) {
                $r = substr($text, strlen($tag) + 1);
                $status = strtoupper((string) strtok($r, ' '));
                return [$status, trim(substr($r, strlen($status))), $untagged];
            }
            if (str_starts_with($text, '* ')) { $untagged[] = [substr($text, 2), $literals]; }
        }
    }

    /** The text of an answer as tokens: strings, null (NIL), lists; the literals take their bytes back. */
    public static function jetons(string $s, array $literals): array
    {
        $i = 0; $n = strlen($s);
        $read = static function () use (&$read, &$i, $s, $n, $literals): array {
            $out = [];
            while ($i < $n) {
                $c = $s[$i];
                if ($c === ' ') { $i++; continue; }
                if ($c === ')') { $i++; return $out; }
                if ($c === '(') { $i++; $out[] = $read(); continue; }
                if ($c === '"') {
                    $i++; $v = '';
                    while ($i < $n && $s[$i] !== '"') { if ($s[$i] === '\\' && $i + 1 < $n) { $i++; } $v .= $s[$i]; $i++; }
                    $i++; $out[] = $v; continue;
                }
                if ($c === "\x01" && ($j = strpos($s, "\x02", $i)) !== false) { $out[] = (string) ($literals[(int) substr($s, $i + 1, $j - $i - 1)] ?? ''); $i = $j + 1; continue; }
                $v = '';
                while ($i < $n && !in_array($s[$i], [' ', '(', ')'], true)) {
                    if ($s[$i] === '[') { $j = strpos($s, ']', $i); $j = $j === false ? $n - 1 : $j; $v .= substr($s, $i, $j - $i + 1); $i = $j + 1; continue; }
                    $v .= $s[$i]; $i++;
                }
                $out[] = strtoupper($v) === 'NIL' ? null : $v;
            }
            return $out;
        };
        return $read();
    }

    /**
     * The roles known by the NAME of the folder, when the server does not announce them: French, Dutch, English, German.
     * « bin » alone, not « binnenkomend » (the inbox in Dutch).
     */
    public const ROLES_NOMS = [
        'sent' => '/^(sent|envoy|messages envoy|éléments envoy|elements envoy|verzonden|verstuurd|gesendet)/u',
        'archive' => '/^(archiv|archief)/u',
        'trash' => '/^(trash|corbeille|deleted|bin$|éléments supprim|elements supprim|messages supprim|prullenbak|verwijderd|papierkorb)/u',
        'drafts' => '/^(draft|brouillon|concept|entw)/u',
        'junk' => '/^(junk|spam|courrier indésirable|indésirable|ongewenst|bulk)/u',
    ];

    /** A folder name without its prefixes « INBOX. » — all of them: some mail programs added a second one. */
    public static function nomCourt(string $name): string
    {
        return trim((string) preg_replace('/^(\s*INBOX\s*[.\/])+/iu', '', trim($name)));
    }

    /** The role of a folder: what the server announces, else its name. */
    public static function roleDe(string $raw, string $name, array $flags): ?string
    {
        if (strtoupper(trim($raw)) === 'INBOX') { return 'inbox'; }
        foreach (['\\sent' => 'sent', '\\archive' => 'archive', '\\trash' => 'trash', '\\drafts' => 'drafts', '\\junk' => 'junk'] as $flag => $role) { if (in_array($flag, $flags, true)) { return $role; } }
        $short = mb_strtolower(self::nomCourt($name));
        foreach (self::ROLES_NOMS as $role => $pattern) { if (preg_match($pattern, $short)) { return $role; } }
        return null;
    }

    /** The folders: [{nom (UTF-8), brut, role inbox|sent|archive|trash|drafts|junk|null}]. */
    public function dossiers(): array
    {
        [$st, , $answers] = $this->cmd('LIST "" "*"');
        if ($st !== 'OK') { throw new RuntimeException('les dossiers de la boîte ne se lisent pas'); }
        $out = []; $seen = []; $named = [];
        foreach ($answers as [$t, $literals]) {
            if (!preg_match('/^LIST /i', $t)) { continue; }
            $j = self::jetons(substr($t, 5), $literals);
            $flags = array_map('strtolower', array_map('strval', (array) ($j[0] ?? [])));
            if (is_string($j[1] ?? null) && strlen($j[1]) === 1) { $this->separateur = $j[1]; }
            $raw = (string) ($j[2] ?? '');
            if ($raw === '' || in_array('\\noselect', $flags, true) || in_array('\\nonexistent', $flags, true)) { continue; }
            $name = @mb_convert_encoding($raw, 'UTF-8', 'UTF7-IMAP') ?: $raw;
            // One folder per role: two « Corbeille » would be two identical lines. The one that announces it, else the plainest
            // name (« Archives » before « Archives 2020 »).
            $role = self::roleDe($raw, $name, $flags);
            if ($role !== null && $role !== self::roleDe($raw, '', $flags)) { $named[$role][count($out)] = mb_strlen(self::nomCourt($name)); $role = null; }
            if ($role !== null && isset($seen[$role])) { $role = null; }
            if ($role !== null) { $seen[$role] = true; }
            $out[] = ['nom' => $name, 'brut' => $raw, 'role' => $role];
        }
        foreach (array_diff_key($named, $seen) as $role => $lengths) { $out[array_search(min($lengths), $lengths, true)]['role'] = $role; }
        return $out;
    }

    /** The prefix of the personal folders: NAMESPACE when the server has it, else what the folders show. */
    public function prefixe(array $folders): string
    {
        if (in_array('NAMESPACE', $this->caps, true)) {
            [$st, , $answers] = $this->cmd('NAMESPACE');
            foreach ($st === 'OK' ? $answers : [] as [$t, $literals]) {
                if (!preg_match('/^NAMESPACE /i', $t)) { continue; }
                $own = self::jetons(substr($t, 10), $literals)[0][0] ?? null;
                if (is_array($own) && is_string($own[0] ?? null)) {
                    if (is_string($own[1] ?? null) && strlen($own[1]) === 1) { $this->separateur = $own[1]; }
                    return $own[0];
                }
            }
        }
        $others = array_filter($folders, static fn ($d) => strtoupper($d['brut']) !== 'INBOX');
        $prefix = 'INBOX' . $this->separateur;
        return $others && !array_filter($others, static fn ($d) => stripos($d['brut'], $prefix) !== 0) ? $prefix : '';
    }

    /**
     * Creates a folder and subscribes to it, so that webmails and phones show it. $use: \Archive, \Trash, \Sent…
     * $parent: the raw path to create it under, instead of the prefix of the personal folders. Returns its raw name.
     */
    public function creerDossier(string $name, ?string $use = null, ?string $parent = null): string
    {
        $folders = $this->dossiers();
        $raw = ($parent ?? $this->prefixe($folders)) . mb_convert_encoding($name, 'UTF7-IMAP', 'UTF-8');
        foreach ($folders as $d) { if (strcasecmp($d['brut'], $raw) === 0) { return $d['brut']; } }
        $st = 'NO'; $text = '';
        if ($use !== null && in_array('CREATE-SPECIAL-USE', $this->caps, true)) { [$st, $text] = $this->cmdParts(['CREATE ', ['ch' => $raw], ' (USE (' . $use . '))']); }
        if ($st !== 'OK') { [$st, $text] = $this->cmdParts(['CREATE ', ['ch' => $raw]]); }
        if ($st !== 'OK' && !preg_match('/ALREADYEXISTS|already exists/i', $text)) { throw new RuntimeException('la boîte refuse de créer le dossier « ' . $name . ' »'); }
        $this->cmdParts(['SUBSCRIBE ', ['ch' => $raw]]);
        return $raw;
    }

    /** E-mail numbers as a compact set: [1,2,3,7,9,10] → « 1:3,7,9:10 ». */
    public static function ensemble(array $uids): string
    {
        $u = array_values(array_unique(array_filter(array_map('intval', $uids), static fn ($x) => $x > 0)));
        sort($u);
        $out = [];
        for ($i = 0, $n = count($u); $i < $n; $i++) {
            $first = $u[$i];
            while ($i + 1 < $n && $u[$i + 1] === $u[$i] + 1) { $i++; }
            $out[] = $first === $u[$i] ? (string) $first : $first . ':' . $u[$i];
        }
        return implode(',', $out);
    }

    /** How many e-mails and how many unread, without opening the folder. */
    public function etat(string $raw): array
    {
        [$st, , $answers] = $this->cmdParts(['STATUS ', ['ch' => $raw], ' (MESSAGES UNSEEN)']);
        $r = ['total' => null, 'nonLus' => null];
        foreach ($st === 'OK' ? $answers : [] as [$t]) {
            if (preg_match('/MESSAGES (\d+)/i', $t, $m)) { $r['total'] = (int) $m[1]; }
            if (preg_match('/UNSEEN (\d+)/i', $t, $m)) { $r['nonLus'] = (int) $m[1]; }
        }
        return $r;
    }

    public function ouvrirDossier(string $raw): void
    {
        if ($this->dossier === $raw) { return; }
        [$st, , $answers] = $this->cmdParts(['SELECT ', ['ch' => $raw]]);
        if ($st !== 'OK') { $this->dossier = null; throw new RuntimeException('ce dossier de la boîte ne s’ouvre pas'); }
        $this->validite = 0;
        foreach ($answers as [$t]) { if (preg_match('/^OK \[UIDVALIDITY (\d+)\]/i', $t, $m)) { $this->validite = (int) $m[1]; } }
        $this->dossier = $raw;
    }

    /** UID SEARCH: the e-mails of the open folder, oldest first. $criteria: pieces of cmdParts. */
    public function chercher(array $criteria): array
    {
        $utf8 = false;
        foreach ($criteria as $c) { if (is_array($c) && preg_match('/[^\x00-\x7F]/', (string) ($c['ch'] ?? $c['lit'] ?? ''))) { $utf8 = true; } }
        $uids = $this->trouver(['UID SEARCH ' . ($utf8 ? 'CHARSET UTF-8 ' : ''), ...$criteria]);
        sort($uids);
        return $uids;
    }

    /** The same, the latest first by the time it came: an e-mail moved back has a new number, and takes its place again. */
    public function recents(array $criteria): array
    {
        if (!in_array('SORT', $this->caps, true)) { return array_reverse($this->chercher($criteria)); }
        return $this->trouver(['UID SORT (REVERSE ARRIVAL REVERSE DATE) UTF-8 ', ...$criteria]);
    }

    private function trouver(array $command): array
    {
        [$st, , $answers] = $this->cmdParts($command);
        if ($st !== 'OK') { throw new RuntimeException('la recherche dans la boîte a échoué'); }
        $uids = [];
        foreach ($answers as [$t]) { if (preg_match('/^(?:SEARCH|SORT)\b(.*)$/i', $t, $m)) { foreach (preg_split('/\s+/', trim($m[1])) as $x) { if (ctype_digit($x)) { $uids[] = (int) $x; } } } }
        return $uids;
    }

    /** UID FETCH: [uid => [item => value]] (FLAGS, INTERNALDATE, RFC822.SIZE, BODYSTRUCTURE, BODY[…]). */
    public function lire(array $uids, string $items): array
    {
        if (!$uids) { return []; }
        [$st, , $answers] = $this->cmd('UID FETCH ' . self::ensemble($uids) . ' (' . $items . ')');
        if ($st !== 'OK') { throw new RuntimeException('la lecture des e-mails a échoué'); }
        $out = [];
        foreach ($answers as [$t, $literals]) {
            if (!preg_match('/^\d+ FETCH /i', $t)) { continue; }
            $l = (array) (self::jetons(substr($t, stripos($t, 'FETCH') + 6), $literals)[0] ?? []);
            $m = [];
            for ($i = 0; $i + 1 < count($l); $i += 2) {
                // BODY[HEADER.FIELDS (…)] → BODY[HEADER]; BODY.PEEK comes back as BODY.
                $m[preg_replace('/^BODY\[HEADER\.FIELDS[^\]]*\]$/', 'BODY[HEADER]', strtoupper((string) $l[$i]))] = $l[$i + 1];
            }
            if (isset($m['UID'])) { $out[(int) $m['UID']] = $m + ($out[(int) $m['UID']] ?? []); }
        }
        return $out;
    }

    public function drapeaux(array $uids, string $op, string $flags): void
    {
        foreach (array_chunk($uids, self::LOT) as $some) {
            [$st] = $this->cmd('UID STORE ' . self::ensemble($some) . ' ' . $op . 'FLAGS.SILENT (' . $flags . ')');
            if ($st !== 'OK') { throw new RuntimeException('la boîte refuse le changement'); }
        }
    }

    /**
     * Moves to another folder: MOVE when the server has it, else a copy, then the original is taken away. Without UIDPLUS
     * the original only stays marked « deleted » (the lists leave it out): EXPUNGE would also erase what another program marked.
     * Returns the numbers of the e-mails in their new folder, or null when the server does not tell them.
     */
    public function deplacer(array $uids, string $to): ?array
    {
        $move = in_array('MOVE', $this->caps, true);
        $new = [];
        foreach (array_chunk($uids, self::LOT) as $some) {
            $set = self::ensemble($some);
            [$st, $text, $answers] = $this->cmdParts([($move ? 'UID MOVE ' : 'UID COPY ') . $set . ' ', ['ch' => $to]]);
            if ($st !== 'OK') { throw new RuntimeException('le déplacement a échoué'); }
            $said = implode("\n", [$text, ...array_column($answers, 0)]);
            $new = $new !== null && preg_match('/\[COPYUID \d+ \S+ ([\d,:]+)\]/i', $said, $m) ? [...$new, ...self::numeros($m[1])] : null;
            if (!$move) { $this->effacer($some); }
        }
        return $new;
    }

    /** Erases e-mails of the open folder for good. Without UIDPLUS they are only marked: EXPUNGE would also erase what another program marked. */
    public function effacer(array $uids): void
    {
        foreach (array_chunk($uids, self::LOT) as $some) {
            $this->drapeaux($some, '+', '\\Deleted');
            if (in_array('UIDPLUS', $this->caps, true)) { $this->cmd('UID EXPUNGE ' . self::ensemble($some)); }
        }
    }

    /** « 1:3,7 » → [1, 2, 3, 7]. */
    private static function numeros(string $set): array
    {
        $out = [];
        foreach (explode(',', $set) as $x) { [$a, $b] = array_map('intval', explode(':', $x) + [1 => $x]); if (abs($b - $a) <= self::LOT) { array_push($out, ...range(min($a, $b), max($a, $b))); } }
        return $out;
    }

    /** Puts an e-mail in a folder (the copy of what leaves, in « Envoyés »). */
    public function deposer(string $raw, string $message, string $flags = '\\Seen'): bool
    {
        return $this->cmdParts(['APPEND ', ['ch' => $raw], ' (' . $flags . ') ', ['lit' => $message]])[0] === 'OK';
    }
}

/* MIME: reading an e-mail */

/** A text in UTF-8, whatever its charset says (or does not say). */
function bmUtf8(string $s, string $charset = ''): string
{
    $cs = strtolower(trim($charset, " \"'"));
    if (in_array($cs, ['', 'us-ascii', 'utf-8', 'utf8'], true)) {
        if (mb_check_encoding($s, 'UTF-8')) { return $s; }
        // Some letters are UTF-8 all the same: only the broken ones are replaced. None is: the text is Latin.
        return preg_match('/[\xC3-\xDF][\x80-\xBF]|[\xE0-\xEF][\x80-\xBF]{2}/', $s) ? mb_scrub($s, 'UTF-8') : (string) mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
    }
    if (in_array($cs, ['iso-8859-1', 'latin1', 'latin-1'], true)) { $cs = 'Windows-1252'; }   // the usual case, and it has € and ’
    try { $r = @mb_convert_encoding($s, 'UTF-8', $cs); } catch (\ValueError) { $r = @iconv($cs, 'UTF-8//IGNORE', $s); }
    return is_string($r) && ($r !== '' || $s === '') ? $r : bmUtf8($s);
}

/** A decoded header (encoded words =?…?=), in UTF-8. */
function bmEntete(?string $v): string
{
    $v = trim((string) $v);
    if (!str_contains($v, '=?')) { return bmUtf8($v); }
    $word = '=\?([^?\s]+)\?([bBqQ])\?([^?]*)\?=';
    // Words side by side lose the space between them (RFC 2047 §6.2) and are read together: some cut a letter in two.
    return bmUtf8((string) preg_replace_callback('/' . $word . '(?:\s*' . str_replace('(', '(?:', $word) . ')*/', static function (array $m) use ($word): string {
        preg_match_all('/' . $word . '/', $m[0], $words, PREG_SET_ORDER);
        $out = ''; $bytes = ''; $charset = null;
        foreach ($words as [, $cs, $kind, $text]) {
            $cs = strtolower((string) preg_replace('/\*.*$/', '', $cs));
            if ($charset !== null && $cs !== $charset) { $out .= bmUtf8($bytes, $charset); $bytes = ''; }
            $charset = $cs;
            $bytes .= strtoupper($kind) === 'B' ? (string) base64_decode($text) : quoted_printable_decode(str_replace('_', ' ', $text));
        }
        return $out . bmUtf8($bytes, (string) $charset);
    }, $v));
}

/** The parameters of a header (Content-Type, Content-Disposition), names in lower case; RFC 2231 included. */
function bmParams(string $v): array
{
    $out = []; $pieces = [];
    preg_match_all('/;\s*([A-Za-z0-9_.\-]+(?:\*\d+)?\*?)\s*=\s*("(?:[^"\\\\]|\\\\.)*"|[^;]*)/', $v, $found, PREG_SET_ORDER);
    foreach ($found as $m) {
        $k = strtolower($m[1]); $value = trim($m[2]);
        if ($value !== '' && $value[0] === '"') { $value = (string) preg_replace('/\\\\(.)/s', '$1', substr($value, 1, -1)); }
        if (preg_match('/^(.+?)\*(\d+)(\*?)$/', $k, $p)) { $pieces[$p[1]][(int) $p[2]] = [$value, $p[3] === '*']; continue; }
        if (str_ends_with($k, '*')) { $pieces[substr($k, 0, -1)][0] = [$value, true]; continue; }
        $out[$k] = $value;
    }
    foreach ($pieces as $k => $parts) {
        ksort($parts);
        $charset = ''; $text = '';
        foreach ($parts as $i => [$value, $encoded]) {
            if ($encoded && $i === 0 && preg_match("/^([^']*)'[^']*'(.*)$/s", $value, $x)) { $charset = $x[1]; $value = $x[2]; }
            $text .= $encoded ? rawurldecode($value) : $value;
        }
        $out[$k] = bmUtf8($text, $charset);
    }
    return $out;
}

/**
 * The addresses of a header or of a field: [['nom' => …, 'adresse' => …]]. A comma inside quotes, or inside an encoded name, does
 * not cut. $wrong: what is no address, or hides a second one (« c@d.be Marie <a@b.be> »).
 */
function bmAdresses(?string $v, ?array &$wrong = null): array
{
    $wrong = [];
    $v = bmUtf8(trim((string) $v));
    $out = []; $current = ''; $quoted = false; $angle = false;
    for ($i = 0, $n = strlen($v); $i <= $n; $i++) {
        $c = $i < $n ? $v[$i] : ',';
        if ($i === $n) { $quoted = $angle = false; }
        if ($c === '=' && !$quoted && preg_match('/\G=\?[^?\s]+\?[bBqQ]\?[^?\s]*\?=/', $v, $m, 0, $i)) { $current .= $m[0]; $i += strlen($m[0]) - 1; continue; }
        if ($c === '"') { $quoted = !$quoted; }
        if (!$quoted && $c === '<') { $angle = true; }
        if (!$quoted && $c === '>') { $angle = false; }
        if (!in_array($c, [',', ';'], true) || $quoted || $angle) { $current .= $c; continue; }
        $x = trim($current); $current = '';
        if ($x === '') { continue; }
        $before = count($out);
        if (preg_match('/^([^<]*)<([^>]+)>\s*$/s', $x, $m)) {
            if (!str_contains($m[1], '"') && preg_match('/[^\s<>]+@[^\s<>]+/', $m[1], $other) && strcasecmp($other[0], trim($m[2])) !== 0) { $wrong[] = $x; }
            $out[] = ['nom' => trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', bmEntete(trim($m[1], " \t\"'"))), " \t\"'"), 'adresse' => strtolower(trim($m[2]))]; }
        else { preg_match_all('/[^\s<>"]+@[^\s<>"]*/', $x, $m); foreach ($m[0] as $a) { $out[] = ['nom' => '', 'adresse' => strtolower($a)]; } }
        $good = array_filter(array_slice($out, $before), static fn (array $a): bool => filter_var($a['adresse'], FILTER_VALIDATE_EMAIL) !== false);
        if (!$good || count($good) < count($out) - $before) { $wrong[] = $x; }
        array_splice($out, $before, null, $good);
    }
    return $out;
}

/**
 * A raw e-mail → its headers (lower case → last value), its final parts in order [{id, type, params, disposition, nom, cid,
 * octets}], and the tree that holds them. An e-mail attached to another one stays an attachment (.eml).
 */
function bmMimeLire(string $raw): array
{
    $leaves = [];
    [$headers, $tree] = bmMimePartie($raw, '1', $leaves, 0);
    return ['entetes' => $headers, 'feuilles' => $leaves, 'arbre' => $tree];
}

/** Headers (unfolded) and body. */
function bmMimeCouper(string $raw): array
{
    if (preg_match('/^\r?\n/', $raw, $m)) { return [[], substr($raw, strlen($m[0]))]; }   // a part without any header
    $p = preg_split("/\r?\n\r?\n/", $raw, 2);
    $headers = [];
    foreach (preg_split("/\r?\n/", (string) preg_replace("/\r?\n[ \t]+/", ' ', (string) ($p[0] ?? ''))) as $l) {
        if (!str_contains($l, ':')) { continue; }
        [$k, $v] = explode(':', $l, 2);
        $headers[strtolower(trim($k))] = trim($v);
    }
    return [$headers, (string) ($p[1] ?? '')];
}

/** @return array{0: array<string, string>, 1: array|int} headers; the tree: a leaf is its number, a node [kind, children] */
function bmMimePartie(string $raw, string $id, array &$leaves, int $depth): array
{
    [$e, $body] = bmMimeCouper($raw);
    $ct = $e['content-type'] ?? 'text/plain';
    $type = strtolower(trim((string) strtok($ct, ';')));
    if (!str_contains($type, '/')) { $type = 'text/plain'; }
    $params = bmParams($ct);
    if (str_starts_with($type, 'multipart/') && ($params['boundary'] ?? '') !== '' && $depth < 12) {
        $b = preg_quote($params['boundary'], '/');
        // What follows the closing line is no part.
        if (preg_match('/(?:^|\n)--' . $b . '--/', $body, $end, PREG_OFFSET_CAPTURE)) { $body = substr($body, 0, (int) $end[0][1]); }
        $parts = preg_split('/\r?\n?--' . $b . '[ \t]*(?:\r?\n|$)/', "\n" . $body);
        array_shift($parts);   // the preamble
        $children = []; $i = 0;
        foreach ($parts as $part) { if (trim($part) !== '') { $children[] = bmMimePartie($part, $id . '.' . (++$i), $leaves, $depth + 1)[1]; } }
        return [$e, [$type, $children]];
    }
    $encoding = strtolower(trim($e['content-transfer-encoding'] ?? ''));
    $disposition = $e['content-disposition'] ?? '';
    $leaves[] = ['id' => $id, 'type' => $type, 'params' => $params, 'disposition' => strtolower(trim((string) strtok($disposition, ';'))),
        'nom' => bmEntete(bmParams($disposition)['filename'] ?? $params['name'] ?? ''), 'cid' => trim((string) ($e['content-id'] ?? ''), '<> '),
        'octets' => match ($encoding) { 'base64' => (string) base64_decode((string) preg_replace('/\s+/', '', $body)), 'quoted-printable' => quoted_printable_decode($body), default => $body }];
    return [$e, count($leaves) - 1];
}

/** What is shown of an e-mail: the text, the HTML, the attachments, the embedded pictures (cid). */
function bmMimeContenu(array $read): array
{
    $pieces = []; $cids = []; $texts = [];
    foreach ($read['feuilles'] as $n => $f) {
        $attached = $f['disposition'] === 'attachment' || ($f['nom'] !== '' && $f['disposition'] !== 'inline' && !str_starts_with($f['type'], 'text/'));
        if (!$attached && in_array($f['type'], ['text/plain', 'text/html'], true)) { $texts[$n] = bmUtf8($f['octets'], (string) ($f['params']['charset'] ?? '')); continue; }
        if ($f['cid'] !== '' && str_starts_with($f['type'], 'image/')) { $cids[$f['cid']] = $f['id']; }
        $pieces[$attached ? '' . $f['id'] : 'in ' . $f['id']] = ['id' => $f['id'], 'nom' => $f['nom'] !== '' ? $f['nom'] : ($f['type'] === 'message/rfc822' ? 'e-mail-joint.eml' : ($f['type'] === 'text/calendar' ? 'invitation.ics' : 'piece-' . $f['id'])),
            'type' => $f['type'], 'taille' => strlen($f['octets'])];
    }
    // « alternative »: the same content in several forms. Everywhere else the parts follow each other (text, attachment, text).
    $join = static function (array|int $node) use (&$join, $read, $texts): array {
        if (is_int($node)) { return !isset($texts[$node]) ? [null, null] : ($read['feuilles'][$node]['type'] === 'text/html' ? [null, $texts[$node]] : [$texts[$node], null]); }
        [$kind, $children] = $node;
        $children = array_values(array_filter(array_map($join, $children), static fn ($c) => $c !== [null, null]));
        if ($kind === 'multipart/alternative') {
            $text = $html = null;
            foreach ($children as $c) { $text ??= $c[0]; $html = $c[1] ?? $html; }
            return [$text, $html];
        }
        $rich = array_filter($children, static fn ($c) => $c[1] !== null) !== [];
        return [$children ? implode("\n", array_map(static fn ($c) => $c[0] ?? bmHtmlTexte((string) $c[1]), $children)) : null,
            $rich ? implode("\n", array_map(static fn ($c) => $c[1] ?? '<div>' . nl2br(htmlspecialchars((string) $c[0], ENT_QUOTES, 'UTF-8')) . '</div>', $children)) : null];
    };
    [$text, $html] = $join($read['arbre']);
    // A picture the text shows is no attachment; one it does not show (the photo of a phone) would otherwise be seen nowhere.
    preg_match_all('/cid:([^"\'\s>)]+)/i', (string) $html, $m);
    $cids = array_intersect_key($cids, array_flip(array_map(static fn (string $c): string => rawurldecode(html_entity_decode($c, ENT_QUOTES | ENT_HTML5, 'UTF-8')), $m[1])));
    foreach ($cids as $id) { unset($pieces['in ' . $id]); }
    $pieces = array_values($pieces);
    return ['texte' => $text ?? ($html !== null ? bmHtmlTexte($html) : ''), 'html' => $html, 'pieces' => $pieces, 'cids' => $cids];
}

/** The text of an HTML (the quotation in an answer, an e-mail without a text version). */
function bmHtmlTexte(string $h): string
{
    $h = (string) preg_replace('#<(script|style|head)\b.*?</\1>#is', '', $h);
    $h = (string) preg_replace(['#<br\s*/?>#i', '#</(p|div|tr|li|h[1-6]|blockquote)>#i'], "\n", (string) preg_replace('/\s+/', ' ', $h));
    $t = html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = (string) preg_replace(["/[ \t\x{00A0}]+/u", '/ ?\n ?/', '/\n{3,}/'], [' ', "\n", "\n\n"], $t);
    return trim($t);
}

/**
 * The HTML of an e-mail, cleaned for the screen, which also shows it in a frame without scripts: no active element, no
 * « on… » attribute, only web, mail and phone links. $pieceUrl gives the address of an embedded picture (cid:).
 */
function bmHtmlPropre(string $h, array $cids, callable $pieceUrl): string
{
    $doc = new DOMDocument();
    // The marks of Outlook around its variants; then only ASCII, so that no charset announced inside can spoil the letters.
    $h = (string) preg_replace('/<!\[(?:if|endif)[^>]*>/i', '', str_replace("\0", '', $h));
    $h = mb_encode_numericentity(mb_scrub($h, 'UTF-8'), [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
    if (trim($h) === '' || !@$doc->loadHTML('<?xml encoding="UTF-8">' . $h, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_PARSEHUGE)) { return ''; }
    $doc->encoding = 'UTF-8';
    $address = static function (string $cid) use ($cids, $pieceUrl): string { $c = rawurldecode($cid); return isset($cids[$c]) ? (string) $pieceUrl($cids[$c]) : ''; };
    // The frame takes the height of the text: a height taken from the window would make both grow without end.
    $css = static fn (string $v): string => (string) preg_replace_callback('/cid:([^"\'\s>)]+)/i', static fn ($m) => $address($m[1]), (string) preg_replace('/(?<![\w#.-])[\d.]+[sld]?(?:vh|vmin|vmax|vb)\b/i', 'auto', $v));
    $gone = ['script', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'meta', 'link', 'base', 'svg', 'math', 'template', 'noscript', 'audio', 'video', 'title', 'input', 'button', 'select', 'textarea'];
    foreach (iterator_to_array($doc->getElementsByTagName('*')) as $node) {
        /** @var DOMElement $node */
        $name = strtolower($node->nodeName);
        if ($node->parentNode === null) { continue; }
        if (in_array($name, $gone, true)) { $node->parentNode->removeChild($node); continue; }
        if ($name === 'form') {   // its text stays
            while ($node->firstChild) { $node->parentNode->insertBefore($node->firstChild, $node); }
            $node->parentNode->removeChild($node);
            continue;
        }
        if ($name === 'style') { $node->nodeValue = str_replace('<', '', $css(mb_decode_numericentity($node->textContent, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'))); continue; }
        foreach (iterator_to_array($node->attributes) as $attribute) {
            $key = strtolower($attribute->nodeName);
            $value = (string) preg_replace('/[\x00-\x20]+/', '', $attribute->nodeValue);
            if ($key === 'style') { $node->setAttribute('style', $css($attribute->nodeValue)); continue; }
            if ($key === 'href' && $name === 'a' && preg_match('#^(https?:|mailto:|tel:)#i', $value)) { continue; }
            if (in_array($key, ['src', 'background'], true) && preg_match('#^cid:(.+)$#i', $value, $m)) { $node->setAttribute($key, $address($m[1])); continue; }
            if (in_array($key, ['src', 'background', 'srcset'], true) && preg_match('#^(https?:|//|data:image/(png|jpe?g|gif|webp);)#i', $value)) { continue; }
            if (in_array($key, ['alt', 'title', 'class', 'id', 'dir', 'lang', 'width', 'height', 'align', 'valign', 'bgcolor', 'color', 'face', 'size', 'border', 'cellpadding', 'cellspacing', 'colspan', 'rowspan', 'type', 'start', 'nowrap', 'hspace', 'vspace'], true)) { continue; }
            $node->removeAttributeNode($attribute);
        }
    }
    $head = '';
    foreach (iterator_to_array($doc->getElementsByTagName('style')) as $style) { $head .= $doc->saveHTML($style); $style->parentNode->removeChild($style); }
    // What follows « </html> » (a second page, a footer added on the way) becomes a page of its own here: all of them are kept.
    $kept = static function (DOMNode $in) use (&$kept, $doc): string {
        $out = '';
        foreach ($in->childNodes as $child) {
            $name = strtolower($child->nodeName);
            if (in_array($child->nodeType, [XML_COMMENT_NODE, XML_PI_NODE, XML_DOCUMENT_TYPE_NODE, XML_HTML_DOCUMENT_NODE], true) || $name === 'head') { continue; }
            if ($name === 'html') { $out .= $kept($child); continue; }
            if ($name !== 'body') { $out .= $doc->saveHTML($child); continue; }
            // The colour and the background of the page are often on <body>: they stay, on a block.
            $attributes = '';
            foreach (['style', 'bgcolor', 'class', 'dir'] as $k) { if ($child->hasAttribute($k)) { $attributes .= ' ' . $k . '="' . htmlspecialchars($child->getAttribute($k), ENT_QUOTES, 'UTF-8') . '"'; } }
            $out .= $attributes !== '' ? '<div' . $attributes . '>' . $kept($child) . '</div>' : $kept($child);
        }
        return $out;
    };
    return $head . $kept($doc);
}

/* Writing an e-mail */

/** A header value without any control character. */
function bmUneLigne(string $v): string { return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v)); }

/** A header text: encoded words of 75 characters at most when it is not plain ASCII, one per line. */
function bmEnteteMot(string $v): string
{
    $v = bmUneLigne($v);
    if (!preg_match('/[^\x20-\x7E]|=\?/', $v) && strlen($v) <= 900) { return $v; }
    $words = []; $current = '';
    foreach (mb_str_split($v, 1, 'UTF-8') as $letter) {
        if (strlen($current . $letter) > 42) { $words[] = $current; $current = ''; }
        $current .= $letter;
    }
    $words[] = $current;
    return implode("\r\n ", array_map(static fn ($w) => '=?UTF-8?B?' . base64_encode($w) . '?=', $words));
}

function bmAdresseEntete(array $a): string
{
    $name = bmUneLigne((string) ($a['nom'] ?? ''));
    if ($name === '') { return $a['adresse']; }
    return (preg_match('/[^\x20-\x7E]/', $name) ? bmEnteteMot($name) : '"' . str_replace(['"', '\\'], '', $name) . '"') . ' <' . $a['adresse'] . '>';
}

/** The HTML of a typed text: line breaks, links; what is quoted (« > ») in a quotation. */
function bmTexteHtml(string $t, int $depth = 0): string
{
    $html = ''; $quoted = [];
    $close = static function () use (&$quoted, &$html, $depth): void {
        if ($quoted) { $html .= '<blockquote type="cite" style="margin:12px 0 0 14px;color:#5c5852">' . bmTexteHtml(implode("\n", $quoted), $depth + 1) . '</blockquote>'; $quoted = []; }
    };
    foreach (preg_split("/\r?\n/", $t) as $l) {
        if ($depth < 10 && preg_match('/^>\s?(.*)$/', $l, $m)) { $quoted[] = $m[1]; continue; }
        $close();
        // Links, without the punctuation around them; a bracket belongs to one only with its other half.
        foreach (preg_split('#(https?://(?:\([^\s<>"()]*\)|[^\s<>"()])*(?:\([^\s<>"()]*\)|[^\s<>"().,;:!?»’\']))#u', $l, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$l] as $i => $piece) {
            $piece = htmlspecialchars($piece, ENT_QUOTES, 'UTF-8');
            $html .= $i % 2 ? '<a href="' . $piece . '">' . $piece . '</a>' : $piece;
        }
        $html .= "<br>\n";
    }
    $close();
    return $html;
}

/**
 * An e-mail ready to leave: [raw message, Message-ID]. $from, $to, $cc: addresses [{nom, adresse}]; $pieces: [{nom, type,
 * contenu}]; $answer: [messageId, references] of the e-mail answered; $foot: {html, texte, style, suite, images: [{cid, type, contenu}]},
 * what stands under the text, « suite » being the quotation that follows it.
 */
function bmComposer(array $from, array $to, array $cc, string $subject, string $text, array $pieces = [], ?array $answer = null, ?array $foot = null): array
{
    $mid = '<' . bin2hex(random_bytes(12)) . '.' . time() . '@' . (substr((string) strrchr($from['adresse'], '@'), 1) ?: 'atelierby.be') . '>';
    $after = (string) ($foot['suite'] ?? '');
    $html = '<!doctype html><html>' . (($foot['style'] ?? '') !== '' ? '<head><meta name="viewport" content="width=device-width"><style>' . $foot['style'] . '</style></head>' : '')
        . '<body style="font-family:Helvetica,Arial,sans-serif;font-size:14px;line-height:1.55;color:#1c1a17">' . bmTexteHtml($text) . ($foot['html'] ?? '') . ($after !== '' ? '<br>' . bmTexteHtml($after) : '') . '</body></html>';
    if ($foot !== null) { $text = implode("\n\n", array_filter([$text, $foot['texte'], $after], static fn (string $v): bool => $v !== '')); }
    $encoded = static fn (string $v): string => chunk_split(base64_encode($v), 76, "\r\n");
    $alt = 'alt' . bin2hex(random_bytes(8));
    $page = "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $encoded($html);
    if (!empty($foot['images'])) {   // the pictures travel with the page that shows them, and are no attachments (RFC 2387): without a file name, no mailbox lists them as such
        $rel = 'rel' . bin2hex(random_bytes(8));
        $page = 'Content-Type: multipart/related; type="text/html"; boundary="' . $rel . "\"\r\n\r\n--" . $rel . "\r\n" . $page;
        foreach ($foot['images'] as $i) {
            $page .= '--' . $rel . "\r\nContent-Type: " . $i['type'] . "\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <" . $i['cid'] . ">\r\nContent-Disposition: inline\r\n\r\n" . $encoded($i['contenu']);
        }
        $page .= '--' . $rel . "--\r\n";
    }
    $content = 'Content-Type: multipart/alternative; boundary="' . $alt . "\"\r\n\r\n"
        . '--' . $alt . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $encoded((string) preg_replace("/\r?\n/", "\r\n", $text))
        . '--' . $alt . "\r\n" . $page
        . '--' . $alt . "--\r\n";
    // Only what looks like message numbers is taken from the e-mail answered; the oldest ones give way in a long thread.
    $numbers = static function (string $v): array { preg_match_all('/<[\x21-\x3B\x3D\x3F-\x7E]{1,250}>/', $v, $m); return $m[0]; };
    $parent = $numbers((string) ($answer[0] ?? ''))[0] ?? '';
    $thread = array_slice(array_unique([...$numbers((string) ($answer[1] ?? '')), $parent]), -20);
    $list = static fn (array $l): string => implode(",\r\n ", array_map(bmAdresseEntete(...), $l));
    $h = 'From: ' . bmAdresseEntete($from) . "\r\n"
        . 'To: ' . $list($to) . "\r\n"
        . ($cc ? 'Cc: ' . $list($cc) . "\r\n" : '')
        . 'Subject: ' . bmEnteteMot($subject) . "\r\n"
        . 'Date: ' . date('r') . "\r\n"
        . 'Message-ID: ' . $mid . "\r\n"
        . ($parent !== '' ? 'In-Reply-To: ' . $parent . "\r\nReferences: " . implode("\r\n ", $thread) . "\r\n" : '')
        . "MIME-Version: 1.0\r\n";
    if (!$pieces) { return [$h . $content, $mid]; }
    $mix = 'mix' . bin2hex(random_bytes(8));
    $body = '--' . $mix . "\r\n" . $content;
    foreach ($pieces as $p) {
        $name = bmUneLigne((string) ($p['nom'] ?? '')) ?: 'piece-jointe';
        $type = (string) ($p['type'] ?? '');
        // Base64 is forbidden for these two (RFC 2046 §5.2.1): an e-mail that is attached travels as a file.
        if (preg_match('#^(message|multipart)/#i', $type)) { $type = 'application/octet-stream'; }
        $body .= '--' . $mix . "\r\n"
            . 'Content-Type: ' . (preg_match('#^[\w.+-]+/[\w.+-]+$#D', $type) ? $type : 'application/octet-stream') . "\r\n"
            . "Content-Transfer-Encoding: base64\r\n"
            . 'Content-Disposition: attachment; ' . (preg_match('/[^\x20-\x7E]|["\\\\]/', $name) ? "filename*=UTF-8''" . rawurlencode($name) : 'filename="' . $name . '"') . "\r\n\r\n"
            . $encoded((string) ($p['contenu'] ?? ''));
    }
    return [$h . 'Content-Type: multipart/mixed; boundary="' . $mix . "\"\r\n\r\n" . $body . '--' . $mix . "--\r\n", $mid];
}

/* SMTP: sending through the server of the mailbox */

final class BmSmtp
{
    /** Sends one raw message, once. $rcpts: the addresses of the envelope. */
    public static function envoyer(array $server, string $user, #[SensitiveParameter] string $password, string $from, array $rcpts, string $message): void
    {
        $fp = bmConnecter($server, 15);
        $read = static function () use ($fp): string {
            $out = '';
            while (($l = @fgets($fp, 4096)) !== false) { $out .= $l; if (strlen($l) < 4 || $l[3] !== '-') { break; } }
            return $out;
        };
        /** Returns the code of the answer when it is the expected one. $quiet: the answer is not repeated (it could hold what was sent). */
        $say = static function (#[SensitiveParameter] string $command, int $expected, string $what, bool $quiet = false) use ($fp, $read): void {
            if ($command !== '' && @fwrite($fp, $command . "\r\n") === false) { throw new RuntimeException('le serveur d’envoi ne répond plus'); }
            $r = $read(); $code = (int) substr($r, 0, 3);
            if ($code === $expected) { return; }
            if ($quiet && $code === 535) { throw new BmRefus('le serveur d’envoi refuse l’adresse ou le mot de passe'); }
            throw new RuntimeException($what . ($quiet || trim($r) === '' ? '' : ' (' . bmUneLigne(bmUtf8(substr($r, 0, 200))) . ')'));
        };
        try {
            $say('', 220, 'le serveur d’envoi refuse la connexion');
            $me = substr((string) strrchr($from, '@'), 1) ?: 'localhost';
            $say('EHLO ' . $me, 250, 'le serveur d’envoi ne répond pas');
            if ($server['securite'] === 'tls') {
                $say('STARTTLS', 220, 'le chiffrement (STARTTLS) est refusé');
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { throw new RuntimeException('le chiffrement (STARTTLS) a échoué'); }
                $say('EHLO ' . $me, 250, 'le serveur d’envoi ne répond pas');
            }
            $say('AUTH LOGIN', 334, 'le serveur d’envoi refuse l’authentification', true);
            $say(base64_encode($user), 334, 'le serveur d’envoi refuse l’adresse', true);
            $say(base64_encode($password), 235, 'le serveur d’envoi n’ouvre pas la boîte pour le moment', true);
            $say('MAIL FROM:<' . $from . '>', 250, 'l’expéditeur est refusé');
            $accepted = 0; $refused = [];
            foreach (array_unique($rcpts) as $r) {
                @fwrite($fp, 'RCPT TO:<' . $r . ">\r\n");
                if (in_array((int) substr($read(), 0, 3), [250, 251], true)) { $accepted++; } else { $refused[] = $r; }
            }
            if ($accepted === 0) { throw new RuntimeException('aucun destinataire accepté (' . implode(', ', $refused) . ')'); }
            $say('DATA', 354, 'le serveur d’envoi refuse le message');
            // A line that starts with a dot takes a second one (RFC 5321 §4.5.2): otherwise it would end the message.
            $body = rtrim(str_replace("\n", "\r\n", (string) preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $message))), "\r\n") . "\r\n";
            if (@fwrite($fp, $body) !== strlen($body)) { throw new RuntimeException('la ligne a été coupée pendant l’envoi, le message n’est pas parti'); }
            // From here on the server has everything: without a complete answer nobody knows whether the message left.
            stream_set_timeout($fp, 60);
            @fwrite($fp, ".\r\n");
            $r = $read();
            if (!preg_match('/^[2-5]\d\d[ \r\n].*\n$/sm', $r) || !str_ends_with($r, "\n")) { throw new BmIncertain('le serveur d’envoi n’a pas confirmé le départ du message'); }
            if ((int) substr($r, 0, 3) !== 250) { throw new RuntimeException('le message n’est pas parti (' . bmUneLigne(bmUtf8(substr($r, 0, 200))) . ')'); }
            @fwrite($fp, "QUIT\r\n");
            if ($refused) { throw new BmPartiel('parti, sauf pour : ' . implode(', ', $refused)); }
        } finally {
            @fclose($fp);
        }
    }
}
