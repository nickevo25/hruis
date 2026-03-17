<?php
header("Content-Type: application/json"); // Ensure JSON response
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Load path and DB connection from centralized config
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

session_start(); // make sure sessions are available

$empIdFilter = "";
$user_type = "";
if (isset($_SESSION['emp_id'], $_SESSION['Usertype'])) {
    $empIdFilter = $_SESSION['emp_id'];
    $user_type = $_SESSION['Usertype'];
}

function runLeaveCardRecompute($empId, $month, $year)
{
    global $conn;

    define('INTERNAL_CALL', true);

    $_GET['emp_id'] = $empId;
    $_GET['month'] = $month;
    $_GET['year'] = $year;
    $_GET['update_bal'] = 1;

    require __DIR__ . "/leave_card_data.php";
}

// Default response structure (will be overwritten by specific tasks)
$response = ["status" => "success", "offices" => [] ,"totalPages" => 0, "officers" => [], "leaveCredits" => []];

$task = isset($_GET['task']) ? $_GET['task'] : (isset($_POST['task']) ? $_POST['task'] : '');

if ($task === "fetch_employee") {
    $empId = $empIdFilter;

    $stmt = $conn->prepare("
        SELECT 
        om.id, 
        om.id_no, 
        CONCAT(om.last_name, ', ', om.first_name, ' ', om.middle_name, IF(om.suffix IS NOT NULL AND om.suffix != '', CONCAT(' ', om.suffix), '')) AS Name, 
        om.Position, 
        u.unit_name, 
        (
            SELECT CONCAT(head.first_name, ' ', head.middle_name, ' ', head.last_name, IF(head.suffix IS NOT NULL AND head.suffix != '', CONCAT(' ', head.suffix), ''))
            FROM ob_masterlist head
            WHERE head.id = (
                CASE
                    WHEN h.emp_id = om.id AND h.lhio_head_id IS NOT NULL THEN h.lhio_head_id
                    ELSE h.emp_id
                END
            )
            LIMIT 1
        ) AS head_name,
        o.office_name, 
        oc.office_code, 
        om.SG
    FROM ob_masterlist om
    LEFT JOIN offices o ON om.office_id = o.office_id
    LEFT JOIN office_codes oc ON om.office_code_id = oc.office_code_id
    LEFT JOIN units u ON om.unit_id = u.unit_id
    LEFT JOIN heads h ON om.office_id = h.office_id
    WHERE om.id_no = (
        SELECT id_no FROM ob_masterlist WHERE id = ? 
    )
    ");
    if (!$stmt) {
        die(json_encode(["status" => "error", "message" => "Failed to prepare statement: " . $conn->error]));
    }
    $stmt->bind_param("i", $empId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo json_encode(["status" => "success", "employee" => $row]);
    } else {
        echo json_encode(["status" => "error", "message" => "Employee not found"]);
    }
    exit();
}

// ==================== NEW TASK: get_effective_balance ====================
if ($task === "get_effective_balance") {
    // Use the session employee ID, or allow an optional emp_id parameter
    $targetEmpId = isset($_GET['emp_id']) ? (int)$_GET['emp_id'] : $empIdFilter;
    if (!$targetEmpId) {
        echo json_encode(["status" => "error", "message" => "No employee ID provided."]);
        exit;
    }

    // Get cached balance from leave_credits
    $stmt = $conn->prepare("SELECT vacation_leave, sick_leave FROM leave_credits WHERE emp_id = ?");
    $stmt->bind_param("i", $targetEmpId);
    $stmt->execute();
    $result = $stmt->get_result();
    $cached = $result->fetch_assoc();
    $vl_cached = $cached ? (float)$cached['vacation_leave'] : 0;
    $sl_cached = $cached ? (float)$cached['sick_leave'] : 0;

    // Get pending leaves (status = 'Pending')
    $stmt = $conn->prepare("
        SELECT
            SUM(CASE WHEN leave_type IN ('Vacation Leave','VL','Mandatory/Force Leave','Special Privilege Leave','Study Leave','Rehabilitation Privilege','Others') THEN num_day ELSE 0 END) AS vl_pending,
            SUM(CASE WHEN leave_type IN ('Sick Leave','SL') THEN num_day ELSE 0 END) AS sl_pending
        FROM leave_application
        WHERE emp_id = ? AND status = 'Pending'
    ");
    $stmt->bind_param("i", $targetEmpId);
    $stmt->execute();
    $result = $stmt->get_result();
    $pending = $result->fetch_assoc();
    $vl_pending = $pending ? (float)$pending['vl_pending'] : 0;
    $sl_pending = $pending ? (float)$pending['sl_pending'] : 0;

    $vl_effective = $vl_cached - $vl_pending;
    $sl_effective = $sl_cached - $sl_pending;

    echo json_encode([
        "status" => "success",
        "vl_effective" => $vl_effective,
        "sl_effective" => $sl_effective,
        "vl_cached" => $vl_cached,
        "sl_cached" => $sl_cached,
        "vl_pending" => $vl_pending,
        "sl_pending" => $sl_pending
    ]);
    exit;
}
// =========================================================================

//------------------------------------------//

// Fetch distinct office names
$sql1 = "SELECT  office_name AS office FROM offices ORDER BY office_name ASC";
$result1 = $conn->query($sql1);

if ($result1 && $result1->num_rows > 0) {
    while ($row = $result1->fetch_assoc()) {
        $offices[] = $row['office'];
    }
    $response = [
        "status" => "success",
        "offices" => $offices
    ];
} else {
    $response = [
        "status" => "error",
        "message" => "No offices found or query error."
    ];
}

// Fetch leave credits
$sql = "
SELECT
    lc.vacation_leave,
    lc.sick_leave,

    IFNULL(p.vl_pending,0) AS vl_pending,
    IFNULL(p.sl_pending,0) AS sl_pending

FROM leave_credits lc

LEFT JOIN (
    SELECT
        emp_id,
        SUM(CASE WHEN leave_type IN ('Vacation Leave','VL') THEN num_day ELSE 0 END) AS vl_pending,
        SUM(CASE WHEN leave_type IN ('Sick Leave','SL') THEN num_day ELSE 0 END) AS sl_pending
    FROM leave_application
    WHERE emp_id = ?
    AND status = 'Pending'
    GROUP BY emp_id
) p ON p.emp_id = lc.emp_id

WHERE lc.emp_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $empIdFilter, $empIdFilter);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

    $vlDisplay = (float)$row['vacation_leave'] - (float)$row['vl_pending'];
    $slDisplay = (float)$row['sick_leave'] - (float)$row['sl_pending'];

    $response['leaveCredits'] = [
        ["leave_type" => "Vacation Leave", "credits" => round($vlDisplay,3)],
        ["leave_type" => "Sick Leave", "credits" => round($slDisplay,3)],
        ["leave_type" => "Total", "credits" => round($vlDisplay + $slDisplay,3)]
    ];
}

