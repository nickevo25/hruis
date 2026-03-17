<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

$id = $_POST['plantilla_id'];
$item_no = $_POST['item_no'];
$position = $_POST['position'];
$job_grade = $_POST['job_grade'];
$salary_grade = $_POST['salary_grade'];

$sql = "UPDATE plantilla
        SET itemNo = ?, position = ?, jobGrade = ?, salaryGrade = ?
        WHERE id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssiii", $item_no, $position, $job_grade, $salary_grade, $id);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => $stmt->error
    ]);
}
$stmt->close();
?>
