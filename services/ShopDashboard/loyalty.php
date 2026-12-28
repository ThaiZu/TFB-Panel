<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Loyalty: the clients recognised at the till, sorted by how often they come, and their loyalty cards.
 * The rules are those of the shop dashboard (consultant_BO: marketing/src/fidelite_profils.php, fidelite_cartes.php).
 *
 * A client is recognised when the ticket carries their number. The days already read are kept without any name
 * (dayBaskets); names are read on the spot. The settings of the profiles are not in TF Buddy: they are the usual ones.
 */

const LOYALTY_PROFILES = [
    [1, 'Fanbase', 3, 'semaine', '#8D1D2C'], [2, 'Fidèle', 2, 'semaine', '#B03048'], [3, 'Hebdo', 1, 'semaine', '#B0792A'],
    [4, 'Régulier', 2, 'mois', '#3f7a52'], [5, 'Occasionnel', 1, 'mois', '#1B6FA8'], [6, 'Découverte', 0, 'base', '#9a948b'],
];
const LOYALTY_FAMILIES = ['pain' => 'Pain', 'vienno' => 'Viennoiserie', 'antigaspi' => 'Anti-gaspi', 'tartes' => 'Tartes & fêtes', 'gouter' => 'Goûter', 'sale' => 'Salé'];
const LOYALTY_AXES = ['frequence' => 'Fréquence', 'recence' => 'Récence', 'anciennete' => 'Ancienneté', 'panier' => 'Panier', 'diversite' => 'Diversité', 'comptoir' => 'Comptoir'];
/** The rhythm is read on the last 30 days, a client is remembered for 90. */
const LOYALTY_WINDOW = 30;
const LOYALTY_MEMORY = 90;
/** The basket worth 100 on the « Panier » axis. */
const LOYALTY_FULL_BASKET = 60.0;
/** What a company buys for, by the category of the product, else by its name: the first that fits. */
const COMPANY_NEEDS = ['petitdej' => 'Petit-déjeuner', 'lunch' => 'Lunch', 'plateaux' => 'Plateaux', 'pain' => 'Pain', 'desserts' => 'Desserts', 'boissons' => 'Boissons'];
const COMPANY_NEEDS_WORDS = [
    'plateaux' => '/plateau|plateaux|catering|traiteur|buffet|r[ée]ception|assortiment|zakouski|walking/iu',
    'boissons' => '/boisson|caf[ée]|th[ée]s?\b|\bjus\b|\beaux?\b|soda|limonade|\bvins?\b|bi[èe]re|smoothie/iu',
    'lunch' => '/sandwich|salade|soupe|quiche|wrap|snack|lunch|poke|\bplats?\b|p[âa]tes\b|pizza|croque|bagel|panini|assiette|fromage/iu',
    'petitdej' => '/viennoiserie|croissant|couque|brioche|pain au chocolat|cramique|craquelin|d[ée]jeuner|yaourt|granola/iu',
    'pain' => '/\bpains?\b|boulangerie|pistolet|baguette/iu',
    'desserts' => '/tarte|g[âa]teau|p[âa]tisserie|cookie|cake|brownie|biscuit|merveilleux|financier|mignardise|[ée]clair|dessert|glace|chocolat|macaron|f[êe]te/iu',
];
const LOYALTY_RETURNING_MAX = 60;
/** Days read in one request at most; the page asks again for the rest. */
const BASKET_DAYS_PER_REQUEST = 31;
const LOYALTY_PAGES_MAX = 20;
/** The parts of the day of the bundles: the hour each one ends at. */
const BASKET_SLOTS = ['matin' => 11, 'midi' => 14, 'apres' => 24];

/**
 * The tickets of each day, with their articles, without any name:
 * n = tickets; c = tickets of a recognised private client [id, client, « HH:MM », amount, channel | null, [product => quantity]];
 * b = the same for the tickets of a company, with what each product came to [product => amount];
 * p = pieces of each product by part of the day; l = tickets that carry their articles.
 *
 * @param int $budget days that may be read from TF Buddy now, the latest first
 * @return array{0: array<string, array>, 1: int} the days known, and how many are still to be read
 */
function dayBaskets(int $shop, string $from, string $to, int $budget = BASKET_DAYS_PER_REQUEST): array
{
    $path = static fn (string $d): string => '/shops/' . $shop . '/transactions?date=' . $d . '&include=products';
    $to = min($to, date('Y-m-d')); $out = []; $missing = [];
    foreach (array_reverse(daysBetween($from, $to)) as $d) {
        $kept = ReadingStore::get('baskets-pro|' . $path($d), readingAge($d));
        if ($kept !== null) { $out[$d] = $kept; } else { $missing[] = $d; }
    }
    if ($budget > 0 && $missing !== []) {
        $out += dailyValues('baskets-pro', $shop, array_slice($missing, 0, $budget), $path, basketsOf(...));
    }
    return [$out, count(daysBetween($from, $to)) - count($out)];
}

