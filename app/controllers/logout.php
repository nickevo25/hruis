<?php
session_start();

// Load path and DB connection from centralized config
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;


if (isset($_SESSION['emp_id'])) {
    $emp_id = $_SESSION['emp_id'];

    // Use prepared statement to fetch user details
    $get_user = "SELECT ob_masterlist.first_name, users.user_type 
                 FROM users 
                 JOIN ob_masterlist ON users.emp_id = ob_masterlist.id 
                 WHERE users.emp_id = ?";
    $stmt = $conn->prepare($get_user);
    $stmt->bind_param("i", $emp_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        $user_fname = $user['first_name'];
        $user_type = $user['user_type'];

        // Log activity using prepared statement
        $act = "Logged Out";
        $log_sql = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity) 
                    VALUES (?, ?, NOW(), ?, ?)";
        $stmt2 = $conn->prepare($log_sql);
        $stmt2->bind_param("isss", $emp_id, $user_fname, $user_type, $act);
        $stmt2->execute();
    }

    // Destroy session and redirect
    session_unset();
    session_destroy();
    header("Location: " . HRIS_PAGE);
    exit();
} else {
    echo "No session active.";
}
