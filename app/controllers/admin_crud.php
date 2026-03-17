<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['emp_id'])) {
    header("Location: hris.php"); // Redirect if not logged in
    exit();
} elseif (isset($_SESSION['Usertype']) && $_SESSION['Usertype'] === 'User') {
    header("Location: leave.php"); // Redirect if logged in as User
    exit();
} else {
    $emp_id = $_SESSION['emp_id'];
    $uname = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}


if (
    isset(
        $_POST['id_no'], $_POST['last_name'], $_POST['first_name'], $_POST['middle_name'], $_POST['suffix'],
        $_POST['position'], $_POST['SG'], $_POST['office'], $_POST['office_code'], $_POST['head_id']
    )
) {
    $id = $_POST['id'] ?? null;
    $id_no = $_POST['id_no'];
    $last_name = strtoupper(trim($_POST['last_name']));
    $first_name = strtoupper(trim($_POST['first_name']));
    $middle_name = strtoupper(trim($_POST['middle_name']));
    $suffix = strtoupper(trim($_POST['suffix']));
    $position = $_POST['position'];
    $emp_status = $_POST['emp_status'] ?? null;
    $rate = $_POST['rate'] ?? null;
    $SG = $_POST['SG'];
    $office = $_POST['office'];
    $assumption = !empty($_POST['assumption']) ? date("n/j/Y", strtotime($_POST['assumption'])) : null;
    $separation = !empty($_POST['separation']) ? date("n/j/Y", strtotime($_POST['separation'])) : null;
    $unit = !empty($_POST['unit']) ? $_POST['unit'] : null;
    $office_code = $_POST['office_code'];
    $head_id = $_POST['head_id'] ?? null;

    function checkIfEmployeeIsHead($id_no, $conn) {
        $stmt = $conn->prepare("
            SELECT h.head_id 
            FROM heads h
            JOIN ob_masterlist ob ON ob.id = h.emp_id
            WHERE ob.id_no = ?
        ");
        $stmt->bind_param("i", $id_no);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

   function getAppropriateHeadId($conn, $office, $unit, $id_no) {
        // Check if the employee is a head
        if (checkIfEmployeeIsHead($id_no, $conn)) {
            return null;
        }

        // Try to get unit-level head first (if unit is set)
        if (!empty($unit)) {
            $stmt = $conn->prepare("SELECT h.head_id FROM heads h WHERE h.office_id = ? AND h.unit_id = ?");
            $stmt->bind_param("ii", $office, $unit);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                return $row['head_id'];
            }
        }

        // Try to get office-level head (unit_id is NULL)
        $stmt = $conn->prepare("SELECT h.head_id FROM heads h WHERE h.office_id = ? AND h.unit_id IS NULL");
        $stmt->bind_param("i", $office);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            return $row['head_id'];
        }


        return null;
    }

    // Always recalculate head_id based on logic
    $head_id = getAppropriateHeadId($conn, $office, $unit, $id_no);

    // Check if ID number already exists (excluding the current record in case of update)
    if ($id) {
        $stmt = $conn->prepare("SELECT id FROM ob_masterlist WHERE id_no = ? AND id != ?");
        $stmt->bind_param("ii", $id_no, $id);
    } else {
        $stmt = $conn->prepare("SELECT id FROM ob_masterlist WHERE id_no = ?");
        $stmt->bind_param("i", $id_no);
    }

    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "ID number already exists."]);
        $stmt->close();
        exit;
    }
    $stmt->close();

    if ($id) {
        // Update existing record
        $stmt = $conn->prepare("UPDATE ob_masterlist SET id_no = ?, last_name = ?, first_name = ?, middle_name = ?, suffix = ?, Position = ?, office_id = ?, unit_id = ?, office_code_id = ?, head_id = ?, assumption_date = ?, monthlyRate = ?, separation_date = ?, emp_status = ?, SG = ? WHERE id = ?");
        $stmt->bind_param(
            "isssssiiiisssssi",
            $id_no, $last_name, $first_name, $middle_name, $suffix, $position,
            $office, $unit, $office_code, $head_id, $assumption, $rate, $separation, $emp_status, $SG, $id
        );

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Employee updated successfully.']);

            // Log activity
            $name = trim($last_name . ", " . $first_name . " " . $middle_name);
            $act = "Updated the record of $name";
            $sql2 = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity) VALUES (?, ?, NOW(), ?, ?)";
            $stmt2 = $conn->prepare($sql2);
            if ($stmt2) {
                $stmt2->bind_param("isss", $emp_id, $uname, $user_type, $act);
                if (!$stmt2->execute()) {
                    error_log("Failed to log activity: " . $stmt2->error);
                }
                $stmt2->close();
            } else {
                error_log("Prepared statement error: " . $conn->error);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Update error: " . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // Insert new record
    $stmt = $conn->prepare("INSERT INTO ob_masterlist 
        (id_no, last_name, first_name, middle_name, suffix, Position, office_id, unit_id, office_code_id, head_id, assumption_date, monthlyRate, emp_status, SG) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param(
        "isssssiiiissss",
        $id_no,
        $last_name,
        $first_name,
        $middle_name,
        $suffix,
        $position,
        $office,
        $unit,
        $office_code,
        $head_id,
        $assumption,
        $rate,
        $emp_status,
        $SG
    );

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Employee added successfully.']);

        // Log activity
        $name = trim($last_name . ", " . $first_name . " " . $middle_name);
        $act = "Added a new record of $name";
        $sql2 = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity) VALUES (?, ?, NOW(), ?, ?)";
        $stmt2 = $conn->prepare($sql2);
        if ($stmt2) {
            $stmt2->bind_param("isss", $emp_id, $uname, $user_type, $act);
            if (!$stmt2->execute()) {
                error_log("Failed to log activity: " . $stmt2->error);
            }
            $stmt2->close();
        } else {
            error_log("Prepared statement error: " . $conn->error);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Insert error: " . $stmt->error]);
    }

    $stmt->close();
    exit;
}



