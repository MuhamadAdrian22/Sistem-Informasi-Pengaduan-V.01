
<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/naive_bayes.php';

$error = '';
$kodeBerhasil = '';
$kategoriBerhasil = '';

function amanForm($nilai) {
    return htmlspecialchars((string)($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama_pelapor'] ?? '');
    $noHp = trim($_POST['no_hp'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $isiPengaduan = trim($_POST['isi_pengaduan'] ?? '');

    // Validasi input
    if ($lokasi === '' || $isiPengaduan === '') {
        $error = 'Lokasi dan isi pengaduan wajib diisi.';
    } elseif (mb_strlen($isiPengaduan, 'UTF-8') < 10) {
        $error = 'Isi pengaduan minimal 10 karakter.';
    } elseif (mb_strlen($isiPengaduan, 'UTF-8') > 5000) {
        $error = 'Isi pengaduan maksimal 5000 karakter.';
    } else {

        // Klasifikasi teks menggunakan Naive Bayes
        $prediksi = klasifikasiNaiveBayes($isiPengaduan);

        if (!$prediksi['success']) {
            $error = $prediksi['message'];
        } else {

            $foto = null;
            $fotoTersimpan = false;
            $tujuan = '';

            // Upload foto bersifat opsional
            if (
                isset($_FILES['foto']) &&
                $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $file = $_FILES['foto'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Terjadi kesalahan saat mengunggah foto.';
                } elseif ($file['size'] > 2 * 1024 * 1024) {
                    $error = 'Ukuran foto maksimal 2 MB.';
                } else {

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    $formatFoto = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png'
                    ];

                    if (!isset($formatFoto[$mime])) {
                        $error = 'Foto harus berformat JPG, JPEG, atau PNG.';
                    } else {

                        $folderUpload = __DIR__ . '/../uploads/';

                        if (
                            !is_dir($folderUpload) &&
                            !mkdir($folderUpload, 0755, true) &&
                            !is_dir($folderUpload)
                        ) {
                            $error = 'Folder penyimpanan foto tidak dapat dibuat.';
                        } else {

                            $namaFile = 'bukti_' .
                                bin2hex(random_bytes(12)) .
                                '.' . $formatFoto[$mime];

                            $tujuan = $folderUpload . $namaFile;

                            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                                $foto = $namaFile;
                                $fotoTersimpan = true;
                            } else {
                                $error = 'Foto gagal disimpan ke server.';
                            }
                        }
                    }
                }
            }

            // Simpan pengaduan apabila tidak ada kesalahan upload
            if ($error === '') {

                $kodePengaduan = 'ADU-' . date('Ymd') . '-' .
                    strtoupper(bin2hex(random_bytes(3)));

                $kategoriPrediksi = (int) $prediksi['kategori_id'];
                $kategoriFinal = null;
                $status = 'Menunggu';

                $sql = "INSERT INTO pengaduan
                    (
                        kode,
                        nama_pelapor,
                        no_hp,
                        lokasi,
                        isi,
                        bukti,
                        kategori_prediksi_id,
                        kategori_id,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssiis",
                        $kodePengaduan,
                        $nama,
                        $noHp,
                        $lokasi,
                        $isiPengaduan,
                        $foto,
                        $kategoriPrediksi,
                        $kategoriFinal,
                        $status
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $kodeBerhasil = $kodePengaduan;
                        $kategoriBerhasil = $prediksi['nama_kategori'];
                    } else {
                        error_log('Gagal menyimpan pengaduan: ' . mysqli_stmt_error($stmt));
                        $error = 'Pengaduan gagal disimpan. Silakan coba kembali.';
                    }

                    mysqli_stmt_close($stmt);

                } else {
                    error_log('Gagal menyiapkan query pengaduan: ' . mysqli_error($conn));
                    $error = 'Terjadi kesalahan pada proses penyimpanan.';
                }

                // Hapus foto apabila penyimpanan database gagal
                if ($error !== '' && $fotoTersimpan && is_file($tujuan)) {
                    unlink($tujuan);
                }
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

    <title>Buat Pengaduan | RT 006 RW 011</title>

    <link rel="stylesheet" href="../includes/assets/css/style.css">
    <style>
        
        /* =====================================
           HALAMAN FORMULIR PENGADUAN
        ===================================== */

        body {
            min-height: 100vh;
            margin: 0;
            color: #263445;
            font-family: Arial, sans-serif;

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

        /* Area utama */

        .form-section {
            min-height: 75vh;
            box-sizing: border-box;
            padding: 50px 0 65px;
            background: transparent;
        }

        .form-wrapper {
            width: 100%;
            max-width: 760px;
            box-sizing: border-box;
            margin: 0 auto;
            padding: 35px;

            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 16px;

            box-shadow: 0 18px 55px rgba(0, 0, 0, .30);
        }

        /* Judul */

        .form-heading {
            margin-bottom: 28px;
        }

        .eyebrow {
            display: inline-block;
            margin-bottom: 13px;
            padding: 7px 13px;

            color: #536d5a;
            background: #eef4ef;
            border: 1px solid #dce7df;
            border-radius: 30px;

            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1.2px;
        }

        .form-heading h1 {
            margin: 0 0 12px;
            color: #101b2b;
            font-size: 28px;
            line-height: 1.3;
        }

        .form-heading p {
            margin: 0;
            color: #687586;
            font-size: 13px;
            line-height: 1.8;
        }

        /* Input */

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            color: #354456;
            font-size: 13px;
            font-weight: 700;
        }

        .form-group label span {
            color: #d34d4d;
        }

        .form-control {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 13px 15px;

            color: #263445;
            background: #ffffff;

            border: 1px solid #dce2e8;
            border-radius: 9px;

            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: .2s;
        }

        .form-control::placeholder {
            color: #9aa5b1;
        }

        .form-control:focus {
            border-color: #879b8b;
            box-shadow: 0 0 0 3px rgba(135, 155, 139, .15);
        }

        textarea.form-control {
            min-height: 155px;
            resize: vertical;
            line-height: 1.7;
        }

        input[type="file"].form-control {
            padding: 10px;
        }

        input[type="file"]::file-selector-button {
            padding: 8px 12px;
            margin-right: 10px;

            color: #ffffff;
            background: #101b2b;
            border: none;
            border-radius: 6px;

            font-weight: bold;
            cursor: pointer;
        }

        .form-help {
            display: block;
            margin-top: 8px;

            color: #89939e;
            font-size: 11px;
            line-height: 1.7;
        }

        /* Notifikasi */

        .form-alert {
            padding: 16px 18px;
            margin-bottom: 23px;
            border-radius: 9px;

            font-size: 13px;
            line-height: 1.7;
        }

        .form-alert.error {
            color: #a12d2d;
            background: #fff0f0;
            border: 1px solid #f2caca;
        }

        .form-alert.success {
            color: #27633b;
            background: #eef9f0;
            border: 1px solid #cce8d2;
        }

        .form-alert p {
            margin: 9px 0;
        }

        /* Kode pengaduan */

        .success-code {
            display: block;
            box-sizing: border-box;
            width: 100%;
            padding: 16px 12px;
            margin: 15px 0;

            color: #263445;
            background: #f4f8f5;

            border: 1px dashed #879b8b;
            border-radius: 9px;

            font-size: 20px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-align: center;
            overflow-wrap: anywhere;
        }

        /* Tombol */

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
            flex-wrap: wrap;
        }

        .form-actions .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            box-sizing: border-box;
            min-height: 45px;
            padding: 12px 20px;

            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .form-actions .btn-primary {
            color: #ffffff !important;
            background: #101b2b !important;
            border: 1px solid #101b2b !important;
        }

        .form-actions .btn-primary:hover {
            background: #263c54 !important;
            border-color: #263c54 !important;
            transform: translateY(-2px);
        }

        .form-actions .btn-outline {
            color: #536d5a !important;
            background: #ffffff !important;
            border: 1px solid #cbd8ce !important;
        }

        .form-actions .btn-outline:hover {
            color: #101b2b !important;
            background: #f1f5f2 !important;
        }

        /* Responsive */

        @media (max-width: 600px) {
            .form-section {
                padding: 25px 14px 40px;
            }

            .form-wrapper {
                padding: 24px 18px;
                border-radius: 14px;
            }

            .form-heading h1 {
                font-size: 23px;
            }

            .form-heading p {
                font-size: 12px;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions .btn {
                width: 100%;
                min-height: 47px;
            }

            .success-code {
                font-size: 17px;
            }
        }
    </style>
    <link rel="stylesheet" href="../includes/assets/css/theme.css">
</head>

<body>

<!-- HEADER MENGIKUTI INDEX.PHP -->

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
            <a href="form_pengaduan.php" class="active">Buat Pengaduan</a>
            <a href="cek_pengaduan.php">Cek Status</a>
            <a href="../login.php" class="nav-login">Login Admin</a>
        </nav>

    </div>
</header>

<main class="form-section">

    <div class="container">

        <div class="form-wrapper">

            <div class="form-heading">

                <span class="eyebrow">
                    LAYANAN MASYARAKAT
                </span>

                <h1>Formulir Pengaduan Warga</h1>

                <p>
                    Sampaikan permasalahan yang terjadi di lingkungan
                    RT 006 / RW 011 agar dapat diperiksa dan ditindaklanjuti
                    oleh pengurus lingkungan.
                </p>

            </div>

            <?php if ($error !== ''): ?>

                <div class="form-alert error" role="alert">
                    <strong>Pengaduan belum berhasil dikirim.</strong><br>
                    <?= amanForm($error) ?>
                </div>

            <?php endif; ?>

            <?php if ($kodeBerhasil !== ''): ?>

                <div class="form-alert success" role="status">

                    <strong>Pengaduan berhasil dikirim!</strong>

                    <p>
                        Simpan kode pengaduan berikut untuk memeriksa
                        perkembangan laporan Anda.
                    </p>

                    <div class="success-code">
                        <?= amanForm($kodeBerhasil) ?>
                    </div>

                    <p>
                        Kategori hasil klasifikasi:<br>
                        <strong>
                            <?= amanForm($kategoriBerhasil) ?>
                        </strong>
                    </p>

                    <p>
                        Status pengaduan:
                        <strong>Menunggu verifikasi</strong>
                    </p>

                    <div class="form-actions">

                        <a href="cek_pengaduan.php" class="btn btn-primary">
                            Cek Status Pengaduan
                        </a>

                        <a href="../index.php" class="btn btn-outline">
                            Kembali ke Beranda
                        </a>

                    </div>

                </div>

            <?php else: ?>

                <form
                    method="POST"
                    action=""
                    enctype="multipart/form-data"
                >

                    <div class="form-group">

                        <label for="nama_pelapor">
                            Nama Pelapor (Opsional)
                        </label>

                        <input
                            type="text"
                            id="nama_pelapor"
                            name="nama_pelapor"
                            class="form-control"
                            maxlength="100"
                            value="<?= amanForm($_POST['nama_pelapor'] ?? '') ?>"
                            placeholder="Masukkan nama Anda"
                        >

                    </div>

                    <div class="form-group">

                        <label for="no_hp">
                            Nomor HP (Opsional)
                        </label>

                        <input
                            type="tel"
                            id="no_hp"
                            name="no_hp"
                            class="form-control"
                            maxlength="20"
                            value="<?= amanForm($_POST['no_hp'] ?? '') ?>"
                            placeholder="Contoh: 081234567890"
                        >

                    </div>

                    <div class="form-group">

                        <label for="lokasi">
                            Lokasi Kejadian <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="lokasi"
                            name="lokasi"
                            class="form-control"
                            maxlength="255"
                            required
                            value="<?= amanForm($_POST['lokasi'] ?? '') ?>"
                            placeholder="Contoh: Jalan Kebon Jeruk Raya RT 006"
                        >

                        <small class="form-help">
                            Masukkan lokasi atau alamat tempat permasalahan terjadi.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="isi_pengaduan">
                            Isi Pengaduan <span>*</span>
                        </label>

                        <textarea
                            id="isi_pengaduan"
                            name="isi_pengaduan"
                            class="form-control"
                            maxlength="5000"
                            minlength="10"
                            required
                            placeholder="Jelaskan permasalahan yang terjadi secara jelas..."
                        ><?= amanForm($_POST['isi_pengaduan'] ?? '') ?></textarea>

                        <small class="form-help">
                            Minimal 10 karakter dan maksimal 5000 karakter.
                            Isi pengaduan akan diproses menggunakan algoritma Naive Bayes
                            untuk menentukan kategori laporan.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="foto">
                            Foto Bukti (Opsional)
                        </label>

                        <input
                            type="file"
                            id="foto"
                            name="foto"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        >

                        <small class="form-help">
                            Format JPG, JPEG, atau PNG. Ukuran maksimal 2 MB.
                            Anda tetap dapat mengirim pengaduan tanpa foto.
                        </small>

                    </div>

                    <div class="form-actions">

                        <button type="submit" class="btn btn-primary">
                            Kirim Pengaduan
                        </button>

                        <a href="../index.php" class="btn btn-outline">
                            Kembali
                        </a>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>

</main>

<footer class="footer">

    <div class="container footer-content">

        <div>
            <strong>LAYANAN PENGADUAN WARGA</strong>

            <p>
                RT 006 / RW 011 Kelurahan Kebon Jeruk, Jakarta Barat
            </p>
        </div>

        <p>
            © <?= date('Y') ?> Sistem Pengaduan Warga.
        </p>

    </div>

</footer>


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
