<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="leave_application_report.csv"');

$output = fopen('php://output', 'w');

// Output the column headers
fputcsv($output, [
    'NO.', 'ALA NO.', 'ID', 'Name', 'Position', 'Office', 'Date Filed',
    'Absence Type', 'Date Covered',
    'Time Stamp', 'Status'
]);

$query = "SELECT 
            ob_masterlist.id_no, 
            CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name) AS Name,
            ob_masterlist.Position, offices.office_name AS Office,
            office_codes.office_code AS Office_code, noa.id, noa.noa_num,
            noa.date_filed, noa.absence_type, noa.date_covered,
            noa.status, noa.time_stamp
          FROM noa
          JOIN ob_masterlist ON noa.emp_id = ob_masterlist.id
          LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
          LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id
          WHERE noa.status IN ('Approved', 'Disapproved')
          ORDER BY noa.id ASC";

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {

        fputcsv($output, [
            $row['id'],
            $row['noa_num'],
            $row['id_no'],
            $row['Name'],
            $row['Position'],
            $row['Office'],
            $row['date_filed'],
            $row['absence_type'],
            $row['date_covered'],
            $row['time_stamp'],
            $row['status']
        ]);
    }
} else {
    fputcsv($output, ['No data available']);
}

fclose($output);
exit;
?>
