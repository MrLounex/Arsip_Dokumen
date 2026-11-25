
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT d.*, k.nama_kategori, u.nama_unit, us.nama_lengkap
    FROM dokumen d
    LEFT JOIN kategori_arsip k ON d.id_kategori = k.id_kategori
    LEFT JOIN unit_kerja u ON d.id_unit = u.id_unit
    LEFT JOIN users us ON d.id_user = us.id_user
    WHERE d.id_dokumen = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$dokumen = $stmt->get_result()->fetch_assoc();

if (!$dokumen) {
    die("Dokumen tidak ditemukan.");
}

$fileStmt = $conn->prepare("
    SELECT * FROM file_dokumen WHERE id_dokumen = ?
");
$fileStmt->bind_param("i", $id);
$fileStmt->execute();
$files = $fileStmt->get_result();

$pageTitle = "Detail Dokumen";
$activePage = "dokumen";

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Detail Dokumen</h1>
    <p>Informasi lengkap arsip dokumen.</p>
</div>

<div class="panel">
    <div class="detail-header">
        <h3><?= htmlspecialchars($dokumen['judul_dokumen']) ?></h3>
        <a href="edit_dokumen.php?id=<?= $id ?>" class="btn-primary">
            Edit Dokumen
        </a>
    </div>

    <div class="detail-grid">
        <div>
            <label>Nomor Dokumen</label>
            <p><?= htmlspecialchars($dokumen['nomor_dokumen'] ?? '-') ?></p>
        </div>

        <div>
            <label>Kategori</label>
            <p><?= htmlspecialchars($dokumen['nama_kategori'] ?? '-') ?></p>
        </div>

        <div>
            <label>Unit Kerja</label>
            <p><?= htmlspecialchars($dokumen['nama_unit'] ?? '-') ?></p>
        </div>

        <div>
            <label>Tanggal Dokumen</label>
            <p>
                <?= $dokumen['tanggal_dokumen']
                    ? date('d/m/Y', strtotime($dokumen['tanggal_dokumen']))
                    : '-' ?>
            </p>
        </div>

        <div>
            <label>Diinput Oleh</label>
            <p><?= htmlspecialchars($dokumen['nama_lengkap'] ?? '-') ?></p>
        </div>

        <div>
            <label>Tanggal Dibuat</label>
            <p><?= date('d/m/Y H:i', strtotime($dokumen['created_at'])) ?></p>
        </div>
    </div>

    <div class="detail-description">
        <label>Deskripsi</label>
        <p><?= nl2br(htmlspecialchars($dokumen['deskripsi'] ?? '-')) ?></p>
    </div>
</div>

<div class="panel">
    <h3>File Dokumen</h3>

    <?php if ($files->num_rows > 0): ?>
        <div class="file-list">
            <?php while ($file = $files->fetch_assoc()): ?>
                <div class="file-item">
                    <div>
                        <strong><?= htmlspecialchars($file['nama_file']) ?></strong>
                        <small>
                            <?= $file['ukuran_file']
                                ? number_format($file['ukuran_file'] / 1024, 1) . ' KB'
                                : '-' ?>
                        </small>
                    </div>

                    <a class="btn-primary"
                       href="download_dokumen.php?id=<?= $file['id_file'] ?>">
                        Download
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            Belum ada file yang diunggah.
        </div>
    <?php endif; ?>
</div>

<a href="dokumen.php" class="btn-secondary">Kembali</a>

<?php require_once "../includes/footer.php"; ?>
