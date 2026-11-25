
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

$pageTitle = "Kategori Arsip";
$activePage = "kategori";
$pesan = "";
$error = "";

$editData = null;

// PROSES TAMBAH, EDIT, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid. Silakan kembali dan coba lagi.");
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $nama = trim($_POST['nama_kategori'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($nama === '') {
            $error = "Nama kategori wajib diisi.";
        } else {
            if ($aksi === 'tambah') {
                $stmt = $conn->prepare(
                    "INSERT INTO kategori_arsip (nama_kategori, keterangan) VALUES (?, ?)"
                );
                $stmt->bind_param("ss", $nama, $keterangan);

                if ($stmt->execute()) {
                    header("Location: kategori.php?status=added");
                    exit;
                } else {
                    $error = "Gagal menambahkan kategori: " . $stmt->error;
                }
            } else {
                $id = (int)($_POST['id_kategori'] ?? 0);

                $stmt = $conn->prepare(
                    "UPDATE kategori_arsip SET nama_kategori = ?, keterangan = ? WHERE id_kategori = ?"
                );
                $stmt->bind_param("ssi", $nama, $keterangan, $id);

                if ($stmt->execute()) {
                    header("Location: kategori.php?status=updated");
                    exit;
                } else {
                    $error = "Gagal memperbarui kategori: " . $stmt->error;
                }
            }
        }
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id_kategori'] ?? 0);

        $cek = $conn->prepare(
            "SELECT COUNT(*) AS total FROM dokumen WHERE id_kategori = ?"
        );
        $cek->bind_param("i", $id);
        $cek->execute();
        $total = $cek->get_result()->fetch_assoc()['total'];

        if ($total > 0) {
            $error = "Kategori tidak bisa dihapus karena masih digunakan oleh dokumen.";
        } else {
            $stmt = $conn->prepare(
                "DELETE FROM kategori_arsip WHERE id_kategori = ?"
            );
            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                header("Location: kategori.php?status=deleted");
                exit;
            } else {
                $error = "Gagal menghapus kategori.";
            }
        }
    }
}

// AMBIL DATA UNTUK EDIT
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM kategori_arsip WHERE id_kategori = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}

// AMBIL SELURUH KATEGORI
$sql = "
    SELECT k.*,
           COUNT(d.id_dokumen) AS jumlah_dokumen
    FROM kategori_arsip k
    LEFT JOIN dokumen d ON k.id_kategori = d.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.nama_kategori ASC
";

$kategoriList = $conn->query($sql);

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Kategori Arsip</h1>
    <p>Kelola kategori untuk mengelompokkan dokumen.</p>
</div>

<div class="panel form-panel">
    <h3><?= $editData ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h3>

    <?php if ($error): ?>
        <div class="alert-error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['status'])): ?>
        <div class="alert-success">
            <?php
            $status = $_GET['status'];
            if ($status === 'added') echo "Kategori berhasil ditambahkan.";
            if ($status === 'updated') echo "Kategori berhasil diperbarui.";
            if ($status === 'deleted') echo "Kategori berhasil dihapus.";
            ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="aksi"
               value="<?= $editData ? 'edit' : 'tambah' ?>">

        <?php if ($editData): ?>
            <input type="hidden" name="id_kategori"
                   value="<?= (int)$editData['id_kategori'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label>Nama Kategori *</label>
                <input type="text" name="nama_kategori"
                       placeholder="Contoh: Surat Masuk"
                       maxlength="100" required
                       value="<?= htmlspecialchars($editData['nama_kategori'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Keterangan</label>
                <input type="text" name="keterangan"
                       placeholder="Keterangan kategori"
                       value="<?= htmlspecialchars($editData['keterangan'] ?? '') ?>">
            </div>
        </div>

        <div class="form-actions">
            <?php if ($editData): ?>
                <a href="kategori.php" class="btn-secondary">Batal</a>
            <?php endif; ?>

            <button type="submit" class="btn-primary">
                <?= $editData ? 'Simpan Perubahan' : '+ Tambah Kategori' ?>
            </button>
        </div>
    </form>
</div>

<div class="panel">
    <h3>Daftar Kategori Arsip</h3>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Kategori</th>
                    <th>Keterangan</th>
                    <th>Jumlah Dokumen</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($kategoriList->num_rows > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = $kategoriList->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($row['nama_kategori']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['keterangan'] ?? '-') ?>
                            </td>

                            <td>
                                <?= (int)$row['jumlah_dokumen'] ?> dokumen
                            </td>

                            <td>
                                <div class="action-buttons">
                                    <a href="kategori.php?edit=<?= (int)$row['id_kategori'] ?>"
                                       class="action-edit">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <input type="hidden" name="aksi" value="hapus">

                                        <input type="hidden" name="id_kategori"
                                               value="<?= (int)$row['id_kategori'] ?>">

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
                        <td colspan="5" class="empty-state">
                            Belum ada kategori arsip.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
