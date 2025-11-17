<?php
session_start();
require_once '../../config/koneksi.php';

// Cek login dan role (admin dan operator bisa akses)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'operator'])) {
    header('Location: ../../login.php');
    exit;
}

$success = '';
$errors = [];

// Handle Submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $nama_lengkap = clean($_POST['nama_lengkap']);
    $nik = clean($_POST['nik']);
    $tempat_lahir = clean($_POST['tempat_lahir']);
    $tanggal_lahir = clean($_POST['tanggal_lahir']);
    $jenis_kelamin = clean($_POST['jenis_kelamin']);
    $alamat = clean($_POST['alamat']);
    $no_hp = clean($_POST['no_hp']);
    $email_anggota = clean($_POST['email_anggota']);
    
    // Fields yang opsional
    $id_kecamatan = !empty($_POST['id_kecamatan']) ? (int)$_POST['id_kecamatan'] : null;
    $id_desa = !empty($_POST['id_desa']) ? (int)$_POST['id_desa'] : null;
    $id_wilayah = !empty($_POST['id_wilayah']) ? (int)$_POST['id_wilayah'] : null;
    $id_banom = !empty($_POST['id_banom']) ? (int)$_POST['id_banom'] : null;
    $jabatan = !empty($_POST['jabatan']) ? clean($_POST['jabatan']) : null;
    $status_keanggotaan = 'Aktif'; // Default status
    $pekerjaan = !empty($_POST['pekerjaan']) ? clean($_POST['pekerjaan']) : null;
    $dibuat_oleh = $_SESSION['user_id'];
    // Remove golongan_darah field as it's not needed in the database structure
    
    // Validasi NIK unik
    $cek_nik = query("SELECT id_anggota FROM tb_anggota WHERE nik = '$nik'");
    if (num_rows($cek_nik) > 0) {
        $errors[] = "NIK sudah terdaftar pada anggota lain!";
    }
    
    // Generate nomor anggota
    // Format: [BANOM]-BATOLA-[TAHUN]-[NOMOR URUT]
    $year = date('Y');
    
    // Ambil kode banom - PERBAIKAN TOTAL
    $banom_code = "NU"; // Default awal
    
    if (!empty($id_banom)) {
        // Ambil data BANOM dari database
        $banom_query = "SELECT singkatan FROM tb_banom WHERE id_banom = " . (int)$id_banom;
        $banom_result = query($banom_query);
        
        if ($banom_result && num_rows($banom_result) > 0) {
            $banom_data = fetch_assoc($banom_result);
            if (!empty($banom_data['singkatan'])) {
                $banom_code = $banom_data['singkatan'];
                error_log("Berhasil mengambil singkatan BANOM: " . $banom_code);
            } else {
                error_log("Singkatan BANOM kosong untuk ID: " . $id_banom);
            }
        } else {
            error_log("Tidak ada data BANOM untuk ID: " . $id_banom);
        }
    } else {
        error_log("ID BANOM kosong");
    }
    
    // Pastikan kode BANOM tidak kosong
    if (empty($banom_code)) {
        $banom_code = "NU"; // Fallback jika singkatan kosong
        error_log("Menggunakan kode default NU karena tidak ada kode BANOM yang valid");
    }
    
    // Debug: Log kode banom yang digunakan
    error_log("Kode BANOM yang digunakan: $banom_code untuk ID BANOM: $id_banom");
    
    // Ambil nomor urut terakhir untuk tahun ini dan banom yang sama
    $last_seq_query = query("SELECT MAX(SUBSTRING_INDEX(no_anggota, '-', -1)) as last_seq 
                            FROM tb_anggota 
                            WHERE no_anggota LIKE '$banom_code-BATOLA-$year-%'");
    $last_seq_data = fetch_assoc($last_seq_query);
    $last_seq = (int)($last_seq_data['last_seq'] ?? 0);
    $new_seq = $last_seq + 1;
    $seq_no = str_pad($new_seq, 4, '0', STR_PAD_LEFT);
    
    // Format nomor anggota
    $no_anggota = "$banom_code-BATOLA-$year-$seq_no";
    
    // Handle upload foto
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if ($_FILES['foto']['size'] <= 2097152) { // 2MB
                $new_filename = 'foto_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = '../../uploads/anggota/' . $new_filename;
                
                // Buat folder jika belum ada
                if (!is_dir('../../uploads/anggota/')) {
                    mkdir('../../uploads/anggota/', 0777, true);
                }
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    $foto = 'uploads/anggota/' . $new_filename;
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
    
    // Generate QR Code untuk KTA
    $qrcode = '';
    if (empty($errors)) {
        // Buat folder QR jika belum ada
        if (!is_dir('../../uploads/qrcode/')) {
            mkdir('../../uploads/qrcode/', 0777, true);
        }
        
        // Generate QR Code dengan library (pastikan library QR sudah diinclude)
        $qr_filename = 'qrcode_' . time() . '_' . uniqid() . '.png';
        $qr_path = '../../uploads/qrcode/' . $qr_filename;
        
        // Data untuk QR Code (nomor anggota dan nama)
        $qr_data = "Nomor: $no_anggota\nNama: $nama_lengkap\nNIK: $nik";
        
        // Gunakan library QR Code yang sudah ada di sistem
        if (function_exists('generateQRCode')) {
            generateQRCode($qr_data, $qr_path);
            $qrcode = 'uploads/qrcode/' . $qr_filename;
        }
    }
    
    // Jika tidak ada error, lanjut insert
    if (empty($errors)) {
        // Start transaction
        query("START TRANSACTION");
        
        try {
            // Prepare optional field values for SQL
            $id_kecamatan_sql = $id_kecamatan !== null && $id_kecamatan !== "" ? $id_kecamatan : "NULL";
            $id_desa_sql = $id_desa !== null && $id_desa !== "" ? $id_desa : "NULL";
            $id_wilayah_sql = $id_wilayah !== null && $id_wilayah !== "" ? $id_wilayah : "NULL";
            $id_banom_sql = $id_banom !== null && $id_banom !== "" ? $id_banom : "NULL";
            $jabatan_sql = !empty($jabatan) ? "'$jabatan'" : "NULL";
            $foto_sql = $foto ? "'$foto'" : "NULL";
            $qrcode_sql = $qrcode ? "'$qrcode'" : "NULL";
            
            $insert = query("INSERT INTO tb_anggota (no_anggota, nama_lengkap, nik, tempat_lahir, tanggal_lahir, jenis_kelamin, 
                            alamat, no_hp, email, id_wilayah, id_kecamatan, id_desa, id_banom, jabatan, status_keanggotaan,
                            foto, qrcode, dibuat_oleh) 
                            VALUES ('$no_anggota', '$nama_lengkap', '$nik', '$tempat_lahir', '$tanggal_lahir', '$jenis_kelamin', 
                            '$alamat', '$no_hp', '$email_anggota', $id_wilayah_sql, $id_kecamatan_sql, $id_desa_sql, $id_banom_sql, 
                            $jabatan_sql, '$status_keanggotaan', $foto_sql, $qrcode_sql, $dibuat_oleh)");
            
            if (!$insert) {
                throw new Exception("Gagal menambahkan anggota!");
            }
            
            // Log aktivitas
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menambah anggota: $nama_lengkap')");
            
            // Commit transaction
            query("COMMIT");
            
            $success = "Anggota berhasil ditambahkan dengan nomor: $no_anggota";
            
            // Redirect setelah 2 detik
            header("refresh:2;url=anggota.php");
        } catch (Exception $e) {
            // Rollback jika terjadi error
            query("ROLLBACK");
            $error = $e->getMessage();
        }
    }
}

// Get data untuk dropdown
$query_wilayah = query("SELECT * FROM tb_wilayah ORDER BY nama_wilayah");
$list_wilayah = fetch_all($query_wilayah);

$query_banom = query("SELECT * FROM tb_banom ORDER BY nama_banom");
$list_banom = fetch_all($query_banom);

$query_kecamatan = query("SELECT * FROM tb_kecamatan ORDER BY nama_kecamatan");
$list_kecamatan = fetch_all($query_kecamatan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Anggota - SIPNU Batola</title>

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
                            <h3>Tambah Anggota</h3>
                            <p class="text-subtitle text-muted">Formulir tambah anggota baru PCNU Barito Kuala</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/anggota/anggota.php">Data Anggota</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Tambah Anggota</li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>

                <?php if (!empty($success)): ?>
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

                <?php if (!empty($errors)): ?>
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
                            <h4 class="card-title">Form Tambah Anggota</h4>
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
                                        
                                        <!-- Nama Lengkap -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="nama_lengkap">Nama Lengkap <span class="text-danger">*</span></label>
                                                <input type="text" id="nama_lengkap" class="form-control" name="nama_lengkap" required>
                                            </div>
                                        </div>
                                        
                                        <!-- NIK -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="nik">NIK <span class="text-danger">*</span></label>
                                                <input type="text" id="nik" class="form-control" name="nik" required maxlength="16" minlength="16">
                                            </div>
                                        </div>
                                        
                                        <!-- Jenis Kelamin -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="jenis_kelamin">Jenis Kelamin <span class="text-danger">*</span></label>
                                                <select id="jenis_kelamin" class="form-select" name="jenis_kelamin" required>
                                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                                    <option value="L">Laki-laki</option>
                                                    <option value="P">Perempuan</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Tempat Lahir -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="tempat_lahir">Tempat Lahir <span class="text-danger">*</span></label>
                                                <input type="text" id="tempat_lahir" class="form-control" name="tempat_lahir" required>
                                            </div>
                                        </div>
                                        
                                        <!-- Tanggal Lahir -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="tanggal_lahir">Tanggal Lahir <span class="text-danger">*</span></label>
                                                <input type="date" id="tanggal_lahir" class="form-control" name="tanggal_lahir" required>
                                            </div>
                                        </div>
                                        
                                        <!-- Alamat -->
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="alamat">Alamat <span class="text-danger">*</span></label>
                                                <textarea id="alamat" class="form-control" name="alamat" rows="3" required></textarea>
                                            </div>
                                        </div>
                                        
                                        <!-- No HP -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="no_hp">Nomor HP</label>
                                                <input type="text" id="no_hp" class="form-control" name="no_hp">
                                            </div>
                                        </div>
                                        
                                        <!-- Email -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="email_anggota">Email</label>
                                                <input type="email" id="email_anggota" class="form-control" name="email_anggota">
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
                                                    <option value="<?= $kec['id_kecamatan'] ?>"><?= $kec['nama_kecamatan'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Desa -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="id_desa">Desa</label>
                                                <select id="id_desa" class="form-select" name="id_desa">
                                                    <option value="">-- Pilih Desa (Pilih Kecamatan Terlebih Dahulu) --</option>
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
                                                    <option value="<?= $wil['id_wilayah'] ?>"><?= $wil['nama_wilayah'] ?></option>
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
                                        
                                        <!-- Banom -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="id_banom">Badan Otonom (Banom)</label>
                                                <select id="id_banom" class="form-select" name="id_banom">
                                                    <option value="">-- Pilih Banom (Opsional) --</option>
                                                    <?php foreach($list_banom as $banom): ?>
                                                    <option value="<?= $banom['id_banom'] ?>"><?= $banom['nama_banom'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Jabatan -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="jabatan">Jabatan</label>
                                                <input type="text" id="jabatan" class="form-control" name="jabatan">
                                            </div>
                                        </div>
                                        
                                        <!-- Data Tambahan -->
                                        <div class="col-md-12 mt-4">
                                            <div class="alert alert-light-primary">
                                                <h6 class="alert-heading mb-1">Data Tambahan</h6>
                                                <p class="mb-0"><i class="bi bi-info-circle me-1"></i> Informasi tambahan anggota</p>
                                            </div>
                                        </div>
                                        


                                        <!-- Foto -->
                                        <div class="col-md-12 mt-3">
                                            <div class="form-group">
                                                <label for="foto">Foto</label>
                                                <input type="file" id="foto" class="form-control" name="foto">
                                                <small class="text-muted">Format: JPG, JPEG, PNG. Maks: 2MB</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12 d-flex justify-content-end mt-4">
                                            <button type="submit" class="btn btn-primary me-1 mb-1">Simpan</button>
                                            <a href="anggota.php" class="btn btn-light-secondary me-1 mb-1">Batal</a>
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
    // Script untuk mengambil data desa berdasarkan kecamatan
    document.getElementById('id_kecamatan').addEventListener('change', function() {
        const kecamatanId = this.value;
        const desaSelect = document.getElementById('id_desa');
        
        // Reset desa dropdown
        desaSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
        
        if (kecamatanId) {
            // Fetch desa berdasarkan kecamatan
            fetch('get_desa.php?id_kecamatan=' + kecamatanId)
                .then(response => response.json())
                .then(data => {
                    data.forEach(desa => {
                        const option = document.createElement('option');
                        option.value = desa.id_desa;
                        option.textContent = desa.nama_desa;
                        desaSelect.appendChild(option);
                    });
                })
                .catch(error => console.error('Error:', error));
        }
    });
    </script>
</body>
</html>