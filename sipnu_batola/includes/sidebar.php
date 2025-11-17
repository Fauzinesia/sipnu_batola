<?php
// Tentukan base URL untuk admin
$admin_base = '/sipnu_batola/admin';

// Get user role from session
$user_role = $_SESSION['role'] ?? 'guest';
$is_admin = ($user_role == 'admin');
$is_operator = ($user_role == 'operator');
$is_anggota = ($user_role == 'anggota');
?>
<div id="sidebar" class="active">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header">
            <div class="d-flex justify-content-between">
                <div class="logo">
                    <a href="<?= $admin_base ?>/index.php">
                        <img src="/sipnu_batola/assets/images/logo/sipnu_logo2.png" alt="Logo SIPNU" style="height: 180px;">
                    </a>
                </div>
                <div class="toggler">
                    <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
                </div>
            </div>
        </div>
        <div class="sidebar-menu">
            <ul class="menu">
                <li class="sidebar-title">Menu Utama</li>

                <!-- Dashboard - Semua Role -->
                <li class="sidebar-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                    <a href="<?= $admin_base ?>/index.php" class='sidebar-link'>
                        <i class="bi bi-grid-fill"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="sidebar-title">Manajemen Data</li>

                <!-- Data Anggota - Admin & Operator -->
                <?php if($is_admin || $is_operator): ?>
                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/anggota/anggota.php" class='sidebar-link'>
                        <i class="bi bi-people-fill"></i>
                        <span>Data Anggota</span>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Badan Otonom - Admin Only -->
                <?php if($is_admin): ?>
                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/banom/banom.php" class='sidebar-link'>
                        <i class="bi bi-diagram-3-fill"></i>
                        <span>Badan Otonom</span>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Wilayah PAC/MWC - Admin Only -->
                <?php if($is_admin): ?>
                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/wilayah/wilayah.php" class='sidebar-link'>
                        <i class="bi bi-geo-alt-fill"></i>
                        <span>Wilayah PAC/MWC</span>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Profile Saya - Anggota Only -->
                <?php if($is_anggota): ?>
                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/profile/profile.php" class='sidebar-link'>
                        <i class="bi bi-person-circle"></i>
                        <span>Profile Saya</span>
                    </a>
                </li>
                <?php endif; ?>

                <li class="sidebar-title">Konten & Informasi</li>

                <!-- Berita - Admin & Operator -->
                <?php if($is_admin || $is_operator): ?>
                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/berita/berita.php" class='sidebar-link'>
                        <i class="bi bi-newspaper"></i>
                        <span>Berita & Kegiatan</span>
                    </a>
                </li>
                <?php endif; ?>

                <li class="sidebar-title">KTA & Cetak</li>

                <!-- Cetak KTA - Admin & Operator -->
                <?php if($is_admin || $is_operator): ?>
                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/kta/kta.php" class='sidebar-link'>
                        <i class="bi bi-credit-card-2-front"></i>
                        <span>Cetak KTA</span>
                    </a>
                </li>
                <?php endif; ?>

                <!-- KTA Saya - Anggota Only -->
                <?php if($is_anggota): ?>
                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/kta/kta-saya.php" class='sidebar-link'>
                        <i class="bi bi-credit-card-2-front"></i>
                        <span>KTA Saya</span>
                    </a>
                </li>
                <?php endif; ?>


                <!-- Laporan - Admin & Operator Only -->
                <?php if($is_admin || $is_operator): ?>
                <li class="sidebar-title">Laporan</li>

                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/laporan/laporan.php" class='sidebar-link'>
                        <i class="bi bi-file-earmark-bar-graph"></i>
                        <span>Laporan</span>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Pengaturan - Admin Only -->
                <?php if($is_admin): ?>
                <li class="sidebar-title">Pengaturan</li>

                <li class="sidebar-item">
                    <a href="<?= $admin_base ?>/user/user.php" class='sidebar-link'>
                        <i class="bi bi-person-badge"></i>
                        <span>Manajemen User</span>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Logout - Semua Role -->
                <li class="sidebar-item">
                    <a href="/sipnu_batola/logout.php" class='sidebar-link' onclick="return confirm('Apakah Anda yakin ingin logout?')">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </a>
                </li>

            </ul>
        </div>
        <button class="sidebar-toggler btn x"><i data-feather="x"></i></button>
    </div>
</div>
