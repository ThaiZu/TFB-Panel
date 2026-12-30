<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use Throwable;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/equipe.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

const EQP_POSTES_MAX = 300;

const EQP_JOURS_MAX = 31;

const EQP_SEUIL_MORT = 10;

const EQP_CREUX_PART = 0.5;

function eqpGet(string $chemin): mixed
{
    return eqpGetParallele(['x' => $chemin])['x'] ?? null;
}

function eqpEcrire(string $methode, string $chemin, ?array $corps = null): array
{
    [, $r] = tfaEcrireMagasin($methode, $chemin, $corps ?? []);
    return ['code' => (int) $r['code'], 'data' => $r['corps'] ?? null, 'erreur' => $r['erreur'] ?? null,
        'refus' => !empty($r['refus']), 'incertain' => !empty($r['incertain']), 'magasinExpire' => !empty($r['magasinExpire'])];
}

/** Une écriture passée (2xx) ? */
function eqpEcrit(array $r): bool { return $r['code'] >= 200 && $r['code'] < 300; }

/**
 * L'échec d'une écriture (eqpEcrire), dit au magasin : sans réponse, l'issue est incertaine (relire, ne pas recommencer à
 * l'aveugle) ; un refus de droits, celui du compte du magasin (sa session expirée sur un 401) ; sinon le refus du panel,
 * avec `$codes` gardés tels quels (502 pour les autres).
 */
function eqpEchec(array $r, string $quoi, array $codes = [403, 404, 409, 422]): array
{
    if (!empty($r['incertain'])) { return eqpErreur(504, 'TF Buddy n’a pas répondu pour ' . $quoi . ' : issue incertaine, relisez avant de recommencer', ['incertain' => true, 'relire' => true]); }
    if (!empty($r['magasinExpire'])) { return tfaRefusMagasin('Votre session a expiré : reconnectez-vous, puis recommencez.') + ['magasinExpire' => true]; }
    if (!empty($r['refus'])) { return tfaRefusMagasin('TF Buddy refuse ' . $quoi . ' à votre compte.'); }
    return eqpErreur(in_array($r['code'], $codes, true) ? $r['code'] : 502, 'TF Buddy a refusé ' . $quoi, ['detail' => $r['erreur']]);
}

/** Le magasin de la requête (la requête, sinon le corps) ; l'accès a déjà vérifié qu'il est de la session. */
function eqpShop(?array $b = null): int
{
    $v = $_GET['shop'] ?? ($b['shop'] ?? 0);
    return is_scalar($v) ? (int) $v : 0;
}

/** Une erreur : le code HTTP et le message. */
function eqpErreur(int $code, string $msg, array $plus = []): array
{
    http_response_code($code);
    return ['error' => $msg] + $plus;
}

/** Les lectures du panel d'un magasin, en parallèle : clé → liste (ou null si la route n'a pas répondu). */
function eqpLire(int $shop, array $quoi): array
{
    $chemins = [];
    foreach ($quoi as $k) {
        $chemins[$k] = match ($k) {
            'emp' => '/shops/' . $shop . '/employees?include=positions',
            'ws' => '/operational-framework/workstations',
            'prod' => '/shops/' . $shop . '/products/available',
        };
    }
    $out = [];
    foreach (eqpGetParallele($chemins, 3) as $k => $r) {
        $out[$k] = is_array($r) ? array_values(array_filter(analyseListe($r), 'is_array')) : null;
    }
    return $out;
}

/**
 * La liste des employés n'est pas venue : la route simple (sans les fonctions), et sinon ce que TF Buddy a répondu.
 *
 * @return array{0: ?array, 1: string} [liste | null, motif]
 */
function eqpEmployesSecours(int $shop): array
{
    [$d, $r] = tfaLire('/shops/' . $shop . '/employees', 10);
    if ($d !== null && is_array($r['corps'])) { return [$d, '']; }
    $code = (int) $r['code'];
    // Le code seulement : la réponse peut porter des fiches de personnes.
    error_log('Shop dashboard: GET /shops/' . $shop . '/employees not usable, code ' . $code);
    return [null, $d !== null ? 'HTTP ' . $code . ', réponse vide ou illisible' : ($code === 0 ? 'pas de réponse' : pclMotif($r))];
}

/**
 * À défaut de la liste : les personnes au planning de ce magasin des quatre dernières semaines à dans une semaine, et la
 * semaine de $date. Le nom seul : ni fonction, ni poste, ni taux.
 */
function eqpEquipeRecente(int $shop, ?string $date = null): array
{
    $jours = array_map(static fn (int $i): string => date('Y-m-d', strtotime($i . ' days')), range(-27, 7));
    if ($date !== null) {
        $lundi = date('Y-m-d', strtotime($date . ' -' . ((int) date('N', strtotime($date)) - 1) . ' days'));
        foreach (range(0, 6) as $i) { $jours[] = date('Y-m-d', strtotime($lundi . ' +' . $i . ' days')); }
    }
    $lus = [];
    foreach (array_unique($jours) as $j) { $lus[$j] = ['/shops/' . $shop . '/schedule?date=' . $j, $j]; }
    $equipe = [];
    foreach (keptReadings('planned_people', $lus, static fn (array $r, string $j): array => array_column(eqpServices($r, $shop, $j), 'nom', 'employe'), 10) as $gens) {
        foreach ($gens as $id => $nom) {
            if ((int) $id > 0) { $equipe[(int) $id] ??= ['id' => (int) $id, 'id_shop' => $shop, 'name' => $nom]; }
        }
    }
    return array_values($equipe);
}

/** Une personne, réduite aux champs utiles (jamais les secrets de la route employés). */
function eqpPersonne(array $r): array
{
    $nom = trim((string) ($r['name'] ?? '') . ' ' . (string) ($r['surname'] ?? ''));
    $postes = [];
    foreach ((array) ($r['workstations'] ?? []) as $w) {
        $id = is_array($w) ? (int) ($w['id'] ?? 0) : 0;
        if ($id > 0 && !isset($postes[$id])) { $postes[$id] = ['id' => $id, 'nom' => trim((string) ($w['name'] ?? ''))]; }
    }
    return ['id' => (int) ($r['id'] ?? 0), 'shop' => (int) ($r['id_shop'] ?? 0),
        'nom' => $nom !== '' ? $nom : (trim((string) ($r['display_name'] ?? '')) ?: 'Employé ' . (int) ($r['id'] ?? 0)),
        'fonctions' => array_values(array_filter(array_map(static fn ($p) => is_array($p) ? trim((string) ($p['name'] ?? '')) : '', (array) ($r['positions'] ?? [])))),
        'postes' => array_values($postes),
        'actif' => empty($r['soft_delete']) && (!array_key_exists('active', $r) || (bool) $r['active']),
        'taux' => isset($r['money_per_hour']) && is_numeric($r['money_per_hour']) ? (float) $r['money_per_hour'] : null,
        'contrat' => isset($r['employment_type']) && is_string($r['employment_type']) && $r['employment_type'] !== '' ? $r['employment_type'] : null,
        'franchise' => (string) ($r['franchise_role'] ?? '') === 'franchisee'];
}

