<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;
use Throwable;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/rapport_ventes_fichiers.php, panel/src/xlsx.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

const RVF_SANS_SECTEUR = 'Sans secteur';

const RVF_JOURS_MAX = 62;

const RVF_CHOIX_MAX = 400;

const RVF_JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

const RVF_MOIS = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

/** `choix` (JSON ou tableau) → ['s' => secteurs, 'c' => catégories, 'p' => n° de produit] ; une liste vide : tout. */
function rvfChoix($v): array
{
    $j = is_string($v) && $v !== '' ? json_decode($v, true) : (is_array($v) ? $v : null);
    $o = ['s' => [], 'c' => [], 'p' => []];
    if (!is_array($j)) { return $o; }
    foreach (['s', 'c'] as $k) {
        foreach (array_slice(array_values((array) ($j[$k] ?? [])), 0, RVF_CHOIX_MAX) as $x) {
            if (is_string($x) && ($x = trim($x)) !== '' && mb_strlen($x) <= 120) { $o[$k][] = $x; }
        }
    }
    foreach (array_slice(array_values((array) ($j['p'] ?? [])), 0, RVF_CHOIX_MAX) as $x) {
        if ((is_int($x) || (is_string($x) && ctype_digit($x))) && (int) $x > 0) { $o['p'][] = (int) $x; }
    }
    foreach ($o as $k => $L) { $o[$k] = array_values(array_unique($L)); }
    return $o;
}

function rvfChoixVide(array $c): bool { return $c['s'] === [] && $c['c'] === [] && $c['p'] === []; }

/** Une ligne (secteur, cat, id) passe-t-elle les choix ? */
function rvfGarde(array $l, array $c): bool
{
    return ($c['s'] === [] || in_array($l['secteur'], $c['s'], true)) && ($c['c'] === [] || in_array($l['cat'], $c['c'], true))
        && ($c['p'] === [] || in_array((int) $l['id'], $c['p'], true));
}

/** « Secteurs : tous · Catégories : Pains de tradition, Pur beurre · Produits : Croissant » ($noms : n° → nom). */
function rvfChoixTexte(array $c, array $noms): string
{
    $liste = static function (array $x, string $tous, int $max = 6): string {
        if ($x === []) { return $tous; }
        return implode(', ', array_slice($x, 0, $max)) . (count($x) > $max ? ' et ' . (count($x) - $max) . ' de plus' : '');
    };
    $P = array_map(static fn ($id) => $noms[$id] ?? ('n° ' . $id), $c['p']);
    return 'Secteurs : ' . $liste($c['s'], 'tous') . ' · Catégories : ' . $liste($c['c'], 'toutes') . ' · Produits : ' . $liste($P, 'tous');
}

/**
 * Une réponse de `products/waste` → [n° => {nom, cat, jetes}] des produits jetés (pièces > 0) ; [] : rien d'encodé ; null :
 * illisible. Rien d'autre n'en sort (la réponse porte la fiche du magasin et ses secrets).
 */
function rvfPertesDe($d): ?array
{
    $o = achObjet($d);
    if (!is_array($o) || (!isset($o['grouped_products']) && !isset($o['products']) && !isset($o['period_summary']))) { return null; }
    $P = [];
    $ajouter = static function ($x, string $cat) use (&$P): void {
        if (!is_array($x)) { return; }
        $id = (int) ($x['id_product'] ?? $x['product_id'] ?? $x['id'] ?? 0);
        $q = is_numeric($x['waste_qty'] ?? null) ? round((float) $x['waste_qty'], 3) : 0.0;
        if ($id <= 0 || $q <= 0) { return; }
        $nom = trim((string) ($x['product_name'] ?? $x['name'] ?? '')) ?: 'Produit ' . $id;
        $c = trim((string) ($x['category_name'] ?? '')) ?: $cat;
        if (isset($P[$id])) { $P[$id]['jetes'] = round($P[$id]['jetes'] + $q, 3); return; }
        $P[$id] = ['nom' => mb_substr($nom, 0, 160), 'cat' => mb_substr($c !== '' ? $c : 'Sans catégorie', 0, 120), 'jetes' => $q];
    };
    $groupes = array_values(array_filter((array) ($o['grouped_products'] ?? []), 'is_array'));
    if ($groupes !== []) {
        foreach ($groupes as $g) {
            $cat = trim((string) ($g['category_name'] ?? $g['name'] ?? ''));
            foreach ((array) ($g['products'] ?? []) as $x) { $ajouter($x, $cat); }
        }
    } else {
        foreach ((array) ($o['products'] ?? []) as $x) { $ajouter($x, ''); }
    }
    return $P;
}

/** Les jours d'une période, dans l'ordre. */
function rvfJours(string $du, string $au): array
{
    $J = [];
    for ($d = new DateTimeImmutable($du); $d->format('Y-m-d') <= $au; $d = $d->modify('+1 day')) { $J[] = $d->format('Y-m-d'); }
    return $J;
}

/**
 * Les ventes et les pertes d'une période, ligne par ligne : ['lignes' => [...], 'pertes' => [jour => oui|non|illisible]
 * (jour par jour, ou la somme d'une période de RVF_JOURS_MAX jours au plus) | ['periode' => …]], ou ['erreur' => [code,
 * message]]. Une ligne : date (null pour la somme), id, secteur, groupe, cat, nom, qte, ca, cout (null : inconnu), jetes
 * (null : pas encodé), coutJ (le coût matière des jetés, null s'il ne se calcule pas), seulJete.
 */
