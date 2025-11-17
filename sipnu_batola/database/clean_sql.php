<?php
// Script untuk membersihkan kode_desa dari SQL file

$file = __DIR__ . '/wilayah_barito_kuala_lengkap.sql';
$content = file_get_contents($file);

// Replace INSERT statement
$content = str_replace(
    'INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES',
    'INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES',
    $content
);

// Remove kode_desa values dengan regex
// Pattern: (id, 'nama', 'kode') -> (id, 'nama')
$content = preg_replace(
    "/\((\d+), '([^']+)', '[^']+'\)/",
    "($1, '$2')",
    $content
);

// Save
file_put_contents($file, $content);

echo "✅ File SQL berhasil dibersihkan!\n";
echo "✅ Kolom kode_desa sudah dihapus dari semua INSERT statement\n";
?>
