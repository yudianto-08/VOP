<?php
/**
 * Konfigurasi Utama Aplikasi E-Voting OSIS & Pesantren Terpadu (v2.0)
 * Semua pengaturan, fungsi keamanan, enkripsi, dan helper dalam Bahasa Indonesia.
 */

// ---------------------------------------------------------------------
// 1. Konfigurasi Basis Data
// ---------------------------------------------------------------------
$configLokal = [];
$fileConfigLokal = __DIR__ . '/config.local.php';
if (is_file($fileConfigLokal)) {
    $nilaiConfigLokal = require $fileConfigLokal;
    if (!is_array($nilaiConfigLokal)) {
        throw new RuntimeException('config.local.php harus mengembalikan array konfigurasi.');
    }
    $configLokal = $nilaiConfigLokal;
}

$ambilConfig = static function (string $nama, string $bawaan) use ($configLokal): string {
    $nilaiEnv = getenv($nama);
    if ($nilaiEnv !== false && $nilaiEnv !== '') {
        return $nilaiEnv;
    }
    $nilai = $configLokal[$nama] ?? $bawaan;
    if (!is_string($nilai) && !is_numeric($nilai)) {
        throw new RuntimeException("Nilai konfigurasi $nama harus berupa teks atau angka.");
    }
    return (string)$nilai;
};

define('DB_HOST', $ambilConfig('EVOTING_DB_HOST', '127.0.0.1'));
define('DB_USER', $ambilConfig('EVOTING_DB_USER', 'root'));
define('DB_PASS', $ambilConfig('EVOTING_DB_PASS', ''));
define('DB_NAME', $ambilConfig('EVOTING_DB_NAME', 'evoting_osis_pesantren'));
define('DB_PORT', (int)$ambilConfig('EVOTING_DB_PORT', '3306'));

// ---------------------------------------------------------------------
// 2. Konfigurasi Keamanan & Enkripsi
// ---------------------------------------------------------------------
// Kunci enkripsi AES-256-CBC (disarankan mengganti melalui variabel lingkungan di produksi)
define('KUNCI_ENKRIPSI', $ambilConfig('EVOTING_ENC_KEY', hash('sha256', 'kunci_rahasia_evoting_osis_pesantren_2026_v2', true)));
define('MASA_AKTIF_TOKEN_JAM', 24);
define('DIREKTORI_FOTO_KANDIDAT', __DIR__ . '/uploads/kandidat/');
define('URL_FOTO_KANDIDAT', 'uploads/kandidat/');
define('UKURAN_MAKS_FOTO_BYTE', 2 * 1024 * 1024); // 2 MB
define('EKSTENSI_FOTO_DIIZINKAN', ['jpg', 'jpeg', 'png', 'webp']);

// Pastikan direktori unggah foto kandidat tersedia
if (!is_dir(DIREKTORI_FOTO_KANDIDAT)) {
    @mkdir(DIREKTORI_FOTO_KANDIDAT, 0755, true);
}

// Zona waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

// Keamanan sesi HTTP
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Header keamanan dasar
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ---------------------------------------------------------------------
// 3. Koneksi Basis Data
// ---------------------------------------------------------------------
function ambilKoneksi(): mysqli {
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('Ekstensi PHP mysqli belum aktif. Aktifkan mysqli di php.ini, lalu mulai ulang server PHP.');
    }
    static $koneksi = null;
    if ($koneksi instanceof mysqli && @$koneksi->ping()) {
        return $koneksi;
    }
    $c = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    if ($c->connect_error) {
        error_log('Kesalahan koneksi MySQL: ' . $c->connect_error);
        throw new Exception('Gagal terhubung ke basis data. Pastikan layanan MySQL/MariaDB aktif dan basis data sudah diimpor.');
    }
    $c->set_charset('utf8mb4');
    $koneksi = $c;
    return $koneksi;
}