function rvfDonnees(int $shop, string $du, string $au, bool $parJour): array
{
    $J = rvfJours($du, $au);
    if ($parJour && count($J) > RVF_JOURS_MAX) { return ['erreur' => [400, 'Jour par jour : ' . RVF_JOURS_MAX . ' jours au plus (la période en a ' . count($J) . ').']]; }
    $parJourPertes = count($J) <= RVF_JOURS_MAX;
    $q = static fn (string $a, string $b): string => http_build_query(['date_from' => $a, 'date_to' => $b]);
    $V = '/shops/' . $shop . '/statistics/sales/product-category-groups?';
    $W = '/shops/' . $shop . '/products/waste?';
    $ch = [];
    if ($parJour) { foreach ($J as $d) { $ch['v|' . $d] = $V . $q($d, $d); } } else { $ch['v'] = $V . $q($du, $au); }
    if ($parJourPertes) { foreach ($J as $d) { $ch['p|' . $d] = $W . $q($d, $d); } } else { $ch['p'] = $W . $q($du, $au); }
    $R = achParallele($ch, RPT_DELAI_MARGE);
    $taux = rptTauxTva($shop);
    // Les ventes : par jour (la clé : la date), ou la somme (la clé : '').
    $ventes = [];
    foreach ($parJour ? $J : [''] as $d) {
        $L = rptMargeLignes($R[$d === '' ? 'v' : 'v|' . $d] ?? null, $taux);
        if ($L === null) { return ['erreur' => [502, $d === '' ? 'TF Buddy n’a pas rendu les ventes de la période.' : 'TF Buddy n’a pas rendu les ventes du ' . dmDate($d) . '. Réessayez dans un moment.']]; }
        $ventes[$d] = $L;
    }
    // Les pertes : par jour (l'état de chaque jour), ou la période.
    $etats = []; $pertes = [];
    if ($parJourPertes) {
        foreach ($J as $d) {
            $P = rvfPertesDe($R['p|' . $d] ?? null);
            $etats[$d] = $P === null ? 'illisible' : ($P === [] ? 'non' : 'oui');
            $pertes[$d] = $P;
        }
    } else {
        $P = rvfPertesDe($R['p'] ?? null);
        $etats = ['periode' => $P === null ? 'illisible' : ($P === [] ? 'non' : 'oui')];
        $pertes[''] = $P;
    }
    // Ce qu'on sait d'un produit (secteur, groupe, catégorie) d'après ses ventes, pour un produit jeté pas vendu.
    $connu = [];
    foreach ($ventes as $L) { foreach ($L as $l) { $connu[$l['id']] ??= $l; } }
    $out = [];
    foreach ($ventes as $d => $L) {
        // Les pertes à rapprocher de ces ventes : celles du jour, ou la somme de tous les jours (null si aucun n'est encodé).
        if ($d !== '') { $P = $pertes[$d]; }
        elseif (!$parJourPertes) { $P = $pertes['']; }
        else {
            $P = null;
            foreach ($pertes as $x) {
                if (!is_array($x)) { continue; }
                $P ??= [];
                foreach ($x as $id => $p) { if (isset($P[$id])) { $P[$id]['jetes'] = round($P[$id]['jetes'] + $p['jetes'], 3); } else { $P[$id] = $p; } }
            }
            if ($P !== null && !in_array('oui', $etats, true)) { $P = null; }
        }
        $encode = is_array($P) && ($d !== '' ? $etats[$d] === 'oui' : in_array('oui', $etats, true));
        $vus = [];
        foreach ($L as $l) {
            $j = null; $cj = null;
            if ($encode && !isset($vus[$l['id']])) {   // un produit vendu en portions : les jetés sur sa première ligne
                $j = (float) ($P[$l['id']]['jetes'] ?? 0);
                $cj = $j > 0 && $l['cout'] !== null && $l['qte'] > 0 ? round($l['cout'] / $l['qte'] * $j, 2) : null;
            } elseif ($encode) { $j = 0.0; }
            $vus[$l['id']] = true;
            $out[] = ['date' => $d === '' ? null : $d] + $l + ['jetes' => $j, 'coutJ' => $cj, 'seulJete' => false];
        }
        if ($encode) {
            foreach ($P as $id => $p) {
                if (isset($vus[$id])) { continue; }
                $k = $connu[$id] ?? null;
                $out[] = ['date' => $d === '' ? null : $d, 'id' => (int) $id, 'secteur' => $k['secteur'] ?? RVF_SANS_SECTEUR, 'groupe' => $k['groupe'] ?? 'Sans groupe',
                    'cat' => $k['cat'] ?? $p['cat'], 'nom' => $k['nom'] ?? $p['nom'], 'qte' => 0.0, 'ca' => 0.0, 'cout' => null, 'marge' => null, 'pct' => null,
                    'jetes' => $p['jetes'], 'coutJ' => null, 'seulJete' => true];
            }
        }
    }
    return ['lignes' => $out, 'pertes' => $etats];
}

/** Une clé de tri sans accents ni majuscules. */
function rvfCle(string $s): string
{
    $t = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT', $s) : false;
    return mb_strtolower(is_string($t) && $t !== '' ? $t : $s);
}

