<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?=$translations['materials']?></h3>
    </div>
    <div class="page-content">
        <div class="section">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['material_price']?></h4>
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
                            <div class="col-12">
                                <h3 class="text-center"><?=$supplier->getName()?></h3>
                            </div>
                        </div>
                        <div class="row mt-5">
                            <div class="col-12">
                                <table class="table table-hover">
                                    <thead>
                                        <th style="width: 80%"></th>
                                        <th style="width: 20%"></th>
                                    </thead>
                                    <tbody>
                                        <?php if(!empty($materials)): ?>
                                            <?php foreach($materials as $material): ?>
                                                <tr>
                                                    <td><?=$material->getName()?></td>
                                                    <td>
                                                        <button class="btn btn-primary" type="button" data-supplier-id="<?=$supplier->getId()?>" onclick="showPackagingsModal(this, <?=$material->getId()?>, '<?=$material->getName()?>')">
                                                            <?=$translations['view_packagings']?>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="2"><?=$translations['no_materials_found']?></td>
                                            </tr>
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

<div class="modal fade" id="packagingsModal" tabindex="-1" aria-labelledby="packagingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="packagingsModalLabel"><?=$translations['packagings']?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th><?=$translations['packaging']?></th>
                            <th><?=$translations['pack_size']?></th>
                            <th><?=$translations['pack_price_net']?></th>
                            <th><?=$translations['pack_price_gross']?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="packagingsTableBody">
                        <!-- Packagings will be dynamically inserted here -->
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?=$translations['close']?></button>
            </div>
        </div>
    </div>
</div>

    <script type="text/javascript">

        function showPackagingsModal(button, materialId, materialName) {
            const modal = new bootstrap.Modal(document.getElementById('packagingsModal'));
            const modalLabel = document.getElementById('packagingsModalLabel');
            const packagingsTableBody = document.getElementById('packagingsTableBody');

            modalLabel.textContent = `<?=$translations['packagings_for']?> ${materialName}`;
            packagingsTableBody.innerHTML = ''; // Clear previous content

            api(`/ajax/material-suppliers/${button.dataset.supplierId}/materials/${materialId}/packagings?include=price`, {
                    method: "GET"
                })
                .then(result => {
                    if(!result.ok){
                        showSnack(false, "<?=$translations['fetching_packagings_error']?>")
                        return;
                    }

                    if(result.data.length === 0) {
                        packagingsTableBody.innerHTML = `<tr><td colspan="3"><?=$translations['no_packagings_found']?></td></tr>`;
                        return;
                    }

                    result.data.forEach(packaging => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                                <td>${packaging.description}<input type="hidden" value="${packaging.vat_rate}"> </td>
                                <td>${packaging.package_size_in_base_unit} ${panelUnit(packaging.unit_name)}</td>
                                <td>${packaging.pack_price_net}</td>
                                <td>${packaging.pack_price_gross}</td>
                                <td>
                                    <button class="btn btn-warning float-end" aria-label="<?= $translations['edit'] ?>" onclick="enableEdit(this)">
                                                            <i class="icon dripicons-document-edit"></i>
                                                        </button>
                                    <button class="btn btn-success float-end" aria-label="<?= $translations['save'] ?>" style="display: none" onclick="saveChanges(${packaging.id}, ${button.dataset.supplierId}, this)">
                                                                                                <i class="icon dripicons-checkmark"></i>
                                    </button>
                                </td>
                            `;
                        if (Number(packaging.editable_price_by_franchisee)!==1) row.querySelectorAll('button').forEach(button=>button.remove());
                        packagingsTableBody.appendChild(row);
                    });
                })
                .catch(error => {
                    console.error('Error fetching packagings:', error);
                    packagingsTableBody.innerHTML = `<tr><td colspan="3"><?=$translations['error_fetching_packagings']?></td></tr>`;
                });

            modal.show();
        }

        function saveChanges(packagingId, supplierId, btn) {
            const row = btn.parentNode.parentNode;
            const input = row.cells[2].querySelector('input[name="pack_price_net"]');
            if (!input) return;

            const newPriceNet = parseFloat(input.value);
            if (isNaN(newPriceNet) || newPriceNet < 0) {
                showSnack(false, '<?=$translations['invalid_price']?>');
                return;
            }

            btn.disabled = true;

            api(`/ajax/material-suppliers/${supplierId}/packagings/${packagingId}/price`, {
                method: "PATCH",
                data: { pack_price_net: newPriceNet }
            })
            .then(result => {
                console.log(result)

                btn.disabled = false;
                if (!result.ok) {
                    showSnack(false, result.message || "<?=$translations['saving_price_error']?>");
                    return;
                }
                // Przelicz brutto
                recalcPriceGross(input);

                // Zaktualizuj widok
                row.cells[2].innerText = newPriceNet.toFixed(2);

                // Przywróć przyciski
                const buttons = btn.parentNode.getElementsByTagName("button");
                buttons[0].style.display = "block";
                buttons[1].style.display = "none";

                showSnack(true, "<?=$translations['price_saved']?>");
                return;
            })
                .catch(error => {
                btn.disabled = false;
                    console.error('Error fetching packagings:', error);
            });
        }

        function enableEdit(btn) {
            const row = btn.parentNode.parentNode;

            const cell = row.cells[2];
            let content = cell.innerText;
            const value = content.match(/\d+(\.\d+)?/)[0];

            cell.innerHTML = `<input type="number" class="form-control" name="pack_price_net" onkeyup="recalcPriceGross(this)" onfocus="this.select()" step="any" value="${value}">`;


            const buttons = btn.parentNode.getElementsByTagName("button");
            buttons[0].style.display = "none";
            buttons[1].style.display = "block";
        }

        function recalcPriceGross(input){
            const row = input.parentNode.parentNode;
            const priceNetCell = row.cells[3];
            const vatRateCell = row.cells[0].querySelector('input[type="hidden"]');
            const vatRate = parseFloat(vatRateCell.value) / 100;

            const priceNet = parseFloat(input.value);
            if(isNaN(priceNet) || priceNet < 0){
                priceNetCell.innerText = "0.00";
                return;
            }

            const priceGross = (priceNet * (1 + vatRate)).toFixed(2);
            priceNetCell.innerText = priceGross;
        }

    </script>

<?php $this->view("page_components/footer"); ?>