<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;
use stdClass;

/*
 * Vendre › Concurrence on one page: one line per product of the shop that has at least one competitor price.
 * Ported from the shop dashboard (consultant_BO: panel/src/concurrence_tfb.php, coach_objectifs.php, benchmark.php), same rules.
 *
 *   GET  /dashboard/concurrents/comparatif   the lines, the prices they come from, the competitors and the products to search
 *   GET  /dashboard/concurrents/photos       our own photos: those of the recipes of TF Buddy
 *   GET  /dashboard/concurrents/document     the A4 (?groupe=), from the same calculation as the screen
 *   POST /dashboard/concurrents/prix-vu      a price seen at a competitor, written in the record of the day
 *
 * Les règles du comparatif :
 *   - un prix rattaché à un produit du magasin dans TF Buddy ne compte que pour lui ; un prix non rattaché se retrouve par
 *     son nom (CO_REGLES, sinon tous les mots), sans mélanger les genres : « Salade italienne » n'est pas notre « Italien ».
 *     Deux produits du magasin au même nom : seul le rattachement compte ;
 *   - un prix par enseigne, le dernier vu, promo comprise ; hors supermarchés ;
 *   - un prix de plus de CCR_ANS_MAX ans se montre en gris et ne compte pas ;
 *   - le prix du milieu est la médiane des enseignes ; le rang compte le magasin (1 = le moins cher).
 * Cougnou et galette des rois se comparent au kilo ou au diamètre : pas de ligne ici. The photos of the
 * competitors' products are in competition_photos.php: TF Buddy has no field for them.
 */

const CCR_ANS_MAX = 3;
const CCR_GROUPES = ['sandwiches' => 'Sandwiches', 'salades' => 'Salades', 'plats' => 'Plats', 'boulangerie' => 'Boulangerie', 'patisserie' => 'Pâtisserie', 'autres' => 'Autres'];
/** Les mots qui disent un genre de produit : un relevé qui en porte un que notre produit n'a pas n'est pas le même produit. */
const CCR_GENRES = ['salade', 'soupe', 'potage', 'quiche', 'tarte', 'tartelette', 'wrap', 'wrapp', 'pizza', 'plateau', 'mini', 'tartare', 'pate', 'pates', 'poke', 'bowl', 'lasagne', 'panini', 'croissant',
    'gratin', 'cake', 'buche', 'cookie', 'confiture', 'glace', 'sauce', 'croque', 'burger', 'bagel', 'eclair', 'mousse', 'entremet', 'muffin', 'donut', 'beignet', 'vol', 'boulet', 'boulette', 'sandwich', 'baguette', 'pain',
    'croute', 'gaufre', 'crepe', 'brioche', 'couque', 'cougnou', 'cougnolle', 'galette', 'frangipane', 'menu', 'formule'];
const CO_VIDES = ['avec', 'sans', 'pour', 'aux', 'des', 'les', 'une', 'piece', 'pieces', 'ind', 'mini', 'grand', 'petit', 'nature', 'sucre'];
const CO_REGLES = [
    ['/pain au chocolat nappe|chocolat nappe/', '/nappe|double|dubbel|glace/', '/mini/'],
    ['/mini.*croissant/', '/mini croissant/', '/jambon|amande/'],
    ['/mini.*chocolat/', '/mini (pain au )?chocolat|mini couque/', '/nappe/'],
    ['/pain au chocolat|chocolatine/', '/^(pain au )?chocolat$|pain au chocolat|chocoladekoek|chocolatine/', '/nappe|mini|double|dubbel|amande|croissant/'],
    ['/^croissant$/', '/^croissant( beurre| nature)?$/', '/mini|jambon|amande|creme|fromage/'],
    ['/^sandwich$/', '/^sandw(ich)?( mou| nature| blanc| wit)?$|^petit pain|^pain sandwich$|^zachte sandwich/', '/garni|plateau/'],
    ['/baguette/', '/baguette/', '/garni|poulet|jambon|mini|sandwich|plateau|demie|demi/'],
    ['/pistolet/', '/pistolet/', '/garni|jambon|fromage|mini/'],
    ['/pain dore|pain blanc/', '/pain (dore|blanc)|wit brood|witbrood|carre blanc|pain de mie/', '/mini|sandwich/'],
    ['/cereale/', '/cereal|granen|multigrain/', '/mini|sandwich|couque/'],
    ['/demi gris|pain gris/', '/demi gris|pain gris|grijs/', '/mini/'],
    ['/couque au beurre/', '/couque au beurre|boterkoek/', '/mini/'],
];
const CO_GMS_RE = '/delhaize|carrefour|colruyt|aldi|lidl|intermarch|\bmatch\b|\bspar\b|okay|cora|proxy|bio-planet|albert heijn|\bah\b|jumbo/i';

