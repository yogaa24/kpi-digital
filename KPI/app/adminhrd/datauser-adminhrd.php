<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: index");
    exit();
}

require 'helper/config.php';
require 'helper/getUser.php';
require 'helper/auth.php';

// Koneksi ke database simulasi

// Cek level Admin HRD
$sql_check = "SELECT level FROM tb_users WHERE id = '$id_user'";
$result_check = mysqli_query($conn, $sql_check);
$user_data = mysqli_fetch_assoc($result_check);

if ($user_data['level'] != 7) {
    header("Location: home-kpi-real");
    exit();
}

// Ambil semua data user dan pisahkan berdasarkan status aktif / nonaktif
$sql_users = "SELECT * FROM tb_users
              WHERE username != 'itboy' AND user_kpi = 1
              ORDER BY nama_lngkp ASC";
$result_users = mysqli_query($conn, $sql_users);

$users_aktif = [];
$users_nonaktif = [];
$all_users = [];
if ($result_users) {
    while ($row = mysqli_fetch_assoc($result_users)) {
        $is_nonaktif = (($row['status_karyawan'] ?? '') === 'NONAKTIF') || (isset($row['status']) && (string)$row['status'] === '0' && empty($row['status_karyawan']));
        if ($is_nonaktif) {
            $users_nonaktif[] = $row;
        } else {
            $users_aktif[] = $row;
        }
        $all_users[] = $row;
    }
}

