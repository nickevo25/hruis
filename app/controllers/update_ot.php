<?php
header('Content-Type: application/json');

require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

// Enable mysqli exception mode for clean error handling
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // Read JSON input
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        echo json_encode(["success" => false, "message" => "Invalid JSON input"]);
        exit;
    }

    $id_no     = $input['id_no'] ?? null;
    $month     = $input['month'] ?? null;
    $year      = $input['year'] ?? date("Y");
    $OT_amount = $input['OT_amount'] ?? null;

    if (!$id_no || !$month) {
        echo json_encode(["success" => false, "message" => "Missing required fields"]);
        exit;
    }

    // Look up employee
    $stmt = $conn->prepare("SELECT id FROM ob_masterlist WHERE id_no = ?");
    $stmt->bind_param("s", $id_no);
    $stmt->execute();
    $emp = $stmt->get_result()->fetch_assoc();

    if (!$emp) {
        echo json_encode(["success" => false, "message" => "Employee not found"]);
        exit;
    }

    $emp_id = $emp['id'];

    // Insert or update OT
    $stmt2 = $conn->prepare("
        INSERT INTO overtime (emp_id, OT_amount, month, year)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE OT_amount = VALUES(OT_amount)
    ");

    $stmt2->bind_param("idii", $emp_id, $OT_amount, $month, $year);
    $stmt2->execute();

    echo json_encode(["success" => true, "message" => "OT updated successfully"]);

} catch (Exception $e) {

    // Always return valid JSON error
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
