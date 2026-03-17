<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['emp_id'])) {
    header("Location: hris.php"); // Redirect if not logged in
    exit();
} else {
    $emp_id = $_SESSION['emp_id'];
    $uname = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}  

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    try {

        switch ($action) {

            /* =========================================================
               1️⃣ UPDATE USERNAME
            ========================================================= */
            case 'update_username':

                $username  = $_POST['username'] ?? '';
                $emp_id    = $_POST['emp_id'] ?? '';
                $user_type = $_POST['user_type'] ?? '';

                $stmt = $conn->prepare("UPDATE users SET username = ? WHERE emp_id = ? AND user_type = ?");
                if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);

                $stmt->bind_param("sis", $username, $emp_id, $user_type);

                if (!$stmt->execute()) {
                    throw new Exception("Failed to update username.");
                }

                echo json_encode(["status" => "success"]);
                exit();


            /* =========================================================
               2️⃣ UPDATE PASSWORD
            ========================================================= */
            case 'update_password':

                $password  = $_POST['password'] ?? '';
                $emp_id    = $_POST['emp_id'] ?? '';
                $user_type = $_POST['user_type'] ?? '';

                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE emp_id = ? AND user_type = ?");
                if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);

                $stmt->bind_param("sis", $hashed_password, $emp_id, $user_type);

                if (!$stmt->execute()) {
                    throw new Exception("Failed to update password.");
                }

                echo json_encode(["status" => "success"]);
                exit();


            /* =========================================================
            3️⃣ EDIT LEAVE (NO CREDIT CHANGES – MRATU HANDLES CREDITS)
            ========================================================== */
            case 'edit_leave':

                $leaveSeq = $_POST['leave_seq'] ?? '';
                $newDates = $_POST['inclusive_dates'] ?? '';
                $newDays  = intval($_POST['num_day'] ?? 0);

                if (!$leaveSeq || !$newDates || $newDays <= 0) {
                    throw new Exception("Invalid input data.");
                }

                $conn->begin_transaction();

                try {

                    /* 🔒 Lock Leave Row (Any Status) */
                    $stmt = $conn->prepare("
                        SELECT leave_seq
                        FROM leave_application
                        WHERE leave_seq = ?
                        FOR UPDATE
                    ");
                    if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);

                    $stmt->bind_param("s", $leaveSeq);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows === 0) {
                        throw new Exception("Leave record not found.");
                    }

                    /* ✅ Just update leave details */
                    $update = $conn->prepare("
                        UPDATE leave_application
                        SET inclusive_dates = ?, num_day = ?
                        WHERE leave_seq = ?
                    ");
                    if (!$update) throw new Exception("Update prepare failed.");

                    $update->bind_param("sis", $newDates, $newDays, $leaveSeq);

                    if (!$update->execute()) {
                        throw new Exception("Failed to update leave.");
                    }

                    /*
                    OPTIONAL:
                    If you are using snapshot logs for PDF display,
                    update the snapshot record instead of creating credit logs
                    */
                    $updateSnapshot = $conn->prepare("
                        UPDATE leave_credits_logs
                        SET action = 'EDITED'
                        WHERE alaNum = ?
                        AND action IN ('PENDING_COMPUTE','APPROVED')
                    ");
                    $updateSnapshot->bind_param("s", $leaveSeq);
                    $updateSnapshot->execute();

                    $conn->commit();

                    echo json_encode(["status" => "success"]);
                    exit();

                } catch (Exception $e) {

                    $conn->rollback();

                    echo json_encode([
                        "status" => "error",
                        "message" => $e->getMessage()
                    ]);
                    exit();
                }

            default:
                throw new Exception("Invalid action.");
        }

    } catch (Exception $e) {

        if ($conn->errno) {
            $conn->rollback();
        }

        echo json_encode([
            "status" => "error",
            "message" => $e->getMessage()
        ]);
        exit();
    }
}
 ?>