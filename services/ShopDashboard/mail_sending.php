<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use RuntimeException;

/*
 * Sending from the mailbox of the shop: a new e-mail, an answer or a forward, with files, an offer or an invoice.
 *
 * The PDF always comes from TF Buddy and is checked against the shop first. A message is handed over once: when the
 * server does not say whether it took it, the shop is told so and nothing is sent again.
 */

const BM_ENVOI_MAX = 15000000;   // all the files of one e-mail
const BM_DESTINATAIRES = 30;
/** The words of the templates; one that is left in the text is a gap to fill. */
const BM_MOTS = '/\{(?:prenom|nom|objet|magasin|offre|total|jour)\}/';

/** The templates of the network. */
const BM_MODELES = [
    ['id' => 'accuse', 'nom' => 'Accusé de réception', 'objet' => 'Re: {objet}',
        'corps' => "Bonjour {prenom},\n\nMerci pour votre message. Nous l’avons bien reçu et nous vous répondons au plus vite.\n\nBelle journée,\n{magasin}"],
    ['id' => 'precisions', 'nom' => 'Demande de précisions', 'objet' => 'Re: {objet}',
        'corps' => "Bonjour {prenom},\n\nMerci pour votre demande. Pour vous faire une offre précise, pourriez-vous nous indiquer :\n- le nombre de personnes,\n- la date et l’heure souhaitées,\n- retrait en magasin ou livraison (et l’adresse) ?\n\nÀ très vite,\n{magasin}"],
    ['id' => 'offre', 'nom' => 'Envoi de l’offre', 'objet' => 'Notre offre n° {offre}',
        'corps' => "Bonjour {prenom},\n\nMerci pour votre demande. Vous trouverez en pièce jointe notre offre n° {offre} ({total}) pour le {jour}.\n\nPour la confirmer, il suffit de répondre à cet e-mail.\n\nÀ très bientôt,\n{magasin}"],
    ['id' => 'relance', 'nom' => 'Relance d’une offre', 'objet' => 'Notre offre n° {offre}',
        'corps' => "Bonjour {prenom},\n\nNous revenons vers vous au sujet de notre offre n° {offre} pour le {jour}. Avez-vous pu la consulter ? Nous pouvons l’adapter si besoin.\n\nBien à vous,\n{magasin}"],
    ['id' => 'confirmation', 'nom' => 'Confirmation de commande', 'objet' => 'Votre commande du {jour}',
        'corps' => "Bonjour {prenom},\n\nC’est confirmé : votre commande est prévue pour le {jour}. Nous vous attendons au magasin.\n\nMerci de votre confiance,\n{magasin}"],
    ['id' => 'rappel', 'nom' => 'Rappel la veille', 'objet' => 'Votre commande de demain',
        'corps' => "Bonjour {prenom},\n\nPetit rappel : votre commande est prévue demain, le {jour}. Tout est prêt de notre côté.\n\nÀ demain,\n{magasin}"],
];

/** The addresses of a field, once each, and what is in it that is no address: [[{nom, adresse}], string[]]. */
function bmDestinataires(mixed $field): array
{
    $text = is_array($field) ? implode(', ', array_filter($field, 'is_string')) : (is_string($field) ? $field : '');
    $out = []; $wrong = [];
    foreach (bmAdresses($text, $wrong) as $a) { $out[$a['adresse']] ??= $a; }
    return [$out, $wrong];
}

/** The number of a document in the request: null when there is none, 0 when it is no number. */
function bmNumero(array $b, string $key): ?int
{
    $v = $b[$key] ?? null;
    return $v === null || $v === '' ? null : (is_scalar($v) && preg_match('/^[1-9]\d{0,9}$/D', (string) $v) ? (int) $v : 0);
}

