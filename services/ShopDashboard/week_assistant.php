<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The week assistant of the planning: last week brought forward, set against the takings expected, then created in one go.
 * The rules are ported unchanged from the shop dashboard (consultant_BO: panel/src/equipe.php, equipe_chiffre.php); the
 * page works out the hours to save. An absence cannot be recorded in TF Buddy yet: someone away is simply not copied.
 */

/** Shifts created in one go at most. */
const EQP_RECOPIE_MAX = 300;
/** € with VAT: a ticket worth showing as a large order of last year. */
const EQP_GROSSE_CDE = 250.0;
/** The coefficient: the last eight full weeks against last year, four comparable ones at least. */
const EQC_SEMAINES = 8;
const EQC_SEMAINES_MIN = 4;

/** Each shift of the week before, seven days later; left out when the person is gone or already planned at that time. */
function eqpRecopieCalcul(array $source, array $cible, array $equipe): array
{
    $prop = []; $ecart = []; $pris = [];
    foreach ($cible as $d => $L) { foreach ($L as $s) { $pris[$d][$s['employe']][] = [eqpMinutes($s['de']), eqpMinutes($s['a']), $s['de'], $s['a']]; } }
    ksort($source);
    foreach ($source as $d => $L) {
        $t = date('Y-m-d', strtotime($d . ' +7 days'));
        foreach ($L as $s) {
            $x = ['source' => $s['id'], 'employe' => $s['employe'], 'date' => $t, 'de' => $s['de'], 'a' => $s['a'], 'lendemain' => !empty($s['lendemain'])];
            $p = $equipe[$s['employe']] ?? null;
            if ($p === null) { $ecart[] = $x + ['motif' => 'plus dans l’équipe']; continue; }
            if (empty($p['actif'])) { $ecart[] = $x + ['motif' => 'désactivé']; continue; }
            $de = eqpMinutes($s['de']); $a = (int) ($s['fin'] ?? eqpMinutes($s['a'])); $motif = null;
            foreach ($pris[$t][$s['employe']] ?? [] as [$x0, $x1, $h0, $h1]) {
                if ($x0 === $de && $x1 === $a) { $motif = 'déjà au planning'; break; }
                if ($de < $x1 && $a > $x0) { $motif = 'chevauche ' . $h0 . '–' . $h1; break; }
            }
            if ($motif !== null) { $ecart[] = $x + ['motif' => $motif]; continue; }
            $pris[$t][$s['employe']][] = [$de, $a, $s['de'], $s['a']];
            $prop[] = $x;
        }
    }
    return ['propositions' => $prop, 'ecartes' => $ecart];
}

/** Both weeks read and worked out: [error, plan]. */
function eqpRecopiePlan(int $shop, string $du): array
{
    if ($shop <= 0) { return [eqpErreur(400, 'shop manquant'), null]; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $du) || strtotime($du) === false) { return [eqpErreur(422, 'du : AAAA-MM-JJ'), null]; }
    $ecart = (strtotime($du) - strtotime(date('Y-m-d'))) / 86400;
    if ($ecart < -31 || $ecart > 120) { return [eqpErreur(422, 'semaine : d’un mois avant à quatre mois après aujourd’hui'), null]; }
    $cible = array_map(static fn ($i) => date('Y-m-d', strtotime($du . ' +' . $i . ' days')), range(0, 6));
    $source = array_map(static fn ($d) => date('Y-m-d', strtotime($d . ' -7 days')), $cible);
    $chemins = ['emp' => '/shops/' . $shop . '/employees'];
    foreach (array_merge($source, $cible) as $d) { $chemins['sch' . $d] = '/shops/' . $shop . '/schedule?date=' . $d; }
    $res = eqpGetParallele($chemins, 6);
    if (!is_array($res['emp'] ?? null)) { return [eqpErreur(502, 'TF Buddy n’a pas rendu les employés : rien n’est recopié'), null]; }
    $S = []; $C = [];
    foreach ($source as $d) {
        if (!is_array($res['sch' . $d] ?? null)) { return [eqpErreur(502, 'TF Buddy n’a pas rendu le planning du ' . $d . ' : rien n’est recopié'), null]; }
        $S[$d] = eqpServices($res['sch' . $d], $shop, $d);
    }
    foreach ($cible as $d) {

        if (!is_array($res['sch' . $d] ?? null)) { return [eqpErreur(502, 'TF Buddy n’a pas rendu le planning du ' . $d . ' : rien n’est recopié'), null]; }
        $C[$d] = eqpServices($res['sch' . $d], $shop, $d);
    }
    $equipe = [];
    foreach (analyseListe($res['emp']) as $r) { if (is_array($r)) { $e = eqpPersonne($r); if ($e['shop'] === $shop) { $equipe[$e['id']] = $e; } } }
    $noms = [];
    foreach ($S as $L) { foreach ($L as $s) { if ($s['nom'] !== '') { $noms[$s['employe']] = $s['nom']; } } }
    $calc = eqpRecopieCalcul($S, $C, $equipe);
    $nom = static fn (array $x) => ['nom' => ($equipe[$x['employe']]['nom'] ?? null) ?: ($noms[$x['employe']] ?? 'Employé ' . $x['employe'])];
    return [null, ['du' => $du, 'source' => ['du' => $source[0], 'au' => $source[6], 'services' => array_sum(array_map('count', $S))],
        'dejaPrevus' => array_sum(array_map('count', $C)),
        'propositions' => array_map(static fn ($x) => $x + $nom($x), $calc['propositions']),
        'ecartes' => array_map(static fn ($x) => $x + $nom($x), $calc['ecartes'])]];
}

