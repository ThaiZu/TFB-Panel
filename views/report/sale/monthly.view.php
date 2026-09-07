<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['reports']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><?=$translations['monthly_sale']?></h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body px-3 py-4-5">
                            <?php if (!empty($warnings)): ?>
                                <div class="row">
                                    <div class="col-4"></div>
                                    <div class="col-4">
                                        <div class="alert alert-warning text-center"
                                             role="alert"><?= implode("<br>", $warnings) ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if(!empty($errors)): ?>
                                <div class="row">
                                    <div class="col-4"></div>
                                    <div class="col-4">
                                        <div class="alert alert-danger text-center" role="alert"><?=implode("<br>", $errors)?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if(!empty($messages)): ?>
                                <div class="row">
                                    <div class="col-4"></div>
                                    <div class="col-4">
                                        <div class="alert alert-success text-center" role="alert"><?=implode("<br>", $messages)?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <label class="form-label" for="doc_date">
                                        <?=$translations['month']?>
                                    </label>
                                    <input type="month" class="form-control" id="report_month_year" name="month_year" value="<?=date('Y-m')?>" max="<?=date('Y-m')?>">
                                </div>
                            </div>
                            <div class="row mt-4 text-center">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <button class="btn btn-success float-start" onclick="getReportPDF(this)"><span id="btn_string_content_pdf"><?=$translations['generate']?> [PDF]</span>
                                        <div class="spinner-border" style="display: none"
                                             role="status" id="loading_spinner_pdf">
                                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                        </div>
                                    </button>
                                    <button class="btn btn-outline-success float-start" onclick="getReportPDFNew(this)"><span id="btn_string_content_pdf_new"><?=$translations['generate']?> [PDF] New</span>
                                        <div class="spinner-border" style="display: none"
                                             role="status" id="loading_spinner_pdf_new">
                                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                        </div>
                                    </button>

                                    <button class="btn btn-primary float-end" onclick="getReportCSV(this)"><span id="btn_string_content_csv"><?=$translations['generate']?> [CSV]</span>
                                        <div class="spinner-border" style="display: none"
                                             role="status" id="loading_spinner_csv">
                                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4" id="correction_monthly_summary_card">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h4 class="card-title mb-0"><?=$translations['monthly_financial_corrections_title']?></h4>
                        <a class="btn btn-sm btn-outline-primary" id="monthly_corrections_link" href="#"><?=$translations['open_filtered_corrections']?></a>
                    </div>
                    <div class="card-body">
                        <div id="monthly_correction_loading" class="text-muted"><?=$translations['loading']?></div>
                        <div id="monthly_correction_error" class="alert alert-warning" style="display:none"></div>
                        <div id="monthly_correction_content" style="display:none">
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['sales_before_corrections']?></div><div class="fs-5 fw-bold" data-monthly-field="sales_before_corrections">0.00</div></div></div>
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['corrections_created']?></div><div class="fs-5 fw-bold text-danger" data-monthly-field="corrections_created">0.00</div><div class="small text-muted"><span data-monthly-field="corrections_count_created">0</span> <?=$translations['corrections_count']?></div></div></div>
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['corrections_cancelled_reversals']?></div><div class="fs-5 fw-bold text-success" data-monthly-field="corrections_cancelled_reversals">0.00</div><div class="small text-muted"><span data-monthly-field="corrections_count_cancelled">0</span> <?=$translations['cancellations_count']?></div></div></div>
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['corrections_net_effect']?></div><div class="fs-5 fw-bold" data-monthly-field="corrections_net_effect">0.00</div></div></div>
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['sales_after_corrections']?></div><div class="fs-5 fw-bold" data-monthly-field="sales_after_corrections">0.00</div></div></div>
                            </div>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-striped align-middle mb-0">
                                    <thead><tr><th><?=$translations['metric']?></th><th class="text-end"><?=$translations['gross']?></th><th class="text-end"><?=$translations['vat']?></th><th class="text-end"><?=$translations['net']?></th></tr></thead>
                                    <tbody id="monthly_correction_financial_rows"></tbody>
                                </table>
                            </div>
                            <h6><?=$translations['refund_payment_breakdown']?></h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped align-middle mb-0">
                                    <thead><tr><th><?=$translations['refund_payment_method']?></th><th class="text-end"><?=$translations['corrections_created']?></th><th class="text-end"><?=$translations['corrections_cancelled_reversals']?></th><th class="text-end"><?=$translations['corrections_net_effect']?></th></tr></thead>
                                    <tbody id="monthly_refund_breakdown"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4" id="later_corrections_card">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h4 class="card-title mb-0"><?=$translations['later_original_period_corrections_title']?></h4>
                        <a class="btn btn-sm btn-outline-primary" id="monthly_later_corrections_link" href="#"><?=$translations['open_filtered_corrections']?></a>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info"><?=$translations['later_corrections_analytics_notice']?></div>
                        <div id="later_correction_loading" class="text-muted"><?=$translations['loading']?></div>
                        <div id="later_correction_error" class="alert alert-warning" style="display:none"></div>
                        <div id="later_correction_content" style="display:none">
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-4"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['corrections_created']?></div><div class="fs-5 fw-bold text-danger" data-later-field="created_gross">0.00</div></div></div>
                                <div class="col-12 col-md-4"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['corrections_cancelled_reversals']?></div><div class="fs-5 fw-bold text-success" data-later-field="cancelled_gross">0.00</div></div></div>
                                <div class="col-12 col-md-4"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['current_analytic_effect']?></div><div class="fs-5 fw-bold" data-later-field="current_gross">0.00</div><div class="small text-muted"><span data-later-field="corrections_count">0</span> <?=$translations['corrections_count']?></div></div></div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped align-middle mb-0">
                                    <thead><tr><th><?=$translations['correction_number']?></th><th><?=$translations['ticket_key']?></th><th><?=$translations['sale_date']?></th><th><?=$translations['correction_date']?></th><th><?=$translations['cancellation_date']?></th><th class="text-end"><?=$translations['created_effect']?></th><th class="text-end"><?=$translations['cancelled_reversal']?></th><th class="text-end"><?=$translations['current_analytic_effect']?></th></tr></thead>
                                    <tbody id="later_corrections_rows"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4" id="invoice_period_transfers_card">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h4 class="card-title mb-0"><?=$translations['invoice_period_transfers_title']?></h4>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-sm btn-outline-danger" id="invoice_transfer_out_pdf" onclick="downloadInvoicePeriodTransferDocument('out')" disabled><?=$translations['invoice_period_transfers_out_pdf']?></button>
                            <button class="btn btn-sm btn-outline-success" id="invoice_transfer_in_pdf" onclick="downloadInvoicePeriodTransferDocument('in')" disabled><?=$translations['invoice_period_transfers_in_pdf']?></button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info"><?=$translations['invoice_period_transfers_notice']?></div>
                        <div id="invoice_transfer_loading" class="text-muted"><?=$translations['loading']?></div>
                        <div id="invoice_transfer_error" class="alert alert-warning" style="display:none"></div>
                        <div id="invoice_transfer_content" style="display:none">
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-6"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['invoice_period_transfers_out_description']?></div><div class="fs-5 fw-bold text-danger" data-transfer-field="out_gross">0.00</div><div class="small text-muted"><span data-transfer-field="out_invoices">0</span> <?=$translations['invoice_period_transfers_invoices']?>, <span data-transfer-field="out_transactions">0</span> <?=$translations['invoice_period_transfers_transactions']?></div></div></div>
                                <div class="col-12 col-md-6"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['invoice_period_transfers_in_description']?></div><div class="fs-5 fw-bold text-success" data-transfer-field="in_gross">0.00</div><div class="small text-muted"><span data-transfer-field="in_invoices">0</span> <?=$translations['invoice_period_transfers_invoices']?>, <span data-transfer-field="in_transactions">0</span> <?=$translations['invoice_period_transfers_transactions']?></div></div></div>
                            </div>
                            <div class="row g-3">
                                <div class="col-12 col-xl-6">
                                    <h6><?=$translations['invoice_period_transfers_out']?></h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped align-middle mb-0">
                                            <thead><tr><th><?=$translations['invoice_period_transfers_invoice']?></th><th><?=$translations['invoice_period_transfers_customer']?></th><th><?=$translations['invoice_period_transfers_from_month']?></th><th><?=$translations['invoice_period_transfers_to_month']?></th><th class="text-end"><?=$translations['gross']?></th></tr></thead>
                                            <tbody id="invoice_transfer_out_rows"></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-12 col-xl-6">
                                    <h6><?=$translations['invoice_period_transfers_in']?></h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped align-middle mb-0">
                                            <thead><tr><th><?=$translations['invoice_period_transfers_invoice']?></th><th><?=$translations['invoice_period_transfers_customer']?></th><th><?=$translations['invoice_period_transfers_from_month']?></th><th><?=$translations['invoice_period_transfers_to_month']?></th><th class="text-end"><?=$translations['gross']?></th></tr></thead>
                                            <tbody id="invoice_transfer_in_rows"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script type="text/javascript">

            const correctionReportTranslations = {
                error: <?=json_encode($translations['correction_report_load_error'])?>,
                noData: <?=json_encode($translations['no_data'])?>,
                before: <?=json_encode($translations['sales_before_corrections'])?>,
                created: <?=json_encode($translations['corrections_created'])?>,
                cancelled: <?=json_encode($translations['corrections_cancelled_reversals'])?>,
                netEffect: <?=json_encode($translations['corrections_net_effect'])?>,
                after: <?=json_encode($translations['sales_after_corrections'])?>,
                genericError: <?=json_encode($translations['invoice_period_transfers_generic_error'])?>
            };
            const reportCurrency = <?=json_encode(APP_CURRENCY_SYMBOL)?>;

            function money(value) {
                const number = Number.parseFloat(value ?? 0);
                return `${Number.isFinite(number) ? number.toFixed(2) : '0.00'} ${reportCurrency}`;
            }

            function monthBounds(monthYear) {
                const [year, month] = monthYear.split('-').map(Number);
                const start = `${monthYear}-01`;
                const endDate = new Date(year, month, 0).getDate();
                return { start, end: `${monthYear}-${String(endDate).padStart(2, '0')}` };
            }

            function setMonthlyField(name, value) {
                document.querySelectorAll(`[data-monthly-field="${name}"]`).forEach(el => {
                    el.innerText = ['corrections_count_created', 'corrections_count_cancelled'].includes(name) ? (value ?? 0) : money(value);
                });
            }

            function renderCorrectionFinancialRows(summary, tbodyId) {
                const tbody = document.getElementById(tbodyId);
                const financials = summary.correction_financials || {};
                const rows = [
                    [correctionReportTranslations.before, financials.gross?.sales_before_corrections ?? summary.sales_before_corrections, financials.tax?.sales_before_corrections ?? financials.tax_before_corrections, financials.net?.sales_before_corrections ?? financials.net_before_corrections],
                    [correctionReportTranslations.created, financials.gross?.corrections_created ?? summary.corrections_created, financials.tax?.corrections_created, financials.net?.corrections_created],
                    [correctionReportTranslations.cancelled, financials.gross?.corrections_cancelled_reversals ?? summary.corrections_cancelled_reversals, financials.tax?.corrections_cancelled_reversals, financials.net?.corrections_cancelled_reversals],
                    [correctionReportTranslations.netEffect, financials.gross?.corrections_net_effect ?? summary.corrections_net_effect, financials.tax?.corrections_net_effect, financials.net?.corrections_net_effect],
                    [correctionReportTranslations.after, financials.gross?.sales_after_corrections ?? summary.sales_after_corrections, financials.tax?.sales_after_corrections ?? financials.tax_after_corrections, financials.net?.sales_after_corrections ?? financials.net_after_corrections]
                ];
                tbody.innerHTML = rows.map(row => `<tr><td>${row[0]}</td><td class="text-end">${money(row[1])}</td><td class="text-end">${money(row[2])}</td><td class="text-end">${money(row[3])}</td></tr>`).join('');
            }

            function renderMonthlyRefundBreakdown(summary) {
                const tbody = document.getElementById('monthly_refund_breakdown');
                const rows = summary.corrections_by_refund_payment_type || [];
                if (!rows.length) {
                    tbody.innerHTML = `<tr><td colspan="4" class="text-muted text-center">${correctionReportTranslations.noData}</td></tr>`;
                    return;
                }
                tbody.innerHTML = rows.map(row => `<tr><td>${row.name || row.code || ('#' + row.id_refund_payment_type)}</td><td class="text-end">${money(row.corrections_created)}</td><td class="text-end">${money(row.corrections_cancelled_reversals)}</td><td class="text-end">${money(row.corrections_net_effect)}</td></tr>`).join('');
            }


            function setTransferField(name, value, asMoney = true) {
                document.querySelectorAll(`[data-transfer-field="${name}"]`).forEach(el => {
                    el.innerText = asMoney ? money(value) : (value ?? 0);
                });
            }

            function renderInvoiceTransferRows(rows, tbodyId) {
                const tbody = document.getElementById(tbodyId);
                if (!rows.length) {
                    tbody.innerHTML = `<tr><td colspan="5" class="text-muted text-center">${correctionReportTranslations.noData}</td></tr>`;
                    return;
                }
                tbody.innerHTML = rows.map(row => {
                    const invoice = row.invoice_number || row.document_number || ('#' + row.id_invoice);
                    return `<tr><td>${invoice}</td><td>${row.client_name || ''}</td><td>${row.source_month || ''}</td><td>${row.target_month || ''}</td><td class="text-end">${money(row.gross_value)}</td></tr>`;
                }).join('');
            }

            async function loadInvoicePeriodTransfers() {
                const month_year = document.getElementById('report_month_year').value;
                document.getElementById('invoice_transfer_loading').style.display = 'block';
                document.getElementById('invoice_transfer_error').style.display = 'none';
                document.getElementById('invoice_transfer_content').style.display = 'none';

                const result = await api('/ajax/reports/sales/monthly/invoice-period-transfers', { method: 'GET', data: { month_year } });
                document.getElementById('invoice_transfer_loading').style.display = 'none';
                if (!result.ok || !result.data) {
                    const error = document.getElementById('invoice_transfer_error');
                    error.innerText = result.description || correctionReportTranslations.error;
                    error.style.display = 'block';
                    return;
                }

                const data = result.data;
                const outgoing = data.outgoing || { items: [], summary: {} };
                const incoming = data.incoming || { items: [], summary: {} };
                setTransferField('out_gross', outgoing.summary?.gross_value);
                setTransferField('out_invoices', outgoing.summary?.invoices_count, false);
                setTransferField('out_transactions', outgoing.summary?.transactions_count, false);
                setTransferField('in_gross', incoming.summary?.gross_value);
                setTransferField('in_invoices', incoming.summary?.invoices_count, false);
                setTransferField('in_transactions', incoming.summary?.transactions_count, false);
                renderInvoiceTransferRows(outgoing.items || [], 'invoice_transfer_out_rows');
                renderInvoiceTransferRows(incoming.items || [], 'invoice_transfer_in_rows');
                document.getElementById('invoice_transfer_out_pdf').disabled = !(outgoing.items || []).length;
                document.getElementById('invoice_transfer_in_pdf').disabled = !(incoming.items || []).length;
                document.getElementById('invoice_transfer_content').style.display = 'block';
            }

            async function downloadInvoicePeriodTransferDocument(direction) {
                const month_year = document.getElementById('report_month_year').value;
                try {
                    await downloadPdf(
                        '/ajax/reports/sales/monthly/invoice-period-transfers/document',
                        { month_year, direction },
                        `invoice_period_transfers_${direction}_${month_year}.pdf`
                    );
                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || correctionReportTranslations.genericError);
                }
            }

            async function loadMonthlyCorrectionSummary() {
                const month_year = document.getElementById('report_month_year').value;
                const bounds = monthBounds(month_year);
                document.getElementById('monthly_corrections_link').href = `<?=ROOT?>/sales-corrections?created_from=${bounds.start}&created_to=${bounds.end}`;
                document.getElementById('monthly_later_corrections_link').href = `<?=ROOT?>/sales-corrections?sale_from=${bounds.start}&sale_to=${bounds.end}`;
                document.getElementById('monthly_correction_loading').style.display = 'block';
                document.getElementById('monthly_correction_error').style.display = 'none';
                document.getElementById('monthly_correction_content').style.display = 'none';
                const result = await api('/ajax/reports/sales/monthly/summary', { method: 'GET', data: { month_year } });
                document.getElementById('monthly_correction_loading').style.display = 'none';
                if (!result.ok || !result.data) {
                    const error = document.getElementById('monthly_correction_error');
                    error.innerText = result.description || correctionReportTranslations.error;
                    error.style.display = 'block';
                    return;
                }
                const summary = result.data;
                ['sales_before_corrections', 'corrections_created', 'corrections_cancelled_reversals', 'corrections_net_effect', 'sales_after_corrections', 'corrections_count_created', 'corrections_count_cancelled'].forEach(field => setMonthlyField(field, summary[field]));
                renderCorrectionFinancialRows(summary, 'monthly_correction_financial_rows');
                renderMonthlyRefundBreakdown(summary);
                document.getElementById('monthly_correction_content').style.display = 'block';
            }

            async function loadLaterCorrections() {
                const month_year = document.getElementById('report_month_year').value;
                document.getElementById('later_correction_loading').style.display = 'block';
                document.getElementById('later_correction_error').style.display = 'none';
                document.getElementById('later_correction_content').style.display = 'none';
                const result = await api('/ajax/reports/sales/monthly/later-corrections', { method: 'GET', data: { month_year } });
                document.getElementById('later_correction_loading').style.display = 'none';
                if (!result.ok || !result.data) {
                    const error = document.getElementById('later_correction_error');
                    error.innerText = result.description || correctionReportTranslations.error;
                    error.style.display = 'block';
                    return;
                }
                const data = result.data;
                const summary = data.summary || {};
                document.querySelector('[data-later-field="created_gross"]').innerText = money(summary.created_effect?.gross);
                document.querySelector('[data-later-field="cancelled_gross"]').innerText = money(summary.cancelled_reversals?.gross);
                document.querySelector('[data-later-field="current_gross"]').innerText = money(summary.current_analytic_effect?.gross);
                document.querySelector('[data-later-field="corrections_count"]').innerText = summary.corrections_count || 0;
                const tbody = document.getElementById('later_corrections_rows');
                const rows = data.items || [];
                if (!rows.length) {
                    tbody.innerHTML = `<tr><td colspan="8" class="text-muted text-center">${correctionReportTranslations.noData}</td></tr>`;
                } else {
                    tbody.innerHTML = rows.map(row => `<tr><td><a href="<?=ROOT?>/sales-corrections/${row.id}">${row.number}</a></td><td>${row.ticket_key || ''}</td><td>${row.sale_date || ''}</td><td>${row.correction_date || ''}</td><td>${row.cancellation_date || '-'}</td><td class="text-end">${money(row.created_effect?.gross)}</td><td class="text-end">${money(row.cancelled_reversal?.gross)}</td><td class="text-end">${money(row.current_analytic_effect?.gross)}</td></tr>`).join('');
                }
                document.getElementById('later_correction_content').style.display = 'block';
            }

            function loadMonthlyCorrectionReports() {
                loadMonthlyCorrectionSummary();
                loadLaterCorrections();
                loadInvoicePeriodTransfers();
            }

            document.addEventListener('DOMContentLoaded', () => {
                document.getElementById('report_month_year').addEventListener('change', loadMonthlyCorrectionReports);
                loadMonthlyCorrectionReports();
            });


            async function getReportPDF(btn){
                const month_year = document.getElementById('report_month_year').value;
                document.getElementById('btn_string_content_pdf').style.display = "none";
                document.getElementById('loading_spinner_pdf').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadPdf(
                        '/ajax/reports/sales/monthly',
                        { month_year },
                        `monthly_report_${month_year}.pdf`
                    );

                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || 'Something went wrong.');
                } finally {
                    document.getElementById('btn_string_content_pdf').style.display = "block";
                    document.getElementById('loading_spinner_pdf').style.display = "none";
                    btn.disabled = false;
                }
            }

            async function getReportPDFNew(btn){
                const month_year = document.getElementById('report_month_year').value;
                document.getElementById('btn_string_content_pdf_new').style.display = "none";
                document.getElementById('loading_spinner_pdf_new').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadPdf(
                        '/ajax/reports/sales/monthly/new',
                        { month_year },
                        `monthly_report_${month_year}.pdf`
                    );

                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || 'Something went wrong.');
                } finally {
                    document.getElementById('btn_string_content_pdf_new').style.display = "block";
                    document.getElementById('loading_spinner_pdf_new').style.display = "none";
                    btn.disabled = false;
                }
            }

            async function getReportCSV(btn){
                const month_year = document.getElementById('report_month_year').value;
                document.getElementById('btn_string_content_csv').style.display = "none";
                document.getElementById('loading_spinner_csv').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadCsv(
                        '/ajax/reports/sales/monthly/csv',
                        { month_year },
                        `monthly_report_${month_year}.csv`
                    );

                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || 'Something went wrong.');
                } finally {
                    document.getElementById('btn_string_content_csv').style.display = "block";
                    document.getElementById('loading_spinner_csv').style.display = "none";
                    btn.disabled = false;
                }
            }
        </script>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
