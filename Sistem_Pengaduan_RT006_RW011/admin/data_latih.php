
<?php
// =====================================================
// DATA LATIH NAIVE BAYES
// RT 006 / RW 011 - KEBON JERUK
// Fitur: CRUD, impor XLSX/CSV, pencarian, filter kategori
// =====================================================

require_once __DIR__ . '/../config/auth.php';
requireAdmin();

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/layout.php';

if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// -----------------------------------------------------
// FUNGSI BANTUAN
// -----------------------------------------------------

function eDataLatih($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirectDataLatih($pesan, $jenis = 'success')
{
    $_SESSION['flash_data_latih'] = [
        'pesan' => $pesan,
        'jenis' => $jenis
    ];

    header('Location: data_latih.php');
    exit;
}

function kategoriDataLatih($conn, $nama)
{
    $nama = trim((string)$nama);

    if ($nama === '') {
        return null;
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM kategori WHERE LOWER(TRIM(nama)) = LOWER(?) LIMIT 1"
    );

    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, 's', $nama);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $row ? (int)$row['id'] : null;
}

function simpanDataLatih($conn, $teks, $kategoriId)
{
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO data_latih (teks, kategori_id) VALUES (?, ?)"
    );

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'si', $teks, $kategoriId);
    $berhasil = mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    return $berhasil;
}

// -----------------------------------------------------
// FLASH MESSAGE
// -----------------------------------------------------

$flash = $_SESSION['flash_data_latih'] ?? null;
unset($_SESSION['flash_data_latih']);

