
<?php
require_once __DIR__ . '/../config/koneksi.php';

$hasil = null;
$error = '';
$sukses = '';
$kode = '';

function aman($nilai) {
    return htmlspecialchars((string)($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = strtoupper(trim($_POST['kode'] ?? ''));

    if ($kode === '') {
        $error = 'Kode pengaduan belum diisi. Silakan masukkan kode pengaduan Anda.';
    } elseif (strlen($kode) > 20) {
        $error = 'Format kode pengaduan tidak valid. Periksa kembali kode Anda.';
    } else {
        $sql = "SELECT
                    p.kode,
                    p.nama_pelapor,
                    p.lokasi,
                    p.isi,
                    p.bukti,
                    p.status,
                    p.tanggapan,
                    p.created_at,
                    k.nama AS nama_kategori
                FROM pengaduan p
                LEFT JOIN kategori k
                    ON p.kategori_prediksi_id = k.id
                WHERE p.kode = ?
                LIMIT 1";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            error_log('Gagal menyiapkan query cek pengaduan: ' . mysqli_error($conn));
            $error = 'Sistem gagal menyiapkan pemeriksaan data. Silakan coba kembali.';
        } else {
            mysqli_stmt_bind_param($stmt, 's', $kode);

            if (!mysqli_stmt_execute($stmt)) {
                error_log('Gagal menjalankan query cek pengaduan: ' . mysqli_stmt_error($stmt));
                $error = 'Terjadi gangguan saat mengambil data pengaduan. Silakan coba kembali.';
            } else {
                $result = mysqli_stmt_get_result($stmt);

                if ($result === false) {
                    error_log('Gagal mengambil hasil cek pengaduan: ' . mysqli_error($conn));
                    $error = 'Sistem tidak dapat membaca hasil pemeriksaan data.';
                } else {
                    $hasil = mysqli_fetch_assoc($result);

                    if ($hasil) {
                        $sukses = 'Data pengaduan berhasil ditemukan.';
                    } else {
                        $error = 'Kode pengaduan tidak ditemukan. Pastikan kode yang dimasukkan benar.';
                    }
                }
            }

            mysqli_stmt_close($stmt);
        }
    }
}

$kelasStatus = '';
$namaStatus = '';

if ($hasil) {
    $statusAsli = $hasil['status'] ?? '';

    if ($statusAsli === 'Diproses') {
        $kelasStatus = 'proses';
    } elseif ($statusAsli === 'Selesai') {
        $kelasStatus = 'selesai';
    } else {
        $kelasStatus = 'menunggu';
    }

    $namaStatus = $statusAsli === 'Menunggu'
        ? 'Menunggu Verifikasi'
        : $statusAsli;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cek Status Pengaduan | RT 006 RW 011</title>

    <link rel="stylesheet" href="../includes/assets/css/style.css">

    <style>
        /* =========================================
           HALAMAN CEK STATUS PENGADUAN
        ========================================= */

        body {
            min-height: 100vh;
            margin: 0;
            font-family: Arial, sans-serif;
            color: #263445;

            background-color: #101b2b;
            background-image:
                linear-gradient(
                    rgba(8, 17, 29, .70),
                    rgba(8, 17, 29, .78)
                ),
                url("../assets/img/foto1.jpg");
            background-position: center;
            background-size: cover;
            background-attachment: fixed;
            background-repeat: no-repeat;
        }

        /* Container */

        .cek-container {
            width: 100%;
            max-width: 800px;
            box-sizing: border-box;
            margin: 0 auto;
            padding: 55px 22px;
        }

        /* Kotak utama putih */

        .cek-card {
            width: 100%;
            box-sizing: border-box;
            padding: 35px;
            border-radius: 16px;

            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, .8);

            box-shadow: 0 18px 55px rgba(0, 0, 0, .30);
        }

        /* Judul */

        .cek-header {
            margin-bottom: 25px;
        }

        .cek-label {
            display: inline-block;
            margin-bottom: 13px;
            padding: 7px 13px;

            border: 1px solid #dce7df;
            border-radius: 30px;

            color: #536d5a;
            background: #eef4ef;

            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1.2px;
        }

        .cek-header h1 {
            margin: 0 0 12px;
            color: #101b2b;
            font-size: 28px;
            line-height: 1.3;
        }

        .cek-header p {
            margin: 0;
            color: #687586;
            font-size: 14px;
            line-height: 1.8;
        }

        /* Form pencarian */

        .cek-form {
            display: flex;
            gap: 11px;
            margin-top: 25px;
        }

        .cek-form input {
            flex: 1;
            min-width: 0;
            box-sizing: border-box;
            padding: 15px 16px;

            color: #263445;
            background: #ffffff;

            border: 1px solid #dce2e8;
            border-radius: 9px;
            outline: none;

            font-size: 14px;
            transition: .2s;
        }

        .cek-form input::placeholder {
            color: #9aa5b1;
        }

        .cek-form input:focus {
            border-color: #879b8b;
            box-shadow: 0 0 0 3px rgba(135, 155, 139, .15);
        }

        .cek-form button {
            padding: 0 22px;
            border: none;
            border-radius: 9px;

            background: #101b2b;
            color: #ffffff;

            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: .2s;
        }

        .cek-form button:hover {
            background: #263c54;
            transform: translateY(-1px);
        }

        /* Pesan */

        .pesan {
            margin-top: 22px;
            padding: 15px 17px;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.7;
        }

        .pesan-error {
            color: #a12d2d;
            background: #fff0f0;
            border: 1px solid #f2caca;
        }

        .pesan-sukses {
            color: #27633b;
            background: #eef9f0;
            border: 1px solid #cce8d2;
        }

        /* Hasil pengaduan */

        .hasil {
            margin-top: 25px;
            padding: 23px;

            background: #f8faf9;
            border: 1px solid #e3e9e5;
            border-radius: 12px;
        }

        .hasil h2 {
            margin: 0 0 20px;
            padding-bottom: 14px;

            color: #101b2b;
            font-size: 19px;

            border-bottom: 1px solid #e1e7e3;
        }

        .baris {
            margin: 15px 0;
            color: #354456;
            font-size: 13px;
            line-height: 1.8;
            overflow-wrap: anywhere;
        }

        .label {
            display: inline-block;
            min-width: 145px;
            margin-right: 5px;

            color: #536d5a;
            font-weight: bold;
        }

        /* Status pengaduan */

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 30px;

            font-size: 11px;
            font-weight: bold;
        }

        .status.menunggu {
            color: #946b16;
            background: #fff5dc;
            border: 1px solid #f1dfad;
        }

        .status.proses {
            color: #23649d;
            background: #eaf4ff;
            border: 1px solid #c9e1fa;
        }

        .status.selesai {
            color: #276b3c;
            background: #eaf8ed;
            border: 1px solid #c8e9d0;
        }

        /* Bukti foto */

        .bukti-link {
            display: inline-block;
            margin-top: 5px;
            color: #536d5a;
            text-decoration: none;
            font-weight: bold;
        }

        .bukti-link:hover {
            color: #101b2b;
            text-decoration: underline;
        }

        /* Navigasi kembali */

        .kembali {
            display: inline-block;
            margin-top: 25px;

            color: #536d5a;
            font-size: 13px;
            text-decoration: none;
            transition: .2s;
        }

        .kembali:hover {
            color: #101b2b;
            transform: translateX(-3px);
        }

        /* Footer */

        .cek-footer {
            margin-top: 27px;
            padding-top: 18px;

            border-top: 1px solid #e7ece8;

            color: #89939e;
            font-size: 11px;
            line-height: 1.7;
            text-align: center;
        }

        /* Responsive HP */

        @media (max-width: 560px) {
            .cek-container {
                padding: 25px 14px;
            }

            .cek-card {
                padding: 23px 18px;
                border-radius: 14px;
            }

            .cek-header h1 {
                font-size: 23px;
            }

            .cek-header p {
                font-size: 13px;
            }

            .cek-form {
                flex-direction: column;
            }

            .cek-form input {
                width: 100%;
                padding: 14px;
            }

            .cek-form button {
                width: 100%;
                min-height: 46px;
            }

            .hasil {
                padding: 18px 15px;
            }

            .label {
                display: block;
                min-width: auto;
                margin-bottom: 2px;
            }

            .baris {
                margin: 14px 0;
            }
        }
    </style>
    <link rel="stylesheet" href="../includes/assets/css/theme.css">
