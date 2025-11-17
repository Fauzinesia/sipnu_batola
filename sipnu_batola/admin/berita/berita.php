<?php
session_start();
require_once '../../config/koneksi.php';

// Cek login dan role (admin dan operator bisa akses)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'operator'])) {
    header('Location: ../../login.php');
    exit;
}

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_berita = (int)$_GET['id'];
    $berita = fetch_assoc(query("SELECT thumbnail FROM tb_berita WHERE id_berita = $id_berita"));
    
    if ($berita) {
        // Hapus semua foto terkait
        $fotos = query("SELECT file_foto FROM tb_berita_foto WHERE id_berita = $id_berita");
        while ($foto = fetch_assoc($fotos)) {
            if (file_exists('../../uploads/berita/' . $foto['file_foto'])) {
                unlink('../../uploads/berita/' . $foto['file_foto']);
            }
        }
        query("DELETE FROM tb_berita_foto WHERE id_berita = $id_berita");
        
        // Hapus thumbnail
        if ($berita['thumbnail'] && file_exists('../../uploads/berita/' . $berita['thumbnail'])) {
            unlink('../../uploads/berita/' . $berita['thumbnail']);
        }
        
        // Hapus berita
        $delete = query("DELETE FROM tb_berita WHERE id_berita = $id_berita");
        
        if ($delete) {
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menghapus berita ID: $id_berita')");
            $success = "Berita berhasil dihapus!";
        } else {
            $error = "Gagal menghapus berita!";
        }
    }
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Search & Filter
$search = isset($_GET['search']) ? clean($_GET['search']) : '';
$filter_kategori = isset($_GET['kategori']) ? clean($_GET['kategori']) : '';
$filter_wilayah = isset($_GET['wilayah']) ? (int)$_GET['wilayah'] : 0;
$filter_banom = isset($_GET['banom']) ? (int)$_GET['banom'] : 0;

// Build query
$where = "WHERE 1=1";
if ($search) {
    $where .= " AND (b.judul LIKE '%$search%' OR b.isi LIKE '%$search%' OR b.penulis LIKE '%$search%')";
}
if ($filter_kategori) {
    $where .= " AND b.kategori = '$filter_kategori'";
}
if ($filter_wilayah) {
    $where .= " AND b.id_wilayah = $filter_wilayah";
}
if ($filter_banom) {
    $where .= " AND b.id_banom = $filter_banom";
}

// Count total
$query_count = query("SELECT COUNT(*) as total FROM tb_berita b $where");
$total_data = fetch_assoc($query_count)['total'];
$total_pages = ceil($total_data / $limit);

