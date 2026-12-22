<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;
use InvalidArgumentException;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/clients_panel.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** Les schémas Peppol contrôlés de près ; les autres : quatre chiffres, deux-points, l'identifiant. */
const PCL_PEPPOL_FORMES = ['0208' => ['/^\d{10}$/', 'un numéro d’entreprise belge à 10 chiffres (0208:0123456789)'], '9925' => ['/^BE\d{10}$/', 'BE et 10 chiffres (9925:BE0123456789)'],
    '0088' => ['/^\d{13}$/', 'un GLN à 13 chiffres (0088:5412345000013)'], '9944' => ['/^NL\d{9}B\d{2}$/', 'une TVA néerlandaise (9944:NL123456789B01)'],
    '9957' => ['/^FR[0-9A-Z]{2}\d{9}$/', 'une TVA française (9957:FR12345678901)'], '9930' => ['/^DE\d{9}$/', 'une TVA allemande (9930:DE123456789)']];

const PCL_SEGMENTS_BUREAU = ['horeca', 'retail', 'corporate', 'event'];

function pclShop(?array $b = null): int
{
    return (int) ($b !== null ? ($b['shop'] ?? 0) : ($_GET['shop'] ?? 0));
}

/** Une clé de réponse qui ne sort jamais : mot de passe, hachage, jeton, secret, PIN, IBAN, code SMS… */
function pclSecret(string $k): bool
{
    return (bool) preg_match('/pass|hash|token|secret|salt|api_?key|refresh|otp|iban|cvv|(^|_)pin($|_)|sms_code|auth_code|verification_code/i', $k);
}

/** La réponse de TF Buddy sans ses champs secrets, à toute profondeur. */
function pclPropre(mixed $v): mixed
{
    if (!is_array($v)) { return $v; }
    $out = [];
    foreach ($v as $k => $x) {
        if (is_string($k) && pclSecret($k)) { continue; }
        $out[$k] = pclPropre($x);
    }
    return $out;
}

function pclTexte($v): string
{
    return is_scalar($v) ? trim((string) $v) : '';
}

function pclNombre($v): ?float
{
    return $v === null || $v === '' || !is_numeric($v) ? null : (float) $v;
}

/** Un nombre saisi au clavier : la virgule décimale comprise (« 5,5 »), espaces retirés. */
function pclDecimal($v): ?float
{
    return pclNombre(is_string($v) ? str_replace([',', ' '], ['.', ''], trim($v)) : $v);
}

/** Les éléments d'une réponse de liste : la liste elle-même, ou sous data / items / clients / offices. */
function pclItems($corps): array
{
    if (!is_array($corps)) { return []; }
    if (array_is_list($corps)) { return $corps; }
    foreach (['data', 'items', 'clients', 'offices', 'results'] as $k) {
        if (isset($corps[$k]) && is_array($corps[$k])) { return pclItems($corps[$k]); }
    }
    return [];
}

/** Le nom d'un client : la société d'un B2B, sinon prénom et nom, sinon la société, sinon son numéro. */
function pclNom(array $c): string
{
    $soc = pclTexte($c['company_name'] ?? $c['absolute_name'] ?? '');
    if (!empty($c['is_b2b']) && $soc !== '') { return $soc; }
    $n = trim(pclTexte($c['name'] ?? '') . ' ' . pclTexte($c['surname'] ?? ''));
    return $n !== '' ? $n : ($soc !== '' ? $soc : 'client n° ' . (int) ($c['id'] ?? 0));
}

/** Un téléphone montré en partie dans une liste (« +32 4•• •• •• 18 ») ; la fiche le montre en entier. */
function pclMasqueTel(string $tel): string
{
    $tel = trim($tel);
    $ch = preg_replace('/\D+/', '', $tel);
    if (strlen($ch) < 6) { return $tel === '' ? '' : '••'; }
    // L'indicatif et le premier chiffre (« +32 4 »), ou les trois premiers d'un numéro national (« 049 »).
    $debut = str_starts_with($tel, '+') ? '+' . substr($ch, 0, 2) . ' ' . substr($ch, 2, 1) : substr($ch, 0, 3);
    return $debut . '•• •• •• ' . substr($ch, -2);
}

/**
 * Ce qui manque à une entreprise pour que ses factures et ses offres partent (les règles du panel, index.twig :
 * « niekompletne dane ») : le nom de la société, l'adresse (rue et ville), la TVA, un e-mail ou un téléphone.
 */
function pclManques(array $c): array
{
    $m = [];
    if (pclTexte($c['company_name'] ?? $c['absolute_name'] ?? '') === '') { $m[] = 'nom'; }
    foreach (['street' => 'rue', 'street_number' => 'numero', 'zip' => 'cp', 'city' => 'ville'] as $k => $nom) { if (pclTexte($c[$k] ?? '') === '') { $m[] = $nom; } }
    if (pclTexte($c['tax_number'] ?? '') === '') { $m[] = 'tva'; }
    if (pclTexte($c['email'] ?? '') === '' && pclTexte($c['phone'] ?? '') === '') { $m[] = 'contact'; }
    // lui, TF Buddy cherche l'entreprise par son numéro de TVA (à Gosselies, aucune n'en a). Mal écrit, il est à corriger
    // (la règle de `pclPeppol`, la clé `peppol_forme` de Factures), seulement quand la réponse le porte.
    if (pclTexte($c['peppol_identifier'] ?? '') !== '') {
        try { pclPeppol($c['peppol_identifier']); } catch (InvalidArgumentException $e) { $m[] = 'peppol_forme'; }
    }
    return $m;
}

/**
 * L'identifiant Peppol d'une entreprise, contrôlé : « schéma:identifiant » — quatre chiffres, deux-points, 2 à
 * 50 lettres, chiffres, points, tirets ; les espaces retirés, en majuscules. Les schémas belges et voisins sont contrôlés
 * de près (0208 : 10 chiffres ; 9925 : BE et 10 chiffres ; 0088, 9944, 9957, 9930). Pas de contrôle du chiffre de
 * vérification : TF Buddy et Peppol le font. '' → null (l'identifiant retiré). Une forme fausse lève InvalidArgumentException.
 */
function pclPeppol($v): ?string
{
    $t = strtoupper((string) preg_replace('/\s+/', '', is_scalar($v) ? (string) $v : ''));
    if ($t === '') { return null; }
    if (!preg_match('/^(\d{4}):([A-Z0-9][A-Z0-9.\-_]{1,49})$/', $t, $m)) { throw new InvalidArgumentException('identifiant Peppol illisible : la forme est « schéma:identifiant », par exemple 0208:0123456789 ou 9925:BE0123456789'); }
    $f = PCL_PEPPOL_FORMES[$m[1]] ?? null;
    if ($f !== null && !preg_match($f[0], $m[2])) { throw new InvalidArgumentException('identifiant Peppol ' . $m[1] . ' : ' . $f[1] . ' est attendu'); }
    return $t;
}