// Get the latest "as of" date
$asOfDateFormatted = '';
$asOfQuery = "SELECT as_of_date FROM leave_credits_metadata ORDER BY as_of_date DESC LIMIT 1";
$asOfResult = $conn->query($asOfQuery);

if ($asOfResult && $asOfRow = $asOfResult->fetch_assoc()) {
    $asOfDateRaw = $asOfRow['as_of_date'];
    $asOfDateFormatted = date("F j, Y", strtotime($asOfDateRaw));
}
$response["asofDate"] = $asOfDateFormatted ?: '';

// Fetch officers with suffix handling
$sql3 = "
    SELECT 
        id, 
        first_name, 
        middle_name, 
        last_name, 
        suffix, 
        key_name 
    FROM configure
";

$result3 = $conn->query($sql3);
if ($result3 && $result3->num_rows > 0) {
    while ($row = $result3->fetch_assoc()) {
        // Build full name with conditional middle and suffix
        $fullName = trim($row["first_name"]);

        if (!empty($row["middle_name"])) {
            $fullName .= ' ' . trim($row["middle_name"]);
        }

        $fullName .= ' ' . trim($row["last_name"]);

        if (!empty($row["suffix"])) {
            $suffix = trim($row["suffix"]);
            $noCommaSuffixes = ['SR', 'JR', 'Sr', 'Jr', 'sr', 'jr', 'II', 'III', 'IV', 'V', 'JR.', 'SR.', 'Jr.', 'Sr.', 'sr.', 'jr.'];

            if (in_array($suffix, $noCommaSuffixes, true)) {
                $fullName .= ' ' . $suffix; // just a space
            } else {
                $fullName .= ', ' . $suffix; // with comma
            }
        }

        $response["officers"][] = [
            "name" => $fullName,
            "key_name" => $row["key_name"]
        ];
    }
}

