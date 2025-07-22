<?php $this->view("page_components/header"); ?>

<div class="page-heading">
    <h3><?=$translations['email_template']?></h3>
</div>
<div class="page-content">
    <div class="section">

        <?php if($action=="invoice"):?>

            <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/summernote/summernote-lite.min.css">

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
                                            <input type="text" class="form-control" name="email_bc" id="email_bc" value="<?=$template->getEmailBC()?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label" for="email_subject">
                                                <?=$translations['bcc']?>
                                            </label>
                                            <input type="text" class="form-control" name="email_bcc" id="email_bcc" value="<?=$template->getEmailBCC()?>">
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <label class="form-label" for="email_subject">
                                                <?=$translations['subject']?>
                                            </label>
                                            <div id="email_subject"><?=$template->getSubjectContent()?></div>
                                        </div>
                                    </div>

                                    <div class="row mt-5">
                                        <div class="col-12">
                                            <label class="form-label" for="email_body">
                                                <?=$translations['body']?>
                                            </label>
                                            <div id="email_body"><?=$template->getBodyContent()?></div>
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
                                        <div class="col-6">
                                            <button class="btn btn-success" onclick="saveTemplate()"><?=$translations['save']?></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        <?php endif; ?>

                    </div>
                </div>
            </div>

            <script src="<?=ROOT?>/assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
            <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>

            <script src="<?=ROOT?>/assets/vendors/jquery/jquery.min.js"></script>
            <script src="<?=ROOT?>/assets/vendors/summernote/summernote-lite.min.js"></script>
            <script>

                $('#email_franchisor_additional_body').summernote('disable');
                $('#email_franchisor_additional_body').siblings('.note-editor').find('.note-toolbar').hide();


                function saveTemplate(){
                    var htmlContent = $("#email_subject").summernote("code");
                    var tempDiv = document.createElement("div");
                    tempDiv.innerHTML = htmlContent;
                    var plainTextSubject = tempDiv.textContent || tempDiv.innerText || "";
                    var plainTextBody = $("#email_body").summernote("code")
                    var plainTextAdditBody = $("#email_franchisee_additional_body").summernote("code")
                    const emailBc = document.getElementById('email_bc').value;
                    const emailBcc = document.getElementById('email_bcc').value;


                    const data = {
                        "id" : document.getElementById('id_template').value,
                        "id_email_type" : 1,
                        "email_bc" : emailBc,
                        "email_bcc" : emailBcc,
                        "subject_content" : plainTextSubject,
                        "body_content" : plainTextBody,
                        "franchisee_additional_body" : plainTextAdditBody
                    }

                    getJSON('Email', 'updateTemplate', data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            showSnack(res);
                        })
                        .catch();
                }

                $('#email_body').summernote({
                    tabsize: 2,
                    height: 120,
                    disableDragAndDrop: true,
                    toolbar: [
                        ['style', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                        ['font', ['fontname', 'fontsize', 'color']],
                        ['para', ['ul', 'ol', 'paragraph']],
                        ['insert', ['link']],
                        ['view', ['codeview', 'help']]
                    ],
                    hint: {
                        words: [
                            '{{ client_name }}',
                            '{{ franchise_name }}',
                            '{{ invoice_number }}',
                            '{{ invoice_date }}'],
                        match: /(\{\{\s*\w*)$/,

                        search: function (keyword, callback) {
                            callback($.grep(this.words, function (item) {
                                return item.indexOf(keyword) === 0;
                            }));
                        }
                    }
                })


                $('#email_franchisee_additional_body').summernote({
                    tabsize: 2,
                    height: 120,
                    disableDragAndDrop: true,
                    toolbar: [
                        ['style', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                        ['font', ['fontname', 'fontsize', 'color']],
                        ['para', ['ul', 'ol', 'paragraph']],
                        ['insert', ['link']],
                        ['view', ['codeview', 'help']]
                    ],
                    hint: {
                        words: [
                            '{{ client_name }}',
                            '{{ franchise_name }}',
                            '{{ invoice_number }}',
                            '{{ invoice_date }}'],
                        match: /(\{\{\s*\w*)$/,

                        search: function (keyword, callback) {
                            callback($.grep(this.words, function (item) {
                                return item.indexOf(keyword) === 0;
                            }));
                        }
                    }
                })

                $("#email_subject").summernote({
                    height: 100,
                    toolbar: false,
                    hint: {
                        words: [
                            '{{ client_name }}',
                            '{{ franchise_name }}',
                            '{{ invoice_number }}',
                            '{{ invoice_date }}'],
                        match: /(\{\{\s*\w*)$/,

                        search: function (keyword, callback) {
                            callback($.grep(this.words, function (item) {
                                return item.indexOf(keyword) === 0;
                            }));
                        }
                    }
                });

            </script>

        <?php elseif($action == "reminder"): ?>

        <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/summernote/summernote-lite.min.css">

            <div class="row">
                <div class="col-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['soft_reminder_template']?></h4>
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

                                    <div class="row">
                                        <div class="col-1"></div>
                                        <div class="col-10">
                                            <div class="row">
                                                <div class="col-6">
                                                    <label class="form-label" for="soft_email_bc">
                                                        <?=$translations['bc']?>
                                                    </label>
                                                    <input type="text" class="form-control" name="soft_email_bc" id="soft_email_bc" value="<?=$soft_reminder_template->getEmailBC()?>">
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label" for="soft_email_bcc">
                                                        <?=$translations['bcc']?>
                                                    </label>
                                                    <input type="text" class="form-control" name="soft_email_bcc" id="soft_email_bcc" value="<?=$soft_reminder_template->getEmailBCC()?>">
                                                </div>
                                            </div>

                                            <div class="row mt-4">
                                                <div class="col-12">
                                                    <label class="form-label" for="soft_email_subject">
                                                        <?=$translations['subject']?>
                                                    </label>
                                                    <div id="soft_email_subject"><?=$soft_reminder_template->getSubjectContent()?></div>
                                                </div>
                                            </div>

                                            <div class="row mt-5">
                                                <div class="col-12">
                                                    <label class="form-label" for="soft_email_body">
                                                        <?=$translations['body']?>
                                                    </label>
                                                    <div id="soft_email_body"><?=$soft_reminder_template->getBodyContent()?></div>
                                                </div>
                                            </div>


                                            <div class="row mt-5">
                                                <div class="col-6">
                                                    <button class="btn btn-success" onclick="saveSoftTemplate(<?=$soft_reminder_template->getId()?>)"><?=$translations['save']?></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                <?php endif; ?>

                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><?=$translations['hard_reminder_template']?></h4>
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

                                    <div class="row">
                                        <div class="col-1"></div>
                                        <div class="col-10">
                                            <div class="row">
                                                <div class="col-6">
                                                    <label class="form-label" for="hard_email_bc">
                                                        <?=$translations['bc']?>
                                                    </label>
                                                    <input type="text" class="form-control" name="hard_email_bc" id="hard_email_bc" value="<?=$hard_reminder_template->getEmailBC()?>">
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label" for="hard_email_bcc">
                                                        <?=$translations['bcc']?>
                                                    </label>
                                                    <input type="text" class="form-control" name="hard_email_bcc" id="hard_email_bcc" value="<?=$hard_reminder_template->getEmailBCC()?>">
                                                </div>
                                            </div>

                                            <div class="row mt-4">
                                                <div class="col-12">
                                                    <label class="form-label" for="hard_email_subject">
                                                        <?=$translations['subject']?>
                                                    </label>
                                                    <div id="hard_email_subject"><?=$hard_reminder_template->getSubjectContent()?></div>
                                                </div>
                                            </div>

                                            <div class="row mt-5">
                                                <div class="col-12">
                                                    <label class="form-label" for="hard_email_body">
                                                        <?=$translations['body']?>
                                                    </label>
                                                    <div id="hard_email_body"><?=$hard_reminder_template->getBodyContent()?></div>
                                                </div>
                                            </div>


                                            <div class="row mt-5">
                                                <div class="col-6">
                                                    <button class="btn btn-success" onclick="saveHardTemplate(<?=$hard_reminder_template->getId()?>)"><?=$translations['save']?></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                <?php endif; ?>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script src="<?=ROOT?>/assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
            <script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>

            <script src="<?=ROOT?>/assets/vendors/jquery/jquery.min.js"></script>
            <script src="<?=ROOT?>/assets/vendors/summernote/summernote-lite.min.js"></script>
            <script>

                $('#soft_email_body').summernote({
                    tabsize: 2,
                    height: 120,
                    disableDragAndDrop: true,
                    toolbar: [
                        ['style', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                        ['font', ['fontname', 'fontsize', 'color']],
                        ['para', ['ul', 'ol', 'paragraph']],
                        ['insert', ['link']],
                        ['view', ['codeview', 'help']]
                    ],
                    hint: {
                        words: [
                            '{{ client_name }}',
                            '{{ franchise_name }}',
                            '{{ dates_and_invoice_numbers }}'],
                        match: /(\{\{\s*\w*)$/,

                        search: function (keyword, callback) {
                            callback($.grep(this.words, function (item) {
                                return item.indexOf(keyword) === 0;
                            }));
                        }
                    }
                })

                $('#hard_email_body').summernote({
                    tabsize: 2,
                    height: 120,
                    disableDragAndDrop: true,
                    toolbar: [
                        ['style', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                        ['font', ['fontname', 'fontsize', 'color']],
                        ['para', ['ul', 'ol', 'paragraph']],
                        ['insert', ['link']],
                        ['view', ['codeview', 'help']]
                    ],
                    hint: {
                        words: [
                            '{{ client_name }}',
                            '{{ franchise_name }}',
                            '{{ dates_and_invoice_numbers }}'],
                        match: /(\{\{\s*\w*)$/,

                        search: function (keyword, callback) {
                            callback($.grep(this.words, function (item) {
                                return item.indexOf(keyword) === 0;
                            }));
                        }
                    }
                })

                $("#soft_email_subject").summernote({
                    height: 100,
                    toolbar: false,
                    hint: {
                        words: [
                            '{{ client_name }}',
                            '{{ franchise_name }}'],
                        match: /(\{\{\s*\w*)$/,

                        search: function (keyword, callback) {
                            callback($.grep(this.words, function (item) {
                                return item.indexOf(keyword) === 0;
                            }));
                        }
                    }
                });

                $("#hard_email_subject").summernote({
                    height: 100,
                    toolbar: false,
                    hint: {
                        words: [
                            '{{ client_name }}',
                            '{{ franchise_name }}'],
                        match: /(\{\{\s*\w*)$/,

                        search: function (keyword, callback) {
                            callback($.grep(this.words, function (item) {
                                return item.indexOf(keyword) === 0;
                            }));
                        }
                    }
                });

                function saveSoftTemplate(id_template){
                    var htmlContent = $("#soft_email_subject").summernote("code");
                    var tempDiv = document.createElement("div");
                    tempDiv.innerHTML = htmlContent;
                    var plainTextSubject = tempDiv.textContent || tempDiv.innerText || "";
                    var plainTextBody = $("#soft_email_body").summernote("code")
                    const emailBc = document.getElementById('soft_email_bc').value;
                    const emailBcc = document.getElementById('soft_email_bcc').value;

                    const data = {
                        "id" : id_template,
                        "id_email_type" : 2,
                        "email_bc" : emailBc,
                        "email_bcc" : emailBcc,
                        "subject_content" : plainTextSubject,
                        "body_content" : plainTextBody
                    }

                    saveTemplate(data);
                }

                function saveHardTemplate(id_template){
                    var htmlContent = $("#hard_email_subject").summernote("code");
                    var tempDiv = document.createElement("div");
                    tempDiv.innerHTML = htmlContent;
                    var plainTextSubject = tempDiv.textContent || tempDiv.innerText || "";
                    var plainTextBody = $("#hard_email_body").summernote("code")
                    const emailBc = document.getElementById('hard_email_bc').value;
                    const emailBcc = document.getElementById('hard_email_bcc').value;

                    const data = {
                        "id" : id_template,
                        "id_email_type" : 3,
                        "email_bc" : emailBc,
                        "email_bcc" : emailBcc,
                        "subject_content" : plainTextSubject,
                        "body_content" : plainTextBody
                    }


                    saveTemplate(data);
                }

                function saveTemplate(data){

                    getJSON('Email', 'updateTemplate', data, 'PATCH', {
                        'Content-Type': 'application/json'
                    })
                        .then(function(res){
                            showSnack(res);
                        })
                        .catch();
                }

            </script>

        <?php else: ?>



        <?php endif; ?>

    </div>
</div>



<?php $this->view("page_components/footer"); ?>
