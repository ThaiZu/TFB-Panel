<?php

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "Assertion failed: {$message}\n");
        exit(1);
    }
}

$root = dirname(__DIR__, 2);

function readPanelFile(string $relativePath): string
{
    global $root;

    $content = file_get_contents($root . '/' . $relativePath);
    assertTrue($content !== false, "Unable to read {$relativePath}.");

    return $content;
}

$routes = readPanelFile('core/Routes/Product/SubrecipeRoutes.php');
assertTrue(str_contains($routes, "'GET', '/subrecipes'"), 'Panel should register the subrecipe list route.');
assertTrue(str_contains($routes, 'downloadTechnicalSheet'), 'Panel should register the subrecipe technical-sheet route.');
assertTrue(!str_contains($routes, "'POST'"), 'Subrecipe routes must not expose POST actions.');
assertTrue(!str_contains($routes, "'PATCH'"), 'Subrecipe routes must not expose PATCH actions.');
assertTrue(!str_contains($routes, "'DELETE'"), 'Subrecipe routes must not expose DELETE actions.');

$repository = readPanelFile('repositories/Product/SubrecipeRepository.php');
assertTrue(str_contains($repository, "get('/subrecipes')"), 'Subrecipe repository should fetch the existing subrecipe list endpoint.');
assertTrue(str_contains($repository, '"/subrecipes/{$id}/technical-sheet"'), 'Subrecipe repository should fetch the existing technical-sheet endpoint.');
assertTrue(!str_contains($repository, '->post('), 'Subrecipe repository must not create subrecipes.');
assertTrue(!str_contains($repository, '->patch('), 'Subrecipe repository must not update subrecipes.');
assertTrue(!str_contains($repository, '->delete('), 'Subrecipe repository must not delete subrecipes.');

$controller = readPanelFile('controllers/Product/SubrecipeController.php');
assertTrue(str_contains($controller, 'use App\\User\\Controllers\\Controller;'), 'Subrecipe controller should extend the panel base controller.');

$view = readPanelFile('views/product/subrecipe/manage.view.php');
assertTrue(str_contains($view, 'technical-sheet'), 'Subrecipe list should provide a technical-sheet download action.');
assertTrue(!str_contains($view, '/edit'), 'Subrecipe list must not provide editing actions.');
assertTrue(!str_contains($view, '/delete'), 'Subrecipe list must not provide delete actions.');

$sidebar = readPanelFile('views/page_components/sidebar.view.php');
assertTrue(str_contains($sidebar, '<?=ROOT?>/subrecipes'), 'Sidebar should link to the subrecipe list.');

foreach (['pl', 'en', 'fr', 'it', 'nl'] as $language) {
    $translations = json_decode(readPanelFile("public/resources/lang/page/{$language}/page_components.json"), true);
    assertTrue(is_array($translations), "Sidebar translations for {$language} should be valid JSON.");
    assertTrue(array_key_exists('subrecipes', $translations), "Sidebar translations for {$language} should define subrecipes.");
}

echo "PanelSubrecipeReadOnlyContractTest: OK\n";
