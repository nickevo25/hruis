<?php
// Load path and DB connection from centralized config
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;
require_once TCPDF;

$OB_number = $_GET['OB_seq'] ?? '';

if (!$OB_number) {
    die("Missing OB Number");
}

// Fetch OB main data (one OB_seq, but CAN contain many emp_ids)
$stmt = $conn->prepare("SELECT * FROM ob WHERE OB_seq = ?");
$stmt->bind_param("s", $OB_number);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("OB record not found");
}

// Collect all employee IDs + get other OB info from the first row
$employeeIDs = [];
$firstRow = null;

while ($row = $result->fetch_assoc()) {
    if ($firstRow === null) $firstRow = $row;  // store OB info only once
    $employeeIDs[] = $row['emp_id'];           // add each emp_id
}

// OB main info
$ob_date_from      = $firstRow['OB_date_from'];
$ob_date_to        = $firstRow['OB_date_to'];
$destination       = $firstRow['Destination'];
$num_hrs           = $firstRow['num_hrs'];
$purpose           = $firstRow['Purpose'];
$mode_of_transport = $firstRow['Transpo'];
$type              = $firstRow['types'];
$time_stamp        = $firstRow['time_stamp'];
$formattedDate     = date("F d, Y", strtotime($time_stamp));

// Prepare to store all employees
$employees = [];


