<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/fiche_technique_tfb.php, panel/src/prix_produit.php, panel/src/produits_tfb.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

const FTE_SOUS_MAX = 12;

/** Un texte de TF Buddy, sans espaces autour ; '' pour ce qui n'est pas un scalaire. */
function fteTxt(mixed $v): string { return is_scalar($v) ? trim((string) $v) : ''; }

/** Un nombre de TF Buddy (texte ou nombre), null sinon. */
function fteNb(mixed $v): ?float { return is_numeric($v) ? (float) $v : null; }

/** Un nombre dit à la belge : 1,2 ; 640 ; 0,05 (trois décimales au plus, sans zéros inutiles). */
function fteDit(float $v): string
{
    $s = rtrim(rtrim(number_format($v, 3, ',', ' '), '0'), ',');
    return $s === '-0' ? '0' : $s;
}

/** Les allergènes d'un élément ou de la fiche : codes ou noms, en liste ou en texte « a,b » ; noms du panel. */
function fteAllergenes(mixed $l): array
{
    if (is_string($l)) { $l = explode(',', $l); }
    $out = [];
    foreach (is_array($l) ? $l : [] as $a) {
        $n = pdtAllergene($a);
        $n = trim($n);
        if ($n !== '') { $out[mb_strtolower($n)] = mb_strtoupper(mb_substr($n, 0, 1)) . mb_substr($n, 1); }
    }
    return array_values($out);
}

/** Les temps d'une préparation : [{nom, min}] (les types de préparation et leur durée en secondes). */
function fteTemps(mixed $prep): array
{
    $out = [];
    foreach (is_array($prep['types'] ?? null) ? $prep['types'] : [] as $t) {
        if (!is_array($t)) { continue; }
        $s = fteNb($t['duration_second'] ?? null);
        $n = fteTxt($t['name'] ?? '');
        if ($n !== '' || ($s !== null && $s > 0)) { $out[] = ['nom' => $n, 'min' => $s !== null && $s > 0 ? round($s / 60, 1) : null]; }
    }
    return $out;
}

/** Les étapes d'une préparation, dans l'ordre de leur numéro, sans les vides. */
function fteEtapes(mixed $prep): array
{
    $E = array_values(array_filter(is_array($prep['steps'] ?? null) ? $prep['steps'] : [],
        static fn ($s) => is_array($s) ? fteTxt($s['step_description'] ?? $s['description'] ?? '') !== '' : fteTxt($s) !== ''));
    usort($E, static fn ($a, $b) => (int) (is_array($a) ? ($a['step_number'] ?? 0) : 0) <=> (int) (is_array($b) ? ($b['step_number'] ?? 0) : 0));
    return array_map(static fn ($s) => (string) preg_replace('/\s*\R\s*/u', ' ', is_array($s) ? fteTxt($s['step_description'] ?? $s['description'] ?? '') : fteTxt($s)), $E);
}

/** Les compétences d'une fiche : `competences`, sinon `object.required_competences`. */
function fteCompetences(array $d): array
{
    $L = is_array($d['competences'] ?? null) && $d['competences'] ? $d['competences'] : (is_array($d['object']['required_competences'] ?? null) ? $d['object']['required_competences'] : []);
    $out = [];
    foreach ($L as $c) { $n = is_array($c) ? fteTxt($c['name'] ?? '') : fteTxt($c); if ($n !== '') { $out[mb_strtolower($n)] ??= $n; } }
    return array_values($out);
}

/** La photo principale d'une fiche, en https sur l'hôte de TF Buddy seulement (pdtPhotoUrl) ; null sinon. */
function ftePhoto(array $d): ?string
{
    $ph = is_array($d['photos'] ?? null) ? $d['photos'] : [];
    $o = is_array($d['object'] ?? null) ? $d['object'] : [];
    foreach ([$ph['main_photo'] ?? null, $ph['main_photo_path'] ?? null, $o['main_photo_path'] ?? null, $ph['shop_photo_path'] ?? null, $o['shop_photo_path'] ?? null, $ph['photo_1'] ?? null, $ph['photo_1_path'] ?? null] as $c) {
        $u = pdtPhotoUrl($c);
        if ($u !== null) { return $u; }
    }
    return null;
}

/** Les identifiants des sous-recettes d'une recette, à toute profondeur, sans doublon, FTE_SOUS_MAX au plus. */
function fteSousRecettes(array $d): array
{
    $ids = [];
    $marche = static function (array $E) use (&$marche, &$ids): void {
        foreach ($E as $e) {
            if (!is_array($e) || ($e['type'] ?? null) !== 'sub-recipe') { continue; }
            $id = (int) ($e['recipe_id'] ?? 0);
            if ($id > 0 && count($ids) < FTE_SOUS_MAX) { $ids[$id] = $id; }
            $marche(is_array($e['elements'] ?? null) ? $e['elements'] : []);
        }
    };
    $marche(is_array($d['recipe']['elements'] ?? null) ? $d['recipe']['elements'] : []);
    return array_values($ids);
}

/** Un repère de la fiche : {k, v, s} ; vide, il le dit. */
function fteFait(string $k, string $v, string $s = ''): array
{
    return $v === '' ? ['k' => $k, 'v' => '—', 's' => 'non renseigné dans TF Buddy', 'vide' => true] : ['k' => $k, 'v' => $v, 's' => $s];
}

/**
 * La fiche technique telle que l'onglet la montre. Fonction pure.
 *   $d       la fiche brute (`data` de technical-sheet/raw)
 *   $sous    les fiches brutes des sous-recettes, par identifiant de recette (leur mise en œuvre)
 *   $estSous true pour la fiche d'une sous-recette (les quantités sont celles du lot de base)
 */
function fteFiche(array $d, array $sous = [], bool $estSous = false): array
{
    $o = is_array($d['object'] ?? null) ? $d['object'] : [];
    $r = is_array($d['recipe'] ?? null) ? $d['recipe'] : [];
    $allerg = []; foreach (fteAllergenes($o['allergene'] ?? $o['allergens'] ?? '') as $a) { $allerg[mb_strtolower($a)] = $a; }

    // L'ordre du travail (RecipeWorkPlan de l'application cuisine) : chaque sous-recette devient une carte ; ses
    // quantités sont celles qu'il faut pour une pièce (le lot de base pour la fiche d'une sous-recette).
    $cartes = []; $vu = 0;
    $visite = static function (array $E, ?float $ratio, int $prof) use (&$visite, &$cartes, &$vu, &$allerg): array {
        $lignes = [];
        foreach ($E as $e) {
            if (!is_array($e)) { continue; }
            $estS = ($e['type'] ?? null) === 'sub-recipe';
            $brut = fteNb($e['recipe_quantity'] ?? $e['quantity'] ?? null);
            $req = !$estS && $prof > 0 ? fteNb($e['required_quantity'] ?? null) : null;
            $q = $req ?? ($ratio === null || $brut === null ? null : $brut * $ratio);
            $u = fteTxt($e['unit_name'] ?? $e['unit'] ?? '');
            $ligne = ['nom' => fteTxt($e['name'] ?? '') ?: '—', 'q' => $q === null ? null : round($q, 4), 'u' => $u, 'ref' => null,
                'emballage' => !empty($e['is_part_of_package'])];
            if (!$estS) { foreach (fteAllergenes($e['allergens'] ?? []) as $a) { $allerg[mb_strtolower($a)] = $a; } }
            if ($estS) {
                $lot = fteNb($e['yield_quantity'] ?? null) ?? 0.0;
                $enfants = is_array($e['elements'] ?? null) ? $e['elements'] : [];
                if ($lot <= 0) { foreach ($enfants as $c) { if (is_array($c) && fteTxt($c['unit_name'] ?? $c['unit'] ?? '') === $u && ($x = fteNb($c['recipe_quantity'] ?? $c['quantity'] ?? null)) !== null) { $lot += $x; } } }
                $sousL = $visite($enfants, $q !== null && $lot > 0 ? $q / $lot : null, $prof + 1);
                $id = (int) ($e['recipe_id'] ?? 0);
                $cle = $id > 0 ? 'r' . $id : 'n' . mb_strtolower($ligne['nom']);
                if (isset($cartes[$cle])) {
                    // La même sous-recette employée deux fois : une carte, les quantités additionnées.
                    $C = &$cartes[$cle];
                    $C['pour'] = $C['pour'] === null || $q === null ? null : round($C['pour'] + $q, 4);
                    foreach ($sousL as $i => $l) { if (isset($C['lignes'][$i])) { $C['lignes'][$i]['q'] = $C['lignes'][$i]['q'] === null || $l['q'] === null ? null : round($C['lignes'][$i]['q'] + $l['q'], 4); } }
                    unset($C);
                } else {
                    $cartes[$cle] = ['cle' => $cle, 'id' => $id > 0 ? $id : null, 'nom' => $ligne['nom'], 'pour' => $q === null ? null : round($q, 4), 'u' => $u,
                        'lot' => $lot > 0 ? round($lot, 4) : null, 'lignes' => $sousL, 'deps' => array_values(array_filter(array_column($sousL, 'ref'))), 'vu' => $vu++];
                }
                $ligne['ref'] = $cle;
            }
            $lignes[] = $ligne;
        }
        return $lignes;
    };
    $racine = $visite(is_array($r['elements'] ?? null) ? $r['elements'] : [], 1.0, 0);

    foreach ($cartes as $cle => $C) {
        $f = is_array($sous[$C['id'] ?? 0] ?? null) ? $sous[$C['id']] : [];
        $prep = is_array($f['preparation'] ?? null) ? $f['preparation'] : [];
        $cartes[$cle] += ['temps' => fteTemps($prep), 'etapes' => fteEtapes($prep)];
    }
    // Chaque sous-recette avant ce qui l'emploie ; parmi les prêtes, la plus longue d'abord.
    $reste = $cartes; $fait = []; $ordre = [];
    $duree = static fn (array $C) => array_sum(array_map(static fn ($t) => (float) ($t['min'] ?? 0), $C['temps']));
    while ($reste) {
        $pretes = array_filter($reste, static fn ($C) => !array_diff($C['deps'], array_keys($fait)));
        if (!$pretes) { $pretes = $reste; }   // une boucle dans les données : on avance plutôt que perdre une préparation
        uasort($pretes, static fn ($a, $b) => [$duree($b), $a['vu']] <=> [$duree($a), $b['vu']]);
        $C = reset($pretes);
        $ordre[] = $C; $fait[$C['cle']] = true; unset($reste[$C['cle']]);
    }
    $prepR = is_array($d['preparation'] ?? null) ? $d['preparation'] : [];
    $rend = fteNb($r['yield_quantity'] ?? null);
    $uR = fteTxt($r['unit_name'] ?? '');
    $ordre[] = ['cle' => 'final', 'id' => null, 'nom' => fteTxt($o['name'] ?? '') ?: fteTxt($r['name'] ?? ''), 'pour' => null, 'u' => $uR,
        'lot' => $estSous && $rend !== null && $rend > 0 ? round($rend, 4) : null, 'lignes' => $racine, 'deps' => [], 'temps' => fteTemps($prepR), 'etapes' => fteEtapes($prepR), 'final' => true];
    $num = []; foreach ($ordre as $i => $C) { $num[$C['cle']] = $i + 1; }
    $out = [];
    foreach ($ordre as $i => $C) {
        $lignes = array_map(static fn ($l) => ['nom' => $l['nom'], 'q' => $l['q'], 'u' => $l['u'], 'ref' => $l['ref'] === null ? null : ($num[$l['ref']] ?? null)] + ($l['emballage'] ? ['emballage' => true] : []), $C['lignes']);
        $par = null;
        foreach ($ordre as $j => $D) { foreach ($D['lignes'] as $l) { if ($l['ref'] === $C['cle']) { $par = $par ?? $j + 1; } } }
        $out[] = ['n' => $i + 1, 'final' => !empty($C['final']), 'id' => $C['id'], 'nom' => $C['nom'], 'pour' => $C['pour'], 'u' => $C['u'], 'lot' => $C['lot'],
            'lignes' => $lignes, 'temps' => $C['temps'], 'etapes' => $C['etapes'], 'utilisePar' => $par];
    }

    // Les repères (les mêmes que l'application cuisine) ; un repère vide le dit.
    $temp = fteNb($o['storage_temperature'] ?? null);
    $stNom = fteTxt($o['storage_name'] ?? ''); $stDesc = fteTxt($o['storage_description'] ?? '');
    $stock = fteFait('Stockage', $temp !== null ? fteDit($temp) . ' °C' : ($stNom !== '' ? $stNom : $stDesc), $temp !== null ? ($stNom !== '' ? $stNom : $stDesc) : ($stNom !== '' ? $stDesc : ''));
    $vie = (string) pdtDuree($o['shelf_life_minutes'] ?? null);
    $conserv = fteFait('Conservation', $vie, fteTxt($o['shelf_life_category'] ?? ''));
    $posN = fteTxt($o['positioning_name'] ?? ''); $posD = fteTxt($o['positioning_description'] ?? '');
    $empl = fteFait('Emplacement', $posN !== '' ? $posN : $posD, $posN !== '' ? $posD : '');
    if ($estSous) {
        $faits = [fteFait('Rendement', $rend !== null && $rend > 0 ? fteDit($rend) . ($uR !== '' ? ' ' . $uR : '') : '', 'le lot de base'), $conserv, $stock, $empl];
    } else {
        $poids = fteNb($o['single_weight'] ?? null);
        $et = fteTxt($o['label_size'] ?? ''); $parEt = fteNb($o['quantity_per_label'] ?? null);
        $rMin = fteNb($o['reheating_time_minutes'] ?? null); $rDeg = fteNb($o['reheating_temperature_celsius'] ?? null);
        $faits = [$conserv, fteFait('Poids unitaire', $poids !== null && $poids > 0 ? fteDit($poids) . ' g' : ''), $stock, $empl,
            fteFait('Étiquette', (string) preg_replace('/\s*[xX×]\s*/u', ' × ', $et), $parEt !== null && $parEt > 0 ? fteDit($parEt) . ' par étiquette' : ''),
            $rMin !== null && $rMin > 0 ? ['k' => 'Réchauffage', 'v' => fteDit($rMin) . ' min', 's' => $rDeg !== null && $rDeg > 0 ? 'à ' . fteDit($rDeg) . ' °C' : '']
                : ['k' => 'Réchauffage', 'v' => 'aucun', 's' => 'pas de remise en température indiquée']];
    }

    $emb = [];
    $p = is_array($d['package'] ?? null) ? $d['package'] : [];
    foreach (is_array($p['materials'] ?? null) ? $p['materials'] : [] as $m) {
        if (!is_array($m) || fteTxt($m['name'] ?? '') === '') { continue; }
        $emb[] = ['nom' => fteTxt($m['name']), 'q' => fteNb($m['quantity'] ?? $m['required_quantity'] ?? null), 'u' => fteTxt($m['unit_name'] ?? '')];
    }

    return [
        'ok' => true, 'sous' => $estSous,
        'id' => (int) ($o['id'] ?? 0) ?: null,
        'nom' => fteTxt($o['name'] ?? '') ?: fteTxt($r['name'] ?? ''),
        'categorie' => fteTxt($o['category_name'] ?? ''),
        'photo' => ftePhoto($d),
        'faits' => $faits,
        'allergenes' => array_values($allerg),
        'vegetarien' => !empty($o['is_vegetarian']),
        'avantVente' => !empty($o['is_prepared_before_sales']),
        'cartes' => $out,
        'competences' => fteCompetences($d),
        'emballage' => ['nom' => fteTxt($p['name'] ?? ''), 'materiaux' => $emb],
    ];
}

/**
 * GET /dashboard/produits/fiche-technique?shop=&id=|sr= — la fiche par l'API de TF Buddy (compte du magasin d'abord),
 * puis les fiches de ses sous-recettes, de front.
 */
