<?php
session_start();

// Prevent browser from caching login page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Load path and DB connection from centralized config
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

// Secure Input Handling
$un = trim($_POST['UN']);
$pw = trim($_POST['PW']);

// Prepare and execute query
$sql = "SELECT ob_masterlist.first_name, ob_masterlist.emp_status, offices.office_name, basic_info.photo_path, users.emp_id, users.user_type, users.status, users.password, users.type
        FROM users
        JOIN ob_masterlist ON users.emp_id = ob_masterlist.id
        JOIN offices ON offices.office_id = ob_masterlist.office_id
        LEFT JOIN basic_info ON basic_info.emp_id = ob_masterlist.id
        WHERE users.username = ?";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt === false) {
    die("MySQL prepare failed: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "s", $un);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Fetch all matching users
$users = [];
while ($row = mysqli_fetch_assoc($result)) {
    $users[] = $row;
}

// Debugging
error_log("User data: " . print_r($users, true));

// Loop to match password
$matchedUser = null;
foreach ($users as $user) {
    if (password_verify($pw, $user['password'])) {
        $matchedUser = $user;
        break;
    }
}

if ($matchedUser) {
    $emp_id = $matchedUser['emp_id'];
    $user_fname = $matchedUser['first_name'];
    $user_type = $matchedUser['user_type'];
    $status = $matchedUser['status'];
    $type = $matchedUser['type'];
    $emp_status = $matchedUser['emp_status'];
    $office = $matchedUser['office_name'];
    $photo_path = $matchedUser['photo_path'];

    if ($status === "Active") {
        // Log activity
        $act = "Logged In";
        $sql2 = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity) VALUES (?, ?, NOW(), ?, ?)";
        $stmt2 = mysqli_prepare($conn, $sql2);
        mysqli_stmt_bind_param($stmt2, "isss", $emp_id, $user_fname, $user_type, $act);
        mysqli_stmt_execute($stmt2);

        // Set Session
        $_SESSION['emp_id'] = $emp_id;
        $_SESSION['username'] = $user_fname;
        $_SESSION['Usertype'] = $user_type;
        $_SESSION['type'] = $type;
        $_SESSION['emp_status'] = $emp_status;
        $_SESSION['office_name'] = $office;   
        $_SESSION['photo_path'] = $photo_path;  

        // Set Cookie for 5 seconds
        setcookie("loggedin", date("F jS - g:i a"), time() + 5);

        // Redirect based on role and type
        if ($user_type === 'Super Admin' || $user_type === 'Admin') {
            header("Location: " . view_url('home.php'));
        } elseif ($user_type === 'User') {
            header("Location: " . view_url('home.php'));
        } else {
            header("Location: " . view_url('hris.php'));
        }
        exit;
    } else {
        echo "<script>
            alert('Your account is inactive. Please contact the administrator.');
            window.location.href = '" . view_url('hris.php') . "';
        </script>";
    }
} else {
    echo "<script>
        alert('Invalid credentials! Redirecting to login.');
        window.location.href = '" . view_url('hris.php') . "';
    </script>";
    exit;
}

mysqli_close($conn);
?>
