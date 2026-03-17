<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Content-Type: application/json");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (!isset($_SESSION['emp_id'])) {
    echo json_encode(['error' => 'Session expired']);
    exit;
}

$internalCall = defined('INTERNAL_CALL');
$empId = (int)($_GET['emp_id'] ?? 0);
$month = (int)($_GET['month'] ?? 0);
$year  = (int)($_GET['year'] ?? 0);
$doUpdateBalances = (int)($_GET['update_bal'] ?? 1) === 1;

if ($empId <= 0 || $month < 1 || $month > 12 || $year <= 0) {
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

function fmt_mdy($m, $d, $y) {
    return ((int)$m) . '/' . ((int)$d) . '/' . ((int)$y);
}

function parse_any_date($s) {
    $s = trim((string)$s);
    if ($s === '') return null;

    if (preg_match('/^(0?[1-9]|1[0-2])\/(0?[1-9]|[12]\d|3[01])\/(\d{4})$/', $s, $m)) {
        $mm = (int)$m[1];
        $dd = (int)$m[2];
        $yy = (int)$m[3];
        $dt = DateTime::createFromFormat('n/j/Y', $mm . '/' . $dd . '/' . $yy);
        return $dt ?: null;
    }

    $dt = DateTime::createFromFormat('F j, Y', $s);
    if ($dt) return $dt;

    $dt = DateTime::createFromFormat('M j, Y', $s);
    if ($dt) return $dt;

    return null;
}

function parse_inclusive_dates_expand($text) {
    $text = trim((string)$text);
    if ($text === '') return [];

    $t = preg_replace('/\s+/', ' ', $text);
    $all = [];

    // ── Strategy ─────────────────────────────────────────────────────────────
    // The DB stores inclusive_dates in one of these formats:
    //   (a) Single date:       "March 10, 2026"
    //   (b) Single range:      "March 3, 2026 to March 7, 2026"
    //   (c) Mixed segments:    "March 3, 2026 to March 7, 2026 / March 10, 2026"
    //   (d) Multiple ranges:   "March 23, 2026 to March 27, 2026 / March 30, 2026 to March 31, 2026"
    //   (e) Numeric multi:     "3/16/2026 / 3/18/2026"
    //
    // The separator between segments is always " / " (space-slash-space).
    // Intra-date slashes in numeric format (3/16/2026) never have spaces around them.
    // Each segment is then independently either a single date or a "X to Y" range.
    // ─────────────────────────────────────────────────────────────────────────

    // Split into segments on " / " — safe because numeric date slashes
    // never have spaces around them.
    if (strpos($t, ' / ') !== false) {
        $segments = explode(' / ', $t);
    } else {
        // No spaced slash → treat the whole thing as one segment.
        $segments = [$t];
    }

    foreach ($segments as $seg) {
        $seg = trim($seg);
        if ($seg === '') continue;

        // Each segment is either a range ("X to Y") or a single date.
        if (preg_match('/^(.+?)\s+to\s+(.+)$/i', $seg, $m)) {
            // Range segment
            $da = parse_any_date(trim($m[1]));
            $db = parse_any_date(trim($m[2]));

            if ($da && $db) {
                $start = min($da->getTimestamp(), $db->getTimestamp());
                $end   = max($da->getTimestamp(), $db->getTimestamp());
                for ($ts = $start; $ts <= $end; $ts += 86400) {
                    $all[] = date('n/j/Y', $ts);
                }
            }
        } else {
            // Single date segment
            $d = parse_any_date($seg);
            if ($d) {
                $all[] = $d->format('n/j/Y');
            }
        }
    }

    return array_values(array_unique($all));
}

function round3($x) {
    return number_format((float)$x, 3, '.', '');
}

function round3num($x) {
    return (float)number_format((float)$x, 3, '.', '');
}

/* =======================================================
   CSC STATIC TABLES (FROM OFFICIAL CONVERSION SHEET)
======================================================= */

function csc_minutes_table() {
    return [
        1=>0.002,2=>0.004,3=>0.006,4=>0.008,5=>0.010,
        6=>0.012,7=>0.015,8=>0.017,9=>0.019,10=>0.021,
        11=>0.023,12=>0.025,13=>0.027,14=>0.029,15=>0.031,
        16=>0.033,17=>0.035,18=>0.037,19=>0.040,20=>0.042,
        21=>0.044,22=>0.046,23=>0.048,24=>0.050,25=>0.052,
        26=>0.054,27=>0.056,28=>0.058,29=>0.060,30=>0.062,
        31=>0.065,32=>0.067,33=>0.069,34=>0.071,35=>0.073,
        36=>0.075,37=>0.077,38=>0.079,39=>0.081,40=>0.083,
        41=>0.085,42=>0.087,43=>0.090,44=>0.092,45=>0.094,
        46=>0.096,47=>0.098,48=>0.100,49=>0.102,50=>0.104,
        51=>0.106,52=>0.108,53=>0.110,54=>0.112,55=>0.115,
        56=>0.117,57=>0.119,58=>0.121,59=>0.123,60=>0.125
    ];
}

function csc_hours_table() {
    return [
        1=>0.125,
        2=>0.250,
        3=>0.375,
        4=>0.500,
        5=>0.625,
        6=>0.750,
        7=>0.875,
        8=>1.000
    ];
}

function minutes_to_leave_decimal($hours, $mins) {
    $hours = (int)$hours;
    $mins = (int)$mins;

    if ($mins >= 60) {
        $hours += intdiv($mins, 60);
        $mins = $mins % 60;
    }

    $hourTable = csc_hours_table();
    $minuteTable = csc_minutes_table();

    $hourValue = $hourTable[$hours] ?? 0;
    $minuteValue = $minuteTable[$mins] ?? 0;

    return (float)round($hourValue + $minuteValue, 3);
}

function leave_category(string $leaveType): string {
    $t = strtoupper(trim($leaveType));

    if ($t === 'SL') return 'SL';
    if ($t === 'VL') return 'VL';

    if (strpos($t, 'SICK') !== false) return 'SL';
    if (strpos($t, 'VACATION') !== false) return 'VL';
    if (strpos($t, 'FORCE') !== false) return 'VL';
    if (strpos($t, 'MANDATORY') !== false) return 'VL';

    return 'OTHER';
}

function remarks_join(array $parts): string {
    $parts = array_values(array_filter(array_map('trim', $parts), function($x) {
        return $x !== '';
    }));
    return implode('; ', $parts);
}

function vl_day_credit_table() {
    return [
        0  => 0.000,
        1  => 0.042,
        2  => 0.083,
        3  => 0.125,
        4  => 0.167,
        5  => 0.208,
        6  => 0.250,
        7  => 0.292,
        8  => 0.333,
        9  => 0.375,
        10 => 0.417,
        11 => 0.458,
        12 => 0.500,
        13 => 0.542,
        14 => 0.583,
        15 => 0.625,
        16 => 0.667,
        17 => 0.708,
        18 => 0.750,
        19 => 0.792,
        20 => 0.833,
        21 => 0.875,
        22 => 0.917,
        23 => 0.958,
        24 => 1.000,
        25 => 1.042,
        26 => 1.083,
        27 => 1.125,
        28 => 1.167,
        29 => 1.208,
        30 => 1.250
    ];
}

function parse_db_date_value($value) {
    $value = trim((string)$value);
    if ($value === '' || $value === '0000-00-00') {
        return null;
    }

    $dt = DateTime::createFromFormat('Y-m-d', $value);
    if ($dt instanceof DateTime) {
        return $dt;
    }

    $dt = DateTime::createFromFormat('n/j/Y', $value);
    if ($dt instanceof DateTime) {
        return $dt;
    }

    $dt = DateTime::createFromFormat('m/d/Y', $value);
    if ($dt instanceof DateTime) {
        return $dt;
    }

    $ts = strtotime($value);
    if ($ts !== false) {
        return new DateTime(date('Y-m-d', $ts));
    }

    return null;
}

function get_assumption_column_name(mysqli $conn): ?string {
    $candidates = ['assumption_date', 'assumption'];
    foreach ($candidates as $col) {
        $safe = $conn->real_escape_string($col);
        $rs = $conn->query("SHOW COLUMNS FROM ob_masterlist LIKE '{$safe}'");
        if ($rs && $rs->num_rows > 0) {
            return $col;
        }
    }
    return null;
}

/*
  Rules requested:
  - If employee was already in service before this month => 30 service days
  - If assumption date falls within the selected month => use remaining days in a 30-day month
  - Example: assumed on the 15th => 15 service days
*/
function get_service_days_for_month(?DateTime $assumptionDate, int $month, int $year): float {
    if (!$assumptionDate) {
        return 30.000;
    }

    $assumptionYear = (int)$assumptionDate->format('Y');
    $assumptionMonth = (int)$assumptionDate->format('n');
    $assumptionDay = (int)$assumptionDate->format('j');

    if ($assumptionYear < $year || ($assumptionYear === $year && $assumptionMonth < $month)) {
        return 30.000;
    }

    if ($assumptionYear > $year || ($assumptionYear === $year && $assumptionMonth > $month)) {
        return 0.000;
    }

    if ($assumptionDay <= 1) {
        return 30.000;
    }

    $days = 30 - $assumptionDay;
    if ($days < 0) $days = 0;

    return round3num($days);
}

function compute_vl_earned(float $serviceDays, float $totalLwop): float {
    $serviceDays = round3num($serviceDays);
    $totalLwop = round3num($totalLwop);

    // Only whole days of LWOP count against earned credits (CSC rule).
    // e.g. 1.533 LWOP → deduct only 1.000; 2.453 → deduct only 2.000
    $countableLwop = round3num((float)floor($totalLwop));

    $creditableDays = round3num($serviceDays - $countableLwop);

    if ($creditableDays < 0) $creditableDays = 0.000;
    if ($creditableDays > 30) $creditableDays = 30.000;

    $table = vl_day_credit_table();
    $wholeDays = (int)round($creditableDays);

    if (abs($creditableDays - $wholeDays) < 0.0005 && isset($table[$wholeDays])) {
        return round3num($table[$wholeDays]);
    }

    return round3num(($creditableDays / 30) * 1.250);
}

/*
  Rule requested:
  - SL is 1.250 if VL earned is full 1.250
  - if VL earned is reduced, SL follows the same reduced amount
*/
function compute_sl_earned_from_vl(float $vlEarned): float {
    $vlEarned = round3num($vlEarned);

    if ($vlEarned >= 1.250) {
        return 1.250;
    }

    return $vlEarned;
}

/*
  Sick Leave charging rules:
  1) Charge SL first.
  2) If SL is insufficient, charge remaining from VL.
  3) If still insufficient, excess becomes LWOP.
  4) SL balance should never display negative after charging from VL.
*/
function apply_sl_charge(float &$vlBal, float &$slBal, float $amt): array {
    $amt = round3num($amt);

    $slWithPay = 0.0;
    $slWithoutPay = 0.0;
    $vlCharged = 0.0;
    $remarks = [];

    if ($amt <= 0) {
        return [
            'sl_awp' => 0.0,
            'sl_awop' => 0.0,
            'vl_awp_extra' => 0.0,
            'remarks' => ''
        ];
    }

    $useSL = min(max($slBal, 0.0), $amt);
    if ($useSL > 0) {
        $slBal = round3num($slBal - $useSL);
        $slWithPay += $useSL;
        $amt = round3num($amt - $useSL);
    }

    if ($amt > 0) {
        $useVL = min(max($vlBal, 0.0), $amt);
        if ($useVL > 0) {
            $vlBal = round3num($vlBal - $useVL);
            $vlCharged += $useVL;
            $slWithPay += $useVL;
            $amt = round3num($amt - $useVL);

            $chargedText = round3($useVL);
            if (strpos($chargedText, '0.') === 0) {
                $chargedText = substr($chargedText, 1);
            }
            $remarks[] = $chargedText . ' charged to VL';
        }
    }

    if ($amt > 0) {
        $slWithoutPay = $amt;
        $amt = 0.0;

        $lwopText = round3($slWithoutPay);
        if (strpos($lwopText, '0.') === 0) {
            $lwopText = substr($lwopText, 1);
        }
        $remarks[] = $lwopText . ' Leave Without Pay';
    }

    if ($slBal < 0) $slBal = 0.0;

    return [
        'sl_awp' => round3num($slWithPay),
        'sl_awop' => round3num($slWithoutPay),
        'vl_awp_extra' => round3num($vlCharged),
        'remarks' => remarks_join($remarks)
    ];
}

/*
  Vacation Leave / MRATU charging rules:
  1) Charge VL first.
  2) If VL is insufficient or exhausted, excess becomes LWOP.
*/
function apply_vl_charge(float &$vlBal, float $amt, string $remarkVerb = 'deducted from VL'): array {
    $amt = round3num($amt);

    $vlWithPay = 0.0;
    $vlWithoutPay = 0.0;
    $remarks = [];

    if ($amt <= 0) {
        return [
            'vl_awp' => 0.0,
            'vl_awop' => 0.0,
            'remarks' => ''
        ];
    }

    $useVL = min(max($vlBal, 0.0), $amt);
    if ($useVL > 0) {
        $vlBal = round3num($vlBal - $useVL);
        $vlWithPay = $useVL;
        $amt = round3num($amt - $useVL);
    }

    if ($amt > 0) {
        $vlWithoutPay = $amt;
        $amt = 0.0;

        $lwopText = round3($vlWithoutPay);
        if (strpos($lwopText, '0.') === 0) {
            $lwopText = substr($lwopText, 1);
        }
        $remarks[] = $lwopText . ' Leave Without Pay';
    }

    return [
        'vl_awp' => round3num($vlWithPay),
        'vl_awop' => round3num($vlWithoutPay),
        'remarks' => remarks_join($remarks)
    ];
}

function get_prev_month_year(int $month, int $year): array {
    $pm = $month - 1;
    $py = $year;
    if ($pm < 1) {
        $pm = 12;
        $py--;
    }
    return [$pm, $py];
}

function get_next_month_year(int $month, int $year): array {
    $nm = $month + 1;
    $ny = $year;
    if ($nm > 12) {
        $nm = 1;
        $ny++;
    }
    return [$nm, $ny];
}

function compare_year_month(int $yearA, int $monthA, int $yearB, int $monthB): int {
    if ($yearA < $yearB) return -1;
    if ($yearA > $yearB) return 1;
    if ($monthA < $monthB) return -1;
    if ($monthA > $monthB) return 1;
    return 0;
}

/* ==============================
   EMPLOYEE
============================== */

$assumptionColumn = get_assumption_column_name($conn);
$assumptionSelect = $assumptionColumn ? "om.`{$assumptionColumn}` AS assumption_date," : "NULL AS assumption_date,";

$sqlEmp = "
SELECT
  om.id AS emp_id,
  om.id_no,
  CONCAT(om.last_name, ', ', om.first_name, ' ', IFNULL(om.middle_name,''), ' ', IFNULL(om.suffix,'')) AS name,
  om.Position AS position,
  om.emp_status AS employment_status,
  {$assumptionSelect}
  om.id AS lookup_id
FROM ob_masterlist om
WHERE om.id=?
LIMIT 1
";

$stEmp = $conn->prepare($sqlEmp);
$stEmp->bind_param('i', $empId);
$stEmp->execute();
$emp = $stEmp->get_result()->fetch_assoc();

if (!$emp) {
    echo json_encode(['error' => 'Employee not found']);
    exit;
}

$assumptionDate = parse_db_date_value($emp['assumption_date'] ?? '');
$emp['assumption_date_formatted'] = $assumptionDate ? $assumptionDate->format('F j, Y') : '';

/* ==============================
   BALANCE CACHING TABLE
============================== */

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
UNIQUE KEY uniq_emp_month_year (emp_id,month,year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

/* ==============================
   BLOCK ACCESS TO MONTHS BEFORE BASELINE
============================== */

$stEarliest = $conn->prepare("
SELECT month, year
FROM leave_card_balances
WHERE emp_id = ?
ORDER BY year ASC, month ASC
LIMIT 1
");

$stEarliest->bind_param('i', $empId);
$stEarliest->execute();
$earliest = $stEarliest->get_result()->fetch_assoc();

$earliestMonth = null;
$earliestYear = null;

if ($earliest) {
    $earliestMonth = (int)$earliest['month'];
    $earliestYear  = (int)$earliest['year'];

    if (
        $year < $earliestYear ||
        ($year == $earliestYear && $month < $earliestMonth)
    ) {
        echo json_encode([
            'error' => 'Leave card records start at ' .
                       date('F Y', mktime(0,0,0,$earliestMonth,1,$earliestYear))
        ]);
        exit;
    }
}

/* ==============================
   FUNCTION TO FETCH RAW EVENTS FOR A MONTH
============================== */

function fetch_month_events(int $empId, int $month, int $year): array {
    global $conn;

    $events = [];

    $stLA = $conn->prepare("
        SELECT id, leave_type, inclusive_dates, num_day
        FROM leave_application
        WHERE emp_id=? AND status = 'Approved'
    ");
    $stLA->bind_param('i', $empId);
    $stLA->execute();
    $rsLA = $stLA->get_result();

    while ($r = $rsLA->fetch_assoc()) {
        $leaveType = (string)($r['leave_type'] ?? '');
        $inclusive = (string)($r['inclusive_dates'] ?? '');
        $numDayTotal = (float)($r['num_day'] ?? 0);

        $expandedAll = parse_inclusive_dates_expand($inclusive);
        if (!count($expandedAll)) continue;

        $perDateAmt = 1.0;
        if ($numDayTotal > 0 && count($expandedAll) > 0) {
            $perDateAmt = $numDayTotal / count($expandedAll);
        }

        foreach ($expandedAll as $mdy) {
            $dt = parse_any_date($mdy);
            if (!$dt) continue;

            if ((int)$dt->format('n') == $month && (int)$dt->format('Y') == $year) {
                $events[] = [
                    'date' => $dt,
                    'kind' => 'leave',
                    'leave_type' => $leaveType,
                    'amount' => round3num($perDateAmt)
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
            if ($day < 1 || $day > 31) continue;

            $tH = (int)($ln['tardy_h'] ?? 0);
            $tM = (int)($ln['tardy_m'] ?? 0);
            $uH = (int)($ln['undertime_h'] ?? 0);
            $uM = (int)($ln['undertime_m'] ?? 0);

            if (($tH + $tM + $uH + $uM) <= 0) continue;

            $dt = DateTime::createFromFormat('n/j/Y', fmt_mdy($month, $day, $year));
            if (!$dt) continue;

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

    usort($events, function($a, $b) {
        $cmp = $a['date'] <=> $b['date'];
        if ($cmp !== 0) return $cmp;
        if ($a['kind'] === $b['kind']) return 0;
        return $a['kind'] === 'leave' ? -1 : 1;
    });

    return $events;
}

/* ==============================
   FUNCTION TO GET STARTING BALANCE FOR MONTH
============================== */

function get_month_start_balance(int $empId, int $month, int $year): array {
    global $conn;

    [$pm, $py] = get_prev_month_year($month, $year);

    $stPrev = $conn->prepare("
        SELECT vl_ending, sl_ending
        FROM leave_card_balances
        WHERE emp_id=? AND month=? AND year=?
        LIMIT 1
    ");
    $stPrev->bind_param('iii', $empId, $pm, $py);
    $stPrev->execute();
    $prevRow = $stPrev->get_result()->fetch_assoc();

    if ($prevRow) {
        return [
            'vl' => round3num($prevRow['vl_ending']),
            'sl' => round3num($prevRow['sl_ending'])
        ];
    }

    $stCur = $conn->prepare("
        SELECT vl_forwarded, sl_forwarded
        FROM leave_card_balances
        WHERE emp_id=? AND month=? AND year=?
        LIMIT 1
    ");
    $stCur->bind_param('iii', $empId, $month, $year);
    $stCur->execute();
    $curRow = $stCur->get_result()->fetch_assoc();

    if ($curRow) {
        return [
            'vl' => round3num($curRow['vl_forwarded']),
            'sl' => round3num($curRow['sl_forwarded'])
        ];
    }

    $stLC = $conn->prepare("
        SELECT vacation_leave, sick_leave
        FROM leave_credits
        WHERE emp_id=?
        LIMIT 1
    ");
    $stLC->bind_param('i', $empId);
    $stLC->execute();
    $lc = $stLC->get_result()->fetch_assoc();

    if ($lc) {
        return [
            'vl' => round3num($lc['vacation_leave'] ?? 0),
            'sl' => round3num($lc['sick_leave'] ?? 0)
        ];
    }

    return [
        'vl' => 0.0,
        'sl' => 0.0
    ];
}

/* ==============================
   FUNCTION TO COMPUTE A SINGLE MONTH
============================== */

function computeMonth($empId, $month, $year, ?DateTime $assumptionDate = null) {
    global $conn;

    $start = get_month_start_balance($empId, $month, $year);
    $startVL = round3num($start['vl']);
    $startSL = round3num($start['sl']);

    $events = fetch_month_events($empId, $month, $year);

    $vlBal = $startVL;
    $slBal = $startSL;
    $totalLwop = 0.000;

    foreach ($events as $ev) {
        if ($ev['kind'] === 'leave') {
            $lt = (string)$ev['leave_type'];
            $amt = round3num($ev['amount']);
            $cat = leave_category($lt);

            if ($cat === 'SL') {
                $charge = apply_sl_charge($vlBal, $slBal, $amt);
                $totalLwop = round3num($totalLwop + ($charge['sl_awop'] ?? 0));
            } elseif ($cat === 'VL') {
                $charge = apply_vl_charge($vlBal, $amt, 'charged to VL');
                $totalLwop = round3num($totalLwop + ($charge['vl_awop'] ?? 0));
            }
        } elseif ($ev['kind'] === 'mratu') {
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
            $charge = apply_vl_charge($vlBal, $ded, 'deducted from VL');
            $totalLwop = round3num($totalLwop + ($charge['vl_awop'] ?? 0));
        }
    }

    /*
      IMPORTANT:
      Earned credits are added only AFTER the month is finished.
      They are NOT usable within the same month.
    */
    $serviceDays = get_service_days_for_month($assumptionDate, (int)$month, (int)$year);
    $vlEarned = compute_vl_earned($serviceDays, $totalLwop);
    $slEarned = compute_sl_earned_from_vl($vlEarned);

    $vlBal = round3num($vlBal + $vlEarned);
    $slBal = round3num($slBal + $slEarned);

    $endingVL = round3num($vlBal);
    $endingSL = round3num($slBal);

    $stUpCache = $conn->prepare("
        INSERT INTO leave_card_balances (emp_id, month, year, vl_forwarded, sl_forwarded, vl_ending, sl_ending)
        VALUES (?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
        vl_forwarded = VALUES(vl_forwarded),
        sl_forwarded = VALUES(sl_forwarded),
        vl_ending = VALUES(vl_ending),
        sl_ending = VALUES(sl_ending)
    ");
    $stUpCache->bind_param('iiidddd', $empId, $month, $year, $startVL, $startSL, $endingVL, $endingSL);
    $stUpCache->execute();

    $stLatest = $conn->prepare("
        SELECT year, month
        FROM leave_card_balances
        WHERE emp_id = ?
        ORDER BY year DESC, month DESC
        LIMIT 1
    ");
    $stLatest->bind_param('i', $empId);
    $stLatest->execute();
    $latest = $stLatest->get_result()->fetch_assoc();

    $isLatest = false;

    if (!$latest) {
        $isLatest = true;
    } else {
        $latestYear  = (int)$latest['year'];
        $latestMonth = (int)$latest['month'];

        if ($year > $latestYear) {
            $isLatest = true;
        } elseif ($year === $latestYear && $month >= $latestMonth) {
            $isLatest = true;
        }
    }

    if ($isLatest) {
        $stChkLC = $conn->prepare("SELECT emp_id FROM leave_credits WHERE emp_id=? LIMIT 1");
        $stChkLC->bind_param('i', $empId);
        $stChkLC->execute();
        $existsLC = $stChkLC->get_result()->fetch_assoc();

        /*
          IMPORTANT:
          We save the FINISHED MONTH ending balance into leave_credits
          because that becomes the next month's usable starting balance.
        */
        if ($existsLC) {
            $stUpdLC = $conn->prepare("
                UPDATE leave_credits
                SET vacation_leave=?, sick_leave=?
                WHERE emp_id=?
            ");
            $stUpdLC->bind_param('ddi', $endingVL, $endingSL, $empId);
            $stUpdLC->execute();
        } else {
            $stInsLC = $conn->prepare("
                INSERT INTO leave_credits (emp_id, vacation_leave, sick_leave)
                VALUES (?,?,?)
            ");
            $stInsLC->bind_param('idd', $empId, $endingVL, $endingSL);
            $stInsLC->execute();
        }
    }

    return [
        'startVL' => $startVL,
        'startSL' => $startSL,
        'endingVL' => $endingVL,
        'endingSL' => $endingSL,
        'serviceDays' => $serviceDays,
        'totalLwop' => $totalLwop,
        'vlEarned' => $vlEarned,
        'slEarned' => $slEarned
    ];
}

/* ==============================
   DETERMINE COMPUTATION RANGE
============================== */

$stMax = $conn->prepare("
    SELECT year, month
    FROM leave_card_balances
    WHERE emp_id = ?
    ORDER BY year DESC, month DESC
    LIMIT 1
");
$stMax->bind_param('i', $empId);
$stMax->execute();
$maxRow = $stMax->get_result()->fetch_assoc();

$latestCachedYear = $maxRow['year'] ?? null;
$latestCachedMonth = $maxRow['month'] ?? null;

if ($latestCachedYear && $latestCachedMonth) {
    if (compare_year_month((int)$latestCachedYear, (int)$latestCachedMonth, $year, $month) < 0) {
        $compYear = (int)$latestCachedYear;
        $compMonth = (int)$latestCachedMonth;

        [$compMonth, $compYear] = get_next_month_year($compMonth, $compYear);

        while (compare_year_month($compYear, $compMonth, $year, $month) <= 0) {
            computeMonth($empId, $compMonth, $compYear, $assumptionDate);
            [$compMonth, $compYear] = get_next_month_year($compMonth, $compYear);
        }
    } else {
        computeMonth($empId, $month, $year, $assumptionDate);
    }
} else {
    computeMonth($empId, $month, $year, $assumptionDate);
}

/* ==============================
   FETCH STARTING BALANCE FOR THE REQUESTED MONTH
============================== */

$stCache = $conn->prepare("
    SELECT vl_forwarded, sl_forwarded
    FROM leave_card_balances
    WHERE emp_id=? AND month=? AND year=?
    LIMIT 1
");
$stCache->bind_param('iii', $empId, $month, $year);
$stCache->execute();
$cacheRow = $stCache->get_result()->fetch_assoc();

if ($cacheRow) {
    $startVL = round3num($cacheRow['vl_forwarded']);
    $startSL = round3num($cacheRow['sl_forwarded']);
} else {
    $start = get_month_start_balance($empId, $month, $year);
    $startVL = round3num($start['vl']);
    $startSL = round3num($start['sl']);
}

$prev = new DateTime(sprintf('%04d-%02d-01', $year, $month));
$prev->modify('-1 day');
$balanceAsOfLabel = $prev->format('F j, Y');

/* ==============================
   BUILD DISPLAY ROWS FOR REQUESTED MONTH
============================== */

$events = fetch_month_events($empId, $month, $year);

$rows = [];
$vlBal = round3num($startVL);
$slBal = round3num($startSL);
$totalLwop = 0.000;
$serviceDays = get_service_days_for_month($assumptionDate, (int)$month, (int)$year);
$periodLabel = date('F Y', mktime(0, 0, 0, $month, 1, $year));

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
    $dt = $ev['date'];
    $dateStr = $dt->format('m/d/Y');

    if ($ev['kind'] === 'leave') {
        $lt = (string)$ev['leave_type'];
        $amt = round3num($ev['amount']);
        $cat = leave_category($lt);

        $vl_awp = '';
        $sl_awp = '';
        $vl_awop = '';
        $sl_awop = '';
        $remarks = '';

        if ($cat === 'SL') {
            $slBalBefore = round3num($slBal); // capture SL balance BEFORE charge
            $vlBalBefore = round3num($vlBal); // capture VL balance BEFORE charge
            $charge = apply_sl_charge($vlBal, $slBal, $amt);

            // ── SL columns ───────────────────────────────────────────────────
            // Total amount covered with pay = SL used + any VL used as fallback.
            // Only show in sl_awp the portion drawn from SL balance itself.
            $slUsed    = round3num($amt - ($charge['sl_awop'] ?? 0) - ($charge['vl_awp_extra'] ?? 0));
            $vlUsedForSL = round3num($charge['vl_awp_extra'] ?? 0);
            $slWithoutPay = round3num($charge['sl_awop'] ?? 0);

            if ($slWithoutPay > 0) {
                // There is LWOP — show partial SL pay only if SL balance was > 0
                $sl_awp  = ($slBalBefore > 0 && $slUsed > 0) ? round3($slUsed) : '';
                $sl_awop = round3($slWithoutPay);
            } else {
                // Fully covered (by SL alone, or SL + VL)
                $sl_awp  = ($slUsed > 0) ? round3($slUsed) : '';
                $sl_awop = '';
            }

            // ── VL columns — populated when VL was consumed to cover SL ─────
            if ($vlUsedForSL > 0) {
                // VL was drawn to cover the SL shortfall.
                // Show how much VL was used in vl_awp; vl_awop stays blank
                // because the VL deduction itself is "with pay" (it funds SL).
                $vl_awp  = round3($vlUsedForSL);
                $vl_awop = '';
            }
            // If VL balance was already 0 and there's still LWOP, vl_awp stays blank (set above).

            $remarks = $charge['remarks'];
            // Show each SL date individually in particulars
            $part = 'SICK LEAVE - ' . $dateStr;

            $totalLwop = round3num($totalLwop + $slWithoutPay);
        } elseif ($cat === 'VL') {
            $vlBalBefore = round3num($vlBal); // capture balance BEFORE charge
            $charge = apply_vl_charge($vlBal, $amt, 'charged to VL');

            if ($charge['vl_awop'] > 0) {
                // Partial or full LWOP:
                // Show the portion actually covered by balance (if any) in awp,
                // but only when there was a positive balance going in.
                // If balance was already 0, leave awp blank entirely.
                $coveredByPay = round3num($amt - $charge['vl_awop']);
                $vl_awp  = ($vlBalBefore > 0 && $coveredByPay > 0) ? round3($coveredByPay) : '';
                $vl_awop = round3($charge['vl_awop']);
            } else {
                $vl_awp  = round3($amt);
                $vl_awop = '';
            }
            $remarks = $charge['remarks'];

            $tUpper = strtoupper($lt);
            $label = (strpos($tUpper, 'FORCE') !== false || strpos($tUpper, 'MANDATORY') !== false)
                ? 'FORCE LEAVE'
                : 'VACATION LEAVE';
            $part = $label . ' - ' . $dateStr;

            $totalLwop = round3num($totalLwop + ($charge['vl_awop'] ?? 0));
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
            'vl_awop' => $vl_awop,
            'sl_earned' => '',
            'sl_awp' => $sl_awp,
            'sl_bal' => round3($slBal),
            'sl_awop' => $sl_awop,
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

        $vlBalBefore = round3num($vlBal); // capture balance BEFORE charge
        $ded = minutes_to_leave_decimal($totalH, $totalM);
        $charge = apply_vl_charge($vlBal, $ded, 'deducted from VL');

        $parts = [];
        if (($uH + $uM) > 0) {
            $parts[] = ": UT = {$dateStr} ({$uH} hr/s & {$uM} min/s) = {$uH}-" . str_pad((string)$uM, 2, '0', STR_PAD_LEFT);
        }
        if (($tH + $tM) > 0) {
            $parts[] = ": T = {$dateStr} ({$tH} hr/s & {$tM} min/s) = {$tH}-" . str_pad((string)$tM, 2, '0', STR_PAD_LEFT);
        }

        if ($charge['vl_awop'] > 0) {
            $coveredByPay = round3num($ded - $charge['vl_awop']);
            $mratu_awp  = ($vlBalBefore > 0 && $coveredByPay > 0) ? round3($coveredByPay) : '';
            $mratu_awop = round3($charge['vl_awop']);
        } else {
            $mratu_awp  = round3($ded);
            $mratu_awop = '';
        }

        $rows[] = [
            'period' => $periodLabel,
            'particulars' => implode("\n", $parts),
            'vl_earned' => '',
            'vl_awp'    => $mratu_awp,
            'vl_bal'    => round3($vlBal),
            'vl_awop'   => $mratu_awop,
            'sl_earned' => '',
            'sl_awp'    => '',
            'sl_bal'    => round3($slBal),
            'sl_awop'   => '',
            'remarks'   => $charge['remarks']
        ];

        $totalLwop = round3num($totalLwop + ($charge['vl_awop'] ?? 0));

        continue;
    }
}

/* ==============================
   ADD EARNED ROW
============================== */

$vlEarned = compute_vl_earned($serviceDays, $totalLwop);
$slEarned = compute_sl_earned_from_vl($vlEarned);

/* balance BEFORE earned = usable balance for current month */
$masterVL = round3num($vlBal);
$masterSL = round3num($slBal);

/* add earned only for leave card display / month ending */
$vlBal = round3num($vlBal + $vlEarned);
$slBal = round3num($slBal + $slEarned);

$rows[] = [
    'period' => $periodLabel,
    'particulars' => 'Earned',
    'vl_earned' => round3($vlEarned),
    'vl_awp' => '',
    'vl_bal' => round3($vlBal),
    'vl_awop' => '',
    'sl_earned' => round3($slEarned),
    'sl_awp' => '',
    'sl_bal' => round3($slBal),
    'sl_awop' => '',
    'remarks' => 'Service Days: ' . round3($serviceDays) . '; Total LWOP: ' . round3($totalLwop)
];

$endingVL = round3num($vlBal);
$endingSL = round3num($slBal);

/* ==============================
   UPDATE CURRENT MONTH AND NEXT FORWARD BALANCES
============================== */

if ($doUpdateBalances) {
    $conn->begin_transaction();
    try {
        $stUpCache = $conn->prepare("
            INSERT INTO leave_card_balances (emp_id, month, year, vl_forwarded, sl_forwarded, vl_ending, sl_ending)
            VALUES (?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
            vl_forwarded = VALUES(vl_forwarded),
            sl_forwarded = VALUES(sl_forwarded),
            vl_ending = VALUES(vl_ending),
            sl_ending = VALUES(sl_ending)
        ");
        $stUpCache->bind_param('iiidddd', $empId, $month, $year, $startVL, $startSL, $endingVL, $endingSL);
        $stUpCache->execute();

        [$nm, $ny] = get_next_month_year($month, $year);

        $stChkNext = $conn->prepare("
            SELECT 1
            FROM leave_card_balances
            WHERE emp_id=? AND month=? AND year=?
            LIMIT 1
        ");
        $stChkNext->bind_param('iii', $empId, $nm, $ny);
        $stChkNext->execute();
        $existsNext = $stChkNext->get_result()->fetch_assoc();

        if (!$existsNext) {
            $stUpNext = $conn->prepare("
                INSERT INTO leave_card_balances (emp_id, month, year, vl_forwarded, sl_forwarded, vl_ending, sl_ending)
                VALUES (?,?,?,?,?,0.000,0.000)
                ON DUPLICATE KEY UPDATE
                vl_forwarded = VALUES(vl_forwarded),
                sl_forwarded = VALUES(sl_forwarded)
            ");
            $stUpNext->bind_param('iiidd', $empId, $nm, $ny, $endingVL, $endingSL);
            $stUpNext->execute();
        }

        /*
          IMPORTANT:
          leave_credits must carry the finished month's ending balance,
          because that is what should be available next month.
        */
        $stChkLC = $conn->prepare("SELECT emp_id FROM leave_credits WHERE emp_id=? LIMIT 1");
        $stChkLC->bind_param('i', $empId);
        $stChkLC->execute();
        $existsLC = $stChkLC->get_result()->fetch_assoc();

        if ($existsLC) {
            $stUpdLC = $conn->prepare("
                UPDATE leave_credits
                SET vacation_leave=?, sick_leave=?
                WHERE emp_id=?
            ");
            $stUpdLC->bind_param('ddi', $masterVL, $masterSL, $empId);
            $stUpdLC->execute();
        } else {
            $stInsLC = $conn->prepare("
                INSERT INTO leave_credits (emp_id, vacation_leave, sick_leave)
                VALUES (?,?,?)
            ");
            $stInsLC->bind_param('idd', $empId, $masterVL, $masterSL);
            $stInsLC->execute();
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
    }
}

/* ==============================
   FINAL OUTPUT
============================== */

if (!$internalCall) {
    echo json_encode([
        'emp' => $emp,
        'rows' => $rows,
        'endingVL' => $endingVL,
        'endingSL' => $endingSL,
        'baselineMonth' => $earliestMonth ?? $month,
        'baselineYear'  => $earliestYear ?? $year,
        'serviceDays' => $serviceDays,
        'totalLwop' => $totalLwop,
        'vlEarned' => $vlEarned,
        'slEarned' => $slEarned
    ]);
}
?>