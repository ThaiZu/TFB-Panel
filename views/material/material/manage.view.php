<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?= $translations['materials'] ?></h3>
    </div>
    <div class="page-content">
        <div class="section">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['list_of_materials'] ?></h4>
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
                        <div class="row mt-4">
                            <div class="col-md-3 mb-2"><select id="material_source_filter" class="form-select"><option value=""><?= $translations['all_sources'] ?></option><option value="OPEN"><?= $translations['any_supplier'] ?></option><option value="CENTRAL"><?= $translations['central_supplier'] ?></option></select></div>
                            <div class="col-12">
                                <table class="table table-hover text-sm" id="materials_table">
                                    <thead>
                                        <th style="width: 30%"><?= $translations['name'] ?></th>
                                        <th style="width: 20%"><?= $translations['suggested_purchase_price_net'] ?></th>
                                        <th style="width: 20%"><?= $translations['real_purchase_price_net'] ?></th>
                                        <th style="width: 10%"><?= $translations['source'] ?></th>
                                        <th style="width: 10%"><?= $translations['price_history'] ?></th>
                                    </thead>
                                    <tbody>

                                    <?php if (!empty($materials)): ?>
                                        <?php foreach ($materials as $material): ?>
                                        <?php if($material->getIdUnit() == 5){
                                                $conversionBaseUnitPriceString = number_format($material->getBaseUnitPriceNet()*100, 2, ',', ' ') . " / 100" . $material->getUnitName();
                                                $conversionSuggestedBaseUnitPriceString = number_format($material->getSuggestedBaseUnitPriceNet()*100, 2, ',', ' ') . " / 100" . $material->getUnitName();
                                            } else {
                                                $conversionBaseUnitPriceString = number_format($material->getBaseUnitPriceNet()*1000, 2, ',', ' ') . " / 1000" . $material->getUnitName();
                                                $conversionSuggestedBaseUnitPriceString = number_format($material->getSuggestedBaseUnitPriceNet()*1000, 2, ',', ' ') . " / 1000" . $material->getUnitName();
                                            }
                                        ?>

                                        <?php ($material->isCentrallySupplied()) ? $rowColor = "#fff2f2" : $rowColor = "#f2fff4"; ?>

                                            <tr data-material-name="<?= htmlspecialchars(mb_strtolower($material->getName()), ENT_QUOTES) ?>" data-source-type="<?= htmlspecialchars($material->getSourceType() ?? '', ENT_QUOTES) ?>" style="background-color: <?=$rowColor?>">
                                                <td><?= $material->getName() ?></td>
                                                <td><?= $material->getBaseUnitPriceNetFormatted(2) ?> / 1<?=$material->getUnitName()?> <p class="text-sm" style="font-size: 0.7rem"><?=$conversionBaseUnitPriceString?></p></td>
                                                <td><?= $material->getSuggestedBaseUnitPriceNetFormatted(2) ?> / 1<?=$material->getUnitName()?> <p class="text-sm" style="font-size: 0.7rem"><?=$conversionSuggestedBaseUnitPriceString?></p></td>
                                                <td><?= $material->getSourceType() === 'OPEN' ? $translations['any_supplier'] : $translations['central_supplier'] ?></td>
                                                <td><a class="btn btn-outline-secondary btn-sm" href="<?= ROOT ?>/materials/<?= $material->getId() ?>/price-history"><?= $translations['price_history'] ?></a></td>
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

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['tools'] ?></h4>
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
                        <div class="row mt-4">
                            <div class="col-3">
                                <button class="btn btn-primary" onclick="reloadAvgPrice()"><?=$translations['recalculate_avg_price_for_all']?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="packModal" tabindex="-1" aria-labelledby="packModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="packModalLabel"><?= $translations['packs'] ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-3 py-4-5">
                    <div class="row">
                        <div class="col-12">
                            <table class="table table-hover text-sm" id="packaging_table">
                                <thead>
                                    <th style="width: 20%"><?= $translations['supplier'] ?></th>
                                    <th style="width: 20%"><?= $translations['pack_size'] ?></th>
                                    <th style="width: 15%"><?= $translations['supplier_sku'] ?></th>
                                    <th style="width: 15%"><?= $translations['price_net'] ?></th>
                                    <th style="width: 10%"></th>
                                </thead>
                                <tbody id="packs_body">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= $translations['close'] ?></button>
                </div>
            </div>
        </div>
    </div>

    <div id="insertModal" class="modal fade" tabindex="-1" role="dialog"
       aria-labelledby="insertModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"
                    id="insertModalLabel"><?= $translations['add_new_pack'] ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <input type="hidden" id="id_material">
                <input type="hidden" id="id_material_unit">


                <div class="row">
                    <div class="col-12 text-center">
                        <h4 id="material_name"></h4>
                    </div>

                    <div class="col-12 mt-4">
                        <label class="form-label" for="supplier_select">
                            <?= $translations['supplier'] ?>
                        </label>
                        <select class="form-select" name="supplier_select" id="supplier_select">
                        </select>
                    </div>

                    <div class="col-12 mt-4">
                        <label class="form-label">
                            <?= $translations['description'] ?>
                        </label>
                        <textarea class="form-control" id="new_pack_description"></textarea>
                    </div>

                    <div class="col-8 mt-4">
                        <label class="form-label">
                            <?= $translations['pack_size'] ?>
                        </label>
                        <input type="number" class="form-control" id="pack_size">
                    </div>
                    <div class="col-4 mt-4">
                        <label class="form-label">
                            <?= $translations['unit'] ?>
                        </label>
                        <input type="text" class="form-control" id="pack_size_unit"
                                disabled>
                    </div>
                    <div class="col-6 mt-4">
                        <label class="form-label">
                            <?= $translations['pack_price_net'] ?>
                        </label>
                        <input type="number" class="form-control" id="pack_price_net">
                    </div>
                    <div class="col-6 mt-4">
                        <label class="form-label">
                            <?= $translations['supplier_sku'] ?>
                        </label>
                        <input type="text" class="form-control" id="supplier_sku">
                    </div>

                    <hr class="mt-5">

                    <div class="col-6 mt-4">
                        <input class="form-check-input" type="radio" name="code_type"
                               id="eanRadio" value="ean" checked
                               onchange="displayCodeRow(this.value)">
                        <label class="form-check-label" for="eanRadio">
                            <?= $translations['regular_code'] ?>
                        </label>
                    </div>
                    <div class="col-6 mt-4">
                        <input class="form-check-input" type="radio" name="code_type"
                               id="regexRadio" value="regex"
                               onchange="displayCodeRow(this.value)">
                        <label class="form-check-label" for="regexRadio">
                            <?= $translations['custom_code'] ?>
                        </label>
                    </div>
                </div>

                <div class="row mt-5" id="eanRow">
                    <div class="col-12">
                        <label class="form-label" for="ean">
                            <?= $translations['ean'] ?>
                        </label>
                        <input type="number" class="form-control" name="ean" id="ean">
                    </div>
                </div>

                <div class="row mt-5" id="regexRow" style="display: none">
                    <div class="col-12">
                        <label class="form-label" for="regex">
                            <?= $translations['regex'] ?>
                        </label>
                        <input type="text" class="form-control" name="regex" id="regex">
                    </div>
                    <div class="col-12 mt-4">
                        <label class="form-label" for="unique_identification_key">
                            <?= $translations['unique_identification_key'] ?>
                        </label>
                        <input type="text" class="form-control" name="unique_identification_key"
                               id="unique_identification_key">
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal"><?= $translations['close'] ?></button>
                <button type="submit" form="insertForm" class="btn btn-primary"
                        onclick="savePack()">
                    <?= $translations['add_new_pack'] ?>
                </button>
            </div>
        </div>
    </div>