// -----------------------------------------------------
// PROSES TAMBAH, EDIT, HAPUS
// -----------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {

    $aksi = $_POST['aksi'];

    // TAMBAH DATA
    if ($aksi === 'tambah') {

        $teks = trim($_POST['teks'] ?? '');
        $kategoriId = filter_var(
            $_POST['kategori_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($teks === '' || !$kategoriId) {
            redirectDataLatih('Teks dan kategori wajib diisi.', 'error');
        }

        $cekKategori = mysqli_prepare(
            $conn,
            "SELECT id FROM kategori WHERE id = ?"
        );

        mysqli_stmt_bind_param($cekKategori, 'i', $kategoriId);
        mysqli_stmt_execute($cekKategori);
        $kategoriValid = mysqli_stmt_get_result($cekKategori)->num_rows > 0;
        mysqli_stmt_close($cekKategori);

        if (!$kategoriValid) {
            redirectDataLatih('Kategori tidak ditemukan.', 'error');
        }

        if (simpanDataLatih($conn, $teks, $kategoriId)) {
            redirectDataLatih('Data latih berhasil ditambahkan.');
        }

        redirectDataLatih('Gagal menambahkan data latih.', 'error');
    }

    // EDIT DATA
    if ($aksi === 'edit') {

        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        $teks = trim($_POST['teks'] ?? '');
        $kategoriId = filter_var(
            $_POST['kategori_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$id || $teks === '' || !$kategoriId) {
            redirectDataLatih('Data edit tidak lengkap.', 'error');
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE data_latih
             SET teks = ?, kategori_id = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            'sii',
            $teks,
            $kategoriId,
            $id
        );

        $berhasil = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        redirectDataLatih(
            $berhasil ? 'Data latih berhasil diperbarui.' : 'Gagal memperbarui data.',
            $berhasil ? 'success' : 'error'
        );
    }

    // HAPUS DATA
    if ($aksi === 'hapus') {

        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

        if (!$id) {
            redirectDataLatih('ID data tidak valid.', 'error');
        }

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM data_latih WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        $berhasil = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        redirectDataLatih(
            $berhasil ? 'Data latih berhasil dihapus.' : 'Gagal menghapus data.',
            $berhasil ? 'success' : 'error'
        );
    }

    // -------------------------------------------------
    // IMPOR DATASET XLSX / CSV
    // -------------------------------------------------

    if ($aksi === 'impor') {

        if (
            !isset($_FILES['file_dataset']) ||
            $_FILES['file_dataset']['error'] !== UPLOAD_ERR_OK
        ) {
            redirectDataLatih('File dataset gagal diunggah.', 'error');
        }

        $file = $_FILES['file_dataset'];
        $ekstensi = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        if (!in_array($ekstensi, ['xlsx', 'csv'], true)) {
            redirectDataLatih(
                'Format file harus XLSX atau CSV. File XLS lama (.xls) belum didukung.',
                'error'
            );
        }

        if ($file['size'] > 10 * 1024 * 1024) {
            redirectDataLatih('Ukuran file maksimal 10 MB.', 'error');
        }

        $barisDataset = [];

        // BACA FILE XLSX
        if ($ekstensi === 'xlsx') {

            if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                redirectDataLatih(
                    'PhpSpreadsheet belum terpasang. Jalankan composer require phpoffice/phpspreadsheet.',
                    'error'
                );
            }

            try {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
                $reader->setReadDataOnly(true);

                $spreadsheet = $reader->load($file['tmp_name']);
                $sheet = $spreadsheet->getSheetByName('Data Latih');

                if (!$sheet) {
                    $sheet = $spreadsheet->getActiveSheet();
                }

                $barisDataset = $sheet->toArray(
                    null,
                    true,
                    true,
                    false
                );

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

            } catch (Throwable $e) {
                redirectDataLatih(
                    'File Excel tidak dapat dibaca. Periksa format file.',
                    'error'
                );
            }

        } else {

            // BACA FILE CSV
            $handle = fopen($file['tmp_name'], 'r');

            if (!$handle) {
                redirectDataLatih('File CSV tidak dapat dibaca.', 'error');
            }

            $barisPertama = fgets($handle);
            rewind($handle);

            $jumlahTitikKoma = substr_count($barisPertama, ';');
            $jumlahKoma = substr_count($barisPertama, ',');
            $delimiter = $jumlahTitikKoma > $jumlahKoma ? ';' : ',';

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $barisDataset[] = $row;
            }

            fclose($handle);
        }

        if (count($barisDataset) < 2) {
            redirectDataLatih(
                'Dataset kosong atau tidak memiliki baris data.',
                'error'
            );
        }

        // ---------------------------------------------
        // VALIDASI HEADER
        // ---------------------------------------------

        $header = array_map(
            function ($value) {
                $value = preg_replace('/^\xEF\xBB\xBF/', '', (string)$value);
                return strtolower(trim($value));
            },
            $barisDataset[0]
        );

        $indexTeks = array_search('teks', $header, true);
        $indexKategori = array_search('kategori', $header, true);

        if ($indexTeks === false || $indexKategori === false) {
            redirectDataLatih(
                'Header dataset harus memiliki kolom teks dan kategori.',
                'error'
            );
        }

        // ---------------------------------------------
        // SIAPKAN FOLDER ARSIP
        // ---------------------------------------------

        $folderArsip = __DIR__ . '/../dataset/imports';

        if (
            !is_dir($folderArsip) &&
            !mkdir($folderArsip, 0755, true)
        ) {
            redirectDataLatih(
                'Folder dataset/imports tidak dapat dibuat.',
                'error'
            );
        }

        // ---------------------------------------------
        // IMPOR KE DATABASE
        // ---------------------------------------------

        $berhasil = 0;
        $gagal = 0;
        $duplikat = 0;
        $daftarError = [];

        mysqli_begin_transaction($conn);

        try {

            $stmtCek = mysqli_prepare(
                $conn,
                "SELECT id FROM data_latih
                 WHERE teks = ? AND kategori_id = ?
                 LIMIT 1"
            );

            $stmtInsert = mysqli_prepare(
                $conn,
                "INSERT INTO data_latih (teks, kategori_id)
                 VALUES (?, ?)"
            );

            if (!$stmtCek || !$stmtInsert) {
                throw new Exception('Gagal menyiapkan query impor.');
            }

            for ($i = 1; $i < count($barisDataset); $i++) {

                $baris = $barisDataset[$i];

                $teks = trim((string)($baris[$indexTeks] ?? ''));
                $namaKategori = trim(
                    (string)($baris[$indexKategori] ?? '')
                );

                // Abaikan baris yang benar-benar kosong
                if ($teks === '' && $namaKategori === '') {
                    continue;
                }

                if ($teks === '' || $namaKategori === '') {
                    $gagal++;
                    $daftarError[] = 'Baris ' . ($i + 1) . ': teks atau kategori kosong.';
                    continue;
                }

                if (mb_strlen($teks) > 10000) {
                    $gagal++;
                    $daftarError[] = 'Baris ' . ($i + 1) . ': teks terlalu panjang.';
                    continue;
                }

                $kategoriId = kategoriDataLatih($conn, $namaKategori);

                if (!$kategoriId) {
                    $gagal++;
                    $daftarError[] = 'Baris ' . ($i + 1) . ': kategori "' .
                        $namaKategori . '" tidak ditemukan di database.';
                    continue;
                }

                // Cek duplikat berdasarkan teks dan kategori
                mysqli_stmt_bind_param(
                    $stmtCek,
                    'si',
                    $teks,
                    $kategoriId
                );

                mysqli_stmt_execute($stmtCek);
                $hasilCek = mysqli_stmt_get_result($stmtCek);

                if ($hasilCek->num_rows > 0) {
                    $duplikat++;
                    continue;
                }

                mysqli_stmt_bind_param(
                    $stmtInsert,
                    'si',
                    $teks,
                    $kategoriId
                );

                if (mysqli_stmt_execute($stmtInsert)) {
                    $berhasil++;
                } else {
                    $gagal++;
                    $daftarError[] = 'Baris ' . ($i + 1) . ': gagal disimpan.';
                }
            }

            mysqli_stmt_close($stmtCek);
            mysqli_stmt_close($stmtInsert);

            mysqli_commit($conn);

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            redirectDataLatih(
                'Impor dibatalkan: ' . $e->getMessage(),
                'error'
            );
        }

        // ---------------------------------------------
        // SIMPAN ARSIP FILE
        // ---------------------------------------------

        $namaArsip = 'dataset_' . date('Ymd_His') . '_' .
            bin2hex(random_bytes(4)) . '.' . $ekstensi;

        $arsipTersimpan = move_uploaded_file(
            $file['tmp_name'],
            $folderArsip . '/' . $namaArsip
        );

        $pesan = "Impor selesai. Berhasil: {$berhasil}, " .
            "duplikat dilewati: {$duplikat}, gagal: {$gagal}.";

        if (!$arsipTersimpan) {
            $pesan .= ' Peringatan: arsip file tidak berhasil disimpan.';
        }

        if (!empty($daftarError)) {
            $_SESSION['detail_error_impor'] = array_slice($daftarError, 0, 15);
        }

        redirectDataLatih($pesan, $gagal > 0 ? 'warning' : 'success');
    }
}

