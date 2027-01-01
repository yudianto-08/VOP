/* =====================================================================
   E-Voting OSIS & Pesantren Terpadu (v2.0) — Logika Antarmuka Terpadu
   Semua antarmuka, notifikasi, dan validasi menggunakan Bahasa Indonesia.
   ===================================================================== */
const STATE = {
  csrf: window.TOKEN_CSRF_AWAL || '',
  peran: 'tamu',
  pengguna: null,
  pengaturan: {},
  menuAktif: 'ringkasan',
  kandidatTerpilih: null,
  kandidatAdminCache: [],
  timerSync: null,
};

const $ = (id) => document.getElementById(id);
function esc(teks) {
  return String(teks ?? '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

let timerToast = null;
function tampilkanToast(pesan, tipe = 'sukses') {
  const el = $('wadahToast');
  el.textContent = pesan;
  el.className = `toast ${tipe}`;
  clearTimeout(timerToast);
  timerToast = setTimeout(() => el.classList.add('tersembunyi'), 3800);
}

async function panggilAPI(url, opsi = {}) {
  const init = { credentials: 'same-origin', ...opsi };
  const res = await fetch(url, init);
  const data = await res.json();
  return data;
}

function tampilkanBagian(idAktif) {
  ['tampilanMasuk', 'tampilanPemilih', 'tampilanSukses', 'tampilanHasilPublik', 'tampilanAdmin'].forEach((id) => {
    $(id).classList.toggle('tersembunyi', id !== idAktif);
  });
}

// ---------------------------------------------------------------------
// 1. Sinkronisasi Real-Time (Setiap 5 Detik)
// ---------------------------------------------------------------------
async function sinkronisasi() {
  try {
    const d = await panggilAPI('api/sinkronisasi.php');
    if (!d.berhasil) return;
    if (d.token_csrf) STATE.csrf = d.token_csrf;
    STATE.peran = d.peran;
    STATE.pengguna = d.pengguna;
    STATE.pengaturan = d.pengaturan || {};

    // Perbarui header & lencana status
    const p = STATE.pengaturan;
    $('hdrInstansi').textContent = p.nama_instansi || 'Sistem E-Voting OSIS & Pesantren';
    const sub = p.nama_pemilihan || 'Pemilihan Ketua OSIS & Pengurus Pesantren';
    $('hdrSubjudul').textContent = p.tahun_pelajaran ? `${sub} • ${p.tahun_pelajaran}` : sub;

    const lencana = $('lencanaStatusVoting');
    lencana.textContent = d.voting_dibuka ? 'PEMILIHAN DIBUKA' : 'PEMILIHAN DITUTUP';
    lencana.className = `lencana ${d.voting_dibuka ? 'lencana-buka' : 'lencana-tutup'}`;

    const waktu = (d.waktu_server || '').slice(11, 19);
    $('lencanaSync').textContent = waktu ? `Sinkron ${waktu}` : 'Sinkronisasi Aktif';
    $('areaTombolHasilPublik').classList.toggle('tersembunyi', p.hasil_publik !== 'ya');

    // Sesuaikan tampilan sesuai sesi aktif
    if (STATE.peran === 'admin' || STATE.peran === 'panitia') {
      $('tombolKeluarGlobal').classList.remove('tersembunyi');
      $('infoAdminNama').textContent = STATE.pengguna.nama_lengkap;
      $('infoAdminPeran').textContent = STATE.peran === 'admin' ? 'Administrator Utama' : 'Panitia Pemilihan';
      $('menuItemPanitia').classList.toggle('tersembunyi', STATE.peran !== 'admin');
      tampilkanBagian('tampilanAdmin');
      perbaruiTombolToggle(d.voting_dibuka);
      if (STATE.menuAktif === 'ringkasan') await muatRingkasan();
      if (STATE.menuAktif === 'hasil') await muatHasil('admin');
    } else if (STATE.peran === 'pemilih') {
      $('tombolKeluarGlobal').classList.remove('tersembunyi');
      tampilkanBagian('tampilanPemilih');
    } else {
      $('tombolKeluarGlobal').classList.add('tersembunyi');
      if (!$('tampilanHasilPublik').classList.contains('tersembunyi')) {
        await muatHasil('publik');
      } else if ($('tampilanSukses').classList.contains('tersembunyi')) {
        tampilkanBagian('tampilanMasuk');
      }
    }
  } catch (err) {
    $('lencanaSync').textContent = 'Terputus — Mencoba ulang...';
  }
}

function mulaiAutoSync() {
  clearInterval(STATE.timerSync);
  STATE.timerSync = setInterval(sinkronisasi, 5000);
}

// ---------------------------------------------------------------------
// 2. Navigasi Tab Masuk Terpadu & Autentikasi
// ---------------------------------------------------------------------
function pilihTabMasuk(tab) {
  $('tabBtnPemilih').classList.toggle('aktif', tab === 'pemilih');
  $('tabBtnAdmin').classList.toggle('aktif', tab === 'admin');
  $('tabBtnBukti').classList.toggle('aktif', tab === 'bukti');
  $('panelTabPemilih').classList.toggle('tersembunyi', tab !== 'pemilih');
  $('panelTabAdmin').classList.toggle('tersembunyi', tab !== 'admin');
  $('panelTabBukti').classList.toggle('tersembunyi', tab !== 'bukti');
}

async function prosesLoginPemilih(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/masuk_pemilih.php', { method: 'POST', body: fd });
  if (!d.berhasil) return tampilkanToast(d.pesan, 'error');
  tampilkanToast(d.pesan, 'sukses');
  e.target.reset();
  STATE.kandidatTerpilih = null;
  $('tombolKirimPilihan').disabled = true;
  STATE.peran = 'pemilih';
  STATE.pengguna = d.pemilih;
  $('namaPemilihAktif').textContent = d.pemilih.nama_lengkap;
  $('detailPemilihAktif').textContent = `NIS/NIM: ${d.pemilih.nis_nim} • Kelas: ${d.pemilih.kelas}`;
  const kat = $('kategoriPemilihAktif');
  kat.textContent = d.pemilih.jenis_pemilihan === 'osis' ? 'KETUA OSIS' : 'PENGURUS PESANTREN';
  kat.className = `lencana ${d.pemilih.jenis_pemilihan === 'osis' ? 'lencana-osis' : 'lencana-pesantren'}`;
  $('tombolKeluarGlobal').classList.remove('tersembunyi');
  tampilkanBagian('tampilanPemilih');
  await muatKandidatBilik(d.pemilih.jenis_pemilihan);
}

async function prosesLoginAdmin(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/masuk_admin.php', { method: 'POST', body: fd });
  if (!d.berhasil) return tampilkanToast(d.pesan, 'error');
  tampilkanToast(d.pesan, 'sukses');
  e.target.reset();
  await sinkronisasi();
  bukaMenuAdmin('ringkasan');
}

async function keluarSistem() {
  const d = await panggilAPI('api/keluar.php', { method: 'POST' });
  if (d.token_csrf) STATE.csrf = d.token_csrf;
  STATE.peran = 'tamu';
  STATE.pengguna = null;
  STATE.kandidatTerpilih = null;
  $('tombolKeluarGlobal').classList.add('tersembunyi');
  tampilkanBagian('tampilanMasuk');
  tampilkanToast(d.pesan || 'Berhasil keluar.', 'sukses');
}

function kembaliKeLogin() {
  tampilkanBagian('tampilanMasuk');
  sinkronisasi();
}

// ---------------------------------------------------------------------
// 3. Bilik Suara Digital (Pemilih + Foto Kandidat + Kode Bukti)
// ---------------------------------------------------------------------
async function muatKandidatBilik(jenis) {
  const wadah = $('daftarKandidatBilik');
  wadah.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:30px;color:#64748b;">Memuat daftar kandidat...</div>';
  const d = await panggilAPI(`api/kandidat.php?aksi=daftar&jenis=${encodeURIComponent(jenis)}`);
  if (!d.berhasil || !d.data.length) {
    wadah.innerHTML = '<div class="kartu" style="grid-column:1/-1;text-align:center;padding:40px;color:#64748b;">Belum ada kandidat pada kategori ini. Silakan hubungi panitia.</div>';
    return;
  }
  wadah.innerHTML = d.data.map((k) => {
    const fotoHtml = k.foto_url
      ? `<img src="${esc(k.foto_url)}" alt="Foto ${esc(k.nama_lengkap)}">`
      : `<div class="foto-kosong">${esc(k.nomor_urut)}</div>`;
    return `
      <div class="kartu-kandidat bisa-pilih" data-id="${k.id}" onclick="pilihKandidatBilik(${k.id}, '${esc(k.nama_lengkap)}', ${k.nomor_urut}, this)">
        <div class="wadah-foto-kandidat">
          <div class="nomor-urut-lencana">${esc(k.nomor_urut)}</div>
          ${fotoHtml}
        </div>
        <div class="isi-kartu-kandidat">
          <div class="nama-kandidat">${esc(k.nama_lengkap)}</div>
          <div class="kelas-kandidat">${esc(k.kelas || '')}</div>
          ${k.visi ? `<div class="visi-misi"><strong>Visi:</strong> ${esc(k.visi)}</div>` : ''}
          ${k.misi ? `<div class="visi-misi"><strong>Misi:</strong> ${esc(k.misi)}</div>` : ''}
        </div>
      </div>`;
  }).join('');
}

function pilihKandidatBilik(id, nama, nomor, el) {
  document.querySelectorAll('#daftarKandidatBilik .kartu-kandidat').forEach((c) => c.classList.remove('terpilih'));
  el.classList.add('terpilih');
  STATE.kandidatTerpilih = { id, nama, nomor };
  $('tombolKirimPilihan').disabled = false;
}

function bukaModalKonfirmasi() {
  if (!STATE.kandidatTerpilih) return;
  $('teksKonfirmasiKandidat').textContent = `No. ${STATE.kandidatTerpilih.nomor} — ${STATE.kandidatTerpilih.nama}`;
  $('modalKonfirmasi').classList.remove('tersembunyi');
}
function tutupModalKonfirmasi() { $('modalKonfirmasi').classList.add('tersembunyi'); }

async function kirimSuaraFinal() {
  if (!STATE.kandidatTerpilih) return;
  tutupModalKonfirmasi();
  const fd = new FormData();
  fd.append('kandidat_id', STATE.kandidatTerpilih.id);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/kirim_suara.php', { method: 'POST', body: fd });
  if (!d.berhasil) return tampilkanToast(d.pesan, 'error');
  STATE.peran = 'tamu';
  STATE.pengguna = null;
  $('tombolKeluarGlobal').classList.add('tersembunyi');
  $('teksKodeBukti').textContent = d.kode_verifikasi;
  $('metaBuktiSuara').textContent = `Kategori: ${d.jenis_pemilihan.toUpperCase()} • Waktu: ${d.waktu}`;
  tampilkanBagian('tampilanSukses');
  tampilkanToast('Suara Anda berhasil dicatat!', 'sukses');
}

function salinKodeBukti() {
  const kode = $('teksKodeBukti').textContent.trim();
  if (navigator.clipboard) {
    navigator.clipboard.writeText(kode).then(() => tampilkanToast('Kode bukti disalin ke papan klip.', 'sukses'));
  }
}

async function verifikasiKodeBukti(e) {
  e.preventDefault();
  const kode = $('inputKodeBukti').value.trim().toUpperCase();
  const wadah = $('hasilVerifikasiBukti');
  wadah.innerHTML = 'Memeriksa...';
  const d = await panggilAPI(`api/verifikasi_bukti.php?kode=${encodeURIComponent(kode)}`);
  if (d.berhasil) {
    wadah.innerHTML = `<div style="padding:12px;border-radius:9px;background:var(--sukses-latar);color:var(--sukses);font-size:13px;"><strong>${esc(d.pesan)}</strong><br>Kategori: ${esc(d.jenis_pemilihan)} &bull; Waktu: ${esc(d.waktu_memilih)}</div>`;
  } else {
    wadah.innerHTML = `<div style="padding:12px;border-radius:9px;background:var(--bahaya-latar);color:var(--bahaya);font-size:13px;">${esc(d.pesan)}</div>`;
  }
}

function bukaHasilPublik() {
  tampilkanBagian('tampilanHasilPublik');
  muatHasil('publik');
}

// ---------------------------------------------------------------------
// 4. Navigasi Panel Admin & Panitia
// ---------------------------------------------------------------------
function bukaMenuAdmin(nama) {
  STATE.menuAktif = nama;
  document.querySelectorAll('.menu-item').forEach((btn) => btn.classList.toggle('aktif', btn.dataset.menu === nama));
  const peta = {
    ringkasan: 'panelRingkasan',
    kandidat: 'panelKandidat',
    pemilih: 'panelPemilih',
    hasil: 'panelHasil',
    audit: 'panelAudit',
    pengaturan: 'panelPengaturan',
    panitia: 'panelPanitia',
  };
  Object.entries(peta).forEach(([k, id]) => $(id).classList.toggle('tersembunyi', k !== nama));
  if (nama === 'ringkasan') muatRingkasan();
  if (nama === 'kandidat') muatKandidatAdmin();
  if (nama === 'pemilih') muatPemilih();
  if (nama === 'hasil') muatHasil('admin');
  if (nama === 'audit') muatAudit();
  if (nama === 'pengaturan') muatPengaturanForm();
  if (nama === 'panitia') muatPanitia();
}

function perbaruiTombolToggle(dibuka) {
  const btn = $('tombolToggleVoting');
  btn.dataset.status = dibuka ? 'dibuka' : 'ditutup';
  btn.textContent = dibuka ? 'Tutup Pemilihan' : 'Buka Pemilihan';
  btn.className = `tombol ${dibuka ? 'tombol-bahaya' : 'tombol-sukses'}`;
}

async function ubahStatusPemilihan() {
  const statusBaru = $('tombolToggleVoting').dataset.status === 'dibuka' ? 'ditutup' : 'dibuka';
  const fd = new FormData();
  fd.append('status', statusBaru);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/status_pemilihan.php', { method: 'POST', body: fd });
  if (!d.berhasil) return tampilkanToast(d.pesan, 'error');
  tampilkanToast(d.pesan, 'sukses');
  await sinkronisasi();
}

async function muatRingkasan() {
  const d = await panggilAPI('api/statistik.php');
  if (!d.berhasil) return;
  $('kpiTotalPemilih').textContent = d.total_pemilih;
  $('kpiSudahMemilih').textContent = d.sudah_memilih;
  $('kpiTotalKandidat').textContent = d.total_kandidat;
  $('kpiPartisipasi').textContent = `${d.partisipasi}%`;
  $('teksPartisipasiOsis').textContent = `${d.osis.sudah} / ${d.osis.pemilih} (${d.osis.persen}%)`;
  $('barPartisipasiOsis').style.width = `${d.osis.persen}%`;
  $('teksPartisipasiPesantren').textContent = `${d.pesantren.sudah} / ${d.pesantren.pemilih} (${d.pesantren.persen}%)`;
  $('barPartisipasiPesantren').style.width = `${d.pesantren.persen}%`;
  perbaruiTombolToggle(d.status_pemilihan === 'dibuka');
}

// ---------------------------------------------------------------------
// 5. Kelola Kandidat & Foto
// ---------------------------------------------------------------------
function pratinjauFotoInput(input) {
  const wadah = $('wadahPratinjauFoto');
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = (ev) => { wadah.innerHTML = `<img src="${ev.target.result}" alt="Pratinjau">`; };
    reader.readAsDataURL(input.files[0]);
  }
}

function resetFormKandidat() {
  $('formKandidat').reset();
  $('kandId').value = '';
  $('judulFormKandidat').textContent = 'Tambah Kandidat Baru';
  $('wadahPratinjauFoto').innerHTML = '<span style="font-size:11px;color:#64748b;">Pratinjau Foto</span>';
}

async function muatKandidatAdmin() {
  const d = await panggilAPI('api/kandidat.php?aksi=daftar');
  const wadah = $('gridKandidatAdmin');
  if (!d.berhasil || !d.data.length) {
    wadah.innerHTML = '<div style="grid-column:1/-1;color:#64748b;padding:20px;text-align:center;">Belum ada kandidat terdaftar. Silakan tambahkan menggunakan formulir di atas.</div>';
    return;
  }
  STATE.kandidatAdminCache = d.data;
  wadah.innerHTML = d.data.map((k) => {
    const foto = k.foto_url ? `<img src="${esc(k.foto_url)}" alt="${esc(k.nama_lengkap)}">` : `<div class="foto-kosong">${esc(k.nomor_urut)}</div>`;
    const badgeKat = k.jenis_pemilihan === 'osis' ? 'lencana-osis' : 'lencana-pesantren';
    return `
      <div class="kartu-kandidat">
        <div class="wadah-foto-kandidat">
          <div class="nomor-urut-lencana">${esc(k.nomor_urut)}</div>
          ${foto}
        </div>
        <div class="isi-kartu-kandidat">
          <div><span class="lencana ${badgeKat}">${esc(k.jenis_pemilihan.toUpperCase())}</span></div>
          <div class="nama-kandidat">${esc(k.nama_lengkap)}</div>
          <div class="kelas-kandidat">${esc(k.kelas || '')}</div>
          ${k.visi ? `<div class="visi-misi"><strong>Visi:</strong> ${esc(k.visi)}</div>` : ''}
        </div>
        <div class="aksi-kartu-kandidat">
          <button class="tombol tombol-sekunder tombol-kecil" onclick="editKandidat(${k.id})">Ubah</button>
          <button class="tombol tombol-bahaya tombol-kecil" onclick="hapusKandidat(${k.id})">Hapus</button>
        </div>
      </div>`;
  }).join('');
}

function editKandidat(id) {
  const k = STATE.kandidatAdminCache.find((x) => Number(x.id) === Number(id));
  if (!k) return;
  $('kandId').value = k.id;
  $('kandJenis').value = k.jenis_pemilihan;
  $('kandNomor').value = k.nomor_urut;
  $('kandKelas').value = k.kelas || '';
  $('kandNama').value = k.nama_lengkap;
  $('kandVisi').value = k.visi || '';
  $('kandMisi').value = k.misi || '';
  $('judulFormKandidat').textContent = `Ubah Data Kandidat No. ${k.nomor_urut}`;
  $('wadahPratinjauFoto').innerHTML = k.foto_url
    ? `<img src="${esc(k.foto_url)}" alt="Foto">`
    : '<span style="font-size:11px;color:#64748b;">Belum ada foto</span>';
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function simpanKandidat(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const id = $('kandId').value;
  fd.append('aksi', id ? 'ubah' : 'tambah');
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/kandidat.php', { method: 'POST', body: fd });
  if (!d.berhasil) return tampilkanToast(d.pesan, 'error');
  tampilkanToast(d.pesan, 'sukses');
  resetFormKandidat();
  await muatKandidatAdmin();
}

async function hapusKandidat(id) {
  if (!confirm('Hapus kandidat ini beserta fotonya?')) return;
  const fd = new FormData();
  fd.append('aksi', 'hapus');
  fd.append('id', id);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/kandidat.php', { method: 'POST', body: fd });
  tampilkanToast(d.pesan, d.berhasil ? 'sukses' : 'error');
  if (d.berhasil) await muatKandidatAdmin();
}

// ---------------------------------------------------------------------
// 6. Kelola Pemilih & Impor Excel Tervalidasi
// ---------------------------------------------------------------------
async function validasiBerkasExcel() {
  const input = $('berkasExcelPemilih');
  if (!input.files || !input.files[0]) {
    return tampilkanToast('Pilih berkas Excel (.xlsx) atau CSV (.csv) terlebih dahulu.', 'error');
  }
  const fd = new FormData();
  fd.append('mode', 'pratinjau');
  fd.append('berkas_excel', input.files[0]);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/impor_excel.php', { method: 'POST', body: fd });
  if (!d.berhasil) return tampilkanToast(d.pesan, 'error');

  $('wadahPratinjauExcel').classList.remove('tersembunyi');
  const r = d.ringkasan;
  $('ringkasanValidasiExcel').innerHTML = `
    <span class="lencana lencana-valid">Valid: ${r.valid}</span>
    <span class="lencana lencana-duplikat">Duplikat: ${r.duplikat}</span>
    <span class="lencana lencana-error">Error: ${r.error}</span>
    <span style="font-size:12.5px;color:#475569;align-self:center;">Total baris diperiksa: ${r.total}</span>`;
  $('tbodyPratinjauExcel').innerHTML = d.data.map((row) => {
    const cls = row.status === 'valid' ? 'lencana-valid' : (row.status === 'duplikat' ? 'lencana-duplikat' : 'lencana-error');
    return `<tr>
      <td>${row.baris}</td>
      <td>${esc(row.nis_nim)}</td>
      <td>${esc(row.nama_lengkap)}</td>
      <td>${esc(row.kelas)}</td>
      <td>${esc(row.jenis_pemilihan.toUpperCase())}</td>
      <td><span class="lencana ${cls}">${esc(row.status.toUpperCase())}</span></td>
      <td>${esc(row.keterangan)}</td>
    </tr>`;
  }).join('');
  $('tombolCommitExcel').disabled = r.valid < 1;
}

async function simpanHasilValidasiExcel() {
  const fd = new FormData();
  fd.append('mode', 'simpan');
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/impor_excel.php', { method: 'POST', body: fd });
  tampilkanToast(d.pesan, d.berhasil ? 'sukses' : 'error');
  if (d.berhasil) {
    batalImporExcel();
    await muatPemilih();
  }
}

function batalImporExcel() {
  $('berkasExcelPemilih').value = '';
  $('wadahPratinjauExcel').classList.add('tersembunyi');
  $('tbodyPratinjauExcel').innerHTML = '';
}

async function muatPemilih() {
  const jenis = $('filterJenisPemilih').value;
  const cari = $('cariPemilih').value.trim();
  const d = await panggilAPI(`api/pemilih.php?aksi=daftar&jenis=${encodeURIComponent(jenis)}&cari=${encodeURIComponent(cari)}`);
  const tbody = $('tbodyPemilih');
  if (!d.berhasil || !d.data.length) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#64748b;padding:20px;">Belum ada data pemilih.</td></tr>';
    return;
  }
  tbody.innerHTML = d.data.map((p) => {
    const status = Number(p.sudah_memilih) === 1
      ? '<span class="lencana lencana-valid">Sudah Memilih</span>'
      : '<span class="lencana lencana-duplikat">Belum Memilih</span>';
    const tombolHapus = Number(p.sudah_memilih) === 0
      ? `<button class="tombol tombol-bahaya tombol-kecil" onclick="hapusPemilih(${p.id})">Hapus</button>`
      : '-';
    return `<tr>
      <td><strong>${esc(p.nis_nim)}</strong></td>
      <td>${esc(p.nama_lengkap)}</td>
      <td>${esc(p.kelas)}</td>
      <td><span class="lencana ${p.jenis_pemilihan === 'osis' ? 'lencana-osis' : 'lencana-pesantren'}">${esc(p.jenis_pemilihan.toUpperCase())}</span></td>
      <td>${status}</td>
      <td>${tombolHapus}</td>
    </tr>`;
  }).join('');
}

async function simpanPemilih(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('aksi', 'tambah');
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/pemilih.php', { method: 'POST', body: fd });
  tampilkanToast(d.pesan, d.berhasil ? 'sukses' : 'error');
  if (d.berhasil) { e.target.reset(); await muatPemilih(); }
}

async function hapusPemilih(id) {
  if (!confirm('Hapus data pemilih ini?')) return;
  const fd = new FormData();
  fd.append('aksi', 'hapus');
  fd.append('id', id);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/pemilih.php', { method: 'POST', body: fd });
  tampilkanToast(d.pesan, d.berhasil ? 'sukses' : 'error');
  if (d.berhasil) await muatPemilih();
}

// ---------------------------------------------------------------------
// 7. Hasil Langsung, Audit, Pengaturan & Panitia
// ---------------------------------------------------------------------
function renderBlokHasil(data, wadahId, warnaBar) {
  const wadah = $(wadahId);
  if (!data.berhasil) {
    wadah.innerHTML = `<p style="color:#64748b;">${esc(data.pesan || 'Hasil tidak tersedia.')}</p>`;
    return;
  }
  if (!data.kandidat.length) {
    wadah.innerHTML = '<p style="color:#64748b;">Belum ada kandidat pada kategori ini.</p>';
    return;
  }
  wadah.innerHTML = data.kandidat.map((k) => {
    const avatar = k.foto_url ? `<img src="${esc(k.foto_url)}" alt="">` : esc(k.nomor_urut);
    return `
      <div class="baris-hasil">
        <div class="avatar-hasil">${avatar}</div>
        <div>
          <div style="font-weight:700;">No. ${esc(k.nomor_urut)} &mdash; ${esc(k.nama_lengkap)} <span style="font-weight:400;color:#64748b;font-size:12px;">(${esc(k.kelas || '-')})</span></div>
          <div class="jalur-bar"><div class="isi-bar" style="width:${k.persentase}%;background:${warnaBar};"></div></div>
        </div>
        <div class="angka-hasil">${k.total_suara} suara<small>${k.persentase}%</small></div>
      </div>`;
  }).join('');
}

async function muatHasil(mode) {
  const [osis, pes] = await Promise.all([
    panggilAPI('api/hasil.php?jenis=osis'),
    panggilAPI('api/hasil.php?jenis=pesantren'),
  ]);
  if (mode === 'publik') {
    renderBlokHasil(osis, 'hasilPublikOsis', 'linear-gradient(90deg,#0f766e,#14b8a6)');
    renderBlokHasil(pes, 'hasilPublikPesantren', 'linear-gradient(90deg,#d97706,#f59e0b)');
  } else {
    $('totalSuaraOsis').textContent = osis.total_suara ?? 0;
    $('totalSuaraPesantren').textContent = pes.total_suara ?? 0;
    renderBlokHasil(osis, 'daftarHasilOsis', 'linear-gradient(90deg,#0f766e,#14b8a6)');
    renderBlokHasil(pes, 'daftarHasilPesantren', 'linear-gradient(90deg,#d97706,#f59e0b)');
  }
}

async function muatAudit() {
  const cari = $('cariAudit').value.trim();
  const d = await panggilAPI(`api/log_audit.php?cari=${encodeURIComponent(cari)}`);
  const tbody = $('tbodyAudit');
  if (!d.berhasil || !d.data.length) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:#64748b;padding:20px;">Belum ada catatan log audit.</td></tr>';
    return;
  }
  tbody.innerHTML = d.data.map((row) => `<tr>
    <td>${esc(row.dibuat_pada)}</td>
    <td>${esc(row.peran || '-')}</td>
    <td><strong>${esc(row.aksi)}</strong></td>
    <td>${esc(row.keterangan)}</td>
    <td><code>${esc(row.alamat_ip)}</code></td>
  </tr>`).join('');
}

