<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
if (!$isAjax) {
    include_once includes_path('toast.php');
}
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


//-----------------------------------------------------------------------------------------------------------//

if (isset($_POST['action']) && $_POST['action'] === 'fetch_signatory' && isset($_POST['id'])) {
    $id = intval($_POST['id']);

    $stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name, suffix, key_name AS description 
                            FROM configure 
                            WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo json_encode([
            "status" => "success",
            "data" => $row
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Signatory not found."
        ]);
    }

    $stmt->close();
    exit;
}


if (isset($_POST['action']) && $_POST['action'] === 'add_signatory') {
    $first_name = $_POST['first_name'] ?? '';
    $middle_name = $_POST['middle_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $suffix = $_POST['suffix'] ?? '';
    $description = $_POST['description'] ?? '';

    if ($first_name && $last_name && $description) {
        $stmt = $conn->prepare("INSERT INTO configure (first_name, middle_name, last_name, suffix, key_name) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $first_name, $middle_name, $last_name, $suffix, $description);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Signatory added successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Insert error: ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
    }
    exit;
}

// Check if all required fields are provided
if (isset($_POST['id'], $_POST['first_name'], $_POST['middle_name'], $_POST['last_name'], $_POST['description'])) {
    $id = $_POST['id'] ?? null; // Handle cases where id is not provided
    $first_name = $_POST['first_name'];
    $middle_name = $_POST['middle_name'];
    $last_name = $_POST['last_name'];
    $suffix = $_POST['suffix'];
    $description = $_POST['description'];

            $stmt = $conn->prepare("UPDATE configure SET first_name = ?, middle_name = ?, last_name = ?, suffix = ?, key_name = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $first_name,  $middle_name, $last_name, $suffix, $description, $id);

            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Signatories updated successfully.']);

            } else {
                echo json_encode(["status" => "error", "message" => "Update error: " . $stmt->error]);
            }
            $stmt->close();
            exit;
    }

//-----------------------------------------------------------------------------------------------//

// Check if all required fields are provided
if (
    isset($_POST['action'], $_POST['office_id'], $_POST['office_name'], $_POST['office_code_id']) &&
    $_POST['action'] === 'updateOffice'
) {
    $id = $_POST['office_id'];
    $office_name = $_POST['office_name'];
    $office_code_id = $_POST['office_code_id'];

    $stmt = $conn->prepare("UPDATE offices SET office_name = ?, office_code_id = ? WHERE office_id = ?");
    $stmt->bind_param("sii", $office_name, $office_code_id, $id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Office updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Update error: ' . $stmt->error]);
    }

    $stmt->close();
    exit;
}

//-----------------------------------------------------------------------------------------------//

// Add new office
if (isset($_POST['action']) && $_POST['action'] === 'add_office') {
    $office_name = $_POST['office_name'] ?? '';
    $office_code = $_POST['office_code_id'] ?? '';

    if ($office_name && $office_code) {
        $stmt = $conn->prepare("INSERT INTO offices (office_name, office_code_id) VALUES (?, ?)");
        $stmt->bind_param("si", $office_name, $office_code);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Office added successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Insert error: ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
    }
    exit;
}

//--------------------------------------------------------------------------------------------//

if (
    isset($_POST['action'], $_POST['unit_id'], $_POST['unit_name'], $_POST['office_id']) &&
    $_POST['action'] === 'update_unit'
) {
    $unit_id = !empty($_POST['unit_id']) ? $_POST['unit_id'] : null;
    $unit_name = $_POST['unit_name'];
    $office_id = $_POST['office_id'];

    $stmt = $conn->prepare("UPDATE units SET unit_name = ?, office_id = ? WHERE unit_id = ?");
    $stmt->bind_param("sii", $unit_name, $office_id, $unit_id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Unit updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Update error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

if (
    isset($_POST['action'], $_POST['unit_name'], $_POST['office_id']) &&
    $_POST['action'] === 'add_unit'
) {
    $unit_name = $_POST['unit_name'];
    $office_id = $_POST['office_id'];

    $stmt = $conn->prepare("INSERT INTO units (unit_name, office_id) VALUES (?, ?)");
    $stmt->bind_param("si", $unit_name, $office_id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Unit added successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Insert error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

//--------------------------------------------------------------------------------------------//

// Function to get FOD head emp_id
function getFODHeadId($conn) {
    $stmt = $conn->prepare("
        SELECT emp_id FROM heads h
        JOIN offices o ON h.office_id = o.office_id
        WHERE UPPER(o.office_name) = 'FOD'
        LIMIT 1
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    $fod_head_id = null;
    if ($row = $result->fetch_assoc()) {
        $fod_head_id = $row['emp_id'];
    }
    $stmt->close();
    return $fod_head_id;
}

// -------- UPDATE HEAD --------
if (
    isset($_POST['action'], $_POST['head_id'], $_POST['office_id'], $_POST['unit_id'], $_POST['emp_id']) &&
    $_POST['action'] === 'update_head'
) {
    $head_id = $_POST['head_id'];
    $office_id = $_POST['office_id'];
    $unit_id = !empty($_POST['unit_id']) ? $_POST['unit_id'] : null;
    $emp_id = $_POST['emp_id'];

    // Get office name to determine if LHIO/SO
    $stmt = $conn->prepare("SELECT UPPER(office_name) AS office_name FROM offices WHERE office_id = ?");
    $stmt->bind_param("i", $office_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $office_name = $result->fetch_assoc()['office_name'] ?? '';
    $stmt->close();

    $lhio_head_id = null;
    if (strpos($office_name, 'LHIO') !== false || strpos($office_name, 'SO') !== false) {
        $lhio_head_id = getFODHeadId($conn);
    }

    $stmt = $conn->prepare("UPDATE heads SET office_id = ?, unit_id = ?, emp_id = ?, lhio_head_id = ? WHERE head_id = ?");
    $stmt->bind_param("iiiii", $office_id, $unit_id, $emp_id, $lhio_head_id, $head_id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Head updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Update error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

// -------- ADD HEAD --------
if (
    isset($_POST['action'], $_POST['office_id'], $_POST['unit_id'], $_POST['emp_id']) &&
    $_POST['action'] === 'add_head'
) {
    $office_id = $_POST['office_id'];
    $unit_id = !empty($_POST['unit_id']) ? $_POST['unit_id'] : null;
    $emp_id = $_POST['emp_id'];

    // Get office name to determine if LHIO/SO
    $stmt = $conn->prepare("SELECT UPPER(office_name) AS office_name FROM offices WHERE office_id = ?");
    $stmt->bind_param("i", $office_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $office_name = $result->fetch_assoc()['office_name'] ?? '';
    $stmt->close();

    $lhio_head_id = null;
    if (strpos($office_name, 'LHIO') !== false || strpos($office_name, 'SO') !== false) {
        $lhio_head_id = getFODHeadId($conn);
    }

    $stmt = $conn->prepare("INSERT INTO heads (office_id, unit_id, emp_id, lhio_head_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiii", $office_id, $unit_id, $emp_id, $lhio_head_id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Head added successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Insert error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}
//--------------------------------------------------------------------------------------------//

if (
    isset($_POST['action'], $_POST['office_code_id'], $_POST['office_code'], $_POST['description']) &&
    $_POST['action'] === 'update_office_code'
) {
    $office_code_id = $_POST['office_code_id'];
    $office_code = trim($_POST['office_code']);
    $description = trim($_POST['description']);

    if ($office_code === "" || $description === "") {
        echo json_encode(['status' => 'error', 'message' => 'Office code and description cannot be empty.']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE office_codes SET office_code = ?, description = ? WHERE office_code_id = ?");
    $stmt->bind_param("ssi", $office_code, $description, $office_code_id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Office code updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Update error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

if (
    isset($_POST['action'], $_POST['office_code'], $_POST['description']) &&
    $_POST['action'] === 'add_office_code'
) {
    $office_code = trim($_POST['office_code']);
    $description = trim($_POST['description']);

    if ($office_code === "" || $description === "") {
        echo json_encode(['status' => 'error', 'message' => 'Office code and description cannot be empty.']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO office_codes (office_code, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $office_code, $description);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Office code added successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Insert error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

//--------------------------------------------------------------------------------------------//
?>