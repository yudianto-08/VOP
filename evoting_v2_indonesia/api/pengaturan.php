<?php
require_once __DIR__ . '/../config.php';
wajibLoginAdminJSON();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $c = ambilKoneksi();
        kirimJSON(['berhasil' => true, 'data' => ambilSemuaPengaturan($c)]);
    } catch (Exception $e) {
        kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimJSON(['berhasil' => false, 'pesan' => 'Metode permintaan tidak diizinkan.'], 405);
}
wajibCSRFJSON();

try {
    $c = ambilKoneksi();
    $kunciDiizinkan = [
        'nama_instansi',
        'nama_pemilihan',
        'tahun_pelajaran',
        'nama_kepala',
        'npsn',
        'alamat',
        'telepon',
        'hasil_publik',
        'jadwal_selesai',
    ];
    $diperbarui = 0;
    foreach ($kunciDiizinkan as $k) {
        if (isset($_POST[$k])) {
            $nilai = trim($_POST[$k]);
            if ($k === 'hasil_publik') {
                $nilai = $nilai === 'ya' ? 'ya' : 'tidak';
            }
            if (simpanPengaturan($c, $k, $nilai)) {
                $diperbarui++;
            }
        }
    }
    catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'UBAH_PENGATURAN', "Memperbarui $diperbarui item pengaturan");
    kirimJSON(['berhasil' => true, 'pesan' => "Berhasil menyimpan $diperbarui pengaturan instansi & pemilihan."]);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
