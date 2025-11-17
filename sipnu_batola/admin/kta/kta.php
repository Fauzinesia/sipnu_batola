<?php
session_start();
require_once '../../config/koneksi.php';

// Cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit;
}

// Generate QR Code
if (isset($_GET['generate_qr']) && !empty($_GET['generate_qr'])) {
    $id_anggota = $_GET['generate_qr'];

    // Ambil data anggota
    $query_anggota = query("SELECT * FROM tb_anggota WHERE id_anggota = '$id_anggota'");
    $data_anggota = fetch_assoc($query_anggota);
    if (!$data_anggota) {
        header("Location: kta.php?error=Anggota tidak ditemukan");
        exit();
    }

    // Normalisasi dan siapkan data QR
    $qr_data_raw = "ID: " . ($data_anggota['id_anggota'] ?? '') . "\nNama: " . ($data_anggota['nama_lengkap'] ?? '');
    if (!mb_check_encoding($qr_data_raw, 'UTF-8')) {
        $qr_data_raw = mb_convert_encoding($qr_data_raw, 'UTF-8');
    }
    $qr_data = preg_replace("/\r\n|\r|\n/", "\n", trim($qr_data_raw));
    if ($qr_data === '') {
        header("Location: kta.php?error=Data QR tidak valid");
        exit();
    }

    // Parameter QR: size minimal 300px, EC=H, margin 10%, kontras tinggi
    $size_px   = 300;
    $ec_level  = 'H';
    $margin_px = (int)round($size_px * 0.10);
    $params = [
        'chs'  => $size_px . 'x' . $size_px,
        'cht'  => 'qr',
        'chl'  => $qr_data,
        'choe' => 'UTF-8',
        'chld' => $ec_level . '|' . $margin_px,
        'chco' => '000000',
        'chf'  => 'bg,s,ffffff'
    ];
    $qr_url = 'https://chart.googleapis.com/chart?' . http_build_query($params);

    // Direktori simpan
    $qr_dir = "../../uploads/qrcode/";
    if (!file_exists($qr_dir)) {
        mkdir($qr_dir, 0777, true);
    }
    $qr_filename = "qrcode_" . time() . "_" . uniqid() . ".png";
    $qr_path = $qr_dir . $qr_filename;

    // Ambil gambar QR dari layanan eksternal dengan fallback cURL jika perlu
    $qr_image = @file_get_contents($qr_url);
    if ($qr_image === false && function_exists('curl_init')) {
        $ch = curl_init($qr_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        $qr_image = curl_exec($ch);
        curl_close($ch);
    }
    // Fallback ke layanan alternatif jika tetap gagal
    if ($qr_image === false) {
        $alt_params = [
            'size'   => $size_px . 'x' . $size_px,
            'data'   => $qr_data,
            'ecc'    => $ec_level,
            'margin' => $margin_px
        ];
        $alt_url = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query($alt_params);
        $qr_image = @file_get_contents($alt_url);
        if ($qr_image === false && function_exists('curl_init')) {
            $ch = curl_init($alt_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            $qr_image = curl_exec($ch);
            curl_close($ch);
        }
    }
    if ($qr_image === false) {
        header("Location: kta.php?error=Gagal mengambil QR dari layanan eksternal");
        exit();
    }

    // Validasi output: jika gagal decode, coba layanan alternatif; tulis PNG terjamin
    $pngData = false;
    if (function_exists('imagecreatefromstring')) {
        $im = @imagecreatefromstring($qr_image);
        if ($im === false) {
            // Coba layanan alternatif
            $alt_params = [
                'size'   => $size_px . 'x' . $size_px,
                'data'   => $qr_data,
                'ecc'    => $ec_level,
                'margin' => $margin_px
            ];
            $alt_url = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query($alt_params);
            $qr_image = @file_get_contents($alt_url);
            if ($qr_image === false && function_exists('curl_init')) {
                $ch = curl_init($alt_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
                curl_setopt($ch, CURLOPT_TIMEOUT, 20);
                $qr_image = curl_exec($ch);
                curl_close($ch);
            }
            $im = @imagecreatefromstring($qr_image);
        }
        if ($im !== false) {
            ob_start();
            imagepng($im);
            $pngData = ob_get_clean();
            imagedestroy($im);
        }
    }
    if ($pngData !== false) {
        file_put_contents($qr_path, $pngData);
    } else {
        // Jika GD tidak tersedia atau tetap gagal, simpan data mentah
        file_put_contents($qr_path, $qr_image);
    }

    // Update database dengan nama file QR
    query("UPDATE tb_anggota SET qrcode = '$qr_filename' WHERE id_anggota = '$id_anggota'");

    // Log aktivitas
    query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES (" . $_SESSION['user_id'] . ", 'Generate QR Code untuk anggota ID: $id_anggota')");

    // Kembali ke halaman KTA
    header("Location: kta.php?success=QR Code berhasil dibuat");
    exit();
}

// Activate/Deactivate Member
if (isset($_GET['activate']) && !empty($_GET['activate'])) {
    $id_anggota = $_GET['activate'];
    query("UPDATE tb_anggota SET status_keanggotaan = 'Aktif' WHERE id_anggota = '$id_anggota'");
    
    // Log aktivitas
    query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES (" . $_SESSION['user_id'] . ", 'Mengaktifkan anggota ID: $id_anggota')");
    
    header("Location: kta.php?success=Anggota berhasil diaktifkan");
    exit();
}

if (isset($_GET['deactivate']) && !empty($_GET['deactivate'])) {
    $id_anggota = $_GET['deactivate'];
    query("UPDATE tb_anggota SET status_keanggotaan = 'Tidak Aktif' WHERE id_anggota = '$id_anggota'");
    
    // Log aktivitas
    query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES (" . $_SESSION['user_id'] . ", 'Menonaktifkan anggota ID: $id_anggota')");
    
    header("Location: kta.php?success=Anggota berhasil dinonaktifkan");
    exit();
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Search & Filter
$search = isset($_GET['search']) ? clean($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? clean($_GET['status']) : '';
$filter_wilayah = isset($_GET['wilayah']) ? (int)$_GET['wilayah'] : 0;
$filter_banom = isset($_GET['banom']) ? (int)$_GET['banom'] : 0;

// Build query
$where = "WHERE 1=1";
if ($search) {
    $where .= " AND (nama_lengkap LIKE '%$search%' OR nik LIKE '%$search%' OR no_anggota LIKE '%$search%')";
}
if ($filter_status) {
    $where .= " AND status_keanggotaan = '$filter_status'";
}
if ($filter_wilayah) {
    $where .= " AND a.id_wilayah = $filter_wilayah";
}
if ($filter_banom) {
    $where .= " AND a.id_banom = $filter_banom";
}

// Count total
$query_count = query("SELECT COUNT(*) as total FROM tb_anggota a $where");
$total_data = fetch_assoc($query_count)['total'];
$total_pages = ceil($total_data / $limit);

// Get data
$query_anggota = query("
    SELECT a.*, 
           w.nama_wilayah,
           b.singkatan as banom_singkatan,
           k.nama_kecamatan
    FROM tb_anggota a
    LEFT JOIN tb_wilayah w ON a.id_wilayah = w.id_wilayah
    LEFT JOIN tb_banom b ON a.id_banom = b.id_banom
    LEFT JOIN tb_kecamatan k ON a.id_kecamatan = k.id_kecamatan
    $where
    ORDER BY a.tanggal_daftar DESC
    LIMIT $start, $limit
");
$data_anggota = fetch_all($query_anggota);

// Get filter options
$query_wilayah = query("SELECT * FROM tb_wilayah ORDER BY nama_wilayah");
$list_wilayah = fetch_all($query_wilayah);

$query_banom = query("SELECT * FROM tb_banom ORDER BY nama_banom");
$list_banom = fetch_all($query_banom);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Tanda Anggota - SIPNU Batola</title>

    <link rel="icon" type="image/png" href="../../assets/images/logo/sipnu-logo1.png">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/bootstrap.css">
    <link rel="stylesheet" href="../../assets/vendors/simple-datatables/style.css">
    <link rel="stylesheet" href="../../assets/vendors/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="../../assets/vendors/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/app.css">
    <link rel="stylesheet" href="../../assets/css/custom-nu.css">
    
    <style>
        .kta-card {
            width: 8.56cm;
            height: 5.398cm;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 10px;
            margin: 10px;
            position: relative;
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            page-break-inside: avoid;
        }
        .kta-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        .kta-logo {
            width: 50px;
            height: 50px;
            margin-right: 10px;
        }
        .kta-title {
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            flex-grow: 1;
        }
        .kta-content {
            display: flex;
        }
        .kta-photo {
            width: 2.5cm;
            height: 3cm;
            border: 1px solid #ddd;
            margin-right: 10px;
            background-color: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: #999;
        }
        .kta-info {
            flex-grow: 1;
            font-size: 10px;
        }
        .kta-info table {
            width: 100%;
        }
        .kta-info td {
            padding: 2px 0;
            vertical-align: top;
        }
        .kta-info td:first-child {
            width: 70px;
        }
        .kta-qr {
            position: absolute;
            bottom: 10px;
            right: 10px;
            width: 1.5cm;
            height: 1.5cm;
            border: 1px solid #ddd;
        }
        @media print {
            body {
                background-color: #fff;
            }
            .card, .page-heading, .dataTable-wrapper, .pagination, .alert, .filters {
                display: none !important;
            }
            .kta-print-container {
                display: flex !important;
                flex-wrap: wrap;
                justify-content: center;
            }
        }
    </style>
</head>

<body>
    <div id="app">
        <?php include '../../includes/sidebar.php'; ?>
        
        <div id="main">
            <header class="mb-3">
                <a href="#" class="burger-btn d-block d-xl-none">
                    <i class="bi bi-justify fs-3"></i>
                </a>
            </header>

            <div class="page-heading">
                <div class="page-title">
                    <div class="row">
                        <div class="col-12 col-md-6 order-md-1 order-last">
                            <h3>Kartu Tanda Anggota</h3>
                            <p class="text-subtitle text-muted">Cetak KTA dan Kelola Barcode Anggota</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">KTA</li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i><?= $_GET['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i><?= $_GET['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <section class="section">
                    <div class="card">
                        <div class="card-header">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="card-title">Daftar Anggota (<?= number_format($total_data) ?> data)</h5>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="button" class="btn btn-primary" id="btnCetakKTA" onclick="cetakKTATerpilih()">
                                        <i class="bi bi-printer me-2"></i>Cetak KTA Terpilih
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Filter & Search -->
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <form method="GET" action="" class="row g-2">
                                        <div class="col-md-3">
                                            <input type="text" name="search" class="form-control" placeholder="Cari nama/NIK/No Anggota..." value="<?= $search ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <select name="status" class="form-select">
                                                <option value="">Semua Status</option>
                                                <option value="Aktif" <?= $filter_status == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                                <option value="Tidak Aktif" <?= $filter_status == 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                                                <option value="Wafat" <?= $filter_status == 'Wafat' ? 'selected' : '' ?>>Wafat</option>
                                                <option value="Pindah" <?= $filter_status == 'Pindah' ? 'selected' : '' ?>>Pindah</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select name="wilayah" class="form-select">
                                                <option value="">Semua Wilayah</option>
                                                <?php foreach($list_wilayah as $w): ?>
                                                <option value="<?= $w['id_wilayah'] ?>" <?= $filter_wilayah == $w['id_wilayah'] ? 'selected' : '' ?>><?= $w['nama_wilayah'] ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select name="banom" class="form-select">
                                                <option value="">Semua Banom</option>
                                                <?php foreach($list_banom as $bn): ?>
                                                <option value="<?= $bn['id_banom'] ?>" <?= $filter_banom == $bn['id_banom'] ? 'selected' : '' ?>><?= $bn['singkatan'] ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <button type="submit" class="btn btn-primary me-1">
                                                <i class="bi bi-search"></i> Filter
                                            </button>
                                            <a href="kta.php" class="btn btn-secondary">
                                                <i class="bi bi-arrow-clockwise"></i> Reset
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Table -->
                            <div class="table-responsive">
                                <form action="cetak_kta.php" method="post" id="form-cetak">
                                    <div class="mb-3">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-printer me-2"></i>Cetak KTA Terpilih
                                        </button>
                                    </div>
                                    <table class="table table-hover table-striped">
                                        <thead>
                                            <tr>
                                                <th width="30px">
                                                    <input type="checkbox" id="check-all">
                                                </th>
                                                <th>No. Anggota</th>
                                                <th>Nama</th>
                                                <th>Wilayah</th>
                                                <th>Banom</th>
                                                <th>Status</th>
                                                <th>QR Code</th>
                                                <th width="15%">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($data_anggota)): ?>
                                                <?php 
                                                $no = $start + 1;
                                                foreach($data_anggota as $anggota): 
                                                ?>
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" name="id_anggota[]" value="<?= $anggota['id_anggota'] ?>" class="check-item">
                                                    </td>
                                                    <td><strong><?= $anggota['no_anggota'] ?></strong></td>
                                                    <td><?= $anggota['nama_lengkap'] ?></td>
                                                    <td><?= $anggota['nama_wilayah'] ?? '-' ?></td>
                                                    <td><?= $anggota['banom_singkatan'] ?? '-' ?></td>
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
                                                    <td>
                                                        <?php if (!empty($anggota['qrcode'])): ?>
                                                            <button type="button" class="btn btn-sm btn-info view-qr" data-qr="<?= $anggota['qrcode'] ?>" data-id="<?= $anggota['id_anggota'] ?>" data-nama="<?= $anggota['nama_lengkap'] ?>">
                                                                <i class="bi bi-qr-code"></i> Lihat QR
                                                            </button>
                                                            <a href="cetak_qrcode.php?id=<?= $anggota['id_anggota'] ?>" class="btn btn-sm btn-secondary" target="_blank">
                                                                <i class="bi bi-printer"></i> Cetak QR
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="kta.php?generate_qr=<?= $anggota['id_anggota'] ?>" class="btn btn-sm btn-warning">
                                                                <i class="bi bi-qr-code-scan"></i> Generate QR
                                                            </a>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <a href="cetak_kta.php?id=<?= $anggota['id_anggota'] ?>" class="btn btn-primary" target="_blank" title="Cetak KTA">
                                                                <i class="bi bi-printer"></i>
                                                            </a>
                                                            <button type="button" class="btn btn-info preview-kta" data-id="<?= $anggota['id_anggota'] ?>" title="Preview KTA">
                                                                <i class="bi bi-eye"></i>
                                                            </button>
                                                            <?php if ($anggota['status_keanggotaan'] == 'Aktif'): ?>
                                                                <a href="kta.php?deactivate=<?= $anggota['id_anggota'] ?>" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menonaktifkan anggota ini?')" title="Nonaktifkan">
                                                                    <i class="bi bi-x-circle"></i>
                                                                </a>
                                                            <?php else: ?>
                                                                <a href="kta.php?activate=<?= $anggota['id_anggota'] ?>" class="btn btn-success" onclick="return confirm('Apakah Anda yakin ingin mengaktifkan anggota ini?')" title="Aktifkan">
                                                                    <i class="bi bi-check-circle"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="8" class="text-center py-4">
                                                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ddd;"></i>
                                                        <p class="text-muted mt-2">Tidak ada data anggota</p>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </form>
                                
                                <!-- Pagination -->
                                <?php if ($total_pages > 1): ?>
                                <nav aria-label="Page navigation">
                                    <ul class="pagination justify-content-center">
                                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= $search ?>&status=<?= $filter_status ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>">Previous</a>
                                        </li>
                                        
                                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                            <?php if($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                                    <a class="page-link" href="?page=<?= $i ?>&search=<?= $search ?>&status=<?= $filter_status ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>"><?= $i ?></a>
                                                </li>
                                            <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        
                                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= $search ?>&status=<?= $filter_status ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
            
            <!-- QR Code Modal -->
            <div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="qrModalLabel">QR Code Anggota</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body text-center">
                            <h6 id="qr-anggota-name"></h6>
                            <p id="qr-anggota-id"></p>
                            <img id="qr-image" src="" alt="QR Code" class="img-fluid" style="max-width: 300px;">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                            <a id="print-qr-link" href="#" class="btn btn-primary" target="_blank">Cetak QR Code</a>
                        </div>
                    </div>
                </div>
            </div>

            <footer>
                <div class="footer clearfix mb-0 text-muted">
                    <div class="float-start">
                        <p>2025 &copy; SIPNU Batola</p>
                    </div>
                    <div class="float-end">
                        <p>PCNU Barito Kuala</p>
                    </div>
                </div>
            </footer>
        </div>
    </div>
    
    <script src="../../assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/vendors/simple-datatables/simple-datatables.js"></script>
    <script src="../../assets/js/main.js"></script>
    
    <script>
        // Fungsi untuk memeriksa dan mencetak KTA terpilih
        function cetakKTATerpilih() {
            const checkboxes = document.querySelectorAll('.check-item:checked');
            if (checkboxes.length === 0) {
                alert('Pilih minimal satu anggota yang akan dicetak KTA-nya');
                return false;
            }
            document.getElementById('form-cetak').submit();
        }
        
        // Check all checkboxes
        document.getElementById('check-all').addEventListener('change', function() {
            const checkItems = document.getElementsByClassName('check-item');
            for (let i = 0; i < checkItems.length; i++) {
                checkItems[i].checked = this.checked;
            }
        });
        
        // QR Code Modal
        const viewQrButtons = document.getElementsByClassName('view-qr');
        for (let i = 0; i < viewQrButtons.length; i++) {
            viewQrButtons[i].addEventListener('click', function() {
                const qrCode = this.getAttribute('data-qr');
                const id = this.getAttribute('data-id');
                const nama = this.getAttribute('data-nama');
                
                document.getElementById('qr-anggota-name').textContent = nama;
                document.getElementById('qr-anggota-id').textContent = 'ID: ' + id;
                document.getElementById('qr-image').src = '../../uploads/qrcode/' + qrCode;
                document.getElementById('print-qr-link').href = 'cetak_qrcode.php?id=' + id;
                
                const qrModal = new bootstrap.Modal(document.getElementById('qrModal'));
                qrModal.show();
            });
        }
        
        // Preview KTA
        const previewButtons = document.getElementsByClassName('preview-kta');
        for (let i = 0; i < previewButtons.length; i++) {
            previewButtons[i].addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                window.open('cetak_kta.php?id=' + id + '&preview=1', '_blank');
            });
        }
    </script>
</body>

</html>