function ep_produits_fiche_technique(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0); $sr = (int) ($_GET['sr'] ?? 0);
    if ($id <= 0 && $sr <= 0) { http_response_code(400); return ['error' => 'produit ou sous-recette manquant']; }
    $chemin = $sr > 0 ? '/subrecipes/' . $sr . '/technical-sheet/raw?lang_code=fr' : '/products/' . $id . '/technical-sheet/raw?lang_code=fr';
    [$brut, $r] = achLire($chemin, 25);
    $d = achObjet($brut);
    if ($d === null || (!is_array($d['object'] ?? null) && !is_array($d['recipe'] ?? null))) {
        return achIllisible($r, $sr > 0 ? 'la fiche technique de cette sous-recette' : 'la fiche technique de ce produit');
    }
    $ids = fteSousRecettes($d); $sous = [];
    if ($ids) {
        $L = achParallele(array_combine(array_map(static fn ($x) => 's' . $x, $ids), array_map(static fn ($x) => '/subrecipes/' . $x . '/technical-sheet/raw?lang_code=fr', $ids)), 20);
        foreach ($ids as $x) { $f = achObjet($L['s' . $x] ?? null); if ($f !== null) { $sous[$x] = $f; } }
    }
    $F = fteFiche($d, $sous, $sr > 0);
    if ($sr > 0) { $F['id'] = $sr; } elseif ($F['id'] === null) { $F['id'] = $id; }
    $F['nSous'] = count($ids); $F['nSousLues'] = count($sous);
    return $F;
}

/** Le plancher d'un prix écrit : la part du prix en caisse sous laquelle on n'écrit pas. */
const PXP_PLANCHER = 0.5;

/** Première valeur numérique parmi des clés. */
function pxpNum(array $x, array $cles): ?float
{
    foreach ($cles as $k) { if (isset($x[$k]) && is_numeric($x[$k])) { return (float) $x[$k]; } }
    return null;
}

/** Un prix TTC arrondi aux 5 centimes les plus proches. */
function pxpArrondi5(float $p): float
{
    return round(round($p * 20) / 20, 2);
}

function pxpEur(float $v): string { return number_format($v, 2, ',', ' ') . ' €'; }

/** Un prix tapé (« 1,93 », « 4.9 ») : [prix | null, erreur | null]. Le format seulement ; les règles sont celles du plan. */
function pxpPrixTape($v): array
{
    $t = str_replace(',', '.', trim(is_scalar($v) ? (string) $v : ''));
    if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $t)) { return [null, 'un prix en euros, deux décimales au plus (ex. 4.90)']; }
    return [round((float) $t, 2), null];
}

/** Un prix porté au-dessus du maximum du réseau (la même règle partout). */
function pxpHorsMax(?float $prix, ?float $max): bool
{
    return $prix !== null && $prix > 0 && $max !== null && $max > 0 && $prix > $max + 0.005;
}

/** Ce qui se dit d'un prix au-dessus du maximum du réseau (la liste des Tarifs, l'aperçu des deux écrans). */
function pxpHorsMaxTexte(float $prix, float $max): string
{
    return 'Le prix en caisse (' . pxpEur($prix) . ') est au-dessus du maximum du réseau (' . pxpEur($max) . ').';
}

/**
 * Ce que l'on change : le produit (son `portion_price`) ou une de ses portions (son prix au magasin), depuis la ligne de
 * products/available. Fonction pure. → {type, pid, portion, nom, tva, part, avant, max, cout, coutEtat} ; null si la
 * portion n'est pas de ce produit. `cout` : le coût TTC de la recette (de la pièce entière, ou de la portion écrite) et
 * son état (complet | partiel | manquant), lus comme la colonne « Coût » des Tarifs (pdtCout).
 */
function pxpCible(array $l, ?int $portion = null): ?array
{
    $nom = '';
    foreach (['base_name', 'name', 'product_name'] as $k) { if (!empty($l[$k]) && is_string($l[$k])) { $nom = trim($l[$k]); break; } }
    $pid = (int) ($l['id'] ?? $l['id_product'] ?? $l['product_id'] ?? 0);
    $tva = pxpNum($l, ['tax_value_percent', 'tax_val_perc']);
    $pos = static fn (?float $v) => $v !== null && $v > 0 ? round($v, 2) : null;
    $cout = static fn ($m, $repli): array => pdtCout(is_array($m) ? $m : null, $repli);
    if ($portion !== null) {
        foreach ((array) ($l['portions'] ?? []) as $o) {
            if (!is_array($o) || (int) ($o['id'] ?? $o['product_portion_id'] ?? 0) !== $portion) { continue; }
            $lib = '';
            foreach (['label', 'portion_type'] as $k) { if (!empty($o[$k]) && is_scalar($o[$k])) { $lib = trim((string) $o[$k]); break; } }
            [$ct, $ce] = $cout($o['manufacturing'] ?? null, $o['calculated_cost']['gross'] ?? null);
            return ['type' => 'portion', 'pid' => $pid, 'portion' => $portion, 'nom' => $nom . ' · ' . ($lib !== '' ? $lib : 'portion'), 'tva' => $tva, 'part' => 1.0,
                'avant' => $pos(pxpNum($o, ['shop_price_gross', 'shop_price'])), 'max' => $pos(pxpNum($o, ['max_shop_price_gross', 'max_shop_price'])),
                'cout' => $ct, 'coutEtat' => $ce];
        }
        return null;
    }
    $divisible = (int) ($l['is_divisible'] ?? 0) === 1;
    $taille = pxpNum($l, ['portion_size']);
    [$ct, $ce] = $cout($l['manufacturing'] ?? null, $l['recipe_cost_gross'] ?? null);
    return ['type' => 'produit', 'pid' => $pid, 'portion' => null, 'nom' => $nom, 'tva' => $tva,
        'part' => $divisible && $taille !== null && $taille > 0 && $taille <= 1 ? $taille : 1.0,
        'avant' => $pos(pxpNum($l, ['portion_price_gross', 'portion_price'])), 'max' => $pos(pxpNum($l, ['max_portion_price'])),
        'cout' => $ct, 'coutEtat' => $ce];
}

/**
 * La perte d'un prix écrit sous le coût de la recette : (coût TTC − prix écrit TTC
 * ÷ part) ÷ (1 + TVA), hors TVA comme le reste de la fiche, au centime, à partir de 0,01 € ; null quand le prix couvre le
 * coût, et quand le coût n'est pas complet (inconnu ou partiel : on ne dit pas une perte qu'on ne sait pas) ou la TVA
 * inconnue. La marge de la recette seule (ni le personnel, ni les frais). Fonction pure.
 */
function pxpPerte(array $c, float $ecrit): ?float
{
    $cout = $c['cout'] ?? null; $tva = $c['tva'] ?? null; $part = (float) ($c['part'] ?? 1.0) ?: 1.0;
    if (($c['coutEtat'] ?? '') !== 'complet' || !is_numeric($cout) || (float) $cout <= 0 || $tva === null || $ecrit <= 0) { return null; }
    $v = round(((float) $cout - $ecrit / $part) / (1 + (float) $tva / 100), 2);
    return $v >= 0.01 ? $v : null;
}

/** Ce qui se dit d'une perte, la même phrase dans les deux écrans et dans le refus : « marge négative : −0,10 € par pièce ». */
function pxpPerteTexte(float $perte, string $type): string
{
    return 'marge négative : −' . str_replace(' ', "\u{a0}", pxpEur($perte)) . ' par ' . ($type === 'portion' ? 'portion' : 'pièce');
}

/**
 * Le plan d'un prix TTC demandé pour ce que l'on change (la portion écrite). Fonction pure. Rend {tva, part, avant,
 * avantPiece, demande, ecrit, arrondi, pieceTtc, pieceHt, max, horsMax, change, erreur, bloque: max | inchange | tva | bas
 * | null, texte, perte, perteTexte} ; `perte` seulement pour un prix qui s'écrit (ni refusé, ni inchangé).
 */
function pxpPlanTtc(array $c, float $demande): array
{
    $part = (float) ($c['part'] ?? 1.0) ?: 1.0;
    $avant = $c['avant'] ?? null; $max = $c['max'] ?? null; $tva = $c['tva'] ?? null;
    $p = ['tva' => $tva, 'part' => $part, 'avant' => $avant, 'avantPiece' => $avant !== null ? round($avant / $part, 2) : null, 'demande' => round($demande, 2),
        'ecrit' => null, 'arrondi' => false, 'pieceTtc' => null, 'pieceHt' => null, 'max' => $max, 'horsMax' => pxpHorsMax($avant, $max),
        'change' => false, 'erreur' => null, 'bloque' => null, 'texte' => '', 'perte' => null, 'perteTexte' => null];
    $ecrit = pxpArrondi5($demande);
    if ($ecrit <= 0) { $p['erreur'] = 'Ce prix est trop bas pour être écrit.'; $p['bloque'] = 'bas'; $p['texte'] = $p['erreur']; return $p; }
    $p['ecrit'] = $ecrit;
    $p['arrondi'] = abs($ecrit - $demande) >= 0.005;
    $p['pieceTtc'] = round($ecrit / $part, 2);
    $p['pieceHt'] = $tva !== null ? round($ecrit / $part / (1 + $tva / 100), 2) : null;
    $p['change'] = $avant === null || abs($ecrit - $avant) >= 0.005;
    if ($avant !== null && $ecrit < PXP_PLANCHER * $avant - 0.005) {
        // pas écrit d'ici (0,05 € au lieu de 1,70 € passait après un simple aperçu). Garde-fou prudent : la baisse se fait
        // en deux fois, ou dans TF Buddy.
        $p['erreur'] = 'Moins de la moitié du prix en caisse : ' . pxpEur($ecrit) . ' TTC demandé, ' . pxpEur((float) $avant)
            . ' TTC aujourd’hui. Une baisse aussi forte ne s’écrit pas d’ici : vérifiez le prix.';
        $p['bloque'] = 'bas';
    } elseif ($max !== null && $ecrit > $max + 0.005) {
        $p['erreur'] = 'Au-dessus du prix maximum du réseau : ' . pxpEur($ecrit) . ' TTC demandé, ' . pxpEur($max) . ' TTC au plus.';
        $p['bloque'] = 'max';   // la fiche propose alors d'en faire la demande au réseau (helpdesk)
    } elseif (!$p['change']) {
        $p['bloque'] = 'inchange';
        $p['erreur'] = 'TF Buddy porte déjà ce prix : ' . pxpEur($ecrit) . ' TTC.';
    } elseif (($perte = pxpPerte($c, $ecrit)) !== null) {
        // Sous le coût de la recette (décision 17) : dit à l'aperçu ; l'écriture attend la case (pxpEcrire, `aPerte`).
        $p['perte'] = $perte;
        $p['perteTexte'] = pxpPerteTexte($perte, (string) ($c['type'] ?? 'produit'));
    }
    $p['texte'] = pxpTexte($p);
    return $p;
}

/** Le plan d'un prix testé hors TVA, la pièce entière (la fiche produit). Fonction pure. */
function pxpPlanHt(array $c, float $prixHt): array
{
    $tva = $c['tva'] ?? null;
    if ($tva === null || $tva < 0 || $tva > 30) {
        $e = 'TF Buddy ne donne pas la TVA de ce produit : le prix TTC ne se calcule pas.';
        return ['tva' => $tva, 'part' => $c['part'] ?? 1.0, 'avant' => $c['avant'] ?? null, 'avantPiece' => null, 'demande' => null, 'ecrit' => null, 'arrondi' => false,
            'pieceTtc' => null, 'pieceHt' => null, 'max' => $c['max'] ?? null, 'horsMax' => pxpHorsMax($c['avant'] ?? null, $c['max'] ?? null), 'change' => false,
            'erreur' => $e, 'bloque' => 'tva', 'texte' => $e, 'perte' => null, 'perteTexte' => null];
    }
    return pxpPlanTtc($c, $prixHt * (1 + $tva / 100) * (float) ($c['part'] ?? 1.0));
}

/** La phrase de l'aperçu, la même dans les Tarifs et dans la fiche : ce qui sera écrit, l'arrondi, le maximum. */
function pxpTexte(array $p): string
{
    $hors = $p['horsMax'] && $p['avant'] !== null && $p['max'] !== null ? ' ' . pxpHorsMaxTexte((float) $p['avant'], (float) $p['max']) : '';
    if ($p['erreur'] !== null) { return $p['erreur'] . ($p['bloque'] === 'max' ? '' : $hors); }
    $t = 'En caisse : ' . ($p['avant'] !== null ? pxpEur((float) $p['avant']) . ' → ' : '') . pxpEur((float) $p['ecrit']) . ' TTC'
        . ($p['part'] < 1 ? ' la portion (' . pxpEur((float) $p['pieceTtc']) . ' la pièce entière)' : '')
        . ($p['arrondi'] ? ' (' . pxpEur((float) $p['demande']) . ' arrondi aux 5 centimes)' : '')
        . ($p['pieceHt'] !== null ? ', soit ' . pxpEur((float) $p['pieceHt']) . ' hors TVA' . ($p['part'] < 1 ? ' la pièce' : '') : '')
        . ($p['max'] !== null ? ' · maximum du réseau ' . pxpEur((float) $p['max']) : '') . '.';
    return $t . $hors;
}

/** La ligne d'un produit dans une liste products/available, null s'il n'y est pas. Fonction pure. */
function pxpLigne(array $lignes, int $pid): ?array
{
    foreach ($lignes as $l) {
        if (is_array($l) && (int) ($l['id'] ?? $l['id_product'] ?? $l['product_id'] ?? 0) === $pid) { return $l; }
    }
    return null;
}

/**
 * La ligne d'un produit en vente du magasin, lue dans TF Buddy : [ligne | null, réponse (+ absent)]. `economics` comme la
 * lecture des Tarifs (décision 17) : la ligne porte alors le coût de la recette (`manufacturing`), sans lecture de plus.
 */
function pxpLigneLue(int $shop, int $pid): array
{
    [$d, $r] = achLire('/shops/' . $shop . '/products/available?include=portions,economics', 40);
    if ($d === null) { return [null, $r]; }
    $l = pxpLigne(achListe($d), $pid);
    return $l !== null ? [$l, $r] : [null, $r + ['absent' => true]];
}

function pxpEnvoi(int $shop, array $c, float $prix): array
{
    $txt = number_format($prix, 2, '.', '');
    if ($c['type'] === 'portion') {
        return ['methode' => 'PATCH', 'route' => '/shops/' . $shop . '/product-portions/' . $c['portion'] . '/price', 'corps' => ['price' => $txt]];
    }
    $pid = (int) $c['pid'];
    return ['methode' => 'PATCH', 'route' => '/shops/' . $shop . '/products/' . $pid . '/price', 'corps' => ['id_product' => $pid, 'portion_price' => $txt]];
}

/** Le prix relu après l'écriture, et la marge d'un produit : [prix | null, marge | null]. */
function pxpRelire(int $shop, array $c, array $reponse): array
{
    if ($c['type'] === 'portion') {
        $o = is_array($reponse['corps'] ?? null) ? (achObjet($reponse['corps']) ?? []) : [];
        $v = pxpNum($o, ['shop_price_gross', 'shop_price', 'price']);
        return [$v !== null && $v > 0 ? $v : null, null];
    }
    [$d] = achLire('/shops/' . $shop . '/products/' . $c['pid'] . '?include=economics', 20);
    $o = is_array($d) ? (achObjet($d) ?? []) : [];
    if (isset($o['product']) && is_array($o['product'])) { $o = $o['product'] + $o; }
    $v = pxpNum($o, ['portion_price_gross', 'portion_price', 'price', 'sale_price']);
    $m = is_array($o['economics'] ?? null) ? pxpNum($o['economics'], ['margin_percent']) : null;
    return [$v !== null && $v > 0 ? $v : null, $m];
}

/**
 * L'UNIQUE écrivain du prix de vente d'un magasin. $ttc (les Tarifs) ou $ht (la fiche) ; $portion pour une portion ;
 * $depuis : « tarifs » ou « fiche », pour le journal. L'aperçu lit et calcule sans rien écrire, et dit si le compte du
 * magasin est là (`magasin`). $aPerte : la case « Je vends ce produit à perte », exigée pour écrire un prix sous le coût de
 * la recette (`perte` du plan) — sans elle, 409 et rien n'est envoyé. Voir l'en-tête.
 */
