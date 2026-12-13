
<?php
// ============================================
// AUTENTIKASI DAN KONEKSI
// ============================================
require_once __DIR__ . '/../config/auth.php';
requireAdmin();

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/layout.php';

// ============================================
// INISIALISASI
// ============================================
$pesan = '';
$jenisPesan = 'error';

// ============================================
// FUNGSI KEAMANAN OUTPUT
// ============================================
function eKategori($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ============================================
// PROSES TAMBAH, EDIT, DAN HAPUS
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    // ----------------------------------------
    // TAMBAH KATEGORI
    // ----------------------------------------
    if ($aksi === 'tambah') {

        $nama = trim($_POST['nama'] ?? '');

        if ($nama === '') {
            $pesan = 'Nama kategori wajib diisi.';

        } elseif (mb_strlen($nama) > 100) {
            $pesan = 'Nama kategori maksimal 100 karakter.';

        } else {

            $cek = mysqli_prepare(
                $conn,
                "SELECT id FROM kategori WHERE LOWER(nama) = LOWER(?)"
            );

            if ($cek) {

                mysqli_stmt_bind_param($cek, 's', $nama);
                mysqli_stmt_execute($cek);

                $hasilCek = mysqli_stmt_get_result($cek);
                $sudahAda = mysqli_fetch_assoc($hasilCek);

                mysqli_stmt_close($cek);

                if ($sudahAda) {
                    $pesan = 'Kategori tersebut sudah tersedia.';
                } else {

                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO kategori (nama) VALUES (?)"
                    );

                    if ($stmt) {

                        mysqli_stmt_bind_param($stmt, 's', $nama);

                        if (mysqli_stmt_execute($stmt)) {
                            $pesan = 'Kategori berhasil ditambahkan.';
                            $jenisPesan = 'sukses';
                        } else {
                            error_log(mysqli_stmt_error($stmt));
                            $pesan = 'Gagal menambahkan kategori.';
                        }

                        mysqli_stmt_close($stmt);

                    } else {
                        error_log(mysqli_error($conn));
                        $pesan = 'Sistem gagal menyiapkan penambahan kategori.';
                    }
                }

            } else {
                error_log(mysqli_error($conn));
                $pesan = 'Gagal memeriksa nama kategori.';
            }
        }
    }

    // ----------------------------------------
    // EDIT KATEGORI
    // ----------------------------------------
    elseif ($aksi === 'edit') {

        $id = filter_var(
            $_POST['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $nama = trim($_POST['nama'] ?? '');

        if (!$id) {
            $pesan = 'ID kategori tidak valid.';

        } elseif ($nama === '') {
            $pesan = 'Nama kategori wajib diisi.';

        } elseif (mb_strlen($nama) > 100) {
            $pesan = 'Nama kategori maksimal 100 karakter.';

        } else {

            $cek = mysqli_prepare(
                $conn,
                "SELECT id FROM kategori
                 WHERE LOWER(nama) = LOWER(?) AND id <> ?"
            );

            if ($cek) {

                mysqli_stmt_bind_param($cek, 'si', $nama, $id);
                mysqli_stmt_execute($cek);

                $hasilCek = mysqli_stmt_get_result($cek);
                $sudahAda = mysqli_fetch_assoc($hasilCek);

                mysqli_stmt_close($cek);

                if ($sudahAda) {
                    $pesan = 'Nama kategori sudah digunakan.';
                } else {

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE kategori SET nama = ? WHERE id = ?"
                    );

                    if ($stmt) {

                        mysqli_stmt_bind_param($stmt, 'si', $nama, $id);

                        if (mysqli_stmt_execute($stmt)) {
                            $pesan = 'Kategori berhasil diperbarui.';
                            $jenisPesan = 'sukses';
                        } else {
                            error_log(mysqli_stmt_error($stmt));
                            $pesan = 'Gagal memperbarui kategori.';
                        }

                        mysqli_stmt_close($stmt);

                    } else {
                        error_log(mysqli_error($conn));
                        $pesan = 'Sistem gagal menyiapkan pembaruan kategori.';
                    }
                }

            } else {
                error_log(mysqli_error($conn));
                $pesan = 'Gagal memeriksa nama kategori.';
            }
        }
    }

    // ----------------------------------------
    // HAPUS KATEGORI
    // ----------------------------------------
    elseif ($aksi === 'hapus') {

        $id = filter_var(
            $_POST['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            $pesan = 'ID kategori tidak valid.';

        } else {

            // Periksa penggunaan kategori pada data latih
            $stmtLatih = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS total
                 FROM data_latih
                 WHERE kategori_id = ?"
            );

            // Periksa penggunaan kategori pada pengaduan
            $stmtPengaduan = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS total
                 FROM pengaduan
                 WHERE kategori_id = ?
                    OR kategori_prediksi_id = ?"
            );

            if ($stmtLatih && $stmtPengaduan) {

                mysqli_stmt_bind_param($stmtLatih, 'i', $id);
                mysqli_stmt_execute($stmtLatih);

                $hasilLatih = mysqli_stmt_get_result($stmtLatih);
                $dataLatih = mysqli_fetch_assoc($hasilLatih);

                mysqli_stmt_bind_param(
                    $stmtPengaduan,
                    'ii',
                    $id,
                    $id
                );

                mysqli_stmt_execute($stmtPengaduan);

                $hasilPengaduan = mysqli_stmt_get_result($stmtPengaduan);
                $dataPengaduan = mysqli_fetch_assoc($hasilPengaduan);

                mysqli_stmt_close($stmtLatih);
                mysqli_stmt_close($stmtPengaduan);

                $totalLatih = (int) ($dataLatih['total'] ?? 0);
                $totalPengaduan = (int) ($dataPengaduan['total'] ?? 0);

                if ($totalLatih > 0 || $totalPengaduan > 0) {

                    $pesan = 'Kategori tidak dapat dihapus karena masih digunakan oleh data latih atau pengaduan.';

                } else {

                    $stmtHapus = mysqli_prepare(
                        $conn,
                        "DELETE FROM kategori WHERE id = ?"
                    );

                    if ($stmtHapus) {

                        mysqli_stmt_bind_param($stmtHapus, 'i', $id);

                        if (mysqli_stmt_execute($stmtHapus)) {

                            if (mysqli_stmt_affected_rows($stmtHapus) > 0) {
                                $pesan = 'Kategori berhasil dihapus.';
                                $jenisPesan = 'sukses';
                            } else {
                                $pesan = 'Kategori tidak ditemukan.';
                            }

                        } else {
                            error_log(mysqli_stmt_error($stmtHapus));
                            $pesan = 'Gagal menghapus kategori.';
                        }

                        mysqli_stmt_close($stmtHapus);

                    } else {
                        error_log(mysqli_error($conn));
                        $pesan = 'Sistem gagal menyiapkan penghapusan kategori.';
                    }
                }

            } else {

                if ($stmtLatih) {
                    mysqli_stmt_close($stmtLatih);
                }

                if ($stmtPengaduan) {
                    mysqli_stmt_close($stmtPengaduan);
                }

                error_log(mysqli_error($conn));
                $pesan = 'Gagal memeriksa penggunaan kategori.';
            }
        }
    }

    else {
        $pesan = 'Aksi tidak dikenali.';
    }
}

