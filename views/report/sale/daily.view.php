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

        <script type="text/javascript">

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
