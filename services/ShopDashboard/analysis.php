<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Ported from the shop dashboard (consultant_BO: consultant/src/analyse_produits.php, panel/src/dashboard_analyse.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** Les tranches de la période : [du, au, libellé], du plus ancien au plus récent. */
function apTranches(int $mois): array
{
    $out = [];
    if ($mois <= 6) {
        // Des SEMAINES pleines (lundi → dimanche), la dernière coupée à aujourd'hui.
        $lundi = strtotime('monday this week');
        $n = (int) ceil($mois * 30.5 / 7);
        for ($i = $n - 1; $i >= 0; $i--) {
            $du = date('Y-m-d', strtotime("-$i week", $lundi));
            $au = min(date('Y-m-d', strtotime($du . ' +6 days')), date('Y-m-d'));
            $out[] = [$du, $au, 'S' . date('W', strtotime($du))];
        }
    } else {
        for ($i = 11; $i >= 0; $i--) {
            $t = strtotime(date('Y-m-01') . " -$i month");
            $du = date('Y-m-01', $t);
            $au = min(date('Y-m-t', $t), date('Y-m-d'));
            $out[] = [$du, $au, strftime_fr($t, 'M')];
        }
    }
    return $out;
}

/**
 * Condense une réponse product-category-groups : pid → [nom, cat, qté, CA, coût incomplet, taux de TVA lu].
 * Le coût incomplet : 1 quand TF Buddy marque le coût de la recette incomplet
 * (`margin_status` COST_INCOMPLETE ou `cost_unknown`), 0 quand il le dit complet, null quand la ligne n'en dit rien.
 * Le taux de TVA lu : celui que les lignes vendues du produit laissent lire
 * (tvaTauxLigne : `sales_net` sur `sales_value`, ÷ (1 + t) ou × (1 − t) de 6, 12 ou 21 %), null si une ligne ne dit rien
 * ou si deux lignes ne disent pas le même. Il ne sert que pour un produit dont le catalogue ne donne pas le taux ;
 * `sales_net` lui-même n'est pas gardé (TF Buddy l'écrit « TTC × taux » : il n'est jamais le CA HT).
 */
function apCondense(array $r): array
{
    $p = []; $tva = [];   // $tva : pid → le taux lu, false dès qu'une ligne vendue ne dit rien ou dit autre chose
    foreach (analyseListe($r) as $l) {
        $pid = (int) ($l['product_id'] ?? 0);
        if ($pid <= 0) { continue; }
        if (!isset($p[$pid])) {
            $p[$pid] = [trim((string) ($l['product_name'] ?? ('Produit ' . $pid))),
                trim((string) ($l['category_name'] ?? '')), 0.0, 0.0, null, null];
        }
        $p[$pid][2] += (float) ($l['sold_qty'] ?? 0);
        $ttc = (float) ($l['sales_value'] ?? ($l['total_earning'] ?? 0));
        $p[$pid][3] += $ttc;
        if ($ttc != 0.0 && ($tva[$pid] ?? null) !== false) {
            $t = is_numeric($l['sales_net'] ?? null) ? tvaTauxLigne($ttc, (float) $l['sales_net']) : null;
            $tva[$pid] = $t === null || (isset($tva[$pid]) && $tva[$pid] !== $t) ? false : $t;
        }
        $statut = strtoupper(trim((string) ($l['margin_status'] ?? '')));
        if ($statut === 'COST_INCOMPLETE' || !empty($l['cost_unknown'])) { $p[$pid][4] = 1; }
        elseif (($statut !== '' || array_key_exists('cost_unknown', $l)) && $p[$pid][4] === null) { $p[$pid][4] = 0; }
    }
    foreach ($tva as $pid => $t) { if ($t !== false) { $p[$pid][5] = $t; } }
    return $p;
}

/**
 * Le taux de TVA que les lignes de ventes laissent lire pour chaque produit, d'après les tranches lues (apTranches2 avec
 * le statut) : pid → %. Les tranches qui en disent quelque chose doivent dire le même ; sinon le produit n'y est pas
 *.
 * @param array<int,?array> $tranches
 */
function apTauxLus(array $tranches): array
{
    $taux = [];
    foreach ($tranches as $p) {
        if (!is_array($p)) { continue; }
        foreach ($p as $pid => $x) {
            if (!isset($x[5]) || !is_numeric($x[5])) { continue; }
            $pid = (int) $pid; $t = (float) $x[5];
            $taux[$pid] = isset($taux[$pid]) && $taux[$pid] !== $t ? false : $t;
        }
    }
    return array_filter($taux, static fn ($t) => $t !== false);
}

/**
 * Les coûts de recette que TF Buddy dit incomplets, d'après les tranches lues (apTranches2 avec le statut) : pid → true.
 * La tranche la plus récente qui en dit quelque chose l'emporte.
 * @param array<int,?array> $tranches  du plus ancien au plus récent
 */
function apCoutsIncomplets(array $tranches): array
{
    $etat = [];
    foreach ($tranches as $p) {
        if (!is_array($p)) { continue; }
        foreach ($p as $pid => $x) { if (isset($x[4])) { $etat[(int) $pid] = (int) $x[4] === 1; } }
    }
    return array_filter($etat);
}

/**
 * Les pièces commandées d'une période : pid → pièces des commandes clients remises entre les deux jours. Une commande
 * compte le jour de son retrait, comme Production › Ventes et commandes ; les annulées et celles qui ne sont pas
 * retirées sortent. Les quantités sont celles des lignes, dans la même unité que `sold_qty` des ventes : deux
 * demi-tartes font deux pièces. Null quand TF Buddy ne répond pas. Aucun nom de client n'est gardé.
 */
function apCommandes(int $shop, string $du, string $au): ?array
{
    $chemin = '/shops/' . $shop . '/client-orders?' . http_build_query(['date_from' => $du, 'date_to' => $au, 'include' => 'products']);
    $garde = ReadingStore::get('analyse-commandes|' . $chemin, readingAge($au));
    if ($garde !== null) { return $garde; }
    $r = pclTf('GET', $chemin, null, 40);
    if ($r['code'] !== 200 && !pcoAucuneCommande($r['code'], $r['corps'])) { return null; }
    $out = []; $maintenant = cmdEtatMaintenant();
    foreach ($r['code'] === 200 ? analyseListe($r['corps']) : [] as $o) {
        if (!is_array($o) || (int) ($o['id_shop'] ?? $shop) !== $shop) { continue; }
        $quand = prpRetrait($o['pick_up_datetime'] ?? null);
        if ($quand === null || substr($quand, 0, 10) < $du || substr($quand, 0, 10) > $au) { continue; }
        if (cmdEtat($o, $quand, $maintenant)['etat'] !== 'remise') { continue; }
        foreach (array_filter((array) ($o['products'] ?? []), 'is_array') as $p) {
            $pid = (int) ($p['id_product'] ?? 0);
            if ($pid <= 0) { continue; }
            $out[$pid] = round(($out[$pid] ?? 0.0) + (float) ($p['quantity'] ?? 0), 2);
        }
    }
    ReadingStore::put('analyse-commandes|' . $chemin, $out);
    return $out;
}

/**
 * GET /analyse/developpement/magasin?shop=4 — l'onglet Produits du dashboard magasin : est-ce que le magasin, chaque catégorie, chaque produit se
 * développe ? Une seule comparaison, en chiffre d'affaires : les 6 dernières semaines closes face aux 6 d'avant.
 *
 *   semaines  les 12 semaines closes et l'en cours (mêmes tranches gravées que la fiche d'un produit ou d'une
 *             catégorie : /shops/{id}/statistics/sales/product-category-groups, apTrancheValable) ;
 *   magasin   le chiffre et les pièces de chaque semaine, et leur évolution (evo) ;
 *   groupes   chaque catégorie (le groupe du catalogue, comme « Ventes par catégorie »), du plus gros chiffre sur
 *             12 semaines au plus petit, avec le nombre de produits vendus ;
 *   produits  chaque produit vendu, sa catégorie, ses semaines, son évolution, et du catalogue du magasin
 *             (products/available) son prix de vente TTC et sa marge brute au coût de la recette du jour.
 *
 * L'évolution : `verdict` monte (≥ + 8 %), baisse (≤ − 8 %), stable entre les deux ; `nouveau` ou `arrete` quand
 * l'une des deux périodes est presque vide (ou plus aucune vente depuis 3 semaines) ; `peu` sous 24 pièces en
 * 12 semaines. Aucun autre magasin n'est lu. Lecture seule ; le dashboard la demande avec `_cache=900`.
 */
function ep_analyse_developpement_magasin(): array
{
    $sid = (int) ($_GET['shop'] ?? 0);
    if ($sid <= 0) { http_response_code(400); return ['error' => 'shop requis']; }
    $tranches = array_slice(apTranches(3), -13);
    $lu = apTranches2(array_map(static fn ($t) => [$sid, $t[0], $t[1]], $tranches), true);
    $catDe = svCategories();
    $grpDe = svGroupes();
    // A compared week that was not read would pass for a week without sales.
    $missing = count(array_filter(array_slice($tranches, 0, AD_APRES[1] + 1), static fn ($t) => !is_array($lu[$sid . ':' . $t[0]] ?? null)));
    if ($missing > 0) { return notRead($missing > AD_APRES[1] ? 'les ventes par produit' : 'une partie des ventes par produit'); }
    return ['shop' => $sid, 'magasin' => ''] + adCalculer($tranches, $lu, $sid, $catDe, $grpDe, adPrixCatalogue($sid));
}

/** La règle de l'onglet Produits : les semaines comparées (index dans les 13 tranches) et le seuil, en %. */
const AD_AVANT = [0, 5];

const AD_APRES = [6, 11];

const AD_SEUIL = 8.0;

const AD_PEU = 24;

/**
 * Le calcul de l'onglet, sans lecture : $tranches [du, au, libellé] × 13, $lu « sid:du » → pid → [nom, cat, pièces,
 * CA] (apTranches2), $catDe pid → catégorie, $grpDe catégorie → groupe, $prix pid → [ttc, ht, cout] (adPrixCatalogue).
 */
function adCalculer(array $tranches, array $lu, int $sid, array $catDe, array $grpDe, array $prix): array
{
    $n = count($tranches);
    $lib = array_map(static fn ($t) => (string) $t[2], $tranches);
    $groupe = static fn (string $c): string => explode(' · ', (string) ($grpDe[$c] ?? 'Autres'))[0];
    $P = []; $muettes = [];
    foreach ($tranches as $i => [$du]) {
        $p = $lu[$sid . ':' . $du] ?? null;
        if (!is_array($p)) { $muettes[] = $i; continue; }
        foreach ($p as $pid => $x) {
            $pid = (int) $pid;
            if (!isset($P[$pid])) {
                $c = (string) ($catDe[$pid] ?? ($x[1] ?? ''));
                $P[$pid] = ['id' => $pid, 'nom' => (string) ($x[0] ?? ('Produit ' . $pid)), 'cat' => $c, 'groupe' => $groupe($c), 'v' => array_fill(0, $n, 0.0), 'q' => array_fill(0, $n, 0.0)];
            }
            $P[$pid]['v'][$i] += (float) ($x[3] ?? 0); $P[$pid]['q'][$i] += (float) ($x[2] ?? 0);
        }
    }
    $P = array_filter($P, static fn ($x) => array_sum($x['v']) > 0 || array_sum($x['q']) > 0);
    $incomplet = apCoutsIncomplets(array_map(static fn ($t) => $lu[$sid . ':' . $t[0]] ?? null, $tranches));
    $arrondi = static fn (array $x): array => ['v' => array_map(static fn ($v) => round($v, 2), $x['v']), 'q' => array_map(static fn ($v) => round($v, 1), $x['q'])];
    $produits = []; $G = []; $tot = ['v' => array_fill(0, $n, 0.0), 'q' => array_fill(0, $n, 0.0)];
    foreach ($P as $pid => $x) {
        if (!isset($G[$x['groupe']])) { $G[$x['groupe']] = ['nom' => $x['groupe'], 'n' => 0, 'v' => array_fill(0, $n, 0.0), 'q' => array_fill(0, $n, 0.0)]; }
        $G[$x['groupe']]['n']++;
        for ($i = 0; $i < $n; $i++) { $G[$x['groupe']]['v'][$i] += $x['v'][$i]; $G[$x['groupe']]['q'][$i] += $x['q'][$i]; $tot['v'][$i] += $x['v'][$i]; $tot['q'][$i] += $x['q'][$i]; }
        $evo = adEvolution($x['v'], $x['q'], $lib);
        // Le prix de vente et la marge brute du catalogue : (prix HT − coût de la recette) ÷ prix HT. Une recette qui
        // coûte plus que le prix, ou moins de 5 % de celui-ci, n'est pas crue (la règle de vraisemblance du P&L).
        $c = $prix[$pid] ?? null; $marge = null; $margeSem = null; $motif = null;
        $inc = $c !== null && $c['cout'] !== null && isset($incomplet[$pid]);
        if ($c !== null && $c['ht'] !== null && $c['cout'] !== null) {
            if ($inc) { $motif = 'coût de la recette à compléter'; }
            elseif ($c['cout'] >= $c['ht'] || $c['cout'] < 0.05 * $c['ht']) { $motif = 'recette à vérifier'; }
            else { $marge = round(100 * ($c['ht'] - $c['cout']) / $c['ht'], 1); $margeSem = round($evo['qApres'] * ($c['ht'] - $c['cout']), 2); }
        } elseif ($c !== null && $c['ht'] !== null) { $motif = 'coût de la recette manquant'; }
        $produits[] = ['id' => $pid, 'nom' => $x['nom'], 'cat' => $x['cat'], 'groupe' => $x['groupe']] + $arrondi($x)
            + ['evo' => $evo, 'prix' => $c !== null && $c['ttc'] !== null ? round($c['ttc'], 2) : null,
                'prixHt' => $c !== null && $c['ht'] !== null ? round($c['ht'], 2) : null,
                'cout' => $c !== null && $c['cout'] !== null ? round($c['cout'], 3) : null,
                'coutIncomplet' => $inc,
                'prixEncaisse' => array_sum($x['q']) > 0 ? round(array_sum(array_slice($x['v'], AD_APRES[0], AD_APRES[1] - AD_APRES[0] + 1)) / max(0.0001, array_sum(array_slice($x['q'], AD_APRES[0], AD_APRES[1] - AD_APRES[0] + 1))), 2) : null,
                'marge' => $marge, 'margeSemaine' => $margeSem, 'margeMotif' => $motif];
    }
    $somme12 = static fn (array $a): float => array_sum(array_slice($a, 0, AD_APRES[1] + 1));
    usort($produits, static fn ($a, $b) => $somme12($b['v']) <=> $somme12($a['v']));
    $groupes = [];
    // Une catégorie sans chiffre sur les 13 semaines (articles offerts, « Sans catégorie » vide) ne fait pas de tuile.
    foreach ($G as $g) { if (array_sum($g['v']) <= 0) { continue; } $groupes[] = ['nom' => $g['nom'], 'n' => $g['n']] + $arrondi($g) + ['evo' => adEvolution($g['v'], $g['q'], $lib)]; }
    usort($groupes, static fn ($a, $b) => $somme12($b['v']) <=> $somme12($a['v']));
    $jours = array_map(static fn ($t) => (int) round((strtotime($t[1] . ' 12:00:00') - strtotime($t[0] . ' 12:00:00')) / 86400) + 1, $tranches);
    return ['semaines' => ['tranches' => $lib, 'bornes' => array_map(static fn ($t) => [$t[0], $t[1]], $tranches), 'jours' => $jours,
            'muettes' => $muettes, 'complet' => array_filter($muettes, static fn ($i) => $i <= AD_APRES[1]) === []],
        'regle' => ['avant' => AD_AVANT, 'apres' => AD_APRES, 'seuil' => AD_SEUIL, 'peu' => AD_PEU],
        'total' => $arrondi($tot) + ['evo' => adEvolution($tot['v'], $tot['q'], $lib)],
        'groupes' => $groupes, 'produits' => $produits];
}

/** L'évolution d'une série : par semaine avant et après, l'écart en %, le verdict. */
function adEvolution(array $v, array $q, array $lib): array
{
    $s = static fn (array $a, array $b): float => array_sum(array_slice($a, $b[0], $b[1] - $b[0] + 1));
    $nA = AD_AVANT[1] - AD_AVANT[0] + 1; $nP = AD_APRES[1] - AD_APRES[0] + 1;
    $av = $s($v, AD_AVANT); $ap = $s($v, AD_APRES); $qA = $s($q, AD_AVANT); $qP = $s($q, AD_APRES);
    $pct = $av > 0 ? round(100 * ($ap / $av - 1), 1) : null;
    $depuis = null;
    $vide3 = static function (array $a, int $de) { for ($i = $de; $i < $de + 3; $i++) { if (($a[$i] ?? 0) > 0) { return false; } } return true; };
    if ($ap > 0 && ($av < 0.15 * $ap || ($vide3($v, AD_AVANT[0]) && $av < 0.5 * $ap))) {
        $verdict = 'nouveau';
        for ($i = AD_AVANT[0]; $i <= AD_APRES[1]; $i++) { if ($v[$i] >= 0.25 * $ap / $nP) { $depuis = $lib[$i] ?? null; break; } }
    } elseif ($av > 0 && ($ap < 0.15 * $av || $vide3($v, AD_APRES[1] - 2))) {
        $verdict = 'arrete';
        for ($i = AD_APRES[1]; $i >= AD_AVANT[0]; $i--) { if ($v[$i] > 0) { $depuis = $lib[$i] ?? null; break; } }
    } elseif ($qA + $qP < AD_PEU) { $verdict = 'peu'; }
    elseif ($pct !== null && $pct >= AD_SEUIL) { $verdict = 'monte'; }
    elseif ($pct !== null && $pct <= -AD_SEUIL) { $verdict = 'baisse'; }
    else { $verdict = 'stable'; }
    return ['avant' => round($av / $nA, 2), 'apres' => round($ap / $nP, 2), 'qAvant' => round($qA / $nA, 1), 'qApres' => round($qP / $nP, 1),
        'pct' => $pct, 'verdict' => $verdict, 'depuis' => $depuis];
}

/**
 * Le prix de vente et le coût de recette de chaque produit au catalogue du magasin (products/available, la lecture de
 * l'onglet Recette & marge) : pid → [ttc, ht, cout, tva], le prix de la pièce entière (un divisible porte celui de sa
 * portion) ; `tva` : le taux de TVA du produit (%, `tax_value_percent`), null s'il n'est pas dit — le CA HT de l'Analyse
 * est le TTC encaissé ÷ (1 + ce taux).
 */
function adPrixCatalogue(int $sid): array
{
    $lignes = shopCatalogue($sid);
    $num = static function (array $x, array $cles): ?float { foreach ($cles as $k) { if (isset($x[$k]) && is_numeric($x[$k])) { return (float) $x[$k]; } } return null; };
    $out = [];
    foreach ($lignes as $l) {
        if (!is_array($l)) { continue; }
        $pid = (int) ($num($l, ['id', 'product_id', 'id_product']) ?? 0);
        if ($pid <= 0) { continue; }
        $t = $num($l, ['portion_size']);
        $part = (int) ($l['is_divisible'] ?? 0) === 1 && $t !== null && $t > 0 && $t <= 1 ? $t : 1.0;
        $ttc = $num($l, ['portion_price_gross', 'portion_price']); $ht = $num($l, ['portion_price_net']); $tva = $num($l, ['tax_value_percent', 'tax_val_perc']);
        if (($ht === null || $ht <= 0) && $ttc !== null && $ttc > 0 && $tva !== null) { $ht = $ttc / (1 + $tva / 100); }
        $cout = $num($l, ['recipe_cost_net']);
        $out[$pid] = ['ttc' => $ttc !== null && $ttc > 0 ? $ttc / $part : null, 'ht' => $ht !== null && $ht > 0 ? $ht / $part : null, 'cout' => $cout !== null && $cout > 0 ? $cout : null,
            'tva' => $tva !== null && $tva >= 0 && $tva <= 30 ? $tva : null];
    }
    return $out;
}

function daMarge(float $q, float $ca, ?array $c, ?float $taux = null): array
{
    $caHt = null; $marge = null; $motif = null; $methode = null;
    if ($taux !== null && $taux >= 0) { $caHt = $ca / (1 + $taux / 100); }
    elseif ($c !== null && $c['ht'] !== null && $c['ttc'] !== null && $c['ttc'] > 0) { $caHt = $ca * $c['ht'] / $c['ttc']; }
    if ($q <= 0) { $marge = 0.0; }
    elseif ($c === null || $c['ht'] === null) { $motif = 'prix du catalogue inconnu'; }
    elseif ($c['cout'] === null) { $motif = 'coût de la recette manquant'; }
    elseif (!empty($c['incomplet'])) { $motif = 'coût de la recette à compléter'; }
    elseif ($c['cout'] >= $c['ht'] || $c['cout'] < 0.05 * $c['ht']) { $motif = 'recette à vérifier'; }
    elseif ($caHt !== null) {
        $prixMoyen = $ca / $q;
        if ($c['ttc'] !== null && abs($prixMoyen / $c['ttc'] - 1) <= 0.15) { $marge = $caHt - $q * $c['cout']; $methode = 'pieces'; }
        else { $marge = $caHt * (1 - $c['cout'] / $c['ht']); $methode = 'taux'; }
    }
    return [$caHt, $marge, $motif, $methode];
}

/**
 * Le taux de TVA (%) de chaque produit, pour son CA HT (daMarge) : celui du catalogue (`tva` d'adPrixCatalogue), à défaut
 * celui que ses lignes de ventes laissent lire dans les tranches (apTauxLus). pid → % ; un produit sans l'un ni l'autre n'y
 * est pas.
 * @param array<int,?array> $tranches
 */
function daTaux(array $prix, array $tranches): array
{
    $taux = apTauxLus($tranches);
    foreach ($prix as $pid => $c) { if (is_array($c) && isset($c['tva']) && is_numeric($c['tva'])) { $taux[(int) $pid] = (float) $c['tva']; } }
    return $taux;
}

/** Le groupe (la famille) d'une catégorie, comme l'onglet Produits : le premier segment de svGroupes. */
function daGroupeDe(string $cat, array $grpDe): string
{
    return explode(' · ', (string) ($grpDe[$cat] ?? 'Autres'))[0];
}

/** Les jours de du à au, bornes comprises. */
function daJours(string $du, string $au): int
{
    return (int) round((strtotime($au . ' 12:00:00') - strtotime($du . ' 12:00:00')) / 86400) + 1;
}

/**
 * La découpe d'une période pour ses courbes : des jours jusqu'à 31 jours, des semaines (lundi → dimanche, coupées aux bornes)
 * jusqu'à 190 jours, des mois au-delà. → [pas, [[du, au], …]]
 */
function daDecoupe(string $du, string $au): array
{
    $n = daJours($du, $au); $out = [];
    if ($n <= 31) {
        for ($d = $du; $d <= $au; $d = date('Y-m-d', strtotime($d . ' 12:00:00 +1 day'))) { $out[] = [$d, $d]; }
        return ['jour', $out];
    }
    if ($n <= 190) {
        $d = $du;
        while ($d <= $au) {
            $dim = date('Y-m-d', strtotime($d . ' 12:00:00 sunday this week'));
            $f = min($dim, $au); $out[] = [$d, $f]; $d = date('Y-m-d', strtotime($f . ' 12:00:00 +1 day'));
        }
        return ['semaine', $out];
    }
    $d = $du;
    while ($d <= $au) { $f = min(date('Y-m-t', strtotime($d . ' 12:00:00')), $au); $out[] = [$d, $f]; $d = date('Y-m-d', strtotime($f . ' 12:00:00 +1 day')); }
    return ['mois', $out];
}

/**
 * La période demandée (du, au ; prec : le début de la période d'avant, sinon la même longueur juste avant), arrêtée à
 * aujourd'hui. La période d'avant compte autant de jours que la période lue (une période entamée se compare à date), sans
 * jamais chevaucher la période. → [du, au, prevDu, prevAu] ou un message d'erreur.
 */
function daPeriode(): array|string
{
    $du = (string) ($_GET['du'] ?? ''); $au = (string) ($_GET['au'] ?? ''); $prec = (string) ($_GET['prec'] ?? '');
    $auj = date('Y-m-d');
    if ($du === '' && $au === '') { $t = array_slice(apTranches(3), -13); $du = $t[0][0]; $au = $auj; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $du) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $au) || $au < $du) { return 'du et au (AAAA-MM-JJ) attendus, du avant au'; }
    if ($du > $auj) { return 'la période commence après aujourd’hui'; }
    $au = min($au, $auj);
    if (daJours($du, $au) > 400) { return 'une période de 400 jours au plus'; }
    $len = daJours($du, $au);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $prec) || $prec >= $du) { $prec = date('Y-m-d', strtotime($du . ' 12:00:00 -' . $len . ' day')); }
    $pAu = min(date('Y-m-d', strtotime($prec . ' 12:00:00 +' . ($len - 1) . ' day')), date('Y-m-d', strtotime($du . ' 12:00:00 -1 day')));
    return [$du, $au, $prec, $pAu];
}

