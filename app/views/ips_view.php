<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();

if (!isset($_SESSION['emp_id'])) {
    header("Location: hris.php"); // Redirect if not logged in
    exit();
} elseif (isset($_SESSION['Usertype']) && $_SESSION['Usertype'] === 'User') {
    // Still allow access but control menu display below
    $emp_id   = $_SESSION['emp_id'];
    $uname    = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
    $type      = $_SESSION['type'];
    $emp_status = $_SESSION['emp_status'];
    $office = $_SESSION['office_name'];
    $photo_path = $_SESSION['photo_path'];
} else {
    $emp_id   = $_SESSION['emp_id'];
    $uname    = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
    $type      = $_SESSION['type'];
    $emp_status = $_SESSION['emp_status'];
    $office = $_SESSION['office_name'];
    $photo_path = $_SESSION['photo_path'];
}  

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" href="<?= asset('images/phlogo.png'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/styles.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/Pretty-Footer.css'); ?>">
<title>HRUIS | Home</title>

<style>
    .navbar {
        background-color: green;
        padding: 10px 10px 10px 0px;
        color: white;
        border: none;
        font-size: 18px;
    }
    .nav .btn:hover {
        border-color: white;
    }
    .nav-btn {
        color: white !important;
    }
    @font-face {
        font-family: 'Poppins';
        src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
        font-weight: 400;
        font-style: normal;
    }
    body {
        font-family: 'Poppins', sans-serif;
    }
    footer {
        font-family: 'Poppins', sans-serif;
    }
    .vertical-col {
        width: 40px;
        text-align: center;
    }

    .vertical-text {
        writing-mode: vertical-rl;
        transform: rotate(180deg);
        white-space: nowrap;
        font-weight: bold;
    }

    .table-ips {
        width: max-content; /* enables horizontal scroll */
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 20px;
    }

    .table-ips th, .table-ips td {
        border: 1px solid #c0c0c0ff;
        padding: 6px;
        font-size: 12px;
        white-space: normal;
        word-wrap: break-word;
    }
    
    .custom-alert-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(0,0,0,0.4);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .custom-alert-box {
        background: white;
        padding: 20px 30px;
        max-width: 400px;
        width: 90%;
        border-radius: 10px;
        text-align: center;
        box-shadow: 0 0 15px rgba(0,0,0,0.2);
    }

    .alert-icon {
        font-size: 40px;
        margin-bottom: 10px;
    }

    .alert-message {
        font-size: 18px;
        margin-bottom: 20px;
    }

    .alert-buttons .btn {
        margin: 0 5px;
    }

    .rotate-text {
        writing-mode: vertical-rl;
        transform: rotate(180deg);
        vertical-align: middle;
    }
    .fixed-table {
        width: 100%;
        table-layout: fixed;
    }
    .ips-table-wrapper {
        max-height: 70vh;
        overflow: auto;
        border: 1px solid #ccc;
    }
    /* Base sticky behavior */
    .table-ips thead th {
        position: sticky;
        background: #e2e2e2ff;
        z-index: 30;
    }

    /* ROW 1 (top-level headers) */
    .table-ips thead tr:nth-child(1) th {
        top: 0;
        z-index: 40;
    }

    /* ROW 2 (group headers like Measure / Performance / Possible Scenarios) */
    .table-ips thead tr:nth-child(2) th {
        top: 32px; /* must equal height of row 1 */
        z-index: 35;
    }

    /* ROW 3 (Initial / Final) */
    .table-ips thead tr:nth-child(3) th {
        top: 64px; /* row1 + row2 height */
        z-index: 34;
    }

    /* =============================
       PRINT / EXPORT (PDF)
       Fix: output was "very small" because the IPS table is wide.
       Reference: mratu_overall.php print rules.
       ============================= */
    @media print {
        /* Bigger paper to avoid auto-shrinking */
        @page { size: A3 landscape; margin: 6mm; }

        html, body {
            width: 100%;
            height: auto;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Hide non-essential UI */
        nav.navbar,
        footer.footer {
            display: none !important;
        }

        /* Remove scroll wrappers so the whole table prints */
        .ips-table-wrapper {
            max-height: none !important;
            overflow: visible !important;
            border: none !important;
        }

        /* Make the table occupy the page width */
        .table-ips {
            width: 100% !important;
            table-layout: fixed !important;
        }

        .table-ips th,
        .table-ips td {
            font-size: 11px !important;
            padding: 4px !important;
        }

        /* Sticky headers don't behave well when printing */
        .table-ips thead th {
            position: static !important;
        }

        /* Avoid splitting critical cells badly */
        tr, td, th { page-break-inside: avoid; }
    }
</style>

</head>
<body>
<div id="ipsViewApp">
    <nav class="navbar">
        <div class="container-fluid ms-2">

            <!-- Logo + Title -->
            <div class="navbar-header d-flex align-items-center">
                <a class="navbar-brand navbar-link d-flex align-items-center" href="#">
                    <img src="<?= asset('images/Philogo.png'); ?>" id="logo" class="me-2">
                    <strong class="text-white">PRO 8 Human Resource Unit</strong>
                    <span class="badge bg-dark ms-2 align-middle" style="font-size:10px;">V1.1</span>
                </a>
            </div>

            <!-- NAV ITEMS -->
            <div class="nav d-flex align-items-center">

            <div class="me-3">
                <select
                class="form-select form-select-sm w-auto"
                v-model="performanceYear"
                @change="onYearChange"
                >
                    <option
                        v-for="year in availableYears"
                        :key="year"
                        :value="year"
                    >
                        {{ year }}
                    </option>
                </select>
            </div>

            <div class="me-3">
                <button
                class="btn btn-sm btn-primary"
                @click="exportPDF"
                >
                <i class="bi bi-file-earmark-pdf"></i>
                Export PDF
                </button>
            </div>

            <!-- Print-friendly export (Browser "Save as PDF") -->
            <div class="me-3">
                <button
                type="button"
                class="btn btn-sm btn-outline-light"
                onclick="window.print()"
                title="Uses print layout (A3 Landscape) to avoid tiny output"
                >
                <i class="bi bi-printer"></i>
                Print / Save as PDF
                </button>
            </div>

            <!-- HOME -->
            <div class="me-3">
                <a class="btn nav-btn" href="../views/home.php">Home</a>
            </div>

            </div>
        </div>
    </nav>


    <div class="mt-4">

  <!-- TITLE + YEAR -->
  <div class="d-flex justify-content-center align-items-center gap-3 mb-2">
    <h4 class="mb-0 text-center">
      <strong>
        INDIVIDUAL PERFORMANCE SCORECARD<br>
        <small class="fw-normal">
          (Performance Period From: January 1, {{ performanceYear }}
          To: December 31, {{ performanceYear }})
        </small>
      </strong>
    </h4>
  </div>

<div class="d-flex justify-content-center align-items-start mt-3">
    <div class="form-check me-3">
        <input class="form-check-input"
               type="radio"
               value="emo"
               v-model="employeeCategory">
        <label class="form-check-label">
            Executive / Managerial Office (EMO)
        </label>
    </div>

    <div class="form-check me-3">
        <input class="form-check-input"
               type="radio"
               value="supervisor"
               v-model="employeeCategory">
        <label class="form-check-label">
            Supervisor
        </label>
    </div>

    <div class="form-check me-3">
        <input class="form-check-input"
               type="radio"
               value="non-supervisor"
               v-model="employeeCategory">
        <label class="form-check-label">
            Non-Supervisor
        </label>
    </div>
</div>

  <!-- RATEE INFO + ACTION -->
  <div class="d-flex justify-content-center align-items-start mt-3">

    <div class="d-flex flex-wrap gap-4">
      <p class="mb-0">
        <strong>Name of Ratee:</strong>
        <u><b>{{ employeeName }}</b></u>
      </p>

      <p class="mb-0">
        <strong>Position:</strong>
        <u><b>{{ position }}</b></u>
      </p>

      <p class="mb-0">
        <strong>Office/Department:</strong>
        <u><b>{{ office }}</b></u>
      </p>
    </div>
  </div>
</div>


    <div class="ips-table-wrapper">
        <table class="table-ips mt-0 fixed-table">
            <colgroup>
                <!-- Core columns -->
                <col style="width: 40px;">   <!-- Perspective -->
                <col style="width: 100px;">  <!-- Strategic Objectives -->
                <col style="width: 160px;">  <!-- Individual Responsible -->

                <!-- Success Indicators (6) -->
                <col style="width: 120px;">  <!-- Measure -->
                <col style="width: 100px;">  <!-- Target -->
                <col style="width: 80px;">   <!-- Weight -->
                <col style="width: 120px;">   <!-- Scenario  -->
                <col style="width: 30px;">   <!-- adjectival rating -->
                <col style="width: 70px;">   <!-- RS -->

                <!-- Target Adjustments (6) -->
                <col style="width: 120px;">  <!-- Measure -->
                <col style="width: 100px;">  <!-- Target -->
                <col style="width: 80px;">   <!-- Weight -->
                <col style="width: 120px;">   <!-- Scenario 1 -->
                <col style="width: 30px;">   <!-- adjectival rating  -->
                <col style="width: 70px;">   <!-- RS -->

                <!-- Target Rating (4) -->
                <col style="width: 90px;">   <!-- Performance Result 1 -->
                <col style="width: 90px;">   <!-- Performance Result 2 -->
                <col style="width: 80px;">   <!-- Initial -->
                <col style="width: 80px;">   <!-- Final -->
            </colgroup>
           <thead>
                <!-- ROW 1 -->
                <tr>
                    <th rowspan="3" class="vertical-col" style="border-bottom: 2px solid #3b3b3bff;">
                        <div class="vertical-text">Perspective</div>
                    </th>
                    <th rowspan="3" style="border-bottom: 2px solid #3b3b3bff;">Strategic Objectives</th>
                    <th rowspan="3" style="border-bottom: 2px solid #3b3b3bff;">Individual Responsible</th>

                    <th colspan="6" class="text-center">Success Indicators</th>
                    <th colspan="6" class="text-center">Target Adjustments</th>
                    <th colspan="4" class="text-center">Target Rating</th>
                </tr>

                <!-- ROW 2 -->
                <tr>
                    <!-- Success Indicators -->
                    <th rowspan="2" style="border-bottom: 2px solid #3b3b3bff;">Measure</th>
                    <th rowspan="2" style="border-bottom: 2px solid #3b3b3bff;">Performance Target</th>
                    <th rowspan="2" style="border-bottom: 2px solid #3b3b3bff;">Performance Weight</th>
                    <th colspan="3" style="border-bottom: 2px solid #3b3b3bff;" rowspan="3" class="text-center">
                        Possible Scenarios &amp; Resultant Score
                    </th>

                    <!-- Target Adjustments -->
                    <th rowspan="2" style="border-bottom: 2px solid #3b3b3bff;">Measure</th>
                    <th rowspan="2" style="border-bottom: 2px solid #3b3b3bff;">Performance Target</th>
                    <th rowspan="2" style="border-bottom: 2px solid #3b3b3bff;">Performance Weight</th>
                    <th colspan="3" style="border-bottom: 2px solid #3b3b3bff;"rowspan="3" class="text-center">
                        Possible Scenarios &amp; Resultant Score
                    </th>

                    <!-- Target Rating -->
                    <th rowspan="2" style="border-bottom: 2px solid #3b3b3bff;" colspan="2" >Performance Results</th>
                    <th colspan="2"  class="text-center">Resultant Score</th>
                </tr>

                <!-- ROW 3 -->
                <tr>
                    <!-- Target Rating -->
                    <th style="border-bottom: 2px solid #3b3b3bff;">Initial</th>
                    <th style="border-bottom: 2px solid #3b3b3bff;">Final</th>
                </tr>
            </thead>    
           <tbody>
            <tr v-for="(row, i) in rows" :key="i">

                <!-- Perspective -->
                <td v-if="!row._hide.perspective"
                    :rowspan="row._span.perspective"
                    class="rotate-text">
                    {{ row.perspective }}
                </td>

                <!-- Objective -->
                <td v-if="!row._hide.objective"
                    :rowspan="row._span.objective">
                    {{ row.objective }}
                </td>

                <!-- Responsible -->
                <td v-if="!row._hide.responsible" style=" border-right: 2px solid #3b3b3bff;"
                    :rowspan="row._span.responsible">
                    {{ row.responsible }}
                </td>

                <!-- SUCCESS INDICATORS -->
                <td v-if="!row._hide.si_measure" 
                    :rowspan="row._span.si_measure">
                    {{ row.si_measure }}
                </td>

                <td v-if="!row._hide.target"
                    :rowspan="row._span.target">
                    {{ row.si_target }}
                </td>

                <td v-if="!row._hide.weight"
                    :rowspan="row._span.weight">
                    {{ row.si_weight }}
                </td>

                <td>{{ row.si_scenario }}</td>
                <td>{{ row.si_rating }}</td>
                <td style=" border-right: 2px solid #3b3b3bff;">{{ formatPercent(row.si_score) }}</td>

                <!-- TARGET ADJUSTMENTS -->
                <td v-if="!row._hide.ta_measure"
                    :rowspan="row._span.ta_measure"
                    >{{ row.ta_measure }}
                </td>

                <td v-if="!row._hide.ta_target"
                    :rowspan="row._span.ta_target">
                    {{ row.ta_target }}
                </td>

                <td v-if="!row._hide.ta_weight"
                    :rowspan="row._span.ta_weight">
                    {{ row.ta_weight }}
                </td>

                <td>{{ row.ta_scenario }}</td>
                <td>{{ row.ta_rating }}</td>
                <td style=" border-right: 2px solid #3b3b3bff;">{{ formatPercent(row.ta_score) }}</td>

                <!-- PERFORMANCE RATING -->
                <td v-if="!row._hide.result_rating"
                    :rowspan="row._span.result_rating">
                    {{ row.result_rating }}
                </td>
                <td v-if="!row._hide.result_percent"
                    :rowspan="row._span.result_percent">
                    {{ row.result_percent }}
                </td>

                <td
                    v-if="!row._hide.result_initial && row.result_rating && row.result_percent"
                    :rowspan="row._span.result_initial"
                    >
                    {{ formatPercent(row.result_initial) }}
                </td>
                <td
                    v-else-if="!row._hide.result_initial && !hasInitialByObjective[row.objective]"
                    :rowspan="row._span.result_initial"
                    >
                    {{ formatPercent(row.result_initial) }}
                </td>
                <td v-else>
                </td>
                
                <td v-if="!row._hide.result_final"
                    :rowspan="row._span.result_final">
                    {{ formatPercent(row.result_initial) }}
                </td>

            </tr>
            <tr class="fw-bold bg-light">
                <!-- Perspective -->
                <td colspan="3" class="text-center">
                    TOTAL
                </td>

                <!-- SI Measure -->
                <td></td>

                <!-- SI Target -->
                <td></td>

                <!-- SI Weight (SUM HERE) -->
                <td class="text-center">
                    {{ totalWeight.toFixed(2) }}%
                </td>

                <!-- SI Scenario -->
                <td></td>

                <!-- SI Rating -->
                <td></td>

                <!-- SI Score -->
                <td style="border-right: 2px solid #3b3b3bff;"></td>

                <!-- TA Measure -->
                <td></td>

                <!-- TA Target -->
                <td></td>

                <!-- TA Weight -->
                <td class="text-center">
                    {{ totalWeight.toFixed(2) }}%
                </td>

                <!-- TA Scenario -->
                <td></td>

                <!-- TA Rating -->
                <td></td>

                <!-- TA Score -->
                <td style="border-right: 2px solid #3b3b3bff;"></td>

                <!-- Result Rating -->
                <td></td>

                <!-- Result Percent -->
                <td></td>

                <!-- Initial (SUM HERE) -->
                <td class="text-center">
                    {{ totalInitialResult.toFixed(2) }}%
                </td>

                <!-- Final -->
                <td></td>
            </tr>
            <tr>
                <td colspan="7" rowspan="2" style="text-align: left; vertical-align: top; border-right: 2px solid #3b3b3bff;">I, <u><b>{{ employeeName }}</b></u>, commit to deliver and agree to be rated on the attainment of the targets contained herein for year (period) in accordance with the indicated measures.</td>
                <td colspan="2" rowspan="7" style="border-right: 2px solid #3b3b3bff;"></td>
                <td colspan="6" rowspan="4" style="text-align: left; vertical-align: top; border-right: 2px solid #3b3b3bff;">The ratee agrees on the adjustments of the targets<br> reflected herein and the concerned rater and next-<br>higher supervisor certify that these adjustments are:<br>(1) necessary, (2) made in accordance with the SPMS<br> policy, and (3) have the appropriate budget allocation.</td>
                <td colspan="2">Office Performance Rating</td>
                <td><b>{{ totalInitialResult.toFixed(2) }}%</b></td>
                <td><b>{{ totalInitialResult.toFixed(2) }}%</b></td>
            </tr>
            <tr>
                <td colspan="2">Adjectival Rating</td>
                <td><b>{{ officeRatingCode }}</b></td>
                <td><b>{{ officeRatingCode }}</b></td>
            </tr>
            <tr>
                <td colspan="7" rowspan="2"
                    style="
                        text-align:left;
                        vertical-align:middle;
                        border-right:2px solid #3b3b3bff;
                        padding-top:4px;
                    ">
                    <div style="display:inline-block;">
                        <div style="border-top:1px solid #000; margin-bottom:2px; border-width: 2px;"></div>
                        <span>Ratee's signature and date signed</span>
                    </div>
                </td>
                <td colspan="4" rowspan="2" style="text-align: left;">The Office-level Performance Rating indicated herein has been discussed and mutually agreed upon by the ratee and the rater concerned and is duly confirmed by the next-higher supervisor.</td>
            </tr>
            <tr>
                <td colspan="7"
                    style="
                        text-align:left;
                        vertical-align:top;
                        border-right:2px solid #3b3b3bff;
                        padding-top:4px;
                    ">
                </td>
            </tr>
            <tr>
                <td colspan="7" 
                    style="
                        text-align:left;
                        vertical-align:bottom;
                        border-right:2px solid #3b3b3bff;
                        padding-top:4px;
                    ">
                    I, <u><b>{{ signatories.direct_supervisor_name}}</b></u>, together with my ratee's next-higher supervisor, confirm that the targets stated herein are aligned with my SPS and have the appropriate budget allocation.
                </td>
            
                <td colspan="6"  style="text-align: left; border-right: 2px solid #3b3b3bff; vertical-align: top;"><u><b>{{ employeeName }}</u></b><br><br><u><b>{{ signatories.direct_supervisor_name || '—' }}</b></u></td>
                <td colspan="4" style="text-align: left; vertical-align: top;"><u><b>{{ employeeName }}</b></u><br><br><u><b>{{ signatories.direct_supervisor_name || '—' }}</b></u></td>
            </tr>
  
            <tr>
                <td colspan="4"
                    style="
                        text-align:left;
                        vertical-align:bottom;
                        padding-top:4px;
                    ">
                    <br>
                    <div style="display:inline-block;">
                        <div style="border-top:1px solid #000; margin-bottom:2px; border-width: 2px;"></div>
                        <span>Ratee's signature and date signed</span>
                    </div> 
                </td>
                <td colspan="3"
                    style="
                        text-align:center;
                        vertical-align:text-bottom;
                        border-right:2px solid #3b3b3bff;
                        padding-top:4px;
                    ">
                    <br>
                    <div style="display:inline-block;">
                        <span><b>{{ signatories.higher_supervisor_name}}</b></span>
                        <div style="border-top:1px solid #000; margin-bottom:2px; border-width: 2px;"></div>
                        <span>Next-higher-supervisor's signature and date</span>
                    </div>
                </td>
                <td colspan="6" style="text-align: left; border-right: 2px solid #3b3b3bff;"><br>
                    <div style="display:inline-block;">
                        <span><b>{{ signatories.higher_supervisor_name}}</b></span>
                        <div style="border-top:1px solid #000; margin-bottom:2px; border-width: 2px;"></div>
                        <span>Next-higher-supervisor's signature and date signed</span>
                    </div>
                </td>
                <td colspan="4" style="text-align: left; vertical-align: bottom;">
                    <div style="display:inline-block;">
                        <span><b>{{ signatories.higher_supervisor_name}}</b></span>
                        <div style="border-top:1px solid #000; margin-bottom:2px; border-width: 2px;"></div>
                        <span>Next-higher-supervisor's signature and date signed</span>
                    </div>
                </td>
            </tr>
                        
            </tbody>
        </table>
    </div>

    <div v-if="alert.show" class="custom-alert-overlay">
            <div class="custom-alert-box">
                
                <div class="alert-icon" v-html="alert.icon"></div>
                <div class="alert-message">{{ alert.message }}</div>

                <div class="alert-buttons">

                    <!-- Confirmation Mode -->
                    <template v-if="alert.mode === 'confirm'">
                        <button class="btn btn-success" @click="confirmAlert">Yes</button>
                        <button class="btn btn-secondary" @click="closeAlert">Cancel</button>
                    </template>

                    <!-- Notification Mode -->
                    <template v-else-if="alert.mode === 'notify'">
                        <button class="btn btn-success" @click="confirmAlert">OK</button>
                    </template>

                    <!-- Simple Alert -->
                    <template v-else>
                        <button class="btn btn-success" @click="closeAlert">OK</button>
                    </template>

                </div>

            </div>
    </div>

</div>

</div>




<footer class="footer bg-dark text-white mt-4 py-3">
    <div class="container text-center">
        <span>&copy; <?= date('Y'); ?> PRO 8 Human Resource Unit. All rights reserved.</span>
    </div>
</footer>

<script>const EMP_ID = "<?= $emp_id ?>";</script>
<script> const IPS_VIEW_MODE = true; </script>
<script>const USERTYPE = "<?= $user_type ?>";</script>
<script>const USER_OFFICE = "<?= $office ?>";</script>
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script> const ASSET_URL = "<?= ASSET_URL ?>";</script>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/vue.global.prod.js') ?>"></script>
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/ips_view.js'); ?>"></script>  
</body>