/** Une fiche de la liste `/shops/{s}/clients`, réduite à ce que la liste et la recherche montrent (gardée un quart d'heure). */
function pclCourt(array $c): array
{
    return ['id' => (int) ($c['id'] ?? 0), 'b2b' => !empty($c['is_b2b']), 'nom' => pclNom($c),
        'prenom' => pclTexte($c['name'] ?? ''), 'nomFam' => pclTexte($c['surname'] ?? ''), 'societe' => pclTexte($c['company_name'] ?? ''),
        'tva' => pclTexte($c['tax_number'] ?? ''), 'rue' => trim(pclTexte($c['street'] ?? '') . ' ' . pclTexte($c['street_number'] ?? '')),
        'cp' => pclTexte($c['zip'] ?? ''), 'ville' => pclTexte($c['city'] ?? ''), 'tel' => pclTexte($c['phone'] ?? ''), 'email' => pclTexte($c['email'] ?? ''),
        'remise' => pclNombre($c['personal_discount_percent'] ?? null), 'delai' => pclNombre($c['payment_terms'] ?? null),
        'differe' => !empty($c['can_deferral']), 'cree' => substr(pclTexte($c['create_timestamp'] ?? ''), 0, 10),
        'main' => (int) ($c['id_main_shop'] ?? 0), 'manques' => !empty($c['is_b2b']) ? pclManques($c) : [],
        'societeId' => (int) ($c['company_client_id'] ?? 0), 'bureauId' => (int) ($c['office_id'] ?? 0),
        // que pour un client qui a un mot de passe. Le jour seulement ; vide = pas de compte (un client créé en caisse).
        'connexion' => substr(pclTexte($c['last_login_at'] ?? ''), 0, 10)];
}

/** Le texte où chercher un client : nom, société, TVA, e-mail, et les chiffres du téléphone. */
function pclCle(array $c): string
{
    return mb_strtolower(implode(' ', [$c['nom'], $c['prenom'], $c['nomFam'], $c['societe'], $c['tva'], $c['email'], $c['ville'],
        preg_replace('/\D+/', '', $c['tel'])]));
}

/** Une entrée de la liste des bureaux du panel, dans la forme de l'écran. */
function pclBureau(array $o): array
{
    return ['id' => (int) ($o['id'] ?? 0), 'nom' => pclTexte($o['name'] ?? ''), 'societe' => pclTexte($o['company_name'] ?? ''), 'idSociete' => (int) ($o['id_company_client'] ?? 0),
        'tva' => pclTexte($o['tax_number'] ?? ''), 'ville' => pclTexte($o['primary_city'] ?? ''), 'adresse' => trim(pclTexte($o['primary_address'] ?? '') . ' ' . pclTexte($o['primary_postal_code'] ?? '')),
        'contact' => pclTexte($o['contact_person'] ?? ''), 'statut' => pclTexte($o['status'] ?? '') ?: 'active', 'catalogue' => pclTexte($o['assortment_mode'] ?? '') ?: null,
        'sites' => (int) ($o['site_count'] ?? 0), 'departements' => (int) ($o['department_count'] ?? 0), 'offres' => (int) ($o['offer_count'] ?? 0),
        'catalogues' => (int) ($o['catalog_count'] ?? 0), 'siteDefaut' => (int) ($o['primary_site_id'] ?? 0), 'jours' => array_values(array_map('intval', (array) ($o['delivery_days'] ?? []))),
        'prix' => !array_key_exists('show_prices', $o) || !empty($o['show_prices']), 'facturation' => pclTexte($o['billing_mode'] ?? '') ?: null];
}

function pclCheminBureau(string $methode, string $chemin): bool
{
    $id = '\/\d{1,9}';
    $r = [
        'GET' => ['', '\/options', '\/webshop-url', $id, "$id\/(assortment|offers|members|members\/search|sites|departments|contacts|vouchers|staff|invite|delivery-settings|print-batches)", '\/geo\/(autocomplete|place|postcodes)'],
        'POST' => ['', '\/onboard', '\/vies', "$id\/(offers|members|members\/invite|sites|departments|contacts|vouchers|staff|invite)"],
        'PATCH' => [$id, "$id\/editor", "$id\/(offers|sites|departments|contacts|staff)$id"],
        'PUT' => ["$id\/(assortment|catalog|settings|delivery-settings)", "$id\/offers$id\/products"],
        'DELETE' => [$id, "$id\/invite", "$id\/(offers|members|sites|departments|contacts|vouchers|staff)$id"],
    ];
    foreach ($r[$methode] ?? [] as $motif) {
        if (preg_match('/^' . $motif . '$/', $chemin)) { return true; }
    }
    return false;
}

/** Les paramètres de requête qu'un relais des bureaux transmet (recherche de personnes, lots d'impression, adresses). */
function pclParams(array $g): string
{
    $out = [];
    foreach (['query', 'q', 'before', 'input', 'place_id', 'id', 'lang', 'session', 'sessiontoken', 'postcode', 'postal_code', 'country', 'limit', 'offset'] as $k) {
        if (isset($g[$k]) && is_scalar($g[$k]) && (string) $g[$k] !== '') { $out[$k] = mb_substr((string) $g[$k], 0, 120); }
    }
    return $out ? '?' . http_build_query($out) : '';
}

/**
 * Une réponse de TF Buddy est-elle un REFUS d'accès (le jeton n'a pas ce magasin) plutôt qu'une erreur de la demande ?
 * 401, 403, et le 404 des routes du panel que le jeton ne couvre pas.
 */
function pclRefus(int $code, $corps): bool
{
    if ($code === 401 || $code === 403) { return true; }
    if ($code !== 404) { return false; }
    $d = is_array($corps) ? strtoupper(implode(' ', array_filter([pclTexte($corps['description'] ?? ''), pclTexte($corps['message'] ?? ''), pclTexte($corps['error'] ?? ''), pclTexte($corps['status'] ?? '')]))) : '';
    return $d === '' || (bool) preg_match('/ORDER_NOT_FOUND|SHOP|ACCESS|FORBIDDEN|PERMISSION|SCOPE|DENIED/', $d);
}

