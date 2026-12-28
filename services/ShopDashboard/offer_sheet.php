<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use RuntimeException;
use Throwable;

/*
 * The PDF of an offer, written by the Panel: the page shown beside it on the screen (offers.js, apercu), in the language asked.
 * TF Buddy's own PDF stays the way out when this one cannot be written.
 */

const OFFER_LANGUAGES = ['fr', 'nl', 'en', 'it', 'pl'];

/** The words of the page, from the language files of the Panel. */
function offerTexts(string $lang): array
{
    static $read = [];
    return $read[$lang] ??= json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/public/resources/lang/page/' . $lang . '/offer-sheet.json'), true, 4, JSON_THROW_ON_ERROR);
}

/** Who makes the offer, as the page writes it: the name of the shop, the lines under it, and the foot of the page. */
function offerSeller(array $shop, string $lang): array
{
    $T = offerTexts($lang); $name = $shop['nom'] ?? $shop['raison'] ?? ''; $legal = $shop['raison'] ?? $name;
    return ['nom' => $name, 'lignes' => array_values(array_filter([$legal !== $name ? $legal : '', implode(', ', array_filter([$shop['adresse'] ?? '', $shop['cpVille'] ?? ''])),
        isset($shop['tva']) ? $T['tva'] . ' ' . $shop['tva'] : '', isset($shop['tel']) ? $T['tel'] . ' ' . $shop['tel'] : ''])),
        'pied' => implode(' · ', array_filter([$legal, isset($shop['iban']) ? 'IBAN ' . $shop['iban'] : '']))];
}

/**
 * The blocks of the page as the screen shows them: [['menu' => name or '', 'n' => how many menus, 'lignes' => [index, …]], …].
 * Null unless every line of the offer stands in one block, and only one.
 */
function offerBlocks(mixed $asked, int $count): ?array
{
    $blocks = []; $seen = [];
    foreach (is_array($asked) ? $asked : [] as $b) {
        $lines = is_array($b) && is_array($b['lignes'] ?? null) ? array_values($b['lignes']) : [];
        $menu = is_array($b) && is_string($b['menu'] ?? null) ? mb_substr(trim($b['menu']), 0, 80) : '';
        $n = is_array($b) && is_numeric($b['n'] ?? null) ? (float) $b['n'] : 0.0;
        if ($lines === [] || ($menu === '' && count($lines) !== 1) || ($menu !== '' && !($n > 0))) { return null; }
        foreach ($lines as $i) { if (!is_int($i) || $i < 0 || $i >= $count || isset($seen[$i])) { return null; } $seen[$i] = true; }
        $blocks[] = ['menu' => $menu, 'n' => $n, 'lignes' => $lines];
    }
    return count($seen) === $count && $count > 0 ? $blocks : null;
}

/** The small photos the browser made of those of the webshop: [product => data address]. Only small JPEGs, which a PDF holds as they are. */
function offerPhotos(mixed $sent): array
{
    $photos = [];
    foreach (is_array($sent) ? array_slice($sent, 0, 200, true) : [] as $id => $data) {
        $bytes = is_string($data) && strlen($data) < 90000 && str_starts_with($data, 'data:image/jpeg;base64,') ? base64_decode(substr($data, 23), true) : false;
        $size = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
        if ($size && $size[2] === IMAGETYPE_JPEG && max($size[0], $size[1]) <= 400) { $photos[(int) $id] = 'data:image/jpeg;base64,' . base64_encode($bytes); }
    }
    return $photos;
}

