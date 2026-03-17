<?php
// Load path and DB connection from centralized config
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

// Get request parameters
$office = isset($_GET['office']) ? $_GET['office'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : ''; // Get the status filter
$empstatus = isset($_GET['empstatus']) ? $_GET['empstatus'] : ''; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$offset = ($page - 1) * $limit;

// Initialize conditions and parameters
$whereClauses = [];
$params = [];
$paramTypes = "";

// Initialize arrays
$offices = [];
$unit = [];
$office_code = [];
$head = [];
$data = []; 
$datauser = [];
$empstatusCounts = [];
$leavedata = [];
$signatorydata = [];

// Office filter
if (!empty($office)) {
    $whereClauses[] = "offices.office_id = ?";
    $params[] = $office;
    $paramTypes .= "s";
}

// Status filter (Active / Inactive)
if (!empty($status)) {
    $whereClauses[] = "ob_masterlist.status = ?";
    $params[] = $status;
    $paramTypes .= "s";
}

// Status filter (Active / Inactive)
if (!empty($empstatus)) {
    $whereClauses[] = "ob_masterlist.emp_status = ?";
    $params[] = $empstatus;
    $paramTypes .= "s";
}

// Search filter (Matches multiple columns)
if (!empty($searchQuery)) {
            $whereClauses[] = "(
            ob_masterlist.id_no LIKE ? OR
            ob_masterlist.last_name LIKE ? OR
            ob_masterlist.first_name LIKE ? OR
            ob_masterlist.middle_name LIKE ? OR
            ob_masterlist.suffix LIKE ? OR
            ob_masterlist.Position LIKE ? OR
            ob_masterlist.assumption_date LIKE ? OR
            offices.office_name LIKE ? OR
            units.unit_name LIKE ? OR
            ob_masterlist.emp_status LIKE ? OR
            office_codes.office_code LIKE ?
        )";
    $searchWildcard = "%$searchQuery%";
    $params = array_merge($params, array_fill(0, 11, $searchWildcard));
    $paramTypes .= str_repeat("s", 11);
}

// Construct WHERE clause
$whereClause = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

$joinClause = "
    LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
    LEFT JOIN units ON ob_masterlist.unit_id = units.unit_id
    LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id
";

// Get total count of records
$countQuery = "SELECT COUNT(*) as total FROM ob_masterlist $joinClause $whereClause";
$stmtCount = $conn->prepare($countQuery);
if (!empty($paramTypes)) {
    $stmtCount->bind_param($paramTypes, ...$params);
}
$stmtCount->execute();
$countResult = $stmtCount->get_result();
$totalRecords = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit);

// Fetch paginated records
$query = "SELECT ob_masterlist.*, offices.office_name, units.unit_name, office_codes.office_code
          FROM ob_masterlist
          $joinClause
          $whereClause
          ORDER BY ob_masterlist.last_name ASC
          LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$paramTypes .= "ii";

