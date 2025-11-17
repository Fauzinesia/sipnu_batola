<?php
session_start();
require_once '../../config/koneksi.php';

// Cek login dan role (hanya admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit;
}

$success = '';
$error = '';

// Function upload logo
function uploadLogo($file, $old_logo = null) {
    if ($file['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $file['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if ($file['size'] <= 1000000) { // Max 1MB
                $new_filename = 'logo_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = '../../uploads/banom/' . $new_filename;
                
                // Buat folder jika belum ada
                if (!is_dir('../../uploads/banom/')) {
                    mkdir('../../uploads/banom/', 0777, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    // Hapus logo lama jika ada
                    if ($old_logo && file_exists('../../' . $old_logo)) {
                        unlink('../../' . $old_logo);
                    }
                    return 'uploads/banom/' . $new_filename;
                }
            } else {
                return ['error' => 'Ukuran logo maksimal 1MB!'];
            }
        } else {
            return ['error' => 'Format logo harus JPG, JPEG, atau PNG!'];
        }
    }
    return null;
}

// Handle TAMBAH
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nama_banom = clean($_POST['nama_banom']);
    $singkatan = clean($_POST['singkatan']);
    $keterangan = clean($_POST['keterangan']);
    $alamat = clean($_POST['alamat']);
    $warna_header = clean($_POST['warna_header']);
    $email = clean($_POST['email']);
    $no_telp = clean($_POST['no_telp']);
    $tahun_berdiri = !empty($_POST['tahun_berdiri']) ? clean($_POST['tahun_berdiri']) : NULL;
    
    // Validasi singkatan unik
    $cek = query("SELECT id_banom FROM tb_banom WHERE singkatan = '$singkatan'");
    if (num_rows($cek) > 0) {
        $error = "Singkatan banom sudah digunakan!";
    } else {
        // Upload logo kiri
        $logo_kiri = null;
        if (isset($_FILES['logo_kiri']) && $_FILES['logo_kiri']['error'] != 4) {
            $result = uploadLogo($_FILES['logo_kiri']);
            if (is_array($result) && isset($result['error'])) {
                $error = $result['error'];
            } else {
                $logo_kiri = $result;
            }
        }
        
        // Upload logo kanan
        $logo_kanan = null;
        if (isset($_FILES['logo_kanan']) && $_FILES['logo_kanan']['error'] != 4) {
            $result = uploadLogo($_FILES['logo_kanan']);
            if (is_array($result) && isset($result['error'])) {
                $error = $result['error'];
            } else {
                $logo_kanan = $result;
            }
        }
        
        if (!$error) {
            $logo_kiri_sql = $logo_kiri ? "'$logo_kiri'" : "NULL";
            $logo_kanan_sql = $logo_kanan ? "'$logo_kanan'" : "NULL";
            $tahun_berdiri_sql = !empty($tahun_berdiri) ? "'$tahun_berdiri'" : "NULL";
            
            $insert = query("INSERT INTO tb_banom (nama_banom, singkatan, keterangan, alamat, warna_header, email, no_telp, tahun_berdiri, logo_kiri, logo_kanan) 
                            VALUES ('$nama_banom', '$singkatan', '$keterangan', '$alamat', '$warna_header', '$email', '$no_telp', $tahun_berdiri_sql, $logo_kiri_sql, $logo_kanan_sql)");
            
            if ($insert) {
                query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menambah banom: $nama_banom')");
                $success = "Banom berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan banom!";
            }
        }
    }
}

// Handle EDIT
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id_banom = (int)$_POST['id_banom'];
    $nama_banom = clean($_POST['nama_banom']);
    $singkatan = clean($_POST['singkatan']);
    $keterangan = clean($_POST['keterangan']);
    $alamat = clean($_POST['alamat']);
    $warna_header = clean($_POST['warna_header']);
    $email = clean($_POST['email']);
    $no_telp = clean($_POST['no_telp']);
    $tahun_berdiri = !empty($_POST['tahun_berdiri']) ? clean($_POST['tahun_berdiri']) : NULL;
    
    // Get data lama untuk logo
    $query_old = query("SELECT logo_kiri, logo_kanan FROM tb_banom WHERE id_banom = $id_banom");
    $old_data = fetch_assoc($query_old);
    
    // Validasi singkatan unik (kecuali untuk data sendiri)
    $cek = query("SELECT id_banom FROM tb_banom WHERE singkatan = '$singkatan' AND id_banom != $id_banom");
    if (num_rows($cek) > 0) {
        $error = "Singkatan banom sudah digunakan!";
    } else {
        $logo_kiri = $old_data['logo_kiri'];
        $logo_kanan = $old_data['logo_kanan'];
        
        // Upload logo kiri baru jika ada
        if (isset($_FILES['logo_kiri']) && $_FILES['logo_kiri']['error'] != 4) {
            $result = uploadLogo($_FILES['logo_kiri'], $old_data['logo_kiri']);
            if (is_array($result) && isset($result['error'])) {
                $error = $result['error'];
            } else if ($result) {
                $logo_kiri = $result;
            }
        }
        
        // Upload logo kanan baru jika ada
        if (isset($_FILES['logo_kanan']) && $_FILES['logo_kanan']['error'] != 4) {
            $result = uploadLogo($_FILES['logo_kanan'], $old_data['logo_kanan']);
            if (is_array($result) && isset($result['error'])) {
                $error = $result['error'];
            } else if ($result) {
                $logo_kanan = $result;
            }
        }
        
        if (!$error) {
            $logo_kiri_sql = $logo_kiri ? "'$logo_kiri'" : "NULL";
            $logo_kanan_sql = $logo_kanan ? "'$logo_kanan'" : "NULL";
            $tahun_berdiri_sql = !empty($tahun_berdiri) ? "'$tahun_berdiri'" : "NULL";
            
            $update = query("UPDATE tb_banom SET 
                            nama_banom = '$nama_banom',
                            singkatan = '$singkatan',
                            keterangan = '$keterangan',
                            alamat = '$alamat',
                            warna_header = '$warna_header',
                            email = '$email',
                            no_telp = '$no_telp',
                            tahun_berdiri = $tahun_berdiri_sql,
                            logo_kiri = $logo_kiri_sql,
                            logo_kanan = $logo_kanan_sql
                            WHERE id_banom = $id_banom");
            
            if ($update) {
                query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Mengupdate banom: $nama_banom')");
                $success = "Banom berhasil diupdate!";
            } else {
                $error = "Gagal mengupdate banom!";
            }
        }
    }
}

// Handle DELETE
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_banom = (int)$_GET['id'];
    
    // Cek apakah banom sudah digunakan
    $cek_anggota = query("SELECT COUNT(*) as total FROM tb_anggota WHERE id_banom = $id_banom");
    $total_anggota = fetch_assoc($cek_anggota)['total'];
    
    if ($total_anggota > 0) {
        $error = "Banom tidak bisa dihapus karena sudah digunakan oleh $total_anggota anggota!";
    } else {
        // Get logo untuk dihapus
        $query_logo = query("SELECT logo_kiri, logo_kanan FROM tb_banom WHERE id_banom = $id_banom");
        $logo_data = fetch_assoc($query_logo);
        
        $delete = query("DELETE FROM tb_banom WHERE id_banom = $id_banom");
        
        if ($delete) {
            // Hapus logo jika ada
            if ($logo_data['logo_kiri'] && file_exists('../../' . $logo_data['logo_kiri'])) {
                unlink('../../' . $logo_data['logo_kiri']);
            }
            if ($logo_data['logo_kanan'] && file_exists('../../' . $logo_data['logo_kanan'])) {
                unlink('../../' . $logo_data['logo_kanan']);
            }
            
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menghapus banom ID: $id_banom')");
            $success = "Banom berhasil dihapus!";
        } else {
            $error = "Gagal menghapus banom!";
        }
    }
}

