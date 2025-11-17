<?php
require_once 'config/koneksi.php';

// Get ID berita dari URL
$id_berita = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_berita <= 0) {
    header('Location: index.php');
    exit;
}

// Ambil data berita lengkap
$query_berita = query("SELECT b.*, 
                       ba.nama_banom, ba.singkatan,
                       w.nama_wilayah, w.tipe_wilayah,
                       u.nama as nama_pembuat
                       FROM tb_berita b
                       LEFT JOIN tb_banom ba ON b.id_banom = ba.id_banom
                       LEFT JOIN tb_wilayah w ON b.id_wilayah = w.id_wilayah
                       LEFT JOIN tb_user u ON b.dibuat_oleh = u.id_user
                       WHERE b.id_berita = $id_berita");

$berita = fetch_assoc($query_berita);

if (!$berita) {
    header('Location: index.php');
    exit;
}

// Ambil foto tambahan
$query_foto = query("SELECT * FROM tb_berita_foto WHERE id_berita = $id_berita ORDER BY urutan ASC");
$foto_list = fetch_all($query_foto);

// Ambil berita terkait (kategori sama, exclude current)
$query_terkait = query("SELECT b.*, ba.singkatan 
                        FROM tb_berita b
                        LEFT JOIN tb_banom ba ON b.id_banom = ba.id_banom
                        WHERE b.kategori = '{$berita['kategori']}' 
                        AND b.id_berita != $id_berita
                        ORDER BY b.tanggal_berita DESC 
                        LIMIT 3");
$berita_terkait = fetch_all($query_terkait);

// Fungsi helper untuk format tanggal
function formatTanggal($tanggal) {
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $berita['judul'] ?> - SIPNU Batola</title>
    
    <link rel="icon" type="image/png" href="assets/images/logo/sipnu_logo1.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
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
            line-height: 1.8;
            color: var(--dark);
            background: var(--light);
        }

        /* Navbar Simple */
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

        /* Article */
        .article-container {
            max-width: 900px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        .article-header {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .article-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            color: #6b7280;
        }

        .article-meta span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .badge {
            display: inline-block;
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-right: 0.5rem;
        }

        .badge-berita { background: #dbeafe; color: #1e40af; }
        .badge-kegiatan { background: #dcfce7; color: #166534; }
        .badge-pengumuman { background: #fef3c7; color: #92400e; }

        .article-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1.3;
            margin: 1rem 0;
        }

        .article-thumbnail {
            width: 100%;
            height: 450px;
            border-radius: 20px;
            overflow: hidden;
            margin: 2rem 0;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .article-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .article-content {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .article-content p {
            margin-bottom: 1.5rem;
            text-align: justify;
            font-size: 1.05rem;
        }

        .article-gallery {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .gallery-item {
            height: 200px;
            border-radius: 15px;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .gallery-item:hover {
            transform: scale(1.05);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Related News */
        .related-news {
            margin-top: 3rem;
        }

        .related-news h3 {
            font-size: 1.8rem;
            color: var(--primary);
            margin-bottom: 2rem;
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .related-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            text-decoration: none;
            color: inherit;
        }

        .related-card:hover {
            transform: translateY(-5px);
        }

        .related-thumbnail {
            height: 150px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
        }

        .related-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .related-content {
            padding: 1rem;
        }

        .related-content h4 {
            font-size: 1rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .related-content small {
            color: #6b7280;
            font-size: 0.85rem;
        }

        /* Share Buttons */
        .share-section {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .share-section h4 {
            margin-bottom: 1rem;
            color: var(--dark);
        }

        .share-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .share-btn {
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            color: white;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: transform 0.3s;
        }

        .share-btn:hover {
            transform: translateY(-3px);
        }

        .share-fb { background: #1877f2; }
        .share-wa { background: #25d366; }
        .share-tw { background: #1da1f2; }
        .share-link { background: #6b7280; }

        @media (max-width: 768px) {
            .article-title {
                font-size: 1.8rem;
            }

            .article-header, .article-content {
                padding: 2rem;
            }

            .article-thumbnail {
                height: 250px;
            }
        }

        /* Extra small devices */
        @media (max-width: 480px) {
            .article-container { padding: 0 1rem; }
            .article-header, .article-content { padding: 1.5rem; }
            .article-title { font-size: 1.5rem; word-break: break-word; overflow-wrap: anywhere; }
            .article-thumbnail { height: 200px; }
            .article-meta { gap: 0.75rem; }
            .gallery-grid { grid-template-columns: 1fr; }
            .related-grid { grid-template-columns: 1fr; }
            .related-content h4 { font-size: 0.95rem; }
            .article-content p { font-size: 1rem; margin-bottom: 1rem; }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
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

    <!-- Article -->
    <div class="article-container">
        <div class="article-header">
            <div class="article-meta">
                <span><i class="bi bi-calendar"></i> <?= formatTanggal($berita['tanggal_berita']) ?></span>
                <?php if ($berita['tempat']): ?>
                <span><i class="bi bi-geo-alt"></i> <?= $berita['tempat'] ?></span>
                <?php endif; ?>
                <?php if ($berita['penulis']): ?>
                <span><i class="bi bi-person"></i> <?= $berita['penulis'] ?></span>
                <?php elseif ($berita['nama_pembuat']): ?>
                <span><i class="bi bi-person"></i> <?= $berita['nama_pembuat'] ?></span>
                <?php endif; ?>
            </div>
            
            <div>
                <span class="badge badge-<?= strtolower($berita['kategori']) ?>"><?= $berita['kategori'] ?></span>
                <?php if ($berita['singkatan']): ?>
                <span class="badge" style="background: #e0f2fe; color: #0369a1;">
                    <i class="bi bi-building"></i> <?= $berita['singkatan'] ?>
                </span>
                <?php elseif ($berita['nama_wilayah']): ?>
                <span class="badge" style="background: #f3e8ff; color: #7c3aed;">
                    <i class="bi bi-geo"></i> <?= $berita['nama_wilayah'] ?>
                </span>
                <?php endif; ?>
            </div>

            <h1 class="article-title"><?= $berita['judul'] ?></h1>
        </div>

        <?php if ($berita['thumbnail']): ?>
        <div class="article-thumbnail">
            <img src="uploads/berita/<?= $berita['thumbnail'] ?>" alt="<?= $berita['judul'] ?>">
        </div>
        <?php endif; ?>

        <div class="article-content">
            <?= nl2br(htmlspecialchars($berita['isi'])) ?>
        </div>

        <?php if (!empty($foto_list)): ?>
        <div class="article-gallery">
            <h3><i class="bi bi-images"></i> Galeri Foto (<?= count($foto_list) ?>)</h3>
            <div class="gallery-grid">
                <?php foreach($foto_list as $foto): ?>
                <div class="gallery-item">
                    <img src="uploads/berita/<?= $foto['file_foto'] ?>" alt="Foto <?= $foto['urutan'] ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="share-section">
            <h4><i class="bi bi-share"></i> Bagikan Berita Ini</h4>
            <div class="share-buttons">
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" class="share-btn share-fb">
                    <i class="bi bi-facebook"></i> Facebook
                </a>
                <a href="https://wa.me/?text=<?= urlencode($berita['judul'] . ' - http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" class="share-btn share-wa">
                    <i class="bi bi-whatsapp"></i> WhatsApp
                </a>
                <a href="https://twitter.com/intent/tweet?text=<?= urlencode($berita['judul']) ?>&url=<?= urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" target="_blank" class="share-btn share-tw">
                    <i class="bi bi-twitter"></i> Twitter
                </a>
                <a href="javascript:void(0)" onclick="copyLink()" class="share-btn share-link">
                    <i class="bi bi-link-45deg"></i> Salin Link
                </a>
            </div>
        </div>

        <?php if (!empty($berita_terkait)): ?>
        <div class="related-news">
            <h3>Berita Terkait</h3>
            <div class="related-grid">
                <?php foreach($berita_terkait as $terkait): ?>
                <a href="berita_detail.php?id=<?= $terkait['id_berita'] ?>" class="related-card">
                    <?php if ($terkait['thumbnail']): ?>
                    <div class="related-thumbnail">
                        <img src="uploads/berita/<?= $terkait['thumbnail'] ?>" alt="<?= $terkait['judul'] ?>">
                    </div>
                    <?php else: ?>
                    <div class="related-thumbnail">
                        <i class="bi bi-newspaper"></i>
                    </div>
                    <?php endif; ?>
                    <div class="related-content">
                        <h4><?= substr($terkait['judul'], 0, 60) ?>...</h4>
                        <small>
                            <i class="bi bi-calendar"></i> <?= formatTanggal($terkait['tanggal_berita']) ?>
                            <?php if ($terkait['singkatan']): ?>
                            <span style="margin-left: 0.5rem;"><i class="bi bi-building"></i> <?= $terkait['singkatan'] ?></span>
                            <?php endif; ?>
                        </small>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function copyLink() {
            const url = window.location.href;
            navigator.clipboard.writeText(url).then(() => {
                alert('Link berhasil disalin!');
            }).catch(() => {
                alert('Gagal menyalin link');
            });
        }

        // Lightbox untuk galeri (simple)
        document.querySelectorAll('.gallery-item').forEach(item => {
            item.addEventListener('click', function() {
                const img = this.querySelector('img');
                const lightbox = document.createElement('div');
                lightbox.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); display: flex; align-items: center; justify-content: center; z-index: 9999; cursor: pointer;';
                lightbox.innerHTML = `<img src="${img.src}" style="max-width: 90%; max-height: 90%; border-radius: 10px;">`;
                document.body.appendChild(lightbox);
                
                lightbox.addEventListener('click', () => {
                    document.body.removeChild(lightbox);
                });
            });
        });
    </script>
</body>
</html>
