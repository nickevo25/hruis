<?php
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;
require_once TCPDF; // Database connection file

$leave_number = $_GET['leave_seq'] ?? '';

if (!$leave_number) {
    die("Missing leave_number");
}

// Fetch leave data
$stmt = $conn->prepare("SELECT * FROM leave_application WHERE leave_seq = ?");
$stmt->bind_param("s", $leave_number);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Leave record not found");
}

$data = $result->fetch_assoc();
$emp_id = $data['emp_id'];

// Fetch employee + office data
$stmt = $conn->prepare("
    SELECT
        CONCAT(
            ob_masterlist.last_name, ', ', 
            ob_masterlist.first_name, ' ',
            ob_masterlist.middle_name,
            IF(ob_masterlist.suffix IS NOT NULL AND ob_masterlist.suffix != '', 
                CONCAT(' ', ob_masterlist.suffix), 
                ''
            )
        ) AS Name,
        offices.office_name,
        ob_masterlist.Position,
        ob_masterlist.SG
    FROM ob_masterlist
    JOIN offices ON ob_masterlist.office_id = offices.office_id
    WHERE ob_masterlist.id = ?
");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Employee record not found");
}

$row = $result->fetch_assoc();

$office       = $row['office_name'];
$Name     = $row['Name'];
$position     = $row['Position'];
$salaryGrade  = $row['SG'];
$date     = $data['file_date'];
$leaveType     = $data['leave_type'];
$inclusiveDates = $data['inclusive_dates'];
$workingDays   = $data['num_day'];
$commutation   = $data['commutation'] ?? '';

$leaveDetails  = json_decode($data['leave_detail'], true);
$recoOfficers  = json_decode($data['reco_officer'], true);
$approOfficer  = $data['appro_officer'];

$otherDetails = '';

// -------------------------------------
// MUST BE HERE: assign officer names
// -------------------------------------
$officer1_name = $recoOfficers['officer1'] ?? null;
$officer2_name = $recoOfficers['officer2'] ?? null;

// keynames
$officers = [];

$sql3 = "
    SELECT 
        id, 
        first_name, 
        middle_name, 
        last_name,
        suffix,
        key_name
    FROM configure
";

$result3 = $conn->query($sql3);

if ($result3 && $result3->num_rows > 0) {
    while ($row = $result3->fetch_assoc()) {

        $fullName = trim($row["first_name"]);

        if (!empty($row["middle_name"])) {
            $fullName .= ' ' . trim($row["middle_name"]);
        }

        $fullName .= ' ' . trim($row["last_name"]);

        if (!empty($row["suffix"])) {
            $suffix = trim($row["suffix"]);
                $noCommaSuffixes = [
                    'SR','JR','Sr','Jr','sr','jr',
                    'II','III','IV','V',
                    'JR.','SR.','Jr.','Sr.','sr.','jr.'
                ];

            if (in_array($suffix, $noCommaSuffixes, true)) {
                $fullName .= ' ' . $suffix;
            } else {
                $fullName .= ', ' . $suffix;
            }
        }

        $officers[] = [
            "name" => $fullName,
            "key_name" => $row["key_name"]
        ];
    }
}

// -------------------------------
// MATCH RECOMMENDING OFFICERS
// -------------------------------

// officer1
$officer1_key = null;
if (!empty($officer1_name)) {
    foreach ($officers as $o) {
        if (strcasecmp($officer1_name, $o["name"]) == 0) {
            $officer1_key = $o["key_name"];
            break;
        }
    }
}

// officer2
$officer2_key = null;
if (!empty($officer2_name)) {
    foreach ($officers as $o) {
        if (strcasecmp($officer2_name, $o["name"]) == 0) {
            $officer2_key = $o["key_name"];
            break;
        }
    }
}

// -------------------------------
// MATCH APPROVING OFFICER
// -------------------------------
$approKeyname = null;
if (!empty($approOfficer)) {
    foreach ($officers as $o) {
        if (strcasecmp($approOfficer, $o["name"]) == 0) {
            $approKeyname = $o["key_name"];
            break;
        }
    }
}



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

$asOfDateFormatted = '';
$vacationLeave = '';
$sickLeave = '';
$totalLeave = '';

