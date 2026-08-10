<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?= $translations['deferrals'] ?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if ($action == "pending"): ?>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="icon dripicons-warning me-2"></i><?= implode("<br>", $errors) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($messages)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="icon dripicons-checkmark me-2"></i><?= implode("<br>", $messages) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

            <!-- Karty statystyk klientów -->
        <?php if (!empty($clients)): ?>
            <div class="row mb-4" id="stats_row">
                <div class="col-sm-6 col-lg-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="rounded-circle bg-light-primary d-flex align-items-center justify-content-center"
                                 style="width:48px;height:48px;min-width:48px">
                                <i class="icon dripicons-user-group text-primary" style="font-size:1.4rem"></i>
                            </div>
                            <div>
                                <div class="text-muted small"><?= $translations['b2b_client'] ?? 'Klienci B2B' ?></div>
                                <div class="fw-bold fs-5"><?= count($clients) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="rounded-circle bg-light-warning d-flex align-items-center justify-content-center"
                                 style="width:48px;height:48px;min-width:48px">
                                <i class="icon dripicons-document text-warning" style="font-size:1.4rem"></i>
                            </div>
                            <div>
                                <div class="text-muted small"><?= $translations['deferral_payments'] ?? 'Odroczone płatności' ?></div>
                                <div class="fw-bold fs-5" id="stat_tickets_count">—</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="rounded-circle bg-light-success d-flex align-items-center justify-content-center"
                                 style="width:48px;height:48px;min-width:48px">
                                <i class="icon dripicons-wallet text-success" style="font-size:1.4rem"></i>
                            </div>
                            <div>
                                <div class="text-muted small"><?= $translations['total'] ?? 'Łączna wartość' ?></div>
                                <div class="fw-bold fs-5" id="stat_total_value">—</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="rounded-circle bg-light-info d-flex align-items-center justify-content-center"
                                 style="width:48px;height:48px;min-width:48px">
                                <i class="icon dripicons-tag text-info" style="font-size:1.4rem"></i>
                            </div>
                            <div>
                                <div class="text-muted small"><?= $translations['selected'] ?? 'Zaznaczono' ?></div>
                                <div class="fw-bold fs-5" id="stat_selected_value">0€</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

            <!-- Główna karta -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="icon dripicons-document-new text-primary" style="font-size:1.3rem"></i>
                        <h5 class="mb-0 fw-semibold"><?= $translations['deferral_payments'] ?></h5>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= ROOT ?>/invoices/generated"
                           class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
                            <i class="icon dripicons-list"></i>
                            <?= $translations['generated_invoices'] ?? 'Przegląd faktur' ?>
                        </a>
                        <div class="spinner-border spinner-border-sm text-primary" style="display:none" role="status"
                             id="loading_spinner">
                            <span class="visually-hidden"><?= $translations['loading'] ?></span>
                        </div>
                        <span class="badge bg-light text-dark border badge-clickable-profile" id="badge_client_name"
                              style="display:none;cursor:pointer;text-decoration:underline dotted;text-underline-offset:3px"
                              role="button"
                              data-bs-toggle="tooltip" data-bs-placement="bottom"
                              title="<?= $translations['view_client_profile'] ?? 'Pokaż profil klienta' ?>"></span>
                    </div>
                </div>
                <div class="card-body p-4">

                    <!-- Wiersz: Klient + Ustawienia faktury -->
                    <div class="row g-4 mb-4">
                        <div class="col-lg-5">
                            <label class="form-label fw-semibold text-uppercase small text-muted" for="b2b_client">
                                <i class="icon dripicons-user me-1"></i><?= $translations['b2b_client'] ?>
                            </label>
                            <select class="form-select form-select-lg" id="b2b_client" onchange="onClientChange(this)">
                                <option value="-1"><?= $translations['select'] ?></option>
                                <?php if (!empty($clients)): ?>
                                    <?php foreach ($clients as $client): ?>
                                        <option value="<?= $client->getId() ?>"
                                                data-personal-discount="<?= $client->getPersonalDiscountPercent() ?>"
                                                data-payment-terms="<?= $client->getPaymentTerms() ?>"><?= $client->getAbsoluteName() ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label fw-semibold text-uppercase small text-muted"
                                   for="established_date">
                                <i class="icon dripicons-calendar me-1"></i><?= $translations['established_date'] ?>
                            </label>
                            <input type="date" class="form-control form-control-lg" name="date" id="established_date"
                                   value="<?php echo date('Y-m-d'); ?>" onchange="hideDeferralInvoiceMonthWarning()">
                        </div>
                        <div class="col-lg-2">
                            <label class="form-label fw-semibold text-uppercase small text-muted" for="term_payment">
                                <i class="icon dripicons-clock me-1"></i><?= $translations['payment_term'] ?>
                            </label>
                            <div class="input-group input-group-lg">
                                <input type="number" class="form-control" id="term_payment" value="14" min="1">
                                <span class="input-group-text text-muted small"><?= $translations['days'] ?? 'dni' ?></span>
                            </div>
                        </div>
                        <div class="col-lg-2 d-flex align-items-end">
                            <button class="btn btn-success btn-lg w-100 d-flex align-items-center justify-content-center gap-2"
                                    type="button" id="gen_invoice_btn" onclick="genInvoice(this)" disabled>
                                <i class="icon dripicons-document-new"></i>
                                <span><?= $translations['generate'] ?></span>
                            </button>
                        </div>
                    </div>

                    <div id="deferral_invoice_month_warning" class="alert alert-warning d-none" role="alert">
                        <div class="d-flex align-items-start gap-2">
                            <i class="icon dripicons-warning mt-1"></i>
                            <div class="w-100">
                                <div class="fw-semibold mb-1"><?= $translations['invoice_month_mismatch_title'] ?></div>
                                <div class="small mb-3">
                                    <?= $translations['invoice_month_mismatch_message'] ?>
                                </div>
                                <div id="deferral_invoice_month_warning_details" class="small mb-3"></div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="confirm_deferral_invoice_month_warning"
                                           onchange="toggleDeferralInvoiceMonthConfirmButton()">
                                    <label class="form-check-label" for="confirm_deferral_invoice_month_warning">
                                        <?= $translations['invoice_month_mismatch_confirm'] ?>
                                    </label>
                                </div>
                                <button class="btn btn-warning" type="button" id="confirm_generate_deferral_invoice_btn"
                                        disabled onclick="confirmPendingDeferralInvoiceGeneration()">
                                    <?= $translations['confirm_and_generate'] ?>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Alert PO# -->
                    <div id="po_hash_info_alert" class="alert alert-info d-none align-items-center gap-2 mb-3">
                        <i class="icon dripicons-information flex-shrink-0"></i>
                        <span id="po_hash_info_text"></span>
                    </div>

                    <!-- Tabela transakcji -->
                    <div id="tickets_section" style="display:none">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-semibold text-muted text-uppercase small">
                                <i class="icon dripicons-list me-1"></i><?= $translations['ticket_key'] ?? 'Transakcje' ?>
                            </h6>
                            <div class="d-flex align-items-center gap-2">
                                <span class="text-muted small" id="selection_summary"></span>
                                <button class="btn btn-outline-secondary btn-sm" onclick="clearSelection()"
                                        id="clear_selection_btn" style="display:none">
                                    <i class="icon dripicons-cross me-1"></i><?= $translations['clear'] ?? 'Wyczyść' ?>
                                </button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                <tr>
                                    <th style="width:40px">
                                        <input type="checkbox" class="form-check-input" id="selectAll"
                                               onclick="toggleSelectAll(this, 'deferral_ticket_invoice_b2b')">
                                    </th>
                                    <th><?= $translations['ticket_key'] ?></th>
                                    <th><?= $translations['total_amount_without_discount'] ?></th>
                                    <th><?= $translations['after_discount'] ?></th>
                                    <th><?= $translations['transaction_date'] ?></th>
                                    <th><?= $translations['po_number'] ?></th>
                                    <th class="text-center" style="width:40px"></th>
                                    <th style="width:130px"></th>
                                    <th style="width:46px"></th>
                                    <th><?= $translations['remark'] ?></th>
                                </tr>
                                </thead>
                                <tbody id="deferral_ticket_invoice_b2b"></tbody>
                            </table>
                        </div>

                        <!-- Podsumowanie zaznaczonych -->
                        <div id="selection_footer" class="mt-3 p-3 rounded border bg-light" style="display:none">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center gap-3">
                                        <div>
                                            <div class="text-muted small"><?= $translations['selected'] ?? 'Zaznaczono' ?></div>
                                            <div class="fw-bold" id="footer_count">
                                                0 <?= $translations['items'] ?? 'pozycji' ?></div>
                                        </div>
                                        <div class="vr"></div>
                                        <div>
                                            <div class="text-muted small"><?= $translations['total'] ?? 'Wartość' ?></div>
                                            <div class="fw-bold text-success fs-5" id="footer_total">0€</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 text-md-end mt-2 mt-md-0" id="discount_section_footer">
                                    <div class="d-flex align-items-center gap-2 justify-content-md-end flex-wrap">
                                        <div class="form-check mb-0">
                                            <input type="checkbox" class="form-check-input me-1 type-chck"
                                                   name="include_personal_discount" id="include_personal_discount"
                                                   checked value="1" onchange="recalcSelection()">
                                            <label class="form-check-label small" for="include_personal_discount">
                                                <?= $translations['include_personal_discount_ask'] ?>
                                            </label>
                                        </div>
                                        <span class="badge bg-primary px-3 py-2" id="personal_discount_badge">0%</span>
                                        <input type="hidden" id="personal_discount_display" value="0%">
                                        <i class="icon dripicons-information text-muted"
                                           data-bs-toggle="tooltip"
                                           data-bs-placement="top"
                                           title="<?= $translations['personal_discount_information'] ?>"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pusty stan -->
                    <div id="empty_state" class="text-center py-5">
                        <i class="icon dripicons-user text-muted" style="font-size:3rem;opacity:.3"></i>
                        <p class="text-muted mt-3"><?= $translations['select_b2b_client'] ?? 'Wybierz klienta B2B, aby wyświetlić transakcje' ?></p>
                    </div>

                    <!-- Brak transakcji -->
                    <div id="no_tickets_state" class="text-center py-5" style="display:none">
                        <i class="icon dripicons-document text-muted" style="font-size:3rem;opacity:.3"></i>
                        <p class="text-muted mt-3"><?= $translations['no_pending_deferrals'] ?? 'Brak transakcji oczekujących na fakturę' ?></p>
                    </div>

                </div>
            </div>

            <div class="modal fade text-left w-100" id="grant_discount_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-lg"
                     role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12">
                                    <input type="hidden" id="id_selected_transaction">
                                    <table class="table text-sm">
                                        <thead>
                                        <td style="width: 15%"><?= $translations['product'] ?></td>
                                        <td style="width: 15%"><?= $translations['single_price'] ?></td>
                                        <td style="width: 15%"><?= $translations['quantity'] ?></td>
                                        <td style="width: 15%"><?= $translations['total'] ?></td>
                                        <td style="width: 10%"><?= $translations['personal_discount'] ?></td>
                                        <td style="width: 10%"><?= $translations['personalized_discount'] ?></td>
                                        <td style="width: 15%"><?= $translations['after_discount'] ?></td>
                                        <td style="width: 15%"></td>
                                        </thead>
                                        <tbody id="ticket_product_tbody">
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal: zniżka na cały paragon -->
            <div class="modal fade" id="bulk_discount_modal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="icon dripicons-tag me-2 text-warning"></i>
                                <?= $translations['grant_receipt_discount'] ?>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="bulk_discount_transaction_id">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    <?= $translations['discount_rate_percent'] ?>
                                </label>
                                <div class="input-group">
                                    <input type="number" class="form-control form-control-lg" id="bulk_discount_percent"
                                           min="0" max="100" step="0.01"
                                           placeholder="<?= $translations['eg_10'] ?>"
                                           oninput="updateBulkDiscountPreview()">
                                    <span class="input-group-text fw-bold">%</span>
                                </div>
                                <small class="text-muted mt-1 d-block">
                                    <i class="icon dripicons-information me-1"></i>
                                    <?= $translations['receipt_discount_info'] ?>
                                </small>
                            </div>
                            <div id="bulk_discount_preview" style="display:none"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary"
                                    data-bs-dismiss="modal"><?= $translations['cancel'] ?></button>
                            <button type="button" class="btn btn-warning" onclick="applyBulkDiscount()">
                                <i class="icon dripicons-checkmark me-1"></i>
                                <?= $translations['apply_discount'] ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade text-left w-100" id="transaction_remark_modal" tabindex="-1" role="dialog"
                 aria-labelledby="myModalLabel1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                                    aria-label="Close">
                                <i data-feather="x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <input type="hidden" id="id_transaction">
                                <div class="col-1"></div>
                                <div class="col-10">
                                    <label class="form-label" for="transaction_remark">
                                        <?= $translations['remark'] ?>
                                    </label>
                                    <textarea class="form-control" id="transaction_remark"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-success float-end"
                                    onclick="saveTransactionRemark()"><?= $translations['save'] ?></button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bx bx-x d-block d-sm-none"></i>
                                <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal: edycja PO# -->
            <div class="modal fade" id="edit_po_hash_modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i
                                        class="icon dripicons-tag me-2"></i><?= $translations['edit_po_number'] ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label fw-semibold"><?= $translations['po_number'] ?></label>
                            <input type="text"
                                   class="form-control"
                                   id="deferral_po_hash_input"
                                   placeholder="<?= $translations['enter_po_number'] ?>"
                                   maxlength="100">
                            <small class="text-muted mt-1 d-block"><?= $translations['leave_empty_to_remove_po'] ?></small>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary"
                                    data-bs-dismiss="modal"><?= $translations['cancel'] ?></button>
                            <button type="button" class="btn btn-primary" id="save_po_hash_btn">
                                <i class="icon dripicons-checkmark"></i> <?= $translations['save'] ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal: profil klienta B2B -->
            <div class="modal fade" id="client_profile_modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content">
                        <div class="modal-header bg-light">
                            <h5 class="modal-title">
                                <i class="icon dripicons-user me-2 text-primary"></i>
                                <span id="client_profile_modal_title"><?= $translations['client_profile'] ?? 'Profil klienta' ?></span>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body" id="client_profile_modal_body">
                            <!-- Skeleton loading -->
                            <div id="client_profile_loading">
                                <div class="d-flex flex-column gap-3">
                                    <div class="placeholder-glow">
                                        <span class="placeholder col-4"></span>
                                    </div>
                                    <div class="placeholder-glow">
                                        <span class="placeholder col-6"></span>
                                        <span class="placeholder col-8"></span>
                                    </div>
                                </div>
                            </div>
                            <!-- Dane klienta -->
                            <div id="client_profile_content" style="display:none">
                                <!-- Dane kontaktowe i adresowe -->
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-body">
                                        <h6 class="text-uppercase text-muted small fw-bold mb-3">
                                            <i class="icon dripicons-phone me-1"></i>
                                            <?= $translations['contact_info'] ?? 'Dane kontaktowe' ?>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <small class="text-muted d-block"><?= $translations['email'] ?? 'Email' ?></small>
                                                <span id="profile_email" class="fw-semibold">—</span>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block"><?= $translations['phone'] ?? 'Telefon' ?></small>
                                                <span id="profile_phone" class="fw-semibold">—</span>
                                            </div>
                                            <div class="col-12">
                                                <small class="text-muted d-block"><?= $translations['address'] ?? 'Adres' ?></small>
                                                <span id="profile_address" class="fw-semibold">—</span>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block"><?= $translations['tax_number'] ?? 'NIP/VAT' ?></small>
                                                <span id="profile_tax_number" class="fw-semibold">—</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Profil i warunki handlowe -->
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <div class="card border-0 shadow-sm h-100">
                                            <div class="card-body">
                                                <h6 class="text-uppercase text-muted small fw-bold mb-3">
                                                    <i class="icon dripicons-briefcase me-1"></i>
                                                    <?= $translations['profile_info'] ?? 'Profil klienta' ?>
                                                </h6>
                                                <div class="d-flex flex-column gap-2">
                                                    <div>
                                                        <small class="text-muted d-block"><?= $translations['score'] ?? 'Scoring' ?></small>
                                                        <span id="profile_score" class="fw-semibold">—</span>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted d-block"><?= $translations['client_type'] ?? 'Typ klienta' ?></small>
                                                        <span id="profile_client_type" class="fw-semibold">—</span>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted d-block"><?= $translations['service_mode'] ?? 'Tryb obsługi' ?></small>
                                                        <span id="profile_service_mode" class="fw-semibold">—</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card border-0 shadow-sm h-100">
                                            <div class="card-body">
                                                <h6 class="text-uppercase text-muted small fw-bold mb-3">
                                                    <i class="icon dripicons-document me-1"></i>
                                                    <?= $translations['payment_conditions'] ?? 'Warunki handlowe' ?>
                                                </h6>
                                                <div class="d-flex flex-column gap-2">
                                                    <div>
                                                        <small class="text-muted d-block"><?= $translations['payment_terms'] ?? 'Termin płatności' ?></small>
                                                        <span id="profile_payment_terms" class="fw-semibold">—</span>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted d-block"><?= $translations['personal_discount'] ?? 'Rabat indywidualny' ?></small>
                                                        <span id="profile_discount" class="fw-semibold">—</span>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted d-block"><?= $translations['can_deferral'] ?? 'Odroczenie płatności' ?></small>
                                                        <span id="profile_can_deferral" class="fw-semibold">—</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Statystyki zamówień -->
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-body">
                                        <h6 class="text-uppercase text-muted small fw-bold mb-3">
                                            <i class="icon dripicons-graph-bar me-1"></i>
                                            <?= $translations['order_statistics'] ?? 'Statystyki zamówień (12M)' ?>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-3 col-6">
                                                <small class="text-muted d-block"><?= $translations['orders_12m'] ?? 'Liczba zamówień' ?></small>
                                                <span id="profile_orders_12m" class="fw-bold text-primary fs-5">—</span>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <small class="text-muted d-block"><?= $translations['ca_12m'] ?? 'Obrót' ?></small>
                                                <span id="profile_ca_12m" class="fw-bold text-success fs-5">—</span>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <small class="text-muted d-block"><?= $translations['avg_ticket'] ?? 'Średni koszyk' ?></small>
                                                <span id="profile_avg_ticket" class="fw-semibold">—</span>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <small class="text-muted d-block"><?= $translations['recurrence_cycle'] ?? 'Cykl zakupowy' ?></small>
                                                <span id="profile_recurrence" class="fw-semibold">—</span>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block"><?= $translations['first_order'] ?? 'Pierwsze zamówienie' ?></small>
                                                <span id="profile_first_order" class="fw-semibold">—</span>
                                            </div>
                                            <div class="col-md-6">
                                                <small class="text-muted d-block"><?= $translations['last_order'] ?? 'Ostatnie zamówienie' ?></small>
                                                <span id="profile_last_order" class="fw-semibold">—</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Informacje kredytowe -->
                                <div class="card border-0 shadow-sm">
                                    <div class="card-body">
                                        <h6 class="text-uppercase text-muted small fw-bold mb-3">
                                            <i class="icon dripicons-wallet me-1"></i>
                                            <?= $translations['credit_info'] ?? 'Informacje kredytowe' ?>
                                        </h6>
                                        <div id="profile_credit_section">
                                            <div class="text-muted small fst-italic"><?= $translations['no_credit'] ?? 'Brak limitu kredytowego' ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Error state -->
                            <div id="client_profile_error" style="display:none">
                                <div class="alert alert-danger d-flex align-items-center gap-2">
                                    <i class="icon dripicons-warning"></i>
                                    <span id="client_profile_error_message"></span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="icon dripicons-cross me-1"></i>
                                <?= $translations['close'] ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <script src="<?= ROOT ?>/assets/js/bootstrap.bundle.min.js"></script>

            <script type="text/javascript">

                const transaction_remark_modal = new bootstrap.Modal(document.getElementById("transaction_remark_modal"), {});

                const grant_discount_modal = new bootstrap.Modal(document.getElementById("grant_discount_modal"), {});
                const bulk_discount_modal = new bootstrap.Modal(document.getElementById("bulk_discount_modal"), {});
                let bulkDiscountProducts = [];
                const productDetails = {};

                // Modal profilu klienta B2B
                const client_profile_modal = new bootstrap.Modal(document.getElementById("client_profile_modal"), {});

                // Słowniki dla profilu klienta
                const CLIENT_TYPE_MAP = {
                    'standard': '<?= $translations['type_standard'] ?? 'Standard' ?>',
                    'vip': '<?= $translations['type_vip'] ?? 'VIP' ?>',
                    'wholesale': '<?= $translations['type_wholesale'] ?? 'Hurtowy' ?>',
                    'restaurant': '<?= $translations['type_restaurant'] ?? 'Restauracja' ?>',
                    'hotel': '<?= $translations['type_hotel'] ?? 'Hotel' ?>',
                    'other': '<?= $translations['type_other'] ?? 'Inny' ?>'
                };

                const SERVICE_MODE_MAP = {
                    'pickup': '<?= $translations['mode_pickup'] ?? 'Odbiór osobisty' ?>',
                    'delivery': '<?= $translations['mode_delivery'] ?? 'Dostawa' ?>',
                    'both': '<?= $translations['mode_both'] ?? 'Oba' ?>'
                };

                const SCORE_MAP = {
                    'A': '<span class="badge bg-success">A</span>',
                    'B': '<span class="badge bg-primary">B</span>',
                    'C': '<span class="badge bg-warning">C</span>',
                    'D': '<span class="badge bg-danger">D</span>'
                };

                // Event listener na kliknięcie badge z nazwą klienta
                document.addEventListener(`DOMContentLoaded`, function() {
                    const badge = document.getElementById(`badge_client_name`);
                    if (badge) {
                        badge.addEventListener(`click`, function() {
                            const clientSelect = document.getElementById(`b2b_client`);
                            const clientId = clientSelect ? clientSelect.value : null;
                            
                            if (clientId && clientId !== `-1` && clientId != -1) {
                                showClientProfile(clientId);
                            }
                        });
                    }
                });

                /**
                 * Wyświetla modal z profilem klienta B2B
                 */
                async function showClientProfile(clientId) {
                    // Pobierz nazwę klienta z selecta
                    const clientSelect = document.getElementById(`b2b_client`);
                    const selectedOption = clientSelect ? clientSelect.options[clientSelect.selectedIndex] : null;
                    const clientName = selectedOption ? selectedOption.textContent.trim() : `Klient #` + clientId;

                    // Ustaw tytuł modala
                    document.getElementById(`client_profile_modal_title`).textContent = clientName;

                    // Pokaż modal ze stanem loading
                    document.getElementById(`client_profile_loading`).style.display = `block`;
                    document.getElementById(`client_profile_content`).style.display = `none`;
                    document.getElementById(`client_profile_error`).style.display = `none`;

                    client_profile_modal.show();

                    try {
                        // Pobierz dane profilu z API
                        const response = await api(`/ajax/b2b/clients/${clientId}`, {
                            method: `GET`
                        });

                        if (!response.success || !response.data) {
                            throw new Error(response.message || `<?= $translations['error_loading_profile'] ?? 'Błąd podczas ładowania profilu klienta' ?>`);
                        }

                        // Wypełnij dane w modalu - przekaż cały obiekt klienta
                        renderClientProfile(response.data);

                        // Pokaż zawartość
                        document.getElementById(`client_profile_loading`).style.display = `none`;
                        document.getElementById(`client_profile_content`).style.display = `block`;

                    } catch (error) {
                        console.error(`Error loading client profile:`, error);

                        // Pokaż błąd
                        document.getElementById(`client_profile_loading`).style.display = `none`;
                        document.getElementById(`client_profile_error`).style.display = `block`;
                        document.getElementById(`client_profile_error_message`).textContent =
                            error.message || `<?= $translations['error_loading_profile'] ?? 'Błąd podczas ładowania profilu klienta' ?>`;
                    }
                }

                /**
                 * Renderuje dane profilu klienta w modalu
                 */
                function renderClientProfile(client) {
                    // Dane kontaktowe
                    document.getElementById(`profile_email`).textContent = client.email || `—`;
                    document.getElementById(`profile_phone`).textContent = client.phone || `—`;

                    // Adres
                    const addressParts = [];
                    if (client.street || client.street_number) {
                        addressParts.push([client.street, client.street_number].filter(Boolean).join(` `));
                    }
                    if (client.zip || client.city) {
                        addressParts.push([client.zip, client.city].filter(Boolean).join(` `));
                    }
                    document.getElementById(`profile_address`).textContent = addressParts.join(`, `) || `—`;

                    document.getElementById(`profile_tax_number`).textContent = client.tax_number || `—`;

                    // Profil klienta
                    const profile = client.profile || {};
                    
                    // Score
                    const score = profile.score ? SCORE_MAP[profile.score] || profile.score : `—`;
                    document.getElementById(`profile_score`).innerHTML = score;

                    // Typ klienta
                    const clientType = profile.client_type ? CLIENT_TYPE_MAP[profile.client_type] || profile.client_type : `—`;
                    document.getElementById(`profile_client_type`).innerHTML = clientType;

                    // Tryb obsługi
                    const serviceMode = profile.service_mode ? SERVICE_MODE_MAP[profile.service_mode] || profile.service_mode : `—`;
                    document.getElementById(`profile_service_mode`).innerHTML = serviceMode;

                    // Warunki handlowe
                    const paymentTerms = client.payment_terms > 0
                        ? client.payment_terms + ` <?= $translations['days'] ?? 'dni' ?>`
                        : `—`;
                    document.getElementById(`profile_payment_terms`).textContent = paymentTerms;

                    const discount = client.personal_discount_percent > 0 
                        ? client.personal_discount_percent + `%`
                        : `<?= $translations['no_discount'] ?? 'Brak' ?>`;
                    document.getElementById(`profile_discount`).textContent = discount;

                    const canDeferral = client.can_deferral
                        ? `<span class="badge bg-success"><i class="icon dripicons-checkmark me-1"></i><?= $translations['yes'] ?? 'Tak' ?></span>`
                        : `<span class="badge bg-secondary"><i class="icon dripicons-cross me-1"></i><?= $translations['no'] ?? 'Nie' ?></span>`;
                    document.getElementById(`profile_can_deferral`).innerHTML = canDeferral;

                    // Statystyki zamówień
                    document.getElementById(`profile_orders_12m`).textContent = client.orders_12m || `0`;

                    const ca12m = client.ca_12m ? parseFloat(client.ca_12m).toFixed(2) + `€` : `0€`;
                    document.getElementById(`profile_ca_12m`).textContent = ca12m;

                    const avgTicket = client.avg_ticket ? parseFloat(client.avg_ticket).toFixed(2) + `€` : `—`;
                    document.getElementById(`profile_avg_ticket`).textContent = avgTicket;

                    // Cykl zakupowy (recurrence)
                    const recurrence = client.recurrence || {};
                    let recurrenceText = `—`;
                    if (recurrence.status === `active` && recurrence.median_days) {
                        recurrenceText = `~` + recurrence.median_days + ` <?= $translations['days'] ?? 'dni' ?>`;
                    } else if (recurrence.status === `inactif`) {
                        recurrenceText = `<span class="badge bg-warning text-dark"><?= $translations['inactive'] ?? 'Nieaktywny' ?></span>`;
                    }
                    document.getElementById(`profile_recurrence`).innerHTML = recurrenceText;

                    // Daty zamówień
                    if (client.first_order_at) {
                        const firstOrderDate = new Date(client.first_order_at).toLocaleDateString(`pl-PL`, {
                            day: `2-digit`,
                            month: `2-digit`,
                            year: `numeric`
                        });
                        document.getElementById(`profile_first_order`).textContent = firstOrderDate;
                    } else {
                        document.getElementById(`profile_first_order`).textContent = `—`;
                    }

                    if (client.last_order_at) {
                        const lastOrderDate = new Date(client.last_order_at).toLocaleDateString(`pl-PL`, {
                            day: `2-digit`,
                            month: `2-digit`,
                            year: `numeric`
                        });
                        const daysSince = recurrence.days_since_last || 0;
                        document.getElementById(`profile_last_order`).innerHTML =
                            lastOrderDate + ` <span class="text-muted small">(` + daysSince + ` <?= $translations['days_ago'] ?? 'dni temu' ?>)</span>`;
                    } else {
                        document.getElementById(`profile_last_order`).textContent = `—`;
                    }

                    // Sekcja kredytowa - używamy obiektu credit, nie profile
                    const creditSection = document.getElementById(`profile_credit_section`);
                    const credit = client.credit || {};
                    
                    if (credit.enabled && credit.limit) {
                        const creditLimit = parseFloat(credit.limit).toFixed(2);
                        const creditUsed = credit.used ? parseFloat(credit.used).toFixed(2) : `0.00`;
                        const creditAvailable = credit.available ? parseFloat(credit.available).toFixed(2) : creditLimit;
                        const percentUsed = credit.percent_used || 0;
                        
                        // Określ kolor i alert
                        let badgeClass = `bg-success`;
                        let alertHtml = ``;

                        if (credit.alert === `danger`) {
                            badgeClass = `bg-danger`;
                            alertHtml = `<div class="alert alert-danger mb-2 py-2"><i class="icon dripicons-warning me-1"></i><?= $translations['credit_alert_danger'] ?? 'Ostrzeżenie: limit kredytowy przekroczony!' ?></div>`;
                        } else if (credit.alert === `warning`) {
                            badgeClass = `bg-warning text-dark`;
                            alertHtml = `<div class="alert alert-warning mb-2 py-2"><i class="icon dripicons-information me-1"></i><?= $translations['credit_alert_warning'] ?? 'Uwaga: wysoki poziom wykorzystania limitu' ?></div>`;
                        } else if (credit.alert === `medium`) {
                            badgeClass = `bg-info`;
                        }
                        
                        creditSection.innerHTML = `
                            ${alertHtml}
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <small class="text-muted d-block"><?= $translations['credit_limit'] ?? 'Limit kredytowy' ?></small>
                                    <span class="fw-bold text-primary fs-5">${creditLimit}€</span>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted d-block"><?= $translations['credit_used'] ?? 'Wykorzystano' ?></small>
                                    <span class="fw-bold">${creditUsed}€</span>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted d-block"><?= $translations['credit_available'] ?? 'Dostępne' ?></small>
                                    <span class="fw-bold text-success">${creditAvailable}€</span>
                                </div>
                                <div class="col-12">
                                    <small class="text-muted d-block mb-1"><?= $translations['credit_usage'] ?? 'Poziom wykorzystania' ?></small>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar ${badgeClass}" role="progressbar" 
                                             style="width: ${Math.min(percentUsed, 100)}%"
                                             aria-valuenow="${percentUsed}" aria-valuemin="0" aria-valuemax="100">
                                            ${Math.round(percentUsed)}%
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    } else {
                        creditSection.innerHTML = `
                            <div class="text-muted small fst-italic">
                                <i class="icon dripicons-information me-1"></i>
                                <?= $translations['no_credit'] ?? 'Brak limitu kredytowego' ?>
                            </div>
                        `;
                    }
                }

                // Śledzenie wybranego PO# dla walidacji
                let selectedPoHash = null;
                let pendingDeferralInvoiceGeneration = null;

                function toggleSelectAll(chck, tbody_id) {
                    hideDeferralInvoiceMonthWarning();

                    const rows = document.getElementById(tbody_id).rows;

                    for (let i = 0; i < rows.length; i++) {
                        let input_checkbox = rows[i].cells[0].querySelector('input[type=checkbox]');
                        if (!input_checkbox.disabled) {
                            input_checkbox.checked = chck.checked;
                            if (chck.checked) {
                                handleCheckboxChange(input_checkbox);
                            }
                        }
                    }

                    if (!chck.checked) {
                        resetPoHashSelection();
                    }

                    updateSelectionStats();
                }

                function canSelectTransaction(poHash) {
                    // Jesli nic jeszcze nie zaznaczono - mozna zaznaczyc cokolwiek
                    if (selectedPoHash === null) {
                        return true;
                    }

                    // Jesli wybrano juz PO# - blokuj transakcje z innym PO#
                    if (poHash !== selectedPoHash) {
                        return false;
                    }

                    return true;
                }

                function resetPoHashSelection() {
                    selectedPoHash = null;
                    hidePoHashInfoAlert();

                    // Odblokuj wszystkie checkboxy
                    const tbody = document.getElementById(`deferral_ticket_invoice_b2b`);
                    if (!tbody) return;

                    for (let i = 0; i < tbody.rows.length; i++) {
                        const checkbox = tbody.rows[i].cells[0].querySelector(`input[type=checkbox]`);
                        if (checkbox) {
                            checkbox.disabled = false;
                            tbody.rows[i].style.opacity = `1`;
                        }
                    }
                }

                function updateCheckboxStates() {
                    const tbody = document.getElementById(`deferral_ticket_invoice_b2b`);
                    if (!tbody) return;

                    const alert = document.getElementById(`po_hash_info_alert`);
                    const alertText = document.getElementById(`po_hash_info_text`);

                    for (let i = 0; i < tbody.rows.length; i++) {
                        const row = tbody.rows[i];
                        const checkbox = row.cells[0].querySelector(`input[type=checkbox]`);
                        if (!checkbox) continue;

                        const poHash = checkbox.dataset.poHash || ``;

                        if (checkbox.checked) continue; // Zaznaczone nie dotykamy

                        const canSelect = canSelectTransaction(poHash);
                        checkbox.disabled = !canSelect;
                        row.style.opacity = canSelect ? `1` : `0.5`;
                    }

                    // Pokaż alert informacyjny
                    if (selectedPoHash !== null) {
                        if (selectedPoHash) {
                            alertText.textContent = `<?= $translations['po_hash_selected_info'] ?? 'Wybrano transakcje z PO#' ?>: ${selectedPoHash}. <?= $translations['only_same_po_allowed'] ?? 'Można zaznaczyć tylko transakcje z tym samym numerem PO#' ?>.`;
                        } else {
                            alertText.textContent = `<?= $translations['transactions_without_po_selected_info'] ?>. <?= $translations['only_transactions_without_po_allowed'] ?>.`;
                        }
                        alert.classList.remove(`d-none`);
                        alert.classList.add(`d-flex`);
                    } else {
                        hidePoHashInfoAlert();
                    }
                }

                function hidePoHashInfoAlert() {
                    const alert = document.getElementById(`po_hash_info_alert`);
                    const alertText = document.getElementById(`po_hash_info_text`);

                    if (alertText) {
                        alertText.textContent = ``;
                    }
                    if (alert) {
                        alert.classList.add(`d-none`);
                        alert.classList.remove(`d-flex`);
                    }
                }

                function handleCheckboxChange(checkbox) {
                    const poHash = checkbox.dataset.poHash || ``;

                    if (checkbox.checked) {
                        // Zaznaczanie
                        if (selectedPoHash === null) {
                            // Pierwsze zaznaczenie - ustaw po_hash
                            selectedPoHash = poHash;
                            console.log(`Ustawiono PO#:`, selectedPoHash);
                        }
                        updateCheckboxStates();
                    } else {
                        // Odznaczanie - sprawdz czy to ostatni z danego po_hash
                        const tbody = document.getElementById(`deferral_ticket_invoice_b2b`);
                        const allChecked = Array.from(tbody.querySelectorAll(`input[type=checkbox]:checked`));

                        if (allChecked.length === 0) {
                            resetPoHashSelection();
                        } else {
                            // Sprawdz czy pozostaly zaznaczone transakcje z aktualnym PO#
                            const hasCurrentPoHash = allChecked.some(cb => (cb.dataset.poHash || ``) === selectedPoHash);
                            if (!hasCurrentPoHash) {
                                selectedPoHash = null;
                            }
                        }
                        updateCheckboxStates();
                    }
                }

                function onClientChange(select) {
                    const clientId = select.value;
                    const selectedOption = select.options[select.selectedIndex];
                    const discount = selectedOption.getAttribute(`data-personal-discount`) || 0;
                    const paymentTerms = selectedOption.getAttribute(`data-payment-terms`) || 14;

                    document.getElementById(`personal_discount_display`).value = discount + `%`;
                    const discountBadge = document.getElementById(`personal_discount_badge`);
                    if (discountBadge) discountBadge.textContent = discount + `%`;

                    // Ustaw domyślne warunki płatności z profilu klienta
                    const termInput = document.getElementById(`term_payment`);
                    if (termInput && paymentTerms) termInput.value = paymentTerms;

                    // Pokaż badge z nazwą klienta
                    const clientBadge = document.getElementById(`badge_client_name`);
                    if (clientBadge) {
                        if (clientId !== `-1` && clientId !== -1) {
                            clientBadge.innerHTML = `<i class="icon dripicons-user" style="font-size:.75rem;vertical-align:middle"></i> ` +
                                escapeHtml(selectedOption.textContent.trim()) +
                                ` <i class="icon dripicons-preview" style="font-size:.7rem;opacity:.55;vertical-align:middle"></i>`;
                            clientBadge.style.display = `inline-block`;
                        } else {
                            clientBadge.style.display = `none`;
                        }
                    }

                    // Załaduj bilety dla wybranego klienta
                    loadKeytickets(clientId);
                }

                async function showRemarkDialog(id_transaction) {

                    const res = await api(`/ajax/transactions/${id_transaction}`, {method: `GET`})

                    if (res != null) {

                        document.getElementById(`transaction_remark`).value = res.remark;
                        document.getElementById(`id_transaction`).value = res.id;
                        transaction_remark_modal.show();
                    }
                }

                async function saveTransactionRemark() {
                    const id_transaction = document.getElementById(`id_transaction`).value;
                    const transaction_remark = document.getElementById(`transaction_remark`).value;
                    const data = {
                        id: id_transaction,
                        remark: transaction_remark
                    }

                    const result = await api(`/ajax/transactions/${id_transaction}`, {method: `PATCH`, data: data});

                    if (!result.ok) {
                        showSnack(false, result.description);
                        return;
                    }

                    // Aktualizuj span z treścią uwagi w tabeli (bez przeładowania)
                    const span = document.querySelector(`.deferral-remark-text[data-transaction-id="${id_transaction}"]`);
                    if (span) span.textContent = transaction_remark;

                    transaction_remark_modal.hide();
                    showSnack(result.ok);
                }

                function uncheckSelectAll(chck, main_chck_id) {
                    hideDeferralInvoiceMonthWarning();
                    handleCheckboxChange(chck);

                    const selectAllChck = document.getElementById(main_chck_id);
                    if (!chck.checked) {
                        selectAllChck.checked = false;
                    }
                }


                async function genInvoice(btn) {

                    try {
                        hideDeferralInvoiceMonthWarning();

                        const checked = document.getElementById(`deferral_ticket_invoice_b2b`).querySelectorAll(`input[type="checkbox"]:checked`);
                        const date_input = document.getElementById(`established_date`);
                        const include_personal_discount = document.getElementById(`include_personal_discount`).checked ? 1 : 0;

                        let elements = [];
                        for (let i = 0; i < checked.length; i++) {
                            elements.push(checked[i].value);
                        }

                        if (document.getElementById(`b2b_client`).value === `-1`) {
                            showSnack(false, `<?=$translations['select_b2b_client']?>`);
                            return;
                        }
                        if (document.getElementById(`term_payment`).value === ``) {
                            showSnack(false, `<?=$translations['insert_term_payment']?>`);
                            return;
                        }
                        if (elements.length == 0) {
                            showSnack(false, `<?=$translations['select_ticket_keys']?>`);
                            return;
                        }

                        // Walidacja PO# - zbierz unikalne wartości po_hash spośród zaznaczonych
                        const poHashes = new Set();
                        for (let i = 0; i < checked.length; i++) {
                            const poHash = checked[i].dataset.poHash || ``;
                            if (poHash) poHashes.add(poHash);
                        }

                        // Walidacja: wszystkie transakcje muszą mieć ten sam PO# (lub żadna nie ma)
                        if (poHashes.size > 1) {
                            showSnack(false, `<?=$translations['multiple_po_hash_error'] ?? 'Wszystkie transakcje muszą mieć ten sam numer PO#. Znaleziono' ?>: ` + Array.from(poHashes).join(`, `));
                            return;
                        }

                        // Przygotowanie payload
                        const data = {
                            id_client: document.getElementById(`b2b_client`).value,
                            term_payment: document.getElementById(`term_payment`).value,
                            transactions: elements,
                            invoiced_date: date_input.value,
                            include_personal_discount: include_personal_discount
                        };

                        // Dodaj po_hash jeśli wszystkie transakcje go mają (wspólny)
                        if (poHashes.size === 1) {
                            data.po_hash = Array.from(poHashes)[0];
                        }

                        const invalidMonthTransactions = getTransactionsOutsideInvoiceMonth(checked, `established_date`);
                        if (invalidMonthTransactions.length > 0) {
                            pendingDeferralInvoiceGeneration = {
                                btn: btn,
                                data: data
                            };
                            showDeferralInvoiceMonthWarning(invalidMonthTransactions);
                            return;
                        }

                        await submitDeferralInvoice(btn, data);

                    } catch (err) {
                        console.error(err);
                        showSnack(false, err.message || `<?= $translations['something_went_wrong'] ?>`);
                        btn.disabled = false;
                        btn.innerHTML = `<i class="icon dripicons-document-new me-1"></i><?= $translations['generate'] ?>`;
                    }
                }


                async function confirmPendingDeferralInvoiceGeneration() {
                    const confirmationCheckbox = document.getElementById(`confirm_deferral_invoice_month_warning`);
                    if (!pendingDeferralInvoiceGeneration || !confirmationCheckbox.checked) {
                        return;
                    }

                    const generation = pendingDeferralInvoiceGeneration;
                    pendingDeferralInvoiceGeneration = null;
                    hideDeferralInvoiceMonthWarning();
                    await submitDeferralInvoice(generation.btn, generation.data);
                }

                async function submitDeferralInvoice(btn, data) {
                    try {
                        btn.disabled = true;
                        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status"></span><?= $translations['generating'] ?? 'Generowanie...' ?>`;

                        const result = await api(`/ajax/invoices/deferrals`, {
                            method: `POST`,
                            data: data
                        });

                        if (!result.ok) {
                            showSnack(false, result.description);
                            btn.disabled = false;
                            btn.innerHTML = `<i class="icon dripicons-document-new me-1"></i><?= $translations['generate'] ?>`;
                            return;
                        }

                        const id_invoice = result.inserted_id;

                        await downloadPdf(`/ajax/invoices/${id_invoice}/pdf`, {}, `invoice_${id_invoice}`)

                        setTimeout(() => {
                            window.location.reload();
                        }, 500);
                    } catch (err) {
                        console.error(err);
                        showSnack(false, err.message || `<?= $translations['something_went_wrong'] ?>`);
                        btn.disabled = false;
                        btn.innerHTML = `<i class="icon dripicons-document-new me-1"></i><?= $translations['generate'] ?>`;
                    }
                }

                function getTransactionsOutsideInvoiceMonth(checked, invoiceDateInputId) {
                    const invoiceYearMonth = getTransactionYearMonth(document.getElementById(invoiceDateInputId).value);
                    const invalidTransactions = [];

                    if (!invoiceYearMonth) {
                        return invalidTransactions;
                    }

                    for (let i = 0; i < checked.length; i++) {
                        const checkbox = checked[i];
                        const transactionYearMonth = getTransactionYearMonth(checkbox.dataset.transactionDate);

                        if (transactionYearMonth && transactionYearMonth !== invoiceYearMonth) {
                            const row = checkbox.closest(`tr`);
                            invalidTransactions.push({
                                ticketKey: row ? row.cells[1].innerText : checkbox.value,
                                date: checkbox.dataset.transactionDate,
                                yearMonth: transactionYearMonth,
                                invoiceYearMonth: invoiceYearMonth
                            });
                        }
                    }

                    return invalidTransactions;
                }

                function getTransactionYearMonth(transactionDate) {
                    const match = (transactionDate || ``).match(/^(\d{4})-(\d{2})/);
                    return match ? `${match[1]}-${match[2]}` : null;
                }

                function showDeferralInvoiceMonthWarning(invalidTransactions) {
                    const warning = document.getElementById(`deferral_invoice_month_warning`);
                    const details = document.getElementById(`deferral_invoice_month_warning_details`);
                    const confirmationCheckbox = document.getElementById(`confirm_deferral_invoice_month_warning`);

                    confirmationCheckbox.checked = false;
                    toggleDeferralInvoiceMonthConfirmButton();

                    const uniqueMonths = [...new Set(invalidTransactions.map(transaction => transaction.yearMonth))].join(`, `);
                    const invoiceYearMonth = invalidTransactions[0].invoiceYearMonth;
                    details.innerHTML = `<?= $translations['invoice_issue_month_label'] ?>: <strong>${invoiceYearMonth}</strong>. <?= $translations['invoice_transaction_months_outside_period_label'] ?>: <strong>${uniqueMonths}</strong>.`;
                    warning.classList.remove(`d-none`);
                    warning.scrollIntoView({behavior: `smooth`, block: `center`});
                }

                function hideDeferralInvoiceMonthWarning() {
                    const warning = document.getElementById(`deferral_invoice_month_warning`);
                    const confirmationCheckbox = document.getElementById(`confirm_deferral_invoice_month_warning`);

                    pendingDeferralInvoiceGeneration = null;
                    if (warning) {
                        warning.classList.add(`d-none`);
                    }
                    if (confirmationCheckbox) {
                        confirmationCheckbox.checked = false;
                    }
                    toggleDeferralInvoiceMonthConfirmButton();
                }

                function toggleDeferralInvoiceMonthConfirmButton() {
                    const confirmationCheckbox = document.getElementById(`confirm_deferral_invoice_month_warning`);
                    const confirmButton = document.getElementById(`confirm_generate_deferral_invoice_btn`);

                    if (confirmButton) {
                        confirmButton.disabled = !confirmationCheckbox || !confirmationCheckbox.checked;
                    }
                }

                function updateDiscount(id_transaction, id_product, btn) {

                    const data = [{
                        id_product: id_product,
                        item_discount_value: btn.parentNode.parentNode.querySelector('input[type="number"]').value
                    }]

                    getJSON('Sales', 'updateTransactionProducts/' + id_transaction, data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function (res) {
                            let checkmark = `<i class="icon dripicons-minus text-danger"></i>`;
                            if (res) {
                                loadKeytickets(document.getElementById('b2b_client').value)
                                checkmark = `<i class="icon dripicons-checkmark text-success"></i>`;
                            }

                            btn.style.display = 'none';
                            btn.parentNode.innerHTML += checkmark;
                        })
                        .catch();
                }

                function showDiscountModal(id_transaciton, products) {
                    const tbody = document.getElementById(`ticket_product_tbody`);
                    tbody.innerHTML = ``;

                    const includePersonalDiscount = document.getElementById(`include_personal_discount`).checked;

                    for (let i = 0; i < products.length; i++) {
                        const row = tbody.insertRow(tbody.rows.length);

                        const unitPrice = Number(products[i].unit_gross_price);
                        const quantity = Number(products[i].quantity);
                        const itemDiscount = Number(products[i].item_discount_value);
                        const personalDiscount = Number(products[i].personal_discount_value);

                        const total_before_discount = unitPrice * quantity;

                        const afterDiscount = includePersonalDiscount && personalDiscount > itemDiscount
                            ? total_before_discount - personalDiscount
                            : total_before_discount - itemDiscount;

                        row.insertCell(0).innerText = products[i].product_name;
                        row.insertCell(1).innerText = unitPrice.toFixed(2) + `€`;
                        row.insertCell(2).innerText = quantity;
                        row.insertCell(3).innerText = total_before_discount.toFixed(2) + `€`;
                        row.insertCell(4).innerText = personalDiscount.toFixed(2) + `€`;
                        row.insertCell(5).innerHTML = `
                                                        <input type="number"
                                                               class="form-control"
                                                               value="${itemDiscount.toFixed(2)}"
                                                               data-personal-discount="${personalDiscount}"
                                                               data-total="${total_before_discount}"
                                                               onkeyup="compareDiscountWithTotal(this)">
                                                    `;
                        row.insertCell(6).innerText = afterDiscount.toFixed(2) + `€`;
                        row.insertCell(7).innerHTML = `<button class="btn btn-success" onclick="updateDiscount(${id_transaciton}, ${products[i].id_product}, this)"><?=$translations['save']?></button>`;
                    }

                    grant_discount_modal.show();
                }

                function compareDiscountWithTotal(input) {
                    const itemDiscount = Number(input.value);
                    const personalDiscount = Number(input.dataset.personalDiscount);
                    const total = Number(input.dataset.total);
                    const includePersonalDiscount = document.getElementById(`include_personal_discount`).checked;

                    let appliedDiscount = itemDiscount;
                    if (includePersonalDiscount && personalDiscount > itemDiscount) {
                        appliedDiscount = personalDiscount;
                    }

                    // Ograniczenie zniżki do wartości całkowitej
                    if (appliedDiscount > total) {
                        appliedDiscount = total;
                        input.value = itemDiscount.toFixed(2); // nie nadpisuj inputa personalnym
                    }

                    const afterDiscount = total - appliedDiscount;

                    const row = input.closest(`tr`);
                    row.children[6].innerText = afterDiscount.toFixed(2) + `€`;

                    const td = row.children[7];
                    const nonButtonElements = td.querySelectorAll(`:not(button)`);
                    nonButtonElements.forEach(element => element.remove());
                    td.querySelector(`button`).style.display = `block`;
                }

                function loadKeytickets(client_id) {
                    hideDeferralInvoiceMonthWarning();

                    const tbody = document.getElementById(`deferral_ticket_invoice_b2b`);
                    const spinner = document.getElementById(`loading_spinner`);
                    spinner.style.display = `inline-block`;

                    const ticketsSection = document.getElementById(`tickets_section`);
                    const emptyState = document.getElementById(`empty_state`);
                    const noTicketsState = document.getElementById(`no_tickets_state`);
                    const genBtn = document.getElementById(`gen_invoice_btn`);

                    // Ukryj stany podczas ładowania
                    ticketsSection.style.display = `none`;
                    emptyState.style.display = `none`;
                    noTicketsState.style.display = `none`;

                    if (client_id === `-1` || client_id == -1) {
                        spinner.style.display = `none`;
                        emptyState.style.display = `block`;
                        if (genBtn) genBtn.disabled = true;
                        updateSelectionStats();
                        return;
                    }

                    // Reset stanu PO# przy ładowaniu nowych danych
                    resetPoHashSelection();
                    document.getElementById(`selectAll`).checked = false;

                    let url = `getDeferralForB2BClient/` + client_id;

                    getJSON(`Document`, url, {}, `GET`, {})
                        .then(function (res) {
                            tbody.innerHTML = ``;
                            spinner.style.display = `none`;

                            if (!res || res.length === 0) {
                                noTicketsState.style.display = `block`;
                                if (genBtn) genBtn.disabled = true;
                                // Zeruj statsy
                                const statTickets = document.getElementById(`stat_tickets_count`);
                                const statTotal = document.getElementById(`stat_total_value`);
                                if (statTickets) statTickets.textContent = `0`;
                                if (statTotal) statTotal.textContent = `0€`;
                                updateSelectionStats();
                                return;
                            }

                            ticketsSection.style.display = `block`;

                            // Policz wartość wszystkich transakcji
                            let totalAllValue = 0;
                            for (let i = 0; i < res.length; i++) {
                                totalAllValue += parseFloat(res[i].total_gross_amount_after_discount) || 0;
                            }

                            // Zaktualizuj statystyki klienta
                            const statTickets = document.getElementById(`stat_tickets_count`);
                            const statTotal = document.getElementById(`stat_total_value`);
                            if (statTickets) statTickets.textContent = res.length;
                            if (statTotal) statTotal.textContent = totalAllValue.toFixed(2) + `€`;

                            for (let i = 0; i < res.length; i++) {
                                const row = tbody.insertRow(tbody.rows.length);

                                const products = res[i].products || [];
                                const hasDiscount = products.some(p => Number(p.item_discount_value) > 0);

                                const isOrderTransaction = res[i].order_transaction == 1;
                                const poHash = res[i].po_hash || ``;
                                const amount = parseFloat(res[i].total_gross_amount_after_discount) || 0;

                                // Checkbox z data-attributami do walidacji
                                const checkboxCell = row.insertCell(0);
                                checkboxCell.innerHTML = `<input type="checkbox"
                                    class="form-check-input rowCheckbox"
                                    value="${res[i].id}"
                                    data-amount="${amount}"
                                    data-is-order="${isOrderTransaction ? `1` : `0`}"
                                    data-po-hash="${escapeHtml(poHash)}"
                                    data-transaction-date="${res[i].insert_timestamp}"
                                    onclick="uncheckSelectAll(this, 'selectAll'); updateSelectionStats();">`;

                                // Ticket key z badge zamówienia
                                const ticketCell = row.insertCell(1);
                                ticketCell.innerHTML = `<span class="fw-semibold">${res[i].ticket_key}</span>` +
                                    (isOrderTransaction ? ` <span class="badge bg-light-primary text-primary ms-1 small"><?= $translations['order'] ?? 'Zamówienie' ?></span>` : ``);

                                // Kwota z kolorem
                                const amountCell = row.insertCell(2);
                                amountCell.innerHTML = `<span class="fw-semibold">${amount.toFixed(2)}€</span>`;

                                // Kwota po zniżce — obliczona z produktów
                                const afterDiscountTotal = products.reduce(function (sum, p) {
                                    return sum + Number(p.unit_gross_price) * Number(p.quantity) - Number(p.item_discount_value || 0);
                                }, 0);
                                const afterDiscountCell = row.insertCell(3);
                                if (hasDiscount) {
                                    afterDiscountCell.innerHTML = `<span class="fw-semibold text-success">${afterDiscountTotal.toFixed(2)}€</span>`;
                                } else {
                                    afterDiscountCell.innerHTML = `<span class="text-muted">—</span>`;
                                }

                                row.insertCell(4).innerHTML = `<span class="text-muted small">${res[i].insert_timestamp}</span>`;

                                // --- Komórka PO# ---
                                const poCell = row.insertCell(5);
                                const poVal = res[i].po_hash || ``;
                                const idTransaction = res[i].id;
                                poCell.innerHTML = `
                                            <span class="deferral-po-value me-1 ${poVal ? `badge bg-light text-dark border` : `text-muted fst-italic small`}"
                                                  data-transaction-id="${idTransaction}"
                                                  data-po-hash="${escapeHtml(poVal)}">
                                                ${poVal ? escapeHtml(poVal) : `<i class="icon dripicons-minus" style="font-size:.75rem"></i>`}
                                            </span>
                                            <button class="btn btn-link btn-sm p-0 text-secondary edit-po-hash-btn"
                                                    title="<?= $translations['edit_po_number'] ?>"
                                                    data-transaction-id="${idTransaction}"
                                                    data-po-hash="${escapeHtml(poVal)}">
                                                <i class="icon dripicons-document-edit" style="font-size:.85rem"></i>
                                            </button>`;


                                const discountCell = row.insertCell(6);
                                if (hasDiscount) {
                                    const discount_trans = `<?=$translations['personalized_discount']?>`;
                                    discountCell.innerHTML = `<i class="icon dripicons-tag text-success" data-bs-toggle="tooltip" title="${discount_trans}"></i>`;
                                } else {
                                    discountCell.innerHTML = ``;
                                }

                                productDetails[res[i].ticket_key] = res[i].products;

                                const btnCell = row.insertCell(7);

                                const button = document.createElement(`button`);
                                button.className = `btn btn-outline-info btn-sm`;
                                button.type = `button`;
                                button.innerHTML = `<i class="icon dripicons-tag me-1"></i><?=$translations['grant_discount']?>`;
                                button.onclick = function () {
                                    const products = productDetails[res[i].ticket_key];
                                    showDiscountModal(res[i].id, products);
                                };
                                btnCell.appendChild(button);

                                const bulkCell = row.insertCell(8);
                                const bulkButton = document.createElement(`button`);
                                bulkButton.className = `btn btn-outline-warning btn-sm`;
                                bulkButton.type = `button`;
                                bulkButton.title = `<?= $translations['grant_receipt_discount'] ?>`;
                                bulkButton.innerHTML = `<i class="icon dripicons-tags"></i>`;
                                bulkButton.onclick = function () {
                                    const products = productDetails[res[i].ticket_key];
                                    showBulkDiscountModal(res[i].id, products);
                                };
                                bulkCell.appendChild(bulkButton);

                                // --- Komórka uwagi ---
                                const remarkCell = row.insertCell(9);

                                const remarkText = res[i].remark || ``;
                                const remarkSpan = document.createElement(`span`);
                                remarkSpan.className = `deferral-remark-text me-1 text-muted small`;
                                remarkSpan.dataset.transactionId = res[i].id;
                                remarkSpan.textContent = remarkText;

                                const remarkEditBtn = document.createElement(`button`);
                                remarkEditBtn.className = `btn btn-link btn-sm p-0 text-secondary`;
                                remarkEditBtn.title = `<?=$translations['remark']?>`;
                                remarkEditBtn.innerHTML = `<i class="icon dripicons-document-edit" style="font-size:.85rem"></i>`;
                                remarkEditBtn.onclick = function () {
                                    showRemarkDialog(res[i].id);
                                };

                                remarkCell.appendChild(remarkSpan);
                                remarkCell.appendChild(remarkEditBtn);
                            }

                            // Włącz przycisk generowania
                            if (genBtn) genBtn.disabled = false;

                            updateSelectionStats();

                            const tooltips = document.querySelectorAll(`[data-bs-toggle="tooltip"]`);
                            tooltips.forEach(t => new bootstrap.Tooltip(t));
                        })
                        .catch(function (err) {
                            spinner.style.display = `none`;
                            emptyState.style.display = `block`;
                            console.error(err);
                        });
                }

                function updateSelectionStats() {
                    const tbody = document.getElementById(`deferral_ticket_invoice_b2b`);
                    if (!tbody) return;

                    const checked = tbody.querySelectorAll(`input[type=checkbox]:checked`);
                    let total = 0;
                    for (let i = 0; i < checked.length; i++) {
                        total += parseFloat(checked[i].dataset.amount) || 0;
                    }

                    const count = checked.length;

                    // Karta statystyk
                    const statSelected = document.getElementById(`stat_selected_value`);
                    if (statSelected) statSelected.textContent = total.toFixed(2) + `€`;

                    // Footer
                    const footer = document.getElementById(`selection_footer`);
                    const footerCount = document.getElementById(`footer_count`);
                    const footerTotal = document.getElementById(`footer_total`);
                    const clearBtn = document.getElementById(`clear_selection_btn`);
                    const selSummary = document.getElementById(`selection_summary`);

                    if (count > 0) {
                        if (footer) footer.style.display = `block`;
                        if (footerCount) footerCount.textContent = count + ` <?= $translations['items'] ?? 'pozycji' ?>`;
                        if (footerTotal) footerTotal.textContent = total.toFixed(2) + `€`;
                        if (clearBtn) clearBtn.style.display = `inline-flex`;
                        if (selSummary) selSummary.textContent = count + ` <?= $translations['selected_count_suffix'] ?> · ` + total.toFixed(2) + `€`;
                    } else {
                        if (footer) footer.style.display = `none`;
                        if (clearBtn) clearBtn.style.display = `none`;
                        if (selSummary) selSummary.textContent = ``;
                    }
                }

                function recalcSelection() {
                    updateSelectionStats();
                }

                function clearSelection() {
                    hideDeferralInvoiceMonthWarning();

                    const tbody = document.getElementById(`deferral_ticket_invoice_b2b`);
                    if (!tbody) return;
                    const all = tbody.querySelectorAll(`input[type=checkbox]`);
                    all.forEach(cb => {
                        cb.checked = false;
                        cb.disabled = false;
                        cb.closest(`tr`).style.opacity = `1`;
                    });
                    document.getElementById(`selectAll`).checked = false;
                    resetPoHashSelection();
                    updateSelectionStats();
                }

                function escapeHtml(str) {
                    if (!str) return ``;
                    return String(str)
                        .replace(/&/g, `&amp;`)
                        .replace(/</g, `&lt;`)
                        .replace(/>/g, `&gt;`)
                        .replace(/"/g, `&quot;`)
                        .replace(/'/g, `&#039;`);
                }

                // --- Zniżka na cały paragon ---

                function showBulkDiscountModal(id_transaction, products) {
                    bulkDiscountProducts = products;
                    document.getElementById(`bulk_discount_transaction_id`).value = id_transaction;
                    document.getElementById(`bulk_discount_percent`).value = ``;
                    document.getElementById(`bulk_discount_preview`).style.display = `none`;
                    document.getElementById(`bulk_discount_preview`).innerHTML = ``;
                    bulk_discount_modal.show();
                }

                function updateBulkDiscountPreview() {
                    const percent = parseFloat(document.getElementById(`bulk_discount_percent`).value);
                    const preview = document.getElementById(`bulk_discount_preview`);

                    if (isNaN(percent) || percent <= 0 || percent > 100) {
                        preview.style.display = `none`;
                        return;
                    }

                    let totalBefore = 0;
                    for (const p of bulkDiscountProducts) {
                        totalBefore += Number(p.unit_gross_price) * Number(p.quantity);
                    }

                    const totalDiscount = totalBefore * percent / 100;
                    const totalAfter = totalBefore - totalDiscount;

                            preview.innerHTML = `
                        <div class="alert alert-warning py-2 mb-0">
                            <div class="d-flex justify-content-between small mb-1">
                                <span><?= $translations['before_discount'] ?>:</span>
                                <strong>${totalBefore.toFixed(2)}€</strong>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span><?= $translations['discount'] ?> (${percent}%):</span>
                                <strong class="text-danger">-${totalDiscount.toFixed(2)}€</strong>
                            </div>
                            <hr class="my-1">
                            <div class="d-flex justify-content-between">
                                <span class="fw-semibold"><?= $translations['after_discount'] ?>:</span>
                                <strong class="text-success fs-6">${totalAfter.toFixed(2)}€</strong>
                            </div>
                        </div>`;
                    preview.style.display = `block`;
                }

                async function applyBulkDiscount() {
                    const id_transaction = document.getElementById(`bulk_discount_transaction_id`).value;
                    const percent = parseFloat(document.getElementById(`bulk_discount_percent`).value);

                    if (isNaN(percent) || percent <= 0 || percent > 100) {
                        showSnack(false, `<?= $translations['invalid_discount_rate'] ?>`);
                        return;
                    }

                    const data = bulkDiscountProducts.map(function (p) {
                        const total = Number(p.unit_gross_price) * Number(p.quantity);
                        const discountValue = parseFloat((total * percent / 100).toFixed(2));
                        return {
                            id_product: p.id_product,
                            item_discount_value: discountValue
                        };
                    });

                    const applyBtn = document.querySelector(`#bulk_discount_modal .btn-warning`);
                    if (applyBtn) {
                        applyBtn.disabled = true;
                        applyBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status"></span><?= $translations['saving'] ?>`;
                    }

                    getJSON(`Sales`, `updateTransactionProducts/` + id_transaction, data, `PATCH`, {
                        'Content-Type': `application/json`
                    })
                        .then(function (res) {
                            if (res) {
                                loadKeytickets(document.getElementById(`b2b_client`).value);
                                bulk_discount_modal.hide();
                                showSnack(true);
                            } else {
                                showSnack(false, `<?= $translations['error_saving_discount'] ?>`);
                            }
                        })
                        .catch(function (err) {
                            console.error(err);
                            showSnack(false, err.message || `<?= $translations['error_saving_discount'] ?>`);
                        })
                        .finally(function () {
                            if (applyBtn) {
                                applyBtn.disabled = false;
                                applyBtn.innerHTML = `<i class="icon dripicons-checkmark me-1"></i><?= $translations['apply_discount'] ?>`;
                            }
                        });
                }

                document.getElementById(`bulk_discount_modal`).addEventListener(`hidden.bs.modal`, function () {
                    bulkDiscountProducts = [];
                    document.getElementById(`bulk_discount_percent`).value = ``;
                    document.getElementById(`bulk_discount_preview`).style.display = `none`;
                });

                // --- Modal PO# ---
                let currentPoHashTransactionId = null;
                const editPoHashModal = new bootstrap.Modal(document.getElementById(`edit_po_hash_modal`), {});

                document.addEventListener(`click`, function (e) {
                    const btn = e.target.closest(`.edit-po-hash-btn`);
                    if (!btn) return;
                    console.log(`Kliknięto przycisk edycji PO#`, btn.dataset);
                    currentPoHashTransactionId = parseInt(btn.dataset.transactionId);
                    console.log(`currentPoHashTransactionId ustawione na:`, currentPoHashTransactionId);
                    const currentValue = btn.dataset.poHash || ``;
                    document.getElementById(`deferral_po_hash_input`).value = currentValue;
                    editPoHashModal.show();
                });

                document.getElementById(`edit_po_hash_modal`).addEventListener(`hidden.bs.modal`, function () {
                    currentPoHashTransactionId = null;
                    document.getElementById(`deferral_po_hash_input`).value = ``;
                });

                document.getElementById(`save_po_hash_btn`).addEventListener(`click`, savePoHash);
                document.getElementById(`deferral_po_hash_input`).addEventListener(`keydown`, function (e) {
                    if (e.key === `Enter`) {
                        e.preventDefault();
                        savePoHash();
                    }
                });

                async function savePoHash() {
                    console.log(`savePoHash wywołane, currentPoHashTransactionId:`, currentPoHashTransactionId);
                    if (!currentPoHashTransactionId) {
                        console.warn(`Brak currentPoHashTransactionId - przerwanie`);
                        return;
                    }
                    const poHash = document.getElementById(`deferral_po_hash_input`).value.trim();
                    console.log(`Zapisywanie PO#:`, poHash, `dla zamówienia:`, currentPoHashTransactionId);

                    const result = await api(`/ajax/transactions/${currentPoHashTransactionId}`, {
                        method: `PATCH`,
                        data: {order_ref: poHash}
                    });

                    console.log(`Wynik zapisu PO#:`, result);

                    if (result.ok) {
                        // Zaktualizuj span i data-attribute przycisku w tabeli
                        const btn = document.querySelector(`.edit-po-hash-btn[data-transaction-id="${currentPoHashTransactionId}"]`);
                        if (btn) {
                            btn.dataset.poHash = poHash;
                            const span = btn.previousElementSibling;
                            if (span) {
                                // Ujednolicenie klas z renderowaniem przy ładowaniu
                                span.classList.toggle(`badge`, !!poHash);
                                span.classList.toggle(`bg-light`, !!poHash);
                                span.classList.toggle(`text-dark`, !!poHash);
                                span.classList.toggle(`border`, !!poHash);
                                span.classList.toggle(`text-muted`, !poHash);
                                span.classList.toggle(`fst-italic`, !poHash);
                                span.classList.toggle(`small`, !poHash);
                                span.innerHTML = poHash
                                    ? escapeHtml(poHash)
                                    : `<i class="icon dripicons-minus" style="font-size:.75rem"></i>`;
                                span.dataset.poHash = poHash;
                            }

                            // KLUCZOWE: Zaktualizuj data-po-hash na checkboxie w tym samym wierszu
                            const row = btn.closest(`tr`);
                            if (row) {
                                const checkbox = row.cells[0].querySelector(`input[type=checkbox]`);
                                if (checkbox) {
                                    const oldPoHash = checkbox.dataset.poHash;
                                    checkbox.dataset.poHash = poHash;
                                    console.log(`Zaktualizowano checkbox data-po-hash z`, oldPoHash, `na`, poHash);

                                    // Jeśli ten checkbox jest zaznaczony i selectedPoHash wskazuje na stary PO#,
                                    // zaktualizuj selectedPoHash na nowy
                                    if (checkbox.checked && selectedPoHash === oldPoHash) {
                                        selectedPoHash = poHash;
                                        console.log(`Zaktualizowano selectedPoHash na:`, poHash);
                                    }
                                }
                            }
                        }

                        // Jeśli zmieniono PO#, trzeba zaktualizować stan walidacji
                        // (jeśli jakieś checkboxy były zaznaczone)
                        updateCheckboxStates();

                        editPoHashModal.hide();
                        showSnack(true, `<?= $translations['po_saved_successfully'] ?>`);
                    } else {
                        showSnack(false, result.message || `<?= $translations['error'] ?>`);
                    }
                }

            </script>

        <?php elseif ($action == "download"): ?>

            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-7">
                    <div class="card shadow-sm border-0 text-center">
                        <div class="card-body py-5 px-4">
                            <div class="mb-4">
                                <div class="rounded-circle bg-light-success d-inline-flex align-items-center justify-content-center mb-3"
                                     style="width:80px;height:80px">
                                    <i class="icon dripicons-document text-success" style="font-size:2.2rem"></i>
                                </div>
                                <h5 class="fw-semibold mb-1"><?= $translations['download_deferral_invoice'] ?></h5>
                                <p class="text-muted small mb-0"><?= $translations['invoice_ready'] ?? 'Faktura jest gotowa do pobrania' ?></p>
                            </div>

                            <a href="<?= ROOT ?>/Document/deferrals/pdf/<?= $id_invoice ?>"
                               class="btn btn-success btn-lg w-100 d-flex align-items-center justify-content-center gap-2 mb-3"
                               role="button" target="_blank">
                                <i class="icon dripicons-download"></i>
                                <?= $translations['download'] ?>
                            </a>

                            <div class="d-flex gap-2 justify-content-center flex-wrap mt-3">
                                <a href="<?= ROOT ?>/Document/deferrals/pending"
                                   class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
                                    <i class="icon dripicons-document-new"></i>
                                    <?= $translations['generate_next'] ?? 'Generuj kolejną' ?>
                                </a>
                                <a href="<?= ROOT ?>/Document/deferrals/generated"
                                   class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
                                    <i class="icon dripicons-list"></i>
                                    <?= $translations['generated_invoices'] ?? 'Wygenerowane faktury' ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($action == "generated"): ?>

        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['generated_invoices'] ?></h4>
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
                    <?php if (!empty($messages)): ?>
                        <div class="row">
                            <div class="col-4"></div>
                            <div class="col-4">
                                <div class="alert alert-success text-center"
                                     role="alert"><?= implode("<br>", $messages) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-12">
                            <div class="row mt-5">
                                <div class="col-4"></div>
                                <div class="col-4">
                                    <label class="form-label" for="b2b_client">
                                        <?= $translations['b2b_client'] ?>
                                    </label>
                                    <select class="form-select" id="b2b_client" onchange="loadDeferrals(this.value)">
                                        <option value="-1"><?= $translations['select'] ?></option>
                                        <?php if (!empty($unique_b2b_clients)): ?>
                                            <?php foreach ($unique_b2b_clients as $client): ?>
                                                <option value="<?= $client['id'] ?>"><?= $client['name'] ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-5">
                            <table class="table table-hover">
                                <thead>
                                <th><?= $translations['number'] ?></th>
                                <th><?= $translations['established_date'] ?></th>
                                <th><?= $translations['due_date'] ?></th>
                                <th><?= $translations['days_left'] ?></th>
                                <th><?= $translations['value'] ?></th>
                                <th></th>
                                <th></th>
                                </thead>
                                <tbody id="deferrals_b2b"></tbody>
                            </table>
                        </div>

                    </div>
                </div>


            </div>
        </div>
    </div>

    <div class="modal fade text-left w-100" id="payment_modal" tabindex="-1" role="dialog"
         aria-labelledby="myModalLabel1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close rounded-pill" data-bs-dismiss="modal"
                            aria-label="Close">
                        <i data-feather="x"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <input type="hidden" id="id_invoice">
                            <label class="form-label" for="payment_date">
                                <?= $translations['payment_date'] ?>
                            </label>
                            <input type="date" class="form-control" id="payment_date">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success"
                            onclick="ChangeInvoiceStatus()"><?= $translations['save'] ?></button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bx bx-x d-block d-sm-none"></i>
                        <span class="d-none d-sm-block"><?= $translations['close'] ?></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= ROOT ?>/assets/js/bootstrap.bundle.min.js"></script>

    <script type="text/javascript">
        const payment_modal = new bootstrap.Modal(document.getElementById(`payment_modal`), {});
        let selected_id_client = -1;


        function loadDeferrals(client_id) {
            const tbody = document.getElementById(`deferrals_b2b`);
            selected_id_client = client_id;

            getJSON(`Document`, `getDeferralsByB2BClient/` + client_id, {}, `GET`, {})
                .then(function (res) {

                    console.log(res)

                    tbody.innerHTML = ``;

                    for (let i = 0; i < res.length; i++) {
                        const row = tbody.insertRow(tbody.rows.length);
                        if (res[i].was_paid === 0) {
                            row.classList.add(`bg-light-danger`);
                        }
                        row.insertCell(0).innerText = res[i].document_number;
                        row.insertCell(1).innerText = res[i].invoiced_date;
                        row.insertCell(2).innerText = res[i].due_date;
                        row.insertCell(3).innerText = res[i].days_left_to_pay;
                        row.insertCell(4).innerText = res[i].invoice_value;
                        row.insertCell(5).innerHTML = `<a href="<?=ROOT?>/Document/deferrals/pdf/${res[i].id}" class="btn btn-info" role="button"><?=$translations['pdf']?></a>`;

                        if (res[i].was_paid == 1) {
                            row.insertCell(6).innerText = `<?=$translations['paid']?>`;
                        } else {
                            row.insertCell(6).innerHTML = `<button class="btn btn-outline-success" onclick="RunPaidDeferralModal(${res[i].id})"><?=$translations['payment']?></button>`;
                        }

                    }

                })
                .catch();
        }

        function RunPaidDeferralModal(id_invoice) {
            document.getElementById(`id_invoice`).value = id_invoice;
            payment_modal.show();
        }

        function ChangeInvoiceStatus() {
            const payment_date_input = document.getElementById(`payment_date`);
            const id_invoice_input = document.getElementById(`id_invoice`);


            if (id_invoice_input && id_invoice_input.value !== ``) {
                const value = id_invoice_input.value;
                if (isNaN(value)) {
                    alert(`<?=$translations['invalid_value']?>`);
                    return
                }
            }

            if (payment_date_input && payment_date_input.value !== ``) {
                const value = payment_date_input.value;
                const date = new Date(value);

                // Sprawdzenie, czy obiekt Date jest prawidłowy
                if (!date instanceof Date && isNaN(date)) {
                    alert(`<?=$translations['invalid_date']?>`);
                    return
                }
            } else {
                alert(`<?=$translations['select_date']?>`);
                return
            }


            const data = {
                id: id_invoice_input.value,
                date_of_payment: payment_date_input.value
            }

            getJSON(`Document`, `paidDeferral`, data, `PATCH`, {
                [`Content-Type`]: `application/json`
            })
                .then(function (res) {
                    showSnack(true);
                    payment_modal.hide();

                    if (res) {
                        loadDeferrals(selected_id_client)
                    }
                })
                .catch();
        }

    </script>

    <?php else: ?>

        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['transactions'] ?></h4>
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
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title"></h4>
                                    <p class="text-subtitle text-muted"></p>
                                </div>
                                <div class="card-body">

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>

</div>
</div>


<?php $this->view("page_components/footer"); ?>
