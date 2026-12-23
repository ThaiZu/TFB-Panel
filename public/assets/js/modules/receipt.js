import { downloadPdf } from "./api.js";

/** The receipt of a ticket: a page to print, or the PDF of TF Buddy. The tab opens at the click: later, the browser blocks it. */
export async function openReceipt(idTransaction) {
    const path = `/ajax/transactions/${idTransaction}/receipt`;
    const tab = window.open('', '_blank');
    try {
        const response = await fetch(`/panel${path}`, { credentials: 'same-origin' });
        if (tab && response.ok && (response.headers.get('Content-Type') || '').includes('text/html')) {
            tab.opener = null;
            tab.location = response.url;
            return;
        }
    } catch (err) { tab?.close(); throw err; }
    tab?.close();
    await downloadPdf(path, {}, `receipt_${idTransaction}.pdf`);
}