// Check if leave type is standard or monetization of leave credits
$isVacationOrSickOrMandatory = in_array(strtoupper($leaveType), ['VACATION LEAVE', 'SICK LEAVE', 'MANDATORY/FORCE LEAVE']);
$isMonetization = isset($leaveDetails['monetizationofleavecredits']) && $leaveDetails['monetizationofleavecredits'] === 'Monetization of Leave Credits';



// First, get leave credits
$leaveQuery = "SELECT vl_before, sl_before, as_of_id
               FROM leave_credits_logs
               WHERE alaNum = '$leave_number'";

$leaveResult = $conn->query($leaveQuery);

if ($leaveResult && $row = $leaveResult->fetch_assoc()) {
    $vacationLeave = $row['vl_before'];      
    $sickLeave = $row['sl_before'];           
    $asOfDateREAL = $row['as_of_id'];  
}



// Extend TCPDF to include a custom header
class MYPDF extends TCPDF {

    public function Header() {
        // Logo paths (Ensure these images exist in the specified path)
        $logo1 = asset('img/logo1.PNG'); // First logo
        $logo2 = asset('img/logo2.PNG'); // Second logo (center)
        $logo3 = asset('img/logo3.PNG'); // Third logo

        // Individual logo sizes (adjust as needed)
        $logo1Height = '13.97';
        $logo1Width = '37.85';

        $logo2Height = '18.79';
        $logo2Width = '19.55';

        $logo3Height = '17';
        $logo3Width = '80';

        $spacing = 20; // Space between logos

        // Calculate X positions for centering
        $pageWidth = $this->getPageWidth();
        $totalLogosWidth = $logo1Width + $logo2Width + $logo3Width + (2 * $spacing);
        $startX = ($pageWidth - $totalLogosWidth) / 2;

        // Add first logo (left)
        $this->Image($logo1, $startX, 10, $logo1Width, $logo1Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Add second logo (center, larger)
        $this->Image($logo2, $startX + $logo1Width + $spacing, 8, $logo2Width, $logo2Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

        // Add third logo (right)
        $logo3X = $startX + $logo1Width + $logo2Width + (2 * $spacing);
        $logo3Y = 10;
        $this->Image($logo3, $startX + $logo1Width + $logo2Width + (2 * $spacing), 10, $logo3Width, $logo3Height, '', '', '', false, 300, '', false, false, 0, false, false, false);

       // Add vertical line to the **left side** of logo3
        $lineX = $logo3X - 1; // 1 unit to the left of logo3
        $lineTopY = $logo3Y - 2; // slightly above the top of logo
        $lineBottomY = $logo3Y + $logo3Height + 2; // slightly below the bottom of logo

        $this->SetLineStyle(['width' => 0.3, 'color' => [0, 0, 0]]);
        $this->Line($lineX, $lineTopY, $lineX, $lineBottomY);
        
        // Move to next line for application title
        $this->SetY(40);
        $this->SetFont('helvetica', 'B', 14);
        $this->Cell(0, 10, 'APPLICATION FOR LEAVE', 0, 1, 'C');

        // Add a transparent "Stamp of Date of Receipt" section above the logos, aligned to the right
         // Set transparency to 30% for the box and text

        // Position and size for the dashed-line box
        $boxX = $this->getPageWidth() - 60; // Align the box towards the right
        $boxY = + 3; // Position above the logos
        $boxWidth = 26; // Increase the width for better visibility
        $boxHeight = 7; // Adjust the height as needed

        $this->SetAlpha(0.5);
        // Draw the dashed-line box
        $this->SetLineStyle(['dash' => '1,1', 'width' => 0.1, 'color' => [0, 0, 0]]);
        $this->Rect($boxX, $boxY, $boxWidth, $boxHeight, 'D');

        // Add the text inside the box
        $this->SetFont('helvetica', '', 6);
        $this->SetXY($boxX, $boxY - 1); // Adjust the vertical position of the text
        $this->Cell($boxWidth, 10, 'Stamp of Date of Receive', 0, 0, 'C');

        $this->SetAlpha(1);
    }
}


// Initialize TCPDF
$pdf = new MYPDF();
$pdf->setPrintFooter(false);


$pdf->SetMargins(10, 50, 10);
$pdf->SetAutoPageBreak(TRUE, 9);
$pdf->SetTitle('Leave Application - ' . $leave_number);
$pdf->AddPage();

// --- Add ALA No. inline with the title ---
$pdf->SetY(40); // Same Y as the title in header
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 10, 'ALA No: ' . htmlspecialchars($leave_number), 0, 1, 'R');

$pdf->SetLineWidth(0.4);
// Draw the box around the entire form
$pdf->Rect(10, 50, 190, 235); // X, Y, Width, Height

$pdf->SetFont('helvetica', '', 9); 

// Row 1: Office/Department and Name
    $pdf->Cell(95, 10, '1. OFFICE/DEPARTMENT: '. htmlspecialchars($office) . '', 'B', 0, 'L');
    $pdf->Cell(95, 10, '2. NAME: '. htmlspecialchars($Name) . '', 'B', 1, 'L');
    
