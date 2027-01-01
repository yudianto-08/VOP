<?php
require_once __DIR__ . '/config.php';
$tokenCSRF = buatTokenCSRF();
$pengaturanAwal = [
    'nama_instansi' => 'Sistem E-Voting OSIS & Pesantren',
    'nama_pemilihan' => 'Pemilihan Ketua OSIS & Pengurus Pesantren',
    'tahun_pelajaran' => '',
    'status_pemilihan' => 'ditutup',
    'hasil_publik' => 'tidak',
];
$galatDB = '';
try {
    $c = ambilKoneksi();
    $p = ambilSemuaPengaturan($c);
    if (!empty($p['nama_instansi'])) $pengaturanAwal['nama_instansi'] = $p['nama_instansi'];
    if (!empty($p['nama_pemilihan'])) $pengaturanAwal['nama_pemilihan'] = $p['nama_pemilihan'];
    $pengaturanAwal['tahun_pelajaran'] = $p['tahun_pelajaran'];
    $pengaturanAwal['status_pemilihan'] = pemilihanSedangBuka($c) ? 'dibuka' : 'ditutup';
    $pengaturanAwal['hasil_publik'] = $p['hasil_publik'];
} catch (Exception $e) {
    $galatDB = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Terpadu E-Voting OSIS &amp; Pesantren</title>
  <link rel="stylesheet" href="assets/css/aplikasi.css">
</head>
<body>
  <!-- HEADER UTAMA TERPADU -->
  <header class="header-utama">
    <div class="merek">
      <div class="merek-ikon">EV</div>
      <div>
        <h1 id="hdrInstansi"><?= bersihkan($pengaturanAwal['nama_instansi']) ?></h1>
        <p id="hdrSubjudul"><?= bersihkan($pengaturanAwal['nama_pemilihan']) ?><?= $pengaturanAwal['tahun_pelajaran'] ? ' &bull; ' . bersihkan($pengaturanAwal['tahun_pelajaran']) : '' ?></p>
      </div>
    </div>
    <div class="header-kanan">
      <span id="lencanaStatusVoting" class="lencana <?= $pengaturanAwal['status_pemilihan'] === 'dibuka' ? 'lencana-buka' : 'lencana-tutup' ?>">
        <?= $pengaturanAwal['status_pemilihan'] === 'dibuka' ? 'PEMILIHAN DIBUKA' : 'PEMILIHAN DITUTUP' ?>
      </span>
      <span id="lencanaSync" class="lencana lencana-sync">Sinkronisasi Aktif</span>
      <button id="tombolKeluarGlobal" class="tombol tombol-outline tombol-kecil tersembunyi" onclick="keluarSistem()">Keluar</button>
    </div>
  </header>

  <?php if ($galatDB): ?>
  <div style="max-width:760px;margin:20px auto;padding:14px 18px;background:#fee2e2;color:#991b1b;border-radius:10px;border:1px solid #fecaca;">
    <strong>Peringatan Koneksi Basis Data:</strong> <?= bersihkan($galatDB) ?>
    <br><small><a href="setup_otomatis.php">Pasang basis data otomatis</a> dari komputer ini, atau impor berkas <code>database/evoting_osis_pesantren_bersih.sql</code> secara manual.</small>
  </div>
  <?php endif; ?>

  <!-- 1. TAMPILAN MASUK TERPADU (PEMILIH + ADMIN/PANITIA + VERIFIKASI) -->
  <section id="tampilanMasuk" class="bungkus-login">
    <div class="kartu-login">
      <nav class="tab-login" role="tablist">
        <button id="tabBtnPemilih" class="aktif" onclick="pilihTabMasuk('pemilih')">Pemilih / Bilik Suara</button>
        <button id="tabBtnAdmin" onclick="pilihTabMasuk('admin')">Admin / Panitia</button>
        <button id="tabBtnBukti" onclick="pilihTabMasuk('bukti')">Cek Bukti Suara</button>
      </nav>

      <!-- Tab Login Pemilih -->
      <div id="panelTabPemilih" class="isi-login">
        <h2 class="judul-panel-login">Masuk Bilik Suara Digital</h2>
        <p class="sub-panel-login">Gunakan NIS/NIM dan kata sandi dari panitia untuk menyalurkan hak suara Anda secara rahasia.</p>
        <form id="formLoginPemilih" onsubmit="prosesLoginPemilih(event)">
          <div class="grup-form">
            <label for="pemilihJenis">Kategori Pemilihan</label>
            <select id="pemilihJenis" name="jenis_pemilihan" required>
              <option value="osis">Pemilihan Ketua OSIS</option>
              <option value="pesantren">Pemilihan Pengurus Pesantren</option>
            </select>
          </div>
          <div class="grup-form">
            <label for="pemilihNIS">NIS / NIM</label>
            <input type="text" id="pemilihNIS" name="nis_nim" placeholder="Contoh: 20260001" required autocomplete="username">
          </div>
          <div class="grup-form">
            <label for="pemilihSandi">Kata Sandi</label>
            <input type="password" id="pemilihSandi" name="kata_sandi" placeholder="Masukkan kata sandi pemilih" required autocomplete="current-password">
          </div>
          <button type="submit" class="tombol tombol-utama tombol-penuh">Masuk ke Bilik Suara</button>
        </form>
        <div id="areaTombolHasilPublik" class="tersembunyi" style="margin-top:14px;text-align:center;">
          <button type="button" class="tombol tombol-sekunder tombol-kecil" onclick="bukaHasilPublik()">Lihat Hasil Langsung (Publik)</button>
        </div>
      </div>

      <!-- Tab Login Admin / Panitia -->
      <div id="panelTabAdmin" class="isi-login tersembunyi">
        <h2 class="judul-panel-login">Masuk Panel Admin &amp; Panitia</h2>
        <p class="sub-panel-login">Kelola kandidat beserta foto, impor pemilih Excel tervalidasi, dan pantau hasil langsung.</p>
        <form id="formLoginAdmin" onsubmit="prosesLoginAdmin(event)">
          <div class="grup-form">
            <label for="adminUsername">Nama Pengguna</label>
            <input type="text" id="adminUsername" name="nama_pengguna" placeholder="admin atau nama pengguna panitia" required autocomplete="username">
          </div>
          <div class="grup-form">
            <label for="adminSandi">Kata Sandi</label>
            <input type="password" id="adminSandi" name="kata_sandi" placeholder="Masukkan kata sandi panitia" required autocomplete="current-password">
          </div>
          <button type="submit" class="tombol tombol-utama tombol-penuh">Masuk ke Dashboard</button>
        </form>
      </div>

      <!-- Tab Cek Bukti Suara Anonim -->
      <div id="panelTabBukti" class="isi-login tersembunyi">
        <h2 class="judul-panel-login">Verifikasi Bukti Suara Anonim</h2>
        <p class="sub-panel-login">Masukkan 16 karakter kode bukti yang diterima setelah memilih untuk memastikan suara Anda tercatat sah tanpa menampilkan pilihan.</p>
        <form onsubmit="verifikasiKodeBukti(event)">
          <div class="grup-form">
            <label for="inputKodeBukti">Kode Verifikasi (16 Karakter)</label>
            <input type="text" id="inputKodeBukti" maxlength="16" placeholder="Contoh: A1B2C3D4E5F60718" style="text-transform:uppercase;font-family:monospace;letter-spacing:0.1em;" required>
          </div>
          <button type="submit" class="tombol tombol-utama tombol-penuh">Periksa Keabsahan Suara</button>
        </form>
        <div id="hasilVerifikasiBukti" style="margin-top:14px;"></div>
      </div>
    </div>
  </section>

  <!-- 2. TAMPILAN BILIK SUARA (PEMILIH) -->
  <section id="tampilanPemilih" class="bungkus-bilik tersembunyi">
    <div class="info-pemilih-banner">
      <div>
        <strong id="namaPemilihAktif" style="font-size:16px;"></strong>
        <div style="font-size:13px;color:var(--teks-redup);" id="detailPemilihAktif"></div>
      </div>
      <span class="lencana lencana-osis" id="kategoriPemilihAktif"></span>
    </div>

    <h2 style="margin:0 0 12px;font-size:19px;">Pilih Satu Kandidat Terbaik Anda</h2>
    <div id="daftarKandidatBilik" class="grid-kandidat"></div>

    <div style="margin-top:22px;text-align:center;">
      <button id="tombolKirimPilihan" class="tombol tombol-utama" style="min-width:260px;padding:14px 28px;font-size:15px;" onclick="bukaModalKonfirmasi()" disabled>
        Konfirmasi &amp; Kirim Suara
      </button>
    </div>
  </section>

  <!-- 3. TAMPILAN BUKTI SUARA SETELAH MEMILIH -->
  <section id="tampilanSukses" class="bungkus-login tersembunyi">
    <div class="kartu" style="text-align:center;padding:34px 28px;">
      <div style="width:64px;height:64px;border-radius:50%;background:var(--sukses-latar);color:var(--sukses);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:800;margin:0 auto 14px;">&#10003;</div>
      <h2 style="margin:0 0 8px;">Suara Anda Berhasil Tercatat!</h2>
      <p style="color:var(--teks-redup);margin:0 0 10px;">Suara telah dienkripsi menggunakan AES-256-CBC. Simpan kode bukti anonim berikut untuk memverifikasi suara Anda kapan saja:</p>
      <div id="teksKodeBukti" class="kode-bukti">----------------</div>
      <div id="metaBuktiSuara" style="font-size:12px;color:var(--teks-redup);margin-bottom:20px;"></div>
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
        <button class="tombol tombol-sekunder" onclick="salinKodeBukti()">Salin Kode Bukti</button>
        <button class="tombol tombol-utama" onclick="kembaliKeLogin()">Selesai &amp; Kembali</button>
      </div>
    </div>
  </section>

  <!-- 4. TAMPILAN HASIL PUBLIK (OPSIONAL) -->
  <section id="tampilanHasilPublik" class="bungkus-bilik tersembunyi">
    <div class="kepala-bagian">
      <h2>Hasil Perhitungan Suara Langsung</h2>
      <button class="tombol tombol-sekunder tombol-kecil" onclick="kembaliKeLogin()">Kembali ke Halaman Utama</button>
    </div>
    <div class="kartu">
      <h3>Pemilihan Ketua OSIS</h3>
      <div id="hasilPublikOsis"></div>
    </div>
    <div class="kartu">
      <h3>Pemilihan Pengurus Pesantren</h3>
      <div id="hasilPublikPesantren"></div>
    </div>
  </section>

  <!-- 5. TAMPILAN PANEL ADMIN & PANITIA TERPADU -->
  <section id="tampilanAdmin" class="tata-letak-admin tersembunyi">
    <aside class="menu-samping non-cetak">
      <div style="padding:8px 12px 14px;border-bottom:1px solid rgba(255,255,255,0.1);margin-bottom:6px;">
        <div id="infoAdminNama" style="font-weight:700;font-size:14px;color:#fff;"></div>
        <div id="infoAdminPeran" style="font-size:11.5px;color:#94a3b8;text-transform:uppercase;"></div>
      </div>
      <div class="label-grup">Menu Utama</div>
      <button class="menu-item aktif" data-menu="ringkasan" onclick="bukaMenuAdmin('ringkasan')">Ringkasan</button>
      <button class="menu-item" data-menu="kandidat" onclick="bukaMenuAdmin('kandidat')">Kelola Kandidat &amp; Foto</button>
      <button class="menu-item" data-menu="pemilih" onclick="bukaMenuAdmin('pemilih')">Pemilih &amp; Impor Excel</button>
      <button class="menu-item" data-menu="hasil" onclick="bukaMenuAdmin('hasil')">Hasil Langsung</button>
      <div class="label-grup">Sistem &amp; Keamanan</div>
      <button class="menu-item" data-menu="audit" onclick="bukaMenuAdmin('audit')">Log Audit</button>
      <button class="menu-item" data-menu="pengaturan" onclick="bukaMenuAdmin('pengaturan')">Pengaturan</button>
      <button class="menu-item" id="menuItemPanitia" data-menu="panitia" onclick="bukaMenuAdmin('panitia')">Kelola Panitia</button>
    </aside>

    <main class="konten-admin">
      <!-- PANEL: RINGKASAN -->
      <div id="panelRingkasan" class="panel-admin">
        <div class="kepala-bagian">
          <h2>Ringkasan Pemilihan</h2>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button id="tombolToggleVoting" class="tombol tombol-sukses" onclick="ubahStatusPemilihan()">Buka Pemilihan</button>
            <button class="tombol tombol-sekunder" onclick="muatRingkasan()">Segarkan Data</button>
          </div>
        </div>
        <div class="grid-kpi">
          <div class="kartu-kpi"><div class="kpi-label">Total Pemilih Terdaftar</div><div id="kpiTotalPemilih" class="kpi-nilai">0</div></div>
          <div class="kartu-kpi sukses"><div class="kpi-label">Sudah Memilih</div><div id="kpiSudahMemilih" class="kpi-nilai">0</div></div>
          <div class="kartu-kpi biru"><div class="kpi-label">Total Kandidat</div><div id="kpiTotalKandidat" class="kpi-nilai">0</div></div>
          <div class="kartu-kpi aksen"><div class="kpi-label">Partisipasi (%)</div><div id="kpiPartisipasi" class="kpi-nilai">0%</div></div>
        </div>
        <div class="kartu">
          <h3>Partisipasi per Kategori</h3>
          <div style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;">
              <span>Ketua OSIS</span><span id="teksPartisipasiOsis">0 / 0 (0%)</span>
            </div>
            <div class="jalur-bar"><div id="barPartisipasiOsis" class="isi-bar" style="width:0%"></div></div>
          </div>
          <div>
            <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;">
              <span>Pengurus Pesantren</span><span id="teksPartisipasiPesantren">0 / 0 (0%)</span>
            </div>
            <div class="jalur-bar"><div id="barPartisipasiPesantren" class="isi-bar" style="width:0%;background:linear-gradient(90deg,#d97706,#f59e0b);"></div></div>
          </div>
        </div>
      </div>

      <!-- PANEL: KELOLA KANDIDAT & FOTO -->
      <div id="panelKandidat" class="panel-admin tersembunyi">
        <div class="kepala-bagian">
          <h2>Kelola Kandidat &amp; Foto</h2>
        </div>
        <div class="kartu">
          <h3 id="judulFormKandidat">Tambah Kandidat Baru</h3>
          <form id="formKandidat" onsubmit="simpanKandidat(event)" enctype="multipart/form-data">
            <input type="hidden" id="kandId" name="id" value="">
            <div class="baris-form-3">
              <div class="grup-form">
                <label for="kandJenis">Kategori Pemilihan</label>
                <select id="kandJenis" name="jenis_pemilihan" required>
                  <option value="osis">OSIS</option>
                  <option value="pesantren">Pesantren</option>
                </select>
              </div>
              <div class="grup-form">
                <label for="kandNomor">Nomor Urut</label>
                <input type="number" id="kandNomor" name="nomor_urut" min="1" placeholder="1" required>
              </div>
              <div class="grup-form">
                <label for="kandKelas">Kelas / Asrama</label>
                <input type="text" id="kandKelas" name="kelas" placeholder="Contoh: XI IPA 1" required>
              </div>
            </div>
            <div class="baris-form">
              <div class="grup-form">
                <label for="kandNama">Nama Lengkap Kandidat</label>
                <input type="text" id="kandNama" name="nama_lengkap" placeholder="Nama lengkap kandidat" required>
              </div>
              <div class="grup-form">
                <label for="kandFoto">Foto Kandidat (JPG / PNG / WEBP, Maks. 2 MB)</label>
                <input type="file" id="kandFoto" name="foto" accept=".jpg,.jpeg,.png,.webp" onchange="pratinjauFotoInput(this)">
                <div id="wadahPratinjauFoto" class="pratinjau-foto"><span style="font-size:11px;color:#64748b;">Pratinjau Foto</span></div>
              </div>
            </div>
            <div class="baris-form">
              <div class="grup-form">
                <label for="kandVisi">Visi</label>
                <textarea id="kandVisi" name="visi" rows="2" placeholder="Tuliskan visi kandidat"></textarea>
              </div>
              <div class="grup-form">
                <label for="kandMisi">Misi</label>
                <textarea id="kandMisi" name="misi" rows="2" placeholder="Tuliskan misi kandidat"></textarea>
              </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button type="submit" class="tombol tombol-utama">Simpan Kandidat</button>
              <button type="button" class="tombol tombol-sekunder" onclick="resetFormKandidat()">Batal / Reset Form</button>
            </div>
          </form>
        </div>
        <div class="kartu">
          <h3>Daftar Kandidat Terdaftar</h3>
          <div id="gridKandidatAdmin" class="grid-kandidat"></div>
        </div>
      </div>

      <!-- PANEL: PEMILIH & IMPOR EXCEL TERVALIDASI -->
      <div id="panelPemilih" class="panel-admin tersembunyi">
        <div class="kepala-bagian">
          <h2>Kelola Pemilih &amp; Impor Excel Tervalidasi</h2>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="tombol tombol-sekunder tombol-kecil" href="api/template_pemilih.php?format=xlsx">Unduh Template (.xlsx)</a>
            <a class="tombol tombol-sekunder tombol-kecil" href="api/template_pemilih.php?format=csv">Unduh Template (.csv)</a>
          </div>
        </div>

        <!-- Impor Excel -->
        <div class="kartu">
          <h3>Impor Massal Lembar Kerja Excel (.xlsx / .csv)</h3>
          <p class="petunjuk" style="margin-top:0;">Kolom wajib: <code>nis_nim</code>, <code>nama_lengkap</code>, <code>kelas</code>, <code>jenis_pemilihan</code> (<code>osis</code> atau <code>pesantren</code>), <code>kata_sandi</code> (min. 6 karakter). Sistem akan memvalidasi setiap baris sebelum menyimpan.</p>
          <div class="zona-unggah">
            <input type="file" id="berkasExcelPemilih" accept=".xlsx,.csv" style="margin-bottom:10px;">
            <br>
            <button type="button" class="tombol tombol-utama" onclick="validasiBerkasExcel()">1. Unggah &amp; Validasi Lembar Kerja</button>
          </div>
          <div id="wadahPratinjauExcel" class="tersembunyi">
            <div id="ringkasanValidasiExcel" style="display:flex;gap:10px;flex-wrap:wrap;margin:12px 0;"></div>
            <div class="bungkus-tabel" style="max-height:280px;overflow-y:auto;">
              <table class="tabel">
                <thead>
                  <tr><th>Baris</th><th>NIS/NIM</th><th>Nama Lengkap</th><th>Kelas</th><th>Kategori</th><th>Status</th><th>Keterangan</th></tr>
                </thead>
                <tbody id="tbodyPratinjauExcel"></tbody>
              </table>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
              <button type="button" class="tombol tombol-sekunder" onclick="batalImporExcel()">Batal</button>
              <button type="button" id="tombolCommitExcel" class="tombol tombol-sukses" onclick="simpanHasilValidasiExcel()" disabled>2. Simpan Semua Baris Valid ke Database</button>
            </div>
          </div>
        </div>

        <!-- Tambah Manual -->
        <div class="kartu">
          <h3>Tambah Pemilih Satuan</h3>
          <form id="formPemilih" onsubmit="simpanPemilih(event)">
            <div class="baris-form-3">
              <div class="grup-form"><label>NIS / NIM</label><input name="nis_nim" required placeholder="20260001"></div>
              <div class="grup-form"><label>Nama Lengkap</label><input name="nama_lengkap" required placeholder="Nama peserta"></div>
              <div class="grup-form"><label>Kelas / Asrama</label><input name="kelas" required placeholder="X IPA 1"></div>
            </div>
            <div class="baris-form">
              <div class="grup-form">
                <label>Kategori Pemilihan</label>
                <select name="jenis_pemilihan" required>
                  <option value="osis">OSIS</option>
                  <option value="pesantren">Pesantren</option>
                </select>
              </div>
              <div class="grup-form"><label>Kata Sandi (min. 6 karakter)</label><input name="kata_sandi" type="password" minlength="6" required placeholder="Kata sandi pemilih"></div>
            </div>
            <button type="submit" class="tombol tombol-utama">Tambah Pemilih</button>
          </form>
        </div>

        <!-- Tabel Pemilih -->
        <div class="kartu">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <h3 style="margin:0;">Daftar Pemilih</h3>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <select id="filterJenisPemilih" onchange="muatPemilih()" style="padding:7px 10px;border-radius:8px;border:1px solid var(--garis);">
                <option value="">Semua Kategori</option>
                <option value="osis">OSIS</option>
                <option value="pesantren">Pesantren</option>
              </select>
              <input id="cariPemilih" oninput="muatPemilih()" placeholder="Cari NIS / nama / kelas..." style="padding:7px 10px;border-radius:8px;border:1px solid var(--garis);">
            </div>
          </div>
          <div class="bungkus-tabel">
            <table class="tabel">
              <thead><tr><th>NIS/NIM</th><th>Nama Lengkap</th><th>Kelas</th><th>Kategori</th><th>Status</th><th>Aksi</th></tr></thead>
              <tbody id="tbodyPemilih"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- PANEL: HASIL LANGSUNG -->
      <div id="panelHasil" class="panel-admin tersembunyi">
        <div class="kepala-bagian">
          <h2>Hasil Perhitungan Suara Langsung</h2>
          <div class="non-cetak" style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="tombol tombol-sekunder tombol-kecil" href="api/ekspor_hasil.php?jenis=semua">Ekspor CSV Rekap</a>
            <button class="tombol tombol-utama tombol-kecil" onclick="window.print()">Cetak Berita Acara</button>
          </div>
        </div>
        <div class="kartu">
          <h3>Hasil Pemilihan Ketua OSIS (<span id="totalSuaraOsis">0</span> suara)</h3>
          <div id="daftarHasilOsis"></div>
        </div>
        <div class="kartu">
          <h3>Hasil Pemilihan Pengurus Pesantren (<span id="totalSuaraPesantren">0</span> suara)</h3>
          <div id="daftarHasilPesantren"></div>
        </div>
      </div>

      <!-- PANEL: LOG AUDIT -->
      <div id="panelAudit" class="panel-admin tersembunyi">
        <div class="kepala-bagian">
          <h2>Log Audit &amp; Keamanan</h2>
          <input id="cariAudit" oninput="muatAudit()" placeholder="Filter aksi atau keterangan..." style="padding:8px 12px;border-radius:8px;border:1px solid var(--garis);min-width:240px;">
        </div>
        <div class="kartu">
          <div class="bungkus-tabel">
            <table class="tabel">
              <thead><tr><th>Waktu</th><th>Peran</th><th>Aksi</th><th>Keterangan</th><th>Alamat IP</th></tr></thead>
              <tbody id="tbodyAudit"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- PANEL: PENGATURAN -->
      <div id="panelPengaturan" class="panel-admin tersembunyi">
        <div class="kepala-bagian"><h2>Pengaturan Instansi &amp; Sinkronisasi</h2></div>
        <div class="kartu">
          <form id="formPengaturan" onsubmit="simpanPengaturanForm(event)">
            <div class="baris-form">
              <div class="grup-form"><label>Nama Instansi / Sekolah / Pesantren</label><input name="nama_instansi" id="setInstansi" placeholder="Isi nama instansi"></div>
              <div class="grup-form"><label>Nama Pemilihan</label><input name="nama_pemilihan" id="setPemilihan" placeholder="Pemilihan Ketua OSIS & Pengurus Pesantren"></div>
            </div>
            <div class="baris-form-3">
              <div class="grup-form"><label>Tahun Pelajaran</label><input name="tahun_pelajaran" id="setTahun" placeholder="2026/2027"></div>
              <div class="grup-form"><label>Nama Kepala Sekolah / Pengasuh</label><input name="nama_kepala" id="setKepala" placeholder="Untuk Berita Acara"></div>
              <div class="grup-form"><label>NPSN / NSPP</label><input name="npsn" id="setNPSN" placeholder="Nomor identitas lembaga"></div>
            </div>
            <div class="baris-form">
              <div class="grup-form"><label>Alamat</label><input name="alamat" id="setAlamat" placeholder="Alamat lengkap lembaga"></div>
              <div class="grup-form"><label>Telepon</label><input name="telepon" id="setTelepon" placeholder="Nomor telepon panitia"></div>
            </div>
            <div class="baris-form">
              <div class="grup-form">
                <label>Tampilkan Hasil untuk Publik?</label>
                <select name="hasil_publik" id="setHasilPublik">
                  <option value="tidak">Tidak (Hanya Admin &amp; Panitia)</option>
                  <option value="ya">Ya (Dapat dilihat dari halaman utama)</option>
                </select>
              </div>
              <div class="grup-form">
                <label>Batas Waktu Tutup Otomatis (Opsional)</label>
                <input type="datetime-local" name="jadwal_selesai" id="setJadwalSelesai">
              </div>
            </div>
            <button type="submit" class="tombol tombol-utama">Simpan Pengaturan</button>
          </form>
        </div>
      </div>

      <!-- PANEL: KELOLA PANITIA (HANYA ADMIN UTAMA) -->
      <div id="panelPanitia" class="panel-admin tersembunyi">
        <div class="kepala-bagian"><h2>Kelola Akun Admin &amp; Panitia</h2></div>
        <div class="kartu">
          <h3>Tambah Akun Baru</h3>
          <form id="formPanitia" onsubmit="tambahPanitia(event)">
            <div class="baris-form">
              <div class="grup-form"><label>Nama Lengkap</label><input name="nama_lengkap" required placeholder="Nama lengkap panitia"></div>
              <div class="grup-form"><label>Nama Pengguna (Login)</label><input name="nama_pengguna" required placeholder="tanpa spasi, contoh: panitia2"></div>
            </div>
            <div class="baris-form">
              <div class="grup-form">
                <label>Peran</label>
                <select name="peran" required>
                  <option value="panitia">Panitia</option>
                  <option value="admin">Administrator Utama</option>
                </select>
              </div>
              <div class="grup-form"><label>Kata Sandi (min. 6 karakter)</label><input name="kata_sandi" type="password" minlength="6" required placeholder="Kata sandi aman"></div>
            </div>
            <button type="submit" class="tombol tombol-utama">Tambah Akun Panitia</button>
          </form>
        </div>
        <div class="kartu">
          <h3>Daftar Akun Aktif</h3>
          <div class="bungkus-tabel">
            <table class="tabel">
              <thead><tr><th>Nama Lengkap</th><th>Nama Pengguna</th><th>Peran</th><th>Aksi</th></tr></thead>
              <tbody id="tbodyPanitia"></tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </section>

  <!-- MODAL KONFIRMASI PILIHAN -->
  <div id="modalKonfirmasi" class="latar-modal tersembunyi">
    <div class="kotak-modal">
      <h2 style="margin:0 0 8px;">Konfirmasi Pilihan Anda</h2>
      <p style="color:var(--teks-redup);margin:0;">Anda akan memberikan suara untuk:</p>
      <div id="teksKonfirmasiKandidat" style="font-size:19px;font-weight:800;color:var(--utama);margin:14px 0;"></div>
      <p style="font-size:12.5px;color:var(--teks-redup);margin-bottom:20px;">Suara yang sudah dikirim <strong>tidak dapat diubah</strong> dan akan dienkripsi secara rahasia.</p>
      <div style="display:flex;gap:10px;">
        <button class="tombol tombol-sekunder tombol-penuh" onclick="tutupModalKonfirmasi()">Batal</button>
        <button class="tombol tombol-utama tombol-penuh" onclick="kirimSuaraFinal()">Ya, Kirim Suara</button>
      </div>
    </div>
  </div>

  <!-- TOAST -->
  <div id="wadahToast" class="toast tersembunyi"></div>

  <script>
    window.TOKEN_CSRF_AWAL = <?= json_encode($tokenCSRF) ?>;
  </script>
  <script src="assets/js/aplikasi.js"></script>
</body>
</html>