/** Un nom ramené à ses lettres : minuscules, sans accents ni ponctuation (BM_NORM du dashboard). */
function coNorm(string $s): string
{
    $s = mb_strtolower($s);
    $s = strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
        'û' => 'u', 'ù' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', 'æ' => 'ae', '’' => ' ', "'" => ' ']);
    return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $s));
}

/** Les mots qui portent un produit (bmMots du dashboard). */
function coMots(string $nom): array
{
    $w = array_values(array_filter(explode(' ', coNorm($nom)), static fn ($x) => strlen($x) >= 4 && !in_array($x, CO_VIDES, true)));
    if ($w !== []) { return $w; }
    $t = explode(' ', coNorm($nom));
    return [$t[0] ?? ''];
}

/** Un relevé de supermarché (hors médiane des boulangeries). */
function coEstGms(array $r): bool
{
    return (bool) preg_match('/gms|super|hyper|^market$/i', (string) ($r['type'] ?? '')) || (bool) preg_match(CO_GMS_RE, (string) ($r['concurrent'] ?? ''));
}

/** La médiane d'une liste de nombres ; null si elle est vide. */
function coMediane(array $v): ?float
{
    $v = array_values(array_filter($v, 'is_numeric')); sort($v);
    $n = count($v);
    if ($n === 0) { return null; }
    return round($n % 2 ? (float) $v[intdiv($n, 2)] : ((float) $v[$n / 2 - 1] + (float) $v[$n / 2]) / 2, 2);
}

/** Le groupe (l'onglet) d'une catégorie de TF Buddy. Fonction pure. */
function ccrGroupe(string $cat): string
{
    $n = coNorm($cat);
    return match (true) {
        (bool) preg_match('/sandw|wrap|panini|bagel/', $n) => 'sandwiches',
        (bool) preg_match('/salade|poke/', $n) => 'salades',
        (bool) preg_match('/\bplats?\b|soupe|quiche|assiette|lasagne/', $n) => 'plats',
        (bool) preg_match('/patiss|tarte|entremet|dessert|mignard|cake|biscuit|cookie|financier|croute|tartis|tartoc/', $n) => 'patisserie',
        (bool) preg_match('/pain|boulang|viennois/', $n) => 'boulangerie',
        default => 'autres',
    };
}

/** Deux mots sont le même à la terminaison près (italien, italienne ; boulette, boulettes). */
function ccrMemeMot(string $a, string $b): bool
{
    if ($a === $b) { return true; }
    [$c, $l] = strlen($a) <= strlen($b) ? [$a, $b] : [$b, $a];
    return strlen($c) >= 4 && str_starts_with($l, $c) && strlen($l) - strlen($c) <= 3;
}

/** Les genres que porte un texte normalisé (CCR_GENRES, au singulier). */
function ccrGenres(array $mots): array
{
    $g = [];
    foreach ($mots as $w) {
        $s = rtrim($w, 's');
        if (in_array($s, CCR_GENRES, true) || in_array($w, CCR_GENRES, true)) { $g[$s] = true; }
        if (str_starts_with($w, 'sandw')) { $g['sandwich'] = true; }
    }
    return array_keys($g);
}

/** Ce qu'il faut d'un produit pour le retrouver par son nom ; null : le rattachement seul (nom en double, produit de fête). */
function ccrCle(array $p): ?array
{
    $n = coNorm((string) $p['nom']);
    if ($n === '' || preg_match('/cougn|galette|frangipane/', $n)) { return null; }
    foreach (CO_REGLES as [$nous, $oui, $non]) { if (preg_match($nous, $n)) { return ['n' => $n, 'regle' => [$oui, $non]]; } }
    $mots = coMots((string) $p['nom']);
    $genres = ccrGenres(explode(' ', $n . ' ' . coNorm((string) ($p['cat'] ?? ''))));
    // Un nom fait de genres seulement (« Quiches ») ne reprend pas toutes les quiches : le nom doit être le même.
    $propres = array_values(array_filter($mots, static fn ($w) => ccrGenres([$w]) === []));
    return ['n' => $n, 'mots' => $mots, 'genres' => $genres, 'exact' => $propres === []];
}