function basketsOf(array $answer, string $day): array
{
    $out = ['n' => 0, 'l' => 0, 'c' => [], 'b' => [], 'p' => []];
    foreach (analyseListe($answer) as $t) {
        if (!is_array($t) || !preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}):(\d{2})/', (string) ($t['insert_timestamp'] ?? $day . ' 12:00'), $m) || $m[1] !== $day) { continue; }
        $out['n']++;
        $slot = null; foreach (BASKET_SLOTS as $k => $end) { if ((int) $m[2] < $end) { $slot = $k; break; } }
        $articles = []; $amounts = [];
        foreach (is_array($t['products'] ?? null) ? $t['products'] : [] as $p) {
            $id = is_array($p) ? (int) ($p['id_product'] ?? 0) : 0; $q = is_array($p) ? (float) ($p['quantity'] ?? 1) : 0.0;
            if ($id <= 0 || $q <= 0) { continue; }
            $articles[$id] = round(($articles[$id] ?? 0) + $q, 2);
            $amounts[$id] = round(($amounts[$id] ?? 0) + (float) ($p['total_gross_value_after_discount'] ?? 0), 2);
            $out['p'][$slot][$id] = round(($out['p'][$slot][$id] ?? 0) + $q, 2);
        }
        if ($articles !== []) { $out['l']++; }
        $client = (int) ($t['id_client'] ?? 0);
        if ($client <= 0) { continue; }
        $row = [(int) ($t['id'] ?? 0), $client, $m[2] . ':' . $m[3], round((float) ($t['total_gross_amount_after_discount'] ?? $t['total_value_after_discount'] ?? 0), 2),
            basketChannel($t), $articles];
        if (empty($t['is_client_b2b'])) { $out['c'][] = $row; } else { $out['b'][] = [...$row, $amounts]; }
    }
    return $out;
}

/** Where the ticket comes from; null when TF Buddy does not say it. */
function basketChannel(array $t): ?string
{
    if (strtolower((string) ($t['source'] ?? '')) === 'webshop') { return 'webshop'; }
    if ((int) ($t['order_ref'] ?? 0) > 0 || trim((string) ($t['po_hash'] ?? '')) !== '') { return 'commande'; }
    return array_key_exists('source', $t) || array_key_exists('order_ref', $t) || array_key_exists('po_hash', $t) ? 'comptoir' : null;
}

/** The profiles, the most faithful first, each with its condition in words. */
function loyaltyProfiles(): array
{
    $out = [];
    foreach (LOYALTY_PROFILES as [$id, $name, $n, $unit, $colour]) {
        $out[] = ['id' => $id, 'nom' => $name, 'n' => $n, 'unite' => $unit, 'couleur' => $colour, 'actif' => true, 'seuil' => $unit === 'semaine' ? 4 * $n : $n];
    }
    foreach ($out as $i => &$p) {
        $above = $i > 0 ? $out[$i - 1]['seuil'] : null; $range = $above !== null && $above - 1 > $p['seuil'] ? $p['seuil'] . ' à ' . ($above - 1) : (string) $p['seuil'];
        if ($p['unite'] === 'base') { $p['condition'] = 'moins d’1 fois par mois'; $p['equivalent'] = 'moins d’1 passage par mois'; continue; }
        $p['condition'] = $p['unite'] === 'semaine' ? $p['n'] . ' fois par semaine' . ($above === null ? ' ou plus' : '') : $range . ' fois par mois';
        $p['equivalent'] = $above === null ? $p['seuil'] . ' passages par mois ou plus' : $range . ' passage' . ($range === '1' ? '' : 's') . ' par mois';
    }
    return $out;
}

function loyaltyProfileAt(float $rhythm, array $profiles): array
{
    foreach ($profiles as $p) { if ($p['unite'] !== 'base' && $rhythm >= $p['seuil']) { return $p; } }
    return end($profiles);
}

/** The family of a purchase, by the category of the product, else by its name. */
function loyaltyFamily(string $category, string $name): string
{
    $t = trim($category) !== '' ? $category : $name;
    return match (true) {
        (bool) preg_match('/anti.?gaspi/iu', $t) => 'antigaspi',
        (bool) preg_match('/viennoiserie/iu', $t) => 'vienno',
        (bool) preg_match('/pain|boulangerie|pistolet|baguette/iu', $t) => 'pain',
        (bool) preg_match('/quiche|soupe|boisson|sandwich|traiteur|salade|snacking|plat|poke|wrap|assiette|catering|fromage|pâtes|self|vin/iu', $t) => 'sale',
        (bool) preg_match('/pâtisserie individuelle|cookie|cake|brownie|brook|merveilleux|biscuit|financier|mignardise|yaourt|glace/iu', $t) => 'gouter',
        default => 'tartes',
    };
}

/** The products sold in the last ninety days: id => [name, category]. */
function loyaltyProducts(int $shop): array
{
    static $read = [];
    $today = date('Y-m-d');
    return $read[$shop] ??= array_map(static fn (array $x): array => [(string) $x[0], (string) $x[1]],
        productSales($shop, ['q' => [dayPlus($today, -90), dayPlus($today, -1)]], true)['q'] ?? []);
}

/** The recognised clients of these days: visits, tickets, amount, orders, families, articles. */
function loyaltyClients(array $days, array $products): array
{
    ksort($days); $out = [];
    foreach ($days as $day => $d) {
        foreach ($d['c'] as [$id, $client, $hour, $amount, $channel, $articles]) {
            $c = &$out[$client];
            $c ??= ['jours' => [], 'tk' => 0, 'eur' => 0.0, 'cmd' => 0, 'canalLu' => 0, 'fam' => [], 'tickets' => []];
            $c['jours'][$day] = true; $c['tk']++; $c['eur'] += $amount;
            if ($channel !== null) { $c['canalLu']++; if ($channel !== 'comptoir') { $c['cmd']++; } }
            foreach ($articles as $pid => $q) {
                if (!isset($products[$pid])) { continue; }
                $f = loyaltyFamily($products[$pid][1], $products[$pid][0]);
                $c['fam'][$f] = ($c['fam'][$f] ?? 0) + $q;
            }
            $c['tickets'][] = [$id, $day, $hour, $amount, $channel, $articles];
            unset($c);
        }
    }
    return $out;
}

