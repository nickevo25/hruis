<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['emp_id'])) {
    header("Location: hris.php"); // Redirect if not logged in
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
<title>HRIS | NOA History</title>
<link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
<link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/styles.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/Pretty-Footer.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/litepicker.css'); ?>">


<style>
.container {
    max-width: 95%; /* Allows the container to expand */
        width: 100%;
}

.navbar {
    background-color: green;
}

footer {
    background-color: #727272;
    color: #dfdfdf;
    padding: 20px 0;
    width: 100%;
    position: sticky;
}
.navbar {
    background-color: green;
}
.nav-item {
    font-weight: bold;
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
.modal-header {
    background-color: green;
    color: white;
}
.modal-footer {
    background-color: green;
    color: white;
}
td{
    font-size: 14px;
}
thead th {
    position: sticky;
    top: 0;
    z-index: 2; 
}
.table-responsive {
    max-height: 500px;   /* adjust to your desired table height */
    overflow-y: auto; 
    width: 100%;   /* enable vertical scrolling */
}
    #noa-pagination {
        position: fixed;
        bottom: 0;
        right: 0;
        left: 250px; /* adjust if sidebar takes space */
        padding-right: 30px;
    }
</style>

</head>
<body>
<nav class="navbar navbar-expand-lg">
  <div class="container-fluid ms-5">
    <a class="navbar-brand" href="#">
        <img src="<?= asset('images/Philogo.png'); ?>" id="logo" alt="Logo"  height="30" class="d-inline-block align-text-top">
        </a>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <div class="ms-auto me-5">
            <a href="noa.php" class="btn btn-success">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
  </div>
</nav>


<div class="container">
    <div class="row">
            <div class="col-md-12 text-center mb-1">
                <br><br>
                <h2 style="font-weight: bold;">Your NOA History</h2>
                <hr style="width: 50%; border: 1px solid #000; margin: auto;">
            </div>
                <!-- Left-aligned Date Pickers -->
                <div class="d-flex align-items-center mb-2">
                    <!-- Left-aligned date pickers -->
                    <div class="me-5">
                        <button class="btn btn-success search-ob">
                            <i class="fa fa-search"></i> <!-- Font Awesome search icon -->
                        </button>
                        <input type="text" class="form-control d-inline searchInput" name="searchInput" id="searchInput"  placeholder="Enter Employee Name or any credentials" style="width: 500px;">
                        <input type="hidden" name="context" id="context" value="solo">
                    </div>
                    <div class="me-2">
                        <label for="datefrom" class="font-weight-bold">From:</label>
                        <input type="date" class="form-control d-inline datefrom" name="datefrom" style="width: auto;">
                    </div>
                    <div class="me-2">
                        <label for="dateto" class="font-weight-bold">To:</label>
                        <input type="date" class="form-control d-inline dateto" name="dateto" style="width: auto;">
                    </div>

                    <!-- Right-aligned button -->
                    <div class="ms-auto">
                        <button class="btn btn-warning btn-pdf-noa">Generate PDF</button>
                    </div>
                </div>

            <div class="table-responsive">
                <table class="table table-bordereless table-striped">
                    <thead>
                        <tr class="align-middle">
                            <th style="width: 1.5%; background-color: #00971e; color: white;">#</th>
                            <th style="width: 10%; background-color: #00971e; color: white;">NOA No.</th>
                            <th style="width: 8%; background-color: #00971e; color: white;">ID</th>
                            <th style="width: 15%; background-color: #00971e; color: white;">Name</th>  
                            <th style="width: 4%; background-color: #00971e; color: white;">Office</th>
                            <th style="width: 8%; background-color: #00971e; color: white;">File Date</th>
                            <th style="width: 15%; background-color: #00971e; color: white;">Type of Absence</th>
                            <th style="width: 8%; background-color: #00971e; color: white;">Date Covered</th>
                            <th style="background-color: #00971e; color: white;">Time Stamp</th>    
                            <th style="width: 6%; background-color: #00971e; color: white;">Status</th>
                            <th style="width: 6%; background-color: #00971e; color: white;">Action</th>  
                        </tr>
                    </thead>
                    <tbody id="noa-report">

                    </tbody>
                </table>
                    <nav>
                        <ul class="pagination justify-content-end"  id="noa-pagination"></ul>
                    </nav>
            </div>
        </div>
    </div>

        <!-- Custom Alert Container -->
<div id="custom-alert" style="display:none; position: fixed; z-index: 9999; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.4); align-items: center; justify-content: center;">
    <div style="background: white; padding: 20px 30px; border-radius: 10px; max-width: 400px; width: 100%; text-align: center; box-shadow: 0 0 15px rgba(0,0,0,0.2);">
        <div id="alert-icon" style="font-size: 40px; margin-bottom: 10px;"></div>
        <div id="alert-message" style="color: black; font-size: 18px; margin-bottom: 20px;"></div>
        <button id="confirm-btn" style="background-color: #28a745; border: none; padding: 8px 16px; color: white; border-radius: 5px; margin-right: 10px;">Yes</button>
        <button id="cancel-btn" style="background-color: #6c757d; border: none; padding: 8px 16px; color: white; border-radius: 5px;">Cancel</button>
    </div>
</div>

<script>
    const userType = "<?php echo $_SESSION['Usertype']; ?>"
</script>
<script src="<?= asset('js/litepicker.js'); ?>"></script>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/script4.js'); ?>"></script>  
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>const GENERATED_URL = "<?= GENERATED_URL ?>";</script>
<script>const APPROVED_LEAVE_URL = "<?= APPROVED_LEAVE_URL ?>";</script>
<script>const APPROVED_NOA_URL = "<?= APPROVED_NOA_URL ?>";</script>
</body>