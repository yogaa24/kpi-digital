<?php
session_start();
require 'helper/config.php';
require 'helper/auth.php';

if (isset($_GET['sso'])) {
    require 'helper/sso.php';
    if ($_GET['sso'] === 'start') {
        startPortalSso();
    } elseif ($_GET['sso'] === 'callback') {
        finishPortalSso($conn);
    }
    exit();
}

$ssoError = $_SESSION['sso_error'] ?? '';
unset($_SESSION['sso_error']);

if (isset($_SESSION['id_user'])) {
    // Redirect berdasarkan role
    require 'helper/getUser.php';
    require_once 'helper/checkAdmin.php';
    
    header("Location: " . getDashboardUrl());
    exit();
}
 
if (isset($_POST['submit'])) {
    $username = mysqli_real_escape_string($conn, $_POST["username"]);
    $password = $_POST["password"];
    $sql = "SELECT id, username, nama_lngkp, bagian, jabatan, password, level, status, status_karyawan, user_kpi FROM tb_users WHERE username = '$username' LIMIT 1";
    $result = mysqli_query($conn, $sql);
 
    if ($result && $result->num_rows > 0) {
        $row = mysqli_fetch_assoc($result);
        if (verifyUserPassword($password, $row['password'])) {
            if ((int)($row['user_kpi'] ?? 0) !== 1) {
                echo "<script>alert('Akun Anda belum diberi akses ke aplikasi KPI. Silakan hubungi administrator.'); window.location.href='index';</script>";
                exit();
            }
            if (($row['status_karyawan'] ?? 'AKTIF') === 'NONAKTIF' || (isset($row['status']) && $row['status'] == 0)) {
                echo "<script>alert('Akun Anda telah dinonaktifkan. Silakan hubungi Admin HRD.'); window.location.href='index';</script>";
                exit();
            }

            $_SESSION['id_user'] = $row['id'];
            $_SESSION['level'] = $row['level'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['jabatan'] = $row['jabatan'] ?? '';
            $_SESSION['bagian'] = $row['bagian'] ?? '';
            $_SESSION['nama_lngkp'] = $row['nama_lngkp'] ?? '';

            if (!isUserPasswordHash($row['password'])) {
                $hashedPassword = mysqli_real_escape_string($conn, hashUserPassword($password));
                mysqli_query($conn, "UPDATE tb_users SET password = '$hashedPassword' WHERE id = '{$row['id']}'");
            }
            
            // Redirect berdasarkan level / role
            require_once 'helper/checkAdmin.php';
            $leveel = $row['level'];
            $jabatan = $row['jabatan'] ?? '';
            $bagian = $row['bagian'] ?? '';
            $nama_lngkp = $row['nama_lngkp'] ?? '';
            $username = $row['username'];

            header("Location: " . getDashboardUrl());
            exit();
        }
    }

    echo "<script>alert('Email atau password Anda salah. Silakan coba lagi!')</script>";
}
?>
 
<!DOCTYPE html>
<html>
<head>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="assets/style.css">
    <title>KPI Digital | Login</title>
</head>
<body>
    <div class="container">
        <form action="" method="POST" class="login-username">
            <p class="login-text" style="font-size: 2rem; font-weight: 800; margin-bottom:15px; margin-top: -15px;">Login</p>
            <?php if ($ssoError !== ''): ?>
                <div class="input-group" style="margin-bottom:12px;color:#b02a37;text-align:center;">
                    <?= htmlspecialchars($ssoError, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <div class="input-group">
                <input type="username" placeholder="username" name="username" required>
            </div>
            <div class="input-group">
                <input type="password" placeholder="Password" name="password" required>
            </div>
            <div class="input-group" style=" margin-top: 15px;">
                <button name="submit" class="btn">Login</button>
            </div>
            <!-- <p class="login-register-text"><a href="register">Register?, </a> Hubungi IT</p> -->
        </form>
    </div>
</body>
</html>