function pxpEcrire(int $shop, int $pid, ?int $portion, ?float $ttc, ?float $ht, bool $apercu, string $depuis, bool $aPerte = false): array
{
    if ($shop <= 0 || $pid <= 0) { http_response_code(400); return ['error' => 'magasin et produit attendus']; }
    [$l, $r] = pxpLigneLue($shop, $pid);
    if ($l === null) {
        if (empty($r['absent'])) { return achEchec($r, 'la lecture du produit'); }
        http_response_code(404); return ['error' => 'Ce produit n’est pas en vente dans ce magasin : son prix ne se règle pas d’ici.'];
    }
    $c = pxpCible($l, $portion);
    if ($c === null) { http_response_code(404); return ['error' => 'Cette portion n’est pas de ce produit.']; }
    $p = $ht !== null ? pxpPlanHt($c, $ht) : pxpPlanTtc($c, (float) $ttc);
    $refus = tfaBonMagasin($shop, 'le changement d’un prix');
    $base = ['shop' => $shop, 'pid' => $pid, 'portion' => $portion, 'nom' => $c['nom'], 'prixHt' => $ht] + $p
        + ['magasin' => $refus === null, 'compte' => $refus !== null ? (string) ($refus['texte'] ?? $refus['error']) : null];
    if ($apercu) { http_response_code(200); return ['ok' => $p['erreur'] === null, 'apercu' => true] + $base; }
    if ($p['erreur'] !== null) { http_response_code(422); return ['error' => $p['erreur']] + $base; }
    if ($refus !== null) { http_response_code(!empty($refus['refus']) ? 403 : 503); return $refus + $base; }
    if ($p['perte'] !== null && !$aPerte) {
        // Sous le coût de la recette, sans la case (décision 17) : rien n'est envoyé. Un onglet ouvert avant la mise en ligne
        // n'a pas la case : le message le dit.
        http_response_code(409);
        return ['error' => 'Marge négative : ' . mb_substr((string) $p['perteTexte'], mb_strlen('marge négative : ')) . '. Cochez « Je vends '
            . ($c['type'] === 'portion' ? 'cette portion' : 'ce produit') . ' à perte » pour confirmer ce prix (rechargez la page si la case n’apparaît pas).',
            'bloque' => 'perte'] + $base;
    }

    $ecrit = (float) $p['ecrit'];
    $e = pxpEnvoi($shop, $c, $ecrit);
    [$ok, $rep] = tfaEcrireMagasin($e['methode'], $e['route'], $e['corps']);
    [$relu, $marge] = $ok ? pxpRelire($shop, $c, $rep) : [null, null];
    $resultat = !$ok ? (!empty($rep['incertain']) ? 'incertain' : 'refuse') : ($relu === null || abs($relu - $ecrit) < 0.005 ? 'ok' : 'sans_effet');
    $echec = $ok ? null : pdtEchec($rep, 'ce prix');
    $message = match ($resultat) {
        'incertain' => (string) $echec['error'],
        'refuse' => (string) $echec['error'] . ' Rien n’a changé.',
        'sans_effet' => 'TF Buddy a accepté, mais le prix relu vaut ' . pxpEur((float) $relu) . ' : rien n’a changé.',
        default => 'Prix de ' . $c['nom'] . ' enregistré dans TF Buddy : ' . pxpEur($ecrit) . ' TTC' . ($p['avant'] !== null ? ' au lieu de ' . pxpEur((float) $p['avant']) : '')
            . ($p['part'] < 1 ? ' la portion' : '') . ($marge !== null ? ', marge ' . number_format($marge, 1, ',', ' ') . ' %' : '') . '.'
            . ($relu === null ? ' Le prix n’a pas pu être relu.' : ''),
    };
    tfaJournal('produits', $shop, 'prix de ' . $c['nom'] . ' (' . $depuis . ') : ' . ($p['avant'] === null ? '—' : number_format((float) $p['avant'], 2, ',', ' ')) . ' → '
        . number_format($ecrit, 2, ',', ' ') . ' € · ' . $resultat);
    if ($echec !== null) { return ['error' => $message, 'resultat' => $resultat] + $echec + $base; }
    return ['ok' => $resultat === 'ok', 'resultat' => $resultat, 'message' => $message, 'relu' => $relu !== null ? round($relu, 2) : null, 'marge' => $marge,
        'prix' => $relu !== null ? round($relu, 2) : $ecrit] + $base;
}

/** La case « Je vends ce produit à perte » dans le corps d'une écriture : `aPerte` à true (ou 1), rien d'autre. */
function pxpAPerte(array $b): bool
{
    $v = $b['aPerte'] ?? null;
    return $v === true || $v === 1 || $v === '1';
}

/** Le coefficient de prix d'une catégorie qui n'en dit pas (celui du panel). */
const PDT_COEF = 2.15;

/** Les langues de la liste des prix (manage.twig) ; it et pl : l'original de TF Buddy seulement. */
const PDT_LANGUES = ['fr', 'nl', 'en', 'it', 'pl'];

/**
 * Les mentions de la liste des prix composée (part 5, différents 4 et 7) : la liste ne prend que les produits en vente ce
 * jour-là, et la validité que l'original de TF Buddy écrit en tête de chaque page. {d} : la date.
 */
const PDT_MENTIONS_TARIFS = [
    'fr' => ['enVente' => 'Seulement les produits en vente le {d}.', 'valide' => 'Liste de prix valide au {d}. Les prix sont susceptibles de changer sans préavis.'],
    'nl' => ['enVente' => 'Alleen de producten die op {d} te koop zijn.', 'valide' => 'Prijslijst geldig op {d}. Prijzen kunnen zonder voorafgaande kennisgeving wijzigen.'],
    'en' => ['enVente' => 'Only the products on sale on {d}.', 'valide' => 'Price list valid on {d}. Prices are subject to change without notice.'],
];

/** Les contrôles de « En caisse » (`checks[].code`), dits au magasin ; `owner` dit qui peut les régler. */
const PDT_CONTROLES = [
    'PRODUCT_ACTIVE' => 'le produit est actif au réseau',
    'ORDINARY_PRODUCT' => 'c’est un produit vendu seul (pas un composant)',
    'CATEGORY_EXISTS' => 'sa catégorie existe',
    'CATEGORY_ASSIGNED' => 'il a une catégorie',
    'CATEGORY_GROUP_ASSIGNED' => 'sa catégorie est dans un groupe',
    'SHOP_SALE_ENABLED' => 'le réseau l’ouvre à la vente dans ce magasin',
    'ACTIVE_PERIOD' => 'une de ses périodes de vente couvre aujourd’hui',
    'SHOP_STATE_PRESENT' => 'le magasin le connaît',
    'PRICE_CONFIGURED' => 'il a un prix',
    'INVENTORY_INITIALIZED' => 'son stock a été compté une première fois',
    'STOCK_POSITIVE' => 'il en reste en stock',
];

/** Les raisons d'une perte (`top_reason`). */
const PDT_RAISONS = ['expiration' => 'date dépassée', 'damage' => 'abîmé', 'quality' => 'qualité', 'tasting' => 'dégustation', 'other_waste' => 'autre'];

/** Les types de mouvement de stock. */
const PDT_MOUVEMENTS = ['PRODUCTION' => 'production', 'SALE' => 'vente', 'WASTE' => 'perte', 'RETURN' => 'retour', 'ADJUSTMENT' => 'comptage',
    'DELIVERY' => 'livraison', 'TRANSFER_IN' => 'transfert reçu', 'TRANSFER_OUT' => 'transfert envoyé'];

/** Les raisons d'un mouvement de stock (`reason`, movements.twig : movement_reason_*), et le type qu'elles disent. */
const PDT_RAISONS_MVT = ['carryover' => 'report de la veille', 'damage' => 'abîmé', 'expiration' => 'date dépassée', 'inventory_gain' => 'comptage, en plus',
    'inventory_loss' => 'comptage, en moins', 'order_sale' => 'vente', 'other_waste' => 'autre perte', 'quality' => 'qualité', 'standard_production' => 'production',
    'tasting' => 'dégustation', 'physical_return' => 'retour physique'];

const PDT_RAISON_TYPE = ['carryover' => 'PRODUCTION', 'standard_production' => 'PRODUCTION', 'order_sale' => 'SALE', 'damage' => 'WASTE', 'expiration' => 'WASTE',
    'other_waste' => 'WASTE', 'quality' => 'WASTE', 'tasting' => 'WASTE', 'inventory_gain' => 'ADJUSTMENT', 'inventory_loss' => 'ADJUSTMENT', 'physical_return' => 'RETURN'];

const PDT_RAISONS_PERTE = ['expiration' => 'date dépassée', 'damage' => 'abîmé', 'quality' => 'qualité', 'tasting' => 'dégustation', 'other_waste' => 'autre (dites pourquoi)'];

const PDT_ALLERGENES = ['cereals_gluten' => 'Gluten', 'gluten' => 'Gluten', 'crustaceans' => 'Crustacés', 'eggs' => 'Œufs', 'fish' => 'Poisson',
    'peanuts' => 'Arachides', 'soybeans' => 'Soja', 'soy' => 'Soja', 'milk' => 'Lait', 'nuts' => 'Fruits à coque', 'celery' => 'Céleri',
    'mustard' => 'Moutarde', 'sesame_seeds' => 'Sésame', 'sesame' => 'Sésame', 'sulphur_dioxide_sulphites' => 'Sulfites', 'sulphites' => 'Sulfites',
    'lupin' => 'Lupin', 'molluscs' => 'Mollusques'];

/** Les refus nommés de TF Buddy sur ces écritures. */
const PDT_ERREURS = [
    'PRODUCT_PRICE_CONFLICTS_WITH_PROMOTION' => 'une promotion en cours fixe ce prix : changez-le après la promotion',
    'MISSING_PORTION_PRICE' => 'le prix manque',
    'INVENTORY_CONFLICT' => 'le stock a bougé depuis la lecture (une vente, une production) : relisez puis recomptez',
    'STOCK_CONFLICT' => 'le stock a bougé depuis la lecture (une vente, une production) : relisez puis recomptez',
];

function pdtNb($v): ?float { return is_numeric($v) ? (float) $v : null; }

/** Une quantité envoyée à TF Buddy : une chaîne, au plus quatre décimales, sans zéros inutiles (« 12 », « 0.5 »). */
function pdtEnvoi(float $q): string { $s = rtrim(rtrim(number_format(max(0.0, $q), 4, '.', ''), '0'), '.'); return $s === '' ? '0' : $s; }

/** Le coût d'un produit ou d'une portion (`manufacturing`) : [coût TTC | null, état 'complet'|'partiel'|'manquant']. */
function pdtCout(?array $m, $repli = null): array
{
    $statut = strtoupper(pclTexte($m['cost_status'] ?? ''));
    $c = pdtNb($m['manufacturing_cost']['gross'] ?? null);
    if ($c === null || $c <= 0) { $c = pdtNb($repli); }
    if ($c === null || $c < 0.005) { return [null, 'manquant']; }
    $etat = in_array($statut, ['COMPLETE_LOCAL', 'COMPLETE_REFERENCE', 'COMPLETE'], true) || (!empty($m['cost_complete']) && $statut === '') ? 'complet'
        : ($statut === 'PARTIAL' ? 'partiel' : ($statut === '' ? 'complet' : 'manquant'));
    return [round($c, 2), $etat];
}

/**
 * Le coefficient d'un prix (prix ÷ coût, TTC sur TTC) face à celui de sa catégorie : 'ok' au-dessus, 'att' à 70 % au
 * moins, 'ko' en dessous ; null sans coût sûr. (La règle du panel, price/manage.twig.)
 */
function pdtCoefEtat(?float $prix, ?float $cout, string $etatCout, float $cible): array
{
    if ($prix === null || $prix <= 0 || $cout === null || $cout <= 0 || $etatCout !== 'complet') { return [null, null]; }
    $k = round($prix / $cout, 2);
    return [$k, $k >= $cible ? 'ok' : ($k >= 0.7 * $cible ? 'att' : 'ko')];
}

/** Un produit en vente (`/shops/{s}/products/available?include=availability_periods,portions,economics`). */
function pdtProduit(array $p, array $coefs, array $caisse = [], array $concurrents = []): array
{
    $id = (int) ($p['id'] ?? 0);
    $idCat = (int) ($p['id_category'] ?? 0);
    $cible = (float) ($coefs[$idCat] ?? pdtNb($p['category']['price_coefficient'] ?? null) ?? PDT_COEF) ?: PDT_COEF;
    $prix = pdtNb($p['portion_price_gross'] ?? $p['portion_price'] ?? null);
    $max = pdtNb($p['max_portion_price'] ?? null);
    [$cout, $etat] = pdtCout(is_array($p['manufacturing'] ?? null) ? $p['manufacturing'] : null, $p['recipe_cost_gross'] ?? null);
    [$k, $kEtat] = pdtCoefEtat($prix, $cout, $etat, $cible);
    $marge = $etat === 'complet' && $prix > 0 ? pdtNb($p['economics']['margin_percent'] ?? null) : null;
    // Un produit vendu au poids ou à la découpe : TF Buddy ne donne pas sa marge (`economics` vide), le panel la calcule
    // sur le coût de la recette, à l'unité (ProductModel::calcMarge : (prix − recipe_cost_gross) / prix, sans décimale).
    if (!empty($p['is_divisible']) && $etat === 'complet' && $prix > 0 && ($rc = pdtNb($p['recipe_cost_gross'] ?? null)) !== null) {
        $marge = round(($prix - $rc) / $prix * 100, 0);
    }
    $attendue = pdtNb($p['expected_margin'] ?? null);
    $attendue = $attendue !== null && $attendue > 0 ? round($attendue, 1) : null;
    $P = [];
    foreach ((array) ($p['portions'] ?? []) as $o) {
        if (!is_array($o) || (isset($o['is_active']) && !(int) $o['is_active'])) { continue; }
        $op = pdtNb($o['shop_price_gross'] ?? $o['shop_price'] ?? null);
        [$oc, $oe] = pdtCout(is_array($o['manufacturing'] ?? null) ? $o['manufacturing'] : null, $o['calculated_cost']['gross'] ?? null);
        [$ok, $oke] = pdtCoefEtat($op, $oc, $oe, $cible);
        $om = ($m = pdtNb($o['max_shop_price_gross'] ?? $o['max_shop_price'] ?? null)) !== null && $m > 0 ? $m : null;
        $P[] = ['id' => (int) ($o['id'] ?? $o['product_portion_id'] ?? 0), 'nom' => pclTexte($o['label'] ?? $o['portion_label'] ?? $o['portion_type'] ?? '') ?: 'portion',
            'prix' => $op, 'max' => $om, 'horsMax' => pxpHorsMax($op, $om) ? pxpHorsMaxTexte((float) $op, (float) $om) : null,
            'aSonPrix' => !empty($o['has_shop_price']), 'pret' => !empty($o['is_ready_for_sale']), 'cout' => $oc, 'coutEtat' => $oe, 'coef' => $ok, 'coefEtat' => $oke,
            'marge' => $oe === 'complet' && $op > 0 ? pdtNb($o['margin']['percent'] ?? $o['economics']['margin_percent'] ?? null) : null];
    }
    $periodes = [];
    foreach ((array) ($p['availability_periods'] ?? []) as $x) { if (is_array($x) && (!isset($x['is_active']) || (int) $x['is_active'])) { $periodes[] = pclTexte($x['name'] ?? ''); } }
    return ['id' => $id, 'nom' => pclTexte($p['name'] ?? '') ?: 'produit n° ' . $id, 'categorie' => pclTexte($p['category_name'] ?? '') ?: 'sans catégorie', 'idCat' => $idCat,
        'tva' => (int) round((float) ($p['tax_val_perc'] ?? $p['tax_value_percent'] ?? 6)), 'poids' => !empty($p['is_divisible']),
        'prix' => $prix, 'max' => $max !== null && $max > 0 ? $max : null, 'horsMax' => pxpHorsMax($prix, $max) ? pxpHorsMaxTexte((float) $prix, (float) $max) : null, 'cout' => $cout, 'coutEtat' => $etat, 'coef' => $k, 'coefEtat' => $kEtat, 'coefCible' => round($cible, 2),
        'conseille' => $cout !== null && $etat === 'complet' ? round($cout * $cible, 2) : null, 'marge' => $marge !== null ? round($marge, 1) : null,
        'margeAttendue' => $attendue, 'margeEcart' => $attendue !== null && $marge !== null ? round($marge - $attendue, 1) : null, 'concurrents' => $concurrents[$id] ?? null,
        'caisse' => array_key_exists($id, $caisse) ? $caisse[$id] : null, 'periodes' => array_values(array_filter($periodes)), 'portions' => $P];
}

