<?php $this->view("page_components/header", ['pageTitle' => $translations['invoice_email_template']]); ?>


<link rel="stylesheet" href="<?=ROOT?>/assets/vendors/summernote/summernote-lite.min.css">
<link rel="stylesheet" href="<?=ROOT?>/assets/css/modules/sticky-hint-email-template.css">

<div class="card">
    <div class="card-header">
        <h4 class="card-title"><?=$translations['invoice_email_template']?></h4>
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
            <?php else: ?>

                <input type="hidden" id="id_template" value="<?=$template->getId()?>">

                <div class="row">
                    <div class="col-2"></div>
                    <div class="col-8">
                        <div class="row">
                            <div class="col-6">
                                <label class="form-label" for="email_subject">
                                    <?=$translations['bc']?>
                                </label>
                                <input type="text" class="form-control" name="email_bc" id="email_bc" value="<?=$template->getBC()?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="email_subject">
                                    <?=$translations['bcc']?>
                                </label>
                                <input type="text" class="form-control" name="email_bcc" id="email_bcc" value="<?=$template->getBCC()?>">
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <label class="form-label" for="email_subject">
                                    <?=$translations['subject']?>
                                </label>
                                <div id="email_subject"><?=$template->getSubject()?></div>
                            </div>
                        </div>

                        <div class="row mt-5">
                            <div class="col-12">
                                <label class="form-label" for="email_body">
                                    <?=$translations['body']?>
                                </label>
                                <div id="email_body"><?=$template->getBody()?></div>
                            </div>
                        </div>

                        <div class="row mt-5">
                            <div class="col-12">
                                <label class="form-label" for="email_franchisee_additional_body">
                                    <?=$translations['additional_franchisee_body']?>
                                </label>
                                <div id="email_franchisee_additional_body"><?=$template->getFranchiseeAdditionalBody()?></div>
                            </div>
                        </div>

                        <div class="row mt-5">
                            <div class="col-12">
                                <label class="form-label" for="email_franchisor_additional_body">
                                    <?=$translations['additional_franchisor_body']?>
                                </label>
                                <div id="email_franchisor_additional_body"><?=$template->getFranchisorAdditionalBody()?></div>
                            </div>
                        </div>

                        <div class="row mt-5">
                            <div class="col-12">
                                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#emailPreviewModal" onclick="prepareEmailPreview()"><?=$translations['show_preview']?></button>

                                <button class="btn btn-success float-end" onclick="if(validateTemplateVariables()) saveTemplate()"><?=$translations['save']?></button>
                            </div>
                        </div>
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<div class="modal fade" id="emailPreviewModal" tabindex="-1" aria-labelledby="emailPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="emailPreviewModalLabel"><?=$translations['email_preview']?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
            </div>
            <div class="modal-body">
                <div><h3><?=$translations['subject']?>:</h3></div>
                <div id="email-preview-subject" class="mb-4 mt-4"></div>

                <div class="mt-5"><h3><?=$translations['body']?>:</h3></div>
                <div id="email-preview-body" class="mt-4"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?=$translations['close']?></button>
            </div>
        </div>
    </div>
</div>

<div id="template-hints-box">
    <strong><?=$translations['hints']?>:</strong>
    <ul id="template-hints-list"></ul>
</div>

<script>
    window.translations = <?= json_encode([
        'click_to_copy' => $translations['click_to_copy'] ?? 'click_to_copy',
        'copied_to_clipboard' => $translations['copied_to_clipboard'] ?? 'copied_to_clipboard',
        'use_shortcout_to_paste' => $translations['use_shortcout_to_paste'] ?? 'use_shortcout_to_paste',
        'copy_failure' => $translations['copy_failure'] ?? 'copy_failure',
        'subject' => $translations['subject'] ?? 'subject',
        'body' => $translations['body'] ?? 'body',
        'additional_franchisee_body' => $translations['additional_franchisee_body'] ?? 'additional_franchisee_body',
        'additional_franchisor_body' => $translations['additional_franchisor_body'] ?? 'additional_franchisor_body',
        'field' => $translations['field'] ?? 'field',
        'contains_unknown_variable' => $translations['contains_unknown_variable'] ?? 'contains_unknown_variable'
    ]) ?>;
</script>

<script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>

<script src="<?=ROOT?>/assets/vendors/jquery/jquery.min.js"></script>
<script src="<?=ROOT?>/assets/vendors/summernote/summernote-lite.min.js"></script>
<script src="<?=ROOT?>/assets/js/modules/email.js"></script>
<script>


    const currentWords = [
        '[[ client_contact_name ]]',
        '[[ total_ttc ]]',
        '[[ due_date ]]',
        '[[ invoiced_date ]]',
        '[[ iban ]]',
        '[[ bic ]]',
        '[[ swift ]]',
        '[[ franchise_email ]]',
        '[[ franchise_phone ]]',
        '[[ franchise_name ]]',
        '[[ invoice_number ]]'
    ];

    const hintDescriptions = {
        '[[ client_contact_name ]]': `<?=$translations['client_name_hint']?>`,
        '[[ total_ttc ]]': `<?=$translations['total_ttc_hint']?>`,
        '[[ due_date ]]': `<?=$translations['due_date_hint']?>`,
        '[[ invoiced_date ]]': `<?=$translations['invoice_date_hint']?>`,
        '[[ iban ]]': `<?=$translations['iban_hint']?>`,
        '[[ bic ]]': `<?=$translations['bic_swift_hint']?>`,
        '[[ swift ]]': `<?=$translations['bic_swift_hint']?>`,
        '[[ franchise_email ]]': `<?=$translations['franchise_email_hint']?>`,
        '[[ franchise_phone ]]': `<?=$translations['franchise_phone_hint']?>`,
        '[[ franchise_name ]]': `<?=$translations['franchise_name_hint']?>`,
        '[[ invoice_number ]]': `<?=$translations['invoice_number_hint']?>`
    };

    const sampleData = {
        '[[ client_contact_name ]]': 'John Doe',
        '[[ total_ttc ]]': '1234.00',
        '[[ due_date ]]': '14.07.2025',
        '[[ invoiced_date ]]': '08.07.2025',
        '[[ iban ]]': 'XX76 1234 5678 9012 3456 7890 123',
        '[[ bic ]]': 'ABCDEFGH',
        '[[ swift ]]': 'ABCDEFGH',
        '[[ franchise_email ]]': 'franchise@test.xx',
        '[[ franchise_phone ]]': '+256 1 23 45 67 89',
        '[[ franchise_name ]]': 'XYZ',
        '[[ invoice_number ]]': 'FV/07/2025/123',
    };

    initSummernote('#email_body', currentWords);
    initSummernote('#email_franchisee_additional_body', currentWords);
    initSummernote('#email_subject', currentWords, {
        height: 100,
        toolbar: false
    });
    initSummernote('#email_franchisor_additional_body', currentWords);
    disableSummernote('#email_body');
    disableSummernote('#email_subject');
    disableSummernote('#email_franchisor_additional_body');
    renderTemplateHints(currentWords);

</script>

<?php $this->view("page_components/footer"); ?>
