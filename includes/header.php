
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? "Dashboard";
$activePage = $activePage ?? "dashboard";
$namaUser = $_SESSION['nama_lengkap'] ?? 'Admin';
$namaRole = $_SESSION['nama_role'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Arsip Dokumen</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="app-container">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">A</div>
            <div>
                <h2>Arsip<span>Dokumen</span></h2>
                <small>Document Management</small>
            </div>
        </div>
