
<?php
// =====================================================
// LAPORAN PENGADUAN WARGA
// RT 006 / RW 011 KELURAHAN KEBON JERUK
// =====================================================

require_once __DIR__ . '/../config/auth.php';
requireAdmin();

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/layout.php';

// -----------------------------------------------------
// FUNGSI BANTUAN
// -----------------------------------------------------

function eLaporan($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// -----------------------------------------------------
// FILTER TANGGAL
// -----------------------------------------------------

$tanggalMulai = $_GET['mulai'] ?? '';
$tanggalAkhir = $_GET['akhir'] ?? '';

$formatTanggal = '/^\d{4}-\d{2}-\d{2}$/';

if ($tanggalMulai !== '' && !preg_match($formatTanggal, $tanggalMulai)) {
    $tanggalMulai = '';
}

if ($tanggalAkhir !== '' && !preg_match($formatTanggal, $tanggalAkhir)) {
    $tanggalAkhir = '';
}

if (
    $tanggalMulai !== '' &&
    $tanggalAkhir !== '' &&
    $tanggalMulai > $tanggalAkhir
) {
    [$tanggalMulai, $tanggalAkhir] = [$tanggalAkhir, $tanggalMulai];
}

// -----------------------------------------------------
// KONDISI FILTER
// -----------------------------------------------------

$where = [];
$params = [];
$types = '';

if ($tanggalMulai !== '') {
    $where[] = 'DATE(p.created_at) >= ?';
    $params[] = $tanggalMulai;
    $types .= 's';
}

if ($tanggalAkhir !== '') {
    $where[] = 'DATE(p.created_at) <= ?';
    $params[] = $tanggalAkhir;
    $types .= 's';
}

$whereSQL = count($where) > 0
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

// -----------------------------------------------------
// QUERY DATA LAPORAN
// -----------------------------------------------------

$sqlLaporan = "
    SELECT
        p.id,
        p.kode,
        p.nama_pelapor,
        p.no_hp,
        p.lokasi,
        p.isi,
        p.status,
        p.created_at,
        kp.nama AS kategori_prediksi,
        kf.nama AS kategori_final
    FROM pengaduan p
    LEFT JOIN kategori kp
        ON p.kategori_prediksi_id = kp.id
    LEFT JOIN kategori kf
        ON p.kategori_id = kf.id
    $whereSQL
    ORDER BY p.created_at DESC
";

$stmt = mysqli_prepare($conn, $sqlLaporan);

if (!$stmt) {
    die('Gagal menyiapkan laporan: ' . eLaporan(mysqli_error($conn)));
}

if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$resultLaporan = mysqli_stmt_get_result($stmt);

$dataLaporan = [];

while ($row = mysqli_fetch_assoc($resultLaporan)) {
    $dataLaporan[] = $row;
}

mysqli_stmt_close($stmt);

// -----------------------------------------------------
// RINGKASAN LAPORAN
// -----------------------------------------------------

$totalPengaduan = count($dataLaporan);
$totalMenunggu = 0;
$totalDiproses = 0;
$totalSelesai = 0;

foreach ($dataLaporan as $item) {
    $status = strtolower(trim($item['status'] ?? ''));

    if ($status === 'menunggu') {
        $totalMenunggu++;
    } elseif ($status === 'diproses') {
        $totalDiproses++;
    } elseif ($status === 'selesai') {
        $totalSelesai++;
    }
}

// -----------------------------------------------------
// REKAPITULASI KATEGORI
// -----------------------------------------------------

$sqlKategori = "
    SELECT
        k.id,
        k.nama,
        COUNT(p.id) AS total
    FROM kategori k
    LEFT JOIN pengaduan p
        ON p.kategori_id = k.id
        " . ($whereSQL !== ''
            ? "AND " . implode(' AND ', array_map(
                function ($condition) {
                    return preg_replace('/^DATE\(p\.created_at\) /', 'DATE(p.created_at) ', $condition);
                },
                $where
            ))
            : '') . "
    GROUP BY k.id, k.nama
    ORDER BY total DESC, k.nama ASC
";

$stmtKategori = mysqli_prepare($conn, $sqlKategori);

if (!$stmtKategori) {
    die('Gagal mengambil rekap kategori: ' . eLaporan(mysqli_error($conn)));
}

if ($types !== '') {
    mysqli_stmt_bind_param($stmtKategori, $types, ...$params);
}

mysqli_stmt_execute($stmtKategori);
$resultKategori = mysqli_stmt_get_result($stmtKategori);

