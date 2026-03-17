<?php
// Load path and DB connection from centralized config
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;
require_once TCPDF;

$data = $_POST;
$data['employees'] = json_decode($_POST['employees'], true);

// Safety check
if (!isset($data['employees'][0])) {
    die("Employee not found or invalid data");
}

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

        // Get current Year and Month (YYYY-MM)
$yearMonth = date("Y-m");

$firstEmployee = $data['employees'][0];
$officeCode = $firstEmployee['office_code'];

$conn->begin_transaction(); // Start transaction

try {
    // Pattern: OFFICECODE-YYYY-MM-####
    $likePattern = "$officeCode-$yearMonth-%";

    // Get latest OB_seq for this office and this year-month
    $stmt = $conn->prepare("
        SELECT OB_seq
        FROM ob
        WHERE OB_seq LIKE ?
        ORDER BY OB_seq DESC
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->bind_param("s", $likePattern);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows > 0) {
        $row            = $result->fetch_assoc();
        $lastSlipNumber = $row['OB_seq'];

        // Grab the last 4 digits after the final dash
        $lastNumber = (int)substr($lastSlipNumber, strrpos($lastSlipNumber, '-') + 1);
        $nextNumber = str_pad($lastNumber + 1, 4, "0", STR_PAD_LEFT);
    } else {
        // First slip for this office & month
        $nextNumber = "0001";
    }

    // Final format: OFFICECODE-YYYY-MM-####
    $slip_number = "$officeCode-$yearMonth-$nextNumber";

    $conn->commit(); // Finalize transaction
} catch (Exception $e) {
    $conn->rollback(); // Revert if error
    error_log("Failed to generate OB sequence: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'OB number generation failed.'
    ]);
    exit;
}



// Check if data is received
if (!$data || !isset($data['employees']) || empty($data['employees'])) {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
    exit;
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
$pdf->AddPage();

// OBS Number & Date
$pdf->SetFont('times', '', 11);
$pdf->Cell(0, 6, 'OBS No: ' . htmlspecialchars($slip_number), 0, 1, 'R');
$pdf->Cell(0, 6, 'Date Filed: ' . date('F d, Y'), 0, 1, 'R');
$pdf->Ln(5);

$ob_date_from = date("F j, Y", strtotime($data['ob_date_from']));
$ob_date_to = date("F j, Y", strtotime($data['ob_date_to']));
$destination = htmlspecialchars($data['destination']);
$num_hrs = htmlspecialchars($data['num_hrs']);
$purpose = htmlspecialchars($data['purpose']);
$mode_of_transport = isset($data['mode_of_transport']) && trim($data['mode_of_transport']) !== ''
    ? htmlspecialchars($data['mode_of_transport'])
    : null;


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

$stmt = $conn->prepare("
    INSERT INTO ob 
    (OB_seq, Emp_id, OB_date_from, OB_date_to, Destination, num_hrs, Purpose, Transpo, types) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

foreach ($data['employees'] as $employee) {

    // Format for DB insert (if TEXT field)
    $ob_date_from = date("F j, Y", strtotime($data['ob_date_from']));
    $ob_date_to   = date("F j, Y", strtotime($data['ob_date_to']));

    $stmt->bind_param(
        "sssssssss",
        $slip_number,
        $employee['emp_id'],
        $ob_date_from,
        $ob_date_to,
        $data['destination'],
        $data['num_hrs'],
        $data['purpose'],
        $data['mode_of_transport'],
        $data['type']
    );

    $stmt->execute();
}

$stmt->close();
$conn->close();


// 2️⃣ Generate filename for download
$finalFileName = 'OB_Slip_' . $slip_number . '.pdf';

// 3️⃣ Force-download the PDF (NO SAVING ON SERVER)
$pdf->Output($finalFileName, 'D'); // D = download
exit;

?>