if (isset($_POST['leave_seq'], $_POST['status'])) {

    $leave_seq = $_POST['leave_seq'];
    $status    = $_POST['status'];

    if (!in_array($status, ['Approved', 'Cancelled', 'Disapproved'], true)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid status.']);
        exit;
    }

    // Get current status
    $check = $conn->prepare("
        SELECT status, emp_id, inclusive_dates
        FROM leave_application
        WHERE leave_seq = ?
    ");
    $check->bind_param("s", $leave_seq);
    $check->execute();
    $result = $check->get_result();
    $row    = $result->fetch_assoc();


    if (!$row) {
        echo json_encode(['status' => 'error', 'message' => 'ALA not found.']);
        exit;
    } else {
        $currentStatus = $row['status'];
        $empId = $row['emp_id'];
        $leaveDateRaw = $row['inclusive_dates'];

        if (preg_match('/[A-Za-z]+ \d{1,2}, \d{4}/', $leaveDateRaw, $matches)) {
            $leaveDate = $matches[0];
        } else {
            $leaveDate = $leaveDateRaw; // fallback
        }

        $leaveMonth = date('n', strtotime($leaveDate));
        $leaveYear  = date('Y', strtotime($leaveDate));
    }

    /* =========================================================
       🟥 DISAPPROVE (NO CREDIT CHANGE)
    ========================================================== */
    if ($status === "Disapproved") {

        if ($currentStatus === "Disapproved") {
            echo json_encode([
                "status" => "error",
                "message" => "Already disapproved."
            ]);
            exit;
        }

        $conn->begin_transaction();

        try {

            // Lock leave row
            $lock = $conn->prepare("
                SELECT emp_id, inclusive_dates
                FROM leave_application
                WHERE leave_seq = ?
                FOR UPDATE
            ");
            $lock->bind_param("s", $leave_seq);
            $lock->execute();
            $leave = $lock->get_result()->fetch_assoc();

            if (!$leave) {
                throw new Exception("Leave application not found.");
            }

            $emp_id = $leave['emp_id'];

            // Update leave status
            $update = $conn->prepare("
                UPDATE leave_application
                SET status = 'Disapproved'
                WHERE leave_seq = ?
            ");
            $update->bind_param("s", $leave_seq);
            $update->execute();

            // Update logs if they exist
            $updateLog = $conn->prepare("
                UPDATE leave_credits_logs
                SET action = 'CANCELLED'
                WHERE alaNum = ?
                AND action IN ('PENDING_COMPUTE','APPROVED')
            ");
            $updateLog->bind_param("s", $leave_seq);
            $updateLog->execute();

            $conn->commit();

            /*
            If leave was previously approved,
            recompute leave card to restore credits
            */

            if ($currentStatus === "Approved") {

                // Extract month/year from inclusive date
                $firstDate = explode(" to ", $leave['inclusive_dates'])[0];
                $date = strtotime($firstDate);

                $month = date('n', $date);
                $year  = date('Y', $date);

                runLeaveCardRecompute($emp_id, $month, $year);
            }

            echo json_encode([
                "status" => "success",
                "message" => "ALA disapproved successfully."
            ]);

        } catch (Exception $e) {

            $conn->rollback();

            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
        }

        exit;
    }


    /* =========================================================
    🟠 CANCEL LOGIC (NO CREDIT RESTORE – MRATU HANDLES CREDITS)
    ========================================================== */
    if ($status === "Cancelled") {

        if ($currentStatus === "Cancelled") {
            echo json_encode([
                "status" => "error",
                "message" => "Already cancelled."
            ]);
            exit;
        }

        $conn->begin_transaction();

        try {

            // Lock leave row for safety
            $lock = $conn->prepare("
                SELECT emp_id
                FROM leave_application
                WHERE leave_seq = ?
                FOR UPDATE
            ");
            $lock->bind_param("s", $leave_seq);
            $lock->execute();
            $leave = $lock->get_result()->fetch_assoc();

            if (!$leave) {
                throw new Exception("Leave application not found.");
            }

            // Update leave status to Cancelled
            $update = $conn->prepare("
                UPDATE leave_application
                SET status = 'Cancelled'
                WHERE leave_seq = ?
            ");
            $update->bind_param("s", $leave_seq);
            $update->execute();

            /*
            OPTIONAL:
            If you are using snapshot logs, mark them as cancelled
            */
            $updateLog = $conn->prepare("
                UPDATE leave_credits_logs
                SET action = 'CANCELLED'
                WHERE alaNum = ?
                AND action IN ('PENDING_COMPUTE', 'APPROVED')
            ");
            $updateLog->bind_param("s", $leave_seq);
            $updateLog->execute();

            $conn->commit();

            if ($currentStatus === "Approved") {
                runLeaveCardRecompute($empId, $leaveMonth, $leaveYear);
            }

            echo json_encode([
                "status" => "success",
                "message" => "ALA cancelled successfully. No credit changes made."
            ]);

        } catch (Exception $e) {

            $conn->rollback();

            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
        }

        exit;
    }


    /* =========================================================
    🟢 APPROVE LOGIC (NO DEDUCTION – MRATU HANDLES IT)
    ========================================================== */
    if ($status === "Approved") {

        // If already approved → just replace file
        if ($currentStatus === "Approved") {

            echo json_encode([
                "status" => "success",
                "message" => "Already approved. No changes made."
            ]);
            exit;
        }

        if (!isset($_FILES['scanned_file']) || $_FILES['scanned_file']['error'] !== 0) {
            echo json_encode(["status" => "error", "message" => "Upload valid PDF."]);
            exit;
        }

        $fileTmp  = $_FILES['scanned_file']['tmp_name'];
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $fileTmp);
        finfo_close($finfo);

        if ($mimeType !== 'application/pdf') {
            echo json_encode(["status" => "error", "message" => "Only PDF allowed."]);
            exit;
        }

        $filename   = "Leave_Application_{$leave_seq}_signed.pdf";
        $destFolder = APPROVED_LEAVE_PATH;

        if (!is_dir($destFolder)) {
            mkdir($destFolder, 0777, true);
        }

        $destPath = approved_leave_path($filename);

        if (!move_uploaded_file($fileTmp, $destPath)) {
            echo json_encode(["status" => "error", "message" => "Upload failed."]);
            exit;
        }

        $conn->begin_transaction();

        try {

            // Lock leave row
            $lock = $conn->prepare("
                SELECT emp_id
                FROM leave_application
                WHERE leave_seq = ?
                FOR UPDATE
            ");
            $lock->bind_param("s", $leave_seq);
            $lock->execute();
            $leave = $lock->get_result()->fetch_assoc();

            if (!$leave) {
                throw new Exception("Leave application not found.");
            }

            $emp_id = $leave['emp_id'];

            // Mark leave as Approved
            $updateLeave = $conn->prepare("
                UPDATE leave_application
                SET status = 'Approved'
                WHERE leave_seq = ?
            ");
            $updateLeave->bind_param("s", $leave_seq);
            $updateLeave->execute();

            /*
            OPTIONAL: If you created a snapshot log during generation,
            update its action to APPROVED for tracking clarity
            */
            $updateLog = $conn->prepare("
                UPDATE leave_credits_logs
                SET action = 'APPROVED'
                WHERE alaNum = ?
                AND action = 'PENDING_COMPUTE'
            ");
            $updateLog->bind_param("s", $leave_seq);
            $updateLog->execute();

            $conn->commit();

            runLeaveCardRecompute($empId, $leaveMonth, $leaveYear);

            echo json_encode([
                "status" => "success",
                "message" => "Leave approved successfully. No credit deduction performed (MRATU handles deduction)."
            ]);

        } catch (Exception $e) {

            $conn->rollback();

            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
        }

        exit;
    }
}




if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['leave_seq'])) {
    $leaveSeq = $_GET['leave_seq'];

    try {
        $query = "SELECT 
                ob_masterlist.id_no, 
                CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name, IF(ob_masterlist.suffix IS NOT NULL AND ob_masterlist.suffix != '', CONCAT(' ', ob_masterlist.suffix), '')) AS Name,
                ob_masterlist.Position, 
                offices.office_name, 
                ob_masterlist.SG,
                office_codes.office_code, 
                leave_application.id, 
                leave_application.leave_seq,
                leave_application.file_date, 
                leave_application.leave_type, 
                leave_application.leave_detail, 
                leave_application.inclusive_dates,
                leave_application.num_day, 
                leave_application.commutation, 
                leave_application.reco_officer, 
                leave_application.appro_officer, 
                leave_application.status, 
                leave_application.time_stamp
            FROM leave_application
            JOIN ob_masterlist ON leave_application.emp_id = ob_masterlist.id
            LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
            LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id
            WHERE leave_application.leave_seq = ?
            LIMIT 1";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $leaveSeq);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if ($row) {
            // --- Decode leave_detail ---
            $leaveDetails = json_decode($row['leave_detail'], true);
            $leaveReason = '';
            if (is_array($leaveDetails)) {
                foreach ($leaveDetails as $type => $reason) {
                    if (!empty($reason)) {
                        $formattedType = ucwords(preg_replace('/(?<!^)([A-Z])/', ' $1', $type));
                        $formattedType = str_replace('_', ' ', $formattedType);

                        $customMap = [
                            'withinthephilippines' => 'Within the Philippines',
                            'abroad' => 'Abroad',
                            'outpatient' => 'Out patient',
                            'inhospital' => 'In Hospital',
                            'specifyillness' => 'Specified illness',
                            'completionofmastersdegree' => 'Completion of Master\'s Degree',
                            'barboardexaminationreview' => 'Bar/Board Examination Review',
                            'monetizationofleavecredits' => 'Monetization of leave credits',
                            'terminalleave' => 'Terminal Leave'
                        ];
                        if (array_key_exists(strtolower($type), $customMap)) {
                            $formattedType = $customMap[strtolower($type)];
                        }

                        $reasonOnly = [
                            'completionofmastersdegree',
                            'barboardexaminationreview',
                            'monetizationofleavecredits',
                            'terminalleave'
                        ];
                        if (in_array(strtolower($type), $reasonOnly)) {
                            $leaveReason = $reason;
                        } else {
                            $leaveReason = $formattedType . ": " . $reason;
                        }
                        break;
                    }
                }
            }
            $row['leave_reason_long'] = $leaveReason;

            // --- Decode reco_officer ---
            $recoOfficers = json_decode($row['reco_officer'], true);
            $recommender = '';
            if (is_array($recoOfficers)) {
                if (count($recoOfficers) > 1) {
                    $i = 1;
                    $parts = [];
                    foreach ($recoOfficers as $name) {
                        if (!empty($name)) {
                            $parts[] = "Officer $i: $name";
                            $i++;
                        }
                    }
                    $recommender = implode("\n", $parts);
                } else {
                    $recommender = reset($recoOfficers);
                }
            }
            $row['recommender'] = $recommender;

            echo json_encode(["status" => "success", "data" => $row]);
            exit(); // Terminate script execution
        } else {
            echo json_encode(["status" => "error", "message" => "Not found"]);
            exit(); // Terminate script execution
        }

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "DB error: " . $e->getMessage()]);
        exit(); // Terminate script execution
    }
}


if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['page'])) {

$date_from = isset($_GET['datefrom']) ? $_GET['datefrom'] : "";
$date_to = isset($_GET['dateto']) ? $_GET['dateto'] : "";
$office = isset($_GET['office']) ? $_GET['office'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
$searchQuery = isset($_GET['search']) ? $_GET['search'] : "";
$context = isset($_GET['context']) ? $_GET['context'] : 'forall'; // Default to 'forall'


$offset = ($page - 1) * $limit;

try {
    // Initialize conditions and parameters
    $whereClauses = [];
    $params = [];
    $paramTypes = "";

    if ($context === 'solo' && !empty($empIdFilter)) {
        $whereClauses[] = "leave_application.emp_id = ?";
        $params[] = $empIdFilter;
        $paramTypes .= "s";
    }

    // Date filters
    if (!empty($_GET['date_from'])) {
        $date_from = date('Y-m-d', strtotime($_GET['date_from']));
        $whereClauses[] = "STR_TO_DATE(leave_application.file_date, '%M %d, %Y') >= ?";
        $params[] = $date_from;
        $paramTypes .= "s";
    }
    if (!empty($_GET['date_to'])) {
        $date_to = date('Y-m-d', strtotime($_GET['date_to']));
        $whereClauses[] = "STR_TO_DATE(leave_application.file_date, '%M %d, %Y') <= ?";
        $params[] = $date_to;
        $paramTypes .= "s";
    }


    // Office filter
    if (!empty($office)) {
        $whereClauses[] = "offices.office_name = ?";
        $params[] = $office;
        $paramTypes .= "s";
    }

    // Search filter (Matches multiple columns)
    if (!empty($searchQuery)) {
        $whereClauses[] = "(
            leave_application.leave_seq LIKE ? OR
            ob_masterlist.id_no LIKE ? OR
            ob_masterlist.last_name LIKE ? OR
            ob_masterlist.first_name LIKE ? OR
            ob_masterlist.middle_name LIKE ? OR
            ob_masterlist.Position LIKE ? OR
            offices.office_name LIKE ? OR
            ob_masterlist.SG LIKE ? OR
            leave_application.file_date LIKE ? OR
            leave_application.leave_type LIKE ? OR
            leave_application.leave_detail LIKE ? OR
            leave_application.inclusive_dates LIKE ? OR
            leave_application.num_day LIKE ? OR
            leave_application.commutation LIKE ? OR
            leave_application.reco_officer LIKE ? OR
            leave_application.appro_officer LIKE ? OR
            leave_application.time_stamp LIKE ?
        )";
    
        $searchWildcard = "%$searchQuery%";
        $paramCount = substr_count($whereClauses[count($whereClauses) - 1], '?');
        $params = array_merge($params, array_fill(0, $paramCount, $searchWildcard));
        $paramTypes .= str_repeat("s", $paramCount);
    }

    // Construct WHERE clause
    $whereClause = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

    // Get total count of records
    $countQuery = "SELECT COUNT(*) as total FROM leave_application JOIN ob_masterlist ON leave_application.emp_id = ob_masterlist.id LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id $whereClause";
    $stmtCount = $conn->prepare($countQuery);
    if (!empty($paramTypes)) {
        $stmtCount->bind_param($paramTypes, ...$params);
    }
    $stmtCount->execute();
    $countResult = $stmtCount->get_result();
    $totalRecords = $countResult->fetch_assoc()['total'];
    $totalPages = ceil($totalRecords / $limit);

    // Fetch paginated records
    $query = "SELECT 
            ob_masterlist.id_no, CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name, IF(ob_masterlist.suffix IS NOT NULL AND ob_masterlist.suffix != '', CONCAT(' ', ob_masterlist.suffix), '')) AS Name,
            ob_masterlist.Position, offices.office_name, ob_masterlist.SG,
            office_codes.office_code, leave_application.id, leave_application.leave_seq,
            leave_application.file_date, leave_application.leave_type, leave_application.leave_detail, leave_application.inclusive_dates,
            leave_application.num_day, leave_application.commutation, leave_application.reco_officer, leave_application.appro_officer, leave_application.status, leave_application.time_stamp
        FROM leave_application
        JOIN ob_masterlist ON leave_application.emp_id = ob_masterlist.id
        LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
        LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id
        $whereClause
        ORDER BY leave_application.id DESC
        LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $paramTypes .= "ii";

    $stmt = $conn->prepare($query);
    // Check if preparation failed
    if (!$stmt) {
        echo json_encode([
            "status" => "error",
            "message" => "SQL prepare failed: " . $conn->error,
            "query" => $query
        ]);
        exit();
    }
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $leaveData = [];
    while ($row = $result->fetch_assoc()) {
        // Decode leave_detail JSON
        $leaveDetails = json_decode($row['leave_detail'], true);
        $leaveReason = '';
    
        if (is_array($leaveDetails)) {
            if (is_array($leaveDetails)) {
                foreach ($leaveDetails as $type => $reason) {
                    if (!empty($reason)) {
                        // Format leave type
                        $formattedType = ucwords(preg_replace('/(?<!^)([A-Z])/', ' $1', $type));
                        $formattedType = str_replace('_', ' ', $formattedType);
            
                        // Custom label mapping
                        $customMap = [
                            'withinthephilippines' => 'Within the Philippines',
                            'abroad' => 'Abroad',
                            'outpatient' => 'Out patient',
                            'inhospital' => 'In Hospital',
                            'specifyillness' => 'Specified illness',
                            'completionofmastersdegree' => 'Completion of Master\'s Degree',
                            'barboardexaminationreview' => 'Bar/Board Examination Review',
                            'monetizationofleavecredits' => 'Monetization of leave credits',
                            'terminalleave' => 'Terminal Leave'
                        ];
            
                        if (array_key_exists(strtolower($type), $customMap)) {
                            $formattedType = $customMap[strtolower($type)];
                        }
            
                        // These types will show only the reason (not the label)
                        $reasonOnly = [
                            'completionofmastersdegree',
                            'barboardexaminationreview',
                            'monetizationofleavecredits',
                            'terminalleave'
                        ];
            
                        if (in_array(strtolower($type), $reasonOnly)) {
                            $leaveReason = $reason;
                        } else {
                            $leaveReason = $formattedType . ": " . $reason;
                        }
            
                        break;
                    }
                }
            }            
        }
    
        // Decode reco_officer JSON
        $recoOfficers = json_decode($row['reco_officer'], true);
        $recommender = '';
    
        if (is_array($recoOfficers)) {
            if (count($recoOfficers) > 1) {
                $i = 1;
                $recommenderParts = [];
                foreach ($recoOfficers as $key => $name) {
                    if (!empty($name)) {
                        $recommenderParts[] = "Officer $i: $name";
                        $i++;
                    }
                }
                $recommender = implode("\n", $recommenderParts);
            } else {
                $recommender = reset($recoOfficers); // just show the name
            }
        }
    
        // Append processed fields to row
        $row['leave_reason'] = $leaveReason;
        $row['recommender'] = $recommender;
    
        $leaveData[] = $row;
    }     

    echo json_encode(["status" => "success", "leaveData" => $leaveData, "totalPages" => $totalPages]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
exit();
}

//----------------------------------------------------------------------------//

if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['page_noa']) && isset($_GET['noa']) && $_GET['noa'] === '1') {

    $df_noa = isset($_GET['date_from']) ? $_GET['date_from'] : "";
    $dt_noa = isset($_GET['date_to']) ? $_GET['date_to'] : "";
    $ofc_noa = isset($_GET['office']) ? $_GET['office'] : '';
    $pg_noa  = isset($_GET['page_noa']) ? intval($_GET['page_noa']) : 1; // match parameter
    $lim_noa = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
    $srch_noa = isset($_GET['search']) ? $_GET['search'] : "";
    $ctx_noa = isset($_GET['context']) ? $_GET['context'] : 'forall';

    $off_noa = ($pg_noa - 1) * $lim_noa;

    try {
        $wc_noa = [];
        $prm_noa = [];
        $ptype_noa = "";


        if ($ctx_noa === 'solo' && !empty($empIdFilter)) {
            $wc_noa[] = "noa.emp_id = ?";
            $prm_noa[] = $empIdFilter;
            $ptype_noa .= "s";
        }

        if (!empty($df_noa)) {
            $df_noa = date('Y-m-d', strtotime($df_noa));
            $wc_noa[] = "STR_TO_DATE(noa.date_filed, '%M %d, %Y') >= ?";
            $prm_noa[] = $df_noa;
            $ptype_noa .= "s";
        }
        if (!empty($dt_noa)) {
            $dt_noa = date('Y-m-d', strtotime($dt_noa));
            $wc_noa[] = "STR_TO_DATE(noa.date_filed, '%M %d, %Y') <= ?";
            $prm_noa[] = $dt_noa;
            $ptype_noa .= "s";
        }

        if (!empty($ofc_noa)) {
            $wc_noa[] = "offices.office_name = ?";
            $prm_noa[] = $ofc_noa;
            $ptype_noa .= "s";
        }

        if (!empty($srch_noa)) {
            $wc_noa[] = "(
                noa.noa_num LIKE ? OR
                ob_masterlist.id_no LIKE ? OR
                ob_masterlist.last_name LIKE ? OR
                ob_masterlist.first_name LIKE ? OR
                ob_masterlist.middle_name LIKE ? OR
                ob_masterlist.Position LIKE ? OR
                offices.office_name LIKE ? OR
                noa.date_filed LIKE ? OR
                noa.absence_type LIKE ? OR
                noa.date_covered LIKE ? OR
                noa.time_stamp LIKE ?
            )";
            $srch_wc_noa = "%$srch_noa%";
            $pc_noa = substr_count($wc_noa[count($wc_noa) - 1], '?');
            $prm_noa = array_merge($prm_noa, array_fill(0, $pc_noa, $srch_wc_noa));
            $ptype_noa .= str_repeat("s", $pc_noa);
        }

        $where_noa = !empty($wc_noa) ? "WHERE " . implode(" AND ", $wc_noa) : "";

        $qcnt_noa = "SELECT COUNT(*) as total FROM noa 
            JOIN ob_masterlist ON noa.emp_id = ob_masterlist.id 
            LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id 
            $where_noa";
        $stcnt_noa = $conn->prepare($qcnt_noa);
        if (!empty($ptype_noa)) {
            $stcnt_noa->bind_param($ptype_noa, ...$prm_noa);
        }
        $stcnt_noa->execute();
        $rescnt_noa = $stcnt_noa->get_result();
        $totrec_noa = $rescnt_noa->fetch_assoc()['total'];
        $tpg_noa = ceil($totrec_noa / $lim_noa);

        $q_noa = "SELECT 
                ob_masterlist.id_no, 
                CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name, IF(ob_masterlist.suffix IS NOT NULL AND ob_masterlist.suffix != '', CONCAT(' ', ob_masterlist.suffix), '')) AS Name,
                ob_masterlist.Position, 
                offices.office_name, 
                noa.id, noa.noa_num, noa.date_filed, noa.absence_type, noa.date_covered, noa.status, noa.time_stamp
            FROM noa
            JOIN ob_masterlist ON noa.emp_id = ob_masterlist.id
            LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
            $where_noa
            ORDER BY noa.id DESC
            LIMIT ? OFFSET ?";
        $prm_noa[] = $lim_noa;
        $prm_noa[] = $off_noa;
        $ptype_noa .= "ii";

        $stmt_noa = $conn->prepare($q_noa);
        if (!$stmt_noa) {
            echo json_encode([
                "status" => "error",
                "message" => "SQL prepare failed: " . $conn->error,
                "query" => $q_noa
            ]);
            exit();
        }
        $stmt_noa->bind_param($ptype_noa, ...$prm_noa);
        $stmt_noa->execute();
        $res_noa = $stmt_noa->get_result();

        $ndata_noa = [];
        while ($rw_noa = $res_noa->fetch_assoc()) {
            $ndata_noa[] = $rw_noa;
        }

        echo json_encode(["status" => "success", "noaData" => $ndata_noa, "totalPagesNoa" => $tpg_noa]);
    } catch (Exception $ex_noa) {
        echo json_encode(["success" => "error", "message" => "Database error: " . $ex_noa->getMessage()]);
    }
    exit();
}

