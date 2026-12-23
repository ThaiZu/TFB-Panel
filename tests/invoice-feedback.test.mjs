import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const read = path => readFileSync(new URL('../' + path, import.meta.url), 'utf8');
const script = read('public/assets/js/pages/invoice-feedback.js');
const templates = ['views/document/invoice-feedback.php', 'views/document/invoice/feedback.twig'];
const errors = {
    INVOICE_CORRECTION_STALE: 'stale',
    INVOICE_CORRECTION_INVALID: 'invalid',
    INVOICE_CORRECTION_NO_CHANGE: 'unchanged',
    INVOICE_ISSUED_IMMUTABLE: 'frozen',
    INVOICE_DUPLICATE_TRANSACTION: 'duplicate',
    TRANSACTION_ALREADY_INVOICED: 'duplicate',
    INVOICE_VAT_MISMATCH: 'mismatch',
    INVOICE_BUYER_REQUIRED: 'party',
    PEPPOL_SENDING_ERROR: 'rejected',
    PEPPOL_DELIVERY_REQUIRES_VERIFICATION: 'pending'
};
for (const language of ['pl', 'fr', 'nl', 'it', 'en']) {
    const dictionary = JSON.parse(read('public/resources/lang/page/' + language + '/document.json'));
    const dataset = {};
    for (const key of [...Object.values(errors), 'unknown', 'send', 'check']) {
        const label = key === 'send' ? 'send_by_peppol' : 'invoice_' + key;
        dataset[key] = dictionary[label];
        assert.ok(dataset[key]?.trim(), language + ' ' + label);
        for (const file of templates) assert.match(read(file), new RegExp('data-' + key + '=.*' + label));
    }
    const window = { alert: text => { window.message = text; } };
    runInNewContext(script, { window, document: { currentScript: { dataset } } });

    test(language + ' distinguishes rejection from a missing response', () => {
        for (const doc of [{peppol_status: 'PENDING'}, {peppol_status:'ERROR', peppol_error:'timeout'}]) {
            assert.equal(window.invoiceNeedsReview(doc), true);
        }
        assert.equal(window.invoiceNeedsReview({peppol_status:'ERROR', peppol_error:'HTTP_REJECTED 422: failure'}), false);
        const button = {};
        for (const failure of [null, new Error('timeout'), {description:'<xml>private</xml>'}]) {
            window.invoiceFailure(failure, button);
            assert.equal(button.disabled, true);
            assert.equal(button.textContent, dataset.check);
            assert.equal(window.message, dataset.pending);
        }
        window.invoiceFailure({description:'PEPPOL_SENDING_ERROR'}, button);
        assert.equal(button.disabled, false);
        assert.equal(button.textContent, dataset.send);
        assert.ok(window.message.startsWith(dataset.rejected));
    });
    test(language + ' translates the actionable errors and omits provider details', () => {
        for (const [description, key] of Object.entries(errors)) {
            window.invoiceFailure({data: {description}, message: 'raw upstream message'});
            assert.equal(window.message, dataset[key] + ' (' + description + ')');
        }
        window.invoiceFailure({description:'unknown raw response'});
        assert.equal(window.message, dataset.unknown);
    });
}

for (const language of ['pl','en','fr','it','nl']) {
    test(language + ' separates transport, business response and retry eligibility', () => {
        const d = JSON.parse(read('public/resources/lang/page/' + language + '/document.json'));
        const labels = d.invoice_digiteal;
        const window = {};
        runInNewContext(script, {window, document: {currentScript: {dataset: {
            digiteal: JSON.stringify(labels), check: d.invoice_check,
            pending: d.invoice_pending, rejected: d.invoice_rejected
        }}}});
        for (const [phase, key] of Object.entries({
            VALIDATING:'validating', SENDING:'sending', ACCEPTED:'accepted',
            DELIVERED:'delivered', REJECTED:'refused', VALIDATION_REJECTED:'invalidXml',
            VALIDATION_UNAVAILABLE:'unavailable', FAILED:'failed'
        })) {
            const state = window.peppolState({peppol_phase:phase});
            assert.ok(state.title);
            assert.equal(state.title,labels[key]);
            assert.equal(state.sent,['ACCEPTED','DELIVERED'].includes(phase));
            assert.equal(state.retry,['REJECTED','VALIDATION_REJECTED','VALIDATION_UNAVAILABLE'].includes(phase));
        }
        const outage = window.peppolState({peppol_phase:'VALIDATION_UNAVAILABLE',peppol_validation_code:'VALIDATOR_HTTP_503'});
        assert.ok(outage.help.includes('VALIDATOR_HTTP_503') && !outage.help.includes(labels.warning));
        assert.ok(window.peppolState({peppol_phase:'VALIDATION_UNAVAILABLE',peppol_validation_code:'NOT_AVAILABLE_IN_PROD'}).help.includes(labels.configuration));
        assert.ok(window.peppolState({peppol_phase:'REJECTED',peppol_provider_code:'INVALID_DOCUMENT'}).help.includes(labels.invalidHelp));
        for (const phase of ['VERIFY','CONFLICT','UNEXPECTED']) {
            assert.equal(window.peppolState({peppol_phase:phase}).retry,false);
        }
        for (const response of ['AP','CA','PD','IP','AB','RE','UQ','CONFLICT']) {
            const state=window.peppolState({peppol_phase:'DELIVERED',peppol_response:response});
            if (['AP','RE'].includes(response)) {
                assert.equal(state.title,response === 'RE' ? labels.buyerRejected : labels.buyerAccepted);
                assert.ok(state.help.includes(labels.delivered));
            } else assert.ok(state.help.includes(labels[response]));
            assert.equal(state.sent,true);
            assert.equal(state.retry,false);
        }
        assert.equal(window.peppolState({peppol_status:'SENT'}).title,labels.accepted);
        assert.equal(window.peppolState({peppol_status:'DELIVERED'}).title,labels.delivered);
        assert.equal(window.peppolState({peppol_status:'ERROR',peppol_error:'timeout'}).retry,false);
        assert.equal(window.peppolState({was_sent_peppol:'1'}).retry,false);
        assert.equal(window.peppolState({}).retry,true);
    });
}