$stmt = $conn->prepare($query);
$stmt->bind_param($paramTypes, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$obData = [];
while ($row = $result->fetch_assoc()) {
    $obData[] = $row;
}

$countStatusQuery = "SELECT status, COUNT(*) as count FROM ob_masterlist";
if (!empty($empstatus)) {
    $countStatusQuery .= " WHERE emp_status = ?";
}
$countStatusQuery .= " GROUP BY status";

$stmtStatus = $conn->prepare($countStatusQuery);
if (!empty($empstatus)) {
    $stmtStatus->bind_param("s", $empstatus);
}
$stmtStatus->execute();
$resultStatus = $stmtStatus->get_result();

$statusCounts = ["Active" => 0, "Inactive" => 0];
while ($row = $resultStatus->fetch_assoc()) {
    $statusCounts[$row["status"]] = $row["count"];
}
// Get count of Active and Inactive employees
$countStatusQuery3 = "SELECT emp_status, COUNT(*) as count FROM ob_masterlist WHERE status = 'Active' GROUP BY emp_status";
$resultStatus3 = $conn->query($countStatusQuery3);

$empstatusCounts = ["REGULAR" => 0, "CASUAL" => 0, "JOC" => 0];
while ($row = $resultStatus3->fetch_assoc()) {
    $empstatusCounts[$row["emp_status"]] = $row["count"];
}


if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $stmt = $conn->prepare("
        SELECT 
            ob.id_no, 
            ob.last_name, 
            ob.first_name, 
            ob.middle_name, 
            ob.suffix,
            ob.Position, 
            ob.office_id, 
            ofc.office_name, 
            ob.unit_id, 
            u.unit_name, 
            ob.office_code_id, 
            oc.office_code, 
            ob.emp_status, 
            ob.SG,
            ob.assumption_date,
            ob.separation_date,
            ob.monthlyRate,

            -- for normal employees
            h.head_id,
            h.emp_id AS head_emp_id,
            CONCAT(normal_head.last_name, ', ', normal_head.first_name, ' ', normal_head.middle_name, 
                IF(normal_head.suffix IS NOT NULL AND normal_head.suffix != '', 
                    CONCAT(' ', normal_head.suffix), 
                    ''
                )
                ) AS normal_head_name,

            -- check if this employee is a head
            eh.head_id AS employee_is_head_id,
            eh.lhio_head_id,

            -- if they're a head and have lhio_head_id
            CONCAT(fod_head.last_name, ', ', fod_head.first_name, ' ', fod_head.middle_name,
                IF(fod_head.suffix IS NOT NULL AND fod_head.suffix != '', 
                    CONCAT(' ', fod_head.suffix), 
                    ''
                )
                ) AS fod_head_name

        FROM ob_masterlist AS ob
        LEFT JOIN offices AS ofc ON ob.office_id = ofc.office_id
        LEFT JOIN units AS u ON ob.unit_id = u.unit_id
        LEFT JOIN office_codes AS oc ON ob.office_code_id = oc.office_code_id

        -- JOIN to get assigned head for normal employees
        LEFT JOIN heads AS h ON ob.head_id = h.head_id
        LEFT JOIN ob_masterlist AS normal_head ON h.emp_id = normal_head.id

        -- JOIN to check if this employee is a head
        LEFT JOIN heads AS eh ON eh.emp_id = ob.id

        -- if this employee is a head and has a lhio_head_id (pointing to FOD head)
        LEFT JOIN ob_masterlist AS fod_head ON eh.lhio_head_id = fod_head.id

        WHERE ob.id = ?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
    $employee = $result->fetch_assoc();

    // Normalize names
    $last_name = strtoupper($employee["last_name"]);
    $first_name = strtoupper($employee["first_name"]);
    $middle_name = strtoupper($employee["middle_name"]);
    $suffix = strtoupper($employee["suffix"]);

    // Logic to choose correct head name
    $head_name = null;

    if (!empty($employee["employee_is_head_id"])) {
        // This employee is a head
        if (!empty($employee["fod_head_name"])) {
            $head_name = $employee["fod_head_name"]; // FOD head
        } else {
            $head_name = null; // No head for this head
        }
    } else {
        // Normal employee, use normal head
        $head_name = $employee["normal_head_name"];
    }

    $data = [
        "id_no" => $employee["id_no"],
        "last_name" => $last_name,
        "first_name" => $first_name,
        "middle_name" => $middle_name,
        "suffix" => $suffix,
        "position" => $employee["Position"],
        "office_id" => $employee["office_id"],
        "office" => $employee["office_name"],
        "unit_id" => $employee["unit_id"],
        "unit" => $employee["unit_name"],
        "office_code_id" => $employee["office_code_id"],
        "office_code" => $employee["office_code"],
        "assumption_date" => $employee["assumption_date"],
        "separation_date" => $employee["separation_date"],
        "monthlyRate" => $employee["monthlyRate"],
        "emp_status" => $employee["emp_status"],
        "SG" => $employee["SG"],
        "head_name" => $head_name
    ];
}

    $stmt->close();
}

