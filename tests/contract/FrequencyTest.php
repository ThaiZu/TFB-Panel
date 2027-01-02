<?php
/** « Fréquentation » : la moyenne par jour de semaine et par heure, et l'effectif qu'elle conseille. */
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

$root = dirname(__DIR__, 2);
require $root . '/services/ShopDashboard/frequency.php';
ini_set('display_errors', 'stderr');
$checks = 0;
set_error_handler(static function (int $level, string $text): bool { if (error_reporting() & $level) throw new \ErrorException($text); return false; });
$check = static function (bool $ok, string $what) use (&$checks): void { if (!$ok) throw new \LogicException('FAIL: ' . $what); $checks++; };
$case = static function (array $out, int $j, int $h): ?array {
    foreach ($out['cases'] as $c) { if ($c['j'] === $j && $c['h'] === $h) { return $c; } }
    return null;
};
$ligne = static fn (int $h, int $tickets, float $ca, ?int $poste = null): array =>
    ['h' => $h, 'tickets' => $tickets, 'ca' => $ca, 'poste' => $poste];

// 1. Deux lundis : la moyenne se fait sur les deux, heure par heure.
$out = fqSemaine([
    '2026-09-07' => [$ligne(8, 40, 400.0, 2), $ligne(12, 60, 600.0, 3)],
    '2026-09-14' => [$ligne(8, 30, 300.0, 2), $ligne(12, 50, 500.0, 3)],
], 18);
$check($case($out, 1, 8)['clients'] === 35.0, 'Moyenne des deux lundis à 8 h');
$check($case($out, 1, 12)['clients'] === 55.0, 'Moyenne des deux lundis à 12 h');
$check($case($out, 1, 8)['ca'] === 350.0, 'Le CA se moyenne comme les clients');
$check($case($out, 1, 8)['panier'] === 10.0, 'Le panier est le CA sur les clients');
$check($out['jours'] === [['j' => 1, 'nom' => 'Lundi', 'dates' => 2]], 'Un seul jour de semaine, deux dates');
$check($out['heures'] === [8, 12], 'Les heures vues, triées');

// 2. Un jour fermé ne divise pas : il n'entre pas au dénominateur.
$ferme = fqSemaine([
    '2026-09-07' => [$ligne(8, 40, 400.0, 2)],
    '2026-09-14' => [],
    '2026-09-21' => [$ligne(8, 30, 300.0, 2)],
], 18);
$check($ferme['jours'][0]['dates'] === 2, 'Le lundi fermé ne compte pas comme date');
$check($case($ferme, 1, 8)['clients'] === 35.0, 'La fermeture ne tire pas la moyenne vers le bas');

// 3. Une heure jamais ouverte n'a pas de case ; un jour de semaine absent non plus.
$check($case($out, 1, 15) === null, 'Pas de case pour une heure jamais vue');
$check($case($out, 6, 8) === null, 'Pas de case pour un jour de semaine jamais lu');

// 4. L'effectif conseillé : clients sur cadence, arrondi au-dessus, au moins une personne.
$check($case($out, 1, 12)['conseil'] === 4, '55 clients à 18 par personne : 4 personnes');
$check($case($out, 1, 8)['conseil'] === 2, '35 clients à 18 par personne : 2 personnes');
$petit = fqSemaine(['2026-09-07' => [$ligne(6, 3, 20.0, 1)]], 18);
$check($case($petit, 1, 6)['conseil'] === 1, 'Trois clients demandent quand même une personne');
$zero = fqSemaine(['2026-09-07' => [$ligne(6, 0, 0.0, 1)]], 18);
$check($case($zero, 1, 6)['conseil'] === 0, 'Aucun client ne demande personne');

// 5. L'écart : conseillé moins en poste.
$check($case($out, 1, 12)['poste'] === 3.0 && $case($out, 1, 12)['ecart'] === 1, 'Il manque une personne au pic de midi');
$check($case($out, 1, 8)['ecart'] === 0, 'À 8 h l effectif colle');
$trop = fqSemaine(['2026-09-07' => [$ligne(15, 5, 50.0, 3)]], 18);
$check($case($trop, 1, 15)['ecart'] === -2, 'Deux personnes de trop à 15 h');