if (isset($_POST['id_no'], $_POST['status'])) {
    $id_no  = $_POST['id_no'];
    $status = $_POST['status'];
    $name   = $_POST['name'];
    $did    = $_POST['act'];
    $sepRaw = $_POST['separation_date'] ?? null;   // may not be set

    // Only allow deactivation when a separation date is given
    if ($status === 'Inactive') {
        if (empty($sepRaw)) {
            echo json_encode([
                "status"  => "error",
                "message" => "Separation date is required to deactivate an employee."
            ]);
            exit;
        }

        // Convert to mm/dd/yyyy string
        $sepDate = date("m/d/Y", strtotime($sepRaw));
    } else {
        $sepDate = null; // keep null if not deactivating
    }

    // --- Update ob_masterlist ---
    $stmt = $conn->prepare("
        UPDATE ob_masterlist 
        SET Status = ?, separation_date = ?
        WHERE id_no = ?
    ");
    $stmt->bind_param("ssi", $status, $sepDate, $id_no);

    // --- Update users table as before ---
    $stmt2 = $conn->prepare("
        UPDATE users 
        SET users.status = ? 
        WHERE users.emp_id = (
            SELECT id FROM ob_masterlist WHERE id_no = ?
        )
    ");
    $stmt2->bind_param("si", $status, $id_no);
    $stmt2->execute();

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Status updated successfully."]);

        // Log Activity
        $act = "$did the status of $name";
        $sql2 = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity)
                 VALUES (?, ?, NOW(), ?, ?)";
        $stmtLog = $conn->prepare($sql2);
        if ($stmtLog) {
            $stmtLog->bind_param("isss", $emp_id, $uname, $user_type, $act);
            if (!$stmtLog->execute()) {
                error_log("Failed to log activity: " . $stmtLog->error);
            }
            $stmtLog->close();
        } else {
            error_log("Prepared statement error: " . $conn->error);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Database error: " . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
    exit;
}


//----------------------------------------------------------------------------------------------------------//


// Check if all required fields are provided
if (isset($_POST['emp_id'], $_POST['fname'], $_POST['lname'], $_POST['user_type'], $_POST['password'], $_POST['username'])) {
    $id = $_POST['id'] ?? null; // Handle cases where id is not provided
    $id_no = $_POST['emp_id'];
    $fname = strtoupper($_POST['fname']);
    $lname = $_POST['lname'];
    $user_type = $_POST['user_type'];
    $username = $_POST['username'];
    $password = $_POST['password'] ?? '';
    $hashed_password = null; // default to null

    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    };

    // Check for duplicate emp_id (id_no from ob_masterlist), regardless of user_type
    if ($id) {
        // Exclude the current record when updating
        $stmt = $conn->prepare("SELECT users.user_id 
                                FROM users 
                                JOIN ob_masterlist ON users.emp_id = ob_masterlist.id 
                                WHERE ob_masterlist.id_no = ? AND users.user_id != ?");
        $stmt->bind_param("ii", $id_no, $id);
    } else {
        $stmt = $conn->prepare("SELECT users.user_id 
                                FROM users 
                                JOIN ob_masterlist ON users.emp_id = ob_masterlist.id 
                                WHERE ob_masterlist.id_no = ?");
        $stmt->bind_param("i", $id_no);
    }

    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "ID number already exists."]);
        $stmt->close();
        exit;
    }
    $stmt->close();


    // Check if record exists for update
    if ($id) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->close();

            if (!empty($password)) {
                // Password provided → hash and update it
                $stmt = $conn->prepare("UPDATE users SET user_type = ?, username = ?, password = ? WHERE user_id = ?");
                $stmt->bind_param("sssi", $user_type, $username, $hashed_password, $id);
            } else {
                // No password provided → skip password update
                $stmt = $conn->prepare("UPDATE users SET user_type = ?, username = ? WHERE user_id = ?");
                $stmt->bind_param("ssi", $user_type, $username, $id);
            }

            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Employee updated successfully.']);

                // Log Activity (unchanged)
                $act = "Updated the account of $fname $lname";
                $sql2 = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity) VALUES (?, ?, NOW(), ?, ?)";
                $stmt2 = $conn->prepare($sql2);
                if ($stmt2) {
                    $stmt2->bind_param("isss", $emp_id, $uname, $user_type, $act);
                    if (!$stmt2->execute()) {
                        error_log("Failed to log activity: " . $stmt2->error);
                    }
                    $stmt2->close();
                } else {
                    error_log("Prepared statement error: " . $conn->error);
                }
            } else {
                echo json_encode(["status" => "error", "message" => "Update error: " . $stmt->error]);
            }
            $stmt->close();
            exit;
        }
        $stmt->close();
    }

    // Fetch the actual emp_id from ob_masterlist using id_no
    $stmt_lookup = $conn->prepare("SELECT id, first_name, last_name FROM ob_masterlist WHERE id_no = ?");
    $stmt_lookup->bind_param("i", $id_no);
    $stmt_lookup->execute();
    $result = $stmt_lookup->get_result();

    if ($row = $result->fetch_assoc()) {
        $actual_emp_id = $row['id'];
        $fname = $row['first_name'];
        $lname = $row['last_name'];
        $name = "$fname $lname";

        // Insert new record
        $stmt = $conn->prepare("INSERT INTO users (emp_id, user_type, username, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $actual_emp_id, $user_type, $username, $hashed_password);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Employee added successfully.']);

            // Log Activity
            $act = "Added a new account: $name";
            $sql2 = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity) VALUES (?, ?, NOW(), ?, ?)";
            $stmt2 = $conn->prepare($sql2);
            if ($stmt2) {
                $stmt2->bind_param("isss", $emp_id, $uname, $user_type, $act);
                if (!$stmt2->execute()) {
                    error_log("Failed to log activity: " . $stmt2->error);
                }
                $stmt2->close();
            } else {
                error_log("Prepared statement error (userlogs): " . $conn->error);
            }

        } else {
            echo json_encode(["status" => "error", "message" => "Insert error: " . $stmt->error]);
        }

        $stmt->close();

    } else {
        echo json_encode(["status" => "error", "message" => "No matching employee found in 201."]);
    }

    $stmt_lookup->close();
    exit;
}



