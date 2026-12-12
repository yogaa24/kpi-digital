<!-- kpidepartemen.php -->
<!DOCTYPE html>
<?php
if (isset($_GET['debug'])) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: index");
    exit();
} else {
    require 'helper/config.php';
    require 'helper/getUser.php';
    require 'helper/getKPI.php';
    require_once 'helper/ss_functions.php';
}

// Boleh diakses oleh level 4 (Kadep), level 5 (Direktur), level 6 (Wadir), level 7 (Admin HRD), atau ID 1 (Diana Wulandari)
if (!isset($leveel) || ($leveel != 4 && $leveel != 5 && $leveel != 6 && $leveel != 7 && ($id_user ?? 0) != 1)) {
    header("Location: home-kpi-real");
    exit();
}

$viewMode = (isset($_GET['view']) && $_GET['view'] === 'ss') ? 'ss' : 'kpi';

function getnilai($conn, $id)
{
    $sql = "SELECT * FROM tb_kpi WHERE id_user='$id'";
    $zboth = 0;
    $zbotw = 0;
    $totalws = 0;
    $resultsaf = mysqli_query($conn, $sql);
    while ($hasils = mysqli_fetch_assoc($resultsaf)) {
        $sql3s = "SELECT SUM(total) as total FROM tb_whats WHERE id_user=$id AND id_kpi=" . $hasils['id'];
        $result3s = mysqli_query($conn, $sql3s);
        $row3sd = mysqli_fetch_assoc($result3s);
        $totalnilaisd = $row3sd['total'];
        $nilaiws = ($totalnilaisd * $hasils['bobot']) / 100;
        $totalws += $nilaiws;
    }
    $bobotkpid = 0;
    $sql5a = "SELECT bobotwhat as bw FROM tb_bobotkpi WHERE id_user=$id";
    $result5a = mysqli_query($conn, $sql5a);
    while ($row5a = mysqli_fetch_assoc($result5a)) {
        $bobotkpid = $row5a['bw'];
    }
    $zbotw = ($totalws * $bobotkpid) / 100;

    $totalhfg = 0;
    $resultfg = mysqli_query($conn, $sql);
    while ($hasilfg = mysqli_fetch_assoc($resultfg)) {
        $sql7fg = "SELECT SUM(total) as totalh FROM tb_hows WHERE id_user=$id AND id_kpi=" . $hasilfg['id'];
        $result7fg = mysqli_query($conn, $sql7fg);
        $row7fg = mysqli_fetch_assoc($result7fg);
        $totalnilaihfg = $row7fg['totalh'];
        $nilaihfg = ($totalnilaihfg * $hasilfg['bobot2']) / 100;
        $totalhfg += $nilaihfg;
    }
    $bobotkpias = 0;
    $sql8a = "SELECT bobothow as bh FROM tb_bobotkpi WHERE id_user=$id";
    $result8a = mysqli_query($conn, $sql8a);
    while ($row8a = mysqli_fetch_assoc($result8a)) {
        $bobotkpias = $row8a['bh'];
    }
    $zboth = ($totalhfg * $bobotkpias) / 100;

    return number_format($zboth + $zbotw, 2);
}

function getkpi($nilair)
{
    if ($nilair < 90) {
        return "POOR";
    } elseif ($nilair <= 100) {
        return "GOOD";
    } elseif ($nilair <= 110) {
        return "Very Good";
    } else {
        return "Excellent";
    }
}


function getKPIFromHistory($conn, $id_user, $bulan, $tahun)
{
    $bulanFormat = sprintf("%04d-%02d", $tahun, $bulan);
    $sql = "SELECT total_kpi_real, nilai_what, nilai_how 
            FROM tb_kpi_history 
            WHERE id_user = $id_user 
            AND bulan = '$bulanFormat' 
            AND is_summary = 1
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return [
            'total_kpi'  => number_format($row['total_kpi_real'], 2),
            'nilai_what' => number_format($row['nilai_what'], 2),
            'nilai_how'  => number_format($row['nilai_how'], 2),
            'exists'     => true
        ];
    }
    return [
        'total_kpi'  => '0.00',
        'nilai_what' => '0.00',
        'nilai_how'  => '0.00',
        'exists'     => false
    ];
}

function getWhatt($conn, $id)
{
    $sql = "SELECT * FROM tb_kpi WHERE id_user='$id'";
    $zbotw = 0;
    $totalws = 0;
    $resultsaf = mysqli_query($conn, $sql);
    while ($hasils = mysqli_fetch_assoc($resultsaf)) {
        $sql3s = "SELECT SUM(total) as total FROM tb_whats WHERE id_user=$id AND id_kpi=" . $hasils['id'];
        $result3s = mysqli_query($conn, $sql3s);
        $row3sd = mysqli_fetch_assoc($result3s);
        $totalnilaisd = $row3sd['total'];
        $nilaiws = ($totalnilaisd * $hasils['bobot']) / 100;
        $totalws += $nilaiws;
    }
    $bobotkpid = 0;
    $sql5a = "SELECT bobotwhat as bw FROM tb_bobotkpi WHERE id_user=$id";
    $result5a = mysqli_query($conn, $sql5a);
    while ($row5a = mysqli_fetch_assoc($result5a)) {
        $bobotkpid = $row5a['bw'];
    }
    $zbotw = ($totalws * $bobotkpid) / 100;
    return number_format($zbotw, 2);
}