$dataKategori = [];
$totalKategori = 0;

while ($row = mysqli_fetch_assoc($resultKategori)) {
    $dataKategori[] = $row;
    $totalKategori += (int)$row['total'];
}

mysqli_stmt_close($stmtKategori);

// -----------------------------------------------------
// EKSPOR CSV
// -----------------------------------------------------

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $namaFile = 'laporan-pengaduan-rt006-' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $namaFile . '"');

    // BOM agar karakter UTF-8 terbaca dengan baik di Excel.
    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'No',
        'Kode Pengaduan',
        'Nama Pelapor',
        'Nomor HP',
        'Lokasi',
        'Isi Pengaduan',
        'Kategori Prediksi',
        'Kategori Akhir',
        'Status',
        'Tanggal Pengaduan'
    ], ';');

    foreach ($dataLaporan as $index => $item) {
        fputcsv($output, [
            $index + 1,
            $item['kode'],
            $item['nama_pelapor'],
            $item['no_hp'],
            $item['lokasi'],
            $item['isi'],
            $item['kategori_prediksi'],
            $item['kategori_final'],
            $item['status'],
            $item['created_at']
        ], ';');
    }

    fclose($output);
    exit;
}

// -----------------------------------------------------
// PERSENTASE KATEGORI
// -----------------------------------------------------

function persentaseLaporan($jumlah, $total)
{
    if ($total <= 0) {
        return 0;
    }

    return round(($jumlah / $total) * 100, 1);
}

// -----------------------------------------------------
// TAMPILAN
// -----------------------------------------------------

page_start('Laporan', true);
?>

<style>
.laporan-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}

.laporan-header h2 {
    font-size: 23px;
    color: #263445;
    margin: 0 0 6px;
}

.laporan-header p {
    color: #7b8795;
    font-size: 13px;
    margin: 0;
}

.laporan-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 16px;
    background: #1e4774;
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    border: none;
    cursor: pointer;
}

.laporan-btn:hover {
    background: #16385e;
}

.laporan-filter {
    background: #fff;
    border: 1px solid #e7edf3;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 22px;
}

.laporan-filter form {
    display: flex;
    align-items: end;
    gap: 14px;
    flex-wrap: wrap;
}

.laporan-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.laporan-field label {
    font-size: 12px;
    font-weight: 600;
    color: #536174;
}

.laporan-field input {
    padding: 10px 12px;
    border: 1px solid #dce3eb;
    border-radius: 7px;
    color: #344256;
    font-family: inherit;
    min-width: 170px;
}

.laporan-reset {
    padding: 10px 15px;
    color: #536174;
    background: #edf1f5;
    text-decoration: none;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
}

.laporan-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}

.laporan-stat {
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 12px;
    padding: 20px;
    min-width: 0;
}

.laporan-stat-label {
    font-size: 12px;
    color: #7b8795;
    margin-bottom: 12px;
}

.laporan-stat-value {
    font-size: 28px;
    font-weight: 750;
    color: #263445;
}

.laporan-stat-note {
    font-size: 11px;
    color: #8995a3;
    margin-top: 7px;
}

.laporan-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 22px;
}

.laporan-card {
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 12px;
    padding: 21px;
    min-width: 0;
}

.laporan-card h3 {
    color: #263445;
    font-size: 15px;
    margin: 0 0 20px;
}

.laporan-kategori {
    margin-bottom: 18px;
}

.laporan-kategori:last-child {
    margin-bottom: 0;
}

.laporan-kategori-info {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    font-size: 12px;
    margin-bottom: 8px;
}

.laporan-kategori-info strong {
    color: #344256;
}

.laporan-kategori-info span {
    color: #7b8795;
}

.laporan-progress {
    width: 100%;
    height: 8px;
    background: #edf1f5;
    border-radius: 20px;
    overflow: hidden;
}

.laporan-progress-fill {
    height: 100%;
    background: #3975ad;
    border-radius: 20px;
}

.laporan-status-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 13px 0;
    border-bottom: 1px solid #edf1f5;
    font-size: 13px;
}

.laporan-status-row:last-child {
    border-bottom: none;
}

.laporan-status-label {
    display: flex;
    align-items: center;
    gap: 9px;
    color: #536174;
}

.laporan-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
}

