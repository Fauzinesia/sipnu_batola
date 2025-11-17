<?php
session_start();
require_once '../config/koneksi.php';

// Cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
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

// Tren 30 hari untuk Anggota (registrasi terbaru)
$query_cur_anggota = query("SELECT COUNT(*) as total FROM tb_anggota WHERE status_keanggotaan = 'Aktif' AND tanggal_daftar >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$cur_anggota = fetch_assoc($query_cur_anggota)['total'];
$query_prev_anggota = query("SELECT COUNT(*) as total FROM tb_anggota WHERE status_keanggotaan = 'Aktif' AND tanggal_daftar >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND tanggal_daftar < DATE_SUB(NOW(), INTERVAL 30 DAY)");
$prev_anggota = fetch_assoc($query_prev_anggota)['total'];
$delta_anggota = $cur_anggota - $prev_anggota;
$percent_anggota = $prev_anggota > 0 ? round(($delta_anggota / $prev_anggota) * 100) : ($cur_anggota > 0 ? 100 : 0);

// Tren 30 hari untuk Berita (terbit terbaru)
$query_cur_berita = query("SELECT COUNT(*) as total FROM tb_berita WHERE tanggal_berita >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$cur_berita = fetch_assoc($query_cur_berita)['total'];
$query_prev_berita = query("SELECT COUNT(*) as total FROM tb_berita WHERE tanggal_berita >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND tanggal_berita < DATE_SUB(NOW(), INTERVAL 30 DAY)");
$prev_berita = fetch_assoc($query_prev_berita)['total'];
$delta_berita = $cur_berita - $prev_berita;
$percent_berita = $prev_berita > 0 ? round(($delta_berita / $prev_berita) * 100) : ($cur_berita > 0 ? 100 : 0);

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
// Total gender untuk label donut
$total_gender = $laki_laki + $perempuan;

// Hitung rata-rata registrasi 6 bulan untuk anotasi chart
$avg_registrasi = 0;
if (!empty($stat_bulanan)) {
    $sum = 0;
    foreach ($stat_bulanan as $sb) { $sum += (int)$sb['jumlah']; }
    $avg_registrasi = round($sum / count($stat_bulanan), 2);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SIPNU Batola</title>

    <link rel="icon" type="image/png" href="../assets/images/logo/sipnu_logo1.png">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/bootstrap.css">
    <link rel="stylesheet" href="../assets/vendors/iconly/bold.css">
    <link rel="stylesheet" href="../assets/vendors/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="../assets/vendors/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/app.css">
    <link rel="stylesheet" href="../assets/css/custom-nu.css">
    <style>
        /* Polishing khusus halaman dashboard admin */
        .page-heading {
            background: linear-gradient(135deg, rgba(26,95,62,0.08), rgba(45,134,89,0.06));
            border-radius: 1rem;
            padding: 1.5rem 1.5rem;
            margin-bottom: 1.5rem;
        }
        .page-heading h3 {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            color: var(--sipnu-primary, #1a5f3e);
        }
        .card .card-body { transition: transform .2s ease, box-shadow .2s ease; }
        .card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,.12); }
        .stats-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
        .quick-actions .btn { border-radius: 12px; display: flex; align-items: center; justify-content: center; gap: .5rem; transition: transform .2s ease; }
        .quick-actions .btn:hover { transform: translateY(-2px); }
        @media (max-width: 768px) { .page-heading { padding: 1rem; } }

        /* Responsif tambahan (maks 576px) */
        @media (max-width: 576px) {
            .card .card-body { padding: 1rem 1rem; }
            .stats-icon { width: 40px; height: 40px; font-size: 1.1rem; }
            .card h6.font-extrabold { font-size: 1rem; }
            .card h6.text-muted { font-size: .9rem; }
            .card .badge { font-size: .75rem; }
            .table { font-size: .875rem; }
            .table td, .table th { padding: .5rem .625rem; }
            .page-heading h3 { font-size: 1.25rem; }
            .quick-actions .btn { width: 100%; }
            .breadcrumb-header { float: none !important; }
            .breadcrumb { margin-top: .5rem; }
        }

        /* Ekstra kecil (maks 480px) */
        @media (max-width: 480px) {
            .page-heading { margin-bottom: 1rem; }
            .card-header h4 { font-size: 1rem; }
        }

        /* Burger button: tap area & fokus */
        .burger-btn { padding: .5rem; border-radius: .5rem; }
        .burger-btn:focus { outline: 2px solid rgba(26,95,62,.15); }

        /* Chart container baseline height */
        #chart-registrasi, #chart-gender { min-height: 240px; }

        /* Tabel: sembunyikan kolom kurang penting di mobile */
        @media (max-width: 576px) {
            .table thead th:nth-child(3),
            .table tbody td:nth-child(3),
            .table thead th:nth-child(4),
            .table tbody td:nth-child(4) { display: none; }
        }
    </style>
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
                        <h3><i class="bi bi-speedometer2"></i> Dashboard SIPNU Batola</h3>
                        <p class="text-subtitle text-muted">Selamat datang, <?= $_SESSION['nama'] ?>!</p>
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
                <section class="row g-3">
                    <div class="col-12 col-lg-9">
                        <!-- Statistics Cards -->
                        <div class="row g-3">
                            <div class="col-6 col-lg-3 col-md-6">
                                <div class="card">
                                    <div class="card-body px-3 py-4-5">
                                        <div class="row">
                                            <div class="col-4 col-md-4">
                                                <div class="stats-icon purple">
                                                    <i class="iconly-boldProfile"></i>
                                                </div>
                                            </div>
                                            <div class="col-8 col-md-8">
                                                <h6 class="text-muted font-semibold">Anggota</h6>
                                                <h6 class="font-extrabold mb-0"><?= number_format($total_anggota) ?></h6>
                                                <small class="d-block mt-1">
                                                    <?php if ($delta_anggota >= 0): ?>
                                                        <span class="badge bg-light text-success"><i class="bi bi-arrow-up-right"></i> +<?= number_format($delta_anggota) ?> (<?= $percent_anggota ?>%) • 30 hari</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-danger"><i class="bi bi-arrow-down-right"></i> <?= number_format($delta_anggota) ?> (<?= $percent_anggota ?>%) • 30 hari</span>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3 col-md-6">
                                <div class="card">
                                    <div class="card-body px-3 py-4-5">
                                        <div class="row">
                                            <div class="col-4 col-md-4">
                                                <div class="stats-icon blue">
                                                    <i class="iconly-boldAdd-User"></i>
                                                </div>
                                            </div>
                                            <div class="col-8 col-md-8">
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
                                            <div class="col-4 col-md-4">
                                                <div class="stats-icon green">
                                                    <i class="iconly-boldLocation"></i>
                                                </div>
                                            </div>
                                            <div class="col-8 col-md-8">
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
                                            <div class="col-4 col-md-4">
                                                <div class="stats-icon red">
                                                    <i class="iconly-boldPaper"></i>
                                                </div>
                                            </div>
                                            <div class="col-8 col-md-8">
                                                <h6 class="text-muted font-semibold">Berita</h6>
                                                <h6 class="font-extrabold mb-0"><?= $total_berita ?></h6>
                                                <small class="d-block mt-1">
                                                    <?php if ($delta_berita >= 0): ?>
                                                        <span class="badge bg-light text-success"><i class="bi bi-arrow-up-right"></i> +<?= number_format($delta_berita) ?> (<?= $percent_berita ?>%) • 30 hari</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-danger"><i class="bi bi-arrow-down-right"></i> <?= number_format($delta_berita) ?> (<?= $percent_berita ?>%) • 30 hari</span>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Chart Registrasi -->
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4><i class="bi bi-bar-chart-line"></i> Grafik Pendaftaran Anggota (6 Bulan Terakhir)</h4>
                                    </div>
                                    <div class="card-body">
                                        <div id="chart-registrasi"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Anggota Terbaru -->
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4><i class="bi bi-people"></i> Anggota Terdaftar Terbaru</h4>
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
                                        <img src="../assets/images/faces/1.jpg" alt="Admin">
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
                                <h4><i class="bi bi-gender-ambiguous"></i> Statistik Gender</h4>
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
                        <div class="card quick-actions">
                            <div class="card-header">
                                <h4><i class="bi bi-lightning-charge"></i> Quick Actions</h4>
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
                position: 'back',
                yaxis: [{
                    y: <?= $avg_registrasi ?>,
                    borderColor: '#9aa0a6',
                    strokeDashArray: 3,
                    label: {
                        text: 'Rata-rata: <?= $avg_registrasi ?>',
                        style: { background: '#eef2f7', color: '#2c3e50' }
                    }
                }]
            },
            dataLabels: {
                enabled: true,
                offsetY: -18,
                style: { colors: ['#2c3e50'] },
                formatter: function(val){ return val; }
            },
            chart: {
                type: 'bar',
                height: 300,
                toolbar: { show: false }
            },
            grid: { strokeDashArray: 4 },
            fill: { opacity: 1 },
            plotOptions: {
                bar: {
                    borderRadius: 6,
                    columnWidth: '55%',
                }
            },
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
                title: { text: 'Bulan', style: { color: '#6b7280' } }
            },
            yaxis: {
                min: 0,
                tickAmount: 4,
                labels: { formatter: function(val){ return Math.round(val); } },
                title: { text: 'Jumlah', style: { color: '#6b7280' } }
            },
            tooltip: {
                y: { formatter: function(val){ return val + ' anggota'; } }
            },
            responsive: [
                { breakpoint: 992, options: { chart: { height: 280 } } },
                { breakpoint: 768, options: { chart: { height: 260 } } },
                { breakpoint: 576, options: { chart: { height: 240 }, dataLabels: { enabled: false } } }
            ]
        }

        var chartRegistrasi = new ApexCharts(document.querySelector("#chart-registrasi"), optionsRegistrasi);
        chartRegistrasi.render();

        // Chart Gender
        var totalGender = <?= $total_gender ?>;
        var optionsGender = {
            series: [<?= $laki_laki ?>, <?= $perempuan ?>],
            labels: ['Laki-laki', 'Perempuan'],
            colors: ['#3461f1', '#e23d83'],
            chart: {
                type: 'donut',
                width: '100%',
                height: 300
            },
            legend: {
                position: 'bottom'
            },
            stroke: { colors: ['#ffffff'], width: 2 },
            dataLabels: {
                enabled: true,
                formatter: function(val, opts){
                    var valAbs = opts.w.globals.series[opts.seriesIndex];
                    var pct = Math.round((valAbs / totalGender) * 100);
                    return pct + '%';
                }
            },
            tooltip: {
                y: { formatter: function(val){
                    var pct = totalGender > 0 ? Math.round((val/totalGender)*100) : 0;
                    return val + ' anggota (' + pct + '%)';
                } }
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '30%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                formatter: function(){ return totalGender; }
                            }
                        }
                    }
                }
            },
            responsive: [
                { breakpoint: 768, options: { chart: { height: 280 } } },
                { breakpoint: 576, options: { chart: { height: 240 }, legend: { position: 'bottom' }, dataLabels: { enabled: true } } }
            ]
        }

        var chartGender = new ApexCharts(document.querySelector("#chart-gender"), optionsGender);
        chartGender.render();
    </script>
</body>
</html>
