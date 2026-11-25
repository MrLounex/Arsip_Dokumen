
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

function cekRole($role) {
    return isset($_SESSION['nama_role']) &&
           $_SESSION['nama_role'] === $role;
}
