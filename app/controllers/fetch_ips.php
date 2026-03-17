<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: application/json');

/* =========================================================
   INPUTS
========================================================= */
$emp_id      = $_GET['emp_id'] ?? null;
$perspective = $_GET['perspective'] ?? null;
$year        = $_GET['year'] ?? null;

if (!$emp_id || !$perspective) {
    echo json_encode(["records" => []]);
    exit;
}

/* =========================================================
   DETERMINE PERFORMANCE YEAR
   - Use provided year
   - Else use latest IPS year
========================================================= */
if ($year) {

    $perfYear = (int) $year;

} else {

    $sqlYear = "
        SELECT YEAR(MAX(created_at)) AS perf_year
        FROM ips
        WHERE emp_id = ?
          AND perspective = ?
    ";

    $stmtYear = $conn->prepare($sqlYear);
    $stmtYear->bind_param("is", $emp_id, $perspective);
    $stmtYear->execute();

    $yearRow  = $stmtYear->get_result()->fetch_assoc();
    $perfYear = $yearRow['perf_year'] ?? date('Y');
}

/* =========================================================
   RATING → MULTIPLIER MAP
========================================================= */
$ratingMultiplier = [
    'O'  => 1.30,
    'VS' => 1.50,
    'S'  => 1.00,
    'US' => 0.51,
    'P'  => 0.50
];

/* =========================================================
   YEAR RANGE (Option 2)
========================================================= */
$startDate = "$perfYear-01-01 00:00:00";
$endDate   = ($perfYear + 1) . "-01-01 00:00:00";

/* =========================================================
   FETCH IPS RECORDS
========================================================= */
$sql = "
    SELECT *
    FROM ips
    WHERE emp_id = ?
      AND perspective = ?
      AND created_at >= ?
      AND created_at < ?
    ORDER BY objective, measure
";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "isss",
    $emp_id,
    $perspective,
    $startDate,
    $endDate
);
$stmt->execute();

$res  = $stmt->get_result();
$rows = [];

/* =========================================================
   COMPUTE DERIVED VALUES
========================================================= */
while ($row = $res->fetch_assoc()) {

    $adjustedWeight = 0;
    if (!empty($row['adjusted_weight'])) {
        $adjustedWeight = floatval(str_replace(',', '', $row['adjusted_weight']));
    }

    $adjustedRating = $row['adjusted_rating'] ?? null;
    $resultInitial  = null;

    if (
        $adjustedWeight > 0 &&
        $adjustedRating &&
        isset($ratingMultiplier[$adjustedRating])
    ) {
        $resultInitial = $adjustedWeight * $ratingMultiplier[$adjustedRating];
    }

    $row['result_initial'] = $resultInitial;

    $rows[] = $row;
}

/* =========================================================
   RESPONSE
========================================================= */
echo json_encode([
    "year"    => $perfYear,
    "records" => $rows
]);
