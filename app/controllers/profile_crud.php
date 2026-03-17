<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: application/json');

// ── GET: fetch employee info ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $empId = $_GET['empId'] ?? 0;
    $sql = "
        SELECT e.id_no,
               e.first_name, e.middle_name, e.last_name, e.suffix,
               b.gender, b.email, b.contactNum,
               b.placeBirth, b.birthdate, b.bloodType, b.maritalStatus, b.religion,
               b.homeAddress, b.permanentAddress,
               b.ERname, b.ERrelationship, b.ERnum,
               e.Position,
               o.office_name,
               b.photo_path
        FROM ob_masterlist AS e
        LEFT JOIN basic_info AS b ON b.emp_id = e.id
        LEFT JOIN offices   AS o ON e.office_id = o.office_id
        WHERE e.id = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $empId);
    $stmt->execute();
    $result = $stmt->get_result();
    echo json_encode($result->fetch_assoc() ?: []);
    exit;
}

// ── POST: photo upload ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    if (!isset($_POST['emp_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing employee id']);
        exit;
    }
    $empId = (int) $_POST['emp_id'];

    $uploadDir = ASSET_PATH . '/profile_upload/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $targetFile = $uploadDir . $empId . '.png';
    if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFile)) {
        $relPath = 'profile_upload/' . $empId . '.png';
        $stmt = $conn->prepare(
            "INSERT INTO basic_info (emp_id, photo_path)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE photo_path = VALUES(photo_path)"
        );
        $stmt->bind_param("is", $empId, $relPath);
        $stmt->execute();
        echo json_encode(['success' => true, 'path' => $relPath]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save image']);
    }
    exit;
}

// ── POST: update Basic / Address / Emergency info ─────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['section'])) {
    $empId  = (int)($_POST['emp_id'] ?? 0);
    $section = $_POST['section'] ?? '';

    if (!$empId || !$section) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing employee ID or section']);
        exit;
    }

    // Allowed columns per section
    $allowed = [
        'basic'     => ['gender','birthdate','bloodType','religion','email','contactNum','maritalStatus','placeBirth'],
        'address'   => ['homeAddress','permanentAddress'],
        'emergency' => ['ERname','ERrelationship','ERnum'],
    ];
    if (!isset($allowed[$section])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid section']);
        exit;
    }

    // Collect only fields present in POST
    $cols = [];
    foreach ($allowed[$section] as $c) {
        if (array_key_exists($c, $_POST)) {
            $cols[$c] = $_POST[$c];
        }
    }
    if (empty($cols)) {
        http_response_code(400);
        echo json_encode(['error' => 'No data to update']);
        exit;
    }

    $insertCols  = implode(', ', array_merge(['emp_id'], array_keys($cols)));
    $placeholders= implode(', ', array_fill(0, count($cols)+1, '?'));
    $updatePairs = implode(', ', array_map(fn($c) => "$c = VALUES($c)", array_keys($cols)));

    $sql = "INSERT INTO basic_info ($insertCols)
            VALUES ($placeholders)
            ON DUPLICATE KEY UPDATE $updatePairs";

    $stmt = $conn->prepare($sql);
    $types = 'i' . str_repeat('s', count($cols));
    $params = array_merge([$empId], array_values($cols));
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'DB error: ' . $stmt->error]);
    }
    exit;
}

// ── fallback ──────────────────────────────────────────
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
?>