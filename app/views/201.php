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


<style>
.navbar {
    background-color: rgb(56, 56, 56);
    font-family: 'Poppins', sans-serif;
}
.nav-link {
    color: white;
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
    color: #ffffff;
    border-bottom: 1px groove #c5d1c6;
    border-top: 1px groove #c5d1c6;
}
#masterlist tr {
    height: 50px;
    font-family: 'Poppins', sans-serif;
    font-size: 13px; 
}
.modal-header {
    background-color: green;
    color: white;
}
.modal-footer {
    background-color: green;
    color: white;
}
td {
    font-size: 14px;
}
.div {
    background-color: white;
}
body {
    background: url('<?= asset('images/sk3.png'); ?>') no-repeat;
    background-size:100%;
}
thead th {
    position: sticky;
    top: 0;
    z-index: 2; 
    font-family: 'Poppins', sans-serif;
    font-size: 15px;
    font-weight: 450; 
}
@font-face {
    font-family: 'Poppins';
    src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
    font-weight: 400;
    font-style: normal;
}
.container {
    border-radius: 10px;
    border: 2px outset;
    padding: 20px;
    max-width: 100%;
    width: 100%;
    height: calc(100vh - 120px); /* adjust depending on your header/footer height */
    display: flex;
    flex-direction: column;
    overflow: hidden; /* keeps everything contained */
    box-sizing: border-box;
}

.card-body {
    flex: 1;
    border-radius: 10px;
    border: 2px groove;
    padding: 10px;
    display: flex;
    flex-direction: column;
    overflow: hidden; /* prevents table overflow */
}

.table-responsive {
    flex: 1;
    width: 100%;
    max-width: 100%;
    height: 100%;
    overflow-y: auto;
    overflow-x: auto;
    display: block;
    box-sizing: border-box;
}
#paginations {
    position: fixed;
    bottom: 0;
    right: 0;
    left: 250px; /* adjust if sidebar takes space */
    padding-right: 30px;
}
#nav-underline {
  position: absolute;
  bottom: 0;
  height: 4px;
  background-color: #fff;
  width: 0;
  left: 0;
  opacity: 0;                 /* start invisible */
  transition: all 0.3s ease,  /* keep slide if you like */
              opacity 0.3s ease;
}
.navbar .nav-link.active {
  color: #fff;
}

</style>

</head>
<body>
<div class="d-flex">
    <?php include_once includes_path('sidebar.php'); ?>

<div class="flex-grow-1">
<nav class="navbar navbar-expand-lg position-relative">
<span id="nav-underline"></span>
  <div class="container-fluid ms-5">
    <div class="brand">
        <ul class="navbar-nav">
         <li class="nav-item me-3">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === '201.php' ? 'active' : '' ?>" href="201.php" style="font-family: 'Poppins', sans-serif;">201</a>
         </li>
         <li class="nav-item me-3">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'inventory.php' ? 'active' : '' ?>" href="inventory.php">Employee Inventory</a> 
         </li>
      </ul>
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

