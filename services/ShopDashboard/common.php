<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * Ported from the shop dashboard (consultant_BO: panel/src/tfb_appel.php, panel/src/tfb_magasin.php, shared/src/doc.php, shared/src/endpoints.php, shared/src/resultat.php, shared/src/tva_ligne.php).
 * Same rules and same answers; every call to TF Buddy goes through gateway.php.
 */

/** La nuit la plus longue qu'un service peut couvrir : au-delà, une fin avant son début est une faute de frappe. */
const EQP_NUIT_MAX = 720;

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

/**
 * Le taux horaire d'une personne (`money_per_hour`), contrôlé : un nombre de 0 à 100 €/h, 2 décimales ; null s'il est
 * faux. 0 accepté, comme le panel (« Stawka » : un nombre ≥ 0). La fiche (eqfCorpsPatch) et Nouvelle personne
 * le lisent ici.
 */
function tfaTauxHoraire(mixed $v): ?float
{
    if (!is_numeric($v) || (float) $v < 0 || (float) $v > 100) { return null; }
    return round((float) $v, 2);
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
    if (!empty($r['magasinExpire'])) { return tfaRefusMagasin('Votre session a expiré : reconnectez-vous, puis recommencez.') + ['magasinExpire' => true]; }
    return tfaEchec($r, $quoi, $nommes, $conflit);
}

/** Une erreur dite au magasin, avec son code HTTP. */
function tfaErreur(int $code, string $t): array { http_response_code($code); return ['ok' => false, 'error' => $t]; }

/** Quatre chiffres identiques ou une suite montante ou descendante. */
function tfbmPinSimple(string $p): bool
{
    if (count(array_unique(str_split($p))) === 1) { return true; }
    $d = array_map('intval', str_split($p));
    $mont = $desc = true;
    for ($i = 1; $i < 4; $i++) { $mont = $mont && $d[$i] === $d[$i - 1] + 1; $desc = $desc && $d[$i] === $d[$i - 1] - 1; }
    return $mont || $desc;
}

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

/** Libellé de mois en français — `strftime` est déprécié et dépend du locale. */
function strftime_fr(int $ts, string $fmt): string
{
    $M = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
    return $M[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/**
 * Le CA TTC d'un jour au rapport de caisse de TF Buddy, le Z : les ventes avant
 * corrections du daily-summary, en brut — le chiffre du rapport du jour, et leur somme celui du PDF du mois.
 * margin-heatmap compte autre chose (le 03/12 à Gosselies : 3 137,30 € contre 2 938,16 € au Z). null sans le champ.
 */
function resZ($r): ?float
{
    if (!is_array($r)) { return null; }
    $f = is_array($r['correction_financials'] ?? null) ? $r['correction_financials'] : [];
    $v = $f['gross']['sales_before_corrections'] ?? $r['sales_before_corrections'] ?? $f['sales_before_corrections'] ?? null;
    return is_numeric($v) ? round((float) $v, 2) : null;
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