/** The files of the request: [files, null] or [[], what is wrong]. */
function bmPiecesJointes(mixed $list): array
{
    $list = is_array($list) ? array_values($list) : [];
    if (count($list) > 10) { return [[], '10 fichiers au plus par e-mail.']; }
    $out = [];
    foreach ($list as $p) {
        $bytes = is_array($p) ? base64_decode(bmTexteDe($p, 'base64'), true) : false;
        if ($bytes === false || $bytes === '') { return [[], 'Un fichier joint est vide ou illisible : retirez-le.']; }
        $out[] = ['nom' => mb_substr(bmTexteDe($p, 'nom', 'fichier'), 0, 120), 'type' => bmTexteDe($p, 'type'), 'contenu' => $bytes];
    }
    return [$out, null];
}

/** What forbids an e-mail before anything is read: null when nothing does. */
function bmManque(array $to, array $cc, array $wrong, string $subject, string $text): ?string
{
    if ($wrong) { return 'Cette adresse n’est pas valide : ' . mb_substr($wrong[0], 0, 80); }
    if (!$to) { return 'Au moins un destinataire, avec une adresse valide.'; }
    if (count($to) + count($cc) > BM_DESTINATAIRES) { return BM_DESTINATAIRES . ' destinataires au plus.'; }
    if ($subject === '' && trim($text) === '') { return 'Un objet ou un texte, au moins.'; }
    if (mb_strlen($subject) > 250) { return 'L’objet est trop long.'; }
    if (mb_strlen($text) > 100000) { return 'Le texte est trop long.'; }
    // The lines quoted from the e-mail answered (« > ») are the words of somebody else.
    if (preg_match(BM_MOTS, $subject . "\n" . preg_replace('/^>.*$/m', '', $text), $m)) { return 'Complétez ' . $m[0] . ' avant d’envoyer.'; }
    return null;
}