    // Row 2: Date of Filing, Position, and Salary
    $pdf->Cell(65.33, 10, '3. DATE OF FILING: '. htmlspecialchars($date) . '', 'B', 0, 'L');
    $pdf->Cell(90.33, 10, '4. POSITION: '. htmlspecialchars($position) . '', 'B', 0, 'L');
    $pdf->Cell(34.33, 10, '5. SALARY: '. htmlspecialchars($salaryGrade) . '', 'B', 1, 'L');

$pdf->SetY(70.5); 
// Row 3: Details of Application (Centered)
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, '6. DETAILS OF APPLICATION', 'T,B', 1, 'C');


// Adjust Font
$pdf->SetFont('helvetica', '', 9); 
// Create a taller box for "6.A TYPE OF LEAVE" to fit all items 
$pdf->SetXY(10, 77); 
$pdf->Cell(101, 90, '', 'T,R,B', 0, 'L'); // Increase height to 80mm

// Position the "6.A TYPE OF LEAVE" title at the top of the box
$pdf->SetXY(11, $pdf->GetY() + 1); // Slight padding inside the cell
$pdf->SetFont('helvetica', '', 9); // Bold font for section title
$pdf->Cell(90, 5, '6.A TYPE OF LEAVE', 0, 1, 'L'); // Title text

// Define the starting points
$x = 13; // X coordinate for checkbox
$y = $pdf->GetY() + 1; // Y coordinate below the title

// List of leave types with their details
$leaveTypes = [
    'Vacation Leave' => '(Sec.51, Rule XVI, Omnibus Rules Implementing E.O. No.292)',
    'Mandatory/Force Leave' => '(Sec.25, Rule XVI, Omnibus Rules Implementing E.O. No.292)',
    'Sick Leave' => '(Sec. 43, Rule XVI, Omnibus Rules Implementing E.O No.292)',
    'Maternity Leave' => '(R.A. No. 11210 / IRR issued by CSC, DOLE and SSS)',
    'Paternity Leave' => '(R.A. No. 8187 / CSC MC No. 71, s. 1998, as amended)',
    'Special Privilege Leave' => '(Sec. 21, Rule XVI, Omnibus Rules Implementing E.O No.292)',
    'Wellness Leave' => '(R.A. No. 11036 / CSC Resolution No. 2501292, s. 2025)',
    'Solo Parent Leave' => '(RA No. 8972 / CSC MC No. 8, s. 2004)',
    'Study Leave' => '(Sec. 68, Rule XVI, Omnibus Rules Implementing E.O No.292)',
    '10-Day VAWC Leave' => '(RA No. 9262 / CSC MC No. 15, s. 2005)',
    'Rehabilitation Privilege' => '(Sec. 55, Rule XVI, Omnibus Rules Implementing E.O No.292)',
    'Special Leave Benefits for Women' => '(RA No. 9710 / CSC MC No. 25, s. 2010)',
    'Special Emergency (Calamity) Leave' => '(CSC MC No. 2, s. 2012, as amended)',
    'Adoption Leave' => '(R.A. No. 8552)'
];

if (stripos($leaveType, "Others:") === 0) {
    $parts = explode(":", $leaveType, 2);

    // Checkbox will match "Others"
    $leaveType = "Others";

    // This will appear in the "Others:" text field
    $otherDetails = trim($parts[1]);
}

