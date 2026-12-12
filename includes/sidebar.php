
        <nav class="sidebar-nav">
            <p class="nav-label">MENU UTAMA</p>

            <a href="dashboard.php"
               class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
                <span>▦</span> Dashboard
            </a>

            <a href="dokumen.php"
               class="<?= $activePage === 'dokumen' ? 'active' : '' ?>">
                <span>▤</span> Data Dokumen
            </a>

            <a href="laporan.php"
               class="<?= $activePage === 'laporan' ? 'active' : '' ?>">
                <span>▣</span> Laporan
            </a>

            <p class="nav-label">MANAJEMEN</p>

            <a href="kategori.php"
               class="<?= $activePage === 'kategori' ? 'active' : '' ?>">
                <span>▧</span> Kategori Arsip
            </a>

            <a href="unit_kerja.php"
               class="<?= $activePage === 'unit' ? 'active' : '' ?>">
                <span>▥</span> Unit Kerja
            </a>

            <a href="pengguna.php"
               class="<?= $activePage === 'pengguna' ? 'active' : '' ?>">
                <span>♙</span> Pengguna
            </a>

            <p class="nav-label">LAINNYA</p>

            <a href="log_aktivitas.php"
               class="<?= $activePage === 'log' ? 'active' : '' ?>">
                <span>◷</span> Log Aktivitas
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../logout.php" class="logout-link">
                <span>↪</span> Keluar
            </a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h3><?= htmlspecialchars($pageTitle) ?></h3>
                <p>Sistem Informasi Manajemen Arsip</p>
            </div>

            <div class="user-profile">
                <div class="user-avatar">
                    <?= strtoupper(substr($namaUser, 0, 1)) ?>
                </div>
                <div>
                    <strong><?= htmlspecialchars($namaUser) ?></strong>
                    <small><?= htmlspecialchars($namaRole) ?></small>
                </div>
            </div>
        </header>

        <section class="content-area">
