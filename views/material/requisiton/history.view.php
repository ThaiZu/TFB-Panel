<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?= $translations['materials'] ?></h3>
    </div>
    <div class="page-content">

        <div class="section">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?= $translations['requisition_history'] ?></h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body px-3 py-4-5">
                                <?php if (!empty($errors)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-danger text-center"
                                                 role="alert"><?= implode("<br>", $errors) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="row">
                                    <div class="col-4">
                                        <div class="row">
                                            <div class="col-12">
                                                <label class="form-label " for="requisition_date">
                                                    <?= $translations['date'] ?>
                                                </label>
                                                <select class="form-select" id="requisition_date">
                                                    <?php if (!empty($requisitions)): ?>
                                                        <?php foreach ($requisitions as $requisition): ?>
                                                            <option value="<?= $requisition->getId() ?>"><?= $requisition->getCreatedDate() ?></option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                            <div class="col-12 mt-4">
                                                <button class="btn btn-primary" type="button" onclick="getPDF()">
                                                    <?= $translations['generate'] ?>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script type="text/javascript">
        function getPDF() {
            const idRequisition = document.getElementById("requisition_date").value;
            try {
                downloadPdf(
                    `/panel/ajax/materials/requisitions/${idRequisition}/document`,
                    {  },
                    `requisition.pdf`
                );


                showSnack(true);
                setTimeout(() => {
                    location.reload();
                }, 1000);

            } catch (err) {
                console.error(err);
                showSnack(false, err.message || 'Something went wrong.');
                document.getElementById("id_accept_stocktaking_btn").disabled = false;

            }
        }
    </script>

<?php $this->view("page_components/footer"); ?>