<?php
session_start();
require_once '../../config/koneksi.php';

// Cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit;
}

// Cek ID anggota
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: kta.php?error=ID Anggota tidak valid');
    exit;
}

$id_anggota = clean($_GET['id']);

// ===== Helper functions untuk generasi & validasi QR =====
function normalize_qr_text($text) {
    if (!mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8');
    }
    $text = preg_replace("/\r\n|\r|\n/", "\n", trim($text));
    return $text;
}

function build_qr_url($data, $size_px = 300, $ec = 'H', $margin_px = null, $fg = '000000', $bg = 'ffffff') {
    $size_px = max(300, (int)$size_px);
    $margin_px = is_null($margin_px) ? (int)round($size_px * 0.10) : (int)$margin_px; // padding minimal 10%
    $ec = in_array($ec, ['L','M','Q','H']) ? $ec : 'H';
    $params = [
        'chs'  => $size_px . 'x' . $size_px,
        'cht'  => 'qr',
        'chl'  => $data,
        'choe' => 'UTF-8',
        'chld' => $ec . '|' . $margin_px,
        'chco' => $fg,
        'chf'  => 'bg,s,' . $bg
    ];
    return 'https://chart.googleapis.com/chart?' . http_build_query($params);
}

// Alternatif layanan QR jika Google Chart gagal
function build_qr_url_qrserver($data, $size_px = 300, $ec = 'H', $margin_px = null) {
    $size_px = max(300, (int)$size_px);
    $ec = in_array($ec, ['L','M','Q','H']) ? $ec : 'H';
    $margin_px = is_null($margin_px) ? (int)round($size_px * 0.10) : (int)$margin_px; // padding minimal 10%
    $params = [
        'size'   => $size_px . 'x' . $size_px,
        'data'   => $data,
        'ecc'    => $ec,
        'margin' => $margin_px
    ];
    return 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query($params);
}

function fetch_qr_binary($url) {
    $ctx = stream_context_create(['http' => ['timeout' => 8]]);
    return @file_get_contents($url, false, $ctx);
}

function ensure_png_from_binary($binary) {
    if (!$binary) return false;
    if (!function_exists('imagecreatefromstring')) return $binary; // fallback: kirim apa adanya
    $im = @imagecreatefromstring($binary);
    if (!$im) return false;
    ob_start();
    imagepng($im);
    $pngData = ob_get_clean();
    imagedestroy($im);
    return $pngData ?: false;
}

function stream_download($binary, $format = 'png', $filename = 'qrcode') {
    $format = in_array(strtolower($format), ['png','jpg','jpeg']) ? strtolower($format) : 'png';
    if ($format === 'png') {
        header('Content-Type: image/png');
        header('Content-Disposition: attachment; filename="' . $filename . '.png"');
        echo $binary;
        exit;
    } else {
        $im = @imagecreatefromstring($binary);
        if (!$im) {
            header('HTTP/1.1 500 Internal Server Error');
            echo 'Gagal mengonversi gambar ke JPG';
            exit;
        }
        header('Content-Type: image/jpeg');
        header('Content-Disposition: attachment; filename="' . $filename . '.jpg"');
        imagejpeg($im, null, 95);
        imagedestroy($im);
        exit;
    }
}