// Loop to dynamically position leave types and details
foreach ($leaveTypes as $type => $details) {
    if ($y + 6 > 170) { // Adjust this based on your layout
        break;
    }

    // Is this the selected type?
    $isSelected = trim(strtolower($type)) === trim(strtolower($leaveType));

    // Draw filled or unfilled box
    if ($isSelected) {
        $pdf->SetFillColor(0, 0, 0); // Black
        $pdf->Rect($x, $y, 3, 3, 'F'); // Filled rectangle
    } else {
        $pdf->Rect($x, $y, 3, 3); // Just border
    }

    // Leave type text
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetXY($x + 3.5, $y - 0.5);
    $pdf->Cell(0, 4, $type, 0, 0, 'L');

    // Details
    $typeWidth = $pdf->GetStringWidth($type) + 2;
    $pdf->SetFont('helvetica', '', 6);
    $pdf->SetXY($x + 3.5 + $typeWidth, $y - 0.5);
    $pdf->Cell(0, 4, $details, 0, 0, 'L');

    $y += 5;
}

// Draw "Others:" label under the last leave type
$pdf->SetFont('helvetica', '', 8);
$pdf->SetXY($x, $y);
$pdf->Cell(0, 4, 'Others:', 0, 1, 'L');

// Prepare user-supplied "Others" value
$leaveTypeOther = !empty($otherDetails) ? trim($otherDetails) : '';

$y += 5; // move down for the line/value

$pdf->SetXY($x + 5, $y); // slight indent

if (!empty($leaveTypeOther)) {
    // Show user input in bold
    $pdf->writeHTMLCell(75, 4, '', '', '<b>' . htmlspecialchars($leaveTypeOther) . '</b>', 0, 1, false, true, 'L');
} else {
    // Draw a blank line
    $pdf->Cell(75, 4, '_________________________', 0, 1, 'L');
}

// Set starting position for "6.B DETAILS OF LEAVE" box
$pdf->SetXY(111, $pdf->GetY() - 86); // Starting point beside "6.A TYPE OF LEAVE"
$pdf->Cell(89, 90, '', 'T,B', 0, 'L'); // Create the box with borders (80mm x 80mm)

// Position the title at the top of the box
$pdf->SetXY(112, $pdf->GetY() + 1); // Slight padding inside the box
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(75, 5, '6.B DETAILS OF LEAVE', 0, 1, 'L'); // Title text

// Define the starting coordinates for items
$x = 115; // X coordinate for checkboxes and text
$y = $pdf->GetY() + 1; // Y coordinate below the title

// List of details of leave with corresponding options
$detailsOfLeave = [
    'In case of Vacation/Special Privilege Leave' => [
        '[ ] Within the Philippines _________________',
        '[ ] Abroad (Specify) _________________'
    ],
    'In case of Sick Leave' => [
        '[ ] In Hospital (Specify) _________________',
        '[ ] Out Patient (Specify) _________________'
    ],
    'In case of Special Leave Benefits for Women' => [
        '(Specify Illness) _________________'
    ],
    'In case of Study Leave' => [
        '[ ] Completion of Master\'s Degree',
        '[ ] BAR/Board Examination Review'
    ],
    'Other purposes' => [
        '[ ] Monetization of Leave Credits',
        '[ ] Terminal Leave'
    ]
];


