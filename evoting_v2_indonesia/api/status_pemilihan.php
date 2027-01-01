<?php
require_once __DIR__ . '/../config.php';
wajibLoginAdminJSON();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimJSON(['berhasil' => false, 'pesan' => 'Metode permintaan tidak diizinkan.'], 405);
}
wajibCSRFJSON();

$status = $_POST['status'] ?? '';
if (!in_array($status, ['dibuka', 'ditutup'], true)) {
    kirimJSON(['berhasil' => false, 'pesan' => 'Status pemilihan harus "dibuka" atau "ditutup".']);
}

try {
    $c = ambilKoneksi();
    simpanPengaturan($c, 'status_pemilihan', $status);
    $label = $status === 'dibuka' ? 'DIBUKA' : 'DITUTUP';
    catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'UBAH_STATUS_PEMILIHAN', "Pemilihan diubah menjadi $label");
    kirimJSON(['berhasil' => true, 'status' => $status, 'pesan' => "Status pemilihan berhasil $label."]);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
