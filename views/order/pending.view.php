<?php
$supplierFulfillmentBadge = function (?string $status) use ($translations): string {
    if (empty($status)) {
        return '<span class="text-muted">' . htmlspecialchars($translations['not_specified'] ?? 'Nieokreslono') . '</span>';
    }

    $classes = [
        'NEW' => 'bg-secondary',
        'ACCEPTED' => 'bg-info',
        'FINALIZED' => 'bg-success',
        'REJECTED' => 'bg-danger',
        'CANCELLED' => 'bg-dark',
    ];
    $labelKey = 'supplier_fulfillment_status_' . strtolower($status);
    $label = $translations[$labelKey] ?? $status;

    return '<span class="badge ' . ($classes[$status] ?? 'bg-secondary') . '">' . htmlspecialchars($label) . '</span>';
};
?>


    <div class="page-heading">
        <h3><?= $translations['order'] ?></h3>
    </div>
    <div class="page-content">
        <div class="section">

            <div class="row">
                <div class="col-12 mb-3"><div class="card fb-card"><div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3"><div><h5 class="mb-1"><?= $translations['manual_open_delivery'] ?></h5><p class="mb-0 text-muted"><?= $translations['manual_open_delivery_card_description'] ?></p></div><a class="btn btn-primary" href="<?= ROOT ?>/material-orders/manual-open-delivery"><?= $translations['manual_open_delivery_open'] ?></a></div></div></div>
                <div class="col-12">
                    <div class="card fb-card">
                        <div class="card-header fb-card-header">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <h4 class="card-title mb-0"><?= $translations['pending_orders'] ?></h4>
                                <button type="button" class="btn btn-primary btn-new-order"><?=$translations['new_order']?></button>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="card-body fb-card-body">
                                <?php if (!empty($warnings)): ?>
                                    <div class="row">
                                        <div class="d-none"></div>
                                        <div class="col-12">
                                            <div class="alert alert-warning text-center"
                                                 role="alert"><?= implode("<br>", $warnings) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($errors)): ?>
                                    <div class="row">
                                        <div class="d-none"></div>
                                        <div class="col-12">
                                            <div class="alert alert-danger text-center"
                                                 role="alert"><?= implode("<br>", $errors) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($messages)): ?>
                                    <div class="row">
                                        <div class="d-none"></div>
                                        <div class="col-12">
                                            <div class="alert alert-success text-center"
                                                 role="alert"><?= implode("<br>", $messages) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <h3 class="mo-section-title"><?=$translations['integrated_suppliers']?></h3>
                                    </div>
                                    <div class="col-12 mt-3">
                                        <div class="table-responsive" tabindex="0"><table class="table table-hover text-sm">
                                            <thead>
                                            <th></th>
                                            <th><?= $translations['supplier_name'] ?></th>
                                            <th><?= $translations['order_date'] ?></th>
                                            <th><?= $translations['expected_delivery_date'] ?></th>
                                            <th><?= $translations['supplier_fulfillment_status'] ?? 'Status dostawcy' ?></th>
                                            <th><?= $translations['planned_delivery_date'] ?? 'Planowana dostawa' ?></th>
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
                                                            <?= htmlspecialchars($order->getSupplierName()) ?>
                                                            <?php if ($group = $order->getGrouped()['delivery'] ?? null): ?>
                                                                <div><?= htmlspecialchars($group['label']) ?></div>
                                                                <small><?= htmlspecialchars($translations['receipt_'.$group['status']]) ?>
                                                                    · <?= (int)$group['received'] ?>/<?= (int)$group['total'] ?></small>
                                                            <?php endif; ?>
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
                                                        <td>
                                                            <?php if ($progress = $order->getErpProgress()): ?>
                                                                <span class="badge <?= $progress === 'READY' ? 'bg-success' : 'bg-info' ?>"><?= htmlspecialchars($translations['erp_progress_' . $progress] ?? $progress, ENT_QUOTES) ?></span>
                                                            <?php endif; ?>
                                                            <?php if (empty($progress) || $order->getSupplierFulfillmentStatus() !== 'NEW'): ?>
                                                                <?= $supplierFulfillmentBadge($order->getSupplierFulfillmentStatus()) ?>
                                                            <?php endif; ?>
                                                            <?php if ($order->hasSupplierFulfillmentChanges()): ?>
                                                                <span class="badge bg-warning text-dark ms-1"><?= $translations['supplier_fulfillment_changed'] ?? 'Zmiany' ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= htmlspecialchars($order->getPlannedDeliveryDate() ?? '—') ?></td>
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
                                                            <button class="btn btn-outline-primary btn-sm" type="button"
                                                                    onclick="openSupplierFulfillment(<?= $order->getId() ?>)">
                                                                <?= $translations['supplier_fulfillment_details'] ?? 'Szczegoly realizacji' ?>
                                                            </button>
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
                                                            <?php if (!$order->getGrouped()): ?>
                                                            <button class="btn btn-outline-danger btn-archive-order" data-id-order="<?= $order->getId() ?>" type="button">
                                                                <?=$translations['archive']?>
                                                            </button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            </tbody>
                                        </table></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <div class="row mt-4">
                <div class="col-12">
                    <div class="card fb-card">
                        <div class="card-header fb-card-header">
                            <h4 class="card-title"><?= $translations['supplement_orders_from_integrated'] ?></h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body fb-card-body">
                                <div class="col-12 mt-3">
                                    <div class="table-responsive" tabindex="0"><table class="table table-hover text-sm">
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
                                    </table></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card fb-card">
                        <div class="card-header fb-card-header">
                            <h4 class="card-title"><?= $translations['pending_orders'] ?></h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body fb-card-body">
                                <?php if (!empty($warnings)): ?>
                                    <div class="row">
                                        <div class="d-none"></div>
                                        <div class="col-12">
                                            <div class="alert alert-warning text-center"
                                                 role="alert"><?= implode("<br>", $warnings) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($errors)): ?>
                                    <div class="row">
                                        <div class="d-none"></div>
                                        <div class="col-12">
                                            <div class="alert alert-danger text-center"
                                                 role="alert"><?= implode("<br>", $errors) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($messages)): ?>
                                    <div class="row">
                                        <div class="d-none"></div>
                                        <div class="col-12">
                                            <div class="alert alert-success text-center"
                                                 role="alert"><?= implode("<br>", $messages) ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <h3 class="mo-section-title"><?=$translations['other_suppliers']?></h3>
                                    </div>
                                    <div class="col-12 mt-3">
                                        <div class="table-responsive" tabindex="0"><table class="table table-hover">
                                            <thead>
                                            <th></th>
                                            <th><?= $translations['supplier_name'] ?></th>
                                            <th><?= $translations['order_date'] ?></th>
                                            <th><?= $translations['expected_delivery_date'] ?></th>
                                            <th><?= $translations['supplier_fulfillment_status'] ?? 'Status dostawcy' ?></th>
                                            <th><?= $translations['planned_delivery_date'] ?? 'Planowana dostawa' ?></th>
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
                                                            <?= htmlspecialchars($order->getSupplierName()) ?>
                                                            <?php if ($group = $order->getGrouped()['delivery'] ?? null): ?>
                                                                <div><?= htmlspecialchars($group['label']) ?></div>
                                                                <small><?= htmlspecialchars($translations['receipt_'.$group['status']]) ?>
                                                                    · <?= (int)$group['received'] ?>/<?= (int)$group['total'] ?></small>
                                                            <?php endif; ?>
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
                                                        <td>
                                                            <?= $supplierFulfillmentBadge($order->getSupplierFulfillmentStatus()) ?>
                                                            <?php if ($order->hasSupplierFulfillmentChanges()): ?>
                                                                <span class="badge bg-warning text-dark ms-1"><?= $translations['supplier_fulfillment_changed'] ?? 'Zmiany' ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= htmlspecialchars($order->getPlannedDeliveryDate() ?? '—') ?></td>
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
                                                            <button class="btn btn-outline-primary" type="button"
                                                                    onclick="openSupplierFulfillment(<?= $order->getId() ?>)">
                                                                <?= $translations['supplier_fulfillment_details'] ?? 'Szczegoly realizacji' ?>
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
                                        </table></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <div class="modal fade" id="supplierFulfillmentModal" tabindex="-1" aria-labelledby="supplierFulfillmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="supplierFulfillmentModalLabel"><?= $translations['supplier_fulfillment_details'] ?? 'Szczegoly realizacji' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="supplierFulfillmentAlert"></div>
                    <div id="supplierFulfillmentLoading" class="text-center py-5 d-none">
                        <div class="spinner-border" role="status"><span class="visually-hidden"><?= $translations['loading'] ?? 'Loading' ?></span></div>
                    </div>
                    <div id="supplierFulfillmentEmpty" class="text-center text-muted py-5 d-none">
                        <?= $translations['supplier_fulfillment_empty'] ?? 'Brak danych realizacji.' ?>
                    </div>
                    <div id="supplierFulfillmentContent" class="d-none">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <h6><?= $translations['status'] ?? 'Status' ?></h6>
                                <dl class="row mb-0" id="supplierFulfillmentStatusList"></dl>
                            </div>
                            <div class="col-md-4">
                                <h6><?= $translations['dates'] ?? 'Daty' ?></h6>
                                <dl class="row mb-0" id="supplierFulfillmentDatesList"></dl>
                            </div>
                            <div class="col-md-4">
                                <h6><?= $translations['transport'] ?? 'Transport' ?></h6>
                                <dl class="row mb-0" id="supplierFulfillmentTransportList"></dl>
                            </div>
                        </div>
                        <div id="supplierFulfillmentReasonWrap" class="alert alert-warning mt-3 d-none"></div>
                        <div class="mt-4">
                            <h6><?= $translations['comparison'] ?? 'Porownanie' ?></h6>
                            <div id="supplierFulfillmentComparison"></div>
                        </div>
                        <div class="mt-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0"><?= $translations['documents'] ?? 'Dokumenty' ?></h6>
                                <button class="btn btn-outline-secondary btn-sm" type="button" onclick="refreshSupplierFulfillment()">
                                    <i class="bi bi-arrow-clockwise"></i> <?= $translations['refresh'] ?? 'Odswiez' ?>
                                </button>
                            </div>
                            <div id="supplierFulfillmentDocuments"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= $translations['close'] ?></button>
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
                                <div class="table-responsive" tabindex="0"><table class="table" id="modal_contact_table">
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
                                </table></div>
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
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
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



    <script type="text/javascript">

        window.translations = <?= json_encode([
            'email_sent' => $translations['email_sent'] ?? 'email_sent',
            'send_email' => $translations['send_email'] ?? 'send_email',
            'archive_supplement_order_confirm' => $translations['archive_supplement_order_confirm'] ?? 'archive_supplement_order_confirm',
            'pdf_download_error' => $translations['pdf_download_error'] ?? 'pdf_download_error',
            'archive_error' => $translations['archive_error'] ?? 'archive_error',
            'supplier_fulfillment_load_error' => $translations['supplier_fulfillment_load_error'] ?? 'Nie udalo sie pobrac realizacji dostawcy.',
            'supplier_fulfillment_no_comparison' => $translations['supplier_fulfillment_no_comparison'] ?? 'Brak porownania udostepnionego przez API.',
            'supplier_fulfillment_no_documents' => $translations['supplier_fulfillment_no_documents'] ?? 'Brak dokumentow widocznych dla sklepu.',
            'download' => $translations['download'] ?? 'Pobierz',
            'not_specified' => $translations['not_specified'] ?? 'Nieokreslono',
            'reason' => $translations['reason'] ?? 'Powod',
            'supplier_fulfillment_status' => $translations['supplier_fulfillment_status'] ?? 'Status dostawcy',
            'logistics_status' => $translations['logistics_status'] ?? 'Status logistyczny',
            'planned_delivery_date' => $translations['planned_delivery_date'] ?? 'Planowana dostawa',
            'accepted_at' => $translations['accepted_at'] ?? 'Zaakceptowano',
            'rejected_at' => $translations['rejected_at'] ?? 'Odrzucono',
            'cancelled_at' => $translations['cancelled_at'] ?? 'Anulowano',
            'finalized_at' => $translations['finalized_at'] ?? 'Sfinalizowano',
            'mode' => $translations['mode'] ?? 'Tryb',
            'transport_type' => $translations['transport_type'] ?? 'Typ transportu',
            'carrier' => $translations['carrier'] ?? 'Przewoznik',
            'carrier_driver' => $translations['carrier_driver'] ?? 'Kierowca',
            'vehicle_registration_number' => $translations['vehicle_registration_number'] ?? 'Nr rejestracyjny pojazdu',
            'places' => $translations['places'] ?? 'Miejsca',
            'countries' => $translations['countries'] ?? 'Kraje',
            'sku' => $translations['sku'] ?? 'SKU',
            'product' => $translations['product'] ?? 'Produkt',
            'ordered_quantity' => $translations['ordered_quantity'] ?? 'Ilosc zamowiona',
            'final_quantity' => $translations['final_quantity'] ?? 'Ilosc finalna',
            'difference' => $translations['difference'] ?? 'Roznica',
            'change_type' => $translations['change_type'] ?? 'Typ zmiany',
            'document_type' => $translations['document_type'] ?? 'Typ dokumentu',
            'document_number' => $translations['document_number'] ?? 'Numer dokumentu',
            'created_at' => $translations['created_at'] ?? 'Utworzono',
            'version' => $translations['version'] ?? 'Wersja',
            'unavailable' => $translations['unavailable'] ?? 'Niedostepne',
        ]) ?>;

        let currentSupplierFulfillmentOrderId = null;

        const supplierFulfillmentStatusLabels = {
            NEW: '<?= $translations['supplier_fulfillment_status_new'] ?? 'NEW' ?>',
            ACCEPTED: '<?= $translations['supplier_fulfillment_status_accepted'] ?? 'ACCEPTED' ?>',
            FINALIZED: '<?= $translations['supplier_fulfillment_status_finalized'] ?? 'FINALIZED' ?>',
            REJECTED: '<?= $translations['supplier_fulfillment_status_rejected'] ?? 'REJECTED' ?>',
            CANCELLED: '<?= $translations['supplier_fulfillment_status_cancelled'] ?? 'CANCELLED' ?>',
        };

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, char => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char]));
        }

        function valueOrDash(value) {
            if (value === null || value === undefined || value === '') return '—';
            if (Array.isArray(value)) return value.filter(Boolean).map(escapeHtml).join(', ') || '—';
            return escapeHtml(value);
        }

        function renderDefinitionList(el, rows) {
            el.innerHTML = rows.map(([label, value]) => `
                <dt class="col-5 text-muted fw-normal">${escapeHtml(label)}</dt>
                <dd class="col-7">${valueOrDash(value)}</dd>
            `).join('');
        }

        async function openSupplierFulfillment(idOrder) {
            currentSupplierFulfillmentOrderId = idOrder;
            const modal = new bootstrap.Modal(document.getElementById('supplierFulfillmentModal'));
            modal.show();
            await loadSupplierFulfillment(idOrder);
        }

        async function refreshSupplierFulfillment() {
            if (currentSupplierFulfillmentOrderId) {
                await loadSupplierFulfillment(currentSupplierFulfillmentOrderId);
            }
        }

        async function loadSupplierFulfillment(idOrder) {
            const loading = document.getElementById('supplierFulfillmentLoading');
            const content = document.getElementById('supplierFulfillmentContent');
            const empty = document.getElementById('supplierFulfillmentEmpty');
            const alert = document.getElementById('supplierFulfillmentAlert');

            loading.classList.remove('d-none');
            content.classList.add('d-none');
            empty.classList.add('d-none');
            alert.innerHTML = '';

            try {
                const result = await api(`/ajax/material-orders/${idOrder}/supplier-fulfillment`, { method: 'GET' });
                if (!result.ok || !result.success) {
                    renderSupplierFulfillmentError(result.status, result.description);
                    return;
                }

                const data = result.data || {};
                if (!Object.keys(data).length) {
                    empty.classList.remove('d-none');
                    return;
                }

                renderSupplierFulfillment(data, idOrder);
                content.classList.remove('d-none');
            } catch (err) {
                console.error(err);
                renderSupplierFulfillmentError(500, err.message);
            } finally {
                loading.classList.add('d-none');
            }
        }

        function renderSupplierFulfillmentError(status, message) {
            const alert = document.getElementById('supplierFulfillmentAlert');
            const labels = {403: 'FORBIDDEN', 404: 'NOT_FOUND'};
            alert.innerHTML = `<div class="alert alert-danger">${escapeHtml(labels[status] || message || translations.supplier_fulfillment_load_error)}</div>`;
        }

        function renderSupplierFulfillment(data, idOrder) {
            const status = data.supplier_fulfillment_status || data.status || null;
            renderDefinitionList(document.getElementById('supplierFulfillmentStatusList'), [
                [translations.supplier_fulfillment_status, supplierFulfillmentStatusLabels[status] || status],
                [translations.logistics_status, data.logistics_status],
                [translations.version, data.version],
            ]);

            const dates = data.dates || {};
            renderDefinitionList(document.getElementById('supplierFulfillmentDatesList'), [
                [translations.accepted_at, dates.accepted_at],
                [translations.rejected_at, dates.rejected_at],
                [translations.cancelled_at, dates.cancelled_at],
                [translations.finalized_at, dates.finalized_at],
                [translations.planned_delivery_date, data.planned_delivery_date],
            ]);

            const transport = data.transport || {};
            renderDefinitionList(document.getElementById('supplierFulfillmentTransportList'), [
                [translations.mode, transport.mode],
                [translations.transport_type, transport.transport_type],
                [translations.carrier, carrierDisplay(transport)],
                [translations.carrier_driver, transport.carrier_driver_name || transport.driver_name],
                [translations.vehicle_registration_number, transport.vehicle_registration_number],
                [translations.places, transport.places || [transport.loading_place, transport.delivery_place].filter(Boolean)],
                [translations.countries, transport.countries || [transport.loading_country, transport.delivery_country].filter(Boolean)],
                [translations.planned_delivery_date, transport.planned_delivery_date || data.planned_delivery_date],
            ]);

            const reasonWrap = document.getElementById('supplierFulfillmentReasonWrap');
            if ((status === 'REJECTED' || status === 'CANCELLED') && data.reason) {
                reasonWrap.classList.remove('d-none');
                reasonWrap.innerHTML = `<strong>${escapeHtml(translations.reason)}:</strong> ${escapeHtml(data.reason)}`;
            } else {
                reasonWrap.classList.add('d-none');
                reasonWrap.innerHTML = '';
            }

            renderSupplierFulfillmentComparison(data.comparison);
            renderSupplierFulfillmentDocuments(data.documents || [], idOrder);
        }

        function firstDefined(...values) {
            return values.find(value => value !== undefined && value !== null && value !== '');
        }

        function carrierDisplay(transport) {
            if (!transport || typeof transport !== 'object') return null;
            if (typeof transport.carrier === 'string') return transport.carrier;
            if (transport.carrier && typeof transport.carrier === 'object') {
                return firstDefined(transport.carrier.name, transport.carrier.label);
            }
            return firstDefined(transport.carrier_name, transport.name);
        }

        function renderSupplierFulfillmentComparison(comparison) {
            const el = document.getElementById('supplierFulfillmentComparison');
            const rows = Array.isArray(comparison) ? comparison : (comparison?.items || comparison?.rows || []);
            if (!rows.length) {
                el.innerHTML = `<div class="text-muted">${escapeHtml(translations.supplier_fulfillment_no_comparison)}</div>`;
                return;
            }

            el.innerHTML = `<div class="table-responsive"><table class="table table-sm table-hover">
                <thead><tr>
                    <th>${escapeHtml(translations.sku)}</th>
                    <th>${escapeHtml(translations.product)}</th>
                    <th>${escapeHtml(translations.ordered_quantity)}</th>
                    <th>${escapeHtml(translations.final_quantity)}</th>
                    <th>${escapeHtml(translations.difference)}</th>
                    <th>${escapeHtml(translations.change_type)}</th>
                    <th>${escapeHtml(translations.reason)}</th>
                </tr></thead>
                <tbody>${rows.map(row => `
                    <tr>
                        <td>${valueOrDash(firstDefined(row.sku, row.supplier_sku))}</td>
                        <td>${valueOrDash(firstDefined(row.name, row.product, row.product_name, row.material_name, row.label))}</td>
                        <td>${valueOrDash(firstDefined(row.ordered_pack_quantity, row.ordered_quantity, row.ordered))}</td>
                        <td>${valueOrDash(firstDefined(row.final_pack_quantity, row.final_quantity, row.final))}</td>
                        <td>${valueOrDash(row.difference)}</td>
                        <td>${valueOrDash(row.change_type)}</td>
                        <td>${valueOrDash(firstDefined(row.reason, row.change_reason))}</td>
                    </tr>
                `).join('')}</tbody>
            </table></div>`;
        }

        function renderSupplierFulfillmentDocuments(documents, idOrder) {
            const el = document.getElementById('supplierFulfillmentDocuments');
            if (!documents.length) {
                el.innerHTML = `<div class="text-muted">${escapeHtml(translations.supplier_fulfillment_no_documents)}</div>`;
                return;
            }

            el.innerHTML = `<div class="table-responsive"><table class="table table-sm table-hover">
                <thead><tr>
                    <th>${escapeHtml(translations.document_type)}</th>
                    <th>${escapeHtml(translations.document_number)}</th>
                    <th>${escapeHtml(translations.status)}</th>
                    <th>${escapeHtml(translations.version)}</th>
                    <th>${escapeHtml(translations.created_at)}</th>
                    <th></th>
                </tr></thead>
                <tbody>${documents.map(doc => `
                    <tr>
                        <td>${valueOrDash(doc.document_type)}</td>
                        <td>${valueOrDash(doc.document_number)}</td>
                        <td>${valueOrDash(doc.status)}</td>
                        <td>${valueOrDash(doc.data_version)}</td>
                        <td>${valueOrDash(doc.created_at)}</td>
                        <td>${doc.download_available ? `<button class="btn btn-outline-info btn-sm" type="button" onclick="downloadSupplierFulfillmentDocument(${idOrder}, ${Number(doc.id)})">${escapeHtml(translations.download)}</button>` : `<span class="text-muted">${escapeHtml(translations.unavailable)}</span>`}</td>
                    </tr>
                `).join('')}</tbody>
            </table></div>`;
        }

        async function downloadSupplierFulfillmentDocument(idOrder, documentId) {
            await downloadPdf(
                `/ajax/material-orders/${idOrder}/supplier-fulfillment/documents/${documentId}`,
                {},
                `material_order_${idOrder}_document_${documentId}.pdf`
            );
        }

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
