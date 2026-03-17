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
    header("Location: hris.php"); // Redirect if not logged in
    exit();
} elseif (isset($_SESSION['Usertype']) && $_SESSION['Usertype'] === 'User') {
    header("Location: leave.php"); // Redirect if logged in as User
    exit();
} else {
    $emp_id = $_SESSION['emp_id'];
    $uname = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}

//--------------------------------------------------------------------------------------------//
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HRIS | Super Admin</title>
<link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
<link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/styles.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/Pretty-Footer.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/select2.min.css') ?>">


<style>
.navbar {
    background-color: rgb(56, 56, 56);
}
.brand {
    color: white;
    padding: 10px;
}
.nav-link {
    color: white ; /* Default font color */
    transition: all 0.3s ease-in-out;
}

.nav-link:hover, 
.nav-link:focus {
    background-color: white ; /* Background on hover */
    color: black ; /* Text color on hover */
}

.nav-link.active, 
.nav-link[aria-current="page"]{
    background-color: white ; /* Background when active */
    color: black ; /* Text color when active */
}
.container {
    padding: 20px;
}

.btn-filter {
    transition: all 0.3s ease-in-out;
}

.btn-filter.active {
    background-color: #198754 !important; /* Green */
    color: white !important;
    border-color: #198754 !important;
}

.btn-filter:not(.active) {
    background-color: white !important;
    color: black;
    border: 1px groove grey!important;
}
.custom-pagination {
    display: flex;
    justify-content: center;
    list-style: none;
    padding: 0;
    margin-top: 20px;
}

.custom-page-item {
    margin: 0 5px;
}

.custom-page-link {
    display: inline-block;
    padding: 8px 12px;
    border-radius: 5px;
    border: 1px groove #7b877c;
    color: #c5d1c6;
    text-decoration: none;
    font-weight: bold;
    transition: 0.3s;
}

.custom-page-link:hover {
    background-color: green;
    color: white;
}

.custom-page-item.active .custom-page-link {
    background-color: green;
    color: white;
    border: 1px solid #c5d1c6;
}