/** Le tri des fichiers : la date, puis le secteur (« Sans secteur » en dernier), le groupe, la catégorie, le produit. */
function rvfTri(array $L): array
{
    usort($L, static fn ($a, $b) => [(string) $a['date'], $a['secteur'] === RVF_SANS_SECTEUR ? 1 : 0, rvfCle($a['secteur']), rvfCle($a['groupe']), rvfCle($a['cat']), rvfCle($a['nom'])]
        <=> [(string) $b['date'], $b['secteur'] === RVF_SANS_SECTEUR ? 1 : 0, rvfCle($b['secteur']), rvfCle($b['groupe']), rvfCle($b['cat']), rvfCle($b['nom'])]);
    return $L;
}

/** La somme de lignes : vendus, CA, coût et marge des seuls produits au coût connu, jetés (null : rien d'encodé), coût des jetés. */
function rvfTotal(array $L): array
{
    $t = ['qte' => 0.0, 'ca' => 0.0, 'caConnu' => 0.0, 'cout' => 0.0, 'jetes' => null, 'coutJ' => null];
    foreach ($L as $l) {
        $t['qte'] += $l['qte']; $t['ca'] += $l['ca'];
        if ($l['cout'] !== null) { $t['caConnu'] += $l['ca']; $t['cout'] += $l['cout']; }
        if ($l['jetes'] !== null) { $t['jetes'] = ($t['jetes'] ?? 0.0) + $l['jetes']; }
        if ($l['coutJ'] !== null) { $t['coutJ'] = ($t['coutJ'] ?? 0.0) + $l['coutJ']; }
    }
    $t['marge'] = $t['caConnu'] - $t['cout'];
    $t['pct'] = $t['caConnu'] > 0 ? $t['marge'] / $t['caConnu'] : null;
    $t['pctJ'] = $t['jetes'] === null || $t['qte'] <= 0 ? null : $t['jetes'] / $t['qte'];
    foreach (['qte' => 3, 'ca' => 2, 'caConnu' => 2, 'cout' => 2, 'marge' => 2] as $k => $n) { $t[$k] = round($t[$k], $n); }
    if ($t['jetes'] !== null) { $t['jetes'] = round($t['jetes'], 3); }
    if ($t['coutJ'] !== null) { $t['coutJ'] = round($t['coutJ'], 2); }
    return $t;
}

/** Les sommes d'un même produit sur la période (le fichier sans « jour par jour »). */
function rvfCumul(array $L): array
{
    $P = [];
    foreach ($L as $l) {
        $k = $l['secteur'] . '|' . $l['groupe'] . '|' . $l['cat'] . '|' . $l['id'] . '|' . $l['nom'];
        if (!isset($P[$k])) { $P[$k] = ['date' => null] + $l; continue; }
        $x = &$P[$k];
        $x['qte'] = round($x['qte'] + $l['qte'], 3); $x['ca'] = round($x['ca'] + $l['ca'], 2);
        $x['cout'] = $x['cout'] === null || $l['cout'] === null ? ($x['seulJete'] ? $l['cout'] : null) : round($x['cout'] + $l['cout'], 2);
        $x['jetes'] = $x['jetes'] === null ? $l['jetes'] : ($l['jetes'] === null ? $x['jetes'] : round($x['jetes'] + $l['jetes'], 3));
        $x['coutJ'] = $x['coutJ'] === null ? $l['coutJ'] : ($l['coutJ'] === null ? $x['coutJ'] : round($x['coutJ'] + $l['coutJ'], 2));
        $x['seulJete'] = $x['seulJete'] && $l['seulJete'];
        unset($x);
    }
    return array_values($P);
}

function rvfJourMois(string $d): string { return substr($d, 8, 2) . '/' . substr($d, 5, 2); }

function rvfJourNom(string $d): string { return RVF_JOURS[(int) (new DateTimeImmutable($d))->format('w')]; }

function rvfJourLong(string $d): string
{
    $x = new DateTimeImmutable($d);
    return (int) $x->format('j') . ' ' . RVF_MOIS[(int) $x->format('n')] . ' ' . $x->format('Y');
}

/** Ce que l'on sait des pertes de la période, en une phrase. */
function rvfPertesPhrase(array $etats, ?float $jetes = null): string
{
    if (isset($etats['periode'])) {
        return match ($etats['periode']) {
            'oui' => 'Pertes encodées sur la période.', 'non' => 'Aucune perte encodée sur la période.',
            default => 'Les pertes n’ont pas pu être lues dans TF Buddy.' };
    }
    $par = ['oui' => [], 'non' => [], 'illisible' => []];
    foreach ($etats as $d => $e) { $par[$e][] = (string) $d; }
    $liste = static function (array $D): string {
        $m = array_map(rvfJourMois(...), array_slice($D, 0, 12));
        return implode(', ', $m) . (count($D) > 12 ? ' et ' . (count($D) - 12) . ' autres jours' : '');
    };
    if ($par['oui'] === [] && $par['illisible'] === []) { return 'Aucune perte encodée sur la période.'; }
    $t = $par['non'] === [] ? ($par['oui'] !== [] ? 'Pertes encodées chaque jour' : '') : 'Pertes : rien d’encodé le ' . $liste($par['non']);
    if ($par['illisible'] !== []) { $t .= ($t !== '' ? ' ; ' : '') . 'pas lues le ' . $liste($par['illisible']) . ' (TF Buddy n’a pas répondu)'; }
    return $t . '.';
}

