<?php
session_start();
require_once "../config/database.php";
require_once "../includes/activity.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$pageTitle = "Laporan";
$activePage = "laporan";

// ---------- Filter ----------
function tanggalValid($nilai)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nilai, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

$dari = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');
$kategori = $_GET['kategori'] ?? '';
$unit = $_GET['unit'] ?? '';

if ($dari !== '' && !tanggalValid($dari)) {
    $dari = '';
}
if ($sampai !== '' && !tanggalValid($sampai)) {
    $sampai = '';
}
if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

$sql = "
    SELECT d.id_dokumen, d.nomor_dokumen, d.judul_dokumen,
           d.tanggal_dokumen, d.created_at,
           k.nama_kategori, u.nama_unit,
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

if ($dari !== '') {
    $sql .= " AND d.tanggal_dokumen >= ?";
    $params[] = $dari;
    $types .= "s";
}

if ($sampai !== '') {
    $sql .= " AND d.tanggal_dokumen <= ?";
    $params[] = $sampai;
    $types .= "s";
}

if ($kategori !== '') {
    $sql .= " AND d.id_kategori = ?";
    $params[] = (int)$kategori;
    $types .= "i";
}

if ($unit !== '') {
    $sql .= " AND d.id_unit = ?";
    $params[] = (int)$unit;
    $types .= "i";
}

$sql .= " GROUP BY d.id_dokumen ORDER BY d.tanggal_dokumen DESC, d.created_at DESC";

$stmt = $conn->prepare($sql);

if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$hasil = $stmt->get_result();

$dokumen = [];
$rekapKategori = [];
$rekapUnit = [];
$totalFile = 0;

while ($row = $hasil->fetch_assoc()) {
    $dokumen[] = $row;
    $totalFile += (int)$row['jumlah_file'];

    $namaKategori = $row['nama_kategori'] ?? 'Tanpa Kategori';
    $namaUnit = $row['nama_unit'] ?? 'Tanpa Unit';

    $rekapKategori[$namaKategori] = ($rekapKategori[$namaKategori] ?? 0) + 1;
    $rekapUnit[$namaUnit] = ($rekapUnit[$namaUnit] ?? 0) + 1;
}

$stmt->close();

arsort($rekapKategori);
arsort($rekapUnit);

$totalDokumen = count($dokumen);

// ---------- Ekspor CSV ----------
if (($_GET['export'] ?? '') === 'csv') {
    $aman = function ($nilai) {
        $nilai = (string)$nilai;
        // Cegah formula injection saat dibuka di Excel
        if ($nilai !== '' && strpos("=+-@\t\r", $nilai[0]) !== false) {
            return "'" . $nilai;
        }
        return $nilai;
    };

    catatAktivitas(
        $conn,
        "Ekspor Laporan",
        "Mengekspor laporan dokumen ($totalDokumen data) ke CSV"
    );

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_dokumen_' . date('Ymd_His') . '.csv"');

    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');

    fputcsv($out, ['No', 'Nomor Dokumen', 'Judul Dokumen', 'Kategori', 'Unit Kerja', 'Tanggal Dokumen', 'Jumlah File', 'Diunggah Oleh']);

    $no = 1;
    foreach ($dokumen as $row) {
        fputcsv($out, [
            $no++,
            $aman($row['nomor_dokumen'] ?? '-'),
            $aman($row['judul_dokumen']),
            $aman($row['nama_kategori'] ?? '-'),
            $aman($row['nama_unit'] ?? '-'),
            $row['tanggal_dokumen'] ? date('d/m/Y', strtotime($row['tanggal_dokumen'])) : '-',
            (int)$row['jumlah_file'],
            $aman($row['nama_lengkap'] ?? '-'),
        ]);
    }

    fclose($out);
    exit;
}

// ---------- Data untuk filter ----------
$kategoriList = $conn->query("SELECT * FROM kategori_arsip ORDER BY nama_kategori");
$unitList = $conn->query("SELECT * FROM unit_kerja ORDER BY nama_unit");

$queryExport = http_build_query([
    'dari' => $dari,
    'sampai' => $sampai,
    'kategori' => $kategori,
    'unit' => $unit,
    'export' => 'csv',
]);

