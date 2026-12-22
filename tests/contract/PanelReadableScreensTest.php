<?php
/** Names stay on one line, tables scroll inside their card, and a button with only an icon says what it does. */
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/models/EmployeeModel.php';
$fail = function (string $message): never { throw new RuntimeException($message); };
$checks = 0;

$twig = new Twig\Environment(new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['layouts/operations.twig' => '{% block head %}{% endblock %}{% block content %}{% endblock %}']),
    new Twig\Loader\FilesystemLoader($root . '/views'),
]), ['autoescape' => 'html']);
$employee = new App\User\Models\EmployeeModel(['id' => 7, 'name' => 'Marie-Antoinette', 'surname' => 'Vandenbroucke', 'phone' => '0470', 'pin_set' => false, 'lang_code' => 'fr', 'soft_delete' => 0]);
foreach (['fr', 'nl', 'en', 'it', 'pl'] as $lang) {
    $words = json_decode(file_get_contents("$root/public/resources/lang/page/$lang/employee.json"), true, 512, JSON_THROW_ON_ERROR);
    $html = $twig->render('employee/overview.twig', ['root' => '', 'employees' => [$employee], 'workstations' => [], 'translations' => $words]);
    if (!preg_match('~<a href="/employees/7" class="employee-name.*?</a>~s', $html, $name)) $fail("Employee name missing in $lang");
    if (str_contains($name[0], $words['phone_fix_required']) || str_contains($name[0], 'badge')) $fail("The labels squeeze the employee name in $lang");
    if (!str_contains($html, $words['phone_fix_required'] . ', ' . $words['pin_reset_required'])) $fail("What to fix is not shown in $lang");
    $checks += 3;
}

$css = file_get_contents($root . '/public/assets/css/franchise-ui/ui.css');
foreach (['.fb-ui .table-responsive{position:relative}', '.fb-ui .table-responsive .table td{overflow-wrap:break-word}'] as $rule) { if (!str_contains($css, $rule)) $fail("Missing $rule"); $checks++; }
foreach (['client/offer/new.twig', 'material/supplier/picker.view.php', 'material/requisiton/overview.view.php'] as $view) {
    if (!preg_match('~<div class="table-responsive">\s*<table~', file_get_contents("$root/views/$view"))) $fail("Table of $view widens the page");
    $checks++;
}

// Muted text must reach 4.5:1 on the page, card and table header backgrounds.
$tokens = file_get_contents($root . '/public/assets/css/franchise-ui/tokens.css');
$colour = fn($name) => preg_match("/--fb-$name:#([0-9a-f]{3,6})/", $tokens, $m) ? $m[1] : $fail("No token $name");
$light = function (string $hex): float {
    if (strlen($hex) === 3) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    $c = array_map(fn($v) => ($v = hexdec($v) / 255) <= .03928 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4, str_split($hex, 2));
    return .2126 * $c[0] + .7152 * $c[1] + .0722 * $c[2];
};
foreach (['bg', 'surface', 'soft'] as $ground) {
    $ratio = ($light($colour($ground)) + .05) / ($light($colour('muted')) + .05);
    if ($ratio < 4.5) $fail(sprintf('Muted text on %s: %.2f', $ground, $ratio));
    $checks++;
}

$unnamed = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/views", FilesystemIterator::SKIP_DOTS)) as $file) {
    // email_app is an unused demo page of the old theme.
    if (!preg_match('/\.(twig|php)$/', $file->getFilename()) || $file->getFilename() === 'email_app.view.php') continue;
    $source = preg_replace('~<!--.*?-->|\{#.*?#\}~s', '', file_get_contents($file->getPathname()));
    preg_match_all('~<(button|a)\b((?:<\?.*?\?>|\{\{.*?\}\}|[^>])*)>\s*(?:<i\b(?:\{\{.*?\}\}|[^>])*>\s*</i>\s*)+</\1>~s', $source, $found, PREG_SET_ORDER);
    foreach ($found as $button) {
        $checks++;
        if (!preg_match('/\b(aria-label|title|aria-labelledby)=/', $button[2])) $unnamed[] = substr($file->getPathname(), strlen($root) + 7) . ': ' . preg_replace('/\s+/', ' ', substr($button[0], 0, 170));
    }
}
if ($unnamed) $fail(count($unnamed) . " icon buttons without a name:\n" . implode("\n", $unnamed));
echo "PASS: $checks checks on names, tables, contrast and icon buttons\n";
