<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once TCPDF; // Load TCPDF
require_once DB_CONN;
header('Content-Type: application/json');
// Retrieve JSON data from AJAX request
session_start();

if (!isset($_SESSION['emp_id'])) {
    header("Location: ../../views/hris.php"); // Redirect if not logged in
    exit();
} else {
    $emp_id = $_SESSION['emp_id'];
    $uname = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}

$data = json_decode(file_get_contents('php://input'), true);

$configData = [];
$query = "SELECT key_name, CONCAT(first_name, ', ', middle_name, ' ', last_name) AS name FROM configure WHERE key_name = 'HRU - OIC'";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $configData['key_name'] = $row['key_name'];
    $configData['name'] = $row['name'];
} else {
    // Fallback if not found
    $configData['key_name'] = 'Authorized Officer';
    $configData['name'] = '';
}

// Extract filters
$office = $_POST['office'] ?? '';
$DateFrom = $_POST['date_from'] ?? '';
$DateTo = $_POST['date_to'] ?? '';
$context = $_POST['context'] ?? 'forall';

// Initialize the WHERE clauses array
$whereClauses = [];
$params = [];
$paramTypes = "";

$empIdFilter = "";
    if (isset($emp_id, $user_type)) {
        $empIdFilter = $_SESSION['emp_id'];
    }

    if ($context === 'solo' && !empty($empIdFilter)) {
        $whereClauses[] = "noa.emp_id = ?";
        $params[] = $empIdFilter;
        $paramTypes .= "s";
    }

// Format and filter dates
// Date filters
if (!empty($DateFrom)) {
    $date_from = date('Y-m-d', strtotime($DateFrom));
    $whereClauses[] = "STR_TO_DATE(noa.date_filed, '%M %d, %Y') >= ?";
    $params[] = $date_from;
    $paramTypes .= "s";
}
if (!empty($DateTo)) {
    $date_to = date('Y-m-d', strtotime($DateTo));
    $whereClauses[] = "STR_TO_DATE(noa.date_filed, '%M %d, %Y') <= ?";
    $params[] = $date_to;
    $paramTypes .= "s";
}

if (!empty($office)) {
    $whereClauses[] = "offices.office_name = ?";
    $params[] = $office;
    $paramTypes .= "s";
}

$whereClauses[] = "noa.status IN ('Approved', 'Disapproved', 'Cancelled')";

// Construct the final SQL query dynamically
$sql = "SELECT 
            ob_masterlist.id_no, CONCAT(ob_masterlist.last_name, ', ', ob_masterlist.first_name, ' ', ob_masterlist.middle_name) AS Name,
            ob_masterlist.Position, offices.office_name,
            office_codes.office_code, noa.id, noa.noa_num,
            noa.date_filed, noa.absence_type, noa.date_covered, noa.status, noa.time_stamp
        FROM noa
        JOIN ob_masterlist ON noa.emp_id = ob_masterlist.id
        LEFT JOIN offices ON ob_masterlist.office_id = offices.office_id
        LEFT JOIN office_codes ON ob_masterlist.office_code_id = office_codes.office_code_id";
if (!empty($whereClauses)) {
    $sql .= " WHERE " . implode(' AND ', $whereClauses);
}


