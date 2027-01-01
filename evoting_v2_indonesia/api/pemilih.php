<?php
require_once __DIR__ . '/../config.php';
wajibLoginAdminJSON();

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? 'daftar';

try {
    $c = ambilKoneksi();

    if ($aksi === 'daftar') {
        $jenis = $_GET['jenis'] ?? '';
        $cari = trim($_GET['cari'] ?? '');
        $sql = "SELECT id, nis_nim, nama_lengkap, kelas, jenis_pemilihan, sudah_memilih, waktu_memilih, dibuat_pada FROM pemilih WHERE 1=1";
        $params = [];
        $types = '';

        if (in_array($jenis, ['osis', 'pesantren'], true)) {
            $sql .= " AND jenis_pemilihan=?";
            $params[] = $jenis;
            $types .= 's';
        }
        if ($cari !== '') {
            $sql .= " AND (nis_nim LIKE ? OR nama_lengkap LIKE ? OR kelas LIKE ?)";
            $like = "%$cari%";
            $params[] = $like; $params[] = $like; $params[] = $like;
            $types .= 'sss';
        }
        $sql .= " ORDER BY jenis_pemilihan ASC, kelas ASC, nama_lengkap ASC";

        $st = $c->prepare($sql);
        if ($types !== '') {
            $st->bind_param($types, ...$params);
        }
        $st->execute();
        $hasil = $st->get_result();
        $data = [];
        while ($row = $hasil->fetch_assoc()) $data[] = $row;
        kirimJSON(['berhasil' => true, 'data' => $data]);
    }

    wajibCSRFJSON();

    if ($aksi === 'tambah') {
        $nis = trim($_POST['nis_nim'] ?? '');
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $kelas = trim($_POST['kelas'] ?? '');
        $jenis = trim($_POST['jenis_pemilihan'] ?? '');
        $sandi = $_POST['kata_sandi'] ?? '';

        if (!validasiNIS($nis)) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Format NIS/NIM tidak valid (4–30 karakter huruf/angka/-/.).']);
        }
        if ($nama === '' || $kelas === '' || strlen($sandi) < 6) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Nama lengkap, kelas, dan kata sandi (min. 6 karakter) wajib diisi.']);
        }
        if (!in_array($jenis, ['osis', 'pesantren'], true)) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Kategori pemilihan harus OSIS atau Pesantren.']);
        }

        $cek = $c->prepare("SELECT id FROM pemilih WHERE nis_nim=?");
        $cek->bind_param("s", $nis);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            kirimJSON(['berhasil' => false, 'pesan' => "NIS/NIM $nis sudah terdaftar."]);
        }

        $hash = password_hash($sandi, PASSWORD_BCRYPT);
        $st = $c->prepare("INSERT INTO pemilih (nis_nim, nama_lengkap, kelas, jenis_pemilihan, kata_sandi) VALUES (?,?,?,?,?)");
        $st->bind_param("sssss", $nis, $nama, $kelas, $jenis, $hash);
        if ($st->execute()) {
            catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'TAMBAH_PEMILIH', "Menambah pemilih $nis - $nama ($jenis)");
            kirimJSON(['berhasil' => true, 'pesan' => "Pemilih $nama berhasil ditambahkan."]);
        }
        kirimJSON(['berhasil' => false, 'pesan' => 'Gagal menyimpan data pemilih.']);
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $c->prepare("DELETE FROM pemilih WHERE id=? AND sudah_memilih=0");
        $st->bind_param("i", $id);
        $st->execute();
        if ($st->affected_rows > 0) {
            catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'HAPUS_PEMILIH', "Menghapus pemilih ID $id");
            kirimJSON(['berhasil' => true, 'pesan' => 'Data pemilih berhasil dihapus.']);
        }
        kirimJSON(['berhasil' => false, 'pesan' => 'Pemilih tidak ditemukan atau sudah menggunakan hak suaranya.']);
    }

    if ($aksi === 'hapus_semua_belum_memilih') {
        wajibAdminUtamaJSON();
        $c->query("DELETE FROM pemilih WHERE sudah_memilih=0");
        $jml = $c->affected_rows;
        catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'HAPUS_MASSAL_PEMILIH', "Menghapus $jml pemilih yang belum memilih");
        kirimJSON(['berhasil' => true, 'pesan' => "$jml data pemilih yang belum memilih telah dibersihkan."]);
    }

    kirimJSON(['berhasil' => false, 'pesan' => 'Aksi tidak dikenal.']);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
