
<?php
// ============================================
// AUTENTIKASI ADMINISTRATOR
// ============================================
require_once __DIR__ . '/../config/auth.php';
requireAdmin();

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/layout.php';

// ============================================
// INISIALISASI PESAN
// ============================================
$pesan = '';
$jenisPesan = 'error';

// ============================================
// FUNGSI KEAMANAN OUTPUT
// ============================================
function ePengaduan($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ============================================
// PROSES PERUBAHAN DATA PENGADUAN
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    $kategoriFinal = $_POST['kategori_id'] ?? '';
    $tanggapan = trim($_POST['tanggapan'] ?? '');

    $statusValid = ['Menunggu', 'Diproses', 'Selesai'];

    if (!$id) {
        $pesan = 'ID pengaduan tidak valid.';

    } elseif (!in_array($status, $statusValid, true)) {
        $pesan = 'Status pengaduan tidak valid.';

    } elseif (
        $kategoriFinal !== '' &&
        !ctype_digit((string) $kategoriFinal)
    ) {
        $pesan = 'Kategori pengaduan tidak valid.';

    } else {

        $kategoriFinal = $kategoriFinal === ''
            ? null
            : (int) $kategoriFinal;

        // Memeriksa keberadaan kategori
        if ($kategoriFinal !== null) {

            $cekKategori = mysqli_prepare(
                $conn,
                "SELECT id FROM kategori WHERE id = ?"
            );

            if ($cekKategori) {

                mysqli_stmt_bind_param(
                    $cekKategori,
                    'i',
                    $kategoriFinal
                );

                mysqli_stmt_execute($cekKategori);

                $hasilKategori = mysqli_stmt_get_result($cekKategori);
                $kategoriAda = mysqli_fetch_assoc($hasilKategori);

                mysqli_stmt_close($cekKategori);

                if (!$kategoriAda) {
                    $pesan = 'Kategori yang dipilih tidak ditemukan.';
                }

            } else {
                error_log(mysqli_error($conn));
                $pesan = 'Gagal memeriksa kategori pengaduan.';
            }
        }

        // Memperbarui data pengaduan
        if ($pesan === '') {

            $sqlUpdate = "
                UPDATE pengaduan
                SET kategori_id = ?,
                    status = ?,
                    tanggapan = ?
                WHERE id = ?
            ";

            $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);

            if ($stmtUpdate) {

                mysqli_stmt_bind_param(
                    $stmtUpdate,
                    'issi',
                    $kategoriFinal,
                    $status,
                    $tanggapan,
                    $id
                );

                if (mysqli_stmt_execute($stmtUpdate)) {
                    $pesan = 'Data pengaduan berhasil diperbarui.';
                    $jenisPesan = 'sukses';
                } else {
                    error_log(mysqli_stmt_error($stmtUpdate));
                    $pesan = 'Gagal memperbarui data pengaduan.';
                }

                mysqli_stmt_close($stmtUpdate);

            } else {
                error_log(mysqli_error($conn));
                $pesan = 'Sistem gagal menyiapkan proses pembaruan.';
            }
        }
    }
}

// ============================================
// MENGAMBIL DAFTAR KATEGORI
// ============================================
$daftarKategori = [];

$queryKategori = mysqli_query(
    $conn,
    "SELECT id, nama FROM kategori ORDER BY nama"
);

if ($queryKategori) {

    while ($row = mysqli_fetch_assoc($queryKategori)) {
        $daftarKategori[] = $row;
    }

} else {
    error_log(mysqli_error($conn));
    $pesan = 'Gagal mengambil data kategori.';
    $jenisPesan = 'error';
}

// ============================================
// MENGAMBIL DATA PENGADUAN
// ============================================
$sqlPengaduan = "
    SELECT
        p.id,
        p.kode,
        p.nama_pelapor,
        p.no_hp,
        p.lokasi,
        p.isi,
        p.bukti,
        p.kategori_id,
        p.kategori_prediksi_id,
        p.status,
        p.tanggapan,
        p.created_at,
        kp.nama AS kategori_prediksi,
        kf.nama AS kategori_final
    FROM pengaduan p
    LEFT JOIN kategori kp
        ON p.kategori_prediksi_id = kp.id
    LEFT JOIN kategori kf
        ON p.kategori_id = kf.id
    ORDER BY p.created_at DESC
";

$result = mysqli_query($conn, $sqlPengaduan);

if (!$result) {
    error_log(mysqli_error($conn));
    $pesan = 'Gagal mengambil daftar pengaduan dari database.';
    $jenisPesan = 'error';
}