/** Les colonnes d'une ligne de fichier : [entêtes, formats, largeurs]. */
function rvfColonnes(bool $parJour, bool $prix): array
{
    $E = ['Secteur', 'Groupe', 'Catégorie', 'Produit', 'Vendus', 'Jetés']; $F = ['txt', 'txt', 'txt', 'txt', 'int', 'int']; $W = [24, 18, 22, 32, 9, 9];
    if ($parJour) { array_unshift($E, 'Date', 'Jour'); array_unshift($F, 'date', 'txt'); array_unshift($W, 12, 10); }
    if ($prix) { array_push($E, 'CA HT', 'Coût matière', 'Marge', 'Marge %', 'Coût des jetés', 'Coût connu'); array_push($F, 'eur', 'eur', 'eur', 'pct', 'eur', 'txt'); array_push($W, 12, 13, 12, 10, 13, 11); }
    return [$E, $F, $W];
}

/** Une ligne de fichier : les valeurs, dans l'ordre de rvfColonnes. $pctEnFraction : 0,748 (Excel) ou 74,8 (CSV). */
function rvfValeurs(array $l, bool $parJour, bool $prix, bool $pctEnFraction): array
{
    $q = static fn (float $x) => $x == floor($x) ? (int) $x : $x;
    $r = [$l['secteur'], $l['groupe'], $l['cat'], $l['nom'], $q((float) $l['qte']), $l['jetes'] ? $q((float) $l['jetes']) : null];   // 0 ou pas encodé : vide
    if ($parJour) { array_unshift($r, $l['date'], rvfJourNom((string) $l['date'])); }
    if ($prix) {
        $marge = $l['cout'] === null ? null : round($l['ca'] - $l['cout'], 2);
        $pct = $marge === null || $l['ca'] <= 0 ? null : round($marge / $l['ca'] * ($pctEnFraction ? 1 : 100), $pctEnFraction ? 4 : 1);
        array_push($r, round($l['ca'], 2), $l['cout'] === null ? null : round($l['cout'], 2), $marge, $pct, $l['coutJ'] ?: null,
            $l['seulJete'] ? null : ($l['cout'] === null ? 'non' : 'oui'));
    }
    return $r;
}

/** Les lignes du fichier, filtrées et triées, la somme de la période ou jour par jour. */
function rvfLignesFichier(array $D, array $choix, bool $parJour): array
{
    $L = array_values(array_filter($D['lignes'], static fn ($l) => rvfGarde($l, $choix)));
    return rvfTri($parJour ? $L : rvfCumul($L));
}

/** Le n° → nom des produits lus (pour dire les choix). */
function rvfNoms(array $D): array
{
    $N = [];
    foreach ($D['lignes'] as $l) { $N[(int) $l['id']] ??= $l['nom']; }
    return $N;
}

/** Les feuilles du classeur : les lignes, puis, jour par jour, « Total par jour ». */
function rvfFeuilles(array $D, array $o): array
{
    $parJour = !empty($o['jour']); $prix = !empty($o['prix']);
    $L = rvfLignesFichier($D, $o['choix'], $parJour);
    $note = 'Du ' . dmDate($o['du']) . ' au ' . dmDate($o['au']) . ' · ' . rvfChoixTexte($o['choix'], rvfNoms($D)) . '. ' . rvfPertesPhrase($D['pertes'])
        . ($prix ? ' Montants hors TVA ; la marge est celle des ventes, le coût des jetés n’en est pas retiré.' : '');
    [$E, $F, $W] = rvfColonnes($parJour, $prix);
    $T = rvfTotal($L);
    $titre = ($prix ? 'Ventes et marge' : 'Ventes') . ' · ' . $o['magasin'] . ($parJour ? ' · jour par jour' : '');
    $tot = array_fill(0, count($E), null);
    $i = $parJour ? 6 : 4;
    $tot[0] = 'Total'; $tot[$i] = $T['qte']; $tot[$i + 1] = $T['jetes'];
    if ($prix) { [$tot[$i + 2], $tot[$i + 3], $tot[$i + 4], $tot[$i + 5], $tot[$i + 6]] = [$T['ca'], $T['cout'], $T['marge'], $T['pct'] === null ? null : round($T['pct'], 4), $T['coutJ']]; }
    $feuilles = [['nom' => $parJour ? 'Jour par jour' : ($prix ? 'Ventes et marge' : 'Ventes'), 'titre' => $titre, 'note' => $note, 'entetes' => $E,
        'lignes' => $L === [] ? [] : array_map(static fn ($l) => rvfValeurs($l, $parJour, $prix, true), $L), 'formats' => $F, 'largeurs' => $W, 'total' => $L === [] ? null : $tot,
        'apres' => $L === [] ? [['t' => 'note', 'v' => ['Aucune vente sur la période pour ces choix.']]] : []]];
    if ($parJour) {
        $par = [];
        foreach ($L as $l) { $par[$l['date']][] = $l; }
        $E2 = ['Date', 'Jour', 'Vendus', 'Jetés', 'Jetés / vendus']; $F2 = ['date', 'txt', 'int', 'int', 'pct']; $W2 = [12, 10, 10, 12, 14];
        if ($prix) { array_push($E2, 'CA HT', 'Coût matière', 'Marge', 'Marge %', 'Coût des jetés'); array_push($F2, 'eur', 'eur', 'eur', 'pct', 'eur'); array_push($W2, 12, 13, 12, 10, 13); }
        $L2 = [];
        foreach (rvfJours($o['du'], $o['au']) as $d) {
            $t = rvfTotal($par[$d] ?? []);
            $e = $D['pertes'][$d] ?? 'non';
            $r = [$d, rvfJourNom($d), $t['qte'], $e === 'oui' ? (float) ($t['jetes'] ?? 0) : ($e === 'illisible' ? 'pas lu' : 'pas encodé'), $t['pctJ'] === null || $e !== 'oui' ? null : round($t['pctJ'], 4)];
            if ($prix) { array_push($r, $t['ca'], $t['cout'], $t['marge'], $t['pct'] === null ? null : round($t['pct'], 4), $t['coutJ']); }
            $L2[] = $r;
        }
        $t2 = ['Total', null, $T['qte'], $T['jetes'], $T['pctJ'] === null ? null : round($T['pctJ'], 4)];
        if ($prix) { array_push($t2, $T['ca'], $T['cout'], $T['marge'], $T['pct'] === null ? null : round($T['pct'], 4), $T['coutJ']); }
        $feuilles[] = ['nom' => 'Total par jour', 'titre' => $titre, 'note' => $note, 'entetes' => $E2, 'lignes' => $L2, 'formats' => $F2, 'largeurs' => $W2, 'total' => $t2];
    }
    return $feuilles;
}

