<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['emp_id'])) {
    header("Location: ../views/hris.php"); // Redirect if not logged in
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
<title>HRIS | Leave History</title>
<link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
<link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/styles.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/Pretty-Footer.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/litepicker.css'); ?>">


<style>
.container {
    max-width: 100%; /* Allows the container to expand */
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
    font-size: 13px;
}
thead th {
    position: sticky;
    top: 0;
    z-index: 2; 
    font-family: 'Poppins', sans-serif;
    font-size: 15px;
    font-weight: 450; 
}
.table-responsive {
    max-height: 500px;   /* adjust to your desired table height */
    overflow-y: auto; 
    width: 100%;   /* enable vertical scrolling */
}
#paginated {
    position: fixed;
    bottom: 0;
    right: 0;
    left: 250px; /* adjust if sidebar takes space */
    padding-right: 40px;
}
@font-face {
    font-family: 'Poppins';
    src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
    font-weight: 400;
    font-style: normal;
}
body {
    font-family: 'Poppins', sans-serif;
}
    .leave-card {
        width: 200px;
        height: 100px;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border: 1px solid #c8cac9ff;
    }

    .leave-card .top {
        flex: 0 0 40%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 14px;
        font-weight: 600;
        color: #04a133ff;
    }
    .leave-card .credit-top {
        flex: 0 0 40%;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 14px;
        font-weight: 600;
        color: #ec920aff;
    }

    .leave-card .bottom {
        flex: 0 0 60%;
        display: flex;
        justify-content: start;
        align-items: center;
        font-size: 15px;
        font-weight: 700;
    }
    .leave-credit-card .credit-bottom i {
        width: 50px;
        height: 50px;             
        border-radius: 50%;        
        display: flex;           
        justify-content: center;
        align-items: center;       
        font-size: 18px;           
        margin-right: 5px;
        background-color: #e6eaffff;
    }
    .credit-bottom {
        display: flex;
        justify-content: space-between; /* left block & right icon */
        align-items: center;
        margin-left: 10px;
        margin-right: 10px;
    }

    .credit-left {
        display: flex;
        flex-direction: column; /* stack vertically */
        justify-content: center;
        align-items: center; 
    }

    .credit-title {
        font-size: 14px;
        font-weight: 600;
    }

    .credit-count {
        font-size: 22px;
        font-weight: bold;
    }

    .leave-cards-container {
        gap: 15px;
    }

    .leave-icon {
        font-size: 20px;
        opacity: 0.7;
        color: #ec920aff;
    }
    .leave-credit-card {
        width: 200px;
        height: 100px;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        border: 1px solid #c8cac9ff;
    }

