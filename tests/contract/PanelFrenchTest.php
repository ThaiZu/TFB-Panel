<?php
/** Tout le Panel au moins en français : unités de TF Buddy traduites, textes présents pour chaque page, pas de polonais en dur. */
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/UnitLabel.php';
require_once $root . '/core/Twig/AppExtension.php';
use App\User\Core\UnitLabel;
$check = function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$lang = fn(string $l, string $module): array => json_decode(file_get_contents("$root/public/resources/lang/page/$l/$module.json"), true, 512, JSON_THROW_ON_ERROR);
$langs = ['fr', 'nl', 'pl', 'en', 'it'];

// 1. Les unités : un texte par langue, « szt. » devient « pièces », kg et l'inconnu restent tels quels.
foreach ($langs as $l) {
    $pc = $lang($l, 'page_components');
    foreach (array_unique(UnitLabel::ALIASES) as $key) {
        $check(isset($pc[$key]) && trim($pc[$key]) !== '', "$l : texte $key");
    }
    foreach (['error_generic', 'pick_date'] as $key) $check(isset($pc[$key]), "$l : texte $key");
}
$fr = UnitLabel::labels($lang('fr', 'page_components'));
$check(UnitLabel::of('szt.', $fr) === 'pièces' && UnitLabel::of('SZT', $fr) === 'pièces' && UnitLabel::of(' opak. ', $fr) === 'emb.', 'szt. → pièces, opak. → emb.');
$check(UnitLabel::of('kg', $fr) === 'kg' && UnitLabel::of('ml', $fr) === 'ml' && UnitLabel::of(null, $fr) === '', 'kg, ml et vide restent tels quels');
$check(UnitLabel::of('szt.', UnitLabel::labels($lang('pl', 'page_components'))) === 'szt.', 'En polonais, szt. reste szt.');

// 2. Le filtre Twig « unit » et window.panelUnit dans la tête de chaque page.
$twig = new \Twig\Environment(new \Twig\Loader\ArrayLoader(['t' => '{{ u|unit }}', 'head' => file_get_contents("$root/views/page_components/shop_context_head.twig")]), ['autoescape' => 'html']);
$twig->addExtension(new \App\User\Core\AppExtension([]));
$check($twig->render('t', ['u' => 'szt.', 'unitLabels' => $fr]) === 'pièces', 'Twig : szt.|unit → pièces');
$check($twig->render('t', ['u' => 'kg', 'unitLabels' => $fr]) === 'kg', 'Twig : kg|unit → kg');
$head = $twig->render('head', ['unitLabels' => $fr, 'shopContext' => null]);
$check(str_contains($head, 'window.panelUnit = function') && str_contains($head, '"szt"'), 'La tête de page définit window.panelUnit');
$check(!str_contains($head, '</script><'), 'Une seule balise script, bien fermée') ;
foreach (['base.twig', 'mobile_base.twig', 'franchise_print.twig'] as $layout) {
    $check(str_contains(file_get_contents("$root/views/layouts/$layout"), "page_components/shop_context_head.twig"), "$layout charge la tête commune");
}
$check(str_contains(file_get_contents("$root/views/page_components/header.view.php"), '$shopContextHead'), 'Les anciennes pages PHP aussi');
$check(str_contains(file_get_contents("$root/core/Controller.php"), "UnitLabel::labels("), 'Le contrôleur calcule les libellés');

// 3. Plus aucune unité de TF Buddy affichée brute.
$views = array_merge(glob("$root/views/**/*.twig") ?: [], glob("$root/views/*/*/*.twig") ?: [], glob("$root/views/*/*/*.php") ?: [], glob("$root/views/*/*.php") ?: [], glob("$root/views/*/*.twig") ?: []);
foreach (array_unique($views) as $file) {
    $src = file_get_contents($file);
    $rel = substr($file, strlen($root) + 1);
    $check(!preg_match('~getUnitName\(\)\s*\}\}~', $src), "$rel : getUnitName() affiché sans |unit");
    // Un attribut data-… garde l'écriture de TF Buddy : c'est ce qui repart à TF Buddy, pas ce qu'on lit.
    $check(!preg_match('~(?<!=")<\?=\s*\$\w+->getUnitName\(\)\s*\?>~', $src), "$rel : getUnitName() affiché sans UnitLabel");
    $check(!preg_match('~\$\{\s*\w+\.unit_name\s*\}~', $src), "$rel : \${x.unit_name} affiché sans panelUnit");
    $check(!preg_match('~[\s(]zł\b~u', preg_replace('~\{#.*?#\}~s', '', $src)), "$rel : montant en zł");
}

