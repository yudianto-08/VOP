Rilis resmi v1.0.0 — VOP (Aplikasi E-Voting)

VOP-Aplikasi E-Voting versi 1.0.0, kini tersedia secara gratis dan berkode sumber transparan untuk mendukung pemilihan internal nonkomersial		 dilingkungan sekolah, madrasah, pondok pesantren, dan komunitas pendidikan sejenis.

Apa yang baru di VOP (Aplikasi E-Voting) v1.0.0

Portal satu halaman terpadu (`index.php`): Menyatukan halaman  Pemilih (Bilik Suara), Admin / Panitia, Verifikasi Bukti Suara Anonim, dan Hasil Publik (opsional) dalam Bahasa Indonesia.
- Foto Kandidat Aman: Unggah dan pratinjau foto kandidat (JPG, PNG, WEBP maks. 2 MB) dengan validasi tipe MIME dan proteksi folder		
  `uploads/kandidat/.htaccess`.
- Impor Lembar Kerja Excel Tervalidasi: Membaca `.xlsx` dan `.csv` tanpa Composer, lengkap dengan pratinjau status  Valid, Duplikat, dan Error 
  sebelum penyimpanan transaksional.
- Ramah Operator (1 Klik Siap Pakai):
  * `setup_otomatis.php` untuk memasang database bersih tanpa perlu membuka phpMyAdmin.
  * Peluncur `EVotingOSIS.exe` otomatis menyalakan MySQL (XAMPP) & server PHP lokal serta menampilkan indikator status yang jelas.
  * Installer tunggal Windows `Setup_VOP_EVoting_v1.0.0.exe`berbahasa Indonesia dengan ikon `evoting-gedung.ico`.
 *Keamanan & Kriptografi: Kata sandi di-hash menggunakan `bcrypt`, proteksi CSRF & anti brute-force, pemisahan kunci enkripsi produksi melalui `config.local.php` (`EVOTING_ENC_KEY`), enkripsi suara `AES-256-CBC` ber-IV acak per suara, serta kode verifikasi suara anonim 16 karakter (`SHA-256`).

 Berkas unduhan, verifikasi checksum (SHA-256)
| Berkas | Keterangan | Checksum SHA-256 |
| :--- | :--- | :--- |
| `Setup_VOP_EVoting_v1.0.0.exe` | Installer Windows (Bahasa Indonesia) 
| `E479F3740CEB18BA0AE20253175BE2932944E8743A0FA48F7A34FDFFB0D0B39E` |
| `evoting_v2_indonesia.zip` | Kode sumber lengkap dan database
| `DD329F798DE73841A569C86A584CB1A5EAC47F489F17B8F436787E2DF12D5C65`|

Panduan singkat setelah Instalasi (pemasangan VOP di OS)
1. Pastikan XAMPP / Laragon sudah terpasang (PHP 8+ dengan ekstensi `mysqli`, `openssl`, `fileinfo`, dan `zip` aktif).
2. Jalankan `EVotingOSIS.exe` dari pintasan Desktop database akan terdeteksi otomatis (atau klik Pasang Database Otomatis Sekarang jika baru
    pertama kali).
3. Login pertama kali menggunakan akun bawaan:
   *Administrator Utama: `admin` | Kata sandi awal: `password`
   *Panitia: `panitia1`			   | Kata sandi awal: `password`
4. Wajib sebelum pemilihan asli:
  * Ganti kata sandi awal di menu Kelola Panitia.
  * Atur kunci enkripsi produksi (`EVOTING_ENC_KEY`) pada berkas lokal `config.local.php`.

Catatan keamanan dan lisensi
- Penggunaan tunduk pada [LICENSE.txt](https://www.google.com/search?q=LICENSE.txt) (gratis untuk penggunaan internal nonkomersial; dilarang
   diperjualbelikan atau dikomersialkan tanpa izin tertulis).
- Transparansi kode sumber bukan jaminan bahwa aplikasi telah diaudit secara independen; lakukan uji coba, pencadangan, dan pengawasan panitia
   sebelum pemilihan sebenarnya.
- Jika menemukan celah keamanan, laporkan secara tertutup melalui [`SECURITY.md`](SECURITY.md) - "jangan" membuka 'Issue' publik.

Pengembang dan Kontak
- Pengembang		: De
- Kontak Resmi	: De08
- Tanggal Rilis		:31 Desember 2026
