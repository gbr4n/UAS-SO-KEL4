<?php
// Titik masuk sementara (CLI). Pemakaian: php main.php <folder_sumber> <folder_tujuan>
foreach (['file_ops', 'detector', 'logger', 'conflict', 'config'] as $modul) {
    require __DIR__ . "/core/$modul.php";
}

if ($argc < 3) {
    exit("Pemakaian: php main.php <folder_sumber> <folder_tujuan>\n");
}

try {
    [$sumber, $tujuan] = siapkanFolder($argv[1], $argv[2]);
    $tugas = tanganiKonflik($sumber, $tujuan, deteksiPerubahan($sumber, $tujuan));
    $hasil = jalankanTugas($sumber, $tujuan, $tugas);
    catatLog($hasil);
    echo 'Selesai, ' . count($hasil) . " file diproses.\n";
} catch (Exception $e) {
    exit('Error: ' . $e->getMessage() . "\n");
}