.custom-page-item.disabled .custom-page-link {
    pointer-events: none;
    opacity: 0.5;
}
.thead {
    background-color: #343a40 !important; /* Dark gray background */
    color: #ffffff;
    border-bottom: 1px groove #c5d1c6;
    border-top: 1px groove #c5d1c6;
}
.modal-header {
    background-color: green;
    color: white;
}
.modal-footer {
    background-color: green;
    color: white;
}
.div {
    background-color: white;
}
body {
    background: url('<?= asset('images/sk3.png'); ?>') no-repeat;
    background-size:100%;
}
.card-body {
    height: 250px;
}
 .card:hover {
    transform: scale(1.03);
    box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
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
        <b style="font-family: 'Poppins', sans-serif;">Library</b>
    </div>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <div class="ms-auto me-5">
        <?php if ($user_type === 'Admin' || $user_type === 'Super Admin'): ?>
            <!-- Back button for admin/super admin -->
            <a href="home.php"> <!-- Replace with actual back destination -->
                <i class="fas fa-backward" style="color: white;"></i>
            </a>
            <?php else: ?>
            <!-- Logout button for others -->
            <a href="<?= url('app/controllers/logout.php'); ?>" onclick="return confirm('Proceed to log out?');">
                <i class="fas fa-sign-out-alt" style="color: white;"></i>
            </a>
        <?php endif; ?>
        </div>
    </div>
  </div>
</nav>


<div class="container mt-4">
  <div class="row g-3 text-center">

    <!-- Card 1 -->
    <div class="col-md-3">
      <div class="card h-100" data-bs-toggle="modal" data-bs-target="#modal1" style="cursor:pointer;">
        <div class="card-body d-flex flex-column justify-content-center align-items-center">
          <i class="bi bi-person-badge-fill" style="font-size: 40px; color: green;"></i>
          <h5 class="fw-bold mt-2">Signatories</h5>
          <small>Manage signatory roles and assignments</small>
        </div>
      </div>
    </div>

    <!-- Card 2 -->
    <div class="col-md-3">
      <div class="card h-100" data-bs-toggle="modal" data-bs-target="#modalOffice" style="cursor:pointer;">
        <div class="card-body d-flex flex-column justify-content-center align-items-center">
          <i class="bi bi-building" style="font-size: 40px; color: orange;"></i>
          <h5 class="fw-bold mt-2">Offices</h5>
          <small>View and update office information</small>
        </div>
      </div>
    </div>

    <!-- Card 3 -->
    <div class="col-md-3">
      <div class="card h-100" data-bs-toggle="modal" data-bs-target="#modalUnit" style="cursor:pointer;">
        <div class="card-body d-flex flex-column justify-content-center align-items-center">
          <i class="bi bi-diagram-3-fill" style="font-size: 40px; color: #AB13A0;"></i>
          <h5 class="fw-bold mt-2">Units</h5>
          <small>Configure organizational units</small>
        </div>
      </div>
    </div>

    <!-- Card 4 -->
    <div class="col-md-3">
      <div class="card h-100" data-bs-toggle="modal" data-bs-target="#modalHead" style="cursor:pointer;">
        <div class="card-body d-flex flex-column justify-content-center align-items-center">
          <i class="bi bi-person-workspace" style="font-size: 40px; color: #052ba7ff;"></i>
          <h5 class="fw-bold mt-2">Heads</h5>
          <small>Assign or replace department heads</small>
        </div>
      </div>
    </div>

    <!-- Card 5 -->
    <div class="col-md-3">
      <div class="card h-100" data-bs-toggle="modal" data-bs-target="#modalCode" style="cursor:pointer;">
        <div class="card-body d-flex flex-column justify-content-center align-items-center">
          <i class="bi bi-building-gear" style="font-size: 40px; color: #0d6efd;"></i>
          <h5 class="fw-bold mt-2">Office-Code</h5>
          <small>Add or replace Office Codes</small>
        </div>
      </div>

  </div>
</div>


<!-- Signatories Modal -->
<div class="modal fade" id="modal1" tabindex="-1" aria-labelledby="signatoryModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <!-- Modal Header -->
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold" id="signatoryModalLabel">Manage Signatories</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body px-4">
        <!-- Search Bar -->
        <div class="d-flex justify-content-end mb-3">
          <div class="input-group w-25">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" class="form-control search5" id="search5" name="search" placeholder="Search...">
          </div>
        </div>

        <!-- Table Section -->
        <div class="table-responsive">
          <table class="table table-hover align-middle table-bordered">
            <thead class="table-light">
              <tr class="text-center">
                <th style="width: 5%;">#</th>
                <th style="width: 30%;">Name</th>
                <th style="width: 55%;">Position</th>
                <th style="width: 10%;">Action</th>
              </tr>
            </thead>
            <tbody id="signatory">
              <!-- Dynamic rows go here -->
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <nav class="mt-3">
          <ul id="paging" class="pagination pagination-sm justify-content-center custom-pagination"></ul>
        </nav>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer">
        <button class="btn btn-success" id="addSignatoryBtn"><i class="fas fa-plus me-1"></i> Add Signatory</button>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!--------------------------------------------------------------------------------------------------------------------->

<!-- Offices Modal -->
<div class="modal fade" id="modalOffice" tabindex="-1" aria-labelledby="officeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <!-- Header -->
      <div class="modal-header text-white" style="background-color: orange;">
        <h5 class="modal-title fw-bold" id="officeModalLabel">Manage Offices</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Body -->
      <div class="modal-body px-4">

        <!-- Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle table-bordered">
            <thead class="table-light text-center">
              <tr>
                <th style="width: 10%;">#</th>
                <th style="width: 70%;">Office Name</th>
                <th style="width: 70%;">Office Code</th>
                <th style="width: 20%;">Action</th>
              </tr>
            </thead>
            <tbody id="officeTableBody">
              <!-- Dynamic rows -->
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <nav class="mt-3">
          <ul id="officePagination" class="pagination pagination-sm justify-content-center custom-pagination"></ul>
        </nav>
      </div>

      <!-- Footer -->
      <div class="modal-footer">
        <button class="btn btn-primary" id="addOfficeBtn">
          <i class="fas fa-plus me-1"></i> Add Office
        </button>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!--------------------------------------------------------------------------------------------------------------------->

<!-- Units Modal -->
<div class="modal fade" id="modalUnit" tabindex="-1" aria-labelledby="unitModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <!-- Header -->
      <div class="modal-header text-white" style="background-color: #AB13A0;">
        <h5 class="modal-title fw-bold" id="unitModalLabel">Manage Units</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>


      <!-- Body -->
      <div class="modal-body px-4">
        <!-- Search Bar -->
        <div class="d-flex justify-content-end mb-3">
          <div class="input-group w-25">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" class="form-control search-unit" id="search-unit" name="search-unit" placeholder="Search...">
          </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle table-bordered">
            <thead class="table-light text-center">
              <tr>
                <th style="width: 10%;">#</th>
                <th style="width: 40%;">Unit Name</th>
                <th style="width: 40%;">Office</th>
                <th style="width: 10%;">Action</th>
              </tr>
            </thead>
            <tbody id="unitTableBody">
              <!-- Dynamic rows -->
            </tbody>
          </table>
        </div>
        <!-- Pagination -->
        <nav class="mt-3">
          <ul id="unitPagination" class="pagination pagination-sm justify-content-center custom-pagination"></ul>
        </nav>
      </div>

      <!-- Footer -->
      <div class="modal-footer">
        <button class="btn btn-primary" id="addUnitBtn">
          <i class="fas fa-plus me-1"></i> Add Unit
        </button>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!--------------------------------------------------------------------------------------------------------------------->

<!-- Heads Modal -->
<div class="modal fade" id="modalHead" tabindex="-1" aria-labelledby="headModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header text-white" style="background-color: #1d3557;">
        <h5 class="modal-title fw-bold" id="headModalLabel">Manage Heads</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body px-4">
        <!-- Search Bar -->
        <div class="d-flex justify-content-end mb-3">
          <div class="input-group w-25">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" class="form-control search-head" id="search-head" name="search-head" placeholder="Search...">
          </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle table-bordered">
            <thead class="table-light text-center">
              <tr>
                <th style="width: 10%;">#</th>
                <th style="width: 30%;">Office</th>
                <th style="width: 30%;">Unit</th>
                <th style="width: 30%;">Head Name</th>
                <th style="width: 10%;">Action</th>
              </tr>
            </thead>
            <tbody id="headTableBody">
              <!-- Dynamic rows -->
            </tbody>
          </table>
        </div>
        <nav class="mt-3">
          <ul id="headPagination" class="pagination pagination-sm justify-content-center custom-pagination"></ul>
        </nav>
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary" id="addHeadBtn">
          <i class="fas fa-plus me-1"></i> Add Head
        </button>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!--------------------------------------------------------------------------------------------------------------------->

<!-- Office Code Modal -->
<div class="modal fade" id="modalCode" tabindex="-1" aria-labelledby="codeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header text-white" style="background-color: #0d6efd;">
        <h5 class="modal-title fw-bold" id="codeModalLabel">Manage Office Codes</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body px-4">
        <!-- Search Bar -->
        <div class="d-flex justify-content-end mb-3">
          <div class="input-group w-25">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" class="form-control search-office-code" id="search-office-code" name="search-office-code" placeholder="Search...">
          </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle table-bordered">
            <thead class="table-light text-center">
              <tr>
                <th style="width: 10%;">#</th>
                <th style="width: 30%;">Office Code</th>
                <th style="width: 70%;">Description</th>
                <th style="width: 20%;">Action</th>
              </tr>
            </thead>
            <tbody id="officeCodeTableBody">
              <!-- Dynamic rows -->
            </tbody>
          </table>
        </div>
        <nav class="mt-3">
          <ul id="officeCodePagination" class="pagination pagination-sm justify-content-center custom-pagination"></ul>
        </nav>
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary" id="addCodeBtn">
          <i class="fas fa-plus me-1"></i> Add Office Code
        </button>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>


<!-- Custom Alert Container -->
<div id="custom-alert" style="display:none; position: fixed; z-index: 9999; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.4); align-items: center; justify-content: center;">
    <div style="background: white; padding: 20px 30px; border-radius: 10px; max-width: 400px; width: 100%; text-align: center; box-shadow: 0 0 15px rgba(0,0,0,0.2);">
        <div id="alert-icon" style="font-size: 40px; margin-bottom: 10px;"></div>
        <div id="alert-message" style="font-size: 18px; margin-bottom: 20px;"></div>
        <button id="confirm-btn" style="background-color: #28a745; border: none; padding: 8px 16px; color: white; border-radius: 5px; margin-right: 10px;">Yes</button>
        <button id="cancel-btn" style="background-color: #6c757d; border: none; padding: 8px 16px; color: white; border-radius: 5px;">Cancel</button>
    </div>
</div>

<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/select2.min.js') ?>"></script> 
<script src="<?= asset('js/script3.js'); ?>"></script> 
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>const VIEW_URL = "<?= VIEW_URL ?>";</script>
<script>const CSV_URL = "<?= CSV_URL ?>";</script>
</body>