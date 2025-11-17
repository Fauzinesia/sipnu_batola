<?php
session_start();
require_once '../../config/koneksi.php';

// Cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit;
}

// Ambil data anggota
$where = "";
$preview = isset($_GET['preview']) && $_GET['preview'] == 1;

// Jika ada ID anggota spesifik
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id_anggota = clean($_GET['id']);
    $where = "WHERE a.id_anggota = '$id_anggota'";
} 
// Jika ada multiple ID dari form
elseif (isset($_POST['id_anggota']) && !empty($_POST['id_anggota'])) {
    $ids = array_map('clean', $_POST['id_anggota']);
    $id_list = "'" . implode("','", $ids) . "'";
    $where = "WHERE a.id_anggota IN ($id_list)";
}

// Jika tidak ada ID yang dipilih, kembali ke halaman KTA
if (empty($where)) {
    header('Location: kta.php?error=Pilih anggota yang akan dicetak KTA-nya');
    exit;
}

// Query data anggota dengan informasi banom lengkap
$query = query("
    SELECT a.*, 
           w.nama_wilayah,
           b.nama_banom,
           b.singkatan as banom_singkatan,
           b.logo_kiri,
           b.logo_kanan,
           b.warna_header,
           b.alamat as banom_alamat,
           b.email as banom_email,
           b.no_telp as banom_telp,
           b.keterangan as banom_keterangan,
           k.nama_kecamatan,
           d.nama_desa
    FROM tb_anggota a
    LEFT JOIN tb_wilayah w ON a.id_wilayah = w.id_wilayah
    LEFT JOIN tb_banom b ON a.id_banom = b.id_banom
    LEFT JOIN tb_kecamatan k ON a.id_kecamatan = k.id_kecamatan
    LEFT JOIN tb_desa d ON a.id_desa = d.id_desa
    $where
    ORDER BY a.nama_lengkap ASC
");

$data_anggota = fetch_all($query);

// Log aktivitas
if (!$preview) {
    $count = count($data_anggota);
    query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES (" . $_SESSION['user_id'] . ", 'Mencetak $count KTA anggota')");
}

// Data pengurus (hardcoded karena tabel tb_pengurus tidak ada)
$ketua = [
    'nama' => 'Ketua PCNU Barito Kuala',
    'ttd' => ''
];

$sekretaris = [
    'nama' => 'Sekretaris PCNU Barito Kuala',
    'ttd' => ''
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak KTA - SIPNU Batola</title>
    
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
        .kta-print-container {
            max-width: 100%;
            margin: 0 auto;
            padding: 0;
        }
        .kta-card {
            width: 8.56cm;
            height: 5.398cm;
            border: none;
            border-radius: 12px;
            padding: 8px;
            margin: 10px auto;
            position: relative;
            background-color: #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            page-break-inside: avoid;
            overflow: hidden;
            box-sizing: border-box;
        }
        .kta-header {
            display: flex;
            align-items: center;
            margin-bottom: 6px;
            padding: 4px;
            border-radius: 6px;
        }
        .kta-logo-left {
            width: 30px;
            height: 30px;
            margin-right: 3px;
            object-fit: contain;
        }
        .kta-logo-right {
            width: 30px;
            height: 30px;
            margin-left: 3px;
            object-fit: contain;
        }
        .kta-title {
            font-size: 10px;
            font-weight: bold;
            text-align: center;
            flex-grow: 1;
            line-height: 1.2;
            color: white;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }
        .kta-content {
            display: flex;
            margin-bottom: 5px;
        }
        .kta-photo {
            width: 2.2cm;
            height: 2.7cm;
            border: none;
            border-radius: 6px;
            margin-right: 6px;
            background-color: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            color: #999;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .kta-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 6px;
        }
        .kta-info {
            flex-grow: 1;
            font-size: 8px;
        }
        .kta-info table {
            width: 100%;
        }
        .kta-info td {
            padding: 1px 0;
            vertical-align: top;
            line-height: 1.2;
        }
        .kta-info td:first-child {
            width: 60px;
            font-weight: 600;
            color: #555;
        }
        .kta-qr {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 1.6cm;
            height: 1.6cm;
            border: none;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .kta-qr img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .kta-footer {
            position: absolute;
            bottom: 5px;
            left: 5px;
            right: 55px; /* Memberikan ruang untuk QR code */
            font-size: 6px;
            text-align: center;
            font-style: italic;
            color: #666;
            line-height: 1.1;
        }
        .kta-back {
            background-color: #f9f9f9;
        }
        .kta-back-content {
            padding: 10px;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
            font-size: 8px;
        }
        .kta-back-title {
            font-weight: bold;
            text-align: center;
            margin-bottom: 5px;
            font-size: 10px;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 3px;
        }
        .kta-back-text {
            text-align: justify;
            margin-bottom: 5px;
            line-height: 1.3;
            flex-grow: 1;
        }
        .kta-print-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            margin: 0 auto;
            max-width: 100%;
        }
        .print-controls {
            margin-bottom: 20px;
            text-align: center;
        }
        .kta-contact-info {
            position: absolute;
            bottom: 25px;
            left: 5px;
            right: 5px;
            font-size: 6px;
            text-align: center;
            color: #666;
            background-color: rgba(255,255,255,0.8);
            padding: 3px;
            border-radius: 4px;
            line-height: 1.1;
        }
        @media print {
            body {
                background-color: #fff;
                padding: 0;
                margin: 0;
            }
            .print-controls {
                display: none !important;
            }
            .kta-card {
                box-shadow: none;
                margin: 0;
                page-break-after: always;
                width: 8.56cm;
                height: 5.398cm;
                border: 1px solid #ddd;
            }
            .kta-print-container {
                display: block;
                padding: 0;
                margin: 0;
            }
        }
        
        /* Responsivitas untuk tampilan mobile */
        @media screen and (max-width: 768px) {
            .kta-print-container {
                padding: 0;
            }
            .kta-card {
                width: 100%;
                max-width: 8.56cm;
                height: auto;
                min-height: 5.398cm;
                margin: 10px auto;
            }
        }
    </style>
</head>
<body>
    <div class="print-controls">
        <button class="btn btn-primary" onclick="window.print()">Cetak KTA</button>
        <a href="kta.php" class="btn btn-secondary">Kembali</a>
    </div>
    
    <div class="kta-print-container">
        <?php foreach($data_anggota as $anggota): ?>
        <!-- KTA Depan -->
        <div class="kta-card">
            <?php
            // Tentukan warna header berdasarkan sumber data anggota
            $header_color = '#0046ad'; // Default biru
            
            // Jika anggota dari tb_wilayah, gunakan warna hijau
            if (!empty($anggota['id_wilayah']) && empty($anggota['id_banom'])) {
                $header_color = '#008000'; // Hijau untuk anggota dari tb_wilayah
            } 
            // Jika anggota dari banom, gunakan warna dari banom
            elseif (!empty($anggota['warna_header'])) {
                $header_color = $anggota['warna_header'];
            }
            ?>
            <div class="kta-header" style="background-color: <?= $header_color ?>; background-image: linear-gradient(135deg, <?= $header_color ?>, <?= $header_color ?>99);">
                <?php 
                // Tentukan logo berdasarkan sumber data anggota
                if (!empty($anggota['id_banom'])):
                    // Gunakan path dari kolom logo_kiri (sudah include 'uploads/banom/' pada data contoh)
                    $logo_left_rel = '';
                    if (!empty($anggota['logo_kiri'])) {
                        $logo_left_rel = (strpos($anggota['logo_kiri'], 'uploads/banom/') === 0) ? $anggota['logo_kiri'] : ('uploads/banom/' . $anggota['logo_kiri']);
                    }
                    $logo_left_fs = !empty($logo_left_rel) ? ('../../' . $logo_left_rel) : '';
                    if (!empty($logo_left_fs) && file_exists($logo_left_fs)): ?>
                        <img src="../../<?= $logo_left_rel ?>" alt="Logo Banom" class="kta-logo-left">
                    <?php else: ?>
                        <img src="../../assets/images/logo/logo_nu.png" alt="Logo NU" class="kta-logo-left">
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Untuk anggota dari tb_wilayah, selalu gunakan logo NU -->
                    <img src="../../assets/images/logo/logo_nu.png" alt="Logo NU" class="kta-logo-left">
                <?php endif; ?>
                
                <div class="kta-title">
                    KARTU TANDA ANGGOTA<br>
                    <?= strtoupper($anggota['banom_singkatan'] ?? 'IPNU') ?> KABUPATEN BARITO KUALA
                </div>
                
                <?php 
                $logo_right_rel = '';
                if (!empty($anggota['logo_kanan'])) {
                    $logo_right_rel = (strpos($anggota['logo_kanan'], 'uploads/banom/') === 0) ? $anggota['logo_kanan'] : ('uploads/banom/' . $anggota['logo_kanan']);
                }
                if (!empty($logo_right_rel) && file_exists('../../' . $logo_right_rel)): ?>
                    <img src="../../<?= $logo_right_rel ?>" alt="Logo Kanan" class="kta-logo-right">
                <?php endif; ?>
            </div>
            <div class="kta-content">
                <div class="kta-photo">
                    <?php if (!empty($anggota['foto']) && file_exists('../../uploads/anggota/' . $anggota['foto'])): ?>
                        <img src="../../uploads/anggota/<?= $anggota['foto'] ?>" alt="Foto">
                    <?php else: ?>
                        No Photo
                    <?php endif; ?>
                </div>
                <div class="kta-info">
                    <table>
                        <tr>
                            <td>No. Anggota</td>
                            <td>: <?= $anggota['no_anggota'] ?></td>
                        </tr>
                        <tr>
                            <td>Nama</td>
                            <td>: <?= $anggota['nama_lengkap'] ?></td>
                        </tr>
                        <tr>
                            <td>Tempat, Tgl Lahir</td>
                            <td>: <?= $anggota['tempat_lahir'] ?>, <?= date('d-m-Y', strtotime($anggota['tanggal_lahir'])) ?></td>
                        </tr>
                        <tr>
                            <td>Alamat</td>
                            <td>: <?= $anggota['alamat'] ?></td>
                        </tr>
                        <tr>
                            <td>Desa/Wilayah</td>
                            <td>: <?= $anggota['nama_desa'] ?? '-' ?> / <?= $anggota['nama_wilayah'] ?? '-' ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <?php if (!empty($anggota['banom_alamat']) || !empty($anggota['banom_email']) || !empty($anggota['banom_telp'])): ?>
            <div class="kta-contact-info">
                <?php if (!empty($anggota['banom_alamat'])): ?>
                    <?= $anggota['banom_alamat'] ?><br>
                <?php endif; ?>
                <?php if (!empty($anggota['banom_email']) || !empty($anggota['banom_telp'])): ?>
                    <?= !empty($anggota['banom_email']) ? 'Email: '.$anggota['banom_email'] : '' ?>
                    <?= (!empty($anggota['banom_email']) && !empty($anggota['banom_telp'])) ? ' | ' : '' ?>
                    <?= !empty($anggota['banom_telp']) ? 'Telp: '.$anggota['banom_telp'] : '' ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="kta-footer">
                KTA ini berlaku selama masa keanggotaan aktif
            </div>
            
            <?php if (!empty($anggota['qrcode']) && file_exists('../../uploads/qrcode/' . $anggota['qrcode'])): ?>
            <div class="kta-qr">
                <img src="../../uploads/qrcode/<?= $anggota['qrcode'] ?>" alt="QR Code">
            </div>
            <?php endif; ?>
        </div>
        
        <!-- KTA Belakang -->
        <div class="kta-card kta-back">
            <div class="kta-back-content">
                <div class="kta-back-title">KETENTUAN ANGGOTA</div>
                <div class="kta-back-text">
                    1. Kartu ini adalah bukti keanggotaan resmi <?= $anggota['banom_singkatan'] ?? 'IPNU' ?> Kabupaten Barito Kuala.<br>
                    2. Pemegang kartu wajib mematuhi AD/ART dan peraturan organisasi.<br>
                    3. Kartu ini tidak dapat dipindahtangankan.<br>
                    4. Apabila kartu ini hilang, segera laporkan ke pengurus untuk mendapatkan penggantian.<br>
                    5. Kartu ini berlaku selama masa keanggotaan aktif.<br>
                    6. Pemegang kartu berhak mengikuti kegiatan-kegiatan yang diselenggarakan oleh <?= $anggota['banom_singkatan'] ?? 'IPNU' ?> Kabupaten Barito Kuala.
                </div>
                
                <div class="kta-back-title">IDENTITAS ORGANISASI</div>
                <div class="kta-back-text">
                    <?= $anggota['nama_banom'] ?? 'IPNU' ?> Kabupaten Barito Kuala<br>
                    <?php if (!empty($anggota['banom_keterangan'])): ?>
                    <?= nl2br($anggota['banom_keterangan']) ?><br>
                    <?php endif; ?>
                    <?php if (!empty($anggota['banom_alamat'])): ?>
                    Sekretariat: <?= $anggota['banom_alamat'] ?><br>
                    <?php endif; ?>
                    <?php if (!empty($anggota['banom_email'])): ?>
                    Email: <?= $anggota['banom_email'] ?><br>
                    <?php endif; ?>
                    <?php if (!empty($anggota['banom_telp'])): ?>
                    Telp: <?= $anggota['banom_telp'] ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <script>
        // Auto print jika bukan preview
        <?php if (!$preview): ?>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 1000);
        };
        <?php endif; ?>
    </script>
</body>
</html>