<?php $this->view("page_components/header"); ?>

    <div class="page-heading">
        <h3><?=$translations['materials']?></h3>
    </div>
    <div class="page-content">

        <div class="section">
            <div class="row">
                <div class="col-12">
                    <div class="card" id="scan_elements_card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['scanner_stocktaking']?></h4>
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
                                    <div class="row text-center mb-4">
                                        <div class="col-4">
                                        </div>
                                        <div class="col-2 d-flex">
                                            <button id="start-insert-id" type="button" class="btn btn-lg btn-primary me-1 mb-1" onclick="startInsertProduct()"><?= $translations['start_insert'] ?></button>
                                        </div>
                                        <div class="col-2 d-flex ">
                                            <button id="stop-insert-id" type="button" class="btn btn-lg btn-danger me-1 mb-1" onclick="stopInsertProduct()" style="visibility: hidden"><?= $translations['stop_insert'] ?></button>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-2 d-flex">
<!--                                        <input type="file" id="codes-file" accept=".txt" class="form-control" />-->
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <div class="col-4"></div>
                                    <div class="col-4 mt-4">
                                        <div class="form-group">
                                            <form id="add-prod-form">
                                                <label for="product-num"><?= $translations['label_code_product'] ?></label>
                                                <input type="text" id="product-num" class="form-control"
                                                       name="barcode" autocomplete="off" placeholder="<?= $translations['label_code_product'] ?>" disabled required>
                                                <button
                                                        id="add-prod"
                                                        type="submit"
                                                        class="btn btn-info btn-lg mt-4"
                                                        disabled>
                                                    <?=$translations['insert']?>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-12">
                                        <table id="scanned-products-table" class="table table-striped">
                                            <thead>
                                            <tr>
                                                <th style="width: 25%"><?= $translations['label_code_product'] ?></th>
                                                <th style="width: 25%"><?= $translations['name'] ?></th>
                                                <th style="width: 15%"><?= $translations['package_size'] ?></th>
                                                <th style="width: 15%"><?= $translations['pack_quantity'] ?></th>
                                                <th style="width: 15%"><?= $translations['total_quantity'] ?></th>
                                                <th style="width: 5%"></th>
                                            </tr>
                                            </thead>
                                            <tbody id="id_scanned_tbody">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-4 text-center">
                                        <div class="spinner-border"
                                             style="width: 3rem; height: 3rem; visibility: hidden" role="status"
                                             id="id_loading_codes">
                                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-4">
                                        <button class="btn btn-success" type="button" id="id_verify_codes_btn" onclick="verifyCodes()"><?=$translations['verify_codes']?></button>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card" id="display_elements_card" style="display: none">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['aggregated_elements']?></h4>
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
                                        <button class="btn btn-secondary float-end" type="button" onclick="location.reload()"><?=$translations['reset_stocktaking']?></button>
                                    </div>
                                    <div class="col-12">
                                        <table id="aggregated-products-table" class="table table-striped">
                                            <thead>
                                            <tr>
                                                <th style="width: 25%"><?= $translations['label_code_product'] ?></th>
                                                <th style="width: 25%"><?= $translations['name'] ?></th>
                                                <th style="width: 15%"><?= $translations['package_size'] ?></th>
                                                <th style="width: 15%"><?= $translations['pack_quantity'] ?></th>
                                                <th style="width: 15%"><?= $translations['total_quantity'] ?></th>
                                            </tr>
                                            </thead>
                                            <tbody id="id_aggregated_tbody">
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="col-12 mt-5">
                                        <button class="btn btn-link" type="button" onclick="toggleTable()"><?=$translations['show_hide_details']?></button>
                                        <div id="hidden-table" style="display: none;">
                                            <table class="table text-sm">
                                                <thead>
                                                <tr>
                                                    <th style="width: 15%"><?= $translations['label_code_product'] ?></th>
                                                    <th style="width: 15%"><?= $translations['id_package'] ?></th>
                                                    <th style="width: 15%"><?= $translations['id_material'] ?></th>
                                                    <th style="width: 15%"><?= $translations['name'] ?></th>
                                                    <th style="width: 15%"><?= $translations['package_size'] ?></th>
                                                    <th style="width: 10%"><?= $translations['pack_quantity'] ?></th>
                                                    <th style="width: 15%"><?= $translations['total_quantity'] ?></th>
                                                </tr>
                                                </thead>
                                                <tbody id="id_full_data_tbody">
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-4"></div>
                                    <div class="col-4 text-center">
                                        <div class="spinner-border"
                                             style="width: 3rem; height: 3rem; visibility: hidden" role="status"
                                             id="id_loading_codes">
                                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-12">
                                        <button class="btn btn-warning" type="button" id="id_accept_stocktaking_btn" onclick="acceptStocktaking()"><?=$translations['accept_stocktaking']?></button>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>

        const tableBody = document.querySelector('#scanned-products-table tbody');

        // const test_codes = [
        //     '258004710000000011000520250101',
        //     '258004710000000021000520250101',
        //     '258004710000000031000520250101',
        //     '258004710000000041000520250101',
        //     '25800471000000001000520250101',
        //     '258004710000000061000520250101',
        //     '258003710000000071000520250101',
        //     '258003710000000081000520250101',
        //     '258003710000000091000520250101',
        //     '258002510000000101000520250101',
        //     '258002510000000111000520250101',
        //     '258002510000000121000520250101',
        //     '258003810000000131000520250101',
        //     '258003810000000141000520250101',
        //     '258003810000000151000520250101',
        //     '258001310000000161000520250101',
        //     '258001310000000171000520250101',
        //     '258001310000000171000520250101',
        //     '1231232344123',
        //     '1231232344123',
        //     '1231232344123',
        //     '1231232344123'
        // ];
        //
        // //copilot: Initialize the table with test codes
        //
        // test_codes.forEach(code => {
        //     const tr = document.createElement('tr');
        //     const tdCode = document.createElement('td');
        //     tdCode.textContent = code;
        //
        //     const tdName = document.createElement('td');
        //     tdName.textContent = '-';
        //     const tdPackSize = document.createElement('td');
        //     tdPackSize.textContent = '-';
        //     const tdPackQuantity = document.createElement('td');
        //     tdPackQuantity.textContent = '1'; // domyślnie 1 sztuka
        //     const tdTotalQuantity = document.createElement('td');
        //     tdTotalQuantity.textContent = '-'; // domyślnie 1 sztuka
        //     const tdRemove = document.createElement('td');
        //     const removeBtn = document.createElement('button');
        //     removeBtn.textContent = 'X';
        //     removeBtn.className = 'btn btn-danger btn-sm';
        //     removeBtn.onclick = function() {
        //         tableBody.removeChild(tr);
        //     };
        //     tdRemove.appendChild(removeBtn);
        //
        //     tr.appendChild(tdCode);
        //     tr.appendChild(tdName);
        //     tr.appendChild(tdPackSize);
        //     tr.appendChild(tdPackQuantity);
        //     tr.appendChild(tdTotalQuantity);
        //     tr.appendChild(tdRemove);
        //
        //     tableBody.appendChild(tr);
        // });

        // document.getElementById('codes-file').addEventListener('change', function (e) {
        //     const file = e.target.files[0];
        //     if (!file) return;
        //
        //     const reader = new FileReader();
        //
        //     reader.onload = function (event) {
        //         const content = event.target.result;
        //         const codes = content.split(/\r?\n/).map(line => line.trim()).filter(line => line !== '');
        //
        //         console.log("Załadowano kody:", codes);
        //
        //         codes.forEach(code => {
        //             addCodeToTable(code);
        //         });
        //
        //         showSnack(true, `Załadowano ${codes.length} kodów z pliku`);
        //     };
        //
        //     reader.readAsText(file);
        // });

        // function addCodeToTable(code) {
        //     if (!code) return;
        //
        //     const tr = document.createElement('tr');
        //     const tdCode = document.createElement('td');
        //     tdCode.textContent = code;
        //
        //     const tdName = document.createElement('td');
        //     tdName.textContent = '-';
        //     const tdPackSize = document.createElement('td');
        //     tdPackSize.textContent = '-';
        //     const tdPackQuantity = document.createElement('td');
        //     tdPackQuantity.textContent = '1';
        //     const tdTotalQuantity = document.createElement('td');
        //     tdTotalQuantity.textContent = '-';
        //     const tdRemove = document.createElement('td');
        //     const removeBtn = document.createElement('button');
        //     removeBtn.textContent = 'X';
        //     removeBtn.className = 'btn btn-danger btn-sm';
        //     removeBtn.onclick = function() {
        //         tableBody.removeChild(tr);
        //     };
        //     tdRemove.appendChild(removeBtn);
        //
        //     tr.appendChild(tdCode);
        //     tr.appendChild(tdName);
        //     tr.appendChild(tdPackSize);
        //     tr.appendChild(tdPackQuantity);
        //     tr.appendChild(tdTotalQuantity);
        //     tr.appendChild(tdRemove);
        //
        //     tableBody.appendChild(tr);
        // }

        // pobieramy elementy
        const startBtn = document.getElementById('start-insert-id');
        const stopBtn  = document.getElementById('stop-insert-id');
        const inputBarcode = document.getElementById('product-num');
        const formAdd = document.getElementById('add-prod-form');
        // const tableBody = document.querySelector('#scanned-products-table tbody');

        // Funkcja uruchamiana po kliknięciu "Start"
        function startInsertProduct() {
            // włączamy input i przycisk „Dodaj”
            inputBarcode.disabled = false;
            document.getElementById('add-prod').disabled = false;
            // ustawiamy widoczność przycisków
            startBtn.style.visibility = 'hidden';
            stopBtn.style.visibility  = 'visible';
            // ustawiamy focus na polu
            inputBarcode.focus();
        }

        // Funkcja uruchamiana po kliknięciu "Stop"
        function stopInsertProduct() {
            // wyłączamy input i przycisk „Dodaj”
            inputBarcode.disabled = true;
            document.getElementById('add-prod').disabled = true;
            // ustawiamy widoczność przycisków
            startBtn.style.visibility = 'visible';
            stopBtn.style.visibility  = 'hidden';
            // czyścimy ewentualnie pole
            inputBarcode.value = '';
        }

        // Podpinamy powyższe funkcje do globalnego obiektu, żeby onclick je widział
        window.startInsertProduct = startInsertProduct;
        window.stopInsertProduct  = stopInsertProduct;

        // Nasłuch na submit formularza (naciśnięcie Enter w polu lub kliknięcie "Dodaj")
        formAdd.addEventListener('submit', function(e) {
            e.preventDefault(); // nie wysyłamy faktycznie formularza
            const code = inputBarcode.value.trim();
            if (code === '') return;

            // Dodajemy nowy wiersz do tabeli
            const tr = document.createElement('tr');
            const tdCode = document.createElement('td');
            tdCode.textContent = code;

            const tdName = document.createElement('td');
            tdName.textContent = '-';
            const tdPackSize = document.createElement('td');
            tdPackSize.textContent = '-';
            const tdPackQuantity = document.createElement('td');
            tdPackQuantity.textContent = '1'; // domyślnie 1 sztuka
            const tdTotalQuantity = document.createElement('td');
            tdTotalQuantity.textContent = '-'; // domyślnie 1 sztuka
            const tdRemove = document.createElement('td');
            const removeBtn = document.createElement('button');
            removeBtn.textContent = 'X';
            removeBtn.className = 'btn btn-danger btn-sm';
            removeBtn.onclick = function() {
                tableBody.removeChild(tr);
            };
            tdRemove.appendChild(removeBtn);

            tr.appendChild(tdCode);
            tr.appendChild(tdName);
            tr.appendChild(tdPackSize);
            tr.appendChild(tdPackQuantity);
            tr.appendChild(tdTotalQuantity);
            tr.appendChild(tdRemove);

            tableBody.appendChild(tr);

            // Czyścimy pole i ustawiamy fokus, żeby kolejne skanowanie było od razu
            inputBarcode.value = '';
            inputBarcode.focus();
        });

        // (Opcjonalnie) nasłuch na wciśnięcie Enter bezpośrednio w samym <input>
        // aby nie trzeba było klikać „Dodaj” – choć powyższy submit obsługuje
        inputBarcode.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                formAdd.dispatchEvent(new Event('submit'));
            }
        });

        // Na starcie wyłączamy pole i przycisk „Dodaj”
        stopInsertProduct();

        function verifyCodes(){

            document.getElementById('id_scanned_tbody').style.display = 'none';
            document.getElementById('id_loading_codes').style.visibility = 'visible';

            const codes = [];
            const rows = tableBody.querySelectorAll('tr');
            rows.forEach(row => {
                const codeCell = row.querySelector('td');
                if (codeCell) {
                    codes.push(codeCell.textContent.trim());
                }
            });

            if (codes.length === 0) {
                alert('<?= $translations['no_codes_to_verify'] ?>');
                return;
            }

            api("/ajax/materials/stocktaking/verify-codes", {
                method: "POST",
                data: codes
            })
                .then(result => {
                    if (!result.data || !result.data.length) {
                        showSnack(false, "<?=$translations['error_verifying_codes']?>");
                        return;
                    }

                    fillInventoryData(result.data);
                })
                .catch(err => {
                    console.error(err);
                    showSnack(false);
                })

        }

        function fillInventoryData(data){
            const tbody = document.getElementById('id_aggregated_tbody');
            tbody.innerHTML = ''; // Clear existing rows
            const aggregatedData = {};
            data.forEach(item => {
                const key = item.group_key;
                if (!aggregatedData[key]) {
                    aggregatedData[key] = {
                        code: item.code,
                        id_material: item.id_material,
                        name: item.name,
                        package_size_in_base_unit: item.package_size_in_base_unit,
                        id_unit: item.id_unit,
                        quantity: 0,
                        total_quantity: 0
                    };
                }
                aggregatedData[key].quantity += item.quantity;
                aggregatedData[key].total_quantity += item.total_quantity;
            });
            Object.values(aggregatedData).forEach(item => {
                const tr = document.createElement('tr');
                const tdCode = document.createElement('td');
                tdCode.textContent = "-";
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.value = item.id_material;
                tdCode.appendChild(hiddenInput);

                const tdName = document.createElement('td');
                tdName.textContent = item.name;

                const tdPackSize = document.createElement('td');
                tdPackSize.textContent = item.package_size_in_base_unit;

                const tdPackQuantity = document.createElement('td');
                tdPackQuantity.textContent = item.quantity;
                const hiddenUnitInput = document.createElement('input');
                hiddenUnitInput.type = 'hidden';
                hiddenUnitInput.value = item.id_unit;
                tdPackQuantity.appendChild(hiddenUnitInput);

                const tdTotalQuantity = document.createElement('td');
                tdTotalQuantity.textContent = item.total_quantity;

                tr.appendChild(tdCode);
                tr.appendChild(tdName);
                tr.appendChild(tdPackSize);
                tr.appendChild(tdPackQuantity);
                tr.appendChild(tdTotalQuantity);

                tbody.appendChild(tr);
            });
            document.getElementById('id_scanned_tbody').style.display = 'table-row-group';
            document.getElementById('id_loading_codes').style.visibility = 'hidden';
            document.getElementById('id_verify_codes_btn').style.visibility = 'hidden';
            showSnack(true, "<?=$translations['codes_verified']?>");


            const fullDataTbody = document.getElementById('id_full_data_tbody');
            fullDataTbody.innerHTML = ''; // Clear existing rows
            data.forEach(item => {
                const tr = document.createElement('tr');

                const tdCode = document.createElement('td');
                tdCode.textContent = item.code;

                const tdPackage = document.createElement('td');
                tdPackage.textContent = item.id_package;

                const tdIdMaterial = document.createElement('td');
                tdIdMaterial.textContent = item.id_material;

                const tdName = document.createElement('td');
                tdName.textContent = item.name;

                const tdPackSize = document.createElement('td');
                tdPackSize.textContent = item.package_size_in_base_unit;

                const tdPackQuantity = document.createElement('td');
                tdPackQuantity.textContent = item.quantity;
                const hiddenUnitInput = document.createElement('input');
                hiddenUnitInput.type = 'hidden';
                hiddenUnitInput.value = item.id_unit;
                tdPackQuantity.appendChild(hiddenUnitInput);

                const tdTotalQuantity = document.createElement('td');
                tdTotalQuantity.textContent = item.total_quantity;

                tr.appendChild(tdCode);
                tr.appendChild(tdPackage);
                tr.appendChild(tdIdMaterial);
                tr.appendChild(tdName);
                tr.appendChild(tdPackSize);
                tr.appendChild(tdPackQuantity);
                tr.appendChild(tdTotalQuantity);

                fullDataTbody.appendChild(tr);
            });



            document.getElementById('scan_elements_card').style.display = 'none';
            document.getElementById('display_elements_card').style.display = 'block';
        }

        function acceptStocktaking() {
            const tbody = document.getElementById('id_full_data_tbody');
            const rows = tbody.querySelectorAll('tr');
            const stocktakingData = [];

            document.getElementById("id_accept_stocktaking_btn").disabled = true;

            rows.forEach(row => {
                // Pobieramy kolejne komórki prosto z <tr>, nie z wnętrza wcześniejszej komórki
                const codeCell = row.querySelector('td:nth-child(1)');
                const idPackageCell = row.querySelector('td:nth-child(2)');
                const idMaterialCell = row.querySelector('td:nth-child(3)');
                const nameCell = row.querySelector('td:nth-child(4)');
                const packSizeCell = row.querySelector('td:nth-child(5)');
                const packQuantityCell = row.querySelector('td:nth-child(6)');
                const totalQuantityInBaseUnitCell = row.querySelector('td:nth-child(7)');
                const hiddenUnitInput = row.querySelector('td:nth-child(6) input[type="hidden"]');

                // Sprawdzamy, czy wszystkie elementy istnieją
                if (
                    codeCell &&
                    idPackageCell &&
                    idMaterialCell &&
                    nameCell &&
                    packSizeCell &&
                    packQuantityCell &&
                    totalQuantityInBaseUnitCell &&
                    hiddenUnitInput
                ) {
                    stocktakingData.push({
                        code: codeCell.textContent.trim(),
                        id_package: idPackageCell.textContent.trim(),
                        id_material: idMaterialCell.textContent.trim(),
                        name: nameCell.textContent.trim(),
                        package_size_in_base_unit: parseFloat(packSizeCell.textContent.trim()),
                        id_unit: hiddenUnitInput.value,
                        quantity: parseFloat(packQuantityCell.textContent.trim()),
                        total_quantity_in_base_unit: parseFloat(totalQuantityInBaseUnitCell.textContent.trim())
                    });
                }
            });

            if (stocktakingData.length === 0) {
                showSnack(false, "<?=$translations['no_codes_to_verify']?>");
                return;
            }

            api("/ajax/materials/stocktaking/accept-stocktaking/scanner", {
                method: "POST",
                data: stocktakingData
            })
                .then(result => {
                    if(!result.ok) {
                        showSnack(false, "<?=$translations['error_accepting_stocktaking']?>");
                        return;
                    }
                    try {
                        downloadPdf(
                            `/ajax/materials/stocktaking/${result.inserted_id}/document`,
                            {  },
                            `stocktaking.pdf`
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

                })
                .catch(err => {
                    console.error(err);
                    showSnack(false, "<?=$translations['error_accepting_stocktaking']?>");
                    document.getElementById("id_accept_stocktaking_btn").disabled = false;

                });
        }


        function toggleTable() {
            const el = document.getElementById('hidden-table');
            el.style.display = (el.style.display === 'none') ? 'block' : 'none';
        }


    </script>


<?php $this->view("page_components/footer"); ?>