<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: application/json');

/* =========================================================
   INPUTS
========================================================= */
$emp_id = $_GET['emp_id'] ?? null;
$year   = $_GET['year']   ?? null;

if (!$emp_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing employee ID"
    ]);
    exit;
}

/* =========================================================
   EMPLOYEE INFO
========================================================= */
$sqlEmp = "
    SELECT 
        CONCAT(
            ob.first_name, ' ',
            IFNULL(CONCAT(ob.middle_name, ' '), ''),
            ob.last_name
        ) AS name,
        ob.Position AS position,
        o.office_name AS office
    FROM ob_masterlist ob
    LEFT JOIN offices o ON ob.office_id = o.office_id
    WHERE ob.id = ?
";

$stmtEmp = $conn->prepare($sqlEmp);
$stmtEmp->bind_param("i", $emp_id);
$stmtEmp->execute();
$employee = $stmtEmp->get_result()->fetch_assoc();

if (!$employee) {
    echo json_encode([
        "status" => "error",
        "message" => "Employee not found"
    ]);
    exit;
}

/* =========================================================
   PERFORMANCE YEAR
   - If year is passed → use it
   - Else → use latest IPS year
========================================================= */
if ($year) {

    $perfYear = (int) $year;

} else {

    $sqlYear = "
        SELECT YEAR(MAX(created_at)) AS perf_year
        FROM ips
        WHERE emp_id = ?
    ";

    $stmtYear = $conn->prepare($sqlYear);
    $stmtYear->bind_param("i", $emp_id);
    $stmtYear->execute();
    $yearRow = $stmtYear->get_result()->fetch_assoc();

    $perfYear = $yearRow['perf_year'] ?? date('Y');
}

/* =========================================================
   MULTIPLIERS
========================================================= */
$ratingMultipliers = [
    'O'  => 1.30,
    'VS' => 1.15,
    'S'  => 1.00,
    'US' => 0.51,
    'P'  => 0.50
];


/* =========================================================
   IPS RECORDS (FILTERED BY YEAR)
========================================================= */
$sql = "
    SELECT
        id,
        perspective,
        objective,
        responsible,

        /* SUCCESS INDICATORS */
        measure,
        target,
        weight,
        scenario,
        adj_rating,

        /* TARGET ADJUSTMENTS */
        adjusted_measure,
        adjusted_target,
        adjusted_weight,
        adjusted_scenario,
        adjusted_rating,

        /* TARGET RATING */
        result_rating,
        result_percent

    FROM ips
    WHERE emp_id = ?
      AND YEAR(created_at) = ?
    ORDER BY perspective, objective, id ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $emp_id, $perfYear);
$stmt->execute();

$result  = $stmt->get_result();
$records = [];
$totalInitial = 0;
$uniqueTotals = [];

while ($row = $result->fetch_assoc()) {

    /* -------------------------------
    SUCCESS INDICATOR SCORE
    -------------------------------- */
    $siWeight = (float) str_replace('%', '', $row['weight']);
    $siMult   = $ratingMultipliers[$row['adj_rating']] ?? 1.00;
    $row['resultant_score'] = round($siWeight * $siMult, 2);

    /* -------------------------------
    TARGET ADJUSTMENT SCORE
    -------------------------------- */
    $taWeight = (float) str_replace('%', '', $row['adjusted_weight']);
    $taMult   = $ratingMultipliers[$row['adjusted_rating']] ?? 1.00;
    $row['adjusted_resultant_score'] = round($taWeight * $taMult, 2);

    /* -------------------------------
    INITIAL RESULT (PER ROW)
    -------------------------------- */
    $row['result_initial'] = $row['adjusted_resultant_score'];
    $row['result_final']   = null;

    /* -------------------------------
    TOTAL INITIAL (UNIQUE PER
    perspective + objective)
    -------------------------------- */
    $key = trim($row['perspective']) . '|' . trim($row['objective']);

    if (!isset($uniqueTotals[$key])) {
        $uniqueTotals[$key] = true;
        $totalInitial += $row['result_initial'];
    }

    $records[] = $row;
}

$officeRatingCode  = '';
$officeRatingLabel = '';

if ($totalInitial >= 130) {
    $officeRatingCode  = 'O';
    $officeRatingLabel = 'Outstanding';
} elseif ($totalInitial >= 115) {
    $officeRatingCode  = 'VS';
    $officeRatingLabel = 'Very Satisfactory';
} elseif ($totalInitial >= 100) {
    $officeRatingCode  = 'S';
    $officeRatingLabel = 'Satisfactory';
} elseif ($totalInitial >= 51) {
    $officeRatingCode  = 'US';
    $officeRatingLabel = 'Unsatisfactory';
} else {
    $officeRatingCode  = 'P';
    $officeRatingLabel = 'Poor';
}

/* =========================================================
   RESPONSE
========================================================= */
echo json_encode([
    "status" => "success",
    "employee" => $employee,
    "year" => $perfYear,
    "records" => $records,

    // ✅ NEW
    "total_initial" => round($totalInitial, 2),
    "office_rating_code" => $officeRatingCode,
    "office_rating_label" => $officeRatingLabel
]);