if (isset($_POST['emp_id'], $_POST['status'])) {
    $id_no = $_POST['emp_id'];
    $status = $_POST['status'];
    $name = $_POST['name'];
    $did = $_POST['act'];

    // Update the status in the database
    $stmt = $conn->prepare("UPDATE users 
                            JOIN ob_masterlist ON users.emp_id = ob_masterlist.id
                            SET users.status = ?
                            WHERE ob_masterlist.id_no = ?;");
    $stmt->bind_param("si", $status, $id_no);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Status updated successfully."]);

        // Log Activity
        $act = "$did the status of $name";
        $sql2 = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity) VALUES (?, ?, NOW(), ?, ?)";
        $stmt2 = $conn->prepare($sql2);
        if ($stmt2) {
            $stmt2->bind_param("isss", $emp_id, $uname, $user_type, $act);
            if (!$stmt2->execute()) {
                error_log("Failed to log activity: " . $stmt2->error); // Log the error for debugging
            }
            $stmt2->close();
        } else {
            error_log("Prepared statement error: " . $conn->error); // Log if the prepare failed
        }

        exit;
    } else {
        echo json_encode(["status" => "error", "message" => "Database error: " . $stmt->error]);
        exit;
    }

    $stmt->close();
    $conn->close();
}

//----------------------------------------------------------------------------------------------------------//


// Check if all required fields are provided
if (isset($_POST['emp_id'], $_POST['id'], $_POST['vacation_leave'], $_POST['sick_leave'], $_POST['total'])) {
    $id = $_POST['id'] ?? null; // Handle cases where id is not provided
    $id_no = $_POST['emp_id'];
    $vacation_leave = $_POST['vacation_leave'];
    $sick_leave = $_POST['sick_leave'];
    $total = $_POST['total'];

            $stmt = $conn->prepare("UPDATE leave_credits SET vacation_leave = ?, sick_leave = ?, total = ? WHERE emp_id = ?");
            $stmt->bind_param("sssi", $vacation_leave,  $sick_leave, $total, $id);

            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Leave Credits updated successfully.']);

            } else {
                echo json_encode(["status" => "error", "message" => "Update error: " . $stmt->error]);
            }
            $stmt->close();
            exit;
    }

