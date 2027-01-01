<?php
require_once __DIR__ . '/../config.php';

try {
    $c = ambilKoneksi();
    $pengaturan = ambilSemuaPengaturan($c);
    $dibuka = pemilihanSedangBuka($c);
    $pengaturan['status_pemilihan'] = $dibuka ? 'dibuka' : 'ditutup';

    $peran = 'tamu';
    $pengguna = null;
    if (adminSudahMasuk()) {
        $peran = $_SESSION['admin_peran'];
        $pengguna = [
            'id' => (int)$_SESSION['admin_id'],
            'nama_lengkap' => $_SESSION['admin_nama'],
            'nama_pengguna' => $_SESSION['admin_username'],
            'peran' => $_SESSION['admin_peran'],
        ];
    } elseif (pemilihSudahMasuk()) {
        $peran = 'pemilih';
        $pengguna = [
            'id' => (int)$_SESSION['pemilih_id'],
            'nis_nim' => $_SESSION['pemilih_nis'] ?? '',
            'nama_lengkap' => $_SESSION['pemilih_nama'] ?? '',
            'kelas' => $_SESSION['pemilih_kelas'] ?? '',
            'jenis_pemilihan' => $_SESSION['jenis_pemilihan'],
        ];
    }

    kirimJSON([
        'berhasil' => true,
        'waktu_server' => date('Y-m-d H:i:s'),
        'token_csrf' => buatTokenCSRF(),
        'peran' => $peran,
        'pengguna' => $pengguna,
        'pengaturan' => $pengaturan,
        'voting_dibuka' => $dibuka,
    ]);
} catch (Exception $e) {
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
