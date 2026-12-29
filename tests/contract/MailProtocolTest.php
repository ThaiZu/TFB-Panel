<?php
/** The mail protocols of the shop mailbox: reading an e-mail, writing one, SMTP and IMAP against small local servers. */
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

$root = dirname(__DIR__, 2);
require $root . '/services/ShopDashboard/mail_protocol.php';
ini_set('display_errors', 'stderr');
$checks = 0;
// A warning would be printed before the answer of the Panel: none may come out of this code.
set_error_handler(static function (int $level, string $text): bool { if (error_reporting() & $level) throw new \ErrorException($text); return false; });
$check = static function (bool $ok, string $what) use (&$checks): void { if (!$ok) throw new \LogicException('FAIL: ' . $what); $checks++; };

// 1. Headers and addresses.
$check(bmEntete('=?UTF-8?B?RGVtYW5kZSBkZSBkZXZpcyDigJMgYW5uaXZlcnNhaXJl?=') === 'Demande de devis – anniversaire', 'Encoded word, base64');
$check(bmEntete('=?ISO-8859-1?Q?R=E9servation_g=E2teau?=') === 'Réservation gâteau', 'Encoded word, quoted-printable');
$check(bmEntete('=?UTF-8?Q?Caf=C3=A9?= =?UTF-8?Q?_et_croissants?=') === 'Café et croissants', 'Two encoded words side by side');
$check(bmEntete('=?UTF-8?B?' . base64_encode("Caf\xC3") . '?= =?UTF-8?B?' . base64_encode("\xA9 noir") . '?=') === 'Café noir', 'A letter cut between two words');
$check(bmEntete("Cr\xE8me br\xFBl\xE9e") === 'Crème brûlée', 'Bytes without an announced charset');
$check(bmUtf8('abc', 'no-such-charset') === 'abc', 'An unknown charset is no error');
$check(bmUtf8("Un cr\xC3\xA8me br\xC3\xBBl\xC3\xA9e coup\xC3", 'utf-8') === 'Un crème brûlée coup?', 'One broken letter does not spoil the others');
$check(bmUtf8("Cr\xE8me", 'utf-8') === 'Crème', 'Latin letters announced as UTF-8');
$p = bmParams("attachment; filename*0*=UTF-8''Devis%20n%C2%B0; filename*1*=%20412.pdf");
$check(($p['filename'] ?? '') === 'Devis n° 412.pdf', 'File name in two pieces');
$p = bmParams('text/plain; charset="iso-8859-1"; format=flowed; name="a\\"new\\".txt"');
$check($p === ['charset' => 'iso-8859-1', 'format' => 'flowed', 'name' => 'a"new".txt'], 'Parameters, quoted or not');
$a = bmAdresses('"Dupont, Marie" <Marie.Dupont@Exemple.be>, contact@societe.example, =?UTF-8?Q?L=C3=A9a?= <lea@exemple.be>, broken@');
$check(count($a) === 3 && $a[0] === ['nom' => 'Dupont, Marie', 'adresse' => 'marie.dupont@exemple.be'] && $a[2]['nom'] === 'Léa', 'Addresses');
$check(count(bmAdresses('=?UTF-8?Q?Dupont,_Marie?= <m@exemple.be>')) === 1 && bmAdresses('=?UTF-8?Q?Dupont,_Marie?= <m@exemple.be>')[0]['nom'] === 'Dupont, Marie', 'An encoded comma does not cut an address');

foreach (['a@b.be c@d.be', 'Marie <a@b.be> c@d.be'] as $two) $check(array_column(bmAdresses($two), 'adresse') === ['a@b.be', 'c@d.be'], 'Two addresses without a comma: ' . $two);
bmAdresses('c@d.be Marie <a@b.be>', $wrong); $check(count($wrong) === 1, 'An address lost in a name is said');
bmAdresses('"c@d.be" <a@b.be>, a@b.be <a@b.be>', $wrong); $check($wrong === [], 'A name that is an address, between quotes or the same one');

