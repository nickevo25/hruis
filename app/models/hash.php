<?php
include '../models/db_connection.php';

$sql = "SELECT user_id, password FROM users WHERE type = 2";
$result = mysqli_query($conn, $sql);

while ($row = mysqli_fetch_assoc($result)) {
    $id = $row['user_id'];
    $plainPassword = $row['password'];
    
    // Hash the password
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
    
    // Update it in the database
    $update = "UPDATE users SET password = ? WHERE user_id = ? and type = 2";
    $stmt = mysqli_prepare($conn, $update);
    mysqli_stmt_bind_param($stmt, "si", $hashedPassword, $id);
    mysqli_stmt_execute($stmt);
}

echo "Passwords hashed and updated successfully.";
?>
