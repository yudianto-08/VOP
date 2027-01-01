<?php
require_once __DIR__ . '/../config.php';
wajibLoginAdminJSON();

try {
    $c = ambilKoneksi();
    $cari = trim($_GET['cari'] ?? '');
    if ($cari !== '') {
        $like = "%$cari%";
        $st = $c->prepare("SELECT id, pengguna_id, peran, aksi, keterangan, alamat_ip, dibuat_pada FROM log_audit WHERE aksi LIKE ? OR keterangan LIKE ? OR peran LIKE ? ORDER BY dibuat_pada DESC LIMIT 250");
        $st->bind_param("sss", $like, $like, $like);
        $st->execute();
        $hasil = $st->get_result();
    } else {
        $hasil = $c->query("SELECT id, pengguna_id, peran, aksi, keterangan, alamat_ip, dibuat_pada FROM log_audit ORDER BY dibuat_pada DESC LIMIT 250");
    }
    $data = [];
    while ($baris = $hasil->fetch_assoc()) $data[] = $baris;
    kirimJSON(['berhasil' => true, 'data' => $data]);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
