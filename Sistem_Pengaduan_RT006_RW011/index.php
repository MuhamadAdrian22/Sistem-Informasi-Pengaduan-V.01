
<?php
require_once __DIR__ . '/config/auth.php';

$adminLogin = !empty($_SESSION['admin_id']);
$namaAdmin = $_SESSION['admin_nama'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Layanan pengaduan warga RT 006 RW 011 Kelurahan Kebon Jeruk, Jakarta Barat.">
    <meta name="author" content="Sistem Pengaduan Warga RT 006 RW 011">

    <title>Layanan Pengaduan Warga | RT 006 RW 011</title>

    <link rel="stylesheet" href="includes/assets/css/style.css">

    <!-- Background foto langsung dari index.php -->
    <style>
        body {
            position: relative;
            min-height: 100vh;
            background: #101b2b !important;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            z-index: -1;
            background:
                linear-gradient(
                    rgba(8, 17, 29, 0.72),
                    rgba(8, 17, 29, 0.86)
                ),
                url("includes/assets/img/foto1.jpg") center center / cover no-repeat;
        }

        .hero,
        .services {
            background: transparent !important;
        }

        .hero,
        .hero h1,
        .section-heading h2 {
            color: #0056f5;
        }

        .hero h1 span {
            color: #a8c5ad;
        }

        .hero .eyebrow,
        .services .eyebrow {
            color: #c2d8c6;
        }

        .hero-text > p,
        .hero-note,
        .section-heading p {
            color: #e0e7ed;
        }

        .information {
            background: rgba(10, 24, 39, 0.90) !important;
            color: #ffffff;
        }

        .information h2 {
            color: #ffffff;
        }

        .information-content > p {
            color: #d7e0e8;
        }

        .visual-card,
        .service-card {
            background: rgba(255, 255, 255, 0.97);
        }

        .footer {
            background: #0b1421;
        }

        @media (max-width: 560px) {
            body::before {
                background-attachment: scroll;
            }
        }
    </style>
</head>

<body>

<!-- HEADER / NAVBAR -->
<header class="navbar">
    <div class="container nav-content">

        <a href="index.php" class="brand">
            <div class="brand-icon">RT</div>

            <div>
                <strong>LAYANAN PENGADUAN</strong>
                <small>RT 006 / RW 011 Kebon Jeruk</small>
            </div>
        </a>

        <nav class="nav-menu" aria-label="Navigasi utama">

            <a href="index.php" class="active">Beranda</a>

            <a href="warga/form_pengaduan.php">
                Buat Pengaduan
            </a>

            <a href="warga/cek_pengaduan.php">
                Cek Status
            </a>

            <?php if ($adminLogin): ?>

                <a href="admin/dashboard.php">
                    Dashboard Admin
                </a>

                <a href="logout.php" class="nav-login">
                    Logout
                </a>

            <?php else: ?>

                <a href="login.php" class="nav-login">
                    Login Admin
                </a>

            <?php endif; ?>

        </nav>
    </div>
</header>

<main>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="container hero-content">

            <div class="hero-text">

                <span class="eyebrow">
                    PELAYANAN MASYARAKAT
                </span>

                <h1>
                    Sampaikan Pengaduan,<br>
                    <span>Kami Siap Mendengarkan.</span>
                </h1>

                <p>
                    Sampaikan permasalahan di lingkungan RT 006 / RW 011
                    Kelurahan Kebon Jeruk secara mudah, cepat, dan transparan.
                    Setiap laporan akan diproses untuk membantu meningkatkan
                    kenyamanan lingkungan bersama.
                </p>

                <div class="hero-actions">

                    <a href="warga/form_pengaduan.php"
                       class="btn btn-primary">
                        Buat Pengaduan
                    </a>

                    <a href="warga/cek_pengaduan.php"
                       class="btn btn-outline">
                        Lacak Pengaduan
                    </a>

                </div>

                <div class="hero-note">
                    <span class="status-dot"></span>
                    Layanan pengaduan warga RT 006 / RW 011
                </div>

            </div>

            <div class="hero-visual">

                <div class="visual-card">

                    <div class="visual-icon">✉</div>

                    <h3>Suara Warga, Prioritas Kami</h3>

                    <p>
                        Bantu lingkungan menjadi lebih baik melalui
                        laporan dan aspirasi warga.
                    </p>

                    <div class="visual-line"></div>

                    <div class="visual-footer">
                        <span>LAYANAN MASYARAKAT</span>
                        <strong>RT 006 / RW 011</strong>
                    </div>

                </div>

                <div class="visual-decoration decoration-one"></div>
                <div class="visual-decoration decoration-two"></div>

            </div>

        </div>
    </section>

    <!-- LAYANAN -->
    <section class="services">
        <div class="container">

            <div class="section-heading">

                <span class="eyebrow">LAYANAN KAMI</span>

                <h2>Pelayanan Pengaduan Warga</h2>

                <p>
                    Gunakan layanan berikut untuk menyampaikan
                    dan memantau laporan.
                </p>

            </div>

            <div class="service-grid">

                <article class="service-card">

                    <div class="service-icon blue">01</div>

                    <h3>Buat Pengaduan</h3>

                    <p>
                        Sampaikan keluhan atau permasalahan lingkungan
                        melalui formulir pengaduan yang tersedia.
                    </p>

                    <a href="warga/form_pengaduan.php">
                        Buat laporan →
                    </a>

                </article>

                <article class="service-card">

                    <div class="service-icon green">02</div>

                    <h3>Cek Status Laporan</h3>

                    <p>
                        Pantau perkembangan laporan menggunakan kode
                        pengaduan yang diperoleh setelah mengirim laporan.
                    </p>

                    <a href="warga/cek_pengaduan.php">
                        Lacak laporan →
                    </a>

                </article>

                <article class="service-card">

                    <div class="service-icon orange">03</div>

                    <h3>Verifikasi Laporan</h3>

                    <p>
                        Setiap laporan akan diperiksa oleh administrator
                        sebelum ditindaklanjuti sesuai kebutuhan.
                    </p>

                    <?php if ($adminLogin): ?>

                        <a href="admin/dashboard.php">
                            Buka dashboard →
                        </a>

                    <?php else: ?>

                        <a href="login.php">
                            Halaman admin →
                        </a>

                    <?php endif; ?>

                </article>

            </div>
        </div>
    </section>

    <!-- INFORMASI -->
    <section class="information">
        <div class="container information-content">

            <div>
                <span class="eyebrow">KOMITMEN PELAYANAN</span>

                <h2>
                    Lingkungan yang Baik Dimulai dari
                    Kepedulian Bersama.
                </h2>
            </div>

            <p>
                Partisipasi warga membantu pengurus RT mengetahui
                permasalahan lingkungan dan menentukan tindak lanjut
                secara lebih terarah.
            </p>

        </div>
    </section>

</main>

<!-- FOOTER -->
<footer class="footer">
    <div class="container footer-content">

        <div>
            <strong>LAYANAN PENGADUAN WARGA</strong>

            <p>
                RT 006 / RW 011 Kelurahan Kebon Jeruk, Jakarta Barat
            </p>
        </div>

        <p>
            &copy; <?= date('Y'); ?>
            Sistem Pengaduan Warga.
        </p>

    </div>
</footer>

</body>
</html>