$context = isset($_GET['context']) ? $_GET['context'] : 'table'; // Default to 'table'
$searchQuery2 = isset($_GET['search2']) ? $_GET['search2'] : '';
$status2 = isset($_GET['status2']) ? $_GET['status2'] : ''; // Active or Inactive

// Initialize conditions and parameters
$whereClauses2 = [];
$params2 = [];
$paramTypes2 = "";

session_start();

$empIdFilter = "";
if (isset($_SESSION['emp_id'], $_SESSION['Usertype'])) {
    $empIdFilter = $_SESSION['emp_id'];
}

if ($context === 'manage' && !empty($empIdFilter)) {
    // Only filter by emp_id if viewing own account
    $whereClauses2[] = "users.emp_id = ?";
    $params2[] = $empIdFilter;
    $paramTypes2 .= "s";
}

// Status filter (Active / Inactive)
if (!empty($status2)) {
    $whereClauses2[] = "users.status = ?";
    $params2[] = $status2;
    $paramTypes2 .= "s";
}

// Search filter (Matches multiple columns)
if (!empty($searchQuery2)) {
    $whereClauses2[] = "(ob_masterlist.id_no LIKE ? OR ob_masterlist.last_name LIKE ? OR ob_masterlist.first_name LIKE ? OR users.user_type LIKE ? OR users.username LIKE ?)";
    $searchWildcard = "%$searchQuery2%";
    $params2 = array_merge($params2, array_fill(0, 5, $searchWildcard));
    $paramTypes2 .= str_repeat("s", 5);
}

// Construct WHERE clause
$whereClause2 = !empty($whereClauses2) ? "WHERE " . implode(" AND ", $whereClauses2) : "";

// Get total count of records
$countQuery2 = "SELECT COUNT(*) as total FROM users JOIN ob_masterlist ON users.emp_id = ob_masterlist.id $whereClause2";
$stmtCount2 = $conn->prepare($countQuery2);
if (!empty($paramTypes2)) {
    $stmtCount2->bind_param($paramTypes2, ...$params2);
}
$stmtCount2->execute();
$countResult2 = $stmtCount2->get_result();
$totalRecords2 = $countResult2->fetch_assoc()['total'];
$totalPages2 = ceil($totalRecords2 / $limit);

// Fetch paginated records
$query2 = "SELECT ob_masterlist.id_no, CONCAT(ob_masterlist.last_name, ', ',ob_masterlist.first_name, ' ', ob_masterlist.middle_name, IF(ob_masterlist.suffix IS NOT NULL AND ob_masterlist.suffix != '', CONCAT(' ', ob_masterlist.suffix), '')) AS Name,
           users.user_type, users.user_id, users.username, users.status 
           FROM users 
           JOIN ob_masterlist ON users.emp_id = ob_masterlist.id 
           $whereClause2 
           ORDER BY ob_masterlist.last_name ASC
           LIMIT ? OFFSET ?";
$params2[] = $limit;
$params2[] = $offset;
$paramTypes2 .= "ii";

$stmt2 = $conn->prepare($query2);
$stmt2->bind_param($paramTypes2, ...$params2);
$stmt2->execute(); 
$result2 = $stmt2->get_result();

$userData = [];
while ($row = $result2->fetch_assoc()) {
    $userData[] = $row;
}

// Get count of Active and Inactive employees
$countStatusQuery2 = "SELECT status, COUNT(*) as count FROM users GROUP BY status";
$resultStatus2 = $conn->query($countStatusQuery2);

$statusCounts2 = ["Active" => 0, "Inactive" => 0];
while ($row = $resultStatus2->fetch_assoc()) {
    $statusCounts2[$row["status"]] = $row["count"];
}

