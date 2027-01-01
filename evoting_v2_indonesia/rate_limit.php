<?php
/**
 * Pembatas Percobaan Login (Anti Brute-Force) — Bahasa Indonesia
 */
require_once __DIR__ . '/config.php';

define('MAKS_PERCOBAAN_LOGIN', 5);
define('MENIT_KUNCI_LOGIN', 15);
define('JENDELA_PERCOBAAN_MENIT', 15);

function cekBatasLogin(mysqli $c, string $identitas, string $ip): array {
    $jendela = JENDELA_PERCOBAAN_MENIT;
    $st = $c->prepare(
        "SELECT COUNT(*) AS jumlah, MAX(waktu_percobaan) AS terakhir
         FROM percobaan_login
         WHERE (identitas=? OR alamat_ip=?)
           AND berhasil=0
           AND waktu_percobaan > DATE_SUB(NOW(), INTERVAL ? MINUTE)"
    );
    $st->bind_param("ssi", $identitas, $ip, $jendela);
    $st->execute();
    $hasil = $st->get_result()->fetch_assoc();
    $jumlah = (int)($hasil['jumlah'] ?? 0);

    if ($jumlah >= MAKS_PERCOBAAN_LOGIN) {
        $batasWaktu = strtotime($hasil['terakhir']) + (MENIT_KUNCI_LOGIN * 60);
        return [
            'terkunci' => true,
            'sisa_detik' => max(0, $batasWaktu - time()),
            'jumlah' => $jumlah,
        ];
    }
    return ['terkunci' => false, 'sisa_detik' => 0, 'jumlah' => $jumlah];
}

function catatPercobaanLogin(mysqli $c, string $identitas, string $ip, bool $berhasil): void {
    $status = $berhasil ? 1 : 0;
    $st = $c->prepare("INSERT INTO percobaan_login (identitas, alamat_ip, berhasil) VALUES (?,?,?)");
    $st->bind_param("ssi", $identitas, $ip, $status);
    @$st->execute();
}

function resetPercobaanLogin(mysqli $c, string $identitas, string $ip): void {
    $st = $c->prepare("UPDATE percobaan_login SET berhasil=1 WHERE (identitas=? OR alamat_ip=?) AND berhasil=0");
    $st->bind_param("ss", $identitas, $ip);
    @$st->execute();
}

function formatSisaWaktu(int $detik): string {
    $menit = intdiv($detik, 60);
    $sisa = $detik % 60;
    return $menit > 0 ? "$menit menit $sisa detik" : "$sisa detik";
}
?>