/**
 * L'évolution d'une série sur la période face à la période d'avant, au jour (des mois de 30 et 31 jours se comparent) :
 * nouveau, arrêté, peu vendu, en hausse (≥ + 8 %), en baisse (≤ − 8 %), stable — les seuils de l'onglet Produits.
 */
function daEvoPeriode(float $v, float $q, int $j, float $vp, float $qp, int $jp, array $vt): array
{
    $r = $j > 0 ? $v / $j : 0.0; $rp = $jp > 0 ? $vp / $jp : 0.0;
    $pct = $rp > 0 ? round(100 * ($r / $rp - 1), 1) : null;
    $depuis = null;
    if ($r > 0 && $rp < 0.15 * $r) {
        $verdict = 'nouveau';
        $moy = $v / max(1, count($vt));
        foreach ($vt as $i => $x) { if ($x >= 0.25 * $moy) { $depuis = $i; break; } }
    } elseif ($rp > 0 && $r < 0.15 * $rp) { $verdict = 'arrete'; }
    elseif ($q + $qp < max(4.0, 2.0 * ($j + $jp) / 7)) { $verdict = 'peu'; }
    elseif ($pct !== null && $pct >= 8.0) { $verdict = 'monte'; }
    elseif ($pct !== null && $pct <= -8.0) { $verdict = 'baisse'; }
    else { $verdict = 'stable'; }
    return ['pct' => $pct, 'verdict' => $verdict, 'depuisI' => $depuis];
}

