<?php
require __DIR__ . '/../../public/vendor/autoload.php';
require __DIR__ . '/../../services/Assistant/NavigationAssistantService.php';
// Deterministic test: never calls a paid AI service.
putenv('OPENAI_API_KEY='); unset($_ENV['OPENAI_API_KEY']);
$root = dirname(__DIR__, 3);
$knowledge = json_decode(file_get_contents($root . '/panel/config/assistant_knowledge.json'), true, 512, JSON_THROW_ON_ERROR);
$entries = $knowledge['entries'];
$urls = array_column($entries, 'url');
if (count($urls) !== count(array_unique($urls))) throw new RuntimeException('Duplicate entry URLs');
$nav = file_get_contents($root . '/panel/views/page_components/navigation_items.twig');
preg_match_all('/"url":\s*"([^"]+)"/', $nav, $matches);
foreach ($matches[1] as $url) if (!in_array($url, $urls, true)) throw new RuntimeException('Missing sidebar page ' . $url);
foreach ($entries as $entry) {
    if (!str_starts_with($entry['url'], '/') || str_contains($entry['url'], '{')) throw new RuntimeException('Invalid entry URL');
    foreach ($entry['sources'] as $source) if (!is_file($root . '/' . $source)) throw new RuntimeException('Missing source ' . $source);
}
$assistant = new App\User\Services\Assistant\NavigationAssistantService();
$cases = [
    'Gdzie zamówić surowce?' => '/material-orders/pending',
    'Chcę złożyć zamówienie na surowce' => '/material-orders/pending',
    'Jak zamówić surowce u dostawcy?' => '/material-orders/pending',
    'Gdzie zamawiać surowce?' => '/material-orders/pending',
    'Chce wystawić fakture dla klienta biznesowego' => '/Document/invoice/pending',
    'Chcę wystawić fakturę' => '/Document/invoice/pending',
    'pokaż wystawione faktury' => '/invoices/generated',
    'jak utworzyć fakturę dla firmy' => '/Document/invoice/pending',
    'historia ceny surowca' => '/materials/price-list',
    'alergeny i receptury surowca' => '/materials',
    'raport miesięczny' => '/reports/sales/monthly',
    'raport sprzedaży za wybrany okres' => '/reports/sales/range',
    'gdzie podreceptury' => '/subrecipes',
    'jak podłączyć stripe' => '/webshop/payments',
    'gdzie ustawić godziny odbioru' => '/webshop/settings',
    'oferta biura' => '/offices',
    'historia inwentaryzacji' => '/stocktakings/history',
    'stan magazynu produktów' => '/products/stock',
];
foreach ($cases as $query => $expected) {
    $result = $assistant->ask($query);
    if (($result['links'][0]['url'] ?? '') !== $expected) throw new RuntimeException($query . ': expected ' . $expected . ', got ' . ($result['links'][0]['url'] ?? 'none'));
}
echo 'PASS: all sidebar links covered, sources exist, ' . count($cases) . " navigation scenarios\n";
