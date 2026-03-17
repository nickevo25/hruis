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
}
$user_type = $_SESSION['Usertype'] ?? '';
$month  = (int)($_GET['month'] ?? (int)date('n'));
$year   = (int)($_GET['year']  ?? (int)date('Y'));
$search = trim((string)($_GET['search'] ?? ''));
$page   = (int)($_GET['page'] ?? 1);
$action = trim((string)($_GET['action'] ?? ''));
$limit = (int)($_GET['limit'] ?? 20);
if ($limit < 1) $limit = 20;
if ($limit > 200) $limit = 200;
if ($page < 1) $page = 1;
if ($month < 1 || $month > 12) $month = (int)date('n');
if ($year < 2000 || $year > 2100) $year = (int)date('Y');
$offset = ($page - 1) * $limit;
$where = " WHERE 1=1 ";
$params = [];
$types = "";
if ($search !== '') {
    $where .= " AND (om.id_no LIKE ? OR om.first_name LIKE ? OR om.last_name LIKE ? OR om.Position LIKE ?) ";
    $like = "%{$search}%";
    $types .= "ssss";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sqlCount = "
    SELECT COUNT(*) AS cnt
    FROM ob_masterlist om
    LEFT JOIN leave_credits lc ON lc.emp_id = om.id
    $where
";
$stC = $conn->prepare($sqlCount);
if ($types !== '') $stC->bind_param($types, ...$params);
$stC->execute();
$cntRow = $stC->get_result()->fetch_assoc();
$total = (int)($cntRow['cnt'] ?? 0);
$totalPages = (int)ceil(max(1, $total) / $limit);

if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;
$sql = "
    SELECT
        om.id AS emp_id,
        om.id_no,
        CONCAT(om.last_name, ', ', om.first_name, ' ', IFNULL(om.middle_name,''), ' ', IFNULL(om.suffix,'')) AS name,
        om.Position AS position,
        IFNULL(o.office_name,'') AS office_name,
        IFNULL(lc.vacation_leave, 0) AS vacation_leave,
        IFNULL(lc.sick_leave, 0) AS sick_leave
    FROM ob_masterlist om
    LEFT JOIN offices o ON o.office_id = om.office_id
    LEFT JOIN leave_credits lc ON lc.emp_id = om.id
    $where
    ORDER BY om.last_name ASC, om.first_name ASC
    LIMIT $limit OFFSET $offset
";
$st = $conn->prepare($sql);
if ($types !== '') $st->bind_param($types, ...$params);
$st->execute();
$rs = $st->get_result();
$rows = [];
while ($r = $rs->fetch_assoc()) $rows[] = $r;
$monthName = date('F', mktime(0,0,0,$month,1));
function h($s){
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
if ($isAjax && $action === 'employees') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'data' => [
            'rows' => $rows,
            'total' => $total,
            'totalPages' => $totalPages,
            'page' => $page,
            'limit' => $limit,
        ]
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HRIS | Employee Leave Card</title>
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
    .brand { color: white; padding: 10px; }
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
</style>
</head>
<body>
<div class="d-flex">
  <?php include_once includes_path('sidebar.php'); ?>
  <div class="flex-grow-1">
    <nav class="navbar navbar-expand-lg">
      <div class="container-fluid ms-5">
        <div class="brand"><b style="font-family:'Poppins',sans-serif;color:white;">Employee Leave Card</b></div>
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
            <h5 style="font-weight: bold;">Employee Leave Card</h5>
            <hr style="width: 50%; border: 1px solid #000; margin: auto;">
        </div>
      </div>
      <div class="card-body">
        <div class="d-flex align-items-center mb-2 mt-1 ms-3 me-3 flex-wrap gap-2">
          <div class="me-1 d-flex align-items-center">
            <button class="btn btn-success me-1" id="btn-search" type="button" title="Search">
              <i class="fa fa-search"></i>
            </button>
            <input
              type="text"
              class="form-control d-inline"
              id="search"
              value="<?= h($search) ?>"
              placeholder="Enter Employee Name or any credentials"
              style="width: 400px;"
            >
          </div>
          <div class="ms-auto d-flex gap-2">
            <a href="leave_credits.php" class="btn btn-secondary btn-sm">Back</a>
            <a href="mratu.php" class="btn btn-success btn-sm">MRATU</a>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-borderless table-striped table-hover align-middle">
            <thead class="align-middle">
              <tr>
                <th style="width:6%;">ID</th>
                <th style="width:22%;">Name</th>
                <th style="width:18%;">Office</th>
                <th style="width:18%;">Position</th>
                <th style="width:8%;">VL</th>
                <th style="width:8%;">SL</th>
                <th style="width:10%;"></th>
              </tr>
            </thead>
            <tbody id="leave-emp-body">
            </tbody>
          </table>
          <nav style="text-align:center;">
            <ul id="paginations" class="pagination pagination-sm justify-content-end"></ul>
          </nav>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script>
$(function(){
  const PAGE_URL = "leave_card_list.php";
  let currentPage = 1;
  function showError(msg){ alert(msg); }
  function renderRows(rows){
    const $tb = $("#leave-emp-body");
    $tb.empty();
    if(!rows || rows.length === 0){
      $tb.append(`<tr><td colspan="7" class="text-center text-muted">No employees found.</td></tr>`);
      return;
    }
    const now = new Date();
    const m = now.getMonth() + 1;
    const y = now.getFullYear();
    rows.forEach(r => {
      const vl = parseFloat(r.vacation_leave || 0);
      const sl = parseFloat(r.sick_leave || 0);
      const link = `leave_card.php?emp_id=${encodeURIComponent(r.emp_id)}&month=${m}&year=${y}&update_bal=1`;
      $tb.append(`
        <tr>
          <td>${escapeHtml(r.id_no || "")}</td>
          <td>${escapeHtml(r.name || "")}</td>
          <td>${escapeHtml(r.office_name || "")}</td>
          <td>${escapeHtml(r.position || "")}</td>
          <td>${Number.isFinite(vl) ? vl.toFixed(3) : "0.000"}</td>
          <td>${Number.isFinite(sl) ? sl.toFixed(3) : "0.000"}</td>
          <td class="text-end">
            <a class="btn btn-warning btn-sm" href="${link}" target="_blank">Open Leave Card</a>
          </td>
        </tr>
      `);
    });
  }
  function renderPagination(totalPages){
    const $p = $("#paginations");
    $p.empty();
    totalPages = parseInt(totalPages || 1, 10);
    if(!totalPages || totalPages < 2) return;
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
    $.getJSON(PAGE_URL, {
      action: "employees",
      page: currentPage,
      limit: 20,
      search: search
    }, function(res){
      if(!res || !res.ok) return showError(res?.message || "Failed to load employees.");
      renderRows(res.data.rows);
      renderPagination(res.data.totalPages);
    }).fail(function(){
      showError("Server error. Check console (F12).");
    });
  }
  function escapeHtml(s){
    s = String(s ?? "");
    return s.replace(/[&<>"']/g, function(m){
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]);
    });
  }
  loadEmployees(<?= (int)$page ?>);
  $("#btn-search").on("click", function(){ loadEmployees(1); });
  $("#search").on("input", function(){ loadEmployees(1); });
  $(document).on("click", "#paginations a.page-link", function(e){
    e.preventDefault();
    const p = parseInt($(this).data("page"), 10);
    if(!p || p < 1) return;
    loadEmployees(p);
  });
});
</script>
</body>
</html>