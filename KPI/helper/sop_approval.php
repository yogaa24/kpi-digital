    <?php
    /** Database helpers for SOP acknowledgement and approval tracking. */
    function sopEnsureApprovalSchema($conn) {
        // Some local installs were created without importing the tb_sop section of db_kpi.sql.
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS tb_sop (
            id_sop INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nama_sop VARCHAR(255) NOT NULL,
            kode_sop VARCHAR(50) NOT NULL,
            tipe_sop VARCHAR(100) NOT NULL DEFAULT '',
            namafile_sop VARCHAR(255) NOT NULL,
            is_karisma INT NOT NULL DEFAULT 0,
            is_prioritas INT NOT NULL DEFAULT 0,
            created_by INT DEFAULT NULL,
            UNIQUE KEY unique_sop_code (kode_sop)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $createdByColumn = mysqli_query($conn, "SHOW COLUMNS FROM tb_sop LIKE 'created_by'");
        if ($createdByColumn && mysqli_num_rows($createdByColumn) === 0) {
            mysqli_query($conn, "ALTER TABLE tb_sop ADD COLUMN created_by INT DEFAULT NULL");
        }
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS tb_sop_approval_scope (
            id_sop INT NOT NULL,
            scope_type ENUM('department','all') NOT NULL DEFAULT 'department',
            department VARCHAR(100) NOT NULL DEFAULT '',
            PRIMARY KEY (id_sop, scope_type, department),
            KEY idx_sop_scope_type (scope_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS tb_sop_approval (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            id_sop INT NOT NULL,
            id_user INT NOT NULL,
            read_at DATETIME NOT NULL,
            approved_at DATETIME NOT NULL,
            UNIQUE KEY unique_sop_approval (id_sop, id_user),
            KEY idx_sop_approval_user (id_user)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    function sopGetDepartments($conn) {
        $departments = [];
        $result = mysqli_query($conn, "SELECT DISTINCT TRIM(departement) AS department FROM tb_users WHERE departement IS NOT NULL AND TRIM(departement) <> '' AND UPPER(TRIM(COALESCE(status_karyawan, 'AKTIF'))) = 'AKTIF' AND (status IS NULL OR status = 1) ORDER BY department");
        if ($result) while ($row = mysqli_fetch_assoc($result)) $departments[] = $row['department'];
        return $departments;
    }

    function sopGetUserApprovalState($conn, $id_sop, $id_user) {
        $stmt = mysqli_prepare($conn, "SELECT read_at, approved_at FROM tb_sop_approval WHERE id_sop=? AND id_user=? LIMIT 1");
        if (!$stmt) return null;
        mysqli_stmt_bind_param($stmt, 'ii', $id_sop, $id_user);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $state = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
        return $state ?: null;
    }

    function sopUserIsInScope($conn, $id_sop, $department) {
        $stmt = mysqli_prepare($conn, "SELECT scope_type, department FROM tb_sop_approval_scope WHERE id_sop=?");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, 'i', $id_sop);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $hasScope = false; $included = false;
        while ($result && ($row = mysqli_fetch_assoc($result))) {
            $hasScope = true;
            if ($row['scope_type'] === 'all' || ($row['department'] !== null && strcasecmp(trim($row['department']), trim((string)$department)) === 0)) $included = true;
        }
        mysqli_stmt_close($stmt);
        if (!$hasScope) {
            $legacyDepartment = getSopDepartmentForLegacy($conn, $id_sop);
            if (strcasecmp(trim((string)$department), trim((string)$legacyDepartment)) !== 0) return false;
            $users = mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_users WHERE LOWER(TRIM(departement))=LOWER(TRIM('" . mysqli_real_escape_string($conn, (string)$department) . "')) AND UPPER(TRIM(COALESCE(status_karyawan, 'AKTIF'))) = 'AKTIF' AND (status IS NULL OR status = 1)");
            $total = $users ? (int)(mysqli_fetch_assoc($users)['total'] ?? 0) : 0;
            $approval = mysqli_query($conn, "SELECT COUNT(DISTINCT id_user) AS approved FROM tb_sop_approval WHERE id_sop=" . (int)$id_sop);
            $approved = $approval ? (int)(mysqli_fetch_assoc($approval)['approved'] ?? 0) : 0;
            return $approved < $total;
        }
        return $included;
    }

    function sopGetUserSopList($conn, $id_user, $department) {
        $departmentSafe = mysqli_real_escape_string($conn, trim((string)$department));
        $id_user = (int)$id_user;
        return mysqli_query($conn, "SELECT s.*, a.approved_at AS user_approved_at
            FROM tb_sop s
            LEFT JOIN tb_sop_approval a ON a.id_sop=s.id_sop AND a.id_user=$id_user
            INNER JOIN tb_users current_user ON current_user.id=$id_user
            WHERE UPPER(TRIM(COALESCE(current_user.status_karyawan, 'AKTIF'))) = 'AKTIF' AND (current_user.status IS NULL OR current_user.status = 1) AND (EXISTS (
                SELECT 1 FROM tb_sop_approval_scope sc WHERE sc.id_sop=s.id_sop
                AND (sc.scope_type='all' OR (sc.scope_type='department' AND LOWER(TRIM(sc.department))=LOWER('$departmentSafe')))
            ) OR (
                NOT EXISTS (SELECT 1 FROM tb_sop_approval_scope sc0 WHERE sc0.id_sop=s.id_sop)
                AND LOWER(TRIM(s.tipe_sop))=LOWER('$departmentSafe')
            ))
            ORDER BY s.id_sop DESC");
    }

    function getSopDepartmentForLegacy($conn, $id_sop) {
        $id_sop = (int)$id_sop;
        $result = mysqli_query($conn, "SELECT tipe_sop FROM tb_sop WHERE id_sop=$id_sop LIMIT 1");
        $row = $result ? mysqli_fetch_assoc($result) : null;
        return $row['tipe_sop'] ?? '';
    }

    function sopGetApprovalSummary($conn, $id_sop) {
        $id_sop = (int)$id_sop;
        $scopeResult = mysqli_query($conn, "SELECT scope_type, department FROM tb_sop_approval_scope WHERE id_sop=$id_sop");
        $departments = []; $all = false; $hasScope = false;
        if ($scopeResult) while ($scope = mysqli_fetch_assoc($scopeResult)) {
            $hasScope = true;
            if ($scope['scope_type'] === 'all') $all = true;
            elseif ($scope['department'] !== null) $departments[] = $scope['department'];
        }
        if (!$hasScope) $departments[] = getSopDepartmentForLegacy($conn, $id_sop);
        $where = $all ? '1=1' : (count($departments) ? "u.departement IN ('" . implode("','", array_map(function($d) use ($conn) { return mysqli_real_escape_string($conn, $d); }, $departments)) . "')" : '1=0');
        $result = mysqli_query($conn, "SELECT COUNT(DISTINCT u.id) AS total, COUNT(DISTINCT a.id_user) AS approved FROM tb_users u LEFT JOIN tb_sop_approval a ON a.id_sop=$id_sop AND a.id_user=u.id WHERE $where AND UPPER(TRIM(COALESCE(u.status_karyawan, 'AKTIF'))) = 'AKTIF' AND (u.status IS NULL OR u.status = 1)");
        $counts = $result ? mysqli_fetch_assoc($result) : ['total'=>0, 'approved'=>0];
        return ['total'=>(int)$counts['total'], 'approved'=>(int)$counts['approved'], 'departments'=>$all ? ['Semua departemen'] : $departments];
    }

    function sopGetApprovalPeople($conn, $id_sop) {
        $id_sop = (int)$id_sop;
        $scope = sopGetApprovalSummary($conn, $id_sop);
        $allDepartments = in_array('Semua departemen', $scope['departments'], true);
        if ($allDepartments) {
            $audienceWhere = '1=1';
        } elseif (count($scope['departments'])) {
            $escaped = array_map(function($department) use ($conn) {
                return "'" . mysqli_real_escape_string($conn, $department) . "'";
            }, $scope['departments']);
            $audienceWhere = 'u.departement IN (' . implode(',', $escaped) . ')';
        } else {
            $audienceWhere = '1=0';
        }
        $sql = "SELECT u.id, u.nama_lngkp, u.username, u.departement, a.approved_at
            FROM tb_users u
            LEFT JOIN tb_sop_approval a ON a.id_sop=$id_sop AND a.id_user=u.id
            WHERE $audienceWhere AND UPPER(TRIM(COALESCE(u.status_karyawan, 'AKTIF'))) = 'AKTIF' AND (u.status IS NULL OR u.status = 1)
            ORDER BY (a.id_user IS NULL) DESC, u.departement ASC, u.nama_lngkp ASC";
        return mysqli_query($conn, $sql);
    }
