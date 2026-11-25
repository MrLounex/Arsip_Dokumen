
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

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM dokumen WHERE id_dokumen = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$dokumen = $stmt->get_result()->fetch_assoc();

if (!$dokumen) {
    die("Dokumen tidak ditemukan.");
}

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

    $upload = $_FILES['file_dokumen'] ?? null;
    $fileName = null;

    if ($judul === '' || $kategori <= 0) {
        $error = "Judul dan kategori wajib diisi.";
    }

    if ($error === '' && $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
        $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));

        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $error = "Upload file gagal.";
        } elseif (!in_array($extension, $allowed, true)) {
            $error = "Format file tidak didukung.";
        } elseif ($upload['size'] > 10 * 1024 * 1024) {
            $error = "Ukuran file maksimal 10 MB.";
        } else {
            $fileName = bin2hex(random_bytes(16)) . "." . $extension;
        }
    }

    if ($error === '') {
        $update = $conn->prepare("
            UPDATE dokumen
            SET id_kategori = ?, id_unit = ?, nomor_dokumen = ?,
                judul_dokumen = ?, tanggal_dokumen = ?, deskripsi = ?
            WHERE id_dokumen = ?
        ");

        $update->bind_param(
            "iissssi",
            $kategori,
            $unit,
            $nomor,
            $judul,
            $tanggal,
            $deskripsi,
            $id
        );

        if ($update->execute()) {
            if ($fileName !== null) {
                $directory = dirname(__DIR__) . "/uploads/";

                if (!is_dir($directory)) {
                    mkdir($directory, 0755, true);
                }

                $destination = $directory . $fileName;

                if (move_uploaded_file($upload['tmp_name'], $destination)) {
                    $relativePath = "uploads/" . $fileName;
                    $originalName = basename($upload['name']);
                    $size = $upload['size'];
                    $type = mime_content_type($destination) ?: 'application/octet-stream';

                    $fileStmt = $conn->prepare("
                        INSERT INTO file_dokumen
                        (id_dokumen, nama_file, path_file, ukuran_file, tipe_file)
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    $fileStmt->bind_param(
                        "issis",
                        $id,
                        $originalName,
                        $relativePath,
                        $size,
                        $type
                    );

                    if (!$fileStmt->execute()) {
                        unlink($destination);
                        $error = "Gagal menyimpan informasi file.";
                    }
                } else {
                    $error = "Gagal mengunggah file.";
                }
            }

            if ($error === '') {
                header("Location: detail_dokumen.php?id=" . $id);
                exit;
            }
        } else {
            $error = "Gagal memperbarui dokumen.";
        }
    }

    $dokumen = array_merge($dokumen, [
        'nomor_dokumen' => $nomor,
        'judul_dokumen' => $judul,
        'id_kategori' => $kategori,
        'id_unit' => $unit,
        'tanggal_dokumen' => $tanggal,
        'deskripsi' => $deskripsi
    ]);
}

$kategoriList = $conn->query("SELECT * FROM kategori_arsip ORDER BY nama_kategori");
$unitList = $conn->query("SELECT * FROM unit_kerja ORDER BY nama_unit");

$pageTitle = "Edit Dokumen";
$activePage = "dokumen";

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Edit Dokumen</h1>
    <p>Perbarui informasi dokumen arsip.</p>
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
                       value="<?= htmlspecialchars($dokumen['nomor_dokumen'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Judul Dokumen *</label>
                <input type="text" name="judul_dokumen"
                       value="<?= htmlspecialchars($dokumen['judul_dokumen']) ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Kategori *</label>
                <select name="id_kategori" required>
                    <?php while ($k = $kategoriList->fetch_assoc()): ?>
                        <option value="<?= $k['id_kategori'] ?>"
                            <?= $dokumen['id_kategori'] == $k['id_kategori'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_kategori']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Unit Kerja</label>
                <select name="id_unit">
                    <option value="">Tanpa Unit Kerja</option>
                    <?php while ($u = $unitList->fetch_assoc()): ?>
                        <option value="<?= $u['id_unit'] ?>"
                            <?= $dokumen['id_unit'] == $u['id_unit'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['nama_unit']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Tanggal Dokumen</label>
                <input type="date" name="tanggal_dokumen"
                       value="<?= htmlspecialchars($dokumen['tanggal_dokumen'] ?? '') ?>">
            </div>

            <div class="form-group full-width">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="4"><?= htmlspecialchars($dokumen['deskripsi'] ?? '') ?></textarea>
            </div>

            <div class="form-group full-width">
                <label>Upload File Baru (Opsional)</label>
                <input type="file" name="file_dokumen"
                       accept=".pdf,.doc,.docx,.xls,.xlsx">
                <small>File lama tetap tersimpan. File baru akan ditambahkan sebagai file tambahan.</small>
            </div>

        </div>

        <div class="form-actions">
            <a href="detail_dokumen.php?id=<?= $id ?>" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>
