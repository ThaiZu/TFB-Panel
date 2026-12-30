<?php
declare(strict_types=1);

/** Réglages › Pied des e-mails (services/ShopDashboard/email_footer.php): what is kept, the footer in both languages, and the e-mail that carries it. No network; the shop is made up. */
namespace App\User\Core {
    require_once __DIR__ . '/../fixtures/FakeFooterApi.php';
    final class ApiClient {
        use \FakeFooterApi;
        public array $answers = [];
        public function getMany(array $paths, int $timeout = 25, int $parallel = 4): array { return array_map(fn (string $p): array => ['success' => isset($this->answers[$p]), 'code' => isset($this->answers[$p]) ? 200 : 500, 'data' => $this->answers[$p] ?? null], $paths); }
        public function exchange(string $method, string $path, ?array $body = null, int $timeout = 25): array {
            if ($this->answers && str_contains($path, '/email-footer')) { return $this->footerRequest($method, $path, $body); }
            $d = $this->answers[$path] ?? null; return ['code' => $d === null ? 500 : 200, 'data' => $d]; }
    }
}

namespace App\User\Services\ShopDashboard {
use App\User\Core\ApiClient;

$root = dirname(__DIR__, 2);
define('ROOT', '/panel'); define('API_BASE_URL', 'https://api.tfbuddy.com/v1');
require $root . '/public/vendor/autoload.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
$checks = 0;
$check = static function (string $name, bool $ok, mixed $seen = null) use (&$checks): void { if (!$ok) { throw new \RuntimeException($name . ($seen === null ? '' : ' — ' . json_encode($seen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))); } $checks++; };
$api = new ApiClient();
$record = ['id' => 3, 'representative_name' => 'Atelier by - Ville', 'name' => 'Exemple SRL', 'billing_name' => 'SRL EXEMPLE', 'email' => 'ville@example.be', 'street' => 'rue du  Four', 'street_num' => '1', 'zip' => '1000', 'city' => 'Ville',
    'phone' => '02.123.45.67', 'opening_hour' => 7, 'opening_minute' => 0, 'closing_hour' => 19, 'closing_minute' => 0, 'full_tax_number' => 'BE0123456789', 'bank_iban' => 'BE00SECRET'];
$employee = ['id' => 57, 'id_shop' => 3, 'name' => 'Julie', 'surname' => 'Martin', 'positions' => [['name' => 'Responsable du magasin']]];
$known = ['/shops/3' => $record, '/employees/57?include=positions,competencies' => $employee];
$api->answers = $known;
$open = static function (int $shop = 3, int $who = 57) use ($api): void { ShopDashboard::open($api, $shop, $who); };
$open();
$call = static function (string $method, string $end = '', array $body = [], array $query = []): array {
    ShopDashboard::$body = $body; $_GET = $query + ['shop' => (string) ShopDashboard::shop()]; http_response_code(200);
    return ShopDashboard::handle($method, '/dashboard/reglages/pied' . $end);
};
$store = sys_get_temp_dir() . '/footer-' . bin2hex(random_bytes(6)); putenv("PANEL_FOOTER_FOLDER=$store");
$jpeg = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==';
mkdir($store, 0700);
try {
    // 1. Before anything is kept.
    $d = $call('GET');
    $check('the sources come from the records', $d['magasin']['nom'] === 'Atelier by - Ville' && $d['magasin']['adresse'] === 'Rue du Four 1, 1000 Ville' && $d['magasin']['telephone'] === '02 123 45 67' && $d['magasin']['heures'] === '7:00 – 19:00'
        && $d['magasin']['societe'] === 'SRL EXEMPLE · BE0123456789' && $d['moi'] === ['nom' => 'Julie Martin', 'fonction' => 'Responsable du magasin'], $d);
    $check('never the bank', !str_contains(json_encode($d), 'SECRET'));
    $check('a shop that saved nothing keeps its e-mails as they are', $d['enregistre'] === false && !pdeInMailbox(3) && pdeForMail(3, 'fr') === null);
    rmdir($store);
    $check('without the folder of the deployment, it is said', $call('POST', '', ['reglages' => []])['ok'] === false && http_response_code() === 503 && !is_dir($store));
    mkdir($store, 0700);

    // 2. What is refused, and what is kept.
    $promo = ['on' => true, 'produit' => 41, 'produitNom' => 'Galette', 'titre' => ['fr' => 'La galette est là', 'nl' => 'De taart is er'], 'texte' => ['fr' => 'Pur beurre. 24,90 €', 'nl' => 'Echte boter'], 'bouton' => ['fr' => '', 'nl' => ''], 'lien' => 'site', 'du' => null, 'au' => null];
    $R = $d['reglages'];
    foreach (['a title in one language' => [['promos' => ['ruby' => ['titre' => ['fr' => 'x', 'nl' => '']] + $promo]], 'Ruby : il manque le titre en néerlandais.'],
        'an end before the start' => [['promos' => ['apricot' => ['du' => '2027-02-01', 'au' => '2027-01-01'] + $promo]], 'Apricot : la date de fin vient avant celle du début.'],
        'a link that runs' => [['liens' => ['facebook' => ['on' => true, 'url' => 'javascript:alert(1)']]], 'Le lien Facebook n’est pas valide.'],
        'an address' => [['textes' => ['email' => 'non']], 'L’e-mail du magasin n’est pas valide.']] as $what => [$sent, $said]) {
        $e = $call('POST', '', ['reglages' => $sent]); $check("refused: $what", http_response_code() === 422 && $e['error'] === $said && !is_dir("$store/3"), $e);
    }
    foreach (['another type' => 'data:image/gif;base64,R0lGODlhAQABAAAAACw=', 'a type said wrong' => 'data:image/png;base64,R0lGODlhAQABAAAAACw=', 'no picture' => 'x'] as $what => $data) {
        $call('POST', '', ['reglages' => $R, 'images' => ['ruby' => $data]]); $check("picture refused: $what", http_response_code() === 422 && !is_dir("$store/3"));
    }
    $check('JPEG disguised as PNG rejected', !pdePicture(str_replace('image/jpeg', 'image/png', $jpeg)));
    $check('URL containing credentials rejected before any image upload', !$call('POST', '', ['reglages'=>['liens'=>['facebook'=>['url'=>'https://employee@example.org/']]], 'images'=>['logo'=>$jpeg]])['ok'] && !is_file("$store/api-3-logo"));
    $R['promos']['ruby'] = $promo; $R['promos']['apricot'] = ['lien' => 'office', 'titre' => ['fr' => 'Vos réunions', 'nl' => 'Vergaderen']] + $promo;
    $R['textes']['adresse'] = 'Rue du Four 1, 1000 Ville'; $R['textes']['telephone'] = '02 000 00 00';
    $R['liens']['instagram'] = ['on' => true, 'url' => 'www.instagram.com/ville'];
    $e = $call('POST', '', ['reglages' => $R, 'personne' => ['nom' => 'Julie Martin', 'fonction' => ['fr' => 'Gérante & chef', 'nl' => 'Zaakvoerder']], 'images' => ['ruby' => $jpeg, '../x' => $jpeg]]);
    $check('kept', $e['ok'] === true && $e['enregistre'] === true && pdeInMailbox(3) && array_map('basename', glob("$store/3/*")) === ['settings.json'] && is_file("$store/api-3-ruby"), $e);
    $check('a text like its source follows it; another one stays', $e['reglages']['textes']['adresse'] === '' && $e['reglages']['textes']['telephone'] === '02 000 00 00' && $e['personne'] === ['nom' => '', 'fonction' => ['fr' => 'Gérante & chef', 'nl' => 'Zaakvoerder']]);
    $check('the picture of the shop, and the logo of the network', $e['images']['ruby']['propre'] === true && $e['images']['logo']['propre'] === false && $e['images']['apricot'] === null && $e['reglages']['liens']['instagram']['url'] === 'https://www.instagram.com/ville');
    $open(4, 57); $check('nothing for another shop', pdeForMail(4, 'fr') === null && pdeOwnImage(4, 'ruby') === null); $open();

    // 3. The footer.
    $f = pdeForMail(3, 'fr'); $h = $f['html'];
    $check('who writes, escaped', str_contains($h, '<b>Julie Martin</b><br>') && str_contains($h, 'Gérante &amp; chef') && str_starts_with($f['texte'], "Julie Martin\nGérante & chef\n\nAtelier by - Ville\n") && strpos($h, 'SRL EXEMPLE') < strpos($h, 'La galette'));
    $check('Ruby opens the product, Apricot the page of the offices', str_contains($h, 'https://webshop.atelierby.be/?shop=3&amp;open=product&amp;product=41"') && str_contains($h, 'https://webshop.atelierby.be/landing/livraison-bureau.html?shop=3&amp;lang=fr"') && str_contains($h, '>Je commande</a>') && str_contains($h, '>Je commande au bureau</a>'));
    $check('the shop', str_contains($h, 'Ouvert de 7:00 à 19:00') && str_contains($h, 'href="tel:020000000"') && str_contains($h, 'SRL EXEMPLE · TVA BE0123456789') && str_contains($h, 'https://www.instagram.com/ville'));
    $check('its pictures travel with it', array_column($f['images'], 'cid') === [pdeCid('logo'), pdeCid('ruby')] && array_column($f['images'], 'type') === ['image/jpeg', 'image/jpeg'] && !in_array('', array_column($f['images'], 'contenu'), true));
    $n = pdeForMail(3, 'nl');
    $check('in Dutch', str_contains($n['html'], 'Zaakvoerder') && str_contains($n['html'], 'De taart is er') && str_contains($n['html'], 'Open van 7:00 tot 19:00') && str_contains($n['html'], '>Ik bestel op kantoor</a>') && str_contains($n['html'], 'Btw BE0123456789') && !preg_match('/Ouvert|Commander|TVA|Nous/', $n['html'] . $n['texte']));

    $s = $d['magasin']; $who = ['nom' => 'Julie', 'fonction' => 'x']; $foot = static fn (array $x, ?string $day): array => pdeFooter(pdeClean(array_replace_recursive($e['reglages'], $x))[0], $s, $who, 'fr', [], [708, 121], $day);
    $dates = ['promos' => ['ruby' => ['du' => '2027-01-02', 'au' => '2027-01-31']]];
    $check('a promotion lives between its dates', array_map(static fn (string $day): bool => str_contains($foot($dates, $day)['html'], 'La galette'), ['2027-01-01', '2027-01-02', '2027-01-31', '2027-02-01']) === [false, true, true, false]);
    $check('one promotion alone', substr_count($foot(['promos' => ['ruby' => ['on' => false]]], '2027-01-10')['html'], 'class="pied-c"') === 1);
    $check('no person: the team', str_contains($foot(['signe' => ['nom' => false]], null)['html'], '<b>L’équipe Atelier by - Ville</b>'));
    $none = array_fill_keys(['logo', ...PDE_TEXTES], false);
    $r = ['signe' => ['nom' => false, 'equipe' => false], 'champs' => $none, 'promos' => ['ruby' => ['on' => false], 'apricot' => ['on' => false]], 'liens' => ['webshop' => false, 'itineraire' => false, 'instagram' => ['on' => false]]];
    $check('all taken off: nothing', [$foot($r, null)['html'], $foot($r, null)['texte']] === ['', '']);
    $api->answers = []; $code = http_response_code(200); $f = pdeForMail(3, 'fr');
    $check('TF Buddy silent: the shop as it was saved, and the e-mail still leaves', str_contains($f['html'], 'Atelier by - Ville') && str_contains($f['html'], 'L’équipe') && http_response_code() === 200, $f['texte']);
    $api->answers = $known;

    // 4. The e-mail.
    $quote = "\n\nLe 3 janvier, Marc a écrit :\n> Bonjour\n> Atelier by - Ville";
    $check('the name of the shop gives way to the signature, above the quotation', pdeSplit("Bonjour,\n\nÀ bientôt,\nL’Atelier By Ville" . $quote, $quote, ['Atelier by - Ville', 'L’Atelier By Ville'], true) === ["Bonjour,\n\nÀ bientôt,", ltrim($quote)]);
    $check('without a signature it stays; a quotation that is not there cuts nothing', pdeSplit("Bien à vous,\nVille", 'autre', ['Ville'], false) === ["Bien à vous,\nVille", '']);
    ShopDashboard::$smtp = static function (array $server, string $user, string $password, string $from, array $to, string $message) use (&$sent): void { $sent = $message; };
    ShopDashboard::$mailbox = static fn () => new class { public string $separateur = '.'; public function dossiers(): array { return [['brut' => 'Sent', 'role' => 'sent', 'nom' => 'Sent']]; } public function deposer(string $f, string $m): bool { return true; } };
    $send = static function (array $x) use (&$sent, $quote): array { $sent = ''; $a = bmEnvoyer(3, ['adresse' => 'ville@example.be', 'motDePasse' => 'x', 'smtp' => [], 'imap' => []], $x + ['a' => 'marc@example.be', 'objet' => 'Offre', 'texte' => "Bonjour Marc,\n\nBien à vous,\nL’Atelier By Ville" . $quote, 'citation' => $quote]); if (!$a['ok']) { throw new \RuntimeException(json_encode($a)); } $m = bmMimeLire($sent); return [$m, bmMimeContenu($m)]; };
    [$m, $c] = $send(['pied' => 'fr']);
    $plain = str_replace("\r\n", "\n", $c['texte']);
    $check('text, signature, footer, quotation', preg_match('/^Bonjour Marc,\n\nBien à vous,\n\nJulie Martin\nGérante & chef\n\nAtelier by.*SRL EXEMPLE.*La galette.*\n\nLe 3 janvier, Marc a écrit :\n> Bonjour/s', $plain) === 1, $plain);
    $check('the pictures inside, none attached', str_contains($sent, 'multipart/related') && substr_count($sent, 'Content-Disposition: inline') === 2 && ($c['pieces'] ?? []) === [] && !str_contains($sent, 'multipart/mixed'), $c['pieces'] ?? null);
    $check('no line is too long', max(array_map('strlen', explode("\r\n", $sent))) <= 998);
    [, $c] = $send(['pied' => '']); $check('« Sans pied de page »: the e-mail as it was typed', !str_contains($sent, 'multipart/related') && str_contains($c['texte'], "L’Atelier By Ville\r\n\r\nLe 3 janvier"), $c['texte']);
    [, $c] = $send(['pied' => 'fr', 'pieces' => [['nom' => 'a.txt', 'type' => 'text/plain', 'base64' => base64_encode('x')]]]); $check('a file beside it', str_contains($sent, 'multipart/mixed') && str_contains($sent, 'multipart/related') && count($c['pieces']) === 1, $c['pieces']);

    // 5. The preview reads and keeps nothing.
    $api->answers = []; $before = file_get_contents("$store/3/settings.json");
    $p = $call('POST', '/apercu', ['reglages' => $e['reglages'], 'magasin' => $s, 'qui' => ['nom' => '<script>', 'fonction' => ''], 'langue' => 'nl', 'photos' => ['ruby'], 'logo' => [708, 121]]);
    $check('the preview', $p['ok'] && !str_contains($p['html'], '<script>') && $p['images'] === ['logo' => pdeCid('logo'), 'ruby' => pdeCid('ruby')] && file_get_contents("$store/3/settings.json") === $before);
    $check('a preview of nothing', $call('POST', '/apercu', ['reglages' => 'x', 'magasin' => 1, 'logo' => 'x', 'photos' => 2])['ok'] === true);
    $api->answers = $known;
    $e = $call('POST', '', ['reglages' => $e['reglages'], 'images' => ['ruby' => null]]); $check('a picture taken away', $e['images']['ruby'] === null && !is_file("$store/3/ruby.jpg"));

    $flags = ['invoices'=>true, 'confirmations'=>true] + PDE_DISABLED;
    $body = ['reglages'=>$e['reglages'], 'enabled'=>$flags, 'footerShop'=>3, 'personne'=>['nom'=>'Confidentiel']];
    $api->footerCalls = [];
    $check('stale tab cannot write another shop', !$call('POST', '', ['footerShop'=>4] + $body)['ok'] && http_response_code() === 409 && !$api->footerCalls);
    $check('all switches required together', !$call('POST', '', ['enabled'=>['offers'=>true]] + $body)['ok'] && !$api->footerCalls);
    $check('reject non-boolean', !$call('POST', '', ['enabled'=>['offers'=>1] + $flags] + $body)['ok'] && !$api->footerCalls);
    $check('save independent switches', $call('POST', '', $body)['enabled'] === $flags);
    $check('no employee signature in shared settings', !str_contains(file_get_contents("$store/api-3.json"), 'Confidentiel'));
    $check('settings roundtrip', $call('GET')['enabled'] === $flags);
    $check('old editor leaves API switches unchanged', $call('POST', '', ['reglages'=>$e['reglages']])['enabled'] === $flags);
    $api->footerError = 403;
    $check('no fallback on denied access', !$call('GET')['ok'] && http_response_code() === 403 && !pdeForMail(3, 'fr'));
    $api->footerError = 0;
    $api->imageError = 503;
    $api->footerCalls = [];
    $check('failed upload leaves switches alone', !$call('POST', '', ['images'=>['logo'=>$jpeg], 'enabled'=>PDE_DISABLED] + $body)['ok']
        && http_response_code() === 503 && array_column($api->footerCalls, 0) === ['GET','PUT'] && $call('GET')['enabled'] === $flags);
    $api->imageError = 0;
    $api->failSettingsWrite = true;
    $api->footerCalls = [];
    $partial = $call('POST', '', ['images'=>['ruby'=>$jpeg], 'enabled'=>PDE_DISABLED] + $body);
    $check('uncertain save after upload is reported and never retried', !$partial['ok'] && http_response_code() === 503
        && array_column($api->footerCalls, 0) === ['GET','PUT','PUT'] && str_contains($partial['error'], 'images'));
    $api->failSettingsWrite = false;
    $check('reload after partial write returns real slot and unchanged switches', $call('GET')['images']['ruby']['propre'] && $call('GET')['enabled'] === $flags);
    $api->imageError = 503;
    $f = pdeForMail(3, 'fr');
    $check('image outage keeps text, no dangling CID', str_contains($f['texte'], 'La galette') && !str_contains($f['html'], 'cid:pied-ruby'));
    $api->imageError = 0;
    unlink("$store/api-3-ruby");
    unlink("$store/api-3.json");
    file_put_contents("$store/3/settings.json", json_encode(['reglages'=>$body['reglages'], 'personnes'=>['57'=>['nom'=>'Julie']]]));
    file_put_contents("$store/3/ruby.jpg", base64_decode(explode(',', $jpeg)[1]));
    $legacy = $call('GET');
    $check('legacy settings and image are read without writes', $legacy['migration'] && !$legacy['enregistre'] && $legacy['images']['ruby']['propre'] && !is_file("$store/api-3-ruby"));
    $check('legacy image transferred on first save', $call('POST', '', $body)['ok'] && is_file("$store/api-3-ruby"));
    $check('remote delete never resurrects legacy image', !$call('POST', '', ['images'=>['ruby'=>null]] + $body)['images']['ruby'] && !$call('GET')['images']['ruby']);
    $check('image request rejects wrong shop', !$call('GET','/image',[],['footerShop'=>'5','quoi'=>'logo'])['ok'] && http_response_code() === 409);
    $check('image slot allowlist', !$call('GET','/image',[],['quoi'=>'../logo'])['ok'] && http_response_code() === 404);

    // A previous tab cannot reset switches, replace an image or erase a newer signature.
    $stale = $call('GET');
    $call('POST', '', ['revision'=>$stale['revision'], 'enabled'=>PDE_DISABLED] + $body);
    $api->footerCalls = [];
    $conflict = $call('POST', '', ['revision'=>$stale['revision'], 'images'=>['logo'=>$jpeg]] + $body);
    $check('stale tab stopped before writes', !$conflict['ok'] && http_response_code() === 409
        && array_column($api->footerCalls, 0) === ['GET'] && $call('GET')['enabled'] === PDE_DISABLED);
    $call('POST', '', ['reglages'=>$body['reglages']]);
    $check('missing person field leaves the private signature intact', $call('GET')['personne']['nom'] === 'Confidentiel');
    $beforeImage = $call('POST', '', ['images'=>['ruby'=>$jpeg]] + $body);
    file_put_contents("$store/api-3-ruby", 'changed', FILE_APPEND);
    $check('external replacement with same type and dimensions blocks stale deletion',
        !$call('POST', '', ['revision'=>$beforeImage['revision'], 'images'=>['ruby'=>null]] + $body)['ok']
        && http_response_code() === 409 && is_file("$store/api-3-ruby"));
    $lock = fopen("$store/3/.save.lock", 'c');
    flock($lock, LOCK_EX);
    $api->footerCalls = [];
    $check('another writer is busy', !$call('POST', '', $body)['ok'] && http_response_code() === 409 && !$api->footerCalls);
    fclose($lock);

    // Reproduce a deletion during first sync followed by a lost settings response.
    unlink("$store/api-3.json");
    file_put_contents("$store/3/settings.json", json_encode(['reglages'=>$body['reglages'], 'personnes'=>['57'=>['nom'=>'Julie']]]));
    $api->failSettingsWrite = true;
    $check('incomplete first save', !$call('POST', '', ['images'=>['ruby'=>null]] + $body)['ok']);
    $api->failSettingsWrite = false;
    $check('legacy image stays removed before retry', !$call('GET')['images']['ruby'] && !str_contains(pdeForMail(3, 'fr')['html'], 'cid:pied-ruby'));
    $check('retry cannot upload deleted legacy photo', $call('POST', '', $body)['ok'] && !is_file("$store/api-3-ruby"));
    $config = json_decode(file_get_contents("$store/api-3.json"), true);
    $config['reglages']['boite'] = false;
    file_put_contents("$store/api-3.json", json_encode($config));
    $check('latest shared switch read', !pdeInMailbox(3));
    $api->footerError = 503;
    $check('outage does not re-enable the last observed disabled mailbox', !pdeInMailbox(3));
    $api->footerError = 0;
    $send(['pied'=>'fr']);
    $check('stale composer cannot attach a disabled footer', !str_contains($sent, 'pied-logo@'));
    $send(['pied'=>'fr', 'essai'=>true, 'a'=>'ville@example.be']);
    $check('self-test can preview disabled footer', str_contains($sent, 'pied-logo@'));

    foreach ([
        ['boite'=>'false'], ['champs'=>['logo'=>'off']], ['promos'=>['ruby'=>['du'=>'2026-02-31']]],
        ['liens'=>['avis'=>['url'=>'https://example.org/' . str_repeat('a', 381)]]],
    ] as $invalid) {
        $api->footerCalls = [];
        $check('invalid inputs stopped before image writes', !$call('POST', '', ['reglages'=>$invalid, 'images'=>['logo'=>$jpeg]])['ok']
            && http_response_code() === 422 && !$api->footerCalls);
    }

    exec('PANEL_WEB_UID=' . getmyuid() . ' bash -s -- ' . escapeshellarg($store) . ' < ' . escapeshellarg($root . '/scripts/photo-folder.sh') . ' 2>&1', $said, $code);
    $check('the deployment makes the folder', $code === 0 && is_dir("$store/storage/email-footers") && is_dir("$store/storage/competitor-photos"), $said);
} finally { exec('rm -rf ' . escapeshellarg($store)); putenv('PANEL_FOOTER_FOLDER'); }
echo "EmailFooterTest: OK ($checks checks)\n";
}
