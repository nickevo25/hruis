<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

// --- AJAX handler for paginated list ---
$action = $_GET['action'] ?? '';
if ($action === 'list') {
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 20);
    $search = trim($_GET['search'] ?? '');
    if ($page < 1) $page = 1;
    if ($limit < 1) $limit = 20;
    if ($limit > 200) $limit = 200;
    $offset = ($page - 1) * $limit;

    $where = "WHERE 1=1";
    $params = [];
    $types = "";
    if ($search !== '') {
        $where .= " AND (om.id_no LIKE ? OR om.first_name LIKE ? OR om.last_name LIKE ? OR om.Position LIKE ?)";
        $like = "%{$search}%";
        $types .= "ssss";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sqlCount = "SELECT COUNT(*) AS cnt FROM ob_masterlist om $where";
    $stC = $conn->prepare($sqlCount);
    if ($types !== '') $stC->bind_param($types, ...$params);
    $stC->execute();
    $total = (int)($stC->get_result()->fetch_assoc()['cnt'] ?? 0);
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
            IFNULL(lc.sick_leave, 0) AS sick_leave,
            (IFNULL(lc.vacation_leave, 0) - IFNULL(pending.vl_pending, 0)) AS vl_effective,
            (IFNULL(lc.sick_leave, 0) - IFNULL(pending.sl_pending, 0)) AS sl_effective
        FROM ob_masterlist om
        LEFT JOIN offices o ON o.office_id = om.office_id
        LEFT JOIN leave_credits lc ON lc.emp_id = om.id
        LEFT JOIN (
            SELECT
                emp_id,
                SUM(CASE WHEN leave_type IN ('Vacation Leave','VL') THEN num_day ELSE 0 END) AS vl_pending,
                SUM(CASE WHEN leave_type IN ('Sick Leave','SL') THEN num_day ELSE 0 END) AS sl_pending
            FROM leave_application
            WHERE status = 'Pending'
            GROUP BY emp_id
        ) pending ON pending.emp_id = om.id
        $where
        ORDER BY om.last_name ASC, om.first_name ASC
        LIMIT $limit OFFSET $offset
    ";
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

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

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
if (!$isAjax) {
    require_once dirname(__DIR__, 2) . '/config/path.php';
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
<title>HRIS | Leave Credits</title>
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
        background-size:100%;
    }
    .navbar {
        background-color: rgb(56, 56, 56);
        padding: 10px 10px 10px 0px;
        color: white;
        border: none;
        font-size: 18px;
    }
    .brand { 
        color: white; 
        padding: 10px; 
    }
    .containers {
        max-width: 1600px;
        width: 100%;
        padding: 0 1rem;
        box-sizing: border-box;
        margin: 0 auto;
    }
    table {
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
    #leave tr td {
        font-family: 'Poppins', sans-serif;
        font-size: 13px;
    }
    thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        font-family: 'Poppins', sans-serif;
        font-size: 15px;
        font-weight: 450;
        text-align: center;
        background-color: #00971e;
        color: white;
    }
    tbody td { 
        font-size: 14px; 
    }
    .leave-pagination {
        position: fixed;
        bottom: 0;
        right: 0;
        left: 250px;
        padding-right: 30px;
    }
    .modal-header {
        background-color: green;
        color: white;
    }
    .modal-footer {
        background-color: green;
        color: white;
    }
    .btn, .form-control, .form-select, label, h5, h3, h4 {
        font-family: 'Poppins', sans-serif;
    }
    .page-title-wrap { 
        text-align:center; 
        margin-bottom: 10px; 
    }
    .page-title-wrap hr { 
        width: 50%; 
        border: 1px solid #000; 
        margin: auto; 
    }
