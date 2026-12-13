
<?php

require_once __DIR__ . '/koneksi.php';

$autoload = dirname(__DIR__) . '/vendor/autoload.php';

if (file_exists($autoload)) {
    require_once $autoload;
}

/**
 * Preprocessing teks:
 * case folding, cleaning, tokenizing,
 * stopword removal, dan stemming.
 */
function preprocessingTeks($teks)
{
    $teks = mb_strtolower($teks, 'UTF-8');

    // Hanya mempertahankan huruf dan spasi
    $teks = preg_replace('/[^a-zA-Z\s]/u', ' ', $teks);
    $teks = preg_replace('/\s+/', ' ', trim($teks));

    $tokens = explode(' ', $teks);

    $stopwords = [
        'yang', 'dan', 'di', 'ke', 'dari', 'ini', 'itu',
        'dengan', 'untuk', 'pada', 'ada', 'karena', 'agar',
        'saya', 'kami', 'kita', 'warga', 'mohon', 'tolong',
        'sudah', 'belum', 'akan', 'telah', 'oleh', 'dalam',
        'tidak', 'bisa', 'sangat', 'segera', 'tersebut',
        'atau', 'juga', 'saat', 'setiap', 'lebih'
    ];

    $stemmer = null;

    if (class_exists('\Sastrawi\Stemmer\StemmerFactory')) {
        $factory = new \Sastrawi\Stemmer\StemmerFactory();
        $stemmer = $factory->createStemmer();
    }

    $hasil = [];

    foreach ($tokens as $kata) {
        if ($kata === '' || in_array($kata, $stopwords, true)) {
            continue;
        }

        if ($stemmer !== null) {
            $kata = $stemmer->stem($kata);
        }

        if ($kata !== '') {
            $hasil[] = $kata;
        }
    }

    return $hasil;
}

/**
 * Melatih dan memprediksi kategori menggunakan
 * Multinomial Naive Bayes + Laplace Smoothing.
 */
function klasifikasiNaiveBayes($teks)
{
    global $conn;

 $query = mysqli_query(
    $conn,
    "SELECT dl.teks, dl.kategori_id, k.nama
     FROM data_latih dl
     JOIN kategori k ON dl.kategori_id = k.id"
);

    if (!$query || mysqli_num_rows($query) === 0) {
        return [
            'success' => false,
            'message' => 'Data latih belum tersedia.'
        ];
    }

    $dokumenKategori = [];
    $jumlahKataKategori = [];
    $frekuensiKata = [];
    $vocabulary = [];

    $totalDokumen = 0;

    while ($row = mysqli_fetch_assoc($query)) {
        $kategoriId = (int) $row['kategori_id'];
       $namaKategori = $row['nama'];

$tokens = preprocessingTeks($row['teks']);

        if (!isset($dokumenKategori[$kategoriId])) {
            $dokumenKategori[$kategoriId] = [
                'nama' => $namaKategori,
                'jumlah_dokumen' => 0
            ];

            $jumlahKataKategori[$kategoriId] = 0;
            $frekuensiKata[$kategoriId] = [];
        }

        $dokumenKategori[$kategoriId]['jumlah_dokumen']++;
        $totalDokumen++;

        foreach ($tokens as $kata) {
            $vocabulary[$kata] = true;

            if (!isset($frekuensiKata[$kategoriId][$kata])) {
                $frekuensiKata[$kategoriId][$kata] = 0;
            }

            $frekuensiKata[$kategoriId][$kata]++;
            $jumlahKataKategori[$kategoriId]++;
        }
    }

    $tokensUji = preprocessingTeks($teks);

    if (count($tokensUji) === 0) {
        return [
            'success' => false,
            'message' => 'Teks pengaduan tidak memiliki kata yang dapat diproses.'
        ];
    }

    $jumlahVocabulary = count($vocabulary);

    $hasil = [];

    foreach ($dokumenKategori as $kategoriId => $kategori) {
        $prior = $kategori['jumlah_dokumen'] / $totalDokumen;

        $skor = log($prior);

        foreach ($tokensUji as $kata) {
            if (!isset($vocabulary[$kata])) {
                continue;
            }

            $frekuensi = $frekuensiKata[$kategoriId][$kata] ?? 0;

            $pembilang = $frekuensi + 1;

            $penyebut = $jumlahKataKategori[$kategoriId]
                + $jumlahVocabulary;

            $probabilitas = $pembilang / $penyebut;

            $skor += log($probabilitas);
        }

        $hasil[$kategoriId] = [
            'kategori_id' => $kategoriId,
            'nama_kategori' => $kategori['nama'],
            'skor' => $skor
        ];
    }

    uasort($hasil, function ($a, $b) {
        return $b['skor'] <=> $a['skor'];
    });

    $prediksi = reset($hasil);

    return [
        'success' => true,
        'kategori_id' => $prediksi['kategori_id'],
        'nama_kategori' => $prediksi['nama_kategori'],
        'skor' => $prediksi['skor'],
        'hasil' => array_values($hasil),
        'jumlah_data_latih' => $totalDokumen,
        'jumlah_kata_unik' => $jumlahVocabulary
    ];
}