/** Le résumé des tarifs. */
function pdtResumeTarifs(array $L): array
{
    $r = ['n' => count($L), 'sansPrix' => 0, 'sousCoef' => 0, 'coutManquant' => 0, 'pasEnCaisse' => 0, 'margeNegative' => 0, 'horsMax' => 0, 'sousAttendue' => 0];
    foreach ($L as $p) {
        if ($p['horsMax'] !== null || array_filter($p['portions'], static fn ($o) => $o['horsMax'] !== null)) { $r['horsMax']++; }
        if (!($p['prix'] > 0) && $p['portions'] === []) { $r['sansPrix']++; }
        if ($p['coefEtat'] === 'ko') { $r['sousCoef']++; }
        if ($p['coutEtat'] !== 'complet') { $r['coutManquant']++; }
        if ($p['caisse'] === false) { $r['pasEnCaisse']++; }
        if ($p['marge'] !== null && $p['marge'] < 0) { $r['margeNegative']++; }
        if (($p['margeEcart'] ?? null) !== null && $p['margeEcart'] < 0) { $r['sousAttendue']++; }
    }
    return $r;
}

/**
 * Les prix relevés chez les concurrents (`/shops/{s}/benchmarks/analysis/my-products/competitors`, `data.breakdown[]` :
 * my_product_id, competitor_name, competitor_price_used, last_seen ; le panel les montre sous le prix) : par produit, la
 * fourchette et les relevés, du moins cher au plus cher. Rien d'autre ne sort.
 */
function pdtConcurrents($brut): array
{
    $o = achObjet($brut);
    $par = [];
    foreach ((array) ($o['breakdown'] ?? []) as $x) {
        if (!is_array($x)) { continue; }
        $id = (int) ($x['my_product_id'] ?? 0);
        $px = pdtNb($x['competitor_price_used'] ?? null);
        if ($id <= 0 || $px === null || $px <= 0) { continue; }
        $par[$id][] = ['nom' => mb_substr(pclTexte($x['competitor_name'] ?? ''), 0, 80) ?: 'concurrent', 'prix' => round($px, 2), 'vu' => caiJour($x['last_seen'] ?? '') ?: null];
    }
    $out = [];
    foreach ($par as $id => $R) {
        usort($R, static fn ($a, $b) => $a['prix'] <=> $b['prix'] ?: strcmp($a['nom'], $b['nom']));
        $px = array_column($R, 'prix');
        $m = intdiv(count($px), 2);
        $out[$id] = ['min' => $R[0]['prix'], 'max' => $R[count($R) - 1]['prix'], 'med' => count($px) % 2 ? $px[$m] : round(($px[$m - 1] + $px[$m]) / 2, 2), 'n' => count($R), 'releves' => array_slice($R, 0, 8)];
    }
    return $out;
}

/**
 * Un allergène dit au magasin (part 5, différent 5) : un code de TF Buddy (texte, ou `code` / `name` d'un objet) par son
 * nom du panel ; un nom déjà écrit reste tel quel ; un code inconnu sans ses « _ ». Fonction pure.
 */
function pdtAllergene(mixed $a): string
{
    $c = is_array($a) ? pclTexte($a['code'] ?? '') : '';
    $n = is_array($a) ? pclTexte($a['name'] ?? '') : pclTexte($a);
    foreach ([$c, $n] as $x) { if (isset(PDT_ALLERGENES[mb_strtolower($x)])) { return PDT_ALLERGENES[mb_strtolower($x)]; } }
    $n = $n !== '' ? $n : $c;
    return preg_match('/^[a-z0-9]+(?:_[a-z0-9]+)+$/', $n) ? str_replace('_', ' ', $n) : $n;
}

/** Une durée de vie en minutes, dite en jours, en heures ou en minutes. */
function pdtDuree($m): ?string
{
    $m = pdtNb($m);
    if ($m === null || $m <= 0) { return null; }
    if ($m >= 1440 && fmod($m, 1440) == 0.0) { $j = (int) ($m / 1440); return $j . ' jour' . ($j > 1 ? 's' : ''); }
    if ($m >= 60 && fmod($m, 60) == 0.0) { return (int) ($m / 60) . ' h'; }
    return (int) round($m) . ' min';
}

/** Un coût {net, gross} de TF Buddy : {ht, ttc} arrondis, null s'il manque. */
function pdtNetBrut($c): ?array
{
    if (!is_array($c)) { return null; }
    $n = pdtNb($c['net'] ?? null); $g = pdtNb($c['gross'] ?? null);
    return $n === null && $g === null ? null : ['ht' => $n !== null ? round($n, 2) : null, 'ttc' => $g !== null ? round($g, 2) : null];
}

function pdtFiche(array $p, ?array $rec, ?array $cout): array
{
    $oui = static fn ($v) => !empty($v) && $v !== '0' ? 'oui' : 'non';
    $nb = static fn ($v, int $d) => rtrim(rtrim(number_format((float) $v, $d, ',', ' '), '0'), ',');
    $A = [];
    $ajout = static function (string $l, $v) use (&$A): void { if ($v !== null && $v !== '') { $A[] = [$l, (string) $v]; } };
    $ajout('TVA', is_numeric($p['tax_val_perc'] ?? null) ? $nb($p['tax_val_perc'], 2) . ' %' : null);
    $ajout('Poids d’une pièce', is_numeric($p['single_weight'] ?? null) && (float) $p['single_weight'] > 0 ? $nb($p['single_weight'], 3) : null);
    $ajout('Conservation', pclTexte($p['storage_name'] ?? '') ?: null);
    $ajout('Durée de vie', pdtDuree($p['shelf_life_minutes'] ?? null));
    $ajout('Présentation', pclTexte($p['positioning_name'] ?? '') ?: null);
    $ajout('Prix conseillé par le réseau', is_numeric($p['suggested_sale_price'] ?? null) && (float) $p['suggested_sale_price'] > 0 ? number_format((float) $p['suggested_sale_price'], 2, ',', ' ') . ' €' : null);
    $ajout('Pièces par étiquette', is_numeric($p['quantity_per_label'] ?? null) && (float) $p['quantity_per_label'] > 0 ? $nb($p['quantity_per_label'], 2) : null);
    foreach ([['is_active', 'Actif au réseau'], ['is_vegetarian', 'Végétarien'], ['is_divisible', 'Vendu au poids ou à la découpe'], ['is_prepared_before_sales', 'Préparé avant la vente']] as [$k, $l]) {
        if (array_key_exists($k, $p) && $p[$k] !== null) { $ajout($l, $oui($p[$k])); }
    }
    $comp = array_values(array_filter(array_map(static fn ($c) => is_array($c) ? mb_substr(pclTexte($c['name'] ?? ''), 0, 80) : '', (array) ($p['required_competences'] ?? []))));
    // Les photos de la recette : https, l'hôte de TF Buddy seulement.
    $ph = [];
    foreach (['main_photo_path', 'shop_photo_path', 'photo_1_path', 'photo_2_path', 'photo_3_path'] as $k) { if (($u = pdtPhotoUrl($rec[$k] ?? null)) !== null && !in_array($u, $ph, true)) { $ph[] = $u; } }
    // Les allergènes : l'union de ceux des éléments, sous-recettes comprises ; les sous-recettes, pour leur fiche technique.
    $al = []; $sr = [];
    $tour = static function (array $E) use (&$tour, &$al, &$sr): void {
        foreach ($E as $e) {
            if (!is_array($e)) { continue; }
            foreach ((array) ($e['allergens'] ?? []) as $a) { $n = pdtAllergene($a); if ($n !== '') { $al[mb_strtolower($n)] ??= $n; } }
            $rid = (int) ($e['recipe_id'] ?? 0);
            if (strtolower(pclTexte($e['type'] ?? '')) === 'sub-recipe' && $rid > 0) { $sr[$rid] = ['id' => $rid, 'nom' => pclTexte($e['name'] ?? '') ?: 'sous-recette n° ' . $rid]; }
            if (is_array($e['elements'] ?? null)) { $tour($e['elements']); }
        }
    };
    $tour((array) ($cout['elements'] ?? []));
    ksort($al);
    $m = is_array($p['manufacturing'] ?? null) ? $p['manufacturing'] : [];
    $dc = is_array($m['display_cost'] ?? null) ? $m['display_cost'] : [];
    $statut = strtoupper(pclTexte($m['cost_status'] ?? ''));
    $portions = [];
    foreach ((array) ($m['portions'] ?? $p['portions'] ?? []) as $o) {
        if (!is_array($o)) { continue; }
        $om = is_array($o['manufacturing'] ?? null) ? $o['manufacturing'] : [];
        $c = pdtNetBrut($om['display_cost']['manufacturing_cost'] ?? $om['manufacturing_cost'] ?? null);
        if ($c !== null) { $portions[] = ['nom' => pclTexte($o['label'] ?? $o['portion_label'] ?? '') ?: 'portion', 'cout' => $c]; }
    }
    return ['id' => (int) ($p['id'] ?? 0), 'nom' => pclTexte($p['name'] ?? ''), 'attributs' => $A, 'competences' => $comp, 'photos' => $ph,
        'allergenes' => array_values($al), 'allergenesLus' => $cout !== null, 'sousRecettes' => array_values($sr),
        'cout' => ['recette' => pdtNetBrut($dc['recipe_cost'] ?? null), 'emballage' => pdtNetBrut($dc['packaging_cost'] ?? null),
            'total' => pdtNetBrut($dc['manufacturing_cost'] ?? $m['manufacturing_cost'] ?? null),
            'etat' => in_array($statut, ['COMPLETE_LOCAL', 'COMPLETE_REFERENCE', 'COMPLETE'], true) || ($statut === '' && !empty($m['cost_complete'])) ? 'complet' : ($statut === 'PARTIAL' ? 'partiel' : ($statut === '' ? null : 'manquant')),
            'source' => $m === [] ? null : (strtoupper(pclTexte($m['cost_context'] ?? '')) === 'ADMIN_REFERENCE' || !empty($m['uses_reference_price']) ? 'prix de référence du réseau' : 'tarifs du magasin'),
            'manquants' => array_values(array_filter(array_map(static fn ($x) => is_array($x) ? pclTexte($x['name'] ?? '') : pclTexte($x), (array) ($m['missing_materials'] ?? [])))),
            'portions' => $portions]];
}

/** Un produit de « En caisse » (`/shops/{s}/products/sale-diagnostics`). */
function pdtDiag(array $p): array
{
    $R = array_values(array_filter(array_map(static fn ($x) => is_array($x) ? pclTexte($x['code'] ?? $x['message'] ?? '') : pclTexte($x), (array) ($p['reasons'] ?? []))));
    return ['id' => (int) ($p['id'] ?? 0), 'nom' => pclTexte($p['name'] ?? '') ?: 'produit n° ' . (int) ($p['id'] ?? 0), 'categorie' => pclTexte($p['category_name'] ?? '') ?: 'sans catégorie',
        'dispo' => !empty($p['available']), 'raisons' => array_map(pdtControleDit(...), $R)];
}

/** Un contrôle dit au magasin : son texte connu, sinon le code en minuscules. */
function pdtControleDit(string $code): string
{
    $c = strtoupper($code);
    return PDT_CONTROLES[$c] ?? strtolower(str_replace('_', ' ', $code));
}

/**
 * Une période de vente (`/product-availability-periods`) ; $auj pour dire si elle couvre aujourd'hui. Une période
 * récurrente revient chaque année : ses bornes sont `from_md` et `to_md` (MMJJ ; TF Buddy garde des dates d'origine sans
 * sens pour elle), et elle peut passer le Nouvel An (du 18/10 au 15/01).
 */
function pdtPeriode(array $p, string $auj): array
{
    $rec = !empty($p['is_recurring']);
    $du = caiJour($p['start_date'] ?? $p['date_from'] ?? '') ?: null;
    $au = caiJour($p['end_date'] ?? $p['date_to'] ?? '') ?: null;
    $md = static fn ($v, ?string $j) => is_numeric($v) && (int) $v >= 101 && (int) $v <= 1231 ? sprintf('%04d', (int) $v) : ($j !== null ? substr(str_replace('-', '', $j), 4) : null);
    $a = $rec ? $md($p['from_md'] ?? null, $du) : null;
    $b = $rec ? $md($p['to_md'] ?? null, $au) : null;
    if ($rec && $a !== null && $b !== null) {
        $x = substr(str_replace('-', '', $auj), 4);
        $encours = $a <= $b ? ($x >= $a && $x <= $b) : ($x >= $a || $x <= $b);
        $du = substr($a, 0, 2) . '-' . substr($a, 2); $au = substr($b, 0, 2) . '-' . substr($b, 2);   // MM-JJ
    } else {
        $encours = $du !== null && $au !== null && $auj >= $du && $auj <= $au;
    }
    $actif = !isset($p['is_active']) || (int) $p['is_active'] === 1;
    return ['id' => (int) ($p['id'] ?? 0), 'nom' => pclTexte($p['name'] ?? '') ?: 'période n° ' . (int) ($p['id'] ?? 0), 'description' => pclTexte($p['description'] ?? '') ?: null,
        'du' => $du, 'au' => $au, 'recurrente' => $rec, 'active' => $actif, 'webshop' => !empty($p['webshop_active']),
        'photo' => is_array($p['photo'] ?? null) ? array_filter($p['photo']) !== [] : pclTexte($p['photo'] ?? '') !== '', 'enCours' => $actif && $encours,
        'toujours' => $rec && ($a === '0101' && $b === '1231' || ($a !== null && $b !== null && (int) $b === (int) $a - 1))];
}

function pdtStock(array $s): array
{
    $stock = pdtNb($s['in_stock'] ?? null);
    $res = pdtNb($s['reserved_quantity'] ?? null) ?? 0.0;
    $piece = (int) ($s['is_piece_based'] ?? 1) === 1 && empty($s['is_divisible']);
    $init = pclTexte($s['inventory_initialized_at'] ?? '') ?: null;
    return ['id' => (int) ($s['id_product'] ?? $s['id'] ?? 0), 'nom' => pclTexte($s['name'] ?? $s['product_name'] ?? '') ?: 'produit n° ' . (int) ($s['id_product'] ?? 0),
        'piece' => $piece, 'suivi' => !isset($s['inventory_tracking_enabled']) || !empty($s['inventory_tracking_enabled']),
        'stock' => $stock, 'reserve' => round($res, 3), 'dispo' => $stock === null ? null : round(max(0.0, $stock - $res), 3),
        'initialise' => $init, 'mouvement' => pclTexte((string) ($s['last_movement_id'] ?? '')) ?: '0'];
}

function pdtMouvement(array $m): array
{
    $raison = strtolower(pclTexte($m['reason'] ?? ''));
    $type = strtoupper(pclTexte($m['movement_type'] ?? $m['type'] ?? ''));
    if (!isset(PDT_MOUVEMENTS[$type])) { $type = PDT_RAISON_TYPE[$raison] ?? $type; }
    $delta = pdtNb($m['stock_quantity_delta'] ?? null);
    $q = abs($delta ?? pdtNb($m['quantity'] ?? null) ?? 0.0);
    $sens = strtolower(pclTexte($m['direction'] ?? ''));
    if (!in_array($sens, ['in', 'out'], true)) { $sens = $delta !== null && $delta < 0 ? 'out' : ($delta !== null && $delta > 0 ? 'in' : ''); }
    $releve = !empty($m['stock_state_recorded']) || (!array_key_exists('stock_state_recorded', $m) && isset($m['stock_before'], $m['stock_after']));
    return ['id' => pclTexte((string) ($m['id'] ?? '')), 'produit' => pclTexte($m['product_name'] ?? ''), 'code' => pclTexte((string) ($m['product_code'] ?? '')) ?: null,
        'quand' => pclTexte($m['created_at_local'] ?? $m['created_at'] ?? ''),
        'type' => PDT_MOUVEMENTS[$type] ?? (strtolower($type) ?: null), 'sens' => $sens ?: null, 'q' => round($sens === 'out' ? -$q : $q, 4), 'historique' => $delta === null,
        'avant' => $releve ? pdtNb($m['stock_before'] ?? null) : null, 'apres' => $releve ? pdtNb($m['stock_after'] ?? null) : null,
        'raison' => $raison !== '' ? (PDT_RAISONS_MVT[$raison] ?? str_replace('_', ' ', $raison)) : null,
        'qui' => pclTexte($m['employee_name'] ?? '') ?: (pclTexte($m['device_name'] ?? '') ?: null), 'source' => pclTexte($m['source'] ?? '') ?: null,
        'document' => pclTexte((string) ($m['source_reference'] ?? '')) ?: null, 'commentaire' => pclTexte($m['comment'] ?? '') ?: null];
}

