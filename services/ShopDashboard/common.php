<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/achats.php, panel/src/assistance_tfb.php, panel/src/boutique_tfb.php, panel/src/campagnes_tfb.php, panel/src/tfb_appel.php, shared/src/doc.php, shared/src/tva_ligne.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** Les refus de TF Buddy qui ont un nom, dits au magasin. */
const ACH_ERREURS = [
    'DELIVERY_SHIPMENT_UPDATED' => 'le fournisseur a modifié l’envoi entre-temps : la commande se relit, vérifiez les lignes avant de réceptionner',
    'MISSING_DATA' => 'il manque une donnée à la demande',
    'MANUAL_DELIVERY_UNIT_NOT_SUPPORTED' => 'l’unité choisie n’est pas de la famille de l’unité de la matière (masse, volume ou pièce) : choisissez une unité de sa famille',
];

function achShop(?array $b = null): int { return (int) (($b ?? $_GET)['shop'] ?? 0); }

function achDate($v): ?string
{
    $v = trim((string) $v);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { return null; }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v ? $v : null;
}

function achTxt($v, int $max = 190): string { return mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $max); }

/** Une liste de TF Buddy, quelle que soit son enveloppe (`{data: […]}`, `{items: […]}` ou la liste elle-même). */
function achListe($c): array
{
    if (!is_array($c)) { return []; }
    if (array_is_list($c)) { return array_values(array_filter($c, 'is_array')); }
    foreach (['data', 'items', 'results'] as $k) { if (is_array($c[$k] ?? null)) { return achListe($c[$k]); } }
    return [];
}

/** Un objet de TF Buddy (`{data: {…}}` ou l'objet lui-même). */
function achObjet($c): ?array
{
    if (!is_array($c) || $c === [] || array_is_list($c)) { return null; }
    return is_array($c['data'] ?? null) && !array_is_list($c['data']) ? $c['data'] : $c;
}

/** Le nom d'une personne tel que TF Buddy le rend (texte, ou objet {name, surname} / {display_name}). */
function achPersonne($p): string
{
    if (is_array($p)) {
        $n = trim((string) ($p['display_name'] ?? ''));
        return $n !== '' ? $n : trim(((string) ($p['name'] ?? '')) . ' ' . ((string) ($p['surname'] ?? '')));
    }
    return trim(is_scalar($p) ? (string) $p : '');
}

/** Un identifiant v4 pour `creation_batch_uuid`. */
function achUuid(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40); $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

/** Une lecture : [données, réponse] ; données null si TF Buddy ne répond pas 2xx (tfaLire). */
function achLire(string $chemin, int $timeout = 25): array { return tfaLire($chemin, $timeout); }

/** Des lectures menées de front, le compte du magasin d'abord (tfaParallele). */
function achParallele(array $chemins, int $timeout = 25): array { return tfaParallele($chemins, $timeout); }

function achEmploye(): ?int { return tfaDuJeton(['sub', 'id_owner', 'id_employee', 'employee_id']); }

/** Une écriture sans compte du magasin : le panel la signe d'un employé, on ne l'envoie pas. */
function achSansMagasin(string $quoi): array
{
    return tfaRefusMagasin('Pour ' . $quoi . ', connectez le compte TF Buddy du magasin (téléphone, PIN, code SMS) : TF Buddy l’inscrit au nom de la personne connectée.');
}

/** Ce qui appartient à un autre magasin n'est ni lu ni changé d'ici (le compte consultant voit tout le réseau). */
function achAMoi(?array $x, int $shop): bool
{
    return $x !== null && (!isset($x['id_shop']) || (int) $x['id_shop'] === $shop);
}

/** Un refus ou une erreur de TF Buddy sur une écriture, dit au magasin. */
function achEchec(array $r, string $quoi): array
{
    // Sans réponse : l'écriture a pu passer. On ne la renvoie pas, on demande de relire avant de recommencer.
    if (!empty($r['incertain'])) {
        http_response_code(504);
        return ['error' => 'TF Buddy n’a pas répondu pour ' . $quoi . ' : issue incertaine, relisez avant de recommencer.', 'incertain' => true, 'relire' => true];
    }
    if (!empty($r['refus'])) { http_response_code(403); $x = pclRefusDit($r, $quoi); return $x + ['error' => $x['texte']]; }
    $c = $r['corps'] ?? null;
    $nom = tfaNomErreur($r);
    $code = (int) ($r['code'] ?? 0);
    http_response_code($code === 409 ? 409 : ($code >= 400 && $code < 500 ? 422 : 502));
    $out = isset(ACH_ERREURS[$nom]) ? ['error' => 'TF Buddy refuse ' . $quoi . ' : ' . ACH_ERREURS[$nom] . '.', 'relire' => true]
        : ['error' => 'TF Buddy refuse ' . $quoi . ' (' . pclMotif($r) . ').'];
    // Des produits du fournisseur que TF Buddy ne relie à aucune matière : la réception se confirme en les laissant de côté.
    $sans = is_array($c) ? ($c['errors']['unmapped_products'] ?? null) : null;
    if (is_array($sans) && $sans !== []) {
        $out['nonRelies'] = array_values(array_map(static fn ($p) => is_array($p) ? achTxt($p['material_name'] ?? $p['name'] ?? $p['supplier_sku'] ?? '') : achTxt($p), $sans));
        $out['error'] = 'TF Buddy ne relie pas ' . count($sans) . ' produit(s) de l’envoi à une matière du magasin : confirmez pour les laisser de côté.';
    }
    return $out;
}