// Loop through each category and its items
foreach ($detailsOfLeave as $category => $options) {
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetXY($x, $y);
    $pdf->Cell(75, 4, $category, 0, 1, 'L');
    $y += 5;

    foreach ($options as $option) {
        $isCheckbox = substr($option, 0, 3) === "[ ]";
        $cleanText = $isCheckbox ? trim(substr($option, 3)) : $option;

        if ($isCheckbox) {
            // Handle checkbox-based options
            preg_match('/\[\s\]\s*(.*?)(?=\s*(?:\(|:|$))/', $option, $matches);

            // Transform the extracted key
            if (isset($matches[1])) {
                $key = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $matches[1]));
            } else {
                $key = '';
            }

            // Find value in leaveDetails
            $userValue = isset($leaveDetails[$key]) ? trim($leaveDetails[$key]) : '';
            $isSelected = !empty($userValue);

            // Draw the box
            if ($isSelected) {
                $pdf->SetFillColor(0, 0, 0);
                $pdf->Rect($x, $y + 1, 3, 3, 'F');
            } else {
                $pdf->Rect($x, $y + 1, 3, 3);
            }

            // Build label text
            if (in_array($key, ["inhospital", "outpatient", "withinthephilippines", "abroad"])) {
                // Keep label and preserve underscores if no value
                if (!empty($userValue)) {
                    $labelText = preg_replace('/_+/', '', $cleanText);
                    $labelText = rtrim($labelText, ':') . ': <b>' . htmlspecialchars($userValue) . '</b>';
                } else {
                    $labelText = $cleanText; // Retain original label with underscores
                }
            } else {
                // Replace label entirely if selected, else show default label
                $labelText = $isSelected ? $userValue : $cleanText;
            }
            
            // Use writeHTMLCell to render with HTML (bold)
            $pdf->SetXY($x + 5, $y);
            $pdf->writeHTMLCell(70, 4, '', '', $labelText, 0, 1, false, true, 'L', true);
        } else {
            // Handle non-checkbox options
            $key = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $cleanText));

            // Find value in leaveDetails
            $userValue = isset($leaveDetails[$key]) ? trim($leaveDetails[$key]) : '';

            // Replace placeholders (e.g., underscores) in non-checkbox text
            if (!empty($userValue)) {
                // Replace underscores with user input
                $labelText = preg_replace('/_+/', '', $cleanText);
                $labelText = rtrim($labelText, ':') . ': <b>' . htmlspecialchars($userValue) . '</b>';
            } else {
                $labelText = $cleanText;
            }

            $pdf->SetXY($x + 5, $y);
            $pdf->writeHTMLCell(70, 4, '', '', $labelText, 0, 1, false, true, 'L', true);
        }

        $y += 5;
    }

    $y += 3;
}

$pdf->SetXY(10, 167); 
$pdf->Cell(101, 30, '', 'R,B', 0, 'L');

// Position the "6.C NUMBER OF WORKING DAYS APPLIED FOR" title
$pdf->SetXY(11, $pdf->GetY() + 1); // Slight padding inside the cell
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(90, 5, '6.C NUMBER OF WORKING DAYS APPLIED FOR', 0, 1, 'L');

$workingDays = !empty($workingDays) ? trim($workingDays) : '';

$pdf->SetFont('helvetica', '', 8);
if (!empty($workingDays)) {
    // Indent the working days value
    $pdf->writeHTMLCell(90, 5, 30, '', '<b>' . htmlspecialchars($workingDays) . '</b>', 0, 1, false, true, 'L');
} else {
    // Indent the blank line
    $pdf->SetX(16);
    $pdf->Cell(90, 5, '_________________________', 0, 1, 'L');
}

// Indent the inclusive dates title
$pdf->SetFont('helvetica', '', 8);
$pdf->SetX(16);
$pdf->Cell(90, 5, 'INCLUSIVE DATES', 0, 1, 'L');

$inclusiveDates = !empty($inclusiveDates) ? trim($inclusiveDates) : '';

$pdf->SetFont('helvetica', '', 8);
if (!empty($inclusiveDates)) {
    // Indent the inclusive dates value
    $pdf->writeHTMLCell(90, 5, 16, '', '<b>' . htmlspecialchars($inclusiveDates) . '</b>', 0, 1, false, true, 'L');
} else {
    // Indent the blank line
    $pdf->SetX(16);
    $pdf->Cell(90, 5, '_________________________', 0, 1, 'L');
}

$commutation = !empty($commutation) ? trim($commutation) : '';

$pdf->SetXY(111, 167); // Top-left of the box
$pdf->Cell(89, 30, '', 'B', 0, 'L'); // Draw box

// Title
$pdf->SetXY(112, 168); // Padding
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(75, 5, '6.D COMMUTATION', 0, 1, 'L');

// Commutation options
$boxX = 115;
$boxY = 174; // space after the title

$pdf->SetFont('helvetica', '', 8);

// Requested
$isRequested = strtolower($commutation) === 'requested';
$pdf->SetXY($boxX, $boxY);
if ($isRequested) {
    $pdf->Rect($boxX, $boxY, 3, 3, 'F'); // Filled box
} else {
    $pdf->Rect($boxX, $boxY, 3, 3); // Empty box
}
$pdf->SetXY($boxX + 5, $boxY - 0.5);
$pdf->Cell(50, 4, 'Requested', 0, 1, 'L');