// LOOP THROUGH EACH EMPLOYEE FOR THE OB
foreach ($employeeIDs as $emp_id) {

    $stmt = $conn->prepare("
        SELECT
            CONCAT(
                om.last_name, ', ',
                om.first_name, ' ',
                om.middle_name,
                IF(om.suffix IS NOT NULL AND om.suffix != '', CONCAT(' ', om.suffix), '')
            ) AS name,

            offices.office_name as office,
            units.unit_name as unit,

            (
                SELECT CONCAT(
                    head.first_name, ' ',
                    head.middle_name, ' ',
                    head.last_name,
                    IF(head.suffix IS NOT NULL AND head.suffix != '', CONCAT(' ', head.suffix), '')
                )
                FROM ob_masterlist head
                WHERE head.id = (
                    CASE
                        WHEN h.emp_id = om.id AND h.lhio_head_id IS NOT NULL
                            THEN h.lhio_head_id
                        ELSE h.emp_id
                    END
                )
            ) AS head,

            om.Position,
            om.SG

        FROM ob_masterlist om
        LEFT JOIN offices ON om.office_id = offices.office_id
        LEFT JOIN units ON om.unit_id = units.unit_id
        LEFT JOIN heads h 
            ON h.office_id = om.office_id 
           AND (h.unit_id = om.unit_id OR h.unit_id IS NULL)
        WHERE om.id = ?
    ");

    $stmt->bind_param("i", $emp_id);
    $stmt->execute();
    $empResult = $stmt->get_result();

    if ($empResult->num_rows > 0) {
    $row = $empResult->fetch_assoc();

   // Define suffixes that DO NOT require a comma
    $noCommaSuffixes = [
        'SR','JR','Sr','Jr','sr','jr',
        'II','III','IV','V',
        'JR.','SR.','Jr.','Sr.','sr.','jr.'
    ];

    // Define ALL valid suffixes (to detect real suffix)
    $allValidSuffixes = array_merge($noCommaSuffixes, [
        'MD','PhD','RN','Esq','CPA','MD.','PhD.','RN.','Esq.','CPA.'
    ]);

    if (!empty($row['head'])) {

        $parts = explode(' ', trim($row['head']));
        $lastPart = end($parts);
        $cleanSuffix = rtrim($lastPart, '.'); // remove period for matching

        // Check ONLY if lastPart is a REAL suffix
        if (in_array($lastPart, $allValidSuffixes, true) || in_array($cleanSuffix, $allValidSuffixes, true)) {

            // Remove suffix
            array_pop($parts);
            $nameBody = implode(' ', $parts);
            $suffix = $lastPart;

            // Add comma only if NOT in no-comma list
            if (!in_array($suffix, $noCommaSuffixes)) {
                $row['head'] = $nameBody . ', ' . $suffix;
            } else {
                $row['head'] = $nameBody . ' ' . $suffix;
            }

        } else {
            // No suffix → leave name as is
            $row['head'] = $row['head'];
        }
    }

        // Add the fixed row to employees array
        $employees[] = $row;
    }
}


// Attach all employee data to the $data array
$data = $firstRow;  // keep your original OB details
$data['employees'] = $employees;

$configData = [];
$query = "SELECT key_name, CONCAT(first_name, ' ', middle_name, ' ', last_name) AS name FROM configure WHERE key_name = 'Regional Vice-President'";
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


// Extend TCPDF to customize the header
class MYPDF extends TCPDF {
    public function Header() {
        // Logo paths (Ensure these images exist in the specified path)
        $logo1 = asset('img/logo1.PNG'); // First logo
        $logo2 = asset('img/logo2.PNG'); // Second logo (center)
        $logo3 = asset('img/logo3.PNG'); // Third logo

        // Individual logo sizes (adjust as needed)
        $logo1Height = 13.97;
        $logo1Width = 37.85;

        $logo2Height = 18.79;
        $logo2Width = 19.55;

        $logo3Height = 22.09;
        $logo3Width = 85.85;

        $spacing = 20; // Space between logos

        // Calculate X positions for centering
        $pageWidth = $this->getPageWidth();
        $totalLogosWidth = $logo1Width + $logo2Width + $logo3Width + (2 * $spacing);
        $startX = ($pageWidth - $totalLogosWidth) / 2;

        // Add first logo (left)
        $this->Image($logo1, $startX, 10, $logo1Width, $logo1Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Add second logo (center)
        $this->Image($logo2, $startX + $logo1Width + 15, 8, $logo2Width, $logo2Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Calculate logo3 X position
        $logo3X = $startX + $logo1Width + $logo2Width + (2 * $spacing);
        $logo3Y = 10;

        // Add vertical line to the left side of logo3
        $lineX = $logo3X - 1; // 1 unit left of logo3
        $this->SetLineStyle(['width' => 0.5]);
        $this->Line($lineX, $logo3Y - 2, $lineX, $logo3Y + $logo3Height + 2);

        // Add third logo (right)
        $this->Image($logo3, $logo3X, $logo3Y, $logo3Width, $logo3Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Move to next line
        $this->SetY(40);
        $this->SetFont('times', 'B', 14);
        $this->Cell(0, 10, 'OFFICIAL BUSINESS SLIP', 0, 1, 'C');
    }
}


// Create PDF instance
$pdf = new MYPDF();
$pdf->setPrintFooter(false);
$pdf->SetMargins(10, 50, 10);
$pdf->SetAutoPageBreak(TRUE, 10);
$pdf->SetTitle('OB Slip - ' . $OB_number);
$pdf->AddPage();

// OBS Number & Date
$pdf->SetFont('times', '', 11);
$pdf->Cell(0, 6, 'OBS No: ' . htmlspecialchars($OB_number), 0, 1, 'R');
$pdf->Cell(0, 6, 'Date Filed: ' . $formattedDate, 0, 1, 'R');
$pdf->Ln(5);


// Description
$pdf->SetFont('times', '', 10);
$pdf->writeHTML('<p><i>The following are hereby authorized to leave the office premises to conduct official business.</i></p>', true, false, true, false, '');

// Start Table
$html = '<table border="1" cellpadding="5" width="100%">
            <tr>
                <td width="70%"><b>Name of Employee/s</b></td>
                <td width="30%"><b>Date</b></td>
            </tr>';

// 🔹 Group employees into two columns (5 per column)
$column1 = array_slice($data['employees'], 0, 5);
$column2 = array_slice($data['employees'], 5, 5);
$html .= '<tr>
            <td height="25">
                <table width="100%" cellpadding="0">
                    <tr>
                        <td width="50%" style="vertical-align: top;">';

// First column
foreach ($column1 as $employee) {
    $html .= '<div style="line-height: .6;">' . htmlspecialchars($employee['name']) . '</div>';
}

$html .= '          </td>
                        <td width="50%" style="vertical-align: top;">';

// Second column
foreach ($column2 as $employee) { 
    $html .= '<div style="line-height: .6;">&nbsp;' . htmlspecialchars($employee['name']) . '</div>';
}

$html .= '
    </td>
        </tr>
    </table>
</td>
<td align="center" style="line-height: normal;">';

if ($ob_date_from === $ob_date_to) {
    // Same day → show only one date
    $html .= $ob_date_from;
} else {
    // Different days → show from and to (with optional line breaks)
    $separator = ($column1 && count($column1) === 5) ? '<br> to <br>' : ' to ';
    $html .= $ob_date_from . $separator . $ob_date_to;
}

$html .= '</td>
  </tr>';
  
// Department (Only once)
$office = htmlspecialchars($employee['office']); // Office remains the same
$units = array_unique(array_map(fn($e) => htmlspecialchars($e['unit']), $data['employees'])); // Get unique units
$unitList = implode(', ', $units); // Convert units array to a comma-separated string

$html .= '<tr>
            <td colspan="2"><b>Department/Office/Unit</b></td>
          </tr>
          <tr>
            <td colspan="2" height="25">' . $office . ' (' . $unitList . ')</td>
          </tr>';

// Destination/Location & Total No. of Hours/Days
$html .= '<tr>
            <td width="70%"><b>Destination/Location</b></td>
            <td width="30%"><b>Total No. of Hours/Days</b></td>
          </tr>
          <tr>
            <td height="25">' . $destination . '</td>
            <td>' . $num_hrs . '</td>
          </tr>';

// Purpose (Only once)
$html .= '<tr>
            <td colspan="2"><b>Purpose/s</b></td>
          </tr>
          <tr>
            <td colspan="2" height="25"><b>' . $purpose . '</b></td>
          </tr>';
// Mode of Transport with Checkboxes
$jeepney_bus = ($mode_of_transport == "Jeepney/Bus") ? "■" : "□";
$taxi = ($mode_of_transport == "Taxi") ? "■" : "□";
$own_car = ($mode_of_transport == "Own Car/Vehicle") ? "■" : "□";
$gov_vehicle = ($mode_of_transport == "Government Vehicle") ? "■" : "□";

// Set a Unicode-compatible font
$pdf->SetFont('dejavusans', '', 9); 


$html .= '<tr>
            <td width="70%"><b>Mode of Transportation</b></td>
            <td width="30%"><b>Time of Departure</b></td>
          </tr>
          <tr>
            <td rowspan="3" height="40" align="center" style="font-size: 12pt; line-height: 35px;">
                ' . $jeepney_bus . ' Jeepney/Bus &nbsp;&nbsp;&nbsp; ' . $taxi . ' Taxi <br>
                ' . $own_car . ' Own Car/Vehicle &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ' . $gov_vehicle . ' Government Vehicle
            </td>
            <td height="30"></td>
          </tr>
          <tr>
            <td height="20"><b>Time of Arrival</b></td>
          </tr>
          <tr>
            <td height="30"></td>
          </tr>
        </table>';

// Write HTML to PDF
// Write HTML table to PDF without extra spacing
$pdf->writeHTML($html, false, false, true, false, '');
$pdf->SetFont('times', '', 10);
$pdf->writeHTML('<p><i>*Only when justified by circumstance and to be supported by receipt or attached justification.</i></p>', true, false, true, false, ''); 

$hiddenOffices = [
  'Calbayog - SO',
  'LHIO - Tacloban',
  'LHIO - Catbalogan',
  'LHIO - Naval',
  'LHIO - Borongan',
  'LHIO - Maasin',
  'LHIO - Ormoc',
  'LHIO - Catarman'
];

// Noted By Section
$pdf->Ln(5);
$pdf->SetFont('times', '', 10);
$label = in_array($office, $hiddenOffices) ? 'Approved By:' : 'Noted By:';
$pdf->writeHTML("<p>$label</p>", true, false, true, false, '');
$pdf->Ln(8);

// Division Chief (Only once)
$division_chief = !empty($data['employees'][0]['head']) ? trim($data['employees'][0]['head']) : '';

// 🔹 Normalize function (handles "First Middle Last" and "Last, First Middle")
function normalizeName($name) {
    $name = trim(preg_replace('/\s+/', ' ', $name)); // clean spaces

    // Case 1: "Last, First Middle"
    if (strpos($name, ',') !== false) {
        [$last, $rest] = array_map('trim', explode(',', $name, 2));
        return strtoupper($rest . ' ' . $last);
    }

    // Case 2: already "First Middle Last"
    return strtoupper($name);
}

// 🔹 Normalize division chief
$normalizedChief = normalizeName($division_chief);

// 🔹 Normalize employee names
$employeeNames = array_map(
    fn($e) => normalizeName($e['name']),
    $data['employees']
);

// 🔹 If division chief matches any employee (in either format), blank it
if (in_array($normalizedChief, $employeeNames)) {
    $division_chief = '';
}

// Adjust alignment
$pdf->SetX(26);
$pdf->SetFont('times', 'B', 10);
$pdf->Cell(0, 6, $division_chief, 0, 1, 'L');

// Signature Line
$pdf->SetFont('times', '', 10);
$pdf->Line(10, $pdf->GetY(), 98, $pdf->GetY());
$pdf->writeHTML('<p>Signature over Printed Name of Division Chief / LHIO Head</p>', true, false, true, false, '');


// --- PDF section ---
if (!in_array($office, $hiddenOffices)) {
    $pdf->Ln(15);
    $pdf->writeHTML('<p>Approved By:</p>', true, false, true, false, '');
    $pdf->Ln(11);

    // Dynamic name and title
    $officerName = !empty($configData['name']) ? strtoupper($configData['name']) : '____________________';
    $officerTitle = !empty($configData['key_name']) ? $configData['key_name'] : 'Authorized Officer';

    $pdf->writeHTML("<p><b>{$officerName}</b></p>", true, false, true, false, '');
    $pdf->writeHTML("<p>{$officerTitle}</p>", true, false, true, false, '');
}

$logo4 = asset('img/bottomlogo.jpg'); // Path to the bottom logo

$pdf->Ln(10);
$pdf->Image($logo4, '', 260, 30, 40, '', '', '', false, 300, 'L', false, false, 0, true, false, true);


// 2️⃣ Generate filename for download
$finalFileName = 'OB_Slip_' . $OB_number . '.pdf';

// 3️⃣ Force-download the PDF (NO SAVING ON SERVER)
$pdf->Output($finalFileName, 'I'); // D = download
exit;

?>
