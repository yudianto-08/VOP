<?php
/**
 * API Kelola Akun Administrator & Panitia (Hanya Admin Utama)
 */
require_once __DIR__ . '/../config.php';
wajibAdminUtamaJSON();

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? 'daftar';

try {
    $c = ambilKoneksi();

    if ($aksi === 'daftar') {
        $hasil = $c->query("SELECT id, nama_lengkap, nama_pengguna, peran, dibuat_pada FROM pengguna ORDER BY peran ASC, nama_lengkap ASC");
        $data = [];
        while ($row = $hasil->fetch_assoc()) $data[] = $row;
        kirimJSON(['berhasil' => true, 'data' => $data]);
    }

    wajibCSRFJSON();

    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['nama_pengguna'] ?? '');
        $peran = $_POST['peran'] ?? 'panitia';
        $sandi = $_POST['kata_sandi'] ?? '';

        if ($nama === '' || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username) || strlen($sandi) < 6) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Nama lengkap, nama pengguna (3–50 karakter tanpa spasi), dan kata sandi (min. 6 karakter) wajib valid.']);
        }
        if (!in_array($peran, ['admin', 'panitia'], true)) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Peran tidak valid.']);
        }

        $cek = $c->prepare("SELECT id FROM pengguna WHERE nama_pengguna=?");
        $cek->bind_param("s", $username);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            kirimJSON(['berhasil' => false, 'pesan' => "Nama pengguna '$username' sudah digunakan."]);
        }

        $hash = password_hash($sandi, PASSWORD_BCRYPT);
        $st = $c->prepare("INSERT INTO pengguna (nama_lengkap, nama_pengguna, kata_sandi, peran) VALUES (?,?,?,?)");
        $st->bind_param("ssss", $nama, $username, $hash, $peran);
        if ($st->execute()) {
            catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'TAMBAH_PANITIA', "Menambah akun $username ($peran)");
            kirimJSON(['berhasil' => true, 'pesan' => "Akun '$username' berhasil ditambahkan."]);
        }
        kirimJSON(['berhasil' => false, 'pesan' => 'Gagal menambah akun panitia.']);
    }

    if ($aksi === 'ganti_sandi') {
        $id = (int)($_POST['id'] ?? 0);
        $sandiBaru = $_POST['kata_sandi'] ?? '';
        if ($id < 1 || strlen($sandiBaru) < 6) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Kata sandi baru minimal 6 karakter.']);
        }
        $hash = password_hash($sandiBaru, PASSWORD_BCRYPT);
        $st = $c->prepare("UPDATE pengguna SET kata_sandi=? WHERE id=?");
        $st->bind_param("si", $hash, $id);
        $st->execute();
        catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'GANTI_SANDI_PANITIA', "Mengganti kata sandi pengguna ID $id");
        kirimJSON(['berhasil' => true, 'pesan' => 'Kata sandi berhasil diperbarui.']);
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['admin_id']) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.']);
        }
        $st = $c->prepare("DELETE FROM pengguna WHERE id=?");
        $st->bind_param("i", $id);
        $st->execute();
        if ($st->affected_rows > 0) {
            catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'HAPUS_PANITIA', "Menghapus akun pengguna ID $id");
            kirimJSON(['berhasil' => true, 'pesan' => 'Akun berhasil dihapus.']);
        }
        kirimJSON(['berhasil' => false, 'pesan' => 'Akun tidak ditemukan.']);
    }

    kirimJSON(['berhasil' => false, 'pesan' => 'Aksi tidak dikenal.']);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