// Not Requested
$isNotRequested = strtolower($commutation) === 'not requested';
$pdf->SetXY($boxX, $boxY + 6);
if ($isNotRequested) {
    $pdf->Rect($boxX, $boxY + 6, 3, 3, 'F');
} else {
    $pdf->Rect($boxX, $boxY + 6, 3, 3);
}
$pdf->SetXY($boxX + 5, $boxY + 5.5);
$pdf->Cell(50, 4, 'Not Requested', 0, 1, 'L');

// Signature line near the bottom of the box
$pdf->SetFont('helvetica', '', 7);
$pdf->SetXY($boxX + 15, 187); // Adjust Y for bottom of 30mm box
$pdf->Cell(60, 5, '_____________________________________', 0, 1, 'L');
$pdf->SetX($boxX + 27);
$pdf->Cell(60, 4, '(Signature of Applicant)', 0, 1, 'L');


// Row 3: Details of Application (Centered)
$pdf->SetY(197.5); 
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, '7. DETAILS OF ACTION ON APPLICATION', 'T,B', 1, 'C');

$pdf->SetXY(10, 204); 
$pdf->Cell(101, 50, '', 'T,R,B', 0, 'L');

// Position the "6.C NUMBER OF WORKING DAYS APPLIED FOR" title
$pdf->SetXY(11, $pdf->GetY() + 1); // Slight padding inside the cell
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(90, 5, '7.A CERTIFICATION OF LEAVE CREDITS', 0, 1, 'L');

$pdf->SetFont('helvetica', '', 8);
$pdf->SetX(39);
$pdf->Cell(90, 5, 'As of ' . ($asOfDateREAL ?: '_______________________'), 0, 1, 'L');

$vacationUsed = 0;
$sickUsed = 0;
$vacationBalance = $vacationLeave;
$sickBalance = $sickLeave;
$vacationLikeLeaves = ['VACATION LEAVE', 'MANDATORY/FORCE LEAVE'];

function formatValue($value) {
    if (!is_numeric($value) || floatval($value) == 0) {
        return '';
    }
    return number_format(floatval($value), 3);
}

function formatWhole($value) {
    if (!is_numeric($value) || intval($value) == 0) {
        return '';
    }
    return (string) intval($value);
}

if ($isMonetization) {
    $remainingToDeduct = $workingDays; // whole number only (e.g. 1, 2)

    // Try to deduct from vacation leave
    $canDeductFromVacation = $vacationLeave - 5;
    if ($canDeductFromVacation >= 1) {
        $deductFromVacation = min(floor($canDeductFromVacation), $remainingToDeduct);
        $vacationUsed = $deductFromVacation;
        $vacationBalance -= $deductFromVacation;
        $vacationBalance = round($vacationBalance, 3);
        $remainingToDeduct -= $deductFromVacation;
    }

    // Try to deduct remaining from sick leave
    $canDeductFromSick = $sickLeave - 5;
    if ($remainingToDeduct > 0 && $canDeductFromSick >= 1) {
        $deductFromSick = min(floor($canDeductFromSick), $remainingToDeduct);
        $sickUsed = $deductFromSick;
        $sickBalance -= $deductFromSick;
        $sickBalance = round($sickBalance, 3);
        $remainingToDeduct -= $deductFromSick;
    }

} elseif (in_array(strtoupper($leaveType), $vacationLikeLeaves)) {
    $vacationUsed = $workingDays;
    $vacationBalance = $vacationLeave - $workingDays;
} elseif (strtoupper($leaveType) === 'SICK LEAVE') {
    if ($workingDays <= $sickLeave) {
        // Sick leave is enough
        $sickUsed = $workingDays;
        $sickBalance = $sickLeave - $workingDays;
    } else {
        // Not enough sick leave, use what is available, then use vacation leave for the rest
        $sickUsed = $sickLeave;
        $sickBalance = 0;

        $remaining = $workingDays - $sickUsed;

        // Deduct from vacation leave for the excess
        $vacationUsed = $remaining;
        $vacationBalance = $vacationLeave - $vacationUsed;

        // Optional: prevent negative balance
        if ($vacationBalance < 0) {
            $vacationUsed += $vacationBalance; // reduce over-deduction
            $vacationBalance = 0;
        }
    }
}