/** Ce qui ne se lit pas, dit à l'écran (refus d'accès : « connectez le compte du magasin »). */
function achIllisible(array $r, string $quoi): array
{
    if (!empty($r['refus'])) { return pclRefusDit($r, $quoi); }
    return ['ok' => false, 'refus' => false, 'motif' => 'TF Buddy ne rend pas ' . $quoi . ' (' . pclMotif($r) . ').'];
}

function achMauvaisShop(): array { http_response_code(400); return ['error' => 'shop manquant']; }

/** Une date et heure de TF Buddy (Y-m-d H:i:s) réduite à Y-m-d H:i ; null sinon. */
function astQuand($v): ?string
{
    return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2})?/', $v, $m) ? $m[0] : null;
}

function astErreur(int $code, string $t): array { return tfaErreur($code, $t); }

/** Les noms des sujets, pour l'écran. */
function astCles(array $L): array { return array_map(static fn ($k, $v) => ['cle' => $k, 'nom' => $v], array_keys($L), $L); }

const BTQ_STRIPE_HOTES = ['connect.stripe.com', 'accounts.stripe.com'];

const BTQ_STRIPE_RAISONS = [
    'migration_required' => 'l’administrateur de TF Buddy doit préparer la base de données avant la configuration des paiements',
    'stripe_not_configured' => 'l’administrateur de TF Buddy doit configurer la connexion Stripe',
    'seller_data_missing' => 'les coordonnées et les informations légales du vendeur manquent dans la fiche du magasin',
    'seller_confirmation_required' => 'confirmez le vendeur avant de continuer vers Stripe',
    'stripe_return_url_invalid' => 'TF Buddy n’accepte pas l’adresse de retour du dashboard ; l’administrateur de TF Buddy doit l’autoriser',
    'stripe_creation_reconciliation_required' => 'la création du compte ne peut pas être relancée sans risque ; l’administrateur doit vérifier la tentative précédente chez Stripe',
    'stripe_platform_setup_required' => 'l’administrateur doit terminer la configuration de Stripe Connect',
    'stripe_provider_unavailable' => 'Stripe ne répond pas ; réessayez',
    'stripe_account_missing' => 'la connexion au compte Stripe n’est plus disponible ; contactez l’administrateur',
    'stripe_unavailable' => 'Stripe ne répond pas ; réessayez',
    'stripe_retry_confirmation_required' => 'confirmez que la cause de l’erreur a été résolue avant de réessayer',
    'stripe_attempt_in_progress' => 'une autre tentative de connexion est en cours ; patientez puis actualisez le statut',
    'stripe_creation_result_unknown' => 'Stripe n’a pas donné de résultat certain ; actualisez le statut avant de réessayer',
];

const BTQ_ERREURS = [
    'WEBSHOP_PICKUP_SLOT_IN_USE' => 'ce créneau sert à une restriction de retrait ; modifiez ou supprimez d’abord la restriction',
    'PICKUP_RESTRICTION_EXISTS' => 'une restriction existe déjà pour cet élément ; modifiez-la',
    'PICKUP_RESTRICTION_PRODUCT_INVALID' => 'ce produit, cette catégorie ou ce groupe n’est pas du magasin',
    'PICKUP_RESTRICTION_SLOT_INVALID' => 'ce créneau de retrait n’existe plus',
    'PICKUP_RESTRICTION_CUTOFF_INVALID' => 'l’heure limite n’est pas valable',
    'PICKUP_RESTRICTION_NOT_FOUND' => 'cette restriction n’existe plus',
    'DELIVERY_INTEREST_NOT_FOUND' => 'cette demande n’existe plus',
    'VALIDATION_ERROR' => 'TF Buddy juge une valeur non valable',
];

