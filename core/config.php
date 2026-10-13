<?php

require_once 'vendor/autoload.php';
//use Dotenv\Dotenv;
//// Załaduj .env
//$dotenv = Dotenv::createImmutable(__DIR__ . '/../../', null, false);
//$dotenv->load();

if($_SERVER['SERVER_NAME'] == 'localhost')
{
    define('API_BASE_URL', 'http://localhost/tfb_api/v1');
    define('ROOT', 'http://localhost/tfb/public');
    define('JWT_SECRET_KEY', 'ThaiZu');
    define('JWT_TOKEN_EXPIRY', 3600);
    define('JWT_REFRESH_TOKEN_EXPIRY', 86400);
}else {
//	define('APIPREFIXE', 'https://franchiseatelier.com/tfb_api/v1');
//    define('APIPREFIXE', 'https://api.tfbuddy.com/v1');
    //define('ROOT', 'https://franchiseatelier.com/tfb_admin/public');
//    define('ROOT', (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['SERVER_NAME'] . '/panel');

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        ? 'https://' : 'http://';

    $host = $_SERVER['HTTP_HOST']; // zamiast SERVER_NAME

    define('ROOT', $scheme . $host . '/panel');
    define('ROOT_ADMIN', $scheme . $host . '/admin');
    define('ROOT_SUPPLIER', $scheme . $host . '/supplier');
    define('ROOT_CONSULTANT', $scheme . $host . '/consultant');
    define('API_BASE_URL', $scheme . $host . '/api/v1');
    define('SHARED_FILES_URL', $scheme . $host . '/shared-assets');


    define('THEME_CONFIG_PATH', realpath(__DIR__ . "/../../shared"));

//    define('API_BASE_URL', (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['SERVER_NAME'] . '/api/v1');
    define('JWT_SECRET_KEY', 'ThaiZu');
    define('JWT_TOKEN_EXPIRY', 3600);
    define('JWT_REFRESH_TOKEN_EXPIRY', 86400);




}

define('DEFAULT_LANGUAGE', $_ENV['APP_DESC']);
define('CURRENCY', $_ENV['CURRENCY']);
define('APP_CURRENCY_SYMBOL', $_ENV['CURRENCY_SYMBOL']);

const APP_NAME = "My Webiste";
const APP_DESC = "Best website on the planet";

/** true means show errors **/
const DEBUG = true;
//test