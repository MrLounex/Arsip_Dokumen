
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

if (($_SESSION['nama_role'] ?? '') !== 'Administrator') {
    http_response_code(403);
    exit("Akses ditolak. Halaman ini hanya untuk Administrator.");
}

$pageTitle = "Log Aktivitas";
$activePage = "log_aktivitas";

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT l.id_log, l.aktivitas, l.detail, l.waktu,
           u.nama_lengkap, u.username
    FROM log_aktivitas l
    LEFT JOIN users u ON l.id_user = u.id_user
";

if ($search !== '') {
    $sql .= "
        WHERE l.aktivitas LIKE ?
        OR l.detail LIKE ?
        OR u.nama_lengkap LIKE ?
        OR u.username LIKE ?
    ";
}

$sql .= " ORDER BY l.waktu DESC LIMIT 100";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $keyword = "%{$search}%";
    $stmt->bind_param("ssss", $keyword, $keyword, $keyword, $keyword);
}

$stmt->execute();
$logs = $stmt->get_result();

$totalAktivitas = $conn->query(
    "SELECT COUNT(*) AS total FROM log_aktivitas"
)->fetch_assoc()['total'];

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Log Aktivitas</h1>
    <p>Pantau seluruh aktivitas pengguna di dalam sistem arsip.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <p>Total Aktivitas</p>
            <h2><?= number_format((int)$totalAktivitas) ?></h2>
        </div>
    </div>
</div>

<div class="panel">
    <div class="detail-header">
        <div>
            <h3>Riwayat Aktivitas Sistem</h3>
            <p style="font-size:12px;color:#6b7280;margin-top:6px;">
                Menampilkan maksimal 100 aktivitas terbaru.
            </p>
        </div>
    </div>

    <form method="GET" class="filter-form">
        <input type="text" name="search"
               placeholder="Cari aktivitas atau nama pengguna..."
               value="<?= htmlspecialchars($search) ?>">

        <button type="submit" class="btn-primary">Cari</button>
        <a href="log_aktivitas.php" class="btn-secondary">Reset</a>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Pengguna</th>
                    <th>Aktivitas</th>
                    <th>Detail</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($logs->num_rows > 0): ?>
                    <?php $no = 1; ?>
                    <?php while ($log = $logs->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($log['nama_lengkap'] ?? 'Pengguna tidak tersedia') ?>
                                </strong>
                                <small style="display:block;color:#6b7280;margin-top:4px;">
                                    <?= htmlspecialchars($log['username'] ?? '-') ?>
                                </small>
                            </td>

                            <td>
                                <strong><?= htmlspecialchars($log['aktivitas']) ?></strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($log['detail'] ?? '-') ?>
                            </td>

                            <td>
                                <?= date('d/m/Y H:i:s', strtotime($log['waktu'])) ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty-state">
                            Belum ada aktivitas yang ditemukan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