/** The profile of one client and the two radars, from 0 to 100. */
function loyaltyClientProfile(array $c, array $profiles, string $to): array
{
    $days = array_keys($c['jours']); sort($days);
    $since = dayPlus($to, -(LOYALTY_WINDOW - 1));
    $recent = count(array_filter($days, static fn (string $d): bool => $d >= $since));
    $rhythm = $recent * 30 / LOYALTY_WINDOW; $last = end($days);
    $gap = static fn (string $a, string $b): int => (int) round((strtotime($b) - strtotime($a)) / 86400);
    $total = array_sum($c['fam']); $families = [];
    foreach (LOYALTY_FAMILIES as $k => $_) { $families[$k] = $total > 0 ? (int) round(100 * ($c['fam'][$k] ?? 0) / $total) : 0; }
    return ['profil' => loyaltyProfileAt($rhythm, $profiles)['id'], 'rythme' => round($rhythm, 1), 'passagesFenetre' => $recent, 'passages' => count($days),
        'premier' => $days[0], 'dernier' => $last, 'depuis' => $gap($last, $to),
        'radar' => ['frequence' => (int) min(100, round(100 * $rhythm / $profiles[0]['seuil'])),
            'recence' => (int) max(0, round(100 * (1 - $gap($last, $to) / LOYALTY_MEMORY))),
            'anciennete' => (int) min(100, round(100 * $gap($days[0], $last) / (LOYALTY_MEMORY - 1))),
            'panier' => (int) max(0, min(100, round(100 * ($c['eur'] / $c['tk']) / LOYALTY_FULL_BASKET))),
            'diversite' => (int) round(100 * count(array_filter($c['fam'])) / count(LOYALTY_FAMILIES)),
            'comptoir' => $c['canalLu'] > 0 ? (int) round(100 * ($c['canalLu'] - $c['cmd']) / $c['canalLu']) : 0],
        'familles' => $families, 'famLues' => $total > 0];
}

function loyaltyMean(array $rows, string $key): ?array
{
    if ($rows === []) { return null; }
    $sum = [];
    foreach ($rows as $r) { foreach ($r[$key] as $k => $v) { $sum[$k] = ($sum[$k] ?? 0) + $v; } }
    return array_map(static fn ($v): int => (int) round($v / count($rows)), $sum);
}

/** « Prénom N. », from the clients of the shop; the number when the record is not there. */
function loyaltyNames(int $shop, array $ids): array
{
    $list = $ids === [] ? [] : (pclListe($shop, 'b2c') ?? []); $out = [];
    foreach ($ids as $id) { $out[$id] = loyaltyName((string) ($list[$id]['prenom'] ?? ''), (string) ($list[$id]['nomFam'] ?? ''), (int) $id); }
    return $out;
}

function loyaltyName(string $first, string $last, int $id): string
{
    $name = trim(trim($first) . (preg_match('/\p{L}/u', $last) ? ' ' . mb_strtoupper(mb_substr(trim($last), 0, 1)) . '.' : ''));
    return $name !== '' && preg_match('/\p{L}/u', $name) ? $name : 'Client ' . $id;
}

