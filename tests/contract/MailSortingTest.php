<?php
/** The sorting of the mailbox: people, orders, invoices, notices, advertising (services/ShopDashboard/mail_sorting.php). */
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

// 1. One e-mail, from its headers alone.
$list = ['list-unsubscribe' => '<https://x.test/out>'];
foreach ([
    ['Marie Dupont <marie@example.be>', 'Question pour samedi', [], 'personnes'],
    ['marie@example.be', '', [], 'personnes'],
    ['Marie <marie@example.be>', 'Re: Votre facture 2026-12', [], 'personnes'],
    ['Jan <jan@example.be>', 'Antw: bestelling zaterdag', [], 'personnes'],
    ['Marie <marie@example.be>', 'Réduction de 10 % ?', [], 'personnes'],
    ['Marie <marie@example.be>', 'Commande pour samedi', [], 'commandes'],
    ['Grossiste - Service <service@example.be>', 'Votre commande 6441 du 28/12/2026', [], 'commandes'],
    ['Grossiste <noreply@example.be>', 'Confirmation de votre commande - Date de livraison 30/12', $list, 'commandes'],
    ['Jan <jan@example.be>', 'Bestelbon 44', [], 'commandes'],
    ['Énergie <noreply@example.be>', 'Votre facture d’acompte du 26 décembre 2026', $list, 'factures'],
    ['OdooBot <erp@example.be>', 'RVDB Centrale Facture (Réf VEN/2026/2)', [], 'factures'],
    ['Collègue <collegue@example.be>', 'Facture', [], 'factures'],
    ['noreply@tickets.example.be', 'Relevé de votre dernier remboursement', [], 'factures'],
    ['Leverancier <info@example.be>', 'Uw factuur van december', [], 'factures'],
    ['Supplier <billing@example.be>', 'Your invoice INV-22', [], 'factures'],
    ['noreply@social.example.be', 'Dimona Supprimé acceptée', [], 'notifications'],
    ['Emploi <alert@example.be>', 'Connectez-vous avec le code suivant : 260112', $list, 'notifications'],
    ['Mail Delivery System <MAILER-DAEMON@example.be>', 'Undelivered Mail Returned to Sender', ['auto-submitted' => 'auto-replied'], 'notifications'],
    ['Marie <marie@example.be>', 'Absence du bureau', ['auto-submitted' => 'auto-replied'], 'notifications'],
    ['marketing@example.be', 'Gelato & Chocolate Days', [], 'pubs'],
    ['PRINT <hello@example.be>', 'Rappel : 20 % sur tout le site + Livraison gratuite', $list, 'pubs'],
    ['PRINT <hello@example.be>', '⭐ Produits de la Semaine: 20% de Réduction sur P...', $list, 'pubs'],
    ['PRINT <noreply@example.be>', 'Votre commande offerte : -20% sur tout', $list, 'pubs'],
    ['EMBALLAGE <newsletter@example.be>', 'Les 5 articles les plus populaires du blog', $list, 'pubs'],
    ['Marvin <marvin@example.be>', 'Pourquoi j’ai failli pleurer pendant un audit', $list, 'pubs'],
    ['Lilou <lilou@example.be>', 'Cap sur 2027 : une belle année', ['precedence' => 'bulk'], 'pubs'],
    ['', 'Sans expéditeur', [], 'notifications'],
    // An invoice or an order stays one, whatever else the subject says and whoever sends it.
    ['x@example.be', 'Facture INV/2026/0044 - acompte 30%', $list, 'factures'], ['x@example.be', 'Votre facture (TVA 6%)', $list, 'factures'], ['x@example.be', 'Factuur 2026-044 bij offerte 118', $list, 'factures'],
    ['x@example.be', 'Rappel : votre facture 2026-22 est échue, dernier jour pour payer', $list, 'factures'], ['x@example.be', 'Votre commande 22 - carte cadeau', $list, 'commandes'], ['x@example.be', 'Commande 20% moins chère', $list, 'pubs'],
    ['x@example.be', 'Factuurnummer 2026-0144 van Molens', $list, 'factures'], ['x@example.be', 'Uw energiefactuur van december', $list, 'factures'], ['x@example.be', 'Creditfactuur 2026-12', $list, 'factures'], ['x@example.be', 'Bestelbevestiging 55221', $list, 'commandes'], ['x@example.be', 'Orderbevestiging 55221', $list, 'commandes'],
    ['x@example.be', 'Manufacture de chocolat : nos nouveautés', $list, 'pubs'], ['x@example.be', 'Livraison offerte dès 50 €', $list, 'pubs'],
    ['x@example.be', 'Votre paiement a échoué', $list, 'factures'], ['x@example.be', 'Betaling mislukt', $list, 'factures'], ['x@example.be', 'Mise en demeure', $list, 'factures'], ['x@example.be', 'Laatste herinnering: openstaand saldo', $list, 'factures'], ['x@example.be', 'Uw eindafrekening staat klaar', $list, 'factures'],
    ['x@example.be', 'Votre livraison de demain est retardée', $list, 'commandes'], ['x@example.be', 'Uw levering van morgen is vertraagd', $list, 'commandes'],
    ['x@example.be', 'Nouvelle candidature : Marie D., vendeuse', $list, 'notifications'], ['x@example.be', 'Fiches de paie décembre disponibles', $list, 'notifications'],
    ['x@example.be', '-10% sur votre commande dès 50 €', $list, 'pubs'],
    ['x@example.be', 'Livraison gratuite pour toute commande de plus de 50 €', $list, 'pubs'],
    ['x@example.be', '10% korting op uw bestelling vanaf 50 euro', $list, 'pubs'],
    ['x@example.be', '-20% op je volgende bestelling t.e.m. 31/12', $list, 'pubs'],
    ['x@example.be', 'Dernière chance : livraison offerte jusqu\'à demain', $list, 'pubs'],
    ['x@example.be', 'Gratis levering tot en met morgen', $list, 'pubs'],
    ['x@example.be', 'Première commande = 10 € offerts', $list, 'pubs'],
    ['x@example.be', 'Votre commande n° 2026-118 : 10% remboursés', $list, 'commandes'],
    ['x@example.be', 'Décomptez les jours jusqu\'à Noël', $list, 'pubs'],
    ['x@example.be', 'Openstaande vacature verkoopster', $list, 'pubs'],
    ['x@example.be', 'Rappel de paiement : dernier jour avant suspension', $list, 'factures'],
    ['x@example.be', 'Domiciliation de votre abonnement, TVA 21%', $list, 'factures'],
    ['x@example.be', 'Relevé de décembre - TVA 6%', $list, 'factures'],
    ['x@example.be', 'Demande d\'acompte 30%', $list, 'factures'],
    ['x@example.be', 'Notes de crédit disponibles', $list, 'factures'],
    ['x@example.be', 'Kredietnota 2026-12', $list, 'factures'],
    ['marie@example.be', 'Openstaande vraag over de taart van zaterdag', [], 'personnes'],
    ['promo@example.be', 'RE: devis petit-déjeuner 40 personnes', [], 'personnes'], ['news@example.be', 'Antw: offerte ontbijt', [], 'personnes'],
] as [$from, $subject, $more, $kind]) $check(($got = SD\bmGenre(['from' => $from, 'subject' => $subject] + $more, 'shop@example.be')) === $kind, "« $subject » de « $from » : $got, attendu $kind");
$check(SD\bmGenre(['from' => 'x@example.be', 'subject' => '=?UTF-8?Q?Votre_facture_n=C2=B0_3?='], 'shop@example.be') === 'factures', 'An encoded subject is read');