/**
 * LA CARTE (la projection de TeamResponsibilityMap, pure) : employés actifs du magasin × postes × produits.
 * Un poste sans secteur va dans « autres postes » ; un secteur sans produit dans l'assortiment ne compte pas.
 */
function eqpCarte(int $shop, array $emps, array $ws, array $prods): array
{
    $postes = [];
    foreach ($ws as $r) {
        $id = (int) ($r['id'] ?? 0);
        if ($id < 1) { continue; }
        $postes[$id] = ['id' => $id, 'nom' => (string) ($r['name'] ?? ''), 'secteur' => isset($r['sector_id']) && (int) $r['sector_id'] > 0 ? (int) $r['sector_id'] : null];
    }
    $secteurs = []; $vus = []; $sansSecteur = [];
    foreach ($prods as $r) {
        $id = (int) ($r['id'] ?? 0);
        if ($id < 1 || isset($vus[$id]) || (isset($r['is_active']) && !$r['is_active']) || (isset($r['sale_enabled']) && !$r['sale_enabled'])) { continue; }
        $sid = isset($r['sector_id']) && (int) $r['sector_id'] > 0 ? (int) $r['sector_id'] : null;
        $p = ['id' => $id, 'nom' => (string) ($r['name'] ?? '')];
        $vus[$id] = true;
        if ($sid === null) { $sansSecteur[] = $p; continue; }
        $secteurs[$sid] ??= ['id' => $sid, 'nom' => (string) ($r['sector_name'] ?? ''), 'produits' => [], 'employes' => []];
        if ($secteurs[$sid]['nom'] === '' && !empty($r['sector_name'])) { $secteurs[$sid]['nom'] = (string) $r['sector_name']; }
        $secteurs[$sid]['produits'][] = $p;
    }
    $gens = []; $occupes = []; $sansSecteurPostes = [];
    foreach ($emps as $r) {
        $e = eqpPersonne($r);
        // Jamais la personne d'un autre magasin, même si la source répond mal ; seulement les actifs.
        if ($e['id'] < 1 || $e['shop'] !== $shop || !$e['actif']) { continue; }
        $e['secteurs'] = []; $e['autres'] = []; $e['produits'] = 0;
        foreach ($e['postes'] as $i => $w) {
            $st = $postes[$w['id']] ?? ['id' => $w['id'], 'nom' => $w['nom'], 'secteur' => null];
            if ($w['nom'] !== '') { $st['nom'] = $w['nom']; }
            $e['postes'][$i] = $st;
            $occupes[$st['id']] = true;
            if ($st['secteur'] === null) { $e['autres'][] = $st['nom']; $sansSecteurPostes[$st['id']] = $st; continue; }
            if (!isset($secteurs[$st['secteur']])) { continue; }   // aucun produit de ce secteur dans l'assortiment
            $e['secteurs'][$st['secteur']] = $st['secteur'];
            $secteurs[$st['secteur']]['employes'][$e['id']] = $e['id'];
        }
        $e['secteurs'] = array_values($e['secteurs']);
        foreach ($e['secteurs'] as $sid) { $e['produits'] += count($secteurs[$sid]['produits']); }
        unset($e['shop'], $e['actif']);
        $gens[$e['id']] = $e;
    }
    $couverts = 0; $vides = [];
    foreach ($secteurs as &$s) {
        $s['employes'] = array_values($s['employes']);
        usort($s['produits'], static fn ($a, $b) => strnatcasecmp($a['nom'], $b['nom']));
        if ($s['employes'] !== []) { $couverts += count($s['produits']); } else { $vides[] = $s['id']; }
        if ($s['nom'] === '') { $s['nom'] = 'Secteur ' . $s['id']; }
    }
    unset($s);
    uasort($secteurs, static fn ($a, $b) => strnatcasecmp($a['nom'], $b['nom']));
    uasort($gens, static fn ($a, $b) => strnatcasecmp($a['nom'], $b['nom']));
    usort($sansSecteur, static fn ($a, $b) => strnatcasecmp($a['nom'], $b['nom']));
    return ['employes' => array_values($gens), 'postes' => array_values($postes), 'secteurs' => array_values($secteurs),
        'produitsSansSecteur' => $sansSecteur, 'postesSansSecteur' => array_values($sansSecteurPostes), 'secteursVides' => $vides,
        'resume' => ['employes' => count($gens), 'postesOccupes' => count($occupes), 'postes' => count($postes), 'produits' => count($vus),
            'couverts' => $couverts, 'nonCouverts' => count($vus) - $couverts, 'secteursVides' => count($vides),
            'sansPoste' => count(array_filter($gens, static fn ($e) => $e['postes'] === []))]];
}

/** GET /dashboard/equipe/carte?shop= ; après une écriture, le magasin du corps. */
function ep_equipe_carte(?int $shop = null): array
{
    $shop ??= eqpShop();
    if ($shop <= 0) { return eqpErreur(400, 'shop manquant'); }
    $L = eqpLire($shop, ['emp', 'ws', 'prod']);
    $motif = '';
    if ($L['emp'] === null) { [$L['emp'], $motif] = eqpEmployesSecours($shop); }
    foreach (['emp' => 'les employés', 'ws' => 'les postes', 'prod' => 'l’assortiment'] as $k => $quoi) {
        if ($L[$k] === null) {
            return eqpErreur(502, 'TF Buddy n’a pas rendu ' . $quoi . ($k === 'emp' ? ' (' . $motif . ')' : '') . ' : la carte est masquée pour ne pas signaler de faux manques'
                . ($k === 'emp' ? ' ; le planning reste utilisable' : ''));
        }
    }
    // Sans le secteur des postes, aucune responsabilité ne se déduit (le module du panel refuse aussi).
    foreach ($L['ws'] as $w) {
        if (!array_key_exists('sector_id', $w)) { return eqpErreur(502, 'les postes du panel ne portent pas leur secteur (sector_id) : la carte ne peut pas se calculer'); }
    }
    $c = eqpCarte($shop, $L['emp'], $L['ws'], $L['prod']);
    $opts = eqpOptions($shop);
    $rl = [];
    foreach ($c['employes'] as &$e) { $e['lettre'] = $rl[$e['id']] ?? null; }
    unset($e);
    return ['shop' => $shop, 'options' => $opts] + $c;
}

/** Une liste d'identifiants : entiers ≥ 1, sans doublon, triés ; null si la forme est mauvaise. */
function eqpIds(mixed $v): ?array
{
    if (!is_array($v) || !array_is_list($v) || count($v) > EQP_POSTES_MAX) { return null; }
    $ids = [];
    foreach ($v as $x) {
        if (!is_int($x) || $x < 1) { return null; }
        $ids[$x] = $x;
    }
    sort($ids, SORT_NUMERIC);
    return array_values($ids);
}

