<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/frais.php, shared/src/pnl_ht.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/**
 * Le mois demandé (AAAA-MM, de janvier 2020 à décembre de l'année prochaine), sinon le mois en cours. Les mois à venir se
 * lisent : le panel montre n'importe quel mois, et les frais posés pour la suite
 * de l'année doivent se voir.
 */
function phMoisDemande(mixed $v): string
{
    $m = is_string($v) ? trim($v) : '';
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) && $m >= '2020-01' && $m <= phMoisMax() ? $m : date('Y-m');
}

/** Le dernier mois lisible : décembre de l'année prochaine. */
function phMoisMax(): string { return ((int) date('Y') + 1) . '-12'; }

const PH_REPETER = ['mois', 'fin', 'annee'];

const PH_MONTANT_MAX = 1000000.0;

const PH_CLES_LIBELLE = ['description', 'name', 'label', 'title'];

/** Les types de frais d'une réponse de `GET /costs` : [['id', 'nom']]. */
function phTypesLus(mixed $r): array
{
    $t = [];
    foreach (phListePanel($r) as $x) {
        if (!is_array($x) || !isset($x['id']) || !is_scalar($x['id']) || (string) $x['id'] === '') { continue; }
        $nom = '';
        foreach (array_merge(PH_CLES_LIBELLE, ['type_name']) as $c) { if (is_string($x[$c] ?? null) && trim($x[$c]) !== '') { $nom = trim($x[$c]); break; } }
        $t[] = ['id' => (string) $x['id'], 'nom' => $nom !== '' ? mb_substr($nom, 0, 120) : 'Type ' . $x['id']];
    }
    return $t;
}

/** Les mois d'un ajout : ce mois seulement, de ce mois à décembre, ou janvier → décembre de son année. */
function phMoisCibles(string $ym, string $repeter): array
{
    $y = substr($ym, 0, 4);
    $de = $repeter === 'annee' ? 1 : (int) substr($ym, 5, 2);
    $a = $repeter === 'mois' ? (int) substr($ym, 5, 2) : 12;
    $out = [];
    for ($m = $de; $m <= $a; $m++) { $out[] = $y . '-' . str_pad((string) $m, 2, '0', STR_PAD_LEFT); }
    return $out;
}

/** Le montant de chaque mois : le même chaque mois, ou un total réparti au centime (le dernier mois prend l'arrondi). */
function phMontants(float $montant, string $base, int $n): array
{
    $n = max(1, $n);
    if ($base !== 'total') { return array_fill(0, $n, round($montant, 2)); }
    $c = (int) round($montant * 100);
    $u = intdiv($c, $n);
    $out = array_fill(0, $n, $u / 100.0);
    $out[$n - 1] = ($c - $u * ($n - 1)) / 100.0;
    return $out;
}

/** Le champ du type de frais d'une ligne du panel (id_cost, cost_id, cost_type_id, type_id, category_id…) ? */
function phCleType(string $k): bool
{
    return (bool) preg_match('/^(id_?cost(_?type)?|cost(_?type)?_?id|id_?type|type_?id|id_?category|category_?id)$/i', $k);
}

/**
 * L'identifiant de la ligne créée, d'après la réponse du panel : `inserted_id` (POST /shops/{s}/costs rend 201
 * {status, message, inserted_id}, openapi de TF Buddy), sinon à la racine, sous data, item, cost… ; null sinon.
 */
function phIdCree(mixed $res): ?string
{
    if (!is_array($res)) { return null; }
    foreach ([$res, is_array($res['data'] ?? null) ? $res['data'] : []] as $x) {
        if (isset($x['inserted_id']) && (is_int($x['inserted_id']) || (is_string($x['inserted_id']) && ctype_digit($x['inserted_id']))) && (int) $x['inserted_id'] > 0) { return (string) $x['inserted_id']; }
    }
    $d = is_array($res['data'] ?? null) ? $res['data'] : [];
    foreach ([$res, $d, $res['item'] ?? null, $res['cost'] ?? null, $res['shop_cost'] ?? null, $d['item'] ?? null, $d['cost'] ?? null, $d['shop_cost'] ?? null] as $x) {
        if (is_array($x) && isset($x['id']) && is_scalar($x['id']) && (string) $x['id'] !== '') { return (string) $x['id']; }
    }
    return isset($res['data']) && is_int($res['data']) ? (string) $res['data'] : null;
}