// ============================================
// MENGAMBIL DATA KATEGORI
// ============================================
$sqlKategori = "
    SELECT
        k.id,
        k.nama,
        (
            SELECT COUNT(*)
            FROM data_latih dl
            WHERE dl.kategori_id = k.id
        ) AS total_data_latih,
        (
            SELECT COUNT(*)
            FROM pengaduan p
            WHERE p.kategori_id = k.id
        ) AS total_pengaduan
    FROM kategori k
    ORDER BY k.id ASC
";

$resultKategori = mysqli_query($conn, $sqlKategori);

if (!$resultKategori) {
    error_log(mysqli_error($conn));
    $pesan = 'Gagal mengambil data kategori dari database.';
    $jenisPesan = 'error';
}

$totalKategori = $resultKategori
    ? mysqli_num_rows($resultKategori)
    : 0;

// ============================================
// TAMPILAN HALAMAN
// ============================================
page_start('Data Kategori', true);
?>

<style>
/* ============================================
   STYLE KHUSUS HALAMAN KATEGORI
   Layout utama mengikuti includes/layout.php
============================================ */

.kategori-alert {
    padding: 14px 17px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.6;
}

.kategori-alert.sukses {
    color: #216b38;
    background: #eaf7ee;
    border: 1px solid #c8e8d1;
}

