<?php
// TEMPORARY — remove after fixing the error
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'config/routes.php';
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    redirectRoute('dashboard');
} else {
    redirectRoute('login');
}
exit;
