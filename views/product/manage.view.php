<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?=$translations['product']?></h3>
    </div>
    <div class="page-content">
        <div class="section">

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['pricing'] ?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body px-3 py-4-5">
                        <?php if(!empty($errors)): ?>
                            <div class="row">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <div class="alert alert-danger text-center" role="alert"><?=implode("<br>", $errors)?></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-8"></div>
                            <div class="col-4">
                                <button class="btn btn-dark" type="button" onclick="displayProductAllergenSummaryDocument()">
                                    <?=$translations['get_allergen_summary']?>
                                </button>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <table class="table table-hover mt-3" id="table">
                                    <thead>
                                    <th style="width: 25%"><?=$translations['name']?></th>
                                    <th style="width: 10%"></th>
                                    </thead>
                                    <tbody id="tbody_client">
                                    <?php if(!empty($products)): ?>
                                        <?php foreach ($products as $product): ?>
                                            <tr>
                                                <td><?=$product->getName()?></td>
                                                <td>
                                                    <button class="btn btn-outline-info"
                                                            onclick="getProductAllergensDocument(<?=$product->getId()?>)">
                                                        <?=$translations['allergens']?>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>
    <script src="<?=ROOT?>/assets/vendors/simple-datatables/simple-datatables.js"></script>

    <script type="text/javascript">
        let table = document.querySelector('#table');
        let dataTable = new simpleDatatables.DataTable(table, {
            perPage: 25,
            perPageSelect: false,
            searchable: true,
            sortable: true,
            labels: {
                placeholder: "<?=$translations['search_for_name']?>",
                noRows: "<?=$translations['no_data_found']?>",
                info: "<?=$translations['showing']?> {start} - {end} <?=$translations['of']?> {rows} <?=$translations['entries']?>",
            },
        });

        async function displayProductAllergenSummaryDocument(){

            try{
                const pdfResponse = await fetch(
                `/panel/ajax/products/allergens/document`,
                {
                    method: 'GET',
                    headers: { 'Accept': 'application/pdf' },
                    credentials: 'same-origin'
                });

                if (!pdfResponse.ok) {
                    throw new Error('Błąd pobierania dokumentu');
                }

                const blob = await pdfResponse.blob();
                const disposition = pdfResponse.headers.get('Content-Disposition') || '';
                const match = /filename="?(.+)"?/.exec(disposition);
                const filename = match ? match[1] : `allergens.pdf`;

                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            }
            catch (err) {
                console.error(err);
                showSnack(false, err.message || 'Coś poszło nie tak');
            }
        }

    </script>

<?php $this->view("page_components/footer"); ?>