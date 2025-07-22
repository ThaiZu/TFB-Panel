<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['client_orders']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="new"):?>

        <?php elseif($action == "edit"): ?>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?=$translations['edit_order']?></h4>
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

                        <form method="post">
                            <div class="row">
                                <div class="col-1"></div>
                                <div class="col-3">
                                    <label class="form-label" for="client_name">
                                        <?=$translations['client']?>
                                    </label>
                                    <div class="form-control" id="client_name" readonly=""><?=$order->getClientName()?></div>
                                </div>
                                <div class="col-3">
                                    <label class="form-label" for="pick_up_datetime">
                                        <?=$translations['pick_up_datetime']?>
                                    </label>
                                    <input type="datetime-local" class="form-control" id="pick_up_datetime" name="pick_up_datetime" value="<?=$order->getPickUpDatetime()?>">
                                </div>
                                <div class="col-4">
                                    <label class="form-label" for="comment">
                                        <?=$translations['comment']?>
                                    </label>
                                    <textarea class="form-control" id="comment" name="comment"><?=$order->getComment()?></textarea>
                                </div>
                            </div>
                            <div class="row mt-5">
                            <table class="table table-hover">
                                <thead>
                                    <th style="width: 10%"><?=$translations['product_id']?></th>
                                    <th style="width: 30%"><?=$translations['product_name']?></th>
                                    <th style="width: 15%"><?=$translations['quantity']?></th>
                                    <th style="width: 15%"><?=$translations['unit_gross_price']?></th>
                                    <th style="width: 15%"><?=$translations['item_discount_value']?></th>
                                    <th style="width: 15%"><?=$translations['total_gross_value_after_discount']?></th>
                                    <th style="width: 10%"></th>
                                </thead>
                                <tbody id="order_product_tbody">
                                <?php if (!empty($order->getProducts())): ?>
                                    <?php foreach ($order->getProducts() as $product): ?>
                                        <tr data-product-id="<?=$product->getIdProduct()?>">
                                            <td class="product-id"><?=$product->getIdProduct()?></td>
                                            <td class="product-name"><?=$product->getName()?></td>
                                            <td><input type="number" class="form-control product-quantity" value="<?=$product->getFormattedQuantity()?>"></td>
                                            <td class="product-unit-price"><?=$product->getUnitGrossPrice()?>€</td>
                                            <td><input type="number" class="form-control product-discount" value="<?=$product->getItemDiscountValue()?>"></td>
                                            <td class="product-total"><?=$product->getTotalGrossValueAfterDiscount()?>€</td>
                                            <td><button class="btn btn-danger" onclick="removeRow(this)" type="button">X</button></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                                <tbody>
                                    <tr>
                                        <td colspan="2" >
                                            <select class="form-select" id="sale_product_select" onchange="updatePrice(this)">
                                                <option value="-1" data-price="0,00"><?=$translations['choose']?></option>
                                                <?php if (!empty($sale_products)): ?>
                                                    <?php foreach ($sale_products as $sale_product): ?>
                                                        <option
                                                                value="<?=$sale_product->getId();?>"
                                                                data-price="<?=$sale_product->getPortionPrice();?>">
                                                            <?=$sale_product->getName();?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                        </td>
                                        <td><input type="number" class="form-control" value="1" id="product_quantity"></td>
                                        <td><span id="product_unit_price">0.00€</span></td>
                                        <td><input type="number" class="form-control" value="0.00" id="product_discount"></td>
                                        <td><span id="total_gross_value_after_discount">0.00€</span></td>
                                        <td>
                                            <button class="btn btn-success" type="button" onclick="addToTable(this)">
                                                <?=$translations['add']?>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            </div>
                            <div class="row mt-4">
                                <div class="col-6">
                                    <button class="btn btn-warning"><?=$translations['save']?></button>
                                </div>
                                <div class="col-6">
                                    <a href="<?=ROOT?>/ClientOrder/orders" role="button" class="btn btn-secondary float-end"><?=$translations['back']?></a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <script type="text/javascript">

            document.addEventListener('DOMContentLoaded', function () {
                const input = document.getElementById('pick_up_datetime');
                const now = new Date();
                input.min = now.toISOString().slice(0, 16);
            });

            function addToTable(button) {
                const row = button.closest('tr');
                const selectElement = row.querySelector('#sale_product_select');
                const quantity = parseFloat(row.querySelector('#product_quantity').value) || 1;
                const discount = parseFloat(row.querySelector('#product_discount').value) || 0;
                const unitPrice = parseFloat(row.querySelector('#product_unit_price').textContent.replace('€', '').trim()) || 0;
                const totalValue = parseFloat(row.querySelector('#total_gross_value_after_discount').textContent.replace('€', '').trim()) || 0;

                // Walidacja wyboru produktu
                const selectedOption = selectElement.options[selectElement.selectedIndex];
                if (selectedOption.value === "-1") {
                    alert("<?=$translations['select_product_before_add']?>");
                    return;
                }

                const productId = selectedOption.value;
                const productName = selectedOption.textContent;

                // Sprawdzenie duplikatu
                const targetTbody = document.getElementById('order_product_tbody');
                if (targetTbody.querySelector(`tr[data-product-id="${productId}"]`)) {
                    alert("<?=$translations['product_already_in_order']?>");
                    return;
                }

                // Utworzenie nowego wiersza
                const newRow = createTableRow(productId, productName, quantity, unitPrice, discount, totalValue);

                // Dodanie wiersza do tabeli
                targetTbody.appendChild(newRow);

                // Resetowanie formularza
                resetForm(row);
            }

            function createTableRow(productId, productName, quantity, unitPrice, discount, totalValue) {
                const newRow = document.createElement('tr');
                newRow.setAttribute('data-product-id', productId);

                newRow.innerHTML = `
        <td class="product-id">${productId}</td>
        <td class="product-name">${productName}</td>
        <td><input type="number" class="form-control product-quantity" value="${quantity}"></td>
        <td class="product-unit-price">${unitPrice.toFixed(2)}€</td>
        <td><input type="number" class="form-control product-discount" value="${discount.toFixed(2)}"></td>
        <td class="product-total">${totalValue.toFixed(2)}€</td>
        <td><button class="btn btn-danger" onclick="removeRow(this)" type="button">X</button></td>
    `;
                return newRow;
            }

            function resetForm(row) {
                row.querySelector('#sale_product_select').value = "-1";
                row.querySelector('#product_quantity').value = "1";
                row.querySelector('#product_discount').value = "0.00";
                row.querySelector('#product_unit_price').textContent = "0.00€";
                row.querySelector('#total_gross_value_after_discount').textContent = "0.00€";
            }

            function updatePrice(selectElement) {
                // Znajdź wybrany element <option>
                const selectedOption = selectElement.options[selectElement.selectedIndex];

                // Pobierz cenę z atrybutu data-price
                const salePrice = selectedOption.getAttribute('data-price');

                // Wyświetl cenę w odpowiednim polu
                document.getElementById('product_unit_price').textContent = parseFloat(salePrice).toFixed(2);
            }

            function updateTotalGrossValue() {
                // Pobierz wybrany produkt
                const selectElement = document.getElementById('sale_product_select');
                const selectedOption = selectElement.options[selectElement.selectedIndex];
                const unitPrice = parseFloat(selectedOption.getAttribute('data-price').replace(',', '.')) || 0;

                // Pobierz ilość i zniżkę
                const quantity = parseFloat(document.getElementById('product_quantity').value) || 0;
                const discount = parseFloat(document.getElementById('product_discount').value) || 0;

                // Oblicz całkowitą wartość brutto po zniżce
                const totalGrossValue = Math.max(0, (unitPrice * quantity) - discount);

                // Zaktualizuj element total_gross_value_after_discount
                document.getElementById('total_gross_value_after_discount').textContent = totalGrossValue.toFixed(2);

                // Zaktualizuj element product_unit_price
                document.getElementById('product_unit_price').textContent = unitPrice.toFixed(2);
            }

            // Dodaj zdarzenia onchange i oninput do odpowiednich elementów
            document.addEventListener('DOMContentLoaded', function () {
                // Produkt
                document.getElementById('sale_product_select').addEventListener('change', updateTotalGrossValue);

                // Ilość
                document.getElementById('product_quantity').addEventListener('input', updateTotalGrossValue);

                // Zniżka
                document.getElementById('product_discount').addEventListener('input', updateTotalGrossValue);
            });

            function updateRowValues(row) {
                // Pobierz elementy w wierszu
                const quantityInput = row.querySelector('.product-quantity');
                const discountInput = row.querySelector('.product-discount');
                const unitPriceCell = row.querySelector('.product-unit-price');
                const totalCell = row.querySelector('.product-total');

                // Pobierz wartości z elementów
                const quantity = parseFloat(quantityInput.value) || 0;
                const discount = parseFloat(discountInput.value) || 0;
                const unitPrice = parseFloat(unitPriceCell.textContent.replace('€', '').trim()) || 0;

                // Oblicz wartość całkowitą
                const totalValue = Math.max(0, (quantity * unitPrice) - discount);

                // Zaktualizuj komórkę z wartością całkowitą
                totalCell.textContent = totalValue.toFixed(2) + '€';
            }

            function addRowEventListeners(tbodyId) {
                const tbody = document.getElementById(tbodyId);

                tbody.addEventListener('input', function (event) {
                    // Sprawdź, czy zdarzenie pochodzi z wiersza
                    const row = event.target.closest('tr');
                    if (row) {
                        updateRowValues(row);
                    }
                });
            }

            // Inicjalizacja po załadowaniu strony
            document.addEventListener('DOMContentLoaded', function () {
                addRowEventListeners('order_product_tbody');
            });

            document.addEventListener('DOMContentLoaded', () => {
                const form = document.querySelector('form');
                form.addEventListener('submit', function (event) {
                    const tbody = document.getElementById('order_product_tbody');

                    // Dodaj dynamiczne dane z tbody do ukrytych pól w formularzu
                    const tableData = collectTableData();
                    for (let [key, value] of tableData.entries()) {
                        const hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = key;
                        hiddenInput.value = value;
                        form.appendChild(hiddenInput);
                    }

                    // Formularz zostanie przesłany w standardowy sposób z dynamicznymi danymi
                });
            });

            function collectTableData() {
                const tbody = document.getElementById('order_product_tbody'); // Tbody z wierszami produktów
                const rows = tbody.querySelectorAll('tr'); // Wszystkie wiersze w tbody

                const formData = new FormData(); // Utwórz obiekt FormData do zebrania danych

                rows.forEach((row, index) => {
                    const productId = row.querySelector('.product-id').textContent.trim();
                    const productName = row.querySelector('.product-name').textContent.trim();
                    const quantity = row.querySelector('.product-quantity').value;
                    const discount = row.querySelector('.product-discount').value;
                    const unitPrice = row.querySelector('.product-unit-price').textContent.replace('€', '').trim();
                    const totalPrice = row.querySelector('.product-total').textContent.replace('€', '').trim();

                    // Dodaj dane produktu jako wiersz do FormData
                    formData.append(`products[${index}][id_product]`, productId);
                    formData.append(`products[${index}][name]`, productName);
                    formData.append(`products[${index}][quantity]`, quantity);
                    formData.append(`products[${index}][item_discount_value]`, discount);
                    formData.append(`products[${index}][unit_gross_price]`, unitPrice);
                    formData.append(`products[${index}][total_gross_value_after_discount]`, totalPrice);
                });

                // Dodaj dane z innych pól formularza
                const pickUpDatetime = document.getElementById('pick_up_datetime').value;
                const comment = document.getElementById('comment').value;

                formData.append('pick_up_datetime', pickUpDatetime);
                formData.append('comment', comment);

                return formData; // Zwróć zebrane dane jako FormData
            }
        </script>

        <?php else: ?>

        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
