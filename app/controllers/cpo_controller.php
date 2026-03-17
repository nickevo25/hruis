<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

session_start();
if (!isset($_SESSION['emp_id'])) {
    header("Location: hris.php");
    exit();
}

$action = $_GET['action'] ?? '';

function json_out(array $arr, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr);
    exit;
}

function table_exists(mysqli $conn, string $tableName): bool {
    $tableName = trim($tableName);
    if ($tableName === '') return false;
    $dbRes = $conn->query("SELECT DATABASE() AS dbname");
    $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
    $dbName = $dbRow['dbname'] ?? '';
    if ($dbName === '') return false;
    $sql = "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=? LIMIT 1";
    $st = $conn->prepare($sql);
    $st->bind_param('ss', $dbName, $tableName);
    $st->execute();
    $rs = $st->get_result();
    return (bool)$rs->fetch_row();
}

function column_exists(mysqli $conn, string $table, string $col): bool {
    $dbRes = $conn->query("SELECT DATABASE() AS dbname");
    $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
    $dbName = $dbRow['dbname'] ?? '';
    if ($dbName === '') return false;
    $sql = "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1";
    $st = $conn->prepare($sql);
    $st->bind_param('sss', $dbName, $table, $col);
    $st->execute();
    $rs = $st->get_result();
    return (bool)$rs->fetch_row();
}


/**
 * Ensure CPO filing tables exist (used by cpo_form.php action=save).
 * This is additive and won't affect existing schemas.
 */
