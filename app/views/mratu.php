<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
if (!$isAjax) {
    include_once includes_path('toast.php');
}
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
if (!isset($_SESSION['emp_id'])) {
    header("Location: hris.php");
    exit();
} elseif (isset($_SESSION['Usertype']) && $_SESSION['Usertype'] === 'User') {
    header("Location: leave.php");
    exit();
} else {
    $emp_id = $_SESSION['emp_id'];
    $uname = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HRIS | MRATU</title>
<link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
<link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/styles.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/Pretty-Footer.css'); ?>">
<style>
    @font-face {
        font-family: 'Poppins';
        src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
        font-weight: 400;
        font-style: normal;
    }
    body {
        background: url('<?= asset('images/sk3.png'); ?>') no-repeat;
        background-size: 100%;
        font-family: 'Poppins', sans-serif;
    }
    .navbar {
        background-color: rgb(56, 56, 56);
        padding: 10px 10px 10px 0px;
        color: white;
        border: none;
        font-size: 18px;
    }
    .containers {
        max-width: 1600px;
        width: 100%;
        padding: 0 1rem;
        box-sizing: border-box;
        margin: 0 auto;
    }
    thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        font-family: 'Poppins', sans-serif;
        font-size: 15px;
        font-weight: 450;
        background-color: #00971e !important;
        color: white !important;
        text-align: center;
    }
    tbody td {
        font-family: 'Poppins', sans-serif;
        font-size: 13px;
    }
    .table {
        width: 100%;
        table-layout: fixed;
        min-width: 900px;
    }
    .table-responsive {
        max-height: 65vh;
        overflow-y: auto;
        overflow-x: auto;
        width: 100%;
    }
    #paginations {
        position: static;
        margin: 0;
        padding-right: 10px;
    }
    .table-responsive nav{
        position: sticky;
        bottom: 0;
        z-index: 5;
        background: rgba(255,255,255,0.95);
        padding: 6px 0;
    }
