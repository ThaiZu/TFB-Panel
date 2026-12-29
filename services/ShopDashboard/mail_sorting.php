<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The sorting of the mailbox: people, orders, invoices, notices, advertising. Rules on the headers alone, read on this
 * server: no e-mail is moved, marked or sent anywhere. Only the kind of each e-mail number is kept, never a name or a subject.
 */

const BM_GENRES = ['personnes', 'commandes', 'factures', 'notifications', 'pubs'];
const BM_TRI_MAX = 3000;       // the latest e-mails of the inbox; the older ones stay under « Tous »
const BM_TRI_LOT = 500;
const BM_TRI_REGLES = 3;       // to raise when the rules change: what was sorted before is sorted again
const BM_TRI_ENTETES = 'FROM SUBJECT LIST-UNSUBSCRIBE LIST-ID PRECEDENCE AUTO-SUBMITTED';

/** Small letters without accents. */
function bmPlat(string $v): string
{
    return strtr(mb_strtolower($v), ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', '’' => "'", "\u{A0}" => ' ', "\u{202F}" => ' ']);
}

/** The kind of one e-mail, from its headers. */
function bmGenre(array $e, string $me): string
{
    $from = bmAdresses($e['from'] ?? '')[0] ?? null;
    $address = strtolower($from['adresse'] ?? ''); $local = (string) strstr($address, '@', true);
    $subject = bmPlat(bmEntete($e['subject'] ?? ''));
    $list = isset($e['list-unsubscribe']) || isset($e['list-id']) || preg_match('/bulk|list|junk/i', $e['precedence'] ?? '') === 1;
    $seller = preg_match('/^(marketing|news|newsletters?|nieuwsbrief|promos?|promotions?|mailing|campaigns?)\b/', $local) === 1;
    $robot = $address === '' || $address === $me || (isset($e['auto-submitted']) && strtolower(trim($e['auto-submitted'])) !== 'no')
        || preg_match('/(no|not|do-?not|ne-?pas|niet)[-_.]?(reply|repondre|beantwoorden)|^(mailer-daemon|postmaster|bounces?|notifications?|notify|alerts?|automail|system)\b/', $local) === 1;
    if (isset($e['auto-submitted']) && $robot && !$list && preg_match('/factu|invoice|commande|bestel/', $subject) !== 1) { return 'notifications'; }
    // A person who answers is a person, whatever the subject was.
    if (!$list && !$robot && preg_match('/^\s*(re|antw|aw|tr|fw|fwd)\s*:/', $subject) === 1) { return 'personnes'; }

    // An invoice or an order comes first: « Publicités » is the kind that is thrown away in one go.
    if (preg_match('/\bfactures?\b|(?<!manu)factu(ur|ren)|\binvoices?\b|notes? de credit|[ck]redi(e)?tnota|credit notes?\b|mise en demeure|openstaande?\s+(saldo|bedrag|rekening|betaling|post)|afrekening|rekeningoverzicht|\bdecomptes?\b|\breleve d|rappel de paiement|betalingsherinnering|aanmaning|domiciliation|domiciliering|\b(acompte|voorschot)\D{0,12}\d+\s*%|(paiement|betaling|payment).*(echoue|refuse|mislukt|failed|geweigerd)/', $subject) === 1) { return 'factures'; }
    // The number of an order, not « commande dès 50 € ».
    if (preg_match('/(bestel|order)bevestiging|\b(commandes?|bestelling|bestelbon|order)\b[\s:#(-]*(?:n\S{0,3}\s+|numero\s+|nummer\s+|ref\S?\s+)?#?(?:[a-z]{1,4}-?)?\d++(?!\s*(%|€|eur|[\/.,]\d))/', $subject) === 1) { return 'commandes'; }

    $offer = preg_match('/\d\s*%|\bpromo|reduction|korting|soldes?\b|solden|\bgratuit|\bgratis|offert|black friday|cadeau|aanbieding|profitez|derniers? jours?/', $subject) === 1;
    if (($list || $seller) && $offer) { return 'pubs'; }
    if (!$list && preg_match('/\bpaiement|\bbetaling|\bpayment|remboursement|terugbetaling|\bacompte|voorschot/', $subject) === 1) { return 'factures'; }
    if (preg_match('/\bcommandes?\b|\bbestell(ing|ingen)\b|\bbestelbon|\border confirm|\byour order\b|bon de livraison|leveringsbon|leverbon|\b(livraison|levering|delivery|colis|pakket)\b.*(retard|vertraagd|delayed|\bdemain\b|\bmorgen\b)/', $subject) === 1
        || (!$list && preg_match('/\blivraison|\blevering|\bdelivery|\bcolis\b|\bpakket\b|expedition|expedie/', $subject) === 1)) { return 'commandes'; }
    if ($seller) { return 'pubs'; }
    // A list also sends codes, alerts and applications: useful, and not advertising.
    if ($list) { return preg_match('/candidature|sollicitatie|fiches? de paie|loonbrief|\bcodes?\b|connexion|connectez|mot de passe|wachtwoord|password|securite|security|verif|confirmez|aanmeld/', $subject) === 1 ? 'notifications' : 'pubs'; }
    return $robot ? 'notifications' : 'personnes';
}

/** The kind of the latest e-mails of a folder that is open: [uid => place in BM_GENRES]. $uids: the latest first. */
function bmTrier(object $s, array $c, string $folder, array $uids): array
{
    $uids = array_slice($uids, 0, BM_TRI_MAX);
    $key = 'mailbox-kinds:' . BM_TRI_REGLES . ':' . hash('sha256', $c['adresse'] . '|' . $folder . '|' . $s->validite);
    // Two calls of the page at once: the second one waits for what the first one sorts.
    return ReadingStore::sharedRead($key, static function () use ($s, $c, $key, $uids): array {
        $known = array_intersect_key((array) (ReadingStore::get($key, 30 * 86400) ?? []), array_flip($uids));
        $new = array_values(array_filter($uids, static fn ($u) => !isset($known[$u])));
        foreach (array_chunk($new, BM_TRI_LOT) as $some) {
            @set_time_limit(60);
            foreach ($s->lire($some, 'UID BODY.PEEK[HEADER.FIELDS (' . BM_TRI_ENTETES . ')]') as $uid => $m) {
                if (!isset($m['BODY[HEADER]'])) { continue; }   // only a word about its flags
                $known[$uid] = array_search(bmGenre(bmMimeCouper((string) $m['BODY[HEADER]'])[0], $c['adresse']), BM_GENRES, true);
            }
            ReadingStore::put($key, $known);
        }
        return $known;
    });
}

/** How many unread e-mails of each kind, among how many. */
function bmTri(array $c): array
{
    $s = bmImap($c);
    $folder = bmDossierDemande($s, bmTexteDe($_GET, 'dossier'));
    $s->ouvrirDossier($folder);
    $uids = $s->recents(['UNDELETED']);
    $kinds = bmTrier($s, $c, $folder, $uids);
    $unread = array_fill_keys(BM_GENRES, 0);
    foreach ($s->chercher(['UNDELETED UNSEEN']) as $uid) { if (isset($kinds[$uid])) { $unread[BM_GENRES[$kinds[$uid]]]++; } }
    return ['dossier' => $folder, 'nonLus' => $unread, 'tries' => count($kinds), 'sur' => count($uids)];
}
