
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT nama_file, path_file, tipe_file
    FROM file_dokumen
    WHERE id_file = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$file = $stmt->get_result()->fetch_assoc();

if (!$file) {
    http_response_code(404);
    exit("File tidak ditemukan.");
}

$uploadDirectory = realpath(dirname(__DIR__) . "/uploads");
$filePath = realpath(dirname(__DIR__) . "/" . $file['path_file']);

if (
    !$uploadDirectory ||
    !$filePath ||
    strpos($filePath, $uploadDirectory . DIRECTORY_SEPARATOR) !== 0 ||
    !is_file($filePath)
) {
    http_response_code(404);
    exit("File tidak tersedia.");
}

$mime = $file['tipe_file'] ?: 'application/octet-stream';

header("Content-Type: " . $mime);
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['nama_file']));
header("Content-Length: " . filesize($filePath));
header("X-Content-Type-Options: nosniff");

readfile($filePath);
exit;