$periodeTeks = 'Semua periode';
if ($dari !== '' && $sampai !== '') {
    $periodeTeks = date('d/m/Y', strtotime($dari)) . ' - ' . date('d/m/Y', strtotime($sampai));
} elseif ($dari !== '') {
    $periodeTeks = 'Mulai ' . date('d/m/Y', strtotime($dari));
} elseif ($sampai !== '') {
    $periodeTeks = 'Sampai ' . date('d/m/Y', strtotime($sampai));
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<style>
    .report-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px; }
    .report-actions .btn-primary,
    .report-actions .btn-secondary { margin-bottom: 0; }
    .report-actions button { font-family: inherit; }
    .filter-form label { font-size: 12px; color: #6b7280; display: flex; flex-direction: column; gap: 5px; flex: 1; min-width: 150px; }
    .filter-form label input,
    .filter-form label select { flex: none; min-width: 0; }
    .report-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 22px; }
    .report-grid .panel { margin-bottom: 22px; }
    .report-meta { display: none; font-size: 12px; color: #374151; margin-bottom: 14px; }
    .text-right { text-align: right !important; }

    @media (max-width: 900px) {
        .report-grid { grid-template-columns: 1fr; }
    }

    @media print {
        .sidebar, .topbar, .footer, .no-print { display: none !important; }
        .main-content { margin-left: 0 !important; }
        .content-area { padding: 0 !important; }
        .panel, .stat-card { break-inside: avoid; }
        .report-meta { display: block; }
        .table-responsive { overflow: visible; }
        .data-table { white-space: normal; }
    }
</style>

<div class="page-heading">
    <h1>Laporan</h1>
    <p>Rekapitulasi arsip dokumen berdasarkan periode, kategori, dan unit kerja.</p>
</div>

<div class="panel no-print">
    <form method="GET" class="filter-form">
        <label>
            Dari Tanggal
            <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>">
        </label>

        <label>
            Sampai Tanggal
            <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>">
        </label>

        <label>
            Kategori
            <select name="kategori">
                <option value="">Semua Kategori</option>
                <?php while ($k = $kategoriList->fetch_assoc()): ?>
                    <option value="<?= $k['id_kategori'] ?>"
                        <?= (string)$kategori === (string)$k['id_kategori'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </label>

        <label>
            Unit Kerja
            <select name="unit">
                <option value="">Semua Unit</option>
                <?php while ($u = $unitList->fetch_assoc()): ?>
                    <option value="<?= $u['id_unit'] ?>"
                        <?= (string)$unit === (string)$u['id_unit'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($u['nama_unit']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </label>

        <div style="display:flex;gap:10px;align-items:flex-end;">
            <button type="submit" class="btn-primary" style="margin-bottom:0;border:0;cursor:pointer;">Tampilkan</button>
            <a href="laporan.php" class="btn-secondary">Reset</a>
        </div>
    </form>

    <div class="report-actions" style="margin-bottom:0;">
        <button type="button" class="btn-secondary" onclick="window.print()">Cetak</button>
        <a href="laporan.php?<?= htmlspecialchars($queryExport) ?>" class="btn-secondary">Ekspor CSV</a>
    </div>
</div>

<div class="report-meta">
    <strong>Laporan Arsip Dokumen</strong><br>
    Periode: <?= htmlspecialchars($periodeTeks) ?><br>
    Dicetak: <?= date('d/m/Y H:i') ?> oleh <?= htmlspecialchars($namaUser) ?>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <p>Total Dokumen</p>
            <h2><?= number_format($totalDokumen) ?></h2>
            <small><?= htmlspecialchars($periodeTeks) ?></small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Total File</p>
            <h2><?= number_format($totalFile) ?></h2>
            <small>File terlampir</small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Kategori Terpakai</p>
            <h2><?= number_format(count($rekapKategori)) ?></h2>
            <small>Pada hasil laporan</small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Unit Kerja Terlibat</p>
            <h2><?= number_format(count($rekapUnit)) ?></h2>
            <small>Pada hasil laporan</small>
        </div>
    </div>
</div>

<div class="report-grid">
    <div class="panel">
        <h3>Rekap per Kategori</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rekapKategori): ?>
                        <?php foreach ($rekapKategori as $nama => $jumlah): ?>
                            <tr>
                                <td><?= htmlspecialchars($nama) ?></td>
                                <td class="text-right"><strong><?= number_format($jumlah) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="empty-state">Tidak ada data.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h3>Rekap per Unit Kerja</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Unit Kerja</th>
                        <th class="text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rekapUnit): ?>
                        <?php foreach ($rekapUnit as $nama => $jumlah): ?>
                            <tr>
                                <td><?= htmlspecialchars($nama) ?></td>
                                <td class="text-right"><strong><?= number_format($jumlah) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="empty-state">Tidak ada data.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <h3>Daftar Dokumen</h3>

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
                    <th>Diunggah Oleh</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($totalDokumen > 0): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($dokumen as $row): ?>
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
                            <td><?= htmlspecialchars($row['nama_lengkap'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            Tidak ada dokumen pada filter yang dipilih.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
