
<?php 
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

if (isset($_SESSION['id_user'])) {
    header("Location: pages/dashboard.php");
} else {
    header("Location: login.php");
}
exit;
