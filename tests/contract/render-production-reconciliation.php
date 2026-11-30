<?php

declare(strict_types=1);

use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;

$repo = realpath($argv[1] ?? dirname(__DIR__, 2));
$app = $argv[2] ?? 'panel';
require getenv('RECONCILIATION_VENDOR_AUTOLOAD') ?: $repo . '/public/vendor/autoload.php';

$page = $app === 'admin' ? '/shops/41/production-reconciliation' : '/production/reconciliation';
$dispatcher = FastRoute\simpleDispatcher(require $repo . '/core/Routes/routes.php');
$routes = [['GET', $page, 'index'], ['GET', '/ajax' . $page, 'data'], ['POST', '/ajax' . $page . '/approve', 'approve']];
if ($app === 'admin') {
    $routes[] = ['PATCH', '/ajax' . $page . '/settings', 'settings'];
}
foreach ($routes as [$method, $path, $action]) {
    [$result, $handler] = $dispatcher->dispatch($method, $path);
    if ($result !== FastRoute\Dispatcher::FOUND || $handler['method'] !== $action) {
        throw new RuntimeException('Unexpected route mapping for ' . $method . ' ' . $path);
    }
}

$layout = <<<'TWIG'
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="{{ root }}/assets/css/bootstrap.css">
<link rel="stylesheet" href="{{ root }}/assets/css/franchise-ui/tokens.css">
<link rel="stylesheet" href="{{ root }}/assets/css/franchise-ui/ui.css">
{% block head %}{% endblock %}{% block page_styles %}{% endblock %}
</head><body class="fb-ui p-3">{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>
TWIG;

$twig = new Environment(new ChainLoader([
    new ArrayLoader(['layouts/franchise_ui.twig' => $layout, 'layouts/shop_operations.twig' => $layout]),
    new FilesystemLoader($repo . '/views'),
]), ['strict_variables' => true, 'autoescape' => 'html']);
$translations = [];
foreach (['pl', 'en', 'fr', 'nl', 'it'] as $locale) {
    $messages = json_decode(file_get_contents($repo . '/public/resources/lang/page/' . $locale . '/production-reconciliation.json'), true, flags: JSON_THROW_ON_ERROR);
    if ($translations !== [] && array_keys($messages) !== array_keys($translations['pl'])) {
        throw new RuntimeException('Incomplete reconciliation translations: ' . $locale);
    }
    $translations[$locale] = $messages;
}

echo $twig->render('production-reconciliation/index.twig', [
    'root' => '/' . $app,
    'shop_id' => 41,
    'csrf' => 'test-proof',
    'asset_version' => 'test-version',
    'translations' => $translations['pl'],
    $app === 'admin' ? 'current_lang' : 'lang_code' => 'pl',
]);