/**
 * GET /dashboard/analyse/periode?shop=4&du=2026-10-01&au=2026-10-31[&prec=2026-09-01] — le magasin sur une période :
 * chaque produit vendu (sa catégorie, sa famille), ses pièces et son chiffre tranche par tranche (des jours, des semaines
 * ou des mois, daDecoupe), ses totaux sur la période d'avant, son évolution (daEvoPeriode), son prix et sa recette du
 * catalogue, son taux de TVA (`tva`, daTaux : l'écran et le PDF en tirent le CA HT, TTC ÷ (1 + taux)) ; les familles et
 * le magasin entier de même. Aucun autre magasin n'est lu.
 */
function ep_dashboard_analyse_periode(): array
{
    $sid = (int) ($_GET['shop'] ?? 0);
    if ($sid <= 0) { http_response_code(400); return ['error' => 'shop attendu']; }
    $P = daPeriode();
    if (is_string($P)) { http_response_code(422); return ['error' => $P]; }
    [$du, $au, $pDu, $pAu] = $P;
    [$pas, $T] = daDecoupe($du, $au);
    $n = count($T);
    $lu = apTranches2(array_merge(array_map(static fn ($t) => [$sid, $t[0], $t[1]], $T), [[$sid, $pDu, $pAu]]), true);
    $prec = $lu[$sid . ':' . $pDu] ?? null;
    $incomplet = apCoutsIncomplets(array_merge([$prec], array_map(static fn ($t) => $lu[$sid . ':' . $t[0]] ?? null, $T)));
    $catDe = svCategories();
    $grpDe = svGroupes();
    $prix = adPrixCatalogue($sid);
    // Le taux de TVA de chaque produit, pour son CA HT : le catalogue, sinon ses lignes de ventes de la période (décision 15, B).
    $taux = daTaux($prix, array_map(static fn ($t) => $lu[$sid . ':' . $t[0]] ?? null, $T));
    // Les pièces des commandes clients ; les pièces qui restent sont vendues au comptoir (apCommandes).
    $cmd = apCommandes($sid, $du, $au);
    $j = daJours($du, $au); $jp = daJours($pDu, $pAu);
    $X = []; $muettes = [];
    $ajoute = static function (int $id, array $x) use (&$X, $catDe, $grpDe, $n): void {
        if (isset($X[$id])) { return; }
        $c = (string) ($catDe[$id] ?? ($x[1] ?? ''));
        $X[$id] = ['id' => $id, 'nom' => (string) ($x[0] ?? ('Produit ' . $id)), 'cat' => $c, 'groupe' => daGroupeDe($c, $grpDe),
            'v' => array_fill(0, $n, 0.0), 'q' => array_fill(0, $n, 0.0), 'vp' => 0.0, 'qp' => 0.0];
    };
    foreach ($T as $i => $t) {
        $p = $lu[$sid . ':' . $t[0]] ?? null;
        if (!is_array($p)) { $muettes[] = $i; continue; }
        foreach ($p as $id => $x) { $id = (int) $id; $ajoute($id, $x); $X[$id]['v'][$i] += (float) ($x[3] ?? 0); $X[$id]['q'][$i] += (float) ($x[2] ?? 0); }
    }
    foreach (is_array($prec) ? $prec : [] as $id => $x) { $id = (int) $id; $ajoute($id, $x); $X[$id]['vp'] += (float) ($x[3] ?? 0); $X[$id]['qp'] += (float) ($x[2] ?? 0); }
    $produits = []; $G = []; $tot = ['v' => array_fill(0, $n, 0.0), 'q' => array_fill(0, $n, 0.0), 'vp' => 0.0, 'qp' => 0.0];
    foreach ($X as $id => $x) {
        $v = array_sum($x['v']); $q = array_sum($x['q']);
        $g = $x['groupe'];
        $G[$g] = $G[$g] ?? ['nom' => $g, 'n' => 0, 'v' => array_fill(0, $n, 0.0), 'q' => array_fill(0, $n, 0.0), 'vp' => 0.0, 'qp' => 0.0];
        if ($v > 0 || $q > 0) { $G[$g]['n']++; }
        for ($i = 0; $i < $n; $i++) { $G[$g]['v'][$i] += $x['v'][$i]; $G[$g]['q'][$i] += $x['q'][$i]; $tot['v'][$i] += $x['v'][$i]; $tot['q'][$i] += $x['q'][$i]; }
        $G[$g]['vp'] += $x['vp']; $G[$g]['qp'] += $x['qp']; $tot['vp'] += $x['vp']; $tot['qp'] += $x['qp'];
        if ($v <= 0 && $q <= 0) { continue; }
        $c = $prix[$id] ?? null;
        $produits[] = ['id' => $id, 'nom' => $x['nom'], 'cat' => $x['cat'], 'groupe' => $g,
            'v' => array_map(static fn ($a) => round($a, 2), $x['v']), 'q' => array_map(static fn ($a) => round($a, 1), $x['q']),
            'vp' => round($x['vp'], 2), 'qp' => round($x['qp'], 1), 'evo' => daEvoPeriode($v, $q, $j, $x['vp'], $x['qp'], $jp, $x['v']),
            'qc' => $cmd === null ? null : round(min((float) ($cmd[$id] ?? 0.0), $q), 1),
            'prix' => $c !== null && $c['ttc'] !== null ? round($c['ttc'], 2) : null, 'prixHt' => $c !== null && $c['ht'] !== null ? round($c['ht'], 2) : null,
            'cout' => $c !== null && $c['cout'] !== null ? round($c['cout'], 3) : null,
            'coutIncomplet' => $c !== null && $c['cout'] !== null && isset($incomplet[$id]),
            'tva' => $taux[$id] ?? null];
    }
    // A slice that was not read would pass for a slice without sales.
    if ($muettes !== []) { return notRead(count($muettes) === $n ? 'les ventes par produit' : 'une partie des ventes par produit'); }
    usort($produits, static fn ($a, $b) => array_sum($b['v']) <=> array_sum($a['v']));
    $groupes = [];
    foreach ($G as $g) {
        if (array_sum($g['v']) <= 0) { continue; }
        $groupes[] = ['nom' => $g['nom'], 'n' => $g['n'], 'v' => array_map(static fn ($a) => round($a, 2), $g['v']), 'q' => array_map(static fn ($a) => round($a, 1), $g['q']),
            'vp' => round($g['vp'], 2), 'qp' => round($g['qp'], 1), 'evo' => daEvoPeriode(array_sum($g['v']), array_sum($g['q']), $j, $g['vp'], $g['qp'], $jp, $g['v'])];
    }
    usort($groupes, static fn ($a, $b) => array_sum($b['v']) <=> array_sum($a['v']));
    return ['shop' => $sid, 'du' => $du, 'au' => $au, 'jours' => $j, 'pas' => $pas, 'enCours' => $au === date('Y-m-d'),
        'tranches' => array_map(static fn ($t) => [$t[0], $t[1]], $T), 'muettes' => $muettes,
        'precedent' => ['du' => $pDu, 'au' => $pAu, 'jours' => $jp, 'lu' => is_array($prec)],
        'total' => ['v' => array_map(static fn ($a) => round($a, 2), $tot['v']), 'q' => array_map(static fn ($a) => round($a, 1), $tot['q']), 'vp' => round($tot['vp'], 2), 'qp' => round($tot['qp'], 1),
            'evo' => daEvoPeriode(array_sum($tot['v']), array_sum($tot['q']), $j, $tot['vp'], $tot['qp'], $jp, $tot['v'])],
        'groupes' => $groupes, 'produits' => $produits, 'commandesLues' => $cmd !== null,
        'regle' => 'évolution : la période face à la période d’avant, au jour ; en hausse à + 8 % et plus, en baisse à − 8 % et moins ; commandes : les pièces des commandes clients remises, le jour de leur retrait ; comptoir : les pièces qui restent',
        'source' => 'ventes de TF Buddy (product-category-groups) du magasin, tranche par tranche ; commandes : client-orders avec leurs lignes ; prix, recette et taux de TVA : products/available ; CA HT : TTC ÷ (1 + taux de TVA du produit)'];
}