/** POST /dashboard/equipe/postes {shop, employe, postes: [id…], attendus: [id…]} — les postes d'une personne. */
function wr_equipe_postes(): array
{
    $b = body();
    $shop = eqpShop($b); $emp = is_int($b['employe'] ?? null) ? $b['employe'] : 0;
    if ($shop <= 0 || $emp <= 0) { return eqpErreur(400, 'magasin et employé attendus'); }
    $ids = eqpIds($b['postes'] ?? null); $attendus = eqpIds($b['attendus'] ?? null);
    if ($ids === null || $attendus === null) { return eqpErreur(422, 'postes : une liste de numéros de postes', ['motif' => 'postes_invalides']); }
    if (($x = eqpBonMagasin($shop, 'les postes d’une personne')) !== null) { return $x; }
    $L = eqpLire($shop, ['emp', 'ws']);
    if ($L['emp'] === null || $L['ws'] === null) { return eqpErreur(502, 'TF Buddy ne répond pas : rien n’est enregistré'); }
    $p = null;
    foreach ($L['emp'] as $r) { if ((int) ($r['id'] ?? 0) === $emp && (int) ($r['id_shop'] ?? 0) === $shop) { $p = eqpPersonne($r); break; } }
    if ($p === null) { return eqpErreur(404, 'cette personne n’est pas de l’équipe du magasin', ['motif' => 'employe_inconnu']); }
    if (!$p['actif']) { return eqpErreur(422, 'cette personne est désactivée', ['motif' => 'employe_inactif']); }
    $actuels = array_map(static fn ($w) => $w['id'], $p['postes']); sort($actuels, SORT_NUMERIC);
    if ($actuels !== $attendus) { return eqpErreur(409, 'les postes de cette personne ont changé entre-temps : relisez la carte avant de les modifier', ['motif' => 'conflit']); }
    $connus = [];
    foreach ($L['ws'] as $w) { $connus[(int) ($w['id'] ?? 0)] = (string) ($w['name'] ?? ''); }
    foreach ($ids as $id) { if (!isset($connus[$id])) { return eqpErreur(422, 'poste inconnu du panel : ' . $id, ['motif' => 'postes_invalides']); } }
    $r = eqpEcrire('PUT', '/employees/' . $emp . '/workstations', ['workstation_ids' => $ids]);
    if (!eqpEcrit($r)) { return eqpEchec($r, 'les postes'); }
    try { journalAdd('Magasin ' . $shop, 'Équipe', null, 'Postes de ' . $p['nom'] . ' : ' . ($ids === [] ? 'aucun' : implode(', ', array_map(static fn ($i) => $connus[$i] ?: '#' . $i, $ids)))); }
    catch (Throwable $e) { /* le journal ne bloque pas */ }
    return ['ok' => true] + ep_equipe_carte($shop);
}

function eqpHeurePanel(int|string $h): string
{
    $m = is_int($h) ? $h : (eqpMinutes($h) ?? 0);
    return $m >= 24 * 60 ? '23:59:59' : sprintf('%02d:%02d:00', intdiv($m, 60), $m % 60);
}

/** « du 29/12 » quand un service chevauché est d'un autre jour que celui qu'on écrit, rien sinon. */
function eqpQuandService(array $s): string
{
    return isset($s['jour']) ? 'du ' . date('d/m', (int) strtotime((string) $s['jour'])) . ' ' : '';
}

/** Quand un service finit vraiment, « AAAA-MM-JJ HH:MM » : une nuit finit le lendemain. */
function eqpFinQuand(string $date, array $s): string
{
    $fin = (int) ($s['fin'] ?? eqpMinutes($s['a']));
    return ($fin > 24 * 60 ? date('Y-m-d', strtotime($date . ' +1 day')) : $date) . ' ' . eqpHeureHorloge($fin);
}

/** Des minutes depuis le début du jour → l'heure d'horloge « HH:MM » : 1800 → « 06:00 », 1440 → « 24:00 » (minuit du soir). */
function eqpHeureHorloge(int $m): string
{
    if ($m > 24 * 60) { $m -= 24 * 60; }
    return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
}

/** Une heure « HH:MM » (ou « HH:MM:SS ») → minutes depuis minuit ; null si illisible. 23:59:59 (minuit du panel) → 24:00. */
function eqpMinutes(string $h): ?int
{
    if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', $h, $m) || (int) $m[1] > 24 || (int) $m[2] > 59) { return null; }
    if ((int) $m[1] === 23 && (int) $m[2] === 59 && (int) ($m[3] ?? 0) === 59) { return 24 * 60; }
    return 60 * (int) $m[1] + (int) $m[2];
}

/**
 * Les services d'une réponse du planning, pour un magasin et une date : [{id, employe, de, a, lendemain, fin}].
 * Un service appartient au jour où il commence ; sa fin peut passer minuit, de EQP_NUIT_MAX au plus (la règle du
 * pointage, ptgServices()). `de` et `a` sont des heures d'horloge, `fin` compte les minutes depuis le début du jour.
 */
function eqpServices(mixed $rep, int $shop, string $date): array
{
    $out = [];
    foreach (analyseListe($rep) as $r) {
        if (!is_array($r) || substr((string) ($r['work_date'] ?? $date), 0, 10) !== $date) { continue; }
        if (isset($r['id_shop']) && (int) $r['id_shop'] > 0 && (int) $r['id_shop'] !== $shop) { continue; }
        $de = eqpMinutes((string) ($r['start_hour'] ?? '')); $a = eqpMinutes((string) ($r['end_hour'] ?? ''));
        if ($de === null || $a === null || $a === $de || $de >= 24 * 60) { continue; }   // ni service vide, ni début après minuit
        $fin = $a > $de ? $a : $a + 24 * 60;
        // Le plafond ne vise que les nuits : une longue journée qui ne passe pas minuit n'a jamais été bornée.
        if ($fin > 24 * 60 && $fin - $de > EQP_NUIT_MAX) { continue; }
        $out[] = ['id' => (int) ($r['id_schedule'] ?? $r['id'] ?? 0), 'employe' => (int) ($r['id_employee'] ?? 0),
            'de' => eqpHeureHorloge($de), 'a' => eqpHeureHorloge($fin), 'lendemain' => $fin > 24 * 60, 'fin' => $fin,
            'nom' => trim((string) ($r['display_name'] ?? '')) ?: trim((string) ($r['name'] ?? '') . ' ' . (string) ($r['surname'] ?? ''))];
    }
    usort($out, static fn ($x, $y) => eqpMinutes($x['de']) <=> eqpMinutes($y['de']));
    return $out;
}

/**
 * LES TEMPS MORTS d'un jour pour le planogramme : les 4 mêmes jours de semaine d'avant (avant aujourd'hui pour un jour
 * à venir), leurs creux habituels (un quart d'heure mort au moins un jour sur deux), les tickets moyens par heure, et
 * les trous du jour lui-même s'il est passé ou en cours. Minutes depuis minuit.
 */
