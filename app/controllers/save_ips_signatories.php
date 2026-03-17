<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: application/json');

// Read JSON body
$input = json_decode(file_get_contents("php://input"), true);

$emp_id = $input['emp_id'] ?? null;
$year = $input['year'] ?? null;
$direct_supervisor_id = $input['direct_supervisor_id'] ?? null;
$higher_supervisor_id = $input['higher_supervisor_id'] ?? null;

// Basic validation
if (
    !$emp_id ||
    !$year ||
    !$direct_supervisor_id ||
    !$higher_supervisor_id
) {
    echo json_encode([
        "success" => false,
        "message" => "Missing required fields."
    ]);
    exit;
}

try {

    /**
     * Insert or update (emp_id + year is UNIQUE)
     */
    $sql = "
        INSERT INTO ips_signatories
            (emp_id, performance_year, direct_supervisor_id, higher_supervisor_id)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            direct_supervisor_id = VALUES(direct_supervisor_id),
            higher_supervisor_id = VALUES(higher_supervisor_id),
            updated_at = CURRENT_TIMESTAMP
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        echo json_encode([
            "success" => false,
            "message" => $conn->error
        ]);
        exit;
    }
    
    $stmt->bind_param(
        "iiii",
        $emp_id,
        $year,
        $direct_supervisor_id,
        $higher_supervisor_id
    );

    $stmt->execute();

    echo json_encode([
        "success" => true
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
?>