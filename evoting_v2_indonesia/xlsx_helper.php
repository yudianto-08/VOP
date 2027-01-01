<?php
/**
 * Pembaca Lembar Kerja Excel (.xlsx) & CSV Tanpa Dependensi Eksternal
 * Mendukung XAMPP/Laragon PHP 8+ langsung menggunakan ZipArchive & SimpleXML.
 */

function bacaBerkasTabel(string $pathSementara, string $namaAsli): array {
    $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
    if ($ekstensi === 'csv') {
        return bacaCSV($pathSementara);
    }
    if ($ekstensi === 'xlsx') {
        return bacaXLSX($pathSementara);
    }
    throw new Exception('Format berkas tidak didukung. Gunakan file Excel (.xlsx) atau CSV (.csv).');
}

function bacaCSV(string $path): array {
    $konten = file_get_contents($path);
    if ($konten === false) {
        throw new Exception('Gagal membaca berkas CSV.');
    }
    // Hapus UTF-8 BOM jika ada
    $konten = preg_replace('/^\xEF\xBB\xBF/', '', $konten);
    $barisPertama = strtok($konten, "\r\n") ?: '';
    $pemisah = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';

    $handle = fopen('php://memory', 'r+');
    fwrite($handle, $konten);
    rewind($handle);

    $barisData = [];
    while (($row = fgetcsv($handle, 0, $pemisah)) !== false) {
        if (count(array_filter($row, fn($v) => trim((string)$v) !== '')) === 0) {
            continue;
        }
        $barisData[] = array_map(fn($v) => trim((string)$v), $row);
    }
    fclose($handle);
    return $barisData;
}

function bacaXLSX(string $path): array {
    if (!class_exists('ZipArchive')) {
        throw new Exception('Ekstensi PHP ZipArchive belum aktif di server. Aktifkan extension=zip di php.ini atau gunakan format .csv.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new Exception('Berkas Excel (.xlsx) tidak valid atau rusak.');
    }

    // 1. Baca shared strings
    $sharedStrings = [];
    $xmlStrings = $zip->getFromName('xl/sharedStrings.xml');
    if ($xmlStrings !== false) {
        $ss = @simplexml_load_string($xmlStrings);
        if ($ss) {
            foreach ($ss->si as $si) {
                $teks = '';
                if (isset($si->t)) {
                    $teks = (string)$si->t;
                } elseif (isset($si->r)) {
                    foreach ($si->r as $r) {
                        $teks .= (string)$r->t;
                    }
                }
                $sharedStrings[] = $teks;
            }
        }
    }

    // 2. Baca sheet pertama
    $xmlSheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if ($xmlSheet === false) {
        throw new Exception('Lembar kerja pertama (sheet1) tidak ditemukan di dalam file .xlsx.');
    }

    $sheet = @simplexml_load_string($xmlSheet);
    if (!$sheet || !isset($sheet->sheetData->row)) {
        return [];
    }

    $hasil = [];
    foreach ($sheet->sheetData->row as $row) {
        $baris = [];
        $maksIndeks = -1;
        foreach ($row->c as $sel) {
            $ref = (string)$sel['r'];
            $kolomHuruf = preg_replace('/[0-9]/', '', $ref);
            $indeks = kolomKeIndeks($kolomHuruf);
            if ($indeks > $maksIndeks) $maksIndeks = $indeks;

            $tipe = (string)$sel['t'];
            $nilai = '';
            if ($tipe === 's') {
                $idx = (int)$sel->v;
                $nilai = $sharedStrings[$idx] ?? '';
            } elseif ($tipe === 'inlineStr' && isset($sel->is->t)) {
                $nilai = (string)$sel->is->t;
            } elseif (isset($sel->v)) {
                $nilai = (string)$sel->v;
            }
            $baris[$indeks] = trim($nilai);
        }
        if ($maksIndeks < 0) continue;
        $barisLengkap = [];
        for ($i = 0; $i <= $maksIndeks; $i++) {
            $barisLengkap[] = $baris[$i] ?? '';
        }
        if (count(array_filter($barisLengkap, fn($v) => $v !== '')) === 0) continue;
        $hasil[] = $barisLengkap;
    }
    return $hasil;
}

function kolomKeIndeks(string $huruf): int {
    $huruf = strtoupper($huruf);
    $hasil = 0;
    for ($i = 0; $i < strlen($huruf); $i++) {
        $hasil = $hasil * 26 + (ord($huruf[$i]) - ord('A') + 1);
    }
    return max(0, $hasil - 1);
}

/**
 * Buat file Excel (.xlsx) minimal yang valid tanpa dependensi eksternal
 * untuk fitur Unduh Template Pemilih langsung dalam format .xlsx!
 */
function buatTemplateXLSX(array $barisData, string $namaFileOutput): bool {
    if (!class_exists('ZipArchive')) {
        return false;
    }
    $esc = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

    $rowsXml = '';
    foreach ($barisData as $rIdx => $row) {
        $rNum = $rIdx + 1;
        $cellsXml = '';
        foreach ($row as $cIdx => $val) {
            $colLetter = chr(ord('A') + $cIdx);
            $style = $rNum === 1 ? ' s="1"' : '';
            $cellsXml .= '<c r="' . $colLetter . $rNum . '" t="inlineStr"' . $style . '><is><t>' . $esc($val) . '</t></is></c>';
        }
        $rowsXml .= '<row r="' . $rNum . '">' . $cellsXml . '</row>';
    }

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Daftar_Pemilih" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
        . '</cellXfs>'
        . '</styleSheet>';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<cols>'
        . '<col min="1" max="1" width="18" customWidth="1"/>'
        . '<col min="2" max="2" width="28" customWidth="1"/>'
        . '<col min="3" max="3" width="16" customWidth="1"/>'
        . '<col min="4" max="4" width="20" customWidth="1"/>'
        . '<col min="5" max="5" width="18" customWidth="1"/>'
        . '</cols>'
        . '<sheetData>' . $rowsXml . '</sheetData>'
        . '</worksheet>';

    $zip = new ZipArchive();
    if ($zip->open($namaFileOutput, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return false;
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();
    return true;
}
?>
