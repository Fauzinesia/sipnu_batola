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

// Helper: ambil nilai int atau NULL
function to_int_or_null($val) {
    if (!isset($val) || $val === '' || $val === '0') return 'NULL';
    return (int)$val;
}

// Handle TAMBAH USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah') {
    $nama      = clean($_POST['nama']);
    $username  = clean($_POST['username']);
    $email     = !empty($_POST['email']) ? clean($_POST['email']) : NULL;
    $password  = $_POST['password'] ?? '';
    $role      = clean($_POST['role']);
    $id_wilayah = $_POST['id_wilayah'] ?? '';
    $id_banom   = $_POST['id_banom'] ?? '';
    $id_anggota = $_POST['id_anggota'] ?? '';
    $status    = clean($_POST['status'] ?? 'Aktif');

    if (!$nama || !$username || !$password || !$role) {
        $error = 'Nama, Username, Password, dan Role wajib diisi!';
    } else {
        // Validasi keunikan username dan email
        $cekUser = query("SELECT id_user FROM tb_user WHERE username = '$username'");
        if (num_rows($cekUser) > 0) {
            $error = 'Username sudah digunakan!';
        } else if (!empty($email)) {
            $cekEmail = query("SELECT id_user FROM tb_user WHERE email = '$email'");
            if (num_rows($cekEmail) > 0) {
                $error = 'Email sudah digunakan!';
            }
        }

        if (!$error) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $wilayah_sql = to_int_or_null($id_wilayah);
            $banom_sql   = to_int_or_null($id_banom);
            $email_sql   = !empty($email) ? "'$email'" : 'NULL';

            $ins = query("INSERT INTO tb_user (nama, username, email, password, role, id_wilayah, id_banom, status) VALUES ('$nama', '$username', $email_sql, '$hash', '$role', $wilayah_sql, $banom_sql, '$status')");
            if ($ins) {
                // Kaitkan ke anggota jika dipilih
                $new_id = insert_id();
                if (!empty($id_anggota)) {
                    $id_anggota_int = (int)$id_anggota;
                    query("UPDATE tb_anggota SET id_user = $new_id WHERE id_anggota = $id_anggota_int");
                }
                query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menambah user: $nama ($role)')");
                $success = 'User berhasil ditambahkan!';
            } else {
                $error = 'Gagal menambahkan user!';
            }
        }
    }
}

// Handle EDIT USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id_user   = (int)$_POST['id_user'];
    $nama      = clean($_POST['nama']);
    $username  = clean($_POST['username']);
    $email     = !empty($_POST['email']) ? clean($_POST['email']) : NULL;
    $password  = $_POST['password'] ?? ''; // opsional
    $role      = clean($_POST['role']);
    $id_wilayah = $_POST['id_wilayah'] ?? '';
    $id_banom   = $_POST['id_banom'] ?? '';
    $id_anggota = $_POST['id_anggota'] ?? '';
    $status    = clean($_POST['status'] ?? 'Aktif');

    if (!$nama || !$username || !$role) {
        $error = 'Nama, Username, dan Role wajib diisi!';
    } else {
        // Validasi keunikan username dan email (kecuali diri sendiri)
        $cekUser = query("SELECT id_user FROM tb_user WHERE username = '$username' AND id_user != $id_user");
        if (num_rows($cekUser) > 0) {
            $error = 'Username sudah digunakan!';
        } else if (!empty($email)) {
            $cekEmail = query("SELECT id_user FROM tb_user WHERE email = '$email' AND id_user != $id_user");
            if (num_rows($cekEmail) > 0) {
                $error = 'Email sudah digunakan!';
            }
        }

        if (!$error) {
            // Ambil password lama
            $qOld = query("SELECT password FROM tb_user WHERE id_user = $id_user");
            $old  = fetch_assoc($qOld);
            $newPass = !empty($password) ? password_hash($password, PASSWORD_BCRYPT) : $old['password'];

            $wilayah_sql = to_int_or_null($id_wilayah);
            $banom_sql   = to_int_or_null($id_banom);
            $email_sql   = !empty($email) ? "'$email'" : 'NULL';

            $upd = query("UPDATE tb_user SET 
                          nama = '$nama', 
                          username = '$username', 
                          email = $email_sql, 
                          password = '$newPass', 
                          role = '$role', 
                          id_wilayah = $wilayah_sql, 
                          id_banom = $banom_sql, 
                          status = '$status' 
                          WHERE id_user = $id_user");
            if ($upd) {
                // Perbarui relasi ke anggota: kosongkan dulu semua yang terhubung ke user ini
                query("UPDATE tb_anggota SET id_user = NULL WHERE id_user = $id_user");
                if (!empty($id_anggota)) {
                    $id_anggota_int = (int)$id_anggota;
                    query("UPDATE tb_anggota SET id_user = $id_user WHERE id_anggota = $id_anggota_int");
                }
                query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Mengupdate user: $nama ($role)')");
                $success = 'User berhasil diupdate!';
            } else {
                $error = 'Gagal mengupdate user!';
            }
        }
    }
}

