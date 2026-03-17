<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();
if (!isset($_SESSION['emp_id'])) {
  header("Location: hris.php");
  exit();
}
$empStatus = trim((string)($_GET['emp_status'] ?? ''));
$month = (int)($_GET['month'] ?? 0);
$year  = (int)($_GET['year'] ?? 0);
if ($month < 1 || $month > 12 || $year <= 0) {
  die("Invalid parameters.");
}
$monthNameUpper = strtoupper(date('F', mktime(0,0,0,$month,1)));
$monthName = date('F', mktime(0,0,0,$month,1));
$where = "WHERE 1=1";
$params = [];
$types = "";
if ($empStatus !== '') {
  $where .= " AND om.emp_status = ?";
  $types .= "s";
  $params[] = $empStatus;
}
function norm_office_name($s){
  $s = strtoupper(trim((string)$s));
  $s = preg_replace('/\s*-\s*/', ' - ', $s);
  $s = preg_replace('/\s+/', ' ', $s);
  return $s;
}
function table_exists(mysqli $conn, string $tableName): bool {
  $tableName = trim($tableName);
  if ($tableName === '') return false;
  $dbRes = $conn->query("SELECT DATABASE() AS dbname");
  $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
  $dbName = $dbRow['dbname'] ?? '';
  if ($dbName === '') return false;
  $sql = "SELECT 1
          FROM information_schema.TABLES
          WHERE TABLE_SCHEMA = ?
            AND TABLE_NAME = ?
          LIMIT 1";
  $st = $conn->prepare($sql);
  $st->bind_param("ss", $dbName, $tableName);
  $st->execute();
  $rs = $st->get_result();
  return (bool)$rs->fetch_row();
}

function column_exists(mysqli $conn, string $table, string $col): bool {
  $table = trim($table);
  $col = trim($col);
  if ($table === '' || $col === '') return false;
  $dbRes = $conn->query("SELECT DATABASE() AS dbname");
  $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
  $dbName = $dbRow['dbname'] ?? '';
  if ($dbName === '') return false;
  $sql = "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1";
  $st = $conn->prepare($sql);
  $st->bind_param("sss", $dbName, $table, $col);
  $st->execute();
  $rs = $st->get_result();
  return (bool)$rs->fetch_row();
}

// Detect assumption/hire date column used in 201.php and masterlist.
// This is used only for filtering employees who weren't yet assumed/hired for the generated MRATU month.
$assumptionCol = '';
if (table_exists($conn, 'ob_masterlist')) {
  $cands = ['assumption_date','assumption','date_assumption','assumptionDate','date_hired','hired_date','date_hired_assumption','assumption_dt'];
  foreach ($cands as $c) {
    if (column_exists($conn, 'ob_masterlist', $c)) { $assumptionCol = $c; break; }
  }
}
$assumptionSelect = $assumptionCol !== '' ? ("om.`" . $assumptionCol . "` AS assumption_date") : "NULL AS assumption_date";

function add_travel_authority_entry(&$cpoByEmp, int $empId, string $entry): void {
  $entry = trim($entry);
  if ($empId <= 0 || $entry === '') return;
  if (!isset($cpoByEmp[$empId])) $cpoByEmp[$empId] = [];
  if (!in_array($entry, $cpoByEmp[$empId], true)) $cpoByEmp[$empId][] = $entry;
}

function mdy_nozeros_from_mmddyyyy($s){
  $s = trim((string)$s);
  if ($s === '') return '';
  if (preg_match('/^(0?[1-9]|1[0-2])\/(0?[1-9]|[12]\d|3[01])\/\d{4}$/', $s)) {
    $parts = explode('/', $s);
    $m = (int)($parts[0] ?? 0);
    $d = (int)($parts[1] ?? 0);
    $y = (int)($parts[2] ?? 0);
    if ($m > 0 && $d > 0 && $y > 0) return $m . "/" . $d . "/" . $y;
  }
  return $s;
}
function build_time_info_from_db($lines, $mode, $month, $year){
  $count = 0;
  $text = [];
  foreach ($lines as $day => $ln) {
    $day = (int)$day;
    if ($day <= 0) 
      continue; 
    if ($mode === 'tardy') {
      $h = (int)($ln['tardy_h'] ?? 0);
      $m = (int)($ln['tardy_m'] ?? 0);
      $dts = trim((string)($ln['tardy_dates'] ?? ''));
    } else {
      $h = (int)($ln['undertime_h'] ?? 0);
      $m = (int)($ln['undertime_m'] ?? 0);
      $dts = trim((string)($ln['undertime_dates'] ?? ''));
    }
    if ($h === 0 && $m === 0 && $dts === '') 
      continue;
    if ($dts !== '') {
      $parts = preg_split('/[\r\n,]+/', $dts);
      $parts = array_values(array_filter(array_map('trim', $parts), fn($x)=>$x!==''));      
      if (count($parts)) {
        foreach ($parts as $p) {
          $dateOut = mdy_nozeros_from_mmddyyyy($p);
          $text[] = "{$h} - {$m}    {$dateOut}";
          $count++;
        }
        continue;
      }
    }
    $dateOut = $month . "/" . $day . "/" . $year;
    $text[] = "{$h} - {$m}    {$dateOut}";
    $count++;
  }
  return ['count'=>$count, 'text'=>implode("\n", $text)];
}
$allOffices = [];
$stOff = $conn->prepare("SELECT office_id, office_name FROM offices WHERE office_name <> 'RVP' ORDER BY office_name ASC");
$stOff->execute();
$rsOff = $stOff->get_result();
while ($r = $rsOff->fetch_assoc()) $allOffices[] = $r;
$pro8GroupOfficeNames = ['HCDMD', 'ORVP', 'MSD', 'FOD', 'FOD/LHIOS'];
$pro8GroupOfficeIds = [];
foreach ($allOffices as $o) {
  if (in_array(trim((string)$o['office_name']), $pro8GroupOfficeNames, true)) {
    $pro8GroupOfficeIds[] = (int)$o['office_id'];
  }
}
$holidays = [];
$sqlHol = "
  SELECT
    h.id, h.holiday_type, h.holiday_name, h.holiday_date,
    IFNULL(h.office_scope,'ALL') AS office_scope,
    h.office_id,
    IFNULL(o.office_name,'') AS office_name
  FROM mratu_holidays h
  LEFT JOIN offices o ON o.office_id = h.office_id
  WHERE h.month=? AND h.year=?
  ORDER BY h.holiday_date ASC, h.id ASC
";
$stHol = $conn->prepare($sqlHol);
$stHol->bind_param("ii", $month, $year);
$stHol->execute();
$rsHol = $stHol->get_result();
while ($r = $rsHol->fetch_assoc()) $holidays[] = $r;
$localH = [];
$nationalH = [];
$nationalWeekdayDates = [];
$localAllWeekdayDates = [];
$localSpecificWeekdayDatesByOffice = [];
foreach ($holidays as $h) {
  $type = strtoupper(trim((string)$h['holiday_type']));
  if ($type === 'LOCAL') $localH[] = $h; 
  else $nationalH[] = $h;
  $dt = DateTime::createFromFormat('m/d/Y', trim((string)$h['holiday_date']));
  if (!$dt) 
    continue;
  $dow = (int)$dt->format('N');
  if ($dow < 1 || $dow > 5) 
    continue;
  $ymd = $dt->format('Y-m-d');
  if ($type === 'NATIONAL') {
    $nationalWeekdayDates[$ymd] = true;
    continue;
  }
  $scope = strtoupper(trim((string)($h['office_scope'] ?? 'ALL')));
  $officeId = (int)($h['office_id'] ?? 0);
  if ($scope === 'SPECIFIC' && $officeId > 0) {
    if (!isset($localSpecificWeekdayDatesByOffice[$officeId])) $localSpecificWeekdayDatesByOffice[$officeId] = [];
    $localSpecificWeekdayDatesByOffice[$officeId][$ymd] = true;
  } else {
    $localAllWeekdayDates[$ymd] = true;
  }
}
function count_weekdays_in_month($month, $year){
  $start = new DateTime(sprintf('%04d-%02d-01', $year, $month));
  $end = clone $start;
  $end->modify('last day of this month');
  $count = 0;
  while ($start <= $end) {
    $dow = (int)$start->format('N');
    if ($dow >= 1 && $dow <= 5) $count++;
    $start->modify('+1 day');
  }
  return $count;
}
$totalWeekdays = count_weekdays_in_month($month, $year);
$globalHolidayDeduct = count($nationalWeekdayDates) + count($localAllWeekdayDates);
$workingDays = max(0, $totalWeekdays - $globalHolidayDeduct);
$workingDaysByOfficeId = [];
foreach ($allOffices as $o) {
  $oid = (int)$o['office_id'];
  $deductSet = $nationalWeekdayDates + $localAllWeekdayDates;
  if (isset($localSpecificWeekdayDatesByOffice[$oid])) {
    $deductSet = $deductSet + $localSpecificWeekdayDatesByOffice[$oid];
  }
  $workingDaysByOfficeId[$oid] = max(0, $totalWeekdays - count($deductSet));
}
$sqlEmp = "
  SELECT
    om.id AS emp_id,
    om.id_no,
    om.office_id,
    CONCAT(om.last_name, ', ', om.first_name, ' ', IFNULL(om.middle_name,''), ' ', IFNULL(om.suffix,'')) AS name,
    om.Position AS position,
    IFNULL(o.office_name,'') AS office_name,
    om.emp_status,
    {$assumptionSelect}
    FROM ob_masterlist om
  LEFT JOIN offices o ON o.office_id = om.office_id
  $where
  ORDER BY om.last_name ASC, om.first_name ASC
