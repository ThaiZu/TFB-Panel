<?php
/** The PDF of an offer written by the Panel: the lines and menus of the screen, its languages, and what is refused. Fictitious offer. */
declare(strict_types=1);
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
define('API_BASE_URL', 'https://tfbuddy.test/api/v1');
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/ApiClient.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };
$line = static fn (int $id, string $name, float $q, float $price, float $off): array => ['id_product' => $id, 'product_name' => $name, 'quantity' => $q, 'unit_price' => $price, 'discount_amount' => $off, 'discount_value' => $off / $q,
    'id_discount_type' => 2, 'final_total_price' => $q * $price - $off, 'final_total_price_net' => ($q * $price - $off) / 1.06, 'tax_val_perc' => 6];
$raw = ['id' => 61, 'id_shop' => 3, 'name' => 'Lunch', 'description' => "Réunion <b>\nsalle 2", 'conditions' => '', 'event_day' => '2026-12-23T21:38', 'in_store_pickup' => 1, 'create_timestamp' => '2026-12-20 10:00:00',
    'client' => ['id' => 5, 'is_b2b' => 1, 'company_name' => 'Exemple SA', 'tax_number' => 'BE0123456789', 'street' => 'Rue Haute', 'street_number' => '1', 'zip' => '1000', 'city' => 'Bruxelles'],
    'products' => [$line(1, 'Menu Lunch · Poulet', 10, 6, .6), $line(2, 'Cola', 10, 2, .1), $line(3, 'Plateau', 2, 14.5, 0)]];

$api = new class($raw) extends ApiClient {
    public array $languages = [];
    public function __construct(public array $offer) {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        $this->languages[strtok($endpoint, '?')] = $language;
        $data = match (strtok($endpoint, '?')) {
            '/offers/61' => $this->offer,
            '/offers/62' => ['id' => 62, 'id_shop' => 4] + $this->offer,
            '/shops/3/products/available' => [['id' => 3, 'name' => 'Plateau', 'category_name' => 'Fromages']],
            '/shops/3' => ['representative_name' => 'Atelier by Test - Ville', 'billing_name' => 'Test SRL', 'billing_address' => 'Rue Basse 2', 'zip' => '6041', 'city' => 'Ville', 'full_tax_number' => 'BE0999999999', 'bank_iban' => 'BE00000000000000', 'phone' => '010', 'mail_password' => 'secret'],
            default => null,
        };
        return ['code' => $data === null ? 404 : 200, 'type' => 'application/json', 'data' => $data];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array { $r = $this->exchange('GET', $path); return ['success' => $r['code'] === 200, 'code' => $r['code'], 'data' => $r['data']]; }, $endpoints);
    }
};
ShopDashboard::open($api, 3, 7);
$blocks = [['menu' => 'Menu Lunch', 'n' => 10, 'lignes' => [0, 1]], ['menu' => '', 'n' => 0, 'lignes' => [2]]];

// 1. Every line once, and only once.
$check(SD\offerBlocks($blocks, 3) !== null, 'The blocks of the screen');
foreach ([null, 'x', [], [$blocks[0]], [$blocks[0], $blocks[0], $blocks[1]], [...$blocks, ['menu' => '', 'n' => 0, 'lignes' => [3]]], [['menu' => '', 'n' => 0, 'lignes' => [0, 1, 2]]],
    [['menu' => 'M', 'n' => 0, 'lignes' => [0, 1, 2]]], [['menu' => 'M', 'n' => 1, 'lignes' => ['0', 1, 2]]]] as $k => $bad) $check(SD\offerBlocks($bad, 3) === null, 'Refused: ' . $k);

// 2. Only small JPEGs.
$jpeg = static function (int $side): string {
    // A JPEG header is enough: its size is read, its picture is not.
    return 'data:image/jpeg;base64,' . base64_encode("\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xC0\x00\x11\x08" . pack('nn', $side, $side) . "\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01\xFF\xD9");
};
$check(array_keys(SD\offerPhotos([3 => $jpeg(168), 4 => $jpeg(900), 5 => 'https://x.test/a.jpg', 6 => 'data:image/jpeg;base64,' . base64_encode('<svg/>'), 7 => ['x'], 8 => str_repeat('a', 90001)])) === [3], 'Photos');

