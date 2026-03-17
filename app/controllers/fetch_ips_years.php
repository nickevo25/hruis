<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

$emp_id = $_GET['emp_id'] ?? null;

if (!$emp_id) {
    echo json_encode(["years" => []]);
    exit;
}

$sql = "
    SELECT DISTINCT YEAR(created_at) AS year
    FROM ips
    WHERE emp_id = ?
    ORDER BY year DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $emp_id);
$stmt->execute();

$res = $stmt->get_result();

$years = [];
while ($row = $res->fetch_assoc()) {
    $years[] = (int)$row['year'];
}

echo json_encode([
    "years" => $years
]);
?>