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

        // ── CENTRALIZED CPO FETCH ──────────────────────────────────────
        // Pull every CPO from cpo_headers/cpo_recipients where this
        // employee is a recipient and the travel dates overlap this month.
        // Attach them to $lines[day]['master_cpo'] so mratu_form.php can
        // display them.  If mratu_lines already has a cpo_no saved for
        // that day, it stays — otherwise we pre-fill from the master CPO.
        // ──────────────────────────────────────────────────────────────
        if (table_exists($conn, 'cpo_headers') && table_exists($conn, 'cpo_recipients')) {
            $mStart = sprintf('%04d-%02d-01', $year, $month);
            $mEnd   = date('Y-m-t', strtotime($mStart));
            $stC = $conn->prepare("
                SELECT ch.id AS cpo_id, ch.cpo_no,
                       ch.travel_date_from, ch.travel_date_to
                FROM cpo_headers ch
                INNER JOIN cpo_recipients cr ON cr.cpo_id = ch.id
                WHERE cr.emp_id = ?
                  AND ch.travel_date_from <= ?
                  AND ch.travel_date_to   >= ?
                ORDER BY ch.travel_date_from ASC, ch.id ASC
            ");
            $stC->bind_param('iss', $emp_id, $mEnd, $mStart);
            $stC->execute();
            $rsC = $stC->get_result();
            while ($c = $rsC->fetch_assoc()) {
                $cFrom = new DateTime($c['travel_date_from']);
                $cTo   = new DateTime($c['travel_date_to']);
                while ($cFrom <= $cTo) {
                    if ((int)$cFrom->format('n') === $month && (int)$cFrom->format('Y') === $year) {
                        $d = (int)$cFrom->format('j');
                        if (!isset($lines[$d])) $lines[$d] = [];
                        // Pre-fill cpo_no only if mratu_lines has nothing saved
                        if (empty($lines[$d]['cpo_no'])) {
                            $lines[$d]['cpo_no']  = $c['cpo_no'];
                            $lines[$d]['cpo_id']  = (int)$c['cpo_id'];
                        }
                        // Always attach master_cpo meta for the form to render
                        if (!isset($lines[$d]['master_cpo'])) $lines[$d]['master_cpo'] = [];
                        $dup = false;
                        foreach ($lines[$d]['master_cpo'] as $mc) {
                            if ((int)$mc['cpo_id'] === (int)$c['cpo_id']) { $dup = true; break; }
                        }
                        if (!$dup) {
                            $lines[$d]['master_cpo'][] = [
                                'cpo_id'           => (int)$c['cpo_id'],
                                'cpo_no'           => $c['cpo_no'],
                                'travel_date_from' => $c['travel_date_from'],
                                'travel_date_to'   => $c['travel_date_to'],
                            ];
                        }
                    }
                    $cFrom->modify('+1 day');
                }
            }
        }

        json_out([
            'ok'  => true,
            'data'=> [
                'employee'  => $emp,
                'header_id' => $header_id,
                'lines'     => $lines,
            ]
        ]);
    }

    if ($action === 'save') {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            json_out(['ok'=>false,'message'=>'Invalid JSON payload.'], 400);
        }

        $emp_id = (int)($payload['emp_id'] ?? 0);
        $month  = (int)($payload['month']  ?? 0);
        $year   = (int)($payload['year']   ?? 0);
        $monthlyRemarks = trim((string)($payload['remarks'] ?? ''));
        $linesIn = $payload['lines'] ?? [];

        if ($emp_id <= 0 || $month < 1 || $month > 12 || $year <= 0) {
            json_out(['ok'=>false,'message'=>'Invalid parameters.'], 400);
        }

        ensure_mratu_line_columns($conn);

        $conn->begin_transaction();

        // ── upsert mratu_headers ──────────────────────────────────────
        $header_id = 0;
        $stH = $conn->prepare("SELECT id FROM mratu_headers WHERE emp_id=? AND month=? AND year=? LIMIT 1");
        $stH->bind_param('iii', $emp_id, $month, $year);
        $stH->execute();
        $hdr = $stH->get_result()->fetch_assoc();
        if ($hdr) {
            $header_id = (int)$hdr['id'];
        } else {
            $stIns = $conn->prepare("INSERT INTO mratu_headers (emp_id, month, year, created_at) VALUES (?,?,?,NOW())");
            $stIns->bind_param('iii', $emp_id, $month, $year);
            $stIns->execute();
            $header_id = (int)$conn->insert_id;
        }

        // ── monthly remarks row (day=0) ───────────────────────────────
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

        // ── per-day lines ─────────────────────────────────────────────
        $hasCpoTables = table_exists($conn,'cpo_headers') && table_exists($conn,'cpo_recipients');

        foreach ($linesIn as $dayStr => $ln) {
            $day = (int)$dayStr;
            if ($day < 1 || $day > 31) continue;
            if (!is_array($ln)) $ln = [];

            $tardy_h     = (int)($ln['tardy_h']     ?? 0);
            $tardy_m     = (int)($ln['tardy_m']     ?? 0);
            $under_h     = (int)($ln['undertime_h'] ?? 0);
            $under_m     = (int)($ln['undertime_m'] ?? 0);
            $tardy_dates = '';
            $under_dates = '';
            $rem_t = trim((string)($ln['remarks_tardy']     ?? ''));
            $rem_u = trim((string)($ln['remarks_undertime'] ?? ''));
            $rem_c = trim((string)($ln['remarks_cpo']       ?? ''));

            $cpo_no        = normalize_cpo((string)($ln['cpo_no'] ?? ($ln['cpo'] ?? '')), $year);
            $master_cpo_id = (int)($ln['master_cpo_id'] ?? 0);

            // ── check for existing mratu_lines row ────────────────────
            $stExists = $conn->prepare("SELECT id, cpo_no FROM mratu_lines WHERE header_id=? AND day=? LIMIT 1");
            $stExists->bind_param('ii', $header_id, $day);
            $stExists->execute();
            $ex = $stExists->get_result()->fetch_assoc();
            $stExists->close();

            $prevCpo        = $ex ? trim((string)($ex['cpo_no'] ?? '')) : '';
            $dayDate        = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $cpo_input_date = ($cpo_no !== '') ? $dayDate : null;

            $hasData = ($tardy_h || $tardy_m || $under_h || $under_m
                        || $cpo_no !== '' || $rem_t !== '' || $rem_u !== '' || $rem_c !== '');

            // ── upsert mratu_lines ────────────────────────────────────
            if ($ex) {
                // UPDATE — 12 params: i i s i i s s s s s s i
                $stUpd = $conn->prepare("
                    UPDATE mratu_lines
                    SET tardy_h=?, tardy_m=?, tardy_dates=?,
                        undertime_h=?, undertime_m=?, undertime_dates=?,
                        cpo_no=?, cpo_input_date=?,
                        remarks_tardy=?, remarks_undertime=?, remarks_cpo=?
                    WHERE id=?
                ");
                $stUpd->bind_param('iisiissssssi',
                    $tardy_h, $tardy_m, $tardy_dates,
                    $under_h, $under_m, $under_dates,
                    $cpo_no, $cpo_input_date,
                    $rem_t, $rem_u, $rem_c,
                    $ex['id']
                );
                $stUpd->execute();
                $stUpd->close();
            } else if ($hasData) {
                // INSERT — 13 params: i i i i s i i s s s s s s
                $stInsL = $conn->prepare("
                    INSERT INTO mratu_lines
                      (header_id, day, tardy_h, tardy_m, tardy_dates,
                       undertime_h, undertime_m, undertime_dates,
                       cpo_no, cpo_input_date,
                       remarks_tardy, remarks_undertime, remarks_cpo)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
                ");
                $stInsL->bind_param('iiiisiissssss',
                    $header_id, $day,
                    $tardy_h, $tardy_m, $tardy_dates,
                    $under_h, $under_m, $under_dates,
                    $cpo_no, $cpo_input_date,
                    $rem_t, $rem_u, $rem_c
                );
                $stInsL->execute();
                $stInsL->close();
            }

            // ── sync cpo_headers / cpo_recipients ─────────────────────
            // Only run when the CPO number actually changed.
            // Uses the existing cpo_headers row when the number already
            // exists (e.g. from cpo_form.php) — never duplicates headers.
            // ──────────────────────────────────────────────────────────
            if (!$hasCpoTables) continue;
            if ($prevCpo === $cpo_no) continue; // nothing changed

            // ── remove employee from the OLD cpo (if any) ────────────
            if ($prevCpo !== '') {
                $stOld = $conn->prepare("SELECT id FROM cpo_headers WHERE cpo_no=? LIMIT 1");
                $stOld->bind_param('s', $prevCpo);
                $stOld->execute();
                $oldRow = $stOld->get_result()->fetch_assoc();
                if ($oldRow) {
                    $old_cpo_id = (int)$oldRow['id'];
                    $stDelRec = $conn->prepare("DELETE FROM cpo_recipients WHERE cpo_id=? AND emp_id=?");
                    $stDelRec->bind_param('ii', $old_cpo_id, $emp_id);
                    $stDelRec->execute();
                    // Delete orphan header only if NO other recipients remain
                    $stCnt = $conn->prepare("SELECT COUNT(*) AS cnt FROM cpo_recipients WHERE cpo_id=?");
                    $stCnt->bind_param('i', $old_cpo_id);
                    $stCnt->execute();
                    $remaining = (int)$stCnt->get_result()->fetch_assoc()['cnt'];
                    if ($remaining === 0) {
                        $stDelHdr = $conn->prepare("DELETE FROM cpo_headers WHERE id=?");
                        $stDelHdr->bind_param('i', $old_cpo_id);
                        $stDelHdr->execute();
                    }
                }
            }

            // ── add employee to the NEW cpo (if any) ─────────────────
            if ($cpo_no !== '') {
                // If the form passed back a master_cpo_id, try to UPDATE
                // that specific cpo_headers row's cpo_no (user edited it)
                // rather than creating a brand-new row.
                $new_cpo_id = 0;

                if ($master_cpo_id > 0) {
                    // Verify it still exists
                    $stMChk = $conn->prepare("SELECT id FROM cpo_headers WHERE id=? LIMIT 1");
                    $stMChk->bind_param('i', $master_cpo_id);
                    $stMChk->execute();
                    $mRow = $stMChk->get_result()->fetch_assoc();
                    if ($mRow) {
                        // Update its cpo_no to the new value the user typed
                        $stMUpd = $conn->prepare("UPDATE cpo_headers SET cpo_no=? WHERE id=?");
                        $stMUpd->bind_param('si', $cpo_no, $master_cpo_id);
                        $stMUpd->execute();
                        $new_cpo_id = $master_cpo_id;
                    }
                }

                if ($new_cpo_id === 0) {
                    // No master row to update — check if cpo_no already exists
                    $stChk = $conn->prepare("SELECT id FROM cpo_headers WHERE cpo_no=? ORDER BY id ASC LIMIT 1");
                    $stChk->bind_param('s', $cpo_no);
                    $stChk->execute();
                    $chkRow = $stChk->get_result()->fetch_assoc();
                    if ($chkRow) {
                        $new_cpo_id = (int)$chkRow['id'];
                    } else {
                        // Create a new header using the MRATU day as the date
                        $stNewHdr = $conn->prepare("
                            INSERT INTO cpo_headers (cpo_no, travel_date_from, travel_date_to, created_at)
                            VALUES (?,?,?,NOW())
                        ");
                        $stNewHdr->bind_param('sss', $cpo_no, $dayDate, $dayDate);
                        $stNewHdr->execute();
                        $new_cpo_id = (int)$conn->insert_id;
                    }
                }

                // Ensure employee is listed as a recipient (IGNORE = no duplicate)
                $stRec = $conn->prepare("INSERT IGNORE INTO cpo_recipients (cpo_id, emp_id) VALUES (?,?)");
                $stRec->bind_param('ii', $new_cpo_id, $emp_id);
                $stRec->execute();
            }

        } // end foreach day

        $conn->commit();
        json_out(['ok'=>true,'message'=>'Saved.','data'=>['header_id'=>$header_id]]);
    }


    if ($action === 'holiday_add') {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            json_out(['ok'=>false,'message'=>'Invalid JSON payload.'], 400);
        }

        $month = (int)($payload['month'] ?? 0);
        $year  = (int)($payload['year'] ?? 0);
        $holiday_type = strtoupper(trim((string)($payload['holiday_type'] ?? '')));
        $holiday_name = trim((string)($payload['holiday_name'] ?? ''));
        $dateFrom = trim((string)($payload['holiday_date_from'] ?? ''));
        $dateTo   = trim((string)($payload['holiday_date_to'] ?? ''));
        $legacy   = trim((string)($payload['holiday_date'] ?? ''));

        $office_scope = strtoupper(trim((string)($payload['office_scope'] ?? 'ALL')));
        $office_id = (int)($payload['office_id'] ?? 0);
        $office_ids = $payload['office_ids'] ?? [];
        $office_group = strtoupper(trim((string)($payload['office_group'] ?? '')));

        if ($month < 1 || $month > 12 || $year <= 0) {
            json_out(['ok'=>false,'message'=>'Invalid month/year.'], 400);
        }
        if ($holiday_type === '' || ($holiday_type !== 'NATIONAL' && $holiday_type !== 'LOCAL')) {
            json_out(['ok'=>false,'message'=>'Invalid holiday type.'], 400);
        }
        if ($holiday_name === '') {
            json_out(['ok'=>false,'message'=>'Holiday name is required.'], 400);
        }

        // Determine date range
        $from = null;
        $to = null;

        if ($dateFrom !== '') {
            $from = DateTime::createFromFormat('Y-m-d', $dateFrom);
            if (!$from) json_out(['ok'=>false,'message'=>'Invalid holiday_date_from.'], 400);
        } else if ($legacy !== '') {
            $tmp = DateTime::createFromFormat('m/d/Y', $legacy);
            if (!$tmp) json_out(['ok'=>false,'message'=>'Invalid holiday_date.'], 400);
            $from = $tmp;
        } else {
            json_out(['ok'=>false,'message'=>'Holiday date is required.'], 400);
        }

        if ($dateTo !== '') {
            $to = DateTime::createFromFormat('Y-m-d', $dateTo);
            if (!$to) json_out(['ok'=>false,'message'=>'Invalid holiday_date_to.'], 400);
        } else {
            $to = clone $from;
        }

        if ($to < $from) {
            // swap
            $tmp = $from; $from = $to; $to = $tmp;
        }

        if (!table_exists($conn, 'mratu_holidays')) {
            json_out(['ok'=>false,'message'=>'Table mratu_holidays not found.'], 500);
        }

        // Build office targets
        $targets = [];

        if ($holiday_type === 'NATIONAL') {
            $office_scope = 'ALL';
            $targets[] = 0;
        } else {
            if ($office_group === 'PROVIII') {
                // Same group list used in mratu_overall.php
                $targets = [];
                $rs = $conn->query("SELECT office_id, office_name FROM offices WHERE office_name <> 'RVP' ORDER BY office_name ASC");
                $pro8Names = ['HCDMD', 'ORVP', 'MSD', 'FOD', 'FOD/LHIOS'];
                while ($rs && ($r = $rs->fetch_assoc())) {
                    if (in_array(trim((string)$r['office_name']), $pro8Names, true)) {
                        $targets[] = (int)$r['office_id'];
                    }
                }
                if (!count($targets)) {
                    json_out(['ok'=>false,'message'=>'No offices found for PRO VIII group.'], 400);
                }
                $office_scope = 'SPECIFIC';
            } else if (is_array($office_ids) && count($office_ids)) {
                foreach ($office_ids as $oid) {
                    $oid = (int)$oid;
                    if ($oid > 0) $targets[] = $oid;
                }
                if (!count($targets)) json_out(['ok'=>false,'message'=>'Invalid office_ids.'], 400);
                $office_scope = 'SPECIFIC';
            } else if ($office_scope === 'SPECIFIC') {
                if ($office_id <= 0) json_out(['ok'=>false,'message'=>'Office is required for SPECIFIC scope.'], 400);
                $targets[] = $office_id;
            } else {
                $office_scope = 'ALL';
                $targets[] = 0;
            }
        }

        // Insert each day in the range (inclusive)
        $stIns = $conn->prepare("INSERT INTO mratu_holidays (month, year, holiday_type, holiday_name, holiday_date, office_scope, office_id) VALUES (?,?,?,?,?,?,?)");

        $conn->begin_transaction();
        $inserted = 0;

        $cur = clone $from;
        while ($cur <= $to) {
            $ym = (int)$cur->format('n');
            $yy = (int)$cur->format('Y');

            // enforce within selected month/year (client already validates, but keep server-safe)
            if ($yy === $year && $ym === $month) {
                $holiday_date = $cur->format('n/j/Y'); // no leading zeros (matches mratu_overall parsing)
                foreach ($targets as $oid) {
                    $bindOfficeId = ($oid > 0) ? $oid : null;
                    $stIns->bind_param('iissssi', $month, $year, $holiday_type, $holiday_name, $holiday_date, $office_scope, $bindOfficeId);
                    $stIns->execute();
                    $inserted++;
                }
            }

            $cur->modify('+1 day');
        }

        $conn->commit();
        json_out(['ok'=>true,'message'=>'Holiday added.','data'=>['inserted'=>$inserted]]);
    }

    if ($action === 'holiday_delete') {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            json_out(['ok'=>false,'message'=>'Invalid JSON payload.'], 400);
        }

        if (!table_exists($conn, 'mratu_holidays')) {
            json_out(['ok'=>false,'message'=>'Table mratu_holidays not found.'], 500);
        }

        $ids = [];
        if (isset($payload['ids']) && is_array($payload['ids'])) {
            foreach ($payload['ids'] as $id) {
                $id = (int)$id;
                if ($id > 0) $ids[] = $id;
            }
        }
        if (!count($ids) && isset($payload['id'])) {
            $id = (int)$payload['id'];
            if ($id > 0) $ids[] = $id;
        }

        $ids = array_values(array_unique($ids));
        if (!count($ids)) json_out(['ok'=>false,'message'=>'No holiday id(s) provided.'], 400);

        $place = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $sql = "DELETE FROM mratu_holidays WHERE id IN ($place)";
        $st = $conn->prepare($sql);
        $st->bind_param($types, ...$ids);
        $st->execute();

        json_out(['ok'=>true,'message'=>'Holiday deleted.','data'=>['deleted'=>$st->affected_rows]]);
    }

    /*
    =========================================================
    action=cpo_fetch
    Returns all master CPO assignments (from cpo_headers +
    cpo_recipients) for the given employee and month, keyed
    by the calendar day they fall on, so mratu_form.php can
    display them as read-only/editable badges per row.

    Response shape:
    {
      ok: true,
      data: {
        by_day: {
          "9":  [ { cpo_id, cpo_no, travel_date_from, travel_date_to } ],
          "10": [ ... ],
          ...
        }
      }
    }
    =========================================================
    */
    if ($action === 'cpo_fetch') {
        $emp_id = (int)($_GET['emp_id'] ?? 0);
        $month  = (int)($_GET['month'] ?? 0);
        $year   = (int)($_GET['year'] ?? 0);
        if ($emp_id <= 0 || $month < 1 || $month > 12 || $year <= 0) {
            json_out(['ok'=>false,'message'=>'Invalid parameters.'], 400);
        }

        $byDay = [];

        if (table_exists($conn, 'cpo_headers') && table_exists($conn, 'cpo_recipients')) {
            $monthStart = sprintf('%04d-%02d-01', $year, $month);
            $monthEnd   = date('Y-m-t', strtotime($monthStart));

            // Fetch CPOs where this employee is a recipient and the travel range overlaps this month
            $st = $conn->prepare("
                SELECT
                    ch.id          AS cpo_id,
                    ch.cpo_no,
                    ch.travel_date_from,
                    ch.travel_date_to
                FROM cpo_headers ch
                INNER JOIN cpo_recipients cr ON cr.cpo_id = ch.id
                WHERE cr.emp_id = ?
                  AND ch.travel_date_from <= ?
                  AND ch.travel_date_to   >= ?
                ORDER BY ch.travel_date_from ASC, ch.id ASC
            ");
            $st->bind_param('iss', $emp_id, $monthEnd, $monthStart);
            $st->execute();
            $rs = $st->get_result();

            while ($c = $rs->fetch_assoc()) {
                $from = new DateTime($c['travel_date_from']);
                $to   = new DateTime($c['travel_date_to']);

                // Walk each day of the CPO range; only emit days that fall in the requested month
                while ($from <= $to) {
                    if ((int)$from->format('m') === $month && (int)$from->format('Y') === $year) {
                        $day = (int)$from->format('d');
                        if (!isset($byDay[$day])) $byDay[$day] = [];
                        // Avoid duplicates (same cpo_id on same day)
                        $already = false;
                        foreach ($byDay[$day] as $e) {
                            if ((int)($e['cpo_id'] ?? 0) === (int)$c['cpo_id']) { $already = true; break; }
                        }
                        if (!$already) {
                            $byDay[$day][] = [
                                'cpo_id'           => (int)$c['cpo_id'],
                                'cpo_no'           => (string)($c['cpo_no'] ?? ''),
                                'travel_date_from' => (string)($c['travel_date_from'] ?? ''),
                                'travel_date_to'   => (string)($c['travel_date_to'] ?? ''),
                            ];
                        }
                    }
                    $from->modify('+1 day');
                }
            }
        }

        // Also check cpo_lines table if it exists (alternate schema)
        if (table_exists($conn, 'cpo_headers') && table_exists($conn, 'cpo_lines')) {
            $monthStart = sprintf('%04d-%02d-01', $year, $month);
            $monthEnd   = date('Y-m-t', strtotime($monthStart));

            $st2 = $conn->prepare("
                SELECT
                    ch.id          AS cpo_id,
                    ch.cpo_no,
                    ch.travel_date_from,
                    ch.travel_date_to
                FROM cpo_headers ch
                INNER JOIN cpo_lines cl ON cl.header_id = ch.id
                WHERE cl.emp_id = ?
                  AND ch.travel_date_from <= ?
                  AND ch.travel_date_to   >= ?
                ORDER BY ch.travel_date_from ASC, ch.id ASC
            ");
            $st2->bind_param('iss', $emp_id, $monthEnd, $monthStart);
            $st2->execute();
            $rs2 = $st2->get_result();

            while ($c2 = $rs2->fetch_assoc()) {
                $from2 = new DateTime($c2['travel_date_from']);
                $to2   = new DateTime($c2['travel_date_to']);

                while ($from2 <= $to2) {
                    if ((int)$from2->format('m') === $month && (int)$from2->format('Y') === $year) {
                        $day2 = (int)$from2->format('d');
                        if (!isset($byDay[$day2])) $byDay[$day2] = [];
                        $already2 = false;
                        foreach ($byDay[$day2] as $e2) {
                            if ((int)($e2['cpo_id'] ?? 0) === (int)$c2['cpo_id']) { $already2 = true; break; }
                        }
                        if (!$already2) {
                            $byDay[$day2][] = [
                                'cpo_id'           => (int)$c2['cpo_id'],
                                'cpo_no'           => (string)($c2['cpo_no'] ?? ''),
                                'travel_date_from' => (string)($c2['travel_date_from'] ?? ''),
                                'travel_date_to'   => (string)($c2['travel_date_to'] ?? ''),
                            ];
                        }
                    }
                    $from2->modify('+1 day');
                }
            }
        }

        json_out(['ok'=>true, 'data'=>['by_day'=>$byDay]]);
    }

    /*
    =========================================================
    action=cpo_delete_recipient
    Removes an employee from a CPO's recipient list for a
    specific day.  Steps:
      1. Delete from cpo_recipients WHERE cpo_id=? AND emp_id=?
      2. If cpo_recipients is now empty for that cpo_id,
         also delete the cpo_headers row (orphan cleanup).
      3. Clear cpo_no in mratu_lines for this emp/month/day
         so mratu_overall.php no longer shows it.

    Payload (JSON POST):
    {
      emp_id: int,
      month:  int,
      year:   int,
      day:    int,
      cpo_id: int|string,   // id from cpo_headers
      cpo_no: string        // for fallback lookup if cpo_id blank
    }
    =========================================================
    */
    if ($action === 'cpo_delete_recipient') {
        $raw     = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            json_out(['ok'=>false,'message'=>'Invalid JSON payload.'], 400);
        }

        $emp_id = (int)($payload['emp_id'] ?? 0);
        $month  = (int)($payload['month']  ?? 0);
        $year   = (int)($payload['year']   ?? 0);
        $day    = (int)($payload['day']    ?? 0);
        $cpo_id = (int)($payload['cpo_id'] ?? 0);
        $cpo_no = trim((string)($payload['cpo_no'] ?? ''));

        if ($emp_id <= 0 || $month < 1 || $month > 12 || $year <= 0 || $day < 1 || $day > 31) {
            json_out(['ok'=>false,'message'=>'Invalid parameters.'], 400);
        }

        $conn->begin_transaction();

        try {
            // If cpo_id not provided, look it up by cpo_no
            if ($cpo_id <= 0 && $cpo_no !== '') {
                if (table_exists($conn, 'cpo_headers')) {
                    $stLookup = $conn->prepare("SELECT id FROM cpo_headers WHERE cpo_no=? ORDER BY id DESC LIMIT 1");
                    $stLookup->bind_param('s', $cpo_no);
                    $stLookup->execute();
                    $rowL = $stLookup->get_result()->fetch_assoc();
                    if ($rowL) $cpo_id = (int)$rowL['id'];
                }
            }

            // 1. Remove from cpo_recipients
            if ($cpo_id > 0 && table_exists($conn, 'cpo_recipients')) {
                $stDel = $conn->prepare("DELETE FROM cpo_recipients WHERE cpo_id=? AND emp_id=?");
                $stDel->bind_param('ii', $cpo_id, $emp_id);
                $stDel->execute();

                // 2. If no recipients left, remove the cpo_headers row too
                $stCnt = $conn->prepare("SELECT COUNT(*) AS cnt FROM cpo_recipients WHERE cpo_id=?");
                $stCnt->bind_param('i', $cpo_id);
                $stCnt->execute();
                $cnt = (int)($stCnt->get_result()->fetch_assoc()['cnt'] ?? 0);

                if ($cnt === 0 && table_exists($conn, 'cpo_headers')) {
                    $stDelHdr = $conn->prepare("DELETE FROM cpo_headers WHERE id=?");
                    $stDelHdr->bind_param('i', $cpo_id);
                    $stDelHdr->execute();
                }
            }

            // Also remove from cpo_lines if that table is used
            if ($cpo_id > 0 && table_exists($conn, 'cpo_lines')) {
                $stDelLine = $conn->prepare("DELETE FROM cpo_lines WHERE header_id=? AND emp_id=?");
                $stDelLine->bind_param('ii', $cpo_id, $emp_id);
                $stDelLine->execute();
            }

            // 3. Clear cpo_no in mratu_lines for this emp/month/day
            //    so the field is blanked out and mratu_overall no longer lists it.
            if (table_exists($conn, 'mratu_headers') && table_exists($conn, 'mratu_lines')) {
                $stHdr = $conn->prepare("SELECT id FROM mratu_headers WHERE emp_id=? AND month=? AND year=? LIMIT 1");
                $stHdr->bind_param('iii', $emp_id, $month, $year);
                $stHdr->execute();
                $hdrRow = $stHdr->get_result()->fetch_assoc();

                if ($hdrRow) {
                    $header_id = (int)$hdrRow['id'];
                    // Only clear the cpo_no if it matches the CPO being deleted
                    if ($cpo_no !== '') {
                        $stClr = $conn->prepare("
                            UPDATE mratu_lines
                            SET cpo_no = NULL, cpo_input_date = NULL
                            WHERE header_id = ? AND day = ?
                              AND (cpo_no = ? OR cpo_no IS NULL OR cpo_no = '')
                        ");
                        $stClr->bind_param('iis', $header_id, $day, $cpo_no);
                        $stClr->execute();
                    } else {
                        $stClr = $conn->prepare("
                            UPDATE mratu_lines
                            SET cpo_no = NULL, cpo_input_date = NULL
                            WHERE header_id = ? AND day = ?
                        ");
                        $stClr->bind_param('ii', $header_id, $day);
                        $stClr->execute();
                    }
                }
            }

            $conn->commit();
            json_out(['ok'=>true,'message'=>'CPO removed successfully.']);

        } catch (Throwable $delErr) {
            $conn->rollback();
            json_out(['ok'=>false,'message'=>'Delete failed: ' . $delErr->getMessage()], 500);
        }
    }

    json_out(['ok'=>false,'message'=>'Invalid action.'], 400);

} catch (Throwable $e) { // end outer try block
    try { if ($conn) $conn->rollback(); } catch(Throwable $e2) {}
    json_out(['ok'=>false,'message'=>'Server error: '.$e->getMessage()], 500);
}