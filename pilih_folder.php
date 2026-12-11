<?php
// Bagian Orang 1: pilih folder sumber & tujuan, lalu salin semua file.
// Jalankan: php pilih_folder.php
require __DIR__ . '/core/file_ops.php';

function tanya(string $teks): string
{
    echo $teks;
    return trim((string) fgets(STDIN), " \t\r\n\"'");
}

try {
    [$sumber, $tujuan] = siapkanFolder(tanya('Folder sumber : '), tanya('Folder tujuan : '));

    // Kumpulkan semua file, termasuk di sub-folder
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sumber, FilesystemIterator::SKIP_DOTS)
    );
    $tugas = [];
    foreach ($iterator as $file) {
        $path = substr($file->getPathname(), strlen(rtrim($sumber, '/\\')) + 1);
        $tugas[] = ['path' => str_replace('\\', '/', $path), 'action' => 'copy'];
    }

    echo count($tugas) . " file ditemukan. File bernama sama di tujuan akan ditimpa.\n";
    if (strtolower(tanya('Lanjutkan? (y/n) : ')) !== 'y') {
        exit("Dibatalkan.\n");
    }

    foreach (jalankanTugas($sumber, $tujuan, $tugas) as $h) {
        echo "[{$h['status']}] {$h['path']} {$h['pesan']}\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