// 6. Sans effectif connu, l'écart est null : on ne fait pas croire à un manque.
$muet = fqSemaine(['2026-09-07' => [$ligne(8, 40, 400.0, null), $ligne(12, 60, 600.0, 0)]], 18);
$check($case($muet, 1, 8)['poste'] === null && $case($muet, 1, 8)['ecart'] === null, 'Effectif absent : écart null');
$check($case($muet, 1, 12)['poste'] === null, 'Effectif à zéro : TF Buddy ne le donne pas, ce n est pas zéro personne');
$check($case($muet, 1, 12)['conseil'] === 4, 'Le conseil se calcule même sans effectif connu');

// 7. L'effectif se moyenne sur les seules dates qui le donnent.
$partiel = fqSemaine([
    '2026-09-07' => [$ligne(8, 40, 400.0, 2)],
    '2026-09-14' => [$ligne(8, 40, 400.0, null)],
], 18);
$check($case($partiel, 1, 8)['poste'] === 2.0, 'Une date muette ne vaut pas zéro personne');
$check($case($partiel, 1, 8)['clients'] === 40.0, 'Les clients se moyennent bien sur les deux dates');

// 8. Plusieurs jours de semaine, et les totaux.
$sem = fqSemaine([
    '2026-09-07' => [$ligne(8, 40, 400.0, 2)],
    '2026-09-08' => [$ligne(8, 20, 200.0, 2)],
    '2026-09-13' => [$ligne(8, 90, 900.0, 2)],
], 18);
$check(array_column($sem['jours'], 'j') === [1, 2, 7], 'Les jours de semaine sortent dans l ordre');
$check($sem['total']['fort']['j'] === 7 && $sem['total']['fort']['clients'] === 90.0, 'Le créneau le plus fort est le dimanche');
$check($sem['total']['creux']['j'] === 2, 'Le créneau le plus creux est le mardi');
$check($sem['total']['manquent'] === 2, 'Deux créneaux en manque : lundi et dimanche');
$check($sem['total']['creneaux'] === 3, 'Trois créneaux ouverts');

// 9. La cadence change le conseil, pas l'affluence.
$large = fqSemaine(['2026-09-07' => [$ligne(12, 60, 600.0, 3)]], 60);
$check($case($large, 1, 12)['conseil'] === 1 && $case($large, 1, 12)['clients'] === 60.0, 'Une cadence large demande moins de monde');
$check(fqSemaine(['2026-09-07' => [$ligne(12, 60, 600.0, 3)]], 0)['cases'][0]['conseil'] === 60, 'Une cadence nulle est ramenée à un client par personne');

// 10. Les dates acceptées : un jour clos, pas plus vieux que la limite.
$auj = '2026-12-31';
$check(fqDate('2026-12-30', $auj) === '2026-12-30', 'Hier est accepté');
$check(fqDate('2026-12-31', $auj) === null, "Aujourd'hui n est pas clos");
$check(fqDate('2027-01-05', $auj) === null, 'Un jour à venir est refusé');
$check(fqDate(date('Y-m-d', strtotime($auj . ' -' . FQ_AGE_MAX . ' day')), $auj) !== null, 'La limite d âge est atteignable');
$check(fqDate(date('Y-m-d', strtotime($auj . ' -' . (FQ_AGE_MAX + 1) . ' day')), $auj) === null, 'Plus vieux que la limite : refusé');
foreach (['', '31/12/2026', '2026-13-01', '2026-02-30', null, 42] as $mauvais) {
    $check(fqDate($mauvais, $auj) === null, 'Date mal formée refusée : ' . var_export($mauvais, true));
}

// 11. Une lecture vide ne casse rien.
$vide = fqSemaine([], 18);
$check($vide['cases'] === [] && $vide['jours'] === [] && $vide['total']['fort'] === null, 'Aucune lecture : tout est vide, rien ne casse');

echo "OK — $checks vérifications\n";