// -----------------------------------------------------
// AMBIL KATEGORI
// -----------------------------------------------------

$resultKategori = mysqli_query(
    $conn,
    "SELECT id, nama FROM kategori ORDER BY nama ASC"
);

$daftarKategori = [];

while ($row = mysqli_fetch_assoc($resultKategori)) {
    $daftarKategori[] = $row;
}

// -----------------------------------------------------
// PENCARIAN DAN FILTER
// -----------------------------------------------------

$cari = trim($_GET['cari'] ?? '');
$filterKategori = filter_var(
    $_GET['kategori'] ?? '',
    FILTER_VALIDATE_INT
);

$where = [];
$params = [];
$types = '';

if ($cari !== '') {
    $where[] = 'dl.teks LIKE ?';
    $params[] = '%' . $cari . '%';
    $types .= 's';
}

if ($filterKategori) {
    $where[] = 'dl.kategori_id = ?';
    $params[] = $filterKategori;
    $types .= 'i';
}

$whereSQL = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// -----------------------------------------------------
// DATA LATIH
// -----------------------------------------------------

$sql = "
    SELECT
        dl.id,
        dl.teks,
        dl.kategori_id,
        dl.created_at,
        k.nama AS nama_kategori
    FROM data_latih dl
    INNER JOIN kategori k ON k.id = dl.kategori_id
    $whereSQL
    ORDER BY dl.id DESC
";

$stmtData = mysqli_prepare($conn, $sql);

if ($types !== '') {
    $bindParams = [$types];

    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }

    call_user_func_array(
        'mysqli_stmt_bind_param',
        array_merge([$stmtData], $bindParams)
    );
}

mysqli_stmt_execute($stmtData);
$resultData = mysqli_stmt_get_result($stmtData);

$dataLatih = [];

while ($row = mysqli_fetch_assoc($resultData)) {
    $dataLatih[] = $row;
}

mysqli_stmt_close($stmtData);

// -----------------------------------------------------
// STATISTIK TOTAL
// -----------------------------------------------------

$resultTotal = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM data_latih"
);

$totalSemua = (int)mysqli_fetch_assoc($resultTotal)['total'];

$resultDistribusi = mysqli_query(
    $conn,
    "SELECT
        k.id,
        k.nama,
        COUNT(dl.id) AS total
     FROM kategori k
     LEFT JOIN data_latih dl ON dl.kategori_id = k.id
     GROUP BY k.id, k.nama
     ORDER BY k.nama ASC"
);

