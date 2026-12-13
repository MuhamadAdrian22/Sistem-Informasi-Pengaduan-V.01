
<?php
// Sidebar universal untuk seluruh halaman admin
$menuAktif = $menuAktif ?? '';

$menu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => '⌂', 'url' => 'dashboard.php'],
    ['key' => 'pengaduan', 'label' => 'Data Pengaduan', 'icon' => '▤', 'url' => 'pengaduan.php'],
    ['key' => 'kategori', 'label' => 'Data Kategori', 'icon' => '▦', 'url' => 'kategori.php'],
    ['key' => 'data_latih', 'label' => 'Data Latih', 'icon' => '▧', 'url' => 'data_latih.php'],
    ['key' => 'evaluasi', 'label' => 'Evaluasi Naive Bayes', 'icon' => '◫', 'url' => 'evaluasi.php'],
    ['key' => 'laporan', 'label' => 'Laporan', 'icon' => '▥', 'url' => 'laporan.php'],
];

$namaAdmin = $_SESSION['admin_nama'] ?? 'Administrator';
?>

<div class="rt-sidebar-overlay" data-sidebar-overlay></div>

<aside class="rt-sidebar" id="rtSidebar">
    <div class="rt-sidebar-brand">
        <div class="rt-brand-mark">RT</div>
        <div>
            <strong>RT 006 / RW 011</strong>
            <span>SISTEM PENGADUAN WARGA</span>
            <small>ADMINISTRATOR PANEL</small>
        </div>
        <button type="button" class="rt-sidebar-close" data-sidebar-close aria-label="Tutup menu">
            &times;
        </button>
    </div>

    <div class="rt-sidebar-profile">
        <div class="rt-profile-avatar">A</div>
        <div>
            <strong><?= htmlspecialchars($namaAdmin) ?></strong>
            <span>Administrator</span>
        </div>
    </div>

    <div class="rt-menu-heading">MENU UTAMA</div>

    <nav class="rt-sidebar-nav">
        <?php foreach ($menu as $item): ?>
            <a
                href="<?= htmlspecialchars($item['url']) ?>"
                class="rt-sidebar-link <?= $menuAktif === $item['key'] ? 'active' : '' ?>"
                <?= $menuAktif === $item['key'] ? 'aria-current="page"' : '' ?>
            >
                <span class="rt-menu-icon"><?= $item['icon'] ?></span>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="rt-sidebar-bottom">
        <div class="rt-sidebar-divider"></div>

        <a href="../logout.php" class="rt-logout-link"
           onclick="return confirm('Apakah Anda yakin ingin keluar?')">
            <span class="rt-logout-icon">↪</span>
            <span>Logout</span>
        </a>

        <div class="rt-sidebar-footer">
            Sistem Klasifikasi Pengaduan Warga<br>
            RT 006 / RW 011<br>
            Kelurahan Kebon Jeruk
        </div>
    </div>
</aside>
