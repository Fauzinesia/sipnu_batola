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
    header('Location: anggota.php');
    exit;
}

$id_anggota = (int)$_GET['id'];

// Get data anggota
$query_anggota = query("
    SELECT a.*, 
           w.nama_wilayah,
           b.nama_banom,
           k.nama_kecamatan,
           d.nama_desa
    FROM tb_anggota a
    LEFT JOIN tb_wilayah w ON a.id_wilayah = w.id_wilayah
    LEFT JOIN tb_banom b ON a.id_banom = b.id_banom
    LEFT JOIN tb_kecamatan k ON a.id_kecamatan = k.id_kecamatan
    LEFT JOIN tb_desa d ON a.id_desa = d.id_desa
    WHERE a.id_anggota = $id_anggota
");

if (num_rows($query_anggota) == 0) {
    header('Location: anggota.php');
    exit;
}

$data_anggota = fetch_assoc($query_anggota);

// Get data untuk dropdown
$query_wilayah = query("SELECT * FROM tb_wilayah ORDER BY nama_wilayah");
$list_wilayah = fetch_all($query_wilayah);

$query_banom = query("SELECT * FROM tb_banom ORDER BY nama_banom");
$list_banom = fetch_all($query_banom);

$query_kecamatan = query("SELECT * FROM tb_kecamatan ORDER BY nama_kecamatan");
$list_kecamatan = fetch_all($query_kecamatan);

// Get desa berdasarkan kecamatan yang dipilih
$list_desa = [];
if (!empty($data_anggota['id_kecamatan'])) {
    $query_desa = query("SELECT * FROM tb_desa WHERE id_kecamatan = {$data_anggota['id_kecamatan']} ORDER BY nama_desa");
    $list_desa = fetch_all($query_desa);
}

// Handle Submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    
    // Validasi input
    $nama_lengkap = clean($_POST['nama_lengkap']);
    $nik = clean($_POST['nik']);
    $tempat_lahir = clean($_POST['tempat_lahir']);
    $tanggal_lahir = clean($_POST['tanggal_lahir']);
    $jenis_kelamin = clean($_POST['jenis_kelamin']);
    $alamat = clean($_POST['alamat']);
    $no_hp = clean($_POST['no_hp']);
    $email_anggota = clean($_POST['email_anggota']); // Email untuk data anggota
    
    // Fields yang opsional
    $id_kecamatan = !empty($_POST['id_kecamatan']) ? (int)$_POST['id_kecamatan'] : null;
    $id_desa = !empty($_POST['id_desa']) ? (int)$_POST['id_desa'] : null;
    $id_wilayah = !empty($_POST['id_wilayah']) ? (int)$_POST['id_wilayah'] : null;
    $id_banom = !empty($_POST['id_banom']) ? (int)$_POST['id_banom'] : null;
    $jabatan = clean($_POST['jabatan']);
    $status_keanggotaan = clean($_POST['status_keanggotaan']);
    
    // Validasi NIK unik (kecuali NIK yang sama dengan data saat ini)
    $cek_nik = query("SELECT id_anggota FROM tb_anggota WHERE nik = '$nik' AND id_anggota != $id_anggota");
    if (num_rows($cek_nik) > 0) {
        $errors[] = "NIK sudah terdaftar pada anggota lain!";
    }
    
    // Handle upload foto
    $foto_path = $data_anggota['foto']; // Default ke foto yang sudah ada
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if ($_FILES['foto']['size'] <= 2000000) { // Max 2MB
                $new_filename = 'foto_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = '../../uploads/anggota/' . $new_filename;
                
                // Buat folder jika belum ada
                if (!is_dir('../../uploads/anggota/')) {
                    mkdir('../../uploads/anggota/', 0777, true);
                }
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    // Hapus foto lama jika ada
                    if ($data_anggota['foto'] && file_exists('../../' . $data_anggota['foto'])) {
                        unlink('../../' . $data_anggota['foto']);
                    }
                    
                    $foto_path = 'uploads/anggota/' . $new_filename;
                } else {
                    $errors[] = "Gagal upload foto!";
                }
            } else {
                $errors[] = "Ukuran foto maksimal 2MB!";
            }
        } else {
            $errors[] = "Format foto harus JPG, JPEG, atau PNG!";
        }
    }
    
    // Jika tidak ada error, update data
    if (empty($errors)) {
        // Start transaction
        query("START TRANSACTION");
        
        try {
            // Prepare optional field values for SQL
            $id_kecamatan_sql = $id_kecamatan !== null ? $id_kecamatan : "NULL";
            $id_desa_sql = $id_desa !== null ? $id_desa : "NULL";
            $id_wilayah_sql = $id_wilayah !== null ? $id_wilayah : "NULL";
            $id_banom_sql = $id_banom !== null ? $id_banom : "NULL";
            $jabatan_sql = !empty($jabatan) ? "'$jabatan'" : "NULL";
            $foto_sql = $foto_path ? "'$foto_path'" : "NULL";
            
            // Update anggota
            $update_anggota = query("
                UPDATE tb_anggota SET
                    nama_lengkap = '$nama_lengkap',
                    nik = '$nik',
                    tempat_lahir = '$tempat_lahir',
                    tanggal_lahir = '$tanggal_lahir',
                    jenis_kelamin = '$jenis_kelamin',
                    alamat = '$alamat',
                    no_hp = '$no_hp',
                    email = '$email_anggota',
                    id_kecamatan = $id_kecamatan_sql,
                    id_desa = $id_desa_sql,
                    id_wilayah = $id_wilayah_sql,
                    id_banom = $id_banom_sql,
                    jabatan = $jabatan_sql,
                    status_keanggotaan = '$status_keanggotaan',
                    foto = $foto_sql,
                    updated_at = NOW()
                WHERE id_anggota = $id_anggota
            ");
            
            if (!$update_anggota) {
                throw new Exception("Gagal mengupdate data anggota!");
            }
            
            // Log aktivitas
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Mengupdate data anggota: $nama_lengkap (ID: $id_anggota)')");
            
            // Commit transaction
            query("COMMIT");
            
            $_SESSION['success'] = "Data anggota berhasil diupdate!";
            header('Location: anggota.php');
            exit;
            
        } catch (Exception $e) {
            // Rollback jika terjadi error
            query("ROLLBACK");
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Anggota - SIPNU Batola</title>

    <link rel="icon" type="image/png" href="../../assets/images/logo/sipnu-logo1.png">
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
                            <h3>Edit Data Anggota</h3>
                            <p class="text-subtitle text-muted">Formulir edit data anggota PCNU Barito Kuala</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/anggota/anggota.php">Data Anggota</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Edit Anggota</li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (isset($errors) && !empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?>
                        <li><?= $err ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <section class="section">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Form Edit Anggota</h4>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data" class="form form-horizontal">
                                <div class="form-body">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="alert alert-light-primary">
                                                <h6 class="alert-heading mb-1">Data Pribadi</h6>
                                                <p class="mb-0"><i class="bi bi-info-circle me-1"></i> Informasi dasar anggota</p>
                                            </div>
                                        </div>
                                        
                                        <!-- Nomor Anggota (Readonly) -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="no_anggota">Nomor Anggota</label>
                                                <input type="text" id="no_anggota" class="form-control" value="<?= $data_anggota['no_anggota'] ?>" readonly>
                                            </div>
                                        </div>
                                        
                                        <!-- Nama Lengkap -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="nama_lengkap">Nama Lengkap <span class="text-danger">*</span></label>
                                                <input type="text" id="nama_lengkap" class="form-control" name="nama_lengkap" value="<?= $data_anggota['nama_lengkap'] ?>" required>
                                            </div>
                                        </div>
                                        
                                        <!-- NIK -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="nik">NIK <span class="text-danger">*</span></label>
                                                <input type="text" id="nik" class="form-control" name="nik" value="<?= $data_anggota['nik'] ?>" required maxlength="16" minlength="16">
                                            </div>
                                        </div>
                                        
                                        <!-- Tempat Lahir -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="tempat_lahir">Tempat Lahir <span class="text-danger">*</span></label>
                                                <input type="text" id="tempat_lahir" class="form-control" name="tempat_lahir" value="<?= $data_anggota['tempat_lahir'] ?>" required>
                                            </div>
                                        </div>
                                        
                                        <!-- Tanggal Lahir -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="tanggal_lahir">Tanggal Lahir <span class="text-danger">*</span></label>
                                                <input type="date" id="tanggal_lahir" class="form-control" name="tanggal_lahir" value="<?= $data_anggota['tanggal_lahir'] ?>" required>
                                            </div>
                                        </div>
                                        
                                        <!-- Jenis Kelamin -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="jenis_kelamin">Jenis Kelamin <span class="text-danger">*</span></label>
                                                <select id="jenis_kelamin" class="form-select" name="jenis_kelamin" required>
                                                    <option value="L" <?= $data_anggota['jenis_kelamin'] == 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                                    <option value="P" <?= $data_anggota['jenis_kelamin'] == 'P' ? 'selected' : '' ?>>Perempuan</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Alamat -->
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="alamat">Alamat <span class="text-danger">*</span></label>
                                                <textarea id="alamat" class="form-control" name="alamat" rows="3" required><?= $data_anggota['alamat'] ?></textarea>
                                            </div>
                                        </div>
                                        
                                        <!-- No HP -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="no_hp">Nomor HP</label>
                                                <input type="text" id="no_hp" class="form-control" name="no_hp" value="<?= $data_anggota['no_hp'] ?>">
                                            </div>
                                        </div>
                                        
                                        <!-- Email -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="email_anggota">Email</label>
                                                <input type="email" id="email_anggota" class="form-control" name="email_anggota" value="<?= $data_anggota['email'] ?>">
                                            </div>
                                        </div>
                                        
                                        <!-- Data Wilayah -->
                                        <div class="col-md-12 mt-4">
                                            <div class="alert alert-light-primary">
                                                <h6 class="alert-heading mb-1">Data Wilayah</h6>
                                                <p class="mb-0"><i class="bi bi-info-circle me-1"></i> Informasi wilayah anggota</p>
                                            </div>
                                        </div>
                                        
                                        <!-- Kecamatan -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="id_kecamatan">Kecamatan</label>
                                                <select id="id_kecamatan" class="form-select" name="id_kecamatan">
                                                    <option value="">-- Pilih Kecamatan --</option>
                                                    <?php foreach($list_kecamatan as $kec): ?>
                                                    <option value="<?= $kec['id_kecamatan'] ?>" <?= $data_anggota['id_kecamatan'] == $kec['id_kecamatan'] ? 'selected' : '' ?>><?= $kec['nama_kecamatan'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Desa -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="id_desa">Desa</label>
                                                <select id="id_desa" class="form-select" name="id_desa">
                                                    <option value="">-- Pilih Desa --</option>
                                                    <?php foreach($list_desa as $desa): ?>
                                                    <option value="<?= $desa['id_desa'] ?>" <?= $data_anggota['id_desa'] == $desa['id_desa'] ? 'selected' : '' ?>><?= $desa['nama_desa'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Wilayah (PAC/MWC) -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="id_wilayah">Wilayah (PAC/MWC)</label>
                                                <select id="id_wilayah" class="form-select" name="id_wilayah">
                                                    <option value="">-- Pilih Wilayah --</option>
                                                    <?php foreach($list_wilayah as $wil): ?>
                                                    <option value="<?= $wil['id_wilayah'] ?>" <?= $data_anggota['id_wilayah'] == $wil['id_wilayah'] ? 'selected' : '' ?>><?= $wil['nama_wilayah'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Data Organisasi -->
                                        <div class="col-md-12 mt-4">
                                            <div class="alert alert-light-primary">
                                                <h6 class="alert-heading mb-1">Data Organisasi</h6>
                                                <p class="mb-0"><i class="bi bi-info-circle me-1"></i> Informasi keanggotaan dalam organisasi</p>
                                            </div>
                                        </div>
                                        
                                        <!-- Badan Otonom (Banom) -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="id_banom">Badan Otonom (Banom)</label>
                                                <select id="id_banom" class="form-select" name="id_banom">
                                                    <option value="">-- Pilih Banom --</option>
                                                    <?php foreach($list_banom as $bn): ?>
                                                    <option value="<?= $bn['id_banom'] ?>" <?= $data_anggota['id_banom'] == $bn['id_banom'] ? 'selected' : '' ?>><?= $bn['nama_banom'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Jabatan -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="jabatan">Jabatan</label>
                                                <input type="text" id="jabatan" class="form-control" name="jabatan" value="<?= $data_anggota['jabatan'] ?>">
                                            </div>
                                        </div>
                                        
                                        <!-- Status Keanggotaan -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="status_keanggotaan">Status Keanggotaan <span class="text-danger">*</span></label>
                                                <select id="status_keanggotaan" class="form-select" name="status_keanggotaan" required>
                                                    <option value="Aktif" <?= $data_anggota['status_keanggotaan'] == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                                    <option value="Tidak Aktif" <?= $data_anggota['status_keanggotaan'] == 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                                                    <option value="Wafat" <?= $data_anggota['status_keanggotaan'] == 'Wafat' ? 'selected' : '' ?>>Wafat</option>
                                                    <option value="Pindah" <?= $data_anggota['status_keanggotaan'] == 'Pindah' ? 'selected' : '' ?>>Pindah</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Foto -->
                                        <div class="col-md-12 mt-4">
                                            <div class="alert alert-light-primary">
                                                <h6 class="alert-heading mb-1">Foto Anggota</h6>
                                                <p class="mb-0"><i class="bi bi-info-circle me-1"></i> Upload foto anggota (opsional)</p>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="foto">Foto (Max 2MB, JPG/PNG)</label>
                                                <input type="file" id="foto" class="form-control" name="foto" accept="image/jpeg,image/png">
                                                <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <?php if ($data_anggota['foto'] && file_exists('../../' . $data_anggota['foto'])): ?>
                                            <div class="form-group">
                                                <label>Foto Saat Ini</label>
                                                <div>
                                                    <img src="/sipnu_batola/<?= $data_anggota['foto'] ?>" alt="Foto <?= $data_anggota['nama_lengkap'] ?>" class="img-thumbnail" style="max-height: 150px;">
                                                </div>
                                            </div>
                                            <?php else: ?>
                                            <div class="form-group">
                                                <label>Foto Saat Ini</label>
                                                <div>
                                                    <span class="text-muted">Tidak ada foto</span>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Submit Button -->
                                        <div class="col-12 mt-4 d-flex justify-content-between">
                                            <a href="anggota.php" class="btn btn-secondary me-1 mb-1">
                                                <i class="bi bi-arrow-left"></i> Kembali
                                            </a>
                                            <button type="submit" class="btn btn-primary me-1 mb-1">
                                                <i class="bi bi-save"></i> Simpan Perubahan
                                            </button>
                                        </div>
                                    </div>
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
                </div>
            </footer>
        </div>
    </div>

    <script src="/sipnu_batola/assets/vendors/jquery/jquery.min.js"></script>
    <script src="/sipnu_batola/assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="/sipnu_batola/assets/js/bootstrap.bundle.min.js"></script>
    <script src="/sipnu_batola/assets/js/main.js"></script>
    
    <script>
    $(document).ready(function() {
        // Ketika kecamatan dipilih, ambil data desa
        $('#id_kecamatan').change(function() {
            var id_kecamatan = $(this).val();
            if (id_kecamatan) {
                $.ajax({
                    url: 'get_desa.php',
                    type: 'POST',
                    data: {id_kecamatan: id_kecamatan},
                    dataType: 'json',
                    success: function(data) {
                        $('#id_desa').empty();
                        $('#id_desa').append('<option value="">-- Pilih Desa --</option>');
                        $.each(data, function(key, value) {
                            $('#id_desa').append('<option value="'+ value.id_desa +'">'+ value.nama_desa +'</option>');
                        });
                    }
                });
            } else {
                $('#id_desa').empty();
                $('#id_desa').append('<option value="">-- Pilih Desa --</option>');
            }
        });
    });
    </script>
</body>
</html>