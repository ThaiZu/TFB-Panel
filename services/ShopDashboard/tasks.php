<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The tasks of the day, checklist by checklist, as TF Buddy keeps them: read only.
 *
 * A task that asks for a photo is done with its photo only; the photo is known by the progress of its checklist.
 * The marks and remarks of the consultant are not in TF Buddy: a photo is « handed in », never « waiting for a mark ».
 */

/** The mark from which a photo passes: the scale of the shop dashboard. */
const TASK_PASS_MARK = 4;

/** The rows of an answer, whatever wraps them. */
function taskRows(mixed $answer): array
{
    if (!is_array($answer)) { return []; }
    if (array_is_list($answer)) { return array_values(array_filter($answer, 'is_array')); }
    foreach (['data', 'items', 'tasks', 'results', 'rows', 'checklists'] as $k) {
        if (is_array($answer[$k] ?? null) && ($rows = taskRows($answer[$k])) !== []) { return $rows; }
    }
    return [];
}

function taskHour(mixed $v): ?string { return preg_match('/^\d{2}:\d{2}/', is_string($v) ? $v : '', $m) ? $m[0] : null; }
function taskMoment(mixed $v): ?string { return is_string($v) && $v !== '' ? str_replace('T', ' ', substr($v, 0, 16)) : null; }

/** The tasks of a day; null when TF Buddy does not answer. */
function dayTasks(int $shop, string $day): ?array { return tasksOfDays($shop, [$day])[$day] ?? null; }

/** The same for several days, asked together. @return array<string, array> */
function tasksOfDays(int $shop, array $days): array
{
    return dailyValues('tasks', $shop, $days, static fn (string $d): string => '/consultant/shops/' . $shop . '/tasks?date=' . $d, static function (array $answer): array {
        $out = [];
        foreach (taskRows($answer) as $t) {
            $id = (int) ($t['task_id'] ?? $t['id'] ?? 0);
            if ($id <= 0) { continue; }
            $status = strtoupper(trim((string) ($t['status'] ?? '')));
            $out[] = ['id' => $id, 'nom' => trim((string) ($t['task_name'] ?? $t['name'] ?? '')) ?: 'Tâche ' . $id,
                'faite' => in_array($status, ['DONE', 'COMPLETED'], true) || !empty($t['completed_at']), 'le' => taskMoment($t['completed_at'] ?? null),
                'par' => trim(is_scalar($t['completed_by'] ?? null) ? (string) $t['completed_by'] : '') ?: null,
                'checklist' => trim((string) ($t['checklist_name'] ?? '')) ?: null, 'heure' => taskHour($t['execution_time'] ?? null),
                'obligatoire' => !empty($t['is_mandatory']), 'photo' => !empty($t['requires_photo']), 'note' => trim((string) ($t['note'] ?? '')) ?: null];
        }
        return $out;
    });
}

/** The checklists of a day: [number, name, hour]; null when TF Buddy does not answer. */
function dayChecklists(int $shop, string $day): ?array { return checklistsOfDays($shop, [$day])[$day] ?? null; }

/** The same for several days, asked together. @return array<string, array> */
function checklistsOfDays(int $shop, array $days): array
{
    return dailyValues('checklists', $shop, $days, static fn (string $d): string => '/consultant/shops/' . $shop . '/checklists?date=' . $d, static function (array $answer): array {
        $out = [];
        foreach (taskRows($answer) as $c) {
            $id = (int) ($c['id'] ?? $c['checklist_id'] ?? 0); $name = trim((string) ($c['name'] ?? $c['checklist_name'] ?? ''));
            if ($id > 0) { $out[] = ['id' => $id, 'nom' => $name, 'heure' => taskHour($c['execution_time'] ?? $c['time'] ?? null)]; }
        }
        return $out;
    });
}

/**
 * The photos handed in on a day: [task => [photo, checklist, record]], and whether all of them could be read.
 * Only the checklists where something is done are asked: nothing else can hold a photo.
 *
 * @return array{0: array<int, array{0: int, 1: int, 2: int}>, 1: bool}
 */
