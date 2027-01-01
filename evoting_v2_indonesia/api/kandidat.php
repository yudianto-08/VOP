<?php
require_once __DIR__ . '/../config.php';

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? 'daftar';

try {
    $c = ambilKoneksi();

    // Daftar kandidat (terbuka untuk pemilih yang sudah masuk atau admin/panitia)
    if ($aksi === 'daftar') {
        $jenis = $_GET['jenis'] ?? '';
        if (pemilihSudahMasuk() && !adminSudahMasuk()) {
            $jenis = $_SESSION['jenis_pemilihan'];
        }
        if ($jenis !== '' && in_array($jenis, ['osis', 'pesantren'], true)) {
            $st = $c->prepare("SELECT id, jenis_pemilihan, nomor_urut, nama_lengkap, kelas, visi, misi, foto FROM kandidat WHERE jenis_pemilihan=? ORDER BY nomor_urut ASC");
            $st->bind_param("s", $jenis);
            $st->execute();
            $hasil = $st->get_result();
        } else {
            wajibLoginAdminJSON();
            $hasil = $c->query("SELECT id, jenis_pemilihan, nomor_urut, nama_lengkap, kelas, visi, misi, foto FROM kandidat ORDER BY jenis_pemilihan ASC, nomor_urut ASC");
        }
        $data = [];
        while ($baris = $hasil->fetch_assoc()) {
            $baris['foto_url'] = !empty($baris['foto']) ? URL_FOTO_KANDIDAT . basename($baris['foto']) : '';
            $data[] = $baris;
        }
        kirimJSON(['berhasil' => true, 'data' => $data]);
    }

    // Semua aksi ubah data hanya untuk admin/panitia
    wajibLoginAdminJSON();
    wajibCSRFJSON();

    if ($aksi === 'tambah') {
        $jenis = trim($_POST['jenis_pemilihan'] ?? '');
        $nomor = (int)($_POST['nomor_urut'] ?? 0);
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $kelas = trim($_POST['kelas'] ?? '');
        $visi = trim($_POST['visi'] ?? '');
        $misi = trim($_POST['misi'] ?? '');

        if (!in_array($jenis, ['osis', 'pesantren'], true) || $nomor < 1 || $nama === '') {
            kirimJSON(['berhasil' => false, 'pesan' => 'Kategori, nomor urut (≥1), dan nama lengkap kandidat wajib diisi.']);
        }

        $cekNo = $c->prepare("SELECT id FROM kandidat WHERE jenis_pemilihan=? AND nomor_urut=?");
        $cekNo->bind_param("si", $jenis, $nomor);
        $cekNo->execute();
        if ($cekNo->get_result()->num_rows > 0) {
            kirimJSON(['berhasil' => false, 'pesan' => "Nomor urut $nomor sudah digunakan pada kategori " . strtoupper($jenis) . "."]);
        }

        $namaFoto = null;
        if (isset($_FILES['foto'])) {
            $unggah = simpanFotoKandidat($_FILES['foto']);
            if (!$unggah['ok']) {
                kirimJSON(['berhasil' => false, 'pesan' => $unggah['pesan']]);
            }
            $namaFoto = $unggah['nama_file'];
        }

        $st = $c->prepare("INSERT INTO kandidat (jenis_pemilihan, nomor_urut, nama_lengkap, kelas, visi, misi, foto) VALUES (?,?,?,?,?,?,?)");
        $st->bind_param("sisssss", $jenis, $nomor, $nama, $kelas, $visi, $misi, $namaFoto);
        if ($st->execute()) {
            catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'TAMBAH_KANDIDAT', "No.$nomor $nama ($jenis)");
            kirimJSON(['berhasil' => true, 'pesan' => "Kandidat No. $nomor ($nama) berhasil ditambahkan."]);
        }
        hapusFotoLama($namaFoto);
        kirimJSON(['berhasil' => false, 'pesan' => 'Gagal menyimpan kandidat: ' . $st->error]);
    }

    if ($aksi === 'ubah') {
        $id = (int)($_POST['id'] ?? 0);
        $jenis = trim($_POST['jenis_pemilihan'] ?? '');
        $nomor = (int)($_POST['nomor_urut'] ?? 0);
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $kelas = trim($_POST['kelas'] ?? '');
        $visi = trim($_POST['visi'] ?? '');
        $misi = trim($_POST['misi'] ?? '');
        $hapusFoto = ($_POST['hapus_foto'] ?? '0') === '1';

        if ($id < 1 || !in_array($jenis, ['osis', 'pesantren'], true) || $nomor < 1 || $nama === '') {
            kirimJSON(['berhasil' => false, 'pesan' => 'Data perubahan kandidat tidak lengkap atau tidak valid.']);
        }

        $lama = $c->prepare("SELECT foto FROM kandidat WHERE id=?");
        $lama->bind_param("i", $id);
        $lama->execute();
        $rowLama = $lama->get_result()->fetch_assoc();
        if (!$rowLama) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Data kandidat tidak ditemukan.']);
        }

        $cekNo = $c->prepare("SELECT id FROM kandidat WHERE jenis_pemilihan=? AND nomor_urut=? AND id<>?");
        $cekNo->bind_param("sii", $jenis, $nomor, $id);
        $cekNo->execute();
        if ($cekNo->get_result()->num_rows > 0) {
            kirimJSON(['berhasil' => false, 'pesan' => "Nomor urut $nomor sudah digunakan kandidat lain pada kategori " . strtoupper($jenis) . "."]);
        }

        $fotoBaru = $rowLama['foto'];
        if ($hapusFoto && $fotoBaru) {
            hapusFotoLama($fotoBaru);
            $fotoBaru = null;
        }
        if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $unggah = simpanFotoKandidat($_FILES['foto']);
            if (!$unggah['ok']) {
                kirimJSON(['berhasil' => false, 'pesan' => $unggah['pesan']]);
            }
            if ($rowLama['foto']) hapusFotoLama($rowLama['foto']);
            $fotoBaru = $unggah['nama_file'];
        }

        $st = $c->prepare("UPDATE kandidat SET jenis_pemilihan=?, nomor_urut=?, nama_lengkap=?, kelas=?, visi=?, misi=?, foto=? WHERE id=?");
        $st->bind_param("sisssssi", $jenis, $nomor, $nama, $kelas, $visi, $misi, $fotoBaru, $id);
        if ($st->execute()) {
            catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'UBAH_KANDIDAT', "Memperbarui kandidat ID $id ($nama)");
            kirimJSON(['berhasil' => true, 'pesan' => 'Data kandidat berhasil diperbarui.']);
        }
        kirimJSON(['berhasil' => false, 'pesan' => 'Gagal memperbarui kandidat.']);
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $cekSuara = $c->prepare("SELECT COUNT(*) AS jumlah FROM suara WHERE kandidat_id=?");
        $cekSuara->bind_param("i", $id);
        $cekSuara->execute();
        if ((int)$cekSuara->get_result()->fetch_assoc()['jumlah'] > 0) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Kandidat tidak dapat dihapus karena sudah memiliki suara masuk.']);
        }

        $lama = $c->prepare("SELECT nama_lengkap, foto FROM kandidat WHERE id=?");
        $lama->bind_param("i", $id);
        $lama->execute();
        $row = $lama->get_result()->fetch_assoc();
        if (!$row) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Kandidat tidak ditemukan.']);
        }

        $st = $c->prepare("DELETE FROM kandidat WHERE id=?");
        $st->bind_param("i", $id);
        $st->execute();
        hapusFotoLama($row['foto']);
        catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'HAPUS_KANDIDAT', "Menghapus kandidat {$row['nama_lengkap']}");
        kirimJSON(['berhasil' => true, 'pesan' => 'Kandidat dan foto terkait berhasil dihapus.']);
    }

    kirimJSON(['berhasil' => false, 'pesan' => 'Aksi tidak dikenal.']);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