/** Le relevé (nom normalisé) est-il ce produit ? Fonction pure. */
function ccrParNom(array $cle, string $rn): bool
{
    if ($rn === '' || preg_match('/cougn|galette|frangipane|plateau/', $rn) && !preg_match('/plateau/', $cle['n'])) { return false; }
    if (isset($cle['regle'])) { return (bool) preg_match($cle['regle'][0], $rn) && !preg_match($cle['regle'][1], $rn); }
    $R = explode(' ', $rn);
    if ($cle['exact']) { return ccrMemeMot($cle['n'], $rn); }
    foreach ($cle['mots'] as $w) {
        $vu = false;
        foreach ($R as $r) { if (ccrMemeMot($w, $r)) { $vu = true; break; } }
        // « Sandwich » dans notre nom : le relevé peut ne pas le redire. « Salade » ou « tartare », si : « Italien » seul est le sandwich.
        if (!$vu && !str_starts_with($w, 'sandw')) { return false; }
    }
    return array_diff(ccrGenres($R), $cle['genres']) === [];
}

/**
 * Le comparatif. Fonction pure.
 * @param array $produits [{id, nom, cat, prixTtc}] · @param array $releves ceux de GET /benchmarks/magasin
 * @param array<int,string> $villes concurrentId → ville · @param array<int,string> $poids id produit → « 350 g »
 * @return array [{id, nom, cat, groupe, prix, poids, milieu, ecart, rang, sur, min, chez, prixVus: [{…, compte, vieux}]}]
 */
function ccrLignes(array $produits, array $releves, array $villes, array $poids, string $jour): array
{
    $limite = (new DateTimeImmutable($jour))->modify('-' . CCR_ANS_MAX . ' years')->format('Y-m-d');
    $P = []; $noms = [];
    foreach ($produits as $p) {
        $prix = is_numeric($p['prixTtc'] ?? null) ? round((float) $p['prixTtc'], 2) : 0.0;
        if ((int) ($p['id'] ?? 0) <= 0 || $prix <= 0) { continue; }
        $n = coNorm((string) $p['nom']);
        if (preg_match('/cougn|galette/', $n)) { continue; }
        $P[(int) $p['id']] = ['p' => $p, 'prix' => $prix, 'n' => $n, 'R' => []];
        $noms[$n] = ($noms[$n] ?? 0) + 1;
    }
    $cles = [];
    foreach ($P as $id => $x) { if ($noms[$x['n']] === 1 && ($c = ccrCle($x['p'])) !== null) { $cles[$id] = $c; } }
    foreach ($releves as $r) {
        if (coEstGms($r)) { continue; }
        $v = (float) ($r['promo'] ?? 0) > 0 ? (float) $r['promo'] : (float) ($r['prix'] ?? 0);
        if ($v <= 0) { continue; }
        $r['v'] = round($v, 2);
        $lie = (int) ($r['monProduit'] ?? 0);
        if ($lie > 0 && isset($P[$lie])) { $P[$lie]['R'][] = $r + ['lie' => true]; continue; }
        $rn = coNorm((string) ($r['produit'] ?? ''));
        foreach ($cles as $id => $c) { if (ccrParNom($c, $rn)) { $P[$id]['R'][] = $r + ['lie' => false]; } }
    }
    $out = [];
    foreach ($P as $id => $x) {
        if ($x['R'] === []) { continue; }
        // Un prix par enseigne : le dernier vu, rattaché d'abord, puis le nom le plus court (« Club » avant « Club petit »).
        usort($x['R'], static fn ($a, $b) => strcmp((string) $b['vuLe'], (string) $a['vuLe']) ?: ($b['lie'] <=> $a['lie']) ?: strlen((string) $a['produit']) <=> strlen((string) $b['produit']));
        $vus = []; $V = [];
        foreach ($x['R'] as $r) {
            $k = (string) ($r['concurrentId'] ?? '') ?: coNorm((string) $r['concurrent']);
            if (isset($vus[$k]) && $vus[$k] !== (string) $r['vuLe']) { continue; }   // un relevé plus ancien de la même enseigne
            $vieux = (string) $r['vuLe'] !== '' && (string) $r['vuLe'] < $limite;
            $t = (float) ($r['taille'] ?? 0); $u = (string) ($r['unite'] ?? '');
            $V[] = ['id' => (int) ($r['id'] ?? 0), 'observation' => (int) ($r['observation'] ?? 0), 'concurrentId' => (int) ($r['concurrentId'] ?? 0), 'nom' => (string) $r['concurrent'],
                'ville' => (string) ($villes[(int) ($r['concurrentId'] ?? 0)] ?? ''), 'produit' => (string) $r['produit'], 'prix' => $r['v'], 'promo' => (float) ($r['promo'] ?? 0) > 0,
                'poids' => $t > 0 && in_array($u, ['g', 'kg', 'cm'], true) ? ($u === 'cm' ? 'Ø ' : '') . ccrNombre($t) . ' ' . $u : '', 'vuLe' => (string) $r['vuLe'],
                'vieux' => $vieux, 'compte' => !$vieux && !isset($vus[$k]), 'lie' => $r['lie']];
            $vus[$k] = (string) $r['vuLe'];
        }
        usort($V, static fn ($a, $b) => $a['prix'] <=> $b['prix'] ?: strcmp($a['nom'], $b['nom']));
        $C = array_values(array_filter($V, static fn ($v) => $v['compte']));
        $m = coMediane(array_column($C, 'prix'));
        $cat = trim((string) ($x['p']['cat'] ?? ''));
        $out[] = ['id' => $id, 'nom' => trim((string) $x['p']['nom']), 'cat' => $cat, 'groupe' => ccrGroupe($cat), 'prix' => $x['prix'], 'poids' => (string) ($poids[$id] ?? ''),
            'milieu' => $m, 'ecart' => $m ? round(($x['prix'] - $m) / $m * 100, 1) : null,
            'rang' => $C ? 1 + count(array_filter($C, static fn ($v) => $v['prix'] < $x['prix'] - 0.001)) : null, 'sur' => $C ? count($C) + 1 : null,
            'min' => $C[0]['prix'] ?? null, 'chez' => $C[0]['nom'] ?? '', 'prixVus' => $V];
    }
    usort($out, static fn ($a, $b) => strcoll(coNorm($a['nom']), coNorm($b['nom'])));
    return $out;
}

