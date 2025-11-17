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

// Handle TAMBAH
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nama_wilayah = clean($_POST['nama_wilayah']);
    $tipe_wilayah = clean($_POST['tipe_wilayah']);
    $induk_id = !empty($_POST['induk_id']) ? (int)$_POST['induk_id'] : 'NULL';
    $alamat_sekretariat = clean($_POST['alamat_sekretariat']);
    $ketua = isset($_POST['ketua']) ? clean($_POST['ketua']) : '';
    $kontak = isset($_POST['kontak']) ? clean($_POST['kontak']) : '';
    
    // Validasi nama wilayah unik
    $cek = query("SELECT id_wilayah FROM tb_wilayah WHERE nama_wilayah = '$nama_wilayah'");
    if (num_rows($cek) > 0) {
        $error = "Nama wilayah sudah ada!";
    } else {
        $insert = query("INSERT INTO tb_wilayah (nama_wilayah, tipe_wilayah, induk_id, alamat_sekretariat, ketua, kontak) 
                        VALUES ('$nama_wilayah', '$tipe_wilayah', $induk_id, '$alamat_sekretariat', '$ketua', '$kontak')");
        
        if ($insert) {
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menambah wilayah: $nama_wilayah')");
            $success = "Wilayah berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan wilayah!";
        }
    }
}

// Handle EDIT
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id_wilayah = (int)$_POST['id_wilayah'];
    $nama_wilayah = clean($_POST['nama_wilayah']);
    $tipe_wilayah = clean($_POST['tipe_wilayah']);
    $induk_id = !empty($_POST['induk_id']) ? (int)$_POST['induk_id'] : 'NULL';
    $alamat_sekretariat = clean($_POST['alamat_sekretariat']);
    $ketua = isset($_POST['ketua']) ? clean($_POST['ketua']) : '';
    $kontak = isset($_POST['kontak']) ? clean($_POST['kontak']) : '';
    
    // Validasi nama wilayah unik (kecuali untuk data sendiri)
    $cek = query("SELECT id_wilayah FROM tb_wilayah WHERE nama_wilayah = '$nama_wilayah' AND id_wilayah != $id_wilayah");
    if (num_rows($cek) > 0) {
        $error = "Nama wilayah sudah ada!";
    } else {
        $update = query("UPDATE tb_wilayah SET 
                        nama_wilayah = '$nama_wilayah',
                        tipe_wilayah = '$tipe_wilayah',
                        induk_id = $induk_id,
                        alamat_sekretariat = '$alamat_sekretariat',
                        ketua = '$ketua',
                        kontak = '$kontak'
                        WHERE id_wilayah = $id_wilayah");
        
        if ($update) {
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Mengupdate wilayah: $nama_wilayah')");
            $success = "Wilayah berhasil diupdate!";
        } else {
            $error = "Gagal mengupdate wilayah!";
        }
    }
}

// Handle DELETE
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_wilayah = (int)$_GET['id'];
    
    // Cek apakah wilayah sudah digunakan
    $cek_anggota = query("SELECT COUNT(*) as total FROM tb_anggota WHERE id_wilayah = $id_wilayah");
    $total_anggota = fetch_assoc($cek_anggota)['total'];
    
    if ($total_anggota > 0) {
        $error = "Wilayah tidak bisa dihapus karena sudah digunakan oleh $total_anggota anggota!";
    } else {
        $delete = query("DELETE FROM tb_wilayah WHERE id_wilayah = $id_wilayah");
        
        if ($delete) {
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menghapus wilayah ID: $id_wilayah')");
            $success = "Wilayah berhasil dihapus!";
        } else {
            $error = "Gagal menghapus wilayah!";
        }
    }
}

