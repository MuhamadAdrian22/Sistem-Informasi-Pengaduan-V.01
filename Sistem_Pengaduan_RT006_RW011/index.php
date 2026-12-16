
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
      :root { --navy:#101b2b; --green:#a8c5ad; --muted-green:#879b8b; }
      body { background:#101b2b; }
      .navbar { background:rgba(12,25,40,.92); border-color:rgba(255,255,255,.12); backdrop-filter:blur(14px); }
      .brand strong { color:#f4f7f4; } .brand small { color:#c1cec5; }
      .nav-menu a { color:#d5dfd8; } .nav-menu a:hover,.nav-menu a.active { color:#b8d1bd; }
      .nav-menu .nav-login { background:#879b8b; color:#102033; }
      .nav-toggle { display:none; width:44px; height:42px; border:1px solid rgba(255,255,255,.25); border-radius:9px; background:transparent; color:white; font-size:25px; }
      .hero { position:relative; isolation:isolate; min-height:690px; padding:110px 0 100px; overflow:hidden; background:transparent; color:#fff; }
      .hero-bg { position:absolute; z-index:-2; inset:-12% 0; background:linear-gradient(90deg,rgba(7,17,29,.88),rgba(7,17,29,.58)),url('includes/assets/img/foto1.jpg') center/cover no-repeat; will-change:transform; }
      .hero::after { content:''; position:absolute; z-index:-1; inset:0; background:linear-gradient(180deg,transparent 65%,#101b2b 100%); pointer-events:none; }
      .hero h1,.section-heading h2 { color:#fff; } .hero-title > .hero-line .hero-word { color:#fff; } .hero-title > span:last-child .hero-word { color:#a8c5ad; }
      .hero .eyebrow,.services .eyebrow { color:#c2d8c6; }
      .hero-text>p,.hero-note,.section-heading p { color:#e0e7ed; }
      .hero-word { display:inline-block; opacity:1; transform:translateY(0); }
      .hero-visual { will-change:transform; }
      .visual-card,.service-card { background:rgba(255,255,255,.97); }
      .services { background:#101b2b; padding:70px 0 85px; }
      .service-card { border:1px solid rgba(255,255,255,.12); box-shadow:0 15px 45px rgba(0,0,0,.16); }
      .information { background:rgba(10,24,39,.96); color:#fff; }
      .information h2 { color:#fff; } .information-content>p { color:#d7e0e8; }
      .footer { background:#0b1421; color:#c1cec5; }
      @media(max-width:760px) {
        .nav-toggle { display:block; }
        .nav-menu { display:none; position:absolute; top:100%; left:5%; right:5%; padding:14px; border:1px solid rgba(255,255,255,.14); border-radius:12px; background:#101b2b; box-shadow:0 18px 35px rgba(0,0,0,.25); flex-direction:column; align-items:stretch; gap:0; }
        .nav-menu.is-open { display:flex; }
        .nav-menu a { padding:13px 12px; border-radius:7px; }
        .nav-menu .nav-login { text-align:center; margin-top:7px; }
        .hero { min-height:650px; padding:80px 0; }
        .hero-bg { background-position:58% center; }
      }
      @media(prefers-reduced-motion:reduce) { .hero-word { opacity:1; transform:none; } }
    </style>
    <link rel="stylesheet" href="includes/assets/css/theme.css">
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

        <button class="nav-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="mainNav">☰</button>

        <nav class="nav-menu" id="mainNav" aria-label="Navigasi utama">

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
        <div class="hero-bg" aria-hidden="true"></div>
        <div class="container hero-content">

            <div class="hero-text">

                <span class="eyebrow">
                    PELAYANAN MASYARAKAT
                </span>

                <h1 class="hero-title">
                    <span class="hero-line"><span class="hero-word">Sampaikan</span> <span class="hero-word">Pengaduan,</span></span><br>
                    <span><span class="hero-word">Kami</span> <span class="hero-word">Siap</span> <span class="hero-word">Mendengarkan.</span></span>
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

<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('.nav-toggle');
  const menu = document.querySelector('#mainNav');
  if (toggle && menu) {
    const closeMenu = () => {
      menu.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.setAttribute('aria-label', 'Buka navigasi');
      toggle.textContent = '☰';
    };
    toggle.addEventListener('click', () => {
      const open = menu.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
      toggle.textContent = open ? '×' : '☰';
    });
    menu.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeMenu(); });
    document.addEventListener('click', event => {
      if (!menu.contains(event.target) && !toggle.contains(event.target)) closeMenu();
    });
  }
  if (window.gsap && window.ScrollTrigger && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    gsap.registerPlugin(ScrollTrigger);
    gsap.set('.hero-word', { opacity: 0, y: 28 });
    gsap.to('.hero-bg', { yPercent: 24, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
    gsap.fromTo('.hero-visual', { y: 0 }, { y: -85, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
    gsap.to('.hero-word', { opacity: 1, y: 0, duration: .65, stagger: .12, ease: 'power3.out', scrollTrigger: { trigger: '.hero-title', start: 'top 82%', toggleActions: 'play none none reverse' } });
    gsap.utils.toArray('.service-card').forEach((card, i) => gsap.from(card, { y: 35, opacity: 0, duration: .7, delay: i*.08, scrollTrigger: { trigger: card, start: 'top 88%', toggleActions: 'play none none reverse' } }));
  } else {
    document.querySelectorAll('.hero-word').forEach(word => { word.style.opacity = '1'; word.style.transform = 'none'; });
  }
});
</script>
<script src="includes/assets/js/script.js" defer></script>
</body>
</html>
