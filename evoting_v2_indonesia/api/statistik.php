<?php
require_once __DIR__ . '/../config.php';
wajibLoginAdminJSON();

try {
    $c = ambilKoneksi();
    $totalPemilih = (int)$c->query("SELECT COUNT(*) AS c FROM pemilih")->fetch_assoc()['c'];
    $sudahMemilih = (int)$c->query("SELECT COUNT(*) AS c FROM pemilih WHERE sudah_memilih=1")->fetch_assoc()['c'];
    $belumMemilih = max(0, $totalPemilih - $sudahMemilih);
    $totalKandidat = (int)$c->query("SELECT COUNT(*) AS c FROM kandidat")->fetch_assoc()['c'];
    $totalSuara = (int)$c->query("SELECT COUNT(*) AS c FROM suara")->fetch_assoc()['c'];

    $osisTotal = (int)$c->query("SELECT COUNT(*) AS c FROM pemilih WHERE jenis_pemilihan='osis'")->fetch_assoc()['c'];
    $osisSudah = (int)$c->query("SELECT COUNT(*) AS c FROM pemilih WHERE jenis_pemilihan='osis' AND sudah_memilih=1")->fetch_assoc()['c'];
    $pesTotal = (int)$c->query("SELECT COUNT(*) AS c FROM pemilih WHERE jenis_pemilihan='pesantren'")->fetch_assoc()['c'];
    $pesSudah = (int)$c->query("SELECT COUNT(*) AS c FROM pemilih WHERE jenis_pemilihan='pesantren' AND sudah_memilih=1")->fetch_assoc()['c'];

    $partisipasi = $totalPemilih > 0 ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0;
    $dibuka = pemilihanSedangBuka($c);

    kirimJSON([
        'berhasil' => true,
        'total_pemilih' => $totalPemilih,
        'sudah_memilih' => $sudahMemilih,
        'belum_memilih' => $belumMemilih,
        'total_kandidat' => $totalKandidat,
        'total_suara' => $totalSuara,
        'partisipasi' => $partisipasi,
        'status_pemilihan' => $dibuka ? 'dibuka' : 'ditutup',
        'osis' => [
            'pemilih' => $osisTotal,
            'sudah' => $osisSudah,
            'persen' => $osisTotal > 0 ? round(($osisSudah / $osisTotal) * 100, 1) : 0,
        ],
        'pesantren' => [
            'pemilih' => $pesTotal,
            'sudah' => $pesSudah,
            'persen' => $pesTotal > 0 ? round(($pesSudah / $pesTotal) * 100, 1) : 0,
        ],
        'waktu_sinkronisasi' => date('H:i:s'),
    ]);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