// Handle DELETE USER
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_user = (int)$_GET['id'];

    // Cegah hapus jika dipakai oleh anggota
    $cek_rel = query("SELECT COUNT(*) AS total FROM tb_anggota WHERE id_user = $id_user");
    $total_rel = fetch_assoc($cek_rel)['total'];

    if ($total_rel > 0) {
        $error = "User tidak bisa dihapus karena dipakai oleh $total_rel data anggota!";
    } else {
        $del = query("DELETE FROM tb_user WHERE id_user = $id_user");
        if ($del) {
            query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ({$_SESSION['user_id']}, 'Menghapus user ID: $id_user')");
            $success = 'User berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus user!';
        }
    }
}

// Data referensi untuk select
$q_wilayah = query("SELECT id_wilayah, nama_wilayah FROM tb_wilayah ORDER BY nama_wilayah ASC");
$list_wilayah = fetch_all($q_wilayah);

$q_banom = query("SELECT id_banom, nama_banom, singkatan FROM tb_banom ORDER BY nama_banom ASC");
$list_banom = fetch_all($q_banom);

// Data anggota untuk dropdown relasi user-anggota
$q_anggota = query("SELECT id_anggota, nama_lengkap, no_anggota FROM tb_anggota ORDER BY nama_lengkap ASC");
$list_anggota = fetch_all($q_anggota);