/**
 * GET /dashboard/analyse/mois?shop=4&pids=1,2 — les produits mois par mois, depuis l'ouverture (12 mois au plus, le mois en
 * cours jusqu'à aujourd'hui) : pièces, chiffre TTC, CA HT et marge réalisée (daMarge), et le chiffre de tout le magasin.
 * Un mois sans aucune vente au magasin avant le premier mois vendu n'est pas rendu : le magasin n'était pas ouvert.
 */
function ep_dashboard_analyse_mois(): array
{
    $sid = (int) ($_GET['shop'] ?? 0);
    $pids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_GET['pids'] ?? ''))), static fn ($x) => $x > 0)));
    if ($sid <= 0) { http_response_code(400); return ['error' => 'shop attendu']; }
    if (!$pids || count($pids) > 80) { http_response_code(422); return ['error' => 'de 1 à 80 produits (pids)']; }
    $auj = date('Y-m-d');
    $mois = [];
    for ($i = 11; $i >= 0; $i--) {
        $t = strtotime(date('Y-m-01') . " -$i month");
        $mois[] = ['cle' => date('Y-m', $t), 'du' => date('Y-m-01', $t), 'au' => min(date('Y-m-t', $t), $auj), 'enCours' => $i === 0];
    }
    $lu = apTranches2(array_map(static fn ($m) => [$sid, $m['du'], $m['au']], $mois), true);
    $prix = adPrixCatalogue($sid);
    foreach (apCoutsIncomplets(array_map(static fn ($m) => $lu[$sid . ':' . $m['du']] ?? null, $mois)) as $id => $_) { if (isset($prix[$id])) { $prix[$id]['incomplet'] = true; } }
    $taux = daTaux($prix, array_map(static fn ($m) => $lu[$sid . ':' . $m['du']] ?? null, $mois));   // le CA HT : TTC ÷ (1 + taux) (décision 15, B)
    if (array_filter($lu, 'is_array') === []) { return notRead('les ventes par produit'); }
    $out = []; $total = []; $ouvert = false;
    foreach ($mois as $m) {
        $p = $lu[$sid . ':' . $m['du']] ?? null;
        $ca = is_array($p) ? array_sum(array_map(static fn ($x) => (float) ($x[3] ?? 0), $p)) : null;
        if (!$ouvert && ($ca === null || $ca <= 0)) { continue; }
        $ouvert = true;
        $m['jours'] = (int) round((strtotime($m['au'] . ' 12:00:00') - strtotime($m['du'] . ' 12:00:00')) / 86400) + 1;
        $m['lu'] = is_array($p);
        $total[] = $ca !== null ? round($ca, 2) : null;
        $ligne = [];
        foreach ($pids as $id) {
            $x = is_array($p) ? ($p[$id] ?? null) : null;
            $q = $x !== null ? (float) $x[2] : 0.0; $v = $x !== null ? (float) $x[3] : 0.0;
            [$caHt, $marge] = daMarge($q, $v, $prix[$id] ?? null, $taux[$id] ?? null);
            $ligne[(string) $id] = is_array($p) ? [round($q, 1), round($v, 2), $caHt !== null ? round($caHt, 2) : null, $marge !== null ? round($marge, 2) : null] : null;
        }
        $m['produits'] = $ligne;
        $out[] = $m;
    }
    return ['shop' => $sid, 'mois' => array_map(static fn ($m) => array_diff_key($m, ['produits' => 1]), $out),
        'produits' => array_combine(array_map('strval', $pids), array_map(static fn ($id) => array_map(static fn ($m) => $m['produits'][(string) $id], $out), $pids)),
        'totalMagasin' => $total, 'colonnes' => ['pieces', 'caTtc', 'caHt', 'marge'],
        'source' => 'ventes de TF Buddy (product-category-groups), un relevé par mois ; marge : CA HT − pièces × coût de la recette du jour, ou le taux de la recette pour un produit vendu en portions'];
}