/** Une ligne des pertes (`/shops/{s}/products/waste`, `grouped_products[].products[]`). */
function pdtPerte(array $p): array
{
    $r = strtolower(pclTexte($p['top_reason'] ?? ''));
    return ['id' => (int) ($p['id_product'] ?? $p['id'] ?? 0), 'nom' => pclTexte($p['product_name'] ?? $p['name'] ?? ''), 'jetes' => round((float) ($p['waste_qty'] ?? 0), 3),
        'vendus' => round((float) ($p['sold_qty'] ?? 0), 3), 'pct' => round((float) ($p['pct_waste_to_sold'] ?? 0), 1),
        'valeur' => round((float) ($p['ca_waste_net'] ?? 0), 2), 'cout' => round((float) ($p['recipe_waste_gross'] ?? 0), 2),
        'raison' => $r !== '' ? (PDT_RAISONS[$r] ?? $r) : null, 'raisonN' => (int) round((float) ($p['top_reason_count'] ?? 0))];
}

/** Les pertes d'une période : {resume, categories[{nom, jetes, valeur, cout, produits[]}]}. Seuls ces chiffres sortent. */
function pdtPertes(array $W): array
{
    $C = [];
    foreach ((array) ($W['grouped_products'] ?? []) as $g) {
        if (!is_array($g)) { continue; }
        $P = array_values(array_map(pdtPerte(...), array_filter((array) ($g['products'] ?? []), 'is_array')));
        usort($P, static fn ($a, $b) => $b['valeur'] <=> $a['valeur'] ?: $b['jetes'] <=> $a['jetes']);
        // La part du chiffre d'affaires de la catégorie, celle de TF Buddy (`pct_window_ca_over_recipe` : le coût de production
        // jeté sur le chiffre d'affaires net du magasin ; part 5, différent 2).
        $C[] = ['nom' => pclTexte($g['category_name'] ?? $g['name'] ?? '') ?: 'sans catégorie', 'jetes' => round(array_sum(array_column($P, 'jetes')), 3),
            'valeur' => round(array_sum(array_column($P, 'valeur')), 2), 'cout' => round(array_sum(array_column($P, 'cout')), 2),
            'pctRecette' => pdtNb($g['pct_window_ca_over_recipe'] ?? null) !== null ? round((float) $g['pct_window_ca_over_recipe'], 2) : null, 'produits' => $P];
    }
    usort($C, static fn ($a, $b) => $b['valeur'] <=> $a['valeur']);
    $S = is_array($W['period_summary'] ?? null) ? $W['period_summary'] : [];
    $ca = (float) ($S['net_turnover'] ?? 0);
    // Les cinq produits les plus jetés, en pièces, comme le « Top 5 » du PDF détaillé de TF Buddy : dans l'ordre de sa liste
    $plats = array_values(array_filter((array) ($W['products'] ?? []), 'is_array'));
    if ($plats === []) { foreach ((array) ($W['grouped_products'] ?? []) as $g) { if (is_array($g)) { foreach (array_filter((array) ($g['products'] ?? []), 'is_array') as $x) { $plats[] = $x + ['category_name' => $g['category_name'] ?? '']; } } } }
    $top = array_map(static fn ($x) => ['nom' => pclTexte($x['product_name'] ?? $x['name'] ?? ''), 'categorie' => pclTexte($x['category_name'] ?? '') ?: null, 'jetes' => round((float) ($x['waste_qty'] ?? 0), 3)], $plats);
    $top = array_values(array_filter($top, static fn ($x) => $x['jetes'] > 0));
    usort($top, static fn ($a, $b) => $b['jetes'] <=> $a['jetes']);
    $valeur = round((float) ($S['total_ca_waste_net'] ?? array_sum(array_column($C, 'valeur'))), 2);
    $raisons = [];
    foreach ($C as $c) { foreach ($c['produits'] as $p) { if ($p['raison'] !== null) { $raisons[$p['raison']] = ($raisons[$p['raison']] ?? 0) + $p['raisonN']; } } }
    arsort($raisons);
    return ['resume' => ['jetes' => round((float) ($S['total_waste_qty'] ?? array_sum(array_column($C, 'jetes'))), 3), 'valeur' => $valeur,
        'cout' => round((float) ($S['total_recipe_waste_gross'] ?? array_sum(array_column($C, 'cout'))), 2), 'ca' => round($ca, 2),
        'pctCa' => $ca > 0 ? round($valeur / $ca * 100, 2) : null,
        // Lot 4 : le total vendu de la période (`total_sold_quantity` ; `total_sold_products_qty`, que le panel montre, compte
        // autre chose : 1 722 555 pour 19 139,5 pièces vendues en novembre) et la part du chiffre d'affaires de TF Buddy
        // (`pct_window_ca_over_recipe` : le coût des recettes jetées sur le chiffre d'affaires net).
        'vendus' => pdtNb($S['total_sold_quantity'] ?? null) !== null ? round((float) $S['total_sold_quantity'], 1) : null,
        'pctRecette' => pdtNb($S['pct_window_ca_over_recipe'] ?? null) !== null ? round((float) $S['pct_window_ca_over_recipe'], 2) : null, 'produits' =>array_sum(array_map(static fn ($c) => count($c['produits']), $C)),
        'raison' => $raisons === [] ? null : array_key_first($raisons)], 'categories' => $C, 'top' => array_slice($top, 0, 5)];
}

/** Une période de dates (du, au) : bornée, dans l'ordre, au plus 366 jours. Par défaut le mois en cours. */
function pdtDuAu($du, $au, string $auj): array
{
    $d = achDate($du ?? '') ?? substr($auj, 0, 8) . '01';
    $a = achDate($au ?? '') ?? $auj;
    if ($d > $a) { [$d, $a] = [$a, $d]; }
    if ($a > $auj) { $a = $auj; }
    if ((new DateTimeImmutable($d))->diff(new DateTimeImmutable($a))->days > 366) { $d = (new DateTimeImmutable($a))->modify('-366 days')->format('Y-m-d'); }
    return [$d, $a];
}

/** GET /dashboard/produits/tarifs?date= — les produits en vente ce jour, leur prix, leur coût, leur statut en caisse. */
function ep_produits_tarifs(int $shop): array
{
    @set_time_limit(60);
    $date = achDate($_GET['date'] ?? '') ?? date('Y-m-d');
    $D = achParallele([
        'p' => '/shops/' . $shop . '/products/available?include=availability_periods,portions,economics&date=' . $date,
        'c' => '/product-categories/used',
        'd' => '/shops/' . $shop . '/products/sale-diagnostics',
        'k' => '/shops/' . $shop . '/benchmarks/analysis/my-products/competitors?' . http_build_query(['date_from' => (new DateTimeImmutable($date))->modify('-180 days')->format('Y-m-d'), 'date_to' => $date]),
    ], 40);
    if ($D['p'] === null) { return ['ok' => false, 'refus' => false, 'motif' => 'TF Buddy ne rend pas les produits du magasin.']; }
    $conc = pdtConcurrents($D['k']);
    $coefs = [];
    foreach (achListe($D['c']) as $c) { if (is_numeric($c['price_coefficient'] ?? null) && (float) $c['price_coefficient'] > 0) { $coefs[(int) $c['id']] = (float) $c['price_coefficient']; } }
    $caisse = [];
    $dg = is_array($D['d']) ? (achObjet($D['d']) ?? []) : [];
    foreach ((array) ($dg['products'] ?? achListe($D['d'])) as $x) { if (is_array($x) && isset($x['id'])) { $caisse[(int) $x['id']] = !empty($x['available']); } }
    $L = array_values(array_filter(array_map(static fn ($p) => pdtProduit($p, $coefs, $caisse, $conc), achListe($D['p'])), static fn ($p) => $p['id'] > 0));
    usort($L, static fn ($a, $b) => strcoll(mb_strtolower($a['categorie']), mb_strtolower($b['categorie'])) ?: strcoll(mb_strtolower($a['nom']), mb_strtolower($b['nom'])));
    return ['ok' => true, 'date' => $date, 'produits' => $L, 'resume' => pdtResumeTarifs($L), 'caisseLue' => $caisse !== [], 'concurrents' => $conc !== [], 'magasin' => caiMagasin(),
        'categories' => pdtCategoriesListe(achListe($D['c']))];
}

/**
 * Les catégories que propose la fenêtre de la liste des prix : celles du panel (`/product-categories/used`, toutes les
 * catégories qui ont des produits ; PriceController::priceManage), [{id, nom}] par nom. Fonction pure.
 */
function pdtCategoriesListe(array $brut): array
{
    $C = [];
    foreach ($brut as $c) {
        $id = is_array($c) ? (int) ($c['id'] ?? 0) : 0;
        if ($id > 0 && !isset($C[$id])) { $C[$id] = ['id' => $id, 'nom' => pclTexte($c['name'] ?? $c['base_name'] ?? '') ?: 'catégorie n° ' . $id]; }
    }
    $C = array_values($C);
    usort($C, static fn ($a, $b) => strcoll(mb_strtolower($a['nom']), mb_strtolower($b['nom'])));
    return $C;
}

function ep_produits_fiche(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); return ['error' => 'produit manquant']; }
    [$d, $r] = achLire('/shops/' . $shop . '/products/' . $id . '?include=manufacturing_cost', 25);
    $p = achObjet($d);
    if ($p === null || (isset($p['id']) && (int) $p['id'] !== $id)) { return achIllisible($r, 'la fiche de ce produit'); }
    $rid = (int) ($p['id_recipe'] ?? 0);
    $D = $rid > 0 ? achParallele(['r' => '/recipes/' . $rid, 'c' => '/shops/' . $shop . '/recipes/' . $rid . '/cost'], 25) : ['r' => null, 'c' => null];
    $rec = achObjet($D['r']);
    if ($rec !== null && isset($rec['id']) && (int) $rec['id'] !== $rid) { $rec = null; }
    return ['ok' => true, 'recette' => $rid > 0 ? $rid : null] + pdtFiche($p, $rec, achObjet($D['c']));
}

/** GET /dashboard/produits/cout?id= — le coût d'un produit : la recette et l'emballage, élément par élément. */
function ep_produits_cout(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); return ['error' => 'produit manquant']; }
    [$d, $r] = achLire('/shops/' . $shop . '/products/' . $id . '/cost-breakdown', 25);
    $o = achObjet($d);
    if ($o === null) { return achIllisible($r, 'le coût de ce produit'); }
    $plat = static function (array $E, int $niveau) use (&$plat): array {
        $out = [];
        foreach ($E as $e) {
            if (!is_array($e)) { continue; }
            $src = strtoupper(pclTexte($e['price_source'] ?? ''));
            $out[] = ['nom' => pclTexte($e['name'] ?? '') ?: '—', 'niveau' => $niveau, 'q' => pdtNb($e['quantity_cost'] ?? $e['required_quantity'] ?? $e['quantity'] ?? null),
                'unite' => pclTexte($e['unit_name'] ?? '') ?: null, 'cout' => pdtNb($e['calculated_req_price_gross'] ?? $e['cost_gross'] ?? null),
                'prix' => $src === 'MISSING' ? 'manquant' : ($src === 'REFERENCE' ? 'référence du réseau' : ($src === 'LOCAL' ? 'tarif du magasin' : null))];
            if (is_array($e['elements'] ?? null)) { $out = array_merge($out, $plat($e['elements'], $niveau + 1)); }
        }
        return $out;
    };
    return ['ok' => true, 'id' => $id, 'recette' => $plat((array) ($o['recipe']['elements'] ?? []), 0), 'emballage' => $plat((array) ($o['packaging']['materials'] ?? []), 0)];
}

/** GET /dashboard/produits/caisse — les produits vendables ou non aujourd'hui (le compte du magasin seulement). */
function ep_produits_caisse(int $shop): array
{
    [$d, $r] = achLire('/shops/' . $shop . '/products/sale-diagnostics', 40);
    if ($d === null) { return achIllisible($r, 'ce que la caisse peut vendre'); }
    $o = achObjet($d) ?? [];
    $L = array_values(array_filter(array_map(pdtDiag(...), array_filter((array) ($o['products'] ?? achListe($d)), 'is_array')), static fn ($p) => $p['id'] > 0));
    usort($L, static fn ($a, $b) => [$a['dispo'], mb_strtolower($a['categorie']), mb_strtolower($a['nom'])] <=> [$b['dispo'], mb_strtolower($b['categorie']), mb_strtolower($b['nom'])]);
    $raisons = [];
    foreach ($L as $p) { if (!$p['dispo']) { foreach ($p['raisons'] as $x) { $raisons[$x] = ($raisons[$x] ?? 0) + 1; } } }
    arsort($raisons);
    $n = count(array_filter($L, static fn ($p) => $p['dispo']));
    return ['ok' => true, 'date' => caiJour($o['date'] ?? '') ?: date('Y-m-d'), 'produits' => $L,
        'resume' => ['n' => count($L), 'vendables' => $n, 'non' => count($L) - $n, 'raisons' => $raisons], 'magasin' => caiMagasin()];
}

/** GET /dashboard/produits/caisse-detail?id= — les contrôles d'un produit, son stock, ses prix, ses périodes. */
function ep_produits_caisse_detail(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); return ['error' => 'produit manquant']; }
    [$d, $r] = achLire('/shops/' . $shop . '/products/' . $id . '/sale-diagnostics', 25);
    $o = achObjet($d);
    if ($o === null) { return achIllisible($r, 'les contrôles de ce produit'); }
    // products: [{id, name, available, reasons, checks, inventory, variants, periods}]} — le produit est products[0] et tout
    $p = is_array($o['products'][0] ?? null) ? $o['products'][0] : null;
    if ($p === null || (int) ($p['id'] ?? $id) !== $id) { return achIllisible($r, 'les contrôles de ce produit'); }
    $C = [];
    foreach ((array) ($p['checks'] ?? []) as $c) {
        if (!is_array($c)) { continue; }
        $C[] = ['texte' => pdtControleDit(pclTexte($c['code'] ?? '')), 'ok' => !empty($c['passed']), 'qui' => strtolower(pclTexte($c['owner'] ?? '')) === 'shop' ? 'magasin' : 'réseau'];
    }
    $V = [];
    foreach ((array) ($p['variants'] ?? []) as $v) {
        if (!is_array($v)) { continue; }
        $t = strtoupper(pclTexte($v['portion_type'] ?? ''));
        $V[] = ['nom' => ['WHOLE' => 'entier', 'WEIGHT' => 'au poids', 'ONE_HALF' => '1/2', 'ONE_QUARTER' => '1/4'][$t] ?? (strtolower($t) ?: 'entier'),
            'prix' => pdtNb($v['price'] ?? null), 'pret' => !empty($v['ready'])];
    }
    $P = [];
    foreach ((array) ($p['periods'] ?? []) as $x) {
        if (!is_array($x)) { continue; }
        $P[] = ['nom' => pclTexte($x['name'] ?? ''), 'aujourdhui' => !empty($x['matches_today']), 'quand' => pdtPeriodeQuand(pdtPeriode($x + ['is_active' => 1], date('Y-m-d')))];
    }
    $inv = is_array($p['inventory'] ?? null) ? $p['inventory'] : [];
    $R = array_values(array_filter(array_map(static fn ($x) => is_array($x) ? pclTexte($x['code'] ?? '') : pclTexte($x), (array) ($p['reasons'] ?? []))));
    return ['ok' => true, 'id' => $id, 'nom' => pclTexte($p['name'] ?? ''), 'dispo' => !empty($p['available']), 'raisons' => array_map(pdtControleDit(...), $R),
        'controles' => $C, 'portions' => $V, 'periodes' => $P,
        'stock' => ['compte' => !empty($inv['initialized']), 'q' => pdtNb($inv['in_stock'] ?? null)], 'lu' => pclTexte($o['generated_at'] ?? '') ?: null];
}

