<?php
$alamatLoopback = ['127.0.0.1', '::1'];
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $alamatLoopback, true)) {
    http_response_code(403);
    exit('Pemasangan basis data hanya dapat dilakukan dari komputer ini.');
}

require_once __DIR__ . '/config.php';

function buatConfigLokalJikaBelumAda(): void {
    $path = __DIR__ . '/config.local.php';
    if (is_file($path)) {
        return;
    }

    $kunci = base64_encode(random_bytes(32));
    $isi = "<?php\nreturn [\n"
        . "    'EVOTING_ENC_KEY' => base64_decode('" . $kunci . "', true),\n"
        . "];\n";
    $file = @fopen($path, 'x');
    if ($file === false) {
        if (is_file($path)) {
            return;
        }
        throw new RuntimeException('Tidak dapat membuat config.local.php. Periksa izin tulis folder aplikasi.');
    }
    @chmod($path, 0600);

    $tertulis = 0;
    try {
        while ($tertulis < strlen($isi)) {
            $jumlah = fwrite($file, substr($isi, $tertulis));
            if ($jumlah === false || $jumlah === 0) {
                throw new RuntimeException('Gagal menyimpan config.local.php secara lengkap.');
            }
            $tertulis += $jumlah;
        }
    } catch (Throwable $e) {
        fclose($file);
        @unlink($path);
        throw $e;
    }
    fclose($file);
}

$pesan = '';
$jenisPesan = 'info';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifikasiTokenCSRF((string)($_POST['token_csrf'] ?? ''))) {
        http_response_code(403);
        $pesan = 'Token keamanan tidak valid. Muat ulang halaman, lalu coba lagi.';
        $jenisPesan = 'error';
    } else {
        $koneksiSetup = null;
        try {
            if (!extension_loaded('mysqli')) {
                throw new RuntimeException('Ekstensi PHP mysqli belum aktif. Aktifkan mysqli di php.ini, lalu mulai ulang server PHP.');
            }
            if (!preg_match('/\A[A-Za-z0-9_]+\z/', DB_NAME)) {
                throw new RuntimeException('Nama basis data hanya boleh berisi huruf, angka, dan garis bawah.');
            }

            $koneksiSetup = new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
            $koneksiSetup->set_charset('utf8mb4');

            $cekTabel = $koneksiSetup->prepare(
                'SELECT COUNT(*) AS jumlah FROM information_schema.tables WHERE table_schema = ?'
            );
            $namaBasisData = DB_NAME;
            $cekTabel->bind_param('s', $namaBasisData);
            $cekTabel->execute();
            $cekTabel->bind_result($jumlahTabel);
            $cekTabel->fetch();
            $jumlahTabel = (int)$jumlahTabel;
            $cekTabel->close();

            if ($jumlahTabel > 0) {
                $pesan = 'Basis data sudah berisi tabel. Pemasangan dihentikan agar data yang ada tidak tertimpa.';
                $jenisPesan = 'error';
            } else {
                buatConfigLokalJikaBelumAda();
                $fileSQL = __DIR__ . '/database/evoting_osis_pesantren_bersih.sql';
                $sql = file_get_contents($fileSQL);
                if ($sql === false) {
                    throw new RuntimeException('Berkas SQL dasar tidak ditemukan atau tidak dapat dibaca.');
                }
                $sql = str_replace(
                    '`evoting_osis_pesantren`',
                    '`' . DB_NAME . '`',
                    $sql
                );

                if (!$koneksiSetup->multi_query($sql)) {
                    throw new RuntimeException('Gagal menjalankan pemasangan basis data: ' . $koneksiSetup->error);
                }
                do {
                    $hasil = $koneksiSetup->store_result();
                    if ($hasil instanceof mysqli_result) {
                        $hasil->free();
                    }
                } while ($koneksiSetup->more_results() && $koneksiSetup->next_result());

                if ($koneksiSetup->errno !== 0) {
                    throw new RuntimeException('Pemasangan basis data tidak selesai: ' . $koneksiSetup->error);
                }
                $pesan = 'Basis data VOP berhasil dipasang. Muat ulang halaman utama untuk mulai menggunakan aplikasi.';
                $jenisPesan = 'success';
            }
        } catch (Throwable $e) {
            error_log('Pemasangan VOP gagal: ' . $e->getMessage());
            $pesan = 'Pemasangan gagal: ' . $e->getMessage();
            $jenisPesan = 'error';
        } finally {
            if ($koneksiSetup instanceof mysqli) {
                $koneksiSetup->close();
            }
        }
    }
}

$tokenCSRF = buatTokenCSRF();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pemasangan VOP</title>
  <style>
    body { font: 16px/1.5 system-ui, sans-serif; max-width: 720px; margin: 8vh auto; padding: 0 20px; color: #172033; }
    main { padding: 28px; border: 1px solid #dbe3ee; border-radius: 12px; }
    button { padding: 12px 18px; border: 0; border-radius: 8px; background: #0f766e; color: white; font-weight: 700; cursor: pointer; }
    .pesan { margin: 20px 0; padding: 14px; border-radius: 8px; }
    .success { background: #dcfce7; color: #166534; }
    .error { background: #fee2e2; color: #991b1b; }
    .info { background: #e0f2fe; color: #075985; }
  </style>
</head>
<body>
  <main>
    <h1>Pemasangan Basis Data VOP</h1>
    <p>Gunakan halaman ini hanya pada komputer lokal dengan MySQL/MariaDB aktif. Pemasangan tidak akan menimpa basis data yang sudah memiliki tabel.</p>
    <?php if ($pesan !== ''): ?>
      <div class="pesan <?= bersihkan($jenisPesan) ?>" role="status"><?= bersihkan($pesan) ?></div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="token_csrf" value="<?= bersihkan($tokenCSRF) ?>">
      <button type="submit">Pasang Basis Data Bersih</button>
    </form>
    <p><a href="index.php">Kembali ke aplikasi VOP</a></p>
  </main>
</body>
</html>
