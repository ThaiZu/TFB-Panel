<?php
declare(strict_types=1);

/** L'heure du Panel : tous les date() du serveur suivent le magasin, pas le php.ini (core/timezone.php). */

$root = dirname(__DIR__, 2);

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

// Le serveur tourne en UTC : c'est le cas que le réglage doit rattraper.
date_default_timezone_set('UTC');
unset($_ENV['APP_TIMEZONE']);
putenv('APP_TIMEZONE');

require_once $root . '/core/timezone.php';

$check(date_default_timezone_get() === 'Europe/Brussels', 'Le fuseau du Panel est celui du magasin');

$magasin = new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels'));
$check(date('H:i') === $magasin->format('H:i'), 'date() donne l’heure du magasin — ' . date('H:i') . ' face à ' . $magasin->format('H:i'));
$check(date('Y-m-d') === $magasin->format('Y-m-d'), 'date() donne la journée du magasin — après minuit, « aujourd’hui » reste le bon jour');

// La coupure des comparaisons avec le même jour d'avant (services/ShopDashboard/day_figures.php) part de cette heure-là.
$coupure = 3600 * (int) date('G') + 60 * (int) date('i') + 59;
$attendue = 3600 * (int) $magasin->format('G') + 60 * (int) $magasin->format('i') + 59;
$check($coupure === $attendue, 'La coupure du duel suit l’heure du magasin — ' . $coupure . ' face à ' . $attendue);

// Un serveur hors Belgique se règle par l'environnement ; un fuseau inconnu revient à Bruxelles.
putenv('APP_TIMEZONE=Europe/Warsaw');
$check(appFuseauHoraire() === 'Europe/Warsaw', 'APP_TIMEZONE règle le fuseau du serveur');
putenv('APP_TIMEZONE=Mars/Olympus');
$check(appFuseauHoraire() === 'Europe/Brussels', 'Un fuseau inconnu revient au magasin');
putenv('APP_TIMEZONE=');
$check(appFuseauHoraire() === 'Europe/Brussels', 'Sans réglage, le magasin');

fwrite(STDOUT, "Panel clock: $checks checks passed\n");
