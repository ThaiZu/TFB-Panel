<?php
declare(strict_types=1);

/*
 * Vendre › Concurrence, the photo of a competitor's product: what cphPicture accepts and what it turns away.
 * The weight used to be judged on the base64 alone, which bounds the bytes only roughly: a photo a few dozen bytes
 * over the six megabytes still got through, and the central administration refused it afterwards. The bytes are now
 * weighed in their turn, and the pixels are bounded too, because few bytes can still hold a great many of them.
 * Run: php tests/contract/CompetitionPhotoLimitsTest.php
 */

require __DIR__ . '/../../services/ShopDashboard/competition_photos.php';

use function App\User\Services\ShopDashboard\cphPicture;

use const App\User\Services\ShopDashboard\CPH_BYTES_MAX;
use const App\User\Services\ShopDashboard\CPH_PIXELS_MAX;

$done = 0;
$check = static function (bool $ok, string $what) use (&$done): void {
    if (!$ok) { throw new RuntimeException($what); }
    $done++;
};
$png = static function (int $w, int $h, bool $flat = false): string {
    $im = $flat ? imagecreate($w, $h) : imagecreatetruecolor($w, $h);
    if ($flat) { imagecolorallocate($im, 255, 255, 255); }
    ob_start(); imagepng($im, null, 9); $bytes = (string) ob_get_clean(); imagedestroy($im);
    return $bytes;
};
$sent = static fn (string $bin, string $mime = 'png'): string => 'data:image/' . $mime . ';base64,' . base64_encode($bin);

$small = $png(8, 8);
$read = cphPicture($sent($small));
$check(is_array($read) && $read[0] === $small && $read[1] === 'png', 'A small picture is taken and gives back its bytes');

// The hole that was open: the base64 passed the first guard while the bytes were over the limit.
$over = $small . str_repeat("\0", CPH_BYTES_MAX + 57 - strlen($small));
$check(strlen($over) === CPH_BYTES_MAX + 57, 'The picture of the test is 57 bytes over the limit');
$check(strlen($sent($over)) <= CPH_BYTES_MAX * 4 / 3 + 100, 'Its base64 does pass the guard on the length');
$check(cphPicture($sent($over)) === 'La photo est trop lourde (6 Mo au plus).', 'And the bytes turn it away all the same');

$exact = $small . str_repeat("\0", CPH_BYTES_MAX - strlen($small));
$check(is_array(cphPicture($sent($exact))), 'Six megabytes exactly are still accepted');

$check(cphPicture('data:image/png;base64,' . str_repeat('A', 9000000)) === 'La photo est trop lourde (6 Mo au plus).', 'Far too heavy is turned away on the length alone');
$check(cphPicture('data:image/png;base64,####') === 'La photo ne se lit pas (JPEG, PNG ou WebP).', 'Base64 that does not decode keeps its own sentence');
$check(cphPicture($sent('pas une image du tout')) === 'La photo ne se lit pas (JPEG, PNG ou WebP).', 'Bytes that are not a picture keep it too');
$check(cphPicture('data:image/gif;base64,' . base64_encode($small)) === 'Une photo JPEG, PNG ou WebP est attendue.', 'Another type is named as such');
$check(cphPicture(null) === 'Une photo JPEG, PNG ou WebP est attendue.', 'What is not a string is named as such');

// Light in bytes, huge in pixels: opening it would cost the server its memory.
$huge = $png(6000, 3400, true);
$check(strlen($huge) < CPH_BYTES_MAX, 'The oversized picture of the test is light in bytes');
$check(6000 * 3400 > CPH_PIXELS_MAX, 'And it does hold more than twenty million pixels');
$check(cphPicture($sent($huge)) === 'La photo est trop grande (20 millions de pixels au plus).', 'So the pixels turn it away');
$check(is_array(cphPicture($sent($png(5000, 4000, true)))), 'Twenty million pixels exactly are still accepted');

echo "PASS: competition photo limits, $done checks.\n";