/** Combien de lignes d'une lecture du panel portent ce frais : l'identifiant créé, ou le même montant et le même libellé ou type. */
function phCompterFrais(mixed $r, string $nom, float $montant, ?string $type, ?string $id = null): int
{
    $n = 0; $cle = phCle($nom);
    foreach (phListePanel($r) as $x) {
        if (!is_array($x)) { continue; }
        if ($id !== null && isset($x['id']) && is_scalar($x['id']) && (string) $x['id'] === $id) { $n++; continue; }
        $m = null;
        foreach (PH_CLES_MONTANT as $c) { if (isset($x[$c]) && is_numeric($x[$c])) { $m = (float) $x[$c]; break; } }
        if ($m === null || abs($m - $montant) > 0.005) { continue; }
        $ok = false;
        foreach (PH_CLES_LIBELLE as $c) { if (is_string($x[$c] ?? null) && phCle($x[$c]) === $cle) { $ok = true; break; } }
        if (!$ok && $type !== null) { foreach ($x as $k => $val) { if (is_string($k) && phCleType($k) && is_scalar($val) && (string) $val === $type) { $ok = true; break; } } }
        if ($ok) { $n++; }
    }
    return $n;
}

/**
 * L'identifiant d'une ligne de frais retrouvée dans une lecture du panel : même libellé, même montant ; la plus récente
 * (l'identifiant le plus grand) parmi celles qui ne sont pas déjà dans $pris. Null sinon.
 */
function phIdLigne(mixed $r, string $nom, float $montant, array $pris = []): ?string
{
    $cle = phCle($nom); $id = null;
    foreach (phListePanel($r) as $x) {
        if (!is_array($x) || !isset($x['id']) || !is_scalar($x['id']) || in_array((string) $x['id'], $pris, true)) { continue; }
        $m = null;
        foreach (PH_CLES_MONTANT as $c) { if (isset($x[$c]) && is_numeric($x[$c])) { $m = (float) $x[$c]; break; } }
        if ($m === null || abs($m - $montant) > 0.005) { continue; }
        $ok = false;
        foreach (PH_CLES_LIBELLE as $c) { if (is_string($x[$c] ?? null) && phCle($x[$c]) === $cle) { $ok = true; break; } }
        if ($ok && ($id === null || (is_numeric($x['id']) && is_numeric($id) ? (int) $x['id'] > (int) $id : strcmp((string) $x['id'], $id) > 0))) { $id = (string) $x['id']; }
    }
    return $id;
}

/** Le refus d'une écriture faite avec le compte du magasin (tfaEcrireMagasin, tfaMagasin) : le code, le nom de l'erreur de TF Buddy, le détail des champs. */
function phMotifMagasin(array $r): string
{
    $c = is_array($r['corps'] ?? null) ? $r['corps'] : [];
    $nom = is_scalar($c['description'] ?? $c['message'] ?? null) ? trim((string) ($c['description'] ?? $c['message'])) : '';
    $m = 'HTTP ' . (int) ($r['code'] ?? 0) . ($nom !== '' ? ' : ' . mb_substr($nom, 0, 200) : (!empty($r['erreur']) ? ' : ' . (string) $r['erreur'] : ''));
    $e = $c['errors'] ?? null;
    if (is_array($e) && $e !== []) { $m .= ' · ' . mb_substr((string) json_encode($e, JSON_UNESCAPED_UNICODE), 0, 300); }
    return $m;
}

const PH_DESC_MAX = 255;

/** Les lignes d'une lecture qui sont du magasin : une ligne qui dit un autre magasin (`id_shop`) est écartée. */
function phListeDuMagasin(array $r, int $shop): array
{
    return array_values(array_filter(phListePanel($r), static fn ($x) => is_array($x) && !(isset($x['id_shop']) && is_numeric($x['id_shop']) && (int) $x['id_shop'] !== $shop)));
}

/** Un texte de TF Buddy, en texte : balises ôtées, espaces réduits. */
function phTxt(mixed $v, int $max = PH_DESC_MAX): string
{
    return is_scalar($v) ? mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $v))), 0, $max) : '';
}

/** Une ligne du magasin retrouvée par son identifiant dans un mois relu ; null sinon. */
function phLigneDe(array $liste, int $id): ?array
{
    foreach ($liste as $x) { if (is_array($x) && isset($x['id']) && is_numeric($x['id']) && (int) $x['id'] === $id) { return $x; } }
    return null;
}