function pdtPeriodeQuand(array $P): string
{
    if ($P['toujours']) { return 'toute l’année'; }
    if ($P['du'] === null || $P['au'] === null) { return ''; }
    if ($P['recurrente']) { return 'chaque année du ' . substr($P['du'], 3, 2) . '/' . substr($P['du'], 0, 2) . ' au ' . substr($P['au'], 3, 2) . '/' . substr($P['au'], 0, 2); }
    $f = static fn (string $d) => substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 0, 4);
    return 'du ' . $f($P['du']) . ' au ' . $f($P['au']);
}

/** GET /dashboard/produits/periodes — les périodes de vente du réseau, et combien de produits du magasin chacune ouvre. */
function ep_produits_periodes(int $shop): array
{
    $D = achParallele(['p' => '/product-availability-periods', 'a' => '/shops/' . $shop . '/products/available?include=availability_periods'], 40);
    if ($D['p'] === null) { return ['ok' => false, 'refus' => false, 'motif' => 'TF Buddy ne rend pas les périodes de vente.']; }
    $auj = date('Y-m-d');
    $n = [];
    foreach (achListe($D['a']) as $p) { foreach ((array) ($p['availability_periods'] ?? []) as $x) { if (is_array($x)) { $n[(int) ($x['id'] ?? 0)] = ($n[(int) ($x['id'] ?? 0)] ?? 0) + 1; } } }
    $L = array_values(array_filter(array_map(static fn ($p) => pdtPeriode($p, $auj) + ['produits' => null], achListe($D['p'])), static fn ($p) => $p['id'] > 0));
    foreach ($L as &$p) { $p['produits'] = $D['a'] === null ? null : ($n[$p['id']] ?? 0); }
    unset($p);
    usort($L, static fn ($a, $b) => [!$a['active'], !$a['enCours'], !$a['toujours'], $a['recurrente'] ? 0 : 1, (string) $a['du'], mb_strtolower($a['nom'])]
        <=> [!$b['active'], !$b['enCours'], !$b['toujours'], $b['recurrente'] ? 0 : 1, (string) $b['du'], mb_strtolower($b['nom'])]);
    return ['ok' => true, 'periodes' => $L, 'resume' => ['n' => count($L), 'enCours' => count(array_filter($L, static fn ($p) => $p['enCours'])),
        'actives' => count(array_filter($L, static fn ($p) => $p['active']))]];
}

/** Le stock des produits : [lignes | null, réponse]. */
function pdtStockLu(int $shop): array
{
    [$d, $r] = achLire('/panel/shops/' . $shop . '/inventory', 30);
    if ($d === null) { return [null, $r]; }
    return [array_values(array_filter(array_map(pdtStock(...), achListe($d)), static fn ($s) => $s['id'] > 0)), $r];
}

/** GET /dashboard/produits/stock — le stock des produits finis (le compte du magasin seulement). */
function ep_produits_stock(int $shop): array
{
    [$L, $r] = pdtStockLu($shop);
    if ($L === null) { return achIllisible($r, 'le stock des produits'); }
    usort($L, static fn ($a, $b) => [$a['initialise'] !== null, mb_strtolower($a['nom'])] <=> [$b['initialise'] !== null, mb_strtolower($b['nom'])]);
    $suivis = array_filter($L, static fn ($s) => $s['suivi']);
    return ['ok' => true, 'produits' => $L, 'resume' => ['n' => count($suivis), 'jamais' => count(array_filter($suivis, static fn ($s) => $s['initialise'] === null)),
        'vides' => count(array_filter($suivis, static fn ($s) => $s['initialise'] !== null && ($s['dispo'] ?? 0) <= 0)),
        'reserves' => count(array_filter($suivis, static fn ($s) => $s['reserve'] > 0))], 'magasin' => caiMagasin()];
}

/** GET /dashboard/produits/mouvements?du=&au=&sens=&type=&produit=&curseur= — les mouvements de stock. */
function ep_produits_mouvements(int $shop): array
{
    [$du, $au] = pdtDuAu($_GET['du'] ?? null, $_GET['au'] ?? null, date('Y-m-d'));
    $q = pdtFiltresMvt($_GET, $du, $au);
    if (preg_match('/^[A-Za-z0-9_=.:+\/-]{1,300}$/', (string) ($_GET['curseur'] ?? ''))) { $q['cursor'] = (string) $_GET['curseur']; }
    [$d, $r] = achLire('/panel/shops/' . $shop . '/inventory/movements?' . http_build_query($q), 30);
    $o = achObjet($d);
    if ($o === null && $d === null) { return achIllisible($r, 'les mouvements de stock'); }
    $o = $o ?? [];
    $S = is_array($o['summary'] ?? null) ? $o['summary'] : [];
    // Les raisons que TF Buddy connaît pour ce magasin (history.reasons), pour le filtre ; sinon les connues.
    $R = [];
    foreach ((array) ($o['reasons'] ?? []) as $x) { $k = strtolower(pclTexte(is_array($x) ? ($x['code'] ?? $x['reason'] ?? '') : $x)); if (preg_match('/^[a-z_]{2,40}$/', $k)) { $R[$k] = PDT_RAISONS_MVT[$k] ?? str_replace('_', ' ', $k); } }
    if ($R === []) { $R = PDT_RAISONS_MVT; }
    return ['ok' => true, 'du' => $du, 'au' => $au, 'mouvements' => array_map(pdtMouvement(...), array_filter((array) ($o['items'] ?? achListe($d)), 'is_array')),
        'resume' => ['recus' => pdtNb($S['received_quantity'] ?? null), 'vendus' => pdtNb($S['sold_quantity'] ?? null), 'jetes' => pdtNb($S['waste_quantity'] ?? null),
            'comptages' => isset($S['adjustment_count']) ? (int) $S['adjustment_count'] : null, 'incomplets' => isset($S['incomplete_count']) ? (int) $S['incomplete_count'] : null],
        'raisons' => $R, 'suite' => pclTexte((string) ($o['next_cursor'] ?? '')) ?: null];
}

/**
 * Les filtres des mouvements, tels que le panel les envoie (movements.twig : q, from, to, direction, type, reason,
 * product_id) ; les mêmes pour l'écran, le CSV composé et l'export de TF Buddy.
 */
function pdtFiltresMvt(array $G, string $du, string $au): array
{
    $q = ['from' => $du, 'to' => $au, 'direction' => in_array($G['sens'] ?? '', ['in', 'out'], true) ? $G['sens'] : 'all'];
    $t = trim(is_scalar($G['q'] ?? null) ? (string) $G['q'] : '');
    if ($t !== '') { $q['q'] = mb_substr($t, 0, 80); }
    $type = strtoupper((string) ($G['type'] ?? ''));
    if (in_array($type, ['PRODUCTION', 'WASTE', 'SALE', 'RETURN', 'ADJUSTMENT'], true)) { $q['type'] = $type; }
    $raison = strtolower((string) ($G['raison'] ?? ''));
    if (preg_match('/^[a-z_]{2,40}$/', $raison)) { $q['reason'] = $raison; }
    if ((int) ($G['produit'] ?? 0) > 0) { $q['product_id'] = (int) $G['produit']; }
    return $q;
}

/** GET /dashboard/produits/pertes?du=&au= — les pertes d'une période, par catégorie. */
function ep_produits_pertes(int $shop): array
{
    [$du, $au] = pdtDuAu($_GET['du'] ?? null, $_GET['au'] ?? null, date('Y-m-d'));
    [$d, $r] = achLire('/shops/' . $shop . '/products/waste?date_from=' . $du . '&date_to=' . $au, 40);
    if (!is_array($d)) { return achIllisible($r, 'les pertes'); }
    // TF Buddy joint à cette réponse la fiche complète du magasin (dont des secrets) : seuls les chiffres des pertes sortent.
    return ['ok' => true, 'du' => $du, 'au' => $au] + pdtPertes($d);
}

function pdtSuiviLu(int $shop, string $date): array
{
    [$d, $r] = achLire('/panel/shops/' . $shop . '/production/tracking/workspace?date=' . $date, 40);
    $o = achObjet($d);
    if (!is_array($o) || !is_array($o['tracking'] ?? null)) { return [null, $r, null]; }
    $etat = strtoupper(pclTexte($o['readiness']['state'] ?? ''));
    $auj = pclTexte($o['tracking']['today'] ?? $o['plans']['today'] ?? '') ?: date('Y-m-d');
    $statut = strtolower(pclTexte($o['tracking']['day_status'] ?? $o['plans']['day_status'] ?? 'open'));
    $bloque = empty($o['readiness']['ledger_active']) && $etat !== 'ACTIVE' ? 'le registre de production de TF Buddy n’est pas actif dans ce magasin'
        : ($etat !== '' && $etat !== 'ACTIVE' ? 'le registre de production de TF Buddy n’est pas prêt (' . strtolower($etat) . ')'
        : ($date !== $auj ? 'on ne déclare que pour aujourd’hui' : ($statut !== 'open' ? 'la journée est clôturée dans TF Buddy' : null)));
    return [$o, $r, $bloque];
}

/** GET /dashboard/produits/perte-produits — ce qu'on peut déclarer perdu aujourd'hui : les produits comptés et leur stock. */
function ep_produits_perte_produits(int $shop): array
{
    $date = date('Y-m-d');
    [$o, $r, $bloque] = pdtSuiviLu($shop, $date);
    if ($o === null) { return achIllisible($r, 'le suivi du jour'); }
    $P = [];
    foreach ((array) ($o['tracking']['lines'] ?? []) as $l) {
        if (!is_array($l) || ($l['initialized'] ?? null) !== true || (int) ($l['id_product'] ?? 0) <= 0) { continue; }
        $P[] = ['id' => (int) $l['id_product'], 'nom' => pclTexte($l['name'] ?? '') ?: 'produit n° ' . (int) $l['id_product'], 'stock' => pdtNb($l['current_stock'] ?? null)];
    }
    usort($P, static fn ($a, $b) => strcoll(mb_strtolower($a['nom']), mb_strtolower($b['nom'])));
    return ['ok' => true, 'date' => $date, 'possible' => $bloque === null && $P !== [], 'pourquoi' => $bloque ?? ($P === [] ? 'aucun produit compté aujourd’hui' : null),
        'produits' => $P, 'raisons' => PDT_RAISONS_PERTE];
}

function ep_produits_document(): void
{
    $json = static function (int $code, string $msg): void {
        http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE); exit;
    };
    $shop = achShop(); $type = (string) ($_GET['type'] ?? '');
    if ($shop <= 0 || !in_array($type, ['tarifs', 'periode', 'periodes', 'pertes', 'pertes-detail', 'mouvements', 'allergenes', 'fiche', 'sous-recette'], true)) { $json(400, 'document inconnu'); }
    @set_time_limit(90);
    $auj = date('Y-m-d');
    $lang = in_array($_GET['lang'] ?? '', PDT_LANGUES, true) ? $_GET['lang'] : 'fr';
    // d'un produit, la liste des prix en italien ou en polonais (dmT ne parle que FR, NL, EN) ou « sans date » (la liste
    // générale du panel : TF Buddy ne filtre pas par jour).
    $tel = in_array($type, ['allergenes', 'fiche', 'sous-recette'], true) || ($type === 'tarifs' && (!in_array($lang, ['fr', 'nl', 'en'], true) || !empty($_GET['sansdate'])));
    if (!empty($_GET['original']) || $tel) { pdtDocumentOriginal($shop, $type, $lang, $auj, $json); }
    $m = dmMagasin($shop);
    switch ($type) {
        case 'tarifs': {
            $date = achDate($_GET['date'] ?? '') ?? $auj;
            $b2b = ($_GET['public'] ?? '') === 'b2b';
            $cats = pdtCatsDemandees((string) ($_GET['categories'] ?? ''));   // aucune : toutes
            [$d, $r] = achLire('/shops/' . $shop . '/products/available?include=portions,availability_periods&date=' . $date, 40);
            if ($d === null) { $json(!empty($r['refus']) ? 403 : 502, 'TF Buddy ne rend pas les produits du magasin.'); }
            $html = pdtDocTarifs(achListe($d), $m, $lang, $date, $b2b, $cats);
            $T = dmT($lang);
            dmSortie($html, (string) pdtNomFichier('tarifs', $m, ['lang' => $lang, 'date' => $date, 'b2b' => $b2b]), dmPied($m, $T[$b2b ? 'b2b' : 'listePrix'], $lang), $lang);
        }
        case 'periode': {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id <= 0) { $json(400, 'période manquante'); }
            $D = achParallele(['p' => '/product-availability-periods', 'a' => '/shops/' . $shop . '/products/available?include=portions,availability_periods'], 40);
            $brut = null;
            foreach (achListe($D['p']) as $x) { if ((int) ($x['id'] ?? 0) === $id) { $brut = $x; } }
            if ($brut === null) { $json(404, 'cette période n’existe pas'); }
            $P = pdtPeriode($brut, $auj);
            $html = pdtDocPeriode($P, array_values(array_filter(achListe($D['a']), static function ($p) use ($id) {
                foreach ((array) ($p['availability_periods'] ?? []) as $x) { if (is_array($x) && (int) ($x['id'] ?? 0) === $id) { return true; } }
                return false;
            })), $m);
            dmSortie($html, (string) pdtNomFichier('periode', $m, ['nom' => $P['nom']]), dmPied($m, 'Période ' . $P['nom'], 'fr'), 'fr');
        }
        case 'periodes': {
            // Plusieurs périodes en un document (le PDF groupé du panel, AvailabilityPeriodRepository : un POST que le
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? ''))), static fn ($x) => $x > 0)));
            if ($ids === [] || count($ids) > 40) { $json(400, 'choisissez de une à quarante périodes'); }
            $D = achParallele(['p' => '/product-availability-periods', 'a' => '/shops/' . $shop . '/products/available?include=portions,availability_periods'], 40);
            if ($D['p'] === null) { $json(502, 'TF Buddy ne rend pas les périodes de vente.'); }
            $corps = ''; $noms = [];
            foreach (achListe($D['p']) as $x) {
                $id = (int) ($x['id'] ?? 0);
                if (!in_array($id, $ids, true)) { continue; }
                $P = pdtPeriode($x, $auj); $noms[] = $P['nom'];
                $corps .= dmTitre($P['nom']) . pdtCorpsPeriode($P, array_values(array_filter(achListe($D['a']), static function ($p) use ($id) {
                    foreach ((array) ($p['availability_periods'] ?? []) as $y) { if (is_array($y) && (int) ($y['id'] ?? 0) === $id) { return true; } }
                    return false;
                })), false);
            }
            if ($noms === []) { $json(404, 'ces périodes n’existent pas'); }
            $corps .= dmNote('Les périodes se règlent au réseau ; un produit se vend tant qu’une de ses périodes est en cours.');
            $html = dmDoc(['type' => 'Périodes de vente', 'refs' => count($noms) . ' périodes · ' . dmCourt($m), 'corps' => $corps, 'pied' => dmPied($m, 'Périodes de vente', 'fr'), 'titre' => 'Périodes de vente']);
            dmSortie($html, dmFichier('Periodes', dmCourt($m), $auj), dmPied($m, 'Périodes de vente', 'fr'), 'fr');
        }
        case 'mouvements': {
            [$du, $au] = pdtDuAu($_GET['du'] ?? null, $_GET['au'] ?? null, $auj);
            $L = []; $curseur = null;
            $F = pdtFiltresMvt($_GET, $du, $au);
            for ($i = 0; $i < 25; $i++) {
                $q = $F + ['limit' => 200] + ($curseur ? ['cursor' => $curseur] : []);
                [$d, $r] = achLire('/panel/shops/' . $shop . '/inventory/movements?' . http_build_query($q), 30);
                $o = achObjet($d);
                if ($o === null && $d === null) { if ($i === 0) { $json(!empty($r['refus']) ? 403 : 502, 'TF Buddy ne rend pas les mouvements de stock.'); } break; }
                foreach (array_filter((array) (($o ?? [])['items'] ?? achListe($d)), 'is_array') as $x) { $L[] = pdtMouvement($x); }
                $curseur = pclTexte((string) (($o ?? [])['next_cursor'] ?? '')) ?: null;
                if ($curseur === null) { break; }
            }
            dmCsv((string) pdtNomFichier('mouvements', $m, ['du' => $du, 'au' => $au]), ['Date', 'Heure', 'Produit', 'Code', 'Mouvement', 'Quantité', 'Entrée historique', 'Stock avant', 'Stock après', 'Raison', 'Qui', 'Origine', 'Document', 'Commentaire'],
                array_map(static fn ($x) => [dmDate(substr($x['quand'], 0, 10)), substr($x['quand'], 11, 5), $x['produit'], $x['code'], $x['type'], $x['q'], $x['historique'] ? 'oui' : '',
                    $x['avant'], $x['apres'], $x['raison'], $x['qui'], $x['source'], $x['document'], $x['commentaire']], $L));
        }
        default: {
            [$du, $au] = pdtDuAu($_GET['du'] ?? null, $_GET['au'] ?? null, $auj);
            [$d, $r] = achLire('/shops/' . $shop . '/products/waste?date_from=' . $du . '&date_to=' . $au, 40);
            if (!is_array($d)) { $json(!empty($r['refus']) ? 403 : 502, 'TF Buddy ne rend pas les pertes.'); }
            $W = pdtPertes($d);   // les chiffres seuls : la fiche du magasin que TF Buddy joint ne sort pas
            $detail = $type === 'pertes-detail';
            $html = pdtDocPertes($W, $m, $du, $au, $detail);
            dmSortie($html, (string) pdtNomFichier($type, $m, ['du' => $du, 'au' => $au]), dmPied($m, 'Pertes du ' . dmDate($du) . ' au ' . dmDate($au), 'fr'), 'fr');
        }
    }
}

