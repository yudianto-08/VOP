<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimJSON(['berhasil' => false, 'pesan' => 'Metode permintaan tidak diizinkan.'], 405);
}
wajibCSRFJSON();

if (!pemilihSudahMasuk()) {
    kirimJSON(['berhasil' => false, 'pesan' => 'Sesi pemilih tidak valid. Silakan masuk kembali.'], 401);
}

$kandidatId = filter_var($_POST['kandidat_id'] ?? 0, FILTER_VALIDATE_INT);
if (!$kandidatId) {
    kirimJSON(['berhasil' => false, 'pesan' => 'Pilihan kandidat tidak valid.']);
}

$pemilihId = (int)$_SESSION['pemilih_id'];
$jenis = $_SESSION['jenis_pemilihan'];

try {
    $c = ambilKoneksi();
    if (!pemilihanSedangBuka($c)) {
        kirimJSON(['berhasil' => false, 'pesan' => 'Pemilihan sudah ditutup. Suara tidak dapat dicatat.']);
    }

    $cek = $c->prepare("SELECT sudah_memilih FROM pemilih WHERE id=?");
    $cek->bind_param("i", $pemilihId);
    $cek->execute();
    $pemilih = $cek->get_result()->fetch_assoc();
    if (!$pemilih || (int)$pemilih['sudah_memilih'] === 1) {
        kirimJSON(['berhasil' => false, 'pesan' => 'Hak suara Anda sudah tercatat sebelumnya.']);
    }

    $cekKand = $c->prepare("SELECT id, nomor_urut, nama_lengkap FROM kandidat WHERE id=? AND jenis_pemilihan=?");
    $cekKand->bind_param("is", $kandidatId, $jenis);
    $cekKand->execute();
    $kand = $cekKand->get_result()->fetch_assoc();
    if (!$kand) {
        kirimJSON(['berhasil' => false, 'pesan' => 'Kandidat tidak ditemukan pada kategori pemilihan ini.']);
    }

    $waktuSekarang = date('Y-m-d H:i:s');
    $terenkripsi = enkripsiSuara("$kandidatId|$pemilihId|$jenis|$waktuSekarang");
    $kodeBukti = buatKodeVerifikasiSuara($pemilihId, $kandidatId, $waktuSekarang);

    $c->begin_transaction();
    try {
        $ins = $c->prepare("INSERT INTO suara (pemilih_id, kandidat_id, jenis_pemilihan, suara_terenkripsi, kode_verifikasi) VALUES (?,?,?,?,?)");
        $ins->bind_param("iisss", $pemilihId, $kandidatId, $jenis, $terenkripsi, $kodeBukti);
        $ins->execute();

        $upd = $c->prepare("UPDATE pemilih SET sudah_memilih=1, waktu_memilih=NOW() WHERE id=?");
        $upd->bind_param("i", $pemilihId);
        $upd->execute();

        hapusTokenPemilih($c, $pemilihId);
        // Demi menjaga asas RAHASIA, log audit tidak mencantumkan nama/ID kandidat pilihan pemilih
        catatAudit($c, $pemilihId, 'pemilih', 'KIRIM_SUARA', "Hak suara kategori {$jenis} berhasil tercatat (Bukti: {$kodeBukti})");
        $c->commit();

        unset($_SESSION['pemilih_id'], $_SESSION['pemilih_token'], $_SESSION['pemilih_nis'], $_SESSION['pemilih_nama'], $_SESSION['pemilih_kelas'], $_SESSION['jenis_pemilihan']);

        kirimJSON([
            'berhasil' => true,
            'pesan' => 'Terima kasih! Suara Anda berhasil dicatat dan dienkripsi secara rahasia.',
            'kode_verifikasi' => $kodeBukti,
            'waktu' => $waktuSekarang,
            'jenis_pemilihan' => $jenis,
        ]);
    } catch (Exception $e) {
        $c->rollback();
        throw $e;
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => 'Terjadi kesalahan saat menyimpan suara.'], 500);
}
?>
