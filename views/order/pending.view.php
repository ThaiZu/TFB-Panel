<?php $this->view("page_components/header", ['pageTitle' => $translations['pending_orders']]); ?>


    <div class="page-heading">
        <h3><?= $translations['order'] ?></h3>
    </div>
    <div class="page-content">
        <div class="section">

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?= $translations['pending_orders'] ?>
                                <button class="btn btn-primary btn-new-order"><?=$translations['new_order']?></button>
                            </h4>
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

                                <?php if (!empty($errors)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-danger text-center"
                                                 role="alert"><?= implode("<br>", $errors) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($messages)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-success text-center"
                                                 role="alert"><?= implode("<br>", $messages) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <h3 class="text-center"><?=$translations['integrated_suppliers']?></h3>
                                    </div>
                                    <div class="col-12 mt-3">
                                        <table class="table table-hover text-sm">
                                            <thead>
                                            <th></th>
                                            <th><?= $translations['supplier_name'] ?></th>
                                            <th><?= $translations['order_date'] ?></th>
                                            <th><?= $translations['expected_delivery_date'] ?></th>
                                            <th><?= $translations['approximate_value'] ?></th>
                                            <th></th>
                                            <th></th>
                                            <th></th>
                                            <th></th>
                                            </thead>
                                            <tbody>
                                            <?php if (!empty($ordersFromIntegrated)): ?>
                                                <?php foreach ($ordersFromIntegrated as $order): ?>
                                                    <?php
                                                    $rowStyleColor = '';
                                                    $icon = '';

//                                                    if ($order->getProformaStatus() == 0): ?>
<!--                                                        --><?php
//                                                        $tooltipText = htmlspecialchars($translations['supplier_has_not_been_notified'] ?? 'supplier_has_not_been_notified', ENT_QUOTES);
//                                                        $icon = '<i class="icon dripicons-warning"
//                                                     data-bs-toggle="tooltip"
//                                                     data-bs-placement="top"
//                                                     data-bs-original-title="' . $tooltipText . '"
//                                                  ></i>';
//
//                                                        $rowStyleColor = 'bg-light-warning';
//                                                        ?>
<!--                                                    --><?php //else: ?>

                                                    <?php if($order->getStatus() == "IN_TRANSIT"){
                                                            $tooltipText = htmlspecialchars($translations['in_transit'] ?? 'in_transit', ENT_QUOTES);
                                                            $icon = '<i class="bi bi-truck"
                                                     data-bs-toggle="tooltip"
                                                     data-bs-placement="top"
                                                     data-bs-original-title="' . $tooltipText . '"
                                                  ></i>';
                                                        }?>

<!--                                                    --><?php //endif; ?>

                                                    <tr class="<?= $rowStyleColor ?? '' ?>">
                                                        <td>
                                                            <?= $icon ?? '' ?>
                                                        </td>
                                                        <td>
                                                            <?= $order->getSupplierName() ?>
                                                            <?php if ($order->isSplitOrder()): ?>
                                                                <span class="badge bg-primary ms-1"
                                                                      title="<?= $translations['split_badge'] ?? 'Split' ?> — batch key: <?= htmlspecialchars($order->getOrderBatchKey()) ?>">
                                                                    <?= $translations['split_order_part'] ?? 'Dostawa' ?>
                                                                    <?= $order->getBatchIndex() ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= date("d-m-Y", strtotime($order->getOrderDate())) ?></td>
                                                        <td><?= $order->getExpectedDate() ?></td>
                                                        <td><?= $order->getApproximateValueNet() . APP_CURRENCY_SYMBOL ?></td>
                                                        <td>
                                                            <?php if ($order->integratedSupplier() && !is_null($order->getProformaReceivedAt())): ?>
                                                                <button class="btn btn-info btn-sm" type="button"
                                                                        onclick="getProforma(<?= $order->getId() ?>, this)">
                                                                    <span style="font-size: 0.7rem"><?= $translations['proforma'] ?? "proforma" ?></span>
                                                                </button>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-outline-info btn-sm" type="button"
                                                                    onclick="getDocument(<?= $order->getId() ?>)">
                                                                <?= $translations['pdf'] ?? "order_summary_pdf" ?>
                                                            </button>
                                                        </td>
                                                        <td>
                                                            <a href="<?= ROOT ?>/material-orders/<?= $order->getId() ?>/delivery"
                                                               class="btn btn-primary btn-sm"><?= $translations['delivery'] ?></a>
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-outline-danger btn-archive-order" data-id-order="<?= $order->getId() ?>" type="button">
                                                                <?=$translations['archive']?>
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


            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?= $translations['supplement_orders_from_integrated'] ?></h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body px-3 py-4-5">
                                <div class="col-12 mt-3">
                                    <table class="table table-hover text-sm">
                                        <thead>
                                            <tr>
                                                <th><?= $translations['supplier_name'] ?></th>
                                                <th><?= $translations['reference_number'] ?></th>
                                                <th><?= $translations['order_date'] ?></th>
                                                <th><?= $translations['expected_delivery_date'] ?></th>
                                                <th><?= $translations['products_count'] ?></th>
                                                <th></th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php if (!empty($supplementOrders)): ?>
                                            <?php foreach ($supplementOrders as $supp): ?>
                                                <?php $products = $supp['products'] ?? (json_decode($supp['products_json'] ?? '[]', true) ?: []); ?>
                                                <tr id="supplement-row-<?= (int)$supp['id'] ?>">
                                                    <td>
                                                        <?= htmlspecialchars($supp['supplier_name'] ?? '') ?>
                                                        <span class="badge bg-warning text-dark ms-1"><?= $translations['supplement_badge'] ?></span>
                                                    </td>
                                                    <td><?= htmlspecialchars($supp['reference'] ?? '') ?></td>
                                                    <td><?= !empty($supp['order_date']) ? date("d-m-Y", strtotime($supp['order_date'])) : '' ?></td>
                                                    <td><?= !empty($supp['expected_date']) ? date("d-m-Y", strtotime($supp['expected_date'])) : '—' ?></td>
                                                    <td><?= count($products) ?></td>
                                                    <td>
                                                        <button class="btn btn-outline-info btn-sm" type="button"
                                                                onclick="getSupplementPDF(<?= (int)$supp['id'] ?>)">
                                                            <?= $translations['pdf'] ?>
                                                        </button>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-outline-danger btn-sm" type="button"
                                                                onclick="archiveSupplementOrder(<?= (int)$supp['id'] ?>, this)">
                                                            <?= $translations['archive'] ?>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-3"><?= $translations['no_supplement_orders'] ?></td>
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
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?= $translations['pending_orders'] ?></h4>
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

                                <?php if (!empty($errors)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-danger text-center"
                                                 role="alert"><?= implode("<br>", $errors) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($messages)): ?>
                                    <div class="row">
                                        <div class="col-4"></div>
                                        <div class="col-4">
                                            <div class="alert alert-success text-center"
                                                 role="alert"><?= implode("<br>", $messages) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <h3 class="text-center"><?=$translations['other_suppliers']?></h3>
                                    </div>
                                    <div class="col-12 mt-3">
                                        <table class="table table-hover">
                                            <thead>
                                            <th></th>
                                            <th><?= $translations['supplier_name'] ?></th>
                                            <th><?= $translations['order_date'] ?></th>
                                            <th><?= $translations['expected_delivery_date'] ?></th>
                                            <th><?= $translations['approximate_value'] ?></th>
                                            <th></th>
                                            <th></th>
                                            <th></th>
                                            <th></th>
                                            </thead>
                                            <tbody>
                                            <?php if (!empty($ordersFromStandard)): ?>
                                                <?php foreach ($ordersFromStandard as $order): ?>
                                                    <?php
                                                    $rowStyleColor = '';
                                                    $icon = '';

                                                    if (is_null($order->getSendingEmailDate())): ?>
                                                        <?php
                                                        $tooltipText = htmlspecialchars($translations['supplier_has_not_been_notified'] ?? 'supplier_has_not_been_notified', ENT_QUOTES);
                                                        $icon = '<i class="icon dripicons-warning"
                                                     data-bs-toggle="tooltip"
                                                     data-bs-placement="top"
                                                     data-bs-original-title="' . $tooltipText . '"
                                                  ></i>';

                                                        $rowStyleColor = 'bg-light-warning';
                                                        ?>
                                                    <?php endif; ?>

                                                    <tr class="<?= $rowStyleColor ?? '' ?>">
                                                        <td>
                                                            <?= $icon ?? '' ?>
                                                        </td>
                                                        <td>
                                                            <?= $order->getSupplierName() ?>
                                                            <?php if ($order->isSplitOrder()): ?>
                                                                <span class="badge bg-primary ms-1"
                                                                      title="<?= $translations['split_badge'] ?? 'Split' ?> — batch key: <?= htmlspecialchars($order->getOrderBatchKey()) ?>">
                                                                    <?= $translations['split_order_part'] ?? 'Dostawa' ?>
                                                                    <?= $order->getBatchIndex() ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= date("d-m-Y", strtotime($order->getOrderDate())) ?></td>
                                                        <td><?= $order->getExpectedDate() ?></td>
                                                        <td><?= $order->getApproximateValueNet() . APP_CURRENCY_SYMBOL ?></td>
<!--                                                        <td>-->
<!--                                                            --><?php //if($order->integratedSupplier()): ?>
<!--                                                                <button class="btn btn-success"  type="button"-->
<!--                                                                        onclick="sendToIntegratedSupplier(--><?php //= $order->getId() ?>//, this)">
//                                                                    <span style="font-size: 0.7rem"><?php //= $translations['send_to_production'] ?? "send_to_production" ?><!--</span>-->
<!--                                                                </button>-->
<!--                                                            --><?php //endif; ?>
<!--                                                        </td>-->
                                                        <td>
                                                            <button class="btn btn-dark" type="button"
                                                                    data-id-order="<?= $order->getId() ?>"
                                                                    data-supplier-name="<?= $order->getSupplierName() ?>"
                                                                    onclick="runContactModal(<?= $order->getIdSupplier() ?>, this)">
                                                                <?= $translations['email'] ?? "email" ?>
                                                            </button>
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-outline-info" type="button"
                                                                    onclick="getDocument(<?= $order->getId() ?>)">
                                                                <?= $translations['pdf'] ?? "pdf" ?>
                                                            </button>
                                                        </td>
                                                        <td>
                                                            <a href="<?= ROOT ?>/material-orders/<?= $order->getId() ?>/delivery"
                                                               class="btn btn-primary"><?= $translations['delivery'] ?></a></td>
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

        </div>
    </div>

    <div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="contactModalLabel"><?= $translations['select_contact_to_email'] ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="contactForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-12 mt-4 text-center">
                                <h4 id="modal_supplier_name"></h4>
                            </div>
                            <div class="col-12 mt-4">
                                <table class="table" id="modal_contact_table">
                                    <thead>
                                    <tr>
                                        <th><?= $translations['name'] ?></th>
                                        <th><?= $translations['phone'] ?></th>
                                        <th><?= $translations['email'] ?></th>
                                        <th></th>
                                    </tr>
                                    </thead>
                                    <tbody>

                                    </tbody>
                                </table>
                            </div>
                            <input type="hidden" name="modal_id_supplier" value="">
                            <input type="hidden" name="modal_id_order" value="">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                                data-bs-dismiss="modal"><?= $translations['close'] ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="supplierPickerModal" tabindex="-1" aria-labelledby="supplierPickerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal modal-dialog-centered modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="supplierPickerModalLabel"><?= $translations['select_supplier'] ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="contactForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-12">
                                <label class="form-label" for="modal_supplier_select">
                                    <?= $translations['select_supplier'] ?>
                                </label>
                                <select class="form-select" id="modal_supplier_select">
                                    <?php foreach ($central_suppliers as $supplier): ?>
                                        <option value="<?= $supplier->getId() ?>"><?= $supplier->getName() ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" type="button" id="supplierPickerConfirmBtn"><?= $translations['confirm'] ?></button>
                        <button type="button" class="btn btn-secondary"
                                data-bs-dismiss="modal"><?= $translations['close'] ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="<?= ROOT ?>/assets/js/bootstrap.bundle.min.js"></script>


    <script type="text/javascript">

        window.translations = <?= json_encode([
            'email_sent' => $translations['email_sent'] ?? 'email_sent',
            'send_email' => $translations['send_email'] ?? 'send_email',
            'archive_supplement_order_confirm' => $translations['archive_supplement_order_confirm'] ?? 'archive_supplement_order_confirm',
            'pdf_download_error' => $translations['pdf_download_error'] ?? 'pdf_download_error',
            'archive_error' => $translations['archive_error'] ?? 'archive_error',
        ]) ?>;

        async function runContactModal(idSupplier, btn) {
            const modal = new bootstrap.Modal(document.getElementById('contactModal'));
            const contactForm = document.getElementById('contactForm');
            contactForm.reset();
            contactForm.querySelector('input[name="modal_id_supplier"]').value = idSupplier;
            contactForm.querySelector('input[name="modal_id_order"]').value = btn.getAttribute('data-id-order');
            document.getElementById('modal_supplier_name').innerText = btn.getAttribute('data-supplier-name');

            let contacts = await getContacts(idSupplier);

            if (!contacts || contacts.length === 0) {
                showSnack(false, '<?= $translations['no_contacts_found'] ?? "no_contacts_found" ?>');
                return;
            }

            populateContactsTable(contacts);
            modal.show();
        }

        function getContacts(idSupplier) {
            return api(`/ajax/material-suppliers/${idSupplier}/contacts`, {
                method: 'GET'
            })
                .then(result => {
                    if (!result.ok) {
                        showSnack(false, result.description);
                        return [];
                    }
                    return result.data;
                })
                .catch(err => {
                    console.error(err);
                    showSnack(false);
                    return [];
                })
        }

        document.querySelectorAll('.btn-archive-order').forEach(btn => {
            btn.addEventListener('click', function () {
                const idOrder = this.getAttribute('data-id-order');
                if (confirm('<?= $translations['archive_order_confirm'] ?? "Are you sure you want to archive this order?" ?>')) {
                    api(`/ajax/material-orders/${idOrder}`, {
                        method: 'PATCH',
                        data: {
                            status: 'ARCHIVED'
                        }
                    })
                        .then(result => {
                            if (!result.ok) {
                                showSnack(false, result.description);
                                return;
                            }
                            showSnack(true, result.description);
                            btn.parentNode.parentNode.remove(); // Remove the order row from the table
                        })
                        .catch(err => {
                            console.error(err);
                            showSnack(false);
                        });
                }
            });
        });

        document.querySelectorAll('.btn-new-order').forEach(btn => {
            btn.addEventListener('click', function () {
                const modal = new bootstrap.Modal(document.getElementById('supplierPickerModal'));
                modal.show();

                document.getElementById('supplierPickerConfirmBtn').onclick = function () {
                    const select = document.getElementById('modal_supplier_select');
                    const idSupplier = select.value;
                    window.location.href = `<?= ROOT ?>/material-suppliers/${idSupplier}/orders/new`;
                }
            });
        })

        function getProforma(idOrder, btn)
        {
            btn.disabled = true;
            btn.innerHTML = '<div class="spinner-border" style="width: 1rem; height: 1rem;" role="status"><span class="visually-hidden"><?=$translations['loading']?></span></div>';

            
            return api(`/ajax/material-orders/${idOrder}/proforma/presigned-url`, {
                method: 'GET'
            })
                .then(result => {
                    if (result.ok && result.data?.url) {
                        // Utwórz tymczasowy link
                        const link = document.createElement('a');
                        link.href = result.data.url;
                        link.setAttribute('download', ''); // Możesz podać nazwę pliku np. 'proforma.pdf'
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);

                        showSnack(true, result.description);
                    } else {
                        showSnack(false, result.description || 'Błąd pobierania pliku');
                    }

                    btn.disabled = false;
                    btn.innerHTML = '<?=$translations['get_proforma'] ?? 'get_proforma'?>';

                })
                .catch(err => {
                    console.error(err);
                    showSnack(false);
                    return [];
                })
        }

        //function sendToIntegratedSupplier(idOrder, btn){
        //    btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> <?php //= $translations['sending'] ?? 'sending' ?>//';
        //    btn.disabled = true;
        //
        //    api(`/ajax/material-orders/${idOrder}/send-to-production`, {
        //        method: 'POST',
        //        data : {
        //            id_order: idOrder,
        //        }
        //    })
        //        .then(result => {
        //
        //            if (!result.ok) {
        //                showSnack(false, result.description);
        //                btn.innerHTML = translations['send_to_production'] ?? 'send_to_production';
        //                btn.disabled = false;
        //            } else{
        //                showSnack(true);
        //                btn.innerHTML = translations['sent'] ?? 'sent';
        //                btn.classList.remove('btn-primary');
        //                btn.classList.add('btn-success');
        //            }
        //
        //        })
        //        .catch(err => {
        //            showSnack(false);
        //        })
        //}

        function populateContactsTable(contacts) {
            const tableBody = document.querySelector('#modal_contact_table tbody');
            tableBody.innerHTML = ''; // Clear existing rows

            contacts.forEach(contact => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${contact.name}</td>
                    <td>${contact.phone}</td>
                    <td>${contact.email}</td>
                    <td>
                        <button
                            class="btn btn-primary float-end"
                            data-id-contact="${contact.id}"
                            type="button"
                            onclick="sendEmail(this)">
                            ${translations['send_email'] ?? 'send_email'}
                        </button>
                    </td>
                `;
                tableBody.appendChild(row);
            });
        }

        function sendEmail(btn){
            const contactForm = document.getElementById('contactForm');
            const idOrder = contactForm.querySelector('input[name="modal_id_order"]').value;

            const data = {
                id_order: idOrder,
                id_contact: btn.getAttribute('data-id-contact')
            }

            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> <?= $translations['sending'] ?? 'sending' ?>';
            btn.disabled = true;

            api(`/ajax/material-orders/${idOrder}/email`, {
                method: 'POST',
                data
            })
                .then(result => {

                    if (!result.ok) {
                        showSnack(false, result.description);
                        btn.innerHTML = translations['send_email'] ?? 'send_email';
                        btn.disabled = false;
                    } else{
                        showSnack(true);
                        btn.innerHTML = translations['email_sent'] ?? 'email_sent';
                        btn.classList.remove('btn-primary');
                        btn.classList.add('btn-success');
                    }

                })
                .catch(err => {
                    console.error(err);
                    showSnack(false);
                    btn.innerHTML = translations['send_email'] ?? 'send_email';
                    btn.disabled = false;
                })
        }

        document.getElementById('contactModal').addEventListener('hidden.bs.modal', function () {
            location.reload();
        });

        async function getSupplementPDF(idOrder) {
            try {
                await downloadPdf(
                    `/ajax/supplement-orders/${idOrder}/document`,
                    {},
                    `supplement_order_${idOrder}.pdf`
                );
            } catch (err) {
                console.error(err);
                showSnack(false, err.message || (translations['pdf_download_error'] ?? 'Failed to download PDF'));
            }
        }

        async function archiveSupplementOrder(idOrder, btn) {
            if (!confirm(translations['archive_supplement_order_confirm'] ?? 'Are you sure you want to archive this reorder?')) return;
            btn.disabled = true;
            try {
                const resp = await api(`/ajax/supplement-orders/${idOrder}/archive`, {
                    method: 'PATCH',
                });
                if (resp.success) {
                    document.getElementById(`supplement-row-${idOrder}`)?.remove();
                    showSnack(true);
                } else {
                    showSnack(false, json.message || (translations['archive_error'] ?? 'Archive error'));
                    btn.disabled = false;
                }
            } catch (err) {
                console.error(err);
                showSnack(false, err.message || (translations['archive_error'] ?? 'Archive error'));
                btn.disabled = false;
            }
        }

        async function getDocument(idOrder) {
            try {
                await downloadPdf(
                    `/ajax/material-orders/${idOrder}/document`,
                    {},
                    `order_${idOrder}.pdf`
                );

            } catch (err) {
                console.error(err);
                showSnack(false, err.message || '<?=$translations['something_went_wrong'] ?? "something_went_wrong" ?>');
            }
        }

    </script>

<?php $this->view("page_components/footer"); ?>