// 2. A complete e-mail.
$b64 = static fn (string $v): string => chunk_split(base64_encode($v), 76, "\r\n");
$raw = "From: =?UTF-8?Q?Soci=C3=A9t=C3=A9?= <achats@societe.example>\r\nTo: magasin@example.be\r\nSubject: =?UTF-8?B?Q29tbWFuZGUgZOKAmXVuIHBsYXRlYXU=?=\r\n"
    . "Message-ID: <abc123@societe.example>\r\nContent-Type: multipart/mixed; boundary=\"MIX\"\r\n\r\npreamble\r\n"
    . "--MIX\r\nContent-Type: multipart/related; boundary=\"REL\"\r\n\r\n--REL\r\nContent-Type: multipart/alternative; boundary=\"ALT\"\r\n\r\n"
    . "--ALT\r\nContent-Type: text/plain; charset=iso-8859-1\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\nBonjour,\r\nMerci =E0 vous=\r\n !\r\n"
    . "--ALT\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64('<p>Nous voudrions <b>30 croissants</b>.</p><img src="cid:logo@x">') . "--ALT--\r\n"
    . "--REL\r\nContent-Type: image/png\r\nContent-ID: <logo@x>\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: inline\r\n\r\n" . $b64("\x89PNG") . "--REL--\r\n"
    . "--MIX\r\nContent-Type: application/pdf; name=\"=?UTF-8?Q?bon_de_commande_n=C2=B0_7.pdf?=\"\r\nContent-Disposition: attachment\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64('%PDF-1.4 contenu') . "--MIX--\r\nepilogue\r\n";
$read = bmMimeLire($raw); $c = bmMimeContenu($read);
$check(bmEntete($read['entetes']['subject']) === 'Commande d’un plateau' && str_contains($c['texte'], 'Merci à vous !') && str_contains((string) $c['html'], '30 croissants'), 'Subject, text and HTML');
$check(count($c['pieces']) === 1 && $c['pieces'][0]['nom'] === 'bon de commande n° 7.pdf' && $c['pieces'][0]['taille'] === 16, 'One attachment, exact');
$check(array_keys($c['cids']) === ['logo@x'] && count($read['feuilles']) === 4, 'An embedded picture is no attachment');

$two = "Content-Type: multipart/mixed; boundary=B\r\n\r\n--B\r\nContent-Type: text/plain\r\n\r\nAvant\r\n--B\r\nContent-Type: application/pdf; name=a.pdf\r\n\r\n%PDF\r\n--B\r\nContent-Type: text/plain\r\n\r\nAprès le document\r\n--B--\r\n";
$c = bmMimeContenu(bmMimeLire($two));
$check(str_contains($c['texte'], 'Avant') && str_contains($c['texte'], 'Après le document') && count($c['pieces']) === 1, 'The text after an attachment is kept');
$c = bmMimeContenu(bmMimeLire("Content-Type: multipart/alternative; boundary=A\r\n\r\n--A\r\nContent-Type: text/plain\r\n\r\nbrut\r\n--A\r\nContent-Type: multipart/mixed; boundary=M\r\n\r\n--M\r\nContent-Type: text/html\r\n\r\n<p>un</p>\r\n--M\r\nContent-Type: application/pdf; name=a.pdf\r\n\r\n%PDF\r\n--M\r\nContent-Type: text/html\r\n\r\n<p>deux</p>\r\n--M--\r\n--A--\r\n"));
$check(trim($c['texte']) === 'brut' && str_contains((string) $c['html'], 'un') && str_contains((string) $c['html'], 'deux') && count($c['pieces']) === 1, 'HTML in two pieces around an attachment');
$c = bmMimeContenu(bmMimeLire("Content-Type: multipart/mixed; boundary=B\r\n\r\n--B\r\n\r\nSans en-tête\r\n--B\r\nContent-Type: text/calendar\r\n\r\nBEGIN:VCALENDAR\r\n--B--\r\n"));
$check(trim($c['texte']) === 'Sans en-tête' && count($c['pieces']) === 1, 'A part without headers; an invitation is an attachment');
$check(bmMimeContenu(bmMimeLire("Subject: x\r\n\r\n"))['texte'] === '' && bmMimeLire('')['feuilles'] !== [], 'An empty e-mail');