if (isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];

    $stmt = $conn->prepare("SELECT ob_masterlist.id_no, ob_masterlist.last_name, ob_masterlist.first_name, users.user_type, users.username FROM users JOIN ob_masterlist ON users.emp_id = ob_masterlist.id WHERE users.user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    

    if ($result->num_rows > 0) {
        $employee = $result->fetch_assoc();

        $datauser = [
            "emp_id" => $employee["id_no"],
            "last_name" => $employee["last_name"],
            "first_name" => $employee["first_name"],
            "user_type" => $employee["user_type"],
            "username" => htmlspecialchars($employee["username"]),
        ];
    }

    $stmt->close();
}

//-------------------------------------------------------------------------------------------//

// Get request parameters
$searchQuery3 = isset($_GET['search']) ? $_GET['search'] : '';
$page3 = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Fetch paginated records in descending order
$baseQuery = "SELECT ob_masterlist.id_no AS id_no, userlogs.id, userlogs.name AS name, userlogs.user_type AS user_type, userlogs.activity AS activity, userlogs.dtm AS dtm 
           FROM userlogs 
           JOIN ob_masterlist ON userlogs.emp_id = ob_masterlist.id";

$searchColumns = [
    'id_no',
    'name',
    'user_type',
    'activity',
    'dtm',
];

$result = fetchData(
    $conn,
    $baseQuery,
    $searchQuery3,
    $searchColumns,
    $page3,
    $limit,
    "dtm DESC"
);

// Now $officeCodeResult['data'], $officeCodeResult['totalPages'], $officeCodeResult['totalRecords']
$userLogs3 = $result['data'];
$totalPages3 = $result['totalPages'];

//-------------------------------------------------------------------------------------------//

// Get request parameters
$searchQuery4 = isset($_GET['search3']) ? $_GET['search3'] : '';
$page4 = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Fetch paginated records in descending order
$baseQuery = "SELECT ob_masterlist.id_no AS id_no,CONCAT(ob_masterlist.last_name, ', ',ob_masterlist.first_name, ' ', ob_masterlist.middle_name, IF(ob_masterlist.suffix IS NOT NULL AND ob_masterlist.suffix != '', CONCAT(' ', ob_masterlist.suffix), '')) AS Name, 
           leave_credits.emp_id AS emp_id, leave_credits.id, leave_credits.vacation_leave AS vacation_leave, leave_credits.sick_leave AS sick_leave, leave_credits.total AS total
           FROM leave_credits 
           JOIN ob_masterlist ON leave_credits.emp_id = ob_masterlist.id 
           ORDER BY ob_masterlist.Last_name DESC";

$searchColumns = [
    'id_no',
    'Name',
    'emp_id',
    'vacation_leave',
    'sick_leave',
    'total',
];

$result = fetchData(
    $conn,
    $baseQuery,
    $searchQuery4,
    $searchColumns,
    $page4,
    $limit
);

// Now $officeCodeResult['data'], $officeCodeResult['totalPages'], $officeCodeResult['totalRecords']
$leave = $result['data'];
$totalPages4 = $result['totalPages'];


if (isset($_GET['emp_id'])) {
    $id = $_GET['emp_id'];

    $stmt = $conn->prepare("SELECT ob_masterlist.id_no, leave_credits.vacation_leave, leave_credits.sick_leave, leave_credits.total FROM leave_credits JOIN ob_masterlist ON leave_credits.emp_id = ob_masterlist.id WHERE leave_credits.emp_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $employee = $result->fetch_assoc();

        $leavedata = [
            "id_no" => $employee["id_no"],
            "vacation_leave" => $employee["vacation_leave"],
            "sick_leave" => $employee["sick_leave"],
            "total" => $employee["total"]
        ];
    }

    $stmt->close();
}


//------------------------------------------------------------------------------------------//

// Get request parameters
$searchSignatory = isset($_GET['search3']) ? $_GET['search3'] : '';
$page= isset($_GET['page']) ? (int)$_GET['page'] : 1;
$Limit = 10;

$baseQuery = "SELECT id,first_name AS first_name, middle_name  AS middle_name, last_name  AS last_name, suffix AS suffix, key_name AS key_name
           FROM configure ";

$searchColumns = [
    'first_name',
    'middle_name',
    'last_name',
    'key_name',
];