/** Le message d'une réponse de TF Buddy, lisible au magasin. */
function pclMotif(array $r): string
{
    $c = $r['corps'] ?? null;
    $d = '';
    if (is_array($c)) {
        foreach (['description', 'message', 'reason', 'error', 'detail'] as $k) { if (pclTexte($c[$k] ?? '') !== '') { $d = pclTexte($c[$k]); break; } }
        $champs = [];
        foreach ((array) ($c['errors'] ?? []) as $k => $v) { $champs[] = (is_string($k) ? $k . ' : ' : '') . (is_array($v) ? implode(', ', array_filter($v, 'is_scalar')) : pclTexte($v)); }
        if ($champs) { $d .= ($d !== '' ? ' — ' : '') . implode(' ; ', $champs); }
    }
    $code = (int) ($r['code'] ?? 0);
    return $code === 0 ? 'TF Buddy injoignable' . (!empty($r['erreur']) ? ' (' . $r['erreur'] . ')' : '') : 'HTTP ' . $code . ($d !== '' ? ' : ' . mb_substr($d, 0, 300) : '');
}

/** « à » contracté devant l'article : « à les bureaux » → « aux bureaux », « à le profil » → « au profil ». */
function pclA(string $quoi): string
{
    if (str_starts_with($quoi, 'les ')) { return 'aux ' . substr($quoi, 4); }
    if (str_starts_with($quoi, 'le ')) { return 'au ' . substr($quoi, 3); }
    return 'à ' . $quoi;
}

/** GET /dashboard/clients/bureaux — relais de lecture des bureaux du magasin (liste blanche, champs secrets retirés). */
function ep_clients_bureaux(): array
{
    $shop = pclShop();
    $ch = pclTexte($_GET['chemin'] ?? '');
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    if (!pclCheminBureau('GET', $ch)) { http_response_code(400); return ['error' => 'chemin des bureaux non permis']; }
    $r = pclTf('GET', '/panel/shops/' . $shop . '/offices' . $ch . pclParams($_GET));
    if ($r['code'] >= 200 && $r['code'] < 300) {
        $d = pclPropre($r['corps']);
        if ($ch === '') { $d = ['bureaux' => array_map(pclBureau(...), array_values(array_filter(pclItems($d), 'is_array')))]; }
        elseif (is_array($d) && isset($d['data']) && is_array($d['data']) && ($d['success'] ?? null) !== null) { $d = $d['data']; }
        return ['ok' => true, 'compte' => $r['compte'], 'data' => $d];
    }
    if ($r['refus']) { return pclRefusDit($r, 'les bureaux du magasin'); }
    return ['ok' => false, 'refus' => false, 'code' => $r['code'], 'motif' => pclMotif($r)];
}

/** Une écriture refusée par TF Buddy, dite au magasin. */
function pclEchec(array $r, string $quoi): array
{
    http_response_code($r['refus'] ? 403 : (($r['code'] >= 400 && $r['code'] < 500) ? 422 : 502));
    return ['error' => 'TF Buddy refuse ' . $quoi . ' (' . pclMotif($r) . ').', 'refus' => $r['refus']] + (!empty($r['magasinExpire']) ? ['magasinExpire' => true] : []);
}

/** Le texte d'une écriture restée sans réponse : elle a pu passer ; elle n'est jamais renvoyée d'ici. */
const PCL_INCERTAIN = 'TF Buddy n’a pas répondu : issue incertaine. Relisez avant de recommencer (rien n’est renvoyé d’ici).';

function pclEcrireMagasin(int $shop, string $m, string $chemin, ?array $corps, string $quoi): array
{
    if (($x = btqBonMagasin($shop, $quoi)) !== null) { return [null, $x]; }
    $r = tfaMagasin($m, $chemin, $corps);
    if ($r === null) { return [null, tfaRefusMagasin('TF Buddy n’ouvre ' . $quoi . ' qu’au compte du magasin : connectez-le (téléphone, PIN, code SMS).')]; }
    if ((int) $r['code'] === 0) { http_response_code(504); return [null, ['ok' => false, 'incertain' => true, 'error' => PCL_INCERTAIN]]; }
    if (!tfaOk($r)) {
        $r['refus'] = (int) $r['code'] === 401 || (int) $r['code'] === 403 || ((int) $r['code'] === 404 && pclRefus(404, $r['corps']));
        $r['magasinExpire'] = (int) $r['code'] === 401;
        if ((int) $r['code'] >= 200 && (int) $r['code'] < 300) { $r['code'] = 422; }
        return [null, pclEchec($r, $quoi)];
    }
    return [$r + ['refus' => false], null];
}

/**
 * Le corps d'une écriture d'un bureau, réduit à ce que le panel envoie et
 * contrôlé : un champ inconnu ne part pas. `$ch` : le chemin après `/offices`. Les écritures déjà là (création,
 * assistant, livraison, invitations) passent comme avant. Lève InvalidArgumentException.
 */