/** Le CSV (dmCsv : « ; », virgule décimale) : une ligne par produit, ou par produit et par jour. Puis exit. */
function rvfCsv(array $D, array $o, string $nom): void
{
    $parJour = !empty($o['jour']); $prix = !empty($o['prix']);
    [$E] = rvfColonnes($parJour, $prix);
    $L = array_map(static function ($l) use ($parJour, $prix) {
        $r = rvfValeurs($l, $parJour, $prix, false);
        if ($parJour) { $r[0] = dmDate((string) $r[0]); }
        return $r;
    }, rvfLignesFichier($D, $o['choix'], $parJour));
    dmCsv($nom, $E, $L);
}

/** Le classeur, téléchargé. Puis exit. */
function rvfXlsxSortie(array $D, array $o, string $nom): void
{
    $octets = xlsxClasseur(rvfFeuilles($D, $o));
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Length: ' . strlen($octets));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('Content-Disposition: attachment; filename="' . $nom . '.xlsx"');
    echo $octets;
    exit;
}

function rvfA4Css(): string
{
    return 'body{font-size:13.2px}.hd img{height:41px}.hd-r{font-size:12px}.hd-r b{font-size:18px}'
        . 'h1{font-size:18px;line-height:1.3;font-weight:500;margin:0 0 4px}h1 span{font-weight:200;color:' . DOC_MUTED . '}'
        . '.a4-choix{font-size:11.4px;color:' . DOC_MUTED . ';margin:0 0 4px}.a4-choix.der{margin-bottom:14px}'
        . '.t th{font-size:10.2px}.t td{padding-top:6px;padding-bottom:6px}.t .grp td{font-size:10.2px;padding-top:14px}.t .grp td.droite{text-align:right;color:' . DOC_MUTED . ';letter-spacing:0;text-transform:none}'
        . '.t td.v{font-weight:500}.t td.ca{color:' . DOC_MUTED . '}.t .tot td{font-size:15.6px;padding-top:10px}.t .tot td.v{color:' . DOC_RUBY . '}';
}

/** Une page (un jour ou la période) : le titre, les choix, puis les catégories en intertitre et une ligne par produit. */
function rvfA4Bloc(string $titre, string $sous, array $notes, array $L, bool $prix): string
{
    $C = [];
    foreach ($L as $l) { $C[$l['secteur'] . "\u{1F}" . $l['cat']][] = $l; }
    $n = $prix ? 4 : 3;
    $q = static fn (?float $x): string => $x === null ? '—' : dmQ($x);
    $corps = '';
    foreach ($C as $k => $P) {
        [$sec, $cat] = explode("\u{1F}", $k);
        $corps .= '<tr class="grp"><td>' . dmE($cat) . '</td><td colspan="' . ($n - 1) . '" class="droite">' . dmE($sec) . '</td></tr>';
        foreach ($P as $l) {
            $corps .= '<tr><td>' . dmE($l['nom']) . '</td>' . ($prix ? '<td class="num ca">' . dmEur($l['ca']) . '</td>' : '')
                . '<td class="num v">' . dmQ((float) $l['qte']) . '</td><td class="num">' . ($l['jetes'] === null ? '—' : ($l['jetes'] > 0 ? dmQ((float) $l['jetes']) : '')) . '</td></tr>';
        }
    }
    $T = rvfTotal($L);
    $corps .= '<tr class="tot"><td>Total</td>' . ($prix ? '<td class="num">' . dmEur($T['ca']) . '</td>' : '') . '<td class="num v">' . dmQ($T['qte']) . '</td><td class="num">' . $q($T['jetes']) . '</td></tr>';
    $tete = '<thead><tr><th>Produit</th>' . ($prix ? '<th class="num" style="width:26mm">CA HT</th>' : '') . '<th class="num" style="width:24mm">Vendus</th><th class="num" style="width:20mm">Jetés</th></tr></thead>';
    $nn = count($notes);
    $txt = '';
    foreach (array_values($notes) as $i => $t) { $txt .= '<p class="a4-choix' . ($i === $nn - 1 ? ' der' : '') . '">' . dmE($t) . '</p>'; }
    return '<h1>' . dmE($titre) . ' <span>' . dmE($sous) . '</span></h1>' . $txt
        . ($L === [] ? dmNote('Aucune vente pour ces choix.') : '<table class="t" cellpadding="0" cellspacing="0">' . $tete . '<tbody>' . $corps . '</tbody></table>');
}