.btn, .form-control, .form-select, .input-group-text {
        font-family: 'Poppins', sans-serif;
        font-size: 13px;
    }
    .picker-title { font-weight: 700; font-size: 14px; margin-bottom: 10px; }
    .picker-input { width: 100%; border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 12px; font-size: 14px; background: #fff; }
    .picker-card { border: 1px solid #e5e7eb; border-radius: 10px; margin-top: 10px; padding: 12px; background: #fff; }
    .picker-nav { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; color: #6b7280; font-size: 14px; }
    .picker-nav .nav-btn { width: 34px; height: 34px; border-radius: 8px; border: 1px solid #e5e7eb; background: #fff; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
    .picker-nav .nav-btn:hover { background: #f3f4f6; }
    .picker-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .picker-item { text-align: center; padding: 10px 8px; border-radius: 10px; cursor: pointer; user-select: none; font-size: 14px; color: #6b7280; }
    .picker-item:hover { background: #f3f4f6; color: #111827; }
    .picker-item.active { color: #10b981; font-weight: 700; background: #ecfdf5; }
    .picker-item.disabled { opacity: 0.45; pointer-events: none; }
    .picker-grid-years { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
</style>
</head>
<body>
<div class="d-flex">
    <?php include_once includes_path('sidebar.php'); ?>
<div class="flex-grow-1">
<nav class="navbar navbar-expand-lg">
  <div class="container-fluid ms-5">
    <div class="brand">
        <b style="font-family: 'Poppins', sans-serif; color:white;">MRATU</b>
    </div>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <div class="ms-auto me-5">
        <?php if ($user_type === 'Admin' || $user_type === 'Super Admin'): ?>
            <a href="home.php"><i class="fas fa-backward" style="color: white;"></i></a>
        <?php else: ?>
            <a href="<?= url('app/controllers/logout.php'); ?>" onclick="return confirm('Proceed to log out?');">
                <i class="fas fa-sign-out-alt" style="color: white;"></i>
            </a>
        <?php endif; ?>
        </div>
    </div>
  </div>
</nav>
<div class="container containers">
    <div class="row">
        <div class="col-md-12 text-center mb-3">
            <br><br>
            <h5 style="font-weight: bold;">MRATU</h5>
            <hr style="width: 50%; border: 1px solid #000; margin: auto;">
        </div>
    </div>
    <div class="card-body">
        <div class="d-flex align-items-center mb-2 mt-1 ms-3 me-3">
            <div class="me-1 d-flex align-items-center">
                <button class="btn btn-success me-1" id="btn-search"><i class="fa fa-search"></i></button>
                <input type="text" class="form-control d-inline" id="search" placeholder="Enter Employee Name or any credentials" style="width: 400px;">
            </div>
            <div class="me-2">
                <select class="form-select" id="emp_status" style="width:auto;">
                    <option value="">All Status</option>
                    <option value="REGULAR">REGULAR</option>
                    <option value="CASUAL">CASUAL</option>
                    <option value="JOC">JOC</option>
                </select>
            </div>
<button class="btn btn-warning" id="btn-generate-overall">
                Generate
            </button>
            <div class="ms-auto d-flex gap-2">
                <a href="leave_credits.php" class="btn btn-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-borderless table-striped table-hover align-middle">
                <thead class="align-middle">
                    <tr>
                        <th style="width:5%;">ID</th>
                        <th style="width:20%;">Name</th>
                        <th style="width:20%;">Position</th>
                        <th style="width:15%;">Office</th>
                        <th style="width:10%;">Employment Status</th>
                        <th style="width:10%;">Status</th>
                        <th style="width:5%;">Action</th>
                    </tr>
                </thead>
                <tbody id="mratu-emp-body"></tbody>
            </table>
            <nav style="text-align:center;">
                <ul id="paginations" class="pagination pagination-sm justify-content-end"></ul>
            </nav>
        </div>
    </div>
</div>
<div class="modal fade" id="myModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
    <div class="modal-content">
      <div class="modal-header" style="background:green;color:white;">
        <h5 class="modal-title" id="picker-modal-title">Select Month</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="step-month">
          <div class="picker-title">Select Month</div>
          <input class="picker-input" id="monthDisplay" type="text" readonly value="">
          <div class="picker-card">
            <div class="picker-grid" id="monthGrid"></div>
          </div>
          <div class="mt-2 text-muted small">
            After choosing a month, you will select the year.
          </div>
        </div>
        <div id="step-year" style="display:none;">
          <div class="picker-title">Select Year</div>
          <input class="picker-input" id="yearDisplay" type="text" readonly value="">
          <div class="picker-card">
            <div class="picker-nav">
              <button class="nav-btn" id="yearPrev" type="button" aria-label="Previous">
                <span style="font-size:18px;">&#8249;</span>
              </button>
              <div id="yearRangeLabel" style="font-weight:600;"></div>
              <button class="nav-btn" id="yearNext" type="button" aria-label="Next">
                <span style="font-size:18px;">&#8250;</span>
              </button>
            </div>
            <div class="picker-grid-years" id="yearGrid"></div>
          </div>
          <div class="mt-2 text-muted small">
            Pick a year to open the MRATU page.
          </div>
        </div>
      </div>
      <div class="modal-footer" style="background:green;color:white;">
        <button class="btn btn-light" id="btn-back-step" type="button" style="display:none;">Back</button>
        <button class="btn btn-light" data-bs-dismiss="modal" type="button">Cancel</button>
        <button class="btn btn-primary" id="btn-open-form" type="button" disabled>Continue</button>
      </div>
    </div>
  </div>
</div>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>
$(document).ready(function(){
    const MRATU_CTRL = CONTROLLER_URL + "/mratu_controller.php";
    let currentPage = 1;
    let selectedEmp = null;
    let selectedMonth = null;
    let selectedYear  = null;
    let yearBaseStart = null;
    let pickerMode = "single";
    function showError(msg){ alert(msg); }
    function renderRows(rows){
        const $tb = $("#mratu-emp-body");
        $tb.empty();
        if(!rows || rows.length === 0){
            $tb.append(`<tr><td colspan="7" class="text-center text-muted">No employees found</td></tr>`);
            return;
        }
        rows.forEach(r=>{
            const safeJson = JSON.stringify(r)
                .replaceAll("&", "&amp;")
                .replaceAll("<", "&lt;")
                .replaceAll(">", "&gt;")
                .replaceAll("'", "&#39;")
                .replaceAll('"', "&quot;");
            $tb.append(`
              <tr class="emp-row" data-emp='${safeJson}'>
                <td>${r.id_no}</td>
                <td>${r.name}</td>
                <td>${r.position}</td>
                <td>${r.office_name || ""}</td>
                <td><b>${r.emp_status}</b></td>
                <td>${r.status || ""}</td>
                <td class="text-center">
                  <button type="button" class="btn btn-success btn-sm btn-view" title="View MRATU">
                    <i class="bi bi-eye"></i>
                  </button>
                </td>
              </tr>
            `);
        });
    }
    function renderPagination(totalPages){
        const $p = $("#paginations");
        $p.empty();
        totalPages = parseInt(totalPages || 1, 10);
        if(!totalPages || totalPages < 2){
            return;
        }
        const prevDisabled = (currentPage <= 1) ? "disabled" : "";
        const nextDisabled = (currentPage >= totalPages) ? "disabled" : "";
        $p.append(`<li class="page-item ${prevDisabled}"><a class="page-link" href="#" data-page="${currentPage-1}">Prev</a></li>`);
        let start = Math.max(1, currentPage - 2);
        let end = Math.min(totalPages, currentPage + 2);
        if(currentPage <= 3){ end = Math.min(totalPages, 5); }
        if(currentPage >= totalPages - 2){ start = Math.max(1, totalPages - 4); }
        if(start > 1){
            $p.append(`<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>`);
            if(start > 2){
                $p.append(`<li class="page-item disabled"><span class="page-link">...</span></li>`);
            }
        }
        for(let i=start; i<=end; i++){
            const active = (i === currentPage) ? "active" : "";
            $p.append(`<li class="page-item ${active}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`);
        }
        if(end < totalPages){
            if(end < totalPages - 1){
                $p.append(`<li class="page-item disabled"><span class="page-link">...</span></li>`);
            }
            $p.append(`<li class="page-item"><a class="page-link" href="#" data-page="${totalPages}">${totalPages}</a></li>`);
        }
        $p.append(`<li class="page-item ${nextDisabled}"><a class="page-link" href="#" data-page="${currentPage+1}">Next</a></li>`);
    }
    function loadEmployees(page=1){
        currentPage = page;
        const search = $("#search").val().trim();
        const emp_status = $("#emp_status").val();
        $.getJSON(MRATU_CTRL, {
            action: "employees",
            page: currentPage,
            limit: 50,
            search: search,
            emp_status: emp_status
        }, function(res){
            if(!res.ok) return showError(res.message);
            renderRows(res.data.rows);
            renderPagination(res.data.totalPages);
        }).fail(function(){
            showError("Server error. Check console (F12).");
        });
    }
    loadEmployees(1);
    $("#search").on("input", function(){ loadEmployees(1); });
    $("#emp_status").on("change", function(){ loadEmployees(1); });
    $(document).on("click", "#paginations a.page-link", function(e){
        e.preventDefault();
        const p = parseInt($(this).data("page"), 10);
        if(!p || p < 1) return;
        loadEmployees(p);
    });
    $(document).on("click", ".emp-row", function(){
        $(".emp-row").removeClass("table-active");
        $(this).addClass("table-active");
        const raw = $(this).attr("data-emp");
        try{
            selectedEmp = JSON.parse(raw.replaceAll("&quot;", '"'));
        }catch(e){
            selectedEmp = JSON.parse(raw);
        }
        $("#btn-generate").prop("disabled", false);
    });
    $(document).on("click", ".btn-view", function(e){
        e.preventDefault();
        e.stopPropagation();
        const $tr = $(this).closest("tr.emp-row");
        if(!$tr.length) return;
        const raw = $tr.attr("data-emp");
        try{
            selectedEmp = JSON.parse(raw.replaceAll("&quot;", '"'));
        }catch(err){
            try { selectedEmp = JSON.parse(raw); } catch(e2){ selectedEmp = null; }
        }
        if(!selectedEmp) return showError("Unable to read selected employee.");
        if(String(selectedEmp.emp_status).toUpperCase() === "JOC"){
            return showError("MRATU is not applicable for JOC employees.");
        }
        pickerMode = "single";
        resetPicker();
        renderMonthGrid();
        yearBaseStart = null;
        const modal = new bootstrap.Modal(document.getElementById('myModal'));
        modal.show();
    });
    const monthNames = ["January","February","March","April","May","June","July","August","September","October","November","December"];
    function resetPicker(){
        selectedMonth = null;
        selectedYear = null;
        $("#monthDisplay").val("");
        $("#yearDisplay").val("");
        $("#btn-open-form").prop("disabled", true);
        $("#picker-modal-title").text("Select Month");
        $("#step-month").show();
        $("#step-year").hide();
        $("#btn-back-step").hide();
    }
    function renderMonthGrid(){
        const $grid = $("#monthGrid");
        $grid.empty();
        for(let i=0;i<12;i++){
            const m = i + 1;
            const isActive = (selectedMonth === m) ? "active" : "";
            $grid.append(`<div class="picker-item ${isActive}" data-month="${m}">${monthNames[i]}</div>`);
        }
    }
    function goToYearStep(){
        $("#picker-modal-title").text("Select Year");
        $("#step-month").hide();
        $("#step-year").show();
        $("#btn-back-step").show();
        const nowY = new Date().getFullYear();
        if(!yearBaseStart){
            yearBaseStart = nowY - 1;
        }
        renderYearGrid();
    }
    function renderYearGrid(){
        const $grid = $("#yearGrid");
        $grid.empty();
        const start = yearBaseStart;
        const end = yearBaseStart + 11;
        $("#yearRangeLabel").text(start + " - " + end);

        for(let y = start; y <= end; y++){
            const isActive = (selectedYear === y) ? "active" : "";
            $grid.append(`<div class="picker-item ${isActive}" data-year="${y}">${y}</div>`);
        }
    }
    $(document).on("click", "#monthGrid .picker-item", function(){
        selectedMonth = parseInt($(this).data("month"), 10);
        $("#monthGrid .picker-item").removeClass("active");
        $(this).addClass("active");
        $("#monthDisplay").val(monthNames[selectedMonth - 1]);
        goToYearStep();
    });
    $("#btn-back-step").on("click", function(){
        $("#picker-modal-title").text("Select Month");
        $("#step-year").hide();
        $("#step-month").show();
        $("#btn-back-step").hide();
        renderMonthGrid();
        selectedYear = null;
        $("#yearDisplay").val("");
        $("#btn-open-form").prop("disabled", true);
    });
    $("#yearPrev").on("click", function(){
        yearBaseStart = (yearBaseStart ?? (new Date().getFullYear()-1)) - 12;
        renderYearGrid();
    });
    $("#yearNext").on("click", function(){
        yearBaseStart = (yearBaseStart ?? (new Date().getFullYear()-1)) + 12;
        renderYearGrid();
    });
    $(document).on("click", "#yearGrid .picker-item", function(){
        selectedYear = parseInt($(this).data("year"), 10);
        $("#yearGrid .picker-item").removeClass("active");
        $(this).addClass("active");
        $("#yearDisplay").val(String(selectedYear));
        if(selectedMonth && selectedYear){
            $("#btn-open-form").prop("disabled", false);
        }
    });
    $("#btn-generate").on("click", function(){
        if(!selectedEmp) return showError("Please select an employee first.");
        if(String(selectedEmp.emp_status).toUpperCase() === "JOC"){
            return showError("MRATU is not applicable for JOC employees.");
        }
        pickerMode = "single";
        resetPicker();
        renderMonthGrid();
        yearBaseStart = null;
        const modal = new bootstrap.Modal(document.getElementById('myModal'));
        modal.show();
    });
    $("#btn-generate-overall").on("click", function(){
        const status = ($("#emp_status").val() || "").trim();
        if(status && String(status).toUpperCase() === "JOC"){
            return showError("MRATU is not applicable for JOC employees.");
        }
        pickerMode = "overall";
        resetPicker();
        renderMonthGrid();
        yearBaseStart = null;
        const modal = new bootstrap.Modal(document.getElementById('myModal'));
        modal.show();
    });
    $("#btn-open-form").on("click", function(){
        if(!selectedMonth || selectedMonth < 1 || selectedMonth > 12) return showError("Please select a valid month.");
        if(!selectedYear || selectedYear < 1900) return showError("Please select a valid year.");
        if(pickerMode === "single"){
            if(!selectedEmp) return showError("Please select an employee first.");
            window.location.href = "mratu_form.php?emp_id=" + encodeURIComponent(selectedEmp.emp_id)
                + "&month=" + encodeURIComponent(selectedMonth)
                + "&year=" + encodeURIComponent(selectedYear);
            return;
        }
        const status = ($("#emp_status").val() || "").trim();
        window.location.href = "mratu_overall.php?emp_status=" + encodeURIComponent(status)
            + "&month=" + encodeURIComponent(selectedMonth)
            + "&year=" + encodeURIComponent(selectedYear);
    });
});
</script>
</body>
</html>