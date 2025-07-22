<?php $this->view("page_components/header"); ?>


    <div class="page-heading">
        <h3><?= $translations['order'] ?></h3>
    </div>
    <div class="page-content">
        <div class="section">

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['list_of_suppliers'] ?></h4>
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
                        <div class="row mt-5">
                            <div class="col-4"></div>
                            <div class="col-4 text-center">
                                <p><?= $translations['supplier'] ?></p>
                                <h2><?= $supplier->getName(); ?></h2>
                            </div>
                        </div>

                        <div class="row mt-5 mb-5">
                            <div class="col-4"></div>
                            <div class="col-4">
                                <input class="flatpickr-input form-control" name="delivery_date" id="delivery_date"
                                       placeholder="Kliknij, by wybrać datę" readonly
                                       onchange="loadOrderItems(this.value)">
                            </div>
                        </div>

                        <div class="row mt-5">
                            <div class="col-4"></div>
                            <div class="col-4 text-center">
                                <p><?= $translations['remaining_time_to_order'] ?></p>
                                <h3><span class="text-xxl font-bold" id="timer"></h3>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <table class="table table-hover text-sm">
                                    <thead style="position: sticky;top: 0" class="table-info">
                                    <th style="width: 2%"></th>
                                    <th style="width: 30%"><?= $translations['product_name'] ?></th>
                                    <th style="width: 8%"><?= $translations['used_in_last_week'] ?></th>
                                    <th style="width: 5%"><?= $translations['stock_min'] ?></th>
                                    <th style="width: 8%"><?= $translations['in_stock'] ?></th>
                                    <th style="width: 14%"><?= $translations['order_qty'] ?></th>
                                    <th style="width: 5%"><?= $translations['quantity'] ?></th>
                                    <th style="width: 5%"><?= $translations['unit'] ?></th>
                                    <th style="width: 5%"><?= $translations['unit_price'] ?></th>
                                    <th style="width: 5%"><?= $translations['total_price'] ?></th>
                                    <th style="width: 5%"></th>
                                    <th style="width: 5%"></th>
                                    </thead>
                                    <tbody id="id_body_product_to_order">

                                    </tbody>
                                </table>
                            </div>
                            <div class="col-12  text-center">
                                <div class="spinner-border" style="width: 3rem; height: 3rem; display: none" role="status" id="id_loading_spinner">
                                    <span class="visually-hidden"><?=$translations['loading']?></span>
                                </div>
                            </div>
                        </div>
                        <div class="row border-top border-dark" id="sticky">
                            <div class="col-3">
                                <div class="row mt-4">
                                    <h6><?= $translations['total'] ?>: <span id="id_total_summary">0</span><span><?=CURRENCY_SYMBOL?></span></h6>
                                </div>
                                <div class="row mt-4">
                                    <button class="btn btn-success"
                                            onclick="runModal()"
                                            id="summary_btn"
                                    ><?= $translations['summary'] ?></button>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade text-left w-100" id="order_summary_modal" tabindex="-1" role="dialog"
                             aria-labelledby="myModalLabel1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="myModalLabel1"><?= $translations['order'] ?></h5>
                                        <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                                aria-label="Close">
                                            <i data-feather="x"></i>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="panel panel-default ">
                                                <div class="panel-body table-responsive" id="modal-product-table">
                                                    <table class="table">
                                                        <thead class=" bg-light-secondary">
                                                        <tr>
                                                            <th><?= $translations['product_name'] ?></th>
                                                            <th><?= $translations['pack_quantity'] ?></th>
                                                            <th><?= $translations['size'] ?></th>
                                                            <th><?= $translations['single_pack_price'] ?></th>
                                                            <th><?= $translations['total_price'] ?></th>
                                                        </tr>
                                                        </thead>
                                                        <tbody id="id_modal_table_body">
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mt-5">
                                            <div class="col-4">

                                            </div>
                                            <div class="col-4"></div>
                                            <div class="col-4">
                                                <h6><?= $translations['total'] ?><br></h6>
                                                <h3><span id="totalPrice">0</span><span><?= CURRENCY_SYMBOL ?></span></h3>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn" data-bs-dismiss="modal">
                                            <i class="bx bx-x d-block d-sm-none"></i>
                                            <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                                        </button>
                                        <button type="button" class="btn btn-primary ml-1" onclick="acceptOrder()" id="accept_btn">
                                            <i class="bx bx-check d-block d-sm-none"></i>
                                            <span class="d-none d-sm-block"><?= $translations['confirm'] ?></span>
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

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>

    <script type="text/javascript">
        var orderSummaryModal = new bootstrap.Modal(document.getElementById("order_summary_modal"), {});
        const id_supplier = <?=$supplier->getId()?>;

        document.addEventListener('DOMContentLoaded', () => {
            const leadTimeHours = 24;
            const deliveryDaysPhp = [1, 3, 5, 7];           // 1=Pon,3=Śr,5=Pią,7=Ndz
            const deliveryDaysJs = deliveryDaysPhp.map(d => d % 7);

            // pomocnicze
            const now = () => new Date();

            function formatHHMMSS(ms) {
                if (ms <= 0) return "00:00:00";
                let sec = Math.floor(ms / 1000);
                const h = String(Math.floor(sec / 3600)).padStart(2, '0');
                sec %= 3600;
                const m = String(Math.floor(sec / 60)).padStart(2, '0');
                const s = String(sec % 60).padStart(2, '0');
                return `${h}:${m}:${s}`;
            }

            let deadlineTimestamp = null;
            const timerEl = document.getElementById('timer');

            // ticker
            function tick() {
                if (!deadlineTimestamp) {
                    timerEl.textContent = "–";
                    return;
                }
                const msLeft = deadlineTimestamp - Date.now();
                timerEl.textContent = formatHHMMSS(msLeft);
            }

            setInterval(tick, 1000);

            // Dziś o północy:
            const todayMidnight = new Date();
            todayMidnight.setHours(0, 0, 0, 0);

            flatpickr("#delivery_date", {
                locale: {firstDayOfWeek: 1},
                dateFormat: "Y-m-d",
                enable: [
                    date => {
                        const dMid = new Date(date.getFullYear(), date.getMonth(), date.getDate());
                        if (dMid <= todayMidnight) return false;
                        return deliveryDaysJs.includes(date.getDay());
                    }
                ],
                onChange(selectedDates) {
                    if (!selectedDates.length) {
                        deadlineTimestamp = null;
                        return;
                    }
                    const sel = selectedDates[0];
                    const deliveryMidnight = new Date(sel.getFullYear(), sel.getMonth(), sel.getDate());
                    deadlineTimestamp = deliveryMidnight.getTime() - leadTimeHours * 3600 * 1000;
                    tick();
                }
            });
        });

        const currencySymbol = "<?=CURRENCY_SYMBOL?>";
        const packTranslation = "<?=$translations['pack_short']?>";

        // 1. Definicja jednostek i ich faktorów bazowych
        const unitDefs = {
            pcs: { factor: 1,    type: 'count'  },
            g:   { factor: 1,    type: 'weight' },
            kg:  { factor: 1000, type: 'weight' },
            ml:  { factor: 1,    type: 'volume' },
            l:   { factor: 1000, type: 'volume' },
        };

        // 2. Funkcja konwertująca ilość
        function formatQuantity(baseValue, unitName) {
            const key = unitName.toLowerCase();
            const def = unitDefs[key];
            if (!def) {
                return { value: baseValue.toFixed(2), unit: unitName };
            }
            const totalBase = baseValue * def.factor;

            // jeśli count lub mała waga/objętość → integer
            if (
                def.type === 'count' ||
                (
                    (def.type === 'weight' || def.type === 'volume') &&
                    (() => {
                        const larger = Object.entries(unitDefs)
                            .filter(([n, d]) => d.type === def.type && d.factor > def.factor)
                            .sort((a, b) => a[1].factor - b[1].factor)[0];
                        return !larger || totalBase < larger[1].factor;
                    })()
                )
            ) {
                return { value: totalBase.toFixed(0), unit: unitName };
            }

            // próbujemy większej jednostki
            const sameType = Object.entries(unitDefs)
                .filter(([n, d]) => d.type === def.type)
                .sort((a, b) => a[1].factor - b[1].factor);

            const larger = sameType.find(([n, d]) => d.factor > def.factor);
            if (larger) {
                const [largerName, largerDef] = larger;
                if (totalBase >= largerDef.factor) {
                    return {
                        value: (totalBase / largerDef.factor).toFixed(2),
                        unit: largerName
                    };
                }
            }

            return { value: totalBase.toFixed(2), unit: unitName };
        }

        // 3. Ładowanie pozycji zamówienia
        function loadOrderItems(date) {

            document.getElementById('id_loading_spinner').style.display = 'inline-block';

            api(`/ajax/material-suppliers/${id_supplier}/orderable-items?delivery_date=${date}`, { method: 'GET' })
                .then(result => {
                    if (!result.data || !result.data.length) {
                        showSnack(false, "<?=$translations['items_not_found']?>");
                        return;
                    }

                    // wyzeruj sumę
                    document.getElementById('id_total_summary').textContent = '0';

                    const tbody = document.getElementById("id_body_product_to_order");
                    tbody.innerHTML = "";

                    result.data.forEach(category => {
                        const catRow = document.createElement("tr");
                        catRow.classList.add("border-bottom", "bg-light-info");
                        catRow.setAttribute("onclick", "showHideRow('cat" + category.id_category + "')");
                        catRow.innerHTML = `
                        <td colspan="11">${category.category_name}</td>
                        <td><button class="btn float-end">+</button></td>`;
                        tbody.appendChild(catRow);

                        category.materials.forEach(item => {
                            const baseUnitPrice = Number(item.base_unit_price).toFixed(3);
                            const tr = document.createElement("tr");
                            tr.classList.add("cat" + category.id_category);
                            tr.dataset.materialId = item.id_material;               // ID materiału
                            tr.dataset.materialName = item.material_name;
                            tr.dataset.supplier_sku = item.supplier_sku;
                            tr.dataset.package_size_in_base_unit = item.package_size_in_base_unit;
                            tr.dataset.unitName    = item.unit_name;
                            tr.dataset.unitPrice   = item.base_unit_price;
                            tr.dataset.idUnit   = item.id_unit;

                            tr.innerHTML = `
            <td></td>
            <td>${item.material_name}</td>
            <td>${parseFloat(item.last_week_usage)}${item.unit_name}</td>
            <td>${parseFloat(item.stock_minimum)}${item.unit_name}</td>
            <td>${parseFloat(item.in_stock)}${item.unit_name}</td>
            <td>
              <div class="d-flex flex-column">
                <input type="number" class="form-control mb-1" value="0" onfocus="this.select()">
                <small class="text-muted">
                  1 pack = ${item.package_size_in_base_unit}×1${item.unit_name}
                </small>
              </div>
            </td>
            <td class="calculated-value">0</td>
            <td class="calculated-unit">${item.unit_name}</td>
            <td>${baseUnitPrice}${currencySymbol}</td>
            <td class="calculated-price">0${currencySymbol}</td>
            <td><button class="btn btn-success" onclick="increaseQuantity(this)">+</button></td>
            <td><button class="btn btn-danger"  onclick="decreaseQuantity(this)">-</button></td>
          `;
                            tbody.appendChild(tr);

                            // listener na ręczną edycję
                            tr.querySelector('input[type="number"]')
                                .addEventListener('input', () => updateCalculatedCell(tr));
                        });
                    });
                })
                .catch(err => {
                    console.error(err);
                    showSnack(false);
                })
                .finally(() => {
                    document.getElementById('id_loading_spinner').style.display = 'none';
                });
        }

        // 4. Zmiana ilości
        function increaseQuantity(btn) {
            const tr = btn.closest('tr');
            const input = tr.querySelector('input[type="number"]');
            input.value = parseInt(input.value) + 1;
            updateCalculatedCell(tr);
        }

        function decreaseQuantity(btn) {
            const tr = btn.closest('tr');
            const input = tr.querySelector('input[type="number"]');
            input.value = Math.max(0, parseInt(input.value) - 1);
            updateCalculatedCell(tr);
        }

        // 5. Przeliczanie wiersza + podsumowanie
        function updateCalculatedCell(tr) {
            const qty       = parseInt(tr.querySelector('input').value) || 0;
            const pkg       = parseFloat(tr.dataset.package_size_in_base_unit) || 0;
            const unitName  = tr.dataset.unitName;
            const unitPrice = parseFloat(tr.dataset.unitPrice) || 0;
            const totalBase = qty * pkg;

            // przelicz ilość
            const { value, unit: displayUnit } = formatQuantity(totalBase, unitName);
            tr.querySelector('td.calculated-value').textContent = value;
            tr.querySelector('td.calculated-unit').textContent  = displayUnit;

            // oblicz cenę całkowitą
            const totalPrice = totalBase * unitPrice;
            tr.querySelector('td.calculated-price').textContent = totalPrice.toFixed(2) + currencySymbol;

            // zaktualizuj sumę
            recalculateSummary();
        }

        // 6. Sumowanie wszystkich pozycji
        function recalculateSummary() {
            const priceCells = document.querySelectorAll('td.calculated-price');
            let sum = 0;
            priceCells.forEach(td => {
                const text = td.textContent.replace(currencySymbol, '') || '0';
                sum += parseFloat(text);
            });
            document.getElementById('id_total_summary').textContent = sum.toFixed(2);
        }

        // 7. Zatwierdzenie zamówienia
        function runModal() {
            const rows = document.querySelectorAll('#id_body_product_to_order tr[class^="cat"]');
            const hasAny = Array.from(rows).some(tr => parseInt(tr.querySelector('input').value,10) > 0);
            if (!hasAny) {
                showSnack(false, "<?=$translations['no_items']?>");
                return;
            }

            // Wypełnij tabelkę w modal-body
            const modalBodyTbody = document.getElementById('id_modal_table_body');
            modalBodyTbody.innerHTML = '';
            const data = getOrderData();
            data.forEach(item => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
              <td>${item.material_name}</td>
              <td>${item.total_package_quantity}</td>
              <td>${item.display_quantity}${item.display_unit}</td>
              <td>${(item.unit_price * item.package_size_in_base_unit).toFixed(2)}${currencySymbol}</td>
              <td>${item.total_price.toFixed(2)}${currencySymbol}</td>
            `;
                modalBodyTbody.appendChild(tr);
            });
            // Ustaw łączne podsumowanie w modalu
            document.getElementById('totalPrice').textContent =
                data.reduce((sum, i) => sum + i.total_price, 0).toFixed(2);

            // pokaż modal
            orderSummaryModal.show();
        }


        // 8. Zebranie danych do API
        function getOrderData() {
            const rows = document.querySelectorAll('#id_body_product_to_order tr[class^="cat"]');
            const out = [];
            rows.forEach(tr => {
                const qty = parseInt(tr.querySelector('input').value) || 0;
                if (qty <= 0) return;

                const idMaterial   = tr.dataset.materialId;
                const supplierSku   = tr.dataset.supplier_sku;
                const materialName   = tr.dataset.materialName;
                const idUnit   = tr.dataset.idUnit;
                const package_size_in_base_unit  = parseFloat(tr.dataset.package_size_in_base_unit);
                const unitName     = tr.dataset.unitName;
                const unitPrice    = parseFloat(tr.dataset.unitPrice);
                const totalPackageQty = qty;
                const total_base_quantity = qty * package_size_in_base_unit;
                const { value: displayQty, unit: displayUnit } = formatQuantity(total_base_quantity, unitName);
                const totalPrice   = parseFloat((total_base_quantity * unitPrice).toFixed(2));

                out.push({
                    id_material: idMaterial,
                    material_name: materialName,
                    supplier_sku: supplierSku,
                    package_quantity: qty,
                    package_size_in_base_unit: package_size_in_base_unit,
                    total_base_quantity,
                    display_quantity: displayQty,
                    display_unit: displayUnit,
                    unit_price: unitPrice,
                    total_price: totalPrice,
                    total_package_quantity: totalPackageQty,
                    id_unit : idUnit
                });
            });
            return out;
        }

        // 8. Przykład wysyłki zamówienia
        async function acceptOrder() {
            try{
                document.getElementById('summary_btn').disabled = true;
                document.getElementById('accept_btn').disabled = true;


                const orderItems = getOrderData();
                const data = {
                    id_supplier: id_supplier,
                    expected_date: document.getElementById('delivery_date').value,
                    materials: orderItems
                }

                const result = await api(`/ajax/material-suppliers/${id_supplier}/orders`, {
                    method: 'POST',
                    data: data
                });

                if (!result.ok) {
                    showSnack(false, result.description);
                    return;
                }

                const id_order = result.inserted_id;


                // 2) Pobieramy PDF natywnym fetch (zwraca prawdziwy Response)
                const pdfResponse = await fetch(
                    `/panel/ajax/material-orders/${id_order}/document`,  // <-- pamiętaj o prefiksie "/panel"
                    {
                        method: 'GET',
                        headers: { 'Accept': 'application/pdf' },
                        credentials: 'same-origin'           // jeśli potrzebujesz ciasteczek/autoryzacji
                    }
                );
                if (!pdfResponse.ok) {
                    throw new Error('Błąd pobierania dokumentu');
                }


                // 3) Konwersja na Blob i wyciągnięcie nazwy pliku z nagłówka
                const blob = await pdfResponse.blob();
                const disposition = pdfResponse.headers.get('Content-Disposition') || '';
                const match = /filename="?(.+)"?/.exec(disposition);
                const filename = match ? match[1] : `order_${id_order}.pdf`;

                // 4) Wymuszenie pobrania w przeglądarce
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);

                // 5) Zamknij modal i ew. odśwież stronę
                orderSummaryModal.hide();
                // 6) Odśwież stronę po krótkim opóźnieniu, żeby download się odpalił
                setTimeout(() => {
                    window.location.reload();
                }, 500);

            }
            catch (err) {
                console.error(err);
                showSnack(false, err.message || 'Coś poszło nie tak');

                document.getElementById('summary_btn').disabled = false;
                document.getElementById('accept_btn').disabled = false;
            }
        }
    </script>

<?php $this->view("page_components/footer"); ?>