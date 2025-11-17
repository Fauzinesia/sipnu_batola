<?php
session_start();
require_once '../../config/koneksi.php';

// Cek login dan role (admin dan operator bisa akses)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'operator'])) {
    header('Location: ../../login.php');
    exit;
}

$success = '';
$error = '';

// Handle Submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = clean($_POST['judul']);
    $isi = clean($_POST['isi']);
    $tanggal_berita = clean($_POST['tanggal_berita']);
    $tempat = isset($_POST['tempat']) ? clean($_POST['tempat']) : '';
    $kategori = clean($_POST['kategori']);
    $penulis = isset($_POST['penulis']) ? clean($_POST['penulis']) : '';
    $id_banom = !empty($_POST['id_banom']) ? (int)$_POST['id_banom'] : 'NULL';
    $id_wilayah = !empty($_POST['id_wilayah']) ? (int)$_POST['id_wilayah'] : 'NULL';
    $dibuat_oleh = $_SESSION['user_id'];
    
    // Handle upload thumbnail
    $thumbnail = '';
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['thumbnail']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if ($_FILES['thumbnail']['size'] <= 5097152) { // 5MB
                $new_filename = 'thumb_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = '../../uploads/berita/' . $new_filename;
                
                // Buat folder jika belum ada
                if (!file_exists('../../uploads/berita')) {
                    mkdir('../../uploads/berita', 0777, true);
                }
                
                if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $upload_path)) {
                    $thumbnail = $new_filename;
                } else {
                    $error = "Gagal upload thumbnail!";
                }
            } else {
                $error = "Ukuran thumbnail maksimal 5MB!";
            }
        } else {
            $error = "Format thumbnail harus JPG, JPEG, atau PNG!";
        }
    }
    
    // Jika tidak ada error, lanjut insert
    if (empty($error)) {
        $insert = query("INSERT INTO tb_berita (id_banom, id_wilayah, judul, isi, tanggal_berita, tempat, thumbnail, kategori, penulis, dibuat_oleh) 
                        VALUES ($id_banom, $id_wilayah, '$judul', '$isi', '$tanggal_berita', '$tempat', '$thumbnail', '$kategori', '$penulis', $dibuat_oleh)");
        
        if ($insert) {
            $id_berita = insert_id();
            
            // Handle upload multiple foto tambahan
            if (isset($_FILES['foto_tambahan']) && !empty($_FILES['foto_tambahan']['name'][0])) {
                $allowed = ['jpg', 'jpeg', 'png'];
                $total_files = count($_FILES['foto_tambahan']['name']);
                $uploaded_count = 0;
                
                for ($i = 0; $i < $total_files; $i++) {
                    if ($_FILES['foto_tambahan']['error'][$i] == 0) {
                        $filename = $_FILES['foto_tambahan']['name'][$i];
                        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                        
                        if (in_array($ext, $allowed) && $_FILES['foto_tambahan']['size'][$i] <= 2097152) {
                            $new_filename = 'foto_' . time() . '_' . $i . '_' . uniqid() . '.' . $ext;
                            $upload_path = '../../uploads/berita/' . $new_filename;
                            
                            if (move_uploaded_file($_FILES['foto_tambahan']['tmp_name'][$i], $upload_path)) {
                                $urutan = $i + 1;
                                query("INSERT INTO tb_berita_foto (id_berita, file_foto, urutan) VALUES ($id_berita, '$new_filename', $urutan)");
                                $uploaded_count++;
                            }
                        }
                    }
                }
            }
            
            // Log aktivitas
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menambah berita: $judul')");
            
            $success = "Berita berhasil ditambahkan!";
            
            // Redirect setelah 2 detik
            header("refresh:2;url=berita.php");
        } else {
            $error = "Gagal menambahkan berita!";
        }
    }
}

