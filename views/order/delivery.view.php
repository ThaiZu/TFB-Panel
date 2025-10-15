<?php $this->view("page_components/header"); ?>
    <style>


        #sticky {
            position: -webkit-sticky;
            position: sticky;
            bottom: 0;
            padding: 10px;
            background-color: #1a1a1a;
            opacity: 0.9;
        }


    </style>

    <div class="page-heading">
        <h3><?= $translations['order'] ?></h3>
    </div>
    <div class="page-content">
        <div class="section">

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= $translations['insert_delivery'] ?></h4>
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
                            <div class="col-8">
                                <div class="row">
                                    <input type="hidden" id="id_order" value="<?=$order->getId()?>">
                                    <div class="col-6"><?= $translations['supplier'] ?>:</div>
                                    <div class="col-6 font-bold"><h5><?= $order->getSupplierName() ?></h5></div>

                                    <div class="col-6 mt-4"><?= $translations['order_date'] ?>:</div>
                                    <div class="col-6 mt-4 font-bold"><?= date("d-m-Y", strtotime($order->getOrderDate())) ?></div>

                                    <div class="col-6 mt-4"><?= $translations['expected_delivery_date'] ?>:</div>
                                    <div class="col-6 mt-4 font-bold"><?= date("d-m-Y", strtotime($order->getExpectedDate())) ?></div>

                                    <div class="col-6 mt-4"><?= $translations['approximate_value'] ?>:</div>
                                    <div class="col-6 mt-4 font-bold">
                                        <h5><?= $order->getApproximateValueNet() . APP_CURRENCY_SYMBOL ?></h5></div>

                                    <div class="col-6 mt-4"><?= $translations['delivery_date'] ?>:</div>
                                    <div class="col-6 mt-4 font-bold"><input type="datetime-local" class="form-control"
                                                                             id="delivered_on"
                                                                             value="<?= date('Y-m-d H:i') ?>"
                                                                             max="<?= date('Y-m-d H:i') ?>"></div>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-5">
                            <div class="col-12">
                                <table class="table table-hover">
                                    <thead>
                                    <th style="width: 20%"><?= $translations['sku'] ?></th>
                                    <th style="width: 20%"><?= $translations['product_name'] ?></th>
                                    <th style="width: 10%"><?= $translations['ordered_quantity'] ?></th>
                                    <th style="width: 5%"></th>
                                    <th style="width: 10%"><?= $translations['delivered_quantity'] ?></th>
                                    <th style="width: 5%"></th>
                                    <th style="width: 15%"><?= $translations['total'] ?></th>
                                    <th style="width: 15%"><?=$translations['price_net']?></th>
                                    </thead>
                                    <tbody>
                                    <?php if (!empty($order->getProducts())): ?>
                                        <?php foreach ($order->getProducts() as $product): ?>

                                        <?php $rowColor = ($product->getOrderedQty() == 0) ? "bg-light-info" : ""; ?>
                                            <tr class="<?=$rowColor?>">
                                                <td><?= $product->getSupplierSku() ?></td>
                                                <td><?= $product->getMaterialName() ?><input type="hidden"
                                                                                             value="<?= $product->getIdMaterial() ?>">
                                                </td>
                                                <td class="text-center"><?= $product->getOrderedQty() ?></td>
                                                <td>
                                                    <button class="btn btn-danger float-end" onclick="subQty(this)">-
                                                    </button>
                                                </td>
                                                <td class="text-center delivered_qty"><?= $product->getInTransitQty() ?></td>
                                                <td>
                                                    <button class="btn btn-success float-start" onclick="addQty(this)">
                                                        +
                                                    </button>
                                                </td>
                                                <td>
                                                    <span class="total"><?= $product->getTotalOrderedSize() ?></span><span><?= $product->getUnitName() ?></span>
                                                    <p class='text-sm'>1 <?= $translations['pack_short'] ?> = <span
                                                                class="package_size"><?= $product->getPackSizeInBaseUnit() ?></span><span
                                                                class="unit"><?= $product->getUnitName() ?></span></p>
                                                    <input type="hidden" class="id_unit"
                                                           value="<?= $product->getIdUnit() ?>">
                                                </td>
                                                <td>
                                                    <span class="total_price"><?= $product->getTotalOrderedPriceNet() ?></span><?= APP_CURRENCY_SYMBOL ?>
                                                    <p class='text-sm mt-2'>1 <?= $translations['pack_short'] ?> = <span
                                                                class="unit_price"><?= $product->getPackPriceNet() ?></span><?= APP_CURRENCY_SYMBOL ?>
                                                    </p>
                                                    <p class='text-sm'>1 <?= $product->getUnitName() ?> = <span
                                                                class="unit_price"><?= $product->getBaseUnitPriceNet() ?></span><?= APP_CURRENCY_SYMBOL ?>
                                                    </p>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="row" id="sticky">
                            <div class="col-12 text-center">
                                <button
                                        class="btn btn-success btn-lg"
                                        role="button"
                                        onclick="saveOrder(this)"
                                ><?= $translations['save'] ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="<?= ROOT ?>/assets/js/bootstrap.bundle.min.js"></script>

    <script type="text/javascript">

        function addQty(btn) {
            let row = btn.closest("tr");
            let deliveredQty = row.querySelectorAll("td")[4];
            deliveredQty.innerText = parseInt(deliveredQty.innerText) + 1;
            updateTotal(btn)
        }

        function subQty(btn) {
            let row = btn.closest("tr");
            let deliveredQty = row.querySelectorAll("td")[4];
            if (parseInt(deliveredQty.innerText) > 0) {
                deliveredQty.innerText = parseInt(deliveredQty.innerText) - 1;
            }

            updateTotal(btn)
        }

        function updateTotal(btn) {
            let row = btn.closest("tr");
            let deliveredQty = row.querySelectorAll("td")[4];
            let packageSize = row.querySelector(".package_size").innerText;
            let total = row.querySelector(".total");
            let deliveredQtyValue = parseInt(deliveredQty.innerText);

            //update total_price
            let packPrice = row.querySelector(".unit_price").innerText;
            let totalPrice = row.querySelector(".total_price");
            let packPriceValue = parseFloat(packPrice);

            total.innerText = (parseFloat(packageSize) * deliveredQtyValue).toFixed(0);
            totalPrice.innerText = (packPriceValue * deliveredQtyValue).toFixed(2);

        }

        async function saveOrder(btn) {
            try {
                btn.disabled = true;

                // 1) Pobierz datę dostawy
                const deliveredOn = document.getElementById("delivered_on").value; // "YYYY-MM-DDThh:mm"
                if (!deliveredOn) {
                    alert("Proszę podać datę dostawy.");
                    return;
                }

                // 2) Zbierz dane z tabeli
                const rows = document.querySelectorAll("table.table tbody tr");
                const materials = [];

                rows.forEach(row => {
                    // SKU
                    const sku = row.querySelector("td:nth-child(1)").innerText.trim();
                    if (!sku) return;

                    // nazwa materiału
                    const materialName = row.querySelector("td:nth-child(2)").innerText.trim();
                    // id_material (ukryte pole wewnątrz <td> z nazwą)
                    const idMaterial = row.querySelector("td:nth-child(2) input[type='hidden']").value;

                    // ilości
                    const orderedQty = parseInt(row.querySelector("td:nth-child(3)").innerText, 10);
                    const deliveredQty = parseInt(row.querySelector(".delivered_qty").innerText, 10);
                    const packDiffQty = (deliveredQty - orderedQty);
                    const packageSizeInBaseUnit = parseFloat(row.querySelector(".package_size").innerText);
                    const unit_price = parseFloat(row.querySelector(".unit_price").innerText);
                    const id_unit = row.querySelector(".id_unit").value;

                    materials.push({
                        supplier_sku: sku,
                        id_material: idMaterial,
                        ordered_pack_qty: orderedQty,
                        delivered_pack_qty: deliveredQty,
                        pack_diff_qty: packDiffQty,
                        pack_size_in_base_unit: packageSizeInBaseUnit,
                        pack_price: unit_price,
                        id_unit: id_unit
                    });
                });

                const id_order = document.getElementById('id_order').value;

                // 3) Zbuduj payload
                const payload = {
                    id_order: id_order,
                    delivered_on: deliveredOn,
                    materials: materials
                };


                // 4) Wyślij AJAX-em (fetch)
                const result = await api(`/ajax/material-orders/${id_order}/delivery`, {
                    method: 'POST',
                    data: payload
                });
                if (!result.ok) {
                    showSnack(false, result.description);
                    btn.disabled = false;

                    return;
                }

                showSnack(true);
                setTimeout(() => {
                    window.location.href = "<?= ROOT ?>/material-orders/pending";
                }, 1000);

            } catch (err) {
                console.error(err);
                btn.disabled = false;

                showSnack(false, err.message || 'Coś poszło nie tak');
            }
        }
    </script>


<?php $this->view("page_components/footer"); ?>