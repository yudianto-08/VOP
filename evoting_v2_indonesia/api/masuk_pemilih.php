<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../rate_limit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimJSON(['berhasil' => false, 'pesan' => 'Metode permintaan tidak diizinkan.'], 405);
}
wajibCSRFJSON();

$nis = trim($_POST['nis_nim'] ?? '');
$kataSandi = $_POST['kata_sandi'] ?? '';
$jenis = $_POST['jenis_pemilihan'] ?? 'osis';
$ip = $_SERVER['REMOTE_ADDR'] ?? 'tidak diketahui';

if ($nis === '' || $kataSandi === '') {
    kirimJSON(['berhasil' => false, 'pesan' => 'NIS/NIM dan kata sandi wajib diisi.']);
}
if (!validasiNIS($nis)) {
    kirimJSON(['berhasil' => false, 'pesan' => 'Format NIS/NIM tidak valid (4–30 karakter huruf/angka/-/.).']);
}
if (!in_array($jenis, ['osis', 'pesantren'], true)) {
    kirimJSON(['berhasil' => false, 'pesan' => 'Jenis pemilihan tidak valid.']);
}

try {
    $c = ambilKoneksi();
    if (!pemilihanSedangBuka($c)) {
        kirimJSON(['berhasil' => false, 'pesan' => 'Pemilihan sedang ditutup oleh panitia.']);
    }

    $cekBatas = cekBatasLogin($c, $nis, $ip);
    if ($cekBatas['terkunci']) {
        kirimJSON(['berhasil' => false, 'pesan' => 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . formatSisaWaktu($cekBatas['sisa_detik']) . '.']);
    }

    $st = $c->prepare("SELECT id, nis_nim, nama_lengkap, kelas, jenis_pemilihan, kata_sandi, sudah_memilih FROM pemilih WHERE nis_nim=? AND jenis_pemilihan=?");
    $st->bind_param("ss", $nis, $jenis);
    $st->execute();
    $hasil = $st->get_result();

    if ($hasil->num_rows === 0) {
        catatPercobaanLogin($c, $nis, $ip, false);
        kirimJSON(['berhasil' => false, 'pesan' => 'Data pemilih tidak ditemukan pada kategori yang dipilih.']);
    }

    $pemilih = $hasil->fetch_assoc();
    if (!password_verify($kataSandi, $pemilih['kata_sandi'])) {
        catatPercobaanLogin($c, $nis, $ip, false);
        kirimJSON(['berhasil' => false, 'pesan' => 'Kata sandi pemilih salah.']);
    }

    if ((int)$pemilih['sudah_memilih'] === 1) {
        catatPercobaanLogin($c, $nis, $ip, false);
        kirimJSON(['berhasil' => false, 'pesan' => 'Hak suara Anda sudah digunakan sebelumnya.']);
    }

    resetPercobaanLogin($c, $nis, $ip);
    session_regenerate_id(true);
    $token = buatTokenAcak();
    simpanTokenPemilih($c, (int)$pemilih['id'], $token);

    // Pastikan sesi admin dibersihkan agar tidak bertabrakan
    unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_nama'], $_SESSION['admin_peran']);

    $_SESSION['pemilih_id'] = (int)$pemilih['id'];
    $_SESSION['pemilih_token'] = $token;
    $_SESSION['pemilih_nis'] = $pemilih['nis_nim'];
    $_SESSION['pemilih_nama'] = $pemilih['nama_lengkap'];
    $_SESSION['pemilih_kelas'] = $pemilih['kelas'];
    $_SESSION['jenis_pemilihan'] = $pemilih['jenis_pemilihan'];

    catatAudit($c, (int)$pemilih['id'], 'pemilih', 'LOGIN_PEMILIH', "Pemilih NIS {$nis} masuk ke bilik suara");
    kirimJSON([
        'berhasil' => true,
        'pesan' => 'Selamat datang di Bilik Suara Digital.',
        'pemilih' => [
            'id' => (int)$pemilih['id'],
            'nis_nim' => $pemilih['nis_nim'],
            'nama_lengkap' => $pemilih['nama_lengkap'],
            'kelas' => $pemilih['kelas'],
            'jenis_pemilihan' => $pemilih['jenis_pemilihan'],
        ],
    ]);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