#leavereport tr:hover {
    cursor: pointer;
}
.leave-title {
    font-weight: 600;
    color: white;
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
        <ul class="nav nav-pills">
            <li class="nav-item">
                 <h5 class="leave-title">Leave Requests</h5>
            </li>
        </ul>
        <div class="ms-auto me-5">
            <a href="../views/leave.php" class="btn btn-success">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
  </div>
</nav>


<div class="container" id="leavePage" data-context="solo">
    <div class="row">
            <div class="d-flex leave-cards-container justify-content-start flex-wrap mb-3 mt-2">
                <!-- Vacation Leave Credits-->
                <div class="leave-credit-card">
                    <div class="credit-bottom">
                        <div class="credit-left">
                            <span class="credit-title">SL Credits</span>
                            <span class="credit-count" id="sl-credit">0</span>
                        </div>

                        <i class="leave-icon bi bi-thermometer-half" style="color: #d30449ff; background-color: #f093b2ff;"></i>
                    </div>
                </div>
                <!-- Vacation Leave Credits-->
                 <div class="leave-credit-card">
                    <div class="credit-bottom">
                        <div class="credit-left">
                            <span class="credit-title">VL Credits</span>
                            <span class="credit-count" id="vl-credit">0</span>
                        </div>

                        <i class="leave-icon bi bi-sun" style="color: #0465d3ff; background-color: #a3c8f3ff;"></i>
                    </div>
                </div>
                <!-- Sick Leave -->
                <div class="leave-card ">
                    <div class="top">
                        <span>Sick Leave</span>
                        <i class="leave-icon bi bi-thermometer-half"></i>
                    </div>
                    <hr style="width: 100%; border: 1px solid #000; margin: auto;">
                    <div class="bottom" id="sl-count">0 Days Filed</div>
                </div>

                <!-- Vacation Leave -->
                <div class="leave-card">
                    <div class="top">
                        <span>Vacation Leave</span>
                        <i class="leave-icon bi bi-sun"></i>
                    </div>
                    <hr style="width: 100%; border: 1px solid #000; margin: auto;">
                    <div class="bottom" id="vl-count">0 Days Filed</div>
                </div>

                <!-- Special Privilege Leave -->
                <div class="leave-card">
                    <div class="top">
                        <span>Secial Privilege Leave</span>
                        <i class="leave-icon bi bi-gift"></i>
                    </div>
                    <hr style="width: 100%; border: 1px solid #000; margin: auto;">
                    <div class="bottom" id="spl-count">0/3 Days Filed</div>
                </div>

                <!-- Mandatory/Force Leave -->
                <div class="leave-card">
                    <div class="top">
                        <span>M/Force Leave</span>
                        <i class="leave-icon bi bi-exclamation-triangle"></i>
                    </div>
                    <hr style="width: 100%; border: 1px solid #000; margin: auto;">
                    <div class="bottom" id="mandatory-count">0/5 Days Filed</div>
                </div>
            </div>
            

                <!-- Left-aligned Date Pickers -->
                <div class="d-flex align-items-center mb-2">
                    <!-- Left-aligned date pickers -->
                    <div class="me-5">
                        <button class="btn btn-success search-ob">
                            <i class="fa fa-search"></i> <!-- Font Awesome search icon -->
                        </button>
                        <input type="text" class="form-control d-inline searchInput" name="searchInput" id="searchInput"  placeholder="Enter Details..." style="width: 500px;">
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
                        <button class="btn btn-warning btn-pdf-leave">Generate PDF</button>
                    </div>
                </div>

            <div class="table-responsive">
                <table class="table table-bordereless table-hover table-striped">
                    <thead>
                    <tr>
                            <th style="width: 2%; background-color: #00971e; color: white;">#</th>
                            <th style=" background-color: #00971e; color: white;">ALA No.</th>
                            <th style="background-color: #00971e; color: white;">Name</th>
                            <th style=" background-color: #00971e; color: white;">File Date</th>
                            <th style=" background-color: #00971e; color: white;">Type of Leave</th>
                            <th  style=" background-color: #00971e; color: white;">Leave Details</th>
                            <th style="background-color: #00971e; color: white;">Inclusive Dates</th>
                            <th style="width: 3%; background-color: #00971e; color: white;">Days</th>
                            <th style="width: 6%; background-color: #00971e; color: white;">Status</th>
                            <th style="background-color: #00971e; color: white;">Action</th> 
                        </tr>
                    </thead>
                    <tbody id="leavereport">

                    </tbody>
                </table>
                    <nav>
                        <ul class="pagination justify-content-end"  id="paginated"></ul>
                    </nav>
            </div>
        </div>
    </div>

    <!-- Side Panel -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="leaveDetailsPanel">
        <div class="offcanvas-header border-bottom">
            <h5 class="fw-bold offcanvas-title"></h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-3">
            <div id="leaveDetailsContent">
            <p class="text-muted">Click a row to view details.</p>
            </div>
        </div>
        <div class="offcanvas-footer border-top p-2 text-end">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="offcanvas">Close</button>
        </div>
    </div>


<div class="modal fade" id="leaveCreditsModal" tabindex="-1" aria-labelledby="leaveCreditsLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
    
      <div class="modal-header">
        <h5 class="modal-title" id="leaveCreditsModalLabel">Leave Credits</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <div class="modal-body">
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>Leave Type</th>
              <th>Credits</th>
            </tr>
          </thead>
          <tbody id="leaveCreditsBody">
            <!-- Data will be populated via JavaScript -->
          </tbody>
        </table>
      </div>
      
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
      
    </div>
  </div>
</div>

<!-- Edit Approved Leave Modal -->
<div class="modal fade" id="editLeaveModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">Edit Inclusive Dates</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <form id="editLeaveForm">

          <input type="hidden" id="edit_leave_seq">

          <!-- Inclusive Dates Picker -->
          <div class="mb-3">
            <label for="inclusiveDates">
              Inclusive Dates 
              <i style="font-size: 12px;">
                (Select start date, reopen picker, hold Shift, select end date)
              </i>
            </label>

            <div class="d-flex align-items-center gap-2">
              <button type="button" id="openCalendarEdit" class="btn btn-outline-secondary">
                <i class="bi bi-calendar3"></i>
              </button>

              <input type="text" id="inclusiveDatesEdit"
                     class="form-control inclusiveDatesEdit"
                     placeholder="Selected dates will appear here"
                     readonly>

              <button type="button" id="clearDatesEdit"  class="btn btn-danger clearDatesEdit">
                <i class="bi bi-x-circle"></i>
              </button>
            </div>
          </div>

          <div class="mb-3">
            <label>Number of Working Days Applied</label>
            <input type="number" id="workingDaysCountEdit" 
                   class="form-control workingDaysCountEdit"
                   readonly>
          </div>

          <div id="editLeaveMessage" class="text-danger small"></div>

        </form>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary"
                data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary"
                id="saveEditLeave">Save Changes</button>
      </div>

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
</body>