function getHoww($conn, $id)
{
    $sql = "SELECT * FROM tb_kpi WHERE id_user='$id'";
    $zboth = 0;
    $totalhfg = 0;
    $resultfg = mysqli_query($conn, $sql);
    while ($hasilfg = mysqli_fetch_assoc($resultfg)) {
        $sql7fg = "SELECT SUM(total) as totalh FROM tb_hows WHERE id_user=$id AND id_kpi=" . $hasilfg['id'];
        $result7fg = mysqli_query($conn, $sql7fg);
        $row7fg = mysqli_fetch_assoc($result7fg);
        $totalnilaihfg = $row7fg['totalh'];
        $nilaihfg = ($totalnilaihfg * $hasilfg['bobot2']) / 100;
        $totalhfg += $nilaihfg;
    }
    $bobotkpias = 0;
    $sql8a = "SELECT bobothow as bh FROM tb_bobotkpi WHERE id_user=$id";
    $result8a = mysqli_query($conn, $sql8a);
    while ($row8a = mysqli_fetch_assoc($result8a)) {
        $bobotkpias = $row8a['bh'];
    }
    $zboth = ($totalhfg * $bobotkpias) / 100;
    return number_format($zboth, 2);
}

function getKPISimulasi($conn, $id)
{
    $sql = "SELECT * FROM tbsim_kpi WHERE id_user='$id'";
    $result = mysqli_query($conn, $sql);
    $exists = $result && mysqli_num_rows($result) > 0;

    $totalws = 0;
    if ($result) {
        while ($hasils = mysqli_fetch_assoc($result)) {
            $sql3s = "SELECT SUM(total) as total FROM tbsim_whats WHERE id_user=$id AND id_kpi=" . $hasils['id'];
            $result3s = mysqli_query($conn, $sql3s);
            $row3sd = mysqli_fetch_assoc($result3s);
            $totalnilaisd = $row3sd['total'] ?? 0;
            $nilaiws = ($totalnilaisd * $hasils['bobot']) / 100;
            $totalws += $nilaiws;
        }
    }

    $bobotwhat = 0;
    $sql5a = "SELECT bobotwhat as bw FROM tbsim_bobotkpi WHERE id_user=$id";
    $result5a = mysqli_query($conn, $sql5a);
    while ($row5a = mysqli_fetch_assoc($result5a)) {
        $bobotwhat = $row5a['bw'];
    }
    $nilaiwhat = ($totalws * $bobotwhat) / 100;

    $totalhfg = 0;
    $resultfg = mysqli_query($conn, $sql);
    if ($resultfg) {
        while ($hasilfg = mysqli_fetch_assoc($resultfg)) {
            $sql7fg = "SELECT SUM(total) as totalh FROM tbsim_hows WHERE id_user=$id AND id_kpi=" . $hasilfg['id'];
            $result7fg = mysqli_query($conn, $sql7fg);
            $row7fg = mysqli_fetch_assoc($result7fg);
            $totalnilaihfg = $row7fg['totalh'] ?? 0;
            $nilaihfg = ($totalnilaihfg * $hasilfg['bobot2']) / 100;
            $totalhfg += $nilaihfg;
        }
    }

    $bobothow = 0;
    $sql8a = "SELECT bobothow as bh FROM tbsim_bobotkpi WHERE id_user=$id";
    $result8a = mysqli_query($conn, $sql8a);
    while ($row8a = mysqli_fetch_assoc($result8a)) {
        $bobothow = $row8a['bh'];
    }
    $nilaihow = ($totalhfg * $bobothow) / 100;

    return [
        'nilai_what' => number_format($nilaiwhat, 2),
        'nilai_how' => number_format($nilaihow, 2),
        'total_kpi' => number_format($nilaiwhat + $nilaihow, 2),
        'exists' => $exists
    ];
}

// ===== TENTUKAN FILTER DEPARTEMEN =====
// Bulan referensi = bulan lalu dari sistem
$referensi = new DateTime('first day of last month');

$bulanIni  = $referensi->format('n');
$tahunIni  = $referensi->format('Y');
$namaBulanIni = getNamaBulan($bulanIni);

// Bulan sebelumnya lagi (2 bulan mundur dari sekarang)
$bulanLaluDate = clone $referensi;
$bulanLaluDate->modify('-1 month');

$bulanSebelumnya = $bulanLaluDate->format('n');
$tahunSebelumnya = $bulanLaluDate->format('Y');
$namaBulanSebelumnya = getNamaBulan($bulanSebelumnya);

