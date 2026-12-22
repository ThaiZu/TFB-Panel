<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The « Frais » screen: the costs of a month, entered one by one, with the same calls as the previous Panel page.
 *
 * The shop dashboard also keeps, for each cost, whether its amount includes VAT and at which rate. TF Buddy has no place
 * for it yet: these columns are shown as « en construction » and nothing is saved for them.
 * TF Buddy changes a cost by its number alone, so every change first reads the month and checks the cost is the shop's.
 */

function costRoute(string $method, string $path): ?array
{
    if (!str_starts_with($path, '/dashboard/frais/')) { return null; }
    return match ($method . ' ' . substr($path, 17)) {
        'GET mois' => costMonth(),
        'POST ajout' => costAdd(body()),
        'POST annuler' => costUndo(body()),
        'POST modifier' => costUpdate(body()),
        'POST supprimer' => costDelete(body()),
        'POST copier' => costCopy(body()),
        default => (static function (): array { http_response_code(404); return ['error' => 'route inconnue']; })(),
    };
}

function costPath(string $month): string { return '/shops/' . ShopDashboard::shop() . '/costs?period=' . $month; }
function costError(int $code, string $text, array $more = []): array { http_response_code($code); return ['ok' => false, 'error' => $text] + $more; }

/** The costs of the shop for one month; null when TF Buddy does not answer. */
function costRead(string $month): ?array
{
    [$d] = tfaLire(costPath($month), 20);
    return $d === null ? null : phListeDuMagasin($d, ShopDashboard::shop());
}

function costAmount(array $x): ?float
{
    foreach (PH_CLES_MONTANT as $key) { if (isset($x[$key]) && is_numeric($x[$key])) { return (float) $x[$key]; } }
    return null;
}

function costTypes(): array { return phTypesLus(tfaLire('/costs', 20)[0]); }

/** GET /dashboard/frais/mois?mois=AAAA-MM */
function costMonth(): array
{
    $month = phMoisDemande($_GET['mois'] ?? null);
    $answer = ['mois' => $month, 'moisMax' => phMoisMax(), 'types' => costTypes()];
    $list = costRead($month);
    if ($list === null) { return $answer + ['lu' => false]; }
    $detail = [];
    foreach ($list as $x) {
        $amount = costAmount($x);
        $id = is_numeric($x['id'] ?? null) ? (int) $x['id'] : 0;
        if ($amount === null || $id <= 0) { continue; }
        $detail[] = ['id' => $id, 'type' => is_numeric($x['id_cost'] ?? null) ? (int) $x['id_cost'] : null, 'typeNom' => phTxt($x['cost_name'] ?? '', 120),
            'date' => is_string($x['date'] ?? null) ? achDate(substr($x['date'], 0, 10)) : null, 'montant' => round($amount, 2), 'description' => phTxt($x['description'] ?? '')];
    }
    usort($detail, static fn (array $a, array $b): int => [(string) $a['date'], $a['id']] <=> [(string) $b['date'], $b['id']]);
    $lines = phLignesPanel($list);
    usort($lines, static fn (array $a, array $b): int => $b['montant'] <=> $a['montant']);
    return $answer + ['lu' => true, 'detail' => $detail, 'lignes' => $lines, 'saisi' => round(array_sum(array_column($detail, 'montant')), 2)];
}

/** The cost read again in its month: [cost, null] or [null, refusal]. */
function costFind(mixed $id, mixed $month): array
{
    $id = is_numeric($id) ? (int) $id : 0;
    $month = phMoisCorps($month);
    if ($id <= 0 || $month === null) { return [null, costError(400, 'Ce frais ou son mois manque.')]; }
    $list = costRead($month);
    if ($list === null) { return [null, costError(502, 'TF Buddy ne rend pas les frais de ' . phMoisLib($month) . ' : rien n’est changé. Relisez.')]; }
    $cost = phLigneDe($list, $id);
    return $cost !== null ? [$cost, null]
        : [null, costError(404, 'Ce frais n’est plus dans ' . phMoisLib($month) . ' chez TF Buddy : relisez le mois.', ['relire' => true])];
}

/** One write: null when done; the refusal, or « uncertain » without an answer, otherwise. */
function costSend(string $method, string $path, ?array $body, string $what, int $timeout = 30): ?array
{
    $w = tfaMagasin($method, $path, $body, $timeout);
    if ($w['code'] === 0) { return phIncertain(); }
    return tfaOk($w) ? null : phEchecTfb($w, $what);
}

