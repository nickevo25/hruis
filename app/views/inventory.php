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
.container {
    max-width: 100%;
    width: 100%;
    padding: 20px;
    font-family: 'Poppins', sans-serif;
}

.btn-filter {
    transition: all 0.3s ease-in-out;
}

.thead {
    color: #ffffff;
    border-bottom: 1px groove #c5d1c6;
    border-top: 1px groove #c5d1c6;
}
#masterlist tr {
    font-family: 'Poppins', sans-serif;
    font-size: 13px; 
}
td {
    font-size: 14px;
}

thead th { 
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
.table-responsive {
    width: 50%;   /* enable vertical scrolling */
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
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === '201.php' ? 'active' : '' ?>" href="201.php">201</a>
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


<div class="container">
    <!-- Title & Filters -->
    <div class="title middle text-center">
        <h4 class="fw-bold mb-1">MONTHLY INVENTORY OF PRO VIII PERSONNEL</h3>
        <h4 class="fw-bold" id="dateAsOf">AUGUST 2025</h3>
    </div>

    <div class="d-flex mb-3">
        <div>
            <select class="form-select d-inline yearFilter" id="yearFilter" style="width:auto;">
                <option value="" selected disabled>Year</option>
            </select>
            <select class="form-select d-inline monthFilter" id="monthFilter" style="width:auto;">
                <option value="" selected disabled>Month</option>
            </select>
        </div>
        <div class="ms-auto">
            <button class="btn btn-warning ms-2" style="font-size:13px;" id="generateInventoryBtn">
                Generate
            </button>
        </div>
    </div>

    <div class="row">

            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="masterlist">
                    <thead>
                        <tr>
                            <th colspan="5" style="background-color:#007b1e; color:white; text-align:center; font-weight:bold;">
                                ACTIVE EMPLOYEES
                            </th>
                        </tr>
                        <tr>
                            <th style="background-color: #00971e; color: white; text-align: left;">OFFICE</th>
                            <th style="background-color: #00971e; color: white; ">PERMANENT</th>
                            <th style="background-color: #00971e; color: white; ">CASUAL</th>
                            <th style="background-color: #00971e; color: white; ">JOC</th>
                            <th style="background-color: #00971e; color: white; ">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody id="active-emp">
                        <!-- Data will be populated here via JavaScript -->
                    </tbody>
                </table>
            </div>

             <div class="table-responsive">
                <table class="table table-bordered table-hover" id="masterlist">
                    <thead>
                        <tr>
                            <th colspan="5" style="background-color:#007b1e; color:white; text-align:center; font-weight:bold;">
                                SEPARATED EMPLOYEES
                            </th>
                        </tr>
                        <tr>
                            <th style="background-color: #00971e; color: white; text-align: left;">OFFICE</th>
                            <th style="background-color: #00971e; color: white; ">PERMANENT</th>
                            <th style="background-color: #00971e; color: white; ">CASUAL</th>
                            <th style="background-color: #00971e; color: white; ">JOC</th>
                            <th style="background-color: #00971e; color: white; ">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody id="separated-emp">
                        <!-- Data will be populated here via JavaScript -->
                    </tbody>
                </table>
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
<script src="<?= asset('js/profile_script.js'); ?>"></script>  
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
</script>

</body>