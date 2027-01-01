<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../rate_limit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimJSON(['berhasil' => false, 'pesan' => 'Metode permintaan tidak diizinkan.'], 405);
}
wajibCSRFJSON();

$namaPengguna = trim($_POST['nama_pengguna'] ?? '');
$kataSandi = $_POST['kata_sandi'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? 'tidak diketahui';

if ($namaPengguna === '' || $kataSandi === '') {
    kirimJSON(['berhasil' => false, 'pesan' => 'Nama pengguna dan kata sandi wajib diisi.']);
}

try {
    $c = ambilKoneksi();
    $cekBatas = cekBatasLogin($c, $namaPengguna, $ip);
    if ($cekBatas['terkunci']) {
        kirimJSON(['berhasil' => false, 'pesan' => 'Akun terkunci sementara. Coba lagi dalam ' . formatSisaWaktu($cekBatas['sisa_detik']) . '.']);
    }

    $st = $c->prepare("SELECT id, nama_lengkap, nama_pengguna, kata_sandi, peran FROM pengguna WHERE nama_pengguna=?");
    $st->bind_param("s", $namaPengguna);
    $st->execute();
    $hasil = $st->get_result();

    if ($hasil->num_rows === 0) {
        catatPercobaanLogin($c, $namaPengguna, $ip, false);
        kirimJSON(['berhasil' => false, 'pesan' => 'Nama pengguna tidak ditemukan.']);
    }

    $usr = $hasil->fetch_assoc();
    if (!password_verify($kataSandi, $usr['kata_sandi'])) {
        catatPercobaanLogin($c, $namaPengguna, $ip, false);
        kirimJSON(['berhasil' => false, 'pesan' => 'Kata sandi yang Anda masukkan salah.']);
    }

    resetPercobaanLogin($c, $namaPengguna, $ip);
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$usr['id'];
    $_SESSION['admin_username'] = $usr['nama_pengguna'];
    $_SESSION['admin_nama'] = $usr['nama_lengkap'];
    $_SESSION['admin_peran'] = $usr['peran'];

    // Hapus sesi pemilih jika ada agar peran tidak bertabrakan
    unset($_SESSION['pemilih_id'], $_SESSION['pemilih_token'], $_SESSION['jenis_pemilihan'], $_SESSION['pemilih_nama'], $_SESSION['pemilih_kelas']);

    catatAudit($c, (int)$usr['id'], $usr['peran'], 'LOGIN_ADMIN', "Masuk oleh {$usr['nama_pengguna']} ({$usr['peran']}) dari $ip");
    kirimJSON([
        'berhasil' => true,
        'pesan' => 'Berhasil masuk sebagai ' . $usr['nama_lengkap'] . '.',
        'pengguna' => [
            'id' => (int)$usr['id'],
            'nama_lengkap' => $usr['nama_lengkap'],
            'nama_pengguna' => $usr['nama_pengguna'],
            'peran' => $usr['peran'],
        ],
    ]);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
