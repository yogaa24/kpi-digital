<!DOCTYPE html>
<?php
    session_start();
    if (!isset($_SESSION['id_user'])) {
        header("Location: index");
        exit();
    } else {

        require 'helper/config.php';
        require 'helper/getUser.php';
        require_once 'helper/sop_approval.php';
        sopEnsureApprovalSchema($conn);
        $filter_dept = isset($_GET['dept']) ? mysqli_real_escape_string($conn, trim($_GET['dept'])) : '';
        $list_dept = mysqli_query($conn, "SELECT DISTINCT tipe_sop FROM tb_sop WHERE tipe_sop != '' ORDER BY tipe_sop ASC");
    }

    $sop_notice = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_sop'])) {
        $approval_sop_id = (int)($_POST['id_sop'] ?? 0);
        if ($approval_sop_id > 0 && sopUserIsInScope($conn, $approval_sop_id, $departement)) {
            $stmt = mysqli_prepare($conn, "INSERT INTO tb_sop_approval (id_sop, id_user, read_at, approved_at) VALUES (?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE read_at=NOW(), approved_at=NOW()");
            mysqli_stmt_bind_param($stmt, 'ii', $approval_sop_id, $_SESSION['id_user']);
            $sop_notice = mysqli_stmt_execute($stmt) ? 'Persetujuan SOP berhasil dicatat.' : 'Persetujuan gagal disimpan. Silakan coba lagi.';
            mysqli_stmt_close($stmt);
        } else {
            $sop_notice = 'Anda tidak termasuk dalam cakupan persetujuan SOP ini.';
        }
    }
    if (!empty($filter_dept)) {
        $resultsop = mysqli_query($conn, "SELECT s.*, a.approved_at AS user_approved_at FROM tb_sop s LEFT JOIN tb_sop_approval a ON a.id_sop=s.id_sop AND a.id_user=" . (int)$_SESSION['id_user'] . " WHERE s.tipe_sop='$filter_dept' ORDER BY s.id_sop DESC");
    } else {
        $resultsop = mysqli_query($conn, "SELECT s.*, a.approved_at AS user_approved_at FROM tb_sop s LEFT JOIN tb_sop_approval a ON a.id_sop=s.id_sop AND a.id_user=" . (int)$_SESSION['id_user'] . " ORDER BY s.tipe_sop ASC, s.id_sop DESC");
    }
?>

<html lang="en">
<?php include("pages/part/p_header.php"); ?>

