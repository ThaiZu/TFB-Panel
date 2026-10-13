<?php

require __DIR__ . '/../../public/vendor/autoload.php';
require __DIR__ . '/../../services/Assistant/NavigationAssistantService.php';

$root = dirname(__DIR__, 2);

$dispatcher = FastRoute\simpleDispatcher(require $root . '/core/Routes/routes.php');
$route = $dispatcher->dispatch('POST', '/ajax/assistant/ask');
if ($route[0] !== FastRoute\Dispatcher::FOUND) {
    throw new RuntimeException('Assistant ask route is not registered.');
}
if ($route[1]['controller'] !== App\User\Controllers\Assistant\AssistantController::class || $route[1]['method'] !== 'ask') {
    throw new RuntimeException('Assistant ask route points to an unexpected handler.');
}

$assistant = new App\User\Services\Assistant\NavigationAssistantService();
$greeting = $assistant->ask('Cześć');
if (($greeting['source'] ?? null) !== 'friendly' || ($greeting['links'] ?? []) !== []) {
    throw new RuntimeException('Assistant should answer greetings without navigation links.');
}
$smallTalk = $assistant->ask('Jak sie masz');
if (!in_array($smallTalk['source'] ?? null, ['friendly', 'openai_conversation'], true) || ($smallTalk['links'] ?? []) !== []) {
    throw new RuntimeException('Assistant should handle small talk without navigation links.');
}
$casualSmallTalk = $assistant->ask('Jak sie masz bratku?');
if (!in_array($casualSmallTalk['source'] ?? null, ['friendly', 'openai_conversation'], true) || ($casualSmallTalk['links'] ?? []) !== []) {
    throw new RuntimeException('Assistant should handle casual small talk without navigation links.');
}

$cases = [
    'gdzie ustawić godziny odbioru' => '/webshop/settings',
    'jak podłączyć stripe' => '/webshop/payments',
    'gdzie faktury klientów' => '/Document/invoice/overview',
    'stan magazynu produktów' => '/products/stock',
];

foreach ($cases as $question => $expectedUrl) {
    $answer = $assistant->ask($question);
    $first = $answer['links'][0]['url'] ?? null;
    if ($first !== $expectedUrl) {
        throw new RuntimeException("Assistant mismatch for '{$question}': expected {$expectedUrl}, got " . var_export($first, true));
    }
}

$base = file_get_contents($root . '/views/layouts/base.twig');
foreach (['page_components/assistant.twig', 'assistant.css', 'assistant.js'] as $needle) {
    if (!str_contains($base, $needle)) {
        throw new RuntimeException("Base layout does not include assistant asset: {$needle}");
    }
}

$loader = new Twig\Loader\FilesystemLoader($root . '/views');
$twig = new Twig\Environment($loader, ['cache' => false, 'autoescape' => 'html']);
$translations = json_decode(file_get_contents($root . '/public/resources/lang/page/pl/page_components.json'), true, 512, JSON_THROW_ON_ERROR);
$html = $twig->render('page_components/assistant.twig', [
    'root' => '/panel',
    'translations' => $translations,
]);

foreach (['data-fb-assistant', 'data-fb-assistant-form', '/panel'] as $needle) {
    if (!str_contains($html, $needle)) {
        throw new RuntimeException("Assistant widget missing expected markup: {$needle}");
    }
}

echo "PASS: assistant route, local matching and shell markup\n";
