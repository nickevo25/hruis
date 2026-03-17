<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN; // Adjust this to your DB config file

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="leave_credits_export.csv"');

$output = fopen('php://output', 'w');

// Output the column headers
fputcsv($output, ['NO.', 'ID NO.', 'Name', 'Vacation Leave', 'Sick Leave', 'Total']);

// Fetch leave credits with employee names if needed
$query = "SELECT ob.id, ob.id_no, CONCAT(ob.last_name, ', ', ob.first_name, ' ', ob.middle_name) AS Name, lc.vacation_leave, lc.sick_leave, lc.total
          FROM leave_credits lc
          LEFT JOIN ob_masterlist ob ON lc.emp_id = ob.id
          ORDER BY Name ASC";

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $no++,
            $row['id_no'],
            $row['Name'],
            $row['vacation_leave'],
            $row['sick_leave'],
            $row['total']
        ]);
    }
} else {
    fputcsv($output, ['No data available']);
}

fclose($output);
exit;
?>