// ============================================
// TAMPILAN HALAMAN
// Menggunakan layout dan sidebar bersama
// ============================================
page_start('Data Pengaduan', true);
?>

<style>
/* ============================================
   STYLE KHUSUS HALAMAN PENGADUAN
   Layout utama mengikuti includes/layout.php
============================================ */

.pengaduan-pesan {
    padding: 14px 17px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.6;
}

.pengaduan-pesan.sukses {
    color: #216b38;
    background: #eaf7ee;
    border: 1px solid #c8e8d1;
}

.pengaduan-pesan.error {
    color: #a12626;
    background: #fff0f0;
    border: 1px solid #f2caca;
}

.pengaduan-panel {
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 12px;
    padding: 22px;
    min-width: 0;
    box-shadow: 0 3px 12px rgba(20, 43, 72, .03);
}

.pengaduan-panel-header {
    margin-bottom: 22px;
}

.pengaduan-panel-header h3 {
    font-size: 15px;
    color: #183653;
    margin-bottom: 6px;
}

.pengaduan-panel-header p {
    font-size: 11px;
    color: #8996a5;
    line-height: 1.7;
}

.pengaduan-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.pengaduan-info span {
    color: #7b899a;
    font-size: 12px;
}

.pengaduan-info strong {
    color: #183b64;
}

.pengaduan-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.pengaduan-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

.pengaduan-table th {
    text-align: left;
    background: #f6f8fb;
    color: #77879a;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: .5px;
    padding: 13px 12px;
    white-space: nowrap;
}

.pengaduan-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #edf0f4;
    text-align: left;
    vertical-align: top;
    font-size: 11px;
    color: #46566a;
    line-height: 1.7;
}

.pengaduan-table tbody tr:hover td {
    background: #f8fafc;
}

.pengaduan-nomor {
    color: #7b899a;
    font-weight: 600;
}

.pengaduan-kode {
    color: #2367a6;
    font-weight: 700;
}

.pengaduan-pelapor {
    min-width: 175px;
}

.pengaduan-pelapor strong {
    color: #183653;
}

.pengaduan-isi {
    min-width: 180px;
    max-width: 260px;
    white-space: normal;
    overflow-wrap: anywhere;
}

.pengaduan-kategori-prediksi {
    color: #2367a6;
    font-weight: 600;
}

.pengaduan-kategori-final {
    color: #7b899a;
    font-size: 10px;
}

.pengaduan-status {
    display: inline-block;
    padding: 6px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.pengaduan-status.menunggu {
    background: #fff4df;
    color: #b7791f;
}

.pengaduan-status.diproses {
    background: #e5f1ff;
    color: #2768ad;
}

.pengaduan-status.selesai {
    background: #e2f6ec;
    color: #21865b;
}

.pengaduan-form {
    min-width: 220px;
}

.pengaduan-form label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #53657a;
    margin: 8px 0 5px;
}

.pengaduan-form select,
.pengaduan-form textarea {
    display: block;
    width: 100%;
    padding: 10px;
    border: 1px solid #d5dde7;
    border-radius: 7px;
    background: #fff;
    color: #34465b;
    font-family: inherit;
    font-size: 11px;
    outline: none;
    transition: .2s;
}

.pengaduan-form select:focus,
.pengaduan-form textarea:focus {
    border-color: #327fc4;
    box-shadow: 0 0 0 3px rgba(50,127,196,.10);
}

.pengaduan-form textarea {
    resize: vertical;
    min-height: 85px;
}