// Get data untuk dropdown
$data_banom = fetch_all(query("SELECT id_banom, nama_banom, singkatan FROM tb_banom ORDER BY nama_banom"));
$data_wilayah = fetch_all(query("SELECT id_wilayah, nama_wilayah, tipe_wilayah FROM tb_wilayah ORDER BY tipe_wilayah, nama_wilayah"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Berita - SIPNU Batola</title>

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
                            <h3>Tambah Berita</h3>
                            <p class="text-subtitle text-muted">Form tambah berita/kegiatan baru</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item"><a href="berita.php">Berita</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Tambah</li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i><?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <section class="section">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="bi bi-newspaper me-2"></i>Form Tambah Berita
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <!-- Kolom Kiri -->
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label class="form-label">Judul Berita <span class="text-danger">*</span></label>
                                            <input type="text" name="judul" class="form-control" required placeholder="Masukkan judul berita/kegiatan" value="<?= $_POST['judul'] ?? '' ?>">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Isi Berita <span class="text-danger">*</span></label>
                                            <textarea name="isi" class="form-control" rows="12" required placeholder="Tulis isi berita secara lengkap..."><?= $_POST['isi'] ?? '' ?></textarea>
                                            <small class="text-muted">Tulis detail berita/kegiatan dengan jelas dan informatif</small>
                                        </div>
                                    </div>

                                    <!-- Kolom Kanan -->
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Kategori <span class="text-danger">*</span></label>
                                            <select name="kategori" class="form-select" required>
                                                <option value="">-- Pilih Kategori --</option>
                                                <option value="Berita" <?= (isset($_POST['kategori']) && $_POST['kategori'] == 'Berita') ? 'selected' : '' ?>>Berita</option>
                                                <option value="Kegiatan" <?= (isset($_POST['kategori']) && $_POST['kategori'] == 'Kegiatan') ? 'selected' : '' ?>>Kegiatan</option>
                                                <option value="Pengumuman" <?= (isset($_POST['kategori']) && $_POST['kategori'] == 'Pengumuman') ? 'selected' : '' ?>>Pengumuman</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Tanggal Berita <span class="text-danger">*</span></label>
                                            <input type="date" name="tanggal_berita" class="form-control" required value="<?= $_POST['tanggal_berita'] ?? date('Y-m-d') ?>">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Tempat/Lokasi</label>
                                            <input type="text" name="tempat" class="form-control" placeholder="Lokasi kegiatan" value="<?= $_POST['tempat'] ?? '' ?>">
                                            <small class="text-muted">Opsional, untuk kegiatan</small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Nama Penulis</label>
                                            <input type="text" name="penulis" class="form-control" placeholder="Nama penulis berita" value="<?= $_POST['penulis'] ?? '' ?>">
                                            <small class="text-muted">Kosongkan untuk menggunakan nama Anda</small>
                                        </div>

                                        <hr>

                                        <div class="mb-3">
                                            <label class="form-label">Badan Otonom</label>
                                            <select name="id_banom" class="form-select">
                                                <option value="">-- Tidak Ada --</option>
                                                <?php foreach($data_banom as $bn): ?>
                                                <option value="<?= $bn['id_banom'] ?>" <?= (isset($_POST['id_banom']) && $_POST['id_banom'] == $bn['id_banom']) ? 'selected' : '' ?>>
                                                    <?= $bn['singkatan'] ?> - <?= $bn['nama_banom'] ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="text-muted">Pilih jika berita dari Banom tertentu</small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Wilayah</label>
                                            <select name="id_wilayah" class="form-select">
                                                <option value="">-- Tidak Ada --</option>
                                                <?php foreach($data_wilayah as $wil): ?>
                                                <option value="<?= $wil['id_wilayah'] ?>" <?= (isset($_POST['id_wilayah']) && $_POST['id_wilayah'] == $wil['id_wilayah']) ? 'selected' : '' ?>>
                                                    <?= $wil['tipe_wilayah'] ?> - <?= $wil['nama_wilayah'] ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="text-muted">Pilih jika berita dari Wilayah tertentu</small>
                                        </div>
                                    </div>

                                    <!-- Upload Files -->
                                    <div class="col-md-12">
                                        <hr>
                                        <h6 class="mb-3"><i class="bi bi-images me-2"></i>Upload Gambar</h6>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Thumbnail Utama</label>
                                            <input type="file" name="thumbnail" class="form-control" accept="image/jpeg,image/jpg,image/png" id="thumbnail">
                                            <small class="text-muted">Format: JPG, JPEG, PNG. Maksimal 5MB</small>
                                            
                                            <!-- Preview Thumbnail -->
                                            <div id="thumbnail-preview" class="mt-2" style="display: none;">
                                                <img src="" alt="Preview" class="img-thumbnail" style="max-width: 200px;">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Foto Tambahan (Multiple)</label>
                                            <input type="file" name="foto_tambahan[]" class="form-control" accept="image/jpeg,image/jpg,image/png" multiple id="foto_tambahan">
                                            <small class="text-muted">Bisa pilih lebih dari 1 foto. Format: JPG, JPEG, PNG. Maksimal 5MB/foto</small>
                                            
                                            <!-- Preview Multiple Photos -->
                                            <div id="foto-preview" class="mt-2 row g-2"></div>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-between">
                                    <a href="berita.php" class="btn btn-secondary">
                                        <i class="bi bi-arrow-left me-2"></i>Kembali
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save me-2"></i>Simpan Berita
                                    </button>
                                </div>
                            </form>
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
    
    <script>
    // Preview Thumbnail
    document.getElementById('thumbnail').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                const preview = document.getElementById('thumbnail-preview');
                preview.querySelector('img').src = event.target.result;
                preview.style.display = 'block';
            }
            reader.readAsDataURL(file);
        }
    });
    
    // Preview Multiple Photos
    document.getElementById('foto_tambahan').addEventListener('change', function(e) {
        const files = e.target.files;
        const previewContainer = document.getElementById('foto-preview');
        previewContainer.innerHTML = '';
        
        if (files.length > 0) {
            Array.from(files).forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const col = document.createElement('div');
                    col.className = 'col-4';
                    col.innerHTML = `
                        <div class="card">
                            <img src="${event.target.result}" class="card-img-top" style="height: 100px; object-fit: cover;">
                            <div class="card-body p-2 text-center">
                                <small class="text-muted">Foto ${index + 1}</small>
                            </div>
                        </div>
                    `;
                    previewContainer.appendChild(col);
                }
                reader.readAsDataURL(file);
            });
        }
    });
    
    // Validasi form
    document.querySelector('form').addEventListener('submit', function(e) {
        const judul = document.querySelector('input[name="judul"]').value;
        const isi = document.querySelector('textarea[name="isi"]').value;
        const kategori = document.querySelector('select[name="kategori"]').value;
        const tanggal = document.querySelector('input[name="tanggal_berita"]').value;
        
        if (!judul || !isi || !kategori || !tanggal) {
            e.preventDefault();
            alert('Mohon lengkapi semua field yang wajib diisi (*)');
            return false;
        }
    });
    </script>
</body>
</html>