$result = fetchData(
    $conn,
    $baseQuery,
    $searchSignatory,
    $searchColumns,
    $page,
    $Limit
);

// Now $officeCodeResult['data'], $officeCodeResult['totalPages'], $officeCodeResult['totalRecords']
$signatory = $result['data'];
$totalPages5 = $result['totalPages'];

//---------------------------------------------------------------------------------------------//

// Get request parameters
$search = isset($_GET['search4']) ? $_GET['search4'] : '';
$page= isset($_GET['page']) ? (int)$_GET['page'] : 1;
$Limit = 10;

$baseQuery = "SELECT o.office_id, o.office_name AS office_name, oc.office_code AS office_code
            FROM offices o
            JOIN office_codes oc ON o.office_code_id = oc.office_code_id";

$searchColumns = [
    'office_name',
    'office_code',
];

$result = fetchData(
    $conn,
    $baseQuery,
    $search,
    $searchColumns,
    $page,
    $Limit
);

$offices = $result['data'];
$totalPages6 = $result['totalPages'];


//---------------------------------LIST for Select---------------------------------------------//
 
 $sql = "SELECT office_code_id, office_code, description FROM office_codes";
$result = $conn->query($sql);

$office_codes = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $office_codes[] = $row;
    }
}

$sql = "SELECT office_id, office_name FROM offices";
$result = $conn->query($sql);

$office_list = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $office_list[] = $row;
    }
}


$sql = "SELECT unit_id, unit_name 
        FROM units
        WHERE unit_name IS NOT NULL AND unit_name <> ''";
$result = $conn->query($sql);

$unit_list = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $unit_list[] = $row;
    }
}

// Get office_id and unit_id safely
$office_id = $_GET['office_id'] ?? null;
$unit_id = $_GET['unit_id'] ?? null;

$head_list = [];

if (!empty($office_id)) {
    // Build base SQL
    $sql = "SELECT h.head_id, CONCAT(m.last_name, ', ',m.first_name, ' ', m.middle_name, IF(m.suffix IS NOT NULL AND m.suffix != '', CONCAT(' ', m.suffix), '')) AS head_name
            FROM heads h
            JOIN ob_masterlist m ON h.emp_id = m.id
            WHERE h.office_id = ?";
    
    $params = [$office_id];
    $types = "i";

    // Add unit condition if provided
    if (!empty($unit_id)) {
        $sql .= " AND h.unit_id = ?";
        $params[] = $unit_id;
        $types .= "i";
    }

    // Prepare and bind
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        // Fetch result
        while ($row = $result->fetch_assoc()) {
            $head_list[] = $row;
        }

        $stmt->close();
    } else {
        error_log("Prepare failed: " . $conn->error);
    }
}

$sql = "SELECT DISTINCT Position FROM ob_masterlist ORDER BY Position ASC";
$result = $conn->query($sql);

$position_list=[];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $position_list[] = $row;
    }
}

// Fetch all employees for select
$employees = [];
$empResult = $conn->query("SELECT id, first_name, middle_name, last_name, suffix FROM ob_masterlist");
while ($emp = $empResult->fetch_assoc()) {
    $employees[] = $emp;
}

//------------------- UNIT FETCH LOGIC -------------------//

// Get request parameters
$unitSearch = isset($_GET['search_unit']) ? $_GET['search_unit'] : '';
$unitPage = isset($_GET['unit_page']) ? (int)$_GET['unit_page'] : 1;
$unitLimit = isset($_GET['unit_limit']) ? (int)$_GET['unit_limit'] : 10;

// Fetch paginated records
$baseQuery = "SELECT units.unit_id, units.unit_name AS unit_name, offices.office_name AS office_name, units.office_id
              FROM units
              LEFT JOIN offices ON units.office_id = offices.office_id";

$searchColumns = [
    'office_name',
    'unit_name',
];

$result = fetchData(
    $conn,
    $baseQuery,
    $unitSearch,
    $searchColumns,
    $unitPage,
    $unitLimit,
    "office_name ASC"
);

