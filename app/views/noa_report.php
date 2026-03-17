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
<title>HRUIS | NOA</title>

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
    th {
        text-align: center;
    }
    thead th {
        position: sticky;
        top: 0;
        z-index: 2; 
        font-family: 'Poppins', sans-serif;
        font-size: 15px;
        font-weight: 450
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
    tbody td {
        font-size: 14px;
    }
    .noa-pagination {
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
    #noa-report tr td {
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
        <b style="font-family: 'Poppins', sans-serif;">NOA Report</b>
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
            <div class="col-md-12 text-center mb-3">
                <br><br>
                <h5 style="font-weight: bold;">NOA Report</h5>
                <hr style="width: 50%; border: 1px solid #000; margin: auto;">
            </div>
                <!-- Left-aligned Date Pickers -->
                <div class="col-12 mb-2">
                    <div class="d-flex flex-wrap align-items-end">
                        <!-- Left-aligned date pickers -->
                        <div class="me-1">
                            <button class="btn btn-success search-ob">
                                <i class="fa fa-search"></i> <!-- Font Awesome search icon -->
                            </button>
                            <input type="text" class="form-control d-inline searchInput" name="searchInput" id="searchInput"  placeholder="Enter Employee Name or any credentials" style="width: 400px;">
                        </div>
                        <div class="me-1">
                            <label for="datefrom" class="font-weight-bold">From:</label>
                            <input type="date" class="form-control d-inline datefrom" name="datefrom" style="width: auto;">
                        </div>
                        <div class="me-1">
                            <label for="dateto" class="font-weight-bold">To:</label>
                            <input type="date" class="form-control d-inline dateto" name="dateto" style="width: auto;">
                        </div>
                        <div class="me-1">
                            <label for="officeDropdown" class="font-weight-bold">Office:</label>
                            <select class="form-control d-inline officeDropdowns" name="officeDropdowns" id="officeDropdowns" style="width: auto;">
                                
                            </select>
                        </div>

                        <!-- Right-aligned button -->
                        <div class="ms-auto">
                            <button class="btn btn-success btn-noa-export">Export</button>
                            <button class="btn btn-warning btn-pdf-noa">Generate PDF</button>
                        </div>
                    </div>
                </div>

            <div class="table-responsive">
                <table class="table table-borderless table-striped table-hover align-middle">
                    <thead>
                        <tr class="align-middle">
                            <th style="width: 3%; background-color: #00971e; color: white;">#</th>
                            <th style="width: 10%; background-color: #00971e; color: white;">NOA No.</th>
                            <th style="width: 7%; background-color: #00971e; color: white;">ID</th>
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
                    <nav class="noa-pagination" style="text-align: center;">
                        <ul class="pagination justify-content-end"  id="noa-pagination"></ul>
                    </nav>
            </div>
        </div>
    </div>

    <div class="modal fade" id="uploadScannedModalNOA" tabindex="-1" aria-labelledby="uploadScannedModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form id="uploadScannedFormNOA" enctype="multipart/form-data">
        <div class="modal-content">
            <div class="modal-header">
            <h5 class="modal-title">Upload Signed Leave (PDF)</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
            <input type="hidden" name="noa_num" id="uploadNOA">
            <div class="mb-3">
                <label class="form-label">Scanned Signed PDF</label>
                <input class="form-control" type="file" name="scanned_file" accept="application/pdf" required>
                <input type="hidden" name="noastatus" value="Approved">
            </div>
            </div>
            <div class="modal-footer">
            <button type="submit" class="btn btn-success">Approve & Upload</button>
            </div>
        </div>
        </form>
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

<script>
    const userType = "<?php echo $_SESSION['Usertype']; ?>"
</script>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/script4.js'); ?>"></script>  
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>const APPROVED_LEAVE_URL = "<?= APPROVED_LEAVE_URL ?>";</script>
<script>const APPROVED_NOA_URL = "<?= APPROVED_NOA_URL ?>";</script>
<script>const GENERATED_URL = "<?= GENERATED_URL ?>";</script>
</body>

