<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Team, tab « Pointages »: the clockings of the shop next to its planning, their corrections and the validation of a day.
 * Contract with TF Buddy: docs/integrations/shop-attendance-api.md. While its routes do not exist, the screen shows the
 * planning alone and says so; nothing is ever deduced in place of a clocking.
 */

const PTG_FUSEAU = 'Europe/Brussels';
const PTG_MOTIFS = ['oubli', 'panne', 'erreur'];
/** Actual elapsed time for a clocking, including DST. Planned nights have a separate 12-hour limit. */
const PTG_NUIT_MAX = 960;
/** A session still open after this long is a forgotten departure, even before TF Buddy says so. */
const PTG_OUVERT_MAX = 960;

function ptgRoute(string $method, string $path): ?array
{
    return match ($method . ' ' . $path) {
        'GET /dashboard/equipe/pointages' => ep_pointages(),
        'POST /dashboard/equipe/pointages' => wr_pointage_ajouter(),
        'PATCH /dashboard/equipe/pointages' => wr_pointage_corriger(),
        'POST /dashboard/equipe/pointages/absence' => wr_pointage_absence(),
        'POST /dashboard/equipe/pointages/jour' => wr_pointage_jour(),
        default => null,
    };
}

/* Reading */

/** GET /dashboard/equipe/pointages?du=&jours=1|7 */
function ep_pointages(): array
{
    $shop = eqpShop();
    if ($shop <= 0) { return eqpErreur(400, 'shop manquant'); }
    $du = $_GET['du'] ?? date('Y-m-d');
    if (!ptgDate($du)) { return eqpErreur(400, 'du : AAAA-MM-JJ'); }
    if (!eqpDansLAn($du)) { return eqpErreur(422, 'du : à un an au plus d’aujourd’hui'); }
    $jours = array_map(static fn (int $i): string => date('Y-m-d', strtotime($du . ' +' . $i . ' days')), range(0, ($_GET['jours'] ?? '1') === '7' ? 6 : 0));
    $A = ptgLire($shop, $jours[0], $jours[count($jours) - 1]);
    $chemins = ['emp' => '/shops/' . $shop . '/employees'];
    foreach ($jours as $j) { $chemins['sch' . $j] = '/shops/' . $shop . '/schedule?date=' . $j; }
    $res = eqpGetParallele($chemins);
    $noms = [];
    foreach (analyseListe($res['emp'] ?? null) as $e) { if (is_array($e) && empty($e['soft_delete']) && (int) ($e['id_shop'] ?? $shop) === $shop && (int) ($e['id'] ?? 0) > 0) { $noms[(int) $e['id']] = eqpPersonne($e)['nom']; } }
    $services = [];
    foreach ($jours as $j) { $services[$j] = is_array($res['sch' . $j] ?? null) ? ptgServices($res['sch' . $j], $shop, $j) : null; }
    return ['shop' => $shop] + ptgVue($jours, $A, $services, $noms, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
}

/**
 * The clockings of the shop over a period. `lu` false: `motif` says why (`absent`: the route does not exist yet).
 * TF Buddy answers an unknown route with an empty 404; a refused shop has a body.
 */
function ptgLire(int $shop, string $du, string $au): array
{
    [$d, $r] = tfaLire('/shops/' . $shop . '/attendance?from=' . $du . '&to=' . $au);
    $lu = is_array($d) && is_array($d['sessions'] ?? null) && is_array($d['days'] ?? null) && (int) ($d['shop_id'] ?? 0) === $shop;
    $zone = PTG_FUSEAU;
    if ($lu && is_string($d['timezone'] ?? null) && in_array($d['timezone'], \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)) { $zone = $d['timezone']; }
    if ($lu) { return ['lu' => true, 'motif' => null, 'texte' => null, 'zone' => new \DateTimeZone($zone), 'd' => $d]; }
    $code = (int) $r['code'];
    $absent = $code === 404 && !is_array($r['corps'] ?? null);
    return ['lu' => false, 'motif' => $absent ? 'absent' : (!empty($r['refus']) ? 'refus' : 'panne'), 'zone' => new \DateTimeZone($zone), 'd' => [],
        'texte' => $absent ? 'TF Buddy ne transmet pas encore les pointages au Panel.'
            : (!empty($r['refus']) ? pclRefusDit($r, 'les pointages')['texte'] : 'TF Buddy ne rend pas les pointages (' . ($d !== null ? 'réponse illisible' : pclMotif($r)) . ').')];
}

/**
 * The planned shifts of a day. A night belongs to the day it starts, and TF Buddy expects a
 * clocking for it. `a` is a time of the clock, « 00:00 » at midnight; `fin` counts the minutes from the start of the day.
 */
function ptgServices(mixed $rep, int $shop, string $date): array
{
    $out = [];
    foreach (analyseListe($rep) as $r) {
        if (!is_array($r) || substr((string) ($r['work_date'] ?? $date), 0, 10) !== $date) { continue; }
        if ((int) ($r['id_shop'] ?? 0) > 0 && (int) $r['id_shop'] !== $shop) { continue; }
        $de = eqpMinutes((string) ($r['start_hour'] ?? '')); $a = eqpMinutes((string) ($r['end_hour'] ?? '')); $id = (int) ($r['id_employee'] ?? 0);
        if ($id < 1 || $de === null || $a === null || $de >= 1440 || $a === $de) { continue; }
        $fin = $a > $de ? $a : $a + 1440;
        $out[] = ['employe' => $id, 'de' => sprintf('%02d:%02d', intdiv($de, 60), $de % 60), 'a' => sprintf('%02d:%02d', intdiv($fin, 60) % 24, $fin % 60), 'debut' => $de, 'fin' => $fin, 'lendemain' => $fin >= 1440,
            'nom' => trim((string) ($r['display_name'] ?? '')) ?: trim((string) ($r['name'] ?? '') . ' ' . (string) ($r['surname'] ?? ''))];
    }
    usort($out, static fn ($x, $y) => $x['debut'] <=> $y['debut']);
    return $out;
}

/** The days of the screen: planning and clockings, person by person. */
function ptgVue(array $jours, array $A, array $services, array $noms, \DateTimeImmutable $now): array
{
    $local = $now->setTimezone($A['zone']);
    $auj = $local->format('Y-m-d');
    $droits = ['corriger' => $A['lu'] && ($A['d']['permissions']['correct'] ?? false) === true, 'valider' => $A['lu'] && ($A['d']['permissions']['validate'] ?? false) === true];
    $equipe = [];
    if ($droits['corriger']) {
        asort($noms, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($noms as $id => $nom) { $equipe[] = ['employe' => (int) $id, 'nom' => $nom]; }
    }
    $etats = [];
    foreach ((array) ($A['d']['days'] ?? []) as $x) { if (is_array($x) && is_string($x['date'] ?? null)) { $etats[$x['date']] = $x; } }
    $par = []; $absents = [];
    foreach ((array) ($A['d']['sessions'] ?? []) as $x) {
        $s = is_array($x) ? ptgSession($x, $A['zone'], $now) : null;
        if ($s === null) { continue; }
        $par[$s['date']][$s['employe']][] = $s;
        $noms[$s['employe']] ??= $s['nom'];
    }
    foreach ((array) ($A['d']['absences'] ?? []) as $x) {
        if (!is_array($x) || (int) ($x['employee_id'] ?? 0) < 1) { continue; }
        $absents[(string) ($x['date'] ?? '')][(int) $x['employee_id']] = true;
        $noms[(int) $x['employee_id']] ??= trim((string) ($x['employee_name'] ?? ''));
    }
    $out = []; $nonLus = [];
    foreach ($jours as $j) {
        if ($services[$j] === null) { $nonLus[] = $j; }
        $plan = [];
        foreach ($services[$j] ?? [] as $s) { $plan[$s['employe']][] = $s; $noms[$s['employe']] ??= $s['nom']; }
        $lignes = [];
        foreach (array_keys($plan + ($par[$j] ?? []) + ($absents[$j] ?? [])) as $id) {
            $lignes[] = ptgLigne($id, trim((string) ($noms[$id] ?? '')) ?: 'Employé ' . $id, $services[$j] === null ? null : $plan[$id] ?? [], $par[$j][$id] ?? [], isset($absents[$j][$id]), $A['lu'], $j, $auj, (int) $local->format('G') * 60 + (int) $local->format('i'));
        }
        usort($lignes, static fn ($a, $b) => [$a['debut'], $a['nom']] <=> [$b['debut'], $b['nom']]);
        $etat = $etats[$j] ?? null;
        $n = static fn (array $codes): int => count(array_filter($lignes, static fn ($l) => in_array($l['etat'], $codes, true)));
        $jour = ['date' => $j, 'revision' => $etat['review_reason'] ?? null, 'statut' => !$A['lu'] || $etat === null ? null : (($etat['status'] ?? '') === 'validated' ? 'valide' : 'ouvert'),
            'version' => is_scalar($etat['version'] ?? null) ? (string) $etat['version'] : null,
            'planLu' => $services[$j] !== null, 'prevu' => $services[$j] === null ? null : array_sum(array_column($lignes, 'prevu')), 'pointe' => $A['lu'] ? array_sum(array_column($lignes, 'minutes')) : null,
            'retards' => $A['lu'] ? count(array_filter($lignes, static fn ($l) => $l['retard'] > 0)) : null,
            'aCorriger' => $A['lu'] ? $n(['pas_pointe', 'depart_oublie']) : null, 'enCours' => count(array_filter($lignes, static fn ($l) => $l['reste'] || in_array($l['etat'], ['en_cours', 'a_venir'], true))), 'lignes' => $lignes];
        // The planning must be read too: without it, a missing person would go unseen.
        $jour['validable'] = $droits['valider'] && $jour['statut'] === 'ouvert' && $jour['version'] !== null && $services[$j] !== null && $j <= $auj && $lignes !== []
            && $jour['aCorriger'] === 0 && $jour['enCours'] === 0;
        // Send the shop offsets around this date, including both sides of a clock change.
        $jour['offsets'] = ptgOffsets($j, $A['zone']);
        $out[] = $jour;
    }
    return ['fuseau' => $A['zone']->getName(), 'du' => $jours[0], 'au' => $jours[count($jours) - 1], 'aujourdhui' => $auj, 'lu' => $A['lu'], 'motif' => $A['motif'], 'texte' => $A['texte'],
        'droits' => $droits, 'equipe' => $equipe, 'jours' => $out, 'nonLus' => $nonLus];
}

function ptgOffsets(string $day, \DateTimeZone $zone): array
{
    $midnight = new \DateTimeImmutable($day, $zone);
    return array_map(static fn ($t) => [$t['ts'], $t['offset']],
        $zone->getTransitions($midnight->getTimestamp() - 86400, $midnight->getTimestamp() + 3 * 86400) ?: []);
}

/** Use the session's original shop clock for corrections too. Older APIs only return a period zone. */
function ptgSessionZone(array $session, \DateTimeZone $fallback): \DateTimeZone
{
    $name = $session['attendance_timezone'] ?? null;
    if (!is_string($name) || $name === $fallback->getName()) return $fallback;
    static $known;
    $known ??= array_flip(\DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC));
    return isset($known[$name]) ? new \DateTimeZone($name) : $fallback;
}

/** A clocking of TF Buddy, in the hours of the shop; null when it cannot be read. */
function ptgSession(array $x, \DateTimeZone $zone, \DateTimeImmutable $now): ?array
{
    $shopZone = $zone;
    $zone = ptgSessionZone($x, $shopZone);
    $de = ptgInstant($x['clocked_in_at'] ?? null, $zone); $a = ptgInstant($x['clocked_out_at'] ?? null, $zone);
    if ($de === null || (int) ($x['id'] ?? 0) < 1 || (int) ($x['employee_id'] ?? 0) < 1) { return null; }
    $ouvert = $a === null;
    return ['fuseau' => $zone->getName(), 'offsets' => $zone === $shopZone ? null : ptgOffsets($de->format('Y-m-d'), $zone),
        'id' => (int) $x['id'], 'employe' => (int) $x['employee_id'], 'nom' => trim((string) ($x['employee_name'] ?? '')),
        'date' => ptgDate($x['work_date'] ?? null) ? $x['work_date'] : $de->format('Y-m-d'),
        'de' => $de->format('H:i'), 'a' => $a?->format('H:i'), 'lendemain' => $a !== null && $a->format('Y-m-d') > $de->format('Y-m-d'),
        'entree' => $de->getTimestamp(), 'sortie' => $a?->getTimestamp(),
        'minutes' => $ouvert ? null : intdiv($a->getTimestamp() - $de->getTimestamp(), 60),
        'oublie' => $ouvert && (($x['state'] ?? '') === 'missed_exit' || $now->getTimestamp() - $de->getTimestamp() >= PTG_OUVERT_MAX * 60),
        'retard' => ($x['arrival_status'] ?? '') === 'retard' ? max(0, (int) ($x['late_minutes'] ?? 0)) : 0,
        'horsPlanning' => ($x['arrival_status'] ?? '') === 'hors_planning', 'corrige' => is_array($x['correction'] ?? null),
        'version' => is_scalar($x['version'] ?? null) ? (string) $x['version'] : ''];
}

/** One person of a day; $services null: the planning could not be read. The states that block the validation: `pas_pointe`, `depart_oublie`. */
function ptgLigne(int $id, string $nom, ?array $services, array $sessions, bool $absent, bool $lu, string $jour, string $auj, int $maintenant): array
{
    usort($sessions, static fn ($a, $b) => strcmp($a['de'], $b['de']));
    $plan = $services ?? [];
    // A shift of today that has not begun yet, a second one included.
    $reste = $lu && $jour === $auj && $plan !== [] && $maintenant < $plan[count($plan) - 1]['debut'];
    $finies = array_filter($sessions, static fn ($s) => $s['minutes'] !== null);
    $retard = $sessions === [] ? 0 : max(array_column($sessions, 'retard'));
    $a = static fn (string $k): bool => in_array(true, array_column($sessions, $k), true);
    $etat = match (true) {
        !$lu => null,
        $sessions === [] && $absent => 'absence',
        $sessions === [] => $jour > $auj || ($jour === $auj && $plan !== [] && $maintenant < $plan[0]['debut']) ? 'a_venir' : 'pas_pointe',
        $a('oublie') => 'depart_oublie',
        count($finies) < count($sessions) => 'en_cours',
        $a('corrige') => 'corrige',
        $retard > 0 => 'retard',
        $services === [] || $a('horsPlanning') => 'hors_planning',
        default => 'a_l_heure',
    };
    return ['employe' => $id, 'nom' => $nom, 'debut' => $plan[0]['de'] ?? $sessions[0]['de'] ?? '99:99',
        'services' => array_map(static fn ($s) => ['de' => $s['de'], 'a' => $s['a'], 'lendemain' => $s['lendemain']], $plan),
        'pointages' => array_map(static fn ($s) => array_diff_key($s, ['nom' => 1, 'employe' => 1, 'date' => 1, 'horsPlanning' => 1]), $sessions),
        'prevu' => array_sum(array_map(static fn ($s) => $s['fin'] - $s['debut'], $plan)), 'reste' => $reste, 'minutes' => $finies === [] ? null : array_sum(array_column($finies, 'minutes')), 'complet' => $sessions !== [] && count($finies) === count($sessions),
        'retard' => $retard, 'horsPlanning' => $services === [] || $a('horsPlanning'), 'etat' => $etat];
}

function ptgDate(mixed $d): bool
{
    return is_string($d) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $d, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

function ptgInstant(mixed $t, \DateTimeZone $zone): ?\DateTimeImmutable
{
    if (!is_string($t) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $t)) { return null; }
    try { return (new \DateTimeImmutable($t, new \DateTimeZone('UTC')))->setTimezone($zone); } catch (\Exception) { return null; }
}

/* Writing: the hours typed are those of the shop, TF Buddy receives UTC. The same operation number goes again when the outcome is unknown. */

/** POST /dashboard/equipe/pointages {employe, date, de, a, motif, operation}: a forgotten clocking. */
function wr_pointage_ajouter(): array
{
    [$shop, $b, $non] = ptgCadre('l’ajout du pointage', true);
    if ($non !== null) { return $non; }
    if ($b['employe'] < 1) { return eqpErreur(422, 'personne attendue'); }
    $A = ptgLire($shop, $b['date'], $b['date']);
    if (!$A['lu']) { return ptgIndisponible($A); }
    $h = ptgHeures($b, $A['zone']);
    if (is_string($h)) { return eqpErreur(422, $h); }
    return ptgEcrire('POST', '/shops/' . $shop . '/attendance', ['operation_id' => $b['operation'], 'employee_id' => $b['employe'], 'date' => $b['date']] + $h + ['reason' => $b['motif']], 'l’ajout du pointage');
}

/** PATCH /dashboard/equipe/pointages {id, version, date, de, a, motif, operation}: the hours of a clocking of this shop. */
function wr_pointage_corriger(): array
{
    [$shop, $b, $non] = ptgCadre('la correction', true);
    if ($non !== null) { return $non; }
    $A = ptgLire($shop, $b['date'], $b['date']);
    if (!$A['lu']) { return ptgIndisponible($A); }
    // The number comes from the browser: it must be a clocking of this shop, on this day.
    $avant = array_values(array_filter($A['d']['sessions'], static fn ($s) => is_array($s) && $b['id'] > 0 && (int) ($s['id'] ?? 0) === $b['id']))[0] ?? null;
    if ($avant === null) { return eqpErreur(404, 'Ce pointage n’est plus dans ce jour.', ['motif' => 'attendance_not_found', 'relire' => true]); }
    $h = ptgHeures($b, ptgSessionZone($avant, $A['zone']), $avant);
    if (is_string($h)) { return eqpErreur(422, $h); }
    return ptgEcrire('PATCH', '/attendance/' . $b['id'], ['operation_id' => $b['operation'], 'version' => $b['version']] + $h + ['reason' => $b['motif']], 'la correction');
}

/** POST /dashboard/equipe/pointages/absence {employe, date, operation} */
function wr_pointage_absence(): array
{
    [$shop, $b, $non] = ptgCadre('l’absence');
    if ($non !== null) { return $non; }
    if ($b['employe'] < 1) { return eqpErreur(422, 'personne attendue'); }
    return ptgEcrire('POST', '/shops/' . $shop . '/absences', ['operation_id' => $b['operation'], 'employee_id' => $b['employe'], 'date' => $b['date']], 'l’absence');
}

/** POST /dashboard/equipe/pointages/jour {date, version, statut: valide|ouvert, operation} */
function wr_pointage_jour(): array
{
    [$shop, $b, $non] = ptgCadre('la validation du jour');
    if ($non !== null) { return $non; }
    if (!in_array($b['statut'], ['valide', 'ouvert'], true) || $b['version'] === '') { return eqpErreur(422, 'statut et version attendus'); }
    return ptgEcrire('PUT', '/shops/' . $shop . '/attendance/days/' . $b['date'],
        ['operation_id' => $b['operation'], 'version' => $b['version'], 'status' => $b['statut'] === 'valide' ? 'validated' : 'open'], 'la validation du jour');
}

/** The body of a write, checked: [shop, values, refusal|null]. */
function ptgCadre(string $quoi, bool $heures = false): array
{
    $c = body(); $shop = eqpShop($c);
    $non = eqpBonMagasin($shop, $quoi);
    if ($non !== null) { return [$shop, [], $non]; }
    $t = static fn (string $k): string => is_scalar($c[$k] ?? null) ? trim((string) $c[$k]) : '';
    $b = ['id' => (int) $t('id'), 'employe' => (int) $t('employe'), 'date' => $t('date'), 'de' => $t('de'), 'a' => $t('a'), 'motif' => $t('motif'),
        'version' => $t('version'), 'statut' => $t('statut'), 'operation' => $t('operation')];
    if (!ptgDate($b['date']) || !eqpDansLAn($b['date'])) { return [$shop, $b, eqpErreur(422, 'date : AAAA-MM-JJ, à un an au plus d’aujourd’hui')]; }
    if (!preg_match('/^[A-Za-z0-9_-]{32,64}$/D', $b['operation'])) { return [$shop, $b, eqpErreur(422, 'numéro d’opération attendu')]; }
    if ($heures) {
        foreach (['occurrence_de', 'occurrence_a'] as $key) {
            if (array_key_exists($key, $c) && !in_array($c[$key], ['1', '2'], true)) {
                return [$shop, $b, eqpErreur(422, 'Choisissez le premier ou le deuxième passage.')];
            }
            $b[$key] = $t($key);
        }
    }
    if ($heures && !in_array($b['motif'], PTG_MOTIFS, true)) { return [$shop, $b, eqpErreur(422, 'motif : oubli, panne ou erreur')]; }
    return [$shop, $b, null];
}

/** Chronological candidates for one shop wall minute. Gaps have none, folds have two. */
function ptgInstants(string $local, \DateTimeZone $zone): array
{
    $wall = new \DateTimeImmutable($local, new \DateTimeZone('UTC'));
    $ts = $wall->getTimestamp();
    $changes = $zone->getTransitions($ts - 86400, $ts + 86400);
    $offsets = $changes ? array_column($changes, 'offset') : [$zone->getOffset($wall)];
    $choices = [];
    foreach (array_unique($offsets) as $offset) {
        $candidate = $wall->setTimestamp($ts - $offset)->setTimezone($zone);
        if ($candidate->format('Y-m-d H:i') === $local) { $choices[] = $candidate; }
    }
    sort($choices);
    return $choices;
}

/** Preserve the instant and seconds of untouched fields, including across a repeated hour. */
function ptgHeures(array $b, \DateTimeZone $zone, array $avant = []): array|string
{
    foreach (['de', 'a'] as $k) { if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $b[$k])) { return 'heures : HH:MM'; } }
    $starts = ptgInstants($b['date'] . ' ' . $b['de'], $zone);
    $ends = ptgInstants($b['date'] . ' ' . $b['a'], $zone);
    $fold = $b['a'] < $b['de'] && count($starts) === 2 && count($ends) === 2;
    if ($b['a'] < $b['de'] && !$fold) {
        $tomorrow = (new \DateTimeImmutable($b['date'], $zone))->modify('+1 day');
        $ends = ptgInstants($tomorrow->format('Y-m-d') . ' ' . $b['a'], $zone);
    }
    foreach (['de' => $starts, 'a' => $ends] as $k => $choices) {
        if (!$choices) { return 'Cette heure n’existe pas le jour du changement d’heure.'; }
        $original = ptgInstant($avant[$k === 'de' ? 'clocked_in_at' : 'clocked_out_at'] ?? null, $zone);
        $choice = $b['occurrence_' . $k] ?? '';
        if ($choice !== '' && (count($choices) !== 2 || !in_array($choice, ['1', '2'], true))) {
            return 'Vérifiez le choix de l’heure de passage.';
        }
        $index = $fold && $k === 'de' ? 0 : count($choices) - 1;
        if ($original && $original->format('Y-m-d H') === $choices[0]->format('Y-m-d H')) {
            foreach ($choices as $i => $time) {
                if ($time->getOffset() === $original->getOffset()) { $index = $i; }
            }
        }
        $selected = $choices[$choice === '' ? $index : (int)$choice - 1];
        $$k = $original && $original->format('Y-m-d H:i P') === $selected->format('Y-m-d H:i P') ? $original : $selected;
    }
    $seconds = $a->getTimestamp() - $de->getTimestamp();
    if ($seconds <= 0) { return 'Le départ doit suivre l’arrivée.'; }
    if ($seconds > PTG_NUIT_MAX * 60) { return 'Un pointage ne peut pas dépasser 16 heures.'; }
    if ($a->getTimestamp() > time()) { return 'Cette heure n’est pas encore passée.'; }
    $utc = static fn (\DateTimeImmutable $t): string => $t->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    return ['clocked_in_at' => $utc($de), 'clocked_out_at' => $utc($a)];
}

