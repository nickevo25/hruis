<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="leave_application_report.csv"');

$output = fopen('php://output', 'w');

// Output the column headers
fputcsv($output, [
    'NO.', 'OB NO.', 'ID', 'Name', 'Position', 'Office', 'Office Code', 'Unit',
    'OB Date From', 'OB Date To', 'Destination', 'Hours',
    'Purpose', 'transport', 'Time Stamp', 'Status'
]);

$query = "SELECT 
            ob.OB_id AS OB_id,
            ob_masterlist.id_no AS Emp_id,
            CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name) AS Name,
            ob_masterlist.Position,
            offices.office_name AS Office,
            office_codes.office_code AS Office_code,
            units.unit_name AS Unit,
            ob.OB_seq,
            ob.OB_date_from,
            ob.OB_date_to,
            ob.Destination,
            ob.num_hrs,
            ob.Purpose,
            ob.Transpo,
            ob.time_stamp,
            ob.status
        FROM ob
        JOIN ob_masterlist ON ob.emp_id = ob_masterlist.id
        LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
        LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id
        LEFT JOIN units ON ob_masterlist.unit_id = units.unit_id
        WHERE ob.status IN ('Approved', 'Disapproved')
        ORDER BY ob.OB_id ASC";

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['OB_id'],
            $row['OB_seq'],
            $row['Emp_id'],
            $row['Name'],
            $row['Position'],
            $row['Office'],
            $row['Office_code'],
            $row['Unit'],
            $row['OB_date_from'],
            $row['OB_date_to'],
            $row['Destination'],
            $row['num_hrs'],
            $row['Purpose'],
            $row['Transpo'],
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