// ---------------------------------------------------------------------
// 4. Proteksi CSRF & Sanitasi
// ---------------------------------------------------------------------
function buatTokenCSRF(): string {
    if (empty($_SESSION['token_csrf'])) {
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token_csrf'];
}

function verifikasiTokenCSRF(string $token): bool {
    return !empty($_SESSION['token_csrf']) && hash_equals($_SESSION['token_csrf'], $token);
}

function bersihkan(?string $teks): string {
    return htmlspecialchars(trim((string)$teks), ENT_QUOTES, 'UTF-8');
}

function validasiNIS(string $nis): bool {
    return preg_match('/^[A-Za-z0-9\-\.\/]{4,30}$/', trim($nis)) === 1;
}

// ---------------------------------------------------------------------
// 5. Autentikasi & Otorisasi
// ---------------------------------------------------------------------
function adminSudahMasuk(): bool {
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_peran']);
}

function adalahAdminUtama(): bool {
    return adminSudahMasuk() && $_SESSION['admin_peran'] === 'admin';
}

function pemilihSudahMasuk(): bool {
    return !empty($_SESSION['pemilih_id']) && !empty($_SESSION['jenis_pemilihan']);
}

function wajibLoginAdminJSON(): void {
    if (!adminSudahMasuk()) {
        http_response_code(401);
        echo json_encode(['berhasil' => false, 'pesan' => 'Sesi admin/panitia tidak valid atau sudah berakhir. Silakan masuk kembali.']);
        exit;
    }
}

function wajibAdminUtamaJSON(): void {
    wajibLoginAdminJSON();
    if (!adalahAdminUtama()) {
        http_response_code(403);
        echo json_encode(['berhasil' => false, 'pesan' => 'Akses ditolak. Fitur ini hanya untuk Administrator Utama.']);
        exit;
    }
}

function wajibCSRFJSON(): void {
    $token = $_POST['token_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verifikasiTokenCSRF($token)) {
        http_response_code(403);
        echo json_encode(['berhasil' => false, 'pesan' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman lalu coba lagi.']);
        exit;
    }
}

// ---------------------------------------------------------------------
// 6. Enkripsi Suara (AES-256-CBC dengan IV Acak per Suara) & Bukti Hash
// ---------------------------------------------------------------------
function enkripsiSuara(string $payload): string {
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($payload, 'AES-256-CBC', KUNCI_ENKRIPSI, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $cipher);
}

function buatKodeVerifikasiSuara(int $pemilihId, int $kandidatId, string $waktu): string {
    $acak = bin2hex(random_bytes(8));
    $mentah = hash('sha256', "$pemilihId|$kandidatId|$waktu|$acak|" . random_bytes(16));
    return strtoupper(substr($mentah, 0, 16));
}

// ---------------------------------------------------------------------
// 7. Token Sesi Pemilih
// ---------------------------------------------------------------------
function buatTokenAcak(): string {
    return bin2hex(random_bytes(32));
}

function simpanTokenPemilih(mysqli $c, int $pemilihId, string $token): bool {
    $hash = hash('sha256', $token);
    $kedaluwarsa = date('Y-m-d H:i:s', strtotime('+' . MASA_AKTIF_TOKEN_JAM . ' hours'));
    $st = $c->prepare("UPDATE pemilih SET token_sesi=?, token_kedaluwarsa=? WHERE id=?");
    $st->bind_param("ssi", $hash, $kedaluwarsa, $pemilihId);
    return $st->execute();
}

function hapusTokenPemilih(mysqli $c, int $pemilihId): void {
    $st = $c->prepare("UPDATE pemilih SET token_sesi=NULL, token_kedaluwarsa=NULL WHERE id=?");
    $st->bind_param("i", $pemilihId);
    $st->execute();
}

// ---------------------------------------------------------------------
// 8. Audit Log & Pengaturan Dinamis
// ---------------------------------------------------------------------
function catatAudit(mysqli $c, ?int $penggunaId, string $peran, string $aksi, string $keterangan): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'tidak diketahui';
    $st = $c->prepare("INSERT INTO log_audit (pengguna_id, peran, aksi, keterangan, alamat_ip) VALUES (?,?,?,?,?)");
    $st->bind_param("issss", $penggunaId, $peran, $aksi, $keterangan, $ip);
    @$st->execute();
}

function ambilPengaturan(mysqli $c, string $kunci, string $bawaan = ''): string {
    $st = $c->prepare("SELECT nilai FROM pengaturan WHERE kunci=?");
    $st->bind_param("s", $kunci);
    $st->execute();
    $hasil = $st->get_result()->fetch_assoc();
    return $hasil['nilai'] ?? $bawaan;
}

function ambilSemuaPengaturan(mysqli $c): array {
    $data = [
        'nama_instansi' => '',
        'nama_pemilihan' => '',
        'tahun_pelajaran' => '',
        'nama_kepala' => '',
        'npsn' => '',
        'alamat' => '',
        'telepon' => '',
        'status_pemilihan' => 'ditutup',
        'hasil_publik' => 'tidak',
        'jadwal_selesai' => '',
    ];
    $r = @$c->query("SELECT kunci, nilai FROM pengaturan");
    if ($r) {
        while ($baris = $r->fetch_assoc()) {
            $data[$baris['kunci']] = $baris['nilai'];
        }
    }
    return $data;
}

function simpanPengaturan(mysqli $c, string $kunci, string $nilai): bool {
    $st = $c->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES (?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)");
    $st->bind_param("ss", $kunci, $nilai);
    return $st->execute();
}

function pemilihanSedangBuka(mysqli $c): bool {
    $status = ambilPengaturan($c, 'status_pemilihan', 'ditutup');
    if ($status !== 'dibuka') {
        return false;
    }
    $selesai = ambilPengaturan($c, 'jadwal_selesai', '');
    if ($selesai !== '') {
        $batas = strtotime($selesai);
        if ($batas !== false && time() > $batas) {
            simpanPengaturan($c, 'status_pemilihan', 'ditutup');
            return false;
        }
    }
    return true;
}

// ---------------------------------------------------------------------
// 9. Respons JSON Standar & Helper Foto
// ---------------------------------------------------------------------
function kirimJSON(array $payload, int $kodeHTTP = 200): void {
    http_response_code($kodeHTTP);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function simpanFotoKandidat(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'nama_file' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'pesan' => 'Unggah foto gagal (kode kesalahan: ' . $file['error'] . ').'];
    }
    if (($file['size'] ?? 0) > UKURAN_MAKS_FOTO_BYTE) {
        return ['ok' => false, 'pesan' => 'Ukuran foto maksimal 2 MB.'];
    }
    $ekstensi = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ekstensi, EKSTENSI_FOTO_DIIZINKAN, true)) {
        return ['ok' => false, 'pesan' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.'];
    }
    $finfo = function_exists('finfo_open') ? @finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime = $finfo ? @finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) { @finfo_close($finfo); }
    $mimeValid = ['image/jpeg', 'image/png', 'image/webp'];
    if ($mime && !in_array($mime, $mimeValid, true)) {
        return ['ok' => false, 'pesan' => 'Isi berkas bukan gambar yang valid.'];
    }
    $namaBaru = 'kandidat_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ekstensi;
    $tujuan = DIREKTORI_FOTO_KANDIDAT . $namaBaru;
    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        return ['ok' => false, 'pesan' => 'Gagal menyimpan foto ke server. Periksa izin folder uploads/kandidat.'];
    }
    return ['ok' => true, 'nama_file' => $namaBaru];
}

function hapusFotoLama(?string $namaFile): void {
    if (!$namaFile) return;
    $aman = basename($namaFile);
    $path = DIREKTORI_FOTO_KANDIDAT . $aman;
    if (is_file($path)) {
        @unlink($path);
    }
}
?>
