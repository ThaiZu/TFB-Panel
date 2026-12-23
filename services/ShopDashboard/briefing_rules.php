<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;

/*
 * The Monday briefing: its rules, ported unchanged from the shop dashboard (consultant_BO: panel/src/briefing.php).
 * No access to TF Buddy here; briefing.php reads the figures.
 */

const BRF_MOIS = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const BRF_SANS_NOM = 'Vendeuse';

/** The closed week that contains the date, else the last closed one, and the week that follows. */
function brfSemaine(string $date, string $aujourdhui): array
{
    $d = new DateTimeImmutable($date);
    $lundi = $d->modify('-' . ((int) $d->format('N') - 1) . ' days');
    // close = son dimanche est strictement avant aujourd'hui
    if ($lundi->modify('+6 days')->format('Y-m-d') >= $aujourdhui) {
        $lundi = $lundi->modify('-7 days');
    }
    $fiche = static fn (DateTimeImmutable $l): array => [
        'du' => $l->format('Y-m-d'),
        'au' => $l->modify('+6 days')->format('Y-m-d'),
        'iso' => $l->format('o-\WW'),
    ];
    return $fiche($lundi) + ['suivante' => $fiche($lundi->modify('+7 days'))];
}

/** The Mondays of the last twelve closed weeks, the latest first. */
function brfSemainesPermises(string $aujourdhui): array
{
    $l = new DateTimeImmutable(brfSemaine($aujourdhui, $aujourdhui)['du']);
    $out = [];
    for ($i = 0; $i < 12; $i++) {
        $out[] = $l->modify('-' . (7 * $i) . ' days')->format('Y-m-d');
    }
    return $out;
}

/** Null without a year earlier for the last week; « oui » when it and most of the comparable weeks are above. */
function brfReponseTrafic(array $semaines): ?string
{
    $derniere = end($semaines);
    if (!is_array($derniere) || $derniere['n1'] === null) {
        return null;
    }
    $avecN1 = array_filter($semaines, static fn ($s) => $s['n1'] !== null);
    $dessus = count(array_filter($avecN1, static fn ($s) => $s['tickets'] > $s['n1']));
    $derniereOk = $derniere['tickets'] > $derniere['n1'];
    $majorite = $dessus * 2 > count($avecN1);
    if ($derniereOk && $majorite) {
        return 'oui';
    }
    return ($derniereOk || $majorite) ? 'presque' : 'pas_encore';
}

/** Lines per ticket against the target, margin against the week before; an unknown margin does not count against the team. */
function brfReponseVendeuses(?float $articles, ?float $objectif, ?float $marge, ?float $margeAvant): ?string
{
    if ($articles === null) {
        return null;
    }
    $artOk = $objectif === null || $articles >= $objectif;
    $margeOk = $marge === null || $margeAvant === null || $marge >= $margeAvant;
    if ($artOk && $margeOk) {
        return 'oui';
    }
    return ($artOk || $margeOk) ? 'presque' : 'pas_encore';
}

/** « 0,12 article »: French comma, singular under 2. */
function brfEcartArticles(float $v): string
{
    return number_format($v, 2, ',', '') . ($v < 2 ? ' article' : ' articles');
}

/** The sellers of the week: twenty tickets at least, by lines per ticket; the word said to each one and its tone. */
function brfVendeuses(array $jours, array $prenoms, ?float $objectif, ?float $margeMagasin): array
{
    $somme = [];
    foreach ($jours as $jour) {
        foreach ($jour as $id => $e) {
            $s = &$somme[$id];
            $s = $s ?? ['t' => 0, 'l' => 0, 'vCH' => 0.0, 'cC' => 0.0];
            $s['t'] += (int) ($e['t'] ?? 0);
            $s['l'] += (int) ($e['l'] ?? 0);
            $s['vCH'] += (float) ($e['vCH'] ?? 0);
            $s['cC'] += (float) ($e['cC'] ?? 0);
            unset($s);
        }
    }
    $lignes = [];
    foreach ($somme as $id => $s) {
        if ($s['t'] < 20) {
            continue;
        }
        $lignes[] = [
            'id' => $id,
            'prenom' => (string) ($prenoms[$id]['prenom'] ?? ''),
            'tickets' => $s['t'],
            'articles' => round($s['l'] / $s['t'], 2),
            'marge' => $s['vCH'] > 0 ? round(100 * ($s['vCH'] - $s['cC']) / $s['vCH'], 1) : null,
            'mot' => '',
            'ton' => 'neutre',
        ];
    }
    // articles décroissants ; à égalité la meilleure marge, une marge inconnue passe après une connue
    usort($lignes, static function (array $a, array $b): int {
        return [$b['articles'], $b['marge'] ?? -INF] <=> [$a['articles'], $a['marge'] ?? -INF];
    });
    $top = null;
    foreach ($lignes as $i => $l) {
        if ($l['tickets'] >= 100) {
            $top = $i;
            break;
        }
    }
    foreach ($lignes as $i => &$l) {
        $belle = $l['marge'] !== null && ($margeMagasin === null || $l['marge'] >= $margeMagasin);
        if ($i === $top) {
            [$l['mot'], $l['ton']] = ['Top de la semaine', 'ok'];
        } elseif ($objectif !== null && $l['articles'] >= $objectif) {
            [$l['mot'], $l['ton']] = ['Objectif atteint', 'ok'];
        } elseif (!empty($prenoms[$l['id']]['nouvelle'])) {
            $l['mot'] = 'Bienvenue !';
        } elseif ($objectif === null) {
            [$l['mot'], $l['ton']] = $belle ? ['Belle marge !', 'or'] : ['', 'neutre'];
        } elseif ($belle) {
            [$l['mot'], $l['ton']] = ['Belle marge, encore ' . brfEcartArticles($objectif - $l['articles']) . ' !', 'or'];
        } elseif ($l['marge'] !== null) {
            [$l['mot'], $l['ton']] = ['Proposer les produits ci-dessous', 'or'];
        } else {
            [$l['mot'], $l['ton']] = ['Encore ' . brfEcartArticles($objectif - $l['articles']) . ' !', 'or'];
        }
    }
    unset($l);
    return $lignes;
}