// Embedded pictures: only the ones the text shows are hidden from the attachments.
$picture = static fn (string $cid, string $disposition, string $name): string => "--R\r\nContent-Type: image/png; name=$name\r\nContent-ID: <$cid>\r\nContent-Disposition: $disposition\r\n\r\nPNG\r\n";
$related = static fn (string $html, string ...$parts): array => bmMimeContenu(bmMimeLire("Content-Type: multipart/related; boundary=R\r\n\r\n--R\r\nContent-Type: text/html\r\n\r\n$html\r\n" . implode('', $parts) . "--R--\r\n"));
$c = $related('<p>La photo :</p><img src="cid:a%40x">', $picture('a@x', 'inline', 'a.png'), $picture('b@x', 'inline', 'b.png'));
$check(array_keys($c['cids']) === ['a@x'] && array_column($c['pieces'], 'nom') === ['b.png'], 'A picture the text does not show is an attachment: ' . json_encode($c));
$c = $related('<img src="cid:a@x">', $picture('a@x', 'attachment', 'a.png'));
$check(array_keys($c['cids']) === ['a@x'], 'A picture announced as attached is shown where the text wants it');
$c = bmMimeContenu(bmMimeLire("Content-Type: multipart/mixed; boundary=R\r\n\r\n--R\r\nContent-Type: text/plain\r\n\r\nPhoto\r\n" . $picture('a@x', 'inline', 'a.png') . "--R--\r\n"));
$check(array_column($c['pieces'], 'nom') === ['a.png'], 'The photo of a phone, in an e-mail without HTML');

