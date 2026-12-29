<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

/*
 * The documents of the till, invoices, royalties and reports screens.
 *
 * Invoices, credit notes and official reports are always TF Buddy's own files. Written here: the receipt of a ticket
 * (receipt.php, with TF Buddy's file as a fallback), and what TF Buddy has no file for: the targets of the month, and
 * sales with their margin filtered as on the screen.
 * Each function either sends the file or returns the error to show.
 */

function fileError(int $code, string $text): array { http_response_code($code); return ['error' => $text]; }

/** A PDF of TF Buddy: [bytes or null, HTTP code, error]. */
function originalPdf(string $path): array
{
    [$code, $bytes] = tfaBinaire($path, 90);
    $pdf = dmPdfDe($code, $bytes);
    if ($pdf !== null) { return [$pdf, 200, '']; }
    return [null, $code === 404 ? 404 : ($code === 0 ? 504 : 502), $code === 0
        ? 'TF Buddy met trop de temps à rendre ce document : réessayez.' : 'TF Buddy ne rend pas ce document (HTTP ' . $code . ').'];
}

/** Sends a PDF of TF Buddy under a readable name. */
function sendOriginalPdf(string $path, string $name): array
{
    [$pdf, $code, $error] = originalPdf($path);
    if ($pdf !== null) { sendFile($pdf, 'application/pdf', $name . '.pdf'); }
    return fileError($code, $error);
}

/** The PDF of an invoice of this shop: [bytes or null, name, HTTP code, error]. */
function invoicePdf(int $shop, int $id, string $lang): array
{
    [$raw, $r] = facFactureBrute($shop, $id, '?include=products&with_corrections=1');
    if ($raw === null) { return [null, '', empty($r['refus']) && empty($r['autre']) ? 404 : 403, 'Ce document n’est pas celui du magasin.']; }
    $name = dmFichier('Facture', (string) (facFacture($raw)['numero'] ?? '') ?: (string) $id) . '.pdf';
    [$pdf, $code, $error] = originalPdf('/invoices/' . $id . '/document?lang=' . facLangue($lang));
    return [$pdf, $name, $code, $error];
}

function tillDocument(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    $type = $_GET['type'] ?? '';
    if ($type === 'recu' && $id > 0) {
        [$ticket, $r] = caiTicketBrut($shop, $id);
        if ($ticket === null) { return fileError(empty($r['refus']) ? 404 : 403, 'Ce ticket n’est pas celui du magasin.'); }
        $invoice = (int) ($ticket['id_invoice'] ?? 0);
        if ($invoice > 0) { return sendOriginalPdf('/invoices/' . $invoice . '/document?lang=fr', dmFichier('Facture', (string) $invoice)); }
        if (!empty($ticket['deferral_payment'])) {
            return fileError(409, 'Ce ticket est en paiement différé : il n’a pas de reçu, sa pièce sera la facture (Factures › À facturer).');
        }
        sendReceiptSheet($shop, $ticket, 'fr');
        return sendOriginalPdf('/transactions/' . $id . '/receipt', dmFichier('Ticket', (string) ($ticket['ticket_key'] ?? '') ?: (string) $id));
    }
    if ($type === 'correction' && $id > 0) {
        [$correction, $r] = caiCorrectionLue($shop, $id);
        if ($correction === null) { return fileError(empty($r['refus']) ? 404 : 403, 'Cette correction n’est pas celle du magasin.'); }
        return sendOriginalPdf('/sales-corrections/' . $id . '/document', dmFichier('Correction', $correction['numero'] ?: (string) $id));
    }
    if ($type === 'controle') {
        $period = caiPeriode($_GET['du'] ?? '', $_GET['au'] ?? '', date('Y-m-d'));
        if ($period === null) { return fileError(400, 'Une période de ' . CAI_JOURS_MAX . ' jours au plus.'); }
        return sendOriginalPdf('/panel/sales-anomalies/report.pdf?' . http_build_query(['date_from' => $period[0], 'date_to' => $period[1]]
            + caiFiltresTfb(caiFiltresControle($_GET))), dmFichier('Controle', $period[0], $period[1]));
    }
    return fileError(404, 'Document inconnu.');
}

