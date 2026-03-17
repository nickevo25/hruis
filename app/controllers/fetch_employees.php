<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: application/json');

/**
 * Allowed suffixes
 */
$Suffixes = ['SR','JR','II','III','IV','V'];
$allowedSuffixes = array_map('strtoupper', $Suffixes);

$sql = "
    SELECT
        id,
        first_name,
        middle_name,
        last_name,
        suffix
    FROM ob_masterlist
    WHERE emp_status != 'JOC'
    ORDER BY last_name, first_name
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];

while ($row = $res->fetch_assoc()) {

    // 🔹 Normalize suffix
    $suffixRaw   = trim($row['suffix'] ?? '');
    $suffixClean = strtoupper(rtrim($suffixRaw, '.'));

    // 🔹 Include suffix ONLY if allowed
    $finalSuffix = in_array($suffixClean, $allowedSuffixes)
        ? ' ' . $suffixClean
        : '';

    // 🔹 Build full name
    $fullName = trim(
        $row['first_name'] . ' ' .
        (!empty($row['middle_name']) ? $row['middle_name'] . ' ' : '') .
        $row['last_name'] .
        $finalSuffix
    );

    $rows[] = [
        'id' => $row['id'],
        'full_name' => $fullName
    ];
}

echo json_encode($rows);
?>