
<?php
session_start();
require_once "../config/database.php";
require_once "../includes/activity.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

// Khusus Administrator
if (($_SESSION['nama_role'] ?? '') !== 'Administrator') {
    http_response_code(403);
    exit("Akses ditolak. Halaman ini hanya untuk Administrator.");
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = "Manajemen Pengguna";
$activePage = "pengguna";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Permintaan tidak valid. Silakan refresh halaman.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah' || $aksi === 'edit') {
            $nama = trim($_POST['nama_lengkap'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $emailInput = trim($_POST['email'] ?? '');
            $email = $emailInput === '' ? null : $emailInput;
            $password = $_POST['password'] ?? '';
            $role = (int)($_POST['id_role'] ?? 0);
            $unitInput = $_POST['id_unit'] ?? '';
            $unit = $unitInput === '' ? null : (int)$unitInput;

            if ($nama === '' || $username === '' || $role <= 0) {
                throw new Exception("Nama, username, dan role wajib diisi.");
            }

            if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid.");
            }

            // Pastikan role tersedia
            $cekRole = $conn->prepare(
                "SELECT id_role FROM roles WHERE id_role = ?"
            );
            $cekRole->bind_param("i", $role);
            $cekRole->execute();

            if ($cekRole->get_result()->num_rows === 0) {
                throw new Exception("Role yang dipilih tidak tersedia.");
            }

            if ($aksi === 'tambah') {
                if (strlen($password) < 6) {
                    throw new Exception("Password minimal 6 karakter.");
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO users
                    (id_role, id_unit, nama_lengkap, username, email, password)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "iissss",
                    $role,
                    $unit,
                    $nama,
                    $username,
                    $email,
                    $hash
                );

                $stmt->execute();

                catatAktivitas(
                    $conn,
                    "Menambahkan pengguna",
                    "Pengguna baru: " . $nama . " (" . $username . ")"
                );

                header("Location: pengguna.php?status=ditambahkan");
                exit;
            }

            if ($aksi === 'edit') {
                $id = (int)($_POST['id_user'] ?? 0);

                if ($id <= 0) {
                    throw new Exception("ID pengguna tidak valid.");
                }

                if ($password !== '') {
                    if (strlen($password) < 6) {
                        throw new Exception("Password minimal 6 karakter.");
                    }

                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare(
                        "UPDATE users SET
                        id_role = ?, id_unit = ?, nama_lengkap = ?,
                        username = ?, email = ?, password = ?
                        WHERE id_user = ?"
                    );

                    $stmt->bind_param(
                        "iissssi",
                        $role,
                        $unit,
                        $nama,
                        $username,
                        $email,
                        $hash,
                        $id
                    );
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE users SET
                        id_role = ?, id_unit = ?, nama_lengkap = ?,
                        username = ?, email = ?
                        WHERE id_user = ?"
                    );

                    $stmt->bind_param(
                        "iisssi",
                        $role,
                        $unit,
                        $nama,
                        $username,
                        $email,
                        $id
                    );
                }

                $stmt->execute();

                catatAktivitas(
                    $conn,
                    "Mengubah pengguna",
                    "Memperbarui akun: " . $nama . " (" . $username . ")"
                );

                header("Location: pengguna.php?status=diedit");
                exit;
            }
        }

        if ($aksi === 'hapus') {
            $id = (int)($_POST['id_user'] ?? 0);

            if ($id <= 0) {
                throw new Exception("ID pengguna tidak valid.");
            }

            if ($id === (int)$_SESSION['id_user']) {
                throw new Exception("Kamu tidak dapat menghapus akun yang sedang digunakan.");
            }

            // Jangan hapus akun yang masih memiliki dokumen atau log
            $stmt = $conn->prepare(
                "SELECT
                    (SELECT COUNT(*) FROM dokumen WHERE id_user = ?) AS total_dokumen,
                    (SELECT COUNT(*) FROM log_aktivitas WHERE id_user = ?) AS total_log
                "
            );

            $stmt->bind_param("ii", $id, $id);
            $stmt->execute();
            $relasi = $stmt->get_result()->fetch_assoc();

            if ((int)$relasi['total_dokumen'] > 0 || (int)$relasi['total_log'] > 0) {
                throw new Exception(
                    "Pengguna tidak dapat dihapus karena masih memiliki riwayat dokumen atau aktivitas."
                );
            }

            $stmt = $conn->prepare(
                "SELECT nama_lengkap, username FROM users WHERE id_user = ?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $target = $stmt->get_result()->fetch_assoc();

            if (!$target) {
                throw new Exception("Pengguna tidak ditemukan.");
            }

            $stmt = $conn->prepare(
                "DELETE FROM users WHERE id_user = ?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();

            catatAktivitas(
                $conn,
                "Menghapus pengguna",
                "Menghapus akun: " . $target['nama_lengkap'] . " (" . $target['username'] . ")"
            );

            header("Location: pengguna.php?status=dihapus");
            exit;
        }

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $error = "Username atau email sudah digunakan oleh akun lain.";
        } else {
            $error = "Terjadi kesalahan database: " . $e->getMessage();
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Data pengguna yang akan diedit
$editData = null;

if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE id_user = ?"
    );
    $stmt->bind_param("i", $idEdit);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}