function ccrNombre(float $v): string { return str_replace('.', ',', (string) round($v, 3)); }

/** Le corps de l'A4 : une ligne par produit, groupé comme les onglets, le plus vendu d'abord. Fonction pure. */
function ccrDocCorps(array $lignes, array $ventes, string $groupe): string
{
    $eur = static fn (?float $v): string => $v === null ? '–' : number_format($v, 2, ',', ' ') . ' €';
    $pc = static fn (?float $v): string => $v === null ? '–' : ((int) round($v) > 0 ? '+ ' : ((int) round($v) < 0 ? '− ' : '')) . abs((int) round($v)) . ' %';
    usort($lignes, static fn ($a, $b) => ($ventes[$b['id']] ?? 0) <=> ($ventes[$a['id']] ?? 0));
    $T = [];
    foreach (CCR_GROUPES as $g => $lib) {
        $L = array_filter($lignes, static fn ($x) => $x['groupe'] === $g);
        if ($L === [] || ($groupe !== '' && $groupe !== $g)) { continue; }
        $T[] = ['groupe' => $lib];
        foreach ($L as $x) {
            $e = $x['ecart'];
            $T[] = [$x['nom'], $eur($x['prix']), $eur($x['milieu']), ['t' => $pc($e)] + ($e !== null && $e > 5 ? ['c' => 'att'] : ($e !== null && $e < -5 ? ['c' => 'ok'] : [])),
                $x['rang'] === null ? '–' : $x['rang'] . ' / ' . $x['sur'], $eur($x['min']), $x['chez'] !== '' ? $x['chez'] : '–'];
        }
    }
    return dmTable([['Produit', ''], ['Nous', 'num', 18], ['Milieu', 'num', 18], ['Écart', 'num', 16], ['Rang', 'num', 16], ['Min.', 'num', 18], ['Chez', '', 32]], $T, 'Aucun prix de concurrent relevé.')
        . '<p class="note">Milieu : la médiane des enseignes, promo comprise, hors supermarchés. Rang 1 : le moins cher.</p>';
}

/**
 * Une création dans TF Buddy, avec le compte du magasin seul (05/12/2026, audit complet, part 5, B2) : [réponse, null] si
 * elle est passée, [null, la réponse d'erreur] sinon. Sans compte du magasin, rien ne part ; sans réponse, l'issue est
 * « incertaine » (504) et rien n'est rejoué, ni avec un autre compte.
 */
function cnqPoster(string $chemin, array $corps, string $quoi, string $incertain): array
{
    $w = tfaMagasin('POST', $chemin, $corps, 30);
    if ($w === null) { return [null, tfaRefusMagasin('Pour ' . $quoi . ', connectez le compte TF Buddy du magasin (téléphone, PIN, code SMS).')]; }
    if ((int) $w['code'] === 0) { http_response_code(504); return [null, ['ok' => false, 'incertain' => true, 'error' => 'TF Buddy n’a pas répondu : ' . $incertain . ' Relisez avant de recommencer.']]; }
    if (tfaOk($w)) { return [$w, null]; }
    if (in_array((int) $w['code'], [401, 403], true)) {
        return [null, tfaRefusMagasin('TF Buddy refuse ' . $quoi . ' à ce compte : connectez le compte TF Buddy du magasin.') + ['magasinExpire' => (int) $w['code'] === 401]];
    }
    return [null, achEchec($w, $quoi)];
}

