<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;
use DateTimeZone;

/*
 * The footer of the shop's e-mails (Réglages › Pied des e-mails): who writes, the promotions of the moment, the shop, its links.
 * TF Buddy has no field for it: the settings and the pictures stay on this server, in a private folder made by
 * scripts/photo-folder.sh at the deployment, outside public/. Until a shop has saved its footer, its e-mails do not change.
 * A text left empty follows its source (the record of the shop, the profile of the signed-in person).
 *
 *   GET  /dashboard/reglages/pied             the settings, their sources and the pictures that are there
 *   GET  /dashboard/reglages/pied/produits    the products of the webshop, in both languages, with their photo
 *   GET  /dashboard/reglages/pied/image       one picture (?quoi=logo|ruby|apricot)
 *   POST /dashboard/reglages/pied             {reglages, personne, images: {logo, ruby, apricot}}
 *   POST /dashboard/reglages/pied/apercu      the footer as it would leave, for the page; nothing is read nor kept
 */

const PDE_IMAGES = ['logo', 'ruby', 'apricot'];
const PDE_IMAGE_MAX = 800 * 1024;
const PDE_TEXTES = ['nom', 'adresse', 'telephone', 'email', 'heures', 'societe'];
const PDE_RESEAUX = ['facebook', 'instagram', 'avis'];
/** Ruby is the webshop collected at the shop, Apricot the delivery to offices: the colours of the two buttons. */
const PDE_PROMOS = ['ruby' => ['nom' => 'Ruby', 'fond' => '#8D1D2C', 'encre' => '#ffffff'], 'apricot' => ['nom' => 'Apricot', 'fond' => '#F2C9A0', 'encre' => '#232220']];
const PDE_MOTS = [
    'fr' => ['equipe' => 'L’équipe ', 'ouvert' => 'Ouvert de %s à %s', 'webshop' => 'Commander en ligne', 'itineraire' => 'Nous trouver', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'avis' => 'Donner votre avis', 'tva' => 'TVA',
        'ruby' => 'Je commande', 'apricot' => 'Je commande au bureau'],
    'nl' => ['equipe' => 'Het team van ', 'ouvert' => 'Open van %s tot %s', 'webshop' => 'Online bestellen', 'itineraire' => 'Route', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'avis' => 'Geef uw mening', 'tva' => 'Btw',
        'ruby' => 'Ik bestel', 'apricot' => 'Ik bestel op kantoor'],
];
/** On a phone the two promotions stand one under the other, the photo on the left; without this, they stay side by side. */
const PDE_STYLE = '@media (max-width:480px){.pied-c,.pied-c table,.pied-c tbody,.pied-c tr,.pied-c td{display:block!important;width:auto!important;height:auto!important}'
    . '.pied-e{display:block!important;width:auto!important;height:12px!important}.pied-c .pied-ph{float:left!important;width:112px!important}'
    . '.pied-c .pied-ph img{width:112px!important;height:112px!important;object-fit:cover!important;border-radius:9px 0 0 0!important}.pied-c .pied-tx{margin-left:112px!important}.pied-c .pied-bt{clear:both!important}}';

/* What is kept */

/** The folder of all the shops; PANEL_FOOTER_FOLDER names another one (tests, a server set up otherwise). */
function pdeFolder(): string { return rtrim((string) (getenv('PANEL_FOOTER_FOLDER') ?: dirname(__DIR__, 2) . '/storage/email-footers'), '/'); }

/** What the shop saved, or null. */
function pdeKept(int $shop): ?array
{
    $d = json_decode((string) @file_get_contents(pdeFolder() . '/' . $shop . '/settings.json'), true);
    return is_array($d) && is_array($d['reglages'] ?? null) ? $d : null;
}

/** Do the e-mails written in the mailbox carry the footer? */
function pdeInMailbox(int $shop): bool { return (bool) (pdeKept($shop)['reglages']['boite'] ?? false); }