function ptgIndisponible(array $A): array { return eqpErreur($A['motif'] === 'refus' ? 403 : 503, (string) $A['texte'], ['motif' => $A['motif'], 'incertain' => $A['motif'] === 'panne']); }

function ptgEcrire(string $method, string $path, array $body, string $quoi): array
{
    $r = eqpEcrire($method, $path, $body);
    if (eqpEcrit($r)) { return ['ok' => true]; }
    $dit = is_array($r['data']) && is_string($r['data']['error'] ?? null) ? $r['data']['error'] : '';
    // « relire »: the day on the screen is no longer the one of TF Buddy.
    $connu = [
        'state_changed' => ['Ce jour a changé entre-temps. Vérifiez, puis recommencez.', true], 'day_validated' => ['Ce jour est déjà validé.', true],
        'day_incomplete' => ['Il reste un pointage à corriger.', true], 'attendance_not_found' => ['Ce pointage n’existe plus.', true],
        'attendance_exists' => ['Cette personne a pointé entre-temps.', true], 'absence_exists' => ['Cette absence est déjà notée.', true],
        'attendance_overlap' => ['Ces heures chevauchent un autre pointage de cette personne.', false], 'invalid_hours' => ['TF Buddy refuse ces heures.', false],
        'employee_not_in_shop' => str_ends_with($path, '/absences')
            ? ['Cette personne n’est pas prévue dans ce magasin ce jour-là. Vérifiez le planning.', true]
            : ['Cette personne n’est pas de ce magasin.', false],
        'operation_conflict' => ['Cette opération a déjà servi. Recommencez.', true],
    ][$dit] ?? null;
    if ($connu !== null && $r['code'] >= 400 && $r['code'] < 500) { return eqpErreur($r['code'], $connu[0], ['motif' => $dit, 'relire' => $connu[1]]); }
    if ($r['code'] === 404 && !is_array($r['data'])) { return eqpErreur(503, 'TF Buddy ne permet pas encore ' . $quoi . ' depuis le Panel.', ['motif' => 'absent']); }
    // A failure without words, or cut by a gateway, may come after the write was kept.
    if ($r['code'] >= 500 && $dit === '') { $r['incertain'] = true; }
    return eqpEchec($r, $quoi, [403, 404, 409, 422, 503]);
}