// 2. The mailbox.
$mail = static fn (string $from, string $subject, array $flags = [], string $more = ''): array => ['raw' => "From: $from\r\nSubject: $subject\r\n$more\r\nTexte", 'flags' => $flags];
$box = new FakeMailbox(['INBOX' => ['role' => 'inbox', 'mails' => [
    1 => $mail('Marie <marie@example.be>', 'Question'), 2 => $mail('news@example.be', 'Promo', [], "List-Unsubscribe: <x>\r\n"), 3 => $mail('news@example.be', 'Encore', ['\Seen'], "List-Unsubscribe: <x>\r\n"), 4 => $mail('a@example.be', 'Facture 4'),
]], 'INBOX.Sent' => ['role' => 'sent', 'mails' => []]]);
ShopDashboard::$mailbox = static fn () => $box;
putenv('PANEL_MAILBOX_KEY=' . base64_encode(str_repeat('k', 32)));
$ask = static function (string $path, array $input = [], string $method = 'GET') use ($client): array {
    http_response_code(200); $_GET = $method === 'GET' ? $input : []; ShopDashboard::open($client, 3, 7, $method === 'GET' ? [] : $input);
    $data = ShopDashboard::handle($method, '/dashboard/boite' . $path); return [http_response_code(), $data];
};
$check(!empty($ask('/ouvrir', ['adresse' => 'shop@example.be', 'motDePasse' => 'x'], 'POST')[1]['ok']), 'Open');
$zero = ['personnes' => 0, 'commandes' => 0, 'factures' => 0, 'notifications' => 0, 'pubs' => 0];
[, $d] = $ask('/tri');
$check($d['dossier'] === 'INBOX' && $d['nonLus'] === array_replace($zero, ['personnes' => 1, 'factures' => 1, 'pubs' => 1]), 'The unread of each kind');
$check($d['tries'] === 4 && $d['sur'] === 4, 'How many were sorted');
$read = static function () use ($box): array {   // the e-mails whose headers were read for the sorting
    $uids = [];
    foreach ($box->calls as $c) if ($c[0] === 'lire' && str_contains($c[2], 'LIST-UNSUBSCRIBE') && !str_contains($c[2], 'BODYSTRUCTURE')) array_push($uids, ...$c[1]);
    return $uids;
};
$check($read() === [4, 3, 2, 1], 'Each header once');
$box->calls = []; $box->folders['INBOX']['mails'][5] = $mail('Jan <jan@example.be>', 'Hallo'); $ask('/tri'); $check($read() === [5], 'Then only the new ones');
[, $d] = $ask('/messages', ['tri' => 'pubs']); $check(array_column($d['messages'], 'uid') === [3, 2] && $d['total'] === 2, 'One kind alone, the latest first');
[, $d] = $ask('/messages'); $check($d['total'] === 5 && array_column($d['messages'], 'genre', 'uid') == [5 => 'personnes', 4 => 'factures', 3 => 'pubs', 2 => 'pubs', 1 => 'personnes'], 'All of them, each with its kind');
foreach (['autre', ['pubs']] as $odd) $check($ask('/messages', ['tri' => $odd])[1]['total'] === 5, 'An unknown kind sorts nothing');
$box->calls = []; $box->validite = 2; $ask('/tri'); $check(count($read()) === 5, 'A mailbox made anew has other numbers: sorted again');
$check($box->count('drapeaux') === 0 && $box->count('deplacer') === 0, 'Sorting moves nothing and marks nothing');
// The server may add a line about the flags of an e-mail: it is no e-mail without headers.
$box->folders['INBOX']['mails'][6] = $mail('Piet <piet@example.be>', 'Hallo'); $box->aside = [1, 5]; $ask('/tri'); $box->aside = [];
$check(array_column($ask('/messages', ['tri' => 'personnes'])[1]['messages'], 'uid') === [6, 5, 1], 'A word about the flags changes no kind');
$files = ''; foreach (glob(sys_get_temp_dir() . '/tfb-panel-shop-readings/*') as $f) if (filemtime($f) > time() - 60 && is_file($f)) $files .= (string) @gzuncompress((string) file_get_contents($f));
$check(!str_contains($files, 'marie@example.be') && !str_contains($files, 'Question'), 'No name and no subject is kept on the server');

echo "PASS: $checks mail sorting checks\n";
}