function pclCorpsBureau(string $m, string $ch, ?array $c): ?array
{
    if ($m === 'DELETE') { return null; }
    $c = $c ?? [];
    if (!preg_match('#^/\d{1,9}(?:/([a-z\-]+)(?:/\d{1,9}(?:/([a-z]+))?)?)?$#', $ch, $x)) { return $c; }
    $res = ($x[1] ?? '') . (isset($x[2]) && $x[2] !== '' ? '/' . $x[2] : '');
    $txt = static fn ($v, int $n): string => mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $n);
    $ent = static fn ($v): ?int => is_numeric($v) && (int) $v > 0 ? (int) $v : null;
    $jours = static fn ($v): array => array_values(array_unique(array_filter(array_map('intval', is_array($v) ? $v : []), static fn ($j) => $j >= 1 && $j <= 7)));
    $fact = static function ($v): string { if (!in_array($v, ['company', 'person'], true)) { throw new InvalidArgumentException('facturation : à la société ou à chaque personne'); } return $v; };
    $garde = static fn (array $d, array $k): array => array_intersect_key($d, array_flip($k));
    switch ($res) {
        case 'editor':
            $o = is_array($c['office'] ?? null) ? $c['office'] : [];
            if ($txt($o['name'] ?? '', 160) === '') { throw new InvalidArgumentException('le nom du bureau est attendu'); }
            $of = ['name' => $txt($o['name'], 160), 'tax_number' => strtoupper((string) preg_replace('/[\s.\-]+/', '', $txt($o['tax_number'] ?? '', 30))),
                'delivery_days' => $jours($o['delivery_days'] ?? []), 'billing_mode' => $fact($o['billing_mode'] ?? '')];
            // l'e-mail du contact sont attendus, et le contact part toujours (le sien s'il en a un, sinon un nouveau).
            if ($of['tax_number'] === '') { throw new InvalidArgumentException('la TVA du bureau est attendue'); }
            $k = is_array($c['contact'] ?? null) ? $c['contact'] : [];
            $ct = ['id' => $ent($k['id'] ?? null), 'name' => $txt($k['name'] ?? '', 160), 'email' => $txt($k['email'] ?? '', 190), 'phone' => $txt($k['phone'] ?? '', 40)];
            if ($ct['name'] === '') { throw new InvalidArgumentException('le nom du contact du bureau est attendu'); }
            if ($ct['email'] === '') { throw new InvalidArgumentException('l’e-mail du contact du bureau est attendu'); }
            if (!filter_var($ct['email'], FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('e-mail du contact invalide'); }
            return ['office' => $of, 'contact' => $ct, 'site' => null];
        case 'settings':
            $seg = $txt($c['segment'] ?? '', 20);
            if ($seg !== '' && !in_array($seg, PCL_SEGMENTS_BUREAU, true)) { throw new InvalidArgumentException('segment inconnu'); }
            $lim = pclDecimal($c['credit_limit'] ?? null); $rem = pclDecimal($c['webshop_discount_percent'] ?? null);
            if (($lim !== null && ($lim < 0 || $lim > 1_000_000)) || ($rem !== null && ($rem < 0 || $rem > 100))) { throw new InvalidArgumentException('limite de crédit ou remise du webshop hors limites'); }
            return ['billing_mode' => $fact($c['billing_mode'] ?? ''), 'show_prices' => !empty($c['show_prices']), 'conditions' => $txt($c['conditions'] ?? '', 2000), 'segment' => $seg,
                'payment_terms' => $txt($c['payment_terms'] ?? '', 120), 'credit_limit' => $lim, 'webshop_discount_percent' => $rem, 'free_shipping_terms' => $txt($c['free_shipping_terms'] ?? '', 255),
                'delivery_days' => $jours($c['delivery_days'] ?? [])];
        case 'assortment':
            if (!in_array($c['assortment_mode'] ?? '', ['full', 'custom'], true)) { throw new InvalidArgumentException('catalogue : complet ou choisi'); }
            $ids = array_values(array_unique(array_filter(array_map($ent, is_array($c['product_ids'] ?? null) ? $c['product_ids'] : []))));
            if ($c['assortment_mode'] === 'custom' && !$ids) { throw new InvalidArgumentException('un catalogue choisi demande au moins un produit'); }
            return ['assortment_mode' => $c['assortment_mode'], 'show_prices' => !empty($c['show_prices']), 'product_ids' => $ids];
        case 'catalog':
            return ['product_ids' => array_values(array_unique(array_filter(array_map($ent, is_array($c['product_ids'] ?? null) ? $c['product_ids'] : []))))];
        case 'offers':
            $d = $garde($c, ['name', 'billing_mode', 'status', 'valid_from', 'valid_to', 'conditions']);
            if (array_key_exists('name', $d) && ($d['name'] = $txt($d['name'], 160)) === '') { throw new InvalidArgumentException('le nom de l’offre est attendu'); }
            if ($m === 'POST' && !isset($d['name'])) { throw new InvalidArgumentException('le nom de l’offre est attendu'); }
            if (array_key_exists('billing_mode', $d)) { $d['billing_mode'] = $fact($d['billing_mode']); }
            if (array_key_exists('status', $d) && !in_array($d['status'], ['draft', 'active'], true)) { throw new InvalidArgumentException('une offre est en brouillon ou active'); }
            foreach (['valid_from', 'valid_to'] as $k) { if (array_key_exists($k, $d)) { $v = $txt($d[$k], 10); if ($v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { throw new InvalidArgumentException('date de l’offre illisible'); } $d[$k] = $v === '' ? null : $v; } }
            if (!empty($d['valid_from']) && !empty($d['valid_to']) && $d['valid_to'] < $d['valid_from']) { throw new InvalidArgumentException('l’offre finit avant de commencer'); }
            if (array_key_exists('conditions', $d)) { $d['conditions'] = $txt($d['conditions'], 2000); }
            if ($m === 'POST') { $d['status'] = 'draft'; }   // comme le panel : créée en brouillon, activée ensuite
            return $d;
        case 'offers/products':
            $L = [];
            foreach (array_slice(is_array($c['items'] ?? null) ? $c['items'] : [], 0, 500) as $i) {
                if (!is_array($i) || ($pid = $ent($i['id_product'] ?? null)) === null) { throw new InvalidArgumentException('une ligne de l’offre n’a pas de produit'); }
                $r = pclDecimal($i['discount_amount'] ?? 0);
                if ($r === null || $r < 0 || $r > 10000) { throw new InvalidArgumentException('remise d’un produit invalide'); }
                $L[] = ['id_product' => $pid, 'id_product_portion' => $ent($i['id_product_portion'] ?? null), 'discount_amount' => number_format($r, 2, '.', '')];
            }
            return ['items' => $L];
        case 'sites':
            $d = $garde($c, ['name', 'address', 'postal_code', 'city', 'country', 'building', 'floor', 'access_minutes', 'route_id', 'notes', 'is_default', 'active', 'place_id', 'latitude', 'longitude', 'street', 'street_number']);
            if (array_key_exists('address', $d) && $txt($d['address'], 255) === '') { throw new InvalidArgumentException('l’adresse du site est attendue'); }
            return $d;
        case 'departments':
            $d = $garde($c, ['name', 'headcount', 'active']);
            if (array_key_exists('name', $d) && $txt($d['name'], 120) === '') { throw new InvalidArgumentException('le nom du département est attendu'); }
            return $d;
        case 'contacts':
        case 'staff':
            $d = $garde($c, $res === 'contacts' ? ['name', 'email', 'phone', 'function', 'active'] : ['name', 'email', 'client_id']);
            if (array_key_exists('name', $d) && $txt($d['name'], 160) === '') { throw new InvalidArgumentException('le nom est attendu'); }
            if (($d['email'] ?? '') !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('e-mail invalide'); }
            if ($res === 'staff' && $m === 'POST' && ($d['email'] ?? '') === '') { throw new InvalidArgumentException('l’e-mail de la personne est attendu'); }
            // et à la modification quand on le vide.
            if ($res === 'contacts' && ($m === 'POST' || array_key_exists('email', $d)) && trim((string) ($d['email'] ?? '')) === '') { throw new InvalidArgumentException('l’e-mail du contact est attendu'); }
            return $d;
        case 'vouchers':
            if ($ent($c['id_voucher_code'] ?? null) === null) { throw new InvalidArgumentException('choisissez un bon'); }
            return ['id_voucher_code' => (int) $c['id_voucher_code']];
    }
    return $c;
}

/** POST /dashboard/clients/tva {shop, tva} — la TVA vue par TF Buddy (client existant, rattaché ?), sinon par VIES. */
function wr_clients_tva(): array
{
    $b = body();
    $shop = pclShop($b);
    $tva = strtoupper(preg_replace('/[\s.\-]+/', '', pclTexte($b['tva'] ?? '')));
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    if (!preg_match('/^[A-Z]{2}[0-9A-Z]{6,14}$/', $tva)) { http_response_code(422); return ['error' => 'un numéro de TVA (BE0123456789) est attendu']; }
    // rafraîchir une fiche qui existe. Rien ne s'écrit ici : l'écran remplit les champs, « Enregistrer » les envoie.
    if (!empty($b['vies'])) {
        $vf = pclTf('POST', '/panel/shops/' . $shop . '/b2b/clients/vies-fetch', ['vat_number' => $tva]);
        if ($vf['code'] >= 200 && $vf['code'] < 300 && is_array($vf['corps'])) {
            $c = $vf['corps'];
            $d = is_array($c['data'] ?? null) ? $c['data'] : $c;
            $ok = !(array_key_exists('success', $c) && $c['success'] === false) && pclTexte($d['company_name'] ?? '') !== '';
            return ['ok' => true, 'tva' => $tva, 'trouve' => $ok, 'source' => 'vies', 'existe' => false, 'rattache' => false,
                'societe' => $ok ? array_intersect_key(pclPropre($d), array_flip(['company_name', 'tax_number', 'street', 'street_number', 'city', 'zip'])) : []];
        }
        $v = pclTf('POST', '/vies/lookup', ['vat_number' => $tva]);
        if (($v['code'] >= 200 && $v['code'] < 300 || $v['code'] === 404) && is_array($v['corps'])) {
            $d = is_array($v['corps']['data'] ?? null) ? pclPropre($v['corps']['data']) : [];
            return ['ok' => true, 'tva' => $tva, 'trouve' => !empty($v['corps']['valid']), 'source' => 'vies', 'existe' => false, 'rattache' => false,
                'societe' => !empty($v['corps']['valid']) ? ['company_name' => $d['name'] ?? null] + array_intersect_key($d, array_flip(['street', 'street_number', 'city', 'zip'])) : []];
        }
        http_response_code(502);
        return ['error' => 'VIES ne répond pas (' . pclMotif($vf) . ' ; ' . pclMotif($v) . ')'];
    }
    $r = pclTf('POST', '/shops/' . $shop . '/clients/vat-lookup', ['vat_number' => $tva]);
    if (($r['code'] >= 200 && $r['code'] < 300 || $r['code'] === 404) && is_array($r['corps']) && array_key_exists('found', $r['corps'])) {
        $d = is_array($r['corps']['data'] ?? null) ? pclPropre($r['corps']['data']) : [];
        return ['ok' => true, 'tva' => $tva, 'trouve' => !empty($r['corps']['found']), 'source' => pclTexte($r['corps']['source'] ?? ''),
            'existe' => !empty($r['corps']['client_exists']), 'rattache' => !empty($r['corps']['assigned_to_shop']),
            'societe' => array_intersect_key($d, array_flip(['id', 'company_name', 'name', 'tax_number', 'street', 'street_number', 'city', 'zip', 'phone', 'email']))];
    }
    $v = pclTf('POST', '/vies/lookup', ['vat_number' => $tva]);
    if (($v['code'] >= 200 && $v['code'] < 300 || $v['code'] === 404) && is_array($v['corps'])) {
        $d = is_array($v['corps']['data'] ?? null) ? pclPropre($v['corps']['data']) : [];
        return ['ok' => true, 'tva' => $tva, 'trouve' => !empty($v['corps']['valid']), 'source' => 'vies', 'existe' => false, 'rattache' => false,
            'societe' => ['company_name' => $d['name'] ?? null] + array_intersect_key($d, array_flip(['tax_number', 'street', 'street_number', 'city', 'zip', 'phone', 'email']))];
    }
    http_response_code(502);
    return ['error' => 'la TVA ne se vérifie pas (' . pclMotif($r) . ' ; VIES : ' . pclMotif($v) . ')'];
}

/** POST /dashboard/clients/bureaux {shop, methode, chemin, corps} — écriture des bureaux (liste blanche). */
function wr_clients_bureaux(): array
{
    $b = body();
    $shop = pclShop($b);
    $m = strtoupper(pclTexte($b['methode'] ?? 'POST'));
    $ch = pclTexte($b['chemin'] ?? '');
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    if (!in_array($m, ['POST', 'PUT', 'PATCH', 'DELETE'], true) || !pclCheminBureau($m, $ch)) { http_response_code(400); return ['error' => 'écriture des bureaux non permise'];  }
    try { $corps = pclCorpsBureau($m, $ch, is_array($b['corps'] ?? null) ? $b['corps'] : ($m === 'DELETE' ? null : [])); }
    catch (InvalidArgumentException $e) { http_response_code(422); return ['error' => $e->getMessage()]; }
    [$r, $refus] = pclEcrireMagasin($shop, $m, '/panel/shops/' . $shop . '/offices' . $ch, $corps, 'l’écriture des bureaux');
    if ($refus !== null) { return $refus; }
    tfaJournal('clients', $shop, 'bureaux ' . $m . ' ' . $ch . ' dans TF Buddy');
    $d = pclPropre($r['corps']);
    if (is_array($d) && isset($d['data']) && is_array($d['data']) && ($d['success'] ?? null) !== null) { $d = $d['data']; }
    return ['ok' => true, 'data' => $d, 'compte' => $r['compte'] ?? 'magasin'];
}

const PCL_TOURNEE_TEXTES = ['short_name' => 50, 'vehicle' => 160, 'driver' => 160, 'depot_address' => 500, 'postcodes' => 2000];

const PCL_FERMETURES = ['holiday', 'driver', 'maintenance', 'other'];

const PCL_FERMETURE_NOMS = ['holiday' => 'Jour férié', 'driver' => 'Livreur absent', 'maintenance' => 'Entretien', 'other' => 'Fermeture'];

const PCL_JOURS = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];