/**
 * L'écriture de « + Relevé terrain » (POST /benchmarks/releve, consultant/src/benchmark.php ; 05/12/2026, audit complet,
 * part 5, B2) : elle partait avec le compte consultant du cockpit (BenchmarkApi), même sans compte du magasin. Elle part
 * maintenant avec le compte TF Buddy du magasin seul, et le bon (cnqBon), comme le panel TF Buddy, qui crée concurrents,
 * relevés et prix avec le compte connecté. Dans l'ordre : le concurrent, relu dans la liste DU magasin (`$cid`), ou repris
 * par son nom, ou créé (`$nouveau`, le corps de `POST …/competitors`) ; le relevé du jour (Bruxelles), repris par son
 * étiquette `[cockpit:terrain:AAAA-MM-JJ]`, ou créé ; puis le prix (`$item`, le corps de `POST …/items`). Le premier refus
 * ou silence arrête tout et le dit ; rien n'est rejoué. `$cle` : la clé qui compare deux noms (benchmarkNomCle).
 */
function cnqReleveTerrain(int $shop, int $cid, ?array $nouveau, array $item, ?callable $cle = null): array
{
    if (($x = cnqBon($shop, 'un relevé terrain')) !== null) { return $x; }
    [$L, $r] = cnqListe($shop);
    if ($L === null) { return achEchec($r, 'les concurrents du magasin'); }
    $cle ??= static fn (string $n): string => mb_strtolower(trim($n));
    $parNom = static function (array $L, string $n) use ($cle): ?array {
        foreach ($L as $x) { if ($cle(pclTexte($x['name'] ?? '')) === $cle($n)) { return $x; } }
        return null;
    };
    $base = '/shops/' . $shop . '/benchmarks/competitors';
    if ($cid > 0) {
        $c = cnqDuMagasin($L, $cid);
        if ($c === null) { return tfaErreur(404, 'Ce concurrent n’est pas (ou plus) celui de ce magasin.'); }
    } else {
        $nom = pclTexte($nouveau['name'] ?? '');
        if ($nom === '') { return tfaErreur(400, 'Le concurrent est attendu.'); }
        $c = $parNom($L, $nom);
        if ($c === null) {
            [$w, $err] = cnqPoster($base, (array) $nouveau, 'le nouveau concurrent', 'le concurrent est peut-être créé, sans le prix.');
            if ($err !== null) { return $err; }
            $id = cnqCree($w['corps'] ?? null);
            if ($id > 0) { $c = ['id' => $id, 'name' => $nom, 'observations' => []]; }
            else { [$L2] = cnqListe($shop); $c = $parNom((array) $L2, $nom); }
            if ($c === null) { http_response_code(502); return ['ok' => false, 'error' => 'Le concurrent est créé, mais TF Buddy ne dit pas lequel : relisez la liste ; le prix n’est pas posé.']; }
        }
    }
    $cid = (int) $c['id'];
    $jour = cnqAujourdhui();
    $tag = '[cockpit:terrain:' . $jour . ']';
    $duJour = static function (?array $c) use ($tag): int {
        $o = 0;
        foreach (achListe($c['observations'] ?? []) as $x) { if ((int) ($x['id'] ?? 0) > 0 && str_contains(pclTexte($x['notes'] ?? ''), $tag)) { $o = (int) $x['id']; } }
        return $o;
    };
    $oid = $duJour($c);
    $avant = [];
    if ($oid > 0) {
        // Les prix déjà dans le relevé du jour : un prix posé sans identifiant rendu se reconnaît à ce qu'il n'y était pas.
        [$o] = tfaLire('/shops/' . $shop . '/benchmarks/observations/' . $oid . '?include=items');
        $avant = array_map(static fn ($i) => (int) ($i['id'] ?? 0), achListe((achObjet($o) ?? [])['items'] ?? []));
    } else {
        [$w, $err] = cnqPoster($base . '/' . $cid . '/observations', ['observed_at' => $jour, 'notes' => 'Relevé terrain (dashboard magasin) ' . $tag],
            'le relevé du jour', 'le relevé du jour est peut-être créé, sans le prix.');
        if ($err !== null) { return $err + ['concurrentId' => $cid]; }
        $oid = cnqCree($w['corps'] ?? null);
        if ($oid < 1) { [$L2] = cnqListe($shop); $oid = $duJour(cnqDuMagasin((array) $L2, $cid)); }
        if ($oid < 1) { http_response_code(502); return ['ok' => false, 'concurrentId' => $cid, 'error' => 'Le relevé du jour est créé, mais TF Buddy ne dit pas lequel : relisez la liste ; le prix n’est pas posé.']; }
    }
    [$w, $err] = cnqPoster($base . '/' . $cid . '/observations/' . $oid . '/items', $item, 'le prix relevé', 'le prix est peut-être posé.');
    if ($err !== null) { return $err + ['concurrentId' => $cid, 'observation' => $oid]; }
    $iid = cnqCree($w['corps'] ?? null);
    if ($iid < 1) {
        [$o] = tfaLire('/shops/' . $shop . '/benchmarks/observations/' . $oid . '?include=items');
        foreach (achListe((achObjet($o) ?? [])['items'] ?? []) as $i) { if ((int) ($i['id'] ?? 0) > 0 && !in_array((int) $i['id'], $avant, true)) { $iid = (int) $i['id']; } }
    }
    if ($iid < 1) { http_response_code(502); return ['ok' => false, 'concurrentId' => $cid, 'observation' => $oid, 'error' => 'TF Buddy a répondu sans enregistrer le prix : relisez le relevé du jour.']; }
    tfaJournal('concurrence', $shop, 'relevé terrain : ' . pclTexte($item['name_raw'] ?? '') . ' à ' . number_format((float) ($item['price'] ?? 0), 2, ',', ' ') . ' € chez ' . pclTexte($c['name'] ?? ('le concurrent ' . $cid)));
    return ['ok' => true, 'concurrentId' => $cid, 'observation' => $oid, 'element' => $iid];
}

