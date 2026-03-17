<?php
header('Content-Type: application/json');

require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

// Validate upload
if (!isset($_FILES['csv'])) {
    echo json_encode(["success" => false, "message" => "No CSV uploaded"]);
    exit;
}

$file = $_FILES['csv']['tmp_name'];

if (!is_uploaded_file($file)) {
    echo json_encode(["success" => false, "message" => "Invalid file upload"]);
    exit;
}

$handle = fopen($file, "r");

if (!$handle) {
    echo json_encode(["success" => false, "message" => "Failed to open CSV file"]);
    exit;
}

$rowsInserted = 0;
$rowsFailed = 0;
$unmatched = []; // <--- store unmatched id_no

// ✔ Skip header
fgetcsv($handle, 1000, ",");

while (($row = fgetcsv($handle, 1000, ",")) !== false) {

    // CSV format:
    // ID_NO , OT_AMOUNT , MONTH , YEAR(optional)

    $id_no      = trim($row[0]);
    $ot_amount  = floatval($row[1]);
    $month      = intval($row[2]);
    $year       = isset($row[3]) ? intval($row[3]) : date("Y");

    if ($id_no === "") continue;

    // Fetch employee using id_no
    $emp_sql = "SELECT id, monthlyRate FROM ob_masterlist WHERE id_no = ?";
    $stmt = $conn->prepare($emp_sql);
    $stmt->bind_param("s", $id_no);
    $stmt->execute();
    $emp_result = $stmt->get_result();

    if ($emp_result->num_rows == 0) {
        $unmatched[] = $id_no; // <--- record missing ID
        $rowsFailed++;
        continue;
    }

    $emp = $emp_result->fetch_assoc();

    $emp_id      = $emp['id'];
    $monthlyRate = $emp['monthlyRate'];

    // Insert / Update OT
    $sql = "
        INSERT INTO overtime (emp_id, OT_amount, month, year)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            OT_amount = VALUES(OT_amount)
    ";

    $stmt2 = $conn->prepare($sql);
    $stmt2->bind_param("idii", $emp_id, $ot_amount, $month, $year);

    if ($stmt2->execute()) {
        $rowsInserted++;
    } else {
        $rowsFailed++;
    }
}

fclose($handle);

echo json_encode([
    "success"   => true,
    "inserted"  => $rowsInserted,
    "failed"    => $rowsFailed,
    "unmatched" => $unmatched, // <--- send list to frontend
    "message"   => "Upload Complete"
]);
?>