";
$stEmp = $conn->prepare($sqlEmp);
if ($types !== '') $stEmp->bind_param($types, ...$params);
$stEmp->execute();
$rsEmp = $stEmp->get_result();
$employeesRaw = [];
while ($r = $rsEmp->fetch_assoc()) $employeesRaw[] = $r;
function parse_any_date_to_dt($s){
  $s = trim((string)$s);
  if ($s === '') return null;
  $s = preg_replace('/\bSept\b/i', 'Sep', $s);
  if (preg_match('/^(0?[1-9]|1[0-2])\/(0?[1-9]|[12]\d|3[01])\/(\d{4})$/', $s, $m)) {
    $mm = (int)$m[1]; $dd = (int)$m[2]; $yy = (int)$m[3];
    $dt = DateTime::createFromFormat('n/j/Y', $mm.'/'.$dd.'/'.$yy);
    return $dt ?: null;
  }
  $dt = DateTime::createFromFormat('F j, Y', $s);
  if ($dt) return $dt;
  $dt = DateTime::createFromFormat('M j, Y', $s);
  if ($dt) return $dt;
  return null;
}

function discover_ob_source(mysqli $conn): array {
  $dbRes = $conn->query("SELECT DATABASE() AS dbname");
  $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
  $db = $dbRow['dbname'] ?? '';
  if ($db === '') return [];
  $sql = "
    SELECT TABLE_NAME,
           SUM(CASE WHEN COLUMN_NAME IN ('ob_no','obNo','ob_number','obnum','ob_reference','ob_ref_no','OB_seq') THEN 1 ELSE 0 END) AS has_no,
           SUM(CASE WHEN COLUMN_NAME IN ('status','ob_status','approval_status') THEN 1 ELSE 0 END) AS has_status,
           SUM(CASE WHEN COLUMN_NAME IN ('date_from','from_date','ob_date_from','travel_date_from','start_date','OB_date_from') THEN 1 ELSE 0 END) AS has_from,
           SUM(CASE WHEN COLUMN_NAME IN ('date_to','to_date','ob_date_to','travel_date_to','end_date','OB_date_to') THEN 1 ELSE 0 END) AS has_to,
           SUM(CASE WHEN COLUMN_NAME = 'id' OR COLUMN_NAME = 'OB_id' THEN 1 ELSE 0 END) AS has_id,
           SUM(CASE WHEN COLUMN_NAME = 'emp_id' THEN 1 ELSE 0 END) AS has_emp
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = ?
      AND TABLE_NAME LIKE '%ob%'
    GROUP BY TABLE_NAME
    HAVING has_no > 0 AND has_status > 0 AND has_from > 0 AND has_to > 0 AND has_id > 0
    ORDER BY has_emp DESC, TABLE_NAME ASC
    LIMIT 20
  ";
  $st = $conn->prepare($sql);
  $st->bind_param("s", $db);
  $st->execute();
  $rs = $st->get_result();
  $candidates = [];
  while ($r = $rs->fetch_assoc()) {
    $t = $r['TABLE_NAME'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_]+$/', $t)) continue;
    $candidates[] = $t;
  }
  if (count($candidates) === 0) return [];
  foreach ($candidates as $hdr) {
    $cols = [
      'id' => column_exists($conn, $hdr, 'id') ? 'id' : (column_exists($conn, $hdr, 'OB_id') ? 'OB_id' : ''),
      'no' => column_exists($conn, $hdr, 'ob_no') ? 'ob_no' :
              (column_exists($conn, $hdr, 'obNo') ? 'obNo' :
              (column_exists($conn, $hdr, 'ob_number') ? 'ob_number' :
              (column_exists($conn, $hdr, 'obnum') ? 'obnum' :
              (column_exists($conn, $hdr, 'ob_ref_no') ? 'ob_ref_no' :
              (column_exists($conn, $hdr, 'OB_seq') ? 'OB_seq' : ''))))),
      'status' => column_exists($conn, $hdr, 'status') ? 'status' :
                  (column_exists($conn, $hdr, 'ob_status') ? 'ob_status' :
                  (column_exists($conn, $hdr, 'approval_status') ? 'approval_status' : '')),
      'from' => column_exists($conn, $hdr, 'date_from') ? 'date_from' :
                (column_exists($conn, $hdr, 'from_date') ? 'from_date' :
                (column_exists($conn, $hdr, 'ob_date_from') ? 'ob_date_from' :
                (column_exists($conn, $hdr, 'travel_date_from') ? 'travel_date_from' :
                (column_exists($conn, $hdr, 'start_date') ? 'start_date' :
                (column_exists($conn, $hdr, 'OB_date_from') ? 'OB_date_from' : ''))))),
      'to' => column_exists($conn, $hdr, 'date_to') ? 'date_to' :
              (column_exists($conn, $hdr, 'to_date') ? 'to_date' :
              (column_exists($conn, $hdr, 'ob_date_to') ? 'ob_date_to' :
              (column_exists($conn, $hdr, 'travel_date_to') ? 'travel_date_to' :
              (column_exists($conn, $hdr, 'end_date') ? 'end_date' :
              (column_exists($conn, $hdr, 'OB_date_to') ? 'OB_date_to' : ''))))),
      'emp' => column_exists($conn, $hdr, 'emp_id') ? 'emp_id' : ''
    ];
    if ($cols['id'] === '' || $cols['no'] === '' || $cols['status'] === '' || $cols['from'] === '' || $cols['to'] === '') continue;

    $sqlL = "
      SELECT TABLE_NAME,
             SUM(CASE WHEN COLUMN_NAME IN ('ob_id','header_id','obheader_id','OB_id') THEN 1 ELSE 0 END) AS has_obid,
             SUM(CASE WHEN COLUMN_NAME = 'emp_id' THEN 1 ELSE 0 END) AS has_emp
      FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = ?
        AND TABLE_NAME LIKE '%ob%'
      GROUP BY TABLE_NAME
      HAVING has_obid > 0 AND has_emp > 0
      ORDER BY TABLE_NAME ASC
      LIMIT 20
    ";
    $stL = $conn->prepare($sqlL);
    $stL->bind_param("s", $db);
    $stL->execute();
    $rsL = $stL->get_result();
    $links = [];
    while ($lr = $rsL->fetch_assoc()) {
      $lt = $lr['TABLE_NAME'] ?? '';
      if (!preg_match('/^[A-Za-z0-9_]+$/', $lt)) continue;
      $links[] = $lt;
    }
    foreach ($links as $lt) {
      $obIdCol = column_exists($conn, $lt, 'ob_id') ? 'ob_id' :
                 (column_exists($conn, $lt, 'header_id') ? 'header_id' :
                 (column_exists($conn, $lt, 'obheader_id') ? 'obheader_id' :
                 (column_exists($conn, $lt, 'OB_id') ? 'OB_id' : '')));
      if ($obIdCol === '') continue;
      return ['header'=>$hdr, 'link'=>$lt, 'cols'=>$cols, 'link_cols'=>['ob_id'=>$obIdCol,'emp_id'=>'emp_id']];
    }
    if ($cols['emp'] !== '') {
      return ['header'=>$hdr, 'link'=>null, 'cols'=>$cols, 'link_cols'=>[]];
    }
  }
  return [];
}