/** L'en-tête du gabarit (logo, « Ventes », le magasin), répété en haut de chaque jour. */
function rvfA4Entete(string $magasin): string
{
    $logo = dmLogo();
    return '<table class="hd" cellpadding="0" cellspacing="0"><tr><td>' . ($logo !== '' ? '<img src="' . $logo . '" alt="L’Atelier By">' : '') . '</td>'
        . '<td class="hd-r"><b>Ventes</b>' . dmE($magasin) . '</td></tr></table>';
}

/** Le document : jour par jour (un jour par page, l'en-tête en haut de chacun) ou la période. */
function rvfA4Html(array $D, array $o): string
{
    $parJour = !empty($o['jour']); $prix = !empty($o['prix']);
    $L = rvfLignesFichier($D, $o['choix'], $parJour);
    $choix = rvfChoixTexte($o['choix'], rvfNoms($D));
    $magasin = 'L’Atelier By ' . $o['magasin'];
    $corps = '';
    if ($parJour) {
        $par = [];
        foreach ($L as $l) { $par[$l['date']][] = $l; }
        $i = 0;
        foreach (rvfJours($o['du'], $o['au']) as $d) {
            $e = $D['pertes'][$d] ?? 'non';
            $notes = [$choix];
            if ($e !== 'oui') { $notes[] = $e === 'illisible' ? 'Pertes pas lues ce jour (TF Buddy n’a pas répondu) : « — » dans la colonne Jetés.' : 'Pas de perte encodée ce jour : « — » dans la colonne Jetés.'; }
            $corps .= ($i++ > 0 ? '<div class="saut"></div>' . rvfA4Entete($magasin) : '') . rvfA4Bloc(ucfirst(rvfJourNom($d)), rvfJourLong($d), $notes, $par[$d] ?? [], $prix);
        }
    } else {
        $sous = $o['du'] === $o['au'] ? rvfJourLong($o['du']) : 'du ' . dmDate($o['du']) . ' au ' . dmDate($o['au']);
        $corps = rvfA4Bloc($o['du'] === $o['au'] ? ucfirst(rvfJourNom($o['du'])) : 'La période', $sous, [$choix, rvfPertesPhrase($D['pertes'])], $L, $prix);
    }
    return dmDoc(['type' => 'Ventes', 'refs' => $magasin, 'corps' => $corps, 'css' => rvfA4Css(),
        'pied' => 'Ventes de TF Buddy · ' . $o['magasin'], 'titre' => 'Ventes ' . $o['magasin'] . ' ' . $o['du'] . ' ' . $o['au']]);
}

/** Les options d'un fichier lues dans la requête : choix, jour, prix. */
function rvfOptions(array $Q): array
{
    return ['choix' => rvfChoix($Q['choix'] ?? null), 'jour' => in_array((string) ($Q['jour'] ?? ''), ['1', 'true', 'oui'], true),
        'prix' => !in_array((string) ($Q['prix'] ?? '1'), ['0', 'false', 'non'], true)];
}

/** Le nom d'un fichier : « Ventes-et-marge_Gosselies_2026-12-14_2026-12-17_jour-par-jour ». */
function rvfNomFichier(string $court, string $du, string $au, array $o, string $quoi = ''): string
{
    return dmFichier($o['prix'] ? 'Ventes-et-marge' : 'Ventes', $court, $du, $au, $o['jour'] ? 'jour-par-jour' : '', $quoi);
}

/**
 * marge-csv, marge-xlsx, marge-a4 : lus, composés, servis, puis exit. Une lecture manquée rend [code HTTP, message] :
 * l'appelant le dit en JSON (pas d'original de TF Buddy pour ces fichiers ; pour le CSV d'un onglet pas rechargé, il sert
 * celui de TF Buddy).
 */
function rvfServir(int $shop, string $type, string $du, string $au, array $Q): array
{
    $o = rvfOptions($Q);
    $m = dmMagasin($shop);
    $court = dmCourt($m);
    $D = rvfDonnees($shop, $du, $au, $o['jour']);
    if (isset($D['erreur'])) { return $D['erreur']; }
    $o += ['du' => $du, 'au' => $au, 'magasin' => $court];
    if ($type === 'marge-csv') { rvfCsv($D, $o, rvfNomFichier($court, $du, $au, $o)); }
    if ($type === 'marge-xlsx') {
        try { rvfXlsxSortie($D, $o, rvfNomFichier($court, $du, $au, $o)); } catch (Throwable $e) { return [503, 'Le classeur ne s’écrit pas sur le serveur (' . $e->getMessage() . ').']; }
    }
    $pied = 'Ventes de TF Buddy · ' . $court;
    dmSortie(rvfA4Html($D, $o), rvfNomFichier($court, $du, $au, $o, 'A4'), dmPied($m, $pied, 'fr'), 'fr');
    return [500, 'le fichier n’est pas sorti'];
}

