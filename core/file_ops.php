<?php
// Modul Orang 1: salin, perbarui, dan hapus file dari folder sumber ke folder tujuan.

/** Validasi dua folder. Folder tujuan dibuat jika belum ada. Mengembalikan [sumber, tujuan]. */
function siapkanFolder(string $sumber, string $tujuan): array
{
    $s = realpath($sumber);
    if ($s === false || !is_dir($s)) {
        throw new InvalidArgumentException("Folder sumber tidak ditemukan: $sumber");
    }
    if (trim($tujuan) === '') {
        throw new InvalidArgumentException('Folder tujuan belum diisi');
    }

    // Cek tumpang tindih SEBELUM membuat folder tujuan
    $calon = $tujuan;
    $sisa = [];
    while (realpath($calon) === false && dirname($calon) !== $calon) {
        array_unshift($sisa, basename($calon));
        $calon = dirname($calon);
    }
    $t = implode(DIRECTORY_SEPARATOR, array_merge([rtrim(realpath($calon), '/\\')], $sisa));

    $norm = function (string $p): string {
        $p = rtrim(str_replace('\\', '/', $p), '/') . '/';
        return PHP_OS_FAMILY === 'Windows' ? strtolower($p) : $p;
    };
    if (str_starts_with($norm($t), $norm($s)) || str_starts_with($norm($s), $norm($t))) {
        throw new InvalidArgumentException('Folder sumber dan tujuan tidak boleh sama atau saling di dalam');
    }
    if (!is_dir($t) && !@mkdir($t, 0777, true)) {
        throw new RuntimeException("Gagal membuat folder tujuan: $tujuan");
    }
    return [$s, realpath($t)];
}

/** Tolak path kosong, absolut, atau yang mengandung ".." agar tidak keluar folder. */
function pathAman(string $relatif): string
{
    $p = str_replace('\\', '/', $relatif);
    foreach (explode('/', $p) as $bagian) {
        if ($bagian === '' || $bagian === '.' || $bagian === '..' || str_contains($bagian, ':')) {
            throw new InvalidArgumentException("Path tidak valid: $relatif");
        }
    }
    return $p;
}

/** True jika $path adalah symlink/junction (tidak boleh ditelusuri). */
function adalahTautan(string $path): bool
{
    if (is_link($path)) return true;
    $asli = realpath($path);
    $induk = realpath(dirname($path));
    if ($asli === false || $induk === false) return false;
    return strcasecmp($asli, rtrim($induk, '/\\') . DIRECTORY_SEPARATOR . basename($path)) !== 0;
}

/** Salin file atau folder (beserta sub-folder). Dipakai untuk copy dan update. */
function salin(string $dari, string $ke): void
{
    if (adalahTautan($dari) || adalahTautan($ke)) {
        throw new RuntimeException('Symlink/shortcut folder tidak didukung');
    }
    if (is_dir($dari)) {
        if (!is_dir($ke) && !@mkdir($ke, 0777, true)) {
            throw new RuntimeException("Gagal membuat folder: $ke");
        }
        $isi = @scandir($dari);
        if ($isi === false) throw new RuntimeException("Folder tidak bisa dibaca: $dari");
        foreach (array_diff($isi, ['.', '..']) as $nama) {
            salin("$dari/$nama", "$ke/$nama");
        }
        return;
    }
    if (!is_file($dari)) throw new RuntimeException('File sumber tidak ditemukan');
    if (is_dir($ke)) throw new RuntimeException('Di tujuan ada folder dengan nama yang sama');
    if (!is_dir(dirname($ke)) && !@mkdir(dirname($ke), 0777, true)) {
        throw new RuntimeException('Gagal membuat sub-folder tujuan');
    }

    // Salin ke file sementara dulu, supaya file lama tidak rusak jika proses gagal
    $sementara = $ke . '.' . uniqid() . '.tmp';
    if (!@copy($dari, $sementara) || !@rename($sementara, $ke)) {
        @unlink($sementara);
        throw new RuntimeException('Gagal menyalin file');
    }
    @touch($ke, filemtime($dari)); // samakan waktu ubah agar tidak terdeteksi "diedit"
}

/** Hapus file atau folder beserta isinya. Yang sudah tidak ada dianggap berhasil. */
function hapus(string $path): void
{
    if (!file_exists($path) && !is_link($path)) return;

    if (adalahTautan($path)) {
        if (!@unlink($path) && !@rmdir($path)) throw new RuntimeException('Gagal menghapus tautan');
        return;
    }
    if (is_dir($path)) {
        $isi = @scandir($path);
        if ($isi === false) throw new RuntimeException("Folder tidak bisa dibaca: $path");
        foreach (array_diff($isi, ['.', '..']) as $nama) {
            hapus("$path/$nama");
        }
        if (!@rmdir($path)) throw new RuntimeException("Gagal menghapus folder: $path");
        return;
    }
    if (!@unlink($path)) throw new RuntimeException('Gagal menghapus file');
}

/**
 * Fungsi utama.
 * $tugas: [['path' => 'docs/a.txt', 'action' => 'copy'|'update'|'delete'], ...]
 * Hasil : [['path', 'action', 'status' => 'berhasil'|'gagal', 'pesan', 'waktu'], ...]
 */
function jalankanTugas(string $sumber, string $tujuan, array $tugas): array
{
    [$sumber, $tujuan] = siapkanFolder($sumber, $tujuan);
    $hasil = [];

    foreach ($tugas as $t) {
        $path = $t['path'] ?? '';
        $aksi = $t['action'] ?? '';
        $status = 'berhasil';
        $pesan = '';

        try {
            clearstatcache();
            if (!is_dir($sumber) || !is_dir($tujuan)) {
                throw new RuntimeException('Folder sumber/tujuan tidak ditemukan');
            }
            $p = pathAman($path);

            // Pastikan induk path di tujuan bukan tautan ke luar folder
            $cek = $tujuan;
            foreach (array_slice(explode('/', $p), 0, -1) as $bagian) {
                $cek .= DIRECTORY_SEPARATOR . $bagian;
                if (adalahTautan($cek)) throw new RuntimeException('Path melewati symlink');
            }

            match ($aksi) {
                'copy', 'update' => salin("$sumber/$p", "$tujuan/$p"),
                'delete'         => hapus("$tujuan/$p"),
                default          => throw new InvalidArgumentException("Aksi tidak dikenal: $aksi"),
            };
        } catch (Throwable $e) {
            $status = 'gagal';
            $pesan = $e->getMessage();
        }

        $hasil[] = ['path' => $path, 'action' => $aksi, 'status' => $status,
                    'pesan' => $pesan, 'waktu' => date('Y-m-d H:i:s')];
    }
    return $hasil;
}