if (isset($_POST['noa_num'], $_POST['noastatus'])) {
    $noa_num = $_POST['noa_num'];
    $status = $_POST['noastatus'];

    // First, check the current status of the application
    $check = $conn->prepare("SELECT status FROM noa WHERE noa_num = ?");
    $check->bind_param("s", $noa_num);
    $check->execute();
    $result = $check->get_result();
    $row = $result->fetch_assoc();
    $currentStatus = $row ? $row['status'] : null;

    // Block duplicate Disapproved
    if ($status === "Disapproved" && $currentStatus === "Disapproved") {
        echo json_encode(["status" => "error", "message" => "This NOA is already disapproved."]);
        exit;
    }

    if ($status === "Cancelled" && $currentStatus === "Cancelled") {
        echo json_encode(["status" => "error", "message" => "This NOA is already cancelled."]);
        exit;
    }

    // Handle Disapproved
    if ($status === "Disapproved") {
        $updateDisapprove = $conn->prepare("UPDATE noa SET status = ? WHERE noa_num = ?");
        $updateDisapprove->bind_param("ss", $status, $noa_num);
        $updateDisapprove->execute();

        echo json_encode(["status" => "success", "message" => "NOA has been disapproved."]);
        exit;
    }

    // Handle Disapproved
    if ($status === "Cancelled") {
        $updateDisapprove = $conn->prepare("UPDATE noa SET status = ? WHERE noa_num = ?");
        $updateDisapprove->bind_param("ss", $status, $noa_num);
        $updateDisapprove->execute();

        echo json_encode(["status" => "success", "message" => "NOA has been cancelled."]);
        exit;
    }

    // Handle Approved
    if ($status === "Approved") {
        // File is required
        if (!isset($_FILES['scanned_file']) || $_FILES['scanned_file']['error'] !== 0) {
            echo json_encode(["status" => "error", "message" => "Please upload a valid PDF for approval."]);
            exit;
        }

        $fileTmp = $_FILES['scanned_file']['tmp_name'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $fileTmp); 
        finfo_close($finfo);

        if ($mimeType !== 'application/pdf') {
            echo json_encode(["status" => "error", "message" => "Only PDF files are allowed."]);
            exit;
        }

        // Save uploaded file (overwrite allowed)
        $filename = "NOA_{$noa_num}_signed.pdf";
        $destFolder = APPROVED_NOA_PATH;

        if (!is_dir($destFolder)) {
            mkdir($destFolder, 0777, true);
        }

        $destPath = approved_noa_path($filename);

        if (!move_uploaded_file($fileTmp, $destPath)) {
            echo json_encode(["status" => "error", "message" => "Failed to upload scanned file."]);
            exit;
        }

        // Update DB only if not already Approved
        if ($currentStatus !== "Approved") {
            $updateLeave = $conn->prepare("UPDATE noa SET status = ? WHERE noa_num = ?");
            $updateLeave->bind_param("ss", $status, $noa_num);
            $updateLeave->execute();
        }

        echo json_encode(["status" => "success", "message" => "NOA approved and scanned copy uploaded."]);
        exit;
    }
}