/** @return array{0: ?string, 1: ?float} the reason to refuse, the amount */
function costCheck(mixed $amount, string $text, ?int $type, int $max): array
{
    if (!is_numeric($amount) || (float) $amount <= 0 || (float) $amount > PH_MONTANT_MAX) { return ['Le montant : un nombre positif.', null]; }
    if (mb_strlen($text) > $max || $text !== strip_tags($text)) { return ['Le texte : ' . $max . ' caractères au plus.', null]; }
    $types = costTypes();
    if ($types !== [] && !in_array((string) $type, array_column($types, 'id'), true)) { return ['Choisissez le type de frais.', null]; }
    return [null, round((float) $amount, 2)];
}

function costUpdate(array $b): array
{
    $date = achDate($b['date'] ?? null);
    $text = achTxt(preg_replace('/\s+/u', ' ', achTxt($b['description'] ?? '', 1000)), 1000);
    $type = is_numeric($b['type'] ?? null) ? (int) $b['type'] : null;
    if ($type === null) { return costError(422, 'Choisissez le type de frais.'); }
    if ($date === null || substr($date, 0, 7) < '2020-01' || substr($date, 0, 7) > phMoisMax()) {
        return costError(422, 'La date : un jour du 01/01/2020 au 31/12/' . substr(phMoisMax(), 0, 4) . '.');
    }
    [$why, $amount] = costCheck($b['montant'] ?? null, $text, $type, PH_DESC_MAX);
    if ($why !== null) { return costError(422, $why); }
    [$cost, $refusal] = costFind($b['id'] ?? null, $b['mois'] ?? null);
    if ($cost === null) { return $refusal; }
    $failure = costSend('PATCH', '/shops/costs/' . (int) $cost['id'], ['id_cost' => $type, 'date' => $date, 'amount' => $amount, 'description' => $text], 'la modification du frais');
    if ($failure !== null) { return $failure; }
    $moved = substr($date, 0, 7) !== $b['mois'];
    return ['ok' => true, 'mois' => array_values(array_unique([$b['mois'], substr($date, 0, 7)])),
        'texte' => 'Frais modifié dans TF Buddy' . ($moved ? ' ; il passe en ' . phMoisLib(substr($date, 0, 7)) : '') . '.'];
}

function costDelete(array $b): array
{
    [$cost, $refusal] = costFind($b['id'] ?? null, $b['mois'] ?? null);
    if ($cost === null) { return $refusal; }
    return costSend('DELETE', '/shops/costs/' . (int) $cost['id'], null, 'la suppression du frais')
        ?? ['ok' => true, 'mois' => [$b['mois']], 'texte' => 'Frais supprimé dans TF Buddy.'];
}

/**
 * TF Buddy empties the month, then copies the month before. « remplace » is the number of costs the screen showed and the
 * confirmation announced: when the month has changed since, nothing is sent.
 */
function costCopy(array $b): array
{
    $month = phMoisCorps($b['mois'] ?? null);
    $shown = $b['remplace'] ?? null;
    if ($month === null || !is_int($shown) || $shown < 0) { return costError(400, 'Le mois ou le nombre de frais lus manque.'); }
    $before = date('Y-m', strtotime($month . '-01 -1 month'));
    $source = costRead($before);
    $target = costRead($month);
    if ($source === null || $target === null) { return costError(502, 'TF Buddy ne rend pas les frais de ' . phMoisLib($source === null ? $before : $month) . ' : rien n’est copié. Relisez.'); }
    if ($source === []) { return costError(422, 'Rien à copier : aucun frais en ' . phMoisLib($before) . '.'); }
    if (count($target) !== $shown) { return costError(409, 'Les frais de ' . phMoisLib($month) . ' ont changé depuis votre lecture : relisez avant de copier.', ['relire' => true]); }
    $failure = costSend('POST', '/shops/' . ShopDashboard::shop() . '/costs/copy', ['target_period' => $month], 'la copie des frais', 45);
    if ($failure !== null) { return $failure; }
    $n = count($source);
    return ['ok' => true, 'mois' => [$month], 'texte' => $n . ' frais copié' . ($n > 1 ? 's' : '') . ' de ' . phMoisLib($before)
        . ($shown > 0 ? ' ; ' . $shown . ' frais de ' . phMoisLib($month) . ' remplacé' . ($shown > 1 ? 's' : '') : '') . '.'];
}

/**
 * One cost, for one month, until December or for the whole year: one line per month, sent in order and stopped at the
 * first refusal. When TF Buddy already carries the first line over to the next month, the others are not created.
 */
