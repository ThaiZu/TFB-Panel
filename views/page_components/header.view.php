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

    <title><?= isset($pageTitle) ? $pageTitle : "Default Title"?></title>
    <link rel="icon" href="<?=SHARED_FILES_URL?>/tfb-images/favicon.ico" sizes="any"> <!-- fallback -->

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/bootstrap.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/app.css">
    <link rel="shortcut icon" href="<?=ROOT?>/assets/images/favicon.svg" type="image/x-icon">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/snackbarStyle.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/custom.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/dripicons/webfont.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/pages/dripicons.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/choices.js/choices.min.css" />

    <link rel="stylesheet" href="<?=ROOT?>/assets/css/filepond.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/filepond-plugin-image-preview.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/application-email.css">

    <style>
        :root {
            --background-color: <?= $backgroundColor ?>;
        }

        body{
            background-color: var(--background-color) !important;
        }
    </style>
    
    <!-- DISABLE ENTER ON EVERY PAGE -->
    <script>
        window.addEventListener('keydown',function(e) {
            if (e.keyIdentifier=='U+000A' || e.keyIdentifier=='Enter' || e.keyCode==13) {
                if (e.target.nodeName=='INPUT' && e.target.type=='text') {
                    e.preventDefault();

                    return false;
                }
            }
        }, true);
    </script>
</head>

<body>
<div id="app">
    <?php $this->view("page_components/sidebar"); ?>


    <div id="main" class='layout-navbar'>
        <header class='mb-3'>
            <?php $this->view("page_components/navbar"); ?>
        </header>
        <div id="main-content">
