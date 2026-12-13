
<?php
/**
 * ==========================================================
 * EVALUASI MODEL NAIVE BAYES
 * SISTEM PENGADUAN WARGA RT 006 / RW 011
 * Metode: Stratified 5-Fold Cross Validation
 * ==========================================================
 */

require_once __DIR__ . '/../config/auth.php';
requireAdmin();

require_once __DIR__ . '/../config/naive_bayes.php';
require_once __DIR__ . '/../includes/layout.php';

/*
|--------------------------------------------------------------------------
| FUNGSI BANTU
|--------------------------------------------------------------------------
*/

if (!function_exists('eEvaluasi')) {
    function eEvaluasi($value)
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

/*
|--------------------------------------------------------------------------
| KONFIGURASI EVALUASI
|--------------------------------------------------------------------------
*/

$K = 5;

/*
|--------------------------------------------------------------------------
| AMBIL DATA KATEGORI
|--------------------------------------------------------------------------
*/

$kategori = [];

$queryKategori = mysqli_query(
    $conn,
    "SELECT id, nama FROM kategori ORDER BY id ASC"
);

if (!$queryKategori) {
    die('Gagal mengambil data kategori: ' . eEvaluasi(mysqli_error($conn)));
}

while ($row = mysqli_fetch_assoc($queryKategori)) {
    $kategori[(int) $row['id']] = $row['nama'];
}

/*
|--------------------------------------------------------------------------
| AMBIL DATA LATIH
|--------------------------------------------------------------------------
*/

$dataLatih = [];

$queryData = mysqli_query(
    $conn,
    "SELECT
        dl.id,
        dl.teks,
        dl.kategori_id,
        k.nama
     FROM data_latih dl
     INNER JOIN kategori k ON dl.kategori_id = k.id
     ORDER BY dl.id ASC"
);

if (!$queryData) {
    die('Gagal mengambil data latih: ' . eEvaluasi(mysqli_error($conn)));
}

while ($row = mysqli_fetch_assoc($queryData)) {
    $dataLatih[] = [
        'id' => (int) $row['id'],
        'teks' => $row['teks'],
        'kategori_id' => (int) $row['kategori_id'],
        'nama' => $row['nama']
    ];
}

$totalData = count($dataLatih);

/*
|--------------------------------------------------------------------------
| KELOMPOKKAN DATA BERDASARKAN KATEGORI
|--------------------------------------------------------------------------
| Setiap kategori dibagi ke dalam lima fold secara bergantian.
|--------------------------------------------------------------------------
*/

$kelompokKategori = [];

foreach ($dataLatih as $row) {
    $idKategori = $row['kategori_id'];

    if (!isset($kelompokKategori[$idKategori])) {
        $kelompokKategori[$idKategori] = [];
    }

    $kelompokKategori[$idKategori][] = $row;
}

/*
|--------------------------------------------------------------------------
| VALIDASI JUMLAH DATA
|--------------------------------------------------------------------------
*/

$jumlahPerKategori = [];
$validasiFold = true;

foreach ($kelompokKategori as $idKategori => $items) {
    $jumlahPerKategori[$idKategori] = count($items);

    if (count($items) < $K) {
        $validasiFold = false;
    }
}

/*
|--------------------------------------------------------------------------
| SIAPKAN FOLD
|--------------------------------------------------------------------------
*/

$foldData = [];

for ($i = 0; $i < $K; $i++) {
    $foldData[$i] = [];
}

foreach ($kelompokKategori as $items) {
    foreach ($items as $index => $item) {
        $nomorFold = $index % $K;
        $foldData[$nomorFold][] = $item;
    }
}

/*
|--------------------------------------------------------------------------
| SIAPKAN CONFUSION MATRIX
|--------------------------------------------------------------------------
| Kolom 0 digunakan untuk prediksi yang tidak terklasifikasi.
|--------------------------------------------------------------------------
*/

$labels = array_keys($kategori);

$confusionMatrix = [];

foreach ($labels as $aktual) {
    foreach (array_merge($labels, [0]) as $prediksi) {
        $confusionMatrix[$aktual][$prediksi] = 0;
    }
}

/*
|--------------------------------------------------------------------------
| PROSES STRATIFIED 5-FOLD CROSS VALIDATION
|--------------------------------------------------------------------------
*/

$hasilPengujian = [];
$totalBenar = 0;
$totalSalah = 0;

$evaluasiBerhasil = (
    $totalData > 0 &&
    count($labels) > 0 &&
    $validasiFold
);

if ($evaluasiBerhasil) {

    for ($fold = 0; $fold < $K; $fold++) {

        $dataTraining = [];
        $dataTesting = $foldData[$fold];

        /*
         * Empat fold digunakan sebagai data pelatihan.
         * Satu fold digunakan sebagai data pengujian.
         */

        for ($i = 0; $i < $K; $i++) {
            if ($i === $fold) {
                continue;
            }

            foreach ($foldData[$i] as $item) {
                $dataTraining[] = $item;
            }
        }

        /*
         * Klasifikasikan seluruh data pengujian.
         */

        foreach ($dataTesting as $item) {

            $idAktual = (int) $item['kategori_id'];

            $hasilKlasifikasi = klasifikasiNaiveBayes(
                $item['teks'],
                $dataTraining
            );

            /*
             * Jika proses klasifikasi gagal,
             * masukkan sebagai tidak terklasifikasi.
             */

            if (
                !isset($hasilKlasifikasi['success']) ||
                $hasilKlasifikasi['success'] !== true
            ) {
                $idPrediksi = 0;
                $namaPrediksi = 'Tidak terklasifikasi';

            } else {

                $idPrediksi = (int) $hasilKlasifikasi['kategori_id'];

                $namaPrediksi = $hasilKlasifikasi['nama_kategori'];
            }

            /*
             * Pastikan kategori prediksi tersedia
             * dalam daftar kategori.
             */

            if (
                $idPrediksi !== 0 &&
                !isset($confusionMatrix[$idAktual][$idPrediksi])
            ) {
                $idPrediksi = 0;
                $namaPrediksi = 'Tidak terklasifikasi';
            }

            /*
             * Masukkan hasil ke confusion matrix.
             */

            $confusionMatrix[$idAktual][$idPrediksi]++;

            $benar = ($idAktual === $idPrediksi);

            if ($benar) {
                $totalBenar++;
            } else {
                $totalSalah++;
            }

            /*
             * Simpan detail pengujian.
             */

            $hasilPengujian[] = [
                'id' => $item['id'],
                'teks' => $item['teks'],
                'aktual' => $kategori[$idAktual] ?? 'Tidak diketahui',
                'prediksi' => $namaPrediksi,
                'benar' => $benar,
                'fold' => $fold + 1
            ];
        }
    }
}

/*
|--------------------------------------------------------------------------
| HITUNG AKURASI
|--------------------------------------------------------------------------
*/

$akurasi = $totalData > 0
    ? ($totalBenar / $totalData) * 100
    : 0;

/*
|--------------------------------------------------------------------------
| HITUNG PRECISION, RECALL, DAN F1-SCORE
|--------------------------------------------------------------------------
*/

$metrics = [];

$totalPrecision = 0;
$totalRecall = 0;
$totalF1 = 0;

foreach ($labels as $kelas) {

    $truePositive = $confusionMatrix[$kelas][$kelas] ?? 0;

    $falsePositive = 0;

    foreach ($labels as $aktual) {
        if ($aktual !== $kelas) {
            $falsePositive +=
                $confusionMatrix[$aktual][$kelas] ?? 0;
        }
    }

    $falseNegative = 0;

    foreach (array_merge($labels, [0]) as $prediksi) {
        if ($prediksi !== $kelas) {
            $falseNegative +=
                $confusionMatrix[$kelas][$prediksi] ?? 0;
        }
    }

    $precision = ($truePositive + $falsePositive) > 0
        ? $truePositive / ($truePositive + $falsePositive)
        : 0;

    $recall = ($truePositive + $falseNegative) > 0
        ? $truePositive / ($truePositive + $falseNegative)
        : 0;

    $f1 = ($precision + $recall) > 0
        ? (2 * $precision * $recall) / ($precision + $recall)
        : 0;

    $jumlahKelas = $truePositive + $falseNegative;

    $metrics[$kelas] = [
        'precision' => $precision,
        'recall' => $recall,
        'f1' => $f1,
        'jumlah' => $jumlahKelas
    ];

    $totalPrecision += $precision;
    $totalRecall += $recall;
    $totalF1 += $f1;
}

/*
|--------------------------------------------------------------------------
| MACRO AVERAGE
|--------------------------------------------------------------------------
*/

$jumlahKategori = count($labels);

$macroPrecision = $jumlahKategori > 0
    ? ($totalPrecision / $jumlahKategori) * 100
    : 0;

$macroRecall = $jumlahKategori > 0
    ? ($totalRecall / $jumlahKategori) * 100
    : 0;

$macroF1 = $jumlahKategori > 0
    ? ($totalF1 / $jumlahKategori) * 100
    : 0;

/*
|--------------------------------------------------------------------------
| TAMPILKAN HALAMAN
|--------------------------------------------------------------------------
*/

page_start('Evaluasi Model', true);

?>

<style>
    .eval-container {
        width: 100%;
    }

    .eval-description {
        color: #7b899a;
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 22px;
    }

    .eval-info {
        background: #eaf3fc;
        border: 1px solid #d4e5f7;
        color: #285783;
        padding: 17px 19px;
        border-radius: 10px;
        font-size: 12px;
        line-height: 1.8;
        margin-bottom: 22px;
    }

    .eval-warning {
        background: #fff6e7;
        border: 1px solid #f3dfb5;
        color: #8a5a12;
        padding: 18px 20px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.8;
        margin-bottom: 22px;
    }

    .eval-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 22px;
    }

    .eval-stat-card {
        background: white;
        border: 1px solid #e9eef4;
        border-radius: 12px;
        padding: 21px;
        box-shadow: 0 3px 12px rgba(20, 43, 72, .03);
    }

    .eval-stat-label {
        color: #8290a1;
        font-size: 12px;
        margin-bottom: 12px;
    }

    .eval-stat-number {
        color: #183b64;
        font-size: 27px;
        font-weight: 800;
    }

    .eval-stat-note {
        color: #9aa5b3;
        font-size: 10px;
        margin-top: 8px;
    }

    .eval-panel {
        background: white;
        border: 1px solid #e8edf3;
        border-radius: 12px;
        padding: 22px;
        margin-bottom: 20px;
        min-width: 0;
        box-shadow: 0 3px 12px rgba(20, 43, 72, .03);
    }

    .eval-panel-header {
        margin-bottom: 20px;
    }

    .eval-panel-header h3 {
        color: #183653;
        font-size: 15px;
        margin-bottom: 6px;
    }

    .eval-panel-header p {
        color: #8996a5;
        font-size: 11px;
        line-height: 1.6;
    }

    .eval-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .eval-table {
        width: 100%;
        min-width: 600px;
        border-collapse: collapse;
    }

    .eval-table th {
        background: #f6f8fb;
        color: #77879a;
        text-align: left;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: .5px;
        padding: 13px 12px;
        white-space: nowrap;
    }

    .eval-table td {
        padding: 13px 12px;
        border-bottom: 1px solid #edf0f4;
        font-size: 11px;
        color: #46566a;
        vertical-align: middle;
    }

    .eval-table .center {
        text-align: center;
    }

    .eval-diagonal {
        background: #e2f6ec;
        color: #21865b !important;
        font-weight: 800;
    }

    .eval-correct {
        color: #21865b !important;
        font-weight: 700;
    }

    .eval-incorrect {
        color: #dc3545 !important;
        font-weight: 700;
    }

    .eval-text {
        min-width: 240px;
        max-width: 350px;
        white-space: normal;
        line-height: 1.6;
    }

    .eval-formula {
        color: #46566a;
        font-size: 12px;
        line-height: 2;
    }

    .eval-formula strong {
        color: #183b64;
    }

    .eval-fold-list {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        margin-top: 15px;
    }

    .eval-fold-item {
        background: #f6f8fb;
        border: 1px solid #e8edf3;
        border-radius: 9px;
        padding: 13px;
        text-align: center;
    }

    .eval-fold-item strong {
        display: block;
        color: #183b64;
        font-size: 17px;
        margin-bottom: 5px;
    }

    .eval-fold-item span {
        color: #8290a1;
        font-size: 10px;
    }

    @media (max-width: 1100px) {
        .eval-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 760px) {
        .eval-panel {
            padding: 16px;
        }

        .eval-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .eval-stat-card {
            padding: 15px;
        }

        .eval-stat-number {
            font-size: 23px;
        }

        .eval-fold-list {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 380px) {
        .eval-stats {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="eval-container">

    <p class="eval-description">
        Halaman ini digunakan untuk mengukur performa algoritma
        Multinomial Naive Bayes dalam mengklasifikasikan kategori
        pengaduan warga.
    </p>

    <?php if ($totalData === 0): ?>

        <div class="eval-warning">
            <strong>Data latih belum tersedia.</strong><br>
            Tambahkan data latih terlebih dahulu agar model
            dapat dievaluasi.
        </div>

    <?php elseif (count($labels) === 0): ?>

        <div class="eval-warning">
            <strong>Data kategori belum tersedia.</strong><br>
            Tambahkan kategori sebelum menjalankan evaluasi.
        </div>

    <?php elseif (!$validasiFold): ?>

        <div class="eval-warning">
            <strong>Data latih belum mencukupi untuk 5-Fold Cross Validation.</strong>
            <br>
            Setiap kategori harus memiliki minimal lima data latih.

            <br><br>

            <strong>Jumlah data setiap kategori:</strong>

            <ul style="padding-left:20px; margin-top:8px;">

                <?php foreach ($jumlahPerKategori as $id => $jumlah): ?>

                    <li>
                        <?= eEvaluasi($kategori[$id] ?? 'Kategori') ?>:
                        <?= $jumlah ?> data

                        <?php if ($jumlah < $K): ?>
                            — masih kurang <?= $K - $jumlah ?> data
                        <?php endif; ?>
                    </li>

                <?php endforeach; ?>

            </ul>
        </div>

    <?php else: ?>

        <!-- PENJELASAN METODE -->

        <div class="eval-info">
            <strong>Metode Pengujian: 5-Fold Cross Validation</strong>
            <br>
            Data latih dibagi menjadi lima kelompok. Setiap kelompok
            mendapat giliran sebagai data pengujian, sedangkan empat
            kelompok lainnya digunakan untuk melatih model.
            Proses dilakukan sebanyak lima kali hingga seluruh data
            memperoleh giliran pengujian.
        </div>

        <!-- RINGKASAN FOLD -->

        <div class="eval-panel">

            <div class="eval-panel-header">
                <h3>Pembagian Data Pengujian</h3>
                <p>
                    Distribusi data pada setiap proses pengujian.
                </p>
            </div>

            <div class="eval-fold-list">

                <?php for ($i = 0; $i < $K; $i++): ?>

                    <div class="eval-fold-item">
                        <strong><?= count($foldData[$i]) ?></strong>
                        <span>Fold <?= $i + 1 ?> / Data Uji</span>
                    </div>

                <?php endfor; ?>

            </div>

            <p style="font-size:11px; color:#8996a5; margin-top:15px;">
                Total data: <?= $totalData ?> |
                Data berhasil diuji: <?= count($hasilPengujian) ?>
            </p>

        </div>

        <!-- METRIK UTAMA -->

        <div class="eval-stats">

            <div class="eval-stat-card">
                <div class="eval-stat-label">Akurasi</div>
                <div class="eval-stat-number">
                    <?= number_format($akurasi, 2) ?>%
                </div>
                <div class="eval-stat-note">
                    <?= $totalBenar ?> dari <?= $totalData ?> prediksi benar
                </div>
            </div>

            <div class="eval-stat-card">
                <div class="eval-stat-label">Precision (Macro)</div>
                <div class="eval-stat-number">
                    <?= number_format($macroPrecision, 2) ?>%
                </div>
                <div class="eval-stat-note">
                    Rata-rata ketepatan prediksi
                </div>
            </div>

            <div class="eval-stat-card">
                <div class="eval-stat-label">Recall (Macro)</div>
                <div class="eval-stat-number">
                    <?= number_format($macroRecall, 2) ?>%
                </div>
                <div class="eval-stat-note">
                    Rata-rata keberhasilan mengenali kelas
                </div>
            </div>

            <div class="eval-stat-card">
                <div class="eval-stat-label">F1-Score (Macro)</div>
                <div class="eval-stat-number">
                    <?= number_format($macroF1, 2) ?>%
                </div>
                <div class="eval-stat-note">
                    Keseimbangan precision dan recall
                </div>
            </div>

        </div>

        <!-- CONFUSION MATRIX -->

        <div class="eval-panel">

            <div class="eval-panel-header">
                <h3>Confusion Matrix</h3>
                <p>
                    Perbandingan antara kategori aktual dan kategori
                    hasil prediksi algoritma Naive Bayes.
                </p>
            </div>

            <div class="eval-table-wrapper">

                <table class="eval-table">

                    <thead>
                        <tr>
                            <th>Aktual / Prediksi</th>

                            <?php foreach ($labels as $id): ?>
                                <th class="center">
                                    <?= eEvaluasi($kategori[$id]) ?>
                                </th>
                            <?php endforeach; ?>

                            <th class="center">
                                Tidak Terklasifikasi
                            </th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($labels as $aktual): ?>

                            <tr>

                                <th>
                                    <?= eEvaluasi($kategori[$aktual]) ?>
                                </th>

                                <?php foreach ($labels as $prediksi): ?>

                                    <td class="center <?= $aktual === $prediksi
                                        ? 'eval-diagonal'
                                        : '' ?>">

                                        <?= $confusionMatrix[$aktual][$prediksi] ?>

                                    </td>

                                <?php endforeach; ?>

                                <td class="center">
                                    <?= $confusionMatrix[$aktual][0] ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- METRIK PER KATEGORI -->

        <div class="eval-panel">

            <div class="eval-panel-header">
                <h3>Metrik Evaluasi per Kategori</h3>
                <p>
                    Hasil perhitungan precision, recall, dan F1-score
                    untuk masing-masing kategori pengaduan.
                </p>
            </div>

            <div class="eval-table-wrapper">

                <table class="eval-table">

                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="center">Precision</th>
                            <th class="center">Recall</th>
                            <th class="center">F1-Score</th>
                            <th class="center">Jumlah Data</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($metrics as $id => $metric): ?>

                            <tr>

                                <td>
                                    <?= eEvaluasi($kategori[$id]) ?>
                                </td>

                                <td class="center">
                                    <?= number_format(
                                        $metric['precision'] * 100,
                                        2
                                    ) ?>%
                                </td>

                                <td class="center">
                                    <?= number_format(
                                        $metric['recall'] * 100,
                                        2
                                    ) ?>%
                                </td>

                                <td class="center">
                                    <?= number_format(
                                        $metric['f1'] * 100,
                                        2
                                    ) ?>%
                                </td>

                                <td class="center">
                                    <?= $metric['jumlah'] ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- DETAIL PENGUJIAN -->

        <div class="eval-panel">

            <div class="eval-panel-header">
                <h3>Detail Hasil Pengujian</h3>
                <p>
                    Hasil perbandingan kategori sebenarnya dengan
                    hasil klasifikasi model pada setiap fold.
                </p>
            </div>

            <div class="eval-table-wrapper">

                <table class="eval-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Teks Pengaduan</th>
                            <th>Kategori Aktual</th>
                            <th>Hasil Prediksi</th>
                            <th class="center">Fold</th>
                            <th class="center">Hasil</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($hasilPengujian as $index => $hasil): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td class="eval-text">
                                    <?= eEvaluasi($hasil['teks']) ?>
                                </td>

                                <td>
                                    <?= eEvaluasi($hasil['aktual']) ?>
                                </td>

                                <td>
                                    <?= eEvaluasi($hasil['prediksi']) ?>
                                </td>

                                <td class="center">
                                    <?= $hasil['fold'] ?>
                                </td>

                                <td class="center">

                                    <?php if ($hasil['benar']): ?>

                                        <span class="eval-correct">
                                            Benar
                                        </span>

                                    <?php else: ?>

                                        <span class="eval-incorrect">
                                            Salah
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- KETERANGAN PERHITUNGAN -->

        <div class="eval-panel">

            <div class="eval-panel-header">
                <h3>Keterangan Metrik Evaluasi</h3>
                <p>
                    Penjelasan indikator yang digunakan untuk
                    mengukur performa model klasifikasi.
                </p>
            </div>

            <div class="eval-formula">

                <p>
                    <strong>Akurasi:</strong>
                    jumlah prediksi benar dibagi seluruh data pengujian.
                </p>

                <p>
                    <strong>Precision:</strong>
                    TP / (TP + FP), mengukur ketepatan hasil prediksi
                    pada suatu kategori.
                </p>

                <p>
                    <strong>Recall:</strong>
                    TP / (TP + FN), mengukur kemampuan model
                    mengenali data pada suatu kategori.
                </p>

                <p>
                    <strong>F1-Score:</strong>
                    2 × (Precision × Recall) / (Precision + Recall),
                    mengukur keseimbangan precision dan recall.
                </p>

                <p>
                    <strong>Macro Average:</strong>
                    rata-rata metrik dari seluruh kategori
                    dengan bobot yang sama.
                </p>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php
page_end();
?>
