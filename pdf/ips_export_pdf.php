<?php
/* ==================================================
   BOOTSTRAP
================================================== */
require_once __DIR__ . '/../vendor/autoload.php';
require_once dirname(__DIR__) . '/config/path.php';
require_once DB_CONN;

/* ==================================================
   HELPERS
================================================== */
function formatPercent($val) {
    if ($val === null || $val === '') return '';
    return rtrim(rtrim(number_format($val, 2), '0'), '.') . '%';
}

function verticalText($text) {
    return implode('<br>', preg_split('//u', strtoupper($text), -1, PREG_SPLIT_NO_EMPTY));
}

/* ==================================================
   INPUT
================================================== */
$emp_id = $_GET['emp_id'] ?? null;
$year   = $_GET['year']   ?? null;
$category = $_GET['category'] ?? '';

if (!$emp_id) {
    die('Missing employee ID');
}

if (!$year || !preg_match('/^\d{4}$/', $year)) {
    die('Invalid or missing performance year');
}

$performanceYear = (int) $year;

$performanceYear = (int) $year;

$emoBox        = ($category === 'emo')        ? '■' : '□';
$supervisorBox= ($category === 'supervisor') ? '■' : '□';
$nonBox        = ($category === 'non-supervisor')        ? '■' : '□';

/* ==================================================
   FETCH EMPLOYEE
================================================== */
$sqlEmp = "
    SELECT 
        CONCAT(ob.first_name, ' ', ob.middle_name, ' ', ob.last_name) AS name,
        ob.Position AS position,
        o.office_name AS office
    FROM ob_masterlist ob
    LEFT JOIN offices o ON ob.office_id = o.office_id
    WHERE ob.id = ?
";
$stmt = $conn->prepare($sqlEmp);
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();

/* ==================================================
   FETCH IPS RECORDS
================================================== */
$sql = "
    SELECT *
    FROM ips
    WHERE emp_id = ?
      AND YEAR(created_at) = ?
    ORDER BY perspective, objective, responsible, id ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $emp_id, $performanceYear);
$stmt->execute();
$records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (!$records) {
    die("No IPS records found for {$performanceYear}");
}

/* ==================================================
   PERFORMANCE YEAR (FROM TIMESTAMP)
================================================== */
$performanceYear = date('Y', strtotime($records[0]['created_at'] ?? 'now'));

/* ==================================================
   FETCH SIGNATORIES
================================================== */
$Suffixes = ['SR','JR','II','III','IV','V'];
$allowedSuffixes = array_map('strtoupper', $Suffixes);

function buildFullName($row, $allowedSuffixes) {
    $suffixRaw   = trim($row['suffix'] ?? '');
    $suffixClean = strtoupper(rtrim($suffixRaw, '.'));

    $suffix = in_array($suffixClean, $allowedSuffixes)
        ? ' ' . $suffixClean
        : '';

    return trim(
        $row['first_name'] . ' ' .
        (!empty($row['middle_name']) ? $row['middle_name'] . ' ' : '') .
        $row['last_name'] .
        $suffix
    );
}

$signatories = [
    'direct_supervisor_name' => '—',
    'higher_supervisor_name' => '—'
];

$sqlSig = "
    SELECT
        s.direct_supervisor_id,
        s.higher_supervisor_id,

        d.first_name  AS d_first,
        d.middle_name AS d_middle,
        d.last_name   AS d_last,
        d.suffix      AS d_suffix,

        h.first_name  AS h_first,
        h.middle_name AS h_middle,
        h.last_name   AS h_last,
        h.suffix      AS h_suffix

    FROM ips_signatories s
    LEFT JOIN ob_masterlist d ON d.id = s.direct_supervisor_id
    LEFT JOIN ob_masterlist h ON h.id = s.higher_supervisor_id
    WHERE s.emp_id = ?
      AND s.performance_year = ?
    LIMIT 1