function invoiceDocument(int $shop): array
{
    $id = (int) ($_GET['id'] ?? 0);
    $type = $_GET['type'] ?? '';
    if ($type === 'recap') {
        [$month] = caiMois($_GET['periode'] ?? '', date('Y-m-d'));
        return sendOriginalPdf('/shops/' . $shop . '/invoices/summary?period=' . $month, dmFichier('Factures', $month));
    }
    if (!in_array($type, ['facture', 'correction'], true) || $id <= 0) { return fileError(404, 'Document inconnu.'); }
    if ($type === 'facture') {
        [$pdf, $name, $code, $error] = invoicePdf($shop, $id, facLangue($_GET['lang'] ?? ''));
        if ($pdf !== null) { sendFile($pdf, 'application/pdf', $name); }
        return fileError($code, $error);
    }
    // A credit note is checked through its invoice, which must be the shop's.
    [$raw, $r] = facFactureBrute($shop, (int) ($_GET['facture'] ?? 0), '?include=products&with_corrections=1');
    if ($raw === null) { return fileError(empty($r['refus']) && empty($r['autre']) ? 404 : 403, 'Ce document n’est pas celui du magasin.'); }
    $document = array_values(array_filter(facFacture($raw)['corrections'], static fn (array $c): bool => $c['id'] === $id))[0] ?? null;
    if ($document === null) { return fileError(404, 'Cette note de crédit n’est pas de cette facture.'); }
    return sendOriginalPdf('/corrections/' . $id . '/document?lang=' . facLangue($_GET['lang'] ?? ''),
        dmFichier('Note-de-credit', (string) ($document['numero'] ?? '') ?: (string) $id));
}

/** The invoice of the franchisor, as TF Buddy issued it. */
function royaltyDocument(int $shop): array
{
    [$d, $error] = redRelire((int) ($_GET['id'] ?? 0));
    return $d === null ? $error : sendOriginalPdf('/panel/royalties/invoices/' . (int) $d['invoice']['id'] . '/pdf', redFichierPdf($d['invoice']));
}

function reportDocument(int $shop): array
{
    $type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
    if ($type === 'objectifs' || $type === 'objectifs-csv') {
        $month = rptMois($_GET['mois'] ?? '');
        if ($month === null) { return fileError(400, 'Un mois passé ou ce mois-ci.'); }
        [$targets, $r] = rptObjectifsLus($shop, $month);
        if ($targets === null) { return fileError(empty($r['refus']) ? 502 : 403, 'TF Buddy ne rend pas les objectifs du mois (' . pclMotif($r) . ').'); }
        $m = dmMagasin($shop);
        if ($type === 'objectifs-csv') { rptSortieCsv(rptObjectifsCsv($targets), dmFichier('Objectifs', dmCourt($m), $month)); }
        dmSortie(rptDocObjectifs($targets, $m, $month), dmFichier('Objectifs', dmCourt($m), $month), '', 'fr');
    }
    if (str_starts_with($type, 'comparaison-')) { return comparisonDocument($shop, substr($type, 12)); }
    $error = null;
    $file = rptFichierDe($shop, $type, $_GET, $error);
    if ($file === null) { return fileError(400, (string) $error); }
    if (str_starts_with($type, 'marge-')) {
        [$from, $to] = rptPeriode($_GET['du'] ?? '', $_GET['au'] ?? '');
        if ($type !== 'marge-pdf') { return fileError(...rvfServir($shop, $type, $from, $to, $_GET)); }
        $choice = rvfChoix($_GET['choix'] ?? null);
        [$sales, $r] = rptMargeLue($shop, $from, $to, rvfChoixVide($choice) ? null : $choice);
        if ($sales === null) { return fileError(empty($r['refus']) ? 502 : 403, 'TF Buddy ne rend pas les ventes de la période (' . pclMotif($r) . ').'); }
        $m = dmMagasin($shop);
        dmSortie(rptDocMarge($sales, $m, $from, $to, rvfChoixVide($choice) ? null : rvfChoixTexte($choice, rptMargeNoms($sales))), dmFichier('Ventes-et-marge', dmCourt($m), $from, $to), '', 'fr');
    }
    [$path, $name, $format] = $file;
    if ($format === 'pdf') { return sendOriginalPdf($path, $name); }
    [$csv, $failure] = rptCsvLu($path);
    if ($csv === null) { return fileError(...$failure); }
    rptSortieCsv($type === 'mois-csv' ? rptCsvMoisSigne($csv) : $csv, $name);
    return [];
}

/** One file attached to a request, already checked: {code, data}. */
function sendAttachment(string $path, string $bytes, string $type, string $name): array
{
    $file = tempnam(sys_get_temp_dir(), 'sdat');
    if ($file === false || file_put_contents($file, $bytes) !== strlen($bytes)) { return ['code' => 500, 'data' => null]; }
    try {
        $r = ShopDashboard::api()->postMultipart($path, [], ['attachments' => ['name' => [$name], 'type' => [$type], 'tmp_name' => [$file],
            'error' => [UPLOAD_ERR_OK], 'size' => [strlen($bytes)]]]);
    } finally { unlink($file); }
    return ['code' => (int) ($r['code'] ?? 0), 'data' => $r];
}