//===================================================================================================//

// -------------------------------
// 1. Strict Request Validation
// -------------------------------
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['request_type']) &&
    $_POST['request_type'] === 'LEAVE_BALANCE_CHECK' &&
    isset($_POST['token_key']) &&
    $_POST['token_key'] === 'LEAVE_BALANCE_KEY_V1'
) {
  
    // -------------------------------
    // 2. Secure Employee Context
    // -------------------------------
    global $empIdFilter;

    if (empty($empIdFilter) || !is_numeric($empIdFilter)) {
        echo json_encode([
            "status"  => "error",
            "message" => "Session expired."
        ]);
        exit;
    }

    // -------------------------------
    // 3. Validate Leave Type
    // -------------------------------
    $leaveType = isset($_POST['leave_type']) ? trim($_POST['leave_type']) : '';

    $allowedLeaveTypes = [
        "Vacation Leave" => "vacation_leave",
        "Sick Leave"     => "sick_leave"
    ];

    if (!array_key_exists($leaveType, $allowedLeaveTypes)) {
        echo json_encode([
            "status"  => "error",
            "message" => "Invalid leave type."
        ]);
        exit;
    }

    $column = $allowedLeaveTypes[$leaveType];

    // -------------------------------
    // 4. Fetch Balance From leave_credits
    // -------------------------------
    $stmt = $conn->prepare("
        SELECT $column AS balance
        FROM leave_credits
        WHERE emp_id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        echo json_encode([
            "status"  => "error",
            "message" => "Database prepare failed."
        ]);
        exit;
    }

    $stmt->bind_param("i", $empIdFilter);

    if (!$stmt->execute()) {
        echo json_encode([
            "status"  => "error",
            "message" => "Database execution failed."
        ]);
        exit;
    }

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode([
            "status"  => "error",
            "message" => "Leave credits record not found."
        ]);
        exit;
    }

    $row = $result->fetch_assoc();

    $balance = isset($row['balance']) ? floatval($row['balance']) : 0;

    // Safety guard
    if ($balance < 0) {
        $balance = 0;
    }

    // -------------------------------
    // 5. Success Response
    // -------------------------------
    echo json_encode([
        "status"  => "success",
        "balance" => $balance
    ]);
    exit;
}

