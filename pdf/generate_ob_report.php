<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once TCPDF; // Load TCPDF
require_once DB_CONN;
header('Content-Type: application/json');

// Retrieve JSON data from AJAX request
session_start();

if (!isset($_SESSION['emp_id'])) {
    header("Location: " . HRIS_PAGE); // Redirect if not logged in
    exit();
} else {
    $emp_id = $_SESSION['emp_id'];
    $uname = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}

$data = json_decode(file_get_contents('php://input'), true);

$configData = [];
$query = "SELECT key_name, CONCAT(first_name, ' ', middle_name, ' ', last_name) AS name FROM configure WHERE key_name = 'HRU - OIC'";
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
$obDateFrom = $_POST['ob_date_from'] ?? '';
$obDateTo   = $_POST['ob_date_to'] ?? '';
$office     = $_POST['office'] ?? '';

// Initialize WHERE clauses
$whereClauses = [];
$params = [];
$paramTypes = "";

// Format and filter dates
if (!empty($obDateFrom)) {
    $obDateFrom = date('Y-m-d', strtotime($obDateFrom));
    $whereClauses[] = "STR_TO_DATE(ob.OB_date_from, '%M %d, %Y') >= ?";
    $params[] = $obDateFrom;
    $paramTypes .= "s";
}

if (!empty($obDateTo)) {
    $obDateTo = date('Y-m-d', strtotime($obDateTo));
    $whereClauses[] = "STR_TO_DATE(ob.OB_date_to, '%M %d, %Y') <= ?";
    $params[] = $obDateTo;
    $paramTypes .= "s";
}

if (!empty($office)) {
    $whereClauses[] = "o .office_name = ?";
    $params[] = $office;
    $paramTypes .= "s";
}

$whereClauses[] = "ob.status IN ('Approved', 'Disapproved')";

// Build the final SQL query dynamically
$sql = "SELECT DISTINCT
        ob.OB_id AS OB_id,
        om.id_no AS Emp_id,
        CONCAT(om.last_name, ', ', om.first_name, ' ', COALESCE(om.middle_name, '')) AS Name,
        om.Position,
        o.office_name,
        oc.office_code,
        u.unit_name,
        ob.OB_seq,
        ob.OB_date_from,
        ob.OB_date_to,
        ob.Destination,
        ob.num_hrs,
        ob.Purpose,
        ob.Transpo,
        ob.time_stamp,
        ob.status,
        ob.types
    FROM ob
    JOIN ob_masterlist om ON ob.emp_id = om.id
    LEFT JOIN units u ON om.unit_id = u.unit_id
    LEFT JOIN office_codes oc ON om.office_code_id = oc.office_code_id
    LEFT JOIN offices o ON om.office_id = o.office_id
    LEFT JOIN heads h ON h.office_id = om.office_id";



if (!empty($whereClauses)) {
    $sql .= " WHERE " . implode(' AND ', $whereClauses);
}

// Debug logs
error_log("Executing Query: $sql", 3, "error_log.txt");
error_log("Params: " . json_encode($params), 3, "error_log.txt");
error_log("Param Types: $paramTypes", 3, "error_log.txt");

// Execute query with error handling
$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log("SQL Error (Preparation Failed): " . $conn->error, 3, "error_log.txt");
    die(json_encode(["status" => "error", "message" => "Database error while preparing the query."]));
}

if (!empty($params)) {
    $stmt->bind_param($paramTypes, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    error_log("Fetch Error: " . $stmt->error, 3, "error_log.txt");
    die(json_encode(["status" => "error", "message" => "Error fetching employee data."]));
}

// Fetch data and return as JSON
$employees = $result->fetch_all(MYSQLI_ASSOC);
error_log("Total records fetched: " . count($employees), 3, "error_log.txt");

// Handle empty date filters by getting min and max dates
if (empty($obDateFrom) || empty($obDateTo)) {
    $dateQuery = "SELECT MIN(OB_date_from) AS min_date, MAX(OB_date_to) AS max_date FROM ob";
    $dateStmt = $conn->query($dateQuery);
    $dateResult = $dateStmt->fetch_assoc();

    if (empty($obDateFrom)) $obDateFrom = $dateResult['min_date'];
    if (empty($obDateTo)) $obDateTo = $dateResult['max_date'];
}

if (!empty($obDateFrom) && !empty($obDateTo)) {
    if (strtotime($obDateFrom) > strtotime($obDateTo)) {
        $temp = $obDateFrom;
        $obDateFrom = $obDateTo;
        $obDateTo = $temp;
    }
}

// Format file name with min and max dates
$dateRange = !empty($obDateFrom) && !empty($obDateTo) 
    ? date("M_d_Y", strtotime($obDateFrom)) . "_to_" . date("M_d_Y", strtotime($obDateTo))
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
            $this->Cell(0, 10, 'OFFICIAL BUSINESS SLIP REPORT', 0, 1, 'C');
        }
    }
}