async function muatPengaturanForm() {
  const d = await panggilAPI('api/pengaturan.php');
  if (!d.berhasil) return;
  const p = d.data;
  $('setInstansi').value = p.nama_instansi || '';
  $('setPemilihan').value = p.nama_pemilihan || '';
  $('setTahun').value = p.tahun_pelajaran || '';
  $('setKepala').value = p.nama_kepala || '';
  $('setNPSN').value = p.npsn || '';
  $('setAlamat').value = p.alamat || '';
  $('setTelepon').value = p.telepon || '';
  $('setHasilPublik').value = p.hasil_publik === 'ya' ? 'ya' : 'tidak';
  $('setJadwalSelesai').value = p.jadwal_selesai || '';
}

async function simpanPengaturanForm(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/pengaturan.php', { method: 'POST', body: fd });
  tampilkanToast(d.pesan, d.berhasil ? 'sukses' : 'error');
  if (d.berhasil) await sinkronisasi();
}

async function muatPanitia() {
  const d = await panggilAPI('api/panitia.php?aksi=daftar');
  const tbody = $('tbodyPanitia');
  if (!d.berhasil || !d.data.length) {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:20px;">Belum ada akun panitia.</td></tr>';
    return;
  }
  tbody.innerHTML = d.data.map((u) => `<tr>
    <td>${esc(u.nama_lengkap)}</td>
    <td><strong>${esc(u.nama_pengguna)}</strong></td>
    <td><span class="lencana ${u.peran === 'admin' ? 'lencana-osis' : 'lencana-pesantren'}">${esc(u.peran.toUpperCase())}</span></td>
    <td style="display:flex;gap:6px;flex-wrap:wrap;">
      <button class="tombol tombol-sekunder tombol-kecil" onclick="gantiSandiPanitia(${u.id}, '${esc(u.nama_pengguna)}')">Ganti Sandi</button>
      <button class="tombol tombol-bahaya tombol-kecil" onclick="hapusPanitia(${u.id})">Hapus</button>
    </td>
  </tr>`).join('');
}