// Get data berita
$query_berita = query("SELECT b.*, 
                        ba.nama_banom, ba.singkatan,
                        w.nama_wilayah, w.tipe_wilayah,
                        u.nama as nama_pembuat,
                        (SELECT COUNT(*) FROM tb_berita_foto WHERE id_berita = b.id_berita) as total_foto
                        FROM tb_berita b
                        LEFT JOIN tb_banom ba ON b.id_banom = ba.id_banom
                        LEFT JOIN tb_wilayah w ON b.id_wilayah = w.id_wilayah
                        LEFT JOIN tb_user u ON b.dibuat_oleh = u.id_user
                        $where
                        ORDER BY b.tanggal_berita DESC, b.created_at DESC
                        LIMIT $start, $limit");
$data_berita = fetch_all($query_berita);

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
    <title>Data Berita - SIPNU Batola</title>

    <link rel="icon" type="image/png" href="../assets/images/logo/sipnu-logo1.png">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/sipnu_batola/assets/css/bootstrap.css">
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
                            <h3>Data Berita & Kegiatan</h3>
                            <p class="text-subtitle text-muted">Manajemen berita, kegiatan, dan pengumuman NU</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Berita</li>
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
                                    <h5 class="card-title">Daftar Berita (<?= number_format($total_data) ?> berita)</h5>
                                </div>
                                <div class="col-md-6 text-end">
                                    <a href="tambah.php" class="btn btn-primary">
                                        <i class="bi bi-plus-circle me-2"></i>Tambah Berita
                                    </a>
                                    
                                    <!-- Dropdown Export -->
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-upload me-2"></i>Export
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><h6 class="dropdown-header"><i class="bi bi-upload me-2"></i>Export Data</h6></li>
                                            <li>
                                                <a class="dropdown-item" href="cetak.php?type=excel&search=<?= $search ?>&kategori=<?= $filter_kategori ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>" target="_blank">
                                                    <i class="bi bi-file-earmark-excel text-success me-2"></i>Export ke Excel
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="cetak.php?type=pdf&search=<?= $search ?>&kategori=<?= $filter_kategori ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>" target="_blank">
                                                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Export ke PDF
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item" href="cetak.php?type=print&search=<?= $search ?>&kategori=<?= $filter_kategori ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>" target="_blank">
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
                                            <input type="text" name="search" class="form-control" placeholder="Cari judul/penulis..." value="<?= $search ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <select name="kategori" class="form-select">
                                                <option value="">Semua Kategori</option>
                                                <option value="Berita" <?= $filter_kategori == 'Berita' ? 'selected' : '' ?>>Berita</option>
                                                <option value="Kegiatan" <?= $filter_kategori == 'Kegiatan' ? 'selected' : '' ?>>Kegiatan</option>
                                                <option value="Pengumuman" <?= $filter_kategori == 'Pengumuman' ? 'selected' : '' ?>>Pengumuman</option>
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
                                            <a href="berita.php" class="btn btn-secondary">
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
                                            <th width="10%">Thumbnail</th>
                                            <th>Judul Berita</th>
                                            <th>Kategori</th>
                                            <th>Tanggal</th>
                                            <th>Organisasi</th>
                                            <th>Foto</th>
                                            <th width="15%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($data_berita)): ?>
                                            <?php 
                                            $no = $start + 1;
                                            foreach($data_berita as $berita): 
                                            ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td>
                                                    <?php if ($berita['thumbnail']): ?>
                                                    <img src="../../uploads/berita/<?= $berita['thumbnail'] ?>" alt="Thumbnail" class="img-thumbnail" style="width: 80px; height: 60px; object-fit: cover;">
                                                    <?php else: ?>
                                                    <div class="bg-light text-center d-flex align-items-center justify-content-center" style="width: 80px; height: 60px;">
                                                        <i class="bi bi-image text-muted" style="font-size: 1.5rem;"></i>
                                                    </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?= $berita['judul'] ?></strong><br>
                                                    <small class="text-muted">
                                                        <i class="bi bi-person"></i> <?= $berita['penulis'] ?: $berita['nama_pembuat'] ?>
                                                        <?php if ($berita['tempat']): ?>
                                                        <span class="ms-2"><i class="bi bi-geo-alt"></i> <?= $berita['tempat'] ?></span>
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <?php
                                                    $badge_class = '';
                                                    switch($berita['kategori']) {
                                                        case 'Berita': $badge_class = 'bg-primary'; break;
                                                        case 'Kegiatan': $badge_class = 'bg-success'; break;
                                                        case 'Pengumuman': $badge_class = 'bg-warning'; break;
                                                    }
                                                    ?>
                                                    <span class="badge <?= $badge_class ?>"><?= $berita['kategori'] ?></span>
                                                </td>
                                                <td>
                                                    <small><?= date('d M Y', strtotime($berita['tanggal_berita'])) ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($berita['singkatan']): ?>
                                                    <span class="badge bg-info"><?= $berita['singkatan'] ?></span>
                                                    <?php elseif ($berita['nama_wilayah']): ?>
                                                    <span class="badge bg-secondary"><?= $berita['tipe_wilayah'] ?></span>
                                                    <?php else: ?>
                                                    <small class="text-muted">PCNU</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark">
                                                        <i class="bi bi-images"></i> <?= $berita['total_foto'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <a href="detail.php?id=<?= $berita['id_berita'] ?>" class="btn btn-info" title="Detail">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="edit.php?id=<?= $berita['id_berita'] ?>" class="btn btn-warning" title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="berita.php?action=delete&id=<?= $berita['id_berita'] ?>" class="btn btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus berita ini beserta semua foto?')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-4">
                                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ddd;"></i>
                                                    <p class="text-muted mt-2">Tidak ada data berita</p>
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
                                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= $search ?>&kategori=<?= $filter_kategori ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>">Previous</a>
                                    </li>
                                    
                                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                        <?php if($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?>&search=<?= $search ?>&kategori=<?= $filter_kategori ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>"><?= $i ?></a>
                                            </li>
                                        <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                                            <li class="page-item disabled"><span class="page-link">...</span></li>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    
                                    <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= $search ?>&kategori=<?= $filter_kategori ?>&wilayah=<?= $filter_wilayah ?>&banom=<?= $filter_banom ?>">Next</a>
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