$roles = $conn->query("SELECT * FROM roles ORDER BY id_role");
$units = $conn->query("SELECT * FROM unit_kerja ORDER BY nama_unit");

$pengguna = $conn->query(
    "SELECT u.id_user, u.nama_lengkap, u.username, u.email,
            u.id_role, u.id_unit, u.created_at,
            r.nama_role, un.nama_unit
     FROM users u
     LEFT JOIN roles r ON u.id_role = r.id_role
     LEFT JOIN unit_kerja un ON u.id_unit = un.id_unit
     ORDER BY u.created_at DESC"
);

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="page-heading">
    <h1>Manajemen Pengguna</h1>
    <p>Kelola akun dan hak akses pengguna sistem arsip.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if (isset($_GET['status'])): ?>
    <div class="alert-success">
        <?php
        $pesan = [
            'ditambahkan' => 'Pengguna berhasil ditambahkan.',
            'diedit' => 'Data pengguna berhasil diperbarui.',
            'dihapus' => 'Pengguna berhasil dihapus.'
        ];
        echo htmlspecialchars($pesan[$_GET['status']] ?? '');
        ?>
    </div>
<?php endif; ?>

<div class="panel form-panel">
    <h3><?= $editData ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></h3>

    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="aksi"
               value="<?= $editData ? 'edit' : 'tambah' ?>">

        <?php if ($editData): ?>
            <input type="hidden" name="id_user"
                   value="<?= (int)$editData['id_user'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required
                       value="<?= htmlspecialchars($editData['nama_lengkap'] ?? '') ?>"
                       placeholder="Masukkan nama lengkap">
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required
                       value="<?= htmlspecialchars($editData['username'] ?? '') ?>"
                       placeholder="Masukkan username">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email"
                       value="<?= htmlspecialchars($editData['email'] ?? '') ?>"
                       placeholder="Masukkan email (opsional)">
            </div>

            <div class="form-group">
                <label>Password <?= $editData ? '(Kosongkan jika tidak diganti)' : '' ?></label>
                <input type="password" name="password"
                       <?= $editData ? '' : 'required' ?>
                       placeholder="<?= $editData ? 'Password baru (opsional)' : 'Minimal 6 karakter' ?>">
            </div>

            <div class="form-group">
                <label>Role / Hak Akses</label>
                <select name="id_role" required>
                    <option value="">Pilih Role</option>
                    <?php while ($r = $roles->fetch_assoc()): ?>
                        <option value="<?= (int)$r['id_role'] ?>"
                            <?= isset($editData['id_role']) && (int)$editData['id_role'] === (int)$r['id_role'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['nama_role']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Unit Kerja</label>
                <select name="id_unit">
                    <option value="">Tidak ditentukan</option>
                    <?php while ($u = $units->fetch_assoc()): ?>
                        <option value="<?= (int)$u['id_unit'] ?>"
                            <?= isset($editData['id_unit']) && (int)$editData['id_unit'] === (int)$u['id_unit'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['nama_unit']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <?php if ($editData): ?>
                <a href="pengguna.php" class="btn-secondary">Batal</a>
            <?php endif; ?>

            <button type="submit" class="btn-primary">
                <?= $editData ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
            </button>
        </div>
    </form>
</div>

<div class="panel" style="margin-top:25px;">
    <h3>Daftar Pengguna</h3>

    <div class="table-responsive" style="margin-top:20px;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Unit Kerja</th>
                    <th>Tanggal Bergabung</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pengguna->num_rows > 0): ?>
                    <?php $no = 1; ?>
                    <?php while ($row = $pengguna->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['nama_role'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['nama_unit'] ?? '-') ?></td>
                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a class="action-edit"
                                       href="pengguna.php?edit=<?= (int)$row['id_user'] ?>">
                                        Edit
                                    </a>

                                    <?php if ((int)$row['id_user'] !== (int)$_SESSION['id_user']): ?>
                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus akun ini?')">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id_user"
                                                   value="<?= (int)$row['id_user'] ?>">
                                            <button type="submit" class="action-delete">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="empty-state">Belum ada pengguna.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