// 3. The page, as the screen shows it.
$offer = SD\ocNormaliser($raw);
$text = static fn (string $html): string => preg_replace('/\s+/', ' ', str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags(preg_replace(['~<style>.*?</style>~s', '~<[^>]+>~'], ['', '$0 '], $html)), ENT_QUOTES)));
$seller = SD\offerSeller(SD\dmMagasin(3), 'fr');
$check($seller === ['nom' => 'Atelier by Test - Ville', 'lignes' => ['Test SRL', 'Rue Basse 2, 6041 Ville', 'TVA BE0999999999', 'Tél. 010'], 'pied' => 'Test SRL · IBAN BE00 0000 0000 0000'], 'The shop: ' . json_encode($seller));
$html = SD\offerSheet($offer, SD\offerBlocks($blocks, 3), [3 => 'Fromages'], [], $seller, 'fr', false); $page = $text($html);
foreach (['Offre de prix N° 61 · 20/12/2026', 'Exemple SA Rue Haute 1, 1000 Bruxelles TVA BE0123456789', '23/12/2026 à 21 h 38', 'Retrait en magasin', 'Conditions —', 'Menus Menu Lunch au lieu de 8,00 € 10 7,93 € 6 % 79,30 € Poulet Cola Fromages Plateau 2 14,50 € 6 % 29,00 €',
    'Total TTC 108,30 €', 'Bon pour accord'] as $part) $check(str_contains($page, $part), "On the page: $part\n$page");
$check(!str_contains($page, 'remise') && !str_contains($page, '0,60') && str_contains($html, 'Réunion &lt;b&gt;<br'), 'No cents off in a menu; the text is escaped');
$alone = $text(SD\offerSheet($offer, SD\offerBlocks([['menu' => '', 'n' => 0, 'lignes' => [2]], ['menu' => '', 'n' => 0, 'lignes' => [0]], ['menu' => '', 'n' => 0, 'lignes' => [1]]], 3), [], [], $seller, 'fr', false));
$check(str_contains($alone, 'Cola remise 0,10 €') && !str_contains($alone, 'Autres'), 'Lines without a menu keep their discount');
$check(count(array_unique(array_map(static fn (string $l): string => implode(',', array_keys(array_filter(SD\offerTexts($l)))), SD\OFFER_LANGUAGES))) === 1, 'The same words in each language');
$check(str_contains($text(SD\offerSheet($offer, SD\offerBlocks($blocks, 3), [], [], $seller, 'nl', true)), '23/12/2026 om 21:38'), 'Dutch');

// 4. Written in the language asked, for an offer of this shop, and read once more under its key.
ShopDashboard::open($api, 3, 7, ['id' => 61, 'lang' => 'nl', 'blocs' => $blocks, 'photos' => []]);
http_response_code(200);
$answer = SD\wr_offer_pdf(3);
$check(($answer['ok'] ?? false) === true && preg_match('/^[0-9a-f]{32}$/D', $answer['cle']) === 1 && $api->languages['/offers/61'] === 'nl' && $api->languages['/shops/3/products/available'] === 'nl', 'Written: ' . json_encode($answer));
$file = SD\offerPdfFile(3, 61, $answer['cle']);
$check(str_starts_with((string) file_get_contents($file), '%PDF-'), 'The PDF'); unlink($file);
foreach ([['id' => 61, 'blocs' => [$blocks[0]]], ['id' => 62, 'blocs' => $blocks], ['id' => 63, 'blocs' => $blocks]] as $bad) {
    ShopDashboard::open($api, 3, 7, $bad); $check(!isset(SD\wr_offer_pdf(3)['cle']), 'Refused: ' . json_encode($bad));
}

// 5. The Panel fetches the photos of the webshop, and nothing else.
foreach (['', 'http://pub-' . str_repeat('a', 32) . '.r2.dev/webshop/products/1/a.webp', 'https://127.0.0.1/webshop/products/1/a.webp', 'https://pub-' . str_repeat('a', 32) . '.r2.dev.x.test/webshop/products/1/a.webp', 'https://pub-' . str_repeat('a', 32) . '.r2.dev/webshop/products/1/../a.webp'] as $url) {
    $_GET['u'] = $url; $check(SD\ep_offer_photo() === ['error' => 'photo inconnue'], 'Not fetched: ' . $url);
}
echo "OfferSheetTest: $checks PASS\n";
