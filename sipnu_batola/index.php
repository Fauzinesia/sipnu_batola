<?php
require_once 'config/koneksi.php';

// Ambil data statistik
$query_anggota = query("SELECT COUNT(*) as total FROM tb_anggota WHERE status_keanggotaan = 'Aktif'");
$data_anggota = fetch_assoc($query_anggota);
$total_anggota = $data_anggota['total'] ?? 0;

$query_wilayah = query("SELECT COUNT(*) as total FROM tb_wilayah");
$data_wilayah = fetch_assoc($query_wilayah);
$total_wilayah = $data_wilayah['total'] ?? 0;

$query_banom = query("SELECT COUNT(*) as total FROM tb_banom");
$data_banom = fetch_assoc($query_banom);
$total_banom = $data_banom['total'] ?? 0;

$query_kecamatan = query("SELECT COUNT(*) as total FROM tb_kecamatan");
$data_kecamatan = fetch_assoc($query_kecamatan);
$total_kecamatan = $data_kecamatan['total'] ?? 0;

// Ambil berita terbaru (6 berita)
$query_berita = query("SELECT b.*, 
                       ba.singkatan as banom_singkatan,
                       w.nama_wilayah
                       FROM tb_berita b
                       LEFT JOIN tb_banom ba ON b.id_banom = ba.id_banom
                       LEFT JOIN tb_wilayah w ON b.id_wilayah = w.id_wilayah
                       ORDER BY b.tanggal_berita DESC, b.created_at DESC 
                       LIMIT 6");
$berita_list = fetch_all($query_berita);

// Ambil data banom
$query_banom_list = query("SELECT * FROM tb_banom ORDER BY nama_banom ASC");
$banom_list = fetch_all($query_banom_list);

// Fungsi helper untuk format tanggal
function formatTanggal($tanggal, $format = 'd M Y') {
    if (!$tanggal) return '-';
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    $timestamp = strtotime($tanggal);
    $d = date('d', $timestamp);
    $m = date('n', $timestamp);
    $y = date('Y', $timestamp);
    return $d . ' ' . $bulan[$m] . ' ' . $y;
}

// Fungsi helper untuk truncate text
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
    <title>SIPNU Batola - Sistem Informasi Pendataan Nahdlatul Ulama Barito Kuala</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/logo/sipnu_logo1.png">
    <link rel="shortcut icon" type="image/png" href="assets/images/logo/sipnu_logo1.png">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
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
            --accent: #fbbf24;
            --dark: #1f2937;
            --light: #f9fafb;
            --white: #ffffff;
        }

        body {
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
            color: var(--dark);
            overflow-x: hidden;
        }

        /* Navbar */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 0;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .navbar.scrolled {
            padding: 0.5rem 0;
            box-shadow: 0 4px 30px rgba(0,0,0,0.15);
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
            height: 50px;
            width: auto;
            transition: transform 0.3s ease;
        }

        .nav-brand:hover img {
            transform: scale(1.1);
        }

        .nav-brand-text h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .nav-brand-text p {
            font-size: 0.75rem;
            color: var(--secondary);
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }

        .nav-menu a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: color 0.3s;
            position: relative;
        }

        .nav-menu a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width 0.3s;
        }

        .nav-menu a:hover::after {
            width: 100%;
        }

        .nav-menu a:hover {
            color: var(--primary);
        }

        .btn-login {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white !important;
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(26, 95, 62, 0.3);
        }

        .nav-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--primary);
        }

        /* Hero Section */
        .hero {
            margin-top: 80px;
            background: linear-gradient(135deg, #1a5f3e 0%, #2d8659 100%);
            color: white;
            padding: 6rem 2rem;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            opacity: 0.1;
        }

        .hero-container {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .hero-content {
            text-align: center;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease;
        }

        .hero p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.95;
            animation: fadeInUp 0.8s ease 0.2s backwards;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 0.8s ease 0.4s backwards;
        }

        .btn {
            padding: 1rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: white;
            color: var(--primary);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }

        .btn-outline {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-outline:hover {
            background: white;
            color: var(--primary);
            transform: translateY(-3px);
        }

        /* Stats Section */
        .stats {
            background: var(--white);
            padding: 4rem 2rem;
            margin-top: -3rem;
            position: relative;
            z-index: 2;
        }

        .stats-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(26, 95, 62, 0.2);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-10px);
        }

        .stat-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .stat-card h3 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            font-size: 1.1rem;
            opacity: 0.95;
        }

        /* Section */
        section {
            padding: 5rem 2rem;
        }

        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .section-header p {
            font-size: 1.1rem;
            color: #6b7280;
            max-width: 600px;
            margin: 0 auto;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* News Grid */
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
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

        .news-meta span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .news-card h3 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .news-card p {
            color: #6b7280;
            margin-bottom: 1rem;
        }

        .badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .badge-berita {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-kegiatan {
            background: #dcfce7;
            color: #166534;
        }

        .badge-pengumuman {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-read {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: gap 0.3s;
        }

        .btn-read:hover {
            gap: 1rem;
        }

        /* Banom Grid */
        .banom-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }

        .banom-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .banom-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }

        .banom-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            overflow: hidden;
        }

        .banom-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .banom-card h3 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: var(--primary);
        }

        .banom-card p {
            color: #6b7280;
            font-size: 0.9rem;
        }

        /* About Section */
        .about {
            background: var(--light);
        }

        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .about-image {
            position: relative;
        }

        .about-image img {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            display: block;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }

        .about-text h2 {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .about-text p {
            color: #6b7280;
            margin-bottom: 1.5rem;
            line-height: 1.8;
        }

        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--dark) 0%, #111827 100%);
            color: white;
            padding: 4rem 2rem 2rem;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }

        .footer-section p, .footer-section a {
            color: #d1d5db;
            text-decoration: none;
            display: block;
            margin-bottom: 0.5rem;
            transition: color 0.3s;
        }

        .footer-section a:hover {
            color: var(--accent);
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .social-links a:hover {
            background: var(--accent);
            transform: translateY(-3px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #9ca3af;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-menu {
                position: fixed;
                left: -100%;
                top: 80px;
                flex-direction: column;
                background: white;
                width: 100%;
                text-align: center;
                transition: 0.3s;
                box-shadow: 0 10px 27px rgba(0,0,0,0.05);
                padding: 2rem 0;
            }

            .nav-menu.active {
                left: 0;
            }

            .nav-toggle {
                display: block;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .hero p {
                font-size: 1rem;
            }

            .news-grid, .banom-grid {
                grid-template-columns: 1fr;
            }

            .about-content {
                grid-template-columns: 1fr;
            }

            .nav-brand-text h1 {
                font-size: 1.2rem;
            }

            .nav-brand img {
                height: 40px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="#" class="nav-brand">
                <img src="assets/images/logo/sipnu_logo1.png" alt="Logo SIPNU">
                <div class="nav-brand-text">
                    <h1>SIPNU BATOLA</h1>
                    <p>PC NU Barito Kuala</p>
                </div>
            </a>
            <ul class="nav-menu" id="navMenu">
                <li><a href="#beranda">Beranda</a></li>
                <li><a href="#berita">Berita</a></li>
                <li><a href="#banom">Banom</a></li>
                <li><a href="#tentang">Tentang</a></li>
                <li><a href="login.php" class="btn-login">Login <i class="bi bi-box-arrow-in-right"></i></a></li>
            </ul>
            <button class="nav-toggle" id="navToggle">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="beranda">
        <div class="hero-container">
            <div class="hero-content">
                <h1>Selamat Datang di SIPNU Batola</h1>
                <p>Sistem Informasi Pendataan Nahdlatul Ulama Barito Kuala<br>Mengelola Data Anggota dan Organisasi NU dengan Modern dan Efisien</p>
                <div class="hero-buttons">
                    <a href="#berita" class="btn btn-primary">
                        <i class="bi bi-newspaper"></i> Lihat Berita
                    </a>
                    <a href="#tentang" class="btn btn-outline">
                        <i class="bi bi-info-circle"></i> Tentang Kami
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="stats-container">
            <div class="stat-card">
                <i class="bi bi-people-fill"></i>
                <h3><?= number_format($total_anggota) ?></h3>
                <p>Anggota Aktif</p>
            </div>
            <div class="stat-card">
                <i class="bi bi-geo-alt-fill"></i>
                <h3><?= $total_wilayah ?></h3>
                <p>Wilayah</p>
            </div>
            <div class="stat-card">
                <i class="bi bi-diagram-3-fill"></i>
                <h3><?= $total_banom ?></h3>
                <p>Badan Otonom</p>
            </div>
            <div class="stat-card">
                <i class="bi bi-pin-map-fill"></i>
                <h3><?= $total_kecamatan ?></h3>
                <p>Kecamatan</p>
            </div>
        </div>
    </section>

    <!-- News Section -->
    <section id="berita">
        <div class="container">
            <div class="section-header">
                <h2>Berita & Kegiatan Terkini</h2>
                <p>Informasi terbaru seputar kegiatan dan program PCNU Barito Kuala</p>
            </div>
            <div style="text-align: center; margin-bottom: 2rem;">
                <a href="berita_list.php" class="btn btn-primary" style="display: inline-flex;">
                    <i class="bi bi-grid-3x3-gap"></i> Lihat Semua Berita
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
                                    <?php if (!empty($berita['tempat'])): ?>
                                    <span><i class="bi bi-geo-alt"></i> <?= $berita['tempat'] ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="badge badge-<?= strtolower($berita['kategori']) ?>"><?= $berita['kategori'] ?></span>
                                <?php if (!empty($berita['banom_singkatan'])): ?>
                                <span class="badge" style="background: #e0f2fe; color: #0369a1; margin-left: 0.5rem;">
                                    <i class="bi bi-building"></i> <?= $berita['banom_singkatan'] ?>
                                </span>
                                <?php elseif (!empty($berita['nama_wilayah'])): ?>
                                <span class="badge" style="background: #f3e8ff; color: #7c3aed; margin-left: 0.5rem;">
                                    <i class="bi bi-geo"></i> <?= $berita['nama_wilayah'] ?>
                                </span>
                                <?php endif; ?>
                                <h3><?= truncate($berita['judul'], 60) ?></h3>
                                <p><?= truncate(strip_tags($berita['isi']), 100) ?></p>
                                <?php if (!empty($berita['penulis'])): ?>
                                <small style="color: #9ca3af; display: block; margin-bottom: 0.5rem;">
                                    <i class="bi bi-person"></i> <?= $berita['penulis'] ?>
                                </small>
                                <?php endif; ?>
                                <a href="berita_detail.php?id=<?= $berita['id_berita'] ?>" class="btn-read">
                                    Baca Selengkapnya <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 3rem;">
                        <i class="bi bi-inbox" style="font-size: 4rem; color: #d1d5db;"></i>
                        <p style="color: #6b7280; margin-top: 1rem;">Belum ada berita tersedia</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Banom Section -->
    <section id="banom" style="background: var(--light);">
        <div class="container">
            <div class="section-header">
                <h2>Badan Otonom</h2>
                <p>Organisasi di bawah naungan PCNU Barito Kuala</p>
            </div>
            <div class="banom-grid">
                <?php if (!empty($banom_list)): ?>
                    <?php foreach($banom_list as $banom): ?>
                        <div class="banom-card">
                            <div class="banom-icon" style="background: <?= !empty($banom['warna_header']) ? $banom['warna_header'] : 'linear-gradient(135deg, var(--primary), var(--secondary))' ?>; overflow: hidden; display: flex; align-items: center; justify-content: center; padding: 5px;">
                                <?php if (!empty($banom['logo_kiri'])): ?>
                                    <img src="<?= $banom['logo_kiri'] ?>" alt="Logo <?= $banom['singkatan'] ?>" style="max-width: 60%; max-height: 60%; object-fit: contain; border-radius: 50%;">
                                <?php else: ?>
                                    <i class="bi bi-building" style="font-size: 2rem; color: white;"></i>
                                <?php endif; ?>
                            </div>
                            <h3><?= $banom['singkatan'] ?></h3>
                            <p><?= $banom['nama_banom'] ?></p>
                            <?php if (!empty($banom['tahun_berdiri'])): ?>
                                <small style="color: #6b7280;">Berdiri sejak <?= $banom['tahun_berdiri'] ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Default Banom jika belum ada data -->
                    <div class="banom-card">
                        <div class="banom-icon"><i class="bi bi-mortarboard-fill"></i></div>
                        <h3>IPNU</h3>
                        <p>Ikatan Pelajar Nahdlatul Ulama</p>
                    </div>
                    <div class="banom-card">
                        <div class="banom-icon"><i class="bi bi-people-fill"></i></div>
                        <h3>IPPNU</h3>
                        <p>Ikatan Pelajar Putri Nahdlatul Ulama</p>
                    </div>
                    <div class="banom-card">
                        <div class="banom-icon"><i class="bi bi-person-hearts"></i></div>
                        <h3>Fatayat NU</h3>
                        <p>Fatayat Nahdlatul Ulama</p>
                    </div>
                    <div class="banom-card">
                        <div class="banom-icon"><i class="bi bi-heart-fill"></i></div>
                        <h3>Muslimat NU</h3>
                        <p>Muslimat Nahdlatul Ulama</p>
                    </div>
                    <div class="banom-card">
                        <div class="banom-icon"><i class="bi bi-briefcase-fill"></i></div>
                        <h3>PMII</h3>
                        <p>Pergerakan Mahasiswa Islam Indonesia</p>
                    </div>
                    <div class="banom-card">
                        <div class="banom-icon"><i class="bi bi-shop"></i></div>
                        <h3>PERGUNU</h3>
                        <p>Persatuan Guru Nahdlatul Ulama</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="about" id="tentang">
        <div class="container">
            <div class="about-content">
                <div class="about-image">
                    <img src="assets/images/logo/sipnu_logo1.png" alt="Logo PCNU Batola">
                </div>
                <div class="about-text">
                    <h2>Tentang PCNU Barito Kuala</h2>
                    <p>Pengurus Cabang Nahdlatul Ulama (PCNU) Kabupaten Barito Kuala adalah organisasi keagamaan Islam yang berhaluan Ahlussunnah wal Jamaah dengan misi menjaga dan mengembangkan nilai-nilai Islam yang moderat di wilayah Barito Kuala.</p>
                    <p>SIPNU Batola hadir sebagai sistem informasi modern untuk memudahkan pengelolaan data keanggotaan, organisasi, dan kegiatan di lingkungan PCNU Barito Kuala.</p>
                    <a href="#" class="btn btn-primary">
                        <i class="bi bi-info-circle"></i> Selengkapnya
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>SIPNU Batola</h3>
                <p>Sistem Informasi Pendataan Nahdlatul Ulama Barito Kuala</p>
                <div class="social-links">
                    <a href="#"><i class="bi bi-facebook"></i></a>
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-twitter"></i></a>
                    <a href="#"><i class="bi bi-youtube"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Menu Cepat</h3>
                <a href="#beranda">Beranda</a>
                <a href="#berita">Berita</a>
                <a href="#banom">Badan Otonom</a>
                <a href="#tentang">Tentang</a>
            </div>
            <div class="footer-section">
                <h3>Kontak</h3>
                <p><i class="bi bi-geo-alt"></i> Marabahan, Barito Kuala<br>Kalimantan Selatan</p>
                <p><i class="bi bi-telephone"></i> (0511) XXXX-XXXX</p>
                <p><i class="bi bi-envelope"></i> info@sipnu-batola.org</p>
            </div>
            <div class="footer-section">
                <h3>Jam Operasional</h3>
                <p>Senin - Jumat: 08:00 - 16:00</p>
                <p>Sabtu: 08:00 - 12:00</p>
                <p>Minggu & Libur: Tutup</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 SIPNU Batola - PCNU Barito Kuala. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Mobile menu toggle
        const navToggle = document.getElementById('navToggle');
        const navMenu = document.getElementById('navMenu');
        
        navToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            const icon = navToggle.querySelector('i');
            if (navMenu.classList.contains('active')) {
                icon.classList.remove('bi-list');
                icon.classList.add('bi-x');
            } else {
                icon.classList.remove('bi-x');
                icon.classList.add('bi-list');
            }
        });

        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    navMenu.classList.remove('active');
                    const icon = navToggle.querySelector('i');
                    icon.classList.remove('bi-x');
                    icon.classList.add('bi-list');
                }
            });
        });

        // Scroll animation
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.news-card, .banom-card, .stat-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>