/** Les octets du classeur. RuntimeException si ZipArchive manque ou n'écrit pas. */
function xlsxClasseur(array $feuilles): string
{
    if (!class_exists('ZipArchive')) { throw new RuntimeException('l’extension zip de PHP manque'); }
    if ($feuilles === []) { throw new InvalidArgumentException('un classeur sans feuille'); }
    $noms = [];
    foreach ($feuilles as $i => $f) { $noms[$i] = xlsxNomFeuille((string) ($f['nom'] ?? ''), $noms, $i + 1); }
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    if ($tmp === false) { throw new RuntimeException('pas de fichier temporaire'); }
    $z = new ZipArchive();
    if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) { @unlink($tmp); throw new RuntimeException('le classeur ne s’ouvre pas'); }
    $n = count($feuilles);
    $types = '';
    $rels = '';
    $liste = '';
    $filtres = '';
    for ($i = 1; $i <= $n; $i++) {
        $types .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        $liste .= '<sheet name="' . xlsxAttr($noms[$i - 1]) . '" sheetId="' . $i . '" r:id="rId' . $i . '"/>';
        [$xml, $plage] = xlsxFeuille($feuilles[$i - 1]);
        if ($plage !== null) {
            $filtres .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . ($i - 1) . '" hidden="1">' . xlsxTexte("'" . str_replace("'", "''", $noms[$i - 1]) . "'!" . $plage) . '</definedName>';
        }
        $z->addFromString('xl/worksheets/sheet' . $i . '.xml', $xml);
    }
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $types . '</Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<bookViews><workbookView/></bookViews><sheets>' . $liste . '</sheets>' . ($filtres !== '' ? '<definedNames>' . $filtres . '</definedNames>' : '') . '</workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels
        . '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/styles.xml', xlsxStyles());
    if (!$z->close()) { @unlink($tmp); throw new RuntimeException('le classeur ne s’écrit pas'); }
    $octets = (string) file_get_contents($tmp);
    @unlink($tmp);
    return $octets;
}

/** Un nom de feuille permis et unique : ni []:*?/\, 31 signes au plus, jamais vide. */
function xlsxNomFeuille(string $nom, array $deja, int $rang): string
{
    $nom = trim((string) preg_replace('/[\[\]:*?\/\\\\]+/u', ' ', $nom), " '");
    $nom = mb_substr($nom !== '' ? $nom : 'Feuille ' . $rang, 0, 31);
    $base = $nom; $k = 2;
    while (in_array(mb_strtolower($nom), array_map('mb_strtolower', $deja), true)) { $nom = mb_substr($base, 0, 27) . ' (' . $k++ . ')'; }
    return $nom;
}

/** Le texte d'un nœud XML : sans les caractères que XML 1.0 refuse. */
function xlsxTexte(string $s): string
{
    $s = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_convert_encoding($s, 'UTF-8', 'UTF-8'));
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function xlsxAttr(string $s): string { return xlsxTexte($s); }

/** « A », « B »… « AA » : la lettre d'une colonne (1 = A). */
function xlsxCol(int $i): string
{
    $s = '';
    while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m) . $s; $i = intdiv($i - 1, 26); }
    return $s;
}

/**
 * Les styles (cellXfs) : 0 défaut, 1 titre, 2 note, 3 en-tête, 4 €, 5 entier, 6 %, 7 % entier, 8 total, 9 total €,
 * 10 total entier, 11 total %, 12 intertitre (gras bordeaux), 13 total % entier, 14 date.
 */
function xlsxStyles(): string
{
    $xf = static fn (int $num, int $font, int $fill, int $border, string $align = '') => '<xf numFmtId="' . $num . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="' . $border . '" xfId="0"'
        . ($num ? ' applyNumberFormat="1"' : '') . ($font ? ' applyFont="1"' : '') . ($fill ? ' applyFill="1"' : '') . ($border ? ' applyBorder="1"' : '')
        . ($align !== '' ? ' applyAlignment="1"><alignment ' . $align . '/></xf>' : '/>');
    $X = [
        $xf(0, 0, 0, 0), $xf(0, 2, 0, 0), $xf(0, 3, 0, 0), $xf(0, 1, 2, 1, 'vertical="center" wrapText="1"'),
        $xf(164, 0, 0, 0), $xf(1, 0, 0, 0), $xf(165, 0, 0, 0), $xf(9, 0, 0, 0),
        $xf(0, 1, 0, 2), $xf(164, 1, 0, 2), $xf(1, 1, 0, 2), $xf(165, 1, 0, 2), $xf(0, 4, 0, 0), $xf(9, 1, 0, 2),
        $xf(166, 0, 0, 0),
    ];
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="3"><numFmt numFmtId="164" formatCode="#,##0.00\ &quot;€&quot;"/><numFmt numFmtId="165" formatCode="0.0\ %"/><numFmt numFmtId="166" formatCode="dd/mm/yyyy"/></numFmts>'
        . '<fonts count="5"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="12"/><name val="Calibri"/></font><font><i/><sz val="11"/><color rgb="FF777777"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF8D1D2C"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF5EFE4"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left/><right/><top/><bottom style="thin"><color rgb="FF8D1D2C"/></bottom><diagonal/></border>'
        . '<border><left/><right/><top style="thin"><color rgb="FF222222"/></top><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="' . count($X) . '">' . implode('', $X) . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
}

/** Le style d'une cellule de données (ou de total) selon son format. */
function xlsxStyle(string $f, bool $total = false): int
{
    if ($total) { return ['eur' => 9, 'int' => 10, 'pct' => 11, 'pct0' => 13][$f] ?? 8; }
    return ['eur' => 4, 'int' => 5, 'pct' => 6, 'pct0' => 7, 'date' => 14][$f] ?? 0;
}