function pdtNomFichier(string $type, array $m, array $o): ?string
{
    $court = dmCourt($m);
    switch ($type) {
        case 'tarifs':
            $lang = (string) ($o['lang'] ?? 'fr');
            if (!in_array($lang, ['fr', 'nl', 'en'], true) || empty($o['date'])) { return null; }
            return dmFichier(dmT($lang)[!empty($o['b2b']) ? 'b2b' : 'listePrix'], $court, (string) $o['date'], strtoupper($lang));
        case 'periode':
            return dmFichier('Periode', (string) ($o['nom'] ?? ''), $court);
        case 'pertes':
        case 'pertes-detail':
            return dmFichier($type === 'pertes-detail' ? 'Pertes-detail' : 'Pertes', $court, (string) ($o['du'] ?? ''), (string) ($o['au'] ?? ''));
        case 'mouvements':
            return dmFichier('Mouvements-de-stock', $court, (string) ($o['du'] ?? ''), (string) ($o['au'] ?? ''));
        default:
            return null;
    }
}

/**
 * Le nom d'une période de vente pour le fichier de son original : lu dans la liste du réseau, avec le compte du magasin
 * d'abord (achLire) ; son numéro si la liste ne répond pas ou ne la porte pas (l'original part quand même).
 */
function pdtNomPeriode(int $id, string $auj): string
{
    [$d] = achLire('/product-availability-periods', 20);
    foreach (achListe($d) as $x) { if (is_array($x) && (int) ($x['id'] ?? 0) === $id) { return pdtPeriode($x, $auj)['nom']; } }
    return (string) $id;
}

/**
 * L'original de TF Buddy (PDF ou CSV), tel quel. Puis exit. Un original qui a son composé part sous le nom du composé
 * (pdtNomFichier, décision 12) ; les autres gardent le leur (allergènes, fiches, liste des prix IT, PL ou générale).
 */
function pdtDocumentOriginal(int $shop, string $type, string $lang, string $auj, callable $json): void
{
    switch ($type) {
        case 'allergenes':
            dmOriginal('/products/allergens/document', 'Allergenes');
        case 'fiche':
            $id = (int) ($_GET['id'] ?? 0);
            if ($id <= 0) { $json(400, 'produit manquant'); }
            dmOriginal('/products/' . $id . '/technical-sheet', 'Fiche-technique_' . $id);
        case 'sous-recette':
            $id = (int) ($_GET['id'] ?? 0);
            if ($id <= 0) { $json(400, 'sous-recette manquante'); }
            dmOriginal('/subrecipes/' . $id . '/technical-sheet', 'Fiche-technique_sous-recette_' . $id);
        case 'tarifs':
            $date = empty($_GET['sansdate']) ? (achDate($_GET['date'] ?? '') ?? $auj) : null;
            $cats = pdtCatsListePrix($shop, pdtCatsDemandees((string) ($_GET['categories'] ?? '')), $date);
            if ($cats === []) { $json(502, 'TF Buddy ne donne pas les catégories des produits : la liste des prix ne se demande pas sans elles.'); }
            $b2b = ($_GET['public'] ?? '') === 'b2b';
            $nom = pdtNomFichier('tarifs', [], ['lang' => $lang, 'date' => $date]) === null ? 'Tarifs_' . ($date ?? 'general') . '_' . strtoupper($lang)
                : (string) pdtNomFichier('tarifs', dmMagasin($shop), ['lang' => $lang, 'date' => $date, 'b2b' => $b2b]);
            dmOriginal('/shops/' . $shop . '/products/price-list/document?' . pdtRequeteListePrix($lang, $date, $b2b, $cats), $nom);
        case 'periodes':
            $json(400, 'le PDF de plusieurs périodes n’est que composé ici');
        case 'periode':
            $id = (int) ($_GET['id'] ?? 0);
            if ($id <= 0) { $json(400, 'période manquante'); }
            dmOriginal('/shops/' . $shop . '/product-availability-periods/' . $id . '/products/document', (string) pdtNomFichier('periode', dmMagasin($shop), ['nom' => pdtNomPeriode($id, $auj)]));
        case 'mouvements':
            [$du, $au] = pdtDuAu($_GET['du'] ?? null, $_GET['au'] ?? null, $auj);
            [$code, $raw] = achBinaire('/panel/shops/' . $shop . '/inventory/movements/export?' . http_build_query(pdtFiltresMvt($_GET, $du, $au)));
            if ($code !== 200 || !is_string($raw) || $raw === '') { $json($code === 404 ? 404 : 502, 'TF Buddy ne rend pas ce document (HTTP ' . $code . ').'); }
            dmCsvSortie($raw, (string) pdtNomFichier('mouvements', dmMagasin($shop), ['du' => $du, 'au' => $au]));
        default:
            [$du, $au] = pdtDuAu($_GET['du'] ?? null, $_GET['au'] ?? null, $auj);
            dmOriginal('/shops/' . $shop . '/products/waste-evidence/' . ($type === 'pertes' ? 'general' : 'full') . '/pdf?date_from=' . $du . '&date_to=' . $au,
                (string) pdtNomFichier($type === 'pertes-detail' ? 'pertes-detail' : 'pertes', dmMagasin($shop), ['du' => $du, 'au' => $au]));
    }
}

/** Les numéros de catégories demandés (`categories=1,2,3`), sans doublon ; [] : aucun. Fonction pure. */
function pdtCatsDemandees(string $brut): array
{
    return array_values(array_unique(array_filter(array_map('intval', explode(',', $brut)), static fn ($x) => $x > 0)));
}

/**
 * Les catégories de la liste des prix de TF Buddy : TF Buddy rend 404
 * à `category_ids=` vide (vu en ligne : magasins 2, 3, 4, en FR, NL, IT, PL et sans date), et le panel envoie toujours
 * les numéros cochés. Les cochées ; aucune (un écran d'avant, un appel sans elles) : toutes celles du panel
 * (`/product-categories/used`), sinon celles des produits en vente à la date. [] si TF Buddy ne donne ni les unes ni les autres.
 */
function pdtCatsListePrix(int $shop, array $cats, ?string $date): array
{
    if ($cats !== []) { return $cats; }
    [$d] = achLire('/product-categories/used', 25);
    $cats = array_map(static fn ($c) => $c['id'], pdtCategoriesListe(achListe($d)));
    if ($cats !== []) { return $cats; }
    [$d] = achLire('/shops/' . $shop . '/products/available' . ($date !== null ? '?date=' . $date : ''), 40);
    return pdtCatsDemandees(implode(',', array_map(static fn ($p) => is_array($p) ? (string) (int) ($p['id_category'] ?? 0) : '0', achListe($d))));
}

/** La requête de ProductRepository::getPriceList : lang_code, date (absente : la liste générale), type b2b|shop, category_ids. Fonction pure. */
function pdtRequeteListePrix(string $lang, ?string $date, bool $b2b, array $cats): string
{
    return http_build_query(['lang_code' => $lang] + ($date !== null ? ['date' => $date] : []) + ['type' => $b2b ? 'b2b' : 'shop', 'category_ids' => implode(',', $cats)]);
}

/**
 * La liste des prix : les produits en vente à la date, par catégorie, avec leurs portions. Le magasin : le prix TTC ; les
 * entreprises : HT, la TVA, TTC. Un produit sans prix n'y est pas. Les libellés suivent la langue, les noms restent ceux
 * de TF Buddy.
 */
function pdtDocTarifs(array $brut, array $m, string $lang, string $date, bool $b2b, array $cats = []): string
{
    $T = dmT($lang);
    $G = [];
    foreach ($brut as $p) {
        if (!is_array($p) || (isset($p['is_active']) && !(int) $p['is_active'])) { continue; }
        if ($cats !== [] && !in_array((int) ($p['id_category'] ?? 0), $cats, true)) { continue; }
        $tva = (float) ($p['tax_val_perc'] ?? $p['tax_value_percent'] ?? 6);
        $lignes = [];
        $prix = pdtNb($p['portion_price_gross'] ?? $p['portion_price'] ?? null);
        $portions = array_values(array_filter((array) ($p['portions'] ?? []), static fn ($o) => is_array($o) && (!isset($o['is_active']) || (int) $o['is_active']) && (pdtNb($o['shop_price_gross'] ?? $o['shop_price'] ?? null) ?? 0) > 0));
        // Le prix entier d'abord, comme l'original de TF Buddy (« Quiche Lorraine 24,90 € »), puis les portions. Jusqu'au
        if (($prix ?? 0) > 0) { $lignes[] = ['', $prix]; }
        foreach ($portions as $o) { $lignes[] = [pclTexte($o['label'] ?? $o['portion_type'] ?? ''), (float) pdtNb($o['shop_price_gross'] ?? $o['shop_price'] ?? null)]; }
        if ($lignes === []) { continue; }
        $cat = pclTexte($p['category_name'] ?? '') ?: '—';
        foreach ($lignes as $i => [$portion, $ttc]) {
            $nom = $i === 0 ? pclTexte($p['name'] ?? '') : '';
            $G[$cat][] = $b2b ? [['t' => $nom, 'b' => $nom !== ''], $portion, dmEur($ttc / (1 + $tva / 100)), dmPct($tva, 0), dmEur($ttc)] : [['t' => $nom, 'b' => $nom !== ''], $portion, dmEur($ttc)];
        }
    }
    ksort($G, SORT_LOCALE_STRING);
    $L = []; $n = 0;
    foreach ($G as $cat => $lignes) { $L[] = ['groupe' => $cat]; foreach ($lignes as $l) { $L[] = $l; if ($l[0]['t'] !== '') { $n++; } } }
    $cols = $b2b ? [[$T['produit'], ''], [$T['portion'], '', 32], [$T['puHt'], 'num', 24], [$T['tva'], 'num', 14], [$T['pu'], 'num', 24]]
        : [[$T['produit'], ''], [$T['portion'], '', 40], [$T['prix'], 'num', 28]];
    // La note dit aussi ce que l'original écrit en tête de chaque page (« Liste de prix valide au … susceptibles de changer
    // sans préavis ») et que la liste ne prend que les produits en vente ce jour-là : l'original en a quelques-uns de plus
    $X = PDT_MENTIONS_TARIFS[$lang] ?? PDT_MENTIONS_TARIFS['fr'];
    $corps = dmParties(dmEmetteur($m, $lang), '')
        . dmRefs([[$T['valable'], dmDate($date)], [$T['magasin'], dmCourt($m)], [$T['nProduits'], (string) $n]])
        . dmTable($cols, $L, $T['aucun'])
        . dmNote(($b2b ? $T['tvaComprise'] . ' ' . $T['puHt'] . ' = ' . $T['pu'] . ' / (1 + ' . $T['tva'] . ').' : $T['tvaComprise'])
            . ' ' . str_replace('{d}', dmDate($date), $X['enVente'] . ' ' . $X['valide']));
    return dmDoc(['lang' => $lang, 'type' => $T[$b2b ? 'b2b' : 'listePrix'], 'refs' => dmCourt($m) . ' · ' . dmDate($date), 'corps' => $corps,
        'pied' => dmPied($m, $T[$b2b ? 'b2b' : 'listePrix'], $lang), 'titre' => $T['listePrix'] . ' ' . dmCourt($m)]);
}

/** Une période : quand elle vend, et les produits du magasin qu'elle ouvre, avec leur prix. */
function pdtDocPeriode(array $P, array $brut, array $m): string
{
    $corps = pdtCorpsPeriode($P, $brut, true);
    return dmDoc(['type' => 'Période de vente', 'refs' => $P['nom'] . ' · ' . dmCourt($m), 'corps' => $corps, 'pied' => dmPied($m, 'Période ' . $P['nom'], 'fr'), 'titre' => 'Période ' . $P['nom']]);
}

/** Le corps d'une période (seule, avec sa note ; ou l'une d'un document groupé). */
function pdtCorpsPeriode(array $P, array $brut, bool $note): string
{
    $quand = $P['toujours'] ? 'toute l’année' : ($P['recurrente'] ? 'chaque année, du ' . substr((string) $P['du'], 3, 2) . '/' . substr((string) $P['du'], 0, 2) . ' au ' . substr((string) $P['au'], 3, 2) . '/' . substr((string) $P['au'], 0, 2)
        : 'du ' . dmDate($P['du']) . ' au ' . dmDate($P['au']));
    // la période 8 du magasin 3 avait 21 lignes, dont 6 « sans prix », pour 15 à l'original). Un prix manquant se voit
    // dans Tarifs (filtre « Sans prix ») et dans En caisse.
    $G = []; $n = 0;
    foreach ($brut as $p) {
        $prix = pdtNb($p['portion_price_gross'] ?? $p['portion_price'] ?? null);
        $por = array_values(array_filter((array) ($p['portions'] ?? []), static fn ($o) => is_array($o) && (!isset($o['is_active']) || (int) $o['is_active']) && (pdtNb($o['shop_price_gross'] ?? $o['shop_price'] ?? null) ?? 0) > 0));
        // Le prix entier d'abord, puis les portions, comme la liste des prix (pdtDocTarifs). L'original de TF Buddy ne donne
        // produit à portions n'avait ici que ses 1/2 et 1/4.
        $montants = ($prix ?? 0) > 0 ? [dmEur($prix)] : [];
        foreach ($por as $o) { $montants[] = (pclTexte($o['label'] ?? '') ?: 'portion') . ' ' . dmEur((float) pdtNb($o['shop_price_gross'] ?? $o['shop_price'] ?? null)); }
        $txt = implode(' · ', $montants);
        if ($txt === '') { continue; }
        $G[pclTexte($p['category_name'] ?? '') ?: '—'][] = [['t' => pclTexte($p['name'] ?? ''), 'b' => true], $txt];
        $n++;
    }
    ksort($G, SORT_LOCALE_STRING);
    $L = [];
    foreach ($G as $c => $l) { usort($l, static fn ($a, $b) => strcoll($a[0]['t'], $b[0]['t'])); $L[] = ['groupe' => $c]; array_push($L, ...$l); }
    return ($P['description'] ? '<p style="margin:0 0 14px">' . dmE($P['description']) . '</p>' : '')
        . dmRefs([['Quand', $quand], ['Aujourd’hui', !$P['active'] ? 'inactive' : ($P['enCours'] ? 'en cours' : 'pas en cours')], ['Webshop', $P['webshop'] ? 'oui' : 'non'], ['Produits du magasin', (string) $n]])
        . dmTable([['Produit', ''], ['Prix TTC', 'num', 70]], $L, 'Aucun produit du magasin avec un prix dans cette période.')
        . ($note ? dmNote('Les périodes se règlent au réseau ; un produit se vend tant qu’une de ses périodes est en cours.') : '');
}