// Create the 3x4 table
$startX = 20;
$startY = $pdf->GetY() + 2; // Small spacing after "As of"
$cellWidth = 25.5; // 110mm / 4
$cellHeight = 5;
$rows = 4; // corrected: you had 4 rows of data
$cols = 3;

// Now populate the table
$tableData = [
    ['', 'Vacation Leave', 'Sick Leave'],
    ['Total Earned', formatValue($vacationLeave), formatValue($sickLeave)],
    ['Less this application', formatWhole($vacationUsed), formatWhole($sickUsed)],
    ['Balance', formatValue($vacationBalance), formatValue($sickBalance)],
];

$pdf->SetFont('helvetica', '', 7);

for ($row = 0; $row < $rows; $row++) {
    for ($col = 0; $col < $cols; $col++) {
        $x = $startX + $col * $cellWidth;
        $y = $startY + $row * $cellHeight;
        $text = isset($tableData[$row][$col]) ? $tableData[$row][$col] : '';
        $pdf->SetXY($x, $y);
        $pdf->MultiCell($cellWidth, $cellHeight, $text, 1, 'C', false, 0, '', '', true, 0, false, true, $cellHeight, 'M');
    }
    $pdf->Ln();
}

// Draw name (if any)
$pdf->SetFont('helvetica', '', 8);
$pdf->SetXY(41, $pdf->GetY() + 5);
$pdf->writeHTMLCell(90, 5, 41, $pdf->GetY() + 1, '<b>' . htmlspecialchars($configData['name']) . '</b>', 0, 1, false, true, 'L');

// Draw line
$lineY = $pdf->GetY() - 3;
$lineLength = 50;
$pdf->Line(25, $lineY + 4, 40 + $lineLength, $lineY + 4);

// Draw position
$pdf->SetFont('helvetica', '', 8);
$pdf->SetXY(50, $pdf->GetY() + 1);
$pdf->Cell(90, 5, $configData['key_name'], 0, 1, 'L');



$recoY = 205;

// Outer recommendation box
$pdf->SetXY(111, 204); 
$pdf->Cell(89, 50, '', 'T,B', 0, 'L');

$pdf->SetXY(112, $recoY);
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(75, 5, '7.B RECOMMENDATION', 0, 1, 'L');

// For approval checkbox
$recoY += 6;
$pdf->SetXY(125, $recoY);
$pdf->Rect(115, $recoY, 3, 3); // Draw checkbox
$pdf->SetXY(119, $recoY - 0.5);
$pdf->Cell(75, 4, 'For approval', 0, 1, 'L');

// For disapproval checkbox
$recoY += 5;
$pdf->SetXY(125, $recoY);
$pdf->Rect(115, $recoY, 3, 3); // Draw checkbox
$pdf->SetXY(119, $recoY - 0.5);
$pdf->Cell(75, 4, 'For disapproval due to _____________________', 0, 1, 'L');

// === Recommending Officers Section ===
$lineSpacing = 5;
$lineStartX = 119;
$lineWidth = 70;

$recoY += 2;
for ($i = 0; $i < 3; $i++) {
    $recoY += $lineSpacing;
    $pdf->Line($lineStartX, $recoY, $lineStartX + $lineWidth, $recoY);
}

$recoY += 8;
$pdf->SetFont('helvetica', '', 7);


// Format function for clean title
function formatKeyTitle($key) {
    if (!$key) return '';
    $key = str_replace(['reco_', '_'], ['', ' '], $key);
    return ucwords(trim($key));
}