";
$stmt = $conn->prepare($sqlSig);
$stmt->bind_param("ii", $emp_id, $performanceYear);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $signatories['direct_supervisor_name'] = buildFullName([
        'first_name'  => $row['d_first'],
        'middle_name' => $row['d_middle'],
        'last_name'   => $row['d_last'],
        'suffix'      => $row['d_suffix']
    ], $allowedSuffixes);

    $signatories['higher_supervisor_name'] = buildFullName([
        'first_name'  => $row['h_first'],
        'middle_name' => $row['h_middle'],
        'last_name'   => $row['h_last'],
        'suffix'      => $row['h_suffix']
    ], $allowedSuffixes);
}

/* ==================================================
   RATING MULTIPLIERS
================================================== */
$ratingMap = [
    'O'  => 1.30,
    'VS' => 1.15,
    'S'  => 1.00,
    'US' => 0.51,
    'P'  => 0.50
];

/* ==================================================
   NORMALIZE ROWS
================================================== */
$rows = [];
$unique = [];
$totalSIWeight = $totalTAWeight = $totalInitial = 0;

foreach ($records as $r) {

    $key = $r['perspective'].'|'.$r['objective'];
    $groupKey = $r['objective'].'|'.$r['measure'];

    $siWeight = (float)str_replace('%','',$r['weight']);
    $taWeight = (float)str_replace('%','',$r['adjusted_weight']);

    $siScore = $siWeight * ($ratingMap[$r['adj_rating']] ?? 1);
    $taScore = $taWeight * ($ratingMap[$r['adjusted_rating']] ?? 1);

    if (!isset($unique[$key])) {
        $unique[$key] = true;
        $totalSIWeight += $siWeight;
        $totalTAWeight += $taWeight;
        $totalInitial  += $taScore;
    }

    $officeRatingCode  = '';
    $officeRatingLabel = '';

    if ($totalInitial >= 130) {
        $officeRatingCode  = 'O';
        $officeRatingLabel = 'Outstanding';
    } elseif ($totalInitial >= 115) {
        $officeRatingCode  = 'VS';
        $officeRatingLabel = 'Very Satisfactory';
    } elseif ($totalInitial >= 100) {
        $officeRatingCode  = 'S';
        $officeRatingLabel = 'Satisfactory';
    } elseif ($totalInitial >= 51) {
        $officeRatingCode  = 'US';
        $officeRatingLabel = 'Unsatisfactory';
    } else {
        $officeRatingCode  = 'P';
        $officeRatingLabel = 'Poor';
    }

    $rows[] = [
        'group_key' => $groupKey,

        'perspective' => $r['perspective'],
        'objective'   => $r['objective'],
        'responsible' => $r['responsible'],

        'si_measure' => $r['measure'],
        'si_target'  => $r['target'],
        'si_weight'  => $r['weight'],
        'si_scenario'=> $r['scenario'],
        'si_rating'  => $r['adj_rating'],
        'si_score'   => formatPercent($siScore),

        'ta_measure' => $r['adjusted_measure'],
        'ta_target'  => $r['adjusted_target'],
        'ta_weight'  => $r['adjusted_weight'],
        'ta_scenario'=> $r['adjusted_scenario'],
        'ta_rating'  => $r['adjusted_rating'],
        'ta_score'   => formatPercent($taScore),

        'result_rating'  => $r['result_rating'],
        'result_percent' => $r['result_percent'],
        'result_initial' => formatPercent($taScore),
        'result_final' => formatPercent($taScore)
    ];
}

/* ================= ROWSPAN ================= */
function rowspan(&$rows, $field) {
    for ($i=0;$i<count($rows);$i++) {
        if (isset($rows[$i]['_hide'][$field])) continue;
        $span=1;
        for ($j=$i+1;$j<count($rows);$j++) {
            if ($rows[$j][$field]===$rows[$i][$field]) {
                $rows[$j]['_hide'][$field]=true;
                $span++;
            } else break;
        }
        $rows[$i]['_span'][$field]=$span;
    }
}

