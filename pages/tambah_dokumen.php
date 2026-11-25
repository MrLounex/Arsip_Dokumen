
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = "Tambah Dokumen";
$activePage = "dokumen";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $nomor = trim($_POST['nomor_dokumen'] ?? '');
    $judul = trim($_POST['judul_dokumen'] ?? '');
    $kategori = (int)($_POST['id_kategori'] ?? 0);
    $unit = ($_POST['id_unit'] ?? '') !== '' ? (int)$_POST['id_unit'] : null;
    $tanggal = $_POST['tanggal_dokumen'] ?: null;
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($judul === '' || $kategori <= 0) {
        $error = "Judul dan kategori dokumen wajib diisi.";
    } else {
        $upload = $_FILES['file_dokumen'] ?? null;
        $fileName = null;
        $temporaryPath = null;
        $fileSize = null;
        $fileType = null;

        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
            $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));

            if ($upload['error'] !== UPLOAD_ERR_OK) {
                $error = "Upload file gagal.";
            } elseif (!in_array($extension, $allowed, true)) {
                $error = "Format file harus PDF, DOC, DOCX, XLS, atau XLSX.";
            } elseif ($upload['size'] > 10 * 1024 * 1024) {
                $error = "Ukuran file maksimal 10 MB.";
            } else {
                $fileName = bin2hex(random_bytes(16)) . "." . $extension;
                $temporaryPath = $upload['tmp_name'];
                $fileSize = $upload['size'];
                $fileType = mime_content_type($temporaryPath) ?: 'application/octet-stream';
            }
        }

        if ($error === '') {
            $stmt = $conn->prepare("
                INSERT INTO dokumen
                (id_kategori, id_unit, id_user, nomor_dokumen,
                 judul_dokumen, tanggal_dokumen, deskripsi)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $userId = (int)$_SESSION['id_user'];

            $stmt->bind_param(
                "iiissss",
                $kategori,
                $unit,
                $userId,
                $nomor,
                $judul,
                $tanggal,
                $deskripsi
            );

            if ($stmt->execute()) {
                $documentId = $conn->insert_id;

                if ($fileName !== null) {
                    $uploadDirectory = dirname(__DIR__) . "/uploads/";

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $destination = $uploadDirectory . $fileName;

                    if (move_uploaded_file($temporaryPath, $destination)) {
                        $relativePath = "uploads/" . $fileName;
                        $originalName = basename($upload['name']);

                        $fileStmt = $conn->prepare("
                            INSERT INTO file_dokumen
                            (id_dokumen, nama_file, path_file, ukuran_file, tipe_file)
                            VALUES (?, ?, ?, ?, ?)
                        ");

                        $fileStmt->bind_param(
                            "issis",
                            $documentId,
                            $originalName,
                            $relativePath,
                            $fileSize,
                            $fileType
                        );

                        if (!$fileStmt->execute()) {
                            unlink($destination);
                            $conn->query("DELETE FROM dokumen WHERE id_dokumen = " . (int)$documentId);
                            $error = "Gagal menyimpan informasi file.";
                        }
                    } else {
                        $conn->query("DELETE FROM dokumen WHERE id_dokumen = " . (int)$documentId);
                        $error = "Gagal memindahkan file ke folder uploads.";
                    }
                }

                if ($error === '') {
                    header("Location: dokumen.php?status=success");
                    exit;
                }
            } else {
                $error = "Gagal menyimpan dokumen: " . $stmt->error;
            }
        }
    }
}

$kategoriList = $conn->query("SELECT * FROM kategori_arsip ORDER BY nama_kategori");
$unitList = $conn->query("SELECT * FROM unit_kerja ORDER BY nama_unit");

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Tambah Dokumen</h1>
    <p>Masukkan informasi dokumen yang ingin diarsipkan.</p>
</div>

<div class="panel form-panel">

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div class="form-grid">

            <div class="form-group">
                <label>Nomor Dokumen</label>
                <input type="text" name="nomor_dokumen"
                       placeholder="Contoh: DOC/001/2026">
            </div>

            <div class="form-group">
                <label>Judul Dokumen *</label>
                <input type="text" name="judul_dokumen"
                       placeholder="Masukkan judul dokumen" required>
            </div>

            <div class="form-group">
                <label>Kategori Arsip *</label>
                <select name="id_kategori" required>
                    <option value="">Pilih kategori</option>
                    <?php while ($k = $kategoriList->fetch_assoc()): ?>
                        <option value="<?= $k['id_kategori'] ?>">
                            <?= htmlspecialchars($k['nama_kategori']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Unit Kerja</label>
                <select name="id_unit">
                    <option value="">Pilih unit kerja</option>
                    <?php while ($u = $unitList->fetch_assoc()): ?>
                        <option value="<?= $u['id_unit'] ?>">
                            <?= htmlspecialchars($u['nama_unit']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Tanggal Dokumen</label>
                <input type="date" name="tanggal_dokumen">
            </div>

            <div class="form-group full-width">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="4"
                          placeholder="Masukkan keterangan dokumen..."></textarea>
            </div>

            <div class="form-group full-width">
                <label>Upload File (PDF, DOC, DOCX, XLS, XLSX)</label>
                <input type="file" name="file_dokumen"
                       accept=".pdf,.doc,.docx,.xls,.xlsx">
                <small>Maksimal 10 MB. File boleh dikosongkan.</small>
            </div>

        </div>

        <div class="form-actions">
            <a href="dokumen.php" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Dokumen</button>
        </div>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>
