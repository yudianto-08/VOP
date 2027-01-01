<?php
/**
 * API Verifikasi Bukti Suara Anonim (Transparansi tanpa Membocorkan Pilihan)
 */
require_once __DIR__ . '/../config.php';

$kode = strtoupper(trim($_GET['kode'] ?? $_POST['kode'] ?? ''));
if (!preg_match('/^[A-F0-9]{16}$/', $kode)) {
    kirimJSON(['berhasil' => false, 'pesan' => 'Format kode bukti harus 16 karakter heksadesimal (0-9, A-F).']);
}

try {
    $c = ambilKoneksi();
    $st = $c->prepare("SELECT jenis_pemilihan, waktu_memilih FROM suara WHERE kode_verifikasi=?");
    $st->bind_param("s", $kode);
    $st->execute();
    $hasil = $st->get_result()->fetch_assoc();

    if (!$hasil) {
        kirimJSON(['berhasil' => false, 'pesan' => 'Kode bukti tidak ditemukan di kotak suara digital.']);
    }
    kirimJSON([
        'berhasil' => true,
        'pesan' => 'Terverifikasi! Suara dengan kode bukti tersebut tercatat sah dan terenkripsi di dalam kotak suara digital.',
        'jenis_pemilihan' => strtoupper($hasil['jenis_pemilihan']),
        'waktu_memilih' => $hasil['waktu_memilih'],
    ]);
} catch (Exception $e) {
    kirimJSON(['berhasil' => false, 'pesan' => 'Gagal memverifikasi kode bukti.'], 500);
}
?>
