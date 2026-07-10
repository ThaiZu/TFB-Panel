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

        <script type="text/javascript">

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