function eqpTempsMorts(int $shop, string $date): array
{
    $auj = date('Y-m-d');
    $habitude = []; $d = $date;
    while (count($habitude) < 4) { $d = date('Y-m-d', strtotime($d . ' -7 days')); if ($d < $auj) { $habitude[] = $d; } }
    $R = tmJours($shop, $date <= $auj ? array_merge([$date], $habitude) : $habitude, 8);
    $mes = [];
    foreach ($habitude as $h) {
        $c = $R[$h] ?? null;
        if (is_array($c) && isset($c['t'])) { $mes[] = tmMesure((array) $c['t'], EQP_SEUIL_MORT, true); }
    }
    $jour = $date <= $auj && is_array($R[$date] ?? null) && isset($R[$date]['t']) ? tmMesure((array) $R[$date]['t'], EQP_SEUIL_MORT, true) : null;
    return eqpTempsMortsCalcul($habitude, $mes, $jour, $date === $auj);
}

/**
 * Le calcul (pur) : des mesures tmMesure (avec le détail des trous) des jours d'habitude, et celle du jour lui-même.
 * Un quart d'heure est mort un jour donné quand dix de ses minutes au moins sont dans un trou ; il est un creux habituel
 * quand il l'est au moins un jour mesuré sur deux (deux jours mesurés au moins).
 */
function eqpTempsMortsCalcul(array $habitude, array $mesures, ?array $jour, bool $enCours): array
{
    $quarts = array_fill(0, 96, 0); $tk = []; $mesures = array_values(array_filter($mesures, static fn ($m) => is_array($m) && empty($m['ferme'])));
    foreach ($mesures as $m) {
        foreach ((array) ($m['heures'] ?? []) as $hh => $x) { $tk[(int) $hh] = ($tk[(int) $hh] ?? 0) + (int) ($x['tk'] ?? 0); }
        $vu = [];
        foreach ((array) ($m['trous'] ?? []) as [$a, $b]) {
            for ($q = intdiv((int) $a, 900); $q * 900 < (int) $b && $q < 96; $q++) {
                $o = min((int) $b, ($q + 1) * 900) - max((int) $a, $q * 900);
                if ($o >= 600) { $vu[$q] = true; }   // dix minutes du quart d'heure sans ticket
            }
        }
        foreach (array_keys($vu) as $q) { $quarts[$q]++; }
    }
    $n = count($mesures);
    $creux = [];
    if ($n >= 2) {
        $deb = null;
        for ($q = 0; $q <= 96; $q++) {
            $on = $q < 96 && $quarts[$q] / $n >= EQP_CREUX_PART;
            if ($on && $deb === null) { $deb = $q; }
            if (!$on && $deb !== null) { $creux[] = [$deb * 15, $q * 15]; $deb = null; }
        }
    }
    $ticketsHeure = [];
    ksort($tk);
    foreach ($tk as $h => $t) { $ticketsHeure['h' . $h] = round($t / $n, 1); }
    $out = ['seuil' => EQP_SEUIL_MORT, 'habitude' => ['dates' => $habitude, 'jours' => $n, 'creux' => $creux, 'ticketsHeure' => (object) $ticketsHeure]];
    if (is_array($jour) && empty($jour['ferme'])) {
        $out['jour'] = ['etat' => $enCours ? 'encours' : 'lu', 'tickets' => (int) $jour['tickets'], 'mort' => (int) $jour['mort'],
            'trous' => array_map(static fn ($t) => [intdiv((int) $t[0], 60), (int) ceil((int) $t[1] / 60)], (array) ($jour['trous'] ?? []))];
    }
    return $out;
}

function eqpOuvertures(int $shop): array
{
    $auj = date('Y-m-d');
    $dates = array_map(static fn ($i) => date('Y-m-d', strtotime($auj . ' -' . $i . ' days')), range(1, 7));
    $par = [];
    foreach (tmJours($shop, $dates, 6) as $d => $c) {
        if (!is_array($c) || !isset($c['t'])) { continue; }
        $m = tmMesure((array) $c['t'], EQP_SEUIL_MORT);
        if (!empty($m['ferme'])) { continue; }
        $par[(int) date('N', strtotime((string) $d))][] = [eqpMinutes((string) $m['debut']), eqpMinutes((string) $m['fin'])];
    }
    return eqpOuverturesCalcul($par);
}

/** La médiane des débuts et des fins de chaque jour de semaine, au quart d'heure (début vers le bas, fin vers le haut). */
function eqpOuverturesCalcul(array $par): array
{
    $med = static function (array $v): float { sort($v); $n = count($v); return $n % 2 ? (float) $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2; };
    $out = [];
    foreach ($par as $wd => $l) {
        $l = array_values(array_filter($l, static fn ($x) => is_int($x[0] ?? null) && is_int($x[1] ?? null) && $x[1] > $x[0]));
        if ($l === []) { continue; }
        $out[(string) $wd] = [(int) (floor($med(array_column($l, 0)) / 15) * 15), (int) (ceil($med(array_column($l, 1)) / 15) * 15)];
    }
    ksort($out);
    return $out;
}

/** GET /dashboard/equipe/planning?shop=&du=AAAA-MM-JJ&jours=1..31 — les services, l'équipe, le CA prévu, le budget. */
function ep_equipe_planning(): array
{
    $shop = eqpShop();
    if ($shop <= 0) { return eqpErreur(400, 'shop manquant'); }
    $du = (string) ($_GET['du'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $du) || strtotime($du) === false) { return eqpErreur(400, 'du : AAAA-MM-JJ'); }
    if (!eqpDansLAn($du)) { return eqpErreur(422, 'du : à un an au plus d’aujourd’hui'); }
    $n = max(1, min(EQP_JOURS_MAX, (int) ($_GET['jours'] ?? 7)));
    return eqpPlanningDonnees($shop, $du, $n);
}

/**
 * La durée d'un service, en heures : la ligne tirée
 * dans la fenêtre d'un service est verte de `min` à `max`, rouge en dehors ; un marqueur, pas un refus. Réglage
 * `equipeDureesService` ({min, max}), sinon 4 h et 8 h.
 */
function eqpDurees(): array
{
    return ['min' => 4.0, 'max' => 8.0, 'source' => 'départ'];
}

