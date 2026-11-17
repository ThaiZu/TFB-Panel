<div id="snackbar"></div>
<footer>
    <!--    <div class="footer clearfix mb-0 text-muted">-->
    <!--        <div class="float-start">-->
    <!--            <p>2021 &copy; Mazer</p>-->
    <!--        </div>-->
    <!--        <div class="float-end">-->
    <!--            <p>Crafted with <span class="text-danger"><i class="bi bi-heart-fill icon-mid"></i></span>-->
    <!--                by <a href="https://ahmadsaugi.com">Saugi</a></p>-->
    <!--        </div>-->
    <!--    </div>-->
</footer>
</div>
</div>
</div>
<?php require __DIR__ . '/pwa_sw.php'; ?>

<script src="<?=ROOT?>/assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
<script src="<?=ROOT?>/assets/js/bootstrap.bundle.min.js"></script>
<script src="<?=ROOT?>/assets/js/main.js"></script>
<script src="<?=ROOT?>/assets/js/functions.js"></script>
<script src="<?=ROOT?>/assets/vendors/sweetalert2/sweetalert2.all.min.js"></script>
<script src="<?=ROOT?>/assets/vendors/choices.js/choices.min.js"></script>

<script type="module" src="<?=ROOT?>/assets/js/modules.js"></script>


<script>
    function showSnack(resp, message = "<?=$translations['error']?>") {

        var x = document.getElementById("snackbar");

        if(resp === true || resp === "true"){

            //if statement to check if message is set
            if(message === "<?=$translations['error']?>"){
                x.innerText = "<?=$translations['success']?>";
            } else {
                x.innerText = message;
            }
            x.style.backgroundColor = '#4cd038';
        } else {
            x.innerText = message;
            x.style.backgroundColor = '#ff6666';
        }
        x.className = "show";

        // After 3 seconds, remove the show class from DIV
        setTimeout(function(){ x.className = x.className.replace("show", ""); }, 3000);
    }

    (function () {        console.log("XD")

        const isPwa =
            window.matchMedia('(display-mode: standalone)').matches ||
            window.navigator.standalone === true;

        const desiredMode = isPwa ? 'pwa' : 'panel';

        const currentMode = document.cookie
            .split('; ')
            .find(row => row.startsWith('app_mode='))
            ?.split('=')[1];

        if (currentMode !== desiredMode) {
            api(`/app-context/mode`, {
                method: 'POST',
                body: JSON.stringify({ appMode: desiredMode })
            }).then(() => {
                location.reload(); // KLUCZOWE
            });
        }
    })();

    document.addEventListener('DOMContentLoaded', function () {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    }, false);

    /**
     * Usuwa wszystkie klucze powiadomień z localStorage (wszystkich sklepów).
     * Wywoływana przy wylogowaniu, aby kolejny zalogowany użytkownik
     * nie widział powiadomień poprzedniej sesji.
     */
    function clearNotificationsCache() {
        const keysToRemove = [];
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key && (key.startsWith('notifications_cache_') || key.startsWith('notifications_read_')
                || key === 'notifications_cache' || key === 'notifications_read')) {
                keysToRemove.push(key);
            }
        }
        keysToRemove.forEach(k => localStorage.removeItem(k));
    }



</script>
<?= $task_reminder_markup ?? '' ?>
</body>

</html>