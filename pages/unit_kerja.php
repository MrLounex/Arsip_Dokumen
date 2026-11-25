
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

$pageTitle = "Unit Kerja";
$activePage = "unit_kerja";
$error = "";

// PROSES TAMBAH, EDIT, DAN HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Permintaan tidak valid. Silakan refresh halaman.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'simpan') {
            $nama = trim($_POST['nama_unit'] ?? '');
            $keterangan = trim($_POST['keterangan'] ?? '');

            if ($nama === '') {
                throw new Exception("Nama unit kerja wajib diisi.");
            }

            $stmt = $conn->prepare(
                "INSERT INTO unit_kerja (nama_unit, keterangan) VALUES (?, ?)"
            );
            $stmt->bind_param("ss", $nama, $keterangan);
            $stmt->execute();

            header("Location: unit_kerja.php?status=ditambahkan");
            exit;
        }

        if ($aksi === 'edit') {
            $id = (int)($_POST['id_unit'] ?? 0);
            $nama = trim($_POST['nama_unit'] ?? '');
            $keterangan = trim($_POST['keterangan'] ?? '');

            if ($id <= 0 || $nama === '') {
                throw new Exception("Data unit kerja tidak valid.");
            }

            $stmt = $conn->prepare(
                "UPDATE unit_kerja SET nama_unit = ?, keterangan = ? WHERE id_unit = ?"
            );
            $stmt->bind_param("ssi", $nama, $keterangan, $id);
            $stmt->execute();

            header("Location: unit_kerja.php?status=diedit");
            exit;
        }

        if ($aksi === 'hapus') {
            $id = (int)($_POST['id_unit'] ?? 0);

            if ($id <= 0) {
                throw new Exception("ID unit kerja tidak valid.");
            }

            $stmt = $conn->prepare(
                "DELETE FROM unit_kerja WHERE id_unit = ?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();

            header("Location: unit_kerja.php?status=dihapus");
            exit;
        }
    } catch (mysqli_sql_exception $e) {
        if ($aksi === 'hapus') {
            $error = "Unit kerja tidak dapat dihapus karena masih digunakan oleh data dokumen.";
        } else {
            $error = "Terjadi kesalahan saat menyimpan data: " . $e->getMessage();
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// DATA UNTUK FORM EDIT
$editData = null;

if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM unit_kerja WHERE id_unit = ?"
    );
    $stmt->bind_param("i", $idEdit);
    $stmt->execute();

    $editData = $stmt->get_result()->fetch_assoc();
}

// AMBIL SEMUA UNIT KERJA
$unitList = $conn->query(
    "SELECT * FROM unit_kerja ORDER BY nama_unit ASC"
);

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Unit Kerja</h1>
    <p>Kelola data unit kerja yang menggunakan sistem arsip.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert-error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['status'])): ?>
    <div class="alert-success">
        <?php
        $pesan = [
            'ditambahkan' => 'Unit kerja berhasil ditambahkan.',
            'diedit' => 'Unit kerja berhasil diperbarui.',
            'dihapus' => 'Unit kerja berhasil dihapus.'
        ];

        echo htmlspecialchars($pesan[$_GET['status']] ?? '');
        ?>
    </div>
<?php endif; ?>

<div class="panel form-panel">
    <h3><?= $editData ? 'Edit Unit Kerja' : 'Tambah Unit Kerja' ?></h3>

    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="aksi"
               value="<?= $editData ? 'edit' : 'simpan' ?>">

        <?php if ($editData): ?>
            <input type="hidden" name="id_unit"
                   value="<?= (int)$editData['id_unit'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label>Nama Unit Kerja</label>
                <input type="text" name="nama_unit"
                       placeholder="Contoh: Bagian Administrasi"
                       value="<?= htmlspecialchars($editData['nama_unit'] ?? '') ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Keterangan</label>
                <input type="text" name="keterangan"
                       placeholder="Keterangan unit kerja"
                       value="<?= htmlspecialchars($editData['keterangan'] ?? '') ?>">
            </div>
        </div>

        <div class="form-actions">
            <?php if ($editData): ?>
                <a href="unit_kerja.php" class="btn-secondary">Batal</a>
            <?php endif; ?>

            <button type="submit" class="btn-primary">
                <?= $editData ? 'Simpan Perubahan' : 'Tambah Unit Kerja' ?>
            </button>
        </div>
    </form>
</div>

<div class="panel" style="margin-top:25px;">
    <div class="detail-header">
        <div>
            <h3>Daftar Unit Kerja</h3>
            <p style="color:#6b7280;font-size:12px;margin-top:6px;">
                Total <?= $unitList->num_rows ?> unit kerja terdaftar.
            </p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Unit Kerja</th>
                    <th>Keterangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($unitList->num_rows > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = $unitList->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($row['nama_unit']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['keterangan'] ?? '-') ?>
                            </td>

                            <td>
                                <div class="action-buttons">
                                    <a class="action-edit"
                                       href="unit_kerja.php?edit=<?= (int)$row['id_unit'] ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus unit kerja ini?')">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <input type="hidden" name="aksi" value="hapus">

                                        <input type="hidden" name="id_unit"
                                               value="<?= (int)$row['id_unit'] ?>">

                                        <button type="submit" class="action-delete">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            Belum ada unit kerja. Silakan tambahkan data.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
