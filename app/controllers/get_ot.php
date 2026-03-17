<?php
header('Content-Type: application/json');

require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

// GET selected year
$year = isset($_GET['year']) ? intval($_GET['year']) : date("Y");

// ------------------------------------
// 1) GET all distinct years in overtime table
// ------------------------------------
$yearsQuery = $conn->query("SELECT DISTINCT year FROM overtime ORDER BY year ASC");

$years = [];
while ($row = $yearsQuery->fetch_assoc()) {
    $years[] = intval($row['year']);
}

// If no years exist yet, default from 2025 → current year+1
if (empty($years)) {
    $start = 2025;
    $current = date("Y") + 1;
    for ($y = $start; $y <= $current; $y++) {
        $years[] = $y;
    }
}

// ------------------------------------
// 2) Main OT query
// ------------------------------------
$sql = "
SELECT 
    m.id_no,
    CONCAT(
        m.last_name, ', ', m.first_name,
        IF(m.middle_name IS NOT NULL AND m.middle_name != '', CONCAT(' ', m.middle_name), ''),
        IF(m.suffix IS NOT NULL AND m.suffix != '', CONCAT(' ', m.suffix), '')
    ) AS name,
    m.monthlyRate,
    m.emp_status,

    COALESCE(SUM(CASE WHEN o.month = 1 THEN o.OT_amount END), 0) AS Jan,
    COALESCE(SUM(CASE WHEN o.month = 2 THEN o.OT_amount END), 0) AS Feb,
    COALESCE(SUM(CASE WHEN o.month = 3 THEN o.OT_amount END), 0) AS Mar,
    COALESCE(SUM(CASE WHEN o.month = 4 THEN o.OT_amount END), 0) AS Apr,
    COALESCE(SUM(CASE WHEN o.month = 5 THEN o.OT_amount END), 0) AS May,
    COALESCE(SUM(CASE WHEN o.month = 6 THEN o.OT_amount END), 0) AS Jun,
    COALESCE(SUM(CASE WHEN o.month = 7 THEN o.OT_amount END), 0) AS Jul,
    COALESCE(SUM(CASE WHEN o.month = 8 THEN o.OT_amount END), 0) AS Aug,
    COALESCE(SUM(CASE WHEN o.month = 9 THEN o.OT_amount END), 0) AS Sep,
    COALESCE(SUM(CASE WHEN o.month = 10 THEN o.OT_amount END), 0) AS Oct,
    COALESCE(SUM(CASE WHEN o.month = 11 THEN o.OT_amount END), 0) AS Nov,
    COALESCE(SUM(CASE WHEN o.month = 12 THEN o.OT_amount END), 0) AS `Dec`,

    COALESCE(SUM(o.OT_amount), 0) AS total_ot,
    (m.monthlyRate * 12 / 2) AS threshold,
    (m.monthlyRate * 12) AS annual_rate,
    (m.monthlyRate * 12 / 2) - COALESCE(SUM(o.OT_amount), 0) AS remaining

FROM ob_masterlist m
LEFT JOIN overtime o 
    ON m.id = o.emp_id AND o.year = $year
GROUP BY m.id
ORDER BY m.last_name, m.first_name
";

$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

// ------------------------
// OUTPUT JSON
// ------------------------
echo json_encode([
    "years" => $years,
    "selectedYear" => $year,
    "data" => $data
]);