/** GET /fidelite/profils/magasin: the profiles of the shop, their radars, the clients who come back. */
function ep_loyalty_profiles(int $shop): array
{
    $to = date('Y-m-d'); $from = dayPlus($to, -(LOYALTY_MEMORY - 1));
    [$days, $left] = dayBaskets($shop, $from, $to);
    if ($days === []) { return notRead('les tickets du magasin'); }
    $profiles = loyaltyProfiles(); $products = loyaltyProducts($shop); $clients = []; $by = []; $axes = LOYALTY_AXES;
    foreach (loyaltyClients($days, $products) as $id => $c) {
        $x = ['client' => $id, 'tk' => $c['tk'], 'eur' => round($c['eur'], 2), 'cmd' => $c['cmd'], 'canalLu' => $c['canalLu']] + loyaltyClientProfile($c, $profiles, $to);
        $clients[] = $x; $by[$x['profil']][] = $x;
    }
    $channels = array_sum(array_column($clients, 'canalLu')) > 0;
    if (!$channels) { unset($axes['comptoir']); }
    $all = count($clients); $takings = array_sum(array_column($clients, 'eur')) ?: 1; $withFamilies = static fn (array $L): array => array_values(array_filter($L, static fn (array $x): bool => $x['famLues']));
    $rows = [];
    foreach ($profiles as $p) {
        $L = $by[$p['id']] ?? []; $n = count($L); $eur = array_sum(array_column($L, 'eur')); $tk = array_sum(array_column($L, 'tk')); $read = array_sum(array_column($L, 'canalLu'));
        $since = array_column($L, 'depuis'); sort($since);
        $rows[] = $p + ['clients' => $n, 'part' => $all ? round(100 * $n / $all, 1) : 0, 'partCa' => round(100 * $eur / $takings, 1), 'panier' => $tk ? round($eur / $tk, 2) : null,
            'commande' => $read ? (int) round(100 * array_sum(array_column($L, 'cmd')) / $read) : null, 'dernierPassage' => $since ? $since[intdiv($n, 2)] : null,
            'radar' => loyaltyMean($L, 'radar'), 'familles' => loyaltyMean($withFamilies($L), 'familles')];
    }
    $base = end($profiles)['id'];
    $back = array_values(array_filter($clients, static fn (array $x): bool => $x['profil'] !== $base));
    usort($back, static fn (array $a, array $b): int => [$b['rythme'], $b['passages'], $b['eur']] <=> [$a['rythme'], $a['passages'], $a['eur']]);
    $back = array_slice($back, 0, LOYALTY_RETURNING_MAX); $names = loyaltyNames($shop, array_column($back, 'client'));
    foreach ($back as &$x) { $x['nom'] = $names[$x['client']]; }
    unset($x);
    $count = static function (string $since) use ($days): array {
        $n = 0; $known = 0;
        foreach ($days as $d => $x) { if ($d >= $since) { $n += $x['n']; $known += count($x['c']); } }
        return ['tickets' => $n, 'identifies' => $known, 'part' => $n > 0 ? round(100 * $known / $n, 1) : null];
    };
    return ['shop' => (string) $shop, 'du' => $from, 'au' => $to, 'fenetre' => LOYALTY_WINDOW, 'memoire' => LOYALTY_MEMORY, 'axes' => $axes, 'familles' => LOYALTY_FAMILIES,
        'scannes' => $all, 'tickets' => $count($from)['tickets'], 'identifies' => $count($from)['identifies'], 'joursLus' => count($days), 'aLire' => $left,
        'articlesLus' => array_sum(array_column($days, 'l')) > 0 && $products !== [], 'profils' => $rows,
        'moyenne' => $all ? ['radar' => loyaltyMean($clients, 'radar'), 'familles' => loyaltyMean($withFamilies($clients), 'familles')] : null, 'clients' => $back,
        'scan' => ['jour' => isset($days[$to]) ? $count($to) : ['tickets' => 0, 'identifies' => 0, 'part' => null], 'mois' => $count(date('Y-m-01')), 'memoire' => $count($from)]];
}

/** GET /fidelite/profils/tendance?jours=30|90|180: how many clients each profile had, date after date. */
function ep_loyalty_trend(int $shop): array
{
    $span = (int) ($_GET['jours'] ?? 30); $span = in_array($span, [30, 90, 180], true) ? $span : 30;
    $to = date('Y-m-d');
    [$days, $left] = dayBaskets($shop, dayPlus($to, -($span + LOYALTY_MEMORY - 1)), $to);
    if ($days === []) { return notRead('les tickets du magasin'); }
    $visits = [];
    foreach ($days as $d => $x) { foreach (array_unique(array_column($x['c'], 1)) as $c) { $visits[$c][] = $d; } }
    $step = [30 => 1, 90 => 3, 180 => 7][$span]; $dates = [];
    for ($k = $span; $k > 0; $k -= $step) { $dates[] = dayPlus($to, -$k); }
    $dates[] = $to; $profiles = loyaltyProfiles(); $points = [];
    foreach ($dates as $at) {
        $since = dayPlus($at, -(LOYALTY_MEMORY - 1)); $recent = dayPlus($at, -(LOYALTY_WINDOW - 1)); $count = array_fill_keys(array_column($profiles, 'id'), 0); $all = 0;
        foreach ($visits as $L) {
            $seen = array_filter($L, static fn (string $d): bool => $d >= $since && $d <= $at);
            if ($seen === []) { continue; }
            $all++; $count[loyaltyProfileAt(count(array_filter($seen, static fn (string $d): bool => $d >= $recent)) * 30 / LOYALTY_WINDOW, $profiles)['id']]++;
        }
        $points[] = ['date' => $at, 'scannes' => $all, 'parProfil' => $count];
    }
    return ['shop' => (string) $shop, 'jours' => $span, 'pas' => $step, 'aLire' => $left, 'points' => $points];
}

/** The habits of one client: tickets by channel (null when it is not said), by day of the week and part of the day, and the ten first products. */
function loyaltyHabits(array $c, array $products): array
{
    $channels = ['comptoir' => 0, 'commande' => 0, 'webshop' => 0]; $articles = []; $weekday = array_fill(0, 7, 0);
    $moments = ['matin' => 0, 'midi' => 0, 'après-midi' => 0, 'soir' => 0];
    foreach ($c['tickets'] as [, $day, $hour, , $channel, $L]) {
        if ($channel !== null) { $channels[$channel]++; }
        foreach ($L as $pid => $q) { $name = $products[$pid][0] ?? 'Produit ' . $pid; $articles[$name] = ($articles[$name] ?? 0) + $q; }
        $h = (int) $hour; $moments[$h < 11 ? 'matin' : ($h < 14 ? 'midi' : ($h < 18 ? 'après-midi' : 'soir'))]++;
        $weekday[(int) date('N', strtotime($day)) - 1]++;
    }
    arsort($articles);
    return ['parJour' => $weekday, 'moments' => $moments, 'canaux' => $c['canalLu'] > 0 ? $channels : null,
        'articles' => array_slice(array_map(static fn ($k, $v): array => ['nom' => (string) $k, 'q' => round($v, 1)], array_keys($articles), $articles), 0, 10)];
}

