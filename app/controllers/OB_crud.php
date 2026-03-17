<?php
// Load path and DB connection from centralized config
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

 header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $inputData = json_decode(file_get_contents("php://input"), true);

    if (!empty($inputData['employees'])) {

        $slip_number = $inputData['slip_number'];

        // Prepare insert statement
        $stmt = $conn->prepare("INSERT INTO ob (OB_seq, Emp_id, OB_date_from, OB_date_to, Destination, num_hrs, Purpose, Transpo, types) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($inputData['employees'] as $employee) {

            // Format the date to "Month Day, Year" before binding
            $ob_date_from = date("F j, Y", strtotime($inputData['ob_date_from']));
            $ob_date_to = date("F j, Y", strtotime($inputData['ob_date_to']));

            $stmt->bind_param(
            "sssssssss", 
            $slip_number, 
            $employee['emp_id'], 
            $ob_date_from,  // Correctly formatted
            $ob_date_to,    // Correctly formatted
            $inputData['destination'],
            $inputData['num_hrs'], 
            $inputData['purpose'], 
            $inputData['mode_of_transport'],
            $inputData['type']
            );
            $stmt->execute();
        }

        $stmt->close();
        $conn->close();

        // ✅ Ensure JSON response is correctly formatted
        echo json_encode(['status' => 'success', 'message' => 'Data saved successfully.', 'slip_number' => $slip_number]);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No data received.']);
        exit;
    }
}
?>