/**
 * GET /dashboard/analyse/jours?shop=4&pid=… — un produit sur les 28 derniers jours clos (4 de chaque jour de la semaine) :
 * les pièces vendues chaque jour, et les pièces jetées chaque jour (au jour de leur saisie en caisse ; null pour un jour
 * sans aucune saisie d'invendus au magasin, qui n'est pas un jour sans perte).
 */
function ep_dashboard_analyse_jours(): array
{
    $sid = (int) ($_GET['shop'] ?? 0);
    $pid = (int) ($_GET['pid'] ?? 0);
    if ($sid <= 0 || $pid <= 0) { http_response_code(400); return ['error' => 'shop et pid attendus']; }
    // Les 28 jours qui finissent à la fin de la période choisie (au), au plus tard hier : 4 de chaque jour de la semaine.
    $hier = date('Y-m-d', strtotime('-1 day'));
    $fin = (string) ($_GET['au'] ?? ''); $fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin) ? min($fin, $hier) : $hier;
    $dates = [];
    for ($i = 27; $i >= 0; $i--) { $dates[] = date('Y-m-d', strtotime($fin . " 12:00:00 -$i day")); }
    $lu = apTranches2(array_map(static fn ($d) => [$sid, $d, $d], $dates));
    $jetes = daInvendusJours($sid, $dates);
    $ventes = []; $jet = [];
    foreach ($dates as $d) {
        $p = $lu[$sid . ':' . $d] ?? null;
        $ventes[] = is_array($p) ? round((float) ($p[$pid][2] ?? 0), 1) : null;
        $l = $jetes[$d] ?? null;
        if ($l === null || $l === []) { $jet[] = null; continue; }
        $q = 0.0; foreach ($l as $x) { if ((int) $x['pid'] === $pid) { $q += (float) $x['pieces']; } }
        $jet[] = round($q, 1);
    }
    return ['shop' => $sid, 'pid' => $pid, 'dates' => $dates, 'ventes' => $ventes, 'jetes' => $jet,
        'source' => 'ventes : product-category-groups de TF Buddy, jour par jour · jetés : /shops/{id}/products/waste, jour par jour (au jour de la saisie)'];
}