/** GET /fidelite/client?client=: what one client bought over 180 days, ticket by ticket. */
function ep_loyalty_client(int $shop): array
{
    $id = (int) (is_scalar($_GET['client'] ?? 0) ? $_GET['client'] ?? 0 : 0);
    if ($id <= 0) { http_response_code(422); return ['error' => 'Client manquant.']; }
    $to = date('Y-m-d');
    [$days, $left] = dayBaskets($shop, dayPlus($to, -179), $to);
    if ($days === []) { return notRead('les tickets du magasin'); }
    $products = loyaltyProducts($shop); $all = loyaltyClients($days, $products); $c = $all[$id] ?? null;
    if ($c === null) { return ['error' => 'aucun ticket rattaché à ce client' . ($left ? ' sur les jours déjà lus' : ' sur 180 jours') . '.', 'aLire' => $left]; }
    $profiles = loyaltyProfiles(); $axes = LOYALTY_AXES;
    if ($c['canalLu'] === 0) { unset($axes['comptoir']); }
    $months = []; $tickets = [];
    foreach ($c['tickets'] as [, $day, $hour, $amount, $channel, $L]) {
        $names = [];
        foreach ($L as $pid => $q) {
            $names[] = ($products[$pid][0] ?? 'Produit ' . $pid) . ' ×' . rtrim(rtrim(number_format((float) $q, 1, ',', ''), '0'), ',');
        }
        $months[substr($day, 0, 7)][$day] = true;
        $tickets[] = ['quand' => $day . ' ' . $hour, 'montant' => $amount, 'commande' => $channel !== null && $channel !== 'comptoir', 'canal' => $channel, 'articles' => $names];
    }
    $first = min(array_keys($c['jours'])); $byMonth = [];
    foreach ($months as $m => $visits) {
        $length = $m === substr($to, 0, 7) ? (int) substr($to, 8, 2) : (int) date('t', strtotime($m . '-01'));
        if ($m === substr($first, 0, 7)) { $length -= (int) substr($first, 8, 2) - 1; }
        $rhythm = count($visits) * 30 / max(1, $length);
        $byMonth[] = ['mois' => $m, 'passages' => count($visits), 'jours' => $length, 'rythme' => round($rhythm, 1), 'profil' => loyaltyProfileAt($rhythm, $profiles)['id']];
    }
    $recent = loyaltyClients(array_filter($days, static fn (string $d): bool => $d >= dayPlus($to, -(LOYALTY_MEMORY - 1)), ARRAY_FILTER_USE_KEY), $products);
    $others = array_map(static fn (array $x): array => loyaltyClientProfile($x, $profiles, $to), array_values($recent));
    return ['shop' => (string) $shop, 'client' => $id, 'nom' => loyaltyNames($shop, [$id])[$id], 'du' => dayPlus($to, -179), 'au' => $to, 'fenetre' => LOYALTY_WINDOW, 'profils' => $profiles,
        'moyenne' => ['radar' => loyaltyMean($others, 'radar'), 'familles' => loyaltyMean(array_values(array_filter($others, static fn (array $x): bool => $x['famLues'])), 'familles')],
        'axes' => $axes, 'famillesLib' => LOYALTY_FAMILIES, 'tk' => $c['tk'], 'eur' => round($c['eur'], 2), 'cmd' => $c['cmd'], 'canalLu' => $c['canalLu'],
        'parMois' => $byMonth, 'tickets' => array_reverse($tickets), 'aLire' => $left] + loyaltyHabits($c, $products) + loyaltyClientProfile($c, $profiles, $to);
}

/* The purchases of the companies */

/** What a product is bought for by a company; null when neither its category nor its name says it. */
function companyNeed(string $category, string $name): ?string
{
    foreach ([$category, $name] as $text) {
        foreach (COMPANY_NEEDS_WORDS as $need => $words) { if ($text !== '' && preg_match($words, $text)) { return $need; } }
    }
    return null;
}

/** The companies of these days: days of purchase, tickets, amount, amount by need (« autre » when it is not known), quantity and amount by product. */
function companyPurchases(array $days, array $products): array
{
    $out = [];
    foreach ($days as $day => $d) {
        foreach ($d['b'] ?? [] as [$id, $client, $hour, $amount, $channel, $articles, $amounts]) {
            $c = &$out[$client];
            $c ??= ['jours' => [], 'tk' => 0, 'eur' => 0.0, 'canalLu' => 0, 'besoins' => [], 'produits' => [], 'tickets' => []];
            $c['jours'][$day] = true; $c['tk']++; $c['eur'] += $amount; $c['canalLu'] += $channel !== null ? 1 : 0;
            foreach ($articles as $pid => $q) {
                [$name, $category] = $products[$pid] ?? ['', '']; $eur = (float) ($amounts[$pid] ?? 0);
                $need = companyNeed($category, $name) ?? 'autre'; $name = $name !== '' ? $name : 'Produit ' . $pid;
                $c['besoins'][$need] = ($c['besoins'][$need] ?? 0) + $eur;
                $c['produits'][$name] = [($c['produits'][$name][0] ?? 0) + $q, ($c['produits'][$name][1] ?? 0) + $eur];
            }
            $c['tickets'][] = [$id, $day, $hour, $amount, $channel, $articles];
            unset($c);
        }
    }
    return $out;
}

