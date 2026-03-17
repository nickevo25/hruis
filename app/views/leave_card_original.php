<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
if (!isset($_SESSION['emp_id'])) {
  header("Location: hris.php");
  exit();
}
$empId = (int)($_GET['emp_id'] ?? 0);
$month = (int)($_GET['month'] ?? 0);
$year  = (int)($_GET['year'] ?? 0);
$doUpdateBalances = (int)($_GET['update_bal'] ?? 1) === 1;
if ($empId <= 0 || $month < 1 || $month > 12 || $year <= 0) {
  die('Invalid parameters.');
}
function h($s){ 
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fmt_mdy($m, $d, $y){
  return ((int)$m) . '/' . ((int)$d) . '/' . ((int)$y);
}
function parse_any_date($s){
  $s = trim((string)$s);
  if ($s === '') 
    return null;
  if (preg_match('/^(0?[1-9]|1[0-2])\/(0?[1-9]|[12]\d|3[01])\/(\d{4})$/', $s, $m)) {
    $mm = (int)$m[1];
    $dd = (int)$m[2];
    $yy = (int)$m[3];
    $dt = DateTime::createFromFormat('n/j/Y', $mm.'/'.$dd.'/'.$yy);
    return $dt ?: null;
  }
  $dt = DateTime::createFromFormat('F j, Y', $s);
  if ($dt) 
    return $dt;
  $dt = DateTime::createFromFormat('M j, Y', $s);
  if ($dt) 
    return $dt;
  return null;
}
function parse_inclusive_dates_expand($text){
  $text = trim((string)$text);
  if ($text === '') 
    return [];

  // Normalize spaces
  $t = preg_replace('/\s+/', ' ', $text);

  $all = [];

  /*
   |--------------------------------------------------------------------------
   | 1️⃣ Handle ranges first (March 10-12, 2026 OR March 10 to March 12, 2026)
   |--------------------------------------------------------------------------
   */
  if (preg_match('/\s+(to|-)\s+/i', $t)) {

    $parts = preg_split('/\s+(?:to|-)\s+/i', $t);
    $a = trim($parts[0] ?? '');
    $b = trim($parts[1] ?? '');

    $da = parse_any_date($a);
    $db = parse_any_date($b);

    if ($da && $db) {
      $start = min($da->getTimestamp(), $db->getTimestamp());
      $end   = max($da->getTimestamp(), $db->getTimestamp());

      for ($ts = $start; $ts <= $end; $ts += 86400) {
        $all[] = date('n/j/Y', $ts);
      }
      return $all;
    }
  }

  /*
   |--------------------------------------------------------------------------
   | 2️⃣ If it's a single full date like "March 10, 2026"
   |--------------------------------------------------------------------------
   */
  $single = parse_any_date($t);
  if ($single) {
    return [$single->format('n/j/Y')];
  }

  /*
   |--------------------------------------------------------------------------
   | 3️⃣ Handle multiple dates separated by "/" only
   |    (avoid splitting by comma because it breaks full dates)
   |--------------------------------------------------------------------------
   */
  $segments = preg_split('/\s*\/\s*/', $t);

  foreach ($segments as $seg) {
    $seg = trim($seg);
    if ($seg === '') 
      continue;

    $d = parse_any_date($seg);

    // Fallback using strtotime
    if (!$d) {
      $ts = strtotime($seg);
      if ($ts !== false) {
        $d = new DateTime(date('Y-m-d', $ts));
      }
    }

    if ($d) {
      $all[] = $d->format('n/j/Y');
    }
  }

  // Remove duplicates safely
  $all = array_values(array_unique($all));

  return $all;
}
function round3($x){
  return number_format((float)$x, 3, '.', '');
}
function minutes_to_leave_decimal($hours, $mins){
  $hours = (float)$hours;
  $mins  = (float)$mins;
  $totalHours = $hours + ($mins / 60.0);
  $leaveDays = $totalHours / 8.0;
  return (float)round($leaveDays, 3);
}
function leave_category(string $leaveType): string {
  $t = strtoupper(trim($leaveType));
  if ($t === 'SL') 
    return 'SL';
  if ($t === 'VL')
     return 'VL';
  if (strpos($t, 'SICK') !== false) 
    return 'SL';
  if (strpos($t, 'VACATION') !== false) 
    return 'VL';
  if (strpos($t, 'FORCE') !== false) 
    return 'VL';
  if (strpos($t, 'MANDATORY') !== false) 
    return 'VL';
  return 'OTHER';
}
$stEmp = $conn->prepare("
  SELECT
    om.id AS emp_id,
    om.id_no,
    CONCAT(om.last_name, ', ', om.first_name, ' ', IFNULL(om.middle_name,''), ' ', IFNULL(om.suffix,'')) AS name,
    om.Position AS position,
    om.emp_status AS employment_status
  FROM ob_masterlist om
  WHERE om.id = ?
  LIMIT 1
");
$stEmp->bind_param('i', $empId);
$stEmp->execute();
$emp = $stEmp->get_result()->fetch_assoc();
if (!$emp) die('Employee not found.');
$conn->query("
  CREATE TABLE IF NOT EXISTS leave_card_balances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    emp_id INT NOT NULL,
    month INT NOT NULL,
    year INT NOT NULL,
    vl_forwarded DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    sl_forwarded DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    vl_ending DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    sl_ending DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_emp_month_year (emp_id, month, year)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
$startVL = 0.0;
$startSL = 0.0;
$stCache = $conn->prepare("SELECT vl_forwarded, sl_forwarded FROM leave_card_balances WHERE emp_id=? AND month=? AND year=? LIMIT 1");
$stCache->bind_param('iii', $empId, $month, $year);
$stCache->execute();
$cacheRow = $stCache->get_result()->fetch_assoc();

if ($cacheRow) {
  $startVL = (float)$cacheRow['vl_forwarded'];
  $startSL = (float)$cacheRow['sl_forwarded'];
} else {
  $pm = $month - 1;
  $py = $year;
  if ($pm < 1) { $pm = 12; $py--; }
  $stPrev = $conn->prepare("SELECT vl_ending, sl_ending FROM leave_card_balances WHERE emp_id=? AND month=? AND year=? LIMIT 1");
  $stPrev->bind_param('iii', $empId, $pm, $py);
  $stPrev->execute();
  $prevRow = $stPrev->get_result()->fetch_assoc();
  if ($prevRow) {
    $startVL = (float)$prevRow['vl_ending'];
    $startSL = (float)$prevRow['sl_ending'];
  } else {
    $stLC = $conn->prepare("SELECT vacation_leave, sick_leave FROM leave_credits WHERE emp_id=? LIMIT 1");
    $stLC->bind_param('i', $empId);
    $stLC->execute();
    $lc = $stLC->get_result()->fetch_assoc();
    if ($lc) {
      $startVL = (float)($lc['vacation_leave'] ?? 0);
      $startSL = (float)($lc['sick_leave'] ?? 0);
    }
  }
}
$prev = new DateTime(sprintf('%04d-%02d-01', $year, $month));
$prev->modify('-1 day');
$balanceAsOfLabel = $prev->format('F j, Y');
$events = [];
$stLA = $conn->prepare("
  SELECT id, leave_type, inclusive_dates, num_day
  FROM leave_application
  WHERE emp_id=? AND status in ('Pending', 'Approved')
");
$stLA->bind_param('i', $empId);
$stLA->execute();
$rsLA = $stLA->get_result();
while ($r = $rsLA->fetch_assoc()) {
  $leaveType = (string)($r['leave_type'] ?? '');
  $inclusive = (string)($r['inclusive_dates'] ?? '');
  $numDayTotal = (float)($r['num_day'] ?? 0);
  $expandedAll = parse_inclusive_dates_expand($inclusive);
  if (!count($expandedAll)) 
    continue;
  $perDateAmt = 1.0;
  if ($numDayTotal > 0 && count($expandedAll) > 0) {
    $perDateAmt = $numDayTotal / count($expandedAll);
  }
  foreach ($expandedAll as $mdy) {
    $dt = parse_any_date($mdy);
    if (!$dt) 
      continue;
    if ((int)$dt->format('n') === $month && (int)$dt->format('Y') === $year) {
      $events[] = [
        'date' => $dt,
        'kind' => 'leave',
        'leave_type' => $leaveType,
        'amount' => $perDateAmt
      ];
    }
  }
}
$headerId = 0;
$stH = $conn->prepare("SELECT id FROM mratu_headers WHERE emp_id=? AND month=? AND year=? LIMIT 1");
$stH->bind_param('iii', $empId, $month, $year);
$stH->execute();
$hdr = $stH->get_result()->fetch_assoc();
$headerId = $hdr ? (int)$hdr['id'] : 0;
if ($headerId > 0) {
  $stL = $conn->prepare("
    SELECT day, tardy_h, tardy_m, undertime_h, undertime_m
    FROM mratu_lines
    WHERE header_id=? AND day BETWEEN 1 AND 31
    ORDER BY day ASC
  ");
  $stL->bind_param('i', $headerId);
  $stL->execute();
  $rsL = $stL->get_result();
  while ($ln = $rsL->fetch_assoc()) {
    $day = (int)($ln['day'] ?? 0);
    if ($day < 1 || $day > 31) 
      continue;
    $tH = (int)($ln['tardy_h'] ?? 0);
    $tM = (int)($ln['tardy_m'] ?? 0);
    $uH = (int)($ln['undertime_h'] ?? 0);
    $uM = (int)($ln['undertime_m'] ?? 0);
    if (($tH + $tM + $uH + $uM) <= 0) 
      continue;
    $dt = DateTime::createFromFormat('n/j/Y', fmt_mdy($month, $day, $year));
    if (!$dt) 
      continue;
    $events[] = [
      'date' => $dt,
      'kind' => 'mratu',
      'tardy_h' => $tH,
      'tardy_m' => $tM,
      'under_h' => $uH,
      'under_m' => $uM
    ];
  }
}
usort($events, function($a, $b){
  return $a['date'] <=> $b['date'];
});
$rows = [];
$vlBal = $startVL;
$slBal = $startSL;
$periodLabel = date('F Y', mktime(0,0,0,$month,1,$year));
$rows[] = [
  'period' => $periodLabel,
  'particulars' => 'Balance Forwarded as of ' . $balanceAsOfLabel,
  'vl_earned' => '',
  'vl_awp' => '',
  'vl_bal' => round3($vlBal),
  'vl_awop' => '',
  'sl_earned' => '',
  'sl_awp' => '',
  'sl_bal' => round3($slBal),
  'sl_awop' => '',
  'remarks' => ''
];
foreach ($events as $ev) {
  /** @var DateTime $dt */
  $dt = $ev['date'];
  $dateStr = $dt->format('m/d/Y');
  if ($ev['kind'] === 'leave') {
    $lt = (string)$ev['leave_type'];
    $amt = (float)$ev['amount'];
    $cat = leave_category($lt);
    $vl_awp = '';
    $sl_awp = '';
    $remarks = '';
    if ($cat === 'SL') {
      $sl_awp = round3($amt);
      $slBal -= (float)$sl_awp;
      $part = 'SICK LEAVE - ' . $dateStr;
    } elseif ($cat === 'VL') {
      $vl_awp = round3($amt);
      $vlBal -= (float)$vl_awp;
      $tUpper = strtoupper($lt);
      $label = (strpos($tUpper, 'FORCE') !== false || strpos($tUpper, 'MANDATORY') !== false)
        ? 'FORCE LEAVE'
        : 'VACATION LEAVE';
      $part = $label . ' - ' . $dateStr;
    } else {
      $part = '';
      $remarks = $dateStr . ' - ' . $lt;
    }
    $rows[] = [
      'period' => $periodLabel,
      'particulars' => $part,
      'vl_earned' => '',
      'vl_awp' => $vl_awp,
      'vl_bal' => round3($vlBal),
      'vl_awop' => '',
      'sl_earned' => '',
      'sl_awp' => $sl_awp,
      'sl_bal' => round3($slBal),
      'sl_awop' => '',
      'remarks' => $remarks
    ];
    continue;
  }
  if ($ev['kind'] === 'mratu') {
    $tH = (int)$ev['tardy_h'];
    $tM = (int)$ev['tardy_m'];
    $uH = (int)$ev['under_h'];
    $uM = (int)$ev['under_m'];
    $totalH = $tH + $uH;
    $totalM = $tM + $uM;
    if ($totalM >= 60) {
      $carry = intdiv($totalM, 60);
      $totalH += $carry;
      $totalM = $totalM % 60;
    }
    $ded = minutes_to_leave_decimal($totalH, $totalM);
    $vlBal -= $ded;
    $parts = [];
    if (($uH + $uM) > 0) {
      $parts[] = ": UT = {$dateStr} ({$uH} hr/s & {$uM} min/s) = {$uH}-" . str_pad((string)$uM, 2, '0', STR_PAD_LEFT);
    }
    if (($tH + $tM) > 0) {
      $parts[] = ": T = {$dateStr} ({$tH} hr/s & {$tM} min/s) = {$tH}-" . str_pad((string)$tM, 2, '0', STR_PAD_LEFT);
    }
    $rows[] = [
      'period' => $periodLabel,
      'particulars' => implode("\n", $parts),
      'vl_earned' => '',
      'vl_awp' => round3($ded),
      'vl_bal' => round3($vlBal),
      'vl_awop' => '',
      'sl_earned' => '',
      'sl_awp' => '',
      'sl_bal' => round3($slBal),
      'sl_awop' => '',
      'remarks' => ''
    ];
    continue;
  }
}
$earned = 1.250;
$vlBal += $earned;
$slBal += $earned;
$rows[] = [
  'period' => $periodLabel,
  'particulars' => 'Earned',
  'vl_earned' => round3($earned),
  'vl_awp' => '',
  'vl_bal' => round3($vlBal),
  'vl_awop' => '',
  'sl_earned' => round3($earned),
  'sl_awp' => '',
  'sl_bal' => round3($slBal),
  'sl_awop' => '',
  'remarks' => ''
];
$endingVL = (float)round($vlBal, 3);
$endingSL = (float)round($slBal, 3);
if ($doUpdateBalances) {
  $conn->begin_transaction();
  try {
    $stUpCache = $conn->prepare("
      INSERT INTO leave_card_balances (emp_id, month, year, vl_forwarded, sl_forwarded, vl_ending, sl_ending)
      VALUES (?,?,?,?,?,?,?)
      ON DUPLICATE KEY UPDATE
        vl_forwarded=VALUES(vl_forwarded),
        sl_forwarded=VALUES(sl_forwarded),
        vl_ending=VALUES(vl_ending),
        sl_ending=VALUES(sl_ending)
    ");
    $stUpCache->bind_param('iiidddd', $empId, $month, $year, $startVL, $startSL, $endingVL, $endingSL);
    $stUpCache->execute();
    $nm = $month + 1;
    $ny = $year;
    if ($nm > 12) { $nm = 1; $ny++; }
    $stUpNext = $conn->prepare("
      INSERT INTO leave_card_balances (emp_id, month, year, vl_forwarded, sl_forwarded, vl_ending, sl_ending)
      VALUES (?,?,?,?,?,0.000,0.000)
      ON DUPLICATE KEY UPDATE
        vl_forwarded=VALUES(vl_forwarded),
        sl_forwarded=VALUES(sl_forwarded)
    ");
    $stUpNext->bind_param('iiidd', $empId, $nm, $ny, $endingVL, $endingSL);
    $stUpNext->execute();

    $stChkLC = $conn->prepare("SELECT emp_id FROM leave_credits WHERE emp_id=? LIMIT 1");
    $stChkLC->bind_param('i', $empId);
    $stChkLC->execute();
    $existsLC = $stChkLC->get_result()->fetch_assoc();
    if ($existsLC) {
      $stUpdLC = $conn->prepare("UPDATE leave_credits SET vacation_leave=?, sick_leave=? WHERE emp_id=?");
      $stUpdLC->bind_param('ddi', $endingVL, $endingSL, $empId);
      $stUpdLC->execute();
    } else {
      $stInsLC = $conn->prepare("INSERT INTO leave_credits (emp_id, vacation_leave, sick_leave) VALUES (?,?,?)");
      $stInsLC->bind_param('idd', $empId, $endingVL, $endingSL);
      $stInsLC->execute();
    }
    $conn->commit();
  } catch (Throwable $e) {
    @ $conn->rollback();
  }
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Employee Leave Card</title>
  <link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
  <link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
  <style>
    body{ 
      background:#e5e7eb; 
    }
    .paper{
      width: 1200px;
      max-width: calc(100% - 24px);
      margin: 18px auto;
      background:#fff;
      border:1px solid #cbd5e1;
      border-radius: 8px;
      padding: 14px;
      box-shadow: 0 6px 18px rgba(0,0,0,.06);
    }
    .topbar{ 
      display:flex; 
      gap:8px; 
      align-items:center; 
      margin-bottom:10px; 
    }
    .topbar .spacer{ 
      flex:1; 
    }
    .title{ 
      text-align:center; 
      font-weight:700; 
      font-size:18px; 
      margin:6px 0 10px; 
    }
    .info-grid{ 
      display:grid; 
      rid-template-columns: 1fr 1fr 1fr; 
      gap: 8px 16px; 
      font-size:12px; 
    }
    .info-grid .lbl{ 
      color:#374151; 
      width:110px; 
      display:inline-block; 
    }
    table.cardtbl{ 
      width:100%; 
      border-collapse: collapse; 
      table-layout: fixed; 
      font-size: 11px; 
    }
    table.cardtbl th, table.cardtbl td{ 
      border:1px solid #111; 
      padding:6px 6px; 
      vertical-align: top; 
    }
    table.cardtbl th{ 
      text-align:center; 
      font-weight:700; 
      background:#f3f4f6; 
    }
    .center{ 
      text-align:center; 
    }
    .wrap{ 
      white-space: pre-wrap; 
      overflow-wrap: anywhere; 
      word-break: break-word; 
    }
    .col-period{ 
      width:120px; 
    }
    .col-part{ 
      width:320px; 
    }
    .col-small{ 
      width:85px; 
    }
    .col-remarks{ 
      width:160px; 
    }
    @media print{
      @page { 
        size: A4 landscape; 
        margin: 10mm; 
      }
      body{ 
        background:#fff; 
      }
      .paper{ 
        box-shadow:none; 
        border:none; 
        width: 100%; margin:0; 
        padding:0; 
      }
      .topbar{ 
        display:none; 
      }
      table.cardtbl{ 
        font-size:10px; 
      }
      table.cardtbl th, table.cardtbl td{ 
        padding:4px 4px; 
      }
    }
  </style>
</head>
<body>
  <div class="paper">
    <div class="topbar">
      <a class="btn btn-secondary btn-sm" href="javascript:history.back()">Back</a>
      <button class="btn btn-dark btn-sm" onclick="window.print()">Print</button>
      <div class="spacer"></div>
      <div class="text-muted" style="font-size:12px;">Period: <?= h($periodLabel) ?></div>
    </div>
    <div class="title">EMPLOYEE’S LEAVE CARD</div>
    <div class="info-grid mb-2">
      <div><span class="lbl">Name:</span> <b><?= h($emp['name']) ?></b></div>
      <div><span class="lbl">Civil Status:</span> ____________________</div>
      <div><span class="lbl">GSIS Policy No.:</span> ____________________</div>
      <div><span class="lbl">Id No.:</span> <?= h($emp['id_no']) ?></div>
      <div><span class="lbl">Entrance to Duty:</span> ____________________</div>
      <div><span class="lbl">TIN No.:</span> ____________________</div>
      <div><span class="lbl">Position:</span> <?= h($emp['position']) ?></div>
      <div><span class="lbl">Unit:</span> ____________________</div>
      <div><span class="lbl">National Reference Card No.:</span> ____________________</div>
      <div><span class="lbl">Employment Status:</span> <?= h($emp['employment_status']) ?></div>
      <div></div>
      <div></div>
    </div>
    <table class="cardtbl">
      <thead>
        <tr>
          <th class="col-period" rowspan="2">PERIOD</th>
          <th class="col-part" rowspan="2">PARTICULARS</th>
          <th colspan="4">VACATION LEAVE</th>
          <th colspan="4">SICK LEAVE</th>
          <th class="col-remarks" rowspan="2">REMARKS</th>
        </tr>
        <tr>
          <th class="col-small">Earned</th>
          <th class="col-small">Absence/ Undertime<br>with Pay</th>
          <th class="col-small">Balance</th>
          <th class="col-small">Absence/ Undertime<br>without Pay</th>
          <th class="col-small">Earned</th>
          <th class="col-small">Absence/ Undertime<br>with Pay</th>
          <th class="col-small">Balance</th>
          <th class="col-small">Absence/ Undertime<br>without Pay</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="center"><?= h($r['period']) ?></td>
            <td class="wrap"><?= h($r['particulars']) ?></td>
            <td class="center"><?= h($r['vl_earned']) ?></td>
            <td class="center"><?= h($r['vl_awp']) ?></td>
            <td class="center"><?= h($r['vl_bal']) ?></td>
            <td class="center"><?= h($r['vl_awop']) ?></td>
            <td class="center"><?= h($r['sl_earned']) ?></td>
            <td class="center"><?= h($r['sl_awp']) ?></td>
            <td class="center"><?= h($r['sl_bal']) ?></td>
            <td class="center"><?= h($r['sl_awop']) ?></td>
            <td class="wrap"><?= h($r['remarks']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>
</body>
</html>