.dot-menunggu { background: #e5a33d; }
.dot-diproses { background: #4385c5; }
.dot-selesai { background: #35a477; }

.laporan-status-count {
    font-weight: 700;
    color: #263445;
}

.laporan-table-card {
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 12px;
    overflow: hidden;
}

.laporan-table-heading {
    padding: 20px;
    border-bottom: 1px solid #edf1f5;
}

.laporan-table-heading h3 {
    margin: 0 0 5px;
    font-size: 15px;
    color: #263445;
}

.laporan-table-heading p {
    margin: 0;
    color: #8995a3;
    font-size: 12px;
}

.laporan-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.laporan-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

.laporan-table th {
    background: #f7f9fb;
    color: #667487;
    text-align: left;
    padding: 13px 15px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.laporan-table td {
    padding: 14px 15px;
    border-top: 1px solid #edf1f5;
    font-size: 12px;
    color: #536174;
    vertical-align: top;
}

.laporan-table tbody tr:hover {
    background: #fafbfd;
}

.laporan-kode {
    font-weight: 700;
    color: #285d91;
}

.laporan-isi {
    max-width: 260px;
    line-height: 1.5;
}

.laporan-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.badge-menunggu {
    background: #fff3db;
    color: #a36b12;
}

.badge-diproses {
    background: #e5f1ff;
    color: #27649c;
}

.badge-selesai {
    background: #e1f5ec;
    color: #23845e;
}

.badge-lain {
    background: #edf1f5;
    color: #667487;
}

.laporan-empty {
    text-align: center;
    padding: 40px 15px !important;
    color: #8995a3 !important;
}

.laporan-footer {
    padding: 15px 20px;
    border-top: 1px solid #edf1f5;
    font-size: 12px;
    color: #8995a3;
}

@media (max-width: 1000px) {
    .laporan-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .laporan-grid {
        grid-template-columns: 1fr;
    }

    .laporan-filter form {
        align-items: stretch;
        flex-direction: column;
    }

    .laporan-field input {
        width: 100%;
        box-sizing: border-box;
    }

    .laporan-header {
        align-items: flex-start;
    }
}

@media (max-width: 420px) {
    .laporan-stats {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .laporan-stat {
        padding: 14px;
    }

    .laporan-stat-value {
        font-size: 23px;
    }
}
</style>

<div class="laporan-header">
    <div>
        <h2>Laporan Pengaduan Warga</h2>
        <p>Rekapitulasi dan pemantauan data pengaduan RT 006 / RW 011.</p>
    </div>

    <a class="laporan-btn"
       href="?<?= http_build_query([
           'mulai' => $tanggalMulai,
           'akhir' => $tanggalAkhir,
           'export' => 'csv'
       ]) ?>">
        &#8595; Ekspor Excel / CSV
    </a>
</div>

<!-- FILTER TANGGAL -->
<div class="laporan-filter">
    <form method="GET">
        <div class="laporan-field">
            <label for="mulai">Tanggal Mulai</label>
            <input type="date"
                   id="mulai"
                   name="mulai"
                   value="<?= eLaporan($tanggalMulai) ?>">
        </div>

        <div class="laporan-field">
            <label for="akhir">Tanggal Akhir</label>
            <input type="date"
                   id="akhir"
                   name="akhir"
                   value="<?= eLaporan($tanggalAkhir) ?>">
        </div>

        <button type="submit" class="laporan-btn">
            Terapkan Filter
        </button>

        <a href="laporan.php" class="laporan-reset">
            Reset
        </a>
    </form>
</div>

<!-- STATISTIK -->
<div class="laporan-stats">

    <div class="laporan-stat">
        <div class="laporan-stat-label">Total Pengaduan</div>
        <div class="laporan-stat-value">
            <?= number_format($totalPengaduan) ?>
        </div>
        <div class="laporan-stat-note">Seluruh pengaduan dalam periode</div>
    </div>

    <div class="laporan-stat">
        <div class="laporan-stat-label">Menunggu</div>
        <div class="laporan-stat-value">
            <?= number_format($totalMenunggu) ?>
        </div>
        <div class="laporan-stat-note">Pengaduan belum ditindaklanjuti</div>
    </div>

    <div class="laporan-stat">
        <div class="laporan-stat-label">Diproses</div>
        <div class="laporan-stat-value">
            <?= number_format($totalDiproses) ?>
        </div>
        <div class="laporan-stat-note">Pengaduan sedang ditangani</div>
    </div>

    <div class="laporan-stat">
        <div class="laporan-stat-label">Selesai</div>
        <div class="laporan-stat-value">
            <?= number_format($totalSelesai) ?>
        </div>
        <div class="laporan-stat-note">Pengaduan telah diselesaikan</div>
    </div>

</div>

<!-- REKAPITULASI -->
<div class="laporan-grid">

    <div class="laporan-card">
        <h3>Rekapitulasi Berdasarkan Kategori</h3>

        <?php if (count($dataKategori) > 0): ?>
            <?php foreach ($dataKategori as $kategori): ?>

                <?php
                $jumlah = (int)$kategori['total'];
                $persen = persentaseLaporan($jumlah, $totalPengaduan);
                ?>

                <div class="laporan-kategori">
                    <div class="laporan-kategori-info">
                        <strong><?= eLaporan($kategori['nama']) ?></strong>
                        <span>
                            <?= $jumlah ?> pengaduan (<?= $persen ?>%)
                        </span>
                    </div>

                    <div class="laporan-progress">
                        <div class="laporan-progress-fill"
                             style="width: <?= $persen ?>%">
                        </div>
                    </div>
                </div>

            <?php endforeach; ?>
        <?php else: ?>
            <p>Belum ada data kategori.</p>
        <?php endif; ?>
    </div>

    <div class="laporan-card">
        <h3>Rekapitulasi Berdasarkan Status</h3>

        <div class="laporan-status-row">
            <div class="laporan-status-label">
                <span class="laporan-dot dot-menunggu"></span>
                Menunggu
            </div>
            <div class="laporan-status-count">
                <?= number_format($totalMenunggu) ?>
            </div>
        </div>

        <div class="laporan-status-row">
            <div class="laporan-status-label">
                <span class="laporan-dot dot-diproses"></span>
                Diproses
            </div>
            <div class="laporan-status-count">
                <?= number_format($totalDiproses) ?>
            </div>
        </div>

        <div class="laporan-status-row">
            <div class="laporan-status-label">
                <span class="laporan-dot dot-selesai"></span>
                Selesai
            </div>
            <div class="laporan-status-count">
                <?= number_format($totalSelesai) ?>
            </div>
        </div>
    </div>

</div>

<!-- TABEL LAPORAN -->
<div class="laporan-table-card">

    <div class="laporan-table-heading">
        <h3>Detail Data Pengaduan</h3>
        <p>
            Menampilkan <?= number_format($totalPengaduan) ?>
            data pengaduan sesuai filter.
        </p>
    </div>

    <div class="laporan-table-wrap">
        <table class="laporan-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Kode Pengaduan</th>
                    <th>Pelapor</th>
                    <th>Lokasi</th>
                    <th>Isi Pengaduan</th>
                    <th>Kategori Prediksi</th>
                    <th>Kategori Akhir</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($totalPengaduan > 0): ?>

                    <?php foreach ($dataLaporan as $index => $item): ?>

                        <?php
                        $status = strtolower(trim($item['status'] ?? ''));

                        $badgeClass = 'badge-lain';

                        if ($status === 'menunggu') {
                            $badgeClass = 'badge-menunggu';
                        } elseif ($status === 'diproses') {
                            $badgeClass = 'badge-diproses';
                        } elseif ($status === 'selesai') {
                            $badgeClass = 'badge-selesai';
                        }
                        ?>

                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td>
                                <span class="laporan-kode">
                                    <?= eLaporan($item['kode']) ?>
                                </span>
                            </td>

                            <td>
                                <strong><?= eLaporan($item['nama_pelapor']) ?></strong>
                                <br>
                                <?= eLaporan($item['no_hp']) ?>
                            </td>

                            <td><?= eLaporan($item['lokasi']) ?></td>

                            <td>
                                <div class="laporan-isi">
                                    <?= eLaporan($item['isi']) ?>
                                </div>
                            </td>

                            <td>
                                <?= eLaporan($item['kategori_prediksi'] ?: '-') ?>
                            </td>

                            <td>
                                <?= eLaporan($item['kategori_final'] ?: '-') ?>
                            </td>

                            <td>
                                <span class="laporan-badge <?= $badgeClass ?>">
                                    <?= eLaporan($item['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= eLaporan(
                                    date('d-m-Y H:i', strtotime($item['created_at']))
                                ) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="laporan-empty">
                            Belum ada data pengaduan pada periode ini.
                        </td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="laporan-footer">
        Sistem Informasi Pengaduan Warga RT 006 / RW 011
        &bull; Kelurahan Kebon Jeruk
    </div>

</div>

<?php
page_end();
?>
