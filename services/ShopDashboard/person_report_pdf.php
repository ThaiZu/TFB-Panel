<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use App\User\Models\EmployeeModel;
use Throwable;

/*
 * The yearly report of a person as a PDF: the figures of the page /employees/{id}/report, on the sheet of the Panel's other documents.
 */

/** Up to this many evaluations in a month stand one by one in the line of the year; more are one average. employee-report.js holds the same. */
const PERSON_REPORT_MARKS = 3;

/** The words of the page and the names of the months, from the language files of the Panel. */
function personReportTexts(string $lang): array
{
    $lang = in_array($lang, ['fr', 'nl', 'en', 'it', 'pl'], true) ? $lang : 'fr';
    $read = static fn (string $file): array => json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/public/resources/lang/page/' . $lang . '/' . $file . '.json'), true, 8, JSON_THROW_ON_ERROR);
    $messages = $read('messages');
    return ['code' => $lang, 'mois' => explode(',', $messages['months_full']), 'court' => explode(',', $messages['months_short'])] + $read('employee');
}

/**
 * Writes the report of a year and ends the request; returns the error to show when it cannot.
 * A month that cannot be read is said on the sheet, never counted as zero.
 */
function sendPersonReport(int $shop, EmployeeModel $employee, int $year, string $lang): array
{
    $id = (int) $employee->getId(); $yesterday = dayPlus(date('Y-m-d'), -1); $last = (int) substr($yesterday, 0, 4);
    if ($year < $last - 4 || $year > $last) { return eqpErreur(422, 'année hors du rapport'); }
    // The page has read the year before it offers the PDF; without it, each day is read here.
    @set_time_limit(180);
    [, , $team, $error] = personReportTeam($shop, $id);
    if ($error !== null) { return $error; }
    $months = [];
    for ($m = 1; $m <= 12; $m++) { $month = sprintf('%d-%02d', $year, $m); if ($month . '-01' <= $yesterday) { $months[] = $month; } }
    try {
        $T = personReportTexts($lang); $seller = dmMagasin($shop);
        $html = personReportSheet($employee, $year, min($year . '-12-31', $yesterday), personReportMonths($shop, $id, $team, $months), personReportRecord($id, $team), $seller['nom'] ?? '', $T);
        $name = trim($employee->getSurname() . ' ' . $employee->getName());
        $pdf = sheetPdf($html, implode(' · ', array_filter([$seller['nom'] ?? '', $name, dmDate(date('Y-m-d'))])), $T['report_page'], offerLogo($shop));
    } catch (Throwable $e) {
        error_log('Person report PDF: ' . $e->getMessage());
        return eqpErreur(502, 'le PDF ne s’écrit pas');
    }
    sendFile($pdf, 'application/pdf', dmFichier($T['report'], $name, (string) $year) . '.pdf');
}

/** Sums of several months: the divisions come after, so that a quiet month does not weigh like a busy one. */
function personReportSum(array $rows): array
{
    $sum = array_fill_keys(['minutes', 'services', 'ca', 'tickets', 'caHeures', 'minutesVente'], 0);
    foreach ($rows as $row) { foreach ($sum as $k => $v) { $sum[$k] = $v + ($row[$k] ?? 0); } }
    return $sum;
}

/** The average of the ratings given; null without any. */
function personReportRating(array $notes): ?float
{
    $given = array_values(array_filter(array_column($notes, 'note'), 'is_int'));
    return $given === [] ? null : array_sum($given) / count($given);
}