<body class="layout-fixed sidebar-expand-lg sidebar-mini sidebar-collapse bg-body-tertiary">
    <div class="app-wrapper">
        <nav class="app-header navbar navbar-expand bg-body"> <!--begin::Container-->
            <div class="container-fluid"> <!--begin::Start Navbar Links-->
                <ul class="navbar-nav nav-underline">
                    <li class="nav-item d-none d-md-block"> <a href="sop" class="nav-link">SOP Karisma</a> </li>
                    <li class="nav-item d-none d-md-block"> <a href="sop-prioritas" class="nav-link">SOP Prioritas</a> </li>
                    <li class="nav-item d-none d-md-block"> <a href="sop-departemen" class="nav-link active">SOP Departemen</a></li>
                    <li class="nav-item d-none d-md-block"> <a href="updatesop" class="nav-link text-primary fw-semibold"><i class="bi bi-plus-circle me-1"></i>Kelola / Upload SOP</a></li>
                </ul> <!--end::Start Navbar Links--> <!--begin::End Navbar Links-->
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"> <a class="nav-link" href="#" data-lte-toggle="fullscreen"> <i
                                data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i> <i
                                data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display: none;"></i> </a>
                    </li> <!--end::Fullscreen Toggle--> <!--begin::User Menu Dropdown-->
                    <li class="nav-item dropdown user-menu"> <a href="#" class="nav-link dropdown-toggle"
                            data-bs-toggle="dropdown"> <img style="margin-top: -2px;" src="assets/img/profile.png"
                                class="user-image rounded-circle shadow" alt="User Image"> <span
                                class="d-none d-md-inline"><?php echo $username ?></span> </a>
                        <ul style="width: 80px;" class="dropdown-menu dropdown-menu-end">
                            <li class="user-footer">
                                <?php if($leveel==2){ ?>
                                    <center> <a href="updateSOP" class="btn btn-default btn-flat float-center">SOP</a></center>
                                <?php }; ?>
                                <center> <a href="logout" class="btn btn-default btn-flat float-center">Sign Out</a></center>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>
        <?php 
        if ((isset($_SESSION['level']) && $_SESSION['level'] == 7) || (isset($_SESSION['jabatan']) && $_SESSION['jabatan'] == 'Admin HRD')) {
            include("pages/part/p_aside_adminhrd.php");
        } else {
            include("pages/part/p_aside.php");
        }
        ?>

        <main class="app-main">
            <div class="app-content-header py-3">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <h3 class="mb-0 fw-bold text-dark">SOP Departemen</h3>
                            <p class="text-muted small mb-0">Daftar Standard Operating Procedure per Departemen</p>
                        </div>
                        <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
                            <a href="updatesop" class="btn btn-outline-primary btn-sm px-3 me-2">
                                <i class="bi bi-gear-fill me-1"></i> Kelola / Upload SOP
                            </a>
                            <?php require_once 'helper/checkAdmin.php'; ?>
                            <?php if (isAdminHRD() || isDirekturKeDataKaryawan()) { ?>
                                <a href="<?= getDashboardUrl() ?>" class="btn btn-secondary btn-sm px-3 shadow-sm">
                                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                                </a>
                            <?php } else { ?>
                                <a href="dashboard-utama" class="btn btn-secondary btn-sm px-3 shadow-sm">
                                    <i class="bi bi-arrow-left me-1"></i> Kembali
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="app-content pb-5">
                <div class="container-fluid">
                    <?php if ($sop_notice !== ''): ?>
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($sop_notice) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <!-- Filter Departemen -->
                    <div class="card border-0 shadow-sm rounded-3 mb-4">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-semibold small text-muted me-1"><i class="bi bi-funnel me-1"></i>Filter Dept:</span>
                                <a href="sop-departemen" class="btn btn-sm <?= empty($filter_dept) ? 'btn-primary' : 'btn-outline-secondary' ?>">
                                    Semua Dept
                                </a>
                                <?php while($d = mysqli_fetch_assoc($list_dept)): ?>
                                    <a href="sop-departemen?dept=<?= urlencode($d['tipe_sop']) ?>" 
                                       class="btn btn-sm <?= ($filter_dept === $d['tipe_sop']) ? 'btn-primary' : 'btn-outline-secondary' ?>">
                                        <?= htmlspecialchars($d['tipe_sop']) ?>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <?php 
                        $has_data = false;
                        while($row = mysqli_fetch_assoc($resultsop)){ 
                            $has_data = true;
                            $file_name = basename((string)$row['namafile_sop']);
                            $file_disk_path = __DIR__ . '/../../assets/pdf/sop/' . $file_name;
                            $app_base_url = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
                            $file_path = $app_base_url . '/assets/pdf/sop/' . rawurlencode($file_name);
                            $file_exists = is_file($file_disk_path);
                            $approval_in_scope = sopUserIsInScope($conn, (int)$row['id_sop'], $departement);
                            $approval_state = !empty($row['user_approved_at']) ? ['approved_at' => $row['user_approved_at']] : null;
                        ?>
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                <div class="card h-100 border-0 shadow-sm rounded-3 hover-shadow transition">
                                    <div class="card-header bg-light border-bottom py-2 d-flex justify-content-between align-items-center">
                                        <span class="badge bg-success-subtle text-success font-monospace"><?= htmlspecialchars($row['kode_sop']);?></span>
                                        <span class="badge bg-secondary-subtle text-secondary small"><?= htmlspecialchars($row['tipe_sop'] ?: 'Umum');?></span>
                                    </div>
                                    <div class="card-body d-flex flex-column justify-content-between p-3">
                                        <h6 class="card-title fw-bold text-dark mb-3"><?= htmlspecialchars($row['nama_sop']);?></h6>
                                        <button type="button" class="btn btn-outline-primary btn-sm w-100 mt-auto" data-bs-toggle="modal" data-bs-target="#openSOP<?= $row['id_sop'] ?>">
                                            <i class="bi bi-file-earmark-pdf me-1"></i> Buka SOP
                                        </button>
                                        <?php if ($approval_in_scope): ?>
                                            <div class="mt-2 text-center">
                                                <?php if ($approval_state): ?>
                                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Sudah menyetujui</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-circle me-1"></i>Menunggu persetujuan</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <!-- Modal Preview -->
                            <div class="modal fade" id="openSOP<?= $row['id_sop'] ?>" tabindex="-1" aria-labelledby="openSOPLabel<?= $row['id_sop'] ?>" aria-hidden="true">
                                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                                    <div class="modal-content shadow border-0">
                                        <div class="modal-header bg-light py-2">
                                            <h5 class="modal-title fw-bold text-dark text-truncate" id="openSOPLabel<?= $row['id_sop'] ?>">
                                                <?= htmlspecialchars($row['kode_sop']." - ".$row['nama_sop']) ?>
                                            </h5>
                                            <div class="d-flex align-items-center gap-2">
                                                <a href="<?= htmlspecialchars($file_path, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i> Tab Baru
                                                </a>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                        </div>
                                        <div class="modal-body p-0" style="background-color: #525659; min-height: 300px;">
                                            <?php if ($file_exists): ?>
                                                <iframe src="<?= htmlspecialchars($file_path, ENT_QUOTES, 'UTF-8') ?>" width="100%" height="700px" style="border: none; display: block;"></iframe>
                                            <?php else: ?>
                                                <div class="alert alert-danger m-3">File PDF tidak ditemukan di server. Periksa kembali file SOP pada menu Kelola / Upload SOP.</div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($approval_in_scope): ?>
                                            <div class="modal-footer">
                                                <?php if ($approval_state): ?>
                                                    <div class="me-auto text-success small"><i class="bi bi-check-circle me-1"></i>Persetujuan Anda tercatat pada <?= htmlspecialchars($approval_state['approved_at']) ?></div>
                                                <?php else: ?>
                                                    <div class="me-auto small text-muted">Dengan menyetujui, Anda menyatakan telah membaca dan memahami SOP ini.</div>
                                                    <form method="post">
                                                        <input type="hidden" name="id_sop" value="<?= (int)$row['id_sop'] ?>">
                                                        <button type="submit" name="approve_sop" value="1" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Saya sudah membaca dan menyetujui</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                        <?php if(!$has_data){ ?>
                            <div class="col-12">
                                <div class="card border-0 shadow-sm p-5 text-center text-muted">
                                    <i class="bi bi-folder-x fs-1 mb-2"></i>
                                    <h5>Belum ada dokumen SOP untuk departemen ini.</h5>
                                    <p class="mb-3">Silakan pilih departemen lain atau tambahkan dokumen SOP baru melalui menu kelola SOP.</p>
                                    <div>
                                        <a href="updatesop" class="btn btn-primary btn-sm px-3">
                                            <i class="bi bi-upload me-1"></i> Upload SOP Baru
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </main>
        <?php include("pages/part/p_footer.php"); ?>
    </div>
</body>


</html>
