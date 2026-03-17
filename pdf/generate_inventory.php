<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once dirname(__DIR__) . '/tcpdf/tcpdf.php'; // ✅ Proper TCPDF include
require_once DB_CONN;

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['emp_id'])) {
    header("Location: ../../views/hris.php"); // Redirect if not logged in
    exit();
} else {
    $emp_id    = $_SESSION['emp_id'];
    $uname     = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}

$data  = json_decode(file_get_contents('php://input'), true);

// Extract filters
$year  = isset($data['year'])  && ctype_digit($data['year'])  ? (int)$data['year']  : (int)date('Y');
$month = isset($data['month']) && ctype_digit($data['month']) ? (int)$data['month'] : (int)date('m');

// Convert month number to month name
$monthName = date('F', mktime(0, 0, 0, $month, 1));

// End-of-month cutoff date
$cutoff = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $month)));

// ---------- ACTIVE EMPLOYEES ----------
$sqlActive = "
    SELECT office_name, permanent, casual, joc, total
    FROM (
        SELECT
            o.office_name,
            COALESCE(SUM(CASE WHEN e.emp_status='REGULAR' THEN 1 END),0) AS permanent,
            COALESCE(SUM(CASE WHEN e.emp_status='CASUAL'  THEN 1 END),0) AS casual,
            COALESCE(SUM(CASE WHEN e.emp_status='JOC'     THEN 1 END),0) AS joc,
            COALESCE(COUNT(e.id),0) AS total
        FROM offices o
        LEFT JOIN ob_masterlist e
            ON e.office_id = o.office_id
           AND e.status = 'Active'
           AND STR_TO_DATE(e.assumption_date,'%c/%e/%Y') <= ?
        GROUP BY o.office_name

        UNION ALL
        SELECT
            'TOTAL' AS office_name,
            SUM(CASE WHEN e.emp_status='REGULAR' THEN 1 END),
            SUM(CASE WHEN e.emp_status='CASUAL'  THEN 1 END),
            SUM(CASE WHEN e.emp_status='JOC'     THEN 1 END),
            COUNT(*)
        FROM ob_masterlist e
        WHERE e.status='Active'
          AND STR_TO_DATE(e.assumption_date,'%c/%e/%Y') <= ?
    ) AS active_data
    ORDER BY (office_name='TOTAL'), office_name
";
$stmt = $conn->prepare($sqlActive);
$stmt->bind_param('ss', $cutoff, $cutoff);
$stmt->execute();
$result = $stmt->get_result();
$dataActive = [];
while ($row = $result->fetch_assoc()) {
    $dataActive[] = $row;
}
$stmt->close();

// ---------- SEPARATED EMPLOYEES ----------
$sqlSeparated = "
    SELECT office_name, permanent, casual, joc, total
    FROM (
        SELECT
            o.office_name,
            COALESCE(SUM(CASE WHEN e.emp_status='REGULAR' THEN 1 END),0) AS permanent,
            COALESCE(SUM(CASE WHEN e.emp_status='CASUAL'  THEN 1 END),0) AS casual,
            COALESCE(SUM(CASE WHEN e.emp_status='JOC'     THEN 1 END),0) AS joc,
            COALESCE(COUNT(e.id),0) AS total
        FROM offices o
        LEFT JOIN ob_masterlist e
            ON e.office_id = o.office_id
           AND e.status = 'Inactive'
           AND STR_TO_DATE(e.separation_date,'%c/%e/%Y') <= ?
        GROUP BY o.office_name

        UNION ALL
        SELECT
            'TOTAL' AS office_name,
            SUM(CASE WHEN e.emp_status='REGULAR' THEN 1 END),
            SUM(CASE WHEN e.emp_status='CASUAL'  THEN 1 END),
            SUM(CASE WHEN e.emp_status='JOC'     THEN 1 END),
            COUNT(*)
        FROM ob_masterlist e
        WHERE e.status='Inactive'
          AND STR_TO_DATE(e.separation_date,'%c/%e/%Y') <= ?
    ) AS sep_data
    ORDER BY (office_name='TOTAL'), office_name
";
$stmt = $conn->prepare($sqlSeparated);
$stmt->bind_param('ss', $cutoff, $cutoff);
$stmt->execute();
$result = $stmt->get_result();
$dataSeparated = [];
while ($row = $result->fetch_assoc()) {
    $dataSeparated[] = $row;
}
$stmt->close();



