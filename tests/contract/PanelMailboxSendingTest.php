<?php
/** Sending from the mailbox of the shop: answers, forwards, offers and invoices. Fake mail servers: no e-mail leaves this test. */
namespace App\User\Core {
    function setcookie(string $name, string $value, array $options): bool { return true; }
    function headers_sent(): bool { return false; }
}
namespace {
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/MailboxCookie.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
require_once $root . '/tests/fixtures/FakeMailbox.php';
use App\User\Core\{ApiClient, MailboxCookie};
use App\User\Services\ShopDashboard\{BmIncertain, BmPartiel, BmRefus, ShopDashboard};
use function App\User\Services\ShopDashboard\{bmEntete, bmMimeContenu, bmMimeLire};

defined('API_BASE_URL') || define('API_BASE_URL', 'https://api.test/' . bin2hex(random_bytes(6)));
defined('ROOT') || define('ROOT', '/panel');
ini_set('display_errors', 'stderr'); ini_set('error_log', '/dev/null');
$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { if (!$ok) throw new LogicException('FAIL: ' . $what); $checks++; };
$client = new class extends ApiClient {
    public array $answers = []; public array $calls = [];
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    { $this->calls[] = $endpoint; [$code, $data] = $this->answers[$endpoint] ?? [404, null]; return ['code' => $code, 'type' => 'application/pdf', 'data' => $data]; }
};
$offer = static fn (int $id, int $shop, array $more = []): array => $more + ['id' => $id, 'id_shop' => $shop, 'name' => 'Buffet', 'client' => ['id' => 5, 'name' => 'Marie', 'surname' => 'Dupont'], 'products' => [['id_product' => 1, 'product_name' => 'Tarte', 'quantity' => 2, 'unit_price' => 10]]];
$query = '?include=products&with_corrections=1';
$client->answers = [
    '/shops/3' => [200, ['id' => 3, 'name' => 'Atelier by Halle', 'email' => 'halle@example.be']],
    '/offers/412?include=products,client' => [200, $offer(412, 3)], '/offers/412/document?lang=nl' => [200, '%PDF-offer-nl'], '/offers/412/document?lang=fr' => [200, '%PDF-offer-fr'],
    '/offers/500?include=products,client' => [200, $offer(500, 4)], '/offers/500/document?lang=fr' => [200, '%PDF-other-shop'],
    '/offers/413?include=products,client' => [200, $offer(413, 3, ['products' => []])],
    '/invoices/12' . $query => [200, ['id' => 12, 'id_shop' => 3, 'invoice_number' => 'HA-2026-12', 'invoice_value' => 40]], '/invoices/12/document?lang=fr' => [200, '%PDF-invoice'],
    '/invoices/13' . $query => [200, ['id' => 13, 'id_shop' => 4, 'invoice_number' => 'X']], '/invoices/13/document?lang=fr' => [200, '%PDF-other-shop'],
    '/invoices/14' . $query => [200, ['id' => 14, 'id_shop' => 3]], '/invoices/14/document?lang=fr' => [500, null],
];
$original = "From: Sophie <sophie@example.be>\r\nSubject: =?UTF-8?Q?G=C3=A2teau?=\r\nMessage-ID: <m2@example.be>\r\nReferences: <m1@example.be>\r\n\r\nBonjour";
$fresh = static fn (): FakeMailbox => new FakeMailbox(['INBOX' => ['role' => 'inbox', 'mails' => [9 => ['raw' => $original, 'flags' => ['\Seen']]]], 'INBOX.Sent' => ['role' => 'sent', 'mails' => []]]);
$box = $fresh(); $login = null; $sent = []; $smtp = null;
ShopDashboard::$mailbox = static function () use (&$box, &$login): object { if ($login) throw $login; return $box; };
ShopDashboard::$smtp = static function (array $server, string $user, string $password, string $from, array $rcpts, string $message) use (&$sent, &$smtp): void {
    $sent[] = [$server['hote'] . ':' . $server['port'], $user, $from, $rcpts, $message];
    if ($smtp) throw $smtp;
};
putenv('PANEL_MAILBOX_KEY=' . base64_encode(str_repeat('k', 32)));
$_COOKIE = []; MailboxCookie::write(3, 7, 'halle@example.be', 'S3cret!Word');
$send = static function (array $input) use ($client, &$box, &$sent, $fresh, $check): array {
    http_response_code(200); $_GET = []; $sent = []; $box = $box->fails ? $box : $fresh(); $client->calls = [];
    ShopDashboard::open($client, 3, 7, $input + ['a' => 'marie@example.be', 'objet' => 'Bonjour', 'texte' => 'Un texte']);
    $answer = ShopDashboard::handle('POST', '/dashboard/boite/envoyer');
    $check(!str_contains(json_encode($answer, JSON_THROW_ON_ERROR), 'S3cret'), 'No password in the answer');
    return [http_response_code(), $answer];
};
$read = static function () use (&$sent): array { return bmMimeLire($sent[0][4]); };

// 1. A new e-mail.
[$code, $d] = $send(['a' => 'Marie <marie@example.be>; paul@example.be', 'cc' => ['cc@example.be', 'marie@example.be']]);
$check($code === 200 && $d === ['ok' => true, 'avertissement' => null], 'Sent: ' . json_encode($d));
$check($sent[0][0] === 'ssl0.ovh.net:465' && $sent[0][2] === 'halle@example.be' && $sent[0][3] === ['marie@example.be', 'paul@example.be', 'cc@example.be'], 'From the address of the shop, once to each: ' . json_encode($sent[0][3]));
$m = $read();
$check(bmEntete($m['entetes']['from']) === 'L’Atelier By Halle <halle@example.be>' && !isset($m['entetes']['in-reply-to']) && trim(bmMimeContenu($m)['texte']) === 'Un texte', 'Its sender and its text');
$check(count($box->folders['INBOX.Sent']['mails']) === 1 && $box->folders['INBOX.Sent']['mails'][0]['raw'] === $sent[0][4], 'One copy in « Envoyés »');

$check($send(['a' => 'marie@example.be paul@example.be'])[0] === 200 && $sent[0][3] === ['marie@example.be', 'paul@example.be'], 'Two addresses without a comma: both');
[$code, $d] = $send(['a' => 'paul@example.be Marie <marie@example.be>']); $check($code === 422 && $sent === [] && str_contains($d['error'], 'paul@example.be'), 'One lost in a name is said: ' . json_encode($d));

// 2. An answer, a forward.
[$code, $d] = $send(['reponse' => ['dossier' => 'INBOX', 'uid' => 9]]); $m = $read();
$check($m['entetes']['in-reply-to'] === '<m2@example.be>' && $m['entetes']['references'] === '<m1@example.be> <m2@example.be>' && $box->folders['INBOX']['mails'][9]['flags'] === ['\Seen', '\Answered'] && count($box->folders['INBOX.Sent']['mails']) === 1, 'An answer follows its thread and marks the e-mail answered');
[$code, $d] = $send(['reponse' => ['dossier' => 'INBOX', 'uid' => 77]]);
$check($code === 200 && count($sent) === 1, 'An answer to an e-mail that is gone still leaves');
[$code, $d] = $send(['transfert' => ['dossier' => 'INBOX', 'uid' => 9]]); $c = bmMimeContenu($m = $read());
$check($c['pieces'][0]['nom'] === 'Gâteau.eml' && str_contains(end($m['feuilles'])['octets'], $original) && !isset($m['entetes']['in-reply-to']), 'A forward holds the original e-mail: ' . json_encode($c['pieces']));
$check($send(['transfert' => ['dossier' => 'INBOX', 'uid' => 77]])[0] === 404 && $sent === [], 'Nothing is forwarded without its original');

// 3. Offers and invoices.
$send(['facture' => 12]); $c = bmMimeContenu($m = $read());
$check($c['pieces'][0]['nom'] === 'Facture_HA-2026-12.pdf' && $c['pieces'][0]['type'] === 'application/pdf' && end($m['feuilles'])['octets'] === '%PDF-invoice', 'The invoice of TF Buddy: ' . json_encode($c['pieces']));
$send(['offre' => 412, 'langue' => 'nl']); $m = $read();
$check(end($m['feuilles'])['nom'] === 'Offre_412_Marie-Dupont.pdf' && end($m['feuilles'])['octets'] === '%PDF-offer-nl', 'The offer of TF Buddy, in the language asked for: ' . end($m['feuilles'])['nom']);
$send(['offre' => 412, 'facture' => 12, 'langue' => 'xx']); $check(count(bmMimeContenu($read())['pieces']) === 2, 'Both at once, in French by default');
foreach ([['offre' => 500, 404], ['offre' => 999, 404], ['offre' => 413, 422], ['facture' => 13, 403], ['facture' => 999, 403], ['facture' => 14, 502], ['facture' => -1, 422], ['offre' => 'x', 422], ['offre' => ['x'], 422]] as $case) {
    $expected = array_pop($case); [$code, $d] = $send($case);
    $check($code === $expected && $sent === [] && $d['error'] !== '', 'Not a document of the shop: ' . json_encode($case) . ' ' . $code . ' ' . json_encode($d, JSON_UNESCAPED_UNICODE));
}
$check(!in_array('/offers/500/document?lang=fr', $client->calls, true), 'The PDF of another shop is not even read');

// 4. What does not leave.
$many = implode(',', array_map(static fn ($i) => "a$i@example.be", range(1, 30)));
$file = static fn (int $size, string $name = 'a.pdf'): array => ['nom' => $name, 'type' => 'application/pdf', 'base64' => base64_encode(str_repeat('x', $size))];
foreach ([
    'no recipient' => ['a' => ''], 'no valid recipient' => ['a' => 'marie'], 'one wrong address among good ones' => ['a' => 'marie@example.be, paul@'], 'a wrong copy' => ['cc' => 'paul'], '31 recipients' => ['a' => $many, 'cc' => 'z@example.be'],
    'nothing written' => ['objet' => '', 'texte' => ' '], 'over 15 MB' => ['pieces' => [$file(8000000), $file(7000001)]], 'an unreadable file' => ['pieces' => [['nom' => 'a', 'base64' => '***']]], 'a file that is none' => ['pieces' => ['x']], 'eleven files' => ['pieces' => array_fill(0, 11, $file(1))],
    'a text that is too long' => ['texte' => str_repeat('é', 100001)], '{offre} in the subject' => ['objet' => 'Offre {offre}'], '{total}' => ['texte' => 'x {total}'], '{jour}' => ['texte' => "a\n{jour}"], '{objet}' => ['objet' => 'Re: {objet}'], '{magasin}' => ['texte' => '{magasin}'], '{prenom}' => ['texte' => 'Bonjour {prenom},'],
] as $what => $input) { [$code, $d] = $send($input); $check($code === 422 && $sent === [] && $box->folders['INBOX.Sent']['mails'] === [], "$what: $code " . json_encode($d, JSON_UNESCAPED_UNICODE)); }
$check($send(['objet' => 'Offre {offre}'])[1]['error'] === 'Complétez {offre} avant d’envoyer.' && str_contains($send(['a' => 'marie@example.be, paul@'])[1]['error'], 'paul@'), 'What to complete is named');
$check($send(['texte' => "D’accord.\n\n> Il manque {total} dans votre message"])[0] === 200, 'The words of the client may hold braces');
$check($send(['a' => $many])[0] === 200 && count($sent[0][3]) === 30, 'Thirty recipients leave');
[$code] = $send(['pieces' => [$file(15000000, "Été\r\nX: y.pdf")]]);
$check($code === 200 && end($read()['feuilles'])['nom'] === 'Été X: y.pdf', 'Fifteen megabytes leave');

// 5. The server answers badly.
$smtp = new BmIncertain('x'); [$code, $d] = $send(['reponse' => ['dossier' => 'INBOX', 'uid' => 9]]);
$check($code === 504 && $d['incertain'] === true && $d['error'] === 'L’e-mail est peut-être parti ; sa copie est dans Envoyés. Demandez au client avant de le renvoyer.' && count($sent) === 1
    && $box->count('deposer') === 1 && $box->folders['INBOX']['mails'][9]['flags'] === ['\Seen'], 'No answer: said, never sent again, and a copy is kept: ' . json_encode($d, JSON_UNESCAPED_UNICODE));
$box = $fresh(); $box->fails = new RuntimeException('x'); $box->failsOn = 'deposer'; [$code, $d] = $send([]);
$check($code === 504 && $d['error'] === 'L’e-mail est peut-être parti. Demandez au client avant de le renvoyer.', 'No answer and no copy: ' . json_encode($d, JSON_UNESCAPED_UNICODE));
$box = $fresh();
$smtp = new BmPartiel('parti, sauf pour : paul@example.be'); [$code, $d] = $send(['a' => 'marie@example.be, paul@example.be']);
$check($code === 200 && $d['ok'] === true && str_contains($d['avertissement'], 'paul@example.be') && $box->count('deposer') === 1, 'Refused for one address: ' . json_encode($d));
$smtp = new RuntimeException('le message n’est pas parti'); [$code, $d] = $send([]);
$check($code === 502 && !isset($d['incertain']) && $d['error'] === 'Le message n’est pas parti.' && $box->count('deposer') === 0, 'Refused: not sent');
$smtp = new BmRefus('x'); [$code, $d] = $send([]);
$check($code === 502 && MailboxCookie::read(3, 7) !== null, 'The server for sending refuses, the mailbox still opens: it stays open');
$login = new BmRefus('x'); [$code, $d] = $send([]);
$check($code === 401 && $d['etat'] === 'refusee' && MailboxCookie::read(3, 7) === null, 'Both refuse: the password was changed');
$login = $smtp = null; $check($send([])[1]['etat'] === 'fermee' && $sent === [], 'Closed: nothing leaves');
MailboxCookie::write(3, 7, 'halle@example.be', 'S3cret!Word');
foreach (['deposer', 'dossiers'] as $method) {
    $box = $fresh(); $box->fails = new RuntimeException('le serveur ne répond plus'); $box->failsOn = $method;
    [$code, $d] = $send([]);
    $check($code === 200 && $d['ok'] === true && str_contains($d['avertissement'], 'Envoyés') && count($sent) === 1, "Sent, but no copy ($method): " . json_encode($d, JSON_UNESCAPED_UNICODE));
}
$box = $fresh();

// 6. The templates.
$_GET = []; ShopDashboard::open($client, 3, 7); $t = ShopDashboard::handle('GET', '/dashboard/boite/modeles')['modeles'];
$check(count($t) === 6 && array_keys($t[0]) === ['id', 'nom', 'objet', 'corps'] && count(array_unique(array_column($t, 'id'))) === 6, 'Six templates');
echo "Panel mailbox, sending: OK ($checks checks)\n";
}