foreach ([
    'perspective','objective','responsible',
    'si_measure','si_target','si_weight',
    'ta_measure','ta_target','ta_weight'
] as $f) rowspan($rows,$f);

/* RESULT GROUP ROWSPAN */
for ($i=0;$i<count($rows);$i++) {
    if (isset($rows[$i]['_hide']['result_rating'])) continue;
    $span=1;
    for ($j=$i+1;$j<count($rows);$j++) {
        if ($rows[$j]['group_key']===$rows[$i]['group_key']) {
            foreach(['result_rating','result_percent','result_initial','result_final'] as $f){
                $rows[$j]['_hide'][$f]=true;
            }
            $span++;
        } else break;
    }
    foreach(['result_rating','result_percent','result_initial', 'result_final'] as $f){
        $rows[$i]['_span'][$f]=$span;
    }
}

/* ==================================================
   HTML
================================================== */
$html = "
<div style='text-align:center; margin-bottom:10px;'>
    <strong style='font-size:14px;'>
        INDIVIDUAL PERFORMANCE SCORECARD<br>
        <span style='font-size:10px; font-weight:normal;'>
            (Performance Period From: January 1, {$performanceYear}
            To: December 31, {$performanceYear})
        </span>
    </strong>
</div>

<!-- CATEGORY -->
<div style='text-align:center; font-size:10px; margin-bottom:8px;'>
    <span style='margin-right:20px;'>
        {$emoBox} Executive / Managerial Office (EMO)
    </span>
    <span style='margin-right:20px;'>
        {$supervisorBox} Supervisor
    </span>
    <span>
        {$nonBox} Non-Supervisor
    </span>
</div>

<div style='margin-bottom:10px; text-align:center; font-size:10px;'>
    <strong>Name of Ratee:</strong>
    <u><b>{$employee['name']}</b></u>
    &nbsp;&nbsp;&nbsp;
    <strong>Position:</strong>
    <u><b>{$employee['position']}</b></u>
    &nbsp;&nbsp;&nbsp;
    <strong>Office/Department:</strong>
    <u><b>{$employee['office']}</b></u>
</div>
";


$html .= '
<style>
    body { font-family: sans-serif; font-size: 9pt; }

    table {
        border-collapse: collapse;
        width: 100%;
        table-layout: fixed;
    }

    th, td {
        border: 1px solid #000;
        padding: 2px 3px;
        vertical-align: top;
        text-align: left;
        font-size: 7pt;
        word-wrap: break-word;
        overflow-wrap: break-word;
        white-space: normal;
    }
    th {
        background: #f2f2f2;
        font-weight: bold;
        text-align: center;
        vertical-align: middle;
    }
    .center { text-align: center; }
    .vertical { text-align: center; font-weight: bold; line-height: 1.2; }
    thead { display: table-header-group; }
    tfoot { display: table-footer-group; }
    tbody tr  { page-break-inside: auto; }
    tbody td  { page-break-inside: auto; }
</style>

<table>
<colgroup>
    <col width="4%">
    <col width="8%">
    <col width="7%">
    <col width="8%">
    <col width="8%">
    <col width="4%">
    <col width="8%">
    <col width="3%">
    <col width="3%">
    <col width="8%">
    <col width="8%">
    <col width="4%">
    <col width="8%">
    <col width="3%">
    <col width="3%">
    <col width="4%">
    <col width="4%">
    <col width="3%">
    <col width="2%">
</colgroup>

<thead>
<tr>
    <th rowspan="3">Perspective</th>
    <th rowspan="3">Strategic Objectives</th>
    <th rowspan="3">Individual Responsible</th>
    <th colspan="6">Success Indicators</th>
    <th colspan="6">Target Adjustments</th>
    <th colspan="4">Target Rating</th>
