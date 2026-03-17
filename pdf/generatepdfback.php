<?php
require_once('tcpdf/tcpdf.php'); // Adjust path as needed

// Retrieve JSON data from AJAX request
$data = json_decode(file_get_contents('php://input'), true);

// Check if data is received
if (!$data || !isset($data['employees']) || empty($data['employees'])) {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
    exit;
}

// Extend TCPDF to customize the header
class MYPDF extends TCPDF {
    public function Header() {
        // Logo paths (Ensure these images exist in the specified path)
        $logo1 = 'assets/img/logo1.PNG'; // First logo
        $logo2 = 'assets/img/logo2.PNG'; // Second logo (center)
        $logo3 = 'assets/img/logo3.PNG'; // Third logo

        // Individual logo sizes (adjust as needed)
        $logo1Height = '13.97';
        $logo1Width = '37.85';

        $logo2Height = '18.79';
        $logo2Width = '19.55';

        $logo3Height = '22.09';
        $logo3Width = '85.85';

        $spacing = 20; // Space between logos

        // Calculate X positions for centering
        $pageWidth = $this->getPageWidth();
        $totalLogosWidth = $logo1Width + $logo2Width + $logo3Width + (2 * $spacing);
        $startX = ($pageWidth - $totalLogosWidth) / 2;

        // Add first logo (left)
        $this->Image($logo1, $startX, 10, $logo1Width, $logo1Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Add second logo (center, larger)
        $this->Image($logo2, $startX + $logo1Width + 15, 8, $logo2Width, $logo2Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Add vertical line (height 25mm)
        $lineX = $startX + $logo1Width + $logo2Width + 28; // Position line after Logo 1
        $this->Line($lineX, 5, $lineX, 30, ['width' => 0.5]);

        // Add third logo (right)
        $this->Image($logo3, $startX + $logo1Width + $logo2Width + (2 * $spacing), 10, $logo3Width, $logo3Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Move to next line
        $this->SetY(40);
        $this->SetFont('times', 'B', 14);
        $this->Cell(0, 10, 'OFFICIAL BUSINESS SLIP', 0, 1, 'C');
    }
}

// Create PDF instance
$pdf = new MYPDF();
$pdf->SetMargins(10, 50, 10);
$pdf->SetAutoPageBreak(TRUE, 10);
$pdf->AddPage();

// OBS Number & Date
$pdf->SetFont('times', '', 11);
$pdf->Cell(0, 6, 'OBS No: ' . htmlspecialchars($data['slip_number']), 0, 1, 'R');
$pdf->Cell(0, 6, 'Date Filed: ' . date('F d, Y'), 0, 1, 'R');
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

$html .= '          </td>
                    </tr>
                </table>
            </td>
            <td align="center" style="line-height: normal;">' . date("F j, Y", strtotime($data['employees'][0]['ob_date_from'])) . ($column1 &&   count($column1) === 5 ? '<br> to <br>':' to ') . 
                   date("F j, Y", strtotime($data['employees'][0]['ob_date_to'])) . '</td>
          </tr>';
// Department (Only once)
$office = htmlspecialchars($data['employees'][0]['office']); // Office remains the same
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
            <td height="25">' . htmlspecialchars($data['employees'][0]['destination']) . '</td>
            <td>' . htmlspecialchars($data['employees'][0]['num_hrs']) . '</td>
          </tr>';

// Purpose (Only once)
$html .= '<tr>
            <td colspan="2"><b>Purpose/s</b></td>
          </tr>
          <tr>
            <td colspan="2" height="25"><b>' . htmlspecialchars($data['employees'][0]['purpose']) . '</b></td>
          </tr>';

// Mode of Transport with Checkboxes
$jeepney_bus = ($data['employees'][0]['mode_of_transport'] == "Jeepney/Bus") ? "[/]" : "[ ]";
$taxi = ($data['employees'][0]['mode_of_transport'] == "Taxi") ? "[/]" : "[ ]";
$own_car = ($data['employees'][0]['mode_of_transport'] == "Own Car") ? "[/]" : "[ ]";
$gov_vehicle = ($data['employees'][0]['mode_of_transport'] == "Government Vehicle") ? "[/]" : "[ ]";

$html .= '<tr>
            <td width="70%"><b>Mode of Transportation</b></td>
            <td width="30%"><b>Time of Departure</b></td>
          </tr>
          <tr>
            <td rowspan="3" height="40" align="center" style="font-size: 12pt; line-height: 35px;">
                ' . $jeepney_bus . ' Jeepney/Bus &nbsp;&nbsp;&nbsp; ' . $taxi . ' Taxi <br>
                ' . $own_car . ' Own Car &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ' . $gov_vehicle . ' Government Vehicle
            </td>
            <td height="30"></td>
          </tr>
          <tr>
            <td height="20"><b>Time of Arrival</b></td>
          </tr>
          <tr>
            <td height="30"></td>
          </tr>
        </table>
        <p><i>*Only when justified by circumstance and to be supported by receipt or attached justification.</i></p>';

// Write HTML to PDF
// Write HTML table to PDF without extra spacing
$pdf->writeHTML($html, true, false, true, false, ''); 

// Noted By Section
$pdf->Ln(5);
$pdf->SetFont('times', '', 10);
$pdf->writeHTML('<p>Noted By:</p>', true, false, true, false, '');
$pdf->Ln(8);

// Division Chief (Only once)
$division_chief = !empty($data['employees'][0]['head']) ? htmlspecialchars($data['employees'][0]['head']) : '';

// Adjust alignment
$pdf->SetX(26);
$pdf->SetFont('times', 'B', 10);
$pdf->Cell(0, 6, $division_chief, 0, 1, 'L');

// Signature Line
$pdf->SetFont('times', '', 10);
$pdf->Line(10, $pdf->GetY(), 98, $pdf->GetY());
$pdf->writeHTML('<p>Signature over Printed Name of Division Chief / LHIO Head</p>', true, false, true, false, '');

$pdf->Ln(15);
$pdf->writeHTML('<p>Approved By:</p>', true, false, true, false, '');
$pdf->Ln(11);
$pdf->writeHTML('<p><b>RONALD S. JABAY</b></p>', true, false, true, false, '');
$pdf->writeHTML('<p>Regional Vice-President</p>', true, false, true, false, '');

// Save PDF
$pdfDir = __DIR__ . "/generated_pdfs/";
if (!file_exists($pdfDir)) {
    mkdir($pdfDir, 0777, true);
}
$pdfFilePath = $pdfDir . "OB_Slip_" . htmlspecialchars($data['slip_number']) . ".pdf";
$pdf->Output($pdfFilePath, "F");

// Return PDF URL for download
$pdfUrl = "http://localhost/HRU/generated_pdfs/" . basename($pdfFilePath);
echo json_encode(["status" => "success", "pdf" => $pdfUrl]);
?>