/** Writes one file whole, or not at all. */
function pdeWrite(int $shop, string $name, string $bytes): bool
{
    $folder = pdeFolder() . '/' . $shop;
    // The folder of all the shops is made by the deployment, never here: without it, nothing is kept and it is said.
    if (!is_dir($folder) && is_dir(pdeFolder())) { @mkdir($folder, 0700); }
    $temporary = is_dir($folder) && is_writable($folder) ? @tempnam($folder, 'new') : false;
    if ($temporary === false) { return false; }
    if (@file_put_contents($temporary, $bytes) === strlen($bytes) && @rename($temporary, $folder . '/' . $name)) { return true; }
    @unlink($temporary);
    return false;
}

/** The path of a picture the shop put there, or null. */
function pdeOwnImage(int $shop, string $what): ?string
{
    foreach (['jpg', 'png'] as $ext) { if (is_file($p = pdeFolder() . '/' . $shop . '/' . $what . '.' . $ext)) { return $p; } }
    return null;
}

/** The picture used: that of the shop; for the logo, that of its folder of logos, then that of the network. */
function pdeImage(int $shop, string $what): ?string
{
    if (!in_array($what, PDE_IMAGES, true)) { return null; }
    if (($own = pdeOwnImage($shop, $what)) !== null || $what !== 'logo') { return $own; }
    $images = dirname(__DIR__, 2) . '/public/assets/images/';
    foreach ([$images . 'shop-logos/' . $shop . '-print.jpg', $images . 'document-logo.png'] as $p) { if (is_file($p)) { return $p; } }
    return null;
}

/** The bytes and the extension of a picture made by the page, or null: a small JPEG or PNG, the only two that every mail program shows. */
function pdePicture(mixed $data): ?array
{
    if (!is_string($data) || strlen($data) > PDE_IMAGE_MAX * 4 / 3 + 100 || !preg_match('#^data:image/(?:jpeg|png);base64,#', $data, $m)) { return null; }
    $bytes = base64_decode(substr($data, strlen($m[0])), true);
    $size = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][$size[2] ?? 0] ?? null;
    return $ext === null || max($size[0], $size[1]) > 1400 ? null : [$bytes, $ext];
}

/* Where the texts come from */

/** The shop, from its record in TF Buddy; null when it is not read. */
function pdeShop(int $shop): ?array
{
    [$d] = achLire('/shops/' . $shop, 15);
    $s = is_array($d) ? (achObjet($d) ?? []) : [];
    $p = printedShop($shop, $s);
    if ($p === null) { return null; }
    $f = dmMagasinDe($s);
    $address = trim((string) preg_replace('/\s+/u', ' ', $p['address']));
    return ['nom' => (string) ($f['nom'] ?? ''), 'adresse' => mb_strtoupper(mb_substr($address, 0, 1)) . mb_substr($address, 1),
        'telephone' => trim((string) preg_replace('/[\s.]+/', ' ', $p['phone'])), 'email' => $p['email'], 'heures' => $p['hours'],
        'societe' => implode(' · ', array_filter([$f['raison'] ?? '', $f['tva'] ?? ''])), 'webshop' => $p['qrUrl'], 'itineraire' => $p['mapsUrl']];
}

/** The signed-in person: name and function; empty when the profile is not read, which stops nothing. */
function pdePerson(int $shop): array
{
    $code = http_response_code();
    [$e] = rglMoi($shop);
    if ($e === null) { http_response_code(is_int($code) ? $code : 200); return ['nom' => '', 'fonction' => '']; }
    $p = rglProfilDe($e);
    return ['nom' => $p['nom'] === '—' ? '' : $p['nom'], 'fonction' => $p['postes'][0]['nom'] ?? ''];
}

/* The settings */

function pdeLine(mixed $v, int $max): string { return is_scalar($v) ? mb_substr(trim((string) preg_replace('/[\s\x00-\x1F\x7F]+/u', ' ', mb_scrub((string) $v, 'UTF-8'))), 0, $max) : ''; }
function pdeBoth(mixed $v, int $max): array { return ['fr' => pdeLine($v['fr'] ?? '', $max), 'nl' => pdeLine($v['nl'] ?? '', $max)]; }