/** Le planning de $n jours à partir de $du : ce que rend GET /dashboard/equipe/planning (l'écran et le PDF). */
function eqpPlanningDonnees(int $shop, string $du, int $n): array
{
    $jours = array_map(static fn ($i) => date('Y-m-d', strtotime($du . ' +' . $i . ' days')), range(0, $n - 1));
    $veille = date('Y-m-d', strtotime($du . ' -1 day'));
    $chemins = ['emp' => '/shops/' . $shop . '/employees?include=positions', 'ws' => '/operational-framework/workstations', 'prod' => '/shops/' . $shop . '/products/available',
        'schVeille' => '/shops/' . $shop . '/schedule?date=' . $veille];
    foreach ($jours as $j) { $chemins['sch' . $j] = '/shops/' . $shop . '/schedule?date=' . $j; }
    $auj = date('Y-m-d');
    $passes = array_values(array_filter($jours, static fn ($j) => $j <= $auj));
    $res = eqpGetParallele($chemins, 6);
    $caCaisse = dailyTakings($shop, $passes);
    // La liste refusée : la route simple, sinon les personnes planifiées récemment, et l'écran dit pourquoi.
    $secours = null;
    if (!is_array($res['emp'] ?? null)) {
        [$res['emp'], $motif] = eqpEmployesSecours($shop);
        if ($res['emp'] === null) { $secours = $motif; $res['emp'] = eqpEquipeRecente($shop); }
    }
    $postes = [];
    foreach (analyseListe($res['ws'] ?? null) as $w) {
        if (is_array($w) && (int) ($w['id'] ?? 0) > 0) { $postes[(int) $w['id']] = isset($w['sector_id']) && (int) $w['sector_id'] > 0 ? (int) $w['sector_id'] : null; }
    }
    $secteurs = [];
    foreach (analyseListe($res['prod'] ?? null) as $p) {
        $sid = is_array($p) && isset($p['sector_id']) ? (int) $p['sector_id'] : 0;
        if ($sid > 0 && (!isset($secteurs[$sid]) || $secteurs[$sid] === '')) { $secteurs[$sid] = (string) ($p['sector_name'] ?? ''); }
    }
    $equipe = [];
    $statuts = [];
    foreach (analyseListe($res['emp']) as $r) {
        if (!is_array($r)) { continue; }
        $e = eqpPersonne($r) + ['statut' => null];
        if ($e['id'] < 1 || ($e['shop'] > 0 && $e['shop'] !== $shop)) { continue; }
        $e['statut'] = $statuts[$e['id']] ?? null;
        foreach ($e['postes'] as $i => $w) { $e['postes'][$i]['secteur'] = $postes[$w['id']] ?? null; }
        $e['secteurs'] = array_values(array_unique(array_filter(array_map(static fn ($w) => $w['secteur'], $e['postes']))));
        unset($e['shop']);
        $equipe[$e['id']] = $e;
    }
    // Sans les taux horaires, un coût rapporté au chiffre d'affaires serait faux : ni l'un ni l'autre.
    if ($secours !== null) { $caCaisse = []; }
    $obj = $secours === null ? resObjectifsJours($shop, $jours) : ['jours' => [], 'source' => null, 'motif' => 'la liste des employés ne se lit pas'];
    $abs = [];
    $out = []; $muets = [];
    // La veille du premier jour : ses nuits débordent sur lui. Ensuite, la veille d'un jour est le jour d'avant, déjà lu.
    $svPrec = is_array($res['schVeille'] ?? null) ? eqpServices($res['schVeille'], $shop, $veille) : null;
    $datePrec = $veille;
    foreach ($jours as $j) {
        $rep = $res['sch' . $j] ?? null;
        if (!is_array($rep)) { $muets[] = $j; }
        $sv = is_array($rep) ? eqpServices($rep, $shop, $j) : [];
        $reports = [];
        foreach ($svPrec ?? [] as $s) {
            if ($s['fin'] <= 24 * 60) { continue; }
            $reports[] = ['employe' => $s['employe'], 'de' => eqpMinutes($s['de']) - 24 * 60, 'a' => $s['a'], 'fin' => $s['fin'] - 24 * 60, 'source' => $datePrec, 'nom' => $s['nom']];
        }
        $svPrec = is_array($rep) ? $sv : null; $datePrec = $j;
        // Une personne au planning que la liste ne connaît pas (désactivée depuis) garde son nom.
        foreach (array_merge($sv, $reports) as $s) {
            if ($s['employe'] > 0 && !isset($equipe[$s['employe']])) {
                $equipe[$s['employe']] = ['id' => $s['employe'], 'nom' => $s['nom'] ?: 'Employé ' . $s['employe'], 'fonctions' => [], 'postes' => [],
                    'actif' => $secours !== null, 'taux' => null, 'contrat' => null, 'franchise' => false, 'secteurs' => []];
            }
        }
        [$ca, $caSrc] = eqpCaDuJour($shop, $j, $auj, $caCaisse[$j] ?? null, $obj['jours'][$j] ?? null);
        $out[] = ['date' => $j, 'objectif' => $obj['jours'][$j] ?? null, 'ca' => $ca, 'caSource' => $caSrc, 'caEnCours' => $j === $auj ? ($caCaisse[$j] ?? null) : null,
            'lu' => is_array($rep), 'services' => array_map(static fn ($s) => array_diff_key($s, ['nom' => 1]), $sv),
            'reports' => array_map(static fn ($s) => array_diff_key($s, ['nom' => 1]), $reports), 'absences' => $abs[$j] ?? []];
    }
    // Les inactifs ne restent que s'ils ont un service sur l'étendue.
    $auPlanning = [];
    foreach ($out as $j) { foreach (array_merge($j['services'], $j['reports']) as $s) { $auPlanning[$s['employe']] = true; } }
    $equipe = array_filter($equipe, static fn ($e) => $e['actif'] || isset($auPlanning[$e['id']]));
    uasort($equipe, static fn ($a, $b) => strnatcasecmp($a['nom'], $b['nom']));
    if ($secours !== null && $equipe === []) { return eqpErreur(502, 'TF Buddy n’a pas rendu les employés (' . $secours . ')'); }
    $opts = eqpOptions($shop);
    $rl = [];
    foreach ($equipe as &$e) { $e['lettre'] = $rl[$e['id']] ?? null; }
    unset($e);
    $sect = [];
    foreach ($secteurs as $id => $nom) { $sect[] = ['id' => $id, 'nom' => $nom !== '' ? $nom : 'Secteur ' . $id]; }
    usort($sect, static fn ($a, $b) => strnatcasecmp($a['nom'], $b['nom']));
    $r = ['shop' => $shop, 'du' => $jours[0], 'au' => $jours[$n - 1], 'aujourdhui' => date('Y-m-d'), 'maintenant' => date('H:i'),
        'jours' => $out, 'employes' => array_values($equipe), 'secteurs' => $sect,
        'objectif' => ['source' => $obj['source'], 'motif' => $obj['motif']],
        'budget' => personnelPaliers(),
        'durees' => eqpDurees(),
        'etp' => eqpEtp(),
        'options' => $opts,
        'taches' => null,
        'nonLus' => $muets, 'equipeSecours' => $secours, 'ouvertures' => (object) eqpOuvertures($shop),
        'suites' => (object) [],
        // « Même maladie que du … au … ? » (employé → {du, au, deja}).
        'rechutes' => (object) []];
    if ($n === 1) { $r['tempsMorts'] = eqpTempsMorts($shop, $jours[0]); }
    return $r;
}