// ✅ Extend TCPDF with custom header
class MYPDF extends TCPDF {
    public function Header() {
        $logo1 = asset('img/logo1.PNG');
        $logo2 = asset('img/logo2.PNG');
        $logo3 = asset('img/logo3.PNG');

        $logo1Width = 37.85; $logo1Height = 13.97;
        $logo2Width = 19.55; $logo2Height = 18.79;
        $logo3Width = 85.85; $logo3Height = 22;
        $spacing = 20;

        $pageWidth = $this->getPageWidth();
        $totalLogosWidth = $logo1Width + $logo2Width + $logo3Width + (2 * $spacing);
        $startX = ($pageWidth - $totalLogosWidth) / 2;

        $this->Image($logo1, $startX, 10, $logo1Width, $logo1Height);
        $this->Image($logo2, $startX + $logo1Width + 15, 8, $logo2Width, $logo2Height);

        $lineX = $startX + $logo1Width + $logo2Width + 28;
        $this->Line($lineX, 5, $lineX, 30, ['width' => 0.5]);

        $this->Image($logo3, $startX + $logo1Width + $logo2Width + (2 * $spacing), 8, $logo3Width, $logo3Height);

        if ($this->getPage() === 1) {
            $this->SetY(40);
            $this->SetFont('georgia', 'B', 14);
            $this->Cell(0, 10, 'MONTHLY INVENTORY OF PRO VIII PERSONNEL', 0, 1, 'C');
        }
    }
}


// ✅ Create PDF
$pdf = new MYPDF('L', 'mm', 'LEGAL');
$pdf->SetMargins(5, 50, 9);
$pdf->SetAutoPageBreak(TRUE, 10);
$pdf->setPrintFooter(false);
$pdf->AddPage();
$pdf->SetFont('georgia', '', 10);