/** POST /envoyer */
function bmEnvoyer(int $shop, array $c, array $b): array
{
    [$to, $wrongTo] = bmDestinataires($b['a'] ?? null);
    [$cc, $wrongCc] = bmDestinataires($b['cc'] ?? null);
    $cc = array_diff_key($cc, $to);
    $subject = trim(bmTexteDe($b, 'objet')); $text = rtrim(bmTexteDe($b, 'texte'));
    $wrong = bmManque($to, $cc, [...$wrongTo, ...$wrongCc], $subject, $text);
    if ($wrong !== null) { return bmErreur(422, $wrong); }
    bmMemoire();
    [$files, $wrong] = bmPiecesJointes($b['pieces'] ?? null);
    if ($wrong !== null) { return bmErreur(422, $wrong); }

    // The documents of TF Buddy, of this shop only.
    $lang = in_array($b['langue'] ?? '', ['fr', 'nl', 'en'], true) ? $b['langue'] : 'fr';
    foreach (['offre' => offerPdf(...), 'facture' => invoicePdf(...)] as $key => $pdf) {
        $id = bmNumero($b, $key);
        if ($id === null) { continue; }
        if ($id === 0) { return bmErreur(422, 'Choisissez de nouveau le document à joindre.'); }
        [$bytes, $name, $code, $error] = $pdf($shop, $id, $lang);
        if ($bytes === null) { return bmErreur($code, $error); }
        $files[] = ['nom' => $name, 'type' => 'application/pdf', 'contenu' => $bytes];
    }

    // The e-mail answered or forwarded.
    $answered = null; $thread = null; $s = null;
    if (is_array($b['transfert'] ?? null)) {
        [$s, , $uid, $m] = bmDemande($c, $b['transfert']);
        if ($m === null) { return bmErreur(404, BM_PARTI); }
        if ((int) ($m['RFC822.SIZE'] ?? 0) > BM_ENVOI_MAX) { return bmErreur(422, 'Cet e-mail est trop lourd pour être transféré (15 Mo au plus).'); }
        $raw = (string) ($s->lire([$uid], 'UID BODY.PEEK[]')[$uid]['BODY[]'] ?? '');
        if ($raw === '') { return bmErreur(404, BM_PARTI); }
        $title = trim((string) preg_replace('#[\x00-\x1F\x7F/\\\\:*?"<>|]+#', ' ', bmEntete(bmMimeCouper($raw)[0]['subject'] ?? '')));
        $files[] = ['nom' => ($title !== '' ? mb_substr($title, 0, 80) : 'E-mail') . '.eml', 'type' => 'message/rfc822', 'contenu' => $raw];
    } elseif (is_array($b['reponse'] ?? null)) {
        [$s, $folder, $uid, $m] = bmDemande($c, $b['reponse']);
        if ($m !== null) {   // moved or deleted since: the answer leaves without its thread
            [$e] = bmMimeCouper((string) ($s->lire([$uid], 'UID BODY.PEEK[HEADER.FIELDS (MESSAGE-ID REFERENCES)]')[$uid]['BODY[HEADER]'] ?? ''));
            $answered = [$folder, $uid]; $thread = [$e['message-id'] ?? '', $e['references'] ?? ''];
        }
    }
    if (array_sum(array_map(static fn (array $f): int => strlen($f['contenu']), $files)) > BM_ENVOI_MAX) { return bmErreur(422, 'Les pièces jointes dépassent 15 Mo.'); }

    // The footer of the shop (email_footer.php), when the writer kept it: between what was typed and what is quoted.
    $sender = bmNomMagasin(printedShop($shop)); $foot = null;
    $selfTest = ($b['essai'] ?? null) === true && !$cc && count($to) === 1
        && strcasecmp((string) array_key_first($to), $c['adresse']) === 0;
    if (in_array($b['pied'] ?? null, ['fr', 'nl'], true) && ($foot = pdeForMail($shop, $b['pied'], $selfTest)) !== null) {
        [$text, $foot['suite']] = pdeSplit($text, bmTexteDe($b, 'citation'), [...$foot['magasin'], $sender], $foot['signe']);
    }
    [$message] = bmComposer(['nom' => $sender, 'adresse' => $c['adresse']], array_values($to), array_values($cc), $subject, $text, $files, $thread, $foot);
    unset($files);
    ignore_user_abort(true);   // from here on, a closed page does not lose the copy
    @set_time_limit(180);
    $notes = [];
    try { (ShopDashboard::$smtp ?? BmSmtp::envoyer(...))($c['smtp'], $c['adresse'], $c['motDePasse'], $c['adresse'], [...array_keys($to), ...array_keys($cc)], $message); }
    catch (BmPartiel $e) { $notes[] = bmPhrase($e); }
    catch (BmIncertain) {
        // Without a copy, « Envoyés » would say that nothing left, and the client would receive it twice.
        try { $s ??= bmImap($c); $copy = $s->deposer(bmDossierRole($s, 'sent')[0], $message); } catch (RuntimeException) { $copy = false; }
        return bmErreur(504, 'L’e-mail est peut-être parti' . ($copy ? ' ; sa copie est dans Envoyés' : '') . '. Demandez au client avant de le renvoyer.', ['incertain' => true]);
    }
    catch (BmRefus) {
        bmImap($c);   // refused here too: the password was changed, mailRoute() closes the mailbox
        throw new RuntimeException('le serveur d’envoi refuse cette boîte : l’e-mail n’est pas parti');
    }

    // It has left: whatever fails now is said, and never undoes it.
    try {
        $s ??= bmImap($c);
        if (!$s->deposer(bmDossierRole($s, 'sent')[0], $message)) { throw new RuntimeException('copie refusée'); }
    } catch (RuntimeException) { $notes[] = 'L’e-mail est parti, mais sa copie n’est pas dans Envoyés.'; }
    if ($answered !== null) {
        try { $s->ouvrirDossier($answered[0]); $s->drapeaux([$answered[1]], '+', '\\Answered'); }
        catch (RuntimeException) { /* only the mark « répondu » is missing */ }
    }
    return ['ok' => true, 'avertissement' => $notes ? implode(' ', $notes) : null];
}
