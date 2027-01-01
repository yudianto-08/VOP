<?php
require_once __DIR__ . '/../config.php';
wajibLoginAdminJSON();

$jenis = $_GET['jenis'] ?? 'semua';

try {
    $c = ambilKoneksi();
    $namaFile = 'Rekap_Hasil_EVoting_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $namaFile . '"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Kategori', 'Nomor Urut', 'Nama Kandidat', 'Kelas', 'Total Suara', 'Persentase (%)']);

    $kategoriList = $jenis === 'semua' ? ['osis', 'pesantren'] : [$jenis];
    foreach ($kategoriList as $kat) {
        if (!in_array($kat, ['osis', 'pesantren'], true)) continue;
        $view = $kat === 'osis' ? 'v_hasil_osis' : 'v_hasil_pesantren';
        $r = $c->query("SELECT * FROM $view");
        $rows = [];
        $total = 0;
        while ($row = $r->fetch_assoc()) {
            $row['total_suara'] = (int)$row['total_suara'];
            $total += $row['total_suara'];
            $rows[] = $row;
        }
        foreach ($rows as $row) {
            $persen = $total > 0 ? round(($row['total_suara'] / $total) * 100, 2) : 0;
            fputcsv($out, [strtoupper($kat), $row['nomor_urut'], $row['nama_lengkap'], $row['kelas'], $row['total_suara'], $persen]);
        }
    }
    fclose($out);
    catatAudit($c, (int)$_SESSION['admin_id'], $_SESSION['admin_peran'], 'EKSPOR_HASIL', "Ekspor rekap hasil CSV ($jenis)");
    exit;
} catch (Exception $e) {
    kirimJSON(['berhasil' => false, 'pesan' => $e->getMessage()], 500);
}
?>