/** GET /dashboard/equipe/semaine/recopie?du=: the preview, nothing is written. */
function ep_equipe_recopie(): array
{
    [$err, $c] = eqpRecopiePlan(eqpShop(), (string) ($_GET['du'] ?? ''));
    return $err ?? ['shop' => eqpShop()] + $c;
}

/** Why a series of writings stopped: no right, or no answer. */
function eqpArret(array $r): string
{
    if (!empty($r['incertain'])) { return 'TF Buddy n’a pas répondu : issue incertaine pour ce service, relisez le planning avant de recommencer'; }
    return !empty($r['magasinExpire']) ? 'votre session a expiré : reconnectez-vous, puis recommencez'
        : 'TF Buddy refuse les écritures du planning à votre compte (HTTP ' . $r['code'] . ')';
}

/** Creates the shifts one by one; stops at a refusal that would come back for all of them, or when TF Buddy does not answer. */
function eqpCreerServices(int $shop, array $a, string $du): array
{
    if (($x = eqpBonMagasin($shop, 'les écritures du planning')) !== null) { return $x; }
    @set_time_limit(180);
    $crees = 0; $echecs = []; $arret = null; $r = [];
    foreach ($a as $p) {
        $r = eqpEcrire('POST', '/schedule', ['id_employee' => $p['employe'], 'work_date' => $p['date'], 'start_hour' => eqpHeurePanel($p['de']), 'end_hour' => eqpHeurePanel($p['a'])]);
        if (eqpEcrit($r)) { $crees++; continue; }
        $echecs[] = ['source' => $p['source'] ?? null, 'cle' => $p['cle'] ?? null, 'nom' => $p['nom'], 'date' => $p['date'], 'de' => $p['de'], 'a' => $p['a'], 'motif' => (string) ($r['erreur'] ?? 'refusé')];


        if ($r['refus'] || $r['incertain']) { $arret = eqpArret($r); break; }
    }
    if ($crees === 0) { return $arret !== null ? eqpEchec($r, 'le service') + ['echecs' => $echecs] : eqpErreur(502, 'TF Buddy a refusé tous les services', ['echecs' => $echecs]); }
    return ['ok' => true, 'du' => $du, 'crees' => $crees, 'demandes' => count($a), 'echecs' => $echecs, 'arret' => $arret] + (!empty($r['incertain']) ? ['incertain' => true] : []);
}