/** Le jour et la taille d'un relevé : TF Buddy garde le poids dans son unité, ou entre crochets dans le nom (« Cougnou [250 g] »). */
function ccrReleve(array $c, array $o, array $i): array
{
    $brut = pclTexte($i['name_raw'] ?? '');
    $u = pclTexte($i['unit_type'] ?? ''); $t = is_numeric($i['unit_size'] ?? null) ? (float) $i['unit_size'] : null;
    if (!in_array($u, ['g', 'kg', 'cm'], true) && preg_match('/\[(\d+(?:[.,]\d+)?)\s*(g|kg|cm)\]/u', $brut, $m)) { $u = $m[2]; $t = (float) str_replace(',', '.', $m[1]); }
    return ['id' => (int) $i['id'], 'observation' => (int) $o['id'], 'concurrentId' => (int) $c['id'], 'concurrent' => pclTexte($c['name'] ?? '') ?: 'Concurrent ' . (int) $c['id'],
        'type' => pclTexte($c['type'] ?? ''), 'produit' => cnqNomVu($brut)[0], 'monProduit' => (int) ($i['my_product_id'] ?? 0) ?: null,
        'prix' => (float) ($i['price'] ?? 0), 'promo' => !empty($i['is_promo']) ? (float) ($i['promo_price'] ?? 0) : null, 'unite' => $u, 'taille' => $t, 'vuLe' => (string) cnqDate($o['observed_at'] ?? null)];
}

/** At most this many records of one competitor are read, the latest first: only its last price of a product counts. */
const CCR_RELEVES_MAX = 12;