/** The share of each need in what the company spent, in %; null when no amount was read. */
function companyShares(array $c): ?array
{
    $total = array_sum($c['besoins']);
    if ($total <= 0) { return null; }
    $out = [];
    foreach ([...array_keys(COMPANY_NEEDS), 'autre'] as $k) { $out[$k] = (int) round(100 * ($c['besoins'][$k] ?? 0) / $total); }
    return $out;
}

/** The place of one value among all, from 0 to 100: 100 when nobody does better. With the mean of the places. */
function companyPlace(array $values, int $id): array
{
    $n = count($values);
    $place = static fn (float $v): float => 100 * ($n - count(array_filter($values, static fn ($x): bool => $x > $v))) / $n;
    return [(int) round($place((float) $values[$id])), (int) round(array_sum(array_map(static fn ($v): float => $place((float) $v), $values)) / $n)];
}

/**
 * GET /dashboard/clients/profil?id=: what one company bought over ninety days, next to the companies of the shop only:
 * the needs in % of the amount, the products, the days, the channels, its place by frequency, order and range.
 * The tickets are read by month: `aLire` days are left, the page asks again.
 */
function ep_company_profile(int $shop): array
{
    $id = (int) (is_scalar($_GET['id'] ?? 0) ? $_GET['id'] ?? 0 : 0);
    if ($id <= 0) { http_response_code(422); return ['error' => 'Client manquant.']; }
    $to = date('Y-m-d');
    [$days, $left] = dayBaskets($shop, dayPlus($to, -(LOYALTY_MEMORY - 1)), $to);
    if ($days === []) { return notRead('les tickets du magasin'); }
    $out = ['client' => $id, 'jours' => LOYALTY_MEMORY, 'aLire' => $left];
    if ($left > 0 && empty($_GET['partiel'])) { return $out; }
    $products = loyaltyProducts($shop); $all = companyPurchases($days, $products); $c = $all[$id] ?? null;
    if ($c === null) { return $out + ['achats' => null]; }
    $shares = array_filter(array_map(companyShares(...), $all)); $habits = loyaltyHabits($c, $products);
    $euros = array_sum(array_column($c['produits'], 1)) > 0; $list = $c['produits'];
    uasort($list, static fn (array $a, array $b): int => $euros ? $b[1] <=> $a[1] : $b[0] <=> $a[0]);
    $last = max(array_keys($c['jours'])); $mean = [];
    foreach (array_keys(COMPANY_NEEDS) as $k) { $mean[$k] = $shares === [] ? 0 : (int) round(array_sum(array_column($shares, $k)) / count($shares)); }
    return $out + ['besoins' => COMPANY_NEEDS, 'entreprises' => count($all), 'achats' => [
        'jours' => count($c['jours']), 'dernier' => $last, 'depuis' => (int) round((strtotime($to) - strtotime($last)) / 86400), 'tickets' => $c['tk'],
        'panier' => round($c['eur'] / $c['tk'], 2), 'panierMoyen' => round(array_sum(array_column($all, 'eur')) / array_sum(array_column($all, 'tk')), 2),
        'parts' => $shares[$id] ?? null, 'partsMoyennes' => $mean, 'parJour' => $habits['parJour'], 'canaux' => $habits['canaux'], 'euros' => $euros,
        'produits' => array_slice(array_map(static fn ($k, array $v): array => ['nom' => (string) $k, 'v' => round($v[$euros ? 1 : 0], 2)], array_keys($list), $list), 0, 10)],
        'places' => ['frequence' => companyPlace(array_map(static fn (array $x): int => count($x['jours']), $all), $id), 'panier' => companyPlace(array_map(static fn (array $x): float => round($x['eur'] / $x['tk'], 2), $all), $id),
            'gamme' => companyPlace(array_map(static fn (array $x): int => count(array_filter(array_diff_key($x['besoins'], ['autre' => 0]))), $all), $id)]];
}

/* The loyalty cards */

/** The period asked by the page: the month, 30 days or the year. */
function loyaltyPeriod(): array
{
    $to = date('Y-m-d');
    return match ($_GET['periode'] ?? '') { '30' => [dayPlus($to, -29), $to, '30'], 'annee' => [date('Y-01-01'), $to, 'annee'], default => [date('Y-m-01'), $to, 'mois'] };
}

/** One card of a client, as the screen shows it. */
function loyaltyCard(array $p): array
{
    $s = $p['global_progress']['stamps'] ?? null; $t = $p['global_progress']['points'] ?? null; $n = static fn (mixed $v): int => is_numeric($v) ? (int) $v : 0;
    return ['id' => $n($p['id'] ?? 0), 'nom' => (string) ($p['name'] ?? ''), 'active' => !empty($p['active']),
        'timbres' => is_array($s) ? ['progres' => $n($s['progress'] ?? 0), 'requis' => $n($s['required'] ?? 0), 'reste' => $n($s['remaining'] ?? 0), 'pretes' => $n($s['ready_rewards'] ?? 0), 'dette' => $n($s['debt'] ?? 0)] : null,
        'points' => is_array($t) ? ['solde' => $n($t['balance'] ?? 0), 'paliers' => array_map(static fn (array $x): array => ['points' => $n($x['points'] ?? 0), 'euros' => round($n($x['voucher_cents'] ?? 0) / 100, 2),
            'atteint' => !empty($x['reached']), 'reste' => $n($x['remaining'] ?? 0)], array_values(array_filter((array) ($t['tiers'] ?? []), 'is_array')))] : null,
        'gagnesIci' => ['timbres' => $n($p['shop_activity']['stamps_earned'] ?? 0), 'points' => $n($p['shop_activity']['points_earned'] ?? 0)]];
}

