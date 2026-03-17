<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();
if (!isset($_SESSION['emp_id'])) {
  header("Location: hris.php");
  exit();
}
$user_type  = $_SESSION['Usertype'] ?? '';
$emp_status = $_SESSION['emp_status'] ?? '';
if ($user_type !== 'Super Admin' && $user_type !== 'Admin') {
  die("Unauthorized.");
}
$backUrl = $_GET['return_to'] ?? ($_GET['back'] ?? '');
if (!$backUrl) {
  $backUrl = $_SERVER['HTTP_REFERER'] ?? 'mratu.php';
}
$pu = @parse_url($backUrl);
if (is_array($pu) && isset($pu['scheme'])) {
  $hostOk = isset($pu['host'], $_SERVER['HTTP_HOST']) && strcasecmp($pu['host'], $_SERVER['HTTP_HOST']) === 0;
  if ($hostOk) {
    $backUrl = ($pu['path'] ?? '') . (isset($pu['query']) ? ('?' . $pu['query']) : '');
  } else {
    $backUrl = 'mratu.php';
  }
}
if (stripos($backUrl, 'javascript:') === 0 || trim($backUrl) === '') {
  $backUrl = 'mratu.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>CPO Details Input</title>
  <link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
  <link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
  <script src="<?= asset('js/jquery.min.js'); ?>"></script>
  <style>
    body { background:#f7f7f7; font-family: Arial, sans-serif; }
    .paper{
      background:#fff;
      padding: 16px;
      border: 1px solid #ddd;
      border-radius: 10px;
      margin: 16px auto;
      max-width: 1100px;
    }
    .title{
      font-weight: 800;
      font-size: 18px;
      text-align:center;
      margin-bottom: 2px;
    }
    .subtitle{
      text-align:center;
      margin-bottom: 14px;
      color:#374151;
    }
    .cardx{
      border: 1px solid #111827;
      border-radius: 10px;
      padding: 12px;
      background: #fff;
    }
    .hint{ font-size: 12px; color:#6b7280; }
    .emp-table td, .emp-table th { vertical-align: middle; }
    .emp-scroll{
      max-height: 320px;
      overflow: auto;
      border: 1px solid #e5e7eb;
      border-radius: 8px;
    }
    .selected-box{
      border: 1px solid #e5e7eb;
      border-radius: 10px;
      padding: 10px;
      background: #f9fafb;
    }
    .selected-box .item{
      display:flex;
      gap:10px;
      align-items:center;
      justify-content:space-between;
      padding: 6px 8px;
      border: 1px solid #e5e7eb;
      border-radius: 10px;
      background:#fff;
      margin-bottom: 6px;
    }
    .selected-box .meta{ line-height: 1.1; }
    .selected-box .meta .nm{ font-weight: 700; font-size: 13px; }
    .selected-box .meta .sm{ font-size: 12px; color:#6b7280; }
  </style>
</head>
<body>
<div class="paper">
  <div class="d-flex align-items-center mb-2">
    <a class="btn btn-secondary btn-sm" href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">Back</a>
    <div class="flex-grow-1"></div>
  </div>
  <div class="title">CPO Details Input</div>
  <div class="subtitle">Select PRO VIII office/department, choose employee(s), then file CPO.</div>
  <div class="row g-3">
    <div class="col-md-6">
      <div class="cardx">
        <h6 class="mb-2 fw-bold">1) Office / Department</h6>
        <div class="mb-2">
          <label class="form-label">Department (Bulk Select)</label>
          <select class="form-select" id="deptSelect">
            <option value="">-- Select Department (optional) --</option>
            <option value="HCDMD">HCDMD</option>
            <option value="ORVP">ORVP</option>
            <option value="MSD">MSD</option>
            <option value="FOD">FOD</option>
            <option value="FOD/LHIOS">FOD/LHIOS</option>
          </select>
          <div class="hint mt-1">
            Selecting a department will automatically load employees and lets you <b>bulk select</b>.
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label">Office (Single Office Mode)</label>
          <select class="form-select" id="officeSelect">
            <option value="">-- Select Office (optional) --</option>
          </select>
          <div class="hint mt-1">
            Use this if you want to select employees from a specific office directly.
          </div>
        </div>
        <hr>
        <h6 class="mb-2 fw-bold">2) CPO Details</h6>
        <div class="mb-2">
          <label class="form-label">CPO No.</label>
          <input type="text" id="cpoNo" class="form-control" maxlength="100" placeholder="e.g. CPO-2026-001" oninput="this.value=this.value.toUpperCase();">
        </div>
        <div class="mb-2">
          <label class="form-label">Travel Date (From / To)</label>
          <div class="d-flex gap-2">
            <input type="date" id="dateFrom" class="form-control">
            <input type="date" id="dateTo" class="form-control">
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label">Remarks</label>
          <textarea id="remarks" class="form-control" rows="3" placeholder="Optional remarks..." oninput="this.value=this.value.toUpperCase();"></textarea>
        </div>
        <button class="btn btn-dark w-100 mt-2" id="btnSubmit">File CPO</button>
      </div>
    </div>
    <div class="col-md-6">
      <div class="cardx">
        <h6 class="mb-2 fw-bold">3) Employees</h6>
        <div class="d-flex gap-2 mb-2">
          <input type="text" class="form-control" id="empSearch" placeholder="Search employee name / ID...">
          <button class="btn btn-outline-secondary" id="btnSelectAll" type="button">Select All</button>
          <button class="btn btn-outline-secondary" id="btnClearAll" type="button">Clear</button>
        </div>
        <div class="emp-scroll">
          <table class="table table-sm table-hover emp-table mb-0">
            <thead class="table-light">
              <tr>
                <th style="width:40px;"></th>
                <th style="width:90px;">ID</th>
                <th>Name</th>
                <th style="width:140px;">Office</th>
              </tr>
            </thead>
            <tbody id="empTbody">
              <tr><td colspan="4" class="text-muted text-center py-3">(Select a department/office to load employees)</td></tr>
            </tbody>
          </table>
        </div>
        <div class="hint mt-2">
          Tip: choose a <b>Department</b> for bulk filing, or an <b>Office</b> for manual selection.
        </div>
        <div class="mt-3">
          <div class="d-flex align-items-center mb-2">
            <h6 class="mb-0 fw-bold">Selected Employees</h6>
            <div class="flex-grow-1"></div>
            <button class="btn btn-sm btn-outline-danger" id="btnClearSelected" type="button" title="Clear selected employees">Clear Selected</button>
          </div>
          <div class="selected-box" id="selectedBox">
            <div class="text-muted text-center py-2" id="selectedEmpty">(No selected employees)</div>
            <div id="selectedList"></div>
          </div>
          <div class="hint mt-1">Selected employees are kept temporarily until you file or clear them.</div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>
<script>
$(function(){
  const CPO_CTRL = "<?= CONTROLLER_URL ?>/" + "cpo_controller.php";
  let employees = [];
  let selected = new Set();
  let selectedMap = new Map();
  const SS_IDS_KEY = "cpo_selected_emp_ids";
  const SS_MAP_KEY = "cpo_selected_emp_map";
  function showAlert(msg){ alert(msg); }
  function persistSelected(){
    try{
      sessionStorage.setItem(SS_IDS_KEY, JSON.stringify(Array.from(selected)));
      sessionStorage.setItem(SS_MAP_KEY, JSON.stringify(Array.from(selectedMap.entries())));
    }catch(e){}
  }
  function restoreSelected(){
    try{
      const ids = JSON.parse(sessionStorage.getItem(SS_IDS_KEY) || "[]");
      const entries = JSON.parse(sessionStorage.getItem(SS_MAP_KEY) || "[]");
      selected = new Set((Array.isArray(ids) ? ids : []).map(x=>parseInt(x,10)).filter(Boolean));
      selectedMap = new Map(Array.isArray(entries) ? entries : []);
    }catch(e){
      selected = new Set();
      selectedMap = new Map();
    }
  }
  function renderSelected(){
    const $list = $("#selectedList");
    const $empty = $("#selectedEmpty");
    $list.empty();
    if(selected.size === 0){
      $empty.show();
      return;
    }
    $empty.hide();
    const items = Array.from(selectedMap.values())
      .filter(v => v && v.emp_id)
      .sort((a,b)=> String(a.name||"").localeCompare(String(b.name||"")));
    items.forEach(e => {
      const id = parseInt(e.emp_id,10);
      $list.append(`
        <div class="item" data-id="${id}">
          <div class="meta">
            <div class="nm">${escapeHtml(e.name || "")}</div>
            <div class="sm">${escapeHtml(e.id_no || "")} • ${escapeHtml(e.office_name || "")}</div>
          </div>
          <button type="button" class="btn btn-sm btn-outline-danger btn-remove-selected" title="Remove">
            <i class="fa fa-times">x</i>
          </button>
        </div>
      `);
    });
  }
  function renderEmployees(list){
    const q = ($("#empSearch").val() || "").trim().toLowerCase();
    const filtered = list.filter(e => {
      if(!q) return true;
      return (String(e.id_no||"").toLowerCase().includes(q) ||
              String(e.name||"").toLowerCase().includes(q) ||
              String(e.office_name||"").toLowerCase().includes(q));
    });
    if(!filtered.length){
      $("#empTbody").html(`<tr><td colspan="4" class="text-muted text-center py-3">(no employees)</td></tr>`);
      return;
    }
    const rows = filtered.map(e => {
      const empId = parseInt(e.emp_id,10);
      const checked = selected.has(empId) ? "checked" : "";
      return `
        <tr>
          <td class="text-center">
            <input type="checkbox" class="emp-check" data-id="${empId}" ${checked}>
          </td>
          <td>${escapeHtml(e.id_no || "")}</td>
          <td>${escapeHtml(e.name || "")}</td>
          <td>${escapeHtml(e.office_name || "")}</td>
        </tr>
      `;
    }).join("");
    $("#empTbody").html(rows);
  }
  function escapeHtml(s){
    s = String(s ?? "");
    return s.replace(/[&<>"']/g, function(m){
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]);
    });
  }
  function loadOffices(){
    $.getJSON(CPO_CTRL + "?action=pro8_offices", function(res){
      if(!res.ok) return showAlert(res.message || "Failed to load offices.");
      const rows = res.data?.rows || [];
      let opt = `<option value="">-- Select Office (optional) --</option>`;
      rows.forEach(o => {
        opt += `<option value="${parseInt(o.office_id,10)}">${escapeHtml(o.office_name)}</option>`;
      });
      $("#officeSelect").html(opt);
    });
  }
  function loadEmployeesByOffice(officeId){
    employees = [];
    $("#empTbody").html(`<tr><td colspan="4" class="text-muted text-center py-3">(loading...)</td></tr>`);
    $.getJSON(CPO_CTRL + "?action=employees_by_office&office_id=" + encodeURIComponent(officeId), function(res){
      if(!res.ok) return showAlert(res.message || "Failed to load employees.");
      employees = res.data?.rows || [];
      renderEmployees(employees);
    });
  }
  function loadEmployeesByDept(dept){
    employees = [];
    $("#empTbody").html(`<tr><td colspan="4" class="text-muted text-center py-3">(loading...)</td></tr>`);

    $.getJSON(CPO_CTRL + "?action=employees_by_department&department=" + encodeURIComponent(dept), function(res){
      if(!res.ok) return showAlert(res.message || "Failed to load employees.");
      employees = res.data?.rows || [];
      renderEmployees(employees);
    });
  }
  restoreSelected();
  renderSelected();
  loadOffices();
  $("#deptSelect").on("change", function(){
    const dept = ($(this).val() || "").trim();
    if(dept){
      $("#officeSelect").val("");
      loadEmployeesByDept(dept);
    } else {
      $("#empTbody").html(`<tr><td colspan="4" class="text-muted text-center py-3">(Select a department/office to load employees)</td></tr>`);
    }
  });
  $("#officeSelect").on("change", function(){
    const officeId = parseInt($(this).val(), 10);
    if(officeId){
      $("#deptSelect").val("");
      loadEmployeesByOffice(officeId);
    } else {
      $("#empTbody").html(`<tr><td colspan="4" class="text-muted text-center py-3">(Select a department/office to load employees)</td></tr>`);
    }
  });
  $("#empSearch").on("input", function(){
    renderEmployees(employees);
  });
  $(document).on("change", ".emp-check", function(){
    const id = parseInt($(this).data("id"), 10);
    if(!id) return;
    if(this.checked){
      selected.add(id);
      const found = employees.find(x => parseInt(x.emp_id,10) === id);
      if(found){
        selectedMap.set(id, { emp_id: id, id_no: found.id_no || "", name: found.name || "", office_name: found.office_name || "" });
      } else if(!selectedMap.has(id)) {
        selectedMap.set(id, { emp_id: id, id_no: "", name: "", office_name: "" });
      }
    } else {
      selected.delete(id);
      selectedMap.delete(id);
    }
    persistSelected();
    renderSelected();
  });
  $("#btnSelectAll").on("click", function(){
    employees.forEach(e => {
      const id = parseInt(e.emp_id,10);
      if(!id) return;
      selected.add(id);
      selectedMap.set(id, { emp_id: id, id_no: e.id_no || "", name: e.name || "", office_name: e.office_name || "" });
    });
    renderEmployees(employees);
    persistSelected();
    renderSelected();
  });
  $("#btnClearAll").on("click", function(){
    employees.forEach(e => {
      const id = parseInt(e.emp_id,10);
      if(!id) return;
      selected.delete(id);
      selectedMap.delete(id);
    });
    renderEmployees(employees);
    persistSelected();
    renderSelected();
  });
  $("#btnClearSelected").on("click", function(){
    if(!confirm("Clear all selected employees?")) return;
    selected.clear();
    selectedMap.clear();
    persistSelected();
    renderSelected();
    renderEmployees(employees);
  });
  $(document).on("click", ".btn-remove-selected", function(){
    const id = parseInt($(this).closest(".item").data("id"), 10);
    if(!id) return;
    selected.delete(id);
    selectedMap.delete(id);
    persistSelected();
    renderSelected();
    renderEmployees(employees);
  });
  $("#btnSubmit").on("click", function(){
    const dept = ($("#deptSelect").val() || "").trim();
    const officeId = parseInt($("#officeSelect").val() || "0", 10);
    const cpoNo = ($("#cpoNo").val() || "").trim();
    const dateFrom = ($("#dateFrom").val() || "").trim();
    const dateTo = ($("#dateTo").val() || "").trim();
    const remarks = ($("#remarks").val() || "").trim();
    if(!cpoNo) return showAlert("CPO No. is required.");
    if(!dateFrom || !dateTo) return showAlert("Travel date FROM and TO are required.");
    if(selected.size === 0) return showAlert("Please select at least 1 employee.");
    $.ajax({
      url: CPO_CTRL + "?action=save",
      method: "POST",
      contentType: "application/json; charset=utf-8",
      dataType: "json",
      data: JSON.stringify({
        office_id: officeId || null,
        department: dept || null,
        cpo_no: cpoNo,
        travel_date_from: dateFrom,
        travel_date_to: dateTo,
        remarks: remarks,
        emp_ids: Array.from(selected)
      }),
      success: function(res){
        if(!res.ok) return showAlert(res.message || "Failed to save CPO.");
        showAlert("CPO filed successfully.");
        $("#cpoNo").val("");
        $("#dateFrom").val("");
        $("#dateTo").val("");
        $("#remarks").val("");
        selected.clear();
        selectedMap.clear();
        persistSelected();
        renderSelected();
        renderEmployees(employees);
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