</div>


<?php $this->view("page_components/footer"); ?>

<script src="<?= ROOT ?>/assets/js/bootstrap.bundle.min.js"></script>
<script src="<?= ROOT ?>/assets/vendors/simple-datatables/simple-datatables.js"></script>

<script type="text/javascript">
    let material_table = document.querySelector('#materials_table');
    let dataTable = new simpleDatatables.DataTable(material_table, {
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

    const applyMaterialFilters = () => {
        const source = document.getElementById('material_source_filter').value;
        document.querySelectorAll('#materials_table tbody tr').forEach(row => {
            row.style.display = (!source || row.dataset.sourceType === source) ? '' : 'none';
        });
    };
    document.getElementById('material_source_filter').addEventListener('change', applyMaterialFilters);

    function reloadAvgPrice(){
        api(`/ajax/materials/avg-price`, {
            method: "PATCH"
        })
            .then(result => {

                if(!result.ok){
                    showSnack(false, result.description);
                    return;
                }
                showSnack(result.ok, result.message);
                location.reload();
            })
            .catch(error => {
                console.error('Error recalculating average price:', error);
                showSnack(false, "<?=$translations['error_recalculating_avg_price']?>");
            });
    }

    function showInsertModal(idMaterial, materialName, idMaterialUnit, unitName) {

        let insertModal = new bootstrap.Modal(document.getElementById('insertModal'), {});
        document.getElementById('id_material').value = idMaterial;
        document.getElementById('id_material_unit').value = idMaterialUnit;
        document.getElementById('pack_size_unit').value = unitName;
        document.getElementById('material_name').innerText = materialName;

        loadSuppliersByMaterial(idMaterial)

        insertModal.show();
    }

    function loadSuppliersByMaterial(idMaterial) {
        const supplierSelect = document.getElementById('supplier_select');
        supplierSelect.innerHTML = ''; // Clear previous options

        api(`/ajax/material-suppliers/materials/${idMaterial}`, {
            method: "GET"
        })
            .then(result => {

                if(!result.ok){
                    showSnack(false, "<?=$translations['fetching_suppliers_error']?>");
                    return;
                }

                if(result.data.length === 0) {
                    supplierSelect.innerHTML = `<option value="-1"><?=$translations['no_suppliers_found']?></option>`;
                    return;
                }

                result.data.forEach(supplier => {
                    const option = document.createElement('option');
                    option.value = supplier.id;
                    option.textContent = supplier.name;
                    supplierSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Error fetching suppliers:', error);
                supplierSelect.innerHTML = `<option value="-1"><?=$translations['fetching_suppliers_error']?></option>`;
            });
    }

    function showPackModal(idMaterial, btn) {
        const modal = new bootstrap.Modal(document.getElementById('packModal'));
        const materialName = btn.closest('tr').querySelector('td').textContent;
        const modalLabel = document.getElementById('packModalLabel');
        const packsTableBody = document.getElementById('packs_body');

        modalLabel.textContent = `<?=$translations['packagings_for']?> ${materialName}`;
        packsTableBody.innerHTML = ''; // Clear previous content

        api(`/ajax/materials/${idMaterial}/packs`, {
            method: "GET"
        })
            .then(result => {

                if(!result.ok){
                    showSnack(false, "<?=$translations['fetching_packagings_error']?>")
                    return;
                }

                if(result.data.length === 0) {
                    packsTableBody.innerHTML = `<tr><td colspan="3"><?=$translations['no_packagings_found']?></td></tr>`;
                    return;
                }

                result.data.forEach(pack => {
                    const row = document.createElement('tr');
                    let rowContent = `
                            <td>${pack.supplier_name}<input type="hidden" value="${pack.vat_rate}"> </td>
                            <td>${pack.package_size_in_base_unit}${pack.unit_name}</td>
                            <td><input type="text" class="form-control" value="${pack.supplier_sku}" disabled></td>
                            <td><input type="number" class="form-control" value="${pack.pack_price_net}" disabled></td>`;

                    if(pack.editable_price_by_franchisee == 1){
                        rowContent += `
                            <td>
                        <button class="btn btn-warning float-end" onclick="enableEdit(this)">
                            <i class="icon dripicons-document-edit"></i>
                        </button>
                        <button class="btn btn-success float-end" style="display: none" onclick="changePrice(this, ${pack.id_supplier})">
                            <i class="icon dripicons-checkmark"></i>
                        </button>
                    </td>`;
                    } else {
                        rowContent += `<td></td>`;
                    }




                    row.innerHTML = rowContent;
                    packsTableBody.appendChild(row);


                });
            })
            .catch(error => {
                console.error('Error fetching packs:', error);
                packsTableBody.innerHTML = `<tr><td colspan="3"><?=$translations['error_fetching_packs']?></td></tr>`;
            });

        modal.show();
    }

    function assignPack(btn, idPack, idMaterial){

        let row = btn.closest('tr');
        let idSupplier = row.querySelectorAll('input[type="hidden"]')[0].value;
        let packSize = row.querySelector('td:nth-child(2)').innerText;
        let supplierSku = row.querySelector('input[type="text"]').value;
        let packPriceNet = row.querySelector('input[type="number"]').value;
        let vatRate = row.querySelectorAll('input[type="hidden"]')[1].value;

console.log(row.querySelectorAll('input[type="hidden"]')[1])

return;
        if(idSupplier === ''){ alert("<?=$translations['supplier_required']?>"); return; }
        if(packSize === ''){ alert("<?=$translations['pack_size_required']?>"); return; }
        if(supplierSku === ''){ alert("<?=$translations['supplier_sku_required']?>"); return; }
        if(packPriceNet === ''){ alert("<?=$translations['pack_price_required']?>"); return; }


        api(`/ajax/material-suppliers/${idSupplier}/materials/${idMaterial}/packs`, {
            method: 'POST',
            packagings: { id_packaging: idPack, supplier_sku: supplierSku, is_default: 0 }

        })
            .then(result => {

                if(!result.ok){
                    showSnack(false, result.description);
                    return;
                }
                showSnack(result.success, result.message);
                location.reload();
            })
            .catch(error => {
                console.error('Error assigning pack:', error);
                showSnack(false, "<?=$translations['error_assigning_pack']?>");
            });
    }









    function enableEdit(btn) {
        let row = btn.closest('tr');
        let priceInput = row.querySelector('input[type="number"]');
        let skuInput = row.querySelector('input[type="text"]');
        let editButton = row.querySelector('.btn-warning');
        let saveButton = row.querySelector('.btn-success');

        priceInput.disabled = false;
        skuInput.disabled = false;
        editButton.style.display = 'none';
        saveButton.style.display = 'inline-block';
    }



    function savePack() {
        let idSupplier = document.getElementById('supplier_select').value;
        let description = document.getElementById('new_pack_description').value;
        let packSize = document.getElementById('pack_size').value;
        let packPriceNet = document.getElementById('pack_price_net').value;
        let supplierSku = document.getElementById('supplier_sku').value;

        let codeType = document.querySelector('input[name="code_type"]:checked').value;
        let ean = document.getElementById('ean').value;
        let regex = document.getElementById('regex').value;
        let uniqueIdentificationKey = document.getElementById('unique_identification_key').value;

        if(idSupplier === '-1') {
            alert("<?=$translations['supplier_required']?>");
            return false;
        }

        if (codeType === 'ean' && ean === '') {
            alert("<?=$translations['ean_required']?>");
            return false;
        }

        if (codeType === 'regex' && (regex === '' || uniqueIdentificationKey === '')) {
            alert("<?=$translations['regex_and_identification_key_required']?>");
            return false;
        }

        let data = {
            id_material: document.getElementById('id_material').value,
            identifier_type: codeType === 'ean' ? 'EAN' : 'REGEX',
            identifier_value: codeType === 'ean' ? ean : uniqueIdentificationKey,
            identifier_regex: codeType === 'regex' ? regex : null,
            package_size_in_base_unit: packSize,
            id_unit: document.getElementById('id_material_unit').value,
            description: description,
            pack_price_net: packPriceNet,
            id_supplier: idSupplier,
            supplier_sku: supplierSku
        };

        api(`/ajax/packs`, {
            method: 'POST',
            data
        })
            .then(result => {


                if (!result.ok) {
                    showSnack(false, result.description);
                    return;
                }

                showSnack(result.success, result.message);
                location.reload();
            })
            .catch(networkErr => {
                showSnack(false);
            })

    }

    function displayCodeRow(codeType, elemPrefix = '') {

        document.getElementById(elemPrefix + 'ean').value = '';
        document.getElementById(elemPrefix + 'regex').value = '';
        document.getElementById(elemPrefix + 'unique_identification_key').value = '';

        if (codeType === 'ean') {
            document.getElementById(elemPrefix + 'eanRow').style.display = 'block';
            document.getElementById(elemPrefix + 'regexRow').style.display = 'none';
        } else if (codeType === 'regex') {
            document.getElementById(elemPrefix + 'eanRow').style.display = 'none';
            document.getElementById(elemPrefix + 'regexRow').style.display = 'block';
        }
    }

    function changePrice(btn, idSupplier) {

        let row = btn.closest('tr');
        let idPack = row.querySelector('input[type="hidden"]').value;
        let newPriceNet = row.querySelector('input[type="number"]').value;

        if (newPriceNet === '') {
            showSnack(false, "<?=$translations['new_price_required']?>");
            return;
        }
        if (isNaN(newPriceNet) || parseFloat(newPriceNet) <= 0) {
            showSnack(false, "<?=$translations['invalid_price']?>");
            return;
        }

        let data = {
            pack_price_net: newPriceNet,
            id_packaging: idPack
        };

        api(`/ajax/supplier/${idSupplier}/packs/${idPack}`, {
            method: 'PATCH',
            data
        })
            .then(result => {

                if (!result.ok) {
                    showSnack(false, result.description);
                    return;
                }

                showSnack(result.success, result.message);
                location.reload();
            })
            .catch(networkErr => {
                console.log(networkErr)
                showSnack(false);
            });
    }

</script>