// Ambil daftar departemen/bagian unik untuk filter
$isAllDeptViewer = ($leveel == 5 || $leveel == 6 || $leveel == 7 || ($id_user ?? 0) == 1);
if ($isAllDeptViewer) {
    // Ambil daftar departemen unik dari karyawan aktif
    $sqlDept = "SELECT DISTINCT departement FROM tb_users WHERE departement IS NOT NULL AND departement != '' AND (status_karyawan = 'AKTIF' OR (status_karyawan IS NULL AND status = 1)) ORDER BY departement ASC";
    $resultDept = mysqli_query($conn, $sqlDept);
    $daftarDept = [];
    while ($rowDept = mysqli_fetch_assoc($resultDept)) {
        $daftarDept[] = $rowDept['departement'];
    }

    $filterBagian = isset($_GET['bagian']) ? mysqli_real_escape_string($conn, $_GET['bagian']) : '';

    if ($filterBagian != '') {
        $sqlUsers = "SELECT * FROM tb_users WHERE departement = '$filterBagian' 
                    AND level NOT IN (6,7)
                    AND (status_karyawan = 'AKTIF' OR (status_karyawan IS NULL AND status = 1))
                    ORDER BY CASE WHEN id = '$id_user' THEN 0 ELSE 1 END, nama_lngkp ASC";
    } else {
        $sqlUsers = "SELECT * FROM tb_users 
                    WHERE level NOT IN (6,7)
                    AND (status_karyawan = 'AKTIF' OR (status_karyawan IS NULL AND status = 1))
                    ORDER BY CASE WHEN id = '$id_user' THEN 0 ELSE 1 END, departement ASC, nama_lngkp ASC";
    }
    $pageTitle = ($viewMode === 'ss' ? 'Skill Standard' : 'KPI') . " Seluruh Departemen";
    $pageDesc  = $filterBagian != '' ? "Departemen: <strong>$filterBagian</strong>" : "Semua Departemen";

} else {
    // Kadep (level 4): ambil semua departemen milik kadep ini
    $nama_kadep  = mysqli_real_escape_string($conn, $nama_lngkp);

    // Ambil semua departemen yang dimiliki user kadep ini
    $sqlDeptKadep = "SELECT DISTINCT departement FROM tb_users WHERE nama_lngkp = '$nama_kadep' AND departement IS NOT NULL AND departement != '' AND (status_karyawan = 'AKTIF' OR (status_karyawan IS NULL AND status = 1))";
    $resultDeptKadep = mysqli_query($conn, $sqlDeptKadep);
    $deptList = [];
    while ($rowDK = mysqli_fetch_assoc($resultDeptKadep)) {
        $deptList[] = "'" . mysqli_real_escape_string($conn, $rowDK['departement']) . "'";
    }

    if (!empty($deptList)) {
        $deptIn   = implode(',', $deptList);
        $sqlUsers = "SELECT * FROM tb_users WHERE departement IN ($deptIn) 
                    AND level NOT IN (5,6,7)
                    AND (status_karyawan = 'AKTIF' OR (status_karyawan IS NULL AND status = 1))
                    ORDER BY CASE WHEN id = '$id_user' THEN 0 ELSE 1 END, departement ASC, nama_lngkp ASC";
        $deptLabel = implode(', ', array_map(function($d) { return trim($d, "'"); }, $deptList));
    } else {
        // fallback jika tidak ketemu, tampilkan bagian yang sama
        $bagianKadep = mysqli_real_escape_string($conn, $bagian);
        $sqlUsers = "SELECT * FROM tb_users WHERE bagian = '$bagianKadep' 
                    AND level NOT IN (6,7)
                    AND (status_karyawan = 'AKTIF' OR (status_karyawan IS NULL AND status = 1))
                    ORDER BY CASE WHEN id = '$id_user' THEN 0 ELSE 1 END, nama_lngkp ASC";
        $deptLabel   = $bagian;
    }

    $pageTitle  = ($viewMode === 'ss' ? 'Skill Standard' : 'KPI') . " Departemen";
    $pageDesc   = "Departemen: <strong>" . htmlspecialchars($deptLabel) . "</strong>";
    $daftarDept = [];
    $filterBagian = '';
}

$currentSSData = [];
$previousSSData = [];
$simulationSSData = [];
if ($viewMode === 'ss') {
    try {
        if (function_exists('ssEnsureTipeColumn')) {
            ssEnsureTipeColumn($conn);
        }
        $currentSSData = getAllUserSSSummary($conn);
        $previousSSMonth = sprintf('%04d-%02d', $tahunSebelumnya, $bulanSebelumnya);
        $previousSSData = getAllUserSSSummaryByMonth($conn, $previousSSMonth);
        $simulationSSData = getAllUserSSSimulationSummary($conn);
    } catch (Throwable $e) {
        error_log("Error loading SS summary in kpidepartemen: " . $e->getMessage());
    }
}
?>

<html lang="en">

<head>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>KPI &amp; SS Departemen - KPI Digital</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="title" content="KPI Digital">
    <meta name="author" content="Rvld">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css"
        integrity="sha256-tXJfXfp6Ewt1ilPzLDtQnJV4hclT9XuaZUKyUvmyr+Q=" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.3.0/styles/overlayscrollbars.min.css"
        integrity="sha256-dSokZseQNT08wYEWiz5iLI8QPlKxG+TswNRD8k35cpg=" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.min.css"
        integrity="sha256-Qsx5lrStHZyR9REqhUF8iQt73X06c8LGIUPzpOhwRrI=" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/adminlte.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css"
        integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
    <link rel="stylesheet" type="text/css" href="assets/css/datatables/datatables.min.css" />
    <script type="text/javascript" src="datatables/datatables.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.css"
        integrity="sha256-4MX+61mt9NVvvuPjUWdUdyfZfxSB1/Rf9WtqRHgG5S0=" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jsvectormap@1.5.3/dist/css/jsvectormap.min.css"
        integrity="sha256-+uGLJmmTKOqBr+2E6KDYs/NRsHxSkONXFHUL0fy2O/4=" crossorigin="anonymous">
    <style>
        #datatablenya_filter {
            text-align: right;
        }

        .dataTables_wrapper .row:first-child .col-md-6:last-child {
            display: flex;
            justify-content: flex-end;
        }

        #datatablenya_filter label {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            width: 100%;
        }

        #datatablenya_filter input {
            width: 240px;
            max-width: 100%;
            margin-left: 0;
        }
    </style>
