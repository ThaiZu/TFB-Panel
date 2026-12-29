<?php
/** Several e-mails at once: chosen one by one or all of them, moved, taken back, erased (services/ShopDashboard/mailbox.php). */
namespace App\User\Core {
    function setcookie(string $name, string $value, array $options): bool { return true; }
    function headers_sent(): bool { return false; }
}
namespace {
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
foreach (['core/MailboxCookie', 'core/GlobalRegistry', 'services/ShopDashboard/ReadingStore', 'services/ShopDashboard/ShopDashboard', 'tests/fixtures/FakeMailbox'] as $file) require_once "$root/$file.php";
use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

defined('API_BASE_URL') || define('API_BASE_URL', 'https://api.test/' . bin2hex(random_bytes(6)));
defined('ROOT') || define('ROOT', 'https://panel.test/panel');
ini_set('display_errors', 'stderr');
$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { if (!$ok) { fwrite(STDERR, "FAIL: $what\n"); exit(1); } $checks++; };
$client = new class extends ApiClient {
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array { return ['code' => 404, 'type' => '', 'data' => null]; }
};
ShopDashboard::open($client, 3, 7);

$mail = static fn (string $from, string $subject, array $flags = [], string $more = ''): array => ['raw' => "From: $from\r\nSubject: $subject\r\n$more\r\nTexte", 'flags' => $flags];
$ad = "List-Unsubscribe: <x>\r\n";
$box = new FakeMailbox(['INBOX' => ['role' => 'inbox', 'mails' => [
    1 => $mail('Marie <marie@example.be>', 'Question'), 2 => $mail('news@example.be', 'Promo', [], $ad), 3 => $mail('news@example.be', 'Encore', [], $ad), 4 => $mail('a@example.be', 'Facture 4'),
]], 'INBOX.Sent' => ['role' => 'sent', 'mails' => []], 'INBOX.Trash' => ['role' => 'trash', 'mails' => [8 => $mail('x@example.be', 'Vieux')]], 'INBOX.Clients' => ['role' => null, 'mails' => []]]);
ShopDashboard::$mailbox = static fn () => $box;
putenv('PANEL_MAILBOX_KEY=' . base64_encode(str_repeat('k', 32)));
$ask = static function (string $path, array $input = [], string $method = 'GET') use ($client): array {
    http_response_code(200); $_GET = $method === 'GET' ? $input : []; ShopDashboard::open($client, 3, 7, $method === 'GET' ? [] : $input);
    $data = ShopDashboard::handle($method, '/dashboard/boite' . $path); return [http_response_code(), $data];
};
$check(!empty($ask('/ouvrir', ['adresse' => 'shop@example.be', 'motDePasse' => 'x'], 'POST')[1]['ok']), 'Open');
$do = static function (string $action, array $more, string $folder = 'INBOX') use ($ask, $box): array { $box->calls = []; return $ask('/geste', ['dossier' => $folder, 'action' => $action] + $more, 'POST'); };
$in = static fn (string $f): array => array_keys($box->folders[$f]['mails'] ?? []);

// Spam: its own folder, made when there is none; and back.
[$code, $d] = $do('spam', ['uids' => [2]]);
$check($code === 200 && $d['n'] === 1 && $d['cree'] === 'Junk' && $box->folders[$d['vers']]['role'] === 'junk' && count($in($d['vers'])) === 1 && $in('INBOX') === [1, 3, 4], 'Spam: ' . json_encode($d));
$again = $do('spam', ['uids' => [1]], $d['vers']); $check($again[0] === 409, 'Already there: ' . json_encode($again));
[$code, $back] = $do('deplacer', ['uids' => $d['uids'], 'vers' => 'INBOX'], $d['vers']);
$check($code === 200 && $in($d['vers']) === [] && count($in('INBOX')) === 4, 'Taken back with the numbers of the answer');
[$code, $d] = $do('reception', ['uids' => [8]], 'INBOX.Trash'); $check($code === 200 && $d['vers'] === 'INBOX' && $in('INBOX.Trash') === [], 'Out of the bin');
$check($do('reception', ['uids' => [1]])[0] === 409, 'From the inbox to the inbox');

// A folder of the shop, or a new one.
[$code, $d] = $do('deplacer', ['uids' => [1, 4], 'vers' => 'INBOX.Clients']); $check($code === 200 && count($in('INBOX.Clients')) === 2 && $d['cree'] === null, 'To a folder');
$do('deplacer', ['uids' => $d['uids'], 'vers' => 'INBOX'], 'INBOX.Clients');
[$code, $d] = $do('deplacer', ['uids' => [3], 'nouveau' => ' Factures 2026 ']); $check($code === 200 && $d['cree'] === 'Factures 2026' && count($in($d['vers'])) === 1, 'To a new folder: ' . json_encode($d));
$do('deplacer', ['uids' => $d['uids'], 'vers' => 'INBOX'], $d['vers']);
foreach ([[], ['vers' => ''], ['vers' => ['x']], ['nouveau' => "a\r\nb"], ['nouveau' => 'a.b'], ['nouveau' => 'a/b'], ['nouveau' => '%'], ['nouveau' => str_repeat('x', 41)], ['vers' => 'Secret']] as $bad) {
    [$code] = $do('deplacer', ['uids' => [array_key_first($box->folders['INBOX']['mails'])]] + $bad); $check(in_array($code, [422, 502], true) && $box->count('deplacer') + $box->count('creerDossier') === 0, 'Nowhere to go: ' . json_encode($bad) . " $code");
}

// For good: only from the bin and from the unwanted ones.
$check($do('effacer', ['uids' => $in('INBOX')])[0] === 409 && $box->count('effacer') === 0, 'Never straight from the inbox');
[, $d] = $do('corbeille', ['uids' => [$in('INBOX')[0]]]); [$code] = $do('effacer', ['uids' => $d['uids']], 'INBOX.Trash'); $check($code === 200 && $in('INBOX.Trash') === [], 'Erased from the bin');

// All of them: what the list shows, never what came in since.
$box->folders['INBOX']['mails'] = []; foreach (range(1, 120) as $i) $box->folders['INBOX']['mails'][$i] = $i % 2 ? $mail('news@example.be', "Promo $i", [], $ad) : $mail('Marie <marie@example.be>', "Question $i");
[, $list] = $ask('/messages', ['tri' => 'pubs']); $check($list['total'] === 60 && $list['dernier'] === 120, 'The list says the latest e-mail of the folder');
$box->folders['INBOX']['mails'][121] = $mail('news@example.be', 'Juste arrivé', [], $ad);
[$code, $d] = $do('corbeille', ['tout' => ['tri' => 'pubs', 'q' => '', 'dernier' => 119, 'total' => 60]]);
$check($code === 200 && $d['n'] === 60 && in_array(121, $in('INBOX'), true) && count($in('INBOX')) === 61 && count($in('INBOX.Trash')) === 60, 'All the advertising, but not the one that just came: ' . $d['n']);
[$code, $d] = $do('deplacer', ['uids' => $d['uids'], 'vers' => 'INBOX'], 'INBOX.Trash'); $check($code === 200 && count($in('INBOX')) === 121, 'and all of it taken back');
foreach ([[], ['dernier' => 0], ['tri' => 'pubs'], ['tri' => 'inconnu', 'dernier' => 119, 'total' => 60], ['tri' => 'pubs', 'dernier' => 119], 'x'] as $bad) $check($do('corbeille', ['tout' => $bad])[0] === 422 && $box->count('deplacer') === 0, 'All of what? ' . json_encode($bad));
[$code, $d] = $do('lu', ['tout' => ['tri' => '', 'q' => '', 'dernier' => 500, 'total' => 121]]); $check($code === 200 && $d['n'] === 121 && !array_filter($box->folders['INBOX']['mails'], static fn ($m) => $m['flags'] === []), 'All read');

// The answer got lost and the shop presses again, or another device filed some away: other e-mails must not go in their place.
$box->folders['INBOX']['mails'] = []; $box->folders['INBOX.Trash']['mails'] = []; foreach (range(1, 3500) as $i) $box->folders['INBOX']['mails'][$i] = $mail('Marie <marie@example.be>', "Question $i");
$same = ['tout' => ['tri' => '', 'q' => '', 'dernier' => 3500, 'total' => 3500]];
[$code, $d] = $do('corbeille', $same); $check($code === 200 && $d['n'] === 3000 && count($in('INBOX')) === 500 && max($in('INBOX')) === 500, 'The 3000 latest');
[$code, $d] = $do('corbeille', $same); $check($code === 409 && $d['error'] === 'La liste a changé : choisissez à nouveau.' && count($in('INBOX')) === 500, 'Pressed again: nothing more goes');

// A kind is looked for in the 3000 latest: one more that comes in meanwhile must not change what was chosen.
$box->folders['INBOX']['mails'] = []; $box->folders['INBOX.Trash']['mails'] = []; foreach (range(1, 3000) as $i) $box->folders['INBOX']['mails'][$i] = $mail($i % 2 ? 'Promo <promo@example.be>' : 'Marie <marie@example.be>', "Texte $i");
[, $list] = $ask('/messages', ['tri' => 'pubs']); $box->folders['INBOX']['mails'][3001] = $mail('Marie <marie@example.be>', 'Nouveau');
[$code, $d] = $do('corbeille', ['tout' => ['tri' => 'pubs', 'q' => '', 'dernier' => $list['dernier'], 'total' => $list['total']]]);
$check($code === 200 && $d['n'] === 1500 && count($d['pris']) === 1500 && !in_array(3001, $d['pris'], true) && count($in('INBOX')) === 1501, 'A new e-mail does not stand in the way: ' . $code);

echo "PASS: $checks mail selection checks\n";
}
