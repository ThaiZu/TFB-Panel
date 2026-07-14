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
                        <h4 class="card-title"><?=$translations['daily_sale']?></h4>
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
                                        <?=$translations['date']?>
                                    </label>
                                    <input type="date" class="form-control" id="report_date" name="date" value="<?=date('Y-m-d')?>" max="<?=date('Y-m-d')?>">
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="btn-group">
                                        <button class="btn btn-success" onclick="getReport(this)"><span id="btn_string_content"><?=$translations['generate']?></span>
                                            <div class="spinner-border" style="display: none"
                                                 role="status" id="loading_spinner">
                                                <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                            </div>
                                        </button>
                                        <button class="btn btn-outline-success" onclick="getReportNew(this)"><span id="btn_string_content_new"><?=$translations['generate']?>[NEW]</span>
                                            <div class="spinner-border" style="display: none"
                                                 role="status" id="loading_spinner_new">
                                                <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                            </div>
                                        </button>

                                        <button class="btn btn-info" onclick="getCashFlowCSV(this)"><span id="btn_string_content_cash_flow"><?=$translations['generate_cash_flow']?> [CSV]</span>
                                            <div class="spinner-border" style="display: none"
                                                 role="status" id="loading_spinner_cash_flow">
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
        </div>

        <div class="row mt-4" id="correction_daily_summary_card">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h4 class="card-title mb-0"><?=$translations['correction_report_daily_title']?></h4>
                        <a class="btn btn-sm btn-outline-primary" id="daily_corrections_link" href="#"><?=$translations['open_filtered_corrections']?></a>
                    </div>
                    <div class="card-body">
                        <div id="daily_correction_loading" class="text-muted"><?=$translations['loading']?></div>
                        <div id="daily_correction_error" class="alert alert-warning" style="display:none"></div>
                        <div id="daily_correction_content" style="display:none">
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['sales_before_corrections']?></div><div class="fs-5 fw-bold" data-daily-field="sales_before_corrections">0.00</div></div></div>
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['corrections_created']?></div><div class="fs-5 fw-bold text-danger" data-daily-field="corrections_created">0.00</div><div class="small text-muted"><span data-daily-field="corrections_count_created">0</span> <?=$translations['corrections_count']?></div></div></div>
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['corrections_cancelled_reversals']?></div><div class="fs-5 fw-bold text-success" data-daily-field="corrections_cancelled_reversals">0.00</div><div class="small text-muted"><span data-daily-field="corrections_count_cancelled">0</span> <?=$translations['cancellations_count']?></div></div></div>
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['corrections_net_effect']?></div><div class="fs-5 fw-bold" data-daily-field="corrections_net_effect">0.00</div></div></div>
                                <div class="col-12 col-md-6 col-xl"><div class="border rounded p-3 h-100"><div class="text-muted small"><?=$translations['sales_after_corrections']?></div><div class="fs-5 fw-bold" data-daily-field="sales_after_corrections">0.00</div></div></div>
                            </div>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-striped align-middle mb-0">
                                    <thead><tr><th><?=$translations['metric']?></th><th class="text-end"><?=$translations['gross']?></th><th class="text-end"><?=$translations['vat']?></th><th class="text-end"><?=$translations['net']?></th></tr></thead>
                                    <tbody id="daily_correction_financial_rows"></tbody>
                                </table>
                            </div>
                            <h6><?=$translations['refund_payment_breakdown']?></h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped align-middle mb-0">
                                    <thead><tr><th><?=$translations['refund_payment_method']?></th><th class="text-end"><?=$translations['corrections_created']?></th><th class="text-end"><?=$translations['corrections_cancelled_reversals']?></th><th class="text-end"><?=$translations['corrections_net_effect']?></th></tr></thead>
                                    <tbody id="daily_refund_breakdown"></tbody>
                                </table>
                            </div>
                            <div class="form-text mt-2"><?=$translations['corrections_not_sales_receipts_note']?></div>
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
                after: <?=json_encode($translations['sales_after_corrections'])?>
            };
            const reportCurrency = <?=json_encode(APP_CURRENCY_SYMBOL)?>;

            function money(value) {
                const number = Number.parseFloat(value ?? 0);
                return `${Number.isFinite(number) ? number.toFixed(2) : '0.00'} ${reportCurrency}`;
            }

            function setDailyField(name, value) {
                document.querySelectorAll(`[data-daily-field="${name}"]`).forEach(el => {
                    el.innerText = ['corrections_count_created', 'corrections_count_cancelled'].includes(name) ? (value ?? 0) : money(value);
                });
            }

            function renderDailyCorrectionFinancials(summary) {
                const tbody = document.getElementById('daily_correction_financial_rows');
                const financials = summary.correction_financials || {};
                const rows = [
                    [correctionReportTranslations.before, financials.gross?.sales_before_corrections ?? summary.sales_before_corrections, financials.tax?.sales_before_corrections ?? summary.correction_financials?.tax_before_corrections, financials.net?.sales_before_corrections ?? summary.correction_financials?.net_before_corrections],
                    [correctionReportTranslations.created, financials.gross?.corrections_created ?? summary.corrections_created, financials.tax?.corrections_created, financials.net?.corrections_created],
                    [correctionReportTranslations.cancelled, financials.gross?.corrections_cancelled_reversals ?? summary.corrections_cancelled_reversals, financials.tax?.corrections_cancelled_reversals, financials.net?.corrections_cancelled_reversals],
                    [correctionReportTranslations.netEffect, financials.gross?.corrections_net_effect ?? summary.corrections_net_effect, financials.tax?.corrections_net_effect, financials.net?.corrections_net_effect],
                    [correctionReportTranslations.after, financials.gross?.sales_after_corrections ?? summary.sales_after_corrections, financials.tax?.sales_after_corrections ?? summary.correction_financials?.tax_after_corrections, financials.net?.sales_after_corrections ?? summary.correction_financials?.net_after_corrections]
                ];
                tbody.innerHTML = rows.map(row => `<tr><td>${row[0]}</td><td class="text-end">${money(row[1])}</td><td class="text-end">${money(row[2])}</td><td class="text-end">${money(row[3])}</td></tr>`).join('');
            }

            function renderRefundBreakdown(summary) {
                const tbody = document.getElementById('daily_refund_breakdown');
                const rows = summary.corrections_by_refund_payment_type || [];
                if (!rows.length) {
                    tbody.innerHTML = `<tr><td colspan="4" class="text-muted text-center">${correctionReportTranslations.noData}</td></tr>`;
                    return;
                }
                tbody.innerHTML = rows.map(row => `<tr><td>${row.name || row.code || ('#' + row.id_refund_payment_type)}</td><td class="text-end">${money(row.corrections_created)}</td><td class="text-end">${money(row.corrections_cancelled_reversals)}</td><td class="text-end">${money(row.corrections_net_effect)}</td></tr>`).join('');
            }

            async function loadDailyCorrectionSummary() {
                const date = document.getElementById('report_date').value;
                document.getElementById('daily_corrections_link').href = `<?=ROOT?>/sales-corrections?created_from=${encodeURIComponent(date)}&created_to=${encodeURIComponent(date)}`;
                document.getElementById('daily_correction_loading').style.display = 'block';
                document.getElementById('daily_correction_error').style.display = 'none';
                document.getElementById('daily_correction_content').style.display = 'none';
                const result = await api('/ajax/reports/sales/daily/summary', { method: 'GET', data: { date } });
                document.getElementById('daily_correction_loading').style.display = 'none';
                if (!result.ok || !result.data) {
                    const error = document.getElementById('daily_correction_error');
                    error.innerText = result.description || correctionReportTranslations.error;
                    error.style.display = 'block';
                    return;
                }
                const summary = result.data;
                ['sales_before_corrections', 'corrections_created', 'corrections_cancelled_reversals', 'corrections_net_effect', 'sales_after_corrections', 'corrections_count_created', 'corrections_count_cancelled'].forEach(field => setDailyField(field, summary[field]));
                renderDailyCorrectionFinancials(summary);
                renderRefundBreakdown(summary);
                document.getElementById('daily_correction_content').style.display = 'block';
            }

            document.addEventListener('DOMContentLoaded', () => {
                document.getElementById('report_date').addEventListener('change', loadDailyCorrectionSummary);
                loadDailyCorrectionSummary();
            });


            async function getReport(btn){
                const date = document.getElementById('report_date').value;
                document.getElementById('btn_string_content').style.display = "none";
                document.getElementById('loading_spinner').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadPdf(
                        '/ajax/reports/sales/daily',
                        { date },
                        `daily_report_${date}.pdf`
                    );

                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || 'Something went wrong.');
                } finally {
                    document.getElementById('btn_string_content').style.display = "block";
                    document.getElementById('loading_spinner').style.display = "none";
                    btn.disabled = false;
                }
            }

            async function getReportNew(btn){
                const date = document.getElementById('report_date').value;
                document.getElementById('btn_string_content_new').style.display = "none";
                document.getElementById('loading_spinner_new').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadPdf(
                        '/ajax/reports/sales/daily/new',
                        { date },
                        `daily_report_${date}.pdf`
                    );

                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || 'Something went wrong.');
                } finally {
                    document.getElementById('btn_string_content_new').style.display = "block";
                    document.getElementById('loading_spinner_new').style.display = "none";
                    btn.disabled = false;
                }
            }

            async function getReportCSV(btn){
                const date = document.getElementById('report_date').value;
                document.getElementById('btn_string_content_csv').style.display = "none";
                document.getElementById('loading_spinner_csv').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadCsv(
                        '/ajax/reports/sales/daily/csv',
                        { date },
                        `daily_report_${date}.csv`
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

            async function getCashFlowCSV(btn){
                const date = document.getElementById('report_date').value;
                document.getElementById('btn_string_content_cash_flow').style.display = "none";
                document.getElementById('loading_spinner_cash_flow').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadCsv(
                        '/ajax/reports/sales/daily/cash-flow/csv',
                        { date },
                        `cash_flow_${date}.csv`
                    );

                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || 'Something went wrong.');
                } finally {
                    document.getElementById('btn_string_content_cash_flow').style.display = "block";
                    document.getElementById('loading_spinner_cash_flow').style.display = "none";
                    btn.disabled = false;
                }
            }
        </script>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