</head>

<body class="layout-fixed sidebar-expand-lg sidebar-mini sidebar-collapse bg-body-tertiary">
    <div class="app-wrapper">
        <?php include("pages/kpikabag/k_nav.php"); ?>
        <?php include("pages/part/p_aside.php"); ?>

        <main class="app-main">
            <div class="app-content">
                <div class="container-fluid">

                    <!-- Page Header -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 mb-3">
                        <div>
                            <h4 class="mb-0"><i class="bi bi-bar-chart-line-fill text-primary me-2"></i> <?= $pageTitle ?></h4>
                            <small class="text-muted"><?= $pageDesc ?> &nbsp;|&nbsp;
                                <?php if ($viewMode === 'ss'): ?>
                                Bulan Ini: <strong><?= $namaBulanIni . ' ' . $tahunIni ?></strong> &nbsp;|&nbsp;
                                Bulan Lalu: <strong><?= $namaBulanSebelumnya . ' ' . $tahunSebelumnya ?></strong>
                                <?php else: ?>
                                Bulan Ini: <strong><?= $namaBulanIni . ' ' . $tahunIni ?></strong> &nbsp;|&nbsp;
                                Bulan Lalu: <strong><?= $namaBulanSebelumnya . ' ' . $tahunSebelumnya ?></strong>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div class="d-flex align-items-center">
                        <div class="btn-group btn-group-sm me-2" role="group" aria-label="Pilih data departemen">
                            <a href="kpidepartemen?view=kpi<?= $filterBagian !== '' ? '&amp;bagian=' . urlencode($filterBagian) : '' ?>"
                               class="btn btn-outline-primary <?= $viewMode === 'kpi' ? 'active' : '' ?>">
                                <i class="bi bi-graph-up-arrow me-1"></i>KPI
                            </a>
                            <a href="kpidepartemen?view=ss<?= $filterBagian !== '' ? '&amp;bagian=' . urlencode($filterBagian) : '' ?>"
                               class="btn btn-outline-info <?= $viewMode === 'ss' ? 'active' : '' ?>">
                                <i class="bi bi-award-fill me-1"></i>Skill Standard
                            </a>
                        </div>
                        <?php if ($isAllDeptViewer): ?>
                        <!-- Filter Departemen untuk Direktur / All Dept Viewer -->
                        <form method="GET" action="kpidepartemen" class="form-inline">
                            <input type="hidden" name="view" value="<?= $viewMode ?>">
                            <div class="input-group input-group-sm">
                                <select name="bagian" class="form-control" onchange="this.form.submit()">
                                    <option value="">-- Semua Departemen --</option>
                                    <?php foreach ($daftarDept as $dept): ?>
                                        <option value="<?= htmlspecialchars($dept) ?>" <?= ($filterBagian == $dept) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($dept) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($filterBagian != ''): ?>
                                    <div class="input-group-append">
                                        <a href="kpidepartemen?view=<?= $viewMode ?>" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                                            <i class="bi bi-x-circle"></i>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </form>
                        <?php endif; ?>
                        <button class="btn btn-outline-primary btn-sm ml-2" onclick="copyTableToClipboard('datatablenya')" style="white-space:nowrap;">
                            <i class="bi bi-clipboard"></i> Copy
                        </button>
                        <a href="<?= $isAllDeptViewer ? 'data-karyawan' : 'dashboard-utama' ?>" class="btn btn-outline-secondary btn-sm ml-2" style="white-space:nowrap;">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                        </div>
                    </div>

                    <?php if ($viewMode === 'kpi'): ?>
                    <!-- Tabel KPI -->
                    <div class="table-responsive">
                        <table id="datatablenya" class="table align-middle table-hover table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th width="3%" rowspan="2"><center>No</center></th>
                                    <th rowspan="2"><center>Nama Karyawan</center></th>
                                    <th width="15%" rowspan="2"><center>Jabatan</center></th>
                                    <th width="15%" rowspan="2"><center>Departemen</center></th>
                                    <?php if ($isAllDeptViewer): ?>
                                    <th width="12%" rowspan="2"><center>Atasan Langsung</center></th>
                                    <?php endif; ?>
                                    <th colspan="3"><center>Bulan Lalu (<?= $namaBulanSebelumnya ?>)</center></th>
                                    <th colspan="3"><center>Bulan Ini (<?= $namaBulanIni ?>)</center></th>
                                    <th colspan="3"><center>Simulasi</center></th>
                                    <th width="7%" rowspan="2"><center>#</center></th>
                                </tr>
                                <tr>
                                    <th width="7%"><center>What</center></th>
                                    <th width="7%"><center>How</center></th>
                                    <th width="7%"><center>Total</center></th>
                                    <th width="7%"><center>What</center></th>
                                    <th width="7%"><center>How</center></th>
                                    <th width="7%"><center>Total</center></th>
                                    <th width="7%"><center>What</center></th>
                                    <th width="7%"><center>How</center></th>
                                    <th width="7%"><center>Total</center></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $no = 1;
                            $count_poor       = 0;
                            $count_good       = 0;
                            $count_very_good  = 0;
                            $count_excellent  = 0;
                            $total_team       = 0;

                            // Array untuk chart per departemen (khusus direktur)
                            $deptStats = [];

                            $sgdah = mysqli_query($conn, $sqlUsers);
                            while ($hasilsfa = mysqli_fetch_assoc($sgdah)) {

                                $nilair  = getnilai($conn, $hasilsfa['id']);
                                $whatIni = getWhatt($conn, $hasilsfa['id']);
                                $howIni  = getHoww($conn, $hasilsfa['id']);

                                $dataHistoryBulanLalu = getKPIFromHistory($conn, $hasilsfa['id'], $bulanSebelumnya, $tahunSebelumnya);
                                $nilaiBulanLalu  = $dataHistoryBulanLalu['total_kpi'];
                                $whatBulanLalu   = $dataHistoryBulanLalu['nilai_what'];
                                $howBulanLalu    = $dataHistoryBulanLalu['nilai_how'];
                                $adaDataBulanLalu = $dataHistoryBulanLalu['exists'];

                                $dataSimulasi = getKPISimulasi($conn, $hasilsfa['id']);
                                $nilaiSimulasi = $dataSimulasi['total_kpi'];
                                $whatSimulasi = $dataSimulasi['nilai_what'];
                                $howSimulasi = $dataSimulasi['nilai_how'];
                                $adaDataSimulasi = $dataSimulasi['exists'];

                                $selisih = floatval($nilair) - floatval($nilaiBulanLalu);

                                if (!$adaDataBulanLalu) {
                                    $trendIcon  = '<i class="bi bi-dash-circle"></i>';
                                    $trendColor = 'gray';
                                    $trendText  = 'N/A';
                                } elseif ($selisih > 0) {
                                    $trendIcon  = '<i class="bi bi-arrow-up-circle-fill"></i>';
                                    $trendColor = 'green';
                                    $trendText  = '+' . number_format($selisih, 2);
                                } elseif ($selisih < 0) {
                                    $trendIcon  = '<i class="bi bi-arrow-down-circle-fill"></i>';
                                    $trendColor = 'red';
                                    $trendText  = number_format($selisih, 2);
                                } else {
                                    $trendIcon  = '<i class="bi bi-dash-circle-fill"></i>';
                                    $trendColor = '#6c757d';
                                    $trendText  = '0.00';
                                }

                                // Warna nilai KPI bulan ini
                                if ($nilair < 90)        { $wrabs = "red"; }
                                elseif ($nilair <= 100)  { $wrabs = "orange"; }
                                elseif ($nilair <= 110)  { $wrabs = "blue"; }
                                else                     { $wrabs = "green"; }

                                // Warna nilai KPI bulan lalu
                                if ($nilaiBulanLalu < 90)        { $wrabsLalu = "red"; }
                                elseif ($nilaiBulanLalu <= 100)  { $wrabsLalu = "orange"; }
                                elseif ($nilaiBulanLalu <= 110)  { $wrabsLalu = "blue"; }
                                else                             { $wrabsLalu = "green"; }

                                if ($nilaiSimulasi < 90)        { $wrabsSimulasi = "red"; }
                                elseif ($nilaiSimulasi <= 100)  { $wrabsSimulasi = "orange"; }
                                elseif ($nilaiSimulasi <= 110)  { $wrabsSimulasi = "blue"; }
                                else                            { $wrabsSimulasi = "green"; }

                                // Statistik pie chart
                                $kpi_category = getkpi($nilair);
                                if ($kpi_category == "POOR")           { $count_poor++; }
                                elseif ($kpi_category == "GOOD")       { $count_good++; }
                                elseif ($kpi_category == "Very Good")  { $count_very_good++; }
                                elseif ($kpi_category == "Excellent")  { $count_excellent++; }
                                $total_team++;

                                // Stats per departemen untuk chart direktur
                                if ($isAllDeptViewer) {
                                    $bg = $hasilsfa['departement']; // <-- ganti dari bagian ke departement
                                    if (!isset($deptStats[$bg])) {
                                        $deptStats[$bg] = ['poor'=>0,'good'=>0,'very_good'=>0,'excellent'=>0,'total'=>0];
                                    }
                                    if ($kpi_category == "POOR")           { $deptStats[$bg]['poor']++; }
                                    elseif ($kpi_category == "GOOD")       { $deptStats[$bg]['good']++; }
                                    elseif ($kpi_category == "Very Good")  { $deptStats[$bg]['very_good']++; }
                                    elseif ($kpi_category == "Excellent")  { $deptStats[$bg]['excellent']++; }
                                    $deptStats[$bg]['total']++;
                                }
                            ?>
                                <tr>
                                    <td><center><?= $no ?></center></td>
                                    <td style="padding-left:15px;">
                                        <?= htmlspecialchars($hasilsfa['nama_lngkp']) ?>
                                        <?php if ($hasilsfa['id'] == $_SESSION['id_user']): ?>
                                            <span class="badge bg-primary">Saya</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><center><?= htmlspecialchars($hasilsfa['jabatan']) ?></center></td>
                                    <td><center><?= htmlspecialchars($hasilsfa['departement']) ?></center></td>
                                    <?php if ($isAllDeptViewer): ?>
                                    <td><center><?= htmlspecialchars($hasilsfa['atasan'] ?? '-') ?></center></td>
                                    <?php endif; ?>

                                    <!-- Bulan Lalu -->
                                    <td><center><?= $adaDataBulanLalu ? $whatBulanLalu : '-' ?></center></td>
                                    <td><center><?= $adaDataBulanLalu ? $howBulanLalu : '-' ?></center></td>
                                    <td style="color:<?= $adaDataBulanLalu ? $wrabsLalu : '#6c757d' ?>">
                                        <center>
                                            <?php if ($adaDataBulanLalu): ?>
                                                <strong><?= $nilaiBulanLalu ?></strong><br>
                                                <small class="text-muted"><?= getkpi($nilaiBulanLalu) ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </center>
                                    </td>

                                    <!-- Bulan Ini -->
                                    <td><center><?= $whatIni ?></center></td>
                                    <td><center><?= $howIni ?></center></td>
                                    <td style="color:<?= $wrabs ?>">
                                        <center>
                                            <strong><?= $nilair ?></strong><br>
                                            <small class="text-muted"><?= getkpi($nilair) ?></small><br>
                                            <small style="color:<?= $trendColor ?>; font-size: 0.7rem;"><?= $trendIcon ?> <strong><?= $trendText ?></strong></small>
                                        </center>
                                    </td>

                                    <!-- Simulasi -->
                                    <td><center><?= $adaDataSimulasi ? $whatSimulasi : '-' ?></center></td>
                                    <td><center><?= $adaDataSimulasi ? $howSimulasi : '-' ?></center></td>
                                    <td style="color:<?= $adaDataSimulasi ? $wrabsSimulasi : '#6c757d' ?>">
                                        <center>
                                            <?php if ($adaDataSimulasi): ?>
                                                <strong><?= $nilaiSimulasi ?></strong><br>
                                                <small class="text-muted"><?= getkpi($nilaiSimulasi) ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </center>
                                    </td>

                                    <td>
                                        <?php if (
                                            $hasilsfa['id'] != $_SESSION['id_user'] &&
                                            $hasilsfa['jabatan'] != 'Direktur'
                                        ): ?>
                                            <center>
                                                <a href="kpianggota?id=<?= $hasilsfa['id'] ?>&from=kpidepartemen"
                                                   class="btn btn-success btn-sm" title="Lihat Detail">
                                                    <i class="bi bi-eye fs-8"></i>
                                                </a>
                                                <a href="home-kpi-simulasi?id=<?= $hasilsfa['id'] ?>&from=kpidepartemen"
                                                   class="btn btn-warning btn-sm" title="Lihat/Edit KPI Simulasi">
                                                    <i class="bi bi-clipboard-data fs-8"></i>
                                                </a>
                                            </center>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php
                                $no++;
                            }

                            $percent_poor      = $total_team > 0 ? round(($count_poor / $total_team) * 100, 1) : 0;
                            $percent_good      = $total_team > 0 ? round(($count_good / $total_team) * 100, 1) : 0;
                            $percent_very_good = $total_team > 0 ? round(($count_very_good / $total_team) * 100, 1) : 0;
                            $percent_excellent = $total_team > 0 ? round(($count_excellent / $total_team) * 100, 1) : 0;
                            ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- ===== ANALISA & CHART ===== -->
                    <div class="row mb-4 mt-3">

                        <!-- Pie Chart Keseluruhan -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="bi bi-pie-chart-fill me-1"></i> Distribusi KPI <?= ($isAllDeptViewer && $filterBagian == '') ? 'Seluruh Perusahaan' : htmlspecialchars($filterBagian ?: $bagian) ?></h5>
                                </div>
                                <div class="card-body">
                                    <div id="kpiPieChart"></div>
                                    <div class="mt-2">
                                        <small class="text-muted">Total: <strong><?= $total_team ?> karyawan</strong></small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Detail Persentase -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-secondary text-white">
                                    <h5 class="mb-0"><i class="bi bi-table me-1"></i> Detail Persentase</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm table-bordered">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Kategori</th>
                                                <th>Jumlah</th>
                                                <th>Persentase</th>
                                                <th>Rentang Nilai</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="badge" style="background-color:#dc3545;">POOR</span></td>
                                                <td><?= $count_poor ?> orang</td>
                                                <td><strong><?= $percent_poor ?>%</strong></td>
                                                <td><small class="text-muted">< 90</small></td>
                                            </tr>
                                            <tr>
                                                <td><span class="badge" style="background-color:#ffc107; color:#000;">GOOD</span></td>
                                                <td><?= $count_good ?> orang</td>
                                                <td><strong><?= $percent_good ?>%</strong></td>
                                                <td><small class="text-muted">90 – 100</small></td>
                                            </tr>
                                            <tr>
                                                <td><span class="badge" style="background-color:#007bff;">Very Good</span></td>
                                                <td><?= $count_very_good ?> orang</td>
                                                <td><strong><?= $percent_very_good ?>%</strong></td>
                                                <td><small class="text-muted">100 – 110</small></td>
                                            </tr>
                                            <tr>
                                                <td><span class="badge" style="background-color:#28a745;">Excellent</span></td>
                                                <td><?= $count_excellent ?> orang</td>
                                                <td><strong><?= $percent_excellent ?>%</strong></td>
                                                <td><small class="text-muted">> 110</small></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($isAllDeptViewer && count($deptStats) > 1 && $filterBagian == ''): ?>
                    <!-- Chart Perbandingan Antar Departemen (hanya Direktur, semua dept) -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-dark text-white">
                                    <h5 class="mb-0"><i class="bi bi-bar-chart-fill me-1"></i> Perbandingan KPI Antar Departemen</h5>
                                </div>
                                <div class="card-body">
                                    <div id="kpiBarChart"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php else: ?>
                    <!-- Tabel Skill Standard -->
                    <div class="table-responsive">
                        <table id="datatablenya" class="table align-middle table-hover table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th width="3%" rowspan="2"><center>No</center></th>
                                    <th rowspan="2"><center>Nama Anggota</center></th>
                                    <th width="15%" rowspan="2"><center>Bagian</center></th>
                                    <th colspan="2"><center>Bulan Lalu (<?= $namaBulanSebelumnya ?>)</center></th>
                                    <th colspan="2"><center>Bulan Ini (<?= $namaBulanIni ?>)</center></th>
                                    <th colspan="2"><center>Simulasi</center></th>
                                    <th width="9%" rowspan="2"><center>#</center></th>
                                </tr>
                                <tr>
                                    <th width="8%"><center>Umum</center></th>
                                    <th width="8%"><center>Teknis</center></th>
                                    <th width="8%"><center>Umum</center></th>
                                    <th width="8%"><center>Teknis</center></th>
                                    <th width="8%"><center>Umum</center></th>
                                    <th width="8%"><center>Teknis</center></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $no = 1;
                            $ssUsersResult = mysqli_query($conn, $sqlUsers);
                            if ($ssUsersResult):
                            while ($ssUser = mysqli_fetch_assoc($ssUsersResult)):
                                $ssUserId = intval($ssUser['id']);
                                $ssCurrent = $currentSSData[$ssUserId] ?? [];
                                $ssPrevious = $previousSSData[$ssUserId] ?? [];
                                $ssSimulation = $simulationSSData[$ssUserId] ?? [];
                            ?>
                                <tr>
                                    <td><center><?= $no++ ?></center></td>
                                    <td style="padding-left:15px;">
                                        <?= htmlspecialchars($ssUser['nama_lngkp']) ?>
                                        <?php if ($ssUserId === intval($_SESSION['id_user'])): ?>
                                            <span class="badge bg-primary">Saya</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><center><?= htmlspecialchars($ssUser['bagian']) ?></center></td>
                                    <td><center><span class="badge bg-secondary"><?= isset($ssPrevious['avg_umum']) ? number_format($ssPrevious['avg_umum'], 2) : '-' ?></span></center></td>
                                    <td><center><span class="badge bg-secondary"><?= isset($ssPrevious['avg_teknis']) ? number_format($ssPrevious['avg_teknis'], 2) : '-' ?></span></center></td>
                                    <td><center><span class="badge bg-primary"><?= isset($ssCurrent['avg_umum']) ? number_format($ssCurrent['avg_umum'], 2) : '-' ?></span></center></td>
                                    <td><center><span class="badge bg-success"><?= isset($ssCurrent['avg_teknis']) ? number_format($ssCurrent['avg_teknis'], 2) : '-' ?></span></center></td>
                                    <td><center><span class="badge bg-warning text-dark"><?= isset($ssSimulation['avg_umum']) ? number_format($ssSimulation['avg_umum'], 2) : '-' ?></span></center></td>
                                    <td><center><span class="badge bg-warning text-dark"><?= isset($ssSimulation['avg_teknis']) ? number_format($ssSimulation['avg_teknis'], 2) : '-' ?></span></center></td>
                                    <td>
                                        <?php if ($ssUserId !== intval($_SESSION['id_user']) && $ssUser['jabatan'] !== 'Direktur'): ?>
                                        <center>
                                            <a href="ssanggotadetail?id=<?= $ssUserId ?>"
                                               class="btn btn-success btn-sm" title="Lihat/Edit Bulan Ini">
                                                <i class="bi bi-eye fs-8"></i>
                                            </a>
                                            <a href="ssanggotadetail?id=<?= $ssUserId ?>&amp;tab=umum&amp;periode=next"
                                               class="btn btn-warning btn-sm" title="Lihat/Edit Simulasi">
                                                <i class="bi bi-clipboard-data fs-8"></i>
                                            </a>
                                        </center>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </main>

        <?php include("pages/part/p_footer.php"); ?>

        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.min.js"></script>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            $('#datatablenya').DataTable({
                searching: true,
                pageLength: 10,
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data per halaman",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                    infoFiltered: "(difilter dari _MAX_ total data)",
                    zeroRecords: "Data tidak ditemukan",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "Selanjutnya",
                        previous: "Sebelumnya"
                    }
                },
                columnDefs: [
                    { orderable: false, targets: -1 }
                ]
            });

            <?php if ($viewMode === 'kpi'): ?>
            // ===== PIE CHART =====
            var pieOptions = {
                series: [<?= $count_poor ?>, <?= $count_good ?>, <?= $count_very_good ?>, <?= $count_excellent ?>],
                chart: { type: 'pie', height: 320 },
                labels: ['POOR', 'GOOD', 'Very Good', 'Excellent'],
                colors: ['#dc3545', '#ffc107', '#007bff', '#28a745'],
                legend: { position: 'bottom' },
                dataLabels: {
                    enabled: true,
                    formatter: function (val, opts) {
                        return opts.w.config.series[opts.seriesIndex] + " (" + val.toFixed(1) + "%)";
                    }
                },
                tooltip: {
                    y: { formatter: function (val) { return val + " orang"; } }
                }
            };
            new ApexCharts(document.querySelector("#kpiPieChart"), pieOptions).render();

            <?php if ($isAllDeptViewer && count($deptStats) > 1 && $filterBagian == ''): ?>
            // ===== BAR CHART PERBANDINGAN DEPARTEMEN (Direktur) =====
            var deptLabels  = <?= json_encode(array_keys($deptStats)) ?>;
            var deptPoor    = <?= json_encode(array_column($deptStats, 'poor')) ?>;
            var deptGood    = <?= json_encode(array_column($deptStats, 'good')) ?>;
            var deptVGood   = <?= json_encode(array_column($deptStats, 'very_good')) ?>;
            var deptExcell  = <?= json_encode(array_column($deptStats, 'excellent')) ?>;

            var barOptions = {
                series: [
                    { name: 'POOR',      data: deptPoor   },
                    { name: 'GOOD',      data: deptGood   },
                    { name: 'Very Good', data: deptVGood  },
                    { name: 'Excellent', data: deptExcell }
                ],
                chart: { type: 'bar', height: 350, stacked: true },
                colors: ['#dc3545', '#ffc107', '#007bff', '#28a745'],
                xaxis: { categories: deptLabels },
                yaxis: { title: { text: 'Jumlah Karyawan' } },
                legend: { position: 'top' },
                plotOptions: { bar: { horizontal: false, dataLabels: { total: { enabled: true, style: { fontSize: '12px', fontWeight: 900 } } } } },
                tooltip: {
                    y: { formatter: function (val) { return val + " orang"; } }
                }
            };
            new ApexCharts(document.querySelector("#kpiBarChart"), barOptions).render();
            <?php endif; ?>
            <?php endif; ?>
        });
        