/** The page. $offer from ocNormaliser(), $blocks from offerBlocks(), $categories and $photos by product, $seller from offerSeller(). */
function offerSheet(array $offer, array $blocks, array $categories, array $photos, array $seller, string $lang, bool $ownLogo): string
{
    $T = offerTexts($lang); $L = $offer['lignes']; $c = $offer['client']; $way = $offer['livraison'];
    $pct = static fn (?float $v): string => $v === null ? '' : dmQ($v) . "\u{00A0}%";
    $town = static fn (array $x): string => implode(', ', array_filter([$x['rue'], trim($x['cp'] . ' ' . $x['ville'])]));
    $with = array_filter($L, static fn (array $l): bool => isset($photos[$l['idProduit']])) !== [];
    $span = $with ? 6 : 5;
    $photo = static fn (array $l, int $size): string => $with ? '<td class="ph">' . (isset($photos[$l['idProduit']]) ? '<img src="' . $photos[$l['idProduit']] . '" style="width:' . $size . 'px;height:' . $size . 'px" alt="">' : '') . '</td>' : '';
    $cells = static fn (string $q, string $pu, string $vat, string $total): string => implode('', array_map(static fn (string $v): string => '<td class="num">' . dmE($v) . '</td>', [$q, $pu, $vat, $total]));

    $rows = ''; $above = null;
    foreach ($blocks as $b) {
        $X = array_map(static fn (int $i): array => $L[$i], $b['lignes']);
        $cat = $b['menu'] !== '' ? $T['menus'] : ($categories[$X[0]['idProduit']] ?? '');
        // Without any category, the lines stand alone.
        if ($cat !== $above && !($above === null && $cat === '')) { $rows .= '<tr class="cat"><td colspan="' . $span . '">' . dmE($cat !== '' ? $cat : $T['autres']) . '</td></tr>'; }
        $above = $cat;
        if ($b['menu'] === '') {
            $l = $X[0]; $less = '';
            if ($l['remiseMontant'] > 0) {
                $less = $l['total'] == 0 ? $T['offert'] : $T['remise'] . ' ' . ($l['remiseValeur'] !== null && $l['remiseType'] !== 2 ? $pct($l['remiseValeur']) . ' · ' : '') . dmEur($l['remiseMontant']);
            }
            $rows .= '<tr>' . $photo($l, 56) . '<td><b>' . dmE($l['nom']) . '</b>' . ($less !== '' ? '<span class="sub">' . dmE($less) . '</span>' : '') . '</td>' . $cells(dmQ($l['qte']), dmEur($l['pu']), $pct($l['tva']), dmEur($l['total'])) . '</tr>';
            continue;
        }
        $total = array_sum(array_column($X, 'total')); $less = array_sum(array_column($X, 'remiseMontant')); $rates = array_unique(array_column($X, 'tva'), SORT_REGULAR);
        $rows .= '<tr class="menu"><td' . ($with ? ' colspan="2"' : '') . '><b>' . dmE($b['menu']) . '</b>' . ($less > 0 ? '<span class="sub">' . dmE($T['auLieu'] . ' ' . dmEur(($total + $less) / $b['n'])) . '</span>' : '') . '</td>'
            . $cells(dmQ($b['n']), dmEur($total / $b['n']), count($rates) === 1 ? $pct($X[0]['tva']) : '', dmEur($total)) . '</tr>';
        foreach ($X as $k => $l) {
            $each = $l['qte'] / $b['n'];
            // TF Buddy keeps the name of the menu before that of the product, when it has no translation of it.
            $name = str_starts_with($l['nom'], $b['menu'] . ' · ') ? substr($l['nom'], strlen($b['menu'] . ' · ')) : $l['nom'];
            $rows .= '<tr class="of' . ($k === count($X) - 1 ? ' end' : '') . '">' . $photo($l, 36) . '<td>' . dmE((abs($each - 1) > 1e-9 ? dmQ($each) . ' × ' : '') . $name) . '</td><td colspan="4"></td></tr>';
        }
    }
    $fee = !$offer['retrait'] && $way['frais'] > 0 ? (float) $way['frais'] : 0.0;
    if ($fee > 0) { $rows .= '<tr>' . ($with ? '<td class="ph"></td>' : '') . '<td><b>' . dmE($T['livraison']) . '</b></td>' . $cells('1', dmEur($fee), '', dmEur($fee)) . '</tr>'; }

    $totals = $offer['totalNet'] !== null ? [[$T['ht'], dmEur($offer['totalNet'])], [$T['tva'], dmEur($offer['totalProduits'] - $offer['totalNet'])]] : [];
    if ($fee > 0) { $totals[] = [$T['livraison'], dmEur($fee)]; }
    $totals[] = [$T['total'], dmEur($offer['total']), true];
    $day = dmDate($offer['jour']); $made = dmDate($offer['cree']);
    $head = '<table class="t" cellpadding="0" cellspacing="0"><thead><tr>' . ($with ? '<th class="ph"></th>' : '') . '<th>' . dmE($T['designation']) . '</th>'
        . implode('', array_map(static fn (string $k): string => '<th class="num">' . dmE($T[$k]) . '</th>', ['qte', 'pu', 'tva', 'total'])) . '</tr></thead><tbody>';
    $sign = '<div class="sign"><div class="lab">' . dmE($T['accord']) . '</div><table cellpadding="0" cellspacing="0"><tr><td>' . dmE($T['date']) . '</td><td class="gap"></td><td>' . dmE($T['nom']) . '</td><td class="gap"></td><td>' . dmE($T['signature']) . '</td></tr></table></div>';

    return dmDoc(['lang' => $lang, 'type' => $T['titre'], 'titre' => $T['titre'] . ' ' . $offer['id'], 'refs' => implode(' · ', array_filter(['N° ' . $offer['id'], $made])),
        // dompdf draws a line of Gotham higher than a browser does: 1.2 here is the 1.5 of the screen.
        'css' => 'body{line-height:1.2}.hd-r{line-height:1.25}' . ($ownLogo ? '.hd img{height:64px}' : '') . '.t td{padding:8px;vertical-align:middle}.t th:first-child,.t td:first-child{padding-left:8px}.t th:last-child,.t td:last-child{padding-right:8px}'
            . '.t .ph{width:56px}.t .ph img{display:block;border-radius:6px}.t .cat td{padding:14px 8px 5px;font-weight:500;color:' . DOC_RUBY . '}'
            . '.t .menu td{border-bottom:0}.t .of td{padding-top:3px;padding-bottom:3px;border-bottom:0}.t .end td{padding-bottom:8px;border-bottom:1px solid #f2f2f2}'
            . '.objet{margin:0 0 14px}.sign{border:1px solid ' . DOC_LINE . ';border-radius:6px;padding:10px 12px;margin:24px 0 0;page-break-inside:avoid}.sign table{width:100%;table-layout:fixed}'
            . '.sign td{height:40px;padding:0;border-bottom:1px solid ' . DOC_LINE . ';vertical-align:top;font-size:8.5px;letter-spacing:.07em;text-transform:uppercase;color:' . DOC_MUTED . '}.sign .gap{width:3%;border:0}',
        'corps' => dmParties(dmPartie($T['emetteur'], $seller['nom'], $seller['lignes']), dmPartie($T['destinataire'], $c['nom'], [$c['contact'], $town($c), $c['tva'] !== '' ? $T['tva'] . ' ' . $c['tva'] : '']))
            . dmRefs([[$T['date'], $made], [$T['evenement'], $day === '' ? '—' : $day . ($offer['heure'] !== '' ? ' ' . $T['a'] . ' ' . ($lang === 'fr' ? str_replace(':', ' h ', $offer['heure']) : $offer['heure']) : '')],
                [$offer['retrait'] ? $T['retrait'] : $T['livraison'], $offer['retrait'] ? $T['magasin'] : ($town($way) ?: '—')], [$T['conditions'], $offer['conditions'] ?: '—']])
            . ($offer['description'] !== '' ? '<div class="objet"><div class="lab">' . dmE($T['objet']) . '</div>' . nl2br(dmE($offer['description'])) . '</div>' : '')
            . $head . $rows . '</tbody></table>' . dmTotaux($totals) . $sign]);
}

