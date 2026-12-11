<?php
// Jalankan: php tests/coba_file_ops.php  (memakai folder percobaan di folder temp)
require __DIR__ . '/../core/file_ops.php';

$dasar  = sys_get_temp_dir() . '/uji_sync_' . uniqid();
$sumber = "$dasar/sumber";
$tujuan = "$dasar/tujuan";
mkdir("$sumber/docs", 0777, true);
file_put_contents("$sumber/docs/laporan akhir.txt", 'versi 1');

function tampil(array $hasil): void
{
    foreach ($hasil as $h) {
        echo "{$h['action']} {$h['path']} => {$h['status']} {$h['pesan']}\n";
    }
}

tampil(jalankanTugas($sumber, $tujuan, [['path' => 'docs/laporan akhir.txt', 'action' => 'copy']]));
file_put_contents("$sumber/docs/laporan akhir.txt", 'versi 2');
tampil(jalankanTugas($sumber, $tujuan, [['path' => 'docs/laporan akhir.txt', 'action' => 'update']]));
echo 'Isi di tujuan: ' . file_get_contents("$tujuan/docs/laporan akhir.txt") . "\n";
tampil(jalankanTugas($sumber, $tujuan, [
    ['path' => 'docs', 'action' => 'delete'],
    ['path' => '../sumber', 'action' => 'delete'], // harus gagal
]));
echo "Folder uji: $dasar\n";