</tr>
<tr>
    <th rowspan="2">Measure</th>
    <th rowspan="2">Performance Target</th>
    <th rowspan="2">Performance Weight</th>
    <th colspan="3" rowspan="2">Possible Scenarios & Resultant Score</th>

    <th rowspan="2">Measure</th>
    <th rowspan="2">Performance Target</th>
    <th rowspan="2">Performance Weight</th>
    <th rowspan="2" colspan="3">Possible Scenarios & Resultant Score</th>

    <th colspan="2" rowspan="2">Performance Result</th>
    <th colspan="2">Resultant Score</th>
</tr>

<tr>
    <th>Initial</th>
    <th>Final</th>
</tr>
</thead>
<tbody>
';


foreach ($rows as $r) {
    $html.='<tr>';

    if (!isset($r['_hide']['perspective']))
        $html.="<td rowspan='{$r['_span']['perspective']}' class='vertical'>".verticalText($r['perspective'])."</td>";

    if (!isset($r['_hide']['objective']))
        $html.="<td rowspan='{$r['_span']['objective']}'>{$r['objective']}</td>";

    if (!isset($r['_hide']['responsible']))
        $html.="<td rowspan='{$r['_span']['responsible']}'>{$r['responsible']}</td>";

    foreach(['si_measure','si_target','si_weight'] as $f)
        if (!isset($r['_hide'][$f]))
            $html.="<td rowspan='{$r['_span'][$f]}'>{$r[$f]}</td>";

    $html.="<td>{$r['si_scenario']}</td><td>{$r['si_rating']}</td><td>{$r['si_score']}</td>";

    foreach(['ta_measure','ta_target','ta_weight'] as $f)
        if (!isset($r['_hide'][$f]))
            $html.="<td rowspan='{$r['_span'][$f]}'>{$r[$f]}</td>";

    $html.="<td>{$r['ta_scenario']}</td><td>{$r['ta_rating']}</td><td>{$r['ta_score']}</td>";

    if (!isset($r['_hide']['result_rating']))
        $html.="<td rowspan='{$r['_span']['result_rating']}'>{$r['result_rating']}</td>";

    if (!isset($r['_hide']['result_percent']))
        $html.="<td rowspan='{$r['_span']['result_percent']}'>{$r['result_percent']}</td>";

    if (!isset($r['_hide']['result_initial']))
        $html.="<td rowspan='{$r['_span']['result_initial']}'>{$r['result_initial']}</td>";

    if (!isset($r['_hide']['result_final']))
        $html.="<td rowspan='{$r['_span']['result_final']}'>{$r['result_final']}</td>";

    $html.='</tr>';
}

/* =======================
   TOTAL ROW
======================= */
$html .= "
<tr style='font-weight:bold;background:#f2f2f2'>
    <td colspan='3'>TOTAL</td>
    <td></td>
    <td></td>
    <td>" . number_format($totalSIWeight, 2) . "%</td>
    <td></td>
    <td></td>
    <td></td>

    <td></td>
    <td></td>
    <td>" . number_format($totalTAWeight, 2) . "%</td>
    <td></td>
    <td></td>
    <td></td>

    <td></td>
    <td></td>
    <td>" . number_format($totalInitial, 2) . "%</td>
    <td></td>
</tr>
";

$html .= "
<tr>
    <td colspan='7' rowspan='2' style='text-align:left;vertical-align:top;border-right:2px solid #3b3b3bff;'>
        I, <u><b>{$employee['name']}</b></u>, commit to deliver and agree to be rated on the attainment of the targets contained herein for year (period) in accordance with the indicated measures.
    </td>

    <td colspan='2' rowspan='7' style='border-right:2px solid #3b3b3bff;'></td>

    <td colspan='6' rowspan='3' style='text-align:left;vertical-align:top;border-right:2px solid #3b3b3bff;'>
        The ratee agrees on the adjustments of the targets<br>
        reflected herein and the concerned rater and next-<br>
        higher supervisor certify that these adjustments are:<br>
        (1) necessary, (2) made in accordance with the SPMS<br>
        policy, and (3) have the appropriate budget allocation.
    </td>

    <td colspan='2'>Office Performance Rating</td>
    <td class='center'><b>" . number_format($totalInitial, 2) . "%</b></td>
    <td class='center'><b>" . number_format($totalInitial, 2) . "%</b></td>
