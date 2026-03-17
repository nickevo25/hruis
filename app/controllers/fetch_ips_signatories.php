<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: application/json');

$emp_id = $_GET['emp_id'] ?? null;
$year   = $_GET['year'] ?? null;

if (!$emp_id || !$year) {
    echo json_encode([
        "success" => false,
        "data" => null
    ]);
    exit;
}

/**
 * Allowed suffixes
 */
$Suffixes = ['SR','JR','II','III','IV','V'];
$allowedSuffixes = array_map('strtoupper', $Suffixes);

/**
 * Helper to build full name
 */
function buildFullName($row, $allowedSuffixes) {
    $suffixRaw   = trim($row['suffix'] ?? '');
    $suffixClean = strtoupper(rtrim($suffixRaw, '.'));

    $suffix = in_array($suffixClean, $allowedSuffixes)
        ? ' ' . $suffixClean
        : '';

    return trim(
        $row['first_name'] . ' ' .
        (!empty($row['middle_name']) ? $row['middle_name'] . ' ' : '') .
        $row['last_name'] .
        $suffix
    );
}

$sql = "
    SELECT
        s.direct_supervisor_id,
        s.higher_supervisor_id,

        d.first_name  AS d_first,
        d.middle_name AS d_middle,
        d.last_name   AS d_last,
        d.suffix      AS d_suffix,

        h.first_name  AS h_first,
        h.middle_name AS h_middle,
        h.last_name   AS h_last,
        h.suffix      AS h_suffix

    FROM ips_signatories s

    LEFT JOIN ob_masterlist d ON d.id = s.direct_supervisor_id
    LEFT JOIN ob_masterlist h ON h.id = s.higher_supervisor_id

    WHERE s.emp_id = ?
      AND s.performance_year = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $emp_id, $year);
$stmt->execute();

$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode([
        "success" => true,
        "data" => null
    ]);
    exit;
}

$row = $res->fetch_assoc();

echo json_encode([
    "success" => true,
    "data" => [
        "direct_supervisor_id"   => $row['direct_supervisor_id'],
        "direct_supervisor_name" => buildFullName([
            'first_name'  => $row['d_first'],
            'middle_name' => $row['d_middle'],
            'last_name'   => $row['d_last'],
            'suffix'      => $row['d_suffix']
        ], $allowedSuffixes),

        "higher_supervisor_id"   => $row['higher_supervisor_id'],
        "higher_supervisor_name" => buildFullName([
            'first_name'  => $row['h_first'],
            'middle_name' => $row['h_middle'],
            'last_name'   => $row['h_last'],
            'suffix'      => $row['h_suffix']
        ], $allowedSuffixes)
    ]
]);
?>