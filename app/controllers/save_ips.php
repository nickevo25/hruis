<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

$data = json_decode(file_get_contents("php://input"), true);

$emp_id      = $data['emp_id'] ?? null;
$perspective = $data['perspective'] ?? null;
$phase       = $data['phase'] ?? null;
$items       = $data['items'] ?? [];

if (!$emp_id || !$perspective || !in_array($phase, ['success', 'adjustment', 'rating'])) {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

/*
|--------------------------------------------------------------------------
| Fields allowed per phase
|--------------------------------------------------------------------------
*/
$phaseFields = [
    'success' => [
        'objective',
        'responsible',
        'measure',
        'target',
        'weight',
        'scenario',
        'adj_rating'
    ],
    'adjustment' => [
        'adjusted_measure',
        'adjusted_target',
        'adjusted_weight',
        'adjusted_scenario',
        'adjusted_rating'
    ],
    'rating' => [
        'result_rating',
        'result_percent'
    ]
];

$conn->begin_transaction();

try {

    foreach ($items as $item) {

        /*
        |--------------------------------------------------------------------------
        | INSERT — success phase only
        |--------------------------------------------------------------------------
        */
        if ($phase === 'success' && empty($item['id'])) {

            $sql = "INSERT INTO ips (
                emp_id,
                perspective,
                objective,
                responsible,
                measure,
                target,
                weight,
                scenario,
                adj_rating,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'saved')";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "sssssssss",
                $emp_id,
                $perspective,
                $item['objective'],
                $item['responsible'],
                $item['measure'],
                $item['target'],
                $item['weight'],
                $item['scenario'],
                $item['adj_rating']
            );
            $stmt->execute();
            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE — all phases
        |--------------------------------------------------------------------------
        */
        if (empty($item['id'])) {
            throw new Exception("Missing record ID");
        }

        $set    = [];
        $types  = "";
        $values = [];

        foreach ($phaseFields[$phase] as $field) {
            if (array_key_exists($field, $item)) {
                $set[] = "$field = ?";
                $types .= "s";
                $values[] = $item[$field];
            }
        }

        if (!$set) {
            continue;
        }

        $types .= "is";
        $values[] = $item['id'];
        $values[] = $emp_id;

        $sql = "UPDATE ips
                SET " . implode(", ", $set) . ",
                    status = 'saved'
                WHERE id = ? AND emp_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
    }

    $conn->commit();

    echo json_encode(["status" => "success"]);

} catch (Exception $e) {

    $conn->rollback();

    echo json_encode([
        "status"  => "error",
        "message" => $e->getMessage()
    ]);
}