/** Where a PDF just written waits for the tab that shows it. */
function offerPdfFile(int $shop, int $offer, string $key): string
{
    return sys_get_temp_dir() . '/panel-offer-' . $shop . '-' . $offer . '-' . $key . '.pdf';
}

/** POST /exploitation/offres-client/pdf {id, lang, blocs, photos}: writes the page shown on the screen, and says under which key to read it. */
function wr_offer_pdf(int $shop): array
{
    $b = body(); $id = (int) ($b['id'] ?? 0); $lang = is_string($b['lang'] ?? null) && in_array($b['lang'], OFFER_LANGUAGES, true) ? $b['lang'] : 'fr';
    [$offer, $code, $error] = ocMienne($shop, $id, $lang);
    if ($offer === null) { http_response_code($code); return ['error' => $error]; }
    $blocks = $offer['client'] ? offerBlocks($b['blocs'] ?? null, count($offer['lignes'])) : null;
    if ($blocks === null) { http_response_code(422); return ['error' => 'l’offre a changé : rouvrez-la']; }
    $seller = dmMagasin($shop);
    if (!isset($seller['nom'])) { http_response_code(502); return ['error' => 'la fiche du magasin ne se lit pas']; }
    $seller = offerSeller($seller, $lang); $logo = offerLogo($shop);
    try {
        $pdf = sheetPdf(offerSheet($offer, $blocks, array_column(offerProducts($shop, $lang) ?? [], 'cat', 'id'), offerPhotos($b['photos'] ?? null), $seller, $lang, str_contains($logo, '/shop-logos/')),
            $seller['pied'], offerTexts($lang)['page'], $logo);
        foreach (glob(sys_get_temp_dir() . '/panel-offer-*.pdf') ?: [] as $old) { if ((int) @filemtime($old) < time() - 3600) { @unlink($old); } }
        $key = bin2hex(random_bytes(16));
        if (@file_put_contents(offerPdfFile($shop, $id, $key), $pdf, LOCK_EX) !== strlen($pdf)) { throw new RuntimeException('No room for the PDF'); }
    } catch (Throwable $e) {
        error_log('Offer PDF: ' . $e->getMessage());
        http_response_code(502);
        return ['error' => 'le PDF ne s’écrit pas'];
    }
    return ['ok' => true, 'cle' => $key];
}

/** GET /exploitation/offres-client/photo?u=…: a photo of the webshop from the Panel's own address, so that the browser can make it small for the PDF. */
function ep_offer_photo(): array
{
    $url = is_string($_GET['u'] ?? null) ? $_GET['u'] : '';
    if (!preg_match('~^https://pub-[0-9a-f]{32}\.r2\.dev/webshop/products/[0-9]+/[0-9a-zA-Z_-]+\.(?:webp|jpe?g|png)$~D', $url)) { return fileError(404, 'photo inconnue'); }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
        CURLOPT_NOPROGRESS => false, CURLOPT_PROGRESSFUNCTION => static fn ($c, $all, $got): int => $got > 8 * 1024 * 1024 ? 1 : 0]);
    $bytes = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $type = is_string($bytes) && $code === 200 ? (@getimagesizefromstring($bytes)['mime'] ?? '') : '';
    if (!in_array($type, ['image/webp', 'image/jpeg', 'image/png'], true)) { return fileError(502, 'la photo ne se lit pas'); }
    sendFile($bytes, $type, 'photo', true);
}