for (const language of ['pl','en','fr','it','nl']) {
    test(language + ' handles asynchronous results and gives safe retry instructions', () => {
        const d = JSON.parse(read('public/resources/lang/page/' + language + '/document.json'));
        const labels = d.invoice_digiteal;
        const window = {};
        runInNewContext(script,{window,document:{currentScript:{dataset:{
            digiteal:JSON.stringify(labels), pending:d.invoice_pending, rejected:d.invoice_rejected, check:d.invoice_check
        }}}});
        const queued = window.peppolState({peppol_phase:'QUEUED',peppol_future_code:'NEXT-01'});
        assert.equal(queued.title,labels.queued);
        assert.equal(queued.retry,false);
        assert.equal(queued.sent,false);
        assert.ok(queued.help.includes(labels.wait));
        assert.ok(queued.help.includes(labels.future));
        assert.ok(queued.help.includes('NEXT-01'));
        for (const [phase,code,key,retry] of [
            ['REJECTED','FILE_TOO_LARGE','size',true],
            ['REJECTED','PARTICIPANT_NOT_REGISTERED_TO_CALLER','permission',true],
            ['REJECTED','REMOTE_AP_UNAVAILABLE','remote',true],
            ['REJECTED','RECIPIENT_SMP_UNAVAILABLE','registry',true],
            ['REJECTED','DIGITEAL_AP_500_ERROR','operator',true],
            ['CONFLICT','DUPLICATED_DOCUMENT','duplicateDocument',false],
            ['FAILED','RECIPIENT_NOT_IN_PEPPOL','recipient',false],
            ['FAILED','FAILED_TO_PRODUCE_SBDH','envelope',false],
            ['FAILED','DIGITEAL_AP_ERROR','operator',false],
            ['VERIFY','TECHNICAL_ERROR','technical',false],
            ['CONFLICT','REFERENCE_CONFLICT','references',false],
        ]) {
            const state = window.peppolState({peppol_phase:phase,peppol_provider_code:code});
            assert.equal(state.retry,retry);
            assert.ok(labels[key] && state.help.includes(labels[key]));
        }
        const refused = window.peppolState({peppol_phase:'DELIVERED',peppol_response:'RE'});
        assert.equal(refused.title,labels.buyerRejected);
        assert.equal(refused.attention,true);
        assert.equal(refused.retry,false);
        assert.ok(refused.help.includes(labels.delivered));
        const unknown = window.peppolState({peppol_phase:'VERIFY',peppol_provider_code:'sensitive',peppol_future_code:'<a>secret'});
        assert.equal(unknown.help,d.invoice_pending);
    });
}

for (const phase of ['SENDING','QUEUED','VERIFY','DELIVERED']) {
    test(phase + ' stays protected when a concurrent send returns 422 in either order', async () => {
        for (const getFirst of [true,false]) {
            const window = {alert() {}};
            let reply;
            const api = () => new Promise(resolve => { reply = resolve; });
            const cell = {dataset:{},setAttribute(){},replaceChildren(){},appendChild(){}};
            const document = {currentScript:{dataset:{}},querySelectorAll:()=>[],createElement:()=>({})};
            runInNewContext(script,{window,document,api});
            const sending = window.submitPeppol({id:42},{},cell,cell,false);
            const version = window.peppolReadVersion();
            const refresh = () => window.mergePeppolRow({id:42,peppol_phase:phase},version);
            let visible = getFirst ? refresh() : null;
            reply({success:false,description:'PEPPOL_VALIDATION_REJECTED',errors:{rule:'BR-CO-11'}});
            await sending;
            if (getFirst) assert.equal(cell.dataset.peppolRow,undefined);
            else visible = refresh();
            assert.equal(window.peppolState(visible).phase,phase);
            assert.equal(window.peppolState(visible).retry,false);
        }
    });
}
