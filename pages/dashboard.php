
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = "Dashboard";
$activePage = "dashboard";

// Fungsi menghitung data
function hitungData($conn, $tabel)
{
    $hasil = $conn->query("SELECT COUNT(*) AS total FROM `$tabel`");
    return (int)$hasil->fetch_assoc()['total'];
}

$totalDokumen = hitungData($conn, "dokumen");
$totalKategori = hitungData($conn, "kategori_arsip");
$totalUnit = hitungData($conn, "unit_kerja");
$totalPengguna = hitungData($conn, "users");

// Dokumen terbaru
$dokumenTerbaru = $conn->query(
    "SELECT d.id_dokumen, d.nomor_dokumen, d.judul_dokumen,
            d.tanggal_dokumen, d.created_at,
            k.nama_kategori
     FROM dokumen d
     LEFT JOIN kategori_arsip k ON d.id_kategori = k.id_kategori
     ORDER BY d.created_at DESC
     LIMIT 5"
);

// Aktivitas sistem terbaru
$aktivitasTerbaru = $conn->query(
    "SELECT l.aktivitas, l.detail, l.waktu,
            u.nama_lengkap, u.username
     FROM log_aktivitas l
     LEFT JOIN users u ON l.id_user = u.id_user
     ORDER BY l.waktu DESC
     LIMIT 8"
);

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Dashboard</h1>
    <p>Selamat datang, <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Pengguna') ?>. Berikut ringkasan sistem arsip dokumen.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <p>Total Dokumen</p>
            <h2><?= number_format($totalDokumen) ?></h2>
            <small>Arsip tersimpan</small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Kategori Arsip</p>
            <h2><?= number_format($totalKategori) ?></h2>
            <small>Kategori terdaftar</small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Unit Kerja</p>
            <h2><?= number_format($totalUnit) ?></h2>
            <small>Unit terdaftar</small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Total Pengguna</p>
            <h2><?= number_format($totalPengguna) ?></h2>
            <small>Akun sistem</small>
        </div>
    </div>
</div>

<div class="dashboard-columns">

    <div class="panel dashboard-panel">
        <div class="detail-header">
            <div>
                <h3>Dokumen Terbaru</h3>
                <p style="font-size:12px;color:#6b7280;margin-top:6px;">
                    Lima arsip yang terakhir ditambahkan.
                </p>
            </div>

            <a href="dokumen.php" class="btn-secondary">Lihat Semua</a>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Judul Dokumen</th>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($dokumenTerbaru->num_rows > 0): ?>
                        <?php while ($dok = $dokumenTerbaru->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($dok['judul_dokumen']) ?>
                                    </strong>
                                    <small style="display:block;color:#6b7280;margin-top:4px;">
                                        <?= htmlspecialchars($dok['nomor_dokumen'] ?? '-') ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($dok['nama_kategori'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= $dok['tanggal_dokumen']
                                        ? date('d/m/Y', strtotime($dok['tanggal_dokumen']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <a class="action-detail"
                                       href="detail_dokumen.php?id=<?= (int)$dok['id_dokumen'] ?>">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-state">
                                Belum ada dokumen yang ditambahkan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel dashboard-panel">
        <div class="detail-header">
            <div>
                <h3>Aktivitas Sistem</h3>
                <p style="font-size:12px;color:#6b7280;margin-top:6px;">
                    Aktivitas terbaru para pengguna.
                </p>
            </div>

            <?php if (($_SESSION['nama_role'] ?? '') === 'Administrator'): ?>
                <a href="log_aktivitas.php" class="btn-secondary">Lihat Semua</a>
            <?php endif; ?>
        </div>

        <div class="activity-list">
            <?php if ($aktivitasTerbaru->num_rows > 0): ?>
                <?php while ($aktivitas = $aktivitasTerbaru->fetch_assoc()): ?>
                    <div class="activity-item">
                        <div class="activity-dot"></div>

                        <div class="activity-content">
                            <strong>
                                <?= htmlspecialchars($aktivitas['aktivitas']) ?>
                            </strong>

                            <p>
                                <?= htmlspecialchars($aktivitas['detail'] ?? '') ?>
                            </p>

                            <small>
                                <?= htmlspecialchars($aktivitas['nama_lengkap'] ?? 'Pengguna tidak tersedia') ?>
                                ·
                                <?= date('d/m/Y H:i', strtotime($aktivitas['waktu'])) ?>
                            </small>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    Belum ada aktivitas sistem.
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once "../includes/footer.php"; ?>