// 3. HTML for the screen: nothing active is left.
$html = bmHtmlPropre('<form action="x"><input></form><svg onload="a()"></svg><a href=" javascript:a()">l</a><script>a()</script>', [], fn ($id) => $id);
$check(!preg_match('/<form|onload|javascript:|<script|<svg|<input/i', $html) && str_contains($html, '>l</a>'), 'Nothing active is left: ' . $html);
$html = bmHtmlPropre('<a href="java&#115;cript:a()">1</a><a href="jav&#x09;ascript:a()">2</a><img/onerror=a() src=x><scr<script></script>ipt>a()</script><a href="vbscript:a">3</a><a href="data:text/html,x">4</a><iframe srcdoc="x"></iframe><meta http-equiv=refresh content="0;url=//z"><base href="//z"><link rel=stylesheet href="//z"><object data=x></object><button formaction="x">b</button>', [], fn ($id) => $id);
$check(!preg_match('/script:|onerror|<script|data:text|<iframe|<meta http-equiv="?refresh|<base|<link|<object|formaction|<button/i', html_entity_decode($html)), 'Disguised forms too: ' . $html);
$html = bmHtmlPropre('<style>p{color:red}</style><p style="background:url(cid:a@b)">Crème</p><img src="cid:logo%40x"><img src="cid:unknown"><img src="https://z.example/p.gif"><a href="https://z.example/?a=1&amp;b=2" target="_top">ok</a><a href="mailto:a@b.be">m</a>', ['logo@x' => '1.2', 'a@b' => '1.3'], fn ($id) => '/piece?a=1&partie=' . $id);
$check(str_contains($html, 'src="/piece?a=1&amp;partie=1.2"') && str_contains($html, 'partie=1.3') && str_contains($html, 'Crème') && str_contains($html, 'color:red') && !str_contains($html, 'cid:'), 'Embedded pictures and styles: ' . $html);
$check(str_contains($html, 'href="https://z.example/?a=1&amp;b=2"') && str_contains($html, 'href="mailto:a@b.be"') && !str_contains($html, '_top') && str_contains($html, 'https://z.example/p.gif'), 'Ordinary links stay');
foreach (['iso-8859-1', 'us-ascii', 'windows-1252', 'utf-16'] as $charset) {
    $html = bmHtmlPropre('<html><head><meta http-equiv="Content-Type" content="text/html; charset=' . $charset . '"><style>p{font-family:"Café"}</style></head><body><p>Crème brûlée à 5 € 🍓</p><p>fin</p></body></html>', [], fn ($id) => $id);
    $check(str_contains(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'Crème brûlée à 5 € 🍓') && str_contains($html, 'fin') && str_contains($html, '"Café"'), "Announced as $charset inside: $html");
}
$html = bmHtmlPropre("<html><body style=\"color:red\"><p>un</p></body></html>\n<div>deux</div>\n<html><head><title>t</title></head><body bgcolor=\"#eee\"><p>trois</p></body></html><p onclick=\"a()\">quatre</p><script>a()</script>", [], fn ($id) => $id);
$check(preg_match('/un.*deux.*trois.*quatre/s', $html) === 1 && str_contains($html, 'color:red') && !preg_match('/onclick|script|<title/', $html), 'What follows the end of a page is kept: ' . $html);
$html = bmHtmlPropre('<p>a</p><![if !mso]><p>b</p><![endif]><!--[if mso]><p>c</p><![endif]-->', [], fn ($id) => $id);
$check(!str_contains($html, 'if') && str_contains($html, 'b') && !str_contains($html, 'c'), 'The marks of Outlook do not show: ' . $html);
$html = bmHtmlPropre('<style>div{height:100vh;width:50vw}</style><div style="min-height:100vh;color:red">a</div>', [], fn ($id) => $id);
$check(!str_contains($html, 'vh') && str_contains($html, '50vw') && str_contains($html, 'color:red'), 'No height taken from the window, which follows the text: ' . $html);
$check(bmHtmlTexte('<head><title>t</title></head><p>Un</p><p>Deux &amp; trois<br>quatre</p><style>x</style>') === "Un\nDeux & trois\nquatre", 'HTML as text');

// 4. Writing an e-mail, then reading it again.
[$raw] = bmComposer(['nom' => 'Halle', 'adresse' => 'a@b.be'], [['nom' => "X\r\nBcc: z@z.be", 'adresse' => 'c@d.be']], [], "Hi\r\nBcc: z@z.be", 'ok', [['nom' => "a\r\nBcc: z@z.be.pdf", 'type' => "x/y\r\nBcc: z", 'contenu' => 'x']], ["<i@d>\rBcc: z@z.be\n", "<r@d>\r\nBcc: z@z.be"]);
$check(!preg_match('/^Bcc:/mi', str_replace("\r", "\n", $raw)), 'No header can be injected');
$body = "Bonjour Marie,\n\n.\nUn point seul.\n\n> Nous voudrions 30 croissants\n>> encore\nhttps://example.be/a?b=1&c=2 <b>";
$subject = 'Re: Votre demande pour l’anniversaire de Léa – offre n° 412, à retirer au magasin de Halle samedi matin';
[$raw, $mid] = bmComposer(['nom' => 'L’Atelier By Halle', 'adresse' => 'halle@example.be'], [['nom' => 'Marie', 'adresse' => 'marie@exemple.be']], [['nom' => '', 'adresse' => 'cc@exemple.be']],
    $subject, $body, [['nom' => 'Offre n° 412.pdf', 'type' => 'application/pdf', 'contenu' => '%PDF-1.4 x']], ['<abc123@societe.example>', '<first@societe.example>']);