</head>

<body>

<!-- HEADER SAMA DENGAN INDEX.PHP -->

<header class="navbar">
    <div class="container nav-content">

        <a href="../index.php" class="brand">
            <div class="brand-icon">RT</div>
            <div>
                <strong>LAYANAN PENGADUAN</strong>
                <small>RT 006 / RW 011 Kebon Jeruk</small>
            </div>
        </a>

        <button class="nav-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="mainNav">☰</button>

        <nav class="nav-menu" id="mainNav" aria-label="Navigasi utama">
            <a href="../index.php">Beranda</a>
            <a href="form_pengaduan.php">Buat Pengaduan</a>
            <a href="cek_pengaduan.php" class="active">Cek Status</a>
            <a href="../login.php" class="nav-login">Login Admin</a>
        </nav>

    </div>
</header>

<div class="cek-container">

    <main class="cek-card">

        <header class="cek-header">
            <span class="cek-label">
                LAYANAN WARGA RT 006 / RW 011
            </span>

            <h1>Cek Status Pengaduan</h1>

            <p>
                Pantau perkembangan laporan pengaduan Anda dengan memasukkan
                kode pengaduan yang diperoleh setelah mengirim laporan.
            </p>
        </header>

        <form method="POST" class="cek-form">
            <input
                type="text"
                name="kode"
                placeholder="Contoh: ADU-20261207-CDFDD4"
                value="<?= aman($kode) ?>"
                maxlength="20"
                autocomplete="off"
                required
            >

            <button type="submit">
                Cek Status
            </button>
        </form>

        <?php if ($error !== ''): ?>
            <div class="pesan pesan-error" role="alert">
                <strong>Pemeriksaan gagal</strong><br>
                <?= aman($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($sukses !== ''): ?>
            <div class="pesan pesan-sukses" role="status">
                <strong>Pengaduan ditemukan</strong><br>
                <?= aman($sukses) ?>
            </div>
        <?php endif; ?>

        <?php if ($hasil): ?>

            <section class="hasil">

                <h2>Informasi Pengaduan</h2>

                <div class="baris">
                    <span class="label">Kode Pengaduan</span>
                    <?= aman($hasil['kode']) ?>
                </div>

                <div class="baris">
                    <span class="label">Nama Pelapor</span>
                    <?= aman($hasil['nama_pelapor'] ?? '-') ?>
                </div>

                <div class="baris">
                    <span class="label">Lokasi</span>
                    <?= aman($hasil['lokasi'] ?? '-') ?>
                </div>

                <div class="baris">
                    <span class="label">Isi Pengaduan</span>
                    <div><?= nl2br(aman($hasil['isi'])) ?></div>
                </div>

                <div class="baris">
                    <span class="label">Kategori Prediksi</span>
                    <?= aman($hasil['nama_kategori'] ?? 'Belum tersedia') ?>
                </div>

                <div class="baris">
                    <span class="label">Status Pengaduan</span>

                    <span class="status <?= aman($kelasStatus) ?>">
                        <?= aman($namaStatus) ?>
                    </span>
                </div>

                <div class="baris">
                    <span class="label">Tanggal Pengaduan</span>
                    <?= aman($hasil['created_at']) ?>
                </div>

                <div class="baris">
                    <span class="label">Tanggapan Admin</span>
                    <div>
                        <?= nl2br(aman(
                            $hasil['tanggapan'] ?: 'Belum ada tanggapan dari admin.'
                        )) ?>
                    </div>
                </div>

                <?php if (!empty($hasil['bukti'])): ?>
                    <div class="baris">
                        <span class="label">Bukti Foto</span>

                        <a
                            class="bukti-link"
                            href="../uploads/<?= rawurlencode(basename($hasil['bukti'])) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Lihat Bukti Pengaduan
                        </a>
                    </div>
                <?php endif; ?>

            </section>

        <?php endif; ?>

        <a class="kembali" href="../index.php">
            &larr; Kembali ke Halaman Utama
        </a>

        <footer class="cek-footer">
            Layanan Pengaduan Warga RT 006 / RW 011<br>
            Kelurahan Kebon Jeruk, Jakarta Barat
        </footer>

    </main>

</div>


<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('.nav-toggle');
  const menu = document.getElementById('mainNav');
  if (!toggle || !menu) return;
  const closeMenu = () => {
    menu.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Buka navigasi');
    toggle.textContent = '☰';
  };
  toggle.addEventListener('click', () => {
    const isOpen = menu.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(isOpen));
    toggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
    toggle.textContent = isOpen ? '×' : '☰';
  });
  menu.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
  document.addEventListener('keydown', event => { if (event.key === 'Escape') closeMenu(); });
  document.addEventListener('click', event => {
    if (!menu.contains(event.target) && !toggle.contains(event.target)) closeMenu();
  });
});
</script>
<script src="../includes/assets/js/script.js" defer></script>
</body>
</html>