/** « 11:15 » ou « 11:15:00 » → « 11:15 » ; sinon null. */
function pclHeure($v): ?string
{
    $t = pclTexte($v);
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d(:00)?$/', $t) ? substr($t, 0, 5) : null;
}

/** Un montant saisi (« 5,00 », 5, « 0.5 ») ≥ 0, arrondi à `$decimales` ; null s'il est vide ; false s'il est illisible.
 *  Le coût au km se garde à 4 décimales, comme au panel TF Buddy. */
function pclMontant($v, int $decimales = 2): float|false|null
{
    $t = str_replace([',', ' ', '€'], ['.', '', ''], pclTexte($v));
    if ($t === '') { return null; }
    return is_numeric($t) && (float) $t >= 0 ? round((float) $t, $decimales) : false;
}

/** Les codes postaux d'une tournée, comme le panel TF Buddy les découpe (`/[,;\s]+/`) : chaque code qui porte un chiffre,
 *  une fois, séparés par « , ». */
function pclCodesPostaux($v): string
{
    $L = [];
    foreach (preg_split('/[,;\s]+/u', pclTexte($v)) ?: [] as $c) {
        if ($c !== '' && preg_match('/\d/', $c) && mb_strlen($c) <= 20 && !in_array($c, $L, true)) { $L[] = $c; }
    }
    return implode(', ', $L);
}