function getLevelNameLabel($level) {
    switch((int)$level) {
        case 1: return 'Karyawan';
        case 2: return 'Koordinator';
        case 3: return 'Manager';
        case 4: return 'Kadep';
        case 5: return 'Direktur';
        case 6: return 'Wadir Utama';
        case 7: return 'Admin HRD';
        default: return 'Unknown';
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id_delete = mysqli_real_escape_string($conn, $_GET['delete']);

    // Accounts are shared with other applications; revoke KPI access instead of
    // deleting the global identity or its historical KPI data.
    mysqli_query($conn, "UPDATE tb_users SET user_kpi = 0 WHERE id = '$id_delete'");
    
    echo "<script>alert('Akses user ke KPI berhasil dicabut. Akun aplikasi lain tetap tersedia.'); window.location.href='datauser-adminhrd';</script>";
    exit();
}

// Handle Edit
if (isset($_POST['edit_user'])) {
    $id_edit = mysqli_real_escape_string($conn, $_POST['id_user']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $nik = mysqli_real_escape_string($conn, $_POST['nik']);
    $bagian = mysqli_real_escape_string($conn, $_POST['bagian']);
    $departement = mysqli_real_escape_string($conn, $_POST['departement']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $atasan = mysqli_real_escape_string($conn, $_POST['atasan']);
    $penilai = mysqli_real_escape_string($conn, $_POST['penilai']);
    $status_karyawan = (isset($_POST['status_karyawan']) && $_POST['status_karyawan'] === 'NONAKTIF') ? 'NONAKTIF' : 'AKTIF';
    $status_num = ($status_karyawan === 'AKTIF') ? 1 : 0;
    
    $level = getLevelByJabatan($jabatan);
    
    // Update tb_users
    $sql_update = "UPDATE tb_users SET 
                   username = '$username',
                   nama_lngkp = '$nama_lengkap',
                   nik = '$nik',
                   bagian = '$bagian',
                   departement = '$departement',
                   jabatan = '$jabatan',
                   atasan = '$atasan',
                   penilai = '$penilai',
                   level = '$level',
                   status_karyawan = '$status_karyawan',
                   status = '$status_num',
                   WHERE id = '$id_edit'";

    if (mysqli_query($conn, $sql_update)) {
        echo "<script>alert('Data user dan level berhasil diupdate'); window.location.href='datauser-adminhrd';</script>";
    } else {
        echo "<script>alert('Gagal update data user');</script>";
    }
}

if (isset($_POST['edit_password'])) {
    $id_edit_pass = mysqli_real_escape_string($conn, $_POST['id_user_pass']);
    $new_password = mysqli_real_escape_string($conn, $_POST['new_password']);
    $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);
    
    if ($new_password == $confirm_password) {
        $hashedPassword = mysqli_real_escape_string($conn, hashUserPassword($new_password));
        $sql_update_pass = "UPDATE tb_users SET password = '$hashedPassword' WHERE id = '$id_edit_pass'";
        
        if (mysqli_query($conn, $sql_update_pass)) {
            echo "<script>alert('Password berhasil diubah'); window.location.href='datauser-adminhrd';</script>";
        } else {
            echo "<script>alert('Gagal mengubah password');</script>";
        }
    } else {
        echo "<script>alert('Password tidak cocok');</script>";
    }
}

// Handle Register User Baru
if (isset($_POST['register_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $namalengkap = mysqli_real_escape_string($conn, $_POST['namalengkap']);
    $nik = mysqli_real_escape_string($conn, $_POST['nik']);
    $departemen = mysqli_real_escape_string($conn, $_POST['departemen']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $bagian = mysqli_real_escape_string($conn, $_POST['bagian']);
    $atasan = mysqli_real_escape_string($conn, $_POST['atasan']);
    // Perbaikan untuk field penilai - cek apakah array atau string
$penilai = is_array($_POST['penilai']) ? mysqli_real_escape_string($conn, $_POST['penilai'][0]) : mysqli_real_escape_string($conn, $_POST['penilai']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $cpassword = mysqli_real_escape_string($conn, $_POST['cpassword']);
    
    $status_karyawan = (isset($_POST['status_karyawan']) && $_POST['status_karyawan'] === 'NONAKTIF') ? 'NONAKTIF' : 'AKTIF';
    $status_num = ($status_karyawan === 'AKTIF') ? 1 : 0;
    
    if ($password == $cpassword) {
        // Cek apakah username sudah ada
        $check_username = mysqli_query($conn, "SELECT * FROM tb_users WHERE username='$username'");
        
        if (mysqli_num_rows($check_username) == 0) {
            $level = getLevelByJabatan($jabatan);
            $hashedPassword = mysqli_real_escape_string($conn, hashUserPassword($password));

            // Insert ke tb_users
            $sql_insert = "INSERT INTO tb_users (`username`, `password`, `level`, `nama_lngkp`, `nik`, `bagian`, `departement`, `jabatan`, `atasan`, `penilai`, `status_karyawan`, `status`, `user_kpi`)
                          VALUES ('$username','$hashedPassword','$level','$namalengkap','$nik','$bagian','$departemen','$jabatan','$atasan','$penilai','$status_karyawan','$status_num',1)";
            
            if (mysqli_query($conn, $sql_insert)) {
                // Ambil ID user yang baru dibuat
                $new_user_id = mysqli_insert_id($conn);
                
                // Insert ke tb_bobotkpi
                $sql_bobot = "INSERT INTO tb_bobotkpi (`id_user`, `bobotwhat`, `bobothow`) VALUES ('$new_user_id', 0, 0)";
                
                // Insert ke db_simulasi - tb_bobotkpi
                $sql_bobot_simulasi = "INSERT INTO tbsim_bobotkpi (`id_user`, `bobotwhat`, `bobothow`) VALUES ('$new_user_id', 0, 0)";
                
                // Eksekusi semua query
                $success = true;
                
                if (!mysqli_query($conn, $sql_bobot)) {
                    $success = false;
                    $error_msg = "Gagal menambahkan data bobot";
                }
                
                if (!mysqli_query($conn, $sql_bobot_simulasi)) {
                    $success = false;
                    $error_msg = "Gagal menambahkan data bobot ke db_simulasi";
                }
                
                if ($success) {
                    echo "<script>alert('User berhasil ditambahkan beserta data KPI'); window.location.href='datauser-adminhrd';</script>";
                } else {
                    echo "<script>alert('$error_msg');</script>";
                }
            } else {
                echo "<script>alert('Gagal menambahkan user: " . mysqli_error($conn) . "');</script>";
            }
        } else {
            echo "<script>alert('Username sudah terdaftar');</script>";
        }
    } else {
        echo "<script>alert('Password tidak cocok');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<?php include("pages/part/p_header.php"); ?>

<body class="layout-fixed sidebar-expand-lg sidebar-mini sidebar-collapse bg-body-tertiary">
    <div class="app-wrapper">
        <?php include("pages/dashboard/p_nav_adminhrd.php"); ?>
        <?php include("pages/part/p_aside_adminhrd.php"); ?>
        
        <main class="app-main">
            <div class="app-content">
                <div class="container-fluid">
                    
                    <!-- Header Page Card Gradient -->
                    <div class="card shadow-sm mt-4 mb-4 border-0 overflow-hidden">
                        <div class="card-body text-white rounded"
                            style="background: linear-gradient(135deg, #4e73df, #1cc88a);">

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                                <div>
                                    <h4 class="mb-1 fw-semibold">
                                        <i class="bi bi-people-fill text-info"></i>
                                        Data User
                                    </h4>
                                    <small class="opacity-75">
                                        Kelola Data Pengguna
                                    </small>
                                </div>

                                <div>
                                    <a href="dashboard-adminhrd" class="btn btn-light btn-sm shadow-sm">
                                        <i class="bi bi-arrow-left me-1"></i>
                                        Kembali ke Dashboard
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter & Tombol Tambah User -->
                    <div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex flex-wrap gap-2">
                            <!-- Filter Departemen -->
                            <select id="filterDepartemen" class="form-select form-select-sm" style="width: auto;">
                                <option value="">Semua Departemen</option>
                                <?php
                                // Ambil list departemen
                                $sql_dept = "SELECT DISTINCT departement FROM tb_users WHERE username != 'itboy' AND departement IS NOT NULL AND departement != '' ORDER BY departement ASC";
                                $result_dept = mysqli_query($conn, $sql_dept);
                                while($dept = mysqli_fetch_assoc($result_dept)) {
                                    echo "<option value='".htmlspecialchars($dept['departement'], ENT_QUOTES)."'>".htmlspecialchars($dept['departement'])."</option>";
                                }
                                ?>
                            </select>
                            
                            <!-- Filter Jabatan -->
                            <select id="filterJabatan" class="form-select form-select-sm" style="width: auto;">
                                <option value="">Semua Jabatan</option>
                                <option value="Direktur">Direktur</option>
                                <option value="Kadep">Kadep</option>
                                <option value="Manager">Manager</option>
                                <option value="Koordinator">Koordinator</option>
                                <option value="Karyawan">Karyawan</option>
                                <option value="Driver">Driver</option>
                            </select>
                            
                            <!-- Tombol Reset Filter -->
                            <button id="resetFilter" class="btn btn-secondary btn-sm">
                                <i class="bi bi-arrow-clockwise"></i> Reset
                            </button>
                        </div>
                        
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalRegister">
                            <i class="bi bi-plus-circle"></i> Tambah User Baru
                        </button>
                    </div>
                    
                    <!-- Tabs Karyawan Aktif & Non Aktif -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card shadow-sm border-0">
                                <div class="card-header bg-white border-bottom pt-3 pb-0">
                                    <ul class="nav nav-tabs card-header-tabs" id="userStatusTabs" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link active fw-semibold text-success" id="tab-aktif-btn"
                                                    data-bs-toggle="tab" data-bs-target="#pane-aktif" type="button" role="tab"
                                                    aria-controls="pane-aktif" aria-selected="true">
                                                <i class="bi bi-person-check-fill me-1"></i>Karyawan Aktif
                                                <span class="badge bg-success ms-1"><?= count($users_aktif) ?></span>
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link fw-semibold text-danger" id="tab-nonaktif-btn"
                                                    data-bs-toggle="tab" data-bs-target="#pane-nonaktif" type="button" role="tab"
                                                    aria-controls="pane-nonaktif" aria-selected="false">
                                                <i class="bi bi-person-x-fill me-1"></i>Karyawan Non Aktif
                                                <span class="badge bg-danger ms-1"><?= count($users_nonaktif) ?></span>
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                                <div class="card-body">
                                    <div class="tab-content" id="userStatusTabContent">
                                        <!-- TAB KARYAWAN AKTIF -->
                                        <div class="tab-pane fade show active" id="pane-aktif" role="tabpanel" aria-labelledby="tab-aktif-btn">
                                            <div class="table-responsive">
                                                <table id="datatableAktif" class="table table-hover table-bordered w-100">
                                                    <thead class="table-dark">
                                                        <tr>
                                                            <th width="3%"><center>No</center></th>
                                                            <th><center>Username</center></th>
                                                            <th><center>Nama Lengkap</center></th>
                                                            <th><center>NIK</center></th>
                                                            <th><center>Bagian</center></th>
                                                            <th><center>Departement</center></th>
                                                            <th><center>Jabatan</center></th>
                                                            <th><center>Level</center></th>
                                                            <th width="8%"><center>Status</center></th>
                                                            <th width="10%"><center>Aksi</center></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php 
                                                        $no_aktif = 1;
                                                        foreach ($users_aktif as $user) { 
                                                            $level_name = getLevelNameLabel($user['level']);
                                                        ?>
                                                        <tr>
                                                            <td><center><?= $no_aktif++ ?></center></td>
                                                            <td><?= htmlspecialchars($user['username']) ?></td>
                                                            <td><?= htmlspecialchars($user['nama_lngkp']) ?></td>
                                                            <td><?= htmlspecialchars($user['nik']) ?></td>
                                                            <td><?= htmlspecialchars($user['bagian']) ?></td>
                                                            <td data-search="<?= htmlspecialchars($user['departement']) ?>"><?= htmlspecialchars($user['departement']) ?></td>
                                                            <td><?= htmlspecialchars($user['jabatan']) ?></td>
                                                            <td><center><span class="badge bg-primary"><?= $level_name ?></span></center></td>
                                                            <td>
                                                                <center>
                                                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>AKTIF</span>
                                                                </center>
                                                            </td>
                                                            <td>
                                                                <center>
                                                                    <button class="btn btn-sm btn-warning" 
                                                                            data-bs-toggle="modal" 
                                                                            data-bs-target="#editModal<?= $user['id'] ?>"
                                                                            title="Edit Data">
                                                                        <i class="bi bi-pencil"></i>
                                                                    </button>
                                                                    
                                                                    <button class="btn btn-sm btn-info" 
                                                                            data-bs-toggle="modal" 
                                                                            data-bs-target="#editPasswordModal<?= $user['id'] ?>"
                                                                            title="Edit Password">
                                                                        <i class="bi bi-key"></i>
                                                                    </button>
                                                                    
                                                                    <a href="?delete=<?= $user['id'] ?>" 
                                                                    class="btn btn-sm btn-danger"
                                                                    onclick="return confirm('Cabut akses user ini dari KPI? Akun di aplikasi lain tetap tersedia.')"
                                                                    title="Cabut Akses KPI">
                                                                        <i class="bi bi-trash"></i>
                                                                    </a>
                                                                </center>
                                                            </td>
                                                        </tr>
                                                        <?php } ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- TAB KARYAWAN NON AKTIF -->
                                        <div class="tab-pane fade" id="pane-nonaktif" role="tabpanel" aria-labelledby="tab-nonaktif-btn">
                                            <div class="table-responsive">
                                                <table id="datatableNonAktif" class="table table-hover table-bordered w-100">
                                                    <thead class="table-dark">
                                                        <tr>
                                                            <th width="3%"><center>No</center></th>
                                                            <th><center>Username</center></th>
                                                            <th><center>Nama Lengkap</center></th>
                                                            <th><center>NIK</center></th>
                                                            <th><center>Bagian</center></th>
                                                            <th><center>Departement</center></th>
                                                            <th><center>Jabatan</center></th>
                                                            <th><center>Level</center></th>
                                                            <th width="8%"><center>Status</center></th>
                                                            <th width="10%"><center>Aksi</center></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php 
                                                        $no_nonaktif = 1;
                                                        foreach ($users_nonaktif as $user) { 
                                                            $level_name = getLevelNameLabel($user['level']);
                                                        ?>
                                                        <tr>
                                                            <td><center><?= $no_nonaktif++ ?></center></td>
                                                            <td><?= htmlspecialchars($user['username']) ?></td>
                                                            <td><?= htmlspecialchars($user['nama_lngkp']) ?></td>
                                                            <td><?= htmlspecialchars($user['nik']) ?></td>
                                                            <td><?= htmlspecialchars($user['bagian']) ?></td>
                                                            <td data-search="<?= htmlspecialchars($user['departement']) ?>"><?= htmlspecialchars($user['departement']) ?></td>
                                                            <td><?= htmlspecialchars($user['jabatan']) ?></td>
                                                            <td><center><span class="badge bg-primary"><?= $level_name ?></span></center></td>
                                                            <td>
                                                                <center>
                                                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>NON AKTIF</span>
                                                                </center>
                                                            </td>
                                                            <td>
                                                                <center>
                                                                    <button class="btn btn-sm btn-warning" 
                                                                            data-bs-toggle="modal" 
                                                                            data-bs-target="#editModal<?= $user['id'] ?>"
                                                                            title="Edit Data">
                                                                        <i class="bi bi-pencil"></i>
                                                                    </button>
                                                                    
                                                                    <button class="btn btn-sm btn-info" 
                                                                            data-bs-toggle="modal" 
                                                                            data-bs-target="#editPasswordModal<?= $user['id'] ?>"
                                                                            title="Edit Password">
                                                                        <i class="bi bi-key"></i>
                                                                    </button>
                                                                    
                                                                    <a href="?delete=<?= $user['id'] ?>" 
                                                                    class="btn btn-sm btn-danger"
                                                                    onclick="return confirm('Cabut akses user ini dari KPI? Akun di aplikasi lain tetap tersedia.')"
                                                                    title="Cabut Akses KPI">
                                                                        <i class="bi bi-trash"></i>
                                                                    </a>
                                                                </center>
                                                            </td>
                                                        </tr>
                                                        <?php } ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modals Edit Data & Edit Password (dirender di luar tabel agar valid HTML & berfungsi di semua halaman DataTables) -->
                    <?php foreach ($all_users as $user) { ?>
                    <!-- Modal Edit -->
                    <div class="modal fade" id="editModal<?= $user['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Edit Data User</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="id_user" value="<?= $user['id'] ?>">
                                        
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle me-2"></i>
                                            <strong>Perhatian:</strong> Level akan otomatis berubah sesuai jabatan yang dipilih
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Username</label>
                                                <input type="text" class="form-control" name="username" 
                                                    value="<?= htmlspecialchars($user['username']) ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Nama Lengkap</label>
                                                <input type="text" class="form-control" name="nama_lengkap" 
                                                    value="<?= htmlspecialchars($user['nama_lngkp']) ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">NIK</label>
                                                <input type="text" class="form-control" name="nik" 
                                                    value="<?= htmlspecialchars($user['nik']) ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Bagian</label>
                                                <input type="text" class="form-control" name="bagian" 
                                                    value="<?= htmlspecialchars($user['bagian']) ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Departement <span class="text-danger">*</span></label>
                                                <select class="form-select departemen-edit" name="departement" 
                                                        data-user-id="<?= $user['id'] ?>" required>
                                                    <option value="">Pilih Departemen</option>
                                                    <?php $deptTrimmed = trim($user['departement'] ?? ''); ?>
                                                    <option value="KEUANGAN & SALES" <?= $deptTrimmed == 'KEUANGAN & SALES' ? 'selected' : '' ?>>KEUANGAN & SALES</option>
                                                    <option value="PURCHASING" <?= $deptTrimmed == 'PURCHASING' ? 'selected' : '' ?>>PURCHASING</option>
                                                    <option value="IT" <?= $deptTrimmed == 'IT' ? 'selected' : '' ?>>IT</option>
                                                    <option value="HRD" <?= $deptTrimmed == 'HRD' ? 'selected' : '' ?>>HRD</option>
                                                    <option value="LOGISTIC" <?= $deptTrimmed == 'LOGISTIC' ? 'selected' : '' ?>>LOGISTIC</option>
                                                    <option value="GA" <?= $deptTrimmed == 'GA' ? 'selected' : '' ?>>GA</option>
                                                    <option value="UNIT BISNIS" <?= $deptTrimmed == 'UNIT BISNIS' ? 'selected' : '' ?>>UNIT BISNIS</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                                                <select class="form-select jabatan-edit" name="jabatan" 
                                                        data-user-id="<?= $user['id'] ?>" required>
                                                    <option value="">-- Pilih Jabatan --</option>
                                                    <option value="Karyawan" <?= $user['jabatan'] == 'Karyawan' ? 'selected' : '' ?>>Karyawan (Level 1)</option>
                                                    <option value="Koordinator" <?= $user['jabatan'] == 'Koordinator' ? 'selected' : '' ?>>Koordinator (Level 2)</option>
                                                    <option value="Manager" <?= $user['jabatan'] == 'Manager' ? 'selected' : '' ?>>Manager (Level 3)</option>
                                                    <option value="Kadep" <?= $user['jabatan'] == 'Kadep' ? 'selected' : '' ?>>Kadep (Level 4)</option>
                                                    <option value="Direktur" <?= $user['jabatan'] == 'Direktur' ? 'selected' : '' ?>>Direktur (Level 5)</option>
                                                </select>
                                                <small class="text-muted">Level akan otomatis disesuaikan dengan jabatan</small>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Atasan <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="atasan" 
                                                    id="atasan_edit_<?= $user['id'] ?>"
                                                    value="<?= htmlspecialchars($user['atasan']) ?>" 
                                                    placeholder="Masukkan nama atasan" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Penilai</label>
                                                <input type="text" class="form-control" name="penilai" 
                                                    value="<?= htmlspecialchars($user['penilai']) ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Status Karyawan <span class="text-danger">*</span></label>
                                                <select class="form-select" name="status_karyawan" required>
                                                    <?php $isUserNonAktif = (($user['status_karyawan'] ?? '') === 'NONAKTIF') || (isset($user['status']) && (string)$user['status'] === '0' && empty($user['status_karyawan'])); ?>
                                                    <option value="AKTIF" <?= !$isUserNonAktif ? 'selected' : '' ?>>AKTIF</option>
                                                    <option value="NONAKTIF" <?= $isUserNonAktif ? 'selected' : '' ?>>NON AKTIF</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="edit_user" class="btn btn-primary">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Edit Password -->
                    <div class="modal fade" id="editPasswordModal<?= $user['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header bg-warning text-white">
                                    <h5 class="modal-title fw-bold">
                                        <i class="bi bi-key-fill me-2"></i>Edit Password
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="id_user_pass" value="<?= $user['id'] ?>">
                                        
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle me-2"></i>
                                            Edit password untuk: <strong><?= htmlspecialchars($user['nama_lngkp']) ?></strong>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Password Baru</label>
                                            <input type="password" class="form-control" name="new_password" 
                                                placeholder="Masukkan password baru" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Konfirmasi Password</label>
                                            <input type="password" class="form-control" name="confirm_password" 
                                                placeholder="Ulangi password baru" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                            <i class="bi bi-x-circle me-1"></i>Batal
                                        </button>
                                        <button type="submit" name="edit_password" class="btn btn-warning">
                                            <i class="bi bi-save me-1"></i>Simpan Password
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php } ?>

                </div>
            </div>
        </main>

        <?php include("pages/part/p_footer.php"); ?>
        <?php include("pages/adminhrd/register-adminhrd.php"); ?>

    <!-- jQuery harus dimuat pertama -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            var dtOptions = {
                "responsive": true,
                "language": {
                    "search": "Cari:",
                    "lengthMenu": "Tampilkan _MENU_ data per halaman",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 data",
                    "infoFiltered": "(difilter dari _MAX_ total data)",
                    "paginate": {
                        "first": "Pertama",
                        "last": "Terakhir",
                        "next": "Selanjutnya",
                        "previous": "Sebelumnya"
                    },
                    "zeroRecords": "Data tidak ditemukan"
                },
                "pageLength": 10,
                "order": [[2, 'asc']], // Order by nama lengkap
                "columnDefs": [
                    { "orderable": false, "targets": 9 } // Kolom aksi tidak bisa diurutkan
                ]
            };

            // Initialize DataTables untuk kedua tab
            var tableAktif = $('#datatableAktif').DataTable(dtOptions);
            var tableNonAktif = $('#datatableNonAktif').DataTable(dtOptions);

            // Adjust kolom DataTable saat pindah tab agar layout responsive rapi
            $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
                tableAktif.columns.adjust().responsive.recalc();
                tableNonAktif.columns.adjust().responsive.recalc();
            });

            function applyFilters() {
                var dept = $('#filterDepartemen').val();
                var jabatan = $('#filterJabatan').val();

                var deptRegex = dept ? '^' + $.fn.dataTable.util.escapeRegex(dept) + '$' : '';
                var jabatanRegex = jabatan ? '^' + $.fn.dataTable.util.escapeRegex(jabatan) + '$' : '';

                [tableAktif, tableNonAktif].forEach(function(tbl) {
                    tbl.column(5).search(deptRegex, true, false);
                    tbl.column(6).search(jabatanRegex, true, false);
                    tbl.draw();
                });
            }

            $('#filterDepartemen, #filterJabatan').on('change', applyFilters);

            // Reset Filter
            $('#resetFilter').on('click', function() {
                $('#filterDepartemen').val('');
                $('#filterJabatan').val('');
                [tableAktif, tableNonAktif].forEach(function(tbl) {
                    tbl.search('').columns().search('').draw();
                });
            });
        });
    </script>
    
</body>
</html>