/* =========================================================
   🔒 STRICT REQUEST IDENTIFIER
========================================================== */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['request_type']) &&
    $_POST['request_type'] === 'LEAVE_YEARLY_USAGE_CHECK' &&
    isset($_POST['token_key']) &&
    $_POST['token_key'] === 'SPL_MFL_VALIDATION_V1'
) {

    header('Content-Type: application/json');

    global $empIdFilter;

    // Check DB connection
    if (!isset($conn) || $conn->connect_error) {
        http_response_code(500);
        echo json_encode([
            "status"  => "error",
            "message" => "Database connection failed."
        ]);
        exit;
    }

    // Validate employee
    if (empty($empIdFilter) || !is_numeric($empIdFilter)) {
        http_response_code(400);
        echo json_encode([
            "status"  => "error",
            "message" => "Invalid employee session."
        ]);
        exit;
    }

    $leaveType = trim($_POST['leave_type'] ?? '');

    if (empty($leaveType)) {
        http_response_code(400);
        echo json_encode([
            "status"  => "error",
            "message" => "Leave type is required."
        ]);
        exit;
    }

    // Allow only specific leave types for this validation
    $allowedTypes = [
        'Special Privilege Leave',
        'Mandatory/Force Leave'
    ];

    if (!in_array($leaveType, $allowedTypes)) {
        http_response_code(403);
        echo json_encode([
            "status"  => "error",
            "message" => "Unauthorized leave type for yearly validation."
        ]);
        exit;
    }

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(num_day), 0) AS total_used
        FROM leave_application
        WHERE emp_id = ?
        AND leave_type = ?
        AND status in ('Pending', 'Approved')
        AND YEAR(STR_TO_DATE(file_date, '%M %e, %Y')) = YEAR(CURDATE())
    ");

    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            "status"  => "error",
            "message" => "SQL prepare failed: " . $conn->error
        ]);
        exit;
    }

    if (!$stmt->bind_param("is", $empIdFilter, $leaveType)) {
        http_response_code(500);
        echo json_encode([
            "status"  => "error",
            "message" => "Parameter binding failed."
        ]);
        exit;
    }

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode([
            "status"  => "error",
            "message" => "SQL execution failed."
        ]);
        exit;
    }

    $result = $stmt->get_result();

    if (!$result) {
        http_response_code(500);
        echo json_encode([
            "status"  => "error",
            "message" => "Failed to fetch result."
        ]);
        exit;
    }

    $row = $result->fetch_assoc();

    echo json_encode([
        "status"     => "success",
        "total_used" => floatval($row['total_used'])
    ]);

    exit;
}