/** L'ordre optimisé d'un aperçu (`stops[].client_index`, l'indice de chaque arrêt envoyé), comme « Appliquer l'ordre » du
 *  panel TF Buddy : une permutation complète des `$n` arrêts, sinon null. */
function pclTourneeOrdre($stops, int $n): ?array
{
    if (!is_array($stops) || $n <= 0 || count($stops) !== $n) { return null; }
    $I = [];
    foreach ($stops as $s) {
        $i = is_array($s) && is_numeric($s['client_index'] ?? null) && (float) $s['client_index'] === floor((float) $s['client_index']) ? (int) $s['client_index'] : -1;
        if ($i < 0 || $i >= $n || in_array($i, $I, true)) { return null; }
        $I[] = $i;
    }
    return $I;
}

/** Un entier ≥ 1 saisi ; null s'il est vide ; false s'il est illisible. */
function pclEntier1($v): int|false|null
{
    $t = pclTexte($v);
    if ($t === '') { return null; }
    return ctype_digit($t) && (int) $t >= 1 ? (int) $t : false;
}

/**
 * La tournée telle que TF Buddy l'enregistre (`delivery-routes/save`), depuis ce que l'écran envoie (fonction pure).
 * → [corps, null] ou [null, erreur lisible]. Les champs vides ne partent pas (TF Buddy garde ses valeurs par défaut).
 */
function pclTourneeRoute(array $t): array
{
    $nom = pclTexte($t['name'] ?? '');
    if ($nom === '' || mb_strlen($nom) > 160) { return [null, 'Le nom de la tournée est attendu (160 caractères au plus).']; }
    $depart = pclHeure($t['start_time'] ?? '');
    if ($depart === null) { return [null, 'L’heure de départ du magasin est attendue (11:15).']; }
    $jours = array_values(array_unique(array_map('intval', array_filter((array) ($t['weekdays'] ?? []), 'is_scalar'))));
    sort($jours);
    if (!$jours || array_filter($jours, static fn ($j) => $j < 1 || $j > 7)) { return [null, 'Cochez au moins un jour où la tournée roule.']; }
    $c = ['name' => $nom, 'start_time' => $depart, 'weekdays' => $jours,
        'return_to_depot' => empty($t['return_to_depot']) ? 0 : 1, 'active' => array_key_exists('active', $t) && empty($t['active']) ? 0 : 1];
    foreach (PCL_TOURNEE_TEXTES as $k => $max) {
        $v = pclTexte($t[$k] ?? '');
        if ($v === '') { continue; }
        if (mb_strlen($v) > $max) { return [null, 'Trop long : ' . ['short_name' => 'le nom court', 'vehicle' => 'le véhicule', 'driver' => 'le livreur', 'depot_address' => 'l’adresse de départ', 'postcodes' => 'les codes postaux'][$k] . ' (' . $max . ' caractères au plus).']; }
        $c[$k] = $v;
    }
    foreach (['max_orders' => 'le nombre de commandes', 'max_offices' => 'le nombre de bureaux'] as $k => $lib) {
        $n = pclEntier1($t[$k] ?? '');
        if ($n === false) { return [null, 'Un nombre entier, 1 ou plus, pour ' . $lib . '.']; }
        if ($n !== null) { $c[$k] = $n; }
    }
    foreach (['base_cost' => 'le coût fixe', 'cost_per_km' => 'le coût au km'] as $k => $lib) {
        $n = pclMontant($t[$k] ?? '', $k === 'cost_per_km' ? 4 : 2);
        if ($n === false) { return [null, 'Un montant en euros pour ' . $lib . ' (5,00).']; }
        if ($n !== null) { $c[$k] = $n; }
    }
    $coul = pclTexte($t['color'] ?? '');
    if ($coul !== '') {
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $coul)) { return [null, 'Une couleur #RRVVBB.']; }
        $c['color'] = strtolower($coul);
    }
    $sites = array_values(array_unique(array_filter(array_map('intval', array_filter((array) ($t['site_ids'] ?? []), 'is_scalar')), static fn ($i) => $i >= 1)));
    if (count($sites) > 100) { return [null, 'Cent arrêts au plus.']; }
    if ($sites) { $c['site_ids'] = $sites; }
    return [$c, null];
}

/**
 * Les horaires des jours où la tournée roule (`delivery-hub/schedule-save`, sans `route_id` : il vient après la création ;
 * fonction pure). Un jour sans aucune heure n'a pas d'horaire ; un jour commencé doit être complet. Un jour peut avoir
 * plusieurs créneaux, comme au panel TF Buddy, qui ne se chevauchent pas ; le numéro
 * d'un créneau existant (`id`) passe, pour qu'il soit modifié plutôt que recréé. Triés par jour puis par début.
 * → [liste, null] ou [null, erreur].
 */