$distribusi = [];

while ($row = mysqli_fetch_assoc($resultDistribusi)) {
    $distribusi[] = $row;
}

$totalKategori = count($daftarKategori);
$totalDitampilkan = count($dataLatih);

$detailError = $_SESSION['detail_error_impor'] ?? [];
unset($_SESSION['detail_error_impor']);

// -----------------------------------------------------
// TAMPILAN
// -----------------------------------------------------

page_start('Data Latih', true);
?>

<style>
.latih-header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    flex-wrap:wrap;
    margin-bottom:22px;
}
.latih-header h2 {
    margin:0 0 6px;
    color:#263445;
    font-size:23px;
}
.latih-header p {
    margin:0;
    color:#8290a0;
    font-size:13px;
}
.latih-btn {
    border:0;
    border-radius:8px;
    padding:10px 15px;
    background:#1e4774;
    color:#fff;
    font-size:13px;
    font-weight:600;
    cursor:pointer;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
}
.latih-btn:hover { background:#16385e; }
.latih-btn-secondary {
    background:#eaf0f6;
    color:#34516f;
}
.latih-btn-danger { background:#c84b4b; }
.latih-btn-danger:hover { background:#a93636; }
.latih-stats {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:15px;
    margin-bottom:20px;
}
.latih-stat,.latih-card {
    background:#fff;
    border:1px solid #e7edf3;
    border-radius:12px;
    padding:19px;
}
.latih-stat small {
    color:#8290a0;
    font-size:12px;
}
.latih-stat strong {
    display:block;
    margin-top:9px;
    font-size:27px;
    color:#263445;
}
.latih-grid {
    display:grid;
    grid-template-columns:minmax(0,1.6fr) minmax(270px,1fr);
    gap:18px;
    align-items:start;
    margin-bottom:20px;
}
.latih-card h3 {
    margin:0 0 17px;
    color:#263445;
    font-size:15px;
}
.latih-form-group {
    margin-bottom:14px;
}
.latih-form-group label {
    display:block;
    margin-bottom:7px;
    color:#536174;
    font-size:12px;
    font-weight:600;
}
.latih-form-group input,
.latih-form-group select,
.latih-form-group textarea {
    width:100%;
    box-sizing:border-box;
    padding:11px 12px;
    border:1px solid #dce3eb;
    border-radius:8px;
    background:#fff;
    font:inherit;
    font-size:13px;
    color:#344256;
}
.latih-form-group textarea {
    min-height:105px;
    resize:vertical;
}
.latih-form-actions {
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}
.latih-import-info {
    padding:12px;
    background:#f3f7fb;
    border-radius:8px;
    color:#63748a;
    font-size:12px;
    line-height:1.6;
    margin-bottom:14px;
}
.latih-search {
    display:flex;
    gap:9px;
    flex-wrap:wrap;
    margin-bottom:15px;
}
.latih-search input,.latih-search select {
    padding:10px 12px;
    border:1px solid #dce3eb;
    border-radius:8px;
    font:inherit;
    font-size:13px;
    min-width:180px;
}
.latih-table-wrap {
    width:100%;
    overflow-x:auto;
}
.latih-table {
    width:100%;
    border-collapse:collapse;
    min-width:750px;
}
.latih-table th {
    background:#f6f8fb;
    color:#667487;
    font-size:11px;
    padding:13px;
    text-align:left;
    white-space:nowrap;
}
.latih-table td {
    border-top:1px solid #edf1f5;
    padding:13px;
    font-size:12px;
    color:#536174;
    vertical-align:top;
}
.latih-table tr:hover { background:#fafbfd; }
.latih-kategori {
    display:inline-block;
    padding:5px 9px;
    background:#eaf2fb;
    color:#315f8c;
    border-radius:20px;
    font-size:10px;
    font-weight:700;
}
.latih-actions {
    display:flex;
    gap:6px;
    flex-wrap:wrap;
}
.latih-actions button {
    border:0;
    border-radius:6px;
    padding:7px 9px;
    cursor:pointer;
    font-size:11px;
    font-weight:600;
}
.latih-edit { background:#eaf2fb; color:#315f8c; }
.latih-delete { background:#fff0f0; color:#b33e3e; }
.latih-progress {
    height:8px;
    background:#edf1f5;
    border-radius:20px;
    overflow:hidden;
    margin-top:8px;
}
.latih-progress span {
    display:block;
    height:100%;
    background:#3975ad;
}
.latih-distribusi {
    margin-bottom:17px;
}
.latih-distribusi:last-child { margin-bottom:0; }
.latih-distribusi-head {
    display:flex;
    justify-content:space-between;
    gap:10px;
    font-size:12px;
    color:#536174;
}
.latih-alert {
    padding:13px 15px;
    border-radius:9px;
    margin-bottom:17px;
    font-size:13px;
    line-height:1.5;
}
.latih-alert-success { background:#e5f5ed; color:#24754f; }
.latih-alert-error { background:#fff0f0; color:#a93c3c; }
.latih-alert-warning { background:#fff5df; color:#91651d; }
.latih-error-list {
    margin:8px 0 0;
    padding-left:20px;
}
.latih-empty {
    text-align:center;
    padding:35px !important;
    color:#8a96a5 !important;
}
.latih-muted {
    color:#8995a3;
    font-size:11px;
}
@media(max-width:900px) {
    .latih-grid { grid-template-columns:1fr; }
}
@media(max-width:650px) {
    .latih-stats { grid-template-columns:1fr 1fr; }
    .latih-stat { padding:14px; }
    .latih-stat strong { font-size:23px; }
    .latih-search { flex-direction:column; }
    .latih-search input,.latih-search select { width:100%; box-sizing:border-box; }
}
</style>

<div class="latih-header">
    <div>
        <h2>Manajemen Data Latih</h2>
        <p>Kelola dataset untuk proses klasifikasi Naive Bayes.</p>
    </div>
</div>

<?php if ($flash): ?>
    <div class="latih-alert latih-alert-<?= eDataLatih($flash['jenis']) ?>">
        <?= eDataLatih($flash['pesan']) ?>

        <?php if (!empty($detailError)): ?>
            <ul class="latih-error-list">
                <?php foreach ($detailError as $error): ?>
                    <li><?= eDataLatih($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- STATISTIK -->
<div class="latih-stats">
    <div class="latih-stat">
        <small>Total Data Latih</small>
        <strong><?= number_format($totalSemua) ?></strong>
    </div>

    <div class="latih-stat">
        <small>Jumlah Kategori</small>
        <strong><?= number_format($totalKategori) ?></strong>
    </div>

    <div class="latih-stat">
        <small>Data Ditampilkan</small>
        <strong><?= number_format($totalDitampilkan) ?></strong>
    </div>
</div>

<!-- FORM TAMBAH DAN IMPOR -->
<div class="latih-grid">

    <div class="latih-card">
        <h3 id="judulFormLatih">Tambah Data Latih Manual</h3>

        <form method="POST" id="formDataLatih">
            <input type="hidden" name="aksi" id="aksiLatih" value="tambah">
            <input type="hidden" name="id" id="idLatih">

            <div class="latih-form-group">
                <label for="teksLatih">Teks Pengaduan</label>
                <textarea
                    name="teks"
                    id="teksLatih"
                    placeholder="Masukkan contoh kalimat pengaduan warga..."
                    required></textarea>
            </div>

            <div class="latih-form-group">
                <label for="kategoriLatih">Kategori</label>
                <select name="kategori_id" id="kategoriLatih" required>
                    <option value="">-- Pilih Kategori --</option>

                    <?php foreach ($daftarKategori as $kategori): ?>
                        <option value="<?= (int)$kategori['id'] ?>">
                            <?= eDataLatih($kategori['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="latih-form-actions">
                <button type="submit" class="latih-btn" id="tombolSimpanLatih">
                    Simpan Data
                </button>

                <button
                    type="button"
                    class="latih-btn latih-btn-secondary"
                    onclick="resetFormLatih()">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <div class="latih-card">
        <h3>Impor Dataset</h3>

        <div class="latih-import-info">
            Gunakan template Excel yang disediakan. Kolom wajib:
            <strong>teks</strong> dan <strong>kategori</strong>.
            Format yang didukung: XLSX dan CSV, maksimal 10 MB.
            <br><br>
            Kategori pada file harus sama dengan nama kategori di database.
            Data duplikat dengan teks dan kategori yang sama akan dilewati.
        </div>

        <p style="margin:0 0 13px;">
            <a
                class="latih-btn latih-btn-secondary"
                href="../dataset/template_dataset_data_latih_rt006_rw011.xlsx"
                download>
                Unduh Template
            </a>
        </p>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="aksi" value="impor">

            <div class="latih-form-group">
                <label for="fileDataset">Pilih File Dataset</label>
                <input
                    type="file"
                    name="file_dataset"
                    id="fileDataset"
                    accept=".xlsx,.csv"
                    required>
            </div>

            <button type="submit" class="latih-btn"
                onclick="return confirm('Impor dataset ke database sekarang?')">
                Impor Dataset
            </button>
        </form>
    </div>

</div>

<!-- DISTRIBUSI KATEGORI -->
<div class="latih-card" style="margin-bottom:20px;">
    <h3>Distribusi Data Berdasarkan Kategori</h3>

    <?php foreach ($distribusi as $item): ?>
        <?php
        $jumlah = (int)$item['total'];
        $persen = $totalSemua > 0
            ? round(($jumlah / $totalSemua) * 100, 1)
            : 0;
        ?>

        <div class="latih-distribusi">
            <div class="latih-distribusi-head">
                <strong><?= eDataLatih($item['nama']) ?></strong>
                <span><?= number_format($jumlah) ?> data (<?= $persen ?>%)</span>
            </div>

            <div class="latih-progress">
                <span style="width:<?= $persen ?>%"></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- PENCARIAN -->
<div class="latih-card">
    <h3>Daftar Dataset Pelatihan</h3>

    <form method="GET" class="latih-search">
        <input
            type="text"
            name="cari"
            placeholder="Cari teks pengaduan..."
            value="<?= eDataLatih($cari) ?>">

        <select name="kategori">
            <option value="">Semua Kategori</option>

            <?php foreach ($daftarKategori as $kategori): ?>
                <option
                    value="<?= (int)$kategori['id'] ?>"
                    <?= (string)$filterKategori === (string)$kategori['id'] ? 'selected' : '' ?>>
                    <?= eDataLatih($kategori['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="latih-btn">Cari Data</button>
        <a href="data_latih.php" class="latih-btn latih-btn-secondary">Reset</a>
    </form>

    <div class="latih-table-wrap">
        <table class="latih-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Teks Pengaduan</th>
                    <th>Kategori</th>
                    <th>Tanggal Ditambahkan</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($totalDitampilkan > 0): ?>

                    <?php foreach ($dataLatih as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td style="min-width:260px;max-width:450px;">
                                <?= nl2br(eDataLatih($item['teks'])) ?>
                            </td>

                            <td>
                                <span class="latih-kategori">
                                    <?= eDataLatih($item['nama_kategori']) ?>
                                </span>
                            </td>

                            <td>
                                <?= eDataLatih(
                                    date('d-m-Y H:i', strtotime($item['created_at']))
                                ) ?>
                            </td>

                            <td>
                                <div class="latih-actions">
                                    <button
                                        type="button"
                                        class="latih-edit"
                                        onclick='editDataLatih(
                                            <?= (int)$item['id'] ?>,
                                            <?= json_encode($item['teks'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
                                            <?= (int)$item['kategori_id'] ?>
                                        )'>
                                        Edit
                                    </button>

                                    <form method="POST"
                                        onsubmit="return confirm('Hapus data latih ini?')">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id"
                                            value="<?= (int)$item['id'] ?>">

                                        <button type="submit" class="latih-delete">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="latih-empty">
                            Belum ada data latih yang ditemukan.
                        </td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="latih-muted" style="margin:15px 0 0;">
        Menampilkan <?= number_format($totalDitampilkan) ?>
        data dari total <?= number_format($totalSemua) ?> data latih.
    </p>
</div>

<script>
function editDataLatih(id, teks, kategoriId) {
    document.getElementById('judulFormLatih').textContent =
        'Edit Data Latih';

    document.getElementById('aksiLatih').value = 'edit';
    document.getElementById('idLatih').value = id;
    document.getElementById('teksLatih').value = teks;
    document.getElementById('kategoriLatih').value = kategoriId;

    document.getElementById('tombolSimpanLatih').textContent =
        'Simpan Perubahan';

    document.getElementById('formDataLatih').scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });
}

function resetFormLatih() {
    document.getElementById('formDataLatih').reset();
    document.getElementById('aksiLatih').value = 'tambah';
    document.getElementById('idLatih').value = '';

    document.getElementById('judulFormLatih').textContent =
        'Tambah Data Latih Manual';

    document.getElementById('tombolSimpanLatih').textContent =
        'Simpan Data';
}
</script>

<?php page_end(); ?>
