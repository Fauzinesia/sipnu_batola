<?php
session_start();
require_once '../../config/koneksi.php';

// Cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit;
}

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Hapus foto jika ada
    $query_foto = query("SELECT foto FROM tb_anggota WHERE id_anggota = $id");
    $data_foto = fetch_assoc($query_foto);
    if ($data_foto && $data_foto['foto'] && file_exists('../../' . $data_foto['foto'])) {
        unlink('../../' . $data_foto['foto']);
    }
    
    // Hapus data
    $delete = query("DELETE FROM tb_anggota WHERE id_anggota = $id");
    
    if ($delete) {
        // Log aktivitas
        query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES (" . $_SESSION['user_id'] . ", 'Menghapus data anggota ID: $id')");
        $success = "Data anggota berhasil dihapus!";
    } else {
        $error = "Gagal menghapus data anggota!";
    }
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
    $where .= " AND id_wilayah = $filter_wilayah";
}
if ($filter_banom) {
    $where .= " AND id_banom = $filter_banom";
}

// Count total
$query_count = query("SELECT COUNT(*) as total FROM tb_anggota $where");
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
    <title>Data Anggota - SIPNU Batola</title>

    <link rel="icon" type="image/png" href="../assets/images/logo/sipnu-logo1.png">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/sipnu_batola/assets/css/bootstrap.css">
    <link rel="stylesheet" href="/sipnu_batola/assets/vendors/simple-datatables/style.css">
    <link rel="stylesheet" href="/sipnu_batola/assets/vendors/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="/sipnu_batola/assets/vendors/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="/sipnu_batola/assets/css/app.css">
    <link rel="stylesheet" href="/sipnu_batola/assets/css/custom-nu.css">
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
                            <h3>Data Anggota</h3>
                            <p class="text-subtitle text-muted">Manajemen data anggota PCNU Barito Kuala</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Data Anggota</li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>

                <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i><?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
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
                                    <a href="tambah.php" class="btn btn-primary">
                                        <i class="bi bi-plus-circle me-2"></i>Tambah Anggota
                                    </a>
                                    
                                    <!-- Dropdown Import/Export -->
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-arrow-down-up me-2"></i>Import/Export
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><h6 class="dropdown-header"><i class="bi bi-download me-2"></i>Import Data</h6></li>
                                            <li>
                                                <a class="dropdown-item" href="import.php">
                                                    <i class="bi bi-file-earmark-excel text-success me-2"></i>Import dari Excel
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><h6 class="dropdown-header"><i class="bi bi-upload me-2"></i>Export Data</h6></li>
                                            <li>
                                                <a class="dropdown-item" href="cetak.php?type=excel&search=<?= $search ?>&status=<?= $filter_status ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>" target="_blank">
                                                    <i class="bi bi-file-earmark-excel text-success me-2"></i>Export ke Excel
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="cetak.php?type=pdf&search=<?= $search ?>&status=<?= $filter_status ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>" target="_blank">
                                                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Export ke PDF
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item" href="cetak.php?type=print&search=<?= $search ?>&status=<?= $filter_status ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>" target="_blank">
                                                    <i class="bi bi-printer text-primary me-2"></i>Print Preview
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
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
                                            <a href="anggota.php" class="btn btn-secondary">
                                                <i class="bi bi-arrow-clockwise"></i> Reset
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Table -->
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th width="5%">No</th>
                                            <th>No. Anggota</th>
                                            <th>Nama Lengkap</th>
                                            <th>No. HP</th>
                                            <th>L/P</th>
                                            <th>Wilayah</th>
                                            <th>Banom</th>
                                            <th>Status</th>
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
                                                <td><?= $no++ ?></td>
                                                <td><strong><?= $anggota['no_anggota'] ?></strong></td>
                                                <td><?= $anggota['nama_lengkap'] ?></td>
                                                <td><?= $anggota['no_hp'] ?? '-' ?></td>
                                                <td><?= $anggota['jenis_kelamin'] ?></td>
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
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <a href="detail.php?id=<?= $anggota['id_anggota'] ?>" class="btn btn-info" title="Detail">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="edit.php?id=<?= $anggota['id_anggota'] ?>" class="btn btn-warning" title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="anggota.php?action=delete&id=<?= $anggota['id_anggota'] ?>" class="btn btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9" class="text-center py-4">
                                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ddd;"></i>
                                                    <p class="text-muted mt-2">Tidak ada data anggota</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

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
                </section>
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

    <script src="/sipnu_batola/assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="/sipnu_batola/assets/js/bootstrap.bundle.min.js"></script>
    <script src="/sipnu_batola/assets/js/main.js"></script>
</body>
</html>
