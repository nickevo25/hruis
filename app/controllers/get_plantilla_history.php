<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

header("Content-Type: application/json");

if (!isset($_GET['plantilla_id'])) {
    echo json_encode(["error" => "Missing plantilla_id"]);
    exit;
}

$plantilla_id = intval($_GET['plantilla_id']);

/* -------------------------------------------
    1. GET PLANTILLA DETAILS
-------------------------------------------- */
$sql_plantilla = "
    SELECT id, itemNo, position, jobGrade, salaryGrade
    FROM plantilla
    WHERE id = $plantilla_id
    LIMIT 1
";

$plantilla_result = $conn->query($sql_plantilla);
$plantilla = $plantilla_result->fetch_assoc();


/* -------------------------------------------
    2. GET HISTORY (CURRENT + PAST HOLDERS)
-------------------------------------------- */
$sql_history = "
SELECT 
    h.id,
    h.startDate,
    h.endDate,
    m.first_name,
    m.last_name,
    CONCAT(
        m.last_name, ', ', m.first_name,
        IF(m.middle_name IS NOT NULL AND m.middle_name != '', CONCAT(' ', m.middle_name), ''),
        IF(m.suffix IS NOT NULL AND m.suffix != '', CONCAT(' ', m.suffix), '')
    ) AS fullName
FROM emp_plantilla_history h
LEFT JOIN ob_masterlist m ON h.emp_id = m.id
WHERE h.plantilla_id = $plantilla_id
ORDER BY h.endDate DESC
";

$history_result = $conn->query($sql_history);

$history = [];
while ($row = $history_result->fetch_assoc()) {

    // Convert NULL to "Present"
    if ($row['endDate'] === 'CURRENT DATE' || is_null($row['endDate'])) {
        $row['endDate'] = "Present";
    }

    $history[] = $row;
}

/* -------------------------------------------
    3. FINAL OUTPUT
-------------------------------------------- */
echo json_encode([
    "plantilla" => $plantilla,
    "history"   => $history
], JSON_PRETTY_PRINT);
    