function dayTaskPhotos(int $shop, string $day, array $tasks, ?array $lists): array
{
    if ($lists === null) { return [[], false]; }
    $done = implode("\n", array_map(static fn (array $t): string => (string) $t['checklist'], array_filter($tasks, static fn (array $t): bool => $t['faite'])));
    $asked = [];
    foreach ($lists as $c) {
        if ($c['nom'] !== '' && str_contains($done, $c['nom'])) { $asked[$c['id']] = ['/consultant/shops/' . $shop . '/checklists/' . $c['id'] . '/progress?date=' . $day, $day]; }
    }
    $progress = keptReadings('progress', $asked, static function (array $answer): array {
        $out = [];
        foreach (taskRows($answer) as $p) {
            $task = (int) ($p['task_id'] ?? $p['id'] ?? 0); $file = (int) ($p['attachment_id'] ?? 0);
            if ($task > 0 && $file > 0) { $out[] = [$task, $file, (int) ($p['completion_id'] ?? 0)]; }
        }
        return $out;
    });
    $photos = [];
    foreach ($progress as $list => $rows) { foreach ($rows as [$task, $file, $record]) { $photos[$task] ??= [$file, (int) $list, $record]; } }
    return [$photos, count($progress) === count($asked)];
}

/** Whether a task is handed in: yes, no, or null when it is ticked without the photo it asks for. A photo that could not be read is not a missing one. */
function taskHanded(array $task, bool $photo, bool $read): ?bool
{
    if ($photo) { return true; }
    if (!$task['faite']) { return false; }
    return $task['photo'] && $read ? null : true;
}

/**
 * GET /exploitation/semaine-jours?date=: the mandatory tasks and the waste of each day of the week, for the table of the phone.
 * A day to come, and what TF Buddy does not give, stays null.
 */
function ep_exploitation_semaine_jours(int $shop): array
{
    $today = date('Y-m-d'); $week = ptfSemaine(askedDay()); $past = array_values(array_filter($week, static fn (string $d): bool => $d <= $today));
    $waste = wasteLines($shop, array_combine($past, array_map(static fn (string $d): array => [$d, $d], $past)));
    $tasksOf = tasksOfDays($shop, $past); $listsOf = checklistsOfDays($shop, $past); $days = [];
    foreach ($week as $d) {
        $tasks = $tasksOf[$d] ?? null; $checks = null;
        if ($tasks !== null) {
            $asked = array_values(array_filter($tasks, static fn (array $t): bool => $t['obligatoire']));
            [$photos, $read] = $asked === [] ? [[], true] : dayTaskPhotos($shop, $d, $tasks, $listsOf[$d] ?? null);
            $checks = ['total' => count($asked), 'rendus' => 0, 'manquent' => [], 'sansPhotoNoms' => []];
            foreach ($asked as $t) {
                $handed = taskHanded($t, isset($photos[$t['id']]), $read);
                if ($handed) { $checks['rendus']++; } else { $checks[$handed === null ? 'sansPhotoNoms' : 'manquent'][] = $t['nom']; }
            }
            $checks['sansPhoto'] = count($checks['sansPhotoNoms']);
        }
        $lost = wasteSummary($waste[$d] ?? null);
        $days[] = ['date' => $d, 'futur' => $d > $today, 'aujourdhui' => $d === $today, 'controles' => $checks,
            'poubelle' => $lost === null ? null : ['pieces' => $lost['pieces'], 'cout' => $lost['cout']]];
    }
    return ['shop' => (string) $shop, 'du' => $week[0], 'au' => $week[6], 'jours' => $days];
}

/** GET /pwa/tasks?date=: the day of the shop. */
function ep_pwa_tasks(int $shop): array
{
    $day = askedDay(); $tasks = dayTasks($shop, $day);
    if ($tasks === null) { return notRead('les tâches de ce jour'); }
    $lists = dayChecklists($shop, $day);
    [$photos, $read] = dayTaskPhotos($shop, $day, $tasks, $lists);
    $rows = [];
    foreach ($tasks as $t) {
        $photo = isset($photos[$t['id']]);
        // A photo that could not be read is not a missing photo: the task keeps the benefit of the doubt, and the page says it.
        $handed = $photo || ($t['faite'] && $t['photo'] && !$read);
        $rows[] = ['taskId' => (string) $t['id'], 'tache' => $t['nom'], 'note' => null, 'accepte' => null, 'comment' => $t['note'], 'date' => $day,
            'faitLe' => $t['le'], 'faitePar' => $t['par'], 'statut' => $handed ? 'aControler' : ($t['faite'] ? 'sansPhoto' : 'nonRendue'),
            'photo' => $photo, 'photoRequise' => $t['photo'], 'obligatoire' => $t['obligatoire'], 'checklist' => $t['checklist'], 'heure' => $t['heure']];
    }
    return ['date' => $day, 'shops' => [['shopId' => (string) $shop, 'taches' => $rows,
        'checklists' => array_values(array_filter(array_map(static fn (array $c): array => ['nom' => $c['nom'], 'heure' => $c['heure']], $lists ?? []), static fn (array $c): bool => $c['nom'] !== ''))]],
        'repartition' => [], 'seuil' => TASK_PASS_MARK, 'indispo' => false, 'photosLues' => $read, 'api' => ['configure' => true, 'erreur' => null]];
}