function eqpPdfCss(): string
{
    [$ink, $mut, $ruby, $line] = [DOC_INK, DOC_MUTED, DOC_RUBY, DOC_LINE];
    return '.hd{margin:0 0 12px}.hd td{vertical-align:middle}.hd img{height:40px}.hd .q{width:74px;padding-left:20px}'
        . ".pl-qr{width:74px;height:74px;margin:0 0 0 auto}.pl-qr svg{display:block;width:100%;height:100%}.pl-app{font-size:8px;line-height:1.2;color:$mut;text-align:center;white-space:nowrap;margin-top:4px}"
        . '.pl{width:100%;border-collapse:separate;border-spacing:0;font-size:11px;line-height:1.35;table-layout:fixed}.pl .c0{width:16%}.pl .c9{width:7%}'
        . ".pl th{font-weight:500;font-size:9px;letter-spacing:.06em;text-transform:uppercase;color:$mut;padding:7px 6px;text-align:left;border-bottom:1px solid $line}"
        . '.pl td{padding:5px 6px;border-bottom:1px solid #eee8e0;vertical-align:top}'
        . '.pl td.h,.pl th.h{text-align:right;white-space:nowrap}.pl td.h{font-weight:500}'
        . ".pl .nm{font-weight:500}.pl .po{display:block;font-size:8.5px;color:$mut}"
        . ".pl .sv{display:block;white-space:nowrap}.pl .vide{color:#B8B2A8}.pl .sv.abs{color:$mut}.pl .sv .rp{display:block;white-space:normal;font-size:8.5px;color:$mut}.pl .sv sup{font-size:7px;color:$mut;vertical-align:super}"
        // The section: a solid title on its own page, a tinted line with the days in the list of the whole shop. Both repeat when the page runs over.
        . '.pl tr.dep th{padding:0 0 6px;border:0;letter-spacing:0;text-transform:none}'
        . ".pl-dep{background:$ruby;color:#fff;border-radius:8px;padding:9px 16px;font-size:26px;line-height:1.2}.pl-dep span{float:right;font-size:12px;line-height:31px}"
        . ".pl + .pl{margin-top:10px}.pl tr.sec th{background:#F3E9E4;border:0;vertical-align:middle}.pl tr.sec th:first-child{border-radius:6px 0 0 6px;padding-left:10px;font-size:14px;line-height:1.25;letter-spacing:0;text-transform:none;color:$ruby}"
        . ".pl tr.sec th:last-child{border-radius:0 6px 6px 0;font-size:11px;letter-spacing:0;text-transform:none;color:$ruby}"
        . '.pl-page{page-break-after:always}.pl-page:last-of-type{page-break-after:auto}';
}

/** The employee app, installed beside the Panel: the schedule of whoever opens it. '' when the Panel has no public address. */
function eqpAppUrl(string $root): string
{
    return preg_match('~^https?://([a-z0-9.-]+\.[a-z]{2,})/panel$~iD', $root, $m) ? 'https://' . $m[1] . '/employee/schedule' : '';
}