/** L'adresse que TF Buddy rend pour aller chez Stripe : https, chez Stripe seulement (les hôtes admis) ; sinon null. */
function btqStripeUrl($u, array $hotes = BTQ_STRIPE_HOTES): ?string
{
    if (!is_string($u) || strlen($u) > 2000) { return null; }
    $p = parse_url($u);
    return is_array($p) && ($p['scheme'] ?? '') === 'https' && in_array(strtolower((string) ($p['host'] ?? '')), $hotes, true) && !isset($p['user']) && !isset($p['port']) ? $u : null;
}

function btqOk(?array $r): bool { return tfaOk($r); }

/** Le refus de TF Buddy, dit en clair. Le corps envoyé (avec un mot de passe) n'y figure jamais. */
function btqEchec(array $r, string $quoi, string $lire = ''): array
{
    $c = is_array($r['corps'] ?? null) ? $r['corps'] : [];
    $code = (int) ($r['code'] ?? 0);
    if (!empty($r['incertain'])) {
        http_response_code(504);
        return ['ok' => false, 'incertain' => true, 'relire' => true, 'error' => 'TF Buddy n’a pas répondu pour ' . $quoi . ' : issue incertaine, relisez avant de recommencer.'];
    }
    if ($code === 401 || $code === 403 || ($code === 404 && strtoupper(pclTexte($c['description'] ?? '')) === 'ORDER_NOT_FOUND')) {
        $x = btqSansMagasin($lire !== '' ? $lire : $quoi);
        return $x + ['magasinExpire' => $code === 401];
    }
    $nom = pclTexte($c['description'] ?? $c['reason'] ?? $c['code'] ?? '');
    $err = is_array($c['errors'] ?? null) ? $c['errors'] : [];
    if (strtoupper($nom) === 'WEBSHOP_PICKUP_SLOT_IN_USE') {
        $p = array_values(array_filter(array_map(static fn ($v) => is_scalar($v) ? pclTexte($v) : '', (array) ($err['products'] ?? []))));
        http_response_code(409);
        return ['ok' => false, 'error' => 'TF Buddy refuse ' . $quoi . ' : le créneau ' . pclTexte($err['slot_label'] ?? '') . ' sert aux restrictions de retrait de ' . (implode(', ', $p) ?: 'produits') . '. Modifiez ou supprimez d’abord ces restrictions.'];
    }
    $champ = is_string($err['field'] ?? null) ? $err['field'] : (is_string($c['field'] ?? null) ? $c['field'] : '');
    http_response_code($code === 409 ? 409 : ($code >= 400 && $code < 500 ? 422 : 502));
    $dit = BTQ_ERREURS[strtoupper($nom)] ?? BTQ_STRIPE_RAISONS[$nom] ?? null;
    return ['ok' => false, 'error' => 'TF Buddy refuse ' . $quoi . ' : ' . ($dit ?? ($code === 0 ? 'TF Buddy ne répond pas' : ($nom !== '' && $code >= 400 && $code < 500 ? mb_substr($nom, 0, 120) : 'HTTP ' . $code)))
        . ($champ !== '' && $dit === null ? ' (champ ' . mb_substr($champ, 0, 40) . ')' : '') . '.'];
}

/** Les données d'une réponse de TF Buddy (`data`, une fois ou deux). */
function cpgDonnees($c): ?array
{
    if (!is_array($c)) { return null; }
    for ($i = 0; $i < 2 && is_array($c['data'] ?? null) && (array_key_exists('success', $c) || count($c) <= 3); $i++) { $c = $c['data']; }
    return $c;
}

function tfaEcrireMagasin(string $methode, string $chemin, array $corps, int $timeout = 30): array
{
    $r = tfaMagasin($methode, $chemin, $corps, $timeout);
    if ($r === null) { return [false, ['code' => 0, 'corps' => null, 'erreur' => 'compte TF Buddy du magasin absent', 'compte' => null, 'refus' => true, 'sansMagasin' => true]]; }
    $code = (int) $r['code'];
    $r += ['refus' => $code !== 0 && pclRefus($code, $r['corps'] ?? null), 'magasinExpire' => $code === 401];
    if ($code === 0 && $methode !== 'GET') { $r['incertain'] = true; }
    $ok = tfaOk($r);
    $c = $r['corps'] ?? null;
    if (!$ok && $code >= 200 && $code < 300) { $r['code'] = (int) (is_array($c) && is_numeric($c['code'] ?? null) ? $c['code'] : 422); }
    return [$ok, $r];
}

/** Une réponse 2xx de TF Buddy, et pas un `success: false`. */
function tfaOk(?array $r): bool
{
    $c = is_array($r['corps'] ?? null) ? $r['corps'] : [];
    return $r !== null && $r['code'] >= 200 && $r['code'] < 300 && !(array_key_exists('success', $c) && $c['success'] === false);
}

