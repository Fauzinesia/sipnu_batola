<?php
require_once __DIR__ . '/config/koneksi.php';
session_start();

// Jika sudah login, arahkan ke dashboard sesuai role
if (isset($_SESSION['role'])) {
  if ($_SESSION['role'] === 'admin') {
    header('Location: admin/index.php');
    exit;
  } elseif ($_SESSION['role'] === 'operator') {
    header('Location: operator/index.php');
    exit;
  } else {
    header('Location: anggota/index.php');
    exit;
  }
}

$error = '';
// Preload Banom dan Wilayah untuk dropdown
$banomQuery = query("SELECT id_banom, nama_banom FROM tb_banom ORDER BY nama_banom");
$wilayahQuery = query("SELECT id_wilayah, nama_wilayah FROM tb_wilayah ORDER BY nama_wilayah");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = clean($_POST['nama'] ?? '');
  $username = clean($_POST['username'] ?? '');
  $email = clean($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm = $_POST['confirm'] ?? '';
  $id_banom = isset($_POST['id_banom']) && $_POST['id_banom'] !== '' ? intval($_POST['id_banom']) : null;
  $id_wilayah = isset($_POST['id_wilayah']) && $_POST['id_wilayah'] !== '' ? intval($_POST['id_wilayah']) : null;

  if ($nama === '' || $username === '' || $password === '' || $confirm === '') {
    $error = 'Nama, username, dan password wajib diisi.';
  } elseif ($password !== $confirm) {
    $error = 'Konfirmasi password tidak cocok.';
  } else {
    // Cek unik username dan email
    $cekUser = query("SELECT id_user FROM tb_user WHERE username = '$username' LIMIT 1");
    if (num_rows($cekUser) > 0) {
      $error = 'Username sudah digunakan.';
    } elseif ($email !== '' && num_rows(query("SELECT id_user FROM tb_user WHERE email = '$email' LIMIT 1")) > 0) {
      $error = 'Email sudah digunakan.';
    } else {
      $hash = password_hash($password, PASSWORD_BCRYPT);
      $role = 'anggota';
      $status = 'Aktif';

      $sql = "INSERT INTO tb_user (nama, username, email, password, role, status, id_banom, id_wilayah, created_at) VALUES (
        '$nama', '$username', " . ($email !== '' ? "'$email'" : 'NULL') . ", '$hash', '$role', '$status', " . ($id_banom !== null ? $id_banom : 'NULL') . ", " . ($id_wilayah !== null ? $id_wilayah : 'NULL') . ", NOW()
      )";

      if (query($sql)) {
        $idUser = insert_id();
        @query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ($idUser, 'Registrasi akun baru')");

        // Auto login
        $_SESSION['user_id'] = $idUser;
        $_SESSION['nama'] = $nama;
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $role;
        $_SESSION['status'] = $status;

        header('Location: anggota/index.php');
        exit;
      } else {
        $error = 'Terjadi kesalahan saat mendaftar. Coba lagi.';
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - SIPNU Batola</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/logo/sipnu_logo1.png">
    <link rel="shortcut icon" type="image/png" href="assets/images/sipnu_logo1.png">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
            background: linear-gradient(135deg, #1a5f3e 0%, #2d8659 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.05" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }
        .login-container { width: 100%; max-width: 450px; position: relative; z-index: 1; animation: fadeInUp 0.6s ease; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .login-card { background: white; border-radius: 30px; padding: 3rem; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); }
        .logo-section { text-align: center; margin-bottom: 2rem; }
        .logo-section img { width: 100px; height: auto; margin-bottom: 1rem; animation: float 3s ease-in-out infinite; }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        .logo-section h1 { font-size: 1.8rem; font-weight: 700; color: var(--primary); margin-bottom: 0.5rem; }
        .logo-section p { color: #6b7280; font-size: 0.95rem; }
        .alert { padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem; animation: slideDown 0.3s ease; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--dark); font-size: 0.95rem; }
        .input-group { position: relative; }
        .input-group i { position: absolute; left: 1.2rem; top: 50%; transform: translateY(-50%); color: #9ca3af; font-size: 1.1rem; pointer-events: none; }
        .form-control { width: 100%; padding: 1rem 1rem 1rem 3.2rem; border: 2px solid #e5e7eb; border-radius: 12px; font-size: 1rem; transition: all 0.3s ease; font-family: 'Poppins', sans-serif; }
        .input-with-toggle { padding-right: 3.5rem !important; }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px rgba(26, 95, 62, 0.1); }
        .password-toggle { position: absolute; right: 0.8rem; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: #9ca3af; cursor: pointer; font-size: 1.1rem; transition: all 0.3s; padding: 0.5rem; display: flex; align-items: center; justify-content: center; z-index: 10; border-radius: 6px; width: 36px; height: 36px; }
        .password-toggle:hover { color: var(--primary); background: rgba(26, 95, 62, 0.05); }
        .password-toggle:active { transform: translateY(-50%) scale(0.95); }
        .btn-login { width: 100%; padding: 1rem; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; border: none; border-radius: 12px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 0.5rem; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(26, 95, 62, 0.3); }
        .btn-login:active { transform: translateY(0); }
        .divider { text-align: center; margin: 1.5rem 0; position: relative; }
        .divider::before { content: ''; position: absolute; top: 50%; left: 0; right: 0; height: 1px; background: #e5e7eb; }
        .divider span { background: white; padding: 0 1rem; color: #9ca3af; position: relative; font-size: 0.9rem; }
        .btn-back { width: 100%; padding: 1rem; background: transparent; color: var(--primary); border: 2px solid var(--primary); border-radius: 12px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 0.5rem; text-decoration: none; }
        .btn-back:hover { background: var(--primary); color: white; transform: translateY(-2px); }
        .footer-text { text-align: center; margin-top: 2rem; color: white; font-size: 0.9rem; }
        .footer-text a { color: white; text-decoration: underline; font-weight: 600; }
        @media (max-width: 480px) { .login-card { padding: 2rem 1.5rem; } .logo-section h1 { font-size: 1.5rem; } }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="logo-section">
                <img src="assets/images/logo/sipnu_logo1.png" alt="Logo SIPNU">
                <h1>SIPNU BATOLA</h1>
                <p>Buat akun untuk mengakses sistem</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?= $error ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <div class="input-group">
                        <i class="bi bi-person"></i>
                        <input type="text" id="nama" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-group">
                        <i class="bi bi-person-badge"></i>
                        <input type="text" id="username" name="username" class="form-control" placeholder="Pilih username" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email (opsional)</label>
                    <div class="input-group">
                        <i class="bi bi-envelope"></i>
                        <input type="email" id="email" name="email" class="form-control" placeholder="Masukkan email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="id_banom">Banom (opsional)</label>
                    <div class="input-group">
                        <i class="bi bi-diagram-3"></i>
                        <select id="id_banom" name="id_banom" class="form-control">
                            <option value="">Pilih Banom (opsional)</option>
<?php while ($b = fetch_assoc($banomQuery)): ?>
                            <option value="<?= $b['id_banom'] ?>" <?php if (isset($_POST['id_banom']) && $_POST['id_banom'] == $b['id_banom']) echo 'selected'; ?>><?= htmlspecialchars($b['nama_banom']) ?></option>
<?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="id_wilayah">Wilayah (opsional)</label>
                    <div class="input-group">
                        <i class="bi bi-geo-alt"></i>
                        <select id="id_wilayah" name="id_wilayah" class="form-control">
                            <option value="">Pilih Wilayah (opsional)</option>
<?php while ($w = fetch_assoc($wilayahQuery)): ?>
                            <option value="<?= $w['id_wilayah'] ?>" <?php if (isset($_POST['id_wilayah']) && $_POST['id_wilayah'] == $w['id_wilayah']) echo 'selected'; ?>><?= htmlspecialchars($w['nama_wilayah']) ?></option>
<?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group">
                        <i class="bi bi-lock"></i>
                        <input type="password" id="password" name="password" class="form-control input-with-toggle" placeholder="Buat password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('password','toggleIcon')">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm">Konfirmasi Password</label>
                    <div class="input-group">
                        <i class="bi bi-lock-fill"></i>
                        <input type="password" id="confirm" name="confirm" class="form-control input-with-toggle" placeholder="Ulangi password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm','toggleIconConfirm')">
                            <i class="bi bi-eye" id="toggleIconConfirm"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="bi bi-person-plus"></i>
                    Daftar Akun
                </button>
            </form>

            <div class="divider">
                <span>atau</span>
            </div>

            <a href="login.php" class="btn-back">
                <i class="bi bi-box-arrow-in-right"></i>
                Sudah punya akun? Login
            </a>

            <a href="index.php" class="btn-back" style="margin-top: 0.75rem;">
                <i class="bi bi-arrow-left"></i>
                Kembali ke Beranda
            </a>
        </div>

        <div class="footer-text">
            <p>&copy; 2025 SIPNU Batola - PCNU Barito Kuala</p>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(iconId);
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        }

        // Auto hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>