<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../xlsx_helper.php';
wajibLoginAdminJSON();

$format = strtolower($_GET['format'] ?? 'xlsx');
$dataContoh = [
    ['nis_nim', 'nama_lengkap', 'kelas', 'jenis_pemilihan', 'kata_sandi'],
    ['20260001', 'Ahmad Fauzi (Contoh Hapus)', 'X IPA 1', 'osis', 'sandi123'],
    ['20260002', 'Siti Aminah (Contoh Hapus)', 'X IPS 1', 'pesantren', 'sandi456'],
];

if ($format === 'xlsx' && class_exists('ZipArchive')) {
    $tmp = tempnam(sys_get_temp_dir(), 'tpl_pemilih_');
    if (buatTemplateXLSX($dataContoh, $tmp)) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Template_Impor_Pemilih_EVoting.xlsx"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;
    }
    @unlink($tmp);
}

// Fallback otomatis ke CSV jika ekstensi ZipArchive tidak aktif
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Template_Impor_Pemilih_EVoting.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
foreach ($dataContoh as $row) {
    fputcsv($out, $row, ',');
}
fclose($out);
exit;
?>
