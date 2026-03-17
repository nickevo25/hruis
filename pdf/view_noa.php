<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;
require_once TCPDF; // Database connection file

$noa_number = $_GET['noa_num'] ?? '';

if (!$noa_number) {
    die("Missing noa_number");
}

// Fetch NOA record
$stmt = $conn->prepare("SELECT * FROM noa WHERE noa_num = ?");
$stmt->bind_param("s", $noa_number);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("NOA record not found");
}

$data = $result->fetch_assoc();
$emp_id = $data['emp_id'];

// Fetch employee info, office, and unit
$stmt = $conn->prepare("
    SELECT
        TRIM(
            CONCAT(
                ob.last_name, ', ',
                ob.first_name,
                IF(ob.middle_name IS NOT NULL AND ob.middle_name != '',
                    CONCAT(' ', ob.middle_name),
                    ''
                ),
                IF(ob.suffix IS NOT NULL AND ob.suffix != '',
                    CONCAT(' ', ob.suffix),
                    ''
                )
            )
        ) AS name,
        offices.office_name,
        units.unit_name,
        ob.Position
    FROM ob_masterlist ob
    LEFT JOIN offices ON ob.office_id = offices.office_id
    LEFT JOIN units ON ob.unit_id = units.unit_id
    WHERE ob.id = ?
");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Employee record not found");
}

$row = $result->fetch_assoc();

// Normalize values
$office        = !empty($row['office_name']) ? $row['office_name'] : null;
$unit_name     = !empty($row['unit_name']) ? $row['unit_name'] : null;
$fullName      = !empty($row['name']) ? $row['name'] : null;

$office_display =
    (!empty($office) && !empty($unit_name))
    ? "$office - $unit_name"
    : (!empty($office) ? $office : null);

$position      = !empty($row['Position']) ? $row['Position'] : null;

// NOA fields
$date           = !empty($data['date_filed']) ? $data['date_filed'] : null;
$noaType        = !empty($data['absence_type']) ? $data['absence_type'] : null;
$inclusiveDates = !empty($data['date_covered']) ? $data['date_covered'] : null;
$otherDetails   = !empty($data['otherDetails']) ? $data['otherDetails'] : null;

if (stripos($noaType, 'Others') === 0) {

    // Extract text after the colon
    $parts = explode(':', $noaType, 2);
    $extracted = isset($parts[1]) ? trim($parts[1]) : '';

    if (!empty($extracted)) {
        $otherDetails = $extracted;   // <-- NOW this becomes non-empty!
    }
}


// Collect data from DB
$configData = [];
$query = "SELECT key_name, CONCAT(first_name, ' ', middle_name, ' ', last_name) AS name FROM configure WHERE key_name = 'Regional Vice-President'";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $configData['key_name'] = $row['key_name'];
    $configData['name'] = $row['name'];
} else {
    $configData['key_name'] = 'Authorized Officer';
    $configData['name'] = '';
}


// Extend TCPDF to include a custom header
class MYPDF extends TCPDF {
    public function Header() {
        $logo1 = asset('img/logo1.PNG'); // First logo
        $logo2 = asset('img/logo2.PNG'); // Second logo (center)
        $logo3 = asset('img/logo3.PNG'); // Third logo

        $logo1Height = '13.97';
        $logo1Width = '37.85';
        $logo2Height = '18.79';
        $logo2Width = '19.55';
        $logo3Height = '17';
        $logo3Width = '80';

        $spacing = 20;
        $pageWidth = $this->getPageWidth();
        $totalLogosWidth = $logo1Width + $logo2Width + $logo3Width + (2 * $spacing);
        $startX = ($pageWidth - $totalLogosWidth) / 2;

        $this->Image($logo1, $startX, 10, $logo1Width, $logo1Height, '', '', '', false, 300, '', false, false, 0, false, false, false);
        $this->Image($logo2, $startX + $logo1Width + $spacing, 8, $logo2Width, $logo2Height, '', '', '', false, 300, '', false, false, 0, false, false, false);
        $logo3X = $startX + $logo1Width + $logo2Width + (2 * $spacing);
        $logo3Y = 10;
        $this->Image($logo3, $logo3X, 10, $logo3Width, $logo3Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Vertical line left of logo3
        $lineX = $logo3X - 1;
        $lineTopY = $logo3Y - 2;
        $lineBottomY = $logo3Y + $logo3Height + 2;
        $this->SetLineStyle(['width' => 0.3, 'color' => [0, 0, 0]]);
        $this->Line($lineX, $lineTopY, $lineX, $lineBottomY);

        // Application title
        $this->SetY(60);
        $this->SetFont('helvetica', 'B', 14);
        $this->Cell(0, 10, 'NOTICE OF ABSENCE', 0, 1, 'C');

        $this->SetFont('helvetica', '', 11);
        $this->Cell(0, 0, '(FOR CONTRACTOR PERSONNEL)', 0, 1, 'C');

        
    }
}

// --- Run PDF ---
    $pdf = new MYPDF();
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(10, 50, 10);
    $pdf->SetAutoPageBreak(TRUE, 10);
    $pdf->SetTitle('NOA - ' . $noa_number);
    $pdf->AddPage();