/** The sheet. $months from personReportMonths(), $record from personReportRecord(), $T from personReportTexts(). */
function personReportSheet(EmployeeModel $e, int $year, string $last, array $months, array $record, string $shop, array $T): string
{
    $fill = static fn (string $text, array $v): string => strtr($text, array_combine(array_map(static fn ($k) => '{' . $k . '}', array_keys($v)), $v));
    $notes = array_values(array_filter($record['evaluations'], static fn (array $n): bool => str_starts_with($n['date'], $year . '-')));
    $role = $e->getFranchiseRole() ?: 'employee';
    $rate = $role !== 'franchisee' && (float) $e->getMoneyPerHour() > 0 ? (float) $e->getMoneyPerHour() : null;
    $total = personReportSum($months); $team = personReportSum(array_column($months, 'equipe'));
    $seller = $months !== [] && max(array_column($months, 'tickets')) >= PERSON_REPORT_SELLER_TICKETS;
    $perHour = static fn (array $x): ?float => $x['minutesVente'] > 0 && $x['caHeures'] > 0 ? $x['caHeures'] / ($x['minutesVente'] / 60) : null;
    $perTicket = static fn (array $x): ?float => $x['tickets'] > 0 ? $x['ca'] / $x['tickets'] : null;
    $cost = static fn (array $x): ?float => $rate !== null && $x['minutes'] > 0 ? $x['minutes'] / 60 * $rate : null;
    $rating = personReportRating($notes);
    $one = static fn (?float $v): string => $v === null ? '—' : number_format($v, 1, ',', "\u{00A0}");
    $against = static function (?float $mine, ?float $theirs, int $dec) use ($T, $fill): string {
        if ($mine === null || $theirs === null) { return ''; }
        $gap = (int) round(($mine / $theirs - 1) * 100);
        return $fill($T['report_vs_team'], ['value' => dmEur($theirs, $dec)]) . ' · ' . ($gap > 0 ? '+' : ($gap < 0 ? '−' : '')) . abs($gap) . "\u{00A0}%";
    };

    // Who: surname, first name, section, then the whole record.
    $who = '<table class="qui" cellpadding="0" cellspacing="0"><tr>';
    foreach ([[$T['surname'], $e->getSurname()], [$T['first_name'], $e->getName()], [$T['report_section'], $e->getWorkstationString()], [$T['status'], $e->isSoftDelete() ? $T['inactive'] : $T['active']]] as [$label, $value]) {
        $who .= '<td><div class="lab">' . dmE($label) . '</div><div class="v">' . dmE($value ?: '—') . '</div></td>';
    }
    $who .= '</tr></table>';
    $positions = array_map(static fn ($p): string => implode(' · ', array_filter([$p->getName(), $p->getLevelName()])), $e->getPositions() ?? []);
    $data = [
        [$T['franchise_role'], $T['franchise_role_' . $role] ?? $role], [$T['employment_type'], $T['employment_type_' . $e->getEmploymentType()] ?? '—'],
        [$T['salary'], $rate === null ? '—' : dmEur($rate) . '/h'], [$T['positions'], implode(', ', $positions) ?: '—'],
        [$T['lang'], strtoupper((string) $e->getLangCode()) ?: '—'], [$T['phone'], $e->getPhoneE164() ?: ($e->getPhone() ?: '—')],
        [$T['login'], $e->getLogin() ?: '—'], [$T['pin'], $e->hasPin() ? $T['report_pin_set'] : $T['report_pin_unset']],
    ];
    $grid = '<table class="fi" cellpadding="0" cellspacing="0">';
    foreach (array_chunk($data, 2) as $pair) {
        $grid .= '<tr>';
        foreach ($pair as [$label, $value]) { $grid .= '<td class="k">' . dmE($label) . '</td><td>' . dmE($value) . '</td>'; }
        $grid .= '</tr>';
    }
    $skills = array_filter(array_map(static fn ($c): string => trim((string) $c->getName()), $e->getCompetencies() ?? []));
    $grid .= '<tr><td class="k">' . dmE($T['competencies_card']) . '</td><td colspan="3">' . dmE(implode(', ', $skills) ?: '—') . '</td></tr></table>';

    // The figures of the year.
    $read = array_filter($months, static fn (array $m): bool => $m['planningLu']) !== [];
    $hours = $read ? dmQ(round($total['minutes'] / 60)) . "\u{00A0}h" : '—';
    $note = [$T['rating'], $rating === null ? '—' : $one($rating) . ' / 5', null, $notes === [] ? '' : $fill($T['report_rated'], ['count' => count($notes)])];
    $tiles = $seller ? [
        [$T['report_sales'], dmEur($total['ca'], 0), null, dmQ((float) $total['tickets']) . ' ' . mb_strtolower($T['report_tickets'])],
        [$T['report_sales_hour'], dmEur($perHour($total), 0), null, $against($perHour($total), $perHour($team), 0)],
        [$T['report_ticket_avg'], dmEur($perTicket($total)), null, $against($perTicket($total), $perTicket($team), 2)],
        [$T['report_hours'], $hours, null, $cost($total) === null ? '' : mb_strtolower($T['report_cost']) . ' ' . dmEur($cost($total), 0)], $note,
    ] : [[$T['report_hours'], $hours], [$T['report_shifts'], $read ? dmQ((float) $total['services']) : '—'], [$T['report_cost'], dmEur($cost($total), 0)], $note];

    // Month by month.
    $columns = [[$T['report_month'], '', null], [$T['report_shifts'], 'num', null], [$T['report_hours'], 'num', null]];
    if ($rate !== null) { $columns[] = [$T['report_cost'], 'num', null]; }
    if ($seller) { foreach (['sales', 'sales_hour', 'tickets', 'ticket_avg'] as $k) { $columns[] = [$T['report_' . $k], 'num', null]; } }
    $columns[] = [$T['rating'], 'num', null];
    $cells = static function (array $x, bool $planned, bool $sold, string|array $unread) use ($rate, $seller, $cost, $perHour, $perTicket): array {
        $out = $planned ? [dmQ((float) $x['services']), number_format($x['minutes'] / 60, 1, ',', "\u{00A0}")] : [$unread, $unread];
        if ($rate !== null) { $out[] = $planned ? dmEur($cost($x), 0) : $unread; }
        if ($seller) { array_push($out, ...($sold ? [dmEur((float) $x['ca'], 0), dmEur($perHour($x), 0), dmQ((float) $x['tickets']), dmEur($perTicket($x))] : [$unread, $unread, $unread, $unread])); }
        return $out;
    };
    $lines = [];
    foreach ($months as $month => $m) {
        $of = array_filter($notes, static fn (array $n): bool => str_starts_with($n['date'], $month));
        $lines[] = [mb_convert_case($T['mois'][(int) substr($month, 5) - 1], MB_CASE_TITLE), ...$cells($m, $m['planningLu'], $m['ventesLues'], ['t' => $T['report_not_read'], 'c' => 'att']), $one(personReportRating($of))];
    }
    $lines[] = ['total' => [$T['report_total'], ...$cells($total, $read, true, '—'), $one($rating)]];
    if ($seller) { $lines[] = [$T['report_team'], '', '', ...($rate !== null ? [''] : []), '', dmEur($perHour($team), 0), '', dmEur($perTicket($team)), '']; }

    $unread = array_sum(array_column($months, 'nonLus')); $outside = array_sum(array_map(static fn (array $m): float => $m['planningLu'] ? $m['ca'] - $m['caHeures'] : 0.0, $months));
    $basis = array_filter([$fill($T['report_basis'], ['date' => dmDate($last)]), $seller ? $T['report_sales_basis'] : '', $rate !== null ? $T['report_cost_basis'] : '',
        $seller && $outside >= 1 ? $fill($T['report_outside'], ['amount' => dmEur($outside, 0)]) : '', $seller && $record['homonyme'] ? $T['report_namesake'] : '',
        $unread > 0 ? $fill($T['report_unread_days'], ['count' => $unread]) . '.' : '']);

    $words = '';
    foreach ($notes as $n) {
        $words .= '<tr><td class="ev-d">' . dmE(dmDate($n['date']) . ($n['de'] !== '' ? ' · ' . $n['de'] : '')) . '</td><td class="ev-n">' . ($n['note'] === null ? '—' : '<b>' . $n['note'] . '</b> / 5') . '</td><td>' . nl2br(dmE($n['mot'])) . '</td><td class="num">' . dmE($n['par'] ?? '') . '</td></tr>';
    }
    $ratings = !$record['lues'] ? '<p class="c-att">' . dmE($T['report_not_read']) . '</p>' : ($notes === [] ? '<p class="c-mut">' . dmE($fill($T['report_no_rating'], ['year' => $year])) . '</p>' : '<table class="t ev" cellpadding="0" cellspacing="0"><tbody>' . $words . '</tbody></table>');

    return dmDoc(['lang' => $T['code'], 'type' => $T['report'] . ' ' . $year, 'titre' => $T['report'] . ' ' . $year . ' · ' . trim($e->getSurname() . ' ' . $e->getName()), 'refs' => $shop,
        // dompdf draws a line of Gotham higher than a browser does.
        'css' => 'body{line-height:1.2}.hd{margin-bottom:12px}.t td{padding:2px 6px}.t th{padding:3px 6px}.t .tot td{padding-top:4px}.pl{margin:-6px 0 12px}.tu{margin-bottom:10px}h2{margin:14px 0 6px}'
            . '.qui{width:100%;table-layout:fixed;margin:0 0 10px}.qui td{vertical-align:top;padding:0 12px 0 0}.qui .v{font-size:15px;font-weight:500;line-height:1.15}'
            . '.fi{width:100%;table-layout:fixed;border-top:1px solid ' . DOC_LINE . ';margin:0 0 4px}.fi td{padding:2px 10px 2px 0;border-bottom:1px solid #f2f2f2;vertical-align:top;width:31%}.fi .k{width:19%;color:' . DOC_MUTED . '}'
            . '.fa{width:100%;table-layout:fixed;margin:0 0 14px;page-break-inside:avoid}.fa td{padding:0;text-align:center;vertical-align:bottom}.fa .ax td{border-top:2px solid ' . DOC_LINE . ';padding-top:4px;vertical-align:top;font-size:8.5px;color:' . DOC_MUTED . '}'
            . '.fa table{margin:0 auto}.fa table td{padding:0 2px 5px}.fa .m{width:14px;height:14px;line-height:12px;border:1px solid;border-radius:3px;font-size:9px;font-weight:500;text-align:center;margin:0 auto}.fa .m.moy{width:20px}.fa .j{font-size:7.5px;color:' . DOC_MUTED . ';padding-bottom:2px}'
            . '.fa .ok{color:' . DOC_GREEN . '}.fa .mid{color:#7A5207}.fa .low{color:' . DOC_RUBY . '}.fa .top{color:' . DOC_GREEN . ';font-size:7.5px;padding-top:1px}'
            . '.ev .ev-d{width:27mm;white-space:nowrap}.ev .ev-n{width:13mm;white-space:nowrap}.ev .num{width:34mm}',
        'corps' => $who . $grid . dmTitre($T['report_line']) . personReportLine($year, $notes, $seller ? $months : [], $T)
            . ($record['lues'] ? '' : '<p class="c-att pl">' . dmE($T['report_ratings'] . ' : ' . $T['report_not_read']) . '</p>')
            . dmTuiles($tiles) . dmTable($columns, $lines) . dmNote(implode(' ', $basis)) . dmTitre($T['report_ratings']) . $ratings]);
}

