<?php

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'traffic_system');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

if (!defined('SITE_NAME')) define('SITE_NAME', 'نظام المخالفات المرورية - تونس');
if (!defined('SITE_URL')) define('SITE_URL', 'http://localhost/traffic-system');
if (!defined('CURRENCY')) define('CURRENCY', 'د.ت');


if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


error_reporting(E_ALL);
ini_set('display_errors', 1);


date_default_timezone_set('Africa/Tunis');
?>