/** The products with the best margin of each family, the families by takings. */
function brfTopMarge(array $categories, int $n = 2): array
{
    $familles = [];
    foreach ($categories as $c) {
        $f = explode(' · ', (string) ($c['groupe'] ?? ''))[0];
        $familles[$f] ??= ['ca' => 0.0, 'produits' => []];
        foreach ($c['produits'] ?? [] as $p) {
            $vH = (float) ($p['vH'] ?? 0);
            $familles[$f]['ca'] += $vH;
            if ($vH > 0 && isset($p['mH'])) {
                $familles[$f]['produits'][] = ['nom' => (string) $p['nom'], 'marge' => round(100 * (float) $p['mH'] / $vH, 1)];
            }
        }
    }
    uasort($familles, static fn (array $a, array $b): int => $b['ca'] <=> $a['ca']);
    $out = [];
    foreach ($familles as $f => $d) {
        if ($d['produits'] === []) {
            continue;
        }
        usort($d['produits'], static fn (array $a, array $b): int => $b['marge'] <=> $a['marge']);
        $out[$f] = array_slice($d['produits'], 0, $n);
    }
    return $out;
}

/** The word of the week: the good news, the top seller, the target that begins. */
function brfMot(array $faits): array
{
    $bonnes = [];
    if (($faits['trafic'] ?? null) === 'oui') {
        $bonnes[] = 'plus de clients que l’an passé';
    }
    if (($faits['clients'] ?? null) === 'oui') {
        $bonnes[] = 'des clients contents';
    }
    if (($faits['objectifPct'] ?? null) !== null && $faits['objectifPct'] >= 100) {
        $bonnes[] = 'l’objectif atteint';
    }
    if ($bonnes === []) {
        $titre = 'Nouvelle semaine, nouveaux défis !';
    } else {
        $fin = array_pop($bonnes);
        $titre = 'Bravo l’équipe : ' . ($bonnes === [] ? $fin : implode(', ', $bonnes) . ' et ' . $fin) . ' !';
    }
    $morceaux = [];
    if (!empty($faits['top'])) {
        $t = $faits['top'];
        $morceaux[] = 'Top vendeuse de la semaine : ' . $t['prenom'] . ', ' . brfEcartArticles((float) $t['articles'])
            . ' par ticket' . (($t['marge'] ?? null) !== null ? ' et ' . brfPct((float) $t['marge'], 0) . ' de marge' : '') . '.';
    }
    if (($faits['objectifSuivant'] ?? null) !== null) {
        $morceaux[] = 'Cette semaine, on vise ' . brfEuros((float) $faits['objectifSuivant']) . '.';
    }
    return ['titre' => $titre, 'detail' => implode(' ', $morceaux)];
}

/** « 8 900 € » */
function brfEuros(float $v): string
{
    return number_format($v, 0, ',', "\u{00A0}") . ' €';
}

/** « 2,0 % » */
function brfPct(float $v, int $dec = 1): string
{
    return number_format($v, $dec, ',', "\u{00A0}") . ' %';
}

/** 1. The clients served in the week and the seven before, against the same weeks a year earlier. */
function brfPartieTrafic(array $ventes): array
{
    $semaines = [];
    foreach ($ventes['periodes'] as $p) {
        $semaines[] = ['iso' => (new DateTimeImmutable((string) $p['du']))->format('o-\WW'), 'tickets' => (int) $p['tickets'],
            'n1' => is_array($p['n1'] ?? null) ? (int) $p['n1']['tickets'] : null];
    }
    $der = end($semaines);
    $avec = array_filter($semaines, static fn ($s) => $s['n1'] !== null);
    $ecart = $der['n1'] === null ? null : $der['tickets'] - $der['n1'];
    return ['reponse' => brfReponseTrafic($semaines), 'tickets' => $der['tickets'], 'n1' => $der['n1'],
        'ecartPct' => $der['n1'] !== null && $der['n1'] > 0 ? round(100 * $ecart / $der['n1'], 1) : null, 'ecart' => $ecart,
        'semaines' => $semaines, 'auDessus' => count(array_filter($avec, static fn ($s) => $s['tickets'] > $s['n1'])), 'sur' => count($avec)]
        + ($der['n1'] === null ? ['n1Motif' => (string) ($ventes['n1Motif'] ?? 'pas d’an passé à comparer')] : []);
}

/** The first name of a seller; « Vendeuse » when nobody names it, never a number. */
function brfPrenomDe(string $nom, int $id): string
{
    $nom = trim($nom);
    if ($nom === '' || $nom === 'Employé ' . $id) { return BRF_SANS_NOM; }
    return (string) preg_split('/\s+/u', $nom)[0];
}
