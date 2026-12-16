
<?php
require_once __DIR__ . '/../config/auth.php';
requireAdmin();

require_once __DIR__ . '/../config/koneksi.php';

// Mengambil statistik pengaduan
function hitungData($conn, $sql) {
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $data = mysqli_fetch_assoc($result);
    return (int) ($data['total'] ?? 0);
}

$totalPengaduan = hitungData(
    $conn,
    "SELECT COUNT(*) AS total FROM pengaduan"
);

$totalMenunggu = hitungData(
    $conn,
    "SELECT COUNT(*) AS total FROM pengaduan WHERE status = 'Menunggu'"
);

$totalDiproses = hitungData(
    $conn,
    "SELECT COUNT(*) AS total FROM pengaduan WHERE status = 'Diproses'"
);

$totalSelesai = hitungData(
    $conn,
    "SELECT COUNT(*) AS total FROM pengaduan WHERE status = 'Selesai'"
);

// Mengambil statistik kategori
$sqlKategori = "
    SELECT k.nama, COUNT(p.id) AS total
    FROM kategori k
    LEFT JOIN pengaduan p ON p.kategori_id = k.id
    GROUP BY k.id, k.nama
    ORDER BY total DESC
";
$resultKategori = mysqli_query($conn, $sqlKategori);

// Mengambil lima pengaduan terbaru
$sqlTerbaru = "
    SELECT
        p.id,
        p.kode,
        p.nama_pelapor,
        p.lokasi,
        p.status,
        p.created_at,
        k.nama AS kategori
    FROM pengaduan p
    LEFT JOIN kategori k ON p.kategori_prediksi_id = k.id
    ORDER BY p.created_at DESC
    LIMIT 5
