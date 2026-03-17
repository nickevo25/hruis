<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="leave_application_report.csv"');

$output = fopen('php://output', 'w');

// Output the column headers
fputcsv($output, [
    'NO.', 'Sequence NO.', 'ID', 'Name', 'Position', 'Office', 'Office Code', 'File Date',
    'Salary Grade', 'Type of Leave', 'Leave Details', 'Inclusive Dates',
    'NO. of Days', 'Commutation', 'Recommending Officer/s', 'Approving Officer',
    'Time Stamp', 'Status'
]);

$query = "SELECT 
            ob_masterlist.id_no, 
            CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name) AS Name,
            ob_masterlist.Position, offices.office_name AS Office, ob_masterlist.SG,
            office_codes.office_code AS Office_code, leave_application.id, leave_application.leave_seq,
            leave_application.file_date, leave_application.leave_type, leave_application.leave_detail,
            leave_application.inclusive_dates, leave_application.num_day, leave_application.commutation,
            leave_application.reco_officer, leave_application.appro_officer,
            leave_application.status, leave_application.time_stamp
          FROM leave_application
          JOIN ob_masterlist ON leave_application.emp_id = ob_masterlist.id
          LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
          LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id
          WHERE leave_application.status IN ('Approved', 'Disapproved')
          ORDER BY leave_application.id ASC";

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Process leave_detail JSON
        $leaveDetails = json_decode($row['leave_detail'], true);
        $leaveReason = '';

        if (is_array($leaveDetails)) {
            foreach ($leaveDetails as $type => $reason) {
                if (!empty($reason)) {
                    // Format leave type
                    $formattedType = ucwords(preg_replace('/(?<!^)([A-Z])/', ' $1', $type));
                    $formattedType = str_replace('_', ' ', $formattedType);

                    // Custom mapping
                    $customMap = [
                        'withinthephilippines' => 'Within the Philippines',
                        'abroad' => 'Abroad',
                        'outpatient' => 'Out patient',
                        'inhospital' => 'In Hospital',
                        'specifyillness' => 'Specified illness',
                        'completionofmastersdegree' => 'Completion of Master\'s Degree',
                        'barboardexaminationreview' => 'Bar/Board Examination Review',
                        'monetizationofleavecredits' => 'Monetization of leave credits',
                        'terminalleave' => 'Terminal Leave'
                    ];

                    if (array_key_exists(strtolower($type), $customMap)) {
                        $formattedType = $customMap[strtolower($type)];
                    }

                    // Reason-only types
                    $reasonOnly = [
                        'completionofmastersdegree',
                        'barboardexaminationreview',
                        'monetizationofleavecredits',
                        'terminalleave'
                    ];

                    if (in_array(strtolower($type), $reasonOnly)) {
                        $leaveReason = $reason;
                    } else {
                        $leaveReason = $formattedType . ": " . $reason;
                    }

                    break; // only the first non-empty reason is shown
                }
            }
        }

        // Process reco_officer JSON
        $recoOfficers = json_decode($row['reco_officer'], true);
        $recommender = '';

        if (is_array($recoOfficers)) {
            if (count($recoOfficers) > 1) {
                $i = 1;
                $parts = [];
                foreach ($recoOfficers as $officerKey => $officerName) {
                    if (!empty($officerName)) {
                        $parts[] = "Officer $i: $officerName";
                        $i++;
                    }
                }
                $recommender = implode("\n", $parts);
            } else {
                $recommender = reset($recoOfficers);
            }
        }

        fputcsv($output, [
            $row['id'],
            $row['leave_seq'],
            $row['id_no'],
            $row['Name'],
            $row['Position'],
            $row['Office'],
            $row['Office_code'],
            $row['file_date'],
            $row['SG'],
            $row['leave_type'],
            $leaveReason,
            $row['inclusive_dates'],
            $row['num_day'],
            $row['commutation'],
            $recommender,
            $row['appro_officer'],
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