/** POST /dashboard/equipe/semaine/creer {du, services: [{employe, date, de, a}]}: everything is checked again against the planning before the first writing. */
function wr_equipe_semaine_creer(): array
{
    $b = body();
    $shop = eqpShop($b);
    $du = is_string($b['du'] ?? null) ? $b['du'] : '';
    $L = $b['services'] ?? null;
    if ($shop <= 0) { return eqpErreur(400, 'shop manquant'); }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $du) || strtotime($du) === false) { return eqpErreur(422, 'du : AAAA-MM-JJ'); }
    $ecart = (strtotime($du) - strtotime(date('Y-m-d'))) / 86400;
    if ($ecart < -31 || $ecart > 120) { return eqpErreur(422, 'semaine : d’un mois avant à quatre mois après aujourd’hui'); }
    if (!is_array($L) || !array_is_list($L) || $L === [] || count($L) > EQP_RECOPIE_MAX) { return eqpErreur(422, 'services : la liste des services à créer'); }
    if (($x = eqpBonMagasin($shop, 'les écritures du planning')) !== null) { return $x; }
    $jours = array_map(static fn ($i) => date('Y-m-d', strtotime($du . ' +' . $i . ' days')), range(0, 6));
    $chemins = ['emp' => '/shops/' . $shop . '/employees'];
    foreach ($jours as $d) { $chemins['sch' . $d] = '/shops/' . $shop . '/schedule?date=' . $d; }
    $res = eqpGetParallele($chemins, 6);
    if (!is_array($res['emp'] ?? null)) { return eqpErreur(502, 'TF Buddy n’a pas rendu les employés : rien n’est créé'); }
    $C = [];
    foreach ($jours as $d) {
        if (!is_array($res['sch' . $d] ?? null)) { return eqpErreur(502, 'TF Buddy n’a pas rendu le planning du ' . $d . ' : rien n’est créé'); }
        $C[$d] = eqpServices($res['sch' . $d], $shop, $d);
    }
    $equipe = [];
    foreach (analyseListe($res['emp']) as $r) { if (is_array($r)) { $e = eqpPersonne($r); if ($e['shop'] === $shop || $e['shop'] === 0) { $equipe[$e['id']] = $e; } } }
    $hh = '/^([01]\d|2[0-3]):[0-5]\d$/';
    $a = [];
    foreach ($L as $i => $x) {
        $n = 'service ' . ($i + 1);
        if (!is_array($x)) { return eqpErreur(422, $n . ' : {employe, date, de, a}'); }
        $emp = $x['employe'] ?? null; $d = $x['date'] ?? null; $de = $x['de'] ?? null; $fin = $x['a'] ?? null;
        if (!is_int($emp) || !isset($equipe[$emp]) || empty($equipe[$emp]['actif'])) { return eqpErreur(422, $n . ' : la personne n’est pas de l’équipe active du magasin'); }
        if (!is_string($d) || !in_array($d, $jours, true)) { return eqpErreur(422, $n . ' : le jour n’est pas dans la semaine du ' . $du); }
        if (!is_string($de) || !is_string($fin) || !preg_match($hh, $de) || !preg_match($hh, $fin)) { return eqpErreur(422, $n . ' : des heures HH:MM'); }
        $m0 = eqpMinutes($de); $m1 = eqpMinutes($fin);
        // Une fin avant son début passe minuit : le service appartient au jour où il commence.
        $f1 = $m1 > $m0 ? $m1 : $m1 + 24 * 60;
        if ($m1 === $m0 || $f1 - $m0 > 16 * 60) { return eqpErreur(422, $n . ' : la fin vient après le début, 16 h au plus'); }
        if ($f1 > 24 * 60 && $f1 - $m0 > EQP_NUIT_MAX) { return eqpErreur(422, $n . ' : un service de nuit ne peut pas dépasser 12 h'); }
        $ch = eqpChevauche($C[$d], $emp, $m0, $f1);
        if ($ch !== null) { return eqpErreur(409, $n . ' : ' . $equipe[$emp]['nom'] . ' est déjà au planning le ' . $d . ' de ' . $ch['de'] . ' à ' . $ch['a'], ['motif' => 'chevauche']); }
        $C[$d][] = ['id' => 0, 'employe' => $emp, 'de' => $de, 'a' => $fin, 'fin' => $f1, 'nom' => $equipe[$emp]['nom']];
        $a[] = ['employe' => $emp, 'date' => $d, 'de' => $de, 'a' => $fin, 'nom' => $equipe[$emp]['nom']];
    }
    return eqpCreerServices($shop, $a, $du);
}

