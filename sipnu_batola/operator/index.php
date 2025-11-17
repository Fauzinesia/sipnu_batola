<?php
session_start();
require_once '../config/koneksi.php';

// Cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'operator') {
    header('Location: ../login.php');
    exit;
}

// Ambil data statistik
$query_anggota = query("SELECT COUNT(*) as total FROM tb_anggota WHERE status_keanggotaan = 'Aktif'");
$total_anggota = fetch_assoc($query_anggota)['total'];

$query_banom = query("SELECT COUNT(*) as total FROM tb_banom");
$total_banom = fetch_assoc($query_banom)['total'];

$query_wilayah = query("SELECT COUNT(*) as total FROM tb_wilayah");
$total_wilayah = fetch_assoc($query_wilayah)['total'];

$query_berita = query("SELECT COUNT(*) as total FROM tb_berita");
$total_berita = fetch_assoc($query_berita)['total'];

// Anggota terbaru (5 terakhir)
$query_anggota_baru = query("SELECT * FROM tb_anggota ORDER BY tanggal_daftar DESC LIMIT 5");
$anggota_baru = fetch_all($query_anggota_baru);

// Statistik per bulan (6 bulan terakhir)
$query_stat_bulanan = query("
    SELECT 
        DATE_FORMAT(tanggal_daftar, '%b %Y') as bulan,
        COUNT(*) as jumlah,
        DATE_FORMAT(tanggal_daftar, '%Y-%m') as bulan_sort
    FROM tb_anggota 
    WHERE tanggal_daftar >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tanggal_daftar, '%Y-%m'), DATE_FORMAT(tanggal_daftar, '%b %Y')
    ORDER BY bulan_sort ASC
");
$stat_bulanan = fetch_all($query_stat_bulanan);