// ✅ Add month + year just below the title
$pdf->Ln(-3); // small space after title
$pdf->SetFont('georgia', 'B', 15);
$pdf->Cell(0, 10, $monthName . ' ' . $year, 0, 1, 'C');
$pdf->SetFont('georgia', '', 15);
// ✅ Styles
$html = '<style>
            table { font-size: 9pt; border-collapse: collapse; }
            th { background-color: #FFE0CC; text-align: center;  font-weight:bold; font-family: georgia; }
            td { text-align: center; }
        </style>';

// ✅ Parent container table (2 columns)
$html .= '<table border="0" cellpadding="5" width="100%">
            <tr>
                <td width="50%" valign="top">';

// ---------- ACTIVE EMPLOYEES ----------
$html .= '<table border="1" cellpadding="3" width="100%">
            <thead>
                <tr>
                    <th colspan="5" style="background-color:#FFE0CC; color:black; text-align:center; font-weight:bold;">
                        ACTIVE EMPLOYEES
                    </th>
                </tr>
                <tr>
                    <th style="width:40%;">Office</th>
                    <th style="width:15%;">PERMANENT</th>
                    <th style="width:15%;">CASUAL</th>
                    <th style="width:15%;">JOC</th>
                    <th style="width:15%;">TOTAL</th>
                </tr>
            </thead>
            <tbody>';

// ---------- ACTIVE EMPLOYEES ----------
foreach ($dataActive as $emp) {
    $rowStyle = ($emp['office_name'] === 'TOTAL')
        ? ' style="background-color:#FFE0CC; font-weight:bold;"'
        : '';

    $html .= '<tr' . $rowStyle . '>
                <td style="text-align: left;">' . htmlspecialchars($emp['office_name']) . '</td>
                <td>' . htmlspecialchars($emp['permanent']) . '</td>
                <td>' . htmlspecialchars($emp['casual']) . '</td>
                <td>' . htmlspecialchars($emp['joc']) . '</td>
                <td>' . htmlspecialchars($emp['total']) . '</td>
              </tr>';
}
$html .= '</tbody></table>';

$html .= '</td><td width="50%" valign="top">';

// ---------- SEPARATED EMPLOYEES ----------
$html .= '<table border="1" cellpadding="3" width="100%">
            <thead>
                <tr>
                    <th colspan="5" style="background-color:#FFE0CC; color:black; text-align:center; font-weight:bold;">
                        SEPARATED EMPLOYEES
                    </th>
                </tr>
                <tr>
                    <th style="width:40%;">Office</th>
                    <th style="width:15%;">PERMANENT</th>
                    <th style="width:15%;">CASUAL</th>
                    <th style="width:15%;">JOC</th>
                    <th style="width:15%;">TOTAL</th>
                </tr>
            </thead>
            <tbody>';

// ---------- SEPARATED EMPLOYEES ----------
foreach ($dataSeparated as $emp) {
    $rowStyle = ($emp['office_name'] === 'TOTAL')
        ? ' style="background-color:#FFE0CC; font-weight:bold;"'
        : '';

    $html .= '<tr' . $rowStyle . '>
                <td style="text-align: left;">' . htmlspecialchars($emp['office_name']) . '</td>
                <td>' . htmlspecialchars($emp['permanent']) . '</td>
                <td>' . htmlspecialchars($emp['casual']) . '</td>
                <td>' . htmlspecialchars($emp['joc']) . '</td>
                <td>' . htmlspecialchars($emp['total']) . '</td>
              </tr>';
}
$html .= '</tbody></table>';

$html .= '</td></tr></table>';

// ✅ Write to PDF
$pdf->writeHTML($html, true, false, true, false, '');


// ---------- ACTIVE EMPLOYEES ----------
$allActive = "
    SELECT o.id_no, CONCAT(last_name, ', ', first_name, ' ', middle_name, IF(suffix IS NULL OR suffix = '', '', CONCAT(' ', suffix))) AS name, of.office_name, emp_status, position, assumption_date FROM ob_masterlist o
    JOIN offices of ON o.office_id = of.office_id
    WHERE o.status = 'Active'
";
$stmt = $conn->prepare($allActive);
$stmt->execute();
$result = $stmt->get_result();
$allActive = [];
while ($row = $result->fetch_assoc()) {
    $allActive[] = $row;
}
$stmt->close();


// ---------- ACTIVE EMPLOYEES ----------
$allInactive = "
    SELECT o.id_no, CONCAT(last_name, ', ', first_name, ' ', middle_name, IF(suffix IS NULL OR suffix = '', '', CONCAT(' ', suffix))) AS name, of.office_name, emp_status, position, assumption_date FROM ob_masterlist o
    JOIN offices of ON o.office_id = of.office_id
    WHERE o.status = 'Inactive'
";
$stmt = $conn->prepare($allInactive);
$stmt->execute();
$result = $stmt->get_result();
$allInactive = [];
while ($row = $result->fetch_assoc()) {
    $allInactive[] = $row;
}
$stmt->close();

// ---------- STYLES ----------
$html = '<style>
            table { font-size: 9pt; border-collapse: collapse; font-family: georgia; }
            th { background-color: #FFE0CC; text-align: center; font-weight:bold; font-family: georgia; }
            td { text-align: center; }
         </style>';

// ---------- ACTIVE EMPLOYEES TITLE ----------
$html .= '<h3 style="text-align:center; font-family: georgia; margin-top:15px;">ACTIVE EMPLOYEES</h3>';

// ---------- ACTIVE EMPLOYEES TABLE ----------
$html .= '<table border="1" cellpadding="4" width="100%">
            <thead>
              <tr>
                <th style="width:8%;">ID No.</th>
                <th style="width:23%;">Name</th>
                <th style="width:15%;">Office</th>
                <th style="width:8%;">Status</th>
                <th style="width:25%;">Position</th>
                <th style="width:10%;">Assumption Date</th>
                <th style="width:10%;">Remarks</th>
              </tr>
            </thead>
            <tbody>';

foreach ($allActive as $emp) {
    $html .= '<tr>
                <td style="width:8%;">' . htmlspecialchars($emp['id_no']) . '</td>
                <td style="text-align: left; width:23%;">' . htmlspecialchars($emp['name']) . '</td>
                <td style="width:15%;">' . htmlspecialchars($emp['office_name']) . '</td>
                <td style="width:8%;">' . htmlspecialchars($emp['emp_status']) . '</td>
                <td style="width:25%;">' . htmlspecialchars($emp['position']) . '</td>
                <td style="width:10%;">' . htmlspecialchars($emp['assumption_date']) . '</td>
                <td style="width:10%;"></td> <!-- Remarks empty for now -->
              </tr>';
}
$html .= '</tbody></table>';

// ---------- SEPARATED EMPLOYEES TITLE ----------
$html .= '<h3 style="text-align:center; font-family: georgia; margin-top:25px;">SEPARATED EMPLOYEES</h3>';

// ---------- SEPARATED EMPLOYEES TABLE ----------
$html .= '<table border="1" cellpadding="4" width="100%">
            <thead>
              <tr>
                <th style="width:8%;">ID No.</th>
                <th style="width:23%;">Name</th>
                <th style="width:15%;">Office</th>
                <th style="width:8%;">Status</th>
                <th style="width:25%;">Position</th>
                <th style="width:10%;">Separation Date</th>
                <th style="width:10%;">Remarks</th>
              </tr>
            </thead>
            <tbody>';

foreach ($allInactive as $emp) {
    $html .= '<tr>
                <td style="width:8%;">' . htmlspecialchars($emp['id_no']) . '</td>
                <td style="text-align: left; width:23%;">' . htmlspecialchars($emp['name']) . '</td>
                <td style="width:15%;">' . htmlspecialchars($emp['office_name']) . '</td>
                <td style="width:8%;">' . htmlspecialchars($emp['emp_status']) . '</td>
                <td style="width:25%;">' . htmlspecialchars($emp['position']) . '</td>
                <td style="width:10%;">' . htmlspecialchars($emp['assumption_date']) . '</td>
                <td style="width:10%;"></td> <!-- Remarks empty for now -->
              </tr>';
}
$html .= '</tbody></table>';

$configData = [];

// Fetch multiple signatories
$query = "
    SELECT key_name, CONCAT(first_name, ' ', middle_name, ' ', last_name) AS name 
    FROM configure 
    WHERE key_name IN ('HRU - OIC', 'OIC, MSD', 'AO IV')
";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $configData[$row['key_name']] = $row['name'];
    }
} else {
    // Fallback if not found
    $configData['HRU - OIC'] = '';
    $configData['OIC, MSD'] = '';
    $configData['AO IV'] = '';
}