    // --- NOA Number & Date Section ---
    $pdf->SetY(40);

    // Label + underline for NOA No
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetXY(150, 40);
    $pdf->Cell(0, 5, 'NOA No: ________________', 0, 0, 'R');

    // Center NOA number above underline
    $pdf->SetFont('helvetica', 'B', 9);
    $lineX = 180; // adjust X to match underline start
    $lineY = 40;  // Y coordinate for underline
    $lineWidth = 10; // width to match underscores
    $textWidth = $pdf->GetStringWidth($noa_number);
    $textX = $lineX + ($lineWidth - $textWidth) / 2;
    $pdf->SetXY($textX, $lineY - 1); // slightly above underline
    $pdf->Cell($textWidth, 5, htmlspecialchars($noa_number), 0, 0, 'L');

    // Other fixed fields (still just lines)
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetXY(150, 45);
    $pdf->Cell(0, 5, 'Date Received: _______________', 0, 1, 'R');
    $pdf->SetXY(150, 50);
    $pdf->Cell(0, 5, 'Received by: _______________', 0, 1, 'R');
    $pdf->Ln(5);

    // --- Name Section ---
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetXY(10, 85);
    $pdf->Cell(0, 6, 'Name: ', 0, 0, 'L');

    // Draw underline
    $pdf->SetFont('helvetica', 'B', 10);
    $lineX = 21; 
    $lineY = 86; 
    $pdf->SetXY($lineX, $lineY);
    $pdf->Cell(0, 6, '____________________________________________', 0, 0, 'L');

    // Center name above underline
    $pdf->SetFont('helvetica', 'B', 11);
    $textWidth = $pdf->GetStringWidth($fullName);
    $lineWidth = 80; // adjust to match underscores
    $textX = $lineX + ($lineWidth - $textWidth) / 2;
    $pdf->SetXY($textX, 84);
    $pdf->Cell($textWidth, 6, htmlspecialchars($fullName), 0, 0, 'L');

    // --- Date Prepared Section ---
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetXY(110, 85);
    $pdf->Cell(0, 6, 'Date Prepared: ', 0, 0, 'L');

    // Draw underline
    $pdf->SetFont('helvetica', 'B', 10);
    $lineX = 135; 
    $lineY = 86;
    $pdf->SetXY($lineX, $lineY);
    $pdf->Cell(0, 6, '________________________________', 0, 0, 'L');

    // Center date above underline
    $pdf->SetFont('helvetica', 'B', 11);
    $textWidth = $pdf->GetStringWidth($date);
    $lineWidth = 55; // adjust to match underscores
    $textX = $lineX + ($lineWidth - $textWidth) / 2;
    $pdf->SetXY($textX, 84);
    $pdf->Cell($textWidth, 6, htmlspecialchars($date), 0, 0, 'L');

