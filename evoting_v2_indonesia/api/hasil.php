<?php
require_once __DIR__ . '/../config.php';

$jenis = $_GET['jenis'] ?? 'osis';
if (!in_array($jenis, ['osis', 'pesantren'], true)) {
    kirimJSON(['berhasil' => false, 'pesan' => 'Kategori pemilihan tidak valid.']);
}

try {
    $c = ambilKoneksi();
    $hasilPublik = ambilPengaturan($c, 'hasil_publik', 'tidak') === 'ya';
    if (!adminSudahMasuk() && !$hasilPublik) {
        kirimJSON(['berhasil' => false, 'pesan' => 'Hasil perhitungan suara belum dibuka untuk publik oleh panitia.'], 403);
    }

    $view = $jenis === 'osis' ? 'v_hasil_osis' : 'v_hasil_pesantren';
    $r = $c->query("SELECT * FROM $view");
    $kandidat = [];
    $totalSuara = 0;
    while ($row = $r->fetch_assoc()) {
        $row['total_suara'] = (int)$row['total_suara'];
        $row['foto_url'] = !empty($row['foto']) ? URL_FOTO_KANDIDAT . basename($row['foto']) : '';
        $totalSuara += $row['total_suara'];
        $kandidat[] = $row;
    }
    foreach ($kandidat as &$item) {
        $item['persentase'] = $totalSuara > 0 ? round(($item['total_suara'] / $totalSuara) * 100, 2) : 0;
    }

    kirimJSON([
        'berhasil' => true,
        'jenis_pemilihan' => $jenis,
        'total_suara' => $totalSuara,
        'kandidat' => $kandidat,
        'waktu_sinkronisasi' => date('H:i:s'),
    ]);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