/** The clients with a card: [records, everything read?]; null when the first page did not come. */
function loyaltyMembers(int $shop, string $from, string $to): ?array
{
    $path = static fn (int $page): string => '/shops/' . $shop . '/loyalty/customers?' . http_build_query(['from' => $from, 'to' => $to, 'page' => $page, 'limit' => 100]);
    [$answer] = tfaLire($path(1));
    $o = is_array($answer) ? achObjet($answer) ?? $answer : null;
    if ($o === null || !is_array($o['items'] ?? null)) { return null; }
    $out = $o['items']; $pages = (int) ceil((int) ($o['pagination']['total'] ?? count($out)) / 100); $asked = [];
    for ($i = 2; $i <= min($pages, LOYALTY_PAGES_MAX); $i++) { $asked[$i] = $path($i); }
    $complete = $pages <= LOYALTY_PAGES_MAX;
    foreach (tfaParallele($asked) as $answer) {
        $x = is_array($answer) ? achObjet($answer) ?? $answer : [];
        if (!is_array($x['items'] ?? null)) { $complete = false; continue; }
        $out = [...$out, ...$x['items']];
    }
    return [array_values(array_filter($out, 'is_array')), $complete];
}

/** What a client bought here on the period. */
function loyaltyActivity(array $c): array
{
    $a = is_array($c['shop_activity'] ?? null) ? $c['shop_activity'] : [];
    return ['achats' => (int) ($a['transactions'] ?? 0), 'montant' => round((float) ($a['gross_sales_before_corrections'] ?? 0), 2), 'dernierAchat' => $a['last_transaction_at'] ?? null,
        'reconnaissances' => (int) ($a['recognitions'] ?? 0), 'derniereReconnaissance' => $a['last_recognition_at'] ?? null];
}

/** Who is a company and who works for one: [type by client, company by client, companies]; the offices give their people too. */
function loyaltyCompanies(int $shop): array
{
    $companies = pclListe($shop, 'b2b'); $people = pclListe($shop, 'b2c'); $offices = []; $officesRead = false;
    $r = pclTf('GET', '/panel/shops/' . $shop . '/offices');
    if ($r['code'] >= 200 && $r['code'] < 300) {
        $officesRead = true;
        foreach (pclItems($r['corps']) as $o) { if (is_array($o)) { $offices[(int) ($o['id'] ?? 0)] = [(int) ($o['id_company_client'] ?? 0), trim((string) ($o['name'] ?? '')), (string) ($o['billing_mode'] ?? '')]; } }
    }
    $type = []; $of = []; $out = [];
    foreach ($companies ?? [] as $id => $c) {
        $type[$id] = 'societe'; $out[$id] = ['id' => $id, 'nom' => $c['nom'], 'ville' => $c['ville'], 'bureaux' => [], 'facturation' => [], 'personnes' => 0];
    }
    foreach ($offices as [$company, $name, $billing]) {
        if (!isset($out[$company])) { continue; }
        if ($name !== '' && !in_array($name, $out[$company]['bureaux'], true)) { $out[$company]['bureaux'][] = $name; }
        $label = ['company' => 'facturé à la société', 'person' => 'chaque personne paie'][$billing] ?? '';
        if ($label !== '' && !in_array($label, $out[$company]['facturation'], true)) { $out[$company]['facturation'][] = $label; }
    }
    foreach ($people ?? [] as $id => $c) {
        $company = $c['societeId'] ?: ($offices[$c['bureauId']][0] ?? 0);
        if (!isset($out[$company]) || isset($type[$id])) { continue; }
        $type[$id] = 'personne'; $of[$id] = $company; $out[$company]['personnes']++;
    }
    return [$type, $of, $out, ['lu' => $companies !== null && $people !== null, 'bureaux' => $officesRead]];
}