</tr>

<tr>
    <td colspan='2'>Adjectival Rating</td>
    <td><b>{$officeRatingCode}</b></td>
    <td><b>{$officeRatingCode}</b></td>
</tr>

<tr>
    <td colspan='7'
        style='text-align:left;vertical-align:middle;border-right:2px solid #3b3b3bff;padding-top:4px;'>
        <div style='display:inline-block;'>
            <div style='border-top:2px solid #000;margin-bottom:2px;'></div>
            <span>Ratee's signature and date signed</span>
        </div>
    </td>

    <td colspan='4' style='text-align:left;'>
        The Office-level Performance Rating indicated herein has been discussed and mutually agreed upon by the ratee and the rater concerned and is duly confirmed by the next-higher supervisor.
    </td>
</tr>

<tr>
    <td colspan='7'
        style='text-align:left;vertical-align:bottom;border-right:2px solid #3b3b3bff;padding-top:4px;'>
        I, <u><b>{$signatories['direct_supervisor_name']}</b></u>, together with my ratee's next-higher supervisor, confirm that the targets stated herein are aligned with my SPS and have the appropriate budget allocation.
    </td>

    <td colspan='6' style='text-align:left;border-right:2px solid #3b3b3bff;vertical-align:top;'>
        <u><b>{$employee['name']}</b></u><br><br><br>
        <u><b>{$signatories['direct_supervisor_name']}</b></u>
    </td>

    <td colspan='4' style='text-align:left;vertical-align:top;'>
        <u><b>{$employee['name']}</b></u><br><br><br>
        <u><b>{$signatories['direct_supervisor_name']}</b></u>
    </td>
</tr>

<tr>
    <td colspan='4'
        style='text-align:left;vertical-align:bottom;padding-top:4px;'>
        <br>
        <div style='display:inline-block;'>
            <div style='border-top:2px solid #000;margin-bottom:2px;'></div>
            <span>Ratee's signature and date signed</span>
        </div>
    </td>

    <td colspan='3'
        style='text-align:center;vertical-align:text-bottom;border-right:2px solid #3b3b3bff;padding-top:4px;'>
        <br>
        <div style='display:inline-block;'>
            <span><b>{$signatories['higher_supervisor_name']}</b></span>
            <div style='border-top:2px solid #000;margin-bottom:2px;'></div>
            <span>Next-higher-supervisor's signature and date</span>
        </div>
    </td>

    <td colspan='6' style='text-align:left;border-right:2px solid #3b3b3bff;'>
        <br>
        <div style='display:inline-block;'>
            <span><b>{$signatories['higher_supervisor_name']}</b></span>
            <div style='border-top:2px solid #000;margin-bottom:2px;'></div>
            <span>Next-higher-supervisor's signature and date signed</span>
        </div>
    </td>

    <td colspan='4' style='text-align:left;vertical-align:bottom;'>
        <div style='display:inline-block;'>
            <span><b>{$signatories['higher_supervisor_name']}</b></span>
            <div style='border-top:2px solid #000;margin-bottom:2px;'></div>
            <span>Next-higher-supervisor's signature and date signed</span>
        </div>
    </td>
</tr>
";


$html .= '</tbody></table>';

/* ==================================================
   PDF OUTPUT
================================================== */
$mpdf = new \Mpdf\Mpdf([
    'format'      => 'A4',
    'orientation' => 'L',

    'margin_top'    => 8,
    'margin_left'   => 6,
    'margin_right'  => 6,
    'margin_bottom' => 6,

    'default_font_size' => 8,

    // Do NOT shrink tables — let rows expand downward instead
    'shrink_tables_to_fit'    => 0,
    'keep_table_proportions'  => false,

    'dpi' => 96,
]);

$mpdf->WriteHTML($html);
$mpdf->Output('IPS_' . preg_replace('/\s+/', '_', $employee['name']) . '.pdf', 'I');
?>