/** Une cellule : '' si elle est vide. */
function xlsxCellule(string $ref, $v, int $s): string
{
    if (is_array($v)) { $v = $v['v'] ?? null; }
    if ($v === null || $v === '') { return $s ? '<c r="' . $ref . '" s="' . $s . '"/>' : ''; }
    $st = $s ? ' s="' . $s . '"' : '';
    if ($s === 14 && is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        $v = (int) ((new DateTimeImmutable('1899-12-30'))->diff(new DateTimeImmutable($v))->days);   // le n° de jour d'Excel
    }
    if ((is_int($v) || is_float($v)) && is_finite((float) $v)) {
        return '<c r="' . $ref . '"' . $st . '><v>' . (is_int($v) ? (string) $v : xlsxNombre($v)) . '</v></c>';
    }
    if (is_bool($v)) { $v = $v ? 'oui' : 'non'; }
    return '<c r="' . $ref . '"' . $st . ' t="inlineStr"><is><t xml:space="preserve">' . xlsxTexte((string) $v) . '</t></is></c>';
}

/** Un nombre écrit sans dépendre de la locale (le point décimal), au plus court. */
function xlsxNombre(float $x): string
{
    $s = rtrim(rtrim(sprintf('%.10F', $x), '0'), '.');
    return $s === '-0' || $s === '' ? '0' : $s;
}

/** Le format d'une cellule : celui qu'elle porte, sinon celui de sa colonne. */
function xlsxFormatDe($v, array $formats, int $c): string
{
    return is_array($v) && isset($v['f']) ? (string) $v['f'] : (string) ($formats[$c] ?? 'txt');
}

/** Le XML d'une feuille et la plage de son filtre (null sans filtre). */
function xlsxFeuille(array $f): array
{
    $E = array_values((array) ($f['entetes'] ?? []));
    $L = array_values((array) ($f['lignes'] ?? []));
    $F = array_values((array) ($f['formats'] ?? []));
    $W = array_values((array) ($f['largeurs'] ?? []));
    $nc = max(1, count($E));
    $rang = 0;
    $rows = [];
    $fusions = [];
    $rangee = static function (array $cells) use (&$rang, &$rows): void {
        $rang++;
        $rows[] = '<row r="' . $rang . '">' . implode('', $cells) . '</row>';
    };
    $rangee([xlsxCellule('A1', (string) ($f['titre'] ?? ''), 1)]);
    $rangee([xlsxCellule('A2', (string) ($f['note'] ?? ''), 2)]);
    $rangee(array_map(static fn ($c, $i) => xlsxCellule(xlsxCol($i + 1) . '3', (string) $c, 3), $E, array_keys($E)));
    foreach ($L as $l) {
        $l = array_values((array) $l);
        $r = $rang + 1;
        $rangee(array_map(static fn ($v, $i) => xlsxCellule(xlsxCol($i + 1) . $r, $v, xlsxStyle(xlsxFormatDe($v, $F, $i))), $l, array_keys($l)));
    }
    $derniere = $rang;
    if (!empty($f['total'])) {
        $t = array_values((array) $f['total']);
        $t = array_pad($t, $nc, null);
        $r = $rang + 1;
        $rangee(array_map(static fn ($v, $i) => xlsxCellule(xlsxCol($i + 1) . $r, $v, xlsxStyle(xlsxFormatDe($v, $F, $i), true)), $t, array_keys($t)));
    }
    foreach ((array) ($f['apres'] ?? []) as $a) {
        $t = (string) ($a['t'] ?? 'lig');
        $v = array_values((array) ($a['v'] ?? []));
        $fa = array_values((array) ($a['f'] ?? []));
        $r = $rang + 1;
        if ($t === 'vide') { $rangee([]); continue; }
        if ($t === 'sec') { $rangee([xlsxCellule('A' . $r, (string) ($v[0] ?? ''), 12)]); continue; }
        if ($t === 'note') {
            $rangee([xlsxCellule('A' . $r, (string) ($v[0] ?? ''), 2)]);
            $k = max(1, (int) ($a['fus'] ?? $nc));
            if ($k > 1) { $fusions[] = 'A' . $r . ':' . xlsxCol($k) . $r; }
            continue;
        }
        $s = $t === 'ent' ? 3 : -1;
        $rangee(array_map(static fn ($x, $i) => xlsxCellule(xlsxCol($i + 1) . $r, $x, $s >= 0 ? $s : xlsxStyle(xlsxFormatDe($x, $fa, $i))), $v, array_keys($v)));
    }
    $plage = ($f['filtre'] ?? true) && $E !== [] ? '$A$3:$' . xlsxCol($nc) . '$' . max(3, $derniere) : null;
    $cols = '';
    foreach ($W as $i => $w) { $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . xlsxNombre((float) $w) . '" customWidth="1"/>'; }
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
        . '<dimension ref="A1:' . xlsxCol($nc) . max(1, $rang) . '"/>'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A4" sqref="A4"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>'
        . ($cols !== '' ? '<cols>' . $cols . '</cols>' : '')
        . '<sheetData>' . implode('', $rows) . '</sheetData>'
        . ($plage !== null ? '<autoFilter ref="' . str_replace('$', '', $plage) . '"/>' : '')
        . ($fusions !== [] ? '<mergeCells count="' . count($fusions) . '">' . implode('', array_map(static fn ($m) => '<mergeCell ref="' . $m . '"/>', $fusions)) . '</mergeCells>' : '')
        . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
        . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
        . '</worksheet>';
    return [$xml, $plage];
}
