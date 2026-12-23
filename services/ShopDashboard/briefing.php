<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The Monday briefing: one A4 page for the team about the week just closed. The rules are in briefing_rules.php.
 *
 * Each part says why it is missing (`indispo`, `raison`), or that the Panel does not have it yet (`construction`);
 * the others are shown. Never an amount in euros for a seller, never the name of another shop.
 */

function brfMissing(string $why): array { return ['indispo' => true, 'raison' => $why]; }
function brfNotYet(string $why): array { return ['indispo' => true, 'construction' => true, 'raison' => $why]; }

/** An address of the figures, asked with other parameters; the HTTP code of this answer stays as it was. */
function brfAsk(array $get, callable $read): array
{
    [$kept, $code] = [$_GET, http_response_code()];
    $_GET = $get;
    try { return $read(ShopDashboard::shop()); } finally { $_GET = $kept; if (is_int($code)) { http_response_code($code); } }
}

/** The eight weeks up to the week of the briefing, each with its year earlier; or the missing part. */
function brfVentes(array $week): array
{
    $r = brfAsk(['vue' => 'semaine', 'date' => $week['du'], 'n' => 8], ep_ventes_semaines(...));
    $weeks = array_map(static fn (array $w): array => ['n1' => ($w['n1']['ca'] ?? null) === null ? null : $w['n1']] + $w, $r['semaines'] ?? []);
    $last = end($weeks);
    if (!is_array($last) || $last['du'] !== $week['du'] || $last['ca'] === null) { return brfMissing('TF Buddy ne rend pas les ventes de la semaine'); }
    // A week TF Buddy did not give would draw a fall to zero: the curve starts after it.
    foreach (array_reverse($weeks, true) as $i => $w) { if ($w['ca'] === null) { $weeks = array_slice($weeks, $i + 1); break; } }
    return ['periodes' => $weeks, 'n1Motif' => $r['n1Motif'] ?? null];
}

/** The target of a week: the sum of its days; a month without a target leaves the whole week « à fixer ». [amount, reason] */
function brfObjectifSemaine(int $shop, string $monday): array
{
    $r = resObjectifsJours($shop, daysBetween($monday, dayPlus($monday, 6))); $months = [];
    foreach ($r['jours'] as $d => $v) { $months[substr($d, 0, 7)][] = $v; }
    $without = array_keys(array_filter($months, static fn (array $v): bool => array_filter($v, static fn ($x) => $x !== null) === []));
    if (count($without) === count($months)) { return [null, $r['motif'] ?? 'objectif à fixer']; }
    if ($without !== []) { return [null, 'objectif à fixer (celui de ' . implode(' et ', array_map(static fn (string $m): string => BRF_MOIS[(int) substr($m, 5)], $without)) . ' manque)']; }
    return [round((float) array_sum($r['jours']), 2), null];
}

/** What was thrown away in the week, in % of the takings without VAT: the figure of the page Semaine. */
function brfPoubellesPct(string $monday): ?float
{
    $v = brfAsk(['vue' => 'semaine', 'date' => $monday], ep_exploitation_periode(...))['magasins'][0]['invendusPct'] ?? null;
    return is_numeric($v) ? (float) $v : null;
}

/** The target of the week and of the next one, the takings against a year earlier, the waste. */
function brfPartieChiffres(int $shop, array $week, array $sales): array
{
    $last = end($sales['periodes']); $ca = (float) $last['ca']; $before = $last['n1']['ca'] ?? null;
    [$target, $why] = brfObjectifSemaine($shop, $week['du']);
    [$next, $whyNext] = brfObjectifSemaine($shop, $week['suivante']['du']);
    $waste = brfPoubellesPct($week['du']); $wasteBefore = $waste === null ? null : brfPoubellesPct(dayPlus($week['du'], -7));
    $thrown = wasteSummary(wasteLines($shop, ['w' => [$week['du'], $week['au']]])['w'] ?? null)['produits'] ?? [];
    usort($thrown, static fn (array $a, array $b): int => $b['pieces'] <=> $a['pieces']);
    $reasons = array_filter(['objectif' => $why, 'objectifSuivant' => $whyNext, 'poubelles' => $waste === null ? 'TF Buddy ne rend pas les invendus de la semaine' : null]);
    return ['objectifPct' => $target > 0 ? round(100 * $ca / $target, 1) : null, 'objectifRealise' => round($ca, 2), 'objectifCible' => $target, 'objectifSuivant' => $next,
        'caN1Pct' => $before > 0 ? round(100 * ($ca - $before) / $before, 1) : null, 'poubellesPct' => $waste === null ? null : round($waste, 1),
        'poubellesEcart' => $waste === null || $wasteBefore === null ? null : round($waste - $wasteBefore, 1),
        'poubellesTop' => array_map(static fn (array $x): array => ['nom' => $x['nom'], 'pieces' => $x['pieces']], array_slice($thrown, 0, 3))] + ($reasons !== [] ? ['raisons' => $reasons] : []);
}

