<?php
header("Content-Type: application/json");
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'error_log.txt');

// Load path and DB connection from centralized config
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

// Default response structure
$response = ["status" => "success", "obs" => [], "offices" => [], "totalPages" => 0, "new_feedback" => false];

// Handling **Employee Search by Name** (POST)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['name'])) {
    $name = trim($_POST['name']);
    $emp_id = $_POST['emp_id'];

    $stmt = $conn->prepare("
    SELECT 
        om.id, 
        om.id_no, 
        om.Position, 
        om.unit_id, 
        u.unit_name, 
        om.head_id, 
        om.office_code_id, 
        oc.office_code, 
        om.office_id, 
        o.office_name,
        (
            SELECT CONCAT(head.first_name, ' ', head.middle_name, ' ', head.last_name, 
                IF(head.suffix IS NOT NULL AND head.suffix != '', 
                    CONCAT(' ', head.suffix), 
                    ''
                )
            )
            FROM ob_masterlist head
            WHERE head.id = (
                CASE
                    -- If employee is the local head of the office AND lhio_head_id is not null, use superior head
                    WHEN h.emp_id = om.id AND h.lhio_head_id IS NOT NULL THEN h.lhio_head_id
                    -- Otherwise, use the local head
                    ELSE h.emp_id
                END
            )
        ) AS head_name
    FROM ob_masterlist om
    LEFT JOIN units u ON om.unit_id = u.unit_id
    LEFT JOIN office_codes oc ON om.office_code_id = oc.office_code_id
    LEFT JOIN offices o ON om.office_id = o.office_id
    LEFT JOIN heads h 
        ON h.office_id = om.office_id 
       AND (h.unit_id = om.unit_id OR h.unit_id IS NULL)  -- tighter join condition
    WHERE CONCAT(om.first_name, ' ', om.middle_name, ' ', om.last_name, IF(om.suffix IS NOT NULL AND om.suffix != '', CONCAT(' ', om.suffix), '')) = ?
       OR CONCAT(om.last_name, ', ', om.first_name, ' ', om.middle_name, IF(om.suffix IS NOT NULL AND om.suffix != '', CONCAT(' ', om.suffix), '')) = ?
");
 
    $stmt->bind_param("ss", $name, $name);
    $stmt->execute();
    $result = $stmt->get_result();


    if ($row = $result->fetch_assoc()) {
        
        // Define suffixes that DO NOT require a comma
    $noCommaSuffixes = [
        'SR','JR','Sr','Jr','sr','jr',
        'II','III','IV','V',
        'JR.','SR.','Jr.','Sr.','sr.','jr.'
    ];

    // Define ALL valid suffixes (to detect real suffix)
    $allValidSuffixes = array_merge($noCommaSuffixes, [
        'MD','PhD','RN','Esq','CPA','MD.','PhD.','RN.','Esq.','CPA.'
    ]);

    if (!empty($row['head'])) {

        $parts = explode(' ', trim($row['head']));
        $lastPart = end($parts);
        $cleanSuffix = rtrim($lastPart, '.'); // remove period for matching

        // Check ONLY if lastPart is a REAL suffix
        if (in_array($lastPart, $allValidSuffixes, true) || in_array($cleanSuffix, $allValidSuffixes, true)) {

            // Remove suffix
            array_pop($parts);
            $nameBody = implode(' ', $parts);
            $suffix = $lastPart;

            // Add comma only if NOT in no-comma list
            if (!in_array($suffix, $noCommaSuffixes)) {
                $row['head'] = $nameBody . ', ' . $suffix;
            } else {
                $row['head'] = $nameBody . ' ' . $suffix;
            }

        } else {
            // No suffix → leave name as is
            $row['head'] = $row['head'];
        }
    }


        echo json_encode(["status" => "success", "employee" => $row]);
    } else {
        echo json_encode(["status" => "error", "message" => "Employee not found"]);
    }

    $stmt->close();
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['office'])) {
    $office = $_POST['office'];
    $status = 'Active';

    $stmt = $conn->prepare("
        SELECT om.id, om.last_name, om.first_name, om.middle_name, om.suffix, o.office_name
        FROM ob_masterlist om
        LEFT JOIN offices o ON om.office_id = o.office_id
        WHERE om.office_id = ? AND om.status = ?
        ORDER BY om.last_name ASC
    ");
    $stmt->bind_param("ss", $office, $status);
    $stmt->execute();
    $result = $stmt->get_result();

    $names = [];
    while ($row = $result->fetch_assoc()) {
        $id = $row["id"];
        $full_name = trim($row["last_name"] . ", " . $row["first_name"] . " " . $row["middle_name"]);
          // Add suffix only if not empty
        if (!empty($row["suffix"])) {
            $full_name .= " " . $row["suffix"];
        }
        
        $names[] = ["id" => $id, "fullname" => $full_name];
    }

    error_log("Fetched Employees for Office '$office': " . json_encode($names));
    echo json_encode(["status" => "success", "names" => $names]);
    exit();
}

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
$searchQuery = isset($_GET['search']) ? $_GET['search'] : "";
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : "";
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : "";

$offset = ($page - 1) * $limit;

$whereClauses = [];
$params = [];
$paramTypes = "";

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
        office_codes.office_code LIKE ? OR
        ob.Destination LIKE ? OR
        ob.Purpose LIKE ? OR
        ob.OB_date_from LIKE ? OR
        ob.OB_date_to LIKE ?
    )";

    $searchWildcard = "%$searchQuery%";
    $params = array_merge($params, array_fill(0, 13, $searchWildcard));
    $paramTypes .= str_repeat("s", 13);
}

