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
}
.brand {  
    color: white;
    padding: 10px;
}
.nav-item {
   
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

.nav-link.active {
    background-color: white ; /* Background when active */
    color: black ; /* Text color when active */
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
.div {
    background-color: white;
}
.thead th {
    position: sticky;
    top: 0;
    z-index: 2; 
    font-family: 'Poppins', sans-serif;
    font-size: 15px;
    font-weight: 450; 
    background-color: #00971e !important; /* Dark gray background */
    color: white;
}
#userlogs tr td {
    font-family: 'Poppins', sans-serif;
    font-size: 13px; 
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
#pagination {
    position: fixed;
    bottom: 0;
    right: 0;
    left: 250px; /* adjust if sidebar takes space */
    padding-right: 30px;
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
        <b style="font-family: 'Poppins', sans-serif;">User Logs</b>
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


<div class="container mb-2 div">

    <div class="card-body">
            <!-- Left-aligned Date Pickers -->
            <div class="d-flex align-items-center mb-3 mt-3 ms-3 me-3">
                    <div class="input-group w-auto ms-auto me-2">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control d-inline search3" id="search3" name="search" style="width: auto;" placeholder="Search...">
                    </div>
                </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead">
                        <tr>
                            <th style="width: 4%;">#</th>
                            <th style="width: 5%;">ID</th>
                            <th style="width: 20%;">Name</th>
                            <th>User Type</th>
                            <th>Activity</th>
                            <th>Time Stamp</th>
                        </tr>
                    </thead>
                    <tbody id="userslogs">

                    </tbody>
                </table>
                    <nav style="text-align: center;">
                        <ul id="pagination" class="pagination pagination-sm justify-content-end custom-pagination"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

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
</body>     