// Statistik per jenis kelamin
$query_gender = query("
    SELECT jenis_kelamin, COUNT(*) as jumlah 
    FROM tb_anggota 
    WHERE status_keanggotaan = 'Aktif'
    GROUP BY jenis_kelamin
");
$stat_gender = fetch_all($query_gender);
$laki_laki = 0;
$perempuan = 0;
foreach ($stat_gender as $g) {
    if ($g['jenis_kelamin'] == 'L') $laki_laki = $g['jumlah'];
    if ($g['jenis_kelamin'] == 'P') $perempuan = $g['jumlah'];
}
// Scope-filter override untuk dashboard operator berdasarkan sesi
$id_banom   = isset($_SESSION['id_banom']) && !empty($_SESSION['id_banom']) ? (int)$_SESSION['id_banom'] : null;
$id_wilayah = isset($_SESSION['id_wilayah']) && !empty($_SESSION['id_wilayah']) ? (int)$_SESSION['id_wilayah'] : null;

$scope_text = '';
if ($id_banom) {
    $qb = query("SELECT nama_banom, singkatan FROM tb_banom WHERE id_banom = $id_banom");
    $bn = fetch_assoc($qb);
    if ($bn) $scope_text = 'Banom: ' . $bn['nama_banom'] . ' (' . $bn['singkatan'] . ')';
}
if (!$scope_text && $id_wilayah) {
    $qw = query("SELECT nama_wilayah, tipe_wilayah FROM tb_wilayah WHERE id_wilayah = $id_wilayah");
    $wl = fetch_assoc($qw);
    if ($wl) $scope_text = 'Wilayah: ' . $wl['nama_wilayah'] . ' (' . $wl['tipe_wilayah'] . ')';
}

// WHERE untuk anggota & berita
$whereAnggota = '';
$whereBerita  = '';
if ($id_banom) {
    $whereAnggota = "WHERE id_banom = $id_banom";
    $whereBerita  = "WHERE id_banom = $id_banom";
} elseif ($id_wilayah) {
    $whereAnggota = "WHERE id_wilayah = $id_wilayah";
    $whereBerita  = "WHERE id_wilayah = $id_wilayah";
}

// Override total anggota aktif
$whereAnggotaAktif = $whereAnggota ? ($whereAnggota . " AND status_keanggotaan = 'Aktif'") : "WHERE status_keanggotaan = 'Aktif'";
$q_tot_anggota = query("SELECT COUNT(*) as total FROM tb_anggota $whereAnggotaAktif");
$total_anggota = fetch_assoc($q_tot_anggota)['total'];

// Override total banom
if ($id_banom) {
    $total_banom = 1;
} elseif ($id_wilayah) {
    $q_banom_dist = query("SELECT COUNT(DISTINCT id_banom) AS total FROM tb_anggota WHERE id_wilayah = $id_wilayah AND id_banom IS NOT NULL");
    $total_banom = fetch_assoc($q_banom_dist)['total'];
} else {
    $q_banom_all = query("SELECT COUNT(*) as total FROM tb_banom");
    $total_banom = fetch_assoc($q_banom_all)['total'];
}

// Override total wilayah
if ($id_wilayah) {
    $total_wilayah = 1;
} elseif ($id_banom) {
    $q_wilayah_dist = query("SELECT COUNT(DISTINCT id_wilayah) AS total FROM tb_anggota WHERE id_banom = $id_banom AND id_wilayah IS NOT NULL");
    $total_wilayah = fetch_assoc($q_wilayah_dist)['total'];
} else {
    $q_wilayah_all = query("SELECT COUNT(*) as total FROM tb_wilayah");
    $total_wilayah = fetch_assoc($q_wilayah_all)['total'];
}

// Override total berita
$q_tot_berita = query("SELECT COUNT(*) as total FROM tb_berita " . ($whereBerita ? $whereBerita : ''));
$total_berita = fetch_assoc($q_tot_berita)['total'];

// Override anggota terbaru sesuai scope
$q_anggota_baru = query("SELECT * FROM tb_anggota " . ($whereAnggota ? $whereAnggota : '') . " ORDER BY tanggal_daftar DESC LIMIT 5");
$anggota_baru = fetch_all($q_anggota_baru);

// Override statistik per bulan sesuai scope
$extraFilter = '';
if ($id_banom) {
    $extraFilter = " AND id_banom = $id_banom";
} elseif ($id_wilayah) {
    $extraFilter = " AND id_wilayah = $id_wilayah";
}
$q_stat_bulanan = query("\n    SELECT \n        DATE_FORMAT(tanggal_daftar, '%b %Y') as bulan,\n        COUNT(*) as jumlah,\n        DATE_FORMAT(tanggal_daftar, '%Y-%m') as bulan_sort\n    FROM tb_anggota \n    WHERE tanggal_daftar >= DATE_SUB(NOW(), INTERVAL 6 MONTH)" . $extraFilter . "\n    GROUP BY DATE_FORMAT(tanggal_daftar, '%Y-%m'), DATE_FORMAT(tanggal_daftar, '%b %Y')\n    ORDER BY bulan_sort ASC\n");
$stat_bulanan = fetch_all($q_stat_bulanan);

// Override statistik gender sesuai scope
$q_gender = query("\n    SELECT jenis_kelamin, COUNT(*) as jumlah \n    FROM tb_anggota \n    WHERE status_keanggotaan = 'Aktif'" . $extraFilter . "\n    GROUP BY jenis_kelamin\n");
$stat_gender = fetch_all($q_gender);
$laki_laki = 0;
$perempuan = 0;
foreach ($stat_gender as $g) {
    if ($g['jenis_kelamin'] == 'L') $laki_laki = $g['jumlah'];
    if ($g['jenis_kelamin'] == 'P') $perempuan = $g['jumlah'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Operator - SIPNU Batola</title>

    <link rel="icon" type="image/png" href="../assets/images/logo/sipnu_logo1.png">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/bootstrap.css">
    <link rel="stylesheet" href="../assets/vendors/iconly/bold.css">
    <link rel="stylesheet" href="../assets/vendors/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="../assets/vendors/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/app.css">
    <link rel="stylesheet" href="../assets/css/custom-nu.css">
</head>

<body>
    <div id="app">
        <?php include '../includes/sidebar.php'; ?>
        
        <div id="main">
            <header class="mb-3">
                <a href="#" class="burger-btn d-block d-xl-none">
                    <i class="bi bi-justify fs-3"></i>
                </a>
            </header>

            <div class="page-heading">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>Dashboard SIPNU Batola</h3>
                        <p class="text-subtitle text-muted">Selamat datang, <?= $_SESSION['nama'] ?>!</p>
                        <?php if (!empty($scope_text)): ?>
                            <p class="text-muted"><i class="bi bi-funnel"></i> Mode Analisa: <strong><?= $scope_text ?></strong></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Home</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <div class="page-content">
                <section class="row">
                    <div class="col-12 col-lg-9">
                        <!-- Statistics Cards -->
                        <div class="row">
                            <div class="col-6 col-lg-3 col-md-6">
                                <div class="card">
                                    <div class="card-body px-3 py-4-5">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="stats-icon purple">
                                                    <i class="iconly-boldProfile"></i>
                                                </div>
                                            </div>
                                            <div class="col-md-8">
                                                <h6 class="text-muted font-semibold">Anggota</h6>
                                                <h6 class="font-extrabold mb-0"><?= number_format($total_anggota) ?></h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3 col-md-6">
                                <div class="card">
                                    <div class="card-body px-3 py-4-5">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="stats-icon blue">
                                                    <i class="iconly-boldAdd-User"></i>
                                                </div>
                                            </div>
                                            <div class="col-md-8">
                                                <h6 class="text-muted font-semibold">Banom</h6>
                                                <h6 class="font-extrabold mb-0"><?= $total_banom ?></h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3 col-md-6">
                                <div class="card">
                                    <div class="card-body px-3 py-4-5">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="stats-icon green">
                                                    <i class="iconly-boldLocation"></i>
                                                </div>
                                            </div>
                                            <div class="col-md-8">
                                                <h6 class="text-muted font-semibold">Wilayah</h6>
                                                <h6 class="font-extrabold mb-0"><?= $total_wilayah ?></h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3 col-md-6">
                                <div class="card">
                                    <div class="card-body px-3 py-4-5">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="stats-icon red">
                                                    <i class="iconly-boldPaper"></i>
                                                </div>
                                            </div>
                                            <div class="col-md-8">
                                                <h6 class="text-muted font-semibold">Berita</h6>
                                                <h6 class="font-extrabold mb-0"><?= $total_berita ?></h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Chart Registrasi -->
                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4>Grafik Pendaftaran Anggota (6 Bulan Terakhir)</h4>
                                    </div>
                                    <div class="card-body">
                                        <div id="chart-registrasi"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Anggota Terbaru -->
                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4>Anggota Terdaftar Terbaru</h4>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-hover table-lg">
                                                <thead>
                                                    <tr>
                                                        <th>No. Anggota</th>
                                                        <th>Nama</th>
                                                        <th>NIK</th>
                                                        <th>Wilayah</th>
                                                        <th>Tanggal Daftar</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (!empty($anggota_baru)): ?>
                                                        <?php foreach($anggota_baru as $anggota): ?>
                                                        <tr>
                                                            <td><?= $anggota['no_anggota'] ?></td>
                                                            <td><?= $anggota['nama_lengkap'] ?></td>
                                                            <td><?= $anggota['nik'] ?></td>
                                                            <td>
                                                                <?php
                                                                if ($anggota['id_wilayah']) {
                                                                    $w = query("SELECT nama_wilayah FROM tb_wilayah WHERE id_wilayah = " . $anggota['id_wilayah']);
                                                                    $wilayah = fetch_assoc($w);
                                                                    echo $wilayah ? $wilayah['nama_wilayah'] : '-';
                                                                } else {
                                                                    echo '-';
                                                                }
                                                                ?>
                                                            </td>
                                                            <td><?= date('d/m/Y', strtotime($anggota['tanggal_daftar'])) ?></td>
                                                            <td>
                                                                <span class="badge bg-success"><?= $anggota['status_keanggotaan'] ?></span>
                                                            </td>
                                                        </tr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td colspan="6" class="text-center">Belum ada data anggota</td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar Info -->
                    <div class="col-12 col-lg-3">
                        <!-- User Profile -->
                        <div class="card">
                            <div class="card-body py-4 px-5">
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-xl">
                                        <img src="../assets/images/faces/1.jpg" alt="Operator">
                                    </div>
                                    <div class="ms-3 name">
                                        <h5 class="font-bold"><?= $_SESSION['nama'] ?></h5>
                                        <h6 class="text-muted mb-0">@<?= $_SESSION['username'] ?></h6>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Statistik Gender -->
                        <div class="card">
                            <div class="card-header">
                                <h4>Statistik Gender</h4>
                            </div>
                            <div class="card-body">
                                <div id="chart-gender"></div>
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="d-flex align-items-center">
                                            <div style="width: 12px; height: 12px; background: #435ebe; border-radius: 50%; margin-right: 8px;"></div>
                                            <span>Laki-laki</span>
                                        </div>
                                        <span class="font-bold"><?= number_format($laki_laki) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center">
                                            <div style="width: 12px; height: 12px; background: #f3a4b5; border-radius: 50%; margin-right: 8px;"></div>
                                            <span>Perempuan</span>
                                        </div>
                                        <span class="font-bold"><?= number_format($perempuan) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card">
                            <div class="card-header">
                                <h4>Quick Actions</h4>
                            </div>
                            <div class="card-body">
                                <a href="anggota-add.php" class="btn btn-primary btn-block mb-2">
                                    <i class="bi bi-person-plus"></i> Tambah Anggota
                                </a>
                                <a href="kta-cetak.php" class="btn btn-success btn-block mb-2">
                                    <i class="bi bi-credit-card"></i> Cetak KTA
                                </a>
                                <a href="berita-add.php" class="btn btn-info btn-block mb-2">
                                    <i class="bi bi-newspaper"></i> Tambah Berita
                                </a>
                                <a href="laporan-anggota.php" class="btn btn-warning btn-block">
                                    <i class="bi bi-file-earmark-bar-graph"></i> Laporan
                                </a>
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

    <script src="../assets/vendors/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/vendors/apexcharts/apexcharts.js"></script>
    <script src="../assets/js/main.js"></script>

    <script>
        // Chart Registrasi
        var optionsRegistrasi = {
            annotations: {
                position: 'back'
            },
            dataLabels: {
                enabled: false
            },
            chart: {
                type: 'bar',
                height: 300
            },
            fill: {
                opacity: 1
            },
            plotOptions: {},
            series: [{
                name: 'Jumlah Anggota',
                data: [<?php 
                    $data_chart = [];
                    foreach($stat_bulanan as $sb) {
                        $data_chart[] = $sb['jumlah'];
                    }
                    echo implode(',', $data_chart);
                ?>]
            }],
            colors: ['#435ebe'],
            xaxis: {
                categories: [<?php 
                    $label_chart = [];
                    foreach($stat_bulanan as $sb) {
                        $label_chart[] = "'" . $sb['bulan'] . "'";
                    }
                    echo implode(',', $label_chart);
                ?>],
            },
        }

        var chartRegistrasi = new ApexCharts(document.querySelector("#chart-registrasi"), optionsRegistrasi);
        chartRegistrasi.render();

        // Chart Gender
        var optionsGender = {
            series: [<?= $laki_laki ?>, <?= $perempuan ?>],
            labels: ['Laki-laki', 'Perempuan'],
            colors: ['#435ebe', '#f3a4b5'],
            chart: {
                type: 'donut',
                width: '100%',
                height: '300px'
            },
            legend: {
                position: 'bottom'
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '30%'
                    }
                }
            }
        }

        var chartGender = new ApexCharts(document.querySelector("#chart-gender"), optionsGender);
        chartGender.render();
    </script>
</body>
</html>