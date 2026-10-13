<?php
// Verify the PHP -> Twig migration preserves content, dependencies and editor restrictions.
$root = dirname(__DIR__, 2);
chdir($root . '/public');
require $root . '/public/vendor/autoload.php';
require $root . '/core/functions.php';
define('ROOT', '/panel');
define('SHARED_FILES_URL', '/shared');
define('APP_CURRENCY_SYMBOL', '€');
define('THEME_CONFIG_PATH', '/tmp/panel-email-test-no-theme');
GlobalRegistry::set('lang_code', 'pl');
$controller = new App\User\Controllers\Controller();
$template = new App\User\Core\Models\Email\EmailTemplateModel([
    'id' => 17, 'subject' => 'Dokument [[ franchise_name ]]',
    'body' => '<p>Treść główna</p>', 'franchisee_additional_body' => '<p>Dodatek sklepu</p>',
    'franchisor_additional_body' => '<p>Dodatek sieci</p>', 'bc' => 'a"b@example.org',
]);
foreach (['panel', 'pwa'] as $mode) {
    GlobalRegistry::set('appMode', $mode);
    foreach (['invoice', 'offer', 'material_order', 'soft_reminder', 'hard_reminder'] as $type) {
        foreach ([[], ['Błąd <test>']] as $errors) {
            $controller->errors = $errors;
            ob_start();
            $controller->view('email/template/' . $type, ['template' => $template, 'errors' => $errors]);
            $html = ob_get_clean();
            if (substr_count(strtolower($html), '<!doctype html>') !== 1) throw new RuntimeException('Duplicate layout');
            if (!str_contains($html, 'communication.css?v=')) throw new RuntimeException('Missing UI stylesheet');
            if ($errors) {
                if (!str_contains($html, 'Błąd &lt;test&gt;') || str_contains($html, "initSummernote(")) throw new RuntimeException('Error state must escape message and skip editors');
                continue;
            }
            foreach (['<p>Treść główna</p>', '<p>Dodatek sklepu</p>', '<p>Dodatek sieci</p>', '[[ franchise_name ]]', 'a&quot;b@example.org'] as $content) {
                if (!str_contains($html, $content)) throw new RuntimeException('Template content lost: ' . $type);
            }
            if (substr_count($html, 'summernote-lite.min.js') !== 1 || substr_count($html, 'bootstrap.bundle.min.js') !== 1) throw new RuntimeException('Duplicate dependency');
            if (strpos($html, 'bootstrap.bundle.min.js') > strpos($html, 'summernote-lite.min.js')) throw new RuntimeException('Wrong script order');
            foreach (['email_subject', 'email_body', 'email_franchisor_additional_body'] as $field) {
                if (!str_contains($html, "disableSummernote('#" . $field . "')")) throw new RuntimeException('Read-only restriction lost');
            }
            if (str_contains($html, "disableSummernote('#email_franchisee_additional_body')")) throw new RuntimeException('Shop field must be editable');
        }
    }
}
echo "PASS: 20 email template render cases, content, error handling, editor restrictions and dependency order\n";