// Query data anggota
$query = query("
    SELECT a.*, 
           w.nama_wilayah,
           b.nama_banom,
           b.singkatan as banom_singkatan
    FROM tb_anggota a
    LEFT JOIN tb_wilayah w ON a.id_wilayah = w.id_wilayah
    LEFT JOIN tb_banom b ON a.id_banom = b.id_banom
    WHERE a.id_anggota = '$id_anggota'
");

$anggota = fetch_assoc($query);

// Jika anggota tidak ditemukan
if (!$anggota) {
    header('Location: kta.php?error=Anggota tidak ditemukan');
    exit;
}

// Parameter generasi & validasi
$size_px = isset($_GET['size']) ? max(300, (int)$_GET['size']) : 300;
$ec      = isset($_GET['ec']) ? strtoupper($_GET['ec']) : 'H';
$qr_text = normalize_qr_text("ID: " . ($anggota['id_anggota'] ?? '') . "\nNama: " . ($anggota['nama_lengkap'] ?? ''));
if (empty(trim($qr_text))) {
    header('Location: kta.php?error=Data QR tidak valid');
    exit;
}
$qr_url = build_qr_url($qr_text, $size_px, $ec);
$fallback_url = build_qr_url_qrserver($qr_text, $size_px, $ec);

// Mode download
if (isset($_GET['download'])) {
    // Ambil binary dengan fallback layanan
    $binary = fetch_qr_binary($qr_url);
    $pngData = ensure_png_from_binary($binary);
    if ($pngData === false) {
        $binary = fetch_qr_binary($fallback_url);
        $pngData = ensure_png_from_binary($binary);
    }
    if ($binary === false) {
        header('HTTP/1.1 502 Bad Gateway');
        echo 'Gagal mengambil QR dari layanan eksternal';
        exit;
    }
    stream_download($pngData ?: $binary, $_GET['download'], 'qr_' . $id_anggota);
}

// Mode simpan (manual atau jika belum ada)
$requested_save = isset($_GET['save']) && $_GET['save'] == '1';
$generated_saved = false;
if ($requested_save || empty($anggota['qrcode'])) {
    $qr_dir = "../../uploads/qrcode/";
    if (!file_exists($qr_dir)) {
        mkdir($qr_dir, 0777, true);
    }
    // Ambil binary dengan fallback layanan
    $binary = fetch_qr_binary($qr_url);
    $pngData = ensure_png_from_binary($binary);
    if ($pngData === false) {
        $binary = fetch_qr_binary($fallback_url);
        $pngData = ensure_png_from_binary($binary);
    }
    if ($pngData !== false || $binary !== false) {
        $qr_filename = "qrcode_" . time() . "_" . uniqid() . ".png";
        $qr_path = $qr_dir . $qr_filename;
        file_put_contents($qr_path, $pngData ?: $binary);
        query("UPDATE tb_anggota SET qrcode = '$qr_filename' WHERE id_anggota = '$id_anggota'");
        $anggota['qrcode'] = $qr_filename;
        $generated_saved = true;
        query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES (" . $_SESSION['user_id'] . ", 'Generate QR Code (simpan) untuk anggota ID: $id_anggota')");
    }
}

// Log aktivitas cetak
query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES (" . $_SESSION['user_id'] . ", 'Cetak QR Code anggota ID: $id_anggota')");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak QR Code - SIPNU Batola</title>
    
    <link rel="icon" type="image/png" href="../../assets/images/logo/sipnu-logo1.png">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/bootstrap.css">
    
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background-color: #f2f7ff;
            padding: 20px;
        }
        .qr-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            text-align: center;
        }
        .qr-header {
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }
        .qr-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .qr-subtitle {
            color: #666;
            font-size: 14px;
        }
        .qr-image {
            margin: 20px auto;
            max-width: 300px;
        }
        .qr-image img {
            width: 100%;
            height: auto;
            background: #ffffff;
            padding: 8%; /* visual padding saat ditampilkan */
            box-sizing: border-box;
        }
        .qr-actions { margin-top: 15px; }
        .qr-actions .btn { margin-right: 8px; }
        .qr-info {
            margin: 20px 0;
            text-align: left;
        }
        .qr-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .qr-info td {
            padding: 8px;
            border-bottom: 1px solid #eee;
        }
        .qr-info td:first-child {
            font-weight: bold;
            width: 40%;
        }
        .qr-footer {
            margin-top: 30px;
            font-size: 12px;
            color: #666;
        }
        .print-controls {
            margin-bottom: 20px;
            text-align: center;
        }
        @media print {
            body {
                background-color: #fff;
                padding: 0;
            }
            .qr-container {
                box-shadow: none;
                padding: 0;
            }
            .print-controls {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <?php if (!empty($generated_saved)): ?>
    <div class="alert alert-success">QR Code berhasil di-generate dan disimpan.</div>
    <?php endif; ?>
    <div class="print-controls">
        <button class="btn btn-primary" onclick="window.print()">Cetak QR Code</button>
        <a href="kta.php" class="btn btn-secondary">Kembali</a>
    </div>
    
    <div class="qr-container">
        <div class="qr-header">
            <div class="qr-title">QR Code Anggota</div>
            <div class="qr-subtitle"><?= $anggota['banom_singkatan'] ?? 'IPNU' ?> Kabupaten Barito Kuala</div>
        </div>
        
        <div class="qr-image">
            <?php if (isset($_GET['preview']) && $_GET['preview'] == '1'): ?>
                <img src="<?= htmlspecialchars($qr_url) ?>" alt="QR Code" onerror="this.onerror=null;this.src='<?= htmlspecialchars($fallback_url) ?>'">
            <?php elseif (!empty($anggota['qrcode']) && file_exists('../../uploads/qrcode/' . $anggota['qrcode']) && @getimagesize('../../uploads/qrcode/' . $anggota['qrcode']) !== false): ?>
                <img src="../../uploads/qrcode/<?= $anggota['qrcode'] ?>" alt="QR Code">
            <?php else: ?>
                <div class="alert alert-warning">QR Code tidak tersedia</div>
            <?php endif; ?>
        </div>
        <div class="qr-actions">
            <a class="btn btn-outline-primary" href="?id=<?= urlencode($id_anggota) ?>&preview=1&size=<?= $size_px ?>&ec=<?= $ec ?>">Preview</a>
            <a class="btn btn-outline-success" href="?id=<?= urlencode($id_anggota) ?>&download=png&size=<?= $size_px ?>&ec=<?= $ec ?>">Download PNG</a>
            <a class="btn btn-outline-success" href="?id=<?= urlencode($id_anggota) ?>&download=jpg&size=<?= $size_px ?>&ec=<?= $ec ?>">Download JPG</a>
            <a class="btn btn-primary" href="?id=<?= urlencode($id_anggota) ?>&save=1&size=<?= $size_px ?>&ec=<?= $ec ?>">Generate & Simpan</a>
        </div>
        
        <div class="qr-info">
            <table>
                <tr>
                    <td>No. Anggota</td>
                    <td><?= $anggota['no_anggota'] ?></td>
                </tr>
                <tr>
                    <td>Nama Lengkap</td>
                    <td><?= $anggota['nama_lengkap'] ?></td>
                </tr>
                <tr>
                    <td>Wilayah</td>
                    <td><?= $anggota['nama_wilayah'] ?? '-' ?></td>
                </tr>
                <tr>
                    <td>Status</td>
                    <td>
                        <?php
                        $badge_class = '';
                        switch($anggota['status_keanggotaan']) {
                            case 'Aktif': $badge_class = 'bg-success'; break;
                            case 'Tidak Aktif': $badge_class = 'bg-secondary'; break;
                            case 'Wafat': $badge_class = 'bg-dark'; break;
                            case 'Pindah': $badge_class = 'bg-warning'; break;
                        }
                        ?>
                        <span class="badge <?= $badge_class ?>"><?= $anggota['status_keanggotaan'] ?></span>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="qr-footer">
            <p>QR Code ini dapat digunakan untuk verifikasi keanggotaan pada kegiatan-kegiatan <?= $anggota['banom_singkatan'] ?? 'IPNU' ?> Kabupaten Barito Kuala.</p>
            <p>Dicetak pada: <?= date('d-m-Y H:i:s') ?></p>
        </div>
    </div>
    
    <?php if (!isset($_GET['preview'])): ?>
    <script>
        // Auto print kecuali saat preview
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 1000);
        };
    </script>
    <?php endif; ?>
</body>
</html>