$units = $result['data'];
$totalPagesUnit = $result['totalPages'];


//------------------- HEADS FETCH LOGIC -------------------//

$headSearch = $_GET['search_head'] ?? '';
$headPage   = isset($_GET['head_page']) ? (int)$_GET['head_page'] : 1;
$headLimit  = isset($_GET['head_limit']) ? (int)$_GET['head_limit'] : 10;

$baseQuery = "
    SELECT heads.head_id,
           heads.office_id,
           heads.unit_id,
           heads.emp_id,
           offices.office_name AS office_name,
           units.unit_name AS unit_name,
           ob_masterlist.first_name AS first_name,
           ob_masterlist.middle_name AS middle_name,
           ob_masterlist.last_name AS last_name,
           ob_masterlist.suffix AS suffix
    FROM heads
    LEFT JOIN offices ON heads.office_id = offices.office_id
    LEFT JOIN units ON heads.unit_id = units.unit_id
    LEFT JOIN ob_masterlist ON heads.emp_id = ob_masterlist.id
";

$searchColumns = [
    'office_name',
    'unit_name',
    'first_name',
    'middle_name',
    'last_name',
    'suffix'
];

$result = fetchData(
    $conn,
    $baseQuery,
    $headSearch,
    $searchColumns,
    $headPage,
    $headLimit,
    "office_name ASC"
);

// Add computed field full_name
foreach ($result['data'] as &$row) {
    $row['full_name'] = trim(
        $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'] . ' ' . $row['suffix']
    );
}
unset($row);

$heads = $result['data'];
$totalPagesHead = $result['totalPages'];


//------------------- OFFICE CODES FETCH LOGIC -------------------//

// Example for office_codes


$officeCodeSearch = isset($_GET['search_office_code']) ? $_GET['search_office_code'] : '';
$officeCodePage = isset($_GET['office_code_page']) ? (int)$_GET['office_code_page'] : 1;
$officeCodeLimit = isset($_GET['office_code_limit']) ? (int)$_GET['office_code_limit'] : 10;


$officeCodeResult = fetchPaginatedData(
    $conn,
    'office_codes',
    'office_code_id, office_code, description',
    $officeCodeSearch,
    ['office_codes.office_code', 'office_codes.description'],
    $officeCodePage,
    $officeCodeLimit
);

// Now $officeCodeResult['data'], $officeCodeResult['totalPages'], $officeCodeResult['totalRecords']
$office_codes_paginated = $officeCodeResult['data'];
$totalPagesOfficeCode = $officeCodeResult['totalPages'];


 
// Return JSON response
$response = [
    "status" => "success",
    "users" => $userData,
    "statusCounts2" => $statusCounts2,
    "totalPages2" => $totalPages2,
    "totalPages3" => $totalPages3,
    "totalPages4" => $totalPages4,
    "totalPages5" => $totalPages5,
    "totalPages6" => $totalPages6,
    "obData" => $obData,
    "totalPages" => $totalPages,
    "statusCounts" => $statusCounts, // Include counts in response
    "position_list" => $position_list,
    "data" => $data,
    "userData" => $datauser,
    "userLogs" => $userLogs3,
    "empStatus" => $empstatusCounts,
    "leave" => $leave,
    "leavedata" => $leavedata,
    "signatory" => $signatory,
    "offices" => $offices,
    "office_codes" => $office_codes,
    "office_list" => $office_list,
    "unit_list" => $unit_list,
    "units" => $units,
    "totalPagesUnit" => $totalPagesUnit,
    "heads" => $heads,
    "totalPagesHead" => $totalPagesHead,
    "employees" => $employees,
    "office_codes_paginated" => $office_codes_paginated,
    "totalPagesOfficeCode" => $totalPagesOfficeCode,
    'head_name' => $data['head_name'] ?? null,
    'head_list' => $head_list,
];

$conn->close();

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "JSON Encoding Error: " . json_last_error_msg();
    exit;
}else {
echo json_encode($response);
}
?>