<div class="container div">
    <div class="row">
            <div class="col-md-12 d-flex">    
                <h3 style="font-weight: bold;">Employees</h3>
                <div class="d-flex ms-auto">
                    <div class="me-2">
                        <button class="btn btn-outline-dark btn-emp" id="btn-Regular">
                            Regular
                        </button>
                    </div>
                    <div class="me-2">
                        <button class="btn btn-outline-dark btn-emp" id="btn-Casual">
                            Casual
                        </button>
                    </div>
                    <div class="me-5">
                        <button class="btn btn-outline-dark btn-emp" id="btn-JOC">
                            JOC
                        </button>
                    </div>
                </div>
                <button class="btn btn-primary btn-sm ms-auto" style="font-size: 13px;" data-bs-toggle="modal" data-bs-target="#addModal"><i class="fa-regular fa-plus"></i> New Employee</button>
            </div>
              <div class="">
                    <small class="text-muted">
                        Note: Assumption date highlighted in <span class="text-danger">red</span> are Separation Dates.
                    </small>
                </div>
    </div>
    <div class="card-body">
                <!-- Left-aligned Date Pickers -->
                <div class="d-flex align-items-center mb-1 mt-1 ms-3 me-3">
                    <!-- Left-aligned date pickers -->
                    <div class="me-2">
                        <button class="btn btn-success btn-filter active" id="btn-all">
                            All
                        </button>
                    </div>
                    <div class="me-2">
                        <button class="btn btn-outline-success btn-filter" id="btn-active">
                            Active
                        </button>
                    </div>
                    <div class="me-5">
                        <button class="btn btn-outline-success btn-filter" id="btn-inactive">
                            Inactive
                        </button>
                    </div>
                    <div class="input-group w-25 ms-auto me-2">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control d-inline search" id="search" name="search" style="width: auto;" placeholder="Search...">
                    </div>
                    <div>
                        <select class="form-select d-inline filter" name="filter" id="filter" style="width: auto;">
                            <option value="" selected disabled>Filter</option>
                        </select>
                    </div>
                </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="thead align-middle">
                        <tr>
                            <th style="background-color: #00971e; color: white; width: 4%;">ID</th>
                            <th style="background-color: #00971e; color: white; width: 22%;">Name</th>
                            <th style="background-color: #00971e; color: white; width: 20%;">Position</th>
                            <th style="background-color: #00971e; color: white; width: 10%;">Office</th>
                            <th class="assumption-col" style="background-color: #00971e; color: white; width: 13%;">Assumption</th>
                            <th style="background-color: #00971e; color: white; width: 9%;">Office-Code</th>
                            <th style="background-color: #00971e; color: white; width: 4%;">SG</th>
                            <th style="background-color: #00971e; color: white; width: 8%;">Status</th>
                            <th style="background-color: #00971e; color: white; width: 2%;"></th> 
                        </tr>
                    </thead>
                    <tbody class="align-middle" id="masterlist">

                    </tbody>
                </table>
                    <nav style="text-align: center;">
                        <ul id="paginations" class="pagination pagination-sm justify-content-end custom-pagination"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
        <div class="modal-header">
            <h1 class="modal-title fs-5" id="exampleModalLabel">Add Employee</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="id-no" class="form-label">ID Number:</label>
                        <input type="number" class="form-control id-no"  name="id-no" id="id-no" placeholder="ID Number" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="last-name" class="form-label">Last Name:</label>
                        <input type="text" class="form-control" name="last-name" id="last-name" placeholder="Last Name" required oninput="this.value = this.value.toUpperCase();">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="first-name" class="form-label">First Name:</label>
                        <input type="text" class="form-control" name="first-name" id="first-name" placeholder="First Name" required oninput="this.value = this.value.toUpperCase();">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="middle-name" class="form-label">Middle Name:</label>
                        <input type="text" class="form-control" name="middle-name" id="middle-name" placeholder="Middle Name" required oninput="this.value = this.value.toUpperCase();">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="suffix" class="form-label">Suffix:</label>
                        <input type="text" class="form-control" name="suffix" id="suffix" placeholder="Suffix" required oninput="this.value = this.value.toUpperCase();">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="emp_status" class="form-label">Employment Status:</label>
                        <select class="form-select emp_status"  name="emp_status" id="emp_status" required>
                                <option value="" selected disabled>Select Status</option>
                                <option value="REGULAR">REGULAR</option>
                                <option value="CASUAL">CASUAL</option>
                                <option value="JOC">JOC</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="suffix" class="form-label">Assumption Date:</label>
                        <input type="date" class="form-control" name="assumption" id="assumption"  required>
                    </div>
                </div>
                <div class="col-md-6" id="separation-wrapper">
                    <div class="form-group mb-2">
                        <label for="separation" class="form-label">Separation Date:</label>
                        <input type="date" class="form-control separation" name="separation" id="separation" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <label for="rate" class="form-label">Monthly Rate:</label>
                        <input type="text" class="form-control" name="rate" id="rate"  required>
                    </div>
                </div>
            </div>


            <div class="form-group mb-2">
                <label for="position" class="form-label">Position:</label>
                <input class="form-control" list="positionList" name="position" id="position" placeholder="Select or type position" required>
                <datalist id="positionList"></datalist>
            </div>
            <div class="form-group mb-2">
                <label for="office" class="form-label">Office:</label>
                <select class="form-select office"  name="office" id="office" required>
                    
                </select>
            </div>
            <div class="form-group mb-2">
                <label for="unit" class="form-label">Unit:</label>
                <select class="form-select unit"  name="unit" id="unit" required>
                    
                </select>
            </div>
            <div class="form-group mb-2">
                <label for="office-code" class="form-label">Office-Code:</label>
                <select class="form-select office-code"  name="office-code" id="office-code" required>
                    
                </select>
            </div>
            <div class="form-group mb-2">
                <label for="head" class="form-label">Head:</label>
                <input type="text" id="head" name="head" class="form-control" placeholder="Auto-filled Head" readonly>
                <input type="hidden" id="head_id" name="head_id">
            </div>
            <div class="form-group mb-2">
                <label for="head" class="form-label">Salary Grade:</label>
                <input class="form-select SG"  name="SG" id="SG" required oninput="this.value = this.value.toUpperCase();">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary btn-add">Submit</button>
        </div>
        </div>
    </div>
    </div>
    </div>
    </div>

<!-- Separation Date Modal -->
<div class="modal fade" id="separationDateModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Enter Separation Date</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="date" id="separation-date" class="form-control">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="confirm-separation">Confirm</button>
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
<script src="<?= asset('js/script3.js'); ?>"></script>  
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>const VIEW_URL = "<?= VIEW_URL ?>";</script>
<script>const CSV_URL = "<?= CSV_URL ?>";</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const underline = document.getElementById('nav-underline');
  const links     = document.querySelectorAll('.navbar .nav-link');

  function moveUnderline(link) {
    const navRect  = link.closest('.navbar').getBoundingClientRect();
    const linkRect = link.getBoundingClientRect();
    underline.style.width = linkRect.width + 'px';
    underline.style.left  = (linkRect.left - navRect.left) + 'px';
    underline.style.opacity = '1';     // fade in
  }

  // On load: position & fade in for current page
  const active = document.querySelector('.navbar .nav-link.active');
  if (active) moveUnderline(active);

  // On click: fade out, then navigate
  links.forEach(link => {
    link.addEventListener('click', function (e) {
      const targetUrl = this.href;
      if (!targetUrl || targetUrl === '#') return;

      e.preventDefault();
      underline.style.opacity = '0';   // fade out
      setTimeout(() => window.location = targetUrl, 300); // match transition time
    });
  });

  // Keep correct position on resize
  window.addEventListener('resize', () => {
    const current = document.querySelector('.navbar .nav-link.active');
    if (current) moveUnderline(current);
  });
});

document.getElementById('togglePassword').addEventListener('click', function () {
  const pwd = document.getElementById('password');
  const type = pwd.getAttribute('type') === 'password' ? 'text' : 'password';
  pwd.setAttribute('type', type);

  // toggle the eye / eye-slash icon
  this.classList.toggle('bi-eye');
  this.classList.toggle('bi-eye-slash');
});
</script>

</body>