/** The growth coefficient: the takings of the comparable weeks over those of last year. */
function eqcCoef(array $semaines): array
{
    $ca = 0.0; $ca1 = 0.0; $n = 0;
    foreach ($semaines as $s) {
        $c = (float) ($s['ca'] ?? 0); $c1 = (float) ($s['caN1'] ?? 0);
        if ($c <= 0 || $c1 <= 0 || abs((int) ($s['jours'] ?? 0) - (int) ($s['joursN1'] ?? 0)) > 1) { continue; }
        $ca += $c; $ca1 += $c1; $n++;
    }
    $assez = $n >= EQC_SEMAINES_MIN;
    return ['valeur' => $assez ? round($ca / $ca1, 2) : 1.0, 'semaines' => $n, 'ca' => round($ca, 2), 'caN1' => round($ca1, 2),
        'motif' => $assez ? null : 'moins de ' . EQC_SEMAINES_MIN . ' semaines comparables'];
}

/** The large orders of a day last year: the tickets of EQP_GROSSE_CDE and more. Private clients are never named. */
function largeOrders(int $shop, array $days): array
{
    $out = [];
    foreach (dayTickets($shop, $days) as $d => $tickets) {
        foreach ($tickets as [$time, $amount, $pro]) {
            if ($amount + 1e-9 >= EQP_GROSSE_CDE) { $out[$d][] = ['heure' => gmdate('H:i', $time), 'montant' => $amount, 'client' => null, 'b2b' => $pro === 1]; }
        }
    }
    return $out;
}

/** GET /dashboard/equipe/semaine/chiffre?du=: the same week last year, the coefficient, the large orders, the usual quiet moments. */
function ep_equipe_chiffre(): array
{
    $shop = eqpShop(); $du = achDate($_GET['du'] ?? '');
    if ($du === null || (int) date('N', strtotime($du)) !== 1 || !eqpDansLAn($du)) { return eqpErreur(422, 'du : le lundi de la semaine, à un an au plus'); }
    $dates = daysBetween($du, dayPlus($du, 6)); $lastYear = daysBetween(dayPlus($du, -364), dayPlus($du, -358));
    $sunday = dayPlus(date('Y-m-d', strtotime('monday this week')), -1); $weeks = [];
    for ($i = 0; $i < EQC_SEMAINES; $i++) { $end = dayPlus($sunday, -7 * $i); $weeks[] = [daysBetween(dayPlus($end, -6), $end), daysBetween(dayPlus($end, -370), dayPlus($end, -364))]; }
    @set_time_limit(120);
    $takings = dailyTakings($shop, array_values(array_unique(array_merge($lastYear, ...array_merge(...$weeks)))));
    $sum = static function (array $days) use ($takings): array { $L = array_intersect_key($takings, array_flip($days)); return [$L === [] ? null : round(array_sum($L), 2), count($L)]; };
    $compared = array_map(static function (array $w) use ($sum): array { [$a, $n] = $sum($w[0]); [$b, $m] = $sum($w[1]); return ['ca' => $a, 'jours' => $n, 'caN1' => $b, 'joursN1' => $m]; }, $weeks);
    $orders = largeOrders($shop, $lastYear); $rows = [];
    foreach ($dates as $d) {
        $before = dayPlus($d, -364); $quiet = eqpTempsMorts($shop, $d);
        $rows[] = ['date' => $d, 'dateN1' => $before, 'caN1' => $takings[$before] ?? null, 'commandes' => $orders[$before] ?? [],
            'creux' => (int) ($quiet['habitude']['jours'] ?? 0) >= 2 ? array_values($quiet['habitude']['creux']) : null];
    }
    return ['shop' => $shop, 'du' => $du, 'jours' => $rows, 'coef' => eqcCoef($compared), 'seuilCommande' => EQP_GROSSE_CDE,
        'n1Motif' => array_intersect_key($takings, array_flip($lastYear)) !== [] ? null : 'aucune vente lue la même semaine l’an passé'];
}