// Execute query
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($paramTypes, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch data and return as JSON
$employees = $result->fetch_all(MYSQLI_ASSOC);



// Handle empty date filters by getting min and max dates
if (empty($DateFrom) || empty($DateTo)) {
    $dateQuery = "SELECT MIN(file_date) AS min_date, MAX(file_date) AS max_date FROM leave_application";
    $dateStmt = $conn->query($dateQuery);
    $dateResult = $dateStmt->fetch_assoc();

    if (empty($DateFrom)) $DateFrom = $dateResult['min_date'];
    if (empty($DateTo)) $DateTo = $dateResult['max_date'];
}

// Ensure date range order (smallest date first)
if (strtotime($DateFrom) > strtotime($DateTo)) {
    $temp = $DateFrom;
    $DateFrom = $DateTo;
    $DateTo = $temp;
}

// Format file name with min and max dates
$dateRange = !empty($DateFrom) && !empty($DateTo) 
    ? date("M_d_Y", strtotime($DateFrom)) . "_to_" . date("M_d_Y", strtotime($DateTo))
    : "All_Dates";

// Extend TCPDF to customize the header
class MYPDF extends TCPDF {
    public function Header() {
        // Logo paths
        $logo1 = asset('img/logo1.PNG');
        $logo2 = asset('img/logo2.PNG');
        $logo3 = asset('img/logo3.PNG');

        // Logo sizes
        $logo1Width = 37.85; $logo1Height = 13.97;
        $logo2Width = 19.55; $logo2Height = 18.79;
        $logo3Width = 85.85; $logo3Height = 22.09;

        // Spacing
        $spacing = 20;

        // Center logos
        $pageWidth = $this->getPageWidth();
        $totalLogosWidth = $logo1Width + $logo2Width + $logo3Width + (2 * $spacing);
        $startX = ($pageWidth - $totalLogosWidth) / 2;

        // First Logo (Left)
        $this->Image($logo1, $startX, 10, $logo1Width, $logo1Height);
        // Second Logo (Center)
        $this->Image($logo2, $startX + $logo1Width + 15, 8, $logo2Width, $logo2Height);
        // Vertical Line
        $lineX = $startX + $logo1Width + $logo2Width + 28;
        $this->Line($lineX, 5, $lineX, 30, ['width' => 0.5]);
        // Third Logo (Right)
        $this->Image($logo3, $startX + $logo1Width + $logo2Width + (2 * $spacing), 10, $logo3Width, $logo3Height);

        // Only show the title on the first page
        if ($this->getPage() === 1) {
            $this->SetY(40); // Position below the logos
            $this->SetFont('times', 'B', 14);
            $this->Cell(0, 10, 'NOA REPORT', 0, 1, 'C');
        }
    }
}

// Create PDF instance (Portrait, Legal Size)
$pdf = new MYPDF('L', 'mm', 'LEGAL');
$pdf->SetMargins(6, 50, 9);
$pdf->SetAutoPageBreak(TRUE, 15);
$pdf->AddPage();

$pdf->SetFont('times', '', 11);
$pdf->Cell(0, 6, 'Date Range: ' . ($DateFrom ? date("M d, Y", strtotime($DateFrom)) : 'All') . ' to ' . ($DateTo ? date("M d, Y", strtotime($DateTo)) : 'All'), 0, 1, 'L');

// Check if office filter is not empty
if (!empty($office)) {
    $pdf->Cell(0, 6, 'Office/Department: ' . htmlspecialchars($office), 0, 1, 'L');
}

// Add a line break after the filters
$pdf->Ln(5);

// Table Headers
$html = '<style>
            table { font-size: 9pt; width: 100%; }
            th { background-color: #d3d3d3; text-align: center; font-weight: bold; }
            td { text-align: center; }
         </style>';

$html .= '<table border="1" cellpadding="3">
            <thead>
                <tr>
                    <th style="width: 3%;">#</th>
                    <th style="width: 8%;">ALA No.</th>
                    <th style="width: 7%;">Employee ID</th>
                    <th style="width: 14%;">Name</th>
                    <th style="width: 15%;">Position</th>
                    <th style="width: 7%;">Office</th>
                    <th style="width: 10%;">Date Filed</th>
                    <th style="width: 10%;">Absence Type</th>
                    <th style="width: 10%;">Date Covered</th>
                    <th>Time Stamp</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>';

// Loop through employee data
foreach ($employees as $emp) {
    $html .= '<tr>
                <td style="width: 3%;">' . htmlspecialchars($emp['id']) . '</td>
                <td style="width: 8%;">' . htmlspecialchars($emp['noa_num']) . '</td>
                <td style="width: 7%;">' . htmlspecialchars($emp['id_no']) . '</td>
                <td style="width: 14%;">' . htmlspecialchars($emp['Name']) . '</td>
                <td style="width: 15%;">' . htmlspecialchars($emp['Position']) . '</td>
                <td style="width: 7%;">' . htmlspecialchars($emp['office_name']) . '</td>
                <td style="width: 10%;">' . htmlspecialchars($emp['date_filed']) . '</td>
                <td style="width: 10%;">' . htmlspecialchars($emp['absence_type']) . '</td>
                <td style="width: 10%;">' . htmlspecialchars($emp['date_covered']) . '</td>
                <td>' . htmlspecialchars($emp['time_stamp']) . '</td>
                <td>' . htmlspecialchars($emp['status']) . '</td>
              </tr>';
}

$html .= '</tbody></table>';

// Write Table to PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Noted By Section
$pdf->Ln(5);
$pdf->SetFont('times', '', 10);

$html = '
<table width="100%" cellspacing="0" cellpadding="4">
    <tr>
        <td width="80%" align="left"><p>Prepared By:</p></td>
        <td width="20%"><p>Noted By:</p></td>
    </tr>
    <tr><td colspan="2" height="20"></td></tr>
    <tr>
        <td align="left"><b>AMORY A. MANGILAYA</b></td>
        <td><b>' . htmlspecialchars($configData['name']) . '</b></td>
    </tr>
    <tr>
        <td align="left">Administrative Aide VI</td>
        <td>' . htmlspecialchars($configData['key_name']) . '</td>
    </tr>
</table>
';

$pdf->writeHTML($html, true, false, true, false, '');


// Log Activity
$act = "$uname generated NOA report $dateRange";
$sql2 = "INSERT INTO userlogs (emp_id, name, dtm, user_type, activity) VALUES (?, ?, NOW(), ?, ?)";
$stmt2 = $conn->prepare($sql2);
if ($stmt2) {
    $stmt2->bind_param("isss", $emp_id, $uname, $user_type, $act);
    if (!$stmt2->execute()) {
        error_log("Failed to log activity: " . $stmt2->error); // Log the error for debugging
    }
    $stmt2->close();
} else {
    error_log("Prepared statement error: " . $conn->error); // Log if the prepare failed
}

$pdf->Output('Noa Report.pdf', 'D');
exit;
?>