";
$resultTerbaru = mysqli_query($conn, $sqlTerbaru);

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Sistem Pengaduan Warga</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f3f6fa;
            color: #263445;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 255px;
            background: #10243e;
            color: white;
            padding: 25px 18px;
            flex-shrink: 0;
        }

        .brand {
            padding: 5px 10px 28px;
            border-bottom: 1px solid rgba(255,255,255,.12);
        }

        .brand h2 {
            font-size: 19px;
            margin-bottom: 7px;
        }

        .brand p {
            color: #a9bad0;
            font-size: 11px;
            line-height: 1.6;
        }

        .menu-title {
            color: #8499b4;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.2px;
            margin: 27px 10px 12px;
        }

        .menu a {
            display: block;
            text-decoration: none;
            color: #c6d2e0;
            padding: 13px 14px;
            margin-bottom: 6px;
            border-radius: 8px;
            font-size: 13px;
            transition: .2s;
        }

        .menu a:hover,
        .menu a.active {
            background: #1e4774;
            color: white;
        }

        .menu a.active {
            border-left: 3px solid #65a9f3;
        }

        .sidebar-footer {
            margin-top: 35px;
            padding: 15px 10px;
            border-top: 1px solid rgba(255,255,255,.12);
            color: #9fb0c5;
            font-size: 11px;
            line-height: 1.7;
        }

        /* MAIN */
        .main {
            flex: 1;
            min-width: 0;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 24px;
            color: #142b48;
            margin-bottom: 7px;
        }

        .topbar p {
            font-size: 13px;
            color: #7b899a;
        }

        /* ADMIN INFO DAN LOGOUT */
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-info {
            background: white;
            padding: 11px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #e6ebf1;
        }

        .btn-logout {
            display: inline-block;
            padding: 11px 17px;
            background: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .btn-logout:hover {
            background: #b02a37;
        }

        /* STATISTICS */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            border: 1px solid #e9eef4;
            box-shadow: 0 3px 12px rgba(20, 43, 72, .03);
        }

        .stat-label {
            font-size: 12px;
            color: #8290a1;
            margin-bottom: 13px;
        }

        .stat-number {
            font-size: 30px;
            font-weight: 800;
            color: #183b64;
        }

        .stat-note {
            font-size: 11px;
            color: #9aa5b3;
            margin-top: 8px;
        }

        .stat-card.waiting {
            border-top: 3px solid #e5a43b;
        }

        .stat-card.process {
            border-top: 3px solid #3988d5;
        }

        .stat-card.done {
            border-top: 3px solid #36a779;
        }

        .stat-card.total {
            border-top: 3px solid #183b64;
        }

        /* CONTENT */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1.6fr;
            gap: 20px;
        }

        .panel {
            background: white;
            border: 1px solid #e8edf3;
            border-radius: 12px;
            padding: 22px;
            min-width: 0;
            box-shadow: 0 3px 12px rgba(20, 43, 72, .03);
        }

        .panel-header {
            margin-bottom: 22px;
        }

        .panel-header h3 {
            font-size: 15px;
            color: #183653;
            margin-bottom: 6px;
        }

        .panel-header p {
            font-size: 11px;
            color: #8996a5;
        }

        .category-item {
            margin-bottom: 21px;
        }

        .category-info {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            margin-bottom: 9px;
        }

        .category-info strong {
            color: #34465b;
        }

        .category-info span {
            color: #7b8999;
        }

        .progress {
            height: 8px;
            background: #edf1f6;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: #327fc4;
            border-radius: 20px;
        }

        /* TABLE */
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 520px;
        }

        th {
            text-align: left;
            background: #f6f8fb;
            color: #77879a;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .5px;
            padding: 13px 12px;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf0f4;
            font-size: 11px;
            color: #46566a;
        }

        .kode {
            color: #2367a6;
            font-weight: 700;
        }

        .status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .status.menunggu {
            background: #fff4df;
            color: #b7791f;
        }

        .status.diproses {
            background: #e5f1ff;
            color: #2768ad;
        }

        .status.selesai {
            background: #e2f6ec;
            color: #21865b;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #929eac;
        }

        .view-all {
            display: inline-block;
            margin-top: 18px;
            color: #2367a6;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
        }

        .view-all:hover {
            text-decoration: underline;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            color: #9aa5b3;
            font-size: 11px;
        }

        /* RESPONSIVE */
        @media (max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 760px) {
            .layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
            }

            .brand {
                padding-bottom: 15px;
            }

            .menu-title {
                margin-top: 17px;
            }

            .menu {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 5px;
            }

            .menu a {
                margin: 0;
                padding: 12px 10px;
            }

            .sidebar-footer {
                margin-top: 18px;
            }

            .main {
                padding: 20px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar h1 {
                font-size: 21px;
            }

            .topbar-actions {
                width: 100%;
                flex-wrap: wrap;
            }
        }

        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-number {
                font-size: 24px;
            }

            .stat-label {
                font-size: 10px;
            }

            .panel {
                padding: 16px;
            }

            .menu {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* Navigasi administrator berbasis hamburger drawer */
        .layout { display:block; }
        .sidebar { position:fixed; z-index:1001; top:0; left:0; height:100vh; overflow-y:auto; transform:translateX(-105%); transition:transform .28s ease; box-shadow:15px 0 40px rgba(0,0,0,.2); }
        .sidebar.open { transform:translateX(0); }
        .dashboard-menu-toggle { width:42px; height:42px; flex:0 0 42px; border:0; border-radius:9px; background:#879b8b; color:#102033; font-size:23px; cursor:pointer; }
        .topbar { justify-content:flex-start; }
        .topbar-actions { margin-left:auto; }
        .dashboard-menu-backdrop { position:fixed; inset:0; z-index:1000; background:rgba(7,17,29,.72); opacity:0; visibility:hidden; transition:.25s; }
        .dashboard-menu-backdrop.open { opacity:1; visibility:visible; }
        @media(max-width:760px) { .sidebar { width:min(280px,86vw); height:100vh; padding:24px 18px; } .topbar { flex-direction:row; align-items:center; } .topbar-actions { width:auto; } }

    </style>
    <link rel="stylesheet" href="../includes/assets/css/theme.css">
</head>

<body>

<div class="dashboard-menu-backdrop"></div>
<div class="layout">

    <aside class="sidebar">

        <div class="brand">
            <h2>RT 006 / RW 011</h2>
            <p>SISTEM PENGADUAN WARGA<br>ADMINISTRATOR PANEL</p>
        </div>

        <div class="menu-title">MENU UTAMA</div>

        <nav class="menu">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="pengaduan.php">Data Pengaduan</a>
            <a href="kategori.php">Data Kategori</a>
            <a href="data_latih.php">Data Latih</a>
            <a href="evaluasi.php">Evaluasi Naive Bayes</a>
            <a href="laporan.php">Laporan</a>
        </nav>

        <div class="sidebar-footer">
            Sistem Klasifikasi Pengaduan Warga<br>
            RT 006 / RW 011<br>
            Kelurahan Kebon Jeruk
        </div>

    </aside>

    <main class="main">

        <header class="topbar">
            <button type="button" class="dashboard-menu-toggle" aria-label="Buka menu" aria-expanded="false">☰</button>
            <div>
                <h1>Dashboard Administrator</h1>
                <p>Ringkasan dan monitoring pengaduan warga.</p>
            </div>

            <div class="topbar-actions">

                <div class="admin-info">
                    Administrator
                </div>

                <a href="../logout.php"
                   class="btn-logout"
                   onclick="return confirm('Apakah Anda yakin ingin logout?')">
                    Logout
                </a>

            </div>

        </header>

        <section class="stats">

            <div class="stat-card total">
                <div class="stat-label">Total Pengaduan</div>
                <div class="stat-number">
                    <?= $totalPengaduan ?>
                </div>
                <div class="stat-note">Seluruh laporan warga</div>
            </div>

            <div class="stat-card waiting">
                <div class="stat-label">Menunggu</div>
                <div class="stat-number">
                    <?= $totalMenunggu ?>
                </div>
                <div class="stat-note">Menunggu verifikasi admin</div>
            </div>

            <div class="stat-card process">
                <div class="stat-label">Diproses</div>
                <div class="stat-number">
                    <?= $totalDiproses ?>
                </div>
                <div class="stat-note">Sedang ditindaklanjuti</div>
            </div>

            <div class="stat-card done">
                <div class="stat-label">Selesai</div>
                <div class="stat-number">
                    <?= $totalSelesai ?>
                </div>
                <div class="stat-note">Pengaduan telah diselesaikan</div>
            </div>

        </section>

        <section class="content-grid">

            <div class="panel">

                <div class="panel-header">
                    <h3>Statistik Kategori</h3>
                    <p>Jumlah pengaduan berdasarkan kategori final.</p>
                </div>

                <?php if ($resultKategori && mysqli_num_rows($resultKategori) > 0): ?>

                    <?php while ($kategori = mysqli_fetch_assoc($resultKategori)): ?>

                        <?php
                        $jumlah = (int) $kategori['total'];

                        $persentase = $totalPengaduan > 0
                            ? ($jumlah / $totalPengaduan) * 100
                            : 0;
                        ?>

                        <div class="category-item">

                            <div class="category-info">
                                <strong><?= e($kategori['nama']) ?></strong>
                                <span><?= $jumlah ?> pengaduan</span>
                            </div>

                            <div class="progress">
                                <div class="progress-bar"
                                     style="width: <?= round($persentase, 2) ?>%">
                                </div>
                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty">Belum ada data kategori.</div>

                <?php endif; ?>

            </div>

            <div class="panel">

                <div class="panel-header">
                    <h3>Pengaduan Terbaru</h3>
                    <p>Lima laporan warga yang terakhir masuk.</p>
                </div>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pelapor</th>
                                <th>Kategori Prediksi</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($resultTerbaru && mysqli_num_rows($resultTerbaru) > 0): ?>

                            <?php while ($row = mysqli_fetch_assoc($resultTerbaru)): ?>

                                <?php
                                $statusClass = strtolower($row['status']);
                                ?>

                                <tr>
                                    <td class="kode">
                                        <?= e($row['kode']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['nama_pelapor'] ?: 'Anonim') ?>
                                    </td>

                                    <td>
                                        <?= e($row['kategori'] ?: 'Belum tersedia') ?>
                                    </td>

                                    <td>
                                        <span class="status <?= e($statusClass) ?>">
                                            <?= e($row['status']) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="empty">
                                    Belum ada pengaduan masuk.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <a href="pengaduan.php" class="view-all">
                    Lihat seluruh pengaduan →
                </a>

            </div>

        </section>

        <footer class="footer">
            © <?= date('Y') ?> Sistem Pengaduan Warga RT 006 / RW 011.
            All Rights Reserved.
        </footer>

    </main>

</div>

<script>
(()=>{const b=document.querySelector('.dashboard-menu-toggle'),d=document.querySelector('.sidebar'),o=document.querySelector('.dashboard-menu-backdrop');if(!b||!d||!o)return;const close=()=>{d.classList.remove('open');o.classList.remove('open');b.setAttribute('aria-expanded','false');b.textContent='☰'};b.addEventListener('click',()=>{const open=!d.classList.contains('open');d.classList.toggle('open',open);o.classList.toggle('open',open);b.setAttribute('aria-expanded',String(open));b.textContent=open?'×':'☰'});o.addEventListener('click',close);document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});})();
</script>
<script src="../includes/assets/js/script.js" defer></script>
</body>
</html>