/**
 * The lines of the tickets of each day, by seller: day => [seller => [tickets, lines, [product => takings without VAT]]].
 * `$without` becomes true when TF Buddy gives the tickets but not their lines.
 */
function daySellerLines(int $shop, array $days, ?bool &$without = null): array
{
    $without = false;
    return dailyValues('seller_lines', $shop, $days, static fn (string $d): string => '/shops/' . $shop . '/transactions?date=' . $d . '&include=products',
        static function (array $answer) use (&$without): ?array {
            $out = [];
            foreach (analyseListe($answer) as $t) {
                if (!is_array($t)) { continue; }
                if (!is_array($t['products'] ?? null)) { $without = true; return null; }
                $e = (int) ($t['id_employee'] ?? 0); $out[$e] ??= [0, 0, []];
                $out[$e][0]++; $out[$e][1] += count($t['products']);
                foreach ($t['products'] as $l) {
                    if (!is_array($l) || !is_numeric($l['total_gross_value_after_discount'] ?? null)) { continue; }
                    $gross = (float) $l['total_gross_value_after_discount']; $tax = $l['total_tax_value_after_discount'] ?? null;
                    $id = (int) ($l['id_product'] ?? 0); $net = is_numeric($tax) ? $gross - (float) $tax : $gross / 1.06;
                    $out[$e][2][$id] = round(($out[$e][2][$id] ?? 0.0) + $net, 4);
                }
            }
            return $out;
        });
}

/** The material cost of a product for one euro sold without VAT; a product whose recipe has no known cost is left out. */
function costShares(array $products): array
{
    $out = [];
    foreach ($products as $id => $x) { if (isset($x[7]) && ($net = lineNet($x, null)) > 0) { $out[$id] = (float) $x[7] / $net; } }
    return $out;
}

/** The days of a week as the rules of the sellers read them, their sum for the shop, and the days TF Buddy did not give. */
function brfReleve(array $lines, array $days, array $shares): array
{
    $J = []; $s = ['t' => 0, 'l' => 0, 'vCH' => 0.0, 'cC' => 0.0, 'par' => []]; $missing = 0;
    foreach ($days as $d) {
        if (!isset($lines[$d])) { $missing++; continue; }
        foreach ($lines[$d] as $e => [$tickets, $n, $sold]) {
            $known = array_intersect_key($sold, $shares); $cost = 0.0;
            foreach ($known as $id => $net) { $cost += $net * $shares[$id]; }
            $x = ['t' => $tickets, 'l' => $n, 'vCH' => (float) array_sum($known), 'cC' => $cost];
            foreach ($x as $k => $v) { $s[$k] += $v; }
            $s['par'][$e] = true;
            if ($e > 0) { $J[$d][$e] = $x; }
        }
    }
    return [$J, $s, $missing];
}

function brfMarge(array $s): ?float { return $s['vCH'] > 0 ? round(100 * ($s['vCH'] - $s['cC']) / $s['vCH'], 1) : null; }

