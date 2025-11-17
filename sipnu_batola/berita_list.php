<?php
require_once 'config/koneksi.php';

// Pagination
$limit = 9; // 9 berita per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Filter kategori
$filter_kategori = isset($_GET['kategori']) ? clean($_GET['kategori']) : '';

// Build WHERE clause
$where = "WHERE 1=1";
if ($filter_kategori) {
    $where .= " AND b.kategori = '$filter_kategori'";
}

// Count total
$query_count = query("SELECT COUNT(*) as total FROM tb_berita b $where");
$total_data = fetch_assoc($query_count)['total'];
$total_pages = ceil($total_data / $limit);

// Get berita
$query_berita = query("SELECT b.*, 
                       ba.singkatan as banom_singkatan,
                       w.nama_wilayah
                       FROM tb_berita b
                       LEFT JOIN tb_banom ba ON b.id_banom = ba.id_banom
                       LEFT JOIN tb_wilayah w ON b.id_wilayah = w.id_wilayah
                       $where
                       ORDER BY b.tanggal_berita DESC, b.created_at DESC 
                       LIMIT $start, $limit");
$berita_list = fetch_all($query_berita);

// Fungsi helper
function formatTanggal($tanggal) {
    if (!$tanggal) return '-';
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    $timestamp = strtotime($tanggal);
    return date('d', $timestamp) . ' ' . $bulan[date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}

function truncate($text, $length = 100) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Berita - SIPNU Batola</title>
    
    <link rel="icon" type="image/png" href="assets/images/logo/sipnu_logo1.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #1a5f3e;
            --secondary: #2d8659;
            --dark: #1f2937;
            --light: #f9fafb;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light);
            color: var(--dark);
        }

        /* Navbar */
        .navbar {
            background: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
            color: var(--primary);
        }

        .nav-brand img {
            height: 40px;
        }

        .nav-brand h1 {
            font-size: 1.3rem;
            font-weight: 700;
        }

        .btn-back {
            background: var(--primary);
            color: white;
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .page-header h1 {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #6b7280;
            font-size: 1.1rem;
        }

        /* Filter */
        .filter-bar {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .filter-btn {
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.3s;
            border: 2px solid var(--primary);
            color: var(--primary);
            background: white;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--primary);
            color: white;
        }

        /* News Grid */
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .news-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .news-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }

        .news-image {
            width: 100%;
            height: 220px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
        }

        .news-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .news-content {
            padding: 1.5rem;
        }

        .news-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: #6b7280;
        }

        .badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .badge-berita { background: #dbeafe; color: #1e40af; }
        .badge-kegiatan { background: #dcfce7; color: #166534; }
        .badge-pengumuman { background: #fef3c7; color: #92400e; }

        .news-card h3 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .news-card p {
            color: #6b7280;
            margin-bottom: 1rem;
        }

        .btn-read {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 0.6rem 1.2rem;
            background: white;
            color: var(--primary);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            border: 2px solid var(--primary);
        }

        .pagination a:hover {
            background: var(--primary);
            color: white;
        }

        .pagination .active {
            background: var(--primary);
            color: white;
        }

        @media (max-width: 768px) {
            .news-grid {
                grid-template-columns: 1fr;
            }

            .page-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">
                <img src="assets/images/logo/sipnu_logo1.png" alt="Logo">
                <h1>SIPNU BATOLA</h1>
            </a>
            <a href="index.php#berita" class="btn-back">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Semua Berita & Kegiatan</h1>
            <p>Informasi lengkap seputar kegiatan dan program PCNU Barito Kuala</p>
        </div>

        <div class="filter-bar">
            <a href="berita_list.php" class="filter-btn <?= empty($filter_kategori) ? 'active' : '' ?>">
                <i class="bi bi-grid"></i> Semua
            </a>
            <a href="berita_list.php?kategori=Berita" class="filter-btn <?= $filter_kategori == 'Berita' ? 'active' : '' ?>">
                <i class="bi bi-newspaper"></i> Berita
            </a>
            <a href="berita_list.php?kategori=Kegiatan" class="filter-btn <?= $filter_kategori == 'Kegiatan' ? 'active' : '' ?>">
                <i class="bi bi-calendar-event"></i> Kegiatan
            </a>
            <a href="berita_list.php?kategori=Pengumuman" class="filter-btn <?= $filter_kategori == 'Pengumuman' ? 'active' : '' ?>">
                <i class="bi bi-megaphone"></i> Pengumuman
            </a>
        </div>

        <div class="news-grid">
            <?php if (!empty($berita_list)): ?>
                <?php foreach($berita_list as $berita): ?>
                    <div class="news-card">
                        <?php if (!empty($berita['thumbnail'])): ?>
                            <div class="news-image">
                                <img src="uploads/berita/<?= $berita['thumbnail'] ?>" alt="<?= $berita['judul'] ?>">
                            </div>
                        <?php else: ?>
                            <div class="news-image">
                                <i class="bi bi-newspaper"></i>
                            </div>
                        <?php endif; ?>
                        <div class="news-content">
                            <div class="news-meta">
                                <span><i class="bi bi-calendar"></i> <?= formatTanggal($berita['tanggal_berita']) ?></span>
                                <?php if ($berita['tempat']): ?>
                                <span><i class="bi bi-geo-alt"></i> <?= $berita['tempat'] ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="badge badge-<?= strtolower($berita['kategori']) ?>"><?= $berita['kategori'] ?></span>
                            <?php if ($berita['banom_singkatan']): ?>
                            <span class="badge" style="background: #e0f2fe; color: #0369a1; margin-left: 0.5rem;">
                                <i class="bi bi-building"></i> <?= $berita['banom_singkatan'] ?>
                            </span>
                            <?php elseif ($berita['nama_wilayah']): ?>
                            <span class="badge" style="background: #f3e8ff; color: #7c3aed; margin-left: 0.5rem;">
                                <i class="bi bi-geo"></i> <?= $berita['nama_wilayah'] ?>
                            </span>
                            <?php endif; ?>
                            <h3><?= truncate($berita['judul'], 60) ?></h3>
                            <p><?= truncate(strip_tags($berita['isi']), 100) ?></p>
                            <a href="berita_detail.php?id=<?= $berita['id_berita'] ?>" class="btn-read">
                                Baca Selengkapnya <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 3rem;">
                    <i class="bi bi-inbox" style="font-size: 4rem; color: #d1d5db;"></i>
                    <p style="color: #6b7280; margin-top: 1rem;">Tidak ada berita tersedia</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?><?= $filter_kategori ? '&kategori=' . $filter_kategori : '' ?>">
                <i class="bi bi-chevron-left"></i> Prev
            </a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                    <a href="?page=<?= $i ?><?= $filter_kategori ? '&kategori=' . $filter_kategori : '' ?>" class="<?= $i == $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                    <span>...</span>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
            <a href="?page=<?= $page + 1 ?><?= $filter_kategori ? '&kategori=' . $filter_kategori : '' ?>">
                Next <i class="bi bi-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
