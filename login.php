
<?php
session_start();

require_once "config/database.php";

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['id_user'])) {
    header("Location: pages/dashboard.php");
    exit;
}

$error = "";

// Token keamanan form
if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['login_csrf'], $token)) {
        $error = "Sesi formulir tidak valid. Silakan muat ulang halaman.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = "Username dan password wajib diisi.";
        } else {
            $stmt = $conn->prepare(
                "SELECT u.id_user, u.nama_lengkap, u.username,
                        u.password, u.id_role, r.nama_role
                 FROM users u
                 LEFT JOIN roles r ON u.id_role = r.id_role
                 WHERE u.username = ?
                 LIMIT 1"
            );

            $stmt->bind_param("s", $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);

                $_SESSION['id_user'] = (int)$user['id_user'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['id_role'] = (int)$user['id_role'];
                $_SESSION['nama_role'] = $user['nama_role'] ?? '';

                // Catat aktivitas login
                try {
                    require_once "includes/activity.php";
                    catatAktivitas(
                        $conn,
                        "Login",
                        "Pengguna berhasil masuk ke sistem."
                    );
                } catch (Throwable $e) {
                    // Login tetap berjalan meskipun pencatatan log gagal.
                }

                unset($_SESSION['login_csrf']);

                header("Location: pages/dashboard.php");
                exit;
            } else {
                $error = "Username atau password yang kamu masukkan salah.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Arsip Dokumen</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body class="login-page">

    <main class="login-wrapper">

        <section class="login-visual">
            <div class="visual-content">

                <div class="login-brand">
                    <div class="brand-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M4 7.5L12 3L20 7.5V18L12 22L4 18V7.5Z"
                                  stroke="currentColor" stroke-width="1.7"
                                  stroke-linejoin="round"/>
                            <path d="M4.5 7.5L12 12L19.5 7.5M12 12V21"
                                  stroke="currentColor" stroke-width="1.7"
                                  stroke-linejoin="round"/>
                            <path d="M8 5.3L16 9.8"
                                  stroke="currentColor" stroke-width="1.7"
                                  stroke-linecap="round"/>
                        </svg>
                    </div>

                    <span>ARSIP<span class="brand-light">DOC</span></span>
                </div>

                <div class="visual-heading">
                    <span class="visual-label">DOCUMENT MANAGEMENT SYSTEM</span>

                    <h1>Kelola Arsip.<br>
                        Lebih Mudah,<br>
                        Lebih Terorganisir.</h1>

                    <p>
                        Satu tempat untuk menyimpan, mengelola,
                        dan menemukan dokumen penting secara lebih
                        praktis dan terstruktur.
                    </p>
                </div>

                <div class="visual-card">
                    <div class="visual-card-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M6 3.75H14L19 8.75V20.25H6V3.75Z"
                                  stroke="currentColor" stroke-width="1.6"
                                  stroke-linejoin="round"/>
                            <path d="M14 3.75V9H19M9 13H16M9 16.5H16"
                                  stroke="currentColor" stroke-width="1.6"
                                  stroke-linecap="round"/>
                        </svg>
                    </div>

                    <div>
                        <strong>Arsip Digital Terpusat</strong>
                        <span>Dokumen tersimpan lebih rapi dan aman.</span>
                    </div>

                    <div class="visual-check">✓</div>
                </div>

                <div class="visual-footer">
                    <span>© <?= date('Y') ?> Arsip Dokumen</span>
                    <span>Digital Archive System</span>
                </div>

            </div>

            <div class="visual-circle circle-one"></div>
            <div class="visual-circle circle-two"></div>
        </section>

        <section class="login-form-section">

            <div class="login-form-container">

                <div class="mobile-brand">
                    <div class="brand-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M4 7.5L12 3L20 7.5V18L12 22L4 18V7.5Z"
                                  stroke="currentColor" stroke-width="1.7"
                                  stroke-linejoin="round"/>
                            <path d="M4.5 7.5L12 12L19.5 7.5M12 12V21"
                                  stroke="currentColor" stroke-width="1.7"
                                  stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <strong>ARSIP<span>DOC</span></strong>
                </div>

                <div class="form-heading">
                    <span class="welcome-label">SELAMAT DATANG KEMBALI</span>
                    <h2>Masuk ke akun Anda</h2>
                    <p>Silakan masukkan informasi akun untuk melanjutkan.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="login-error">
                        <span class="error-icon">!</span>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="login-form">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['login_csrf']) ?>">

                    <div class="login-input-group">
                        <label for="username">Username</label>

                        <div class="login-input-wrapper">
                            <svg viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="8" r="3.5"
                                        stroke="currentColor" stroke-width="1.6"/>
                                <path d="M5 20C5 16.7 8.1 14 12 14C15.9 14 19 16.7 19 20"
                                      stroke="currentColor" stroke-width="1.6"
                                      stroke-linecap="round"/>
                            </svg>

                            <input type="text" id="username" name="username"
                                   placeholder="Masukkan username"
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                   autocomplete="username" required autofocus>
                        </div>
                    </div>

                    <div class="login-input-group">
                        <label for="password">Password</label>

                        <div class="login-input-wrapper">
                            <svg viewBox="0 0 24 24" fill="none">
                                <rect x="5" y="10" width="14" height="11"
                                      rx="2" stroke="currentColor" stroke-width="1.6"/>
                                <path d="M8 10V7.5C8 5.3 9.8 3.5 12 3.5C14.2 3.5 16 5.3 16 7.5V10"
                                      stroke="currentColor" stroke-width="1.6"
                                      stroke-linecap="round"/>
                                <circle cx="12" cy="15.5" r="1"
                                        fill="currentColor"/>
                            </svg>

                            <input type="password" id="password" name="password"
                                   placeholder="Masukkan password"
                                   autocomplete="current-password" required>

                            <button type="button" class="toggle-password"
                                    id="togglePassword" aria-label="Tampilkan password">
                                <svg id="eyeIcon" viewBox="0 0 24 24" fill="none">
                                    <path d="M2.5 12S6 5.5 12 5.5S21.5 12 21.5 12S18 18.5 12 18.5S2.5 12 2.5 12Z"
                                          stroke="currentColor" stroke-width="1.6"/>
                                    <circle cx="12" cy="12" r="3"
                                            stroke="currentColor" stroke-width="1.6"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="login-submit">
                        Masuk ke Dashboard
                        <span>→</span>
                    </button>

                </form>

                <div class="login-security">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M12 3L19 6V11.5C19 16 16 19.5 12 21C8 19.5 5 16 5 11.5V6L12 3Z"
                              stroke="currentColor" stroke-width="1.6"
                              stroke-linejoin="round"/>
                        <path d="M9 12L11 14L15 10"
                              stroke="currentColor" stroke-width="1.6"
                              stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Akses sistem dilindungi dengan autentikasi akun.</span>
                </div>

                <div class="login-bottom">
                    © <?= date('Y') ?> Arsip Dokumen. All rights reserved.
                </div>

            </div>

        </section>

    </main>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        togglePassword.addEventListener('click', function () {
            const sedangTersembunyi = passwordInput.type === 'password';

            passwordInput.type = sedangTersembunyi ? 'text' : 'password';

            eyeIcon.innerHTML = sedangTersembunyi
                ? '<path d="M3 3L21 21" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M10.6 10.6A2 2 0 0 0 13.4 13.4" stroke="currentColor" stroke-width="1.6"/><path d="M9.9 5.8C10.6 5.6 11.3 5.5 12 5.5C18 5.5 21.5 12 21.5 12S20 14.8 17.5 16.5M6.2 6.2C3.8 8 2.5 12 2.5 12S6 18.5 12 18.5C13.5 18.5 14.8 18.1 16 17.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'
                : '<path d="M2.5 12S6 5.5 12 5.5S21.5 12 21.5 12S18 18.5 12 18.5S2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6"/>';

            togglePassword.setAttribute(
                'aria-label',
                sedangTersembunyi ? 'Sembunyikan password' : 'Tampilkan password'
            );
        });
    </script>

</body>
</html>