/** L'écriture restée sans réponse : elle a pu passer ; rien n'est rejoué, l'écran le dit. */
function phIncertain(): array
{
    http_response_code(504);
    return ['ok' => false, 'incertain' => true, 'relire' => true, 'error' => 'TF Buddy n’a pas répondu : issue incertaine, relisez le mois avant de recommencer.'];
}

/** Le mois AAAA-MM d'un corps, contrôlé ; null sinon. */
function phMoisCorps(mixed $v): ?string
{
    $m = is_string($v) ? trim($v) : '';
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) && $m >= '2020-01' && $m <= phMoisMax() ? $m : null;
}

/** Le nom lisible d'un mois (« novembre 2026 »). */
function phMoisLib(string $ym): string
{
    $n = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return $n[(int) substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
}

/** Une écriture refusée par TF Buddy, dite au magasin (le refus commun de la Boutique, sinon le code). */
function phEchecTfb(array $w, string $quoi): array
{
    return btqEchec($w, $quoi);
}

const PH_TAUX = [0.0, 6.0, 12.0, 21.0];

const PH_TAUX_OUI = 21.0;

const PH_CLES_MONTANT = ['amount', 'value', 'total', 'total_amount', 'monthly_amount', 'amount_gross', 'gross_amount', 'price', 'cost', 'sum'];

/** La clé d'un poste : son libellé, espaces réduits, en minuscules (le même poste d'un mois à l'autre). */
function phCle(string $libelle): string
{
    return mb_substr(mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $libelle))), 0, 190);
}

/**
 * La liste brute d'une réponse de frais du panel : à la racine, ou sous items, costs, lines, data, rows, results,
 * details (un niveau de plus au besoin). Une réponse sans liste : [].
 */
function phListePanel(mixed $r): array
{
    if (!is_array($r)) { return []; }
    if (array_is_list($r)) { return $r; }
    foreach (['items', 'costs', 'lines', 'data', 'rows', 'results', 'details'] as $k) {
        if (isset($r[$k]) && is_array($r[$k])) {
            $v = $r[$k];
            if (!array_is_list($v)) { foreach (['items', 'costs', 'lines', 'data'] as $k2) { if (isset($v[$k2]) && is_array($v[$k2]) && array_is_list($v[$k2])) { $v = $v[$k2]; break; } } }
            if (array_is_list($v)) { return $v; }
        }
    }
    return [];
}

function phLignesPanel(mixed $r): array
{
    $liste = phListePanel($r);
    $txt = static function (array $x, array $cles): string {
        foreach ($cles as $c) {
            $v = $x;
            foreach (explode('.', $c) as $p) { $v = is_array($v) ? ($v[$p] ?? null) : null; }
            if (is_string($v) && trim($v) !== '' && !is_numeric($v)) { return trim($v); }
        }
        return '';
    };
    $out = [];
    foreach ($liste as $x) {
        if (!is_array($x)) { continue; }
        $m = null;
        foreach (PH_CLES_MONTANT as $c) {
            if (isset($x[$c]) && is_numeric($x[$c])) { $m = (float) $x[$c]; break; }
        }
        if ($m === null) { continue; }
        $type = $txt($x, ['cost_name', 'type_name', 'cost_type_name', 'type.name', 'cost_type.name', 'category_name', 'category.name', 'cost.name', 'category', 'cost_type', 'type']);
        $nom = $txt($x, ['description', 'name', 'label', 'title']);
        if ($nom === '') { $nom = $type !== '' ? $type : 'Frais ' . (string) ($x['id'] ?? (count($out) + 1)); }
        $cle = phCle($nom);
        if (isset($out[$cle])) { $out[$cle]['montant'] += $m; continue; }
        $out[$cle] = ['poste' => mb_substr($nom, 0, 190), 'cle' => $cle, 'type' => $type !== $nom ? $type : '', 'montant' => $m];
    }
    foreach ($out as $k => $l) { $out[$k]['montant'] = round($l['montant'], 2); }
    return array_values($out);
}

/**
 * Les champs du P&L d'une ligne (un jour, une semaine, un mois), hors TVA : du CA encaissé (TTC) et de sa part de TVA,
 * du coût matière, des invendus, de la main-d'œuvre et des frais tels que saisis (avec la part hors TVA des frais).
 * Les pourcentages se rapportent au CA hors TVA. Le résultat n'existe que si matière, main-d'œuvre et frais sont connus.
 */