/** Everything the page and its A4 show: [answer, null], or [null, error]. A record TF Buddy does not give is counted, never taken for « no price ». */
function ccrLire(int $shop): array
{
    [$L, $r] = cnqListe($shop);
    if ($L === null) { return [null, achEchec($r, 'les concurrents du magasin')]; }
    $paths = ['produits' => '/shops/' . $shop . '/products/available']; $de = [];
    foreach ($L as $c) {
        $obs = array_values(array_filter(achListe($c['observations'] ?? []), static fn ($o) => (int) ($o['id'] ?? 0) > 0));
        usort($obs, static fn ($a, $b) => strcmp((string) cnqDate($b['observed_at'] ?? null), (string) cnqDate($a['observed_at'] ?? null)) ?: (int) $b['id'] <=> (int) $a['id']);
        foreach (array_slice($obs, 0, CCR_RELEVES_MAX) as $o) {
            $de[(int) $o['id']] = [$c, $o];
            $paths['o' . (int) $o['id']] = '/shops/' . $shop . '/benchmarks/observations/' . (int) $o['id'] . '?include=items';
        }
    }
    $lu = tfaParallele($paths);
    if (!is_array($lu['produits'] ?? null)) { http_response_code(502); return [null, ['ok' => false, 'error' => 'TF Buddy ne rend pas les produits du magasin.']]; }
    $releves = []; $nonLus = 0;
    foreach ($de as $id => [$c, $o]) {
        $x = $lu['o' . $id] ?? null;
        if (!is_array($x)) { $nonLus++; continue; }
        foreach (achListe((achObjet($x) ?? [])['items'] ?? []) as $i) { if ((int) ($i['id'] ?? 0) > 0 && (float) ($i['price'] ?? 0) > 0) { $releves[] = ccrReleve($c, $o, $i); } }
    }
    $P = []; $poids = [];
    foreach (achListe($lu['produits']) as $p) {
        $id = (int) ($p['id'] ?? 0); $nom = pclTexte($p['name'] ?? '');
        if ($id < 1 || $nom === '') { continue; }
        $P[] = ['id' => $id, 'nom' => $nom, 'cat' => pclTexte($p['category_name'] ?? ($p['category']['name'] ?? '')), 'prixTtc' => pdtNb($p['portion_price_gross'] ?? $p['portion_price'] ?? null)];
        if (is_numeric($p['single_weight'] ?? null) && (float) $p['single_weight'] > 0) { $poids[$id] = ccrNombre((float) $p['single_weight']) . ' g'; }
    }
    $C = array_map(static fn ($c) => ['id' => (int) $c['id'], 'nom' => pclTexte($c['name'] ?? '') ?: 'Concurrent ' . (int) $c['id'], 'ville' => pclTexte($c['city'] ?? '')], $L);
    // The best sellers of the shop first; without the sales, the order of the names.
    $auj = cnqAujourdhui(); $ventes = [];
    foreach (productSales($shop, ['q' => [dayPlus($auj, -90), dayPlus($auj, -1)]], true)['q'] ?? [] as $id => $v) { $ventes[(int) $id] = (float) ($v[2] ?? 0); }
    $lignes = ccrLignes($P, $releves, array_column($C, 'ville', 'id'), $poids, $auj);
    usort($lignes, static fn ($a, $b) => ($ventes[$b['id']] ?? 0) <=> ($ventes[$a['id']] ?? 0));
    return [['ok' => true, 'comparatif' => $lignes, 'concurrents' => $C, 'produits' => $P, 'nonLus' => $nonLus,
        // The prices with a neighbouring name, to link by hand: never those of the supermarkets, which do not count.
        'releves' => array_values(array_filter($releves, static fn ($x) => !coEstGms($x))), 'ventes' => $ventes], null];
}

/** GET /dashboard/concurrents/comparatif */
function ep_concurrents_comparatif(int $shop): array
{
    [$D, $err] = ccrLire($shop);
    if ($D === null) { return $err; }
    unset($D['ventes']);
    return $D;
}

/** GET /dashboard/concurrents/photos?produits=1,2 — our own photos, from the recipes of these products; without a photo, no key. */
function ep_concurrents_photos(int $shop): array
{
    $ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', is_string($_GET['produits'] ?? null) ? $_GET['produits'] : '')), static fn ($i) => $i > 0)), 0, 60);
    $photos = [];
    if ($ids !== []) {
        [$d, $r] = tfaLire('/shops/' . $shop . '/products/available');
        if ($d === null) { return achEchec($r, 'les produits du magasin'); }
        $paths = [];
        foreach (achListe($d) as $p) {
            $id = (int) ($p['id'] ?? 0); $rec = (int) ($p['id_recipe'] ?? $p['recipe_id'] ?? 0);
            if ($rec > 0 && in_array($id, $ids, true)) { $paths[$id] = '/recipes/' . $rec; }
        }
        foreach (tfaParallele($paths, 15) as $id => $x) {
            $x = is_array($x) ? (achObjet($x) ?? []) : [];
            if (is_array($x['recipe'] ?? null)) { $x = $x['recipe']; }
            // A recipe that names another product gives no photo rather than a wrong one.
            if ((int) ($x['id_product'] ?? $id) !== (int) $id) { continue; }
            foreach (['shop_photo_path', 'main_photo_path', 'photo_1_path', 'photo_2_path', 'photo_3_path'] as $k) {
                if (($u = pdtPhotoUrl($x[$k] ?? null)) !== null) { $photos[(string) $id] = $u; break; }
            }
        }
    }
    return ['ok' => true, 'photos' => $photos === [] ? new stdClass() : $photos];
}

/**
 * POST /dashboard/concurrents/prix-vu {concurrent | nouveau: {nom, type, cp}, produit, nom, prix, promo, taille, unite, qualite, notes}
 * — a price seen in a shop: everything is checked before the first call (rules of wr_benchmark_releve, consultant_BO).
 */