</style>
</head>
<body>
<div class="d-flex">
    <?php include_once includes_path('sidebar.php'); ?>
    <div class="flex-grow-1">
        <nav class="navbar navbar-expand-lg">
            <div class="container-fluid ms-5">
                <div class="brand">
                    <b style="font-family: 'Poppins', sans-serif;">Leave Credits</b>
                </div>
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <div class="ms-auto me-5">
                        <?php if ($user_type === 'Admin' || $user_type === 'Super Admin'): ?>
                            <a href="home.php">
                                <i class="fas fa-backward" style="color: white;"></i>
                            </a>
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
                <div class="col-md-12 page-title-wrap">
                    <br><br>
                    <h5 style="font-weight: bold;">CERTIFICATE OF LEAVE CREDIT BALANCE</h5>
                    <hr>
                </div>

                <div class="col-12 mb-2">
                    <div class="d-flex flex-wrap align-items-end">
                        <div class="me-2">
                            <button class="btn btn-success" type="button" id="searchBtn">
                                <i class="fa fa-search"></i>
                            </button>
                            <input type="text" class="form-control d-inline" id="searchInput" name="search" placeholder="Search..." style="width: 400px;">
                        </div>
                        <div class="ms-auto d-flex gap-2">
                            <a href="mratu.php" class="btn btn-primary">MRATU</a>
                            <button class="btn btn-success btn-export-csv" type="button">Export as CSV</button>
                            <button class="btn btn-warning btn-upload-csv" type="button" data-bs-toggle="modal" data-bs-target="#uploadModal">Upload CSV</button>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center mb-1 mt-1 ms-1 me-1">
                    <div class="me-2">
                        <h5 id="as-of" style="font-weight: bold; margin:0;">As of</h5>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-borderless table-striped table-hover align-middle">
                        <thead>
                            <tr class="align-middle">
                                <th style="width: 8%;">ID</th>
                                <th style="width: 30%;">Name</th>
                                <th style="width: 12%;">Vacation Leave</th>
                                <th style="width: 12%;">Sick Leave</th>
                                <th style="width: 12%;">Total</th>
                                <th style="width: 8%;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="leave"></tbody>
                    </table>
                    <nav class="leave-pagination" style="text-align: center;">
                        <ul id="pagi" class="pagination justify-content-end"></ul>
                    </nav>
                </div>
            </div>
        </div>

        <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="exampleModalLabel">Edit Leave Credits</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-2">
                                    <label for="id-no2" class="form-label">ID Number:</label>
                                    <input type="number" class="form-control id-no3" name="id-no3" id="id-no3" placeholder="ID Number">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-2">
                                    <label for="vacation-leave" class="form-label">Vacation Leave:</label>
                                    <input class="form-control vacation-leave" name="vacation-leave" id="vacation-leave" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-2">
                                    <label for="sick-leave" class="form-label">Sick Leave:</label>
                                    <input type="text" class="form-control sick-leave" name="sick-leave" id="sick-leave" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-2">
                                    <label for="total" class="form-label">Total:</label>
                                    <input type="text" class="form-control total" name="total" id="total" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary btn-update">Update</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="exampleModalLabel">Upload CSV File</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="csv-upload-form" enctype="multipart/form-data">
                            <div class="form-group mb-3">
                                <label for="csv-file" class="form-label">Select CSV File</label>
                                <input type="file" name="csv" id="csv-file" class="form-control" accept=".csv" required>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary upload-btn-csv">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="custom-alert" style="display:none; position: fixed; z-index: 9999; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.4); align-items: center; justify-content: center;">
    <div style="background: white; padding: 20px 30px; border-radius: 10px; max-width: 400px; width: 100%; text-align: center; box-shadow: 0 0 15px rgba(0,0,0,0.2);">
        <div id="alert-icon" style="font-size: 40px; margin-bottom: 10px;"></div>
        <div id="alert-message" style="font-size: 18px; margin-bottom: 20px;"></div>
        <button id="confirm-btn" style="background-color: #28a745; border: none; padding: 8px 16px; color: white; border-radius: 5px; margin-right: 10px;">Yes</button>
        <button id="cancel-btn" style="background-color: #6c757d; border: none; padding: 8px 16px; color: white; border-radius: 5px;">Cancel</button>
    </div>
</div>

<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>const VIEW_URL = "<?= VIEW_URL ?>";</script>
<script>const CSV_URL = "<?= CSV_URL ?>";</script>

<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/jquery.min.js'); ?>"></script>