/** GET /pwa/tasks/photos?date=: the photos of the day; TF Buddy signs their addresses for twenty minutes. */
function ep_pwa_tasks_photos(int $shop): array
{
    $day = askedDay(); $tasks = dayTasks($shop, $day);
    if ($tasks === null) { return notRead('les photos de ce jour'); }
    [$photos, $read] = dayTaskPhotos($shop, $day, $tasks, dayChecklists($shop, $day));
    $names = array_filter(array_column($tasks, 'checklist', 'id')); $out = [];
    $links = tfaParallele(array_map(static fn (array $p): string => '/attachments/' . $p[0] . '/presigned-url', $photos), 15);
    foreach ($photos as $task => [, $list, $record]) {
        $x = $links[$task] ?? null; $url = is_string($x) ? $x : (is_array($x) ? achObjet($x)['url'] ?? null : null);
        if (!is_string($url) || !str_starts_with($url, 'https://')) { $read = false; continue; }
        $out[] = ['taskId' => (string) $task, 'photo' => $url, 'checklist' => $names[$task] ?? null, 'reperes' => [], 'avis' => null, 'checklistId' => $list, 'completionId' => $record ?: null];
    }
    return ['shopId' => (string) $shop, 'date' => $day, 'photos' => $out, 'checklists' => (object) $names, 'validite' => 1200,
        'api' => ['configure' => true, 'erreur' => $read ? null : 'TF Buddy ne rend pas toutes les photos de ce jour.']];
}

/** GET /dashboard/taches/retard: the reminder of TF Buddy, the tasks whose hour has passed. */
function ep_taches_retard(int $shop): array
{
    [$answer] = tfaLire('/shops/' . $shop . '/task-reminders', 10);
    $o = is_array($answer) ? achObjet($answer) : null;
    if ($o === null || !is_array($o['tasks'] ?? null)) { return notRead('le rappel des tâches en retard'); }
    $zone = new \DateTimeZone('Europe/Brussels'); $now = time(); $late = [];
    foreach ($o['tasks'] as $t) {
        if (!is_array($t) || (int) ($t['task_id'] ?? 0) <= 0 || strtoupper((string) ($t['status'] ?? '')) === 'DONE') { continue; }
        try { $due = (new \DateTimeImmutable((string) ($t['due_at'] ?? 'invalid'), $zone))->setTimezone($zone); } catch (\Exception) { continue; }
        $late[] = ['id' => (int) $t['task_id'], 'nom' => trim((string) ($t['name'] ?? '')) ?: 'Tâche ' . (int) $t['task_id'], 'echeance' => $due->format('Y-m-d H:i'),
            'retard' => max(0, intdiv($now - $due->getTimestamp(), 60))];
    }
    usort($late, static fn (array $a, array $b): int => $b['retard'] <=> $a['retard']);
    return ['magasin' => true, 'n' => count($late), 'taches' => $late];
}

/** The day of the shop, followed; null when the address is not one of these. */
function dayFollowRoute(string $method, string $path): ?array
{
    if ($method !== 'GET') { return null; }
    $s = ShopDashboard::shop();
    return match ($path) {
        '/pwa/tasks' => ep_pwa_tasks($s),
        '/pwa/tasks/photos' => ep_pwa_tasks_photos($s),
        '/dashboard/taches/retard' => ep_taches_retard($s),
        '/dashboard/briefing' => ep_briefing($s),
        default => null,
    };
}