function wr_concurrents_prix_vu(array $b, int $shop): array
{
    $nom = mb_substr(pclTexte($b['nom'] ?? ''), 0, 130);
    $prix = cnqNombre($b['prix'] ?? null); $promo = cnqNombre($b['promo'] ?? null); $taille = cnqNombre($b['taille'] ?? null); $qual = cnqNombre($b['qualite'] ?? null);
    $cid = cnqIdDe($b['concurrent'] ?? null); $pid = cnqIdDe($b['produit'] ?? null);
    if ($nom === '' || !is_float($prix) || $prix <= 0 || $prix > 1000) { return tfaErreur(422, 'Le produit vu et son prix (plus grand que 0) sont attendus.'); }
    if ($promo === false || ($promo !== null && ($promo <= 0 || $promo > $prix))) { return tfaErreur(422, 'Le prix promo : plus grand que 0 et pas plus que le prix.'); }
    if ($taille === false || ($taille !== null && $taille <= 0)) { return tfaErreur(422, 'La taille : un nombre plus grand que 0.'); }
    if ($qual === false || ($qual !== null && ($qual < 0 || $qual > 10 || floor($qual) !== $qual))) { return tfaErreur(422, 'La qualité : un nombre entier de 0 à 10.'); }
    if ($cid === false || $pid === false) { return tfaErreur(400, 'Le concurrent ou le produit est mal désigné.'); }
    $nouveau = null;
    if ($cid === null) {
        $n = is_array($b['nouveau'] ?? null) ? $b['nouveau'] : [];
        $nn = mb_substr(pclTexte($n['nom'] ?? ''), 0, 120); $type = cnqType($n['type'] ?? 'bakery'); $cp = pclTexte($n['cp'] ?? '');
        if ($nn === '') { return tfaErreur(422, 'Choisissez le concurrent, ou donnez le nom du nouveau.'); }
        if ($type === null) { return tfaErreur(422, 'Le type du concurrent n’est pas connu.'); }
        if ($cp !== '' && preg_match('/^[1-9]\d{3}$/D', $cp) !== 1) { return tfaErreur(422, 'Le code postal : quatre chiffres.'); }
        $nouveau = ['name' => $nn, 'type' => $type, 'is_active' => true] + ($cp !== '' ? ['notes' => 'CP ' . $cp . ' [cp:' . $cp . ']'] : []);
    }
    // TF Buddy knows neither grams nor centimetres: grams become kilos, a diameter stays readable in the name.
    $unite = in_array($b['unite'] ?? '', ['g', 'kg', 'cm'], true) && $taille !== null ? $b['unite'] : 'piece';
    if ($unite === 'cm') { $nom .= ' [' . rtrim(rtrim(number_format($taille, 1, '.', ''), '0'), '.') . ' cm]'; }
    $item = ['name_raw' => $nom, 'price' => round($prix, 2), 'is_promo' => $promo !== null,
        'unit_type' => $unite === 'g' ? 'kg' : ($unite === 'cm' ? 'piece' : $unite), 'unit_size' => match ($unite) { 'g' => round($taille / 1000, 3), 'kg' => round($taille, 3), default => 1 }]
        + array_filter(['promo_price' => $promo !== null ? round($promo, 2) : null, 'my_product_id' => $pid, 'quality_score' => $qual !== null ? (int) $qual : null,
            'notes' => mb_substr(pclTexte($b['notes'] ?? ''), 0, 240)], static fn ($v) => $v !== null && $v !== '');
    return cnqReleveTerrain($shop, $cid ?? 0, $nouveau, $item, coNorm(...));
}

/** GET /dashboard/concurrents/document?groupe= — the A4 « Nos prix face aux concurrents », shown by the viewer of the screens. */
function ep_concurrents_document(int $shop): array
{
    $g = is_string($_GET['groupe'] ?? null) ? $_GET['groupe'] : '';
    if ($g !== '' && !isset(CCR_GROUPES[$g])) { return tfaErreur(400, 'Ce rayon n’existe pas.'); }
    [$D, $err] = ccrLire($shop);
    if ($D === null) { return $err; }
    // Printed prices are compared: an incomplete page would not say so once on paper.
    if ($D['nonLus'] > 0) { http_response_code(502); return ['ok' => false, 'error' => 'TF Buddy n’a pas rendu tous les relevés : recommencez dans un instant.']; }
    $m = dmMagasin($shop); $titre = 'Nos prix face aux concurrents';
    dmSortie(dmDoc(['lang' => 'fr', 'type' => $titre, 'refs' => dmCourt($m) . ' · ' . ($g === '' ? 'tous les produits' : CCR_GROUPES[$g]) . ' · ' . date('d/m/Y'),
        'corps' => ccrDocCorps($D['comparatif'], $D['ventes'], $g), 'pied' => dmPied($m, $titre, 'fr'), 'css' => '.t td{padding-top:3px;padding-bottom:3px}.t .grp td{padding-top:8px}.hd{margin-bottom:8px}']),
        dmFichier('Prix-concurrents', dmCourt($m), $g, date('Y-m-d')), dmPied($m, $titre, 'fr'), 'fr');
    return [];
}
