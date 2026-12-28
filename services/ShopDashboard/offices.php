<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use App\User\Services\B2B\BelgianCompanyRegister;
use DateTimeImmutable;
use InvalidArgumentException;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/bureaux_dev.php, panel/src/clients_panel.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

function bdvHorsZoneCopie(array $x): array
{
    $d = is_array($x['d'] ?? null) ? $x['d'] : [];
    return ['id' => (int) $x['id'], 'origine' => in_array($d['origine'] ?? '', ['landing', 'webshop'], true) ? $d['origine'] : null,
        'distance' => isset($d['distance']) && is_numeric($d['distance']) ? (float) $d['distance'] : null,
        'recue' => ($d['_tfbuddy'] ?? '') === 'ok', 'erreurs' => array_values((array) ($x['erreurs'] ?? [])),
        'statut' => (string) ($x['statut'] ?? 'hors_zone'), 'officeId' => $x['officeId'] ?? null];
}

function bdvHorsZoneFusion(?array $orig, array $copies): array
{
    $cle = static fn (string $e, string $cp): string => mb_strtolower(trim($e)) . '|' . preg_replace('/\s+/', '', strtoupper($cp));
    $t = static fn (?string $s): int => $s ? (int) strtotime($s) : 0;
    $pris = [];
    $lignes = [];
    $parCle = [];
    foreach ($orig ?? [] as $i => $o) { $parCle[$cle((string) $o['email'], (string) $o['cp'])][] = $i; }
    // Les copies les plus récentes d'abord : chacune prend l'original libre le plus proche.
    usort($copies, static fn ($a, $b) => strcmp((string) $b['le'], (string) $a['le']) ?: $b['id'] <=> $a['id']);
    $copieDe = [];
    foreach ($copies as $c) {
        $best = null;
        foreach ($parCle[$cle((string) $c['email'], (string) $c['cp'])] ?? [] as $i) {
            if (isset($pris[$i])) { continue; }
            $ecart = abs($t($orig[$i]['recue']) - $t($c['le']));
            if ($best === null || $ecart < $best[1]) { $best = [$i, $ecart]; }
        }
        if ($best !== null) { $pris[$best[0]] = true; $copieDe[$best[0]] = $c; }
        else { $lignes[] = ['tfb' => null, 'copie' => bdvHorsZoneCopie($c), 'cp' => (string) $c['cp'], 'ville' => (string) $c['ville'], 'societe' => (string) $c['societe'],
            'personnes' => (int) $c['personnes'] > 0 ? (int) $c['personnes'] : null, 'email' => (string) $c['email'], 'le' => (string) $c['le']]; }
    }
    foreach ($orig ?? [] as $i => $o) {
        $c = $copieDe[$i] ?? null;
        $lignes[] = ['tfb' => ['id' => (int) $o['id'], 'statut' => (string) $o['statut'], 'mail' => $o['mail'] ?? null],
            'copie' => $c !== null ? bdvHorsZoneCopie($c) : null, 'cp' => (string) $o['cp'], 'ville' => (string) ($o['ville'] !== '' ? $o['ville'] : ($c['ville'] ?? '')),
            'societe' => (string) ($o['societe'] !== '' ? $o['societe'] : ($c['societe'] ?? '')), 'personnes' => $o['personnes'] ?? ($c !== null && (int) $c['personnes'] > 0 ? (int) $c['personnes'] : null),
            'email' => (string) $o['email'], 'le' => (string) ($c['le'] ?? $o['recue'] ?? '')];
    }
    foreach ($lignes as &$l) {
        $l['ouverte'] = !(($l['tfb']['statut'] ?? '') === 'closed' || ($l['copie']['statut'] ?? '') === 'reprise');
    }
    unset($l);
    usort($lignes, static fn ($a, $b) => strcmp($b['le'], $a['le']) ?: (($b['tfb']['id'] ?? 0) <=> ($a['tfb']['id'] ?? 0)) ?: (($b['copie']['id'] ?? 0) <=> ($a['copie']['id'] ?? 0)));
    return $lignes;
}

const PCL_LIMITE = 50;

const PCL_DELAI_COCKPIT_PANEL = 8;

/** Le filtre du compte en ligne des particuliers : ceux qui ont un compte webshop, ceux qui n'en ont pas. */
const PCL_FILTRES_COMPTE = ['en_ligne', 'sans_compte'];

const PCL_TYPES_CLIENT = ['standard', 'vip', 'restaurant', 'hotel', 'wholesale', 'other'];

const PCL_MODES = ['delivery', 'pickup', 'both'];

const PCL_SCORES = ['A', 'B', 'C', 'D'];

/** Les coordonnées qu'un magasin peut écrire (PATCH /clients/{id}). */
const PCL_CHAMPS_COORD = ['name', 'surname', 'company_name', 'tax_number', 'street', 'street_number', 'city', 'zip', 'comment', 'phone', 'email', 'peppol_identifier'];

/** Les schémas Peppol contrôlés de près ; les autres : quatre chiffres, deux-points, l'identifiant. */
const PCL_PEPPOL_FORMES = ['0208' => ['/^\d{10}$/', 'un numéro d’entreprise belge à 10 chiffres (0208:0123456789)'], '9925' => ['/^BE\d{10}$/', 'BE et 10 chiffres (9925:BE0123456789)'],
    '0088' => ['/^\d{13}$/', 'un GLN à 13 chiffres (0088:5412345000013)'], '9944' => ['/^NL\d{9}B\d{2}$/', 'une TVA néerlandaise (9944:NL123456789B01)'],
    '9957' => ['/^FR[0-9A-Z]{2}\d{9}$/', 'une TVA française (9957:FR12345678901)'], '9930' => ['/^DE\d{9}$/', 'une TVA allemande (9930:DE123456789)']];

const PCL_STATUTS_COMMANDE = [1 => 'à préparer', 2 => 'prête', 3 => 'remise', 4 => 'pas retirée'];

const PCL_SEGMENTS_BUREAU = ['horeca', 'retail', 'corporate', 'event'];

/** Une fiche de client telle que l'écran la reçoit (le reste de la réponse de TF Buddy ne sort pas). */
const PCL_CHAMPS_FICHE = ['id', 'id_main_shop', 'is_b2b', 'name', 'surname', 'company_name', 'tax_number', 'can_deferral', 'street', 'street_number',
    'city', 'zip', 'comment', 'phone', 'email', 'payment_terms', 'personal_discount_percent', 'create_timestamp', 'peppol_identifier', 'peppol_verified',
    'invoice_name', 'invoice_address', 'invoice_postal_code', 'invoice_city', 'invoice_country', 'locale'];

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

/**
 * Les conditions d'une fiche : paiement différé, délai de paiement, remise personnelle, dans
 * la forme de TF Buddy (PATCH /clients/{id} : can_deferral 0/1, payment_terms en jours, personal_discount_percent). Un
 * particulier (`$b2b` faux) n'a que la remise, comme au panel.
 */