/** Le food cost (coût matière ÷ CA HT) sur l'échelle de la marge brute, retournée : 40 % et moins bon, 40 à 60 % à surveiller. */
function daZoneFc(?float $fc): string
{
    return $fc === null ? 'mut' : ($fc <= 40.0 ? 'ok' : ($fc <= 60.0 ? 'att' : 'ko'));
}

/**
 * Les totaux d'un ensemble de produits (daProduits) : pièces, CA TTC et HT, et, sur les seuls produits dont la recette a un
 * coût, le coût matière, la marge brute et le food cost ; `manque` compte les autres (« coût manquant »), `inc` ceux d'entre
 * eux au coût que TF Buddy dit incomplet.
 */
function daTotaux(array $L): array
{
    $C = array_values(array_filter($L, static fn ($p) => $p['cm'] !== null));
    $caC = array_sum(array_column($C, 'ht'));
    return ['q' => array_sum(array_column($L, 'q')), 'v' => array_sum(array_column($L, 'v')), 'ht' => array_sum(array_map(static fn ($p) => (float) ($p['ht'] ?? 0), $L)),
        'cm' => array_sum(array_column($C, 'cm')), 'marge' => array_sum(array_column($C, 'marge')),
        'fc' => $caC > 0 ? 100 * array_sum(array_column($C, 'cm')) / $caC : null,
        'vp' => array_sum(array_column($L, 'vp')), 'manque' => count($L) - count($C),
        'inc' => count(array_filter($L, static fn ($p) => $p['cm'] === null && !empty($p['inc']))),
        'qc' => array_filter($L, static fn ($p) => ($p['qc'] ?? null) === null) !== [] ? null : array_sum(array_column($L, 'qc'))];
}