function copyTableToClipboard(tableId) {
    var table = document.getElementById(tableId);
    if (!table) {
        alert('Tabel tidak ditemukan');
        return;
    }
    
    // Clone tabel agar tidak merusak tampilan asli
    var clone = table.cloneNode(true);
    
    // Hapus kolom "#" (Action) agar tidak ikut ter-copy
    var thead = clone.querySelector('thead');
    if (thead) {
        var firstRow = thead.querySelectorAll('tr')[0];
        if (firstRow) {
            var ths = firstRow.querySelectorAll('th');
            if (ths.length > 0) {
                ths[ths.length - 1].remove(); // Hapus header "#"
            }
        }
    }
    
    var tbody = clone.querySelector('tbody');
    if (tbody) {
        var rows = tbody.querySelectorAll('tr');
        for (var i = 0; i < rows.length; i++) {
            var tds = rows[i].querySelectorAll('td');
            if (tds.length > 0) {
                tds[tds.length - 1].remove(); // Hapus kolom tombol
            }
            
            // Bersihkan kolom Total agar hanya menyisakan angka
            for (var idx = 0; idx < tds.length; idx++) {
                var smallTag = tds[idx].querySelector('small.text-muted');
                if (smallTag) {
                    var strongTag = tds[idx].querySelector('strong');
                    if (strongTag) {
                        tds[idx].innerHTML = '<center>' + strongTag.innerText + '</center>';
                    }
                } else {
                    var spanTag = tds[idx].querySelector('span.text-muted');
                    if (spanTag && spanTag.innerText.trim() === '-') {
                        tds[idx].innerHTML = '<center>-</center>';
                    }
                }
            }
        }
    }
    
    // Hapus semua styling dan class agar di Excel tidak ada warna sama sekali
    var allElements = clone.querySelectorAll('*');
    for (var j = 0; j < allElements.length; j++) {
        allElements[j].removeAttribute('style');
        allElements[j].removeAttribute('class');
        allElements[j].removeAttribute('bgcolor');
        allElements[j].removeAttribute('color');
    }
    
    // Beri border sederhana untuk memudahkan copy ke excel (opsional)
    clone.setAttribute('border', '1');
    
    // Buat elemen penampung yang disembunyikan
    var div = document.createElement('div');
    div.appendChild(clone);
    div.style.position = 'fixed';
    div.style.top = '-9999px';
    div.style.left = '-9999px';
    document.body.appendChild(div);
    
    // Select tabel html
    var range = document.createRange();
    range.selectNodeContents(div);
    var sel = window.getSelection();
    sel.removeAllRanges();
    sel.addRange(range);
    
    try {
        var successful = document.execCommand('copy');
        if (successful) {
            alert('Data berhasil dicopy ke clipboard! Silakan langsung paste di Excel.');
        } else {
            alert('Gagal copy ke clipboard.');
        }
    } catch (err) {
        console.error('Fallback: Oops, unable to copy', err);
        alert('Gagal copy ke clipboard.');
    }
    
    sel.removeAllRanges();
    document.body.removeChild(div);
}
        </script>
    </div>
</body>
</html>
