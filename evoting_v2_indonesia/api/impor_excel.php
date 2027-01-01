<?php
/**
 * API Impor Lembar Kerja Excel (.xlsx / .csv) Pemilih Tervalidasi
 * Mode:
 *   - pratinjau: Membaca & memvalidasi setiap baris tanpa menyimpan ke DB
 *   - simpan:    Menyimpan baris valid yang telah terverifikasi secara transaksional
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../xlsx_helper.php';
wajibLoginAdminJSON();
wajibCSRFJSON();

$mode = $_POST['mode'] ?? 'pratinjau';

try {
    $c = ambilKoneksi();

    if ($mode === 'pratinjau') {
        if (!isset($_FILES['berkas_excel']) || $_FILES['berkas_excel']['error'] !== UPLOAD_ERR_OK) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Pilih berkas Excel (.xlsx) atau CSV (.csv) terlebih dahulu.']);
        }
        $ukuran = (int)$_FILES['berkas_excel']['size'];
        if ($ukuran > 5 * 1024 * 1024) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Ukuran berkas maksimal 5 MB.']);
        }

        $baris = bacaBerkasTabel($_FILES['berkas_excel']['tmp_name'], $_FILES['berkas_excel']['name']);
        if (count($baris) < 2) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Berkas kosong atau hanya berisi baris judul. Minimal harus ada 1 baris data pemilih.']);
        }

        // Validasi header (fleksibel huruf besar/kecil)
        $header = array_map(fn($h) => strtolower(trim(str_replace([' ', '-'], '_', $h))), $baris[0]);
        $petaKolom = [];
        foreach ($header as $idx => $namaKol) {
            if (in_array($namaKol, ['nis_nim', 'nis', 'nim', 'id_pemilih'], true)) $petaKolom['nis'] = $idx;
            elseif (in_array($namaKol, ['nama_lengkap', 'nama', 'nama_pemilih'], true)) $petaKolom['nama'] = $idx;
            elseif (in_array($namaKol, ['kelas', 'rombel', 'asrama'], true)) $petaKolom['kelas'] = $idx;
            elseif (in_array($namaKol, ['jenis_pemilihan', 'jenis', 'kategori'], true)) $petaKolom['jenis'] = $idx;
            elseif (in_array($namaKol, ['kata_sandi', 'password', 'sandi'], true)) $petaKolom['sandi'] = $idx;
        }
        if (count($petaKolom) < 5) {
            kirimJSON([
                'berhasil' => false,
                'pesan' => 'Header kolom tidak sesuai template. Pastikan kolom berisi: nis_nim, nama_lengkap, kelas, jenis_pemilihan, kata_sandi.',
            ]);
        }

        // Ambil daftar NIS yang sudah ada di basis data
        $nisAda = [];
        $q = $c->query("SELECT nis_nim FROM pemilih");
        while ($r = $q->fetch_assoc()) $nisAda[strtolower($r['nis_nim'])] = true;

        $nisDalamBerkas = [];
        $hasilValidasi = [];
        $jumlahValid = 0;
        $jumlahDuplikat = 0;
        $jumlahError = 0;

        for ($i = 1; $i < count($baris); $i++) {
            $row = $baris[$i];
            $nis = trim($row[$petaKolom['nis']] ?? '');
            $nama = trim($row[$petaKolom['nama']] ?? '');
            $kelas = trim($row[$petaKolom['kelas']] ?? '');
            $jenis = strtolower(trim($row[$petaKolom['jenis']] ?? ''));
            $sandi = trim($row[$petaKolom['sandi']] ?? '');

            $alasan = [];
            if (!validasiNIS($nis)) $alasan[] = 'NIS/NIM tidak valid (4–30 karakter)';
            if ($nama === '') $alasan[] = 'Nama lengkap kosong';
            if ($kelas === '') $alasan[] = 'Kelas kosong';
            if (!in_array($jenis, ['osis', 'pesantren'], true)) $alasan[] = 'Kategori harus osis atau pesantren';
            if (strlen($sandi) < 6) $alasan[] = 'Kata sandi minimal 6 karakter';

            $status = 'valid';
            if (!empty($alasan)) {
                $status = 'error';
                $jumlahError++;
            } elseif (isset($nisAda[strtolower($nis)])) {
                $status = 'duplikat';
                $alasan[] = 'NIS/NIM sudah terdaftar di basis data';
                $jumlahDuplikat++;
            } elseif (isset($nisDalamBerkas[strtolower($nis)])) {
                $status = 'duplikat';
                $alasan[] = 'NIS/NIM duplikat di dalam berkas Excel';
                $jumlahDuplikat++;
            } else {
                $nisDalamBerkas[strtolower($nis)] = true;
                $jumlahValid++;
            }

            $hasilValidasi[] = [
                'baris' => $i + 1,
                'nis_nim' => $nis,
                'nama_lengkap' => $nama,
                'kelas' => $kelas,
                'jenis_pemilihan' => $jenis,
                'kata_sandi' => $sandi,
                'status' => $status,
                'keterangan' => empty($alasan) ? 'Siap diimpor' : implode('; ', $alasan),
            ];
        }

        // Simpan data valid sementara di sesi untuk keamanan saat konfirmasi simpan
        $_SESSION['impor_pemilih_sementara'] = array_values(array_filter($hasilValidasi, fn($x) => $x['status'] === 'valid'));

        // Masking kata sandi pada respons pratinjau untuk keamanan layar
        $tampilan = array_map(function ($item) {
            $item['kata_sandi'] = str_repeat('•', min(8, strlen($item['kata_sandi'])));
            return $item;
        }, $hasilValidasi);

        kirimJSON([
            'berhasil' => true,
            'ringkasan' => [
                'total' => count($hasilValidasi),
                'valid' => $jumlahValid,
                'duplikat' => $jumlahDuplikat,
                'error' => $jumlahError,
            ],
            'data' => $tampilan,
        ]);
    }

    if ($mode === 'simpan') {
        $dataSiap = $_SESSION['impor_pemilih_sementara'] ?? [];
        if (empty($dataSiap)) {
            kirimJSON(['berhasil' => false, 'pesan' => 'Tidak ada data valid untuk disimpan. Unggah dan validasi berkas Excel terlebih dahulu.']);
        }

        $c->begin_transaction();
        $berhasilSimpan = 0;
        $st = $c->prepare("INSERT IGNORE INTO pemilih (nis_nim, nama_lengkap, kelas, jenis_pemilihan, kata_sandi) VALUES (?,?,?,?,?)");
        foreach ($dataSiap as $item) {
            $hash = password_hash($item['kata_sandi'], PASSWORD_BCRYPT);
            $st->bind_param("sssss", $item['nis_nim'], $item['nama_lengkap'], $item['kelas'], $item['jenis_pemilihan'], $hash);
            $st->execute();
            if ($st->affected_rows > 0) {
                $berhasilSimpan++;
            }
        }
        $c->commit();
        unset($_SESSION['impor_pemilih_sementara']);

        catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'IMPOR_EXCEL_PEMILIH', "Berhasil mengimpor $berhasilSimpan pemilih tervalidasi");
        kirimJSON([
            'berhasil' => true,
            'pesan' => "Berhasil mengimpor $berhasilSimpan data pemilih tervalidasi ke dalam basis data.",
            'jumlah' => $berhasilSimpan,
        ]);
    }

    kirimJSON(['berhasil' => false, 'pesan' => 'Mode impor tidak dikenal.']);
} catch (Exception $e) {
    error_log($e->getMessage());
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