/**
 * Tous les produits d'une période (la réponse de ep_dashboard_analyse_periode) rangés famille › catégorie › produit, du plus
 * gros chiffre au plus petit à chaque niveau. Un produit : pièces, CA TTC, CA HT, coût matière (CA HT − marge de daMarge),
 * marge brute, food cost, la période d'avant. → ['total' => totaux, 'familles' => [[nom, t, cats => [[nom, t, produits]]]]]
 */
function daProduits(array $D): array
{
    $P = [];
    foreach ((array) ($D['produits'] ?? []) as $p) {
        $q = (float) array_sum((array) $p['q']); $v = (float) array_sum((array) $p['v']);
        $c = ($p['prixHt'] ?? null) !== null ? ['ttc' => $p['prix'] ?? null, 'ht' => $p['prixHt'], 'cout' => $p['cout'] ?? null, 'incomplet' => !empty($p['coutIncomplet'])] : null;
        [$ht, $marge] = daMarge($q, $v, $c, isset($p['tva']) && is_numeric($p['tva']) ? (float) $p['tva'] : null);
        $cm = $marge !== null && $ht !== null ? $ht - $marge : null;
        $P[] = ['id' => $p['id'] ?? null, 'nom' => (string) $p['nom'], 'cat' => (string) ($p['cat'] ?? ''), 'groupe' => (string) ($p['groupe'] ?? 'Autres'),
            'q' => $q, 'v' => $v, 'ht' => $ht, 'marge' => $cm !== null ? $marge : null, 'cm' => $cm, 'fc' => $cm !== null && $ht ? 100 * $cm / $ht : null,
            'vp' => (float) ($p['vp'] ?? 0), 'inc' => !empty($p['coutIncomplet']),
            'qc' => isset($p['qc']) && is_numeric($p['qc']) ? (float) $p['qc'] : null];
    }
    $parV = static fn ($a, $b) => $b['t']['v'] <=> $a['t']['v'];
    $F = [];
    foreach ($P as $p) { $F[$p['groupe']][$p['cat']][] = $p; }
    $familles = [];
    foreach ($F as $g => $cats) {
        $C = [];
        foreach ($cats as $c => $L) {
            usort($L, static fn ($a, $b) => $b['v'] <=> $a['v']);
            $C[] = ['nom' => (string) $c, 't' => daTotaux($L), 'produits' => $L];
        }
        usort($C, $parV);
        $familles[] = ['nom' => (string) $g, 't' => daTotaux(array_merge(...array_column($C, 'produits'))), 'cats' => $C];
    }
    usort($familles, $parV);
    return ['total' => daTotaux($P), 'familles' => $familles];
}