function ensure_cpo_tables(mysqli $conn): void {
    if (!table_exists($conn, 'cpo_headers')) {
        $conn->query("
            CREATE TABLE IF NOT EXISTS cpo_headers (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cpo_no VARCHAR(50) NOT NULL,
                travel_date_from DATE NOT NULL,
                travel_date_to DATE NOT NULL,
                remarks TEXT NULL,
                office_id INT NULL,
                department VARCHAR(150) NULL,
                created_by INT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
    if (!table_exists($conn, 'cpo_recipients')) {
        $conn->query("
            CREATE TABLE IF NOT EXISTS cpo_recipients (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cpo_id INT NOT NULL,
                emp_id INT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_cpo_id (cpo_id),
                KEY idx_emp_id (emp_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
}

/**
 * Save CPO filing payload coming from cpo_form.php.
 */
function handle_cpo_save(mysqli $conn, array $payload): void {
    $office_id = isset($payload['office_id']) && $payload['office_id'] !== '' ? (int)$payload['office_id'] : null;
    $department = trim((string)($payload['department'] ?? ''));
    if ($department === '') $department = null;

    $cpo_no = trim((string)($payload['cpo_no'] ?? ''));
    $dateFromRaw = trim((string)($payload['travel_date_from'] ?? ''));
    $dateToRaw   = trim((string)($payload['travel_date_to'] ?? ''));
    $remarks = trim((string)($payload['remarks'] ?? ''));
    $emp_ids = $payload['emp_ids'] ?? [];

    if ($cpo_no === '' || $dateFromRaw === '' || $dateToRaw === '' || !is_array($emp_ids) || count($emp_ids) === 0) {
        json_out(['ok'=>false,'message'=>'Invalid CPO parameters.'], 200);
    }

    // Accept either YYYY-MM-DD or M/D/YYYY formats from the form's input[type=date] or custom inputs.
    $df = date_create($dateFromRaw);
    $dt = date_create($dateToRaw);
    if (!$df || !$dt) {
        json_out(['ok'=>false,'message'=>'Invalid travel date.'], 200);
    }
    $dateFrom = $df->format('Y-m-d');
    $dateTo   = $dt->format('Y-m-d');

    ensure_cpo_tables($conn);

    $created_by = isset($_SESSION['emp_id']) ? (int)$_SESSION['emp_id'] : null;

    $conn->begin_transaction();
    try {
        $st = $conn->prepare("INSERT INTO cpo_headers (cpo_no, travel_date_from, travel_date_to, remarks, office_id, department, created_by) VALUES (?,?,?,?,?,?,?)");
        $st->bind_param('ssssisi', $cpo_no, $dateFrom, $dateTo, $remarks, $office_id, $department, $created_by);
        $st->execute();
        $cpo_id = (int)$conn->insert_id;

        // Insert recipients (dedupe)
        $seen = [];
        $stR = $conn->prepare("INSERT INTO cpo_recipients (cpo_id, emp_id) VALUES (?,?)");
        foreach ($emp_ids as $eid) {
            $eid = (int)$eid;
            if ($eid <= 0) continue;
            if (isset($seen[$eid])) continue;
            $seen[$eid] = true;
            $stR->bind_param('ii', $cpo_id, $eid);
            $stR->execute();
        }

        $conn->commit();
        json_out(['ok'=>true,'data'=>['cpo_id'=>$cpo_id]], 200);
    } catch (Throwable $e) {
        $conn->rollback();
        json_out(['ok'=>false,'message'=>'Save failed: '.$e->getMessage()], 200);
    }
}


/**
 * CPO employee/office endpoints used by cpo_form.php
 * - action=pro8_offices (kept name for backward compatibility, now returns ALL offices)
 * - action=employees_by_office
 * - action=employees_by_department
 */
if ($action === 'pro8_offices') {
    // NOTE: Despite the action name, this returns ALL offices so CPO can select from any office.
    $rows = [];
    if (table_exists($conn, 'offices')) {
        $sql = "SELECT office_id, office_name FROM offices ORDER BY office_name ASC";
        $rs = $conn->query($sql);
        if ($rs) {
            while ($r = $rs->fetch_assoc()) $rows[] = $r;
        }
    }
    json_out(['ok'=>true,'data'=>['rows'=>$rows]]);
}

if ($action === 'employees_by_office') {
    $office_id = (int)($_GET['office_id'] ?? 0);

    // Fetch employees for the selected office; if office_id is 0, fetch ALL employees.
    $where = "WHERE 1=1";
    $types = '';
    $params = [];

    if ($office_id > 0) {
        $where .= " AND om.office_id = ?";
        $types .= "i";
        $params[] = $office_id;
    }

    // Prefer the same listing source used by 201.php (masterlist)
    $sql = "
        SELECT
            om.id AS emp_id,
            om.id_no,
            CONCAT(om.last_name, ', ', om.first_name, ' ', IFNULL(om.middle_name,''), ' ', IFNULL(om.suffix,'')) AS name,
            IFNULL(o.office_name,'') AS office_name
        FROM ob_masterlist om
        LEFT JOIN offices o ON o.office_id = om.office_id
        {$where}
        ORDER BY o.office_name ASC, om.last_name ASC, om.first_name ASC
    ";
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $rs = $st->get_result();
    $rows = [];
    while ($r = $rs->fetch_assoc()) $rows[] = $r;

    json_out(['ok'=>true,'data'=>['rows'=>$rows]]);
}

if ($action === 'employees_by_department') {
    $dept = trim((string)($_GET['department'] ?? ''));

    // If no dept provided, return ALL employees.
    $where = "WHERE 1=1";
    $types = '';
    $params = [];

    // Try to filter based on a department-like column if it exists in ob_masterlist.
    $deptCol = '';
    foreach (['department', 'dept', 'division', 'unit', 'section'] as $cand) {
        if (column_exists($conn, 'ob_masterlist', $cand)) { $deptCol = $cand; break; }
    }

    if ($dept !== '') {
        if ($deptCol !== '') {
            $where .= " AND om.`{$deptCol}` = ?";
            $types .= "s";
            $params[] = $dept;
        } else {
            // Fallback: infer by office_name patterns (covers common HRUIS office naming)
            if (strcasecmp($dept, 'FOD/LHIOS') === 0) {
                $where .= " AND (o.office_name LIKE 'FOD%' OR o.office_name LIKE '%FOD%' OR o.office_name LIKE 'LHIO%' OR o.office_name LIKE '%LHIO%')";
            } else {
                $where .= " AND (o.office_name LIKE ? OR o.office_name LIKE ?)";
                $types .= "ss";
                $params[] = "{$dept}%";
                $params[] = "%{$dept}%";
            }
        }
    }

    $sql = "
        SELECT
            om.id AS emp_id,
            om.id_no,
            CONCAT(om.last_name, ', ', om.first_name, ' ', IFNULL(om.middle_name,''), ' ', IFNULL(om.suffix,'')) AS name,
            IFNULL(o.office_name,'') AS office_name
        FROM ob_masterlist om
        LEFT JOIN offices o ON o.office_id = om.office_id
        {$where}
        ORDER BY o.office_name ASC, om.last_name ASC, om.first_name ASC
    ";
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $rs = $st->get_result();
    $rows = [];
    while ($r = $rs->fetch_assoc()) $rows[] = $r;

    json_out(['ok'=>true,'data'=>['rows'=>$rows]]);
}


function ensure_mratu_line_columns(mysqli $conn): void {
    if (!table_exists($conn, 'mratu_lines')) {
        throw new Exception('Table mratu_lines not found.');
    }

    $adds = [];
    if (!column_exists($conn, 'mratu_lines', 'cpo_no')) {
        $adds[] = "ADD COLUMN cpo_no VARCHAR(120) NULL";
    }
    if (!column_exists($conn, 'mratu_lines', 'cpo_input_date')) {
        $adds[] = "ADD COLUMN cpo_input_date DATE NULL";
    }
    if (!column_exists($conn, 'mratu_lines', 'remarks_tardy')) {
        $adds[] = "ADD COLUMN remarks_tardy VARCHAR(255) NULL";
    }
    if (!column_exists($conn, 'mratu_lines', 'remarks_undertime')) {
        $adds[] = "ADD COLUMN remarks_undertime VARCHAR(255) NULL";
    }
    if (!column_exists($conn, 'mratu_lines', 'remarks_cpo')) {
        $adds[] = "ADD COLUMN remarks_cpo VARCHAR(255) NULL";
    }

    if (!count($adds)) return;

    $sql = "ALTER TABLE mratu_lines " . implode(', ', $adds);
    if (!$conn->query($sql)) {
        throw new Exception('Failed updating mratu_lines schema: ' . $conn->error);
    }
}

function normalize_cpo(string $raw, int $year): string {
    $raw = strtoupper(trim($raw));
    if ($raw === '') return '';

    // remove spaces
    $raw = preg_replace('/\s+/', '', $raw);

    // CPO-YYYY-NNNN -> normalize + pad number
    if (preg_match('/^CPO-(\d{4})-(\d{1,6})$/', $raw, $m)) {
        $yy = (int)$m[1];
        $numRaw = $m[2];
        $num = preg_replace('/\D/', '', $numRaw);
        if ($num === '') return '';
        $num = str_pad($num, 4, '0', STR_PAD_LEFT);
        return 'CPO-' . $yy . '-' . $num;
    }

    // YYYY-NNNN -> normalize + pad number
    if (preg_match('/^(\d{4})-(\d{1,6})$/', $raw, $m)) {
        $yy = (int)$m[1];
        $numRaw = $m[2];
        $num = preg_replace('/\D/', '', $numRaw);
        if ($num === '') return '';
        $num = str_pad($num, 4, '0', STR_PAD_LEFT);
        return 'CPO-' . $yy . '-' . $num;
    }

    // user can type just numbers: 11 -> CPO-<headerYear>-0011
    if (preg_match('/^\d{1,6}$/', $raw)) {
        $num = str_pad($raw, 4, '0', STR_PAD_LEFT);
        return 'CPO-' . $year . '-' . $num;
    }

    return $raw;
}

try {

    if ($action === 'employees') {
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 50);
        if ($page < 1) $page = 1;
        if ($limit < 1) $limit = 50;
        if ($limit > 200) $limit = 200;

        $search = trim((string)($_GET['search'] ?? ''));
        $emp_status = trim((string)($_GET['emp_status'] ?? ''));

        $where = "WHERE 1=1";
        $params = [];
        $types = '';

        if ($search !== '') {
            $where .= " AND (om.id_no LIKE ? OR om.first_name LIKE ? OR om.last_name LIKE ? OR om.Position LIKE ?)";
            $like = "%{$search}%";
            $types .= 'ssss';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($emp_status !== '') {
            $where .= " AND om.emp_status = ?";
            $types .= 's';
            $params[] = $emp_status;
        }

        $sqlCount = "SELECT COUNT(*) AS cnt FROM ob_masterlist om {$where}";
        $stC = $conn->prepare($sqlCount);
        if ($types !== '') $stC->bind_param($types, ...$params);
        $stC->execute();
        $total = (int)($stC->get_result()->fetch_assoc()['cnt'] ?? 0);
        $totalPages = (int)ceil(max(1, $total) / $limit);

        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $limit;

        $sql = "
            SELECT
                om.id AS emp_id,
                om.id_no,
                CONCAT(om.last_name, ', ', om.first_name, ' ', IFNULL(om.middle_name,''), ' ', IFNULL(om.suffix,'')) AS name,
                om.Position AS position,
                IFNULL(o.office_name,'') AS office_name,
                om.emp_status,
                om.status
            FROM ob_masterlist om
            LEFT JOIN offices o ON o.office_id = om.office_id
            {$where}
            ORDER BY om.last_name ASC, om.first_name ASC
            LIMIT {$limit} OFFSET {$offset}
        ";

        $st = $conn->prepare($sql);
        if ($types !== '') $st->bind_param($types, ...$params);
        $st->execute();
        $rs = $st->get_result();

        $rows = [];
        while ($r = $rs->fetch_assoc()) $rows[] = $r;

        json_out([
            'ok' => true,
            'data' => [
                'rows' => $rows,
                'total' => $total,
                'totalPages' => $totalPages,
                'page' => $page,
                'limit' => $limit,
            ]
        ]);
    }

    if ($action === 'info') {
        $emp_id = (int)($_GET['emp_id'] ?? 0);
        $month = (int)($_GET['month'] ?? 0);
        $year  = (int)($_GET['year'] ?? 0);
        if ($emp_id <= 0 || $month < 1 || $month > 12 || $year <= 0) {
            json_out(['ok'=>false,'message'=>'Invalid parameters.'], 400);
        }

        // Ensure new columns exist so SELECT * won't be missing expected keys later
        try { ensure_mratu_line_columns($conn); } catch(Throwable $e) { /* ignore in info */ }

        $sqlEmp = "
            SELECT
                om.id AS emp_id,
                om.id_no,
                CONCAT(om.last_name, ', ', om.first_name, ' ', IFNULL(om.middle_name,''), ' ', IFNULL(om.suffix,'')) AS name,
                om.Position AS position,
                IFNULL(o.office_name,'') AS office_name
            FROM ob_masterlist om
            LEFT JOIN offices o ON o.office_id = om.office_id
            WHERE om.id = ?
            LIMIT 1
        ";
        $stE = $conn->prepare($sqlEmp);
        $stE->bind_param('i', $emp_id);
        $stE->execute();
        $emp = $stE->get_result()->fetch_assoc();
        if (!$emp) json_out(['ok'=>false,'message'=>'Employee not found.'], 404);

        $header_id = 0;
        $stH = $conn->prepare("SELECT id FROM mratu_headers WHERE emp_id=? AND month=? AND year=? LIMIT 1");
        $stH->bind_param('iii', $emp_id, $month, $year);
        $stH->execute();
        $h = $stH->get_result()->fetch_assoc();
        if ($h) $header_id = (int)$h['id'];

        $lines = [];
        if ($header_id > 0) {
            $rsL = $conn->query("SELECT * FROM mratu_lines WHERE header_id=".(int)$header_id);
            while ($r = $rsL->fetch_assoc()) {
                $day = (int)($r['day'] ?? 0);
                if ($day < 0) $day = 0;
                $lines[$day] = $r;
            }
        }

        json_out([
            'ok'=>true,
            'data'=>[
                'employee'=>$emp,
                'header_id'=>$header_id,
                'lines'=>$lines,
            ]
        ]);
    }

    if ($action === 'save') {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            json_out(['ok'=>false,'message'=>'Invalid JSON payload.'], 200);
        }

        // If this is a CPO filing payload (from cpo_form.php), handle it here and exit.
        if (isset($payload['cpo_no']) || isset($payload['emp_ids']) || isset($payload['travel_date_from']) || isset($payload['travel_date_to'])) {
            handle_cpo_save($conn, $payload);
        }

        $emp_id = (int)($payload['emp_id'] ?? 0);
        $month  = (int)($payload['month'] ?? 0);
        $year   = (int)($payload['year'] ?? 0);
        $monthlyRemarks = trim((string)($payload['remarks'] ?? ''));
        $linesIn = $payload['lines'] ?? [];

        if ($emp_id <= 0 || $month < 1 || $month > 12 || $year <= 0) {
            json_out(['ok'=>false,'message'=>'Invalid parameters.'], 400);
        }

        ensure_mratu_line_columns($conn);

        $conn->begin_transaction();

        // header
        $header_id = 0;
        $stH = $conn->prepare("SELECT id FROM mratu_headers WHERE emp_id=? AND month=? AND year=? LIMIT 1");
        $stH->bind_param('iii', $emp_id, $month, $year);
        $stH->execute();
        $hdr = $stH->get_result()->fetch_assoc();
        if ($hdr) {
            $header_id = (int)$hdr['id'];
        } else {
            $stIns = $conn->prepare("INSERT INTO mratu_headers (emp_id, month, year, created_at) VALUES (?,?,?, NOW())");
            $stIns->bind_param('iii', $emp_id, $month, $year);
            $stIns->execute();
            $header_id = (int)$conn->insert_id;
        }

        // monthly remarks at day=0 (compat)
        $stChk0 = $conn->prepare("SELECT id FROM mratu_lines WHERE header_id=? AND day=0 LIMIT 1");
        $stChk0->bind_param('i', $header_id);
        $stChk0->execute();
        $row0 = $stChk0->get_result()->fetch_assoc();
        if ($row0) {
            $lid = (int)$row0['id'];
            $stUp0 = $conn->prepare("UPDATE mratu_lines SET remarks=? WHERE id=?");
            $stUp0->bind_param('si', $monthlyRemarks, $lid);
            $stUp0->execute();
        } else if ($monthlyRemarks !== '') {
            $day0 = 0;
            $stIn0 = $conn->prepare("INSERT INTO mratu_lines (header_id, day, remarks) VALUES (?,?,?)");
            $stIn0->bind_param('iis', $header_id, $day0, $monthlyRemarks);
            $stIn0->execute();
        }

        $stExists = $conn->prepare("SELECT id, cpo_no, cpo_input_date FROM mratu_lines WHERE header_id=? AND day=? LIMIT 1");

        $stUpd = $conn->prepare("UPDATE mratu_lines
            SET tardy_h=?, tardy_m=?, tardy_dates=?,
                undertime_h=?, undertime_m=?, undertime_dates=?,
                cpo_no=?, cpo_input_date=?, remarks_tardy=?, remarks_undertime=?, remarks_cpo=?
            WHERE id=?");

        $stInsL = $conn->prepare("INSERT INTO mratu_lines
            (header_id, day, tardy_h, tardy_m, tardy_dates, undertime_h, undertime_m, undertime_dates, cpo_no, cpo_input_date, remarks_tardy, remarks_undertime, remarks_cpo)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");

        foreach ($linesIn as $dayStr => $ln) {
            $day = (int)$dayStr;
            if ($day < 1 || $day > 31) continue;
            if (!is_array($ln)) $ln = [];

            $tardy_h = (int)($ln['tardy_h'] ?? 0);
            $tardy_m = (int)($ln['tardy_m'] ?? 0);
            $under_h = (int)($ln['undertime_h'] ?? 0);
            $under_m = (int)($ln['undertime_m'] ?? 0);

            // legacy date fields: keep empty
            $tardy_dates = '';
            $under_dates = '';

            $cpo_no = normalize_cpo((string)($ln['cpo_no'] ?? ($ln['cpo'] ?? '')), $year);

            // Track when CPO was inputted in mratu_form.php (for mratu_overall.php display)
            $cpo_input_date = null;
            $today = date('Y-m-d');
            // CPO date should reflect the MRATU day date (not the date saved)


            $rem_t  = trim((string)($ln['remarks_tardy'] ?? ''));
            $rem_u  = trim((string)($ln['remarks_undertime'] ?? ''));
            $rem_c  = trim((string)($ln['remarks_cpo'] ?? ''));

            $stExists->bind_param('ii', $header_id, $day);
            $stExists->execute();
            $ex = $stExists->get_result()->fetch_assoc();

            if ($ex) {
                $prevCpo = trim((string)($ex['cpo_no'] ?? ''));
                $prevDate = $ex['cpo_input_date'] ?? null;

                if ($cpo_no === '') {
                    $cpo_input_date = null;
                } else if ($prevCpo === '' || $prevDate === null || $prevDate === '0000-00-00') {
                    $cpo_input_date = sprintf('%04d-%02d-%02d', $year, $month, (int)$day);
                } else {
                    $cpo_input_date = sprintf('%04d-%02d-%02d', $year, $month, (int)$day);
                }

                $id = (int)$ex['id'];
                // tardy_h(i), tardy_m(i), tardy_dates(s), under_h(i), under_m(i), under_dates(s), cpo_no(s), rem_t(s), rem_u(s), rem_c(s), id(i)
                $stUpd->bind_param('iisiissssssi',
                    $tardy_h, $tardy_m, $tardy_dates,
                    $under_h, $under_m, $under_dates,
                    $cpo_no, $cpo_input_date,
                    $rem_t, $rem_u, $rem_c,
                    $id
                );
                $stUpd->execute();
            } else {
                if ($cpo_no === '') {
                    $cpo_input_date = null;
                } else {
                    $cpo_input_date = sprintf('%04d-%02d-%02d', $year, $month, (int)$day);
                }
                $stInsL->bind_param('iiiisiisssssss',
                    $header_id, $day,
                    $tardy_h, $tardy_m, $tardy_dates,
                    $under_h, $under_m, $under_dates,
                    $cpo_no, $cpo_input_date,
                    $rem_t, $rem_u, $rem_c
                );
                $stInsL->execute();
            }
        }

        $conn->commit();
        json_out(['ok'=>true,'message'=>'Saved.','data'=>['header_id'=>$header_id]]);
    }

    json_out(['ok'=>false,'message'=>'Invalid action.'], 400);

} catch (Throwable $e) {
    try { if ($conn) $conn->rollback(); } catch(Throwable $e2) {}
    json_out(['ok'=>false,'message'=>'Server error: '.$e->getMessage()], 500);
}