.kategori-alert.error {
    color: #a12626;
    background: #fff0f0;
    border: 1px solid #f2caca;
}

.kategori-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 20px;
    align-items: start;
}

.kategori-panel {
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 12px;
    padding: 22px;
    min-width: 0;
    box-shadow: 0 3px 12px rgba(20, 43, 72, .03);
}

.kategori-panel-header {
    margin-bottom: 20px;
}

.kategori-panel-header h3 {
    font-size: 15px;
    color: #183653;
    margin-bottom: 6px;
}

.kategori-panel-header p {
    font-size: 11px;
    color: #8996a5;
    line-height: 1.7;
}

.kategori-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 18px;
    font-size: 12px;
    color: #7b899a;
}

.kategori-total strong {
    color: #183b64;
}

.kategori-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.kategori-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 520px;
}

.kategori-table th {
    text-align: left;
    background: #f6f8fb;
    color: #77879a;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: .5px;
    padding: 13px 12px;
    white-space: nowrap;
}

.kategori-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #edf0f4;
    font-size: 12px;
    color: #46566a;
    vertical-align: middle;
}

.kategori-table tbody tr:hover td {
    background: #f8fafc;
}

.kategori-nomor {
    color: #7b899a !important;
    font-weight: 600;
}

.kategori-nama {
    color: #183653 !important;
    font-weight: 600;
}

.kategori-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #e5f1ff;
    color: #2768ad;
    font-size: 10px;
    font-weight: 700;
}

.kategori-aksi {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.kategori-btn {
    display: inline-block;
    border: none;
    border-radius: 6px;
    padding: 8px 11px;
    font-family: inherit;
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    transition: .2s;
}

.kategori-btn-edit {
    background: #e5f1ff;
    color: #2768ad;
}

.kategori-btn-edit:hover {
    background: #d2e6fc;
}

.kategori-btn-hapus {
    background: #fff0f0;
    color: #bd3434;
}

.kategori-btn-hapus:hover {
    background: #ffdddd;
}

.kategori-form label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #53657a;
    margin: 12px 0 6px;
}

.kategori-form input {
    display: block;
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #d5dde7;
    border-radius: 7px;
    background: #fff;
    color: #34465b;
    font-family: inherit;
    font-size: 12px;
    outline: none;
    transition: .2s;
}

.kategori-form input:focus {
    border-color: #327fc4;
    box-shadow: 0 0 0 3px rgba(50,127,196,.10);
}

.kategori-form small {
    display: block;
    margin-top: 7px;
    color: #8996a5;
    font-size: 10px;
    line-height: 1.6;
}