function pclConditions(array $d, bool $b2b): array
{
    $out = [];
    $vide = static fn ($v) => $v === null || (is_string($v) && trim($v) === '');
    if ($b2b && array_key_exists('differe', $d)) { $out['can_deferral'] = !empty($d['differe']) ? 1 : 0; }
    if ($b2b && array_key_exists('delai', $d)) {
        $n = pclDecimal($d['delai']);
        if (!$vide($d['delai']) && ($n === null || $n < 0 || $n > 365 || floor($n) !== $n)) { throw new InvalidArgumentException('délai de paiement : un nombre de jours, de 0 à 365'); }
        $out['payment_terms'] = $n === null ? 0 : (int) $n;
    }
    if (array_key_exists('remise', $d)) {
        $n = pclDecimal($d['remise']);
        if (!$vide($d['remise']) && ($n === null || $n < 0 || $n > 100)) { throw new InvalidArgumentException('remise personnelle : un pourcentage de 0 à 100'); }
        $out['personal_discount_percent'] = $n === null ? 0.0 : round($n, 2);
    }
    return $out;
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

function pclNomComplet(string $prenom, string $nom): bool
{
    return preg_match('/\p{L}/u', $prenom) === 1 && preg_match('/\p{L}/u', $nom) === 1;
}

/** Le texte où chercher un client : nom, société, TVA, e-mail, et les chiffres du téléphone. */
function pclCle(array $c): string
{
    return mb_strtolower(implode(' ', [$c['nom'], $c['prenom'], $c['nomFam'], $c['societe'], $c['tva'], $c['email'], $c['ville'],
        preg_replace('/\D+/', '', $c['tel'])]));
}

/** Ce que la liste des particuliers montre : le téléphone en partie. */
function pclLigneParticulier(array $c): array
{
    return ['id' => $c['id'], 'nom' => $c['nom'], 'tel' => pclMasqueTel($c['tel']), 'email' => $c['email'] !== '', 'ville' => $c['ville'],
        'cp' => $c['cp'], 'remise' => $c['remise'], 'cree' => $c['cree'],
        'enLigne' => ($c['connexion'] ?? '') !== '', 'connexion' => ($c['connexion'] ?? '') !== '' ? $c['connexion'] : null,
        'incomplet' => !pclNomComplet($c['prenom'] ?? '', $c['nomFam'] ?? '')];
}

/** Le niveau d'alerte d'un crédit utilisé (les seuils du panel) : danger ≥ 100 %, attention ≥ 80 %, moyen ≥ 50 %. */
function pclAlerteCredit(?float $pct): ?string
{
    if ($pct === null) { return null; }
    return $pct >= 100 ? 'danger' : ($pct >= 80 ? 'attention' : ($pct >= 50 ? 'moyen' : 'ok'));
}

/** Le crédit d'une entreprise : la limite (profil), l'utilisé (factures impayées, ou ce que dit le panel). */
function pclCredit(?bool $actif, ?float $limite, ?float $utilise): ?array
{
    if (!$actif && ($limite === null || $limite <= 0)) { return null; }
    $pct = $limite !== null && $limite > 0 && $utilise !== null ? round(100 * $utilise / $limite, 1) : null;
    return ['actif' => (bool) $actif, 'limite' => $limite, 'utilise' => $utilise !== null ? round($utilise, 2) : null, 'pct' => $pct, 'alerte' => pclAlerteCredit($pct)];
}

function pclEntreprisePanel(array $c): array
{
    $p = is_array($c['profile'] ?? null) ? $c['profile'] : [];
    $r = is_array($c['recurrence'] ?? null) ? $c['recurrence'] : [];
    $k = is_array($c['credit'] ?? null) ? $c['credit'] : [];
    $credit = $k ? pclCredit(!empty($k['enabled']), pclNombre($k['limit'] ?? null), pclNombre($k['used'] ?? null)) : null;
    if ($credit !== null && pclNombre($k['percent_used'] ?? null) !== null) { $credit['pct'] = round((float) $k['percent_used'], 1); $credit['alerte'] = pclAlerteCredit($credit['pct']); }
    $c['is_b2b'] = 1;
    return ['id' => (int) ($c['id'] ?? 0), 'nom' => pclNom($c), 'tva' => pclTexte($c['tax_number'] ?? ''), 'ville' => pclTexte($c['city'] ?? ''),
        'email' => pclTexte($c['email'] ?? '') !== '', 'tel' => pclTexte($c['phone'] ?? '') !== '',
        'score' => in_array(strtoupper(pclTexte($p['score'] ?? '')), PCL_SCORES, true) ? strtoupper(pclTexte($p['score'])) : null,
        'type' => pclTexte($p['client_type'] ?? '') ?: null, 'mode' => pclTexte($p['service_mode'] ?? '') ?: null,
        'n12' => (int) ($c['orders_12m'] ?? 0), 'ca12' => round((float) ($c['ca_12m'] ?? 0), 2), 'panier' => pclNombre($c['avg_ticket'] ?? null),
        'dernier' => substr(pclTexte($c['last_order_at'] ?? ''), 0, 10) ?: null, 'premier' => substr(pclTexte($c['first_order_at'] ?? ''), 0, 10) ?: null,
        'cycle' => pclNombre($r['median_days'] ?? null), 'recurrence' => pclTexte($r['status'] ?? '') ?: null, 'depuis' => isset($r['days_since_last']) ? (int) $r['days_since_last'] : null,
        'differe' => !empty($c['can_deferral']), 'credit' => $credit, 'manques' => pclManques($c),
        // la note du profil ; les seuils de TF Buddy qui disent pourquoi une entreprise est « inactive ».
        'cherche' => pclCherche($c), 'notes' => pclTexte($p['notes'] ?? '') ?: null,
        'seuilInactif' => isset($r['inactif_threshold_days']) ? (int) $r['inactif_threshold_days'] : null, 'minCommandes' => isset($r['min_orders_for_score']) ? (int) $r['min_orders_for_score'] : null];
}

function pclCherche(array $c): string
{
    $mail = mb_strtolower(pclTexte($c['email'] ?? ''));
    $tel = preg_replace('/\D+/', '', pclTexte($c['phone'] ?? $c['tel'] ?? ''));
    return trim($mail . ' ' . $tel);
}

/** Une commande récente d'une entreprise (`recent[]` de …/b2b/clients/{id}/orders, comme la fiche du panel). */
function pclCommande(array $x): array
{
    $s = (int) ($x['id_order_status'] ?? 0);
    return ['id' => (int) ($x['id'] ?? 0), 'date' => substr(pclTexte($x['date'] ?? ''), 0, 10), 'montant' => pclNombre($x['amount'] ?? null),
        'statut' => PCL_STATUTS_COMMANDE[$s] ?? null, 'ticket' => pclTexte($x['ticket_key'] ?? '') ?: null,
        'transaction' => is_numeric($x['id_transaction'] ?? null) && (int) $x['id_transaction'] > 0 ? (int) $x['id_transaction'] : null];
}

/** Une liste {id, name} d'un dictionnaire B2B de TF Buddy, réduite à [{id, nom}] (le reste ne sort pas). */
function pclDico($l): array
{
    $out = [];
    foreach (pclItems($l) as $x) {
        if (!is_array($x) || (int) ($x['id'] ?? 0) <= 0) { continue; }
        $out[] = ['id' => (int) $x['id'], 'nom' => pclTexte($x['name'] ?? $x['label'] ?? '') ?: 'n° ' . (int) $x['id']];
    }
    return $out;
}

/** Des numéros choisis (une liste d'entiers positifs, sans doublon, 50 au plus). */
function pclIds($v): array
{
    $out = [];
    foreach (is_array($v) ? $v : [] as $x) { if (is_numeric($x) && (int) $x > 0 && (float) $x === (float) (int) $x) { $out[(int) $x] = true; } }
    return array_slice(array_keys($out), 0, 50);
}

function pclAttributs(int $shop, int $id): array
{
    $d = pclTf('GET', '/panel/shops/' . $shop . '/b2b/dictionaries', null, 25, false, PCL_DELAI_COCKPIT_PANEL);
    $a = pclTf('GET', '/panel/shops/' . $shop . '/b2b/clients/' . $id . '/attributes', null, 25, false, PCL_DELAI_COCKPIT_PANEL);
    if (!($d['code'] >= 200 && $d['code'] < 300 && is_array($d['corps'])) || !($a['code'] >= 200 && $a['code'] < 300 && is_array($a['corps']))) {
        $r = $d['code'] >= 200 && $d['code'] < 300 ? $a : $d;
        return ['ok' => false, 'motif' => !empty($r['refus']) ? 'TF Buddy ne donne pas le classement à votre compte.' : 'TF Buddy ne rend pas le classement (' . pclMotif($r) . ').'];
    }
    $D = is_array($d['corps']['data'] ?? null) && !isset($d['corps']['types']) ? $d['corps']['data'] : $d['corps'];
    $A = is_array($a['corps']['data'] ?? null) && !array_key_exists('interest_ids', $a['corps']) ? $a['corps']['data'] : $a['corps'];
    $un = static fn ($v) => is_numeric($v) && (int) $v > 0 ? (int) $v : null;
    return ['ok' => true, 'types' => pclDico($D['types'] ?? []), 'secteurs' => pclDico($D['sectors'] ?? []), 'interets' => pclDico($D['interests'] ?? []), 'departements' => pclDico($D['departments'] ?? []),
        'choix' => ['type' => $un($A['id_b2b_client_type'] ?? null), 'secteur' => $un($A['id_b2b_client_sector'] ?? null), 'interets' => pclIds($A['interest_ids'] ?? []), 'departements' => pclIds($A['department_ids'] ?? [])]];
}

/**
 * Le classement envoyé (POST …/b2b/clients/{id}/attributes), contrôlé contre les dictionnaires relus : un numéro que la
 * marque ne connaît pas ne part pas. Lève InvalidArgumentException.
 */
function pclAttributsCorps(array $ch, array $dico): array
{
    $ids = static fn (array $L) => array_column($L, 'id');
    $un = static function ($v, array $permis, string $quoi): ?int {
        if ($v === null || $v === '' || $v === 0 || $v === '0') { return null; }
        if (!is_numeric($v) || !in_array((int) $v, $permis, true)) { throw new InvalidArgumentException($quoi . ' inconnu de TF Buddy : relisez la fiche'); }
        return (int) $v;
    };
    $plusieurs = static function ($v, array $permis, string $quoi): array {
        $L = pclIds($v);
        if (array_diff($L, $permis)) { throw new InvalidArgumentException($quoi . ' inconnu de TF Buddy : relisez la fiche'); }
        return $L;
    };
    return ['id_b2b_client_type' => $un($ch['type'] ?? null, $ids($dico['types']), 'type B2B'), 'id_b2b_client_sector' => $un($ch['secteur'] ?? null, $ids($dico['secteurs']), 'secteur'),
        'interest_ids' => $plusieurs($ch['interets'] ?? [], $ids($dico['interets']), 'centre d’intérêt'), 'department_ids' => $plusieurs($ch['departements'] ?? [], $ids($dico['departements']), 'département')];
}

/** Les KPI du tableau de bord B2B de TF Buddy (`kpi.b2b_*` : {value, mom_pct, yoy_pct}) dans la forme de l'écran. */
function pclKpisPanel(array $kpi): array
{
    $map = ['ventes' => 'b2b_sales', 'tickets' => 'b2b_transactions', 'panier' => 'b2b_avg_ticket', 'clients' => 'b2b_unique_clients', 'part' => 'b2b_share_pct', 'factures' => 'b2b_invoices'];
    $out = [];
    foreach ($map as $k => $src) {
        $x = is_array($kpi[$src] ?? null) ? $kpi[$src] : [];
        $out[$k] = ['v' => pclNombre($x['value'] ?? null), 'mom' => pclNombre($x['mom_pct'] ?? null), 'yoy' => pclNombre($x['yoy_pct'] ?? null)];
    }
    $out['factures']['ca'] = pclNombre(is_array($kpi['b2b_invoices'] ?? null) ? ($kpi['b2b_invoices']['inv_sum'] ?? null) : null);
    return $out;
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

/** GET /dashboard/clients/particuliers — la recherche dans les particuliers du magasin. */
function ep_clients_particuliers(): array
{
    $shop = pclShop();
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    $lu = null;
    $l = pclListe($shop, 'b2c', !empty($_GET['frais']), $lu);
    if ($l === null) { http_response_code(502); return ['error' => 'les particuliers du magasin ne se lisent pas dans TF Buddy']; }
    $q = mb_substr(pclTexte($_GET['q'] ?? ''), 0, 80);
    $f = in_array(pclTexte($_GET['filtre'] ?? ''), ['remise', 'incomplet'], true) ? pclTexte($_GET['filtre']) : '';
    $compte = in_array(pclTexte($_GET['compte'] ?? ''), PCL_FILTRES_COMPTE, true) ? pclTexte($_GET['compte']) : '';
    $t = pclChercher(array_values($l), $q, $f, $compte);
    return ['shop' => $shop, 'total' => count($l), 'trouves' => count($t), 'q' => $q, 'filtre' => $f, 'compte' => $compte,
        'clients' => array_map(pclLigneParticulier(...), array_slice($t, 0, PCL_LIMITE)), 'limite' => PCL_LIMITE,
        'avecRemise' => count(array_filter($l, static fn ($c) => ($c['remise'] ?? 0) > 0)),
        'enLigne' => count(array_filter($l, static fn ($c) => ($c['connexion'] ?? '') !== '')),
        'incomplets' => count(array_filter($l, static fn ($c) => !pclNomComplet($c['prenom'] ?? '', $c['nomFam'] ?? ''))),
        'aMettreEnForme' => count(array_filter($l, static fn ($c) => pcnProposer(['id' => $c['id'], 'name' => $c['prenom'] ?? '', 'surname' => $c['nomFam'] ?? '', 'email' => $c['email'] ?? '']) !== null)), 'lu' => $lu ? date('H:i', $lu) : null];
}

/** Les treize mois de la courbe du CA, jusqu'au mois en cours (le même mois un an plus tôt compris). Fonction pure. */
function pclMois(string $aujourdhui): array
{
    $debut = new \DateTimeImmutable(substr($aujourdhui, 0, 7) . '-01');
    return array_map(static fn (int $i): string => $debut->modify('-' . $i . ' months')->format('Y-m'), range(12, 0));
}

/** Le nombre de jours, en médiane, entre deux jours d'achat ; null sous trois jours d'achat. Fonction pure. */
function pclCycle(array $jours): ?int
{
    $jours = array_values(array_unique($jours)); sort($jours);
    if (count($jours) < 3) { return null; }
    $ecarts = [];
    for ($i = 1; $i < count($jours); $i++) { $ecarts[] = (int) round((strtotime($jours[$i]) - strtotime($jours[$i - 1])) / 86400); }
    sort($ecarts); $m = intdiv(count($ecarts), 2);
    return count($ecarts) % 2 ? $ecarts[$m] : (int) round(($ecarts[$m - 1] + $ecarts[$m]) / 2);
}

/**
 * Le chiffre d'affaires facturé par client, TVA comprise, notes de crédit déduites : [id => {n, ca, dernier, cycle, mois}].
 * `n`, `ca`, `dernier` et `cycle` (jours entre deux factures) vont de `$du` à `$au` ; `mois` prend en entier les mois de cette période. Une facture
 * entièrement créditée ne compte pas. Fonction pure.
 */
function pclFacturesParClient(array $factures, int $shop, string $du, string $au): array
{
    $out = []; $jours = [];
    foreach ($factures as $f) {
        if (!is_array($f) || !achAMoi($f, $shop)) { continue; }
        $id = (int) ($f['id_client'] ?? 0);
        $jour = caiJour($f['invoiced_date'] ?? '');
        $montant = facFacture($f)['montant'];
        if ($id <= 0 || $jour < substr($du, 0, 7) . '-01' || $jour > $au || abs($montant) < 0.005) { continue; }
        $out[$id] ??= ['n' => 0, 'ca' => 0.0, 'dernier' => null, 'cycle' => null, 'mois' => []];
        $m = substr($jour, 0, 7);
        $out[$id]['mois'][$m] = round(($out[$id]['mois'][$m] ?? 0.0) + $montant, 2);
        if ($jour < $du) { continue; }
        $out[$id]['n']++;
        $out[$id]['ca'] = round($out[$id]['ca'] + $montant, 2);
        $out[$id]['dernier'] = max($out[$id]['dernier'] ?? '', $jour); $jours[$id][] = $jour;
    }
    foreach ($jours as $id => $J) { $out[$id]['cycle'] = pclCycle($J); }
    return $out;
}

/**
 * Les factures des douze derniers mois du magasin, par client, gardées un quart d'heure ; null si une année ne se lit pas.
 * `avant` : le CA des douze mois précédents, null si leur première année ne se lit pas.
 */
function pclFacturesDouzeMois(int $shop, string $aujourdhui, bool $frais = false): ?array
{
    $du = date('Y-m-d', strtotime($aujourdhui . ' -12 months')); $duAvant = date('Y-m-d', strtotime($du . ' -12 months')); $auAvant = date('Y-m-d', strtotime($du . ' -1 day'));
    $cle = 'b2b-invoices-2|' . $shop . '|' . $aujourdhui;
    $garde = $frais ? null : ReadingStore::get($cle, 900);
    if (is_array($garde)) { return $garde; }
    $chemins = [];
    foreach (range((int) substr($duAvant, 0, 4), (int) substr($aujourdhui, 0, 4)) as $an) { $chemins[$an] = '/shops/' . $shop . '/invoices?date=' . $an; }
    $L = []; $avantLu = true;
    foreach (ShopDashboard::api()->getMany($chemins, 40) as $an => $r) {
        if ((int) $r['code'] === 404) { continue; }   // une année sans facture
        if (empty($r['success']) && $an < (int) substr($du, 0, 4)) { $avantLu = false; continue; }
        if (empty($r['success'])) { return null; }
        array_push($L, ...achListe($r['data']));
    }
    $out = pclFacturesParClient($L, $shop, $du, $aujourdhui); $avant = $avantLu ? pclFacturesParClient($L, $shop, $duAvant, $auAvant) : [];
    foreach ($out as $id => &$f) { $f['avant'] = $avantLu ? (float) ($avant[$id]['ca'] ?? 0) : null; }
    unset($f);
    ReadingStore::put($cle, $out);
    return $out;
}

/**
 * Les mois d'une entreprise qui commande sans facture, d'après ses commandes ; null si elles n'y sont pas toutes
 * (`$n12`, le nombre que TF Buddy compte sur douze mois, avec ou sans les commandes pas retirées). Fonction pure.
 */
function pclMoisCommandes(array $commandes, int $n12, string $du, string $au): ?array
{
    $C = array_filter($commandes, static fn ($c) => is_array($c) && caiJour($c['date'] ?? '') >= substr($du, 0, 7) . '-01' && caiJour($c['date'] ?? '') <= $au);
    $n = static fn (array $l): int => count(array_filter($l, static fn ($c) => caiJour($c['date']) >= $du));
    $retirees = array_filter($C, static fn ($c) => (int) ($c['id_order_status'] ?? 0) !== 4);
    $C = $n($C) === $n12 ? $C : ($n($retirees) === $n12 ? $retirees : null);
    if ($C === null) { return null; }
    $out = [];
    foreach ($C as $c) { $m = substr(caiJour($c['date']), 0, 7); $out[$m] = round(($out[$m] ?? 0.0) + (pclNombre($c['amount'] ?? null) ?? 0.0), 2); }
    return $out;
}

/**
 * GET /dashboard/clients/entreprises — les entreprises du magasin. `ca_12m` de TF Buddy laisse de côté les ventes
 * facturées sans commande : le CA est celui des factures quand il le dépasse, jamais la somme des deux (une commande
 * facturée compterait deux fois). `facturesLues` : faux quand les factures ne se lisent pas, seules restent les commandes.
 */
function ep_clients_entreprises(): array
{
    $shop = pclShop();
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    $r = pclTf('GET', '/panel/shops/' . $shop . '/b2b/clients?type=b2b&with_profile=1&limit=1000&offset=0');
    if ($r['code'] >= 200 && $r['code'] < 300 && is_array($r['corps'])) {
        $items = pclItems($r['corps']);
        $l = array_values(array_filter(array_map(static fn ($c) => is_array($c) ? pclEntreprisePanel($c) : null, $items), static fn ($c) => $c !== null && $c['id'] > 0));
        // liste du panel ne le porte pas ; la liste de base (`/shops/{s}/clients?type=b2b`, gardée un quart d'heure) le dit.
        $avecPeppol = array_filter($items, static fn ($c) => is_array($c) && array_key_exists('peppol_identifier', $c));
        if ($l && !$avecPeppol) {
            $lu = null;
            $base = pclListe($shop, 'b2b', false, $lu) ?? [];
            foreach ($l as &$e) {
                if (in_array('peppol_forme', (array) ($base[$e['id']]['manques'] ?? []), true)) { $e['manques'][] = 'peppol_forme'; }
            }
            unset($e);
        }
        $auj = date('Y-m-d');
        $fac = pclFacturesDouzeMois($shop, $auj, !empty($_GET['frais']));
        foreach ($l as &$e) {
            $f = $fac[$e['id']] ?? null;
            $e['origine'] = 'commandes'; $e['mois'] = null; $e['avant'] = null;
            if ($f === null || $f['ca'] <= $e['ca12']) { continue; }
            $e = ['n12' => $f['n'], 'ca12' => (float) $f['ca'], 'dernier' => $f['dernier'], 'origine' => 'factures', 'mois' => $f['mois'], 'avant' => $f['avant'], 'cycle' => $f['cycle'], 'panier' => round($f['ca'] / $f['n'], 2)] + $e;
        }
        unset($e);
        return ['shop' => $shop, 'source' => 'panel', 'compte' => $r['compte'], 'facturesLues' => $fac !== null, 'mois' => pclMois($auj), 'entreprises' => $l, 'total' => count($l),
            'incompletes' => count(array_filter($l, static fn ($c) => $c['manques'] !== []))];
    }
    $refus = pclRefusDit($r, 'le profil commercial des entreprises (score, crédit, récurrence)');
    http_response_code(502);
    return ['error' => $refus['texte'], 'panel' => $refus];
}

/** GET /dashboard/clients/fiche — un client du magasin : ses coordonnées, son profil, ses factures, ses 12 mois. */
function ep_clients_fiche(): array
{
    $shop = pclShop();
    $id = (int) ($_GET['id'] ?? 0);
    if ($shop <= 0 || $id <= 0) { http_response_code(400); return ['error' => 'shop et id attendus']; }
    $r = pclTf('GET', '/shops/' . $shop . '/clients/' . $id);
    if ($r['code'] === 404) { http_response_code(404); return ['error' => 'ce client n’est pas un client de ce magasin dans TF Buddy']; }
    if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($r['corps'])) { http_response_code(502); return ['error' => 'fiche illisible : ' . pclMotif($r)]; }
    $c = is_array($r['corps']['client'] ?? null) ? $r['corps']['client'] : $r['corps'];
    $p = is_array($r['corps']['profile'] ?? null) ? $r['corps']['profile'] : null;
    $client = array_intersect_key(pclPropre($c), array_flip(PCL_CHAMPS_FICHE));
    $client['nom'] = pclNom($c);
    $client['connexion'] = substr(pclTexte($c['last_login_at'] ?? ''), 0, 10) ?: null;
    $b2b = !empty($c['is_b2b']);
    $out = ['shop' => $shop, 'id' => $id, 'b2b' => $b2b, 'client' => $client, 'manques' => $b2b ? pclManques($c) : [],
        'profil' => $p ? ['score' => pclTexte($p['score'] ?? '') ?: null, 'type' => pclTexte($p['client_type'] ?? '') ?: null, 'mode' => pclTexte($p['service_mode'] ?? '') ?: null,
            'creditActif' => !empty($p['credit_enabled']), 'creditLimite' => pclNombre($p['credit_limit'] ?? null), 'statut' => pclTexte($p['status'] ?? '') ?: null,
            'depuis' => substr(pclTexte($p['joined_at'] ?? ''), 0, 10) ?: null, 'notes' => pclTexte($p['notes'] ?? '') ?: null] : null];
    // Les impayés (le crédit utilisé = ce qui reste impayé), pour une entreprise : la lecture et le calcul de Factures
    if ($b2b) {
        [$F, $rf] = facImpayees($shop, $id);
        if ($F !== null) {
            $res = facImpayesResume($F);
            $out['impayes'] = ['resume' => $res, 'factures' => $F];
            $out['credit'] = $p ? pclCredit(!empty($p['credit_enabled']), pclNombre($p['credit_limit'] ?? null), $res['montant']) : null;
        } else {
            $out['impayes'] = null;
            $out['impayesMotif'] = !empty($rf['refus']) ? 'TF Buddy ne donne pas les factures non payées de ce client à votre compte.' : 'TF Buddy ne rend pas les factures non payées de ce client (' . pclMotif($rf) . ').';
        }
        // Les commandes de l'entreprise : la route du panel, tentée (refusée tant que l'accès de service manque).
        $o = pclTf('GET', '/panel/shops/' . $shop . '/b2b/clients/' . $id . '/orders?limit=20');
        // La forme du panel (details.twig:9) : {orders_12m, ca_12m, avg_ticket, last_order_at, recurrence, recent: [{id, date,
        $rec = $o['code'] >= 200 && $o['code'] < 300 && is_array($o['corps']) ? ($o['corps']['recent'] ?? null) : null;
        $out['commandes'] = is_array($rec) ? array_map(pclCommande(...), array_slice(array_values(array_filter($rec, 'is_array')), 0, 20)) : null;
        if ($out['commandes'] === null) { $out['commandesMotif'] = $o['refus'] ? 'TF Buddy ne donne pas les commandes d’une entreprise à votre compte.' : pclMotif($o); }
        $out['attributs'] = pclAttributs($shop, $id);
    }
    // Twelve months, as TF Buddy counts them; the time between two orders is its own figure too.
    if ($b2b) {
        $k = is_array($o['corps']) ? $o['corps'] : [];
        $out['releve'] = ['ca' => pclNombre($k['ca_12m'] ?? null) ?? 0.0, 'n' => (int) ($k['orders_12m'] ?? 0), 'premier' => null,
            'dernier' => substr(pclTexte($k['last_order_at'] ?? ''), 0, 10) ?: null, 'cycle' => pclNombre($k['recurrence'] ?? null)];
        // La courbe d'une entreprise sans facture : toutes ses commandes de l'année, relues si les vingt premières ne suffisent pas.
        $auj = date('Y-m-d'); $du = date('Y-m-d', strtotime($auj . ' -12 months')); $n12 = $out['releve']['n'];
        $out['moisCommandes'] = $n12 > 0 && is_array($rec) ? pclMoisCommandes($rec, $n12, $du, $auj) : null;
        if ($out['moisCommandes'] === null && $n12 > 0 && is_array($rec) && count($rec) >= 20) {
            $t = pclTf('GET', '/panel/shops/' . $shop . '/b2b/clients/' . $id . '/orders?limit=' . min(500, $n12 + 60));
            $tout = $t['code'] >= 200 && $t['code'] < 300 && is_array($t['corps']) ? ($t['corps']['recent'] ?? null) : null;
            $out['moisCommandes'] = is_array($tout) ? pclMoisCommandes($tout, $n12, $du, $auj) : null;
        }
    }
    return $out;
}

/** GET /dashboard/clients/analyse — l'analyse B2B d'un mois : le tableau de bord de TF Buddy, sinon le relevé. */
function ep_clients_analyse(): array
{
    $shop = pclShop();
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    $auj = date('Y-m-d');
    $annee = (int) ($_GET['annee'] ?? date('Y'));
    $mois = (int) ($_GET['mois'] ?? date('n'));
    if ($mois < 1 || $mois > 12 || $annee < 2020 || $annee > (int) date('Y')) { http_response_code(400); return ['error' => 'mois invalide']; }
    $cle = sprintf('%04d-%02d', $annee, $mois);
    if ($cle > substr($auj, 0, 7)) { http_response_code(400); return ['error' => 'ce mois n’est pas commencé']; }
    $r = pclTf('GET', '/panel/shops/' . $shop . '/b2b/dashboard?year=' . $annee . '&month=' . $mois);
    if ($r['code'] >= 200 && $r['code'] < 300 && is_array($r['corps']) && is_array($r['corps']['kpi'] ?? null)) {
        $ch = [];
        foreach (array_values((array) ($r['corps']['chart']['months'] ?? $r['corps']['chart'] ?? [])) as $i => $x) {
            if (!is_array($x)) { continue; }
            $ch[] = ['mois' => (int) ($x['month'] ?? $i + 1), 'ventes' => [pclNombre($x['curr_sales'] ?? null), pclNombre($x['prev_sales'] ?? null)],
                'tickets' => [pclNombre($x['curr_txn'] ?? null), pclNombre($x['prev_txn'] ?? null)], 'clients' => [pclNombre($x['curr_uniq'] ?? null), pclNombre($x['prev_uniq'] ?? null)],
                'part' => [pclNombre($x['curr_share'] ?? null), pclNombre($x['prev_share'] ?? null)]];
        }
        // Le chiffre du magasin du mois (`b2b_share_pct.total_sales`) : le « reste du chiffre » à côté de la part B2B.
        $tot = is_array($r['corps']['kpi']['b2b_share_pct'] ?? null) ? pclNombre($r['corps']['kpi']['b2b_share_pct']['total_sales'] ?? null) : null;
        return ['shop' => $shop, 'source' => 'panel', 'annee' => $annee, 'mois' => $mois, 'kpi' => pclKpisPanel($r['corps']['kpi']), 'graphique' => $ch, 'ca' => $tot, 'seuil' => pclSeuilB2b()];
    }
    $refus = pclRefusDit($r, 'le tableau de bord B2B');
    return ['shop' => $shop, 'source' => null, 'annee' => $annee, 'mois' => $mois, 'panel' => $refus, 'kpi' => null, 'graphique' => []];
}

function pclSeuilB2b(): ?float
{
    $r = pclTf('GET', '/admin/global-params/b2b_min_transaction_value', null, 10);
    if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($r['corps'])) { return null; }
    $d = is_array($r['corps']['data'] ?? null) ? $r['corps']['data'] : $r['corps'];
    $v = pclNombre($d['value'] ?? null);
    return $v !== null && $v > 0 ? round($v, 2) : null;
}

