<?php
/** The mailbox of the shop in the Panel: opening it, reading it, filing away. The mail server is a fake one. */
namespace App\User\Core {
    function setcookie(string $name, string $value, array $options): bool { return true; }
    function headers_sent(): bool { return false; }
}
namespace {
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/MailboxCookie.php';
require_once $root . '/core/GlobalRegistry.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
require_once $root . '/tests/fixtures/FakeMailbox.php';
use App\User\Core\{ApiClient, MailboxCookie};
use App\User\Services\ShopDashboard\{BmRefus, ShopDashboard};

defined('API_BASE_URL') || define('API_BASE_URL', 'https://api.test/' . bin2hex(random_bytes(6)));   // its own attempts, at each run
defined('ROOT') || define('ROOT', 'https://panel.test/panel');
ini_set('display_errors', 'stderr'); ini_set('error_log', '/dev/null');
$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { if (!$ok) throw new LogicException('FAIL: ' . $what); $checks++; };

$client = new class extends ApiClient {
    public array $answers = [];
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    { [$code, $data] = $this->answers[$endpoint] ?? [404, null]; return ['code' => $code, 'type' => 'application/json', 'data' => $data]; }
};
$client->answers['/shops/3'] = [200, ['id' => 3, 'name' => 'Atelier by Max - Halle', 'email' => 'halle@example.be']];
const SECRET = 'S3cret!Word';
$mail = static fn (string $subject, string $body = "Bonjour", string $more = ''): string => "From: Sophie L. <sophie@example.be>\r\nTo: halle@example.be\r\nReply-To: bureau@example.be\r\nSubject: $subject\r\nMessage-ID: <m1@example.be>\r\nDate: Tue, 29 Dec 2026 07:42:00 +0100\r\n$more\r\n\r\n$body";
$fresh = static fn (): FakeMailbox => new FakeMailbox([
    'Klanten' => ['role' => null, 'mails' => []],
    'INBOX' => ['role' => 'inbox', 'mails' => [
        5 => ['raw' => $mail('Tarte', 'Bonjour', 'Content-Type: text/plain'), 'flags' => ['\Seen', '\Answered']],
        9 => ['raw' => $mail('=?UTF-8?Q?G=C3=A2teau?=', '<p onclick="x()">Pour <b>20</b></p><script>x()</script><img src="cid:a@b">', 'Content-Type: text/html; charset=utf-8'), 'flags' => [], 'structure' => [['TEXT', 'HTML'], ['APPLICATION', 'PDF', ['NAME', 'a.pdf']], 'MIXED']],
    ]],
    'INBOX.Sent' => ['role' => 'sent', 'mails' => []],
]);
$box = $fresh(); $opened = []; $login = null;
ShopDashboard::$mailbox = static function (array $server, string $user, string $password) use (&$box, &$opened, &$login): object {
    $opened[] = [$server['hote'] . ':' . $server['port'], $user];
    if ($login) throw $login;
    return $box;
};
$all = '';
$ask = static function (string $method, string $path, array $input = [], int $shop = 3, ?int $employee = 7) use ($client, &$all, $check): array {
    http_response_code(200);
    $_GET = $method === 'GET' ? $input : [];
    ShopDashboard::open($client, $shop, $employee, $method === 'GET' ? [] : $input);
    $answer = ShopDashboard::handle($method, '/dashboard/boite' . $path);
    $all .= json_encode($answer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return [http_response_code(), $answer];
};
$key = static function (?string $v): void { $v === null ? putenv('PANEL_MAILBOX_KEY') : putenv('PANEL_MAILBOX_KEY=' . $v); };
$routes = [['GET', '/messages'], ['GET', '/message'], ['GET', '/piece'], ['POST', '/geste']];

// 0. How far this server is: each mail server is really called, with or without the key.
$listen = static function (): array { $s = stream_socket_server('tcp://127.0.0.1:0'); return [$s, '127.0.0.1:' . substr(strrchr(stream_socket_get_name($s, false), ':'), 1)]; };
[$up, $upName] = $listen(); [$down, $downName] = $listen(); fclose($down);
putenv("PANEL_MAILBOX_IMAP=$upName:aucune"); putenv("PANEL_MAILBOX_SMTP=$downName:aucune");
$key(null); $check($ask('GET', '/service') === [200, ['lecture' => ['serveur' => $upName, 'ok' => true], 'envoi' => ['serveur' => $downName, 'ok' => false], 'cle' => false, 'confirmations' => ['ok' => null, 'adresse' => '']]], 'What answers, what does not, no key');
$key(base64_encode(str_repeat('k', 32))); $check($ask('GET', '/service')[1]['cle'] === true, 'The key is there, never shown');
$check($ask('GET', '/service', [], 3, null)[0] === 403 && $ask('POST', '/service')[0] !== 200, 'For an account of the shop, to read only');
fclose($up); putenv('PANEL_MAILBOX_IMAP'); putenv('PANEL_MAILBOX_SMTP');

// 1. Without the key the mailbox does not exist.
$key(null); $_COOKIE = [];
foreach ([['GET', ''], ['POST', '/ouvrir'], ['POST', '/fermer'], ...$routes] as [$m, $p]) $check($ask($m, $p, ['adresse' => 'a@b.be', 'motDePasse' => SECRET])[0] === 404, "No key: $m $p");
$check($opened === [], 'No key: the mail server is never called');

// 2. Closed, then opened.
$key(base64_encode(str_repeat('k', 32)));
[$code, $d] = $ask('GET', '');
$check($code === 200 && $d['ouverte'] === false && $d['adresse'] === 'halle@example.be' && $d['nom'] === 'L’Atelier By Max - Halle' && $d['dossiers'] === [], 'Closed, with the address of the shop: ' . json_encode($d));
foreach ($routes as [$m, $p]) { [$code, $d] = $ask($m, $p); $check($code === 401 && $d['etat'] === 'fermee', "Closed: $m $p"); }
foreach ([['adresse' => 'x', 'motDePasse' => SECRET], ['adresse' => 'a@b.be', 'motDePasse' => ''], ['adresse' => 'a@b.be'], ['adresse' => ['a'], 'motDePasse' => ['b']], ['adresse' => 'a@b.be', 'motDePasse' => "x\r\ny"], ['adresse' => 'a@b.be', 'motDePasse' => str_repeat('x', 300)]] as $bad) $check($ask('POST', '/ouvrir', $bad)[0] === 422, 'Incomplete: ' . json_encode($bad));
$check($opened === [], 'Closed or incomplete: the mail server is never called');
$check($ask('POST', '/ouvrir', ['adresse' => 'a@b.be', 'motDePasse' => SECRET], 3, null)[0] === 403, 'An account without an employee opens nothing');
[$code, $d] = $ask('POST', '/ouvrir', ['adresse' => ' Halle@Example.be ', 'motDePasse' => SECRET, 'imap' => 'evil.example:1:aucune']);
$check($code === 200 && $d['ok'] === true && $opened === [['ssl0.ovh.net:993', 'halle@example.be']] && MailboxCookie::read(3, 7)['password'] === SECRET, 'Opened with the server of the Panel, never one of the request');
[$code, $d] = $ask('GET', '');
$check($d['ouverte'] === true && array_column($d['dossiers'], 'brut') === ['INBOX', 'INBOX.Sent', 'Klanten'] && $d['dossiers'][0]['nonLus'] === 1 && $d['dossiers'][2]['nonLus'] === null, 'Folders in their order: ' . json_encode($d));
$check($ask('GET', '', [], 3, 8)[1]['ouverte'] === false && $ask('GET', '/messages', [], 4, 7)[0] === 401, 'Closed for a colleague and for another shop');

// 3. Reading.
[$code, $d] = $ask('GET', '/messages', ['dossier' => 'INBOX', 'page' => 1]);
$check($code === 200 && $d['total'] === 2 && $d['parPage'] === 50 && array_column($d['messages'], 'uid') === [9, 5], 'The latest first');
$check($d['messages'][0]['objet'] === 'Gâteau' && $d['messages'][0]['lu'] === false && $d['messages'][0]['pj'] === true && $d['messages'][1]['repondu'] === true && $d['messages'][1]['pj'] === false && $d['messages'][0]['de']['nom'] === 'Sophie L.', 'One line of the list: ' . json_encode($d));
$check($ask('GET', '/messages', ['dossier' => 'INBOX', 'page' => 3])[1]['messages'] === [], 'A page that does not exist is empty');
$box->calls = []; $ask('GET', '/messages', ['q' => ' gâteau ', 'page' => ['x'], 'dossier' => ['x']]);
$criteria = array_values(array_filter($box->calls, static fn ($c) => $c[0] === 'chercher'))[0][1];
$check($criteria === ['UNDELETED', ' TEXT ', ['ch' => 'gâteau']], 'Search: ' . json_encode($criteria));
$box->calls = [];
[$code, $d] = $ask('GET', '/messages', ['dossier' => 'Secret']);
$check($code === 502 && $box->count('ouvrirDossier') === 0, 'An unknown folder is never opened');

[$code, $d] = $ask('GET', '/message', ['dossier' => 'INBOX', 'uid' => 9]);
$check($code === 200 && $d['objet'] === 'Gâteau' && $d['repondreA']['adresse'] === 'bureau@example.be' && $d['moi'] === 'halle@example.be' && $d['lourd'] === false && $d['texte'] === 'Pour 20', 'The e-mail: ' . json_encode($d));
$check(!preg_match('/script|onclick/', $d['html']), 'Its HTML is cleaned');
$check($box->folders['INBOX']['mails'][9]['flags'] === ['\Seen'], 'Opening marks it as read');
$check($ask('GET', '/message', ['dossier' => 'INBOX', 'uid' => 77])[0] === 404, 'An e-mail that is gone');
$box->folders['INBOX']['mails'][5]['size'] = 26000000; $box->calls = [];
[$code, $d] = $ask('GET', '/message', ['dossier' => 'INBOX', 'uid' => 5]);
$check($d['lourd'] === true && $d['texte'] === '' && $d['objet'] === 'Tarte' && !str_contains(json_encode($box->calls), 'PEEK[]'), 'A heavy e-mail: its headers only');
$check($ask('GET', '/piece', ['dossier' => 'INBOX', 'uid' => 5, 'partie' => '1'])[0] === 413, 'No file out of a heavy e-mail');
unset($box->folders['INBOX']['mails'][5]['size']);
$check($ask('GET', '/piece', ['dossier' => 'INBOX', 'uid' => 5, 'partie' => '4'])[0] === 404 && $ask('GET', '/piece', ['dossier' => 'INBOX', 'uid' => 88, 'partie' => '1'])[0] === 404, 'A file that does not exist');

$inline = "Content-Type: multipart/related; boundary=R\r\n\r\n--R\r\nContent-Type: text/html\r\n\r\n<img src=\"cid:logo\">\r\n--R\r\nContent-Type: image/png\r\nContent-ID: <logo>\r\n\r\nPNG\r\n--R\r\nContent-Type: text/html; name=\"page \xC3\xA9.html\"\r\nContent-Disposition: attachment\r\n\r\n<script>\r\n--R--\r\n";
$box->folders['INBOX']['mails'][11] = ['raw' => "Subject: i\r\n" . $inline, 'flags' => []];
[, $d] = $ask('GET', '/message', ['dossier' => 'INBOX', 'uid' => 11]);
$check(str_contains($d['html'], 'src="data:image/png;base64,' . base64_encode('PNG') . '"') && $d['de'] === null, 'An embedded picture comes with the e-mail: its frame cannot ask the Panel for anything: ' . $d['html']);
$box->folders['INBOX']['mails'][12] = ['raw' => "Subject: i\r\nContent-Type: multipart/related; boundary=R\r\n\r\n--R\r\nContent-Type: text/html\r\n\r\n" . str_repeat('<img src="cid:logo">', 400) . "\r\n--R\r\nContent-Type: image/png\r\nContent-ID: <logo>\r\n\r\n" . str_repeat('P', 200000) . "\r\n--R--", 'flags' => []];
$check(strlen($ask('GET', '/message', ['dossier' => 'INBOX', 'uid' => 12])[1]['html']) < 45000000, 'The same picture four hundred times does not fill the memory');
unset($box->folders['INBOX']['mails'][12]);
$file = \App\User\Services\ShopDashboard\bmFichier(['id' => '1', 'type' => 'text/html', 'nom' => "page é\r\nX: y.html", 'octets' => '<script>'], false);
$check($file['Content-Type'] === 'application/octet-stream' && str_starts_with($file['Content-Disposition'], 'attachment;') && !preg_match('/[\r\n]/', implode('', $file)) && $file['X-Content-Type-Options'] === 'nosniff' && str_contains($file['Content-Security-Policy'], 'sandbox'), 'A page is never shown as a page of the Panel: ' . json_encode($file));
$check(!isset(\App\User\Services\ShopDashboard\bmFichier(['id' => '1', 'type' => 'application/pdf', 'nom' => '', 'octets' => ''], false)['Content-Security-Policy']), 'The PDF reader of the browser can open a PDF');
$pdf = ['id' => '1', 'type' => 'application/pdf', 'nom' => 'a.pdf', 'octets' => '%PDF'];
$check(str_starts_with(\App\User\Services\ShopDashboard\bmFichier($pdf, false)['Content-Disposition'], 'inline') && str_starts_with(\App\User\Services\ShopDashboard\bmFichier($pdf, true)['Content-Disposition'], 'attachment') && \App\User\Services\ShopDashboard\bmFichier(['type' => 'image/svg+xml'] + $pdf, false)['Content-Type'] === 'application/octet-stream', 'A PDF opens, an SVG does not');
unset($box->folders['INBOX']['mails'][11]);

// The mailbox this page believes open is not the one of the device any more: another tab opened it.
foreach ([...$routes, ['POST', '/envoyer']] as [$m, $p]) {
    $box->calls = [];
    [$code, $d] = $ask($m, $p, ['boite' => 'other@example.be', 'dossier' => 'INBOX', 'uid' => 9, 'uids' => [9], 'action' => 'corbeille', 'a' => 'x@example.be', 'texte' => 'x']);
    $check($code === 409 && $d['etat'] === 'autre' && $box->calls === [], "Another mailbox: $m $p " . $code);
}
$check($ask('GET', '/messages', ['boite' => 'halle@example.be'])[0] === 200, 'The same mailbox');

// A PHP warning never comes before the answer.
$shown = ini_get('display_errors'); ini_set('display_errors', '1'); $during = null; $kept = ShopDashboard::$mailbox;
ShopDashboard::$mailbox = static function () use (&$during, &$box): object { $during = ini_get('display_errors'); return $box; };
$ask('GET', '/messages'); ShopDashboard::$mailbox = $kept; ini_set('display_errors', (string) $shown);
$check($during === '0', 'Warnings go to the log, not into the answer');

// 4. Filing away.
foreach (['suivi', '', 'DELETE'] as $action) { $box->calls = []; $check($ask('POST', '/geste', ['dossier' => 'INBOX', 'uids' => [9], 'action' => $action])[0] === 422 && $box->count('drapeaux') + $box->count('deplacer') === 0, "Not a gesture of the Panel: $action"); }
$check($ask('POST', '/geste', ['dossier' => 'INBOX', 'uids' => [], 'action' => 'lu'])[0] === 422 && $ask('POST', '/geste', ['dossier' => 'INBOX', 'uids' => range(1, 3001), 'action' => 'lu'])[0] === 422, 'None, or too many');
$ask('POST', '/geste', ['dossier' => 'INBOX', 'uids' => [9], 'action' => 'nonlu']); $check($box->folders['INBOX']['mails'][9]['flags'] === [], 'Unread again');
$ask('POST', '/geste', ['dossier' => 'INBOX', 'uids' => ['9'], 'action' => 'lu']); $check($box->folders['INBOX']['mails'][9]['flags'] === ['\Seen'], 'Read');
[$code, $d] = $ask('POST', '/geste', ['dossier' => 'INBOX', 'uids' => [9], 'action' => 'archiver']);
$check($code === 200 && $d === ['ok' => true, 'n' => 1, 'vers' => 'INBOX.Archive', 'uids' => [1], 'cree' => 'Archive'] && count($box->folders['INBOX.Archive']['mails']) === 1, 'Archived, in a folder created next to « Sent »: ' . json_encode($d));
[$code, $d] = $ask('POST', '/geste', ['dossier' => 'INBOX', 'uids' => [5], 'action' => 'archiver']);
$check($d['cree'] === null && $box->count('creerDossier') === 1 && $box->folders['INBOX']['mails'] === [], 'The folder is created once');
$check($ask('POST', '/geste', ['dossier' => 'INBOX.Archive', 'uids' => [1, 2], 'action' => 'archiver'])[0] === 409, 'Already there');

// 5. The server is down, then refuses.
$box = $fresh(); $box->fails = new RuntimeException('le serveur de la boîte ne répond plus');
foreach ([['GET', '/messages'], ['GET', '/message'], ['POST', '/geste']] as [$m, $p]) { [$code, $d] = $ask($m, $p, ['uid' => 9, 'uids' => [9], 'action' => 'lu']); $check($code === 502 && $d['error'] === 'Le serveur de la boîte ne répond plus.', "Down: $m $p " . json_encode($d)); }
[$code, $d] = $ask('GET', '');
$check($code === 200 && $d['ouverte'] === true && $d['erreur'] === 'Le serveur de la boîte ne répond plus.' && MailboxCookie::read(3, 7) !== null, 'Down: the mailbox stays open');
// The words of the mail server are shown, so a refusal can be told from a closed account; never the password, even if the server repeats it.
$refuse = static function (string $said, string $typed = SECRET) use (&$login, $ask): array { $login = new BmRefus('la boîte refuse', $said); return $ask('POST', '/ouvrir', ['adresse' => 'halle@example.be', 'motDePasse' => $typed], 3, 21); };
$check(($r = $refuse("[AUTHENTICATIONFAILED] Authentication failed.\x07"))[0] === 401 && $r[1]['error'] === 'Adresse ou mot de passe refusé par le serveur mail.' && $r[1]['serveur'] === 'Authentication failed.', 'The words of the server: ' . json_encode($r));
$check($refuse('Unknown ' . SECRET)[1]['serveur'] === '' && $refuse('')[1]['serveur'] === '' && mb_strlen($refuse(str_repeat('é', 900))[1]['serveur']) === 160, 'Without the password, and short');
$check(str_ends_with($refuse('No', 'pasted ')[1]['error'], 'Il se termine ou commence par un espace.'), 'A space copied with the password is said');
$login = new BmRefus('la boîte refuse');
[$code, $d] = $ask('GET', '/messages');
$check($code === 401 && $d['etat'] === 'refusee' && MailboxCookie::read(3, 7) === null, 'The password was changed elsewhere: closed, and said');
$check($ask('GET', '/messages')[1]['etat'] === 'fermee', 'Then simply closed');
MailboxCookie::write(3, 7, 'halle@example.be', SECRET);
[$code, $d] = $ask('GET', '');
$check($code === 200 && $d['ouverte'] === false && ($d['erreur'] ?? '') !== '' && $d['adresse'] === 'halle@example.be' && MailboxCookie::read(3, 7) === null, 'The same on the first page');

// 6. Attempts.
$tries = count($opened); $codes = [];
for ($i = 0; $i < 8; $i++) $codes[] = $ask('POST', '/ouvrir', ['adresse' => 'halle@example.be', 'motDePasse' => SECRET])[0];
$check($codes === array_fill(0, 8, 401) && count($opened) === $tries + 8, 'Eight refused attempts: ' . json_encode($codes));
$login = null;
$check($ask('POST', '/ouvrir', ['adresse' => 'halle@example.be', 'motDePasse' => SECRET])[0] === 429 && count($opened) === $tries + 8 && MailboxCookie::read(3, 7) === null, 'The ninth one does not reach the server');
foreach (['nl', 'en'] as $language) { GlobalRegistry::set('lang_code', $language); $check($ask('POST', '/ouvrir', ['adresse' => 'halle@example.be', 'motDePasse' => SECRET])[0] === 429, 'Nor in another language'); }
GlobalRegistry::set('lang_code', null);
$check($ask('POST', '/ouvrir', ['adresse' => 'halle@example.be', 'motDePasse' => SECRET], 3, 12)[0] === 200, 'A colleague is not blocked');
$login = new RuntimeException('le serveur ne répond pas'); $codes = [];
for ($i = 0; $i < 9; $i++) $codes[] = $ask('POST', '/ouvrir', ['adresse' => 'halle@example.be', 'motDePasse' => SECRET], 3, 13)[0];
$check($codes === array_fill(0, 9, 502), 'A server that is down is no wrong password');
$login = null;
$ask('POST', '/ouvrir', ['adresse' => 'halle@example.be', 'motDePasse' => SECRET], 3, 13);
$check($ask('POST', '/fermer', [], 3, 13) === [200, ['ok' => true]] && MailboxCookie::read(3, 13) === null, 'Closed by hand');

$check(!str_contains($all, SECRET) && !str_contains($all, base64_encode(SECRET)), 'The password is in no answer');
$check($ask('GET', '/effacer')[0] === 401 && $ask('POST', '/ouvrir', ['adresse' => 'halle@example.be', 'motDePasse' => SECRET], 3, 14)[0] === 200 && $ask('GET', '/effacer', [], 3, 14)[0] === 404, 'An unknown address');
echo "Panel mailbox: OK ($checks checks)\n";
}