// Get all banom
$query_banom = query("SELECT b.*, 
                      (SELECT COUNT(*) FROM tb_anggota WHERE id_banom = b.id_banom) as total_anggota 
                      FROM tb_banom b 
                      ORDER BY b.nama_banom ASC");
$data_banom = fetch_all($query_banom);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Badan Otonom - SIPNU Batola</title>

    <link rel="icon" type="image/png" href="/sipnu_batola/assets/images/logo/logo.png">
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
                            <h3>Data Badan Otonom (Banom)</h3>
                            <p class="text-subtitle text-muted">Manajemen badan otonom NU</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Badan Otonom</li>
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
                        <div class="card-header">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="card-title">Daftar Badan Otonom (<?= count($data_banom) ?> banom)</h5>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                                        <i class="bi bi-plus-circle me-2"></i>Tambah Banom
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th width="5%">No</th>
                                            <th>Logo</th>
                                            <th>Nama Banom</th>
                                            <th>Singkatan</th>
                                            <th>Kontak</th>
                                            <th>Tahun</th>
                                            <th>Anggota</th>
                                            <th width="12%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($data_banom)): ?>
                                            <?php 
                                            $no = 1;
                                            foreach($data_banom as $banom): 
                                            ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td>
                                                    <div class="d-flex gap-1">
                                                        <?php if($banom['logo_kiri']): ?>
                                                        <img src="/sipnu_batola/<?= $banom['logo_kiri'] ?>" alt="Logo Kiri" style="height: 30px; width: auto;">
                                                        <?php endif; ?>
                                                        <?php if($banom['logo_kanan']): ?>
                                                        <img src="/sipnu_batola/<?= $banom['logo_kanan'] ?>" alt="Logo Kanan" style="height: 30px; width: auto;">
                                                        <?php endif; ?>
                                                        <?php if(!$banom['logo_kiri'] && !$banom['logo_kanan']): ?>
                                                        <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <strong><?= $banom['nama_banom'] ?></strong>
                                                </td>
                                                <td><span class="badge bg-primary"><?= $banom['singkatan'] ?></span></td>
                                                <td>
                                                    <?php if($banom['no_telp']): ?>
                                                    <small><i class="bi bi-phone"></i> <?= $banom['no_telp'] ?></small><br>
                                                    <?php endif; ?>
                                                    <?php if($banom['email']): ?>
                                                    <small><i class="bi bi-envelope"></i> <?= $banom['email'] ?></small>
                                                    <?php endif; ?>
                                                    <?php if(!$banom['no_telp'] && !$banom['email']): ?>
                                                    -
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $banom['tahun_berdiri'] ?: '-' ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?= $banom['total_anggota'] ?></span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <button type="button" class="btn btn-info" onclick='viewDetail(<?= json_encode($banom) ?>)' title="Detail">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-warning" onclick='editBanom(<?= json_encode($banom) ?>)' title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <a href="?action=delete&id=<?= $banom['id_banom'] ?>" class="btn btn-danger" title="Hapus" 
                                                           onclick="return confirm('Yakin ingin menghapus banom <?= $banom['nama_banom'] ?>?')">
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
                                                    <p class="text-muted mt-2">Belum ada data banom</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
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

    <!-- Modal Tambah -->
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="tambah">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Badan Otonom</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Nama Banom <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_banom" class="form-control" required placeholder="Contoh: Muslimat Nahdlatul Ulama">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Singkatan <span class="text-danger">*</span></label>
                                    <input type="text" name="singkatan" class="form-control" required placeholder="Muslimat NU">
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Keterangan</label>
                                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Deskripsi singkat tentang banom"></textarea>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Alamat</label>
                                    <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat sekretariat banom"></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">No. Telepon</label>
                                    <input type="text" name="no_telp" class="form-control" placeholder="08xxxxxxxxxx">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" placeholder="email@banom.com">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Tahun Berdiri</label>
                                    <input type="number" name="tahun_berdiri" class="form-control" placeholder="<?= date('Y') ?>" min="1900" max="<?= date('Y') ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Warna Header KTA</label>
                                    <input type="color" name="warna_header" class="form-control" value="#1a5f3e">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="form-control" style="height:38px; background:#f8f9fa; border:1px solid #dee2e6;">
                                        <small class="text-muted">Preview warna KTA</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Logo Kiri (untuk KTA)</label>
                                    <input type="file" name="logo_kiri" class="form-control" accept="image/*">
                                    <small class="text-muted">Format: JPG, PNG (Max: 1MB)</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Logo Kanan (untuk KTA)</label>
                                    <input type="file" name="logo_kanan" class="form-control" accept="image/*">
                                    <small class="text-muted">Format: JPG, PNG (Max: 1MB)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit -->
    <div class="modal fade" id="modalEdit" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id_banom" id="edit_id_banom">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Badan Otonom</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Nama Banom <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_banom" id="edit_nama_banom" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Singkatan <span class="text-danger">*</span></label>
                                    <input type="text" name="singkatan" id="edit_singkatan" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Keterangan</label>
                                    <textarea name="keterangan" id="edit_keterangan" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Alamat</label>
                                    <textarea name="alamat" id="edit_alamat" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">No. Telepon</label>
                                    <input type="text" name="no_telp" id="edit_no_telp" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" id="edit_email" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tahun Berdiri</label>
                                    <input type="number" name="tahun_berdiri" id="edit_tahun_berdiri" class="form-control" min="1900" max="<?= date('Y') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Warna Header KTA</label>
                                    <input type="color" name="warna_header" id="edit_warna_header" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Logo Kiri (untuk KTA)</label>
                                    <div id="edit_logo_kiri_preview" class="mb-2"></div>
                                    <input type="file" name="logo_kiri" class="form-control" accept="image/*">
                                    <small class="text-muted">Kosongkan jika tidak ingin mengubah logo</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Logo Kanan (untuk KTA)</label>
                                    <div id="edit_logo_kanan_preview" class="mb-2"></div>
                                    <input type="file" name="logo_kanan" class="form-control" accept="image/*">
                                    <small class="text-muted">Kosongkan jika tidak ingin mengubah logo</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning"><i class="bi bi-save me-2"></i>Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail -->
    <div class="modal fade" id="modalDetail" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Detail Badan Otonom</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>Nama Banom</strong></td>
                                    <td id="detail_nama_banom">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Singkatan</strong></td>
                                    <td id="detail_singkatan">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Logo KTA</strong></td>
                                    <td id="detail_logo">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Keterangan</strong></td>
                                    <td id="detail_keterangan">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Alamat</strong></td>
                                    <td id="detail_alamat">-</td>
                                </tr>
                                <tr>
                                    <td><strong>No. Telepon</strong></td>
                                    <td id="detail_no_telp">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Email</strong></td>
                                    <td id="detail_email">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Tahun Berdiri</strong></td>
                                    <td id="detail_tahun_berdiri">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Warna Header</strong></td>
                                    <td>
                                        <span id="detail_warna_header" style="display:inline-block; width:50px; height:30px; border:1px solid #ddd;"></span>
                                        <span id="detail_warna_code" class="ms-2">-</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Jumlah Anggota</strong></td>
                                    <td id="detail_total_anggota">-</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="/sipnu_batola/assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="/sipnu_batola/assets/js/bootstrap.bundle.min.js"></script>
    <script src="/sipnu_batola/assets/js/main.js"></script>
    
    <script>
    function editBanom(data) {
        document.getElementById('edit_id_banom').value = data.id_banom;
        document.getElementById('edit_nama_banom').value = data.nama_banom;
        document.getElementById('edit_singkatan').value = data.singkatan;
        document.getElementById('edit_keterangan').value = data.keterangan || '';
        document.getElementById('edit_alamat').value = data.alamat || '';
        document.getElementById('edit_no_telp').value = data.no_telp || '';
        document.getElementById('edit_email').value = data.email || '';
        document.getElementById('edit_tahun_berdiri').value = data.tahun_berdiri || '';
        document.getElementById('edit_warna_header').value = data.warna_header || '#1a5f3e';
        
        // Preview logo
        let logoKiriPreview = '';
        let logoKananPreview = '';
        
        if (data.logo_kiri) {
            logoKiriPreview = '<img src="/sipnu_batola/' + data.logo_kiri + '" style="height:50px; border:1px solid #ddd; padding:5px;">';
        }
        if (data.logo_kanan) {
            logoKananPreview = '<img src="/sipnu_batola/' + data.logo_kanan + '" style="height:50px; border:1px solid #ddd; padding:5px;">';
        }
        
        document.getElementById('edit_logo_kiri_preview').innerHTML = logoKiriPreview;
        document.getElementById('edit_logo_kanan_preview').innerHTML = logoKananPreview;
        
        var modalEdit = new bootstrap.Modal(document.getElementById('modalEdit'));
        modalEdit.show();
    }
    
    function viewDetail(data) {
        document.getElementById('detail_nama_banom').textContent = data.nama_banom;
        document.getElementById('detail_singkatan').innerHTML = '<span class="badge bg-primary">' + data.singkatan + '</span>';
        document.getElementById('detail_keterangan').textContent = data.keterangan || '-';
        document.getElementById('detail_alamat').textContent = data.alamat || '-';
        document.getElementById('detail_no_telp').textContent = data.no_telp || '-';
        document.getElementById('detail_email').textContent = data.email || '-';
        document.getElementById('detail_tahun_berdiri').textContent = data.tahun_berdiri || '-';
        document.getElementById('detail_warna_header').style.backgroundColor = data.warna_header || '#1a5f3e';
        document.getElementById('detail_warna_code').textContent = data.warna_header || '#1a5f3e';
        document.getElementById('detail_total_anggota').innerHTML = '<span class="badge bg-info">' + data.total_anggota + ' anggota</span>';
        
        // Logo preview
        let logoHtml = '';
        if (data.logo_kiri) {
            logoHtml += '<img src="/sipnu_batola/' + data.logo_kiri + '" style="height:60px; margin-right:10px; border:1px solid #ddd; padding:5px;">';
        }
        if (data.logo_kanan) {
            logoHtml += '<img src="/sipnu_batola/' + data.logo_kanan + '" style="height:60px; border:1px solid #ddd; padding:5px;">';
        }
        if (!data.logo_kiri && !data.logo_kanan) {
            logoHtml = '-';
        }
        document.getElementById('detail_logo').innerHTML = logoHtml;
        
        var modalDetail = new bootstrap.Modal(document.getElementById('modalDetail'));
        modalDetail.show();
    }
    </script>
</body>
</html>