function ep_clients_commande(): array
{
    $shop = pclShop();
    $id = (int) ($_GET['id'] ?? 0);
    $client = (int) ($_GET['client'] ?? 0);
    if ($shop <= 0 || $id <= 0 || $client <= 0) { http_response_code(400); return ['error' => 'shop, client et id attendus']; }
    $r = pclTf('GET', '/client-orders/' . $id . '?include=products');
    if ($r['code'] === 404) { http_response_code(404); return ['error' => 'TF Buddy ne connaît pas cette commande']; }
    if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($r['corps'])) { http_response_code($r['refus'] ? 403 : 502); return ['error' => 'la commande ne se lit pas (' . pclMotif($r) . ')']; }
    $o = isset($r['corps']['id']) ? $r['corps'] : (is_array($r['corps']['data'] ?? null) ? $r['corps']['data'] : []);
    $cl = is_array($o['client'] ?? null) ? $o['client'] : [];
    $deQui = (int) ($o['id_client'] ?? $cl['id'] ?? 0);
    if ((int) ($o['id'] ?? 0) !== $id || (int) ($o['id_shop'] ?? 0) !== $shop || ($deQui > 0 && $deQui !== $client)) { http_response_code(404); return ['error' => 'cette commande n’est pas une commande de ce client dans ce magasin']; }
    $lignes = [];
    foreach ((array) ($o['products'] ?? []) as $l) {
        if (!is_array($l)) { continue; }
        $lignes[] = ['nom' => pclTexte($l['product_name'] ?? $l['name'] ?? '') ?: 'produit n° ' . (int) ($l['id_product'] ?? 0), 'portion' => pclTexte($l['product_portion_label'] ?? $l['portion_label'] ?? '') ?: null,
            'quantite' => pclNombre($l['quantity'] ?? null) ?? 0.0, 'prix' => pclNombre($l['unit_gross_price'] ?? null), 'remise' => pclNombre($l['item_discount_value'] ?? null),
            'montant' => pclNombre($l['total_gross_value_after_discount'] ?? null)];
    }
    $s = (int) ($o['id_order_status'] ?? 0);
    return ['ok' => true, 'id' => $id, 'retrait' => substr(pclTexte($o['pick_up_datetime'] ?? ''), 0, 16) ?: null, 'montant' => pclNombre($o['total_order_value'] ?? $o['total_value'] ?? null),
        'commentaire' => pclTexte($o['comment'] ?? '') ?: null, 'statut' => PCL_STATUTS_COMMANDE[$s] ?? null, 'lignes' => $lignes,
        'transaction' => is_numeric($o['id_transaction'] ?? null) && (int) $o['id_transaction'] > 0 ? (int) $o['id_transaction'] : null];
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