// Create PDF instance (Portrait, Legal Size)
$pdf = new MYPDF('L', 'mm', 'LEGAL');
$pdf->SetMargins(6, 50, 9);
$pdf->SetAutoPageBreak(TRUE, 15);
$pdf->AddPage();

$pdf->SetFont('times', '', 11);
$pdf->Cell(0, 6, 'Date Range: ' . ($obDateFrom ? date("M d, Y", strtotime($obDateFrom)) : 'All') . ' to ' . ($obDateTo ? date("M d, Y", strtotime($obDateTo)) : 'All'), 0, 1, 'L');

// Check if office filter is not empty
if (!empty($office)) {
    $pdf->Cell(0, 6, 'Office/Department: ' . htmlspecialchars($office), 0, 1, 'L');
}

// Check if any `types` in the data equals 2
$hasTypes2 = false;
foreach ($employees as $emp) {
    if ($emp['types'] == 2) {
        $hasTypes2 = true;
        break;
    }
}

// Add the note if `types` equals 2
// Add the note if `types` equals 2
if ($hasTypes2) {
    $pdf->Ln(5);
    $pdf->SetFont('times', 'I', 10); // Italic font for note
    $pdf->Cell(0, 6, 'Note: OB Sequence no. with color coded Blue are manually inputted.', 0, 1, 'L');
    $pdf->SetFont('times', '', 11); // Reset font to normal (non-italic)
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
                    <th width="3%">#</th>
                    <th width="7%">OB No.</th>
                    <th width="5%">ID</th>
                    <th width="11%">Name</th>
                    <th width="9%">Position</th>
                    <th width="5%">Office</th>
                    <th width="5%">Office Code</th>
                    <th>Unit</th>
                    <th width="6%">OB Date From</th>
                    <th width="6%">OB Date To</th>
                    <th width="6%">Destination</th>
                    <th width="5%">Hours</th>
                    <th width="9.5%">Purpose</th>
                    <th width="6%">Transport</th>
                    <th width="6%">Time Stamp</th>
                    <th width="5.5%">Status</th>
                </tr>
            </thead>
            <tbody>';

// Loop through employee data
foreach ($employees as $emp) {
    $html .= '<tr>
                <td width="3%">' . htmlspecialchars($emp['OB_id']) . '</td>
                <td width="7%" style="color:' . ($emp['types'] == 2 ? 'blue' : 'black') . ';">' . htmlspecialchars($emp['OB_seq']) . '</td>
                <td width="5%">' . htmlspecialchars($emp['Emp_id']) . '</td>
                <td align="left" width="11%">' . htmlspecialchars($emp['Name']) . '</td>
                <td align="left" width="9%">' . htmlspecialchars($emp['Position']) . '</td>
                <td width="5%">' . htmlspecialchars($emp['office_name']) . '</td>
                <td width="5%">' . htmlspecialchars($emp['office_code']) . '</td>
                <td>' . htmlspecialchars($emp['unit_name']) . '</td>
                <td width="6%">' . htmlspecialchars($emp['OB_date_from']). '</td>
                <td width="6%">' . htmlspecialchars($emp['OB_date_to']) . '</td>
                <td width="6%">' . htmlspecialchars($emp['Destination']) . '</td>
                <td width="5%">' . htmlspecialchars($emp['num_hrs']) . '</td>
                <td align="left" width="9.5%">' . htmlspecialchars($emp['Purpose']) . '</td>
                <td width="6%">' . htmlspecialchars($emp['Transpo']) . '</td>
                <td width="6%">' . htmlspecialchars($emp['time_stamp']) . '</td>
                <td width="5.5%">' . htmlspecialchars($emp['status']) . '</td>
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
$act = "$uname generated OB report $dateRange";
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

$pdf->Output("OB Report.pdf", "D");
exit;
?>