//----------------------------------------------------------------------------------------------------------//

if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['page_pass'])) {

    $df_pass = isset($_GET['date_from']) ? $_GET['date_from'] : "";
    $dt_pass = isset($_GET['date_to']) ? $_GET['date_to'] : "";
    $ofc_pass = isset($_GET['office']) ? $_GET['office'] : '';
    $pg_pass  = isset($_GET['page_pass']) ? intval($_GET['page_pass']) : 1; // match parameter
    $lim_pass = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
    $srch_pass = isset($_GET['search']) ? $_GET['search'] : "";

    $off_pass = ($pg_pass - 1) * $lim_pass;

    try {
        $wc_pass = [];
        $prm_pass = [];
        $ptype_pass = "";


        if (!empty($df_pass)) {
            $df_pass = date('Y-m-d', strtotime($df_pass));
            $wc_pass[] = "STR_TO_DATE(pass.date_rqst, '%M %d, %Y') >= ?";
            $prm_pass[] = $df_pass;
            $ptype_pass .= "s";
        }
        if (!empty($dt_pass)) {
            $dt_pass = date('Y-m-d', strtotime($dt_pass));
            $wc_pass[] = "STR_TO_DATE(pass.date_rqst, '%M %d, %Y') <= ?";
            $prm_pass[] = $dt_pass;
            $ptype_pass .= "s";
        }

        if (!empty($ofc_pass)) {
            $wc_pass[] = "offices.office_name = ?";
            $prm_pass[] = $ofc_pass;
            $ptype_pass .= "s";
        }

        if (!empty($srch_pass)) {
            $wc_pass[] = "(
                pass.pass_num LIKE ? OR
                ob_masterlist.id_no LIKE ? OR
                ob_masterlist.last_name LIKE ? OR
                ob_masterlist.first_name LIKE ? OR
                ob_masterlist.middle_name LIKE ? OR
                ob_masterlist.Position LIKE ? OR
                offices.office_name LIKE ? OR
                pass.date_rqst LIKE ? OR
                pass.time_stamp LIKE ?
            )";
            $srch_wc_pass = "%$srch_pass%";
            $pc_pass = substr_count($wc_pass[count($wc_pass) - 1], '?');
            $prm_pass = array_merge($prm_pass, array_fill(0, $pc_pass, $srch_wc_pass));
            $ptype_pass .= str_repeat("s", $pc_pass);
        }

        $where_pass = !empty($wc_pass) ? "WHERE " . implode(" AND ", $wc_pass) : "";

        $qcnt_pass = "SELECT COUNT(*) as total FROM pass 
            JOIN ob_masterlist ON pass.emp_id = ob_masterlist.id 
            LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id 
            $where_pass";
        $stcnt_pass = $conn->prepare($qcnt_pass);
        if (!empty($ptype_pass)) {
            $stcnt_pass->bind_param($ptype_pass, ...$prm_pass);
        }
        $stcnt_pass->execute();
        $rescnt_pass = $stcnt_pass->get_result();
        $totrec_pass = $rescnt_pass->fetch_assoc()['total'];
        $tpg_pass = ceil($totrec_pass / $lim_pass);

        $q_pass = "SELECT 
                ob_masterlist.id_no, 
                CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name, IF(ob_masterlist.suffix IS NOT NULL AND ob_masterlist.suffix != '', CONCAT(' ', ob_masterlist.suffix), '')) AS Name,
                ob_masterlist.Position, 
                offices.office_name, 
                pass.id, pass.pass_num, pass.date_rqst, pass.time_stamp
            FROM pass
            JOIN ob_masterlist ON pass.emp_id = ob_masterlist.id
            LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
            $where_pass
            ORDER BY pass.id DESC
            LIMIT ? OFFSET ?";
        $prm_pass[] = $lim_pass;
        $prm_pass[] = $off_pass;
        $ptype_pass .= "ii";

        $stmt_pass = $conn->prepare($q_pass);
        if (!$stmt_pass) {
            echo json_encode([
                "status" => "error",
                "message" => "SQL prepare failed: " . $conn->error,
                "query" => $q_pass
            ]);
            exit();
        }
        $stmt_pass->bind_param($ptype_pass, ...$prm_pass);
        $stmt_pass->execute();
        $res_pass = $stmt_pass->get_result();

        $ndata_pass = [];
        while ($rw_pass = $res_pass->fetch_assoc()) {
            $ndata_pass[] = $rw_pass;
        }

        echo json_encode(["status" => "success", "passData" => $ndata_pass, "totalPagespass" => $tpg_pass]);
    } catch (Exception $ex_pass) {
        echo json_encode(["success" => false, "message" => "Database error: " . $ex_pass->getMessage()]);
    }
    exit();
}

// Return final JSON response
echo json_encode($response);

$conn->close();



?>