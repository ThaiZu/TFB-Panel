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
                        <h4 class="card-title"><?=$translations['custom_report']?></h4>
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
                                <div class="col-3"></div>
                                <div class="col-3">
                                    <label class="form-label" for="report_date_from">
                                        <?=$translations['date_from']?>
                                    </label>
                                    <input type="date" class="form-control" id="report_date_from" name="date_from" value="<?=date('Y-m-d')?>" max="<?=date('Y-m-d')?>">
                                </div>
                                <div class="col-3">
                                    <label class="form-label" for="report_date_to">
                                        <?=$translations['date_to']?>
                                    </label>
                                    <input type="date" class="form-control" id="report_date_to" name="date_to" value="<?=date('Y-m-d')?>" max="<?=date('Y-m-d')?>">
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="btn-group">
<!--                                        <button class="btn btn-success" onclick="getReport(this)"><span id="btn_string_content">--><?php //=$translations['generate']?><!--</span>-->
<!--                                            <div class="spinner-border" style="display: none"-->
<!--                                                 role="status" id="loading_spinner">-->
<!--                                                <span class="visually-hidden">--><?php //= $translations['loading'] ?><!--</span>-->
<!--                                            </div>-->
<!--                                        </button>-->

                                        <button class="btn btn-info" onclick="getCashFlowCSV(this)"><span id="btn_string_content_cash_flow"><?=$translations['generate_cash_flow']?> [CSV]</span>
                                            <div class="spinner-border" style="display: none"
                                                 role="status" id="loading_spinner_cash_flow">
                                                <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                            </div>
                                        </button>

                                        <button class="btn btn-outline-info" onclick="getCashFlowCSVSplitted(this)"><span id="btn_string_content_cash_flow_splitted"><?=$translations['generate_cash_flow']?> splitted [CSV]</span>
                                            <div class="spinner-border" style="display: none"
                                                 role="status" id="loading_spinner_cash_flow_splitted">
                                                <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                            </div>
                                        </button>

<!--                                        <button class="btn btn-primary float-end" onclick="getReportCSV(this)"><span id="btn_string_content_csv">--><?php //=$translations['generate']?><!-- [CSV]</span>-->
<!--                                            <div class="spinner-border" style="display: none"-->
<!--                                                 role="status" id="loading_spinner_csv">-->
<!--                                                <span class="visually-hidden">--><?php //= $translations['loading'] ?><!--</span>-->
<!--                                            </div>-->
<!--                                        </button>-->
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
                const dateFrom = document.getElementById('report_date_from').value;
                const dateTo = document.getElementById('report_date_to').value;
                document.getElementById('btn_string_content_cash_flow').style.display = "none";
                document.getElementById('loading_spinner_cash_flow').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadCsv(
                        '/ajax/reports/sales/cash-flow/csv',
                        { date_from: dateFrom, date_to: dateTo },
                        `cash_flow_${dateFrom}-${dateTo}.csv`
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

            async function getCashFlowCSVSplitted(btn){
                const dateFrom = document.getElementById('report_date_from').value;
                const dateTo = document.getElementById('report_date_to').value;
                document.getElementById('btn_string_content_cash_flow_splitted').style.display = "none";
                document.getElementById('loading_spinner_cash_flow_splitted').style.display = "block";
                btn.disabled = true;

                try {
                    await downloadCsv(
                        '/ajax/reports/sales/cash-flow/splitted/csv',
                        { date_from: dateFrom, date_to: dateTo },
                        `cash_flow_splitted_${dateFrom}-${dateTo}.csv`
                    );

                } catch (err) {
                    console.error(err);
                    showSnack(false, err.message || 'Something went wrong.');
                } finally {
                    document.getElementById('btn_string_content_cash_flow_splitted').style.display = "block";
                    document.getElementById('loading_spinner_cash_flow_splitted').style.display = "none";
                    btn.disabled = false;
                }
            }
        </script>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