// Get all wilayah
$query_wilayah = query("SELECT w.*, 
                        w_induk.nama_wilayah as nama_induk,
                        (SELECT COUNT(*) FROM tb_anggota WHERE id_wilayah = w.id_wilayah) as total_anggota 
                        FROM tb_wilayah w 
                        LEFT JOIN tb_wilayah w_induk ON w.induk_id = w_induk.id_wilayah
                        ORDER BY w.tipe_wilayah ASC, w.nama_wilayah ASC");
$data_wilayah = fetch_all($query_wilayah);

// Get list wilayah untuk dropdown induk (hanya PCNU dan MWCNU)
$query_induk = query("SELECT id_wilayah, nama_wilayah, tipe_wilayah FROM tb_wilayah WHERE tipe_wilayah IN ('PCNU', 'MWCNU') ORDER BY tipe_wilayah, nama_wilayah");
$list_induk = fetch_all($query_induk);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Wilayah PAC/MWC - SIPNU Batola</title>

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
                            <h3>Data Wilayah PAC/MWC NU</h3>
                            <p class="text-subtitle text-muted">Manajemen wilayah organisasi NU</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Wilayah</li>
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
                                    <h5 class="card-title">Daftar Wilayah (<?= count($data_wilayah) ?> wilayah)</h5>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                                        <i class="bi bi-plus-circle me-2"></i>Tambah Wilayah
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
                                            <th>Nama Wilayah</th>
                                            <th>Tipe</th>
                                            <th>Induk</th>
                                            <th>Pengurus</th>
                                            <th>Kontak</th>
                                            <th>Anggota</th>
                                            <th width="12%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($data_wilayah)): ?>
                                            <?php 
                                            $no = 1;
                                            foreach($data_wilayah as $wilayah): 
                                            ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td><strong><?= $wilayah['nama_wilayah'] ?></strong></td>
                                                <td>
                                                    <?php
                                                    $badge_class = '';
                                                    switch($wilayah['tipe_wilayah']) {
                                                        case 'PCNU': $badge_class = 'bg-danger'; break;
                                                        case 'MWCNU': $badge_class = 'bg-warning'; break;
                                                        case 'RANTING': $badge_class = 'bg-info'; break;
                                                    }
                                                    ?>
                                                    <span class="badge <?= $badge_class ?>"><?= $wilayah['tipe_wilayah'] ?></span>
                                                </td>
                                                <td><?= $wilayah['nama_induk'] ?: '-' ?></td>
                                                <td>
                                                    <?php if($wilayah['ketua']): ?>
                                                    <small><strong>Ketua:</strong> <?= $wilayah['ketua'] ?></small>
                                                    <?php else: ?>
                                                    -
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if($wilayah['kontak']): ?>
                                                    <small><i class="bi bi-phone"></i> <?= $wilayah['kontak'] ?></small>
                                                    <?php else: ?>
                                                    -
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success"><?= $wilayah['total_anggota'] ?></span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <button type="button" class="btn btn-info" onclick='viewDetail(<?= json_encode($wilayah) ?>)' title="Detail">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-warning" onclick='editWilayah(<?= json_encode($wilayah) ?>)' title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <a href="?action=delete&id=<?= $wilayah['id_wilayah'] ?>" class="btn btn-danger" title="Hapus" 
                                                           onclick="return confirm('Yakin ingin menghapus wilayah <?= $wilayah['nama_wilayah'] ?>?')">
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
                                                    <p class="text-muted mt-2">Belum ada data wilayah</p>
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
                <form method="POST" action="">
                    <input type="hidden" name="action" value="tambah">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Wilayah</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Nama Wilayah <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_wilayah" class="form-control" required placeholder="Contoh: PAC Marabahan">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Tipe <span class="text-danger">*</span></label>
                                    <select name="tipe_wilayah" class="form-select" required>
                                        <option value="">Pilih...</option>
                                        <option value="PCNU">PCNU</option>
                                        <option value="MWCNU">MWCNU</option>
                                        <option value="RANTING">RANTING</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Wilayah Induk</label>
                                    <select name="induk_id" class="form-select">
                                        <option value="">Tidak ada (Level tertinggi)</option>
                                        <?php foreach($list_induk as $induk): ?>
                                        <option value="<?= $induk['id_wilayah'] ?>"><?= $induk['tipe_wilayah'] ?> - <?= $induk['nama_wilayah'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Kosongkan jika ini adalah PCNU atau tidak punya induk</small>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Alamat Sekretariat</label>
                                    <textarea name="alamat_sekretariat" class="form-control" rows="2" placeholder="Alamat lengkap sekretariat"></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Ketua</label>
                                    <input type="text" name="ketua" class="form-control" placeholder="Nama lengkap ketua">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kontak (No. HP/Email)</label>
                                    <input type="text" name="kontak" class="form-control" placeholder="08xxxxxxxxxx / email@wilayah.nu">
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
                <form method="POST" action="">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id_wilayah" id="edit_id_wilayah">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Wilayah</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Nama Wilayah <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_wilayah" id="edit_nama_wilayah" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Tipe <span class="text-danger">*</span></label>
                                    <select name="tipe_wilayah" id="edit_tipe_wilayah" class="form-select" required>
                                        <option value="PCNU">PCNU</option>
                                        <option value="MWCNU">MWCNU</option>
                                        <option value="RANTING">RANTING</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Wilayah Induk</label>
                                    <select name="induk_id" id="edit_induk_id" class="form-select">
                                        <option value="">Tidak ada (Level tertinggi)</option>
                                        <?php foreach($list_induk as $induk): ?>
                                        <option value="<?= $induk['id_wilayah'] ?>"><?= $induk['tipe_wilayah'] ?> - <?= $induk['nama_wilayah'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">Alamat Sekretariat</label>
                                    <textarea name="alamat_sekretariat" id="edit_alamat_sekretariat" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Ketua</label>
                                    <input type="text" name="ketua" id="edit_ketua" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kontak (No. HP/Email)</label>
                                    <input type="text" name="kontak" id="edit_kontak" class="form-control">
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
                    <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Detail Wilayah</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>Nama Wilayah</strong></td>
                                    <td id="detail_nama_wilayah">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Tipe</strong></td>
                                    <td id="detail_tipe_wilayah">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Wilayah Induk</strong></td>
                                    <td id="detail_nama_induk">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Alamat Sekretariat</strong></td>
                                    <td id="detail_alamat_sekretariat">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Ketua</strong></td>
                                    <td id="detail_ketua">-</td>
                                </tr>
                                <tr>
                                    <td><strong>Kontak</strong></td>
                                    <td id="detail_kontak">-</td>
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
    function editWilayah(data) {
        document.getElementById('edit_id_wilayah').value = data.id_wilayah;
        document.getElementById('edit_nama_wilayah').value = data.nama_wilayah;
        document.getElementById('edit_tipe_wilayah').value = data.tipe_wilayah;
        document.getElementById('edit_induk_id').value = data.induk_id || '';
        document.getElementById('edit_alamat_sekretariat').value = data.alamat_sekretariat || '';
        document.getElementById('edit_ketua').value = data.ketua || '';
        document.getElementById('edit_kontak').value = data.kontak || '';
        
        var modalEdit = new bootstrap.Modal(document.getElementById('modalEdit'));
        modalEdit.show();
    }
    
    function viewDetail(data) {
        document.getElementById('detail_nama_wilayah').textContent = data.nama_wilayah;
        
        let badgeClass = '';
        switch(data.tipe_wilayah) {
            case 'PCNU': badgeClass = 'bg-danger'; break;
            case 'MWCNU': badgeClass = 'bg-warning'; break;
            case 'RANTING': badgeClass = 'bg-info'; break;
        }
        document.getElementById('detail_tipe_wilayah').innerHTML = '<span class="badge ' + badgeClass + '">' + data.tipe_wilayah + '</span>';
        
        document.getElementById('detail_nama_induk').textContent = data.nama_induk || '-';
        document.getElementById('detail_alamat_sekretariat').textContent = data.alamat_sekretariat || '-';
        document.getElementById('detail_ketua').textContent = data.ketua || '-';
        document.getElementById('detail_kontak').textContent = data.kontak || '-';
        document.getElementById('detail_total_anggota').innerHTML = '<span class="badge bg-success">' + data.total_anggota + ' anggota</span>';
        
        var modalDetail = new bootstrap.Modal(document.getElementById('modalDetail'));
        modalDetail.show();
    }
    </script>
</body>
</html>
