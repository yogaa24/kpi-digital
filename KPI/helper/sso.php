<?php
function portalSsoConfig()
{
    static $config;
    if ($config === null) {
        $config = require __DIR__ . '/sso_config.php';
    }
    return $config;
}

function portalSsoConfigured($config)
{
    return !empty($config['portal_base']) && !empty($config['client_id']) &&
        !empty($config['client_secret']) && !empty($config['callback_url']) &&
        stripos($config['portal_base'], 'https://') === 0 &&
        stripos($config['callback_url'], 'https://') === 0;
}

function portalSsoB64Url($value)
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function startPortalSso()
{
    $config = portalSsoConfig();
    if (!portalSsoConfigured($config)) {
        $_SESSION['sso_error'] = 'SSO belum dikonfigurasi. Hubungi administrator aplikasi.';
        header('Location: index');
        exit;
    }

    try {
        $state = portalSsoB64Url(random_bytes(32));
        $verifier = portalSsoB64Url(random_bytes(64));
    } catch (Exception $e) {
        error_log('KPI SSO: secure random generator unavailable.');
        $_SESSION['sso_error'] = 'SSO tidak dapat dimulai. Silakan coba kembali.';
        header('Location: index');
        exit;
    }

    $challenge = portalSsoB64Url(hash('sha256', $verifier, true));
    $_SESSION['kpi_sso_state'] = $state;
    $_SESSION['kpi_sso_verifier'] = $verifier;
    $_SESSION['kpi_sso_started_at'] = time();

    $query = http_build_query(array(
        'client_id' => $config['client_id'],
        'redirect_uri' => $config['callback_url'],
        'state' => $state,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256'
    ), '', '&', PHP_QUERY_RFC3986);
    header('Location: ' . $config['portal_base'] . '/sso/authorize?' . $query);
    exit;
}

function clearPortalSsoTransaction()
{
    unset($_SESSION['kpi_sso_state'], $_SESSION['kpi_sso_verifier'], $_SESSION['kpi_sso_started_at']);
}

function portalSsoFail($message)
{
    clearPortalSsoTransaction();
    $_SESSION['sso_error'] = $message;
    header('Location: index');
    exit;
}

function exchangePortalSsoCode($config, $code, $verifier)
{
    if (!function_exists('curl_init')) {
        error_log('KPI SSO: PHP cURL extension is unavailable.');
        return false;
    }
    $curl = curl_init($config['portal_base'] . '/api/sso/token');
    curl_setopt_array($curl, array(
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(array(
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'code' => $code,
            'redirect_uri' => $config['callback_url'],
            'code_verifier' => $verifier
        ), '', '&', PHP_QUERY_RFC3986),
        CURLOPT_HTTPHEADER => array('Content-Type: application/x-www-form-urlencoded'),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ));
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $transportError = curl_error($curl);
    curl_close($curl);
    if ($body === false || $status < 200 || $status >= 300) {
        error_log('KPI SSO token request failed; HTTP ' . $status . ($transportError ? ', transport error.' : '.'));
        return false;
    }
    $response = json_decode($body, true);
    return is_array($response) ? $response : false;
}

