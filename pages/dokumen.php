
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

$pageTitle = "Data Dokumen";
$activePage = "dokumen";

$search = trim($_GET['search'] ?? '');
$kategori = $_GET['kategori'] ?? '';
$unit = $_GET['unit'] ?? '';

$sql = "
    SELECT d.*, k.nama_kategori, u.nama_unit,
           us.nama_lengkap, COUNT(f.id_file) AS jumlah_file
    FROM dokumen d
    LEFT JOIN kategori_arsip k ON d.id_kategori = k.id_kategori
    LEFT JOIN unit_kerja u ON d.id_unit = u.id_unit
    LEFT JOIN users us ON d.id_user = us.id_user
    LEFT JOIN file_dokumen f ON d.id_dokumen = f.id_dokumen
    WHERE 1=1
";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (d.judul_dokumen LIKE ? OR d.nomor_dokumen LIKE ?)";
    $keyword = "%$search%";
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= "ss";
}

if ($kategori !== '') {
    $sql .= " AND d.id_kategori = ?";
    $params[] = $kategori;
    $types .= "i";
}

if ($unit !== '') {
    $sql .= " AND d.id_unit = ?";
    $params[] = $unit;
    $types .= "i";
}

$sql .= " GROUP BY d.id_dokumen ORDER BY d.created_at DESC";

$stmt = $conn->prepare($sql);

if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$dokumen = $stmt->get_result();

$kategoriList = $conn->query("SELECT * FROM kategori_arsip ORDER BY nama_kategori");
$unitList = $conn->query("SELECT * FROM unit_kerja ORDER BY nama_unit");

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Data Dokumen</h1>
    <p>Kelola dan temukan seluruh arsip dokumen.</p>
</div>

<div class="panel">

    <div class="document-toolbar">
        <a href="tambah_dokumen.php" class="btn-primary">
            + Tambah Dokumen
        </a>
    </div>

    <?php if (isset($_GET['status'])): ?>
        <div class="alert-success">
            <?= $_GET['status'] === 'success'
                ? 'Dokumen berhasil ditambahkan.'
                : ($_GET['status'] === 'deleted' ? 'Dokumen berhasil dihapus.' : '') ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="filter-form">

        <input type="text" name="search"
               placeholder="Cari judul atau nomor dokumen..."
               value="<?= htmlspecialchars($search) ?>">

        <select name="kategori">
            <option value="">Semua Kategori</option>
            <?php while ($k = $kategoriList->fetch_assoc()): ?>
                <option value="<?= $k['id_kategori'] ?>"
                    <?= (string)$kategori === (string)$k['id_kategori'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($k['nama_kategori']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="unit">
            <option value="">Semua Unit</option>
            <?php while ($u = $unitList->fetch_assoc()): ?>
                <option value="<?= $u['id_unit'] ?>"
                    <?= (string)$unit === (string)$u['id_unit'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u['nama_unit']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit" class="btn-primary">Cari</button>
        <a href="dokumen.php" class="btn-secondary">Reset</a>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nomor Dokumen</th>
                    <th>Judul Dokumen</th>
                    <th>Kategori</th>
                    <th>Unit Kerja</th>
                    <th>Tanggal</th>
                    <th>File</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($dokumen->num_rows > 0): ?>
                    <?php $no = 1; ?>
                    <?php while ($row = $dokumen->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['nomor_dokumen'] ?? '-') ?></td>
                            <td><strong><?= htmlspecialchars($row['judul_dokumen']) ?></strong></td>
                            <td><?= htmlspecialchars($row['nama_kategori'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['nama_unit'] ?? '-') ?></td>
                            <td>
                                <?= $row['tanggal_dokumen']
                                    ? date('d/m/Y', strtotime($row['tanggal_dokumen']))
                                    : '-' ?>
                            </td>
                            <td><?= (int)$row['jumlah_file'] ?> file</td>
                            <td>
                                <div class="action-buttons">
                                    <a class="action-detail"
                                       href="detail_dokumen.php?id=<?= $row['id_dokumen'] ?>">
                                        Detail
                                    </a>

                                    <a class="action-edit"
                                       href="edit_dokumen.php?id=<?= $row['id_dokumen'] ?>">
                                        Edit
                                    </a>

                                    <form method="POST" action="hapus_dokumen.php"
                                          onsubmit="return confirm('Yakin ingin menghapus dokumen ini beserta file-nya?')">
                                        <input type="hidden" name="id"
                                               value="<?= $row['id_dokumen'] ?>">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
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
                        <td colspan="8" class="empty-state">
                            Belum ada dokumen yang ditemukan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