    // Label for Position
    $pdf->SetXY(10, 90); 
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 6, 'Position: ', 0, 0, 'L');

    // Draw underline at fixed position
    $pdf->SetFont('helvetica', 'B', 10);
    $lineX = 25;  // starting X for underline
    $lineY = 91;  // Y position for underline
    $pdf->SetXY($lineX, $lineY);
    $pdf->Cell(0, 6, '__________________________________________', 0, 0, 'L');

    // Now center the Position value above the underline
    $pdf->SetFont('helvetica', 'B', 10);
    $textWidth = $pdf->GetStringWidth($position);
    $lineWidth = 80; // should roughly match the underscores
    $textX = $lineX + ($lineWidth - $textWidth) / 2;

    // Print value just above underline
    $pdf->SetXY($textX, 90);
    $pdf->Cell($textWidth, 6, htmlspecialchars($position), 0, 0, 'L');

    // Office/Dept
    $pdf->SetX(110);
    $pdf->Cell(0, 6, 'Dept/Unit: ', 0, 0, 0);

    $pdf->SetFont('helvetica', 'B', 10);
    $lineX = 127;
    $lineY = 91;
    $pdf->SetXY($lineX, $lineY);
    $pdf->Cell(0, 6, '____________________________________', 0, 1, 'R');

    $pdf->SetFont('helvetica', 'B', 11);
    $nameWidth = $pdf->GetStringWidth($office_display);

    $lineWidth = 68; // adjust until it matches the length of your underscores
    $nameX = $lineX + ($lineWidth - $nameWidth) / 2;

    $pdf->SetXY($nameX, 90); 
    $pdf->Cell($nameWidth, 6, htmlspecialchars($office_display), 0, 0, 'L');


    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetXY(10, 105);
    $pdf->Cell(0, 6, 'NATURE OF ABSENCE:', 0, 0, 'L');

    $pdf->SetX(110);
    $pdf->Cell(0, 6, 'NOTICE RECEIVED BY:', 0, 1, 0);

    $startX = 15;
    $startY = 112;
    $boxSize = 4;
    $labelOffsetX = 6;
    $spacingX = 50;
    $spacingY = 10;

    $pdf->SetFont('helvetica', 'B', 10);

    // Define fill color for shaded box (black)
    $pdf->SetFillColor(0, 0, 0);

    // Row 1: VACATION and MATERNITY
    $isVacation = ($noaType == 'Vacation Leave');
    $isMaternity = ($noaType == 'Maternity Leave');

    $pdf->Rect($startX, $startY, $boxSize, $boxSize, $isVacation ? 'F' : ''); // VACATION
    $pdf->Text($startX + $labelOffsetX, $startY, 'VACATION');

    $pdf->Rect($startX + $spacingX, $startY, $boxSize, $boxSize, $isMaternity ? 'F' : ''); // MATERNITY
    $pdf->Text($startX + $spacingX + $labelOffsetX, $startY, 'MATERNITY');

    // Row 2: SICK and OTHERS
    $isSick = ($noaType == 'Sick Leave');
    $isOthers = (stripos($noaType, 'Others') === 0);

    $pdf->Rect($startX, $startY + $spacingY, $boxSize, $boxSize, $isSick ? 'F' : ''); // SICK
    $pdf->Text($startX + $labelOffsetX, $startY + $spacingY, 'SICK');

    $pdf->Rect($startX + $spacingX, $startY + $spacingY, $boxSize, $boxSize, $isOthers ? 'F' : ''); // OTHERS
    $pdf->Text($startX + $spacingX + $labelOffsetX, $startY + $spacingY, 'OTHERS');


    // Width of underscores (adjust to match exactly)
    $lineWidth = 60; // example length in mm — match your underscores length

    // Position for first line
    $pdf->SetXY(10, 130);

    // Draw the underscore placeholders
    $pdf->Cell($lineWidth, 6, str_repeat('_', 45), 0, 1, 'L'); // first line
    $pdf->SetX(10);
    $pdf->Cell($lineWidth, 6, str_repeat('_', 45), 0, 1, 'L'); // second line

    // If text exists, print it over the underscores
    if (!empty($otherDetails)) {
        $pdf->SetXY(10.5, 130.5); // small offset
        $pdf->MultiCell($lineWidth, 6, $otherDetails, 0, 'L'); // wrap to same width as underscores
    }

    $pdf->SetFont('helvetica', '', 11);
    $pdf->SetXY(10, 145);
    $pdf->Cell(0, 6, 'DATE COVERED:', 0, 0, 'L');

    // Line under the date (stays where it is)
    $pdf->SetX(42);
    $pdf->Cell(0, 6, '_________________________', 0, 1, 'L');

    // Inclusive dates content (wraps if too long)
    $pdf->SetXY(43, 145); // same X and Y to match original
    $pdf->MultiCell(60, 6, htmlspecialchars($inclusiveDates), 0, 'L');

    // Draw the underline exactly at the original position
    $pdf->SetFont('helvetica', '', 11);
    $pdf->SetXY(10, 178);
    $pdf->Cell(0, 6, '________________________________________', 0, 1, 'L');

    // Now center the name above the line
    $pdf->SetFont('helvetica', 'B', 11);

    // Measure name width
    $nameWidth = $pdf->GetStringWidth($fullName);

    // Calculate X so the name is centered relative to the underline (starting at X=10, width = same length as underscores ~ 120mm)
    $lineX = 10;
    $lineWidth = 85; // adjust to match how long your underline looks
    $nameX = $lineX + ($lineWidth - $nameWidth) / 2;

    // Print the name slightly above the line
    $pdf->SetXY($nameX, 177);
    $pdf->Cell($nameWidth, 6, htmlspecialchars($fullName), 0, 0, 'L');

    $pdf->SetXY(27, 183);
    $pdf->Cell(0, 6, 'Name & Signature of Contractor', 0, 0, 'L');
    $pdf->SetXY(10, 190);
    $pdf->Cell(0, 6, 'Date:', 0, 0, 'L');
    $pdf->SetX(20);
    $pdf->Cell(0, 6, '___________________________________', 0, 1, 'L');


    // Set position below "NOTICE RECEIVED BY:"
    $pdf->SetFont('helvetica', '', 11);
    $pdf->SetY(112);
    $pdf->Cell(0, 6, '_________________________________________', 0, 1, 'R');
    $pdf->SetFont('helvetica', '', 11);
    $pdf->SetXY(117,117);
    $pdf->Cell(0, 6, 'NAME & SIGNATURE OF SUPERVISOR', 0, 1, '');

    //RVP ACTION
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetXY(110,140);
    $pdf->Cell(50, 6, "RVP's ACTION", 0, 1, 0);

    // Set font for options
    $pdf->SetFont('helvetica', '', 11);

    // Approved checkbox
    $pdf->SetXY(115, 150);
    $pdf->Cell(5, 5, '', 1); // Box
    $pdf->SetXY(122, 150);
    $pdf->Cell(25, 5, 'Approved', 0, 0, 0);

    // Disapproved checkbox
    $pdf->SetXY(150, 150);
    $pdf->Cell(5, 5, '', 1); // Box
    $pdf->SetXY(157, 150);
    $pdf->Cell(30, 5, 'Disapproved', 0, 0, 0);

    $pdf->SetFont('helvetica', '', 11);
    $pdf->SetXY(110,160);
    $pdf->Cell(50, 6, "Remarks:", 0, 1, 0);

    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetY(165);
    $pdf->Cell(0, 6, '_________________________________________', 0, 1, 'R');
    $pdf->SetX(110);
    $pdf->Cell(0, 6, '_________________________________________', 0, 1, 'R');

    // RVP SIGNATURE
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetXY(138,209);
    $pdf->Cell(0, 6, ''. $configData['name'] . '', 0, 0, '');
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetXY(132,210);
    $pdf->Cell(50, 6, '_______________________', 0, 1, 0);
    $pdf->SetX(135);
    $pdf->Cell(50, 6, 'Regional Vice President', 0, 1, 0);

    $logo4 = asset('img/bottomlogo.jpg'); // Path to the bottom logo

    // Move cursor near the bottom
    $pdf->SetY(-40);

    // === Column 1: Logo ===
    $pdf->Image($logo4, $pdf->GetX(), $pdf->GetY(), 30, 30, '', '', '', false, 300, '', false, false, 0, true, false, false);

    // Add a little space between logo and text
    $pdf->SetX($pdf->GetX() + 35); // 30 (logo width) + 5 (spacing)

    // === Column 2: Instructions ===
    $pdf->SetFont('helvetica', '', 10);
    $instructions = "Instructions:\n1. Duly accomplished form must be submitted to HRU at least 3 days in advance for absences not due to illness/sickness.\n2. If the reason for absences is due to sickness/illness, the form must be forwarded to HRU within one day immediately after reporting to work.";

    // Width = total page width - margins - logo width - spacing
    $usableWidth = $pdf->getPageWidth() - $pdf->getMargins()['right'] - $pdf->GetX();
    $pdf->MultiCell($usableWidth, 6, $instructions, 0, 'L', false, 1, '', '', true);

    // 2️⃣ Generate filename for download
    $finalFileName = 'NOA_' . $noa_number . '.pdf';

    // 3️⃣ Force-download the PDF (NO SAVING ON SERVER)
    $pdf->Output($finalFileName, 'I'); // D = download
    exit;


?>