function findKpiSsoUser(mysqli $conn, $authSource, $subject)
{
    $stmt = mysqli_prepare($conn,
        'SELECT u.id, u.username, u.nama_lngkp, u.bagian, u.jabatan, u.level, u.status, u.status_karyawan, u.user_kpi
         FROM tb_sso_identity s INNER JOIN tb_users u ON u.id = s.local_user_id
         WHERE s.provider = ? AND s.external_sub = ? AND s.local_auth_table = ? LIMIT 1');
    if (!$stmt) return null;
    $provider = 'https://portal.karismaerp.com';
    $localTable = 'tb_users';
    mysqli_stmt_bind_param($stmt, 'sss', $provider, $subject, $localTable);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $user ?: null;
}

function findKpiUserByUsername(mysqli $conn, $username)
{
    $stmt = mysqli_prepare($conn,
        'SELECT id, username, nama_lngkp, bagian, jabatan, level, status, status_karyawan, user_kpi
         FROM tb_users WHERE username = ? LIMIT 1');
    if (!$stmt) return null;
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $user ?: null;
}

function findKpiUsernameById(mysqli $conn, $userId)
{
    $stmt = mysqli_prepare($conn, 'SELECT username FROM tb_users WHERE id = ? LIMIT 1');
    if (!$stmt) return '';
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    $ok = mysqli_stmt_execute($stmt);
    $result = $ok ? mysqli_stmt_get_result($stmt) : false;
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $row ? (string) $row['username'] : '';
}

function saveKpiSsoMapping(mysqli $conn, $userId, $authSource, $subject, $adminAssigned = false)
{
    $tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'tb_sso_identity'");
    if (!$tableCheck || mysqli_num_rows($tableCheck) === 0) {
        error_log('KPI SSO mapping table is missing; apply db/migrate_create_tb_sso_identity.sql.');
        return false;
    }

    $provider = 'https://portal.karismaerp.com';
    $localTable = 'tb_users';
    $check = mysqli_prepare($conn,
        'SELECT id, local_user_id FROM tb_sso_identity WHERE provider = ? AND external_sub = ? AND local_auth_table = ? LIMIT 1');
    if (!$check) {
        error_log('KPI SSO mapping lookup prepare failed; MySQL error ' . mysqli_errno($conn));
        return false;
    }
    mysqli_stmt_bind_param($check, 'sss', $provider, $subject, $localTable);
    if (!mysqli_stmt_execute($check)) {
        error_log('KPI SSO mapping lookup failed; MySQL error ' . mysqli_stmt_errno($check));
        mysqli_stmt_close($check);
        return false;
    }
    $result = mysqli_stmt_get_result($check);
    $existing = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($check);
    if ($existing) {
        if ((int) $existing['local_user_id'] === (int) $userId) return true;
        if (!$adminAssigned) return false;

        // Portal's explicit per-app account assignment takes precedence over
        // an older subject mapping, as specified by the client integration guide.
        $deleteOldUserMapping = mysqli_prepare($conn,
            'DELETE FROM tb_sso_identity WHERE local_user_id = ? AND local_auth_table = ? AND provider = ? AND id <> ?');
        if (!$deleteOldUserMapping) {
            error_log('KPI SSO prior mapping cleanup prepare failed; MySQL error ' . mysqli_errno($conn));
            return false;
        }
        mysqli_stmt_bind_param($deleteOldUserMapping, 'issi', $userId, $localTable, $provider, $existing['id']);
        if (!mysqli_stmt_execute($deleteOldUserMapping)) {
            error_log('KPI SSO prior mapping cleanup failed; MySQL error ' . mysqli_stmt_errno($deleteOldUserMapping));
            mysqli_stmt_close($deleteOldUserMapping);
            return false;
        }
        mysqli_stmt_close($deleteOldUserMapping);

        $reassign = mysqli_prepare($conn,
            'UPDATE tb_sso_identity SET local_user_id = ?, local_username = ?, updated_at = NOW() WHERE id = ?');
        if (!$reassign) {
            error_log('KPI SSO assigned mapping update prepare failed; MySQL error ' . mysqli_errno($conn));
            return false;
        }
        $localUsername = findKpiUsernameById($conn, $userId);
        mysqli_stmt_bind_param($reassign, 'isi', $userId, $localUsername, $existing['id']);
        $reassigned = mysqli_stmt_execute($reassign);
        if (!$reassigned) error_log('KPI SSO assigned mapping update failed; MySQL error ' . mysqli_stmt_errno($reassign));
        mysqli_stmt_close($reassign);
        return $reassigned;
    }

    // If the same KPI account already has an identity for this provider, replace
    // it only after the Portal has authenticated the new subject in this callback.
    $byUser = mysqli_prepare($conn,
        'SELECT id FROM tb_sso_identity WHERE local_user_id = ? AND local_auth_table = ? AND provider = ? LIMIT 1');
    if (!$byUser) {
        error_log('KPI SSO mapping user lookup prepare failed; MySQL error ' . mysqli_errno($conn));
        return false;
    }
    mysqli_stmt_bind_param($byUser, 'iss', $userId, $localTable, $provider);
    if (!mysqli_stmt_execute($byUser)) {
        error_log('KPI SSO mapping user lookup failed; MySQL error ' . mysqli_stmt_errno($byUser));
        mysqli_stmt_close($byUser);
        return false;
    }
    $byUserResult = mysqli_stmt_get_result($byUser);
    $userMapping = $byUserResult ? mysqli_fetch_assoc($byUserResult) : null;
    mysqli_stmt_close($byUser);
    if ($userMapping) {
        $update = mysqli_prepare($conn,
            'UPDATE tb_sso_identity SET external_sub = ?, local_username = ?, updated_at = NOW() WHERE id = ?');
        if (!$update) {
            error_log('KPI SSO mapping update prepare failed; MySQL error ' . mysqli_errno($conn));
            return false;
        }
        $localUsername = findKpiUsernameById($conn, $userId);
        mysqli_stmt_bind_param($update, 'ssi', $subject, $localUsername, $userMapping['id']);
        $updated = mysqli_stmt_execute($update);
        if (!$updated) error_log('KPI SSO mapping update failed; MySQL error ' . mysqli_stmt_errno($update));
        mysqli_stmt_close($update);
        return $updated;
    }

    $insert = mysqli_prepare($conn,
        'INSERT INTO tb_sso_identity (provider, auth_source, external_sub, local_auth_table, local_user_id, local_username, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())');
    if (!$insert) {
        error_log('KPI SSO mapping insert prepare failed; MySQL error ' . mysqli_errno($conn));
        return false;
    }
    $localUsername = findKpiUsernameById($conn, $userId);
    mysqli_stmt_bind_param($insert, 'ssssis', $provider, $authSource, $subject, $localTable, $userId, $localUsername);
    $ok = mysqli_stmt_execute($insert);
    if (!$ok) {
        error_log('KPI SSO mapping insert failed; MySQL error ' . mysqli_stmt_errno($insert));
    }
    mysqli_stmt_close($insert);
    if ($ok) return true;

    // A concurrent callback may have inserted the same mapping after the lookup.
    $retry = mysqli_prepare($conn,
        'SELECT local_user_id FROM tb_sso_identity WHERE provider = ? AND external_sub = ? AND local_auth_table = ? LIMIT 1');
    if (!$retry) return false;
    mysqli_stmt_bind_param($retry, 'sss', $provider, $subject, $localTable);
    $retryOk = mysqli_stmt_execute($retry);
    $retryResult = $retryOk ? mysqli_stmt_get_result($retry) : false;
    $mapped = $retryResult ? mysqli_fetch_assoc($retryResult) : null;
    mysqli_stmt_close($retry);
    return $mapped && (int) $mapped['local_user_id'] === (int) $userId;
}

function finishPortalSso(mysqli $conn)
{
    $expectedState = (string) ($_SESSION['kpi_sso_state'] ?? '');
    $verifier = (string) ($_SESSION['kpi_sso_verifier'] ?? '');
    $startedAt = (int) ($_SESSION['kpi_sso_started_at'] ?? 0);
    $state = (string) ($_GET['state'] ?? '');
    $code = (string) ($_GET['code'] ?? '');
    $portalError = (string) ($_GET['error'] ?? '');
    clearPortalSsoTransaction();

    if ($expectedState === '' || $verifier === '' || !$startedAt || time() - $startedAt > 600 ||
        $state === '' || !hash_equals($expectedState, $state)) {
        portalSsoFail('Permintaan login SSO tidak valid atau kedaluwarsa. Silakan mulai lagi.');
    }
    if ($portalError !== '' || $code === '') {
        portalSsoFail('Login Portal tidak berhasil atau akses KPI belum diberikan.');
    }

    $config = portalSsoConfig();
    if (!portalSsoConfigured($config)) {
        portalSsoFail('SSO belum dikonfigurasi. Hubungi administrator aplikasi.');
    }
    $response = exchangePortalSsoCode($config, $code, $verifier);
    if ($response === false) portalSsoFail('Portal tidak dapat memvalidasi login. Silakan coba lagi.');

    $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
    $userClaims = isset($data['user']) && is_array($data['user']) ? $data['user'] : array();
    if (empty($response['success']) || !isset($data['app_code']) ||
        !hash_equals($config['client_id'], (string) $data['app_code']) ||
        !isset($data['state']) || !hash_equals($expectedState, (string) $data['state'])) {
        error_log('KPI SSO token response failed client or state validation.');
        portalSsoFail('Respons login Portal tidak valid. Silakan coba lagi.');
    }

    $authSource = trim((string) ($userClaims['auth_source'] ?? ''));
    $subject = trim((string) ($userClaims['sub'] ?? ''));
    $portalUsername = trim((string) ($userClaims['username'] ?? ''));
    $assignedUsername = trim((string) ($userClaims['client_account_username'] ?? ''));
    if ($authSource === '' || $subject === '') {
        portalSsoFail('Identitas Portal tidak lengkap. Hubungi administrator.');
    }

    $account = findKpiSsoUser($conn, $authSource, $subject);
    if (!$account && $assignedUsername !== '') {
        $account = findKpiUserByUsername($conn, $assignedUsername);
    }
    // Compatibility for existing Portal accounts: only link on an exact username match
    // to an existing, active KPI account. KPI role and status still come from tb_users.
    if (!$account && $portalUsername !== '') {
        $account = findKpiUserByUsername($conn, $portalUsername);
    }
    if (!$account) {
        portalSsoFail('Akun KPI belum dipetakan atau tidak tersedia. Hubungi administrator.');
    }
    if ((int) ($account['user_kpi'] ?? 0) !== 1) {
        portalSsoFail('Akun Anda belum diberi akses ke aplikasi KPI. Hubungi administrator.');
    }
    if (($account['status_karyawan'] ?? 'AKTIF') === 'NONAKTIF' ||
        (isset($account['status']) && (int) $account['status'] === 0)) {
        portalSsoFail('Akun KPI Anda telah dinonaktifkan. Hubungi Admin HRD.');
    }
    if (!saveKpiSsoMapping($conn, $account['id'], $authSource, $subject, $assignedUsername !== '')) {
        error_log('KPI SSO identity mapping could not be stored.');
        portalSsoFail('Pemetaan akun SSO gagal divalidasi. Hubungi administrator.');
    }

    session_regenerate_id(true);
    $_SESSION['id_user'] = (int) $account['id'];
    $_SESSION['level'] = (int) ($account['level'] ?? 1);
    $_SESSION['username'] = $account['username'];
    $_SESSION['jabatan'] = $account['jabatan'] ?? '';
    $_SESSION['bagian'] = $account['bagian'] ?? '';
    $_SESSION['nama_lngkp'] = $account['nama_lngkp'] ?? '';
    $_SESSION['sso_provider'] = $authSource;
    $_SESSION['sso_subject'] = $subject;
    $_SESSION['login_method'] = 'portal_sso';

    require_once __DIR__ . '/checkAdmin.php';
    $dashboard = getDashboardUrl();
    header('Location: /' . ltrim($dashboard, '/'));
    exit;
}