/** The line of the year: twelve months, the evaluations above them, and the best month of a seller. */
function personReportLine(int $year, array $notes, array $sales, array $T): string
{
    $tone = static fn (float $v): string => $v >= 3.5 ? 'ok' : ($v >= 2.5 ? 'mid' : 'low');
    $best = null; $most = 0.0; $compared = 0;
    foreach ($sales as $month => $m) {
        if ($m['minutesVente'] <= 0 || $m['tickets'] < PERSON_REPORT_SELLER_TICKETS) { continue; }
        $compared++; $v = $m['caHeures'] / $m['minutesVente'];
        if ($v > $most) { $most = $v; $best = $month; }
    }
    $above = $below = '';
    for ($k = 1; $k <= 12; $k++) {
        $month = sprintf('%d-%02d', $year, $k);
        $of = array_reverse(array_values(array_filter($notes, static fn (array $n): bool => str_starts_with($n['date'], $month) && $n['note'] !== null)));
        $marks = array_map(static fn (array $n): array => [(string) $n['note'], (string) (int) substr($n['date'], 8), $tone((float) $n['note']), ''], $of);
        if (count($of) > PERSON_REPORT_MARKS) { $v = personReportRating($of); $marks = [[number_format($v, 1, ',', ''), '× ' . count($of), $tone($v), ' moy']]; }
        $above .= '<td>' . ($marks === [] ? '' : '<table cellpadding="0" cellspacing="0"><tr>' . implode('', array_map(static fn (array $m): string => '<td><div class="j">' . $m[1] . '</div><div class="m ' . $m[2] . $m[3] . '">' . $m[0] . '</div></td>', $marks)) . '</tr></table>') . '</td>';
        $below .= '<td>' . dmE($T['court'][$k - 1]) . ($month === $best && $compared > 1 ? '<div class="top">' . dmE($T['report_best']) . '</div>' : '') . '</td>';
    }
    return '<table class="fa" cellpadding="0" cellspacing="0"><tr>' . $above . '</tr><tr class="ax">' . $below . '</tr></table>';
}