$read = bmMimeLire($raw); $c = bmMimeContenu($read);
$check(bmEntete($read['entetes']['subject']) === $subject && bmAdresses($read['entetes']['from'])[0]['nom'] === 'L’Atelier By Halle' && $read['entetes']['cc'] === 'cc@exemple.be', 'Subject, sender and copy read again');
$check(max(array_map('strlen', explode("\r\n", $raw))) <= 998 && !preg_match('/=\?[^ ]{74,}\?=/', $raw), 'No line and no encoded word is too long');
$check($read['entetes']['in-reply-to'] === '<abc123@societe.example>' && $read['entetes']['references'] === '<first@societe.example> <abc123@societe.example>' && str_ends_with($mid, '@example.be>'), 'The thread of an answer');
$check(str_replace("\r\n", "\n", trim($c['texte'])) === $body && str_contains((string) $c['html'], '<blockquote') && str_contains((string) $c['html'], '&lt;b&gt;') && str_contains((string) $c['html'], 'href="https://example.be/a?b=1&amp;c=2"'), 'Text and HTML of an answer');
$check(count($c['pieces']) === 1 && $c['pieces'][0]['nom'] === 'Offre n° 412.pdf', 'The attachment read again');
$html = bmTexteHtml('Voir https://a.be/x?b=1&c=2, (https://b.be/y) ou https://c.be/T_(plat). "https://d.be"');
$check(preg_match_all('/href="([^"]*)"/', $html, $m) === 4 && $m[1] === ['https://a.be/x?b=1&amp;c=2', 'https://b.be/y', 'https://c.be/T_(plat)', 'https://d.be'], 'The punctuation stays out of a link: ' . $html);
[$raw] = bmComposer(['nom' => '', 'adresse' => 'a@b.be'], [['nom' => '', 'adresse' => 'c@d.be']], [], 'x', 'y', [['nom' => 'a.eml', 'type' => 'message/rfc822', 'contenu' => 'z'], ['nom' => 'b', 'type' => 'multipart/mixed', 'contenu' => 'z']]);
$check(!preg_match('#^Content-Type: (message/|multipart/mixed\r)#m', $raw) && substr_count($raw, 'Content-Type: application/octet-stream') === 2, 'An e-mail attached is a file: base64 is forbidden for message/rfc822 (RFC 2046)');
$check(substr_count(bmTexteHtml(str_repeat('>', 5000) . ' x'), '<blockquote') <= 12, 'A quotation of a quotation ends somewhere');

// 5. Folders.
$check(BmImap::ensemble([9, 1, 2, 3, 7, 10, 3, 0]) === '1:3,7,9:10' && BmImap::ensemble([42]) === '42', 'Compact list of e-mails');
$roles = ['INBOX.Prullenbak' => 'trash', 'Verzonden items' => 'sent', 'Archief' => 'archive', 'Concepten' => 'drafts', 'Ongewenste e-mail' => 'junk', 'Éléments supprimés' => 'trash', 'Messages envoyés' => 'sent',
    'Papierkorb' => 'trash', 'Binnenkomend' => null, 'Bin' => 'trash', 'Fournisseurs' => null, 'INBOX.INBOX.Drafts' => 'drafts', 'INBOX.INBOX.Fournisseurs' => null];
foreach ($roles as $name => $role) $check(BmImap::roleDe($name, $name, []) === $role, 'Role of ' . $name);
$check(BmImap::roleDe('Divers', 'Divers', ['\\trash']) === 'trash' && BmImap::nomCourt(' INBOX.INBOX.Fournisseurs') === 'Fournisseurs', 'The announced role comes first');
$check(bmServeur('mail.example:993:aucune', '')['securite'] === 'ssl' && bmServeur('127.0.0.1:1143:aucune', '')['securite'] === 'aucune' && bmServeur('', 'ssl0.ovh.net:465:ssl') === ['hote' => 'ssl0.ovh.net', 'port' => 465, 'securite' => 'ssl'], 'Never in clear, except on this machine');

