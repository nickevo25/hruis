    <?php
    require_once dirname(__DIR__, 2) . '/config/path.php';
    require_once DB_CONN;

    header('Content-Type: application/json');

    $sql = "
    SELECT 
        id,
        itemNo,
        position,
        jobGrade,
        salaryGrade,
        CASE
            WHEN itemNo LIKE '%CAS%' THEN 'CASUAL'
            WHEN itemNo LIKE '%JO%' THEN 'JOB ORDER'
            ELSE 'REGULAR'
        END AS empType
    FROM plantilla
    ORDER BY itemNo ASC
    ";

    $result = $conn->query($sql);

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode($data);