/** GET /fidelite/cartes?periode=: the cards of the shop, seen through its clients. */
function ep_loyalty_cards(int $shop): array
{
    [$from, $to, $period] = loyaltyPeriod();
    $read = loyaltyMembers($shop, $from, $to);
    if ($read === null) { return notRead('les cartes de fidélité'); }
    [$type, $of, $companies, $links] = loyaltyCompanies($shop);
    $cards = []; $clients = []; $seen = [];
    foreach ($read[0] as $c) {
        $id = (int) ($c['id'] ?? 0); $L = array_map(loyaltyCard(...), array_values(array_filter((array) ($c['programs'] ?? []), 'is_array')));
        foreach ($L as $p) {
            $x = &$cards[$p['id']];
            $x ??= ['id' => $p['id'], 'nom' => $p['nom'], 'active' => $p['active'], 'clients' => 0, 'actifsIci' => 0, 'pretes' => 0, 'presque' => 0, 'repartition' => [], 'timbresIci' => 0, 'pointsIci' => 0, 'paliers' => []];
            $x['clients']++; $x['timbresIci'] += $p['gagnesIci']['timbres']; $x['pointsIci'] += $p['gagnesIci']['points'];
            if ($p['gagnesIci']['timbres'] + $p['gagnesIci']['points'] > 0) { $x['actifsIci']++; }
            if ($p['timbres'] !== null) {
                $x['requis'] = $p['timbres']['requis']; $x['pretes'] += $p['timbres']['pretes']; $x['presque'] += in_array($p['timbres']['reste'], [1, 2], true) ? 1 : 0;
                $x['repartition'][$p['timbres']['progres']] = ($x['repartition'][$p['timbres']['progres']] ?? 0) + 1;
            }
            if ($p['points'] !== null) { $x['paliers'] = array_map(static fn (array $t): array => ['points' => $t['points'], 'euros' => $t['euros']], $p['points']['paliers']); }
            unset($x);
        }
        $kind = $type[$id] ?? 'particulier'; $company = $kind === 'societe' ? $id : ($of[$id] ?? null);
        if ($company !== null) { $seen[$company] = true; }
        $clients[] = ['id' => $id, 'nom' => $kind === 'societe' ? $companies[$id]['nom'] : loyaltyName((string) ($c['name'] ?? ''), (string) ($c['surname'] ?? ''), $id), 'type' => $kind, 'societe' => $company,
            'actif' => !empty($c['active']), 'bloque' => !empty($c['blocked']), 'cartes' => $L, 'pretes' => array_sum(array_map(static fn (array $p): int => $p['timbres']['pretes'] ?? 0, $L))] + loyaltyActivity($c);
    }
    foreach ($cards as &$x) {
        $n = (int) ($x['requis'] ?? 0);
        $x['repartition'] = $n > 0 && $n <= 60 ? array_map(static fn (int $i): int => $x['repartition'][$i] ?? 0, range(0, $n - 1)) : [];
    }
    unset($x);
    usort($clients, static fn (array $a, array $b): int => [$b['pretes'], $b['achats']] <=> [$a['pretes'], $a['achats']]);
    $firms = [];
    foreach (array_intersect_key($companies, $seen) as $id => $x) {
        $firms[] = $x + ['compte' => in_array($id, array_column($clients, 'id'), true), 'inscrites' => count(array_filter($clients, static fn (array $c): bool => $c['type'] === 'personne' && $c['societe'] === $id))];
    }
    usort($firms, static fn (array $a, array $b): int => [$b['inscrites'], $b['compte'], $a['nom']] <=> [$a['inscrites'], $a['compte'], $b['nom']]);
    // Known at the till over 90 days: only when all these days are already read.
    [$days, $left] = dayBaskets($shop, dayPlus($to, -(LOYALTY_MEMORY - 1)), $to, 0); $known = [];
    foreach ($days as $d) { foreach ($d['c'] as $t) { $known[$t[1]] = true; } }
    return ['shop' => (string) $shop, 'periode' => $period, 'du' => $from, 'au' => $to, 'lu' => date('Y-m-d H:i'), 'reconnusCaisse90' => $left === 0 ? count($known) : null, 'cartes' => array_values($cards),
        'clients' => $clients, 'clientsTotal' => count($clients), 'erreurClients' => $read[1] ? null : 'une partie des clients n’a pas été lue.', 'entreprises' => $firms,
        'liens' => $links + ['societes' => count($companies), 'sansCarte' => max(0, count($companies) - count($firms))]];
}

/** GET /fidelite/carte-client?client=: the cards of one client. */
function ep_loyalty_client_cards(int $shop): array
{
    $id = (int) (is_scalar($_GET['client'] ?? 0) ? $_GET['client'] ?? 0 : 0);
    if ($id <= 0) { http_response_code(422); return ['error' => 'Client manquant.']; }
    $read = loyaltyMembers($shop, date('Y-01-01'), date('Y-m-d'));
    if ($read === null) { return notRead('les cartes de fidélité'); }
    foreach ($read[0] as $c) {
        if ((int) ($c['id'] ?? 0) === $id) { return ['inscrit' => true, 'cartes' => array_map(loyaltyCard(...), array_values(array_filter((array) ($c['programs'] ?? []), 'is_array')))] + loyaltyActivity($c); }
    }
    if (!$read[1]) { return notRead('la carte de ce client'); }
    $known = [];
    foreach ($read[0] as $c) { foreach ((array) ($c['programs'] ?? []) as $p) { if (!empty($p['active'])) { $known[(int) $p['id']] = ['nom' => (string) ($p['name'] ?? '')]; } } }
    return ['inscrit' => false, 'cartes' => [], 'disponibles' => array_values($known)];
}

/** Loyalty and promotions; null when the address is not one of these. */
function clientValueRoute(string $method, string $path): ?array
{
    if ($method !== 'GET') { return null; }
    $s = ShopDashboard::shop();
    return match ($path) {
        '/fidelite/profils/magasin' => ep_loyalty_profiles($s),
        '/fidelite/profils/tendance' => ep_loyalty_trend($s),
        '/fidelite/client' => ep_loyalty_client($s),
        '/fidelite/cartes' => ep_loyalty_cards($s),
        '/fidelite/carte-client' => ep_loyalty_client_cards($s),
        '/dashboard/promotions' => ep_promotions($s),
        '/dashboard/promotions/bundles' => ep_bundles($s),
        default => null,
    };
}