function pclTourneeHoraires(array $h, array $jours): array
{
    $out = [];
    foreach ($h as $x) {
        if (!is_array($x)) { continue; }
        $j = (int) ($x['weekday'] ?? 0);
        if (!in_array($j, $jours, true)) { continue; }   // un jour décoché : son horaire ne part pas
        $de = pclTexte($x['start_time'] ?? ''); $a = pclTexte($x['end_time'] ?? ''); $lim = pclTexte($x['cutoff_time'] ?? '');
        if ($de === '' && $a === '' && $lim === '') { continue; }
        $nom = ucfirst(PCL_JOURS[$j]);
        [$de, $a, $lim] = [pclHeure($de), pclHeure($a), pclHeure($lim)];
        if ($de === null || $a === null || $lim === null) { return [null, $nom . ' : le créneau (de, à) et l’heure limite de commande, en heures (12:00).']; }
        if ($de >= $a) { return [null, $nom . ' : le début du créneau doit précéder sa fin.']; }
        $avant = pclTexte($x['cutoff_days_before'] ?? '0');
        if (!ctype_digit($avant) || (int) $avant > 30) { return [null, $nom . ' : le nombre de jours avant (0 à 30).']; }
        $cap = pclEntier1($x['capacity'] ?? '');
        if ($cap === false) { return [null, $nom . ' : un nombre entier de commandes, 1 ou plus.']; }
        $id = is_numeric($x['id'] ?? null) && (int) $x['id'] > 0 && !in_array((int) $x['id'], array_column($out, 'id'), true) ? (int) $x['id'] : null;
        $out[] = ($id !== null ? ['id' => $id] : []) + ['weekday' => $j, 'start_time' => $de, 'end_time' => $a, 'cutoff_time' => $lim, 'cutoff_days_before' => (int) $avant, 'capacity' => $cap];
    }
    usort($out, static fn ($p, $q) => [$p['weekday'], $p['start_time']] <=> [$q['weekday'], $q['start_time']]);
    $par = [];
    foreach ($out as $x) { $par[$x['weekday']][] = $x; }
    foreach ($par as $j => $L) {
        if (count($L) > 6) { return [null, ucfirst(PCL_JOURS[$j]) . ' : six créneaux au plus.']; }
        for ($i = 1; $i < count($L); $i++) {
            if ($L[$i]['start_time'] < $L[$i - 1]['end_time']) { return [null, ucfirst(PCL_JOURS[$j]) . ' : deux créneaux se chevauchent (' . $L[$i - 1]['start_time'] . '–' . $L[$i - 1]['end_time'] . ' et ' . $L[$i]['start_time'] . '–' . $L[$i]['end_time'] . ').']; }
        }
    }
    return [$out, null];
}

/** Les fermetures (`delivery-hub/closure-save`, sans `route_id` ; fonction pure). → [liste, null] ou [null, erreur]. */
function pclTourneeFermetures(array $f): array
{
    $out = [];
    foreach ($f as $x) {
        if (!is_array($x)) { continue; }
        $d = pclTexte($x['date'] ?? '');
        if ($d === '') { continue; }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $d);
        if (!$dt || $dt->format('Y-m-d') !== $d) { return [null, 'Une fermeture : une date valide.']; }
        $k = pclTexte($x['kind'] ?? 'other');
        $r = pclTexte($x['reason'] ?? '');
        if (mb_strlen($r) > 500) { return [null, 'Une fermeture : 500 caractères au plus pour la raison.']; }
        $k = in_array($k, PCL_FERMETURES, true) ? $k : 'other';
        $out[$d] = ['date' => $d, 'kind' => $k, 'reason' => $r !== '' ? $r : PCL_FERMETURE_NOMS[$k]];
    }
    ksort($out);
    return [array_values($out), null];
}

/** Les arrêts d'un aperçu (`delivery-routes/preview` › `sites`) : un point existant par son numéro, un site pas encore
 *  enregistré (celui du bureau en cours) par son adresse (fonction pure). */
function pclTourneeArrets(array $arrets): array
{
    $out = [];
    foreach (array_slice($arrets, 0, 100) as $a) {
        if (!is_array($a)) { continue; }
        if ((int) ($a['id'] ?? 0) > 0) { $out[] = ['id' => (int) $a['id'], 'name' => mb_substr(pclTexte($a['name'] ?? '') ?: 'Point ' . (int) $a['id'], 0, 160), 'address' => mb_substr(pclTexte($a['address'] ?? '') ?: '-', 0, 500)]; continue; }
        $adr = pclTexte($a['address'] ?? '');
        if ($adr === '') { continue; }
        $s = ['name' => mb_substr(pclTexte($a['name'] ?? '') ?: $adr, 0, 160), 'address' => mb_substr($adr, 0, 500)];
        foreach (['postal_code' => 20, 'city' => 200, 'place_id' => 200] as $k => $max) { $v = pclTexte($a[$k] ?? ''); if ($v !== '') { $s[$k] = mb_substr($v, 0, $max); } }
        foreach (['latitude' => 90, 'longitude' => 180] as $k => $max) { if (is_numeric($a[$k] ?? null) && abs((float) $a[$k]) <= $max) { $s[$k] = (float) $a[$k]; } }
        if (is_numeric($a['access_minutes'] ?? null) && (int) $a['access_minutes'] >= 0 && (int) $a['access_minutes'] <= 1440) { $s['access_minutes'] = (int) $a['access_minutes']; }
        $out[] = $s;
    }
    return $out;
}

/** Le corps d'une réponse d'écriture de TF Buddy (`{data: {…}}`, ou l'objet lui-même). */
function pclDonnee($corps): array
{
    if (is_array($corps) && is_array($corps['data'] ?? null)) { return $corps['data']; }
    return is_array($corps) ? $corps : [];
}

/** GET /dashboard/clients/tournees/depart — l'adresse de départ des tournées du magasin (`depot_address`), pour pré-remplir. */
function ep_clients_tournees_depart(): array
{
    $shop = pclShop();
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    $r = pclTf('GET', '/panel/shops/' . $shop . '/franchise/delivery-routes?date=' . date('Y-m-d'));
    if ($r['code'] >= 200 && $r['code'] < 300) { $d = pclDonnee($r['corps']); return ['ok' => true, 'depot' => pclTexte($d['depot_address'] ?? '') ?: null]; }
    return ['ok' => false, 'refus' => $r['refus'], 'motif' => pclMotif($r)];
}

/** GET /dashboard/clients/tournees/codes?q= — les codes postaux belges que TF Buddy propose (20 au plus). */
function ep_clients_tournees_codes(): array
{
    $shop = pclShop();
    $q = mb_substr(pclTexte($_GET['q'] ?? ''), 0, 80);
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    if ($q === '') { return ['ok' => true, 'codes' => []]; }
    $r = pclTf('GET', '/panel/shops/' . $shop . '/franchise/delivery-routes/postcodes?' . http_build_query(['query' => $q]), null, 12);
    if ($r['code'] >= 200 && $r['code'] < 300) {
        $L = pclDonnee($r['corps'])['postcodes'] ?? [];
        return ['ok' => true, 'codes' => array_values(array_map(static fn ($x) => ['cp' => pclTexte($x['postal_code'] ?? ''), 'ville' => pclTexte($x['city'] ?? '')], array_filter(array_slice((array) $L, 0, 20), 'is_array')))];
    }
    return ['ok' => false, 'refus' => $r['refus'], 'motif' => pclMotif($r)];
}

