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

$userType = (string)($_SESSION['Usertype'] ?? '');
$isAdminUser = in_array($userType, ['Admin', 'Super Admin'], true);
$isEditMode = isset($_GET['mode']) && strtolower((string)$_GET['mode']) === 'edit';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json; charset=utf-8');

  if (!$isAdminUser) {
    echo json_encode(['ok' => false, 'message' => 'Unauthorized.']);
    exit;
  }

  $action = trim((string)($_POST['action'] ?? ''));
  if ($action !== 'save_forwarded') {
    echo json_encode(['ok' => false, 'message' => 'Invalid action.']);
    exit;
  }

  $empId = (int)($_POST['emp_id'] ?? 0);
  $month = (int)($_POST['month'] ?? 0);
  $year  = (int)($_POST['year'] ?? 0);
  $vlForwarded = (float)($_POST['vl_forwarded'] ?? 0);
  $slForwarded = (float)($_POST['sl_forwarded'] ?? 0);

  if ($empId <= 0 || $month < 1 || $month > 12 || $year <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid parameters.']);
    exit;
  }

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

  $vlForwarded = round($vlForwarded, 3);
  $slForwarded = round($slForwarded, 3);

  $conn->begin_transaction();
  try {
    $stExisting = $conn->prepare("
      SELECT vl_ending, sl_ending
      FROM leave_card_balances
      WHERE emp_id=? AND month=? AND year=?
      LIMIT 1
    ");
    $stExisting->bind_param('iii', $empId, $month, $year);
    $stExisting->execute();
    $existing = $stExisting->get_result()->fetch_assoc();

    $vlEnding = $existing ? (float)$existing['vl_ending'] : $vlForwarded;
    $slEnding = $existing ? (float)$existing['sl_ending'] : $slForwarded;

    $stUp = $conn->prepare("
      INSERT INTO leave_card_balances (emp_id, month, year, vl_forwarded, sl_forwarded, vl_ending, sl_ending)
      VALUES (?,?,?,?,?,?,?)
      ON DUPLICATE KEY UPDATE
        vl_forwarded=VALUES(vl_forwarded),
        sl_forwarded=VALUES(sl_forwarded),
        vl_ending=VALUES(vl_ending),
        sl_ending=VALUES(sl_ending)
    ");
    $stUp->bind_param('iiidddd', $empId, $month, $year, $vlForwarded, $slForwarded, $vlEnding, $slEnding);
    $stUp->execute();

    $conn->commit();
    echo json_encode(['ok' => true, 'message' => 'Forwarded balances saved successfully.']);
  } catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(['ok' => false, 'message' => 'Save failed: ' . $e->getMessage()]);
  }
  exit;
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
    body{ background:#e5e7eb; }
    .paper{ width:1200px; max-width:calc(100% - 24px); margin:18px auto; background:#fff; border:1px solid #cbd5e1; border-radius:8px; padding:14px; box-shadow:0 6px 18px rgba(0,0,0,.06); }
    .topbar{ display:flex; gap:8px; align-items:center; margin-bottom:10px; }
    .topbar .spacer{ flex:1; }
    .title{ text-align:center; font-weight:700; font-size:18px; margin:6px 0 10px; }
    .info-grid{ display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px 16px; font-size:12px; }
    .info-grid .lbl{ color:#374151; width:110px; display:inline-block; }
    table.cardtbl{ width:100%; border-collapse:collapse; table-layout:fixed; font-size:11px; }
    table.cardtbl th, table.cardtbl td{ border:1px solid #111; padding:6px 6px; vertical-align:top; }
    table.cardtbl th{ text-align:center; font-weight:700; background:#f3f4f6; }
    .center{ text-align:center; }
    .wrap{ white-space:pre-wrap; overflow-wrap:anywhere; word-break:break-word; }
    .col-period{ width:120px; } .col-part{ width:320px; } .col-small{ width:85px; } .col-remarks{ width:160px; }
    .filter-row{ display:flex; gap:10px; align-items:center; margin-bottom:15px; flex-wrap:wrap; }
    .filter-row label { font-weight: 500; margin-right: 5px; }
    .filter-row select, .filter-row input { width: auto; display: inline-block; }
    .edit-panel{ border:1px solid #d1d5db; border-radius:8px; padding:12px; margin-bottom:14px; background:#f8fafc; }
    .edit-badge{ display:inline-block; padding:3px 8px; border-radius:999px; font-size:12px; font-weight:600; background:#f59e0b; color:#111827; }
    @media print{
      @page { size:A4 landscape; margin:10mm; }
      body{ background:#fff; }
      .paper{ box-shadow:none; border:none; width:100%; margin:0; padding:0; }
      .topbar, .filter-row, .edit-panel{ display:none !important; }
      table.cardtbl{ font-size:10px; }
      table.cardtbl th, table.cardtbl td{ padding:4px 4px; }
    }
  </style>
</head>
<body>
<div id="app">
  <div class="paper">
    <div class="topbar">
      <a class="btn btn-secondary btn-sm" href="leave_credits.php">Back</a>
      <button class="btn btn-dark btn-sm" onclick="window.print()">Print</button>
      <div class="spacer"></div>
      <div class="text-muted" style="font-size:12px;">Period: {{ periodLabel }}</div>
    </div>

    <div v-if="isEditMode && isAdminUser" class="edit-panel">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <div>
          <span class="edit-badge">EDIT MODE</span>
          <span class="ms-2 text-muted small">Admin can brute edit the forwarded balances for the selected month.</span>
        </div>
      </div>
      <div class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label mb-1">VL Forwarded</label>
          <input type="number" step="0.001" class="form-control form-control-sm" v-model="forwardVL">
        </div>
        <div class="col-md-3">
          <label class="form-label mb-1">SL Forwarded</label>
          <input type="number" step="0.001" class="form-control form-control-sm" v-model="forwardSL">
        </div>
        <div class="col-md-6 d-flex gap-2">
          <button class="btn btn-primary btn-sm" @click="saveForwardedBalances" :disabled="savingForwarded">{{ savingForwarded ? 'Saving...' : 'Save Forwarded Balances' }}</button>
          <button class="btn btn-outline-secondary btn-sm" @click="fetchLeaveCard" :disabled="savingForwarded">Refresh</button>
        </div>
      </div>
    </div>

    <div class="filter-row">
      <label for="monthSelect">Month:</label>
      <select id="monthSelect" class="form-select form-select-sm" v-model="selectedMonth" @change="fetchLeaveCard">
        <option v-for="m in allowedMonths" :key="m.value" :value="m.value">
          {{ m.name }}
        </option>
      </select>
      <label for="yearInput">Year:</label>
      <input type="number" id="yearInput" class="form-control form-control-sm" v-model.number="selectedYear" @change="fetchLeaveCard" min="2000" max="2100" style="width:100px;">
      <span class="text-muted small ms-2">(data refreshes automatically)</span>
    </div>

    <div class="title">EMPLOYEE’S LEAVE CARD</div>

    <div class="info-grid mb-2">
      <div><span class="lbl">Name:</span> <b>{{ emp?.name }}</b></div>
      <div><span class="lbl">Civil Status:</span> ____________________</div>
      <div><span class="lbl">GSIS Policy No.:</span> ____________________</div>
      <div><span class="lbl">Id No.:</span> {{ emp.id_no }}</div>
      <div><span class="lbl">Entrance to Duty:</span> ____________________</div>
      <div><span class="lbl">TIN No.:</span> ____________________</div>
      <div><span class="lbl">Position:</span> {{ emp.position }}</div>
      <div><span class="lbl">Unit:</span> ____________________</div>
      <div><span class="lbl">National Reference Card No.:</span> ____________________</div>
      <div><span class="lbl">Employment Status:</span> {{ emp.employment_status }}</div>
      <div><span class="lbl">Assumption Date:</span> {{ emp.assumption_date_formatted || '' }}</div>
      <div><span class="lbl">Service Days:</span> {{ serviceDaysDisplay }}</div>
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
      <tr v-for="(r,index) in rows" :key="index">
        <td class="center">{{ r.period }}</td>
        <td class="wrap">{{ r.particulars }}</td>
        <td class="center">{{ r.vl_earned }}</td>
        <td class="center">{{ r.vl_awp }}</td>
        <td class="center">{{ r.vl_bal }}</td>
        <td class="center">{{ r.vl_awop }}</td>
        <td class="center">{{ r.sl_earned }}</td>
        <td class="center">{{ r.sl_awp }}</td>
        <td class="center">{{ r.sl_bal }}</td>
        <td class="center">{{ r.sl_awop }}</td>
        <td class="wrap">{{ r.remarks }}</td>
      </tr>
      </tbody>
    </table>
  </div>
</div>
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script src="<?= asset('js/vue.global.prod.js') ?>"></script>
<script>
const { createApp } = Vue;
createApp({
  data(){
    return {
      emp:{},
      rows:[],
      periodLabel:'',
      empId:null,
      selectedMonth:null,
      selectedYear:null,
      updateBal:1,
      mode:'',
      isEditMode:false,
      isAdminUser: <?= $isAdminUser ? 'true' : 'false' ?>,
      forwardVL:'',
      forwardSL:'',
      savingForwarded:false,
      baselineMonth:null,
      baselineYear:null,
      serviceDays: '',
      totalLwop: '',
      vlEarned: '',
      slEarned: '',
      months:['January','February','March','April','May','June','July','August','September','October','November','December']
    }
  },
  mounted(){
    const params = new URLSearchParams(window.location.search);
    this.empId = params.get('emp_id');
    this.selectedMonth = params.get('month') ? parseInt(params.get('month'),10) : (new Date().getMonth() + 1);
    this.selectedYear = params.get('year') ? parseInt(params.get('year'),10) : new Date().getFullYear();
    this.updateBal = params.get('update_bal') ?? 1;
    this.mode = params.get('mode') || '';
    this.isEditMode = this.mode.toLowerCase() === 'edit';

    this.fetchLeaveCard();
  },
  computed:{
allowedMonths(){
  const now = new Date();
  const currentMonth = now.getMonth() + 1;
  const currentYear = now.getFullYear();

  const baselineMonth = this.baselineMonth ? parseInt(this.baselineMonth, 10) : 1;
  const baselineYear = this.baselineYear ? parseInt(this.baselineYear, 10) : this.selectedYear;

  return this.months
    .map((name, i) => ({ name, value: i + 1 }))
    .filter(m => {
      if (this.selectedYear < baselineYear) return false;

      if (this.selectedYear === baselineYear && m.value < baselineMonth) {
        return false;
      }

      // FUTURE MONTH RESTRICTION REMOVED FOR TESTING

      return true;
    });
},
    serviceDaysDisplay(){
      return this.serviceDays === '' || this.serviceDays === null || this.serviceDays === undefined
        ? ''
        : Number(this.serviceDays).toFixed(3);
    }
  },
  methods:{
    fetchLeaveCard(){
      const url = `${CONTROLLER_URL}/leave_card_data.php?emp_id=${this.empId}&month=${this.selectedMonth}&year=${this.selectedYear}&update_bal=${this.updateBal}`;
      fetch(url)
        .then(res => res.json())
        .then(data => {
          if (data.error) {
            alert(data.error);
            return;
          }

          this.emp = data.emp || {};
          this.rows = data.rows || [];
          this.baselineMonth = data.baselineMonth ?? this.selectedMonth;
          this.baselineYear = data.baselineYear ?? this.selectedYear;
          this.serviceDays = data.serviceDays ?? '';
          this.totalLwop = data.totalLwop ?? '';
          this.vlEarned = data.vlEarned ?? '';
          this.slEarned = data.slEarned ?? '';
          this.periodLabel = `${this.months[this.selectedMonth-1]} ${this.selectedYear}`;

          if (this.rows.length > 0) {
            const firstRow = this.rows[0] || {};
            this.forwardVL = firstRow.vl_bal !== undefined && firstRow.vl_bal !== null ? firstRow.vl_bal : '';
            this.forwardSL = firstRow.sl_bal !== undefined && firstRow.sl_bal !== null ? firstRow.sl_bal : '';
          } else {
            this.forwardVL = '';
            this.forwardSL = '';
          }

          if (!this.allowedMonths.some(m => parseInt(m.value, 10) === parseInt(this.selectedMonth, 10))) {
            if (this.allowedMonths.length > 0) {
              this.selectedMonth = this.allowedMonths[0].value;
            }
          }
        })
        .catch(err => console.error("Leave card error:", err));
    },
    saveForwardedBalances(){
      if (!(this.isEditMode && this.isAdminUser)) {
        alert('Unauthorized.');
        return;
      }

      const fd = new FormData();
      fd.append('action', 'save_forwarded');
      fd.append('emp_id', this.empId);
      fd.append('month', this.selectedMonth);
      fd.append('year', this.selectedYear);
      fd.append('vl_forwarded', this.forwardVL === '' ? '0' : this.forwardVL);
      fd.append('sl_forwarded', this.forwardSL === '' ? '0' : this.forwardSL);

      this.savingForwarded = true;

      fetch(window.location.pathname + window.location.search, {
        method:'POST',
        body:fd
      })
      .then(res => res.json())
      .then(data => {
        if (!data.ok) {
          alert(data.message || 'Failed to save forwarded balances.');
          return;
        }
        alert(data.message || 'Forwarded balances saved successfully.');
        this.fetchLeaveCard();
      })
      .catch(err => {
        console.error('Save forwarded balances error:', err);
        alert('Server error while saving forwarded balances.');
      })
      .finally(() => {
        this.savingForwarded = false;
      });
    }
  }
}).mount('#app');
</script>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>
</body>
</html>