//----------------------------------------------------------------------------------------------------------//


// admin_crud.php  (relevant section)

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'fetchInventory') {

    // ---- Get Year & Month from query or default to current ----
    $year  = isset($_GET['year'])  && ctype_digit($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
    $month = isset($_GET['month']) && ctype_digit($_GET['month']) ? (int)$_GET['month'] : (int)date('m');

    // End-of-month cutoff date, e.g. 2025-09-30
    $cutoff = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $month)));

    // For debugging if needed
    // error_log("Inventory cutoff: $cutoff");

    // ---------- ACTIVE EMPLOYEES ----------
    $sqlActive = "
        SELECT office_name, permanent, casual, joc, total
        FROM (
            SELECT
                o.office_name,
                COALESCE(SUM(CASE WHEN e.emp_status='REGULAR' THEN 1 END),0) AS permanent,
                COALESCE(SUM(CASE WHEN e.emp_status='CASUAL'  THEN 1 END),0) AS casual,
                COALESCE(SUM(CASE WHEN e.emp_status='JOC'     THEN 1 END),0) AS joc,
                COALESCE(COUNT(e.id),0) AS total
            FROM offices o
            LEFT JOIN ob_masterlist e
                ON e.office_id = o.office_id
               AND e.status = 'Active'
               AND STR_TO_DATE(e.assumption_date,'%c/%e/%Y') <= ?
            GROUP BY o.office_name

            UNION ALL
            SELECT
                'TOTAL' AS office_name,
                SUM(CASE WHEN e.emp_status='REGULAR' THEN 1 END),
                SUM(CASE WHEN e.emp_status='CASUAL'  THEN 1 END),
                SUM(CASE WHEN e.emp_status='JOC'     THEN 1 END),
                COUNT(*)
            FROM ob_masterlist e
            WHERE e.status='Active'
              AND STR_TO_DATE(e.assumption_date,'%c/%e/%Y') <= ?
        ) AS active_data
        ORDER BY (office_name='TOTAL'), office_name
    ";
$stmt = $conn->prepare($sqlActive);
if (!$stmt) {
    error_log("Prepare failed (Active): " . $conn->error);
    http_response_code(500);
    exit("SQL prepare error (Active): " . $conn->error);
}
    $stmt->bind_param('ss', $cutoff, $cutoff);
    $stmt->execute();
    $result = $stmt->get_result();
    $dataActive = [];
    while ($row = $result->fetch_assoc()) {
        $dataActive[] = $row;
    }
    $stmt->close();

    // ---------- SEPARATED EMPLOYEES ----------
    $sqlSeparated = "
        SELECT office_name, permanent, casual, joc, total
        FROM (
            SELECT
                o.office_name,
                COALESCE(SUM(CASE WHEN e.emp_status='REGULAR' THEN 1 END),0) AS permanent,
                COALESCE(SUM(CASE WHEN e.emp_status='CASUAL'  THEN 1 END),0) AS casual,
                COALESCE(SUM(CASE WHEN e.emp_status='JOC'     THEN 1 END),0) AS joc,
                COALESCE(COUNT(e.id),0) AS total
            FROM offices o
            LEFT JOIN ob_masterlist e
                ON e.office_id = o.office_id
               AND e.status = 'Inactive'
               AND STR_TO_DATE(e.separation_date,'%c/%e/%Y') <= ?
            GROUP BY o.office_name

            UNION ALL
            SELECT
                'TOTAL' AS office_name,
                SUM(CASE WHEN e.emp_status='REGULAR' THEN 1 END),
                SUM(CASE WHEN e.emp_status='CASUAL'  THEN 1 END),
                SUM(CASE WHEN e.emp_status='JOC'     THEN 1 END),
                COUNT(*)
            FROM ob_masterlist e
            WHERE e.status='Inactive'
              AND STR_TO_DATE(e.separation_date,'%c/%e/%Y') <= ?
        ) AS sep_data
        ORDER BY (office_name='TOTAL'), office_name
    ";

    $stmt = $conn->prepare($sqlSeparated);
    $stmt->bind_param('ss', $cutoff, $cutoff);
    $stmt->execute();
    $result = $stmt->get_result();
    $dataSeparated = [];
    while ($row = $result->fetch_assoc()) {
        $dataSeparated[] = $row;
    }
    $stmt->close();

    // ---------- RETURN BOTH ARRAYS ----------
    echo json_encode([
        'status'        => 'success',
        'dataActive'    => $dataActive,
        'dataSeparated' => $dataSeparated
    ]);
    exit;
}

$conn->close();
 ?>

 