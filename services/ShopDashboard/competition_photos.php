<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The photos of the competitors' products, one per product and competitor of the shop (Vendre › Concurrence).
 * TF Buddy has no field for them: they stay on this server, in a private folder made by scripts/photo-folder.sh
 * at the deployment, outside public/. The names of the files are built here, from numbers only.
 *
 *   GET  /dashboard/concurrents/photos-vues      which ones are there: {ok, depot, photos: [{produit, concurrent, v}]}
 *   GET  /dashboard/concurrents/photo            one picture (?produit=&concurrent=)
 *   POST /dashboard/concurrents/photo            {produit, concurrent, data}: JPEG, PNG or WebP in base64; takes the place of the former one
 *   POST /dashboard/concurrents/photo-retirer    {produit, concurrent}
 */

const CPH_BYTES_MAX = 6 * 1024 * 1024;
const CPH_SHOP_MAX = 2000;
const CPH_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const CPH_PIXELS_MAX = 20000000;

/** The folder of all the shops; PANEL_PHOTO_FOLDER names another one (tests, a server set up otherwise). */
function cphFolder(): string { return rtrim((string) (getenv('PANEL_PHOTO_FOLDER') ?: dirname(__DIR__, 2) . '/storage/competitor-photos'), '/'); }

/** The photos of one shop: ['product-competitor' => path]. */
function cphFiles(int $shop): array
{
    $files = [];
    foreach (@scandir(cphFolder() . '/' . $shop) ?: [] as $f) {
        if (preg_match('/^([1-9]\d*-[1-9]\d*)\.(?:jpg|png|webp)$/D', $f, $m)) { $files[$m[1]] = cphFolder() . '/' . $shop . '/' . $f; }
    }
    return $files;
}

function cphList(int $shop): array
{
    clearstatcache();
    $photos = [];
    foreach (cphFiles($shop) as $key => $path) {
        [$p, $c] = array_map('intval', explode('-', $key));
        // The browser keeps a picture; a new one has another address.
        $photos[] = ['produit' => $p, 'concurrent' => $c, 'v' => (int) @filemtime($path) . '-' . (int) @filesize($path)];
    }
    return ['ok' => true, 'depot' => is_writable(is_dir(cphFolder() . '/' . $shop) ? cphFolder() . '/' . $shop : cphFolder()), 'photos' => $photos];
}

/** The product and the competitor of a request, or null. */
function cphPair(array $b): ?string
{
    $ids = array_map(static fn ($k) => filter_var($b[$k] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), ['produit', 'concurrent']);
    return in_array(false, $ids, true) ? null : implode('-', $ids);
}

/** The bytes and the extension of a picture sent by a screen, or the sentence of the refusal. The type is read in the bytes. */
function cphPicture(mixed $data): array|string
{
    if (!is_string($data) || !preg_match('#^data:image/(?:jpeg|png|webp);base64,#', $data, $m)) { return 'Une photo JPEG, PNG ou WebP est attendue.'; }
    if (strlen($data) > CPH_BYTES_MAX * 4 / 3 + 100) { return 'La photo est trop lourde (6 Mo au plus).'; }
    $bytes = base64_decode(substr($data, strlen($m[0])), true);
    if (!is_string($bytes)) { return 'La photo ne se lit pas (JPEG, PNG ou WebP).'; }
    // The length of the base64 bounds the bytes only roughly: with the margin above, a photo a few dozen bytes over the
    // limit still gets through, and the central administration then refuses it. The weight is therefore weighed again on
    // the bytes themselves, as the two other screens that take a picture already do (support, complaints).
    if (strlen($bytes) > CPH_BYTES_MAX) { return 'La photo est trop lourde (6 Mo au plus).'; }
    $size = @getimagesizefromstring($bytes);
    $ext = CPH_TYPES[$size['mime'] ?? ''] ?? null;
    if ($ext === null) { return 'La photo ne se lit pas (JPEG, PNG ou WebP).'; }
    // Few bytes can still hold a great many pixels, and opening such a picture would cost the server its memory.
    if ((int) ($size[0] ?? 0) * (int) ($size[1] ?? 0) > CPH_PIXELS_MAX) { return 'La photo est trop grande (20 millions de pixels au plus).'; }
    return [$bytes, $ext];
}

function cphAdd(array $b, int $shop): array
{
    $key = cphPair($b);
    if ($key === null) { return tfaErreur(400, 'Le produit et le concurrent sont attendus.'); }
    $picture = cphPicture($b['data'] ?? null);
    if (is_string($picture)) { return tfaErreur(422, $picture); }
    if (($x = cnqBon($shop, 'une photo')) !== null) { return $x; }
    [$L, $r] = cnqListe($shop);
    if ($L === null) { return achEchec($r, 'les concurrents du magasin'); }
    if (cnqDuMagasin($L, (int) explode('-', $key)[1]) === null) { return tfaErreur(404, 'Ce concurrent n’est pas (ou plus) celui de ce magasin.'); }
    $before = cphFiles($shop);
    if (!isset($before[$key]) && count($before) >= CPH_SHOP_MAX) { return tfaErreur(409, 'Trop de photos gardées : retirez-en avant d’en ajouter.'); }
    $folder = cphFolder() . '/' . $shop;
    // The folder of all the shops is made by the deployment, never here: without it, nothing is kept and it is said.
    if (!is_dir($folder) && is_dir(cphFolder())) { @mkdir($folder, 0700); }
    $temporary = is_dir($folder) && is_writable($folder) ? @tempnam($folder, 'new') : false;
    $path = $folder . '/' . $key . '.' . $picture[1];
    if ($temporary === false || @file_put_contents($temporary, $picture[0]) !== strlen($picture[0]) || !@rename($temporary, $path)) {
        if ($temporary !== false) { @unlink($temporary); }
        return tfaErreur(503, 'La photo n’a pas pu être gardée sur le serveur.');
    }
    foreach (CPH_TYPES as $ext) { if ($ext !== $picture[1]) { @unlink($folder . '/' . $key . '.' . $ext); } }
    return cphList($shop);
}

function cphRemove(array $b, int $shop): array
{
    $key = cphPair($b);
    if ($key === null) { return tfaErreur(400, 'Le produit et le concurrent sont attendus.'); }
    if (($x = cnqBon($shop, 'le retrait d’une photo')) !== null) { return $x; }
    $path = cphFiles($shop)[$key] ?? null;
    if ($path !== null && !@unlink($path)) { return tfaErreur(503, 'La photo n’a pas pu être retirée.'); }
    return cphList($shop);
}

/** [path, type] of one picture of this shop, or null. */
function cphFile(int $shop, array $query): ?array
{
    $path = cphFiles($shop)[cphPair($query) ?? ''] ?? null;
    $type = $path === null ? false : array_search(pathinfo($path, PATHINFO_EXTENSION), CPH_TYPES, true);
    return $type === false ? null : [$path, $type];
}

/** GET /dashboard/concurrents/photo: sends the picture and ends the request, or answers 404. */
function cphSend(int $shop): array
{
    $file = cphFile($shop, $_GET);
    if ($file === null || ($bytes = @file_get_contents($file[0])) === false) { return tfaErreur(404, 'Cette photo n’est plus là.'); }
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: ' . $file[1]);
    header('Content-Length: ' . strlen($bytes));
    header('Cache-Control: private, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    echo $bytes;
    exit;
}