/** POST /dashboard/clients/tournees/apercu {tournee, arrets, optimiser} — l'itinéraire calculé par TF Buddy (Google), rien d'enregistré. */
function wr_clients_tournees_apercu(): array
{
    $b = body();
    $shop = pclShop($b);
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    [$route, $err] = pclTourneeRoute(is_array($b['tournee'] ?? null) ? $b['tournee'] : []);
    if ($err !== null) { return ['ok' => false, 'motif' => $err]; }
    $arrets = pclTourneeArrets(is_array($b['arrets'] ?? null) ? $b['arrets'] : []);
    if (!$arrets) { return ['ok' => false, 'motif' => 'Aucun arrêt avec une adresse.']; }
    unset($route['site_ids']);
    $r = pclTf('POST', '/panel/shops/' . $shop . '/franchise/delivery-routes/preview', ['route' => $route, 'sites' => $arrets, 'optimize' => empty($b['optimiser']) ? 0 : 1], 40);
    if ($r['code'] >= 200 && $r['code'] < 300) {
        $d = pclDonnee($r['corps']);
        $n = static fn ($k) => is_numeric($d[$k] ?? null) ? (float) $d[$k] : null;
        // L'ordre optimisé (les indices des arrêts envoyés), que l'assistant applique à la tournée sur demande : sans lui, le km
        // Seulement si chaque arrêt de l'écran est parti (un arrêt sans adresse ne part pas : les indices ne seraient plus les siens).
        $ordre = !empty($d['optimized']) && count($arrets) === count((array) $b['arrets']) ? pclTourneeOrdre($d['stops'] ?? null, count($arrets)) : null;
        return ['ok' => true, 'apercu' => ['km' => $n('km'), 'minutes' => $n('minutes'), 'surPlace' => $n('service_minutes'), 'attente' => $n('wait_minutes'), 'total' => $n('total_minutes'),
            'cout' => $n('cost'), 'complet' => isset($d['schedule_complete']) ? (bool) $d['schedule_complete'] : null, 'optimise' => !empty($d['optimized']), 'depart' => pclHeure($d['start_time'] ?? '') ?? $route['start_time'],
            'ordre' => $ordre]];
    }
    return ['ok' => false, 'refus' => $r['refus'], 'motif' => $r['code'] === 503 ? 'le calcul d’itinéraire de TF Buddy (Google) n’est pas disponible pour ce magasin' : pclMotif($r)];
}

/**
 * POST /dashboard/clients/tournees {tournee, horaires, fermetures} — crée la tournée dans TF Buddy, puis l'horaire de
 * chaque jour et les fermetures. La tournée créée, un horaire ou une fermeture refusés ne l'annulent pas : ils sont dits.
 * Les trois partent avec le compte TF Buddy du magasin seul, et le bon : jamais le consultant ou l'admin à sa place, jamais le jeton d'un autre magasin.
 */
function wr_clients_tournees(): array
{
    $b = body();
    $shop = pclShop($b);
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    [$route, $err] = pclTourneeRoute(is_array($b['tournee'] ?? null) ? $b['tournee'] : []);
    [$horaires, $errH] = $err === null ? pclTourneeHoraires(is_array($b['horaires'] ?? null) ? $b['horaires'] : [], $route['weekdays']) : [[], null];
    [$fermetures, $errF] = $err === null && $errH === null ? pclTourneeFermetures(is_array($b['fermetures'] ?? null) ? $b['fermetures'] : []) : [[], null];
    if (($e = $err ?? $errH ?? $errF) !== null) { http_response_code(400); return ['error' => $e]; }
    // Sans compte du magasin : le refus que l'assistant affichait déjà (« Connectez le compte TF Buddy du magasin… »), mais
    if (!tfaAvecMagasin()) { http_response_code(403); $x = pclRefusDit(['code' => 403, 'corps' => null], 'la création des tournées'); return $x + ['error' => $x['texte']]; }
    if (($x = tfaBonMagasin($shop, 'la création des tournées')) !== null) { return $x; }
    $base = '/panel/shops/' . $shop . '/franchise/';
    [$ok, $r] = tfaEcrireMagasin('POST', $base . 'delivery-routes/save', $route);
    if (!$ok) {
        // Sans réponse, la tournée a pu être créée : rien n'est renvoyé, la liste des tournées se relit avant de recommencer.
        if (!empty($r['incertain'])) { http_response_code(504); return ['ok' => false, 'incertain' => true, 'relire' => true, 'error' => PCL_INCERTAIN]; }
        if (!empty($r['magasinExpire'])) { return tfaRefusMagasin('La session TF Buddy du magasin a expiré : reconnectez-vous, puis recommencez.') + ['magasinExpire' => true]; }
        // Le texte du refus est ce que l'assistant affiche.
        if ($r['refus']) { http_response_code(403); $x = pclRefusDit($r, 'la création des tournées'); return $x + ['error' => $x['texte']]; }
        return pclEchec($r, 'la tournée');
    }
    $id = (int) (pclDonnee($r['corps'])['id'] ?? 0);
    if ($id <= 0) { http_response_code(502); return ['error' => 'TF Buddy n’a pas rendu le numéro de la tournée : relisez la liste des tournées avant de recommencer.']; }
    // Un horaire ou une fermeture resté sans réponse a pu passer : il n'est pas renvoyé, il est dit à relire.
    $motif = static fn (array $x): string => !empty($x['incertain']) ? 'sans réponse : relisez la tournée' : pclMotif($x);
    $notes = []; $okH = 0;
    foreach ($horaires as $h) {
        unset($h['id']);   // une tournée neuve n'a pas encore de créneau : jamais le numéro d'un autre
        [$okX, $x] = tfaEcrireMagasin('POST', $base . 'delivery-hub/schedule-save', ['route_id' => $id] + array_filter($h, static fn ($v) => $v !== null));
        if ($okX) { $okH++; } else { $notes[] = 'l’horaire du ' . PCL_JOURS[$h['weekday']] . ' (' . $motif($x) . ')'; }
    }
    foreach ($fermetures as $f) {
        [$okX, $x] = tfaEcrireMagasin('POST', $base . 'delivery-hub/closure-save', ['route_id' => $id] + $f);
        if (!$okX) { $notes[] = 'la fermeture du ' . date('d/m/Y', strtotime($f['date'])) . ' (' . $motif($x) . ')'; }
    }
    { journalAdd('dashboard', 'clients', null, 'Magasin ' . $shop . ' : tournée « ' . $route['name'] . ' » (' . $id . ') créée dans TF Buddy, ' . count($horaires) . ' horaire(s), ' . count($fermetures) . ' fermeture(s)'); }
    return ['ok' => true, 'id' => $id, 'nom' => $route['name'], 'depart' => $route['start_time'], 'horaires' => $okH,
        'avertissement' => $notes ? 'La tournée est créée, mais TF Buddy n’a pas pris ' . implode(' ; ', $notes) . '.' : null, 'compte' => $r['compte'] ?? 'magasin'];
}
