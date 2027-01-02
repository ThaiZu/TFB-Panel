<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * « Fréquentation » : l'affluence d'une longue période, heure par heure et jour de semaine par jour de semaine,
 * et l'effectif qu'elle demande face à celui qui était en poste.
 *
 * Les heures viennent de dayHours() (readings.php), donc de la même lecture que « La journée » et « Le mois » :
 * /shops/{id}/statistics/daily-summary?date=&through=&dashboard=hours, découpée par mois et gardée en cache.
 * Rien n'est demandé de plus à TF Buddy.
 */

/** Le plus loin qu'une période puisse remonter, comme l'export des ventes. */
const FQ_AGE_MAX = 400;

/** Clients qu'une personne sert en une heure, quand la demande n'en propose pas. */
const FQ_CADENCE = 18;

const FQ_JOURS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

/**
 * L'affluence moyenne par jour de semaine et par heure.
 *
 * Le diviseur d'un jour de semaine est le nombre de dates de ce jour où le magasin a vendu, pas le nombre de dates
 * lues : un lundi de fermeture ne doit pas diviser par deux la moyenne des autres lundis. Une heure qui n'apparaît
 * aucun jour n'a pas de case : le magasin n'était pas ouvert à cette heure-là.
 *
 * L'effectif (`poste`, employee_qty de TF Buddy) est null quand aucune des dates ne le donne pour ce créneau ;
 * l'écart l'est alors aussi, au lieu de faire croire à un manque.
 *
 * @param array<string, list<array{h:int,tickets:int,ca:float,poste:int}>> $parJour  date (Y-m-d) => lignes de dayHours()
 * @param int $cadence  clients qu'une personne sert en une heure
 * @return array{heures:list<int>, jours:list<array{j:int,nom:string,dates:int}>, cases:list<array>, total:array}
 */
function fqSemaine(array $parJour, int $cadence): array
{
    $cadence = max(1, $cadence);
    $dates = $sommes = $heures = [];
    foreach ($parJour as $date => $lignes) {
        if (!is_array($lignes) || $lignes === []) { continue; }   // jour fermé ou non lu : il ne divise rien
        $j = (int) date('N', (int) strtotime($date . ' 12:00:00'));
        $dates[$j] = ($dates[$j] ?? 0) + 1;
        foreach ($lignes as $l) {
            $h = (int) ($l['h'] ?? -1);
            if ($h < 0 || $h > 23) { continue; }
            $heures[$h] = true;
            $c = &$sommes[$j][$h];
            $c ??= ['tickets' => 0, 'ca' => 0.0, 'poste' => 0, 'posteJours' => 0];
            $c['tickets'] += (int) ($l['tickets'] ?? 0);
            $c['ca'] += (float) ($l['ca'] ?? 0);
            $p = $l['poste'] ?? null;
            if (is_numeric($p) && (int) $p > 0) { $c['poste'] += (int) $p; $c['posteJours']++; }
            unset($c);
        }
    }
    ksort($heures);
    $cases = [];
    $totClients = 0.0; $totCa = 0.0;
    foreach ($sommes as $j => $parHeure) {
        $n = $dates[$j] ?? 0;
        if ($n <= 0) { continue; }
        foreach ($parHeure as $h => $c) {
            $clients = round($c['tickets'] / $n, 1);
            $ca = round($c['ca'] / $n, 2);
            // L'effectif se moyenne sur les seules dates qui le donnent : une date muette ne vaut pas zéro personne.
            $poste = $c['posteJours'] > 0 ? round($c['poste'] / $c['posteJours'], 1) : null;
            $conseil = $clients > 0 ? max(1, (int) ceil($clients / $cadence)) : 0;
            $cases[] = ['j' => $j, 'h' => $h, 'n' => $n, 'clients' => $clients, 'ca' => $ca,
                'panier' => $clients > 0 ? round($ca / $clients, 2) : null,
                'poste' => $poste, 'conseil' => $conseil,
                'ecart' => $poste === null ? null : $conseil - (int) round($poste)];
            $totClients += $clients; $totCa += $ca;
        }
    }
    usort($cases, static fn ($a, $b) => [$a['j'], $a['h']] <=> [$b['j'], $b['h']]);
    $jours = [];
    foreach (FQ_JOURS as $j => $nom) {
        if (($dates[$j] ?? 0) > 0) { $jours[] = ['j' => $j, 'nom' => $nom, 'dates' => $dates[$j]]; }
    }
    $manquent = array_values(array_filter($cases, static fn ($c) => $c['ecart'] !== null && $c['ecart'] > 0));
    $pleins = array_values(array_filter($cases, static fn ($c) => $c['clients'] > 0));
    $fort = $pleins ? array_reduce($pleins, static fn ($a, $b) => $a === null || $b['clients'] > $a['clients'] ? $b : $a) : null;
    $creux = $pleins ? array_reduce($pleins, static fn ($a, $b) => $a === null || $b['clients'] < $a['clients'] ? $b : $a) : null;
    return [
        'heures' => array_map('intval', array_keys($heures)),
        'jours' => $jours,
        'cases' => $cases,
        'total' => ['clients' => round($totClients, 1), 'ca' => round($totCa, 2), 'creneaux' => count($pleins),
            'manquent' => count($manquent), 'fort' => $fort, 'creux' => $creux],
    ];
}

/** La date demandée, ou null : un jour clos, pas plus vieux que FQ_AGE_MAX. */
function fqDate(mixed $v, string $aujourdhui): ?string
{
    if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { return null; }
    $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    if ($d === false || $d->format('Y-m-d') !== $v) { return null; }
    $hier = date('Y-m-d', (int) strtotime($aujourdhui . ' 12:00:00 -1 day'));
    $vieux = date('Y-m-d', (int) strtotime($aujourdhui . ' 12:00:00 -' . FQ_AGE_MAX . ' day'));
    return $v <= $hier && $v >= $vieux ? $v : null;
}

/**
 * GET /ventes/frequentation?shop=&du=&au=&cadence= — l'affluence de la période par jour de semaine et par heure,
 * avec l'effectif conseillé à la cadence demandée et celui qui était en poste.
 */
function ep_ventes_frequentation(int $shop): array
{
    $aujourdhui = date('Y-m-d');
    $du = fqDate($_GET['du'] ?? null, $aujourdhui);
    $au = fqDate($_GET['au'] ?? null, $aujourdhui);
    if ($du === null || $au === null || $du > $au) {
        http_response_code(422);
        return ['error' => 'période attendue : deux jours clos, du plus ancien au plus récent, sur les ' . FQ_AGE_MAX . ' derniers jours'];
    }
    $cadence = (int) ($_GET['cadence'] ?? FQ_CADENCE);
    if ($cadence < 1 || $cadence > 200) { $cadence = FQ_CADENCE; }
    $jours = daysBetween($du, $au);
    $lu = dayHours($shop, $jours, false);
    if ($lu === []) { return notRead('les heures de cette période'); }
    $out = fqSemaine($lu, $cadence);
    $out['du'] = $du; $out['au'] = $au; $out['cadence'] = $cadence;
    $out['joursLus'] = count($lu);
    $out['joursDemandes'] = count($jours);
    $out['nonLus'] = array_values(array_diff($jours, array_keys($lu)));
    $out['source'] = 'heures de TF Buddy (daily-summary, dashboard=hours), lues mois par mois et gardées en cache';
    return $out;
}

function freqRoute(string $method, string $path): ?array
{
    if ($method !== 'GET' || $path !== '/ventes/frequentation') { return null; }
    return ep_ventes_frequentation(ShopDashboard::shop());
}
