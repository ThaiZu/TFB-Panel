<?php
require __DIR__ . '/../../public/vendor/autoload.php';
$root = dirname(__DIR__, 2);
$langs = ['pl', 'en', 'fr', 'nl'];
$all = [];
foreach ($langs as $lang) {
    foreach (glob($root . '/public/resources/lang/page/' . $lang . '/*.json') as $file) {
        $all[$lang][basename($file, '.json')] = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    }
}
$modules = array_unique(array_merge(...array_values(array_map('array_keys', $all))));
foreach ($modules as $module) {
    $keys = array_unique(array_merge(...array_map(fn($lang) => array_keys($all[$lang][$module] ?? []), $langs)));
    foreach ($langs as $lang) foreach ($keys as $key) {
        if (!array_key_exists($key, $all[$lang][$module] ?? [])) throw new RuntimeException("Missing $lang/$module:$key");
    }
}
$views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/views'));
$checked = 0;
foreach ($views as $file) {
    if (!$file->isFile() || !preg_match('/\.(twig|php)$/', $file->getFilename())) continue;
    $relative = substr($file->getPathname(), strlen($root . '/views/'));
    $module = explode('/', $relative)[0];
    $source = file_get_contents($file->getPathname());
    preg_match_all('/(?:\$?translations)(?:\.([A-Za-z_]\w*)|\[[\'\"]([^\'\"]+)[\'\"]\])/', $source, $matches, PREG_SET_ORDER);
    foreach ($langs as $lang) {
        $known = array_merge($all[$lang]['page_components'], $all[$lang][$module] ?? []);
        foreach ($matches as $m) {
            $key = $m[1] ?: $m[2];
            if (!array_key_exists($key, $known)) throw new RuntimeException("Missing $lang/$relative:$key");
        }
    }
    $checked++;
}
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/views'));
foreach ($langs as $lang) {
    $html = $twig->render('page_components/sidebar.twig', ['root'=>'/panel','appMode'=>'panel','translations'=>$all[$lang]['page_components']]);
    if (!str_contains($html, $all[$lang]['page_components']['nav_label_3'])) throw new RuntimeException("Sidebar label not rendered: $lang");
    if ($lang !== 'pl' && str_contains($html, '>Sprzedaż i zamówienia<')) throw new RuntimeException("Polish sidebar text in $lang");
    $assistant = $twig->render('page_components/assistant.twig', ['root'=>'/panel','translations'=>$all[$lang]['page_components']]);
    if (!str_contains($assistant, 'data-searching=')) throw new RuntimeException('Assistant translations not passed');
}
echo "PASS: JSON parity, literal translation keys in $checked view files, sidebar and assistant in four languages\n";
