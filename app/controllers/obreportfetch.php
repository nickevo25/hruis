<?php
// Load path and DB connection from centralized config
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

 
$obdatefrom = isset($_GET['obdatefrom']) ? $_GET['obdatefrom'] : "";
$obdateto = isset($_GET['obdateto']) ? $_GET['obdateto'] : "";
$office = isset($_GET['office']) ? $_GET['office'] : "";
$searchQuery = isset($_GET['search']) ? $_GET['search'] : "";
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
$offset = ($page - 1) * $limit;


if (isset($_POST['ob_seq'], $_POST['status'])) {
    $ob_seq = $_POST['ob_seq'];
    $status = $_POST['status'];

    // 1. Check existing status first
    $checkStatus = $conn->prepare("SELECT status FROM ob WHERE OB_seq = ?");
    $checkStatus->bind_param("s", $ob_seq);
    $checkStatus->execute();
    $statusResult = $checkStatus->get_result();

    if ($statusRow = $statusResult->fetch_assoc()) {
        $currentStatus = $statusRow['status'];

        // If already approved or disapproved, block the update
        if ($currentStatus === $status) {
            echo json_encode(["status" => "error", "message" => "This OB has already been {$currentStatus}."]);
            exit;
        }
    }

    // Update the status in the database
    $stmt = $conn->prepare("UPDATE ob SET status = ? WHERE OB_seq = ?");
    $stmt->bind_param("ss", $status, $ob_seq);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "OB status updated successfully."]);
        exit;
    } else {
        echo json_encode(["status" => "error", "message" => "Database error: " . $stmt->error]);
        exit;
    }
}

try {
    $whereClauses = [];
    $params = [];
    $paramTypes = "";

    // Date filters
    if (!empty($obdatefrom)) {
        $obdatefrom = date('Y-m-d', strtotime($obdatefrom));
        $whereClauses[] = "STR_TO_DATE(ob.OB_date_from, '%M %d, %Y') >= ?";
        $params[] = $obdatefrom;
        $paramTypes .= "s";
    }

    if (!empty($obdateto)) {
        $obdateto = date('Y-m-d', strtotime($obdateto));
        $whereClauses[] = "STR_TO_DATE(ob.OB_date_to, '%M %d, %Y') <= ?";
        $params[] = $obdateto;
        $paramTypes .= "s";
    }

    // Office filter
    if (!empty($office)) {
        $whereClauses[] = "offices.office_name = ?";
        $params[] = $office;
        $paramTypes .= "s";
    }

    // Search filter
    if (!empty($searchQuery)) {
        $whereClauses[] = "(
            ob.OB_seq LIKE ? OR
            ob_masterlist.id_no LIKE ? OR
            ob_masterlist.last_name LIKE ? OR
            ob_masterlist.first_name LIKE ? OR
            ob_masterlist.middle_name LIKE ? OR
            ob_masterlist.Position LIKE ? OR
            offices.office_name LIKE ? OR
            units.unit_name LIKE ? OR
            ob.OB_date_from LIKE ? OR
            ob.OB_date_to LIKE ? OR
            ob.Destination LIKE ? OR
            ob.Purpose LIKE ? OR
            ob.Transpo LIKE ? OR
            ob.time_stamp LIKE ?
        )";

        $searchWildcard = "%$searchQuery%";
        $paramCount = substr_count($whereClauses[count($whereClauses) - 1], '?');
        $params = array_merge($params, array_fill(0, $paramCount, $searchWildcard));
        $paramTypes .= str_repeat("s", $paramCount);
    }

    $whereClause = count($whereClauses) > 0 ? "WHERE " . implode(" AND ", $whereClauses) : "";

    // Count total records (include joins for normalized fields)
    $countQuery = "
        SELECT COUNT(*) AS total 
        FROM ob 
        JOIN ob_masterlist ON ob.emp_id = ob_masterlist.id
        LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
        LEFT JOIN units ON ob_masterlist.unit_id = units.unit_id
        LEFT JOIN heads ON ob_masterlist.head_id = heads.head_id
        $whereClause
    ";

    $stmtCount = $conn->prepare($countQuery);
    if (!$stmtCount) {
        echo json_encode([
            "status" => "error",
            "message" => "Failed to prepare count query: " . $conn->error
        ]);
        exit;
    }
    if (!empty($paramTypes)) {
        $stmtCount->bind_param($paramTypes, ...$params);
    }
    $stmtCount->execute();
    $countResult = $stmtCount->get_result();
    $totalRecords = $countResult->fetch_assoc()['total'] ?? 0;
    $totalPages = ceil($totalRecords / $limit);

    // Add LIMIT/OFFSET for main query
    $params[] = $limit;
    $params[] = $offset;
    $paramTypes .= "ii";

    // Main query with normalized fields
    $query = "
        SELECT 
            ob.OB_id AS OB_id,
            ob_masterlist.id_no AS Emp_id,
            CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name, IF(ob_masterlist.suffix IS NOT NULL AND ob_masterlist.suffix != '', CONCAT(' ', ob_masterlist.suffix), '')) AS Name,
            ob_masterlist.Position,
            offices.office_name AS Office,
            office_codes.office_code AS Office_code,
            ob.OB_seq,
            ob.OB_date_from,
            ob.OB_date_to,
            ob.Destination,
            ob.num_hrs,
            ob.Purpose,
            ob.Transpo,
            ob.time_stamp,
            ob.status,
            ob.types
        FROM ob
        JOIN ob_masterlist ON ob.emp_id = ob_masterlist.id
        LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
        LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id
        LEFT JOIN units ON ob_masterlist.unit_id = units.unit_id
        $whereClause
        ORDER BY ob.OB_id DESC
        LIMIT ? OFFSET ?
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $obData = [];
    while ($row = $result->fetch_assoc()) {
        $obData[] = $row;
    }

    echo json_encode(["status" => "success", "obData" => $obData, "totalPages" => $totalPages]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
exit;
?>