/** The settings as they are kept, whatever was sent; what is missing takes the value of a new footer. [settings, what is wrong or null] */
function pdeClean(mixed $sent): array
{
    $b = is_array($sent) ? $sent : []; $wrong = null;
    $on = static fn (mixed $from, string $k, bool $default = true): bool => is_array($from) && array_key_exists($k, $from) ? (bool) $from[$k] : $default;
    $r = ['signe' => [], 'equipe' => pdeBoth($b['equipe'] ?? null, 120), 'champs' => [], 'textes' => [], 'promos' => [], 'liens' => [], 'boite' => $on($b, 'boite')];
    foreach (['nom', 'fonction', 'equipe'] as $k) { $r['signe'][$k] = $on($b['signe'] ?? null, $k); }
    foreach (['logo', ...PDE_TEXTES] as $k) { $r['champs'][$k] = $on($b['champs'] ?? null, $k); }
    foreach (PDE_TEXTES as $k) { $r['textes'][$k] = pdeLine($b['textes'][$k] ?? '', 160); }
    if ($r['textes']['email'] !== '' && !filter_var($r['textes']['email'], FILTER_VALIDATE_EMAIL)) { $wrong ??= 'L’e-mail du magasin n’est pas valide.'; $r['textes']['email'] = ''; }
    foreach (['webshop', 'itineraire'] as $k) { $r['liens'][$k] = $on($b['liens'] ?? null, $k); }
    foreach (PDE_RESEAUX as $k) {
        $url = pdeLine($b['liens'][$k]['url'] ?? '', 400);
        if ($url !== '' && !preg_match('#^https?://#i', $url)) { $url = 'https://' . $url; }
        if ($url !== '' && (!preg_match('#^https?://[^\s"<>]+\.[^\s"<>]+$#iD', $url) || !filter_var($url, FILTER_VALIDATE_URL))) { $wrong ??= 'Le lien ' . ($k === 'avis' ? 'des avis Google' : ucfirst($k)) . ' n’est pas valide.'; $url = ''; }
        $r['liens'][$k] = ['on' => $url !== '' && $on($b['liens'][$k] ?? null, 'on', false), 'url' => $url];
    }
    foreach (PDE_PROMOS as $k => $about) {
        $p = is_array($b['promos'][$k] ?? null) ? $b['promos'][$k] : [];
        $id = filter_var($p['produit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $x = ['on' => $on($p, 'on', false), 'produit' => $id ?: null, 'produitNom' => $id ? pdeLine($p['produitNom'] ?? '', 160) : '', 'titre' => pdeBoth($p['titre'] ?? null, 70), 'texte' => pdeBoth($p['texte'] ?? null, 200),
            'bouton' => pdeBoth($p['bouton'] ?? null, 40), 'lien' => in_array($p['lien'] ?? null, ['site', 'office'], true) ? $p['lien'] : ($k === 'ruby' ? 'site' : 'office'), 'du' => achDate($p['du'] ?? ''), 'au' => achDate($p['au'] ?? '')];
        if ($x['on']) {
            foreach (['fr' => 'français', 'nl' => 'néerlandais'] as $l => $name) { if ($x['titre'][$l] === '') { $wrong ??= $about['nom'] . ' : il manque le titre en ' . $name . '.'; } }
            if ($x['du'] !== null && $x['au'] !== null && $x['au'] < $x['du']) { $wrong ??= $about['nom'] . ' : la date de fin vient avant celle du début.'; }
        }
        $r['promos'][$k] = $x;
    }
    return [$r, $wrong];
}

/** Where the button of a promotion leads. The page of the offices asks for the delivery area first. */
function pdePromoLink(array $p, string $webshop, string $lang): string
{
    if (!preg_match('#^(https?://[^/?]+)/?\?shop=(\d+)$#D', $webshop, $m)) { return $webshop; }
    if ($p['lien'] === 'office') { return $m[1] . '/landing/livraison-bureau.html?shop=' . $m[2] . '&lang=' . $lang; }
    return $webshop . ($p['produit'] ? '&open=product&product=' . $p['produit'] : '');
}

/* The footer itself */

/**
 * The footer, ready to leave: ['html', 'texte', 'style', 'images' => the pictures it shows, 'signe' => does a name close it?]. $r from pdeClean(), $s from pdeShop(),
 * $who: {nom, fonction}; $photos: which promotions have a photo; $logo: [width, height] of the logo, null without one.
 * $day: the day of sending; null in the page and the test, where a promotion that has not started is shown too.
 */
function pdeFooter(array $r, array $s, array $who, string $lang, array $photos, ?array $logo, ?string $day): array
{
    $T = PDE_MOTS[$lang]; $h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    $today = $day ?? (new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels')))->format('Y-m-d');
    $t = []; foreach (PDE_TEXTES as $k) { $t[$k] = $r['champs'][$k] ? ($r['textes'][$k] ?: (string) ($s[$k] ?? '')) : ''; }
    $shopName = $r['textes']['nom'] ?: (string) ($s['nom'] ?? '');
    $rows = []; $text = []; $images = [];
    $font = "font-family:'Gotham',-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";

    // Who writes; without a person, the team.
    $name = $r['signe']['nom'] ? $who['nom'] : ''; $function = $name !== '' && $r['signe']['fonction'] ? $who['fonction'] : '';
    if ($name === '' && $r['signe']['equipe']) { $name = $r['equipe'][$lang] ?: ($shopName === '' ? '' : $T['equipe'] . $shopName); }
    if ($name !== '') {
        $rows[] = '<tr><td style="padding:8px 0 20px;' . $font . ';font-size:15px;line-height:1.5;color:#232220"><b>' . $h($name) . '</b>' . ($function !== '' ? '<br><span style="font-size:13px;color:#5c564f">' . $h($function) . '</span>' : '') . '</td></tr>';
        $text[] = $name . ($function !== '' ? "\n" . $function : '');
    }

    // The shop and its links.
    $link = static fn (string $url, string $label): string => '<a href="' . $h($url) . '" style="color:#8D1D2C;text-decoration:none;white-space:nowrap">' . $h($label) . '</a>';
    $dot = ' &nbsp;·&nbsp; '; $lines = []; $plain = [];
    if ($t['nom'] !== '') { $lines[] = '<b style="font-size:14px;color:#232220">' . $h($t['nom']) . '</b>'; $plain[] = $t['nom']; }
    if ($t['adresse'] !== '') { $lines[] = $h($t['adresse']); $plain[] = $t['adresse']; }
    $reach = array_filter([$t['telephone'] === '' ? '' : $link('tel:' . preg_replace('/[^\d+]/', '', $t['telephone']), $t['telephone']), $t['email'] === '' ? '' : $link('mailto:' . $t['email'], $t['email'])]);
    if ($reach) { $lines[] = implode($dot, $reach); $plain[] = implode(' · ', array_filter([$t['telephone'], $t['email']])); }
    if ($t['heures'] !== '') {
        $hours = preg_match('/^(\d{1,2}[:.hu]\d{0,2})\s*[–—-]\s*(\d{1,2}[:.hu]\d{0,2})$/uD', $t['heures'], $m) ? sprintf($T['ouvert'], $m[1], $m[2]) : $t['heures'];
        $lines[] = $h($hours); $plain[] = $hours;
    }
    $links = [];
    foreach (['webshop', 'itineraire'] as $k) { if ($r['liens'][$k] && ($s[$k] ?? '') !== '') { $links[$T[$k]] = (string) $s[$k]; } }
    foreach (PDE_RESEAUX as $k) { if ($r['liens'][$k]['on']) { $links[$T[$k]] = $r['liens'][$k]['url']; } }
    $company = (string) preg_replace('/(?<!TVA |BTW |Btw )\b(BE[\s.]?[\d.\s]{9,13})/u', $T['tva'] . ' $1', $t['societe']);
    $image = '';
    if ($r['champs']['logo'] && $logo !== null) {
        $scale = min(150 / max(1, $logo[0]), 70 / max(1, $logo[1])); $w = max(1, (int) round($logo[0] * $scale)); $images[] = 'logo';
        $image = '<img src="cid:' . pdeCid('logo') . '" width="' . $w . '" height="' . max(1, (int) round($logo[1] * $scale)) . '" alt="' . $h($shopName) . '" style="display:block;border:0;margin:0 0 12px">';
    }
    $block = $image . implode('<br>', $lines)
        . ($links ? '<div style="padding-top:12px">' . implode($dot, array_map($link, array_values($links), array_keys($links))) . '</div>' : '')
        . ($company !== '' ? '<div style="padding-top:14px;font-size:11px;color:#8A847C">' . $h($company) . '</div>' : '');
    if ($block !== '') { $rows[] = '<tr><td style="padding:20px 0 24px;border-top:1px solid #ececec;' . $font . ';font-size:13px;line-height:1.65;color:#5c564f">' . $block . '</td></tr>'; }
    foreach ($links as $label => $url) { $plain[] = $label . ' : ' . $url; }
    if ($company !== '') { $plain[] = $company; }
    if ($plain) { $text[] = implode("\n", $plain); }

    // The promotions of the moment, under the shop.
    $cards = [];
    foreach (PDE_PROMOS as $k => $look) {
        $p = $r['promos'][$k];
        $words = (string) preg_replace(['/(\d) €/u', '/€ (\d)/u'], ["$1\u{00A0}€", "€\u{00A0}$1"], $p['texte'][$lang]);   // a price stays on one line
        if (!$p['on'] || $p['titre'][$lang] === '' || ($day !== null && $p['du'] !== null && $day < $p['du']) || ($p['au'] !== null && $today > $p['au'])) { continue; }
        $url = pdePromoLink($p, (string) ($s['webshop'] ?? ''), $lang); $button = $p['bouton'][$lang] ?: $T[$k];
        $photo = in_array($k, $photos, true);
        if ($photo) { $images[] = $k; }
        $cards[] = '<td class="pied-c" width="48%" valign="top" style="width:48.5%;height:1px;border:1px solid #E8E2D8;border-radius:10px;background:#ffffff"><table role="presentation" width="100%" height="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;height:100%">'
            . ($photo ? '<tr><td class="pied-ph" style="padding:0;font-size:0;line-height:0"><a href="' . $h($url) . '"><img src="cid:' . pdeCid($k) . '" width="290" alt="' . $h($p['titre'][$lang]) . '" style="display:block;width:100%;height:auto;border:0;border-radius:9px 9px 0 0"></a></td></tr>' : '')
            . '<tr><td class="pied-tx" valign="top" style="height:100%;' . $font . '"><div style="padding:14px 16px 0;font-size:16px;font-weight:700;line-height:1.3;color:#232220">' . $h($p['titre'][$lang]) . '</div>'
            . ($words !== '' ? '<div style="padding:4px 16px 0;font-size:13px;line-height:1.5;color:#5c564f">' . $h($words) . '</div>' : '') . '</td></tr>'
            . '<tr><td class="pied-bt" style="padding:12px 16px 16px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%"><tr><td align="center" bgcolor="' . $look['fond'] . '" style="border-radius:8px;background:' . $look['fond'] . '"><a href="' . $h($url) . '" style="display:block;padding:10px 12px;' . $font . ';font-size:14px;font-weight:600;line-height:1.4;text-decoration:none;color:' . $look['encre'] . '">' . $h($button) . '</a></td></tr></table></td></tr></table></td>';
        $text[] = $p['titre'][$lang] . ($p['texte'][$lang] !== '' ? "\n" . $p['texte'][$lang] : '') . "\n" . $button . ' : ' . $url;
    }
    if ($cards) {
        if (count($cards) === 1) { $cards[] = '<td class="pied-e" width="48%" style="width:48.5%"></td>'; }
        $rows[] = '<tr><td style="padding:0 0 22px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:separate"><tr>' . implode('<td class="pied-e" width="4%" style="width:3%;font-size:0;line-height:0">&nbsp;</td>', $cards) . '</tr></table></td></tr>';
    }

    return ['html' => $rows ? '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#ffffff">' . implode('', $rows) . '</table>' : '',
        'texte' => implode("\n\n", $text), 'style' => $cards ? PDE_STYLE : '', 'images' => $images, 'signe' => $name !== ''];
}

/** The name of a picture inside the e-mail. */
function pdeCid(string $what): string { return 'pied-' . $what . '@atelierby.be'; }

/**
 * The footer of one e-mail of the mailbox, its pictures included ([{cid, type, contenu}]); null for a shop that saved none.
 * $test: the e-mail the shop sends to itself, which also shows the promotions still to come.
 */
function pdeForMail(int $shop, string $lang, bool $test = false): ?array
{
    $kept = pdeKept($shop);
    if ($kept === null) { return null; }
    [$r] = pdeClean($kept['reglages']);
    $own = $kept['personnes'][(string) (ShopDashboard::employee() ?? 0)] ?? [];
    $who = ['nom' => pdeLine($own['nom'] ?? '', 120), 'fonction' => pdeBoth($own['fonction'] ?? null, 120)[$lang]];
    if ($r['signe']['nom'] && ($who['nom'] === '' || ($who['fonction'] === '' && $r['signe']['fonction']))) {
        $read = pdePerson($shop);
        $who = ['nom' => $who['nom'] ?: $read['nom'], 'fonction' => $who['fonction'] ?: $read['fonction']];
    }
    // When TF Buddy does not answer, the shop as it was when the footer was saved.
    $s = pdeShop($shop) ?? (is_array($kept['magasin'] ?? null) ? $kept['magasin'] : []);
    $paths = array_filter(array_combine(PDE_IMAGES, array_map(static fn (string $k): ?string => pdeImage($shop, $k), PDE_IMAGES)));
    $size = isset($paths['logo']) ? @getimagesize($paths['logo']) : false;
    $f = pdeFooter($r, $s, $who, $lang, array_keys($paths), $size ? [$size[0], $size[1]] : null, $test ? null : (new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels')))->format('Y-m-d'));
    $f['magasin'] = array_values(array_filter([$r['textes']['nom'], $s['nom'] ?? '']));
    $f['images'] = array_map(static fn (string $k): array => ['cid' => pdeCid($k),
        'type' => str_ends_with($paths[$k], '.png') ? 'image/png' : 'image/jpeg', 'contenu' => (string) @file_get_contents($paths[$k])], $f['images']);
    return $f['html'] === '' ? null : $f;
}

/** A typed text and its footer: the closing name of the shop gives way to the signature, and the quotation stays under it. [text above, quotation] */
function pdeSplit(string $text, string $quotation, array $names, bool $signed): array
{
    $quotation = rtrim($quotation);
    $above = $quotation !== '' && str_ends_with($text, $quotation) ? substr($text, 0, -strlen($quotation)) : $text;
    $quoted = $above === $text ? '' : ltrim($quotation, "\r\n");
    $above = rtrim($above);
    if ($signed) {
        $i = strrpos($above, "\n"); $last = trim(substr($above, $i === false ? 0 : $i + 1));
        foreach ($names as $n) { if ($i !== false && $n !== '' && mb_strtolower($last) === mb_strtolower($n)) { $above = rtrim(substr($above, 0, $i)); break; } }
    }
    return [$above, $quoted];
}

/* The addresses */

function pdeState(int $shop, ?array $s, array $person): array
{
    clearstatcache();
    $kept = pdeKept($shop); $own = $kept['personnes'][(string) (ShopDashboard::employee() ?? 0)] ?? [];
    $images = [];
    foreach (PDE_IMAGES as $k) {
        $p = pdeImage($shop, $k); $size = $p === null ? false : @getimagesize($p);
        // The browser keeps a picture; a new one has another address.
        $images[$k] = $size ? ['v' => (int) @filemtime($p) . '-' . (int) @filesize($p), 'taille' => [$size[0], $size[1]], 'propre' => pdeOwnImage($shop, $k) !== null, 'reseau' => basename((string) $p) === 'document-logo.png'] : null;
    }
    return ['ok' => true, 'enregistre' => $kept !== null, 'reglages' => pdeClean($kept['reglages'] ?? null)[0], 'magasin' => $s ?? ($kept['magasin'] ?? []), 'moi' => $person,
        'personne' => ['nom' => pdeLine($own['nom'] ?? '', 120), 'fonction' => pdeBoth($own['fonction'] ?? null, 120)], 'images' => $images,
        'equipe' => array_map(static fn (array $t): string => $t['equipe'], PDE_MOTS), 'boutons' => array_map(static fn (array $t): array => ['ruby' => $t['ruby'], 'apricot' => $t['apricot']], PDE_MOTS)];
}

function ep_reglages_pied(int $shop): array
{
    if (($x = btqBonMagasin($shop, 'le pied des e-mails')) !== null) { return $x; }
    $s = pdeShop($shop);
    if ($s === null && pdeKept($shop) === null) { return notRead('la fiche du magasin'); }
    return pdeState($shop, $s, pdePerson($shop));
}

function wr_reglages_pied(array $b, int $shop): array
{
    if (($x = btqBonMagasin($shop, 'le pied des e-mails')) !== null) { return $x; }
    [$r, $wrong] = pdeClean($b['reglages'] ?? null);
    if ($wrong !== null) { return tfaErreur(422, $wrong); }
    $new = [];
    foreach (is_array($b['images'] ?? null) ? $b['images'] : [] as $k => $data) {
        if (!in_array($k, PDE_IMAGES, true)) { continue; }
        $new[$k] = $data === null ? null : pdePicture($data);
        if ($data !== null && $new[$k] === null) { return tfaErreur(422, 'L’image ne se lit pas (JPEG ou PNG).'); }
    }
    $kept = pdeKept($shop) ?? [];
    $s = pdeShop($shop); $source = $s ?? ($kept['magasin'] ?? []); $me = pdePerson($shop);
    // A text that says the same as its source follows it: when the shop moves, so does its footer.
    foreach (PDE_TEXTES as $k) { if ($r['textes'][$k] === (string) ($source[$k] ?? '')) { $r['textes'][$k] = ''; } }
    $name = $r['textes']['nom'] ?: (string) ($source['nom'] ?? '');
    foreach (PDE_MOTS as $l => $T) { if ($r['equipe'][$l] === $T['equipe'] . $name) { $r['equipe'][$l] = ''; } }
    $who = ['nom' => pdeLine($b['personne']['nom'] ?? '', 120), 'fonction' => pdeBoth($b['personne']['fonction'] ?? null, 120)];
    if ($who['nom'] === $me['nom']) { $who['nom'] = ''; }
    foreach ($who['fonction'] as $l => $v) { if ($v === $me['fonction']) { $who['fonction'][$l] = ''; } }
    $people = is_array($kept['personnes'] ?? null) ? $kept['personnes'] : []; $id = (string) (ShopDashboard::employee() ?? 0);
    unset($people[$id]);
    if ($id !== '0' && ($who['nom'] !== '' || array_filter($who['fonction']))) { $people[$id] = $who; }

    $failed = static fn (): array => tfaErreur(503, 'Le pied des e-mails n’a pas pu être gardé sur le serveur.');
    foreach ($new as $k => $picture) {
        if ($picture !== null && !pdeWrite($shop, $k . '.' . $picture[1], $picture[0])) { return $failed(); }
        foreach (['jpg', 'png'] as $ext) { if ($picture === null || $ext !== $picture[1]) { @unlink(pdeFolder() . '/' . $shop . '/' . $k . '.' . $ext); } }
    }
    $json = json_encode(['reglages' => $r, 'personnes' => (object) $people, 'magasin' => $source], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false || !pdeWrite($shop, 'settings.json', $json)) { return $failed(); }
    return pdeState($shop, $s, $me) + ['texte' => 'Pied des e-mails enregistré.'];
}

/** The page sends back what it was given: the sources are shown to the person who sent them, and never kept. */
function pdePreview(array $b): array
{
    [$r] = pdeClean($b['reglages'] ?? null);
    $lang = ($b['langue'] ?? '') === 'nl' ? 'nl' : 'fr';
    $s = []; foreach ([...PDE_TEXTES, 'webshop', 'itineraire'] as $k) { $s[$k] = pdeLine($b['magasin'][$k] ?? '', 400); }
    foreach (['webshop', 'itineraire'] as $k) { if (!str_starts_with($s[$k], 'https://')) { $s[$k] = ''; } }
    $size = array_map(static fn (mixed $v): int => is_numeric($v) ? min(4000, max(1, (int) $v)) : 1, array_values(array_slice(is_array($b['logo'] ?? null) ? $b['logo'] : [], 0, 2)));
    $f = pdeFooter($r, $s, ['nom' => pdeLine($b['qui']['nom'] ?? '', 120), 'fonction' => pdeLine($b['qui']['fonction'] ?? '', 120)], $lang,
        array_values(array_filter(is_array($b['photos'] ?? null) ? $b['photos'] : [], 'is_string')), count($size) === 2 ? $size : null, null);
    return ['ok' => true, 'html' => $f['html'], 'style' => $f['style'], 'images' => array_combine($f['images'], array_map(pdeCid(...), $f['images'])) ?: (object) []];
}

/** The products of the webshop, for the promotions. */
function pdeProducts(int $shop): array
{
    $path = static fn (string $lang): string => '/shops/' . $shop . '/products/available?webshop_active=1&alias_type=webshop&include=webshop,portions&lang_code=' . $lang;
    $read = tfaParallele(['fr' => $path('fr'), 'nl' => $path('nl')], 60);
    if ($read['fr'] === null) { return notRead('les produits du webshop'); }
    $dutch = array_column(achListe($read['nl']), null, 'id'); $out = [];
    foreach (achListe($read['fr']) as $p) {
        $id = (int) ($p['id'] ?? 0); $name = plainName($p['name'] ?? ''); $cat = plainName($p['category']['name'] ?? $p['category_name'] ?? '');
        if ($id <= 0 || $name === '' || (isset($p['is_active']) && !(int) $p['is_active']) || (isset($p['webshop_active']) && !(int) $p['webshop_active']) || preg_match('/^b\.?\s?2\.?\s?b\b/i', $cat) === 1) { continue; }
        $url = $p['webshop']['webshop_image']['url'] ?? null;
        $out[] = ['id' => $id, 'nom' => $name, 'nomNl' => plainName($dutch[$id]['name'] ?? '') ?: $name, 'categorie' => $cat ?: 'Autres produits',
            'prix' => pdtNb($p['webshop']['price_gross'] ?? null) ?: pdtNb($p['portion_price_gross'] ?? $p['portion_price'] ?? null), 'photo' => is_string($url) ? $url : null, 'bureau' => (bool) (int) ($p['office_delivery'] ?? 1)];
    }
    usort($out, static fn (array $a, array $b): int => strcoll(mb_strtolower($a['categorie'] . "\0" . $a['nom']), mb_strtolower($b['categorie'] . "\0" . $b['nom'])));
    return ['ok' => true, 'produits' => $out];
}

/** Sends one picture and ends the request, or answers 404. */
function pdeSend(int $shop): array
{
    $path = pdeImage($shop, is_string($_GET['quoi'] ?? null) ? $_GET['quoi'] : '');
    $bytes = $path === null ? false : @file_get_contents($path);
    if ($bytes === false) { return tfaErreur(404, 'Cette image n’est plus là.'); }
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: ' . (str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg'));
    header('Content-Length: ' . strlen($bytes));
    header('Cache-Control: private, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    echo $bytes;
    exit;
}