function pdtDocPertes(array $W, array $m, string $du, string $au, bool $detail): string
{
    $S = $W['resume'];
    $pc = static fn (?float $v) => $v !== null ? dmPct($v, 2) : '';
    $tu = dmTuiles([['Chiffre d’affaires net', $S['ca'] > 0 ? dmEur($S['ca']) : ''], ['Produits jetés', dmQ($S['jetes'])], ['Raison la plus fréquente', (string) ($S['raison'] ?? '')]])
        . dmTuiles([['Ventes perdues HT', dmEur($S['valeur']), 'ko'], ['Ventes perdues / CA', $pc($S['pctCa']), $S['pctCa'] > 5 ? 'ko' : null],
            ['Coût de production', dmEur($S['cout'])], ['Coût de production / CA', $pc($S['pctRecette'] ?? null)]]);
    $pct = static fn ($p) => ['t' => dmPct($p['pct']), 'c' => $p['pct'] > 5 ? 'ko' : ($p['pct'] > 2 ? 'att' : null)];
    if ($detail) {
        $L = [];
        foreach ($W['categories'] as $c) {
            $L[] = ['groupe' => $c['nom'], 'droite' => [dmQ($c['jetes']), '', '', dmEur($c['valeur']), $c['cout'] > 0 ? dmEur($c['cout']) : '—', '']];
            foreach ($c['produits'] as $p) { $L[] = [$p['nom'], dmQ($p['jetes']), dmQ($p['vendus']), $pct($p), dmEur($p['valeur']), $p['cout'] ? dmEur($p['cout']) : '—', (string) ($p['raison'] ?? '—')]; }
        }
        $L[] = ['total' => ['Total', dmQ($S['jetes']), '', '', dmEur($S['valeur']), dmEur($S['cout']), '']];
        $top = (array) ($W['top'] ?? []);
        $corps = $tu . ($top !== [] ? dmTitre('Les cinq produits les plus jetés') . dmTable([['Produit', ''], ['Jetés', 'num', 22]],
                array_map(static fn ($x) => [['t' => $x['nom'], 's' => (string) ($x['categorie'] ?? '')], dmQ($x['jetes'])], $top)) . dmTitre('Tous les produits') : '')
            . dmTable([['Produit', ''], ['Jetés', 'num', 14], ['Vendus', 'num', 16], ['Jetés / vendus', 'num', 22], ['Ventes perdues HT', 'num', 28], ['Coût de production', 'num', 24], ['Raison', '', 28]], $L, 'Aucune perte sur cette période.');
    } else {
        $C = array_map(static fn ($c) => [['t' => $c['nom'], 'b' => true], dmQ($c['jetes']), dmEur($c['valeur']), $c['cout'] > 0 ? dmEur($c['cout']) : '—', $c['pctRecette'] !== null ? dmPct($c['pctRecette'], 2) : '—'], $W['categories']);
        $C[] = ['total' => ['Total', dmQ($S['jetes']), dmEur($S['valeur']), dmEur($S['cout']), $pc($S['pctRecette'] ?? null) ?: '—']];
        $P = [];
        foreach ($W['categories'] as $c) { foreach ($c['produits'] as $p) { $P[] = $p + ['cat' => $c['nom']]; } }
        usort($P, static fn ($a, $b) => $b['valeur'] <=> $a['valeur']);
        $corps = $tu . dmTitre('Par catégorie') . dmTable([['Catégorie', ''], ['Jetés', 'num', 18], ['Ventes perdues HT', 'num', 32], ['Coût de production', 'num', 30], ['Coût / CA', 'num', 20]], $C, 'Aucune perte sur cette période.')
            . ($P !== [] ? dmTitre('Les quinze produits qui coûtent le plus') . dmTable([['Produit', ''], ['Jetés', 'num', 14], ['Vendus', 'num', 16], ['Jetés / vendus', 'num', 22], ['Ventes perdues HT', 'num', 28], ['Raison', '', 28]],
                array_map(static fn ($p) => [['t' => $p['nom'], 's' => $p['cat']], dmQ($p['jetes']), dmQ($p['vendus']), $pct($p), dmEur($p['valeur']), (string) ($p['raison'] ?? '—')], array_slice($P, 0, 15))) : '');
    }
    $corps .= dmNote('Ventes perdues : le prix de vente HT des produits jetés. Coût de production : le coût brut de leurs recettes ; sur le chiffre d’affaires net, c’est la « part du chiffre d’affaires » de TF Buddy. Jetés / vendus : en ocre au-dessus de 2 %, en bordeaux au-dessus de 5 %. Chiffres de TF Buddy.'
        . ($detail ? ' Les incidents un à un (qui, quand, pourquoi), les raisons, les employés et les heures : dans l’original TF Buddy.' : ''));
    return dmDoc(['type' => $detail ? 'Pertes · détail' : 'Pertes', 'refs' => dmCourt($m) . ' · du ' . dmDate($du) . ' au ' . dmDate($au), 'corps' => $corps,
        'pied' => dmPied($m, 'Pertes du ' . dmDate($du) . ' au ' . dmDate($au), 'fr'), 'titre' => 'Pertes ' . dmCourt($m)]);
}

/** Un refus de TF Buddy sur une écriture des Produits (ses refus nommés, puis le conflit de stock), dit au magasin. */
function pdtEchec(array $r, string $quoi): array { return tfaEchec($r, $quoi, PDT_ERREURS, PDT_ERREURS['STOCK_CONFLICT'] . '.'); }

function pdtEcrireMagasin(int $shop, string $quoi, string $methode, string $chemin, array $corps, int $timeout = 40): array
{
    if (($x = btqBonMagasin($shop, $quoi)) !== null) { return [false, null, $x]; }
    $r = tfaMagasin($methode, $chemin, $corps, $timeout);
    if ($r === null) { return [false, null, btqSansMagasin($quoi)]; }
    if ((int) $r['code'] === 0) { return [false, $r, pdtIncertain($quoi)]; }
    return [tfaOk($r), $r + ['refus' => pclRefus((int) $r['code'], $r['corps'] ?? null)], null];
}

/** Une écriture restée sans réponse : peut-être passée, jamais rejouée ; l'écran relit. */
function pdtIncertain(string $quoi): array
{
    http_response_code(504);
    return ['ok' => false, 'incertain' => true, 'relire' => true, 'error' => 'TF Buddy n’a pas répondu : issue incertaine pour ' . $quoi . '. Relisez avant de recommencer, rien n’est renvoyé.'];
}

/** POST /dashboard/produits/{action}. */
function wr_produits(string $action): array
{
    $b = body();
    $shop = achShop($b);
    if ($shop <= 0) { return achMauvaisShop(); }
    $mal = static function (string $m): array { http_response_code(400); return ['error' => $m]; };
    @set_time_limit(60);
    $id = (int) ($b['id'] ?? 0);
    switch ($action) {
        // doublons, doublon 4) — l'arrondi aux 5 centimes, le maximum du réseau, l'aperçu, le compte du magasin, la trace.
        case 'prix':
        case 'portion': {
            $produit = $action === 'portion' ? (int) ($b['produit'] ?? 0) : $id;
            if ($id <= 0 || $produit <= 0) { return $mal($action === 'portion' ? 'portion manquante' : 'produit manquant'); }
            [$prix, $err] = pxpPrixTape($b['prix'] ?? '');
            if ($err !== null) { return $mal($err); }
            return pxpEcrire($shop, $produit, $action === 'portion' ? $id : null, $prix, null, !empty($b['apercu']), 'tarifs', pxpAPerte($b));
        }
        // révision du jour et le stock relus ici, jamais ceux du navigateur.
        case 'perte': {
            if ($id <= 0) { return $mal('produit manquant'); }
            $t = str_replace(',', '.', trim(is_scalar($b['quantite'] ?? null) ? (string) $b['quantite'] : ''));
            if (!preg_match('/^(?:0|[1-9]\d{0,7})(?:\.\d{1,4})?$/', $t) || (float) $t <= 0) { return $mal('la quantité jetée : plus que 0, au plus quatre décimales'); }
            $raison = (string) ($b['raison'] ?? '');
            if (!isset(PDT_RAISONS_PERTE[$raison])) { return $mal('choisissez la raison'); }
            $com = achTxt($b['commentaire'] ?? '', 500);
            if ($raison === 'other_waste' && $com === '') { return $mal('« autre » : dites pourquoi'); }
            $cle = (string) ($b['cle'] ?? '');
            if (!preg_match('/^[A-Za-z0-9._:-]{16,80}$/', $cle)) { return $mal('clé d’opération manquante'); }
            if (($x = btqBonMagasin($shop, 'la déclaration d’une perte')) !== null) { return $x; }
            $date = date('Y-m-d');
            [$o, $r, $bloque] = pdtSuiviLu($shop, $date);
            if ($o === null) { return achEchec($r, 'la lecture du suivi du jour'); }
            if ($bloque !== null) { http_response_code(409); return ['error' => 'Pas de perte déclarée : ' . $bloque . '.']; }
            $rev = $o['tracking']['day_revision'] ?? null;
            if (!is_int($rev)) { return achEchec(['code' => 502, 'corps' => null, 'refus' => false], 'la lecture du suivi du jour'); }
            $l = null;
            foreach ((array) ($o['tracking']['lines'] ?? []) as $x) { if (is_array($x) && (int) ($x['id_product'] ?? 0) === $id) { $l = $x; } }
            if ($l === null) { return caiPasAMoi('Ce produit n’est pas dans le suivi du jour de ce magasin.'); }
            if (($l['initialized'] ?? null) !== true || !is_numeric($l['current_stock'] ?? null)) { http_response_code(409); return ['error' => 'Le stock de ce produit n’a pas encore été compté : comptez-le d’abord (Stock).', 'relire' => true]; }
            if ((float) $t > (float) $l['current_stock'] + 0.00005) { return $mal('au plus ' . pdtEnvoi((float) $l['current_stock']) . ' : le stock lu'); }
            $nom = pclTexte($l['name'] ?? '') ?: 'produit n° ' . $id;
            $corps = ['request_id' => $cle, 'date' => $date, 'expected_day_revision' => $rev, 'comment' => $com !== '' ? $com : null,
                'lines' => [['id_product' => $id, 'quantity' => pdtEnvoi((float) $t), 'reason' => $raison, 'expected_stock' => pdtEnvoi((float) $l['current_stock']),
                    'expected_last_movement_id' => isset($l['last_movement_id']) ? (string) $l['last_movement_id'] : null]]];
            [$ok, $r, $x] = pdtEcrireMagasin($shop, 'la déclaration d’une perte', 'POST', '/panel/shops/' . $shop . '/production/waste', $corps, 40);
            if ($x !== null) { return $x; }
            if (!$ok) { return pdtEchec($r, 'cette perte'); }
            $c = achObjet($r['corps'] ?? null) ?? [];
            tfaJournal('produits', $shop, 'perte déclarée : ' . pdtEnvoi((float) $t) . ' × ' . $nom . ' (' . PDT_RAISONS_PERTE[$raison] . ')');
            return ['ok' => true, 'id' => $id, 'nom' => $nom, 'quantite' => (float) $t, 'raison' => PDT_RAISONS[$raison] ?? $raison, 'document' => pclTexte((string) ($c['id_document'] ?? '')) ?: null];
        }
        // sans corps) : après un changement de tarif d'une matière, les coûts et les marges de Tarifs suivent.
        case 'recalculer': {
            if (empty($b['confirme'])) { return $mal('confirmez le recalcul des coûts'); }
            [$ok, $r, $x] = pdtEcrireMagasin($shop, 'le recalcul des coûts', 'POST', '/shops/' . $shop . '/recipes/recalculate', [], 120);
            if ($x !== null) { return $x; }
            if (!$ok) { return pdtEchec($r, 'le recalcul des coûts'); }
            $c = achObjet($r['corps'] ?? null) ?? [];
            $n = null;
            foreach (['recalculated', 'updated', 'count', 'recipes'] as $k) { if (is_numeric($c[$k] ?? null)) { $n = (int) $c[$k]; break; } }
            tfaJournal('produits', $shop, 'coûts des recettes recalculés' . ($n !== null ? ' (' . $n . ')' : ''));
            return ['ok' => true, 'n' => $n];
        }
        case 'stock': {
            if ($id <= 0) { return $mal('produit manquant'); }
            $t = str_replace(',', '.', trim(is_scalar($b['compte'] ?? null) ? (string) $b['compte'] : ''));
            // StockService::save : `^\d{1,8}(?:\.\d{1,4})?$` (une pièce entamée se compte : 12,25).
            if (!preg_match('/^\d{1,8}(?:\.\d{1,4})?$/', $t)) { return $mal('le nombre compté : 0 ou plus, au plus quatre décimales'); }
            $t = pdtEnvoi((float) $t);
            if (empty($b['confirme'])) { return $mal('confirmez que c’est le nombre compté, pas un ajout'); }
            $cle = (string) ($b['cle'] ?? '');
            if (!preg_match('/^[a-zA-Z0-9_-]{16,100}$/', $cle)) { return $mal('clé de comptage manquante'); }
            if (($x = btqBonMagasin($shop, 'le comptage du stock')) !== null) { return $x; }
            [$L, $r] = pdtStockLu($shop);
            if ($L === null) { return achEchec($r, 'la lecture du stock'); }
            $s = null;
            foreach ($L as $x) { if ($x['id'] === $id) { $s = $x; } }
            if ($s === null) { return caiPasAMoi('Ce produit n’est pas dans le stock du magasin.'); }
            if (!$s['piece']) { return $mal('un produit vendu au poids ou à la découpe ne se compte pas ici'); }
            // Ce que l'écran a lu : si le stock a bougé depuis, TF Buddy refuse (409) et l'écran relit.
            $att = $b['attendu'] ?? null;
            $corps = ['in_stock' => $t, 'expected_in_stock' => is_numeric($att) ? rtrim(rtrim(number_format((float) $att, 4, '.', ''), '0'), '.') : rtrim(rtrim(number_format((float) $s['stock'], 4, '.', ''), '0'), '.'),
                'expected_initialized_at' => array_key_exists('attenduInit', $b) ? ($b['attenduInit'] === null ? null : (string) $b['attenduInit']) : $s['initialise'],
                'expected_movement_id' => preg_match('/^(0|[1-9]\d{0,18})$/', (string) ($b['attenduMouvement'] ?? '')) ? (string) $b['attenduMouvement'] : $s['mouvement'],
                'idempotency_key' => $cle];
            if ($corps['expected_in_stock'] === '') { $corps['expected_in_stock'] = '0'; }
            [$ok, $r, $x] = pdtEcrireMagasin($shop, 'le comptage du stock', 'POST', '/panel/shops/' . $shop . '/inventory/' . $id, $corps, 30);
            if ($x !== null) { return $x; }
            if (!$ok) { return pdtEchec($r, 'ce comptage'); }
            $c = is_array($r['corps'] ?? null) ? (achObjet($r['corps']) ?? []) : [];
            tfaJournal('produits', $shop, 'stock de ' . $s['nom'] . ' compté : ' . $t . ' (avant ' . ($s['stock'] === null ? '—' : $s['stock']) . ')');
            return ['ok' => true, 'id' => $id, 'nom' => $s['nom'], 'stock' => pdtNb($c['in_stock'] ?? null) ?? (float) $t, 'avant' => $s['stock']];
        }
    }
    http_response_code(404);
    return ['error' => 'action inconnue'];
}

function pdtRoute(string $method, string $path): ?array
{
    if (!str_starts_with($path, '/dashboard/produits/')) { return null; }
    if ($method === 'GET' && preg_match('#^/dashboard/produits/(tarifs|cout|fiche|fiche-technique|caisse|caisse-detail|periodes|stock|mouvements|pertes|perte-produits)$#', $path, $m)) {
        $shop = achShop();
        if ($shop <= 0) { return achMauvaisShop(); }
        return match ($m[1]) {
            'tarifs' => ep_produits_tarifs($shop), 'cout' => ep_produits_cout($shop), 'fiche' => ep_produits_fiche($shop), 'fiche-technique' => ep_produits_fiche_technique($shop), 'caisse' => ep_produits_caisse($shop),
            'caisse-detail' => ep_produits_caisse_detail($shop), 'periodes' => ep_produits_periodes($shop), 'stock' => ep_produits_stock($shop),
            'mouvements' => ep_produits_mouvements($shop), 'pertes' => ep_produits_pertes($shop), 'perte-produits' => ep_produits_perte_produits($shop),
        };
    }
    if ($method === 'POST' && preg_match('#^/dashboard/produits/(prix|portion|stock|perte|recalculer)$#', $path, $m)) { return wr_produits($m[1]); }
    http_response_code(404);
    return ['error' => 'route inconnue'];
}