// ---------- SIGNATORIES SECTION ----------
$html .= '<br><br><br> 
<table border="0" cellpadding="5" width="100%">
    <tr>
        <td width="33%" style="text-align:left;">
            Prepared by:<br><br><br>
            <b>' . htmlspecialchars($configData['HRU - OIC']) . '</b><br>
            OIC, HRU
        </td>
        <td width="33%" style="text-align:right;">
            Reviewed by:<br><br><br>
            <b>' . htmlspecialchars($configData['AO IV']) . '</b><br>
            AO IV
        </td>
        <td width="33%" style="text-align:right;">
            Certified by:<br><br><br>
            <b>' . htmlspecialchars($configData['OIC, MSD']) . '</b><br>
            OIC, MSD
        </td>
    </tr>
</table>';


// Finally render
$pdf->writeHTML($html, true, false, true, false, '');


$logo4 = asset('img/bottomlogo.jpg'); // Path to the bottom logo
// Go to the last page
$pdf->setPage($pdf->getNumPages());
// Move to bottom
$pdf->SetY(-40); // adjust vertical position from bottom (try -30, -50 depending on spacing)
// Add logo at bottom-left
$pdf->Image($logo4, 15,'',35,20,'','','',false,300,'L',false,false,0,true,false,true);


// Save PDF
$pdfDir = GENERATED_PATH . "/generated_inventory/";
if (!file_exists($pdfDir)) {
    mkdir($pdfDir, 0777, true);
}
$pdfFilePath = $pdfDir . "Inventory_Report_" . $monthName ."-". $year . ".pdf";
$pdf->Output($pdfFilePath, "F");

// Return PDF URL for download
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];

// If host is IPv6, wrap in brackets
if (strpos($host, ':') !== false && substr($host, 0, 1) !== '[') {
    $host = "[" . $host . "]";
}

$pdfUrl = $protocol . "://" . $host . "/hruis/generated/generated_inventory/" . basename($pdfFilePath);

echo json_encode(["status" => "success", "pdf" => $pdfUrl]);


// Log Activity
$act = "$uname generated Inventory report for $monthName $year.";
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
