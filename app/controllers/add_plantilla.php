<?php
header('Content-Type: application/json');
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

$data = json_decode(file_get_contents("php://input"), true);

$item_no = $data['item_no'] ?? '';
$position = $data['position'] ?? '';
$job_grade = $data['job_grade'] ?? '';
$salary_grade = $data['salary_grade'] ?? '';

if (!$item_no || !$position) {
    echo json_encode(["success" => false, "message" => "Missing required fields"]);
    exit;
}

try {
    $stmt = $conn->prepare("
        INSERT INTO plantilla (itemNo, position, jobGrade, salaryGrade)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$item_no, $position, $job_grade, $salary_grade]);

    echo json_encode(["success" => true]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
?>