function expand_ymd_range_in_month($fromYmd, $toYmd, int $month, int $year): array {
  $out = [];
  $fromYmd = trim((string)$fromYmd);
  $toYmd = trim((string)$toYmd);
  if ($fromYmd === '' && $toYmd === '') return $out;
  if ($fromYmd === '') $fromYmd = $toYmd;
  if ($toYmd === '') $toYmd = $fromYmd;
  $start = DateTime::createFromFormat('Y-m-d', $fromYmd);
  $end = DateTime::createFromFormat('Y-m-d', $toYmd);
  if (!$start || !$end) return $out;
  if ($end < $start) { $tmp = $start; $start = $end; $end = $tmp; }
  $monthStart = new DateTime(sprintf('%04d-%02d-01', $year, $month));
  $monthEnd = clone $monthStart;
  $monthEnd->modify('last day of this month');
  if ($end < $monthStart || $start > $monthEnd) return $out;
  if ($start < $monthStart) $start = clone $monthStart;
  if ($end > $monthEnd) $end = clone $monthEnd;
  $cur = clone $start;
  while ($cur <= $end) {
    $out[] = $cur->format('n/j/Y');
    $cur->modify('+1 day');
  }
  return $out;
}

function parse_inclusive_dates_to_month($inclusive, $month, $year){
  $inclusive = trim((string)$inclusive);
  if ($inclusive === '') return [];
  $s = preg_replace('/\s+/', ' ', $inclusive);
  $s = preg_replace('/\bSept\b/i', 'Sep', $s);
  $dates = [];
  if (preg_match('/(.+?\d{4})\s*(?:to|-)\s*(.+?\d{4})/i', $s, $m)) {
    $a = parse_any_date_to_dt($m[1]);
    $b = parse_any_date_to_dt($m[2]);
    if ($a && $b) {
      $start = clone ($a < $b ? $a : $b);
      $end   = clone ($a < $b ? $b : $a);
      while ($start <= $end) {
        if ((int)$start->format('n') === (int)$month && (int)$start->format('Y') === (int)$year) {
          $dates[] = $start->format('Y-m-d');
        }
        $start->modify('+1 day');
      }
      return $dates;
    }
  }
  if (preg_match('/^([A-Za-z]{3,9})\s+(\d{1,2})\s*(?:-|to)\s*(\d{1,2})\s*,\s*(\d{4})$/i', $s, $m)) {
    $monName = $m[1];
    $d1 = (int)$m[2];
    $d2 = (int)$m[3];
    $yy = (int)$m[4];
    $mn = (int)date('n', strtotime($monName . " 1"));
    if ($yy === (int)$year && $mn === (int)$month) {
      $start = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $yy, $mn, min($d1,$d2)));
      $end   = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $yy, $mn, max($d1,$d2)));
      if ($start && $end) {
        while ($start <= $end) {
          $dates[] = $start->format('Y-m-d');
          $start->modify('+1 day');
        }
        return $dates;
      }
    }
  }
  if (preg_match_all('/\b([A-Za-z]{3,9})\s+(\d{1,2}),\s*(\d{4})\b/', $s, $mm, PREG_SET_ORDER)) {
    foreach ($mm as $x) {
      $monName = $x[1];
      $dd = (int)$x[2];
      $yy = (int)$x[3];
      $mn = (int)date('n', strtotime($monName . " 1"));
      if ($yy === (int)$year && $mn === (int)$month) {
        $dt = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $yy, $mn, $dd));
        if ($dt) $dates[] = $dt->format('Y-m-d');
      }
    }
  }
  if (preg_match_all('/\b(0?[1-9]|1[0-2])\/(0?[1-9]|[12]\d|3[01])\/(\d{4})\b/', $s, $mm2, PREG_SET_ORDER)) {
    foreach ($mm2 as $x) {
      $mn = (int)$x[1];
      $dd = (int)$x[2];
      $yy = (int)$x[3];
      if ($yy === (int)$year && $mn === (int)$month) {
        $dt = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $yy, $mn, $dd));
        if ($dt) $dates[] = $dt->format('Y-m-d');
      }
    }
  }
  $seen = [];
  $out = [];
  foreach ($dates as $d) {
    if (isset($seen[$d])) continue;
    $seen[$d] = true;
    $out[] = $d;
  }
  return $out;
}
$empIds = array_map(fn($e)=>(int)$e['emp_id'], $employeesRaw);
$linesByEmp = [];
$remarksByEmp = [];
$leaveByEmp = [];
$cpoByEmp = [];
if (count($empIds)) {
  $placeholders = implode(",", array_fill(0, count($empIds), "?"));
  $types2 = str_repeat("i", count($empIds));
  $sqlHdr = "SELECT * FROM mratu_headers WHERE emp_id IN ($placeholders) AND month=? AND year=?";
  $stHdr = $conn->prepare($sqlHdr);
  $bindParams = array_merge($empIds, [$month, $year]);
  $typesAll = $types2 . "ii";
  $stHdr->bind_param($typesAll, ...$bindParams);
  $stHdr->execute();
  $rsHdr = $stHdr->get_result();
  $headers = [];
  while ($r = $rsHdr->fetch_assoc()) $headers[(int)$r['emp_id']] = $r;
  $hdrIds = array_map(fn($h)=>(int)$h['id'], $headers);
  $linesByHeader = [];
  if (count($hdrIds)) {
    $ph = implode(",", array_fill(0, count($hdrIds), "?"));
    $t = str_repeat("i", count($hdrIds));
    $stL = $conn->prepare("SELECT * FROM mratu_lines WHERE header_id IN ($ph)");
    $stL->bind_param($t, ...$hdrIds);
    $stL->execute();
    $rsL = $stL->get_result();
    while ($r = $rsL->fetch_assoc()) {
      $hid = (int)$r['header_id'];
      $day = (int)$r['day'];
      if (!isset($linesByHeader[$hid])) $linesByHeader[$hid] = [];
      $linesByHeader[$hid][$day] = $r;
    }
  }
  $leaveRowsByEmp = [];
  if (table_exists($conn, 'leave_application')) {
    $ph = implode(",", array_fill(0, count($empIds), "?"));
    $t = str_repeat("i", count($empIds));
    $sqlLA = "
      SELECT
        emp_id, leave_type, inclusive_dates, status
      FROM leave_application
      WHERE emp_id IN ($ph)
        AND status = 'Approved'
    ";
    $stLA = $conn->prepare($sqlLA);
    $stLA->bind_param($t, ...$empIds);
    $stLA->execute();
    $rsLA = $stLA->get_result();
    while ($r = $rsLA->fetch_assoc()) {
      $eid = (int)$r['emp_id'];
      if (!isset($leaveRowsByEmp[$eid])) $leaveRowsByEmp[$eid] = [];
      $leaveRowsByEmp[$eid][] = $r;
    }
  }
  $monthStart = sprintf("%04d-%02d-01", $year, $month);
  $monthEndDt = new DateTime($monthStart);
  $monthEndDt->modify('last day of this month');
  $monthEnd = $monthEndDt->format('Y-m-d');

  if (table_exists($conn, 'cpo_headers') && table_exists($conn, 'cpo_lines')) {
    $ph = implode(",", array_fill(0, count($empIds), "?"));
    $t = str_repeat("i", count($empIds));
    $sqlCPO = "
      SELECT
        cl.emp_id,
        ch.cpo_no,
        ch.travel_date_from,
        ch.travel_date_to
      FROM cpo_lines cl
      INNER JOIN cpo_headers ch ON ch.id = cl.header_id
      WHERE cl.emp_id IN ($ph)
        AND ch.travel_date_from <= ?
        AND ch.travel_date_to >= ?
      ORDER BY ch.travel_date_from ASC, ch.id ASC
    ";
    $stC = $conn->prepare($sqlCPO);
    $bind = array_merge($empIds, [$monthEnd, $monthStart]);
    $typesBind = $t . "ss";
    $stC->bind_param($typesBind, ...$bind);
    $stC->execute();
    $rsC = $stC->get_result();
    while ($r = $rsC->fetch_assoc()) {
      $eid = (int)$r['emp_id'];
      $df = $r['travel_date_from'];
      $dt = $r['travel_date_to'];
      $datesInMonth = expand_ymd_range_in_month($df, $dt, $month, $year);
      foreach ($datesInMonth as $dOut) {
        add_travel_authority_entry($cpoByEmp, $eid, trim((string)$r['cpo_no']) . " (" . $dOut . ")");
      }
    }
  }

  if (table_exists($conn, 'cpo_headers') && table_exists($conn, 'cpo_recipients')) {
    $ph2 = implode(",", array_fill(0, count($empIds), "?"));
    $t2 = str_repeat("i", count($empIds));
    $sqlCPO2 = "
      SELECT
        cr.emp_id,
        ch.cpo_no,
        ch.travel_date_from,
        ch.travel_date_to
      FROM cpo_recipients cr
      INNER JOIN cpo_headers ch ON ch.id = cr.cpo_id
      WHERE cr.emp_id IN ($ph2)
        AND ch.travel_date_from <= ?
        AND ch.travel_date_to >= ?
      ORDER BY ch.travel_date_from ASC, ch.id ASC
    ";
    $stC2 = $conn->prepare($sqlCPO2);
    $bind2 = array_merge($empIds, [$monthEnd, $monthStart]);
    $typesBind2 = $t2 . "ss";
    $stC2->bind_param($typesBind2, ...$bind2);
    $stC2->execute();
    $rsC2 = $stC2->get_result();
    while ($r2 = $rsC2->fetch_assoc()) {
      $eid2 = (int)$r2['emp_id'];
      $df2 = $r2['travel_date_from'];
      $dt2 = $r2['travel_date_to'];
      $datesInMonth2 = expand_ymd_range_in_month($df2, $dt2, $month, $year);
      foreach ($datesInMonth2 as $dOut2) {
        add_travel_authority_entry($cpoByEmp, $eid2, trim((string)$r2['cpo_no']) . " (" . $dOut2 . ")");
      }
    }
  }

  if (table_exists($conn, 'cpo_requests') && table_exists($conn, 'cpo_request_employees')) {
    $ph3 = implode(",", array_fill(0, count($empIds), "?"));
    $t3 = str_repeat("i", count($empIds));
    $sqlCPO3 = "
      SELECT
        cre.emp_id,
        cr.cpo_no,
        cr.travel_date
      FROM cpo_request_employees cre
      INNER JOIN cpo_requests cr ON cr.id = cre.cpo_id
      WHERE cre.emp_id IN ($ph3)
        AND cr.travel_date >= ?
        AND cr.travel_date <= ?
      ORDER BY cr.travel_date ASC, cr.id ASC
    ";
    $stC3 = $conn->prepare($sqlCPO3);
    $bind3 = array_merge($empIds, [$monthStart, $monthEnd]);
    $typesBind3 = $t3 . "ss";
    $stC3->bind_param($typesBind3, ...$bind3);
    $stC3->execute();
    $rsC3 = $stC3->get_result();
    while ($r3 = $rsC3->fetch_assoc()) {
      $eid3 = (int)$r3['emp_id'];
      $df3 = trim((string)($r3['travel_date'] ?? ''));
      if ($df3 !== '') {
        $dfOut3 = date('n/j/Y', strtotime($df3));
        add_travel_authority_entry($cpoByEmp, $eid3, trim((string)$r3['cpo_no']) . " (" . $dfOut3 . ")");
      }
    }
  }

  // Updated: Fetch APPROVED OBs and reflect them the same way as CPOs, including ranged dates clipped by MRATU month.
  $obSrc = discover_ob_source($conn);
  if (is_array($obSrc) && isset($obSrc['header']) && $obSrc['header'] !== '') {
    $hdrT = $obSrc['header'];
    $cols = $obSrc['cols'] ?? [];
    $noCol = $cols['no'] ?? '';
    $statusCol = $cols['status'] ?? '';
    $fromCol = $cols['from'] ?? '';
    $toCol = $cols['to'] ?? '';
    $empCol = $cols['emp'] ?? '';

    if ($noCol !== '' && $statusCol !== '' && $fromCol !== '' && $toCol !== '') {
      $phOB = implode(",", array_fill(0, count($empIds), "?"));
      $tOB = str_repeat("i", count($empIds));
      if (!empty($obSrc['link'])) {
        $lnT = $obSrc['link'];
        $lnCols = $obSrc['link_cols'] ?? [];
        $obIdCol = $lnCols['ob_id'] ?? 'ob_id';
        // Use STR_TO_DATE to correctly compare date strings like "December 2, 2025"
        $sqlOB = "
          SELECT
            ln.emp_id,
            hdr.`$noCol` AS ob_no,
            hdr.`$fromCol` AS date_from,
            hdr.`$toCol` AS date_to
          FROM `$lnT` ln
          INNER JOIN `$hdrT` hdr ON hdr.`{$cols['id']}` = ln.`$obIdCol`
          WHERE ln.emp_id IN ($phOB)
            AND UPPER(TRIM(hdr.`$statusCol`)) = 'APPROVED'
            AND STR_TO_DATE(hdr.`$fromCol`, '%M %e, %Y') <= ?
            AND STR_TO_DATE(hdr.`$toCol`, '%M %e, %Y') >= ?
          ORDER BY hdr.`$fromCol` ASC, hdr.`{$cols['id']}` ASC
        ";
        $stOB = $conn->prepare($sqlOB);
        $bindOB = array_merge($empIds, [$monthEnd, $monthStart]);
        $typesOB = $tOB . "ss";
        $stOB->bind_param($typesOB, ...$bindOB);
        $stOB->execute();
        $rsOB = $stOB->get_result();
        while ($rOB = $rsOB->fetch_assoc()) {
          $eidOB = (int)$rOB['emp_id'];
          $dfOB = trim((string)($rOB['date_from'] ?? ''));
          $dtOB = trim((string)($rOB['date_to'] ?? ''));
          // Convert string dates to DateTime objects, then to Y-m-d for range expansion
          $dfObj = parse_any_date_to_dt($dfOB);
          $dtObj = parse_any_date_to_dt($dtOB);
          if ($dfObj && $dtObj) {
            $dfYmd = $dfObj->format('Y-m-d');
            $dtYmd = $dtObj->format('Y-m-d');
            $datesInMonthOB = expand_ymd_range_in_month($dfYmd, $dtYmd, $month, $year);
            foreach ($datesInMonthOB as $dOutOB) {
              add_travel_authority_entry($cpoByEmp, $eidOB, trim((string)$rOB['ob_no']) . " (" . $dOutOB . ")");
            }
          }
        }
      } else if ($empCol !== '') {
        $sqlOB2 = "
          SELECT
            hdr.`$empCol` AS emp_id,
            hdr.`$noCol` AS ob_no,
            hdr.`$fromCol` AS date_from,
            hdr.`$toCol` AS date_to
          FROM `$hdrT` hdr
          WHERE hdr.`$empCol` IN ($phOB)
            AND UPPER(TRIM(hdr.`$statusCol`)) = 'APPROVED'
            AND STR_TO_DATE(hdr.`$fromCol`, '%M %e, %Y') <= ?
            AND STR_TO_DATE(hdr.`$toCol`, '%M %e, %Y') >= ?
          ORDER BY hdr.`$fromCol` ASC, hdr.`{$cols['id']}` ASC
        ";
        $stOB2 = $conn->prepare($sqlOB2);
        $bindOB2 = array_merge($empIds, [$monthEnd, $monthStart]);
        $typesOB2 = $tOB . "ss";
        $stOB2->bind_param($typesOB2, ...$bindOB2);
        $stOB2->execute();
        $rsOB2 = $stOB2->get_result();
        while ($rOB2 = $rsOB2->fetch_assoc()) {
          $eidOB2 = (int)$rOB2['emp_id'];
          $dfOB2 = trim((string)($rOB2['date_from'] ?? ''));
          $dtOB2 = trim((string)($rOB2['date_to'] ?? ''));
          $dfObj2 = parse_any_date_to_dt($dfOB2);
          $dtObj2 = parse_any_date_to_dt($dtOB2);
          if ($dfObj2 && $dtObj2) {
            $dfYmd2 = $dfObj2->format('Y-m-d');
            $dtYmd2 = $dtObj2->format('Y-m-d');
            $datesInMonthOB2 = expand_ymd_range_in_month($dfYmd2, $dtYmd2, $month, $year);
            foreach ($datesInMonthOB2 as $dOutOB2) {
              add_travel_authority_entry($cpoByEmp, $eidOB2, trim((string)$rOB2['ob_no']) . " (" . $dOutOB2 . ")");
            }
          }
        }
      }
    }
  }

  foreach ($employeesRaw as $e) {
    $eid = (int)$e['emp_id'];
    $oid = (int)($e['office_id'] ?? 0);
    $hdr = $headers[$eid] ?? null;
    $hdrId = $hdr ? (int)$hdr['id'] : 0;
    $lines = $hdrId > 0 ? ($linesByHeader[$hdrId] ?? []) : [];
    $remarks = '';
    if (isset($lines[0])) $remarks = trim((string)($lines[0]['remarks'] ?? ''));

    // Collect per-day remarks with type labels and date so the REMARKS column
    // shows e.g. "3/5 - Personal Reason (Tardy)", "3/12 - Sick (Undertime)"
    $remarksPartsAll = [];
    if ($remarks !== '') $remarksPartsAll[] = $remarks;
    foreach ($lines as $dayNum => $ln) {
      $dayNum = (int)$dayNum;
      if ($dayNum <= 0) continue;
      $datePrefix = $month . '/' . $dayNum;
      $rt = trim((string)($ln['remarks_tardy']     ?? ''));
      $ru = trim((string)($ln['remarks_undertime'] ?? ''));
      $rc = trim((string)($ln['remarks_cpo']       ?? ''));
      if ($rt !== '') $remarksPartsAll[] = $datePrefix . ' - ' . $rt . ' (Tardy)';
      if ($ru !== '') $remarksPartsAll[] = $datePrefix . ' - ' . $ru . ' (Undertime)';
      if ($rc !== '') $remarksPartsAll[] = $datePrefix . ' - ' . $rc . ' (CPO)';
    }
    $remarks = implode('; ', array_unique($remarksPartsAll));
    $vlDates = [];
    $slDates = [];
    $otDates = [];
    if (isset($leaveRowsByEmp[$eid])) {
      foreach ($leaveRowsByEmp[$eid] as $la) {
        $ltRaw = trim((string)($la['leave_type'] ?? ''));
        $lt = strtoupper($ltRaw);
        $ymdDates = parse_inclusive_dates_to_month($la['inclusive_dates'] ?? '', $month, $year);

        foreach ($ymdDates as $ymd) {
          $dt = DateTime::createFromFormat('Y-m-d', $ymd);
          if (!$dt) continue;
          $dow = (int)$dt->format('N');
          if ($dow >= 6) continue;
          if (isset($nationalWeekdayDates[$ymd])) continue;
          if (isset($localAllWeekdayDates[$ymd])) continue;
          if ($oid > 0 && isset($localSpecificWeekdayDatesByOffice[$oid]) && isset($localSpecificWeekdayDatesByOffice[$oid][$ymd])) continue;
          $disp = $dt->format('n/j/y');
          $isVac = (stripos($lt, 'VACATION') !== false) || ($lt === 'VL');
          $isSick = (stripos($lt, 'SICK') !== false) || ($lt === 'SL');
          if ($isVac) {
            $vlDates[] = $disp;
          } else if ($isSick) {
            $slDates[] = $disp;
          } else {
            if ($ltRaw === '') $ltRaw = $lt;
            $otDates[] = $disp . '(' . $ltRaw . ')';
          }
        }
      }
    }
    $tardy = build_time_info_from_db($lines, 'tardy', $month, $year);
    $under = build_time_info_from_db($lines, 'undertime', $month, $year);
    $cpos = $cpoByEmp[$eid] ?? [];
    $wdOffice = (int)($workingDaysByOfficeId[$oid] ?? $workingDays);
    $present = $wdOffice;
    $linesByEmp[$eid] = $lines;
    $remarksByEmp[$eid] = $remarks;
    $leaveByEmp[$eid] = [
      'vl' => ['count'=>count($vlDates), 'dates'=>$vlDates],
      'sl' => ['count'=>count($slDates), 'dates'=>$slDates],
      'ot' => ['count'=>count($otDates), 'dates'=>$otDates],
      'tardy' => $tardy,
      'under' => $under,
      'cpo' => $cpos,
      'present' => $present
    ];
  }
}

