import {api, downloadCsv, downloadPdf} from './modules/api.js';
import {openReceipt} from './modules/receipt.js';

window.api = api;
window.downloadPdf = downloadPdf;
window.openReceipt = openReceipt;
window.downloadCsv = downloadCsv;
