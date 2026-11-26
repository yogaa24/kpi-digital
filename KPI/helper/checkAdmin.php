<?php
// File: helper/checkAdmin.php

/**
 * Cek apakah user adalah Admin HRD (level 7)
 */
function isAdminHRD() {
    global $leveel, $username;
    $level = intval($_SESSION['level'] ?? ($leveel ?? 0));
    $user = strtolower($_SESSION['username'] ?? ($username ?? ''));
    return $level == 7 || $user === 'adminhrd';
}

/**
 * Cek apakah user adalah Kadep (level 4)
 */
function isKadepOrHigher() {
    global $leveel;
    $level = intval($_SESSION['level'] ?? ($leveel ?? 0));
    return $level >= 4;
}

/**
 * Cek apakah user adalah Kadep MT atau lebih tinggi (level >= 3)
 */
function isKadepMTOrHigher() {
    global $leveel;
    $level = intval($_SESSION['level'] ?? ($leveel ?? 0));
    return $level >= 4;
}

/**
 * Cek apakah user adalah Kabag atau lebih tinggi (level >= 2)
 */
function isKabagOrHigher() {
    global $leveel;
    $level = intval($_SESSION['level'] ?? ($leveel ?? 0));
    return $level >= 3;
}

function isKoorOrHigher() {
    global $leveel;
    $level = intval($_SESSION['level'] ?? ($leveel ?? 0));
    return $level >= 2;
}

/**
 * Redirect jika bukan Admin HRD
 */
function requireAdminHRD() {
    if (!isAdminHRD()) {
        header("Location: home-kpi-real");
        exit();
    }
}

/**
 * Cek apakah user adalah Direktur / Wadir Utama / ID 1 (Diana Wulandari)
 */
function isDirekturOrHigher() {
    global $leveel, $jabatan, $nama_lngkp;
    $level = intval($_SESSION['level'] ?? ($leveel ?? 0));
    $id = intval($_SESSION['id_user'] ?? 0);
    $user_jabatan = strtolower($_SESSION['jabatan'] ?? ($jabatan ?? ''));
    $user_nama = strtolower($_SESSION['nama_lngkp'] ?? ($nama_lngkp ?? ''));

    // Level 7 adalah Admin HRD, bukan Direktur
    if (isAdminHRD()) {
        return false;
    }

    // Level >= 5 (Direktur/Wadir), atau ID 1, atau jabatan Direktur/Wadir, atau nama Diana Wulandari
    if ($level >= 5 || $id == 1 || strpos($user_jabatan, 'direktur') !== false || strpos($user_jabatan, 'wadir') !== false || strpos($user_nama, 'diana wulandari') !== false) {
        return true;
    }

    return false;
}

/**
 * Alias untuk isDirekturOrHigher
 */
function isDirektur() {
    return isDirekturOrHigher();
}

/**
 * Cek apakah user adalah Direktur Operasional
 */
function isDirekturOperasional() {
    global $jabatan, $bagian, $username, $nama_lngkp;
    $id = intval($_SESSION['id_user'] ?? 0);
    $user_jabatan = strtolower(trim($_SESSION['jabatan'] ?? ($jabatan ?? '')));
    $user_bagian = strtolower(trim($_SESSION['bagian'] ?? ($bagian ?? '')));
    $user_name = strtolower(trim($_SESSION['username'] ?? ($username ?? '')));
    $user_nama = strtolower(trim($_SESSION['nama_lngkp'] ?? ($nama_lngkp ?? '')));

    return (
        $id === 1 ||
        strpos($user_jabatan, 'direktur operasional') !== false ||
        strpos($user_jabatan, 'direkturop') !== false ||
        strpos($user_bagian, 'direktur operasional') !== false ||
        in_array($user_name, ['dirop', 'diana']) ||
        strpos($user_nama, 'direktur operasional') !== false ||
        strpos($user_nama, 'diana wulandari') !== false
    );
}

/**
 * Cek apakah user adalah direktur yang diarahkan ke data-karyawan (direktur1, direktur2, direktur3, dll)
 * Direktur Operasional & Super Sales dikecualikan karena diarahkan ke dashboard-utama
 */
function isDirekturKeDataKaryawan() {
    global $leveel, $jabatan, $bagian, $username;
    $level = intval($_SESSION['level'] ?? ($leveel ?? 0));
    $user_jabatan = strtolower(trim($_SESSION['jabatan'] ?? ($jabatan ?? '')));
    $user_bagian = strtolower(trim($_SESSION['bagian'] ?? ($bagian ?? '')));
    $user_name = strtolower(trim($_SESSION['username'] ?? ($username ?? '')));

    // Admin HRD, Administrator level 99, Super Sales, atau Direktur Operasional bukan target data-karyawan
    if (isAdminHRD() || isDirekturOperasional() || $level == 99 || strpos($user_jabatan, 'super sales') !== false || $user_name === 'supersales') {
        return false;
    }

    // Cek username direktur1, direktur2, direktur3, direktur, dirut
    if (in_array($user_name, ['direktur', 'direktur1', 'direktur2', 'direktur3', 'dirut'])) {
        return true;
    }

    // Cek jabatan/bagian direktur 1, direktur 2, direktur 3, Direktur Utama, atau jabatan Direktur
    if (preg_match('/direktur\s*[123]/i', $user_jabatan) ||
        strpos($user_jabatan, 'direktur utama') !== false ||
        strpos($user_jabatan, 'direkturutama') !== false ||
        strpos($user_jabatan, 'direktur') !== false ||
        strpos($user_bagian, 'direktur') !== false) {
        return true;
    }

    // Level 5/6 (Direktur/Wadir) selain pengecualian di atas
    if ($level == 5 || $level == 6) {
        return true;
    }

    return false;
}

/**
 * Dapatkan URL dashboard utama sesuai role user yang sedang login
 */
function getDashboardUrl() {
    if (isAdminHRD()) {
        return 'dashboard-adminhrd';
    }
    if (isDirekturKeDataKaryawan()) {
        return 'data-karyawan';
    }
    return 'dashboard-utama';
}

/**
 * Cek apakah user berhak melihat data seluruh karyawan (Admin HRD atau Direktur)
 */
function canViewAllEmployees() {
    return isAdminHRD() || isDirekturOrHigher();
}

/**
 * Redirect jika bukan Admin HRD atau Direktur
 */
function requireAdminHRDOrDirektur() {
    if (!canViewAllEmployees()) {
        header("Location: home-kpi-real");
        exit();
    }
}

/**
 * Get user level name
 */
function getUserLevelName($level) {
    switch($level) {
        case 7:
            return "Admin HRD";
        case 6:
            return "Wadir Utama";
        case 5:
            return "Direktur";
        case 4:
            return "Kadep";
        case 3:
            return "Manager";
        case 2:
            return "Koordinator";
        case 1:
            return "Karyawan";
        default:
            return "Unknown";
    }
}
?>
