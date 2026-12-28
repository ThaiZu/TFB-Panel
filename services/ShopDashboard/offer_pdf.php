<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/**
 * The PDF of an offer with the logo of the shop. TF Buddy writes that PDF and leaves the place of the logo empty: the logo
 * is added to the first page as an update at the end of the file, which leaves what TF Buddy wrote as it is.
 */

/** Where the logo goes on the page, in points from its top left corner: the empty place before the number of the offer. */
const OFFER_LOGO = ['x' => 42.0, 'y' => 28.0, 'width' => 170.0, 'height' => 42.0];

/** The logo to print for a shop: its own, otherwise that of the network. A JPEG, which a PDF holds as it is. */
function offerLogo(int $shop): string
{
    $images = dirname(__DIR__, 2) . '/public/assets/images';
    $own = $images . '/shop-logos/' . $shop . '-print.jpg';
    return is_file($own) ? $own : $images . '/document-logo-print.jpg';
}

/** The PDF with this logo; the same PDF when it already holds an image or is not built as expected. */
function offerPdfWithLogo(string $pdf, string $file): string
{
    $size = is_file($file) ? getimagesize($file) : false;
    if (!$size || $size[2] !== IMAGETYPE_JPEG || ($size['channels'] ?? 3) !== 3 || preg_match('~/Subtype\s*/Image\b~', $pdf)) { return $pdf; }
    // One table of objects, as TF Buddy writes it: a file made another way is left alone.
    if (!preg_match('~startxref\s+(\d+)\s+%%EOF\s*$~', $pdf, $m) || substr($pdf, $start = (int) $m[1], 4) !== 'xref') { return $pdf; }
    if (!preg_match('~\Gxref\s+0 (\d+)\s+((?:\d{10} \d{5} [fn]\s+)+)trailer\s*<<(.*?)>>\s*startxref~s', $pdf, $m, 0, $start) || preg_match('~/(Prev|Encrypt)\b~', $m[3])) { return $pdf; }
    $next = (int) $m[1];
    $read = static function (int $n) use ($pdf, $m): ?string {
        $at = (int) substr(explode("\n", trim($m[2]))[$n] ?? '', 0, 10);
        return $at > 0 && preg_match('~\G' . $n . ' 0 obj\s*(<<.*?>>)\s*endobj~s', $pdf, $o, 0, $at) ? $o[1] : null;
    };
    $ref = static fn (?string $dict, string $key): int => $dict !== null && preg_match('~/' . $key . '\s*\[?\s*(\d+) 0 R~', $dict, $r) ? (int) $r[1] : 0;
    $root = $ref($m[3], 'Root');
    $page = $ref($read($ref($read($root), 'Pages')), 'Kids');
    $dict = $read($page);
    $resources = $read($res = $ref($dict, 'Resources'));
    if ($dict === null || $resources === null || !preg_match('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+[\d.]+\s+([\d.]+)\s*\]~', $dict, $box)
        || !preg_match('~/Contents\s+\d+ 0 R~', $dict)) { return $pdf; }

    $scale = min(OFFER_LOGO['width'] / $size[0], OFFER_LOGO['height'] / $size[1]);
    [$w, $h] = [$size[0] * $scale, $size[1] * $scale];
    $y = (float) $box[1] - OFFER_LOGO['y'] - (OFFER_LOGO['height'] + $h) / 2;
    [$image, $before, $after] = [$next, $next + 1, $next + 2];
    $stream = static fn (string $head, string $data): string => '<<' . $head . ' /Length ' . strlen($data) . ">>\nstream\n" . $data . "\nendstream";
    $named = '/OfferLogo ' . $image . ' 0 R';
    $added = preg_match('~/XObject\s*<<~', $resources) ? preg_replace('~/XObject\s*<<~', '$0 ' . $named . ' ', $resources, 1)
        : (str_contains($resources, '/XObject') ? null : preg_replace('~^<<~', '<< /XObject << ' . $named . ' >> ', $resources, 1));
    if ($added === null) { return $pdf; }
    $objects = [
        $page => preg_replace('~/Contents\s+(\d+ 0 R)~', '/Contents [ ' . $before . ' 0 R $1 ' . $after . ' 0 R ]', $dict, 1),
        $res => $added,
        $image => $stream(' /Type /XObject /Subtype /Image /Width ' . $size[0] . ' /Height ' . $size[1] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode', (string) file_get_contents($file)),
        // What the page draws is closed first: the logo is placed from the corner of the sheet, whatever it left.
        $before => $stream('', 'q'),
        $after => $stream('', sprintf('Q q %.3F 0 0 %.3F %.3F %.3F cm /OfferLogo Do Q', $w, $h, OFFER_LOGO['x'], $y)),
    ];
    $out = rtrim($pdf) . "\n"; $table = '';
    ksort($objects);
    foreach ($objects as $n => $body) {
        $table .= $n . " 1\n" . sprintf("%010d 00000 n \n", strlen($out));
        $out .= $n . " 0 obj\n" . $body . "\nendobj\n";
    }
    $trailer = preg_replace('~/Size\s+\d+~', '/Size ' . ($after + 1), $m[3], 1) . ' /Prev ' . $start;
    return $out . "xref\n" . $table . "trailer\n<<" . $trailer . ">>\nstartxref\n" . strlen($out) . "\n%%EOF\n";
}