// 6. The two servers.
$processes = [];
$start = static function (string $file, string ...$arguments) use (&$processes): array {
    $p = proc_open([PHP_BINARY, dirname(__DIR__) . '/fixtures/' . $file, '0', ...$arguments], [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
    $processes[] = $p;
    return bmServeur('127.0.0.1:' . (int) trim((string) fgets($pipes[1])) . ':aucune', '');
};
register_shutdown_function(static function () use (&$processes): void { foreach ($processes as $p) proc_terminate($p); });
$work = sys_get_temp_dir() . '/mail-protocol-' . getmypid(); mkdir($work);
register_shutdown_function(static function () use ($work): void { array_map('unlink', glob($work . '/*') ?: []); @rmdir($work); });

$message = null;
$thrown = static function (string $mode, string $password = 'good', string $text = "Subject: x\r\n\r\n.\r\n.point\r\n") use ($start, $work, &$message): ?string {
    array_map('unlink', glob($work . '/*.eml') ?: []); $message = null;
    try { BmSmtp::envoyer($start('smtp-server.php', $mode, $work), 'a@b.be', $password, 'a@b.be', ['c@d.be', 'e@f.be'], $text); }
    catch (\Throwable $e) { $message = $e->getMessage(); return $e::class; }
    return null;
};
$received = static fn (): int => count(glob($work . '/*.eml') ?: []);
foreach (['drop' => BmIncertain::class, 'cut' => BmIncertain::class, 'refuse' => \RuntimeException::class, 'partial' => BmPartiel::class, 'busy' => \RuntimeException::class] as $mode => $class) $check(($t = $thrown($mode, 'S3cretWord')) === $class && !str_contains((string) $message, 'S3cretWord'), "SMTP $mode: " . $t . ' ' . $message);
$check($thrown('partial') === BmPartiel::class && str_contains($message, 'e@f.be') && $received() === 1, 'Refused address named, the other one served');
$check($thrown('leave') === \RuntimeException::class, 'A line cut before the recipients: not sent, and no warning: ' . $message);
$check($thrown('ok') === null && $received() === 1, 'One message handed over');
$check(file_get_contents($work . '/1.eml') === "Subject: x\r\n\r\n..\r\n..point\r\n\r\n" || file_get_contents($work . '/1.eml') === "Subject: x\r\n\r\n..\r\n..point\r\n", 'Dots doubled');
$check($thrown('ok', 'wrong') === BmRefus::class && !str_contains($message, 'wrong') && $received() === 0, 'A refused password');
$check($thrown('early', 'good', "Subject: x\r\n\r\n" . str_repeat(str_repeat('a', 70) . "\r\n", 300000)) === \RuntimeException::class, 'A line cut before the end of the message: certainly not sent, got ' . $message);

$server = $start('imap-server.php', $log = $work . '/imap.log');
$sent = static function () use ($log): array { $l = array_map('json_decode', file($log, FILE_IGNORE_NEW_LINES) ?: []); file_put_contents($log, ''); return $l; };
$login = static function (string $password) use ($server): string|BmImap { try { return BmImap::ouvrir($server, 'a@b.be', $password); } catch (\Throwable $e) { return $e::class . ' ' . $e->getMessage(); } };
$check(str_starts_with($r = (string) $login('wrong'), BmRefus::class) && !str_contains($r, 'wrong'), 'IMAP: refused password');
try { BmImap::ouvrir($server, 'a@b.be', 'wrong'); $said = ''; } catch (BmRefus $e) { $said = $e->reponse; }
$check($said !== '', 'With the words of the server');
$check(str_starts_with((string) $login('down'), \RuntimeException::class), 'IMAP: a server that is down is no wrong password');
$sent();
$login("x\n"); $first = array_values(array_filter($sent(), static fn ($l) => str_contains($l, 'LOGIN')))[0];
$check($first === "A1 LOGIN a@b.be {2}\r\nx\n\r\n", 'A line break never ends a command: ' . json_encode($first));
$imap = $login('good');
$check(array_column($imap->dossiers(), 'role', 'nom') === ['INBOX' => 'inbox', 'INBOX.Envoyés' => 'sent', 'INBOX.Trash' => 'trash'], 'Folders and roles');
$imap->ouvrirDossier('INBOX');
$check($imap->validite === 5, 'The folder says which numbering its e-mails have');
$check($imap->chercher(['TEXT ', ['ch' => 'gâteau']]) === [7], 'Search with an accent');
$mail = $imap->lire([7], 'UID FLAGS BODY.PEEK[]')[7];
$check(str_ends_with($mail['BODY[]'], "A7 OK not the end\r\n") && $mail['FLAGS'] === ['\Seen'], 'An e-mail comes back byte for byte');
$sent(); $imap->deplacer([7], 'INBOX.Trash'); $commands = implode('', $sent());
$check(str_contains($commands, 'UID COPY 7 INBOX.Trash') && str_contains($commands, '\Deleted') && !str_contains($commands, 'EXPUNGE'), 'Without UIDPLUS nothing is erased for good');
$sent(); $imap->effacer([7]); $commands = implode('', $sent()); $check(str_contains($commands, '\Deleted') && !str_contains($commands, 'EXPUNGE'), 'nor by us: the others marked by another program would go too');
$check($imap->deplacer([7], 'INBOX.Trash') === null, 'Without the new numbers, no way back');
$check($imap->recents(['UNDELETED']) === [7], 'A server that does not sort: by number');
unset($imap);
$imap = BmImap::ouvrir($start('imap-server.php', $work . '/aside.log', 'aside'), 'a@b.be', 'good'); $imap->ouvrirDossier('INBOX');
$m = $imap->lire([7], 'UID FLAGS BODY.PEEK[]')[7]; $check(isset($m['BODY[]']) && $m['FLAGS'] === [], 'A later line about the flags alone does not take the e-mail away'); unset($imap);
$imap = BmImap::ouvrir($start('imap-server.php', $work . '/sort.log', 'sort'), 'a@b.be', 'good'); $imap->ouvrirDossier('INBOX');
$check($imap->recents(['UNDELETED']) === [9, 12, 7] && str_contains((string) file_get_contents($work . '/sort.log'), 'UID SORT (REVERSE ARRIVAL REVERSE DATE) UTF-8 UNDELETED'), 'The latest first, by the time it came'); unset($imap);
foreach (['uidplus' => 'COPY', 'move' => 'MOVE'] as $mode => $verb) {
    $imap = BmImap::ouvrir($start('imap-server.php', $work . "/$mode.log", $mode), 'a@b.be', 'good'); $imap->ouvrirDossier('INBOX');
    $check($imap->deplacer([7, 9, 10], 'INBOX.Trash') === [41, 42, 45], "The new numbers of what was moved ($verb)");
}
unset($imap);
$named = BmImap::ouvrir($start('imap-server.php', $work . '/roles.log', 'roles'), 'a@b.be', 'good')->dossiers();
$check(array_column($named, 'role', 'nom') === ['Sent 2019' => null, 'Archives 2020' => null, 'Archives' => 'archive', 'Sent' => null, 'Verzonden' => 'sent'], 'The announced role, then the plainest name: ' . json_encode($named));
$imap = BmImap::ouvrir($start('imap-server.php', $work . '/reset.log', 'reset'), 'a@b.be', 'good'); $said = '';
try { $imap->dossiers(); } catch (\Throwable $e) { $said = $e::class . ' ' . $e->getMessage(); }
$check(str_starts_with($said, \RuntimeException::class . ' le serveur'), 'A line cut under our feet is said, without a warning: ' . $said);
unset($imap);
ini_set('error_log', $work . '/php.log'); $said = '';
try { bmConnecter(['hote' => '127.0.0.1', 'port' => 1, 'securite' => 'aucune']); } catch (\RuntimeException $e) { $said = $e->getMessage(); }
$check($said === 'le serveur mail ne répond pas. Réessayez dans un moment' && str_contains((string) @file_get_contents($work . '/php.log'), '127.0.0.1:1'), 'A server out of reach: plain words for the shop, the details in the log: ' . $said);
echo "Mail protocols: OK ($checks checks)\n";
