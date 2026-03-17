<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;
require_once TCPDF; // Database connection file

$passnum = $_GET['passnum'] ?? '';

if (!$passnum) {
    die("Missing pass number");
}

// Fetch leave data
$stmt = $conn->prepare("SELECT * FROM pass WHERE pass_num = ?");
$stmt->bind_param("s", $passnum);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Pass record not found");
}

$data = $result->fetch_assoc();
$emp_id = $data['emp_id'];
$date_rqst = $data['date_rqst'];
$time_stamp = $data['time_stamp'];

if ($emp_id > 0) {
    $stmt = $conn->prepare("
        SELECT 
            CONCAT(
                om.first_name, ' ',
                om.middle_name, ' ',
                om.last_name,
                CASE 
                    WHEN NULLIF(om.suffix, '') IS NOT NULL 
                        THEN CONCAT(' ', om.suffix)
                    ELSE ''
                END
            ) AS name
        FROM ob_masterlist om
        WHERE om.id = ?
    ");
    $stmt->bind_param("i", $emp_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if ($row) {
        $name = $row['name'];
    } else {
        $name = "";
    }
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
        $this->SetY(55);
        $this->SetFont('helvetica', 'B', 13);
        $this->Cell(0, 0, 'BREAKTIME/UNDERTIME PASS SLIP', 0, 1, 'C');

        
    }
}

// --- Run PDF ---
try { // Placeholder date, replace with actual date if needed
    $pdf = new MYPDF();
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(10, 50, 10);
    $pdf->SetAutoPageBreak(TRUE, 10);
    $pdf->SetTitle('Pass Slip - ' . $passnum);
    $pdf->AddPage();

    // Noa Number & Date
    $pdf->SetY(40);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetXY(167,40);
    $pdf->Cell(0, 5, ''.htmlspecialchars($passnum).'', 0, 0, '');
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, 'PASS No: __________________', 0, 1, 'R');
    $pdf->Cell(0, 5, 'Date Recieved: _______________' , 0, 1, 'R');
    $pdf->Ln(5);

    // --- Date of Request ---
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetY(70);
    $pdf->Cell(0, 5, '_________________', 0, 0, 'R');

    // Center date above the existing underline
    $pdf->SetFont('helvetica', 'B', 9);
    $textWidth = $pdf->GetStringWidth($date_rqst);
    $lineX = 155;       // starting X of the line
    $lineWidth = 55;    // approximate width of the underscores
    $textX = $lineX + ($lineWidth - $textWidth) / 2;
    $pdf->SetXY($textX, 69); // slightly above the line
    $pdf->Cell($textWidth, 5, htmlspecialchars($date_rqst), 0, 0, 'L');

    // Keep your label exactly as before
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetXY(171,74);
    $pdf->Cell(0, 5, 'Date of Request', 0, 1, '');

    // --- Underline sentence stays the same ---
    $pdf->SetY(85);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, 'I, ________________________________, hereby request to leave the corporation premises today,_________________', 0, 1, '');
    $pdf->Cell(0, 5, 'for personal reasons. In this connection, I certify that any pending work assigned to me will be accomplished on schedule.', 0, 0, '');

    // --- Center the Name above the first underline ---
    $pdf->SetFont('helvetica', 'B', 9);
    $nameWidth = $pdf->GetStringWidth($name);
    $line1X = 18;       // starting X of the first underline (after "I, ")
    $line1Width = 55;   // approximate width of that underline
    $nameX = $line1X + ($line1Width - $nameWidth) / 2;
    $pdf->SetXY($nameX, 85);
    $pdf->Cell($nameWidth, 5, htmlspecialchars($name), 0, 0, 'L');

    // --- Center the Date above the second underline ---
    $dateWidth = $pdf->GetStringWidth($date_rqst);
    $line2X = 130;      // starting X of the second underline (before the comma at the end)
    $line2Width = 102;   // approximate width of that underline
    $dateX = $line2X + ($line2Width - $dateWidth) / 2;
    $pdf->SetXY($dateX, 85);
    $pdf->Cell($dateWidth, 5, htmlspecialchars($date_rqst), 0, 0, 'L');

    $pdf->SetY(120);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, '______________________', 0, 0, 'R');
    $pdf->SetXY(163,124);
    $pdf->Cell(0, 5, 'Signature of employee', 0, 1, '');

    $pdf->SetY(130);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, 'Authorized: ______________________', 0, 0, 'L');
    $pdf->SetXY(34,134);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, 'Immediate Supervisor', 0, 1, '');

    $pdf->SetY(140);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, '________________________________________________________________________________________________', 0, 0, 'L');

    $pdf->SetY(150);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, "Guard's Action:", 0, 0, 'L');

    $pdf->SetXY(20,158);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, 'Departure Time from the Office:________AM/PM', 0, 1, '');
    $pdf->SetX(20);
    $pdf->Cell(0, 5, 'Time Returned to the Office     :________AM/PM', 0, 1, '');
    $pdf->SetX(20);
    $pdf->Cell(0, 5, 'Did not return (Mark X)             :________', 0, 1, '');

    $pdf->SetY(165);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, '____________________________________', 0, 0, 'R');
    $pdf->SetXY(137,169);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(0, 5, 'Signature over printed name of Guard on Duty', 0, 0, '');

    $logo4 = asset('img/bottomlogo.jpg'); // Path to the bottom logo

    $pdf->Ln(10);
    $pdf->Image($logo4, '', 260, 30, 40, '', '', '', false, 300, 'L', false, false, 0, true, false, true);


        // 2️⃣ Generate filename for download
        $finalFileName = 'Pass_Slip_' . $passnum . '.pdf';

        // 3️⃣ Force-download the PDF (NO SAVING ON SERVER)
        $pdf->Output($finalFileName, 'I'); // D = download
        exit;

    

} catch (Exception $e) {
    echo "An error occurred: " . $e->getMessage();
}
?>
