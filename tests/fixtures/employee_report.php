<?php
/** The report page of a person in the real layout. Run: php employee_report.php seller|baker fr|nl|en|it|pl overview|report|show */
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
foreach (['core/functions.php', 'core/UnitLabel.php', 'core/Twig/AppExtension.php', 'models/EmployeeModel.php'] as $file) require_once $root . '/' . $file;
[, $who, $lang, $view] = $argv + [1 => 'seller', 2 => 'fr', 3 => 'report'];
$texts = static fn (string $module): array => json_decode(file_get_contents("$root/public/resources/lang/page/$lang/$module.json"), true, 512, JSON_THROW_ON_ERROR);
$translations = array_merge($texts('page_components'), $texts('employee'));
$employee = new App\User\Models\EmployeeModel($who === 'seller'
    ? ['id' => 7, 'id_shop' => 2, 'name' => 'Camille', 'surname' => 'Renard <b>', 'display_name' => 'Camille R. <b>', 'phone' => '0470123456', 'phone_e164' => null, 'pin_set' => false, 'login' => 'r_cam', 'lang_code' => 'fr',
        'soft_delete' => 0, 'money_per_hour' => '19.50', 'employment_type' => 'employment_contract', 'workstations' => [['id' => 1, 'name' => 'Vente']], 'positions' => [['id' => 3, 'name' => 'Opérateur Vente', 'level_id' => 2, 'level_name' => 'Équipier confirmé', 'description' => '', 'level_description' => '', 'level_order' => 2]]]
    : ['id' => 8, 'id_shop' => 2, 'name' => 'Noé', 'surname' => 'Lambert', 'display_name' => 'Noé L.', 'phone' => '+32470123456', 'phone_e164' => '+32470123456', 'pin_set' => true, 'login' => 'l_noe', 'lang_code' => 'fr',
        'soft_delete' => 0, 'money_per_hour' => '21.00', 'workstations' => [['id' => 2, 'name' => 'Production Boulangerie']]]);
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/views'), ['autoescape' => 'html']);
$twig->addExtension(new App\User\Core\AppExtension([]));
$shop = new class { public function getName(): string { return 'Magasin test'; } };
echo $twig->render("employee/$view.twig", ['root' => '/panel', 'appMode' => 'panel', 'dashboardShell' => true, 'lang_code' => $lang, 'translations' => $translations, 'unitLabels' => [], 'currency_symbol' => '€',
    'user' => ['displayName' => 'Test', 'role' => '', 'idShop' => 2], 'shopContext' => ['shop_name' => 'Magasin test', 'is_supervisor' => false], 'shellAssetVersions' => array_fill_keys(['operations', 'dashboardCss', 'dashboardJs'], 'test'),
    'employee' => $employee, 'employees' => [$employee], 'workstations' => [], 'shop' => $shop, 'last_day' => '2026-12-29', 'csrf' => str_repeat('a', 64), 'asset_version' => 'test']);
