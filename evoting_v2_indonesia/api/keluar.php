<?php
require_once __DIR__ . '/../config.php';

try {
    $c = ambilKoneksi();
    if (adminSudahMasuk()) {
        catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'LOGOUT_ADMIN', 'Keluar dari panel panitia');
    } elseif (pemilihSudahMasuk()) {
        hapusTokenPemilih($c, (int)$_SESSION['pemilih_id']);
        catatAudit($c, (int)$_SESSION['pemilih_id'], 'pemilih', 'LOGOUT_PEMILIH', 'Keluar dari bilik suara');
    }
} catch (Exception $e) {
    // Abaikan kesalahan koneksi saat keluar
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$tokenBaru = buatTokenCSRF();
kirimJSON(['berhasil' => true, 'pesan' => 'Anda telah keluar dari sistem.', 'token_csrf' => $tokenBaru]);
?>