// Date filter
if (!empty($dateFrom) && !empty($dateTo)) {
    $whereClauses[] = "(
        STR_TO_DATE(ob.OB_date_from, '%M %d, %Y') <= STR_TO_DATE(?, '%M %d, %Y') AND
        STR_TO_DATE(ob.OB_date_to, '%M %d, %Y') >= STR_TO_DATE(?, '%M %d, %Y')
    )";

    $params[] = $dateTo;
    $params[] = $dateFrom;
    $paramTypes .= "ss";
}
$whereClauses[] = "ob.status IN ('Approved')";
$whereSQL = count($whereClauses) > 0 ? "WHERE " . implode(" AND ", $whereClauses) : "";

// Add joins for normalized tables
$joinSQL = "
    JOIN ob_masterlist ON ob.emp_id = ob_masterlist.id
    LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
    LEFT JOIN units ON ob_masterlist.unit_id = units.unit_id
    LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id
";

// Count total records for pagination
$totalQuery = "SELECT COUNT(*) AS total FROM ob $joinSQL $whereSQL";
$stmt = $conn->prepare($totalQuery);
if (!$stmt) {
    error_log("SQL Error (COUNT query): " . $conn->error, 3, "error_log.txt");
    die("An error occurred.");
}
if (!empty($paramTypes)) {
    $stmt->bind_param($paramTypes, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$totalRow = $result->fetch_assoc();
$totalRecords = $totalRow['total'] ?? 0;

$response["totalPages"] = ceil($totalRecords / $limit);

// Fetch paginated OB data
$sql = "SELECT 
            ob_masterlist.id_no, ob_masterlist.last_name, ob_masterlist.middle_name, ob_masterlist.first_name, ob_masterlist.suffix,
            ob_masterlist.Position, ob_masterlist.office_id, offices.office_name,
            ob_masterlist.unit_id, units.unit_name,
            ob_masterlist.office_code_id, office_codes.office_code,
            ob_masterlist.head_id,
            ob.Destination,
            ob.OB_seq, ob.OB_date_from, ob.OB_date_to, ob.Purpose, ob.types
        FROM ob
        $joinSQL
        $whereSQL
        ORDER BY ob.OB_id DESC
        LIMIT ? OFFSET ?";

$params[] = $limit; 
$params[] = $offset;
$paramTypes .= "ii";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log("SQL Error (Main Query): " . $conn->error, 3, "error_log.txt");
    die("An error occurred while fetching records.");
}

$stmt->bind_param($paramTypes, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$response["obs"] = [];
while ($row = $result->fetch_assoc()) {
    $response["obs"][] = $row;
}

// Fetch distinct office ids and names for dropdown
$sql1 = "SELECT office_id, office_name FROM offices ORDER BY office_name ASC";
$result1 = $conn->query($sql1);
if ($result1->num_rows > 0) {
    while ($row = $result1->fetch_assoc()) {
        $response["offices"][] = [
            "office_id" => $row['office_id'],
            "office_name" => $row['office_name']
        ];
    }
}

$seenquery = $conn->query("SELECT COUNT(*) AS count FROM feedback WHERE seen = 0");
$row = $seenquery->fetch_assoc();
$response["new_feedback"] = ($row['count'] > 0);

$conn->close();

// Return final JSON response
echo json_encode($response);
?>