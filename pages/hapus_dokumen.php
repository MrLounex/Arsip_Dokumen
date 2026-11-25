
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dokumen.php");
    exit;
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    die("Permintaan tidak valid.");
}

$id = (int)($_POST['id'] ?? 0);

$stmt = $conn->prepare("SELECT path_file FROM file_dokumen WHERE id_dokumen = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$files = $stmt->get_result();

$paths = [];

while ($file = $files->fetch_assoc()) {
    $paths[] = $file['path_file'];
}

$conn->begin_transaction();

try {
    $deleteFiles = $conn->prepare("DELETE FROM file_dokumen WHERE id_dokumen = ?");
    $deleteFiles->bind_param("i", $id);
    $deleteFiles->execute();

    $deleteDocument = $conn->prepare("DELETE FROM dokumen WHERE id_dokumen = ?");
    $deleteDocument->bind_param("i", $id);
    $deleteDocument->execute();

    $conn->commit();

    $uploadDirectory = realpath(dirname(__DIR__) . "/uploads");

    if ($uploadDirectory) {
        foreach ($paths as $path) {
            $fullPath = realpath(dirname(__DIR__) . "/" . $path);

            if ($fullPath && strpos($fullPath, $uploadDirectory . DIRECTORY_SEPARATOR) === 0 && is_file($fullPath)) {
                unlink($fullPath);
            }
        }
    }

    header("Location: dokumen.php?status=deleted");
    exit;

} catch (Throwable $e) {
    $conn->rollback();
    die("Gagal menghapus dokumen: " . htmlspecialchars($e->getMessage()));
}