function phPnl(float $ttc, float $partTva, ?float $fc, ?float $inv, ?float $labour, ?float $ohSaisi, ?float $partFrais): array
{
    $ht = $ttc * (1 - $partTva);
    $oh = $ohSaisi === null ? null : $ohSaisi * ($partFrais ?? 1.0);
    $mb = $fc !== null ? $ht - $fc : null;
    $net = ($mb !== null && $labour !== null && $oh !== null) ? $mb - ($inv ?? 0.0) - $labour - $oh : null;
    $pct = static fn (?float $v): ?float => ($v !== null && $ht > 0) ? round($v / $ht * 100, 1) : null;
    return ['caHt' => round($ht, 2), 'tva' => round($ttc - $ht, 2), 'tvaPart' => round($partTva * 100, 2),
        'coutMatiere' => $fc !== null ? round($fc, 2) : null, 'coutMatierePct' => $pct($fc),
        'margeBrute' => $mb !== null ? round($mb, 2) : null, 'margeBrutePct' => $pct($mb),
        'invendusPct' => $inv !== null ? $pct($inv) : null,
        'labour' => $labour !== null ? round($labour, 2) : null, 'labourPct' => $pct($labour),
        'overhead' => $oh !== null ? round($oh, 2) : null, 'overheadPct' => $pct($oh),
        'overheadSaisi' => $ohSaisi !== null ? round($ohSaisi, 2) : null,
        'overheadTva' => ($ohSaisi !== null && $oh !== null) ? round($ohSaisi - $oh, 2) : null,
        'net' => $net !== null ? round($net, 2) : null, 'netPct' => $pct($net)];
}

/**
 * La part de la journée d'ouverture écoulée, de 0 à 1 : (maintenant − ouverture) ÷ (fermeture − ouverture), en heures
 * décimales à l'heure de Bruxelles ($maintenant : 11 h 07 = 11 + 7/60). Les heures sont les habituelles du profil horaire
 * (`ouvertureHabituelle`, `fermetureHabituelle` de /exploitation/jour). Null sans heures habituelles : pas de prorata.
 */
function phPartJournee(float $maintenant, ?int $ouverture, ?int $fermeture): ?float
{
    if ($ouverture === null || $fermeture === null || $fermeture <= $ouverture) { return null; }
    return max(0.0, min(1.0, ($maintenant - $ouverture) / ($fermeture - $ouverture)));
}

/**
 * Le P&L du jour est-il provisoire ? Aujourd'hui seulement (à Bruxelles), tant que la journée n'est pas finie : avant la
 * fermeture habituelle, ou jusqu'à minuit pour un magasin sans profil horaire (pas de prorata, mais la journée continue).
 */
function phProvisoire(bool $aujourdhui, ?float $part): bool
{
    return $aujourdhui && ($part === null || $part < 1.0);
}

/**
 * Le personnel des heures déjà faites au planning, à l'heure dite ($maintenant, heures décimales à Bruxelles) : pour
 * chaque service d'un salarié (ni franchisé, ni absence, comme `planningCout`), son coût × la part du service déjà faite.
 * $planning : les lignes de `planning[]` (`debut`, `fin` « HH:MM », `cout`, `franchise`/`horsPnl`, `absence`). Null quand
 * aucun service n'a de coût (pas de planning, taux inconnus) : le personnel du jour × la part de la journée sert alors.
 */
function phLabourFait(array $planning, float $maintenant): ?float
{
    $hm = static function (mixed $v): ?float {
        return is_string($v) && preg_match('/^(\d{1,2}):(\d{2})/', $v, $m) ? (int) $m[1] + (int) $m[2] / 60 : null;
    };
    $fait = 0.0; $vus = 0;
    foreach ($planning as $p) {
        if (!is_array($p) || !empty($p['franchise']) || !empty($p['horsPnl']) || !empty($p['absence'])) { continue; }
        $d = $hm($p['debut'] ?? null); $f = $hm($p['fin'] ?? null);
        if ($d === null || $f === null || $f <= $d || !is_numeric($p['cout'] ?? null)) { continue; }
        $vus++;
        $fait += (float) $p['cout'] * max(0.0, min($f, $maintenant) - $d) / ($f - $d);
    }
    return $vus > 0 ? round($fait, 2) : null;
}
