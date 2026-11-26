<?php
require_once 'helper/checkAdmin.php';
$is_dir_data_karyawan = function_exists('isDirekturKeDataKaryawan') && isDirekturKeDataKaryawan();
$aside_home_url = $is_dir_data_karyawan ? 'data-karyawan' : 'home-kpi-real';
$aside_archive_url = $is_dir_data_karyawan ? 'archive-adminhrd' : 'archive';
$aside_eviden_url = $is_dir_data_karyawan ? 'eviden-adminhrd' : 'eviden';
?>
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="<?= $aside_home_url ?>" class="brand-link">
            <img src="assets/img/logokpi.png" alt="Logo" class="brand-image opacity-100">
            <span class="brand-text fw-light">KPI Digital</span>
        </a>
    </div>
    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">

                <?php if ($is_dir_data_karyawan): ?>
                <li class="nav-item"> <a href="data-karyawan" class="nav-link"> <i class="nav-icon bi bi-speedometer2"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <?php else: ?>
                <li class="nav-item"> <a href="home-kpi-real" class="nav-link"> <i class="nav-icon bi bi-plus-circle"></i>
                        <p>KPI & SS</p>
                    </a>
                </li>
                <?php endif; ?>

                <li class="nav-item"> <a href="<?= $aside_archive_url ?>" class="nav-link"> <i class="nav-icon bi bi-archive"></i>
                        <p>Archive</p>
                    </a>
                </li>
                <li class="nav-item"> <a href="sop" class="nav-link"> <i class="nav-icon bi bi-journal-bookmark"></i>
                        <p>SOP</p>
                    </a>
                </li>
                <li class="nav-item"> <a href="<?= $aside_eviden_url ?>" class="nav-link"> <i class="nav-icon bi bi-box2"></i>
                        <p>Eviden</p>
                    </a>
                </li>

            </ul>
        </nav>
    </div>
</aside>