<?php $this->view("page_components/header", ['pageTitle' => $translations['list_of_contact']]); ?>

<div class="page-heading">
    <h3><?= $translations['material_suppliers'] ?></h3>
</div>
<div class="page-content">
    <div class="section">

        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $translations['list_of_contact'] ?></h4>
            </div>
            <div class="card-content">
                <div class="card-body px-3 py-4-5">

                    <div class="row">
                        <div class="col-12">
                            <h3 class="text-center"><?= $supplier->getName() ?></h3>
                        </div>
                        <div class="col-12 mt-5">
                            <!-- FORMULARZ DODAWANIA -->
                            <form id="add-contact-form">
                                <div class="row">
                                    <input type="hidden" name="id_supplier" value="<?= $supplier->getId() ?>">
                                    <div class="col-md-3">
                                        <input class="form-control" name="name" placeholder="<?= $translations['name'] ?>" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="tel" class="form-control" name="phone" placeholder="<?= $translations['phone'] ?>" required pattern="^[0-9\-\+\s\(\)]{5,20}$">
                                    </div>
                                    <div class="col-md-3">
                                        <input type="email" class="form-control" name="email" placeholder="<?= $translations['email'] ?>" required>
                                    </div>
                                    <div class="col-md-1">
                                        <select class="form-select" name="locale" aria-label="<?= $translations['language'] ?>">
                                            <option value="fr">FR</option>
                                            <option value="nl">NL</option>
                                            <option value="en">EN</option>
                                            <option value="pl">PL</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <input class="form-control" name="note" placeholder="<?= $translations['note'] ?>">
                                    </div>
                                    <div class="col-md-1">
                                        <button class="btn btn-success" id="add-contact-btn" type="submit"><?= $translations['add'] ?></button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="row mt-5">
                        <div class="col-12">
                            <table class="table table-hover" id="contacts-table">
                                <thead>
                                <tr>
                                    <th><?= $translations['name'] ?></th>
                                    <th><?= $translations['phone'] ?></th>
                                    <th><?= $translations['email'] ?></th>
                                    <th><?= $translations['language'] ?></th>
                                    <th><?= $translations['note'] ?></th>
                                    <th colspan="2" class="text-center"><?= $translations['actions'] ?? '' ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (!empty($contacts)): ?>
                                    <?php foreach ($contacts as $contact): ?>
                                        <tr data-id="<?= $contact->getId() ?>">
                                            <td><input class="form-control" name="name" value="<?= htmlspecialchars($contact->getName()) ?>" required></td>
                                            <td><input type="tel" class="form-control" name="phone" value="<?= htmlspecialchars($contact->getPhone()) ?>" required pattern="^[0-9\-\+\s\(\)]{5,20}$"></td>
                                            <td><input type="email" class="form-control" name="email" value="<?= htmlspecialchars($contact->getEmail()) ?>" required></td>
                                            <td>
                                                <select class="form-select" name="locale" aria-label="<?= $translations['language'] ?>">
                                                    <?php foreach (['fr' => 'FR', 'nl' => 'NL', 'en' => 'EN', 'pl' => 'PL'] as $code => $label): ?>
                                                        <option value="<?= $code ?>" <?= $contact->getLocale() === $code ? 'selected' : '' ?>><?= $label ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td><input class="form-control" name="note" value="<?= htmlspecialchars($contact->getNote()) ?>"></td>
                                            <td>
                                                <button class="btn btn-warning edit-contact-btn" data-id="<?= $contact->getId() ?>" data-supplier-id="<?= $supplier->getId() ?>">
                                                    <?= $translations['edit'] ?>
                                                </button>
                                            </td>
                                            <td>
                                                <button class="btn btn-danger delete-contact-btn" data-id="<?= $contact->getId() ?>" data-supplier-id="<?= $supplier->getId() ?>">
                                                    <?= $translations['delete'] ?>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="col-12 mt-5">
                            <a href="<?=ROOT?>/material-suppliers" class="btn btn-secondary"><?=$translations['back']?></a>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>

<?php $this->view("page_components/footer"); ?>

<script type="module">

    document.getElementById('add-contact-form').addEventListener('submit', function (e) {
        e.preventDefault(); // zatrzymaj faktyczne wysłanie

        if (this.checkValidity()) {
            newContact();
        } else {
            // jeśli są błędy, przeglądarka je pokaże
            this.reportValidity();
        }
    });

    const addForm = document.querySelector('#add-contact-form');
    const contactsTable = document.querySelector('#contacts-table tbody');


    async function newContact(){
        const formData = new FormData(addForm);
        const data = Object.fromEntries(formData.entries());

        const res = await api('/ajax/material-supplier-contacts', {
            method: 'POST',
            data
        });

        showSnack(res.ok)

        if (res.ok) {
            location.reload(); // lub dynamiczne dodanie wiersza do tabeli
        } else {
            alert(<?= json_encode($translations['contact_add_failed'], JSON_HEX_TAG) ?>);
        }
    }


    document.querySelectorAll('.edit-contact-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const row = btn.closest('tr');

            const inputs = row.querySelectorAll('input');

            let allValid = true;
            inputs.forEach(input => {
                if (!input.checkValidity()) {
                    allValid = false;
                    input.reportValidity();
                }
            });

            if (!allValid) return;

            const id = btn.dataset.id;

            const data = {
                name: row.querySelector('[name="name"]').value,
                phone: row.querySelector('[name="phone"]').value,
                email: row.querySelector('[name="email"]').value,
                locale: row.querySelector('[name="locale"]').value,
                note: row.querySelector('[name="note"]').value,
                id_supplier: btn.dataset.supplierId
            };

            const res = await api(`/ajax/material-supplier-contacts/${id}`, {
                method: 'PATCH',
                data
            });
            showSnack(res.ok)

            if (!res.ok) {
                showSnack(res.ok)
            }
        });
    });

    document.querySelectorAll('.delete-contact-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm("<?= $translations['are_you_sure'] ?? 'are_you_sure' ?>")) return;

            const id = btn.dataset.id;

            const res = await api(`/ajax/material-supplier-contacts/${id}`, {
                method: 'DELETE'
            });

            if (res.ok) {
                btn.closest('tr').remove();
            }
            showSnack(res.ok)

        });
    });
</script>
