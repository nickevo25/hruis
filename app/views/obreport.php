<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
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
    $office = $_SESSION['office_name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
<link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/styles.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/Pretty-Footer.css'); ?>">
<title>HRUIS | OB Report</title>

<style>
    .navbar {
        background-color: rgb(56, 56, 56);
        padding: 10px 10px 10px 0px;
        color: white;
        border: none;
        font-size: 18px;
    }
    .logout-btn i {
        color: white;
    } 
    /* Responsive container */
    .containers {
        max-width: 1600px; /* desktop cap */
        width: 100%;
        padding: 0 1rem;
        box-sizing: border-box;
        margin: 0 auto;
    }
    /* allow table to grow then scroll horizontally on small screens */
    .table {
        width: 100%;
        table-layout: fixed;
        min-width: 900px; /* lets desktop keep column sizing */
    }

    /* responsive wrapper: vertical scroll for tall tables, horizontal scroll for narrow screens */
    .table-responsive {
        max-height: 65vh;   /* responsive height using viewport */
        overflow-y: auto; 
        overflow-x: auto;
        width: 100%;   
    }
    th {
        text-align: center;
    }
    thead th {
        background-color: #00971e !important;
        color: white !important;
        text-align: center;
        vertical-align: middle;
        font-size: 15px;
        position: sticky;
        top: 0;
        z-index: 2; 
        font-family: 'Poppins', sans-serif;
        font-size: 15px;
        font-weight: 450
    }
    tbody td {
        font-size: 14px;
    }
    .ob-pagination {
        position: fixed;
        bottom: 0;
        right: 0;
        left: 250px; /* adjust if sidebar takes space */
        padding-right: 30px;
    }
    @font-face {
        font-family: 'Poppins';
        src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
        font-weight: 400;
        font-style: normal;
    }
    #obreport tr td {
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
    <div class="brand">
        <b style="font-family: 'Poppins', sans-serif;">OB Report</b>
    </div>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <div class="ms-auto me-5">
        <?php if ($user_type === 'Admin' || $user_type === 'Super Admin'): ?>
            <!-- Back button for admin/super admin -->
            <a href="home.php"> <!-- Replace with actual back destination -->
                <i class="fas fa-backward" style="color: white;"></i>
            </a>
        <?php endif; ?>
        </div>
    </div>
  </div>
</nav>

<div class="container containers">
    <div class="row">
        <div class="col-12 text-center">
            <h5 class="fw-bold mt-4">Official Business (OB) Report</h2>
            <hr class="mx-auto" style="width: 50%; border: 1px solid #000;">
        </div>
        <!-- Filters -->
        <div class="col-12 mb-1">
            <div class="d-flex flex-wrap align-items-end gap-3">
                <!-- Search -->
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-success search-ob">
                        <i class="fa fa-search"></i>
                    </button>
                    <input type="text" class="form-control searchInput" name="searchInput" id="searchInput"
                        placeholder="Enter Employee Name or any credentials" style="width: 500px;">
                </div>

                <!-- Date From -->
                <div>
                    <label for="obdatefrom" class="form-label mb-0">From:</label>
                    <input type="date" class="form-control obdatefrom" name="obdatefrom">
                </div>

                <!-- Date To -->
                <div>
                    <label for="obdateto" class="form-label mb-0">To:</label>
                    <input type="date" class="form-control obdateto" name="obdateto">
                </div>

                <!-- Office Dropdown -->
                <div>
                    <label for="officeDropdowns" class="form-label mb-0">Office:</label>
                    <select class="form-control officeDropdowns" name="officeDropdowns" id="officeDropdowns">
                        <!-- Options go here -->
                    </select>
                </div>

                <!-- Generate PDF -->
                <div class="ms-auto">
                    <button class="btn btn-success btn-pdf-csv">Export CSV</button>
                    <button class="btn btn-warning btn-pdf">Generate PDF</button>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-borderless table-striped table-hover align-middle">
                <thead class="text-white">
                    <tr>
                        <th style="width: 3.5%;">#</th>
                        <th>OB No.</th>
                        <th style="width: 6%;">ID</th>
                        <th style="width: 14%;">Name</th>
                        <th style="width: 5%;">Office</th>
                        <th>Date From</th>
                        <th>Date To</th>
                        <th>Destination</th>
                        <th style="width: 18%;">Purpose</th>
                        <th>Transportation</th>
                        <th>Time Stamp</th>
                        <th style="width: 6%;">Status</th>
                        <th style="width: 4%;">Action</th>
                    </tr>
                </thead>
                <tbody id="obreport">
                    <!-- Dynamic content -->
                </tbody>
            </table>
            <nav class="text-center ob-pagination">
                <ul class="pagination justify-content-end" id="paginations"></ul>
            </nav>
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
<script src="<?= asset('js/script2.js'); ?>"></script>  
<script>const USERTYPE = "<?= $user_type ?>";</script>
<script>const USER_OFFICE = "<?= $office ?>";</script>
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>const GENERATED_URL = "<?= GENERATED_URL ?>";</script>
</body>