function daDocumentHtml(array $D, string $magasin): string
{
    $X = daProduits($D); $T = $X['total'];
    $j = max(1, (int) ($D['jours'] ?? 1)); $jp = max(1, (int) ($D['precedent']['jours'] ?? 1));
    $evo = static function (float $v, float $vp) use ($j, $jp): array {
        if ($vp <= 0) { return ['t' => $v > 0 ? 'nouveau' : '—', 'c' => 'mut']; }
        $x = 100 * (($v / $j) / ($vp / $jp) - 1);
        return ['t' => ($x >= 0.05 ? '+' : ($x <= -0.05 ? '−' : '')) . number_format(abs($x), 1, ',', ' ') . "\u{00A0}%", 'c' => $x >= 5 ? 'ok' : ($x <= -5 ? 'att' : 'mut')];
    };
    $cases = static function (array $t) use ($T, $evo): array {
        $sans = $t['cm'] === null || ($t['manque'] > 0 && !$t['cm']);
        $mot = ($t['inc'] ?? 0) > 0 && ($t['inc'] ?? 0) === $t['manque'] ? 'coût à compléter' : 'coût manquant';
        $qc = $t['qc'] ?? null;
        return [$qc === null ? ['t' => '—', 'c' => 'mut'] : dmQ((float) $t['q'] - (float) $qc), $qc === null ? ['t' => '—', 'c' => 'mut'] : dmQ((float) $qc), dmQ((float) $t['q']), dmEur((float) $t['v']), $t['ht'] !== null ? dmEur((float) $t['ht']) : '—', $sans ? ['t' => $mot, 'c' => 'mut'] : dmEur((float) $t['cm']),
            ['t' => dmPct($t['fc']), 'c' => daZoneFc($t['fc'])], $sans ? '—' : dmEur((float) $t['marge']), dmPct($T['v'] > 0 ? 100 * $t['v'] / $T['v'] : null), $evo((float) $t['v'], (float) $t['vp'])];
    };
    $tp = static fn (array $p): array => ['q' => $p['q'], 'v' => $p['v'], 'ht' => $p['ht'], 'cm' => $p['cm'], 'marge' => $p['marge'], 'fc' => $p['fc'], 'vp' => $p['vp'], 'manque' => $p['cm'] === null ? 1 : 0, 'inc' => $p['cm'] === null && $p['inc'] ? 1 : 0, 'qc' => $p['qc']];
    $cols = [['Famille · catégorie · produit', '', null], ['Comptoir', 'num', 16], ['Commandes', 'num', 18], ['Pièces', 'num', 16], ['CA TTC', 'num', 24], ['CA HT', 'num', 24], ['Coût matière', 'num', 24],
        ['Food cost', 'num', 18], ['Marge brute', 'num', 24], ['Part du CA', 'num', 17], ['Évolution', 'num', 18]];
    $lignesF = []; $lignes = [];
    foreach ($X['familles'] as $f) {
        $lignesF[] = array_merge([$f['nom']], $cases($f['t']));
        foreach ($f['cats'] as $c) {
            $lignes[] = ['groupe' => $f['nom'] . ' · ' . $c['nom'], 'droite' => $cases($c['t'])];
            foreach ($c['produits'] as $p) { $lignes[] = array_merge([$p['nom']], $cases($tp($p))); }
        }
    }
    $un = ($D['du'] ?? '') === ($D['au'] ?? '');
    $per = $un ? 'le ' . dmDate($D['du']) : 'du ' . dmDate($D['du'] ?? null) . ' au ' . dmDate($D['au'] ?? null);
    $totalL = ['total' => array_merge([$un ? 'Total du jour' : 'Total de la période'], $cases($T))];
    $avant = $jp === 1 ? 'le ' . dmDate($D['precedent']['du'] ?? null) : 'les ' . $jp . ' jours d’avant (du ' . dmDate($D['precedent']['du'] ?? null) . ' au ' . dmDate($D['precedent']['au'] ?? null) . ')';
    $nb = array_sum(array_map(static fn ($f) => array_sum(array_map(static fn ($c) => count($c['produits']), $f['cats'])), $X['familles']));
    $corps = dmTuiles([['Chiffre d’affaires TTC', dmEur((float) $T['v'], 0), null, $per], ['Chiffre d’affaires HT', dmEur((float) $T['ht'], 0)], ['Coût matière', dmEur((float) $T['cm'], 0)],
            ['Food cost', dmPct($T['fc']), $T['fc'] !== null ? daZoneFc($T['fc']) : null, 'du CA HT'], ['Marge brute', dmEur((float) $T['marge'], 0)], ['Pièces vendues', dmQ((float) $T['q']), null, $nb . ' références']])
        . dmTitre('Par famille') . dmTable($cols, array_merge($lignesF, [$totalL]), 'Aucune vente.')
        . dmTitre('Par catégorie et produit') . dmTable($cols, array_merge($lignes, [$totalL]), 'Aucune vente.')
        . dmNote('Ventes lues dans TF Buddy, jour par jour. Coût matière : pièces × coût de la recette (TF Buddy) ; food cost : coût matière ÷ CA HT ; '
            . 'une recette sans coût est « coût manquant », une recette au coût incomplet dans TF Buddy « coût à compléter » ; les deux sortent du food cost et de la marge'
            . ($T['manque'] ? ' (' . $T['manque'] . ' ici)' : '') . '. '
            . (($T['qc'] ?? null) === null ? 'Comptoir et commandes : les commandes ne se sont pas lues. ' : 'Commandes : les pièces des commandes clients, le jour de leur retrait ; comptoir : les pièces qui restent. ')
            . 'Évolution : face à ' . $avant . ', au jour.');
    return dmDoc(['lang' => 'fr', 'type' => 'Ventes par produit', 'refs' => $magasin . ' · ' . $per, 'corps' => $corps, 'paysage' => true,
        'pied' => dmPied(['nom' => $magasin], 'Ventes par produit', 'fr'), 'titre' => 'Ventes par produit']);
}

/**
 * GET /dashboard/analyse/document?shop=4&du=…&au=…[&prec=…][&format=html] — « Exporter en PDF » de Tous les produits : la
 * même lecture que /dashboard/analyse/periode, composée au gabarit des documents ; le nom du magasin vient de sa fiche dans
 * TF Buddy (dmMagasin, liste blanche).
 */
function ep_dashboard_analyse_document(): array
{
    $D = ep_dashboard_analyse_periode();
    if (isset($D['error'])) { return $D; }
    $sid = (int) $D['shop'];
    $nom = shopName($sid);
    $html = daDocumentHtml($D, $nom);
    dmSortie($html, dmFichier('Ventes-par-produit', dmCourt(['nom' => $nom]), $D['du'], $D['du'] === $D['au'] ? '' : $D['au']), dmPied(['nom' => $nom], 'Ventes par produit', 'fr'), 'fr', true);
    return [];
}