/** Le client `id` est-il un client du magasin ? [fiche (client + profil), null] ou [null, [code, erreur]]. */
function pclMien(int $shop, int $id): array
{
    if ($id <= 0) { return [null, [400, 'client manquant']]; }
    $r = pclTf('GET', '/shops/' . $shop . '/clients/' . $id);
    if ($r['code'] === 404) { return [null, [404, 'ce client n’est pas un client de ce magasin dans TF Buddy']]; }
    if ($r['code'] < 200 || $r['code'] >= 300 || !is_array($r['corps'])) { return [null, [502, 'fiche illisible : ' . pclMotif($r)]]; }
    $c = is_array($r['corps']['client'] ?? null) ? $r['corps']['client'] : $r['corps'];
    return [['client' => $c, 'profil' => is_array($r['corps']['profile'] ?? null) ? $r['corps']['profile'] : null], null];
}

/** Les coordonnées envoyées, réduites à ce qu'un magasin peut écrire ('' → null, sauf les champs obligatoires). */
function pclCoordonnees(array $d, array $permis = PCL_CHAMPS_COORD): array
{
    $out = [];
    foreach ($permis as $k) {
        if (!array_key_exists($k, $d)) { continue; }
        $v = is_scalar($d[$k]) || $d[$k] === null ? trim((string) $d[$k]) : '';
        $out[$k] = $v === '' ? null : mb_substr($v, 0, 255);
    }
    if (isset($out['email']) && $out['email'] !== null && !filter_var($out['email'], FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('e-mail invalide'); }
    if (array_key_exists('peppol_identifier', $out)) { $out['peppol_identifier'] = pclPeppol($out['peppol_identifier']); }
    return $out;
}

/** Le profil commercial envoyé (PATCH /shops/{s}/clients/{id}), validé. */
function pclProfil(array $d): array
{
    $out = [];
    if (array_key_exists('score', $d)) { $s = strtoupper(pclTexte($d['score'])); if ($s !== '' && !in_array($s, PCL_SCORES, true)) { throw new InvalidArgumentException('score A, B, C ou D'); } $out['score'] = $s ?: null; }
    if (array_key_exists('type', $d)) { $t = pclTexte($d['type']); if ($t !== '' && !in_array($t, PCL_TYPES_CLIENT, true)) { throw new InvalidArgumentException('type de client inconnu'); } $out['client_type'] = $t ?: null; }
    if (array_key_exists('mode', $d)) { $m = pclTexte($d['mode']); if ($m !== '' && !in_array($m, PCL_MODES, true)) { throw new InvalidArgumentException('mode de service inconnu'); } $out['service_mode'] = $m ?: null; }
    if (array_key_exists('creditActif', $d)) { $out['credit_enabled'] = (bool) $d['creditActif']; }
    if (array_key_exists('creditLimite', $d)) {
        $l = pclNombre($d['creditLimite']);
        if ($d['creditLimite'] !== null && $d['creditLimite'] !== '' && ($l === null || $l < 0 || $l > 1_000_000)) { throw new InvalidArgumentException('limite de crédit invalide'); }
        $out['credit_limit'] = $l;
    }
    if (array_key_exists('credit_enabled', $out)) {
        if ($out['credit_enabled'] && !(($out['credit_limit'] ?? null) > 0)) { throw new InvalidArgumentException('un crédit accordé demande sa limite (en euros)'); }
        if (!$out['credit_enabled']) { $out['credit_limit'] = null; }
    }
    return $out;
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
    if ($r === null) { return [null, tfaRefusMagasin('TF Buddy n’ouvre ' . $quoi . ' qu’à un compte de ce magasin.')]; }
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

/** POST /dashboard/clients/client {shop, action, id?, champs} — créer, modifier, profil, passer en entreprise, supprimer. */
function wr_clients_client(): array
{
    $b = body();
    $shop = pclShop($b);
    $action = pclTexte($b['action'] ?? '');
    $id = (int) ($b['id'] ?? 0);
    $ch = is_array($b['champs'] ?? null) ? $b['champs'] : [];
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    try {
        if ($action === 'creer') {
            $ent = !empty($b['entreprise']);
            if ($ent) {
                $tva = BelgianCompanyRegister::vat(pclTexte($ch['tax_number'] ?? $ch['vat_number'] ?? ''));
                if (!preg_match('/^[A-Z]{2}[0-9A-Z]{6,14}$/', $tva)) { http_response_code(422); return ['error' => 'un numéro de TVA (BE0123456789) est attendu']; }
                $corps = ['vat_number' => $tva] + array_filter(pclCoordonnees($ch, ['company_name', 'street', 'street_number', 'city', 'zip', 'phone', 'email', 'comment']), static fn ($v) => $v !== null);
            } else {
                $corps = array_filter(pclCoordonnees($ch, ['name', 'surname', 'phone', 'email', 'street', 'street_number', 'zip', 'city', 'comment']), static fn ($v) => $v !== null);
                if (empty($corps['surname']) || empty($corps['phone'])) { http_response_code(422); return ['error' => 'le nom et le téléphone sont obligatoires'];  }
            }
            $r = pclTf('POST', '/shops/' . $shop . '/clients', $corps);
            if ($r['code'] < 200 || $r['code'] >= 300) { return pclEchec($r, 'la création du client'); }
            $d = is_array($r['corps']['data'] ?? null) ? $r['corps']['data'] : (is_array($r['corps']) ? $r['corps'] : []);
            pclOublier($shop);
            { journalAdd('dashboard', 'clients', null, 'Magasin ' . $shop . ' : client ' . ($ent ? 'entreprise' : 'particulier') . ' n° ' . (int) ($d['id'] ?? 0) . ' créé dans TF Buddy'); }
            return ['ok' => true, 'id' => (int) ($d['id'] ?? 0), 'cree' => !empty($r['corps']['client_created']), 'rattache' => !empty($r['corps']['shop_assignment_created']), 'compte' => $r['compte']];
        }
        [$f, $err] = pclMien($shop, $id);
        if ($err !== null) { http_response_code($err[0]); return ['error' => $err[1]]; }
        if ($action === 'modifier') {
            // magasin seul ; les coordonnées seules passent comme avant (les trois comptes).
            $b2b = !empty($f['client']['is_b2b']);
            // /clients/{id} « rejette les champs commerciaux du magasin » et payment_terms n'est pas dans ses champs
            // (spécification, ClientGlobalUpdateInput) ; aucune autre route ne le prend en modification, et le nouvel écran
            // Entreprises du panel le montre sans le modifier (index.twig:1890). Il se choisit à chaque facture différée.
            $cond = pclConditions(array_intersect_key($ch, array_flip(['differe', 'remise'])), $b2b);
            $coord = pclCoordonnees($ch);
            if (!$coord && !$cond) {
                http_response_code(422);
                return ['error' => array_key_exists('delai', $ch) ? 'le délai de paiement ne se modifie pas ici : il se choisit à chaque facture différée (Factures)' : 'rien à modifier'];
            }
            // « rejette les champs commerciaux du magasin » (spécification, ClientGlobalUpdateInput) ; le panel les écrit par
            // compte du magasin seul.
            $panel = $b2b ? array_intersect_key($cond, array_flip(['can_deferral', 'personal_discount_percent'])) : [];
            $global = $coord + array_diff_key($cond, $panel);
            $quoiP = 'le paiement différé et la remise d’une entreprise';
            if ($panel && ($x = tfaBonMagasin($shop, $quoiP)) !== null) { return $x; }   // avant toute écriture
            // Avec des conditions, les coordonnées partent aussi avec le compte du magasin seul (comme quand le délai les
            // accompagnait) ; seules, comme avant (les trois comptes).
            if ($global && (array_diff_key($global, $coord) || $panel)) {
                [$r, $refus] = pclEcrireMagasin($shop, 'PATCH', '/clients/' . $id, $global, $panel ? 'les coordonnées d’une entreprise' : 'les conditions de paiement et la remise d’un client');
                if ($refus !== null) { return $refus; }
            } elseif ($global) {
                $r = pclTf('PATCH', '/clients/' . $id, $global);
                if ($r['code'] === 0 && !empty($r['incertain'])) { http_response_code(504); return ['error' => PCL_INCERTAIN, 'incertain' => true]; }
                if ($r['code'] < 200 || $r['code'] >= 300) { return pclEchec($r, 'la modification'); }
            }
            if ($panel) {
                [$ok, $r] = tfaEcrireMagasin('PATCH', '/panel/shops/' . $shop . '/b2b/clients/' . $id, $panel);
                if (!$ok) {
                    // Ce qui est déjà parti est dit : les coordonnées sont enregistrées, l'écran relit.
                    $deja = $global ? ' Le reste (coordonnées) est enregistré.' : '';
                    if ($global) { pclOublier($shop); }
                    if (!empty($r['incertain'])) { http_response_code(504); return ['ok' => false, 'incertain' => true, 'error' => PCL_INCERTAIN . $deja]; }
                    $e = tfaEchecMagasin($r, $quoiP);
                    if ($deja !== '' && isset($e['error'])) { $e['error'] .= $deja; }
                    return $e;
                }
            }
        } elseif ($action === 'profil') {
            if (empty($f['client']['is_b2b'])) { http_response_code(422); return ['error' => 'le profil commercial est celui d’une entreprise']; }
            $corps = pclProfil($ch);
            if (!$corps) { http_response_code(422); return ['error' => 'rien à modifier']; }
            $r = pclTf('PATCH', '/shops/' . $shop . '/clients/' . $id, $corps);
            if ($r['code'] < 200 || $r['code'] >= 300) { return pclEchec($r, 'le profil commercial'); }
        } elseif ($action === 'attributs') {
            // contre les dictionnaires relus à l'instant.
            if (empty($f['client']['is_b2b'])) { http_response_code(422); return ['error' => 'le classement est celui d’une entreprise']; }
            $dico = pclAttributs($shop, $id);
            if (empty($dico['ok'])) { http_response_code(409); return ['error' => $dico['motif']]; }
            [$r, $refus] = pclEcrireMagasin($shop, 'POST', '/panel/shops/' . $shop . '/b2b/clients/' . $id . '/attributes', pclAttributsCorps($ch, $dico), 'le classement d’une entreprise');
            if ($refus !== null) { return $refus; }
        } elseif ($action === 'entreprise') {
            if (!empty($f['client']['is_b2b'])) { http_response_code(409); return ['error' => 'ce client est déjà une entreprise']; }
            $tva = BelgianCompanyRegister::vat(pclTexte($ch['tax_number'] ?? ''));
            $soc = pclTexte($ch['company_name'] ?? '');
            if (!preg_match('/^[A-Z]{2}[0-9A-Z]{6,14}$/', $tva) || $soc === '') { http_response_code(422); return ['error' => 'la société et son numéro de TVA sont attendus']; }
            // Le geste du panel (B2CClientService::convertToB2B) : la fiche devient B2B, le nom de la personne s'efface.
            $corps = ['is_b2b' => 1, 'name' => null, 'surname' => null, 'tax_number' => $tva, 'company_name' => $soc]
                + array_filter(pclCoordonnees($ch, ['street', 'street_number', 'city', 'zip', 'email', 'phone', 'comment', 'peppol_identifier']), static fn ($v) => $v !== null);
            // compte du magasin seul, et seulement ce qui change. Une remise hors 0-100 est refusée (422), plus ramenée à 100.
            // Le délai ne s'écrit plus d'ici (décision 07) : il se choisit à chaque facture différée.
            $cond = pclConditions(array_intersect_key($ch, array_flip(['differe', 'remise'])), true);
            $avant = ['can_deferral' => !empty($f['client']['can_deferral']) ? 1 : 0, 'personal_discount_percent' => round((float) ($f['client']['personal_discount_percent'] ?? 0), 2)];
            $panel = array_filter($cond, static fn ($v, $k) => $v != ($avant[$k] ?? null), ARRAY_FILTER_USE_BOTH);
            $quoiP = 'le paiement différé et la remise d’une entreprise';
            if ($panel) {
                if (($x = tfaBonMagasin($shop, $quoiP)) !== null) { return $x; }   // avant toute écriture
                [$r, $refus] = pclEcrireMagasin($shop, 'PATCH', '/clients/' . $id, $corps, 'le passage en entreprise');
                if ($refus !== null) { return $refus; }
                [$ok, $r2] = tfaEcrireMagasin('PATCH', '/panel/shops/' . $shop . '/b2b/clients/' . $id, $panel);
                if (!$ok) {
                    $deja = ' La fiche est passée en entreprise : le différé et la remise restent à enregistrer (Modifier).';
                    pclOublier($shop);
                    if (!empty($r2['incertain'])) { http_response_code(504); return ['ok' => false, 'incertain' => true, 'error' => PCL_INCERTAIN . $deja]; }
                    $e = tfaEchecMagasin($r2, $quoiP);
                    if (isset($e['error'])) { $e['error'] .= $deja; }
                    return $e;
                }
            } else {
                $r = pclTf('PATCH', '/clients/' . $id, $corps);
                if ($r['code'] === 0 && !empty($r['incertain'])) { http_response_code(504); return ['error' => PCL_INCERTAIN, 'incertain' => true]; }
                if ($r['code'] < 200 || $r['code'] >= 300) { return pclEchec($r, 'le passage en entreprise'); }
            }
        } elseif ($action === 'supprimer') {
            if ((int) ($f['client']['id_main_shop'] ?? 0) !== $shop) { http_response_code(409); return ['error' => 'ce client a été créé par un autre magasin : il ne s’efface pas d’ici']; }
            $r = pclTf('DELETE', '/clients/' . $id);
            if ($r['code'] < 200 || $r['code'] >= 300) { return pclEchec($r, 'la suppression'); }
        } else {
            http_response_code(400); return ['error' => 'action inconnue'];
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(422); return ['error' => $e->getMessage()];
    }
    pclOublier($shop);
    { journalAdd('dashboard', 'clients', null, 'Magasin ' . $shop . ' : client n° ' . $id . ' — ' . $action . ' dans TF Buddy'); }
    return ['ok' => true, 'id' => $id, 'action' => $action, 'compte' => $r['compte'] ?? null];
}

/**
 * La réponse de la vérification de TVA avec la fiche officielle de la BCE : son nom et son adresse passent devant, le
 * téléphone et l'e-mail connus de TF Buddy restent. `tvaConfirmee` (VIES) ne change pas : la BCE ne confirme pas une TVA.
 */
function pclAvecBce(array $rep, ?array $bce): array
{
    if ($bce === null) { return $rep; }
    $actuel = array_filter((array) $rep['societe'], static fn ($v) => $v !== null && $v !== '');
    $contact = array_intersect_key($actuel, array_flip(['phone', 'email']));
    $officiel = array_filter(array_diff_key($bce, ['active' => 1]), static fn ($v) => $v !== '');
    return ['trouve' => true, 'source' => 'BCE', 'inactive' => !$bce['active'],
        'societe' => $contact + $officiel + $actuel] + $rep;
}

/** POST /dashboard/clients/tva {shop, tva} — la TVA vue par TF Buddy (client existant, rattaché ?), sinon par VIES. Pour une
 *  entreprise belge, la BCE donne le nom et l'adresse officiels (pclAvecBce). */
function wr_clients_tva(): array
{
    $b = body();
    $shop = pclShop($b);
    $tva = BelgianCompanyRegister::vat(pclTexte($b['tva'] ?? ''));
    if ($shop <= 0) { http_response_code(400); return ['error' => 'shop manquant']; }
    if (!preg_match('/^[A-Z]{2}[0-9A-Z]{6,14}$/', $tva)) { http_response_code(422); return ['error' => 'un numéro de TVA (BE0123456789) est attendu']; }
    // rafraîchir une fiche qui existe. Rien ne s'écrit ici : l'écran remplit les champs, « Enregistrer » les envoie.
    if (!empty($b['vies'])) {
        $bce = ShopDashboard::companies()->find($tva);
        if ($bce !== null) { return pclAvecBce(['ok' => true, 'tva' => $tva, 'existe' => false, 'rattache' => false, 'societe' => [], 'tvaConfirmee' => null], $bce); }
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
    $bce = ShopDashboard::companies()->find($tva);
    if (($r['code'] >= 200 && $r['code'] < 300 || $r['code'] === 404) && is_array($r['corps']) && array_key_exists('found', $r['corps'])) {
        $d = is_array($r['corps']['data'] ?? null) ? pclPropre($r['corps']['data']) : [];
        $vies = strtolower(pclTexte($r['corps']['source'] ?? '')) === 'vies';
        return pclAvecBce(['ok' => true, 'tva' => $tva, 'trouve' => !empty($r['corps']['found']), 'source' => pclTexte($r['corps']['source'] ?? ''),
            'existe' => !empty($r['corps']['client_exists']), 'rattache' => !empty($r['corps']['assigned_to_shop']),
            'societe' => array_intersect_key($d, array_flip(['id', 'company_name', 'name', 'tax_number', 'street', 'street_number', 'city', 'zip', 'phone', 'email'])),
            // Un client déjà connu de TF Buddy n'est pas revérifié par VIES : rien n'est dit de sa TVA.
            'tvaConfirmee' => empty($r['corps']['found']) ? false : ($vies ? true : null)], $bce);
    }
    $v = pclTf('POST', '/vies/lookup', ['vat_number' => $tva]);
    if (($v['code'] >= 200 && $v['code'] < 300 || $v['code'] === 404) && is_array($v['corps'])) {
        $d = is_array($v['corps']['data'] ?? null) ? pclPropre($v['corps']['data']) : [];
        return pclAvecBce(['ok' => true, 'tva' => $tva, 'trouve' => !empty($v['corps']['valid']), 'source' => 'vies', 'existe' => false, 'rattache' => false,
            'societe' => ['company_name' => $d['name'] ?? null] + array_intersect_key($d, array_flip(['tax_number', 'street', 'street_number', 'city', 'zip', 'phone', 'email'])),
            'tvaConfirmee' => !empty($v['corps']['valid'])], $bce);
    }
    if ($bce !== null) { return pclAvecBce(['ok' => true, 'tva' => $tva, 'existe' => false, 'rattache' => false, 'societe' => [], 'tvaConfirmee' => null], $bce); }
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
        if (!empty($r['magasinExpire'])) { return tfaRefusMagasin('Votre session a expiré : reconnectez-vous, puis recommencez.') + ['magasinExpire' => true]; }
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

function pclRoute(string $method, string $path): ?array
{
    if ($path !== '/dashboard/clients' && !str_starts_with($path, '/dashboard/clients/')) { return null; }
    if ($method === 'GET') {
        switch ($path) {
            case '/dashboard/clients/particuliers': return ep_clients_particuliers();
            case '/dashboard/clients/entreprises': return ep_clients_entreprises();
            case '/dashboard/clients/fiche': return ep_clients_fiche();
            case '/dashboard/clients/commande': return ep_clients_commande();
            case '/dashboard/clients/analyse': return ep_clients_analyse();
            case '/dashboard/clients/bureaux': return ep_clients_bureaux();
            case '/dashboard/clients/tournees/depart': return ep_clients_tournees_depart();
            case '/dashboard/clients/tournees/codes': return ep_clients_tournees_codes();
        }
    }
    if ($method === 'POST') {
        switch ($path) {
            case '/dashboard/clients/client': return wr_clients_client();
            case '/dashboard/clients/tva': return wr_clients_tva();
            case '/dashboard/clients/bureaux': return wr_clients_bureaux();
            case '/dashboard/clients/tournees': return wr_clients_tournees();
            case '/dashboard/clients/tournees/apercu': return wr_clients_tournees_apercu();
        }
    }
    http_response_code(404);
    return ['error' => 'route inconnue'];
}
