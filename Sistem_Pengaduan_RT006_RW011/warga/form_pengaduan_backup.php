
<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/naive_bayes.php';

$error = '';
$kodeBerhasil = '';
$kategoriBerhasil = '';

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

            // Upload foto bersifat opsional
            if (isset($_FILES['foto']) &&
                $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {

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

                        if (!is_dir($folderUpload)) {
                            mkdir($folderUpload, 0755, true);
                        }

                        $namaFile = 'bukti_' . bin2hex(random_bytes(12))
                            . '.' . $formatFoto[$mime];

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

            // Simpan pengaduan apabila tidak ada kesalahan upload
            if ($error === '') {

                $kodePengaduan = 'ADU-' . date('Ymd') . '-'
                    . strtoupper(bin2hex(random_bytes(3)));

                $kategoriPrediksi = (int) $prediksi['kategori_id'];
                $kategoriFinal = null;
                $status = 'Menunggu verifikasi';

                $sql = "INSERT INTO pengaduan
                    (
                        kode_pengaduan,
                        nama_pelapor,
                        no_hp,
                        lokasi,
                        isi_pengaduan,
                        foto,
                        kategori_prediksi,
                        kategori_final,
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
                        $error = 'Pengaduan gagal disimpan. Silakan coba kembali.';
                    }

                    mysqli_stmt_close($stmt);

                } else {
                    $error = 'Terjadi kesalahan pada proses penyimpanan.';
                }

                // Hapus foto apabila penyimpanan database gagal
                if ($error !== '' && $fotoTersimpan) {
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

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .form-section {
            background: #f5f7fa;
            padding: 55px 0 75px;
            min-height: 75vh;
        }

        .form-wrapper {
            max-width: 760px;
            margin: auto;
            background: #fff;
            border: 1px solid #e4e9ef;
            border-radius: 12px;
            padding: 35px;
        }

        .form-heading {
            margin-bottom: 28px;
        }

        .form-heading h1 {
            font-size: 27px;
            margin-bottom: 8px;
        }

        .form-heading p {
            color: #6b7888;
            font-size: 13px;
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .form-group label span {
            color: #d33;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d8e0e9;
            border-radius: 7px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        .form-control:focus {
            border-color: #1557a0;
            box-shadow: 0 0 0 3px rgba(21,87,160,.08);
        }

        textarea.form-control {
            min-height: 145px;
            resize: vertical;
        }

        .form-help {
            display: block;
            color: #788596;
            font-size: 11px;
            margin-top: 7px;
        }

        .form-alert {
            padding: 14px 16px;
            border-radius: 7px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .form-alert.error {
            background: #fff0f0;
            color: #b42318;
            border: 1px solid #f3caca;
        }

        .form-alert.success {
            background: #eaf7ef;
            color: #167344;
            border: 1px solid #b9e3c9;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
            flex-wrap: wrap;
        }

        .form-actions button {
            border: none;
            cursor: pointer;
            font-family: inherit;
        }

        .success-code {
            display: block;
            background: #fff;
            border: 1px dashed #168653;
            padding: 13px;
            margin: 12px 0;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 1px;
            text-align: center;
        }

        @media(max-width: 600px) {
            .form-wrapper {
                padding: 23px 18px;
            }
        }
    </style>
</head>

<body>

<header class="navbar">
    <div class="container nav-content">

        <a href="../index.php" class="brand">
            <div class="brand-icon">RT</div>
            <div>
                <strong>LAYANAN PENGADUAN</strong>
                <small>RT 006 / RW 011 Kebon Jeruk</small>
            </div>
        </a>

        <nav class="nav-menu">
            <a href="../index.php">Beranda</a>
            <a href="form_pengaduan.php" class="active">Buat Pengaduan</a>
            <a href="cek_pengaduan.php">Cek Status</a>
        </nav>

    </div>
</header>

<main class="form-section">
    <div class="container">

        <div class="form-wrapper">

            <div class="form-heading">
                <span class="eyebrow">LAYANAN MASYARAKAT</span>
                <h1>Formulir Pengaduan Warga</h1>
                <p>
                    Silakan lengkapi informasi pengaduan Anda
                    dengan benar agar dapat ditindaklanjuti.
                </p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="form-alert error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($kodeBerhasil !== ''): ?>

                <div class="form-alert success">
                    <strong>Pengaduan berhasil dikirim!</strong>

                    <p>
                        Simpan kode pengaduan berikut untuk
                        memeriksa perkembangan laporan Anda.
                    </p>

                    <div class="success-code">
                        <?= htmlspecialchars($kodeBerhasil) ?>
                    </div>

                    <p>
                        Kategori hasil klasifikasi:
                        <strong>
                            <?= htmlspecialchars($kategoriBerhasil) ?>
                        </strong>
                    </p>

                    <p>Status: Menunggu verifikasi</p>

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

                <form method="POST"
                      action=""
                      enctype="multipart/form-data">

                    <div class="form-group">
                        <label>Nama Pelapor (Opsional)</label>
                        <input
                            type="text"
                            name="nama_pelapor"
                            class="form-control"
                            maxlength="100"
                            value="<?= htmlspecialchars($_POST['nama_pelapor'] ?? '') ?>"
                            placeholder="Masukkan nama Anda">
                    </div>

                    <div class="form-group">
                        <label>Nomor HP (Opsional)</label>
                        <input
                            type="tel"
                            name="no_hp"
                            class="form-control"
                            maxlength="20"
                            value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                            placeholder="Contoh: 081234567890">
                    </div>

                    <div class="form-group">
                        <label>Lokasi Kejadian <span>*</span></label>
                        <input
                            type="text"
                            name="lokasi"
                            class="form-control"
                            maxlength="255"
                            required
                            value="<?= htmlspecialchars($_POST['lokasi'] ?? '') ?>"
                            placeholder="Contoh: Jalan Kebon Jeruk Raya RT 006">
                    </div>

                    <div class="form-group">
                        <label>Isi Pengaduan <span>*</span></label>
                        <textarea
                            name="isi_pengaduan"
                            class="form-control"
                            maxlength="5000"
                            minlength="10"
                            required
                            placeholder="Jelaskan permasalahan yang terjadi secara jelas..."><?= htmlspecialchars($_POST['isi_pengaduan'] ?? '') ?></textarea>

                        <small class="form-help">
                            Minimal 10 karakter dan maksimal 5000 karakter.
                            Teks ini akan diproses menggunakan algoritma Naive Bayes.
                        </small>
                    </div>

                    <div class="form-group">
                        <label>Foto Bukti (Opsional)</label>
                        <input
                            type="file"
                            name="foto"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png">

                        <small class="form-help">
                            Format JPG, JPEG, atau PNG. Maksimal 2 MB.
                            Anda tetap dapat mengirim laporan tanpa foto.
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
            <p>RT 006 / RW 011 Kelurahan Kebon Jeruk, Jakarta Barat</p>
        </div>

        <p>© <?= date('Y') ?> Sistem Pengaduan Warga.</p>
    </div>
</footer>

</body>
</html>
