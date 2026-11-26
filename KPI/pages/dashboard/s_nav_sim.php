<nav class="app-header navbar navbar-expand bg-body"> <!--begin::Container-->
    <div class="container-fluid"> <!--begin::Start Navbar Links-->
        <ul class="navbar-nav nav-underline">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                    <i class="bi bi-list"></i>
                </a>
            </li>

            <?php if (isset($backUrl) && $backUrl !== 'home-kpi-simulasi'): ?>
            <li class="nav-item d-none d-md-block">
                <a href="<?= $backUrl ?>" class="nav-link"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
            </li>
            <?php endif; ?>
            <li class="nav-item d-none d-md-block">
                <?php require_once 'helper/checkAdmin.php'; ?>
                <a href="<?= getDashboardUrl() ?>" class="nav-link">Dashboard</a>
            </li>

            <li class="nav-item d-none d-md-block">
                <a href="<?= isset($detailUrl) ? $detailUrl : 'detail-kpi-simulasi' ?>" class="nav-link">Detail KPI</a>
            </li>
        </ul>
        <!--end::Start Navbar Links--> <!--begin::End Navbar Links-->
                
        <ul class="navbar-nav ms-auto"> <!--begin::Navbar Search-->
            <li class="nav-item d-flex align-items-center">
                <a href="export_kpisim_detail.php?id=<?= $id_user ?>" 
                class="btn btn-success btn-sm py-1 px-2">
                    <i class="bi bi-file-earmark-excel"></i> Export
                </a>
            </li>

            <li class="nav-item d-flex align-items-center ms-2">
                <span class="badge bg-success">KPI SIMULASI</span>
            </li>
            <li class="nav-item"> <a class="nav-link" href="#" data-lte-toggle="fullscreen"> <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i> <i data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display: none;"></i> </a> </li> <!--end::Fullscreen Toggle--> <!--begin::User Menu Dropdown-->
            <li class="nav-item dropdown user-menu"> <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown"> <img style="margin-top: -2px;" src="assets/img/profile.png" class="user-image rounded-circle shadow" alt="User Image"> <span class="d-none d-md-inline"><?php echo $_SESSION['username'] ?? $username ?></span> </a>
                <ul style="width: 80px;" class="dropdown-menu dropdown-menu-end"> <!--begin::User Image-->
                    <li class="user-footer">
                        <center> <a href="logout.php" class="btn btn-default btn-flat float-center">Sign out</a></center>
                    </li> <!--end::Menu Footer-->
                </ul>
            </li> <!--end::User Menu Dropdown-->
        </ul> <!--end::End Navbar Links-->        
        
    </div> <!--end::Container-->
</nav> <!--end::Header--> <!--begin::Sidebar-->
