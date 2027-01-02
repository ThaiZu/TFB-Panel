<?php
declare(strict_types=1);

/** L'icône « Programme » de la barre du haut : la date de la dernière mise à jour, au survol. */

$root = dirname(__DIR__, 2);
// Le vendor complet n'est présent qu'après un composer install (le déploiement le refait).
$twigPret = is_readable($root . '/public/vendor/autoload.php') && is_readable($root . '/public/vendor/twig/twig/src/Environment.php');
if ($twigPret) { require $root . '/public/vendor/autoload.php'; }
require_once $root . '/core/timezone.php';
require_once $root . '/core/version.php';

$n = 0;
$check = static function (bool $ok, string $quoi) use (&$n): void { $n++; if (!$ok) throw new RuntimeException($quoi); };

// 1. La source de la date : config/version.json d'abord, la date de core/init.php en repli.
$dir = sys_get_temp_dir() . '/panel-version-' . bin2hex(random_bytes(6));
mkdir($dir . '/config', 0700, true);
mkdir($dir . '/core', 0700, true);
touch($dir . '/core/init.php', 1700000000);

$check(panelDerniereMiseAJour($dir) === 1700000000, 'Sans fichier de version, on retombe sur la date de core/init.php');

file_put_contents($dir . '/config/version.json', json_encode(['commit' => 'abc1234', 'deployed_at' => '2027-01-02T10:32:15Z']));
$check(panelDerniereMiseAJour($dir) === 1798885935, 'Le fichier de version donne l’heure de la livraison');

file_put_contents($dir . '/config/version.json', '{ pas du json');
$check(panelDerniereMiseAJour($dir) === 1700000000, 'Un fichier illisible ne casse rien : on repasse au repli');

file_put_contents($dir . '/config/version.json', json_encode(['deployed_at' => 'Mars/Olympus']));
$check(panelDerniereMiseAJour($dir) === 1700000000, 'Une date impossible ne casse rien non plus');

unlink($dir . '/core/init.php'); unlink($dir . '/config/version.json');
$check(panelDerniereMiseAJour($dir) === null, 'Sans rien de lisible, pas d’heure plutôt qu’une fausse');
$check(panelDerniereMiseAJourTexte($dir) === null, 'Pas de texte non plus');
rmdir($dir . '/core'); rmdir($dir . '/config'); rmdir($dir);

// 2. Le format montré : jour/mois/année, comme partout dans le Panel.
$check((bool) preg_match('~^\d{2}/\d{2}/\d{4} à \d{2}:\d{2}$~u', (string) panelDerniereMiseAJourTexte($root)), 'La date se lit au format belge');

// 3. La barre du haut : l'icône paraît avec une date, et se tait sans.
if (!$twigPret) { fwrite(STDOUT, "Programme icon: Twig absent, le gabarit n'est pas rendu ici\n"); }
else {
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/views'), ['autoescape' => 'html']);
foreach (['fr', 'nl', 'en', 'it', 'pl'] as $lang) {
    $libelles = json_decode(file_get_contents("$root/public/resources/lang/page/$lang/page_components.json"), true, 512, JSON_THROW_ON_ERROR);
    $check(trim($libelles['pdb_s_program'] ?? '') !== '' && trim($libelles['pdb_s_updated'] ?? '') !== '', "Libellés manquants en $lang");

    $contexte = ['root' => '/panel', 'appMode' => 'panel', 'translations' => $libelles,
        'user' => ['displayName' => 'Anna', 'role' => 'x', 'idShop' => 2], 'shopContext' => ['shop_name' => 'Corbais', 'is_supervisor' => false]];

    $sans = $twig->render('page_components/dashboard_topbar.twig', $contexte);
    $check(!str_contains($sans, 'pdb-state-info'), "Sans date, pas d’icône ($lang)");

    $avec = $twig->render('page_components/dashboard_topbar.twig', $contexte + ['panelUpdatedAt' => '02/01/2027 à 11:35']);
    $check(str_contains($avec, 'pdb-state-info'), "L’icône paraît quand la date est connue ($lang)");
    $check(str_contains($avec, $libelles['pdb_s_program']), "Le nom « Programme » est dans l’infobulle ($lang)");
    $check(str_contains($avec, '02/01/2027 à 11:35'), "La date est dans l’infobulle ($lang)");
    $check(substr_count($avec, 'pdb-tip') === 4, "Quatre infobulles : les trois états et le programme ($lang)");
}

}

// 4. La feuille de style habille la pastille sans qu'elle soit un lien.
$css = file_get_contents($root . '/public/assets/css/franchise-ui/dashboard-shell.css');
$check(str_contains($css, '.pdb .pdb-states :is(a,.pdb-state-info){position:relative'), 'La pastille partage la boîte des trois autres');
$check(str_contains($css, '.pdb .pdb-states :is(a,.pdb-state-info):is(:hover,:focus-visible) .pdb-tip{'), 'L’infobulle s’ouvre au survol et au clavier');

// 5. Les deux déploiements écrivent le fichier de version.
foreach (['deploy-production.yml', 'deploy-test.yml'] as $flux) {
    $y = file_get_contents($root . '/.github/workflows/' . $flux);
    $check(str_contains($y, 'config/version.json'), "$flux doit écrire le fichier de version");
    $check(strpos($y, 'config/version.json') < strpos($y, 'Deploy Panel code'), "$flux doit l’écrire avant d’envoyer le code");
}
$check(str_contains(file_get_contents($root . '/.gitignore'), 'config/version.json'), 'Le fichier de version ne se commite pas');

fwrite(STDOUT, "Programme icon: $n checks passed\n");