/** Le nom d'erreur que TF Buddy met dans sa réponse (`description`, `message` ou `code`), en majuscules ; '' sinon. */
function tfaNomErreur(array $r): string
{
    $c = $r['corps'] ?? null;
    return is_array($c) ? strtoupper(pclTexte($c['description'] ?? $c['message'] ?? $c['code'] ?? '')) : '';
}

/**
 * Un refus de TF Buddy sur une écriture, dit au magasin : ses refus nommés d'abord (`$nommes` : nom → texte ; 409,
 * relire), puis un conflit de version (`$conflit` : le texte d'un 409 ; relire), sinon le refus commun (achEchec : un
 * droit → « connectez le compte du magasin », sinon la raison de TF Buddy).
 */
function tfaEchec(array $r, string $quoi, array $nommes = [], ?string $conflit = null): array
{
    if (empty($r['refus'])) {
        $nom = tfaNomErreur($r);
        if (isset($nommes[$nom])) { http_response_code(409); return ['error' => 'TF Buddy refuse ' . $quoi . ' : ' . $nommes[$nom] . '.', 'relire' => true]; }
        if ($conflit !== null && (int) ($r['code'] ?? 0) === 409) { http_response_code(409); return ['error' => 'TF Buddy refuse ' . $quoi . ' : ' . $conflit, 'relire' => true]; }
    }
    return achEchec($r, $quoi);
}

function tfaEchecMagasin(array $r, string $quoi, array $nommes = [], ?string $conflit = null): array
{
    if (!empty($r['magasinExpire'])) { return tfaRefusMagasin('La session TF Buddy du magasin a expiré : reconnectez-vous, puis recommencez.') + ['magasinExpire' => true]; }
    return tfaEchec($r, $quoi, $nommes, $conflit);
}

/** Une erreur dite au magasin, avec son code HTTP. */
function tfaErreur(int $code, string $t): array { http_response_code($code); return ['ok' => false, 'error' => $t]; }

const DOC_INK = '#1c1a17';

const DOC_MUTED = '#7a736a';

const DOC_LINE = '#e6e0d8';

const DOC_RUBY = '#8D1D2C';

const DOC_GREEN = '#3f7a52';

function docMontant(?float $v, int $dec = 2): string
{
    if ($v === null) { return '—'; }
    return str_replace(' ', "\u{00A0}", number_format($v, $dec, ',', ' ')) . "\u{00A0}€";
}

const TVA_TAUX_LIGNE = [6.0, 12.0, 21.0];

/**
 * Le taux de TVA (%) qu'une ligne laisse lire : son hors TVA tombe sur TTC ÷ (1 + t) (juste) ou sur TTC × (1 − t)
 * (« TTC × taux ») pour un seul des taux 6, 12 et 21 %, au centime près plus 0,1 % du TTC (les arrondis ligne à ligne,
 * la tolérance de vpTvaTicket). Null sinon : montants nuls ou de signes contraires, plusieurs taux mêlés, deux taux
 * possibles (une ligne de quelques centimes).
 */
function tvaTauxLigne(float $ttc, float $net): ?float
{
    if ($ttc < 0 && $net < 0) { $ttc = -$ttc; $net = -$net; }
    if ($ttc <= 0 || $net <= 0) { return null; }
    $tol = 0.006 + 0.001 * $ttc;
    $vus = [];
    foreach (TVA_TAUX_LIGNE as $t) {
        if (abs($net - $ttc / (1 + $t / 100)) <= $tol || abs($net - $ttc * (1 - $t / 100)) <= $tol) { $vus[] = $t; }
    }
    return count($vus) === 1 ? $vus[0] : null;
}

/**
 * Le CA hors TVA d'une ligne : [CA HT, taux, source]. $ttc : `sales_value` ; $net : `sales_net` tel que TF Buddy le rend
 * (il ne sert qu'à lire le taux, jamais de CA HT) ; $taux : le taux du produit au catalogue (%), null s'il n'est pas connu.
 * La source : « produit » (le taux du catalogue), « ligne » (le taux lu sur la ligne), ou null avec un CA HT null quand
 * aucun taux ne se lit — l'appelant garde alors son estimation. Non arrondi.
 *
 * @return array{0: ?float, 1: ?float, 2: ?string}
 */
function tvaCaHtLigne(float $ttc, mixed $net, ?float $taux): array
{
    if ($taux !== null && $taux >= 0 && $taux <= 30) { return [$ttc / (1 + $taux / 100), $taux, 'produit']; }
    $t = is_numeric($net) ? tvaTauxLigne($ttc, (float) $net) : null;
    return $t !== null ? [$ttc / (1 + $t / 100), $t, 'ligne'] : [null, null, null];
}
