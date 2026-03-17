<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();
if (!isset($_SESSION['emp_id'])) {
  header("Location: hris.php");
  exit();
}
$empId = (int)($_GET['emp_id'] ?? 0);
$month = (int)($_GET['month'] ?? 0);
$year  = (int)($_GET['year'] ?? 0);
if ($empId <= 0 || $month < 1 || $month > 12 || $year <= 0) {
  die("Invalid parameters.");
}
$monthName = date('F', mktime(0,0,0,$month,1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>MRATU Form</title>
  <link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
  <link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
  <script src="<?= asset('js/jquery.min.js'); ?>"></script>
  <style>
    body { background:#e5e7eb; }
    .paper {
      margin: 18px auto;
      background:#fff;
      border:1px solid #cbd5e1;
      border-radius:10px;
      padding:16px;
      box-shadow:0 6px 18px rgba(0,0,0,.06);
      max-width:1280px;
      width:calc(100% - 24px);
    }
    .btnbar { display:flex; gap:8px; margin-bottom:12px; align-items:center; }
    .btnbar .spacer { flex:1; }
    .title   { text-align:center; font-weight:700; font-size:16px; margin-bottom:2px; }
    .subtitle{ text-align:center; margin-bottom:10px; color:#374151; }

    .table-wrap { width:100%; overflow-x:auto; }
    table.formtbl { width:100%; border-collapse:collapse; table-layout:fixed; font-size:12px; min-width:1080px; }
    table.formtbl th, table.formtbl td { border:1px solid #333; padding:6px; vertical-align:top; }
    table.formtbl th { text-align:center; font-weight:700; white-space:nowrap; }
    .small   { font-size:11px; color:#374151; }
    .input-sm{ font-size:12px; padding:4px 6px; }
    .w-60    { width:60px; }
    .center  { text-align:center; }
    .cpo-group .input-group-text { font-size:12px; padding:4px 8px; }

    /* Filed-CPO info badge (read-only label showing source CPO dates) */
    .cpo-source-badge {
      display:inline-flex; align-items:center; gap:5px;
      background:#dbeafe; border:1px solid #93c5fd; border-radius:4px;
      padding:2px 8px; font-size:10px; color:#1e40af;
      margin-bottom:5px;
    }
    .cpo-source-badge .badge-no  { font-weight:700; font-size:11px; }
    .cpo-source-badge .badge-rng { color:#3b82f6; }
    .cpo-source-badge .badge-src { color:#6b7280; }
    /* Highlight rows that have a master-CPO filing */
    tr.has-cpo-filing > td             { background:#f0f9ff; }
    tr.has-cpo-filing > td:first-child { font-weight:700; color:#1e40af; }

    /* ── Custom Alert Modal (copied from file_leave.php) ── */
    #custom-alert {
      display: none;
      position: fixed;
      z-index: 9999;
      top: 0; left: 0;
      width: 100vw; height: 100vh;
      background-color: rgba(0,0,0,0.4);
      align-items: center;
      justify-content: center;
    }
    #custom-alert.show {
      display: flex;
    }
    #custom-alert .alert-box {
      background: white;
      padding: 20px 30px;
      border-radius: 10px;
      max-width: 400px;
      width: 100%;
      text-align: center;
      box-shadow: 0 0 15px rgba(0,0,0,0.2);
    }
    #alert-icon    { font-size: 40px; margin-bottom: 10px; }
    #alert-message { font-size: 18px; margin-bottom: 20px; }
    #confirm-btn {
      background-color: #28a745;
      border: none; padding: 8px 16px;
      color: white; border-radius: 5px;
      margin-right: 10px; cursor: pointer;
    }
    #cancel-btn {
      background-color: #6c757d;
      border: none; padding: 8px 16px;
      color: white; border-radius: 5px;
      cursor: pointer;
    }
  </style>
</head>
<body>

<!-- Custom Alert Container (same design as file_leave.php) -->
<div id="custom-alert">
  <div class="alert-box">
    <div id="alert-icon"></div>
    <div id="alert-message"></div>
    <button id="confirm-btn">OK</button>
    <button id="cancel-btn" style="display:none;">Cancel</button>
  </div>
</div>

<div class="paper">
  <div class="btnbar">
    <a class="btn btn-secondary btn-sm" href="mratu.php">Back</a>
    <button class="btn btn-dark btn-sm" id="btn-save" type="button">Save</button>
    <div class="spacer"></div>
    <div class="text-muted small"><?= htmlspecialchars($monthName . " " . $year) ?></div>
  </div>

  <div class="title">MRATU ENTRY FORM</div>
  <div class="subtitle">Tardiness / Undertime / CPO (Per Day) / Remarks</div>

  <div id="empBox" class="mb-2"></div>

  <div class="table-wrap">
    <table class="formtbl" id="tbl">
      <thead>
        <tr>
          <th style="width:60px;">Day</th>
          <th style="width:150px;">TARDY<br><span class="small">HRS / MINS</span></th>
          <th style="width:200px;">REMARKS<br><span class="small">(TARDY)</span></th>
          <th style="width:150px;">UNDERTIME<br><span class="small">HRS / MINS</span></th>
          <th style="width:200px;">REMARKS<br><span class="small">(UNDERTIME)</span></th>
          <th style="width:220px;">CPO<br><span class="small">Year + No.</span></th>
          <th style="width:200px;">REMARKS<br><span class="small">(CPO)</span></th>
        </tr>
      </thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>

  <div class="mt-3" style="display:none;" id="monthlyRemarksBox">
    <label class="form-label fw-bold">Monthly Remarks</label>
    <textarea id="remarks" class="form-control" rows="3" placeholder="Remarks..."></textarea>
  </div>
</div>

<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>
<script>
$(function(){
  const MRATU_CTRL = "<?= CONTROLLER_URL ?>/mratu_controller.php";
  const EMP_ID = <?= (int)$empId ?>;
  const MONTH  = <?= (int)$month ?>;
  const YEAR   = <?= (int)$year ?>;

  // lines keyed by day number. Each entry is the raw object from action=info.
  // Lines from mratu_lines have the usual fields.
  // Lines pre-filled from cpo_headers also carry master_cpo[] array.
  let lines = {};

  /* ── Custom Alert (replaces native alert/confirm — same design as file_leave.php) ── */
  function showAlert(msg, icon) {
    icon = icon || '&#8505;'; // info circle default
    $('#alert-icon').html(icon);
    $('#alert-message').text(msg);
    $('#confirm-btn').text('OK');
    $('#cancel-btn').hide();
    $('#custom-alert').addClass('show');
    return new Promise(function(resolve) {
      $('#confirm-btn').off('click').on('click', function(){
        $('#custom-alert').removeClass('show');
        resolve(true);
      });
    });
  }

  function showConfirm(msg, icon) {
    icon = icon || '&#9888;'; // warning triangle default
    $('#alert-icon').html(icon);
    $('#alert-message').text(msg);
    $('#confirm-btn').text('Yes');
    $('#cancel-btn').text('Cancel').show();
    $('#custom-alert').addClass('show');
    return new Promise(function(resolve) {
      $('#confirm-btn').off('click').on('click', function(){
        $('#custom-alert').removeClass('show');
        resolve(true);
      });
      $('#cancel-btn').off('click').on('click', function(){
        $('#custom-alert').removeClass('show');
        resolve(false);
      });
    });
  }

  /* ── helpers ─────────────────────────────────────────────────────── */
  function escapeHtml(s){
    return String(s ?? "").replace(/[&<>"']/g, m =>
      ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
  }

  // Parse "CPO-YYYY-NNNN", "YYYY-NNNN", or bare number → { year, num }
  function parseCpo(raw){
    raw = String(raw||"").toUpperCase().trim();
    if(!raw) return {year:"", num:""};
    let m;
    if((m = raw.match(/^CPO-(\d{4})-(\d{1,6})/))) return {year:m[1], num:m[2]};
    if((m = raw.match(/^(\d{4})-(\d{1,6})$/)))     return {year:m[1], num:m[2]};
    if(/^\d{1,6}$/.test(raw))                       return {year:"",   num:raw};
    return {year:"", num:""};
  }

  // Format Y-m-d → m/d/Y for display
  function fmtDate(ymd){
    if(!ymd || ymd==='0000-00-00') return '';
    const p = String(ymd).split('-');
    return p.length===3 ? `${+p[1]}/${+p[2]}/${p[0]}` : ymd;
  }

  /* Build the blue info badge(s) shown above the CPO inputs for days
     that have a CPO filed via cpo_form.php (master_cpo array). */
  function buildSourceBadges(masterArr){
    if(!masterArr || !masterArr.length) return '';
    return masterArr.map(c => {
      const df = fmtDate(c.travel_date_from);
      const dt = fmtDate(c.travel_date_to);
      const rng = (df && dt && df!==dt) ? `${df} – ${dt}` : (df||dt);
      return `<div class="cpo-source-badge">
        <span class="badge-no">${escapeHtml(c.cpo_no)}</span>
        ${rng ? `<span class="badge-rng">(${escapeHtml(rng)})</span>` : ''}
        <span class="badge-src">filed via CPO form</span>
      </div>`;
    }).join('');
  }

  /* ── row builder ──────────────────────────────────────────────────── */
  function makeRow(day){
    const ln = lines[day] || {};

    const tardyH = parseInt(ln.tardy_h      || 0, 10) || 0;
    const tardyM = parseInt(ln.tardy_m      || 0, 10) || 0;
    const underH = parseInt(ln.undertime_h  || 0, 10) || 0;
    const underM = parseInt(ln.undertime_m  || 0, 10) || 0;
    const rt = String(ln.remarks_tardy     || "");
    const ru = String(ln.remarks_undertime || "");
    const rc = String(ln.remarks_cpo       || "");

    // cpo_no: use whatever was merged into this line (mratu_lines takes
    // priority; cpo_headers value fills in when mratu_lines has nothing).
    const cpoFull = String(ln.cpo_no || ln.cpo || "");
    const cpo     = parseCpo(cpoFull);

    // master_cpo: CPO records from cpo_form.php filings (info badges)
    const masterArr  = ln.master_cpo || [];
    const hasFiling  = masterArr.length > 0;
    const badges     = buildSourceBadges(masterArr);

    // Store the master cpo_id in a data attribute so we can pass it
    // back on save — this tells the server WHICH cpo_headers row to
    // update rather than creating a new one.
    const masterCpoId = ln.cpo_id ? parseInt(ln.cpo_id, 10) : 0;

    return `
      <tr data-day="${day}" data-master-cpo-id="${masterCpoId}"${hasFiling ? ' class="has-cpo-filing"' : ''}>
        <td class="center">${day}</td>

        <td class="center">
          <div class="d-flex justify-content-center gap-2">
            <input type="number" class="form-control input-sm w-60 in-tardy-h" min="0" value="${tardyH}">
            <input type="number" class="form-control input-sm w-60 in-tardy-m" min="0" value="${tardyM}">
          </div>
        </td>
        <td>
          <input type="text" class="form-control input-sm in-rem-tardy"
            value="${escapeHtml(rt)}" placeholder="Remarks..."
            oninput="this.value=this.value.toUpperCase();">
        </td>

        <td class="center">
          <div class="d-flex justify-content-center gap-2">
            <input type="number" class="form-control input-sm w-60 in-under-h" min="0" value="${underH}">
            <input type="number" class="form-control input-sm w-60 in-under-m" min="0" value="${underM}">
          </div>
        </td>
        <td>
          <input type="text" class="form-control input-sm in-rem-under"
            value="${escapeHtml(ru)}" placeholder="Remarks..."
            oninput="this.value=this.value.toUpperCase();">
        </td>

        <td>
          ${badges}
          <div class="input-group input-group-sm cpo-group">
            <span class="input-group-text">CPO-</span>
            <input type="text" class="form-control input-sm in-cpo-year"
              value="${escapeHtml(cpo.year)}" inputmode="numeric"
              placeholder="YYYY" maxlength="4" style="max-width:70px;">
            <span class="input-group-text">-</span>
            <input type="text" class="form-control input-sm in-cpo-num"
              value="${escapeHtml(cpo.num)}" inputmode="numeric"
              placeholder="0000" maxlength="6">
          </div>
        </td>
        <td>
          <input type="text" class="form-control input-sm in-rem-cpo"
            value="${escapeHtml(rc)}" placeholder="Remarks..."
            oninput="this.value=this.value.toUpperCase();">
        </td>
      </tr>`;
  }

  /* ── load ─────────────────────────────────────────────────────────── */
  function loadInfo(){
    $.getJSON(MRATU_CTRL, {action:"info", emp_id:EMP_ID, month:MONTH, year:YEAR}, function(res){
      if(!res || !res.ok) return showAlert(res?.message || "Failed to load.", '&#10060;');
      const emp = res.data?.employee || {};
      lines = res.data?.lines || {};

      $("#empBox").html(`
        <div class="border rounded p-2 bg-light">
          <div><b>${escapeHtml(emp.name||"")}</b></div>
          <div class="small">
            ${escapeHtml(emp.id_no||"")} &bull;
            ${escapeHtml(emp.office_name||"")} &bull;
            ${escapeHtml(emp.position||"")}
          </div>
        </div>`);

      let html = "";
      for(let d=1; d<=31; d++) html += makeRow(d);
      $("#tbody").html(html);

    }).fail(function(xhr){
      showAlert("Server error while loading.", '&#10060;');
    });
  }

  /* ── collect ──────────────────────────────────────────────────────── */
  function collectLines(){
    const out = {};
    $("#tbody tr[data-day]").each(function(){
      const day          = parseInt($(this).data("day"), 10);
      const masterCpoId  = parseInt($(this).data("master-cpo-id")||"0", 10) || 0;
      if(!day) return;

      const tardyH = parseInt($(this).find(".in-tardy-h").val()||"0", 10)||0;
      const tardyM = parseInt($(this).find(".in-tardy-m").val()||"0", 10)||0;
      const underH = parseInt($(this).find(".in-under-h").val()||"0", 10)||0;
      const underM = parseInt($(this).find(".in-under-m").val()||"0", 10)||0;
      const remT   = $(this).find(".in-rem-tardy").val().trim();
      const remU   = $(this).find(".in-rem-under").val().trim();
      const remC   = $(this).find(".in-rem-cpo").val().trim();

      let cpoYear = $(this).find(".in-cpo-year").val().trim().replace(/\D/g,"").slice(0,4);
      let cpoNum  = $(this).find(".in-cpo-num").val().trim().replace(/\D/g,"").slice(0,6);
      if(cpoYear && cpoNum) cpoNum = cpoNum.padStart(4,'0');
      const cpoRaw = (cpoYear && cpoNum) ? (cpoYear+"-"+cpoNum) : "";

      out[day] = {
        tardy_h:      isNaN(tardyH) ? 0 : tardyH,
        tardy_m:      isNaN(tardyM) ? 0 : tardyM,
        undertime_h:  isNaN(underH) ? 0 : underH,
        undertime_m:  isNaN(underM) ? 0 : underM,
        cpo_no:       cpoRaw,
        // Pass the master cpo_id so the server knows which cpo_headers
        // row this edit belongs to — prevents creating duplicate headers
        master_cpo_id: masterCpoId,
        remarks_tardy:     remT,
        remarks_undertime: remU,
        remarks_cpo:       remC,
      };
    });
    return out;
  }

  /* ── save ─────────────────────────────────────────────────────────── */
  $("#btn-save").on("click", function(){
    $.ajax({
      url: MRATU_CTRL + "?action=save",
      method: "POST",
      contentType: "application/json; charset=utf-8",
      dataType: "json",
      data: JSON.stringify({
        emp_id: EMP_ID, month: MONTH, year: YEAR,
        remarks: "",
        lines: collectLines()
      }),
      success: function(res){
        if(!res || !res.ok) return showAlert(res?.message || "Save failed.", '&#10060;');
        showAlert("Saved successfully.", '&#9989;');
        loadInfo();
      },
      error: function(xhr){
        showAlert("Server error (500). Please try again.", '&#10060;');
      }
    });
  });

  loadInfo();
});
</script>
</body>
</html>