async function tambahPanitia(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('aksi', 'tambah');
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/panitia.php', { method: 'POST', body: fd });
  tampilkanToast(d.pesan, d.berhasil ? 'sukses' : 'error');
  if (d.berhasil) { e.target.reset(); await muatPanitia(); }
}

async function gantiSandiPanitia(id, username) {
  const sandiBaru = prompt(`Masukkan kata sandi baru untuk akun "${username}" (minimal 6 karakter):`);
  if (!sandiBaru) return;
  const fd = new FormData();
  fd.append('aksi', 'ganti_sandi');
  fd.append('id', id);
  fd.append('kata_sandi', sandiBaru);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/panitia.php', { method: 'POST', body: fd });
  tampilkanToast(d.pesan, d.berhasil ? 'sukses' : 'error');
}

async function hapusPanitia(id) {
  if (!confirm('Hapus akun panitia ini?')) return;
  const fd = new FormData();
  fd.append('aksi', 'hapus');
  fd.append('id', id);
  fd.append('token_csrf', STATE.csrf);
  const d = await panggilAPI('api/panitia.php', { method: 'POST', body: fd });
  tampilkanToast(d.pesan, d.berhasil ? 'sukses' : 'error');
  if (d.berhasil) await muatPanitia();
}

// Inisialisasi saat halaman siap
document.addEventListener('DOMContentLoaded', () => {
  sinkronisasi();
  mulaiAutoSync();
});