// Ambil semua user
$q_users = query("SELECT u.*, w.nama_wilayah, b.nama_banom, a.id_anggota, a.nama_lengkap AS nama_anggota, a.no_anggota 
                  FROM tb_user u 
                  LEFT JOIN tb_wilayah w ON u.id_wilayah = w.id_wilayah 
                  LEFT JOIN tb_banom b ON u.id_banom = b.id_banom 
                  LEFT JOIN tb_anggota a ON a.id_user = u.id_user 
                  ORDER BY u.created_at DESC");
$data_users = fetch_all($q_users);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengguna - SIPNU Batola</title>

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
                            <h3>Data Pengguna (User)</h3>
                            <p class="text-subtitle text-muted">Manajemen akun pengguna aplikasi</p>
                        </div>
                        <div class="col-12 col-md-6 order-md-2 order-first">
                            <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/sipnu_batola/admin/index.php">Dashboard</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Pengguna</li>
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
                                    <h5 class="card-title">Daftar Pengguna (<?= count($data_users) ?> pengguna)</h5>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                                        <i class="bi bi-plus-circle me-2"></i>Tambah User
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
                                            <th>Nama</th>
                                            <th>Username</th>
                                            <th>Role</th>
                                            <th>Unit</th>
                                            <th>Status</th>
                                            <th>Kontak</th>
                                            <th>Login Terakhir</th>
                                            <th width="12%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($data_users)): ?>
                                            <?php $no = 1; foreach($data_users as $user): ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td><strong><?= $user['nama'] ?></strong></td>
                                                <td><span class="badge bg-secondary"><?= $user['username'] ?></span></td>
                                                <td><span class="badge bg-info"><?= strtoupper($user['role']) ?></span></td>
                                                <td>
                                                    <?php if($user['nama_wilayah']): ?>
                                                        <small><i class="bi bi-pin-map"></i> Wilayah: <?= $user['nama_wilayah'] ?></small>
                                                    <?php elseif($user['nama_banom']): ?>
                                                        <small><i class="bi bi-people"></i> Banom: <?= $user['nama_banom'] ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge <?= ($user['status']==='Aktif'?'bg-success':'bg-danger') ?>"><?= $user['status'] ?></span>
                                                </td>
                                                <td>
                                                    <?php if($user['email']): ?>
                                                        <small><i class="bi bi-envelope"></i> <?= $user['email'] ?></small>
                                                    <?php else: ?>-
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : '-' ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <button type="button" class="btn btn-warning" onclick='editUser(<?= json_encode($user) ?>)' title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <a href="?action=delete&id=<?= $user['id_user'] ?>" class="btn btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus user <?= $user['nama'] ?>?')">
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
                                                    <p class="text-muted mt-2">Belum ada data pengguna</p>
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

    <!-- Modal Tambah User -->
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="tambah">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Pengguna</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                                    <input type="text" name="nama" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" name="username" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password <span class="text-danger">*</span></label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Role <span class="text-danger">*</span></label>
                                    <select name="role" class="form-select" required>
                                        <option value="admin">Admin</option>
                                        <option value="operator">Operator</option>
                                        <option value="anggota">Anggota</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="Aktif">Aktif</option>
                                        <option value="Nonaktif">Nonaktif</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Wilayah (opsional)</label>
                                    <select name="id_wilayah" class="form-select">
                                        <option value="">- Pilih Wilayah -</option>
                                        <?php foreach($list_wilayah as $w): ?>
                                        <option value="<?= $w['id_wilayah'] ?>"><?= $w['nama_wilayah'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <div class="mb-3">
                                <label class="form-label">Banom (opsional)</label>
                                <select name="id_banom" class="form-select">
                                    <option value="">- Pilih Banom -</option>
                                    <?php foreach($list_banom as $b): ?>
                                    <option value="<?= $b['id_banom'] ?>"><?= $b['nama_banom'] ?> (<?= $b['singkatan'] ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Pilih salah satu: Wilayah atau Banom sesuai afiliasi.</small>
                            </div>
                                <div class="mb-3">
                                    <label class="form-label">Anggota terkait (opsional)</label>
                                    <select name="id_anggota" class="form-select">
                                        <option value="">- Pilih Anggota -</option>
                                        <?php foreach($list_anggota as $a): ?>
                                        <option value="<?= $a['id_anggota'] ?>"><?= $a['nama_lengkap'] ?> (<?= $a['no_anggota'] ?: '-' ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Mengaitkan akun user dengan data anggota yang ada.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit User -->
    <div class="modal fade" id="modalEdit" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id_user" id="edit_id_user">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Pengguna</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                                    <input type="text" name="nama" id="edit_nama" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" name="username" id="edit_username" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" id="edit_email" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password (opsional)</label>
                                    <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diubah">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Role <span class="text-danger">*</span></label>
                                    <select name="role" id="edit_role" class="form-select" required>
                                        <option value="admin">Admin</option>
                                        <option value="operator">Operator</option>
                                        <option value="anggota">Anggota</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" id="edit_status" class="form-select">
                                        <option value="Aktif">Aktif</option>
                                        <option value="Nonaktif">Nonaktif</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Wilayah (opsional)</label>
                                    <select name="id_wilayah" id="edit_id_wilayah" class="form-select">
                                        <option value="">- Pilih Wilayah -</option>
                                        <?php foreach($list_wilayah as $w): ?>
                                        <option value="<?= $w['id_wilayah'] ?>"><?= $w['nama_wilayah'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Banom (opsional)</label>
                                    <select name="id_banom" id="edit_id_banom" class="form-select">
                                        <option value="">- Pilih Banom -</option>
                                        <?php foreach($list_banom as $b): ?>
                                        <option value="<?= $b['id_banom'] ?>"><?= $b['nama_banom'] ?> (<?= $b['singkatan'] ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Pilih salah satu: Wilayah atau Banom sesuai afiliasi.</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Anggota terkait (opsional)</label>
                                    <select name="id_anggota" id="edit_id_anggota" class="form-select">
                                        <option value="">- Pilih Anggota -</option>
                                        <?php foreach($list_anggota as $a): ?>
                                        <option value="<?= $a['id_anggota'] ?>"><?= $a['nama_lengkap'] ?> (<?= $a['no_anggota'] ?: '-' ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Mengaitkan akun user dengan data anggota yang ada.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="/sipnu_batola/assets/js/bootstrap.bundle.min.js"></script>
    <script src="/sipnu_batola/assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="/sipnu_batola/assets/js/vendors.js"></script>
    <script src="/sipnu_batola/assets/js/main.js"></script>
    <script>
        function editUser(user) {
            document.getElementById('edit_id_user').value = user.id_user;
            document.getElementById('edit_nama').value = user.nama || '';
            document.getElementById('edit_username').value = user.username || '';
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_role').value = user.role || 'anggota';
            document.getElementById('edit_status').value = user.status || 'Aktif';
            document.getElementById('edit_id_wilayah').value = user.id_wilayah || '';
            document.getElementById('edit_id_banom').value = user.id_banom || '';
            document.getElementById('edit_id_anggota').value = user.id_anggota || '';

            var modal = new bootstrap.Modal(document.getElementById('modalEdit'));
            modal.show();
        }
    </script>
</body>
</html>