$employees = [];
$monthEndObj = new DateTime(sprintf('%04d-%02d-01', $year, $month));
$monthEndObj->modify('last day of this month');
foreach ($employeesRaw as $e) {
  $assumpRaw = $e['assumption_date'] ?? '';
  $assumpDt = $assumpRaw !== '' ? parse_any_date_to_dt($assumpRaw) : null;
  if ($assumpDt && $assumpDt > $monthEndObj) {
    continue;
  }
  $employees[] = $e;
}

$officeWDRows = [];
$seen = [];
foreach ($allOffices as $o) {
  $oid = (int)$o['office_id'];
  $oname = trim((string)$o['office_name']);
  if (in_array($oname, $pro8GroupOfficeNames, true)) {
    if (isset($seen['PRO VIII'])) 
      continue;
    $seen['PRO VIII'] = true;
    $minWd = null;
    foreach ($pro8GroupOfficeIds as $pid) {
      $wd = (int)($workingDaysByOfficeId[$pid] ?? $workingDays);
      $minWd = ($minWd === null) ? $wd : min($minWd, $wd);
    }
    if ($minWd === null) $minWd = (int)$workingDays;
    $officeWDRows[] = ['wd'=>$minWd, 'office_name'=>'PRO VIII'];
    continue;
  }

  if (isset($seen[$oname])) 
    continue;
  $seen[$oname] = true;
  $officeWDRows[] = [
    'wd' => (int)($workingDaysByOfficeId[$oid] ?? $workingDays),
    'office_name' => $oname
  ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>MRATU Overall</title>
  <link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
  <link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
  <script src="<?= asset('js/jquery.min.js'); ?>"></script>
  <style>
    body { 
      background:#f7f7f7; 
      font-family: Arial, sans-serif; 
    }
    .paper {
      background:#fff;
      padding: 14px;
      border: 1px solid #ddd;
      border-radius: 8px;
      margin: 14px auto;
      max-width: 1900px;
      overflow-x: auto;
    }
    .btnbar { 
      display:flex; 
      gap:8px; 
      margin-bottom: 10px; 
      align-items:center; 
    }
    .btnbar .spacer { 
      flex:1; 
    }
    @media print {
      @page { size: A4 landscape; margin: 8mm; }
      .btnbar, .modal { 
        display:none !important; 
      }
      body { 
        background:#fff; 
        zoom: 0.74; 
      }
      .paper { 
        border:none; 
        margin:0; 
        max-width:none; 
        padding:0; 
        overflow: visible !important; 
      }
      table.report{
        font-size: 9px !important;
        width: 100% !important;
        table-layout: fixed !important;
      }
      table.report th, table.report td{
        padding: 2px 3px !important;
        white-space: normal !important;
        word-break: break-word !important;
        overflow: visible !important;
      }
      col.c-no      { width: 25px !important; }
      col.c-id      { width: 55px !important; }
      col.c-name    { width: 125px !important; }
      col.c-work    { width: 75px !important; }
      col.c-days    { width: 42px !important; }
      col.c-mini    { width: 22px !important; }
      col.c-date    { width: 62px !important; }
      col.c-infoN   { width: 22px !important; }
      col.c-info    { width: 95px !important; }
      col.c-travel  { width: 105px !important; }
      col.c-rem     { width: 170px !important; }
    }
    .title { 
      text-align:center; 
      font-weight: 700; 
      font-size: 18px; 
      margin-bottom: 2px; 
    }
    .subtitle { 
      text-align:center; 
      font-size: 16px; 
      margin-bottom: 8px; 
    }
    .section-head { 
      text-align:center; 
      font-weight: 700; 
      font-size: 18px; 
      margin: 8px 0 10px; 
      text-decoration: underline; 
    }
    .top-area {
      display: grid;
      grid-template-columns: 1.6fr 1fr 1fr 0.9fr;
      gap: 10px;
      margin-bottom: 10px;
      align-items: start;
    }
    .box {
      border: 1px solid #333;
      padding: 8px;
      min-height: 105px;
      font-size: 12px;
    }
    .box h6 {
      margin: 0 0 6px;
      font-size: 12px;
      font-weight: 700;
      text-align: center;
    }
    .dist-table { 
      width: 100%; 
      border-collapse: collapse; 
      font-size: 12px; 
    }
    .dist-table td { 
      border: 1px solid #333; 
      padding: 6px; 
    }
    table.report {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
      font-size: 11px;
    }
    table.report th, table.report td {
      border: 1px solid #333;
      padding: 4px 5px;
      vertical-align: top;
    }
    table.report th{
      text-align: center;
      font-weight: 700;
      white-space: nowrap;
      word-break: normal;
      line-height: 1.15;
    }
    table.report td{ 
      word-break: break-word; 
    }
    .cell-lines{ 
      white-space: pre-wrap; 
    }
    .small{ 
      font-size: 10px; 
    }
    .wd-grid{
      display:grid;
      grid-template-columns: 1fr 1fr;
      gap: 4px 16px;
      margin-top: 8px;
    }
    .wd-item{
      display:flex;
      gap: 8px;
      align-items: baseline;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
      font-size: 12px;
      line-height: 1.2;
    }
    .wd-num{
      display:inline-block;
      width: 2ch;
      text-align: right;
    }
    .hlist{ 
      display:flex; 
      flex-direction:column; 
      gap:6px; 
    }
    .hrow{
      display:flex;
      align-items:center;
      gap:10px;
    }
    .htext{
      flex:1;
      white-space: normal;
      line-height: 1.2;
    }
    .hdel{
      border:none;
      background: transparent;
      padding: 0;
      font-size: 14px;
      line-height: 1;
      color: #dc3545;
      cursor: pointer;
      flex: 0 0 auto;
      font-weight: 700;
      width: 14px;
      text-align: center;
    }
    .hdel:hover{ 
      color:#bb2d3b; 
    }
    .htag{ 
      color:#374151; 
      font-size:11px; 
      margin-left:4px; 
    }
    col.c-no      { width: 30px; }
    col.c-id      { width: 75px; }
    col.c-name    { width: 190px; }
    col.c-work    { width: 120px; }
    col.c-days    { width: 55px; }
    col.c-mini    { width: 30px; }
    col.c-date    { width: 90px; }
    col.c-infoN   { width: 30px; }
    col.c-info    { width: 150px; }
    col.c-travel  { width: 170px; }
    col.c-rem     { width: 200px; }
  </style>
</head>
<body>
<div class="paper">
  <div class="btnbar">
    <a class="btn btn-secondary btn-sm" href="mratu.php">Back</a>
    <button class="btn btn-primary btn-sm" onclick="window.print()">Print</button>
    <button class="btn btn-dark btn-sm" id="btn-add-holiday">+ Add Holiday</button>
    <!------------------------------------------------------------------------------->
    <!--DO NOT REMOVE - FOR FUTURE CPO FILING FUNCTION-->
    <!--<a class="btn btn-success btn-sm" href="cpo_form.php">+ Add CPO</a>-->
    <!------------------------------------------------------------------------------->
    <div class="spacer"></div>
    <div class="text-muted small">
      Working Days: <b><?= (int)$workingDays ?></b>
    </div>
  </div>
  <div class="title">MONTHLY REPORT OF ATTENDANCE, TARDINESS &amp; UNDERTIMES (MRATU)</div>
  <div class="subtitle">for the month of: <b><?= htmlspecialchars($monthNameUpper . " " . $year) ?></b></div>
  <div class="section-head">
    <?= htmlspecialchars(($empStatus !== '' ? $empStatus : "ALL") . " EMPLOYEES") ?>
  </div>
  <div class="top-area">
    <div class="box">
      <h6>No. of Working Days: <?= (int)$workingDays ?></h6>
      <div class="wd-grid" aria-label="Working Days by Office">
        <?php foreach ($officeWDRows as $r): ?>
          <div class="wd-item">
            <span class="wd-num"><?= (int)$r['wd'] ?></span> - <?= htmlspecialchars($r['office_name']) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="box">
      <h6>Local Holidays:</h6>
      <div class="hlist">
        <?php if (!count($localH)): ?>
          <div class="text-muted small">(none)</div>
        <?php else: ?>
          <?php
          $pro8Ids = $pro8GroupOfficeIds;
          $pro8IdsKey = array_fill_keys($pro8Ids, true);
          $grouped = [];
          foreach ($localH as $h) {
            $k = trim((string)$h['holiday_date']) . '|' . trim((string)$h['holiday_name']);
            if (!isset($grouped[$k])) {
              $grouped[$k] = ['date'=>$h['holiday_date'], 'name'=>$h['holiday_name'], 'pro8'=>[], 'others'=>[]];
            }
            $oid = (int)($h['office_id'] ?? 0);
            if (isset($pro8IdsKey[$oid])) $grouped[$k]['pro8'][] = $h;
            else $grouped[$k]['others'][] = $h;
          }
          foreach ($grouped as $g) {
            $pro8Present = [];
            foreach ($g['pro8'] as $h) $pro8Present[(int)$h['office_id']] = (int)$h['id'];
            $hasAllPro8 = (count($pro8Ids) > 0);
            foreach ($pro8Ids as $pid) {
              if (!isset($pro8Present[$pid])) { $hasAllPro8 = false; 
              break; }
            }
            if ($hasAllPro8) {
              $ids = array_values($pro8Present);
              $idsJson = htmlspecialchars(json_encode($ids), ENT_QUOTES, 'UTF-8');
              ?>
              <div class="hrow">
                <button type="button" class="hdel btn-del-holiday" aria-label="Delete holiday" data-ids="<?= $idsJson ?>" data-id="<?= (int)$ids[0] ?>">x</button>
                <div class="htext"><?= htmlspecialchars($g['date'] . " - " . $g['name']) ?><span class="htag">[PRO VIII]</span></div>
              </div>
              <?php
            } else {
              foreach ($g['pro8'] as $h) {
                $officeName = trim((string)($h['office_name'] ?? ''));
                $tag = ($officeName !== '') ? "[PRO VIII - {$officeName}]" : "[PRO VIII]";
                ?>
                <div class="hrow">
                  <button type="button" class="hdel btn-del-holiday" aria-label="Delete holiday" data-id="<?= (int)$h['id'] ?>">x</button>
                  <div class="htext"><?= htmlspecialchars($h['holiday_date'] . " - " . $h['holiday_name']) ?><span class="htag"><?= htmlspecialchars($tag) ?></span></div>
                </div>
                <?php
              }
            }
            foreach ($g['others'] as $h) {
              $scope = strtoupper(trim((string)($h['office_scope'] ?? 'ALL')));
              $officeName = trim((string)($h['office_name'] ?? ''));
              $tag = ($scope === 'SPECIFIC' && $officeName !== '') ? "[{$officeName}]" : "[ALL OFFICES]";
              ?>
              <div class="hrow">
                <button type="button" class="hdel btn-del-holiday" aria-label="Delete holiday" data-id="<?= (int)$h['id'] ?>">x</button>
                <div class="htext"><?= htmlspecialchars($h['holiday_date'] . " - " . $h['holiday_name']) ?><span class="htag"><?= htmlspecialchars($tag) ?></span></div>
              </div>
              <?php
            }
          }
          ?>
        <?php endif; ?>
      </div>
    </div>
    <div class="box">
      <h6>National Holidays</h6>
      <div class="hlist">
        <?php if (!count($nationalH)): ?>
          <div class="text-muted small">(none)</div>
        <?php else: ?>
          <?php foreach ($nationalH as $h): ?>
            <div class="hrow">
              <button type="button" class="hdel btn-del-holiday" aria-label="Delete holiday" data-id="<?= (int)$h['id'] ?>">x</button>
              <div class="htext"><?= htmlspecialchars($h['holiday_date'] . " - " . $h['holiday_name']) ?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
    <div class="box">
      <h6>Distribution/Received by/Date</h6>
      <table class="dist-table">
        <tr><td style="width:55%;">ORVP:</td><td>Date:</td></tr>
        <tr><td>HCDMD:</td><td>Date:</td></tr>
        <tr><td>MSD:</td><td>Date:</td></tr>
        <tr><td>FOD/LHIOS:</td><td>Date:</td></tr>
      </table>
    </div>
  </div>
  <table class="report">
    <colgroup>
      <col class="c-no">
      <col class="c-id">
      <col class="c-name">
      <col class="c-work">
      <col class="c-days">
      <col class="c-mini"><col class="c-date">
      <col class="c-mini"><col class="c-date">
      <col class="c-mini"><col class="c-date">
      <col class="c-infoN"><col class="c-info">
      <col class="c-infoN"><col class="c-info">
      <col class="c-travel">
      <col class="c-rem">
    </colgroup>
    <thead>
      <tr>
        <th rowspan="2">No.</th>
        <th rowspan="2">Employee<br>ID</th>
        <th rowspan="2">Employee Name</th>
        <th rowspan="2">Work Station</th>
        <th rowspan="2"># Days<br>Present</th>
        <th colspan="2">Vacation Leave</th>
        <th colspan="2">Sick Leave</th>
        <th colspan="2">Others</th>
        <th rowspan="2">#</th>
        <th rowspan="2">TARDINESS INFO<br><span class="small">HRS/MINS - DATE/S</span></th>
        <th rowspan="2">#</th>
        <th rowspan="2">UNDERTIME INFO<br><span class="small">HRS/MINS - DATE/S</span></th>
        <th rowspan="2">TRAVEL AUTHORITIES<br><span class="small">DATE/S</span></th>
        <th rowspan="2">REMARKS</th>
      </tr>
      <tr>
        <th>#</th><th>Date</th>
        <th>#</th><th>Date</th>
        <th>#</th><th>Date</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $i = 1;
      foreach ($employees as $e):
        $eid = (int)$e['emp_id'];
        $vlNum = (int)($leaveByEmp[$eid]['vl']['count'] ?? 0);
        $slNum = (int)($leaveByEmp[$eid]['sl']['count'] ?? 0);
        $otNum = (int)($leaveByEmp[$eid]['ot']['count'] ?? 0);
        $vlDate = implode("\n", $leaveByEmp[$eid]['vl']['dates'] ?? []);
        $slDate = implode("\n", $leaveByEmp[$eid]['sl']['dates'] ?? []);
        $otDate = implode("\n", $leaveByEmp[$eid]['ot']['dates'] ?? []);
        $tardy = $leaveByEmp[$eid]['tardy'] ?? ['count'=>0,'text'=>''];
        $under = $leaveByEmp[$eid]['under'] ?? ['count'=>0,'text'=>''];
        $cpos = $leaveByEmp[$eid]['cpo'] ?? [];
        $cpoText = implode("\n", $cpos);
        $remarks = $remarksByEmp[$eid] ?? "";
        $present = (int)($leaveByEmp[$eid]['present'] ?? 0);
      ?>
      <tr>
        <td class="text-center"><?= $i++ ?></td>
        <td class="text-center"><?= htmlspecialchars($e['id_no']) ?></td>
        <td><?= htmlspecialchars($e['name']) ?></td>
        <td class="text-center"><?= htmlspecialchars($e['office_name']) ?></td>
        <td class="text-center"><?= (int)$present ?></td>
        <td class="text-center"><?= $vlNum ? $vlNum : "" ?></td>
        <td class="cell-lines"><?= htmlspecialchars($vlDate) ?></td>
        <td class="text-center"><?= $slNum ? $slNum : "" ?></td>
        <td class="cell-lines"><?= htmlspecialchars($slDate) ?></td>
        <td class="text-center"><?= $otNum ? $otNum : "" ?></td>
        <td class="cell-lines"><?= htmlspecialchars($otDate) ?></td>
        <td class="text-center"><?= (int)($tardy['count'] ?? 0) ?></td>
        <td class="cell-lines"><?= htmlspecialchars($tardy['text'] ?? '') ?></td>
        <td class="text-center"><?= (int)($under['count'] ?? 0) ?></td>
        <td class="cell-lines"><?= htmlspecialchars($under['text'] ?? '') ?></td>
        <td class="cell-lines"><?= htmlspecialchars($cpoText) ?></td>
        <td class="cell-lines"><?= htmlspecialchars($remarks) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>
<div class="modal fade" id="holidayModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:560px;">
    <div class="modal-content">
      <div class="modal-header" style="background:#111827;color:white;">
        <h5 class="modal-title">Add Holiday</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label">Type</label>
            <select class="form-select" id="h-type">
              <option value="LOCAL">LOCAL</option>
              <option value="NATIONAL">NATIONAL</option>
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label">Holiday Name</label>
            <input type="text" class="form-control" id="h-name" maxlength="200" placeholder="e.g. New Year's Day">
          </div>
        </div>
        <div class="row g-2 mt-2" id="local-scope-wrap" style="display:none;">
          <div class="col-md-5">
            <label class="form-label">Local Scope</label>
            <select class="form-select" id="h-scope">
              <option value="ALL">All Offices</option>
              <option value="SPECIFIC">Specific Office</option>
            </select>
          </div>
<div class="col-md-7" id="office-wrap" style="display:none;">
  <label class="form-label d-flex align-items-center justify-content-between">
    <span>Offices</span>
    <span class="small">
      <label class="m-0">
        <input type="checkbox" id="h-office-all"> Select All
      </label>
    </span>
  </label>
  <select class="form-select" id="h-office" style="display:none;">
    <option value="">-- Select Office --</option>
    <option value="GROUP:PROVIII">PRO VIII (HCDMD, ORVP, MSD, FOD)</option>
    <?php foreach ($allOffices as $o): ?>
      <?php
        $oname = trim((string)$o['office_name']);
        if (in_array($oname, $pro8GroupOfficeNames, true)) 
          continue;
      ?>
      <option value="<?= (int)$o['office_id'] ?>"><?= htmlspecialchars($o['office_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <div class="border rounded p-2" style="max-height:220px;overflow:auto;background:#fff;">
    <div class="row g-2">
      <div class="col-12">
        <label class="d-flex align-items-center gap-2 small m-0">
          <input class="h-office-chk" type="checkbox" value="GROUP:PROVIII">
          <span>PRO VIII (HCDMD, ORVP, MSD, FOD)</span>
        </label>
      </div>
      <?php foreach ($allOffices as $o): ?>
        <?php
          $oname = trim((string)$o['office_name']);
          if (in_array($oname, $pro8GroupOfficeNames, true)) 
            continue;
        ?>
        <div class="col-md-6">
          <label class="d-flex align-items-center gap-2 small m-0">
            <input class="h-office-chk" type="checkbox" value="<?= (int)$o['office_id'] ?>">
            <span><?= htmlspecialchars($o['office_name']) ?></span>
          </label>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="text-muted small mt-1">Choose one or more offices for this LOCAL holiday.</div>
</div>
<div class="col-md-7" id="dept-wrap" style="display:none;">
            <label class="form-label">PRO VIII Department</label>
            <select class="form-select" id="h-dept">
              <option value="ALL">All Departments</option>
              <option value="HCDMD">HCDMD</option>
              <option value="ORVP">ORVP</option>
              <option value="MSD">MSD</option>
              <option value="FOD">FOD</option>
            </select>
          </div>
        </div>
<div class="mt-2">
  <label class="form-label">Date Range</label>
  <div class="row g-2">
    <div class="col-md-6">
      <input type="date" class="form-control" id="h-date-from" />
      <div class="text-muted small mt-1">Date From</div>
    </div>
    <div class="col-md-6">
      <input type="date" class="form-control" id="h-date-to" />
      <div class="text-muted small mt-1">Date To</div>
    </div>
  </div>
  <input type="text" class="form-control mt-2" id="h-date" maxlength="10" placeholder="MM/DD/YYYY" style="display:none;">
  <div class="text-muted small mt-1">Dates must be within the selected MRATU month/year.</div>
</div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-warning" id="btn-h-save">Save</button>
      </div>
    </div>
  </div>
</div>
<script>
$(function(){
  const MRATU_CTRL = "<?= CONTROLLER_URL ?>/" + "mratu_controller.php";
  const MONTH = <?= (int)$month ?>;
  const YEAR  = <?= (int)$year ?>;
  function showAlert(msg){ alert(msg); }
  function formatToMMDDYYYY(input) {
    const digits = String(input || "").replace(/\D/g, "").slice(0, 8);
    const mm = digits.slice(0,2);
    const dd = digits.slice(2,4);
    const yyyy = digits.slice(4,8);
    let out = "";
    if (mm.length) out += mm;
    if (dd.length) out += "/" + dd;
    if (yyyy.length) out += "/" + yyyy;
    return out;
  }
  $("#h-date").on("input", function(){
    $(this).val(formatToMMDDYYYY($(this).val()));
  });
  function refreshLocalControls(){
    const type = ($("#h-type").val() || "").trim().toUpperCase();
    const scope = ($("#h-scope").val() || "ALL").trim().toUpperCase();
    const officeVal = ($("#h-office").val() || "").trim();
    if (type === "LOCAL") {
      $("#local-scope-wrap").show();
      if (scope === "SPECIFIC") {
        $("#office-wrap").show();
      } else {
        $("#office-wrap").hide();
        $("#h-office").val("");
      }
      if (scope === "SPECIFIC" && officeVal === "GROUP:PROVIII") {
        $("#dept-wrap").show();
      } else {
        $("#dept-wrap").hide();
        $("#h-dept").val("ALL");
      }
    } else {
      $("#local-scope-wrap").hide();
      $("#office-wrap").hide();
      $("#dept-wrap").hide();
      $("#h-scope").val("ALL");
      $("#h-office").val("");
      $("#h-dept").val("ALL");
    }
  }
  $("#h-type").on("change", refreshLocalControls);
  $("#h-scope").on("change", refreshLocalControls);
  $("#h-office").on("change", refreshLocalControls);
  const holidayModal = new bootstrap.Modal(document.getElementById('holidayModal'));
  $("#btn-add-holiday").on("click", function(){
    $("#h-type").val("LOCAL");
    $("#h-scope").val("ALL");
    $("#h-office").val("");
    $("#h-dept").val("ALL");
    $("#h-name").val("");
    $("#h-date").val("");
    $("#h-date-from").val("");
    $("#h-date-to").val("");
    $("#h-office-all").prop("checked", false);
    $(".h-office-chk").prop("checked", false);
    refreshLocalControls();
    holidayModal.show();
  });
  $("#btn-h-save").on("click", function(){
    const type = ($("#h-type").val() || "").trim();
    const name = ($("#h-name").val() || "").trim();
    const scope = ($("#h-scope").val() || "ALL").trim();
    let dateFrom = ($("#h-date-from").val() || "").trim();
    let dateTo   = ($("#h-date-to").val() || "").trim();
    let legacyDate = ($("#h-date").val() || "").trim();
    if(!name) return showAlert("Holiday name is required.");
    if (dateFrom && !dateTo) dateTo = dateFrom;
    if (!dateFrom && dateTo) dateFrom = dateTo;
    if (!dateFrom && !dateTo) {
      if (legacyDate.length !== 10) return showAlert("Holiday date must be MM/DD/YYYY.");
    }
    const officeVal = ($("#h-office").val() || "").trim();
    const deptVal = ($("#h-dept").val() || "ALL").trim();
    let office_group = "";
    let office_id = null;
    let office_ids = [];
    if (String(type).toUpperCase() === "LOCAL" && String(scope).toUpperCase() === "SPECIFIC") {
      const $chks = $(".h-office-chk:checked");
      if ($chks.length) {
        $chks.each(function(){
          const v = String($(this).val() || "").trim();
          if (!v) 
            return;
          if (v === "GROUP:PROVIII") {
            office_group = "PROVIII";
            return;
          }
          const id = parseInt(v, 10);
          if (id) office_ids.push(id);
        });
        office_ids = Array.from(new Set(office_ids));
        if (office_ids.length) office_id = office_ids[0];
      } else {
        if (officeVal.startsWith("GROUP:")) {
          const grp = officeVal.split(":")[1] || "";
          if (grp.toUpperCase() === "PROVIII") office_group = "PROVIII";
        } else if (officeVal) {
          const id = parseInt(officeVal, 10);
          if (id) { office_id = id; office_ids = [id]; }
        }
        if (!office_id && !office_group) {
          return showAlert("Please select an office for this local holiday.");
        }
      }
    }
    function ymdToMmddyyyy(ymd){
      const p = String(ymd||"").split("-");
      if (p.length !== 3) 
        return "";
      return p[1] + "/" + p[2] + "/" + p[0];
    }

    if (dateFrom) legacyDate = ymdToMmddyyyy(dateFrom);
    function isWithinSelectedMonth(ymd){
      const p = String(ymd||"").split("-");
      if (p.length !== 3) 
        return true;
      const y = parseInt(p[0],10), m = parseInt(p[1],10);
      return (y === YEAR && m === MONTH);
    }
    if (dateFrom && (!isWithinSelectedMonth(dateFrom) || !isWithinSelectedMonth(dateTo))) {
      return showAlert("Holiday dates must be within the selected MRATU month/year.");
    }
    $.ajax({
      url: MRATU_CTRL + "?action=holiday_add",
      method: "POST",
      contentType: "application/json; charset=utf-8",
      dataType: "json",
      data: JSON.stringify({
        month: MONTH,
        year: YEAR,
        holiday_type: type,
        holiday_name: name,
        holiday_date_from: dateFrom,
        holiday_date_to: dateTo,
        holiday_date: legacyDate,
        office_scope: scope,
        office_id: office_id,
        office_ids: office_ids,
        office_group: office_group,
        department: "ALL"
      }),
      success: function(res){
        if(!res.ok) 
          return showAlert(res.message || "Failed.");
        location.reload();
      },
      error: function(){
        showAlert("Server error. Check console (F12).");
      }
    });
  });
  $(document).on("click", ".btn-del-holiday", function(){
    const id = parseInt($(this).data("id"), 10);
    const ids = $(this).data("ids");
    let payload = null;
    if (ids) {
      let arr = [];
      if (Array.isArray(ids)) arr = ids;
      else {
        try { arr = JSON.parse(ids); } catch(e){ arr = []; }
      }
      arr = (arr || []).map(x => parseInt(x,10)).filter(x => x);
      if (arr.length) payload = { ids: arr };
    }
    if (!payload) {
      if (!id) 
        return;
      payload = { id: id };
    }
    if(!confirm("Delete this holiday?")) 
      return;
    $.ajax({
      url: MRATU_CTRL + "?action=holiday_delete",
      method: "POST",
      contentType: "application/json; charset=utf-8",
      dataType: "json",
      data: JSON.stringify(payload),
      success: function(res){
        if(!res.ok) return showAlert(res.message || "Delete failed.");
        location.reload();
      },
      error: function(){
        showAlert("Server error. Check console (F12).");
      }
    });
  });
});
</script>
</body>
</html>