/** The printed planning as a complete page. The QR code of the employee app is drawn by the library of the Panel. */
function eqpPlanningDocument(array $P, string $presentation, string $magasin, string $app): string
{
    $qr = $app === '' ? '' : '<script src="' . ROOT . '/assets/vendors/qrcode/qrcode.js"></script><script>(function(){var q=qrcode(0,"M");q.addData('
        . json_encode($app, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . ',"Byte");q.make();var s=q.createSvgTag({cellSize:4,margin:0,scalable:true});document.querySelectorAll(".pl-qr").forEach(function(e){e.innerHTML=s})})()</script>';
    return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Planning</title><style>' . dmCss() . eqpPdfCss()
        . '</style></head><body>' . eqpPlanningPdfHtml($P, $presentation, $magasin, $app !== '') . $qr . '</body></html>';
}

/**
 * LE PLANNING IMPRIMÉ (pur) : une page par semaine (et par département si demandé) ; une ligne par personne (les
 * actifs, et ceux qui ont un service), une colonne par jour, les heures de la semaine.
 */
function eqpPlanningPdfHtml(array $P, string $presentation, string $magasin, bool $qr = false): string
{
    $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $jn = ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
    $mois = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $secteurs = [];
    foreach ((array) ($P['secteurs'] ?? []) as $s) { $secteurs[(int) $s['id']] = (string) $s['nom']; }
    $groupe = static function (array $p) use ($secteurs): string {
        $sid = (int) (($p['secteurs'] ?? [])[0] ?? 0);
        if ($sid > 0) { return $secteurs[$sid] ?? 'Secteur ' . $sid; }
        foreach ((array) ($p['postes'] ?? []) as $w) { if (empty($w['secteur']) && preg_match('/vente|vendeu|comptoir|caisse|verkoop|kassa|sprzeda|sales|counter/i', (string) ($w['nom'] ?? ''))) { return 'Comptoir'; } }
        return (string) ((($p['postes'] ?? [])[0]['nom'] ?? '') ?: 'Sans poste');
    };
    $semaines = array_chunk((array) ($P['jours'] ?? []), 7);
    $pages = [];
    foreach ($semaines as $sem) {
        $dates = array_column($sem, 'date');
        $parEmp = [];
        foreach ($sem as $J) { foreach ((array) $J['services'] as $s) { $parEmp[(int) $s['employe']][$J['date']][] = $s; } }
        // pas dans les heures de présence ; celui de son remplaçant, avec « remplace … ».
        $absSv = []; $remplace = [];
        foreach ($sem as $J) { foreach ((array) ($J['absences'] ?? []) as $a) { $absSv[(int) $a['service']] = $a; if (!empty($a['remplacantService'])) { $remplace[(int) $a['remplacantService']] = (int) $a['employe']; } } }
        $nomDe = []; foreach ((array) ($P['employes'] ?? []) as $p0) { $nomDe[(int) $p0['id']] = explode(' ', (string) $p0['nom'])[0]; }
        $gens = array_values(array_filter((array) ($P['employes'] ?? []), static fn ($p) => !empty($p['actif']) || isset($parEmp[(int) $p['id']])));
        // ordre, puis le comptoir, les autres postes, « Sans poste » à la fin — l'ordre de l'écran.
        $sections = [];
        foreach ($gens as $p) { $sections[$groupe($p)][] = $p; }
        $ordreS = array_values($secteurs);
        uksort($sections, static function ($x, $y) use ($ordreS): int {
            $r = static fn ($g) => $g === 'Sans poste' ? [3, 0, ''] : (($i = array_search($g, $ordreS, true)) !== false ? [0, $i, ''] : ($g === 'Comptoir' ? [1, 0, ''] : [2, 0, (string) $g]));
            return $r((string) $x) <=> $r((string) $y) ?: strnatcasecmp((string) $x, (string) $y);
        });
        // « departements » : une page par section ; sinon toute l'équipe sur la page, une ligne de titre par section.
        $lots = $presentation === 'departements' ? array_map(static fn ($L) => [$L], $sections) : ['' => $sections];
        $d0 = $dates[0]; $d1 = end($dates);
        $titreSem = 'Semaine du ' . (int) substr($d0, 8, 2) . (substr($d0, 5, 2) !== substr($d1, 5, 2) ? ' ' . $mois[(int) substr($d0, 5, 2)] : '') . ' au ' . (int) substr($d1, 8, 2) . ' ' . $mois[(int) substr($d1, 5, 2)] . ' ' . substr($d1, 0, 4);
        $fh = static fn (float $h) => str_replace('.', ',', (string) round($h, 1)) . ' h';
        $entete = '<table class="hd"><tr><td><img src="' . dmLogo() . '" alt="L’Atelier By"></td><td class="hd-r"><b>Planning de l’équipe</b>' . $e($magasin) . '<br>' . $e($titreSem) . '</td>'
            . ($qr ? '<td class="q"><div class="pl-qr"></div><div class="pl-app">App employés</div></td>' : '') . '</tr></table>';
        foreach ($lots as $dep => $groupes) {
            $th = '';
            foreach ($dates as $d) { $th .= '<th>' . $jn[(int) date('N', strtotime($d)) - 1] . ' ' . (int) substr($d, 8, 2) . '</th>'; }
            $table = static fn (string $head, string $body) => '<table class="pl"><colgroup><col class="c0">' . str_repeat('<col>', count($dates)) . '<col class="c9"></colgroup>'
                . '<thead>' . $head . '</thead><tbody>' . $body . '</tbody></table>';
            $rows = ''; $tot = 0.0; $n = 0;
            foreach ($groupes as $nomSec => $L) {
                $rs = ''; $hs = 0.0;
                foreach ($L as $p) {
                    $id = (int) $p['id']; $h = 0.0; $n++;
                    $rs .= '<tr><td class="n"><span class="nm">' . $e($p['nom']) . '</span><span class="po">' . $e(implode(', ', array_map(static fn ($w) => (string) $w['nom'], (array) ($p['postes'] ?? []))) ?: 'aucun poste') . '</span></td>';
                    foreach ($dates as $d) {
                        $c = '';
                        foreach ($parEmp[$id][$d] ?? [] as $s) {
                            if (isset($absSv[(int) $s['id']])) {
                                $motif = (string) $absSv[(int) $s['id']]['motif'];
                                $c .= '<span class="sv abs">' . $e('Absence') . '</span>';
                                continue;
                            }
                            // Une nuit appartient au jour où elle commence : sa fin est de l'autre côté de minuit.
                            $fin = isset($s['fin']) ? (int) $s['fin'] : (int) eqpMinutes($s['a']);
                            $m = ($fin - eqpMinutes($s['de'])) / 60; $h += $m;
                            $c .= '<span class="sv">' . $e($s['de']) . '–' . $e($s['a']) . (!empty($s['lendemain']) ? '<sup>+1</sup>' : '')
                                . (isset($remplace[(int) $s['id']]) ? '<span class="rp">remplace ' . $e($nomDe[$remplace[(int) $s['id']]] ?? '') . '</span>' : '') . '</span>';
                        }
                        $rs .= '<td>' . ($c !== '' ? $c : '<span class="vide">—</span>') . '</td>';
                    }
                    $hs += $h;
                    $rs .= '<td class="h">' . ($h > 0 ? $fh($h) : '—') . '</td></tr>';
                }
                $tot += $hs;
                $rows .= $dep === '' ? $table('<tr class="sec"><th>' . $e($nomSec) . '</th>' . $th . '<th class="h">' . $fh($hs) . '</th></tr>', $rs) : $rs;
            }
            $pages[] = '<div class="pl-page">' . $entete . ($dep === '' ? $rows
                : $table('<tr class="dep"><th colspan="' . (count($dates) + 2) . '"><div class="pl-dep"><span>' . $n . ' personne' . ($n > 1 ? 's' : '') . ' · ' . $fh($tot) . '</span>' . $e((string) $dep) . '</div></th></tr>'
                    . '<tr><th>Employé</th>' . $th . '<th class="h">Heures</th></tr>', $rows)) . '</div>';
        }
    }
    return implode('', $pages);
}

/**
 * Le contrôle commun d'une écriture de service : le magasin, la date (d'un mois avant à quatre mois après), les heures
 * (HH:MM, début avant fin), le planning du jour lu au panel. Rend [erreur, contexte].
 */
function eqpServiceCadre(array $b, bool $heures, bool $creer = false): array
{
    $shop = eqpShop($b); $date = is_string($b['date'] ?? null) ? $b['date'] : '';
    if ($shop <= 0) { return [eqpErreur(400, 'shop manquant'), null]; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) { return [eqpErreur(422, 'date : AAAA-MM-JJ'), null]; }
    $ecart = (strtotime($date) - strtotime(date('Y-m-d'))) / 86400;
    if ($ecart < -31 || $ecart > 120) { return [eqpErreur(422, 'date : d’un mois avant à quatre mois après aujourd’hui'), null]; }
    $de = $a = $fin = null;
    if ($heures) {
        $de = is_string($b['de'] ?? null) ? eqpMinutes($b['de']) : null; $a = is_string($b['a'] ?? null) ? eqpMinutes($b['a']) : null;
        if ($de === null || $a === null || $a === $de || $de >= 24 * 60 || $a > 24 * 60) { return [eqpErreur(422, 'heures : de et a en HH:MM, le début avant minuit, la fin différente du début'), null]; }
        // Une fin avant son début passe minuit : le service appartient au jour où il commence.
        $fin = $a > $de ? $a : $a + 24 * 60;
        if ($fin > 24 * 60 && $fin - $de > EQP_NUIT_MAX) { return [eqpErreur(422, 'heures : un service de nuit ne peut pas dépasser 12 h', ['motif' => 'duree']), null]; }
        if ($de % 5 || $a % 5) { return [eqpErreur(422, 'heures : par pas de 5 minutes'), null]; }
    }
    if (($x = eqpBonMagasin($shop, 'les écritures du planning')) !== null) { return [$x, null]; }
    $veille = date('Y-m-d', strtotime($date . ' -1 day')); $lendemain = date('Y-m-d', strtotime($date . ' +1 day'));
    $rep = eqpGetParallele(['sch' => '/shops/' . $shop . '/schedule?date=' . $date, 'schV' => '/shops/' . $shop . '/schedule?date=' . $veille,
        'schL' => '/shops/' . $shop . '/schedule?date=' . $lendemain, 'emp' => '/shops/' . $shop . '/employees'], 4);
    if (!is_array($rep['sch'] ?? null)) { return [eqpErreur(502, 'TF Buddy ne répond pas : rien n’est enregistré'), null]; }
    // Changer ou retirer un service ne demande que le planning du jour ; en créer un demande l'équipe, ou à défaut les personnes planifiées récemment.
    if (!is_array($rep['emp'] ?? null)) { $rep['emp'] = $creer ? eqpEquipeRecente($shop, $date) : []; }
    $equipe = [];
    foreach (analyseListe($rep['emp']) as $r) { if (is_array($r)) { $e = eqpPersonne($r); if ($e['shop'] === $shop) { $equipe[$e['id']] = $e; } } }
    return [null, ['shop' => $shop, 'date' => $date, 'de' => $de, 'a' => $a, 'fin' => $fin, 'services' => eqpServices($rep['sch'], $shop, $date),
        'voisins' => eqpVoisins($rep, $shop, $veille, $lendemain), 'equipe' => $equipe]];
}

/**
 * Les services des jours voisins qui touchent celui-ci, ramenés sur son axe : la nuit de la veille qui déborde après
 * minuit, et tout le lendemain, qu'une nuit d'aujourd'hui pourrait mordre. Une journée illisible ne rend rien, pour ne
 * pas refuser à tort.
 */
function eqpVoisins(array $rep, int $shop, string $veille, string $lendemain): array
{
    $out = [];
    foreach ([['schV', $veille, -24 * 60], ['schL', $lendemain, 24 * 60]] as [$cle, $jour, $decalage]) {
        if (!is_array($rep[$cle] ?? null)) { continue; }
        foreach (eqpServices($rep[$cle], $shop, $jour) as $s) {
            if ($decalage < 0 && $s['fin'] <= 24 * 60) { continue; }   // une veille qui finit avant minuit ne touche pas aujourd'hui
            $out[] = $s + ['debut' => eqpMinutes($s['de']) + $decalage, 'jour' => $jour];
            $out[count($out) - 1]['fin'] = $s['fin'] + $decalage;
            $out[count($out) - 1]['id'] = 0;                           // jamais le service qu'on est en train de changer
        }
    }
    return $out;
}

/** Deux services d'une même personne ne se chevauchent pas, minuit traversé compris (sauf le service lui-même). */
function eqpChevauche(array $services, int $emp, int $de, int $fin, int $sauf = 0): ?array
{
    foreach ($services as $s) {
        if ($s['employe'] !== $emp || ($sauf > 0 && $s['id'] === $sauf)) { continue; }
        $sDe = $s['debut'] ?? eqpMinutes($s['de']); $sFin = $s['fin'] ?? eqpMinutes($s['a']);
        if ($de < $sFin && $fin > $sDe) { return $s; }
    }
    return null;
}

/** La réponse du panel à une écriture de service, ou l'erreur à rendre. */
function eqpServiceRendu(array $r, string $quoi, array $c, string $journal): array
{
    if (!eqpEcrit($r)) { return eqpEchec($r, $quoi); }
    $id = is_array($r['data']) ? (int) ($r['data']['inserted_id'] ?? $r['data']['id_schedule'] ?? $r['data']['id'] ?? ($r['data']['data']['id_schedule'] ?? 0)) : 0;
    return ['ok' => true, 'id' => $id ?: null, 'date' => $c['date']];
}

/** POST /dashboard/equipe/service {shop, employe, date, de, a} — un service ajouté sur le linéaire. */
function wr_equipe_service_creer(): array
{
    $b = body();
    [$err, $c] = eqpServiceCadre($b, true, true);
    if ($err !== null) { return $err; }
    $emp = is_int($b['employe'] ?? null) ? $b['employe'] : 0;
    $p = $c['equipe'][$emp] ?? null;
    if ($p === null) { return eqpErreur(404, 'cette personne n’est pas de l’équipe du magasin'); }
    if (!$p['actif']) { return eqpErreur(422, 'cette personne est désactivée'); }
    if (($x = eqpChevauche(array_merge($c['services'], $c['voisins']), $emp, $c['de'], $c['fin'])) !== null) { return eqpErreur(422, 'chevauche son service ' . eqpQuandService($x) . 'de ' . $x['de'] . ' à ' . $x['a'], ['motif' => 'chevauchement']); }
    $h = static fn (int $m) => eqpHeurePanel($m);
    $r = eqpEcrire('POST', '/schedule', ['id_employee' => $emp, 'work_date' => $c['date'], 'start_hour' => $h($c['de']), 'end_hour' => $h($c['a'])]);
    return eqpServiceRendu($r, 'le service', $c, 'Service ajouté : ' . $p['nom'] . ', ' . $c['date'] . ' ' . substr($h($c['de']), 0, 5) . '–' . substr($h($c['a']), 0, 5));
}

/** PATCH /dashboard/equipe/service {shop, id, date, de, a} — un service déplacé ou étiré sur son linéaire. */
function wr_equipe_service_modifier(): array
{
    $b = body();
    [$err, $c] = eqpServiceCadre($b, true);
    if ($err !== null) { return $err; }
    $id = is_int($b['id'] ?? null) ? $b['id'] : 0;
    $s = null;
    foreach ($c['services'] as $x) { if ($x['id'] === $id && $id > 0) { $s = $x; break; } }
    if ($s === null) { return eqpErreur(404, 'ce service n’est pas au planning du magasin ce jour-là', ['motif' => 'service_inconnu']); }
    if (($x = eqpChevauche(array_merge($c['services'], $c['voisins']), $s['employe'], $c['de'], $c['fin'], $id)) !== null) { return eqpErreur(422, 'chevauche son service ' . eqpQuandService($x) . 'de ' . $x['de'] . ' à ' . $x['a'], ['motif' => 'chevauchement']); }
    $h = static fn (int $m) => eqpHeurePanel($m);
    $r = eqpEcrire('PATCH', '/schedule/' . $id, ['start_hour' => $h($c['de']), 'end_hour' => $h($c['a'])]);
    $nom = ($c['equipe'][$s['employe']]['nom'] ?? null) ?: 'Employé ' . $s['employe'];
    return eqpServiceRendu($r, 'la modification', $c, 'Service modifié : ' . $nom . ', ' . $c['date'] . ' ' . $s['de'] . '–' . $s['a'] . ' → ' . substr($h($c['de']), 0, 5) . '–' . substr($h($c['a']), 0, 5));
}

/** DELETE /dashboard/equipe/service {shop, id, date} — un service retiré du planning. */
function wr_equipe_service_supprimer(): array
{
    $b = body();
    [$err, $c] = eqpServiceCadre($b, false);
    if ($err !== null) { return $err; }
    $id = is_int($b['id'] ?? null) ? $b['id'] : 0;
    $s = null;
    foreach ($c['services'] as $x) { if ($x['id'] === $id && $id > 0) { $s = $x; break; } }
    if ($s === null) { return eqpErreur(404, 'ce service n’est pas au planning du magasin ce jour-là', ['motif' => 'service_inconnu']); }
    $r = eqpEcrire('DELETE', '/schedule/' . $id);
    $nom = ($c['equipe'][$s['employe']]['nom'] ?? null) ?: 'Employé ' . $s['employe'];
    return eqpServiceRendu($r, 'la suppression', $c, 'Service retiré : ' . $nom . ', ' . $c['date'] . ' ' . $s['de'] . '–' . $s['a']);
}

function eqpDansLAn(string $d): bool { $t = strtotime($d); return $t !== false && abs($t - time()) <= 400 * 86400; }
