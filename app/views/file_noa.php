<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['emp_id'])) {
    header("Location:hris.php"); // Redirect if not logged in
    exit();
} else {
    $emp_id = $_SESSION['emp_id'];
    $uname = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}  

// Set dynamic title
if ($user_type === "Super Admin" || $user_type === "Admin") {
    $pageTitle = "HRIS | Super Admin";
} else {
    $pageTitle = "HRIS | NOA";
}
 ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $pageTitle; ?></title>
<link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
<link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/styles.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/Pretty-Footer.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/litepicker.css'); ?>">


<style>
body {
    background: url('<?= asset('images/sk3.png'); ?>') no-repeat;
    height: 100vh;
    background-size: cover;
}

.container {
    flex: 1; /* This ensures the container takes up available space */
    margin-top: 50px; /* Adjust as needed */
    margin-bottom: 50px; /* Adds space before footer */
}

.navbar {
    background-color: green;
}

footer {
    background-color: #727272;
    color: #dfdfdf;
    padding: 20px 0;
    width: 100%;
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
.form-container {
  flex: 1; /* ← Let the form take up available space */
  background: #ffffff;
  border-radius: 10px;
  padding: 40px;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
  transition: margin 0.4s ease, transform 0.4s ease;
  min-width: 0; /* ← Prevent overflow weirdness */
}
.with-guideline .form-container {
    transform: translateX(10px);
}

.step {
    display: none;
}

.step.active {
    display: block;
}

.progress {
    height: 10px;
}
.transition-wrapper {
  display: flex;
  align-items: flex-start;
  gap: .40rem;
  position: relative;
}

.guideline-container {
  width: 410px;
  transform: translateX(-550px);
  transition: transform 0.4s ease;
  font-size: .60rem;
}
.guideline-container.active {
  transform: translateX(0);
}
.table {
    table-layout: auto;
}
.accordion-button {
  padding: 6px 10px; /* smaller top-bottom and side padding */
  font-size: 0.8rem; /* slightly smaller font */
}

.accordion-body {
  padding: 8px 10px; /* smaller inside the body */
  font-size: 0.7rem; /* adjust if needed */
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

<div class="container mt-1">
  <div class="transition-wrapper" id="form-guideline-wrapper">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="form-container flex-grow-1">
                <h3 class="text-center text-dark">Notice of Absence Form</h3>

                <!-- Progress Bar -->
                <div class="progress mb-4">
                    <div id="progress-bar" class="progress-bar bg-success" style="width: 33%;"></div>
                </div>
 
                <!-- Step 1: Personal Information -->
                <div class="step active" id="step-1">
                    <h5>Step 1: Personal Information</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Office</label>
                            <input type="text" class="form-control" name="office" id="office" value="" readonly>
                            <input type="hidden" name="office-code" id="office-code" value="" disabled>
                            <input type="hidden" name="emp-id" id="emp-id" value="" disabled>
                            <input type="hidden" name="unit-name" id="unit-name" value="" disabled>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Name</label>
                            <input type="text" class="form-control" name="name" id="name" value="" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>ID no.</label>
                            <input type="text" class="form-control" id="id-no" placeholder="ID Number" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Position</label>
                            <input type="text" class="form-control" id="position" placeholder="Position" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Salary Grade</label>
                            <input type="text" class="form-control" id="salary" placeholder="Enter Salary" readonly>
                        </div>
                    </div>

                    <button class="btn btn-success float-end" onclick="nextStep(1)">Next</button>
                </div>

                <!-- Step 2: Leave Details -->
                <div class="step" id="step-2">
                    <h5>Step 2: Details of Application</h5>
                    <div class="mb-3">
                        <label>Nature of Absence</label>
                        <select class="form-control leave-type" id="leave-type">
                            <option value="" selected disabled>Select Leave Type</option>
                            <option value="Vacation Leave">Vacation Leave</option>
                            <option value="Sick Leave">Sick Leave</option>
                            <option value="Maternity Leave">Maternity Leave</option>
                            <option value="Others" >Others</option>
                        </select>
                    </div>

                    <div id="others" class="mb-3" style="display: none;">
                    <div class="mt-2" id="other-specify" style="display: none;">
                            <label for="otherDetails">Please specify:</label>
                            <input type="text" id="otherDetails" name="others" class="form-control form-control-sm" placeholder="Enter details" oninput="this.value = this.value.toUpperCase();">
                    </div>
                    </div>

                    <div class="mb-3">
                        <label for="inclusiveDates">Inclusive Dates <i style="font-size: 12px;">(For date range select the start date then open the date picker again and hold shift before selecting the end date)</i></label>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" id="openCalendar" class="btn btn-outline-secondary">
                                <i class="bi bi-calendar3"></i> <!-- Bootstrap Icons -->
                            </button>
                            <input type="text" id="inclusiveDates" class="form-control" placeholder="Selected dates will appear here" readonly>
                            <button type="button" id="clearDates" class="btn btn-danger">
                                <i class="bi bi-x-circle"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>Number of Working Days Applied</label>
                        <input type="number" id="workingDaysCount" class="form-control" readonly>
                    </div>

                    <button class="btn btn-secondary" onclick="prevStep(2)">Previous</button>
                    <button class="btn btn-primary float-end" id="generate-noa">Submit</button>
                </div>

            </div>
        </div>
    </div>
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



<footer>
<div class="d-flex justify-content-center align-items-center" style="background-color: #727272; color: #dfdfdf;">
        <div class="container text-center mt-3">
            <h1>Philheath PRO 8 MSD-HRU</h1>
            <div class="row">
                <div class="col-md-4 item"><i class="fa fa-eye"></i>
                    <h2>Vision</h2>
                    <p>"Bawat Filipino, Miyembro,"</p>
                    <p>"Bawat Miyembro, Protektado"</p>
                    <p>"Kalusugan ng Lahat, Segurado"</p>
                </div>
                <div class="col-md-4 item"><i class="fa fa-star"></i>
                    <h2>Mission</h2>
                    <p>"Benepisyong Pangkalusugang Sapat at De-kalidad para sa Lahat"</p>
                </div>
                <div class="col-md-4 item"><i class="fa fa-heart"></i>
                    <h2>Core Values</h2>
                    <p>Integridad</p>
                    <p>Inobasyon</p>
                    <p>Agarang Serbisyo</p>
                    <p>Taos-Pusong Paglilingkod</p>
                    <p>Pagmamalasakit</p>
                    <p>Angkop na Benepisyo</p>
                    <p>Panlipunang Pagkakabuklod</p>
                    
                </div>
            </div>
        </div>
</div>
</footer>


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