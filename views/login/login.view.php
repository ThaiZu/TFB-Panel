<?php
$themeConfigPath = THEME_CONFIG_PATH . "/panel-theme-config.json";

if (file_exists($themeConfigPath)) {
    $themeConfig = json_decode(file_get_contents($themeConfigPath), true);
}
$backgroundColor = $themeConfig["background_color"] ?? "#ffffff";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atelier by... management panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/bootstrap.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/app.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/pages/auth.css">

    <style>
        :root {
            --background-color: <?= $backgroundColor ?>;
        }

        body{
            background-color: var(--background-color) !important;
        }
    </style>
</head>

<body>
    <div id="auth">
        <div class="row h-100">
            <div class="col-4"></div>
            <div class="col-4 d-flex justify-content-center align-items-center"  style="height: 80vh;">
                <div class="card border border-light-secondary shadow" style="width: 100%">
                    <div class="row">
                        <div class="col-8">
                            <h4 class="mx-4 mt-4 text-dark">Logging into the franchise panel</h4>
                        </div>
                        <div class="col-4">
                            <img class="float-end mx-4 mt-4" src="<?=SHARED_FILES_URL?>/franchise-images/admin-login-logo.jpg" width="70" height="70">
                        </div>
                        <div class="col-12">
                            <div class="card-content">
                                <div class="card-body px-3 py-4-5">
                <form method="POST">
                    <div class="form-group position-relative has-icon-left mb-4">
                        <input type="text" class="form-control form-control-xl <?= !empty($errors['login']) ? "is-invalid" : "" ?>" name="login" placeholder="Login">
                        <div class="form-control-icon">
                            <i class="bi bi-person"></i>
                        </div>
                    </div>

                    <?php if(!empty($errors['login'])): ?>
                        <div class="invalid-feedback">
                            <i class="bx bx-radio-circle"></i>
                            This is invalid state.
                        </div>
                    <?php endif; ?>

                    <div class="form-group position-relative has-icon-left mb-4">
                        <?php if(!empty($errors['password'])): ?>
                            <div class="invalid-feedback">
                                <i class="bx bx-radio-circle"></i>
                                <?=$errors['password']?>
                            </div>
                        <?php endif; ?>
                        <input type="password" class="form-control form-control-xl <?= !empty($errors['password']) ? "is-invalid" : "" ?>" name="password" placeholder="Password">
                        <div class="form-control-icon">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                    </div>

                    <button class="btn btn-dark btn-block btn-lg shadow-lg mt-5">Log in</button>
                </form>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
            <div class="col-12 text-center mt-5">
                <a href="<?=ROOT?>">Franchisee panel</a> | <a href="<?=ROOT_ADMIN?>">Admin panel</a>
            </div>
        </div>
    </div>

</body>

</html>