.pengaduan-form button {
    display: block;
    width: 100%;
    padding: 11px;
    margin-top: 10px;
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

.pengaduan-form button:hover {
    background: #10365d;
}

.pengaduan-bukti {
    display: inline-block;
    margin-top: 10px;
    color: #2367a6;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
}

.pengaduan-bukti:hover {
    text-decoration: underline;
}

.pengaduan-empty {
    text-align: center;
    padding: 25px !important;
    color: #929eac !important;
}

@media (max-width: 760px) {
    .pengaduan-panel {
        padding: 16px;
    }
}
</style>

<!-- NOTIFIKASI -->
<?php if ($pesan !== ''): ?>
    <div class="pengaduan-pesan <?= ePengaduan($jenisPesan) ?>" role="alert">
        <?= ePengaduan($pesan) ?>
    </div>
<?php endif; ?>

<!-- PANEL DAFTAR PENGADUAN -->
<section class="pengaduan-panel">

    <div class="pengaduan-panel-header">
        <h3>Daftar Pengaduan Warga</h3>
        <p>
            Kelola laporan warga, verifikasi kategori hasil prediksi Naive Bayes,
            perbarui status, dan berikan tanggapan kepada pelapor.
        </p>
    </div>

    <div class="pengaduan-info">
        <span>Data pengaduan warga RT 006 / RW 011</span>

        <span>
            Total:
            <strong>
                <?= $result ? mysqli_num_rows($result) : 0 ?>
                Pengaduan
            </strong>
        </span>
    </div>

    <div class="pengaduan-table-wrapper">
        <table class="pengaduan-table">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Informasi Pelapor</th>
                    <th>Isi Pengaduan</th>
                    <th>Kategori Prediksi</th>
                    <th>Pengelolaan Admin</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($result && mysqli_num_rows($result) > 0): ?>

                <?php $no = 1; ?>

                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                    <?php
                    $statusClass = strtolower($row['status'] ?? '');
                    ?>

                    <tr>

                        <!-- NOMOR -->
                        <td class="pengaduan-nomor">
                            <?= $no++ ?>
                        </td>

                        <!-- INFORMASI PELAPOR -->
                        <td class="pengaduan-pelapor">

                            <strong class="pengaduan-kode">
                                <?= ePengaduan($row['kode']) ?>
                            </strong>

                            <br><br>

                            <strong>Nama:</strong>
                            <?= ePengaduan($row['nama_pelapor'] ?: '-') ?>

                            <br>

                            <strong>HP:</strong>
                            <?= ePengaduan($row['no_hp'] ?: '-') ?>

                            <br>

                            <strong>Lokasi:</strong>
                            <?= ePengaduan($row['lokasi'] ?: '-') ?>

                            <br>

                            <strong>Tanggal:</strong>
                            <?= ePengaduan($row['created_at']) ?>

                            <br><br>

                            <span class="pengaduan-status <?= ePengaduan($statusClass) ?>">
                                <?= ePengaduan($row['status']) ?>
                            </span>

                        </td>

                        <!-- ISI PENGADUAN -->
                        <td>

                            <div class="pengaduan-isi">
                                <?= nl2br(ePengaduan($row['isi'])) ?>
                            </div>

                            <?php if (!empty($row['bukti'])): ?>

                                <a
                                    class="pengaduan-bukti"
                                    href="../uploads/<?= rawurlencode(basename($row['bukti'])) ?>"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Lihat Bukti Foto
                                </a>

                            <?php endif; ?>

                        </td>

                        <!-- KATEGORI PREDIKSI -->
                        <td>

                            <span class="pengaduan-kategori-prediksi">
                                <?= ePengaduan(
                                    $row['kategori_prediksi'] ?: 'Belum tersedia'
                                ) ?>
                            </span>

                            <br><br>

                            <span class="pengaduan-kategori-final">
                                Kategori Final:<br>
                                <?= ePengaduan(
                                    $row['kategori_final'] ?: 'Belum diverifikasi'
                                ) ?>
                            </span>

                        </td>

                        <!-- PENGELOLAAN ADMIN -->
                        <td>

                            <form method="POST" class="pengaduan-form">

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $row['id'] ?>"
                                >

                                <label>Kategori Final</label>

                                <select name="kategori_id">

                                    <option value="">
                                        Belum diverifikasi
                                    </option>

                                    <?php foreach ($daftarKategori as $kategori): ?>

                                        <option
                                            value="<?= (int) $kategori['id'] ?>"
                                            <?= (string) $row['kategori_id'] === (string) $kategori['id'] ? 'selected' : '' ?>
                                        >
                                            <?= ePengaduan($kategori['nama']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <label>Status Pengaduan</label>

                                <select name="status">

                                    <?php foreach (
                                        ['Menunggu', 'Diproses', 'Selesai']
                                        as $status
                                    ): ?>

                                        <option
                                            value="<?= ePengaduan($status) ?>"
                                            <?= $row['status'] === $status ? 'selected' : '' ?>
                                        >
                                            <?= ePengaduan($status) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <label>Tanggapan Admin</label>

                                <textarea
                                    name="tanggapan"
                                    rows="4"
                                    placeholder="Tuliskan tanggapan untuk warga..."
                                ><?= ePengaduan($row['tanggapan']) ?></textarea>

                                <button type="submit">
                                    Simpan Perubahan
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" class="pengaduan-empty">
                        Belum ada data pengaduan yang tersedia.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>
    </div>

</section>

<?php
// ============================================
// MENUTUP LAYOUT BERSAMA
// ============================================
page_end();
?>