function costAdd(array $b): array
{
    $name = achTxt(preg_replace('/\s+/u', ' ', achTxt($b['nom'] ?? '', 1000)), 1000);
    $type = is_numeric($b['type'] ?? null) ? (int) $b['type'] : null;
    $month = phMoisCorps($b['mois'] ?? null);
    $repeat = $b['repeter'] ?? 'mois';
    $day = $b['jour'] ?? 1;
    if ($name === '') { return costError(422, 'Le libellé manque.'); }
    if ($month === null || abs((int) substr($month, 0, 4) - (int) date('Y')) > 1) { return costError(422, 'Le mois : de l’année passée à l’année prochaine.'); }
    if (!in_array($repeat, PH_REPETER, true)) { return costError(422, 'La répétition est inconnue.'); }
    if (!is_int($day) || $day < 1 || $day > 31) { return costError(422, 'Le jour : de 1 à 31.'); }
    [$why, $amount] = costCheck($b['montant'] ?? null, $name, $type, 120);
    if ($why !== null) { return costError(422, $why); }

    $months = phMoisCibles($month, $repeat);
    $amounts = phMontants($amount, ($b['base'] ?? 'mois') === 'total' ? 'total' : 'mois', count($months));
    if (min($amounts) <= 0) { return costError(422, 'Le montant est trop petit pour être réparti sur ' . count($months) . ' mois.'); }
    $key = $type === null ? null : (string) $type;
    $next = null;
    if (count($months) > 1) {
        $next = costRead($months[1]);
        if ($next === null) { return costError(502, 'TF Buddy ne rend pas les frais de ' . phMoisLib($months[1]) . ' : rien n’est ajouté. Réessayez.'); }
    }
    $already = $next === null ? 0 : phCompterFrais($next, $name, $amounts[0], $key);
    $lines = []; $carried = false; $uncertain = false;
    foreach ($months as $i => $m) {
        $date = $m . '-' . str_pad((string) min($day, (int) date('t', strtotime($m . '-01'))), 2, '0', STR_PAD_LEFT);
        $w = tfaMagasin('POST', '/shops/' . ShopDashboard::shop() . '/costs', ['id_cost' => $type, 'date' => $date, 'amount' => $amounts[$i], 'description' => $name], 30);
        $line = ['mois' => $m, 'montant' => $amounts[$i], 'ok' => tfaOk($w), 'id' => null];
        if ($w['code'] === 0) { $uncertain = true; $lines[] = $line + ['incertain' => true]; break; }
        if (!$line['ok']) {
            if ($i === 0) { return phEchecTfb($w, 'l’ajout du frais'); }
            $lines[] = $line + ['erreur' => phMotifMagasin($w)];
            break;
        }
        $line['id'] = phIdCree($w['corps']);
        $lines[] = $line;
        if ($i === 0 && $next !== null) {
            $after = costRead($months[1]);
            if ($after !== null && phCompterFrais($after, $name, $amounts[0], $key) > $already) { $carried = true; break; }
        }
    }
    $created = array_values(array_filter($lines, static fn (array $x): bool => $x['ok']));
    if ($created === []) { return phIncertain(); }
    // TF Buddy does not always return the number of the line it created: reading the month gives it, to undo the addition.
    $read = tfaParallele(array_combine(array_column($created, 'mois'), array_map(costPath(...), array_column($created, 'mois'))), 20);
    foreach ($lines as $i => $x) {
        if ($x['ok'] && $x['id'] === null) { $lines[$i]['id'] = phIdLigne($read[$x['mois']] ?? null, $name, $x['montant']); }
    }
    return ['ok' => count($created) === count($lines), 'poste' => $name, 'lignes' => $lines, 'crees' => count($created), 'reporte' => $carried, 'incertain' => $uncertain];
}

/** Undo an addition: the lines it created, each checked in its month before it is deleted. */
function costUndo(array $b): array
{
    $lines = is_array($b['lignes'] ?? null) ? array_slice(array_values(array_filter($b['lignes'], 'is_array')), 0, 12) : [];
    if ($lines === []) { return costError(400, 'Aucune ligne à annuler.'); }
    $done = [];
    foreach ($lines as $x) {
        $r = costDelete(['id' => $x['id'] ?? null, 'mois' => $x['mois'] ?? null]);
        if (empty($r['ok'])) { return ['annules' => $done] + $r; }
        $done[] = $x['mois'];
    }
    $n = count($done);
    return ['ok' => true, 'mois' => $done, 'annules' => $done, 'texte' => 'Ajout annulé : ' . $n . ' ligne' . ($n > 1 ? 's supprimées' : ' supprimée') . ' dans TF Buddy.'];
}
