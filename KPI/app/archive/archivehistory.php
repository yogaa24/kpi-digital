<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: index');
    exit();
}

require 'helper/config.php';
require 'helper/getUser.php';

$id_user = (int) $_SESSION['id_user'];
$bulan = isset($_GET['bulan']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['bulan'])
    ? $_GET['bulan']
    : '';
$bulan_sql = mysqli_real_escape_string($conn, $bulan);
$summary_result = $bulan !== ''
    ? mysqli_query($conn, "SELECT * FROM tb_kpi_history WHERE id_user = $id_user AND bulan = '$bulan_sql' AND is_summary = 1 LIMIT 1")
    : false;
$summary = $summary_result ? mysqli_fetch_assoc($summary_result) : null;
$details_result = $summary
    ? mysqli_query($conn, "SELECT poin_what, poin_how, bobot_what, bobot_how, total_what_raw, total_how_raw, nilai_what, nilai_how
                           FROM tb_kpi_history WHERE id_user = $id_user AND bulan = '$bulan_sql' AND is_summary = 0 ORDER BY id")
    : false;
$period = $bulan !== '' ? DateTime::createFromFormat('!Y-m', $bulan) : false;
?>
<!DOCTYPE html>
<html lang="id">
<?php include('pages/part/p_header.php'); ?>
<body class="layout-fixed sidebar-expand-lg sidebar-mini sidebar-collapse bg-body-tertiary">
    <div class="app-wrapper">
        <?php include('pages/part/p_aside.php'); ?>
        <main class="app-main">
            <div class="app-content py-3">
                <div class="container-fluid">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="mb-0">Detail Riwayat KPI <?= $period ? htmlspecialchars($period->format('F Y')) : '' ?></h4>
                        <a class="btn btn-outline-secondary btn-sm" href="archive<?= $period ? '?tahun=' . $period->format('Y') : '' ?>">Kembali ke Archive</a>
                    </div>
                    <?php if (!$summary) { ?>
                        <div class="alert alert-warning">Riwayat KPI untuk periode tersebut tidak ditemukan.</div>
                    <?php } else { ?>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Nilai KPI</div><strong class="fs-4"><?= number_format((float)$summary['total_kpi_real'], 2) ?></strong></div></div></div>
                            <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Target KPI</div><strong class="fs-4"><?= number_format((float)$summary['total_kpi_target'], 2) ?></strong></div></div></div>
                            <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Nilai What / How</div><strong><?= number_format((float)$summary['nilai_what'], 2) ?> / <?= number_format((float)$summary['nilai_how'], 2) ?></strong></div></div></div>
                        </div>
                        <div class="table-responsive"><table class="table table-bordered table-striped">
                            <thead class="table-dark"><tr><th>Poin What</th><th>Poin How</th><th>Bobot What</th><th>Bobot How</th><th>Nilai What</th><th>Nilai How</th></tr></thead>
                            <tbody>
                                <?php if ($details_result && mysqli_num_rows($details_result) > 0) { while ($detail = mysqli_fetch_assoc($details_result)) { ?>
                                <tr>
                                    <td><?= nl2br(htmlspecialchars($detail['poin_what'] ?? '-')) ?><br><small class="text-muted">Total: <?= number_format((float)$detail['total_what_raw'], 2) ?></small></td>
                                    <td><?= nl2br(htmlspecialchars($detail['poin_how'] ?? '-')) ?><br><small class="text-muted">Total: <?= number_format((float)$detail['total_how_raw'], 2) ?></small></td>
                                    <td><?= number_format((float)$detail['bobot_what'], 2) ?>%</td>
                                    <td><?= number_format((float)$detail['bobot_how'], 2) ?>%</td>
                                    <td><?= number_format((float)$detail['nilai_what'], 2) ?></td>
                                    <td><?= number_format((float)$detail['nilai_how'], 2) ?></td>
                                </tr>
                                <?php } } else { ?><tr><td colspan="6" class="text-center text-muted">Tidak ada rincian poin KPI.</td></tr><?php } ?>
                            </tbody>
                        </table></div>
                    <?php } ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