<script>
$(function(){
    const PAGE_URL = window.location.pathname;
    let currentPage = 1;
    let currentSearch = '';

    function loadData(page = 1) {
        currentPage = page;
        currentSearch = $('#searchInput').val().trim();
        $.ajax({
            url: PAGE_URL,
            method: 'GET',
            data: {
                action: 'list',
                page: currentPage,
                search: currentSearch,
                limit: 20
            },
            dataType: 'json',
            success: function(res) {
                if (res.ok) {
                    renderTable(res.data.rows);
                    renderPagination(res.data.totalPages);
                } else {
                    alert(res.message || 'Failed to load data.');
                }
            },
            error: function() {
                alert('Server error. Check console (F12).');
            }
        });
    }

    function renderTable(rows) {
        const tbody = $('#leave');
        tbody.empty();

        if (!rows || rows.length === 0) {
            tbody.append('<tr><td colspan="6" class="text-center text-muted">No records found.</td></tr>');
            return;
        }

        const now = new Date();
        const currentMonth = now.getMonth() + 1;
        const currentYear = now.getFullYear();

        rows.forEach(r => {
            const vl = parseFloat(r.vl_effective) || 0;
            const sl = parseFloat(r.sl_effective) || 0;
            const total = (vl + sl).toFixed(3);

            const leaveCardLink = `leave_card.php?emp_id=${encodeURIComponent(r.emp_id)}&month=${currentMonth}&year=${currentYear}&update_bal=1`;
            const editLeaveCardLink = `leave_card.php?emp_id=${encodeURIComponent(r.emp_id)}&month=${currentMonth}&year=${currentYear}&update_bal=1&mode=edit`;

            tbody.append(`
                <tr>
                    <td>${escapeHtml(r.id_no)}</td>
                    <td>${escapeHtml(r.name)}</td>
                    <td>${vl.toFixed(3)}</td>
                    <td>${sl.toFixed(3)}</td>
                    <td>${total}</td>
                    <td class="text-center">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Action
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item edit-btn3" style="cursor: pointer;" data-id="${r.emp_id}">Edit Leave Credits</a></li>
                                <li><a class="dropdown-item" href="${editLeaveCardLink}" target="_blank">Edit Leave Card</a></li>
                                <li><a class="dropdown-item" href="${leaveCardLink}" target="_blank">Leave Card</a></li>
                            </ul>
                        </div>
                    </td>
                </tr>
            `);
        });
    }

    function renderPagination(totalPages) {
        const $pagi = $('#pagi');
        $pagi.empty();

        if (totalPages <= 1) return;

        const prevDisabled = currentPage <= 1 ? 'disabled' : '';
        const nextDisabled = currentPage >= totalPages ? 'disabled' : '';

        $pagi.append(`<li class="page-item ${prevDisabled}"><a class="page-link" href="#" data-page="${currentPage-1}">Prev</a></li>`);

        for (let i = 1; i <= totalPages; i++) {
            const active = i === currentPage ? 'active' : '';
            $pagi.append(`<li class="page-item ${active}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`);
        }

        $pagi.append(`<li class="page-item ${nextDisabled}"><a class="page-link" href="#" data-page="${currentPage+1}">Next</a></li>`);
    }

    function escapeHtml(s) {
        s = String(s ?? '');
        return s.replace(/[&<>"']/g, function(m) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[m];
        });
    }

    $('#searchInput').on('input', function() {
        loadData(1);
    });

    $('#searchBtn').on('click', function() {
        loadData(1);
    });

    $(document).on('click', '#pagi a.page-link', function(e) {
        e.preventDefault();
        const page = parseInt($(this).data('page'), 10);
        if (page && page > 0) loadData(page);
    });

    $(document).on('click', '.edit-btn3', function() {
        const empId = $(this).data('id');

        $.ajax({
            url: CONTROLLER_URL + "/masterlist_fetch.php",
            type: "GET",
            data: { emp_id: empId },
            dataType: "json",
            success: function (response) {
                if (response.status === "success") {
                    let leave = response.leavedata;
                    $("#id-no3").val(leave.id_no).prop("readonly", true);
                    $("#vacation-leave").val(leave.vacation_leave);
                    $("#sick-leave").val(leave.sick_leave);
                    $("#total").val(leave.total);
                    $(".btn-update").attr("data-id", empId);
                    $("#editModal").modal("show");
                } else {
                    alert("Error: " + response.message);
                }
            },
            error: function (xhr) {
                console.error("AJAX Error:", xhr.responseText);
                alert("Failed to fetch employee data.");
            }
        });
    });

    $("#vacation-leave, #sick-leave").on("input", function () {
        let vacation = parseFloat($("#vacation-leave").val()) || 0;
        let sick = parseFloat($("#sick-leave").val()) || 0;
        let total = parseFloat((vacation + sick).toFixed(3));
        $("#total").val(total.toFixed(3));
    });

    $(".btn-update").on("click", function() {
        const id = $(this).attr("data-id");
        const idNo = $("#id-no3").val();
        const vacation_leave = $("#vacation-leave").val();
        const sick_leave = $("#sick-leave").val();
        const total = $("#total").val();

        if (!idNo || vacation_leave === '' || sick_leave === '' || total === '') {
            alert("Please fill in all required fields.");
            return;
        }

        $.ajax({
            url: CONTROLLER_URL + '/admin_crud.php',
            type: "POST",
            data: {
                id: id,
                emp_id: idNo,
                vacation_leave: vacation_leave,
                sick_leave: sick_leave,
                total: total
            },
            dataType: "json",
            success: function (response) {
                if (response.status === "success") {
                    alert("Leave credits updated successfully!");
                    $("#editModal").modal("hide");
                    $("#editModal input").val("").prop("readonly", false);
                    loadData(currentPage);
                } else {
                    alert(response.message);
                }
            },
            error: function (xhr) {
                console.error("AJAX Error:", xhr.responseText);
                alert("Failed to update employee.");
            }
        });
    });

    $('.btn-export-csv').on('click', function() {
        window.location.href = EXPORT_URL + '/export_leave_credits.php?search=' + encodeURIComponent(currentSearch);
    });

    $('.upload-btn-csv').on('click', function() {
        const fileInput = $('#csv-file')[0];
        if (!fileInput.files.length) {
            alert('Please select a CSV file.');
            return;
        }

        const formData = new FormData();
        formData.append('csv', fileInput.files[0]);

        $.ajax({
            url: CSV_URL + '/upload_leave_credits.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res.ok) {
                    alert('Upload successful. Affected rows: ' + (res.affected || 0));
                    $('#uploadModal').modal('hide');
                    loadData(1);
                } else {
                    alert(res.message || 'Upload failed.');
                }
            },
            error: function() {
                alert('Server error during upload.');
            }
        });
    });

    loadData(1);
});
</script>
</body>
</html>