.kategori-btn-simpan {
    display: block;
    width: 100%;
    padding: 11px;
    margin-top: 18px;
    background: #174a7e;
    color: #fff;
    border: none;
    border-radius: 7px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.kategori-btn-simpan:hover {
    background: #10365d;
}

.kategori-btn-batal {
    display: block;
    width: 100%;
    padding: 10px;
    margin-top: 8px;
    background: #f1f4f8;
    color: #53657a;
    border: 1px solid #e0e6ed;
    border-radius: 7px;
    text-align: center;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
}

.kategori-empty {
    text-align: center;
    padding: 25px !important;
    color: #929eac !important;
}

.kategori-keterangan {
    margin-top: 18px;
    padding: 13px 15px;
    border-radius: 8px;
    background: #f5f8fc;
    color: #718096;
    font-size: 11px;
    line-height: 1.7;
}

@media (max-width: 1000px) {
    .kategori-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .kategori-panel {
        padding: 16px;
    }
}
</style>

<!-- NOTIFIKASI -->
<?php if ($pesan !== ''): ?>
    <div class="kategori-alert <?= eKategori($jenisPesan) ?>" role="alert">
        <?= eKategori($pesan) ?>
    </div>
<?php endif; ?>

<div class="kategori-grid">

    <!-- =====================================
         DAFTAR KATEGORI
    ====================================== -->
    <section class="kategori-panel">

        <div class="kategori-panel-header">
            <h3>Daftar Kategori Pengaduan</h3>
            <p>
                Data kategori yang digunakan sebagai kelas klasifikasi
                dalam algoritma Naive Bayes.
            </p>
        </div>

        <div class="kategori-total">
            <span>Data kategori tersedia</span>
            <strong><?= $totalKategori ?> Kategori</strong>
        </div>

        <div class="kategori-table-wrapper">

            <table class="kategori-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kategori</th>
                        <th>Data Latih</th>
                        <th>Pengaduan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($resultKategori && $totalKategori > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($kategori = mysqli_fetch_assoc($resultKategori)): ?>

                        <tr>

                            <td class="kategori-nomor">
                                <?= $no++ ?>
                            </td>

                            <td class="kategori-nama">
                                <?= eKategori($kategori['nama']) ?>
                            </td>

                            <td>
                                <span class="kategori-badge">
                                    <?= (int) $kategori['total_data_latih'] ?>
                                </span>
                            </td>

                            <td>
                                <?= (int) $kategori['total_pengaduan'] ?>
                            </td>

                            <td>
                                <div class="kategori-aksi">

                                    <button
                                        type="button"
                                        class="kategori-btn kategori-btn-edit"
                                        onclick="editKategori(
                                            <?= (int) $kategori['id'] ?>,
                                            <?= htmlspecialchars(
                                                json_encode(
                                                    $kategori['nama'],
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_QUOT |
                                                    JSON_HEX_TAG |
                                                    JSON_HEX_AMP
                                                ),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        )"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus kategori ini?')"
                                    >
                                        <input
                                            type="hidden"
                                            name="aksi"
                                            value="hapus"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $kategori['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="kategori-btn kategori-btn-hapus"
                                        >
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="kategori-empty">
                            Belum ada kategori yang tersedia.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="kategori-keterangan">
            <strong>Informasi:</strong>
            Kategori yang masih digunakan oleh data latih atau pengaduan
            tidak dapat dihapus untuk menjaga konsistensi data sistem.
        </div>

    </section>

    <!-- =====================================
         FORM TAMBAH / EDIT
    ====================================== -->
    <section class="kategori-panel">

        <div class="kategori-panel-header">
            <h3 id="judulFormKategori">Tambah Kategori</h3>
            <p id="deskripsiFormKategori">
                Masukkan nama kategori baru untuk klasifikasi pengaduan warga.
            </p>
        </div>

        <form method="POST" class="kategori-form" id="formKategori">

            <input
                type="hidden"
                name="aksi"
                id="aksiKategori"
                value="tambah"
            >

            <input
                type="hidden"
                name="id"
                id="idKategori"
                value=""
            >

            <label for="namaKategori">
                Nama Kategori
            </label>

            <input
                type="text"
                name="nama"
                id="namaKategori"
                maxlength="100"
                placeholder="Contoh: Kebersihan Lingkungan"
                required
            >

            <small>
                Gunakan nama kategori yang jelas dan sesuai dengan
                jenis pengaduan warga.
            </small>

            <button
                type="submit"
                class="kategori-btn-simpan"
                id="tombolSimpanKategori"
            >
                Tambahkan Kategori
            </button>

            <button
                type="button"
                class="kategori-btn-batal"
                id="tombolBatalKategori"
                onclick="resetFormKategori()"
                style="display:none;"
            >
                Batal Edit
            </button>

        </form>

    </section>

</div>

<script>
function editKategori(id, nama) {

    document.getElementById('aksiKategori').value = 'edit';
    document.getElementById('idKategori').value = id;
    document.getElementById('namaKategori').value = nama;

    document.getElementById('judulFormKategori').textContent =
        'Edit Kategori';

    document.getElementById('deskripsiFormKategori').textContent =
        'Perbarui nama kategori yang dipilih.';

    document.getElementById('tombolSimpanKategori').textContent =
        'Simpan Perubahan';

    document.getElementById('tombolBatalKategori').style.display =
        'block';

    document.getElementById('namaKategori').focus();

    document.querySelector('.kategori-grid').scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

function resetFormKategori() {

    document.getElementById('formKategori').reset();

    document.getElementById('aksiKategori').value = 'tambah';
    document.getElementById('idKategori').value = '';

    document.getElementById('judulFormKategori').textContent =
        'Tambah Kategori';

    document.getElementById('deskripsiFormKategori').textContent =
        'Masukkan nama kategori baru untuk klasifikasi pengaduan warga.';

    document.getElementById('tombolSimpanKategori').textContent =
        'Tambahkan Kategori';

    document.getElementById('tombolBatalKategori').style.display =
        'none';
}
</script>

<?php
page_end();
?>