/** 3. The sellers: first name, lines per ticket and margin in %. */
function brfPartieVendeuses(int $shop, array $week, array $sales): array
{
    $days = daysBetween($week['du'], $week['au']); $prior = daysBetween(dayPlus($week['du'], -7), dayPlus($week['du'], -1));
    $lines = daySellerLines($shop, [...$prior, ...$days], $without);
    if ($without) { return brfNotYet('TF Buddy ne donne pas encore les lignes de chaque ticket : les articles et la marge par vendeuse viendront ensuite.'); }
    [$J, $s, $missing] = brfReleve($lines, $days, costShares($sales['w'] ?? []));
    if ($missing === count($days)) { return brfMissing('TF Buddy ne rend pas les tickets de la semaine'); }
    [, $b, $missingBefore] = brfReleve($lines, $prior, costShares($sales['b'] ?? []));
    $team = invOperateurs($shop); $names = [];
    foreach (array_keys($s['par']) as $id) {
        // « Bienvenue ! » only when the week before was read whole: a day not read does not make somebody new.
        $names[$id] = ['prenom' => brfPrenomDe((string) ($team[(string) $id] ?? ''), (int) $id), 'nouvelle' => $missingBefore === 0 && empty($b['par'][$id])];
    }
    $margin = brfMarge($s); $marginBefore = brfMarge($b);
    $perTicket = $s['t'] > 0 ? round($s['l'] / $s['t'], 2) : null; $perTicketBefore = $b['t'] > 0 ? round($b['l'] / $b['t'], 2) : null;
    // No target of lines per ticket in TF Buddy: the week before stands in for it.
    return ['reponse' => $perTicketBefore === null ? null : brfReponseVendeuses($perTicket, $perTicketBefore, $margin, $marginBefore), 'objectif' => null,
        'margeMagasin' => $margin, 'margeAvant' => $marginBefore, 'articles' => $perTicket, 'articlesAvant' => $perTicketBefore,
        'lignes' => array_map(static fn (array $l): array => array_intersect_key($l, array_flip(['prenom', 'articles', 'marge', 'mot', 'ton'])), brfVendeuses($J, $names, null, $margin))]
        + ($missing > 0 ? ['joursManquants' => $missing, 'partiel' => true] : []);
}

/** The products with the best margin, two for each family. */
function brfPartieAPousser(?array $products): array
{
    if ($products === null) { return brfMissing('TF Buddy ne rend pas les ventes par produit de la semaine'); }
    $groups = [];
    foreach ($products as $x) {
        $g = ($x[6] ?? '') !== '' ? $x[6] : ($x[1] !== '' ? $x[1] : 'Autres'); $net = lineNet($x, null);
        $groups[$g] ??= ['groupe' => $g, 'produits' => []];
        $groups[$g]['produits'][] = ['nom' => $x[0], 'vH' => $net] + (isset($x[7]) ? ['mH' => $net - $x[7]] : []);
    }
    $out = [];
    foreach (brfTopMarge(array_values($groups), 2) as $family => $best) { $out[] = ['famille' => (string) $family, 'produits' => $best]; }
    return ['familles' => $out];
}

/** The word of the week, from the parts that could be read. */
function brfPartieMot(array $traffic, array $figures, array $sellers): array
{
    $top = null;
    foreach ($sellers['lignes'] ?? [] as $l) { if ($l['mot'] === 'Top de la semaine' && $l['prenom'] !== BRF_SANS_NOM) { $top = $l; } }
    return brfMot(['trafic' => $traffic['reponse'] ?? null, 'clients' => null, 'objectifPct' => $figures['objectifPct'] ?? null, 'top' => $top,
        'objectifSuivant' => $figures['objectifSuivant'] ?? null]);
}

/** GET /dashboard/briefing?date=: the closed week that contains the date, the last one by default, twelve weeks back at most. */
function ep_briefing(int $shop): array
{
    $today = date('Y-m-d'); $allowed = brfSemainesPermises($today);
    $monday = brfSemaine(askedDay(), $today)['du'];
    if (!in_array($monday, $allowed, true)) { $monday = (string) end($allowed); }
    $week = brfSemaine($monday, $today);
    $sales = brfVentes($week);
    $products = productSales($shop, ['w' => [$week['du'], $week['au']], 'b' => [dayPlus($week['du'], -7), dayPlus($week['du'], -1)]]);
    $figures = isset($sales['indispo']) ? $sales : brfPartieChiffres($shop, $week, $sales);
    $traffic = isset($sales['indispo']) ? $sales : brfPartieTrafic($sales);
    $sellers = brfPartieVendeuses($shop, $week, $products);
    $push = brfPartieAPousser($products['w'] ?? null);
    if (isset($sales['indispo'], $push['indispo']) && isset($sellers['indispo'])) { return notRead('les ventes de cette semaine'); }
    return ['semaine' => $week, 'permises' => $allowed, 'entete' => ['magasin' => shopName($shop), 'place' => brfNotYet(NO_NETWORK)],
        'mot' => brfPartieMot($traffic, $figures, $sellers), 'chiffres' => $figures, 'trafic' => $traffic,
        'clients' => brfNotYet('TF Buddy ne connaît pas encore la fiche Google de votre magasin.'), 'vendeuses' => $sellers, 'aPousser' => $push,
        'defis' => brfNotYet('Les défis de la semaine s’écriront ici.')];
}