if ($officer1_name && $officer2_name) {
    // === Two officers ===
    $pdf->SetXY(113, $recoY);
    $pdf->writeHTMLCell(43, 5, 113, $recoY, '<b>' . htmlspecialchars($officer1_name) . '</b>', 0, 0, false, true, 'C');
    $pdf->writeHTMLCell(43, 5, 156, $recoY, '<b>' . htmlspecialchars($officer2_name) . '</b>', 0, 1, false, true, 'C');

    // Draw signature lines under names
    $recoY += 5;
    $pdf->Line(115, $recoY, 150, $recoY); // Officer 1 line
    $pdf->Line(158, $recoY, 193, $recoY); // Officer 2 line

    // Officer titles
    $recoY += 2;
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetXY(117, $recoY);
    $pdf->Cell(32.5, 5, formatKeyTitle($officer1_key), 0, 0, 'C');
    $pdf->Cell(10, 5, '', 0, 0);
    $pdf->Cell(32.5, 5, formatKeyTitle($officer2_key), 0, 1, 'C');

} elseif ($officer1_name) {
    // === One officer ===
    $pdf->SetXY(125, $recoY);
    $pdf->writeHTMLCell(60, 5, 125, $recoY, '<b>' . htmlspecialchars($officer1_name) . '</b>', 0, 1, false, true, 'C');

    // Draw signature line under name
    $recoY += 5;
    $pdf->Line(125, $recoY, 185, $recoY);

    // Officer title
    $recoY += 2;
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetXY(125, $recoY);
    $pdf->Cell(60, 5, formatKeyTitle($officer1_key), 0, 1, 'C');
}


// Box for 7.C and 7.D
$pdf->SetXY(10, 254.5); 
$pdf->Cell(190, 30.5, '', 'T', 0, 'L');

// Title "7.C APPROVED FOR:"
$pdf->SetXY(11, $pdf->GetY() + 1); // Slight padding inside the box
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(90, 5, '7.C APPROVED FOR:', 0, 1, 'L');

// Lines and labels (reduced spacing)
$pdf->SetFont('helvetica', '', 8);
$lineStartX = 15;
$lineWidth = 20;
$labelOffsetX = $lineStartX + $lineWidth + 2;
$lineHeight = 2.5;
$currentY = $pdf->GetY() + 1;

// Define line + label pairs
$lineItems = [
    'days with pay',
    'days without pay',
    'others (Specify)'
];

foreach ($lineItems as $item) {
    $pdf->SetXY($lineStartX, $currentY);
    $pdf->Cell($lineWidth, $lineHeight, '', 'B'); // underline
    $pdf->SetXY($labelOffsetX, $currentY - 0.5); // slightly higher for alignment
    $pdf->Cell(50, $lineHeight + 1, $item, 0, 1, 'L');
    $currentY += 4; // tighter spacing than previous 6
}


// Label for 7.D
$pdf->SetXY(112, 255); // Positioning for the label
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(75, 5, '7.D DISAPPROVED DUE TO:', 0, 1, 'L');

// Start position for the lines
$lineX = 115; // Indented from the label
$lineY = $pdf->GetY() - 1; // A bit lower than the label
$lineWidth = 80;
$lineHeight = 2;

// Draw 3 underlined lines with spacing
for ($i = 0; $i < 3; $i++) {
    $pdf->SetXY($lineX, $lineY + ($i * ($lineHeight + 1)));
    $pdf->Cell($lineWidth, $lineHeight, '', 'B'); // Underlined cell
}


// Coordinates and width
$boxBottomY = 281; // Bottom of the 7.C/7.D box (254.5 + 30.5)
$centerX = 10 + (190 / 2); // Center of the box
$lineWidth = 50;
$lineX = $centerX - ($lineWidth / 2);

// Approving Officer's name (bold, centered)
$pdf->SetFont('helvetica', '', 8);
$pdf->writeHTMLCell($lineWidth, 5, $lineX, $boxBottomY - 4, '<b>' . htmlspecialchars($approOfficer) . '</b>', 0, 1, false, true, 'C');

// Line
$pdf->SetXY($lineX, $boxBottomY - 4);
$pdf->Cell($lineWidth, 2, '', 'B', 0, 'C');
  
// Label: Approving Officer
$pdf->SetXY($lineX, $boxBottomY - 1);
$pdf->SetFont('helvetica', '', 8);
$pdf->Cell($lineWidth, 5, ''.htmlspecialchars($approKeyname).'', 0, 0, 'C');

// 🔵 Output inline (NOT saved)
$filename = "Leave_Application_" . $leave_number . ".pdf";
$pdf->Output($filename, 'I'); // I = inline
exit;

?>
