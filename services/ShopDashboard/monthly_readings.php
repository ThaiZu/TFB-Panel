<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/** A later sale or correction can change an old month. Check the revision even within this lifetime. */
function monthAge(string $month): int
{
    $current = date('Y-m');
    if ($month >= $current) return 60;
    return $month === rptMoisPlus($current, -1) ? 900 : 86400;
}

function reportMonths(string $first, string $last): array
{
    $out = [];
    for ($m = $first; $m <= $last; $m = rptMoisPlus($m, 1)) $out[] = $m;
    return $out;
}

/** Contiguous slices only. A hole in the cache should cost one month, not the whole range. */
function monthSlices(array $months, int $limit): array
{
    $months = array_unique($months);
    sort($months);
    $slices = [];
    $slice = [];
    foreach ($months as $month) {
        if ($slice && (count($slice) >= $limit || rptMoisPlus(end($slice), 1) !== $month)) {
            $slices[] = $slice;
            $slice = [];
        }
        $slice[] = $month;
    }
    if ($slice) $slices[] = $slice;
    return $slices;
}

/**
 * The plan, performance and efficiency requests can start together. Serialize misses per shop and
 * report type, then recheck each month. Empty product lists are valid, transport errors are not.
 */
function sharedMonths(int $shop, string $kind, array $months, array $versions, callable $fetch, ?callable $project = null): array
{
    if (!$months) return [];
    $scope = "monthly-v1|$shop|$kind";
    return ReadingStore::sharedRead($scope, static function () use ($scope, $kind, $months, $versions, $fetch, $project): array {
        $out = [];
        $missing = [];
        foreach ($months as $month) {
            if (!isset($versions[$month])) continue;
            $entry = ReadingStore::get("$scope|$month", monthAge($month));
            if (($entry['revision'] ?? null) === $versions[$month] && is_array($entry['rows'] ?? null)) {
                $out[$month] = $project ? $project($entry['rows']) : $entry['rows'];
            } else {
                $missing[] = $month;
            }
        }
        foreach (monthSlices($missing, $kind === 'products' ? 6 : 24) as $slice) {
            unset($read);
            $read = $fetch($slice);
            foreach ($slice as $month) {
                if (!is_array($read[$month] ?? null)) continue;
                $out[$month] = $project ? $project($read[$month]) : $read[$month];
                ReadingStore::put("$scope|$month", ['revision' => $versions[$month], 'rows' => $read[$month]]);
            }
        }
        ksort($out);
        return $out;
    }, 40);
}

/** Check access and revisions with the current credentials before using even a warm local cache. */
function readReportMonths(int $shop, array $months, ?array &$versions = null, ?array &$failure = null): array
{
    $versions = [];
    $failure = null;
    $read = static function (string $path, int $timeout) use (&$failure): ?array {
        $response = ShopDashboard::api()->getMany(['monthly' => $path], $timeout, 1)['monthly'] ?? [];
        $data = $response['data'] ?? null;
        if (!empty($response['success']) && is_array($data)) return $data;
        $code = (int) ($response['code'] ?? 0);
        $failure = ['code' => $code, 'corps' => $data, 'refus' => pclRefus($code, $data), 'magasinExpire' => $code === 401];
        return null;
    };
    $base = "/shops/$shop/statistics/monthly-summary?";
    foreach (monthSlices($months, 24) as $slice) {
        $path = $base . http_build_query(['projection' => 'revisions', 'months' => implode(',', $slice)]);
        $answer = $read($path, 20);
        foreach ($slice as $m) {
            $token = $answer['months'][$m] ?? null;
            if (is_string($token) && $token !== '') $versions[$m] = $token;
        }
    }
    return sharedMonths($shop, 'summary', $months, $versions, static function (array $slice) use ($base, $read): array {
        $path = $base . http_build_query(['date_from' => $slice[0], 'date_to' => end($slice)]);
        $answer = $read($path, 40);
        return is_array($answer) ? (monthsOfAnswer($answer) ?? []) : [];
    });
}

/** Both cost estimators need the original product rows, but use different VAT and completeness rules. */
function monthProducts(int $shop, array $months, array $versions, string $today, callable $project): array
{
    $ends = [];
    foreach ($months as $month) {
        $ends[$month] = min($today, date('Y-m-t', strtotime($month . '-01')));
        if (isset($versions[$month])) $versions[$month] .= '|' . $ends[$month];
    }
    return sharedMonths($shop, 'products', $months, $versions, static function (array $slice) use ($shop, $ends): array {
        $days = array_map(static fn ($month) => $ends[$month], $slice);
        $path = "/shops/$shop/statistics/sales/product-category-groups?" . http_build_query(['periods' => implode(',', $days)]);
        $answer = tfaParallele(['products' => $path], 60)['products'] ?? null;
        $out = [];
        foreach ($slice as $month) {
            $rows = $answer['months'][$month] ?? null;
            if (is_array($rows) && array_is_list($rows)) $out[$month] = $rows;
        }
        return $out;
    }, $project);
}

/** The live month and its comparator can both end before the last day of the month. */
function yearKpis(int $shop, array $periods): array
{
    if (!$periods) return [];
    $path = "/shops/$shop/statistics/sales/kpis?" . http_build_query(['periods' => implode(',', array_column($periods, 1))]);
    $answer = tfaParallele(['kpis' => $path], 40)['kpis'] ?? null;
    $out = [];
    foreach ($periods as $key => [$from]) {
        $row = $answer['months'][substr($from, 0, 7)] ?? null;
        if (is_array($row) && ($kpi = salesKpis($row)) !== null) $out[$key] = $kpi;
    }
    return $out;
}