// 4. Chaque page trouve ses textes en français (et dans les 4 autres langues).
$pages = ['franchise/schedule.twig' => 'franchise', 'product/availability_period/overview.twig' => 'product', 'client/b2c-create.twig' => 'client',
    'email/template/invoice.twig' => 'email', 'communication/meeting_schedule.twig' => 'communication'];
foreach ($pages as $view => $module) {
    preg_match_all('~translations(?:\.([A-Za-z_]\w*)|\[[\'"]([^\'"$]+)[\'"]\])~', file_get_contents("$root/views/$view"), $m);
    $keys = array_unique(array_filter(array_merge($m[1], $m[2])));
    foreach ($langs as $l) {
        $known = $lang($l, $module) + $lang($l, 'page_components');
        $missing = array_values(array_diff($keys, array_keys($known)));
        $check($missing === [], "$view ($l) : textes absents " . implode(', ', $missing));
    }
}
preg_match_all('~\bT\.(\w+)\s*\?\?~', file_get_contents("$root/views/pwa/schedule/index.twig"), $m);
foreach ($langs as $l) {
    $missing = array_values(array_diff(array_unique($m[1]), array_keys($lang($l, 'pwa') + $lang($l, 'page_components'))));
    $check($missing === [], "Planning téléphone ($l) : textes absents " . implode(', ', $missing));
}
foreach (['billing_session_failed', 'billing_portal_failed', 'royalty_session_missing', 'material_order_create_failed', 'sales_anomalies_load_failed',
    'sales_anomaly_not_found', 'sales_corrections_load_failed', 'sales_correction_state_failed', 'sales_correction_not_found', 'vat_number_invalid'] as $key) {
    foreach ($langs as $l) $check(isset($lang($l, 'messages')[$key]), "messages ($l) : $key");
}

// 5. Plus de polonais écrit en dur dans les messages du serveur, ni dans l'ancienne page des employés.
foreach (['controllers/Billing/BillingController.php', 'controllers/Royalty/RoyaltyController.php', 'controllers/Sale/SalesAnomalyController.php',
    'controllers/Sale/SalesCorrectionController.php', 'controllers/B2B/ClientController.php', 'services/Order/MaterialOrderService.php'] as $file) {
    foreach (file("$root/$file") as $n => $line) {
        if (preg_match('~^\s*(//|\*|/\*|#)~', $line)) continue;
        $code = preg_replace('~\s//.*$~', '', $line);
        $check(!preg_match('~[\'"][^\'"]*[ąćęłńśźżĄĆĘŁŃŚŹŻ][^\'"]*[\'"]~u', $code) && !str_contains($code, "'Niepoprawny"), "$file:" . ($n + 1) . ' : texte polonais');
    }
}
$old = preg_replace('~<script\b.*?</script>~s', '', file_get_contents("$root/views/employee/manage.view.php"));
foreach (['Wszyscy pracownicy', 'Aktywni', 'Szukaj pracownika', 'Sortuj wg', 'Brak pracowników', 'Imię, nazwisko'] as $pl) {
    $check(!str_contains($old, $pl), "Ancienne page des employés : « $pl » en dur");
}
foreach (['order/order.view.php', 'order/new.view.php', 'sale/transaction.view.php', 'product/manage.view.php'] as $view) {
    $src = file_get_contents("$root/views/$view");
    $check(!str_contains($src, 'Coś poszło nie tak') && !str_contains($src, 'Kliknij, by wybrać') && !str_contains($src, 'Błąd pobierania'), "$view : texte polonais en dur");
}

echo "PASS: Panel en français — unités traduites, textes de chaque page, plus de polonais en dur\n";
