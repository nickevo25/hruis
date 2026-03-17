<?php
header("Content-Type: application/json");
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;

if (!isset($_POST['emp_id']) || !isset($_POST['working_days'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required parameters."
    ]);
    exit;
}

$emp_id = $_POST['emp_id'];
$daysToDeduct = floatval($_POST['working_days']);
$minRemaining = 5; // Required minimum leave balance

// --------------------------------------------
// GET CURRENT LEAVE CREDITS
// --------------------------------------------
$stmt = $conn->prepare("
    SELECT vacation_leave, sick_leave 
    FROM leave_credits 
    WHERE emp_id = ?
");
$stmt->bind_param("s", $emp_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "No leave credit record found."
    ]);
    exit;
}

$row = $res->fetch_assoc();
$vl = floatval($row['vacation_leave']);
$sl = floatval($row['sick_leave']);

$stmt->close();

// --------------------------------------------
// VALIDATION LOGIC (NO DEDUCTION HERE)
// --------------------------------------------
$remainingToDeduct = $daysToDeduct;

// 1️⃣ Deduct from VL first (but must leave at least 5)
$deductFromVL = max(0, $vl - $minRemaining);

if ($deductFromVL > 0) {
    if ($remainingToDeduct <= $deductFromVL) {
        // VL can cover it fully → allowed
        echo json_encode(["status" => "allowed"]);
        exit;
    }
    $remainingToDeduct -= $deductFromVL;
}

// 2️⃣ Whatever remains must come from SL (must also leave 5)
$deductFromSL = max(0, $sl - $minRemaining);

if ($remainingToDeduct <= $deductFromSL) {
    // SL can cover remaining → allowed
    echo json_encode(["status" => "allowed"]);
    exit;
}

// 3️⃣ If still not covered → insufficient credits
echo json_encode([
    "status" => "error",
    "message" => "Insufficient leave credits for monetization. You must retain at least 5 full credits in both Vacation and Sick Leave."
]);
exit;

?>
