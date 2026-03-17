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
<title>HRIS | File Leave</title>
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
@font-face {
    font-family: 'Poppins';
    src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
    font-weight: 400;
    font-style: normal;
}
body {
    font-family: 'Poppins', sans-serif;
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
            <a href="leave.php" class="btn btn-success">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
  </div>
</nav>

<div class="container mt-1">
  <div class="transition-wrapper" id="form-guideline-wrapper">

  <div class="guideline-container card mt-5 cardy" id="guideline-box" style="display: none;">
    <div class="card-header bg-primary text-white">
        Guidelines for Recommending and Approving Officers
    </div>
    <div class="card-body">
        <h5 class="card-title">Based on Type of Leave and Duration</h5>
        
        <div class="accordion" id="leaveAccordion">
            <!-- Vacation Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingVacation">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseVacation" aria-expanded="false" aria-controls="collapseVacation">
                        Vacation Leave
                    </button>
                </h2>
                <div id="collapseVacation" class="accordion-collapse collapse" aria-labelledby="headingVacation" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> R1: RVP <b>|</b> Approving: Area VP</li>
                            <li><strong>30+ Working Days:</strong> R1: RVP <b>|</b> R2: Area VP <b>|</b> Approving: EVP & COO</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Mandatory/Forced Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingMandatory">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMandatory" aria-expanded="false" aria-controls="collapseMandatory">
                        Mandatory/Forced Leave
                    </button>
                </h2>
                <div id="collapseMandatory" class="accordion-collapse collapse" aria-labelledby="headingMandatory" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> —</li>
                            <li><strong>30+ Working Days:</strong> —</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Sick Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingSick">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSick" aria-expanded="false" aria-controls="collapseSick">
                        Sick Leave
                    </button>
                </h2>
                <div id="collapseSick" class="accordion-collapse collapse" aria-labelledby="headingSick" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> R1: RVP <b>|</b> Approving: Area VP</li>
                            <li><strong>30+ Working Days:</strong> R1: RVP <b>|</b> R2: Area VP <b>|</b> Approving: EVP & COO</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Maternity Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingMaternity">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMaternity" aria-expanded="false" aria-controls="collapseMaternity">
                        Maternity Leave
                    </button>
                </h2>
                <div id="collapseMaternity" class="accordion-collapse collapse" aria-labelledby="headingMaternity" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>30+ Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Paternity Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingPaternity">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePaternity" aria-expanded="false" aria-controls="collapsePaternity">
                        Paternity Leave
                    </button>
                </h2>
                <div id="collapsePaternity" class="accordion-collapse collapse" aria-labelledby="headingPaternity" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> —</li>
                            <li><strong>30+ Working Days:</strong> —</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Special Privilege Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingSpecialPrivilege">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSpecialPrivilege" aria-expanded="false" aria-controls="collapseSpecialPrivilege">
                        Special Privilege Leave
                    </button>
                </h2>
                <div id="collapseSpecialPrivilege" class="accordion-collapse collapse" aria-labelledby="headingSpecialPrivilege" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> —</li>
                            <li><strong>30+ Working Days:</strong> —</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Solo Parent Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingSoloParent">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSoloParent" aria-expanded="false" aria-controls="collapseSoloParent">
                        Solo Parent Leave
                    </button>
                </h2>
                <div id="collapseSoloParent" class="accordion-collapse collapse" aria-labelledby="headingSoloParent" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> —</li>
                            <li><strong>30+ Working Days:</strong> —</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Study Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingStudy">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseStudy" aria-expanded="false" aria-controls="collapseStudy">
                        Study Leave
                    </button>
                </h2>
                <div id="collapseStudy" class="accordion-collapse collapse" aria-labelledby="headingStudy" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                            <li><strong>8–29 Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                            <li><strong>30+ Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 10-Day VAWC Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingVAWC">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseVAWC" aria-expanded="false" aria-controls="collapseVAWC">
                        10-Day VAWC Leave
                    </button>
                </h2>
                <div id="collapseVAWC" class="accordion-collapse collapse" aria-labelledby="headingVAWC" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>30+ Working Days:</strong> —</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Rehabilitation Privilege -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingRehabilitation">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRehabilitation" aria-expanded="false" aria-controls="collapseRehabilitation">
                        Rehabilitation Privilege
                    </button>
                </h2>
                <div id="collapseRehabilitation" class="accordion-collapse collapse" aria-labelledby="headingRehabilitation" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                            <li><strong>8–29 Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                            <li><strong>30+ Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Special Leave Benefits for Women -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingWomen">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseWomen" aria-expanded="false" aria-controls="collapseWomen">
                        Special Leave Benefits for Women (RA 9710)
                    </button>
                </h2>
                <div id="collapseWomen" class="accordion-collapse collapse" aria-labelledby="headingWomen" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>30+ Working Days:</strong> —</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Special Emergency Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingEmergency">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEmergency" aria-expanded="false" aria-controls="collapseEmergency">
                        Special Emergency (Calamity) Leave
                    </button>
                </h2>
                <div id="collapseEmergency" class="accordion-collapse collapse" aria-labelledby="headingEmergency" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> —</li>
                            <li><strong>30+ Working Days:</strong> —</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Adoption Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingAdoption">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAdoption" aria-expanded="false" aria-controls="collapseAdoption">
                        Adoption Leave
                    </button>
                </h2>
                <div id="collapseAdoption" class="accordion-collapse collapse" aria-labelledby="headingAdoption" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>30+ Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Monetization of Leave Credits -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingMonetization">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMonetization" aria-expanded="false" aria-controls="collapseMonetization">
                        Monetization of Leave Credits
                    </button>
                </h2>
                <div id="collapseMonetization" class="accordion-collapse collapse" aria-labelledby="headingMonetization" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>8–29 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>30 Working Days:</strong> R1: Division Chief <b>|</b> Approving: RVP</li>
                            <li><strong>Note:</strong> For more than 30 days, R1 is RVP and Approving is Area VP</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Terminal Leave -->
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingTerminal">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTerminal" aria-expanded="false" aria-controls="collapseTerminal">
                        Terminal Leave
                    </button>
                </h2>
                <div id="collapseTerminal" class="accordion-collapse collapse" aria-labelledby="headingTerminal" data-bs-parent="#leaveAccordion">
                    <div class="accordion-body">
                        <ul>
                            <li><strong>1–7 Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                            <li><strong>8–29 Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                            <li><strong>30+ Working Days:</strong> R1: RVP <b>|</b> Approving: EVP & COO</li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="form-container flex-grow-1">
                <h3 class="text-center text-dark">Leave Application Form</h3>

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
                        <label>Leave Type</label>
                        <select class="form-control leave-type" id="leave-type">
                            <option value="" selected disabled>Select Leave Type</option>
                            <option value="Vacation Leave">Vacation Leave (Sec. 51, Rule XVI, Omnibus Rules Implementing E.O No.292)</option>
                            <option value="Mandatory/Force Leave">Mandatory/Force Leave (Sec. 25, Rule XVI, Omnibus Rules Implementing E.O No.292)</option>
                            <option value="Sick Leave">Sick Leave (Sec. 43, Rule XVI, Omnibus Rules Implementing E.O No.292)</option>
                            <option value="Maternity Leave">Maternity Leave (R.A. No. 11210 / IRR issued by CSC, DOLE and SSS)</option>
                            <option value="Paternity Leave">Paternity Leave (R.A. No. 8187 / CSC MC No. 71, s. 1998, as amended)</option>
                            <option value="Special Privilege Leave">Special Privilege Leave (Sec. 21, Rule XVI, Omnibus Rules Implementing E.O No.292)</option>
                            <option value="Wellness Leave">Wellness Leave (R.A. No. 11036 / CSC Resolution No. 2501292, s. 2025)</option>
                            <option value="Solo Parent Leave">Solo Parent Leave (RA No. 8972 / CSC MC No. 8, s. 2004)</option>
                            <option value="Study Leave">Study Leave (Sec. 68, Rule XVI, Omnibus Rules Implementing E.O No.292)</option>
                            <option value="10-Day VAWC Leave">10-Day VAWC Leave (RA No. 9262 / CSC MC No. 15, s. 2005)</option>
                            <option value="Rehabilitation Privilege">Rehabilitation Privilege (Sec. 55, Rule XVI, Omnibus Rules Implementing E.O No.292)</option>
                            <option value="Special Leave Benefits for Women">Special Leave Benefits for Women (RA No. 9710 / CSC MC No. 25, s. 2010)</option>
                            <option value="Special Emergency (Calamity) Leave">Special Emergency (Calamity) Leave (CSC MC No. 2, s. 2012, as amended)</option>
                            <option value="Adoption Leave">Adoption Leave (R.A. No. 8552)</option>
                            <option value="Others" >Others</option>
                        </select>
                    </div>

                    <!-- Vacation/Special Privilege Leave Details -->
                    <div id="vacay" class="mb-3" style="display: none;">
                        <label>In case of Vacation/Special Privilege Leave:</label>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="checkbox" id="withinPH">
                            <label class="form-check-label me-2" for="withinPH">
                                Within the Philippines:
                            </label>
                            <input type="text" class="form-control form-control-sm" id="withinPH-details" placeholder="Enter location" style="max-width: 300px;" disabled oninput="this.value = this.value.toUpperCase();">
                        </div>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="checkbox" id="abroad">
                            <label class="form-check-label me-2" for="abroad">
                                Abroad (Specify):
                            </label>
                            <input type="text" class="form-control form-control-sm" id="abroad-details" placeholder="Enter location" style="max-width: 300px;" disabled oninput="this.value = this.value.toUpperCase();">
                        </div>
                    </div>

                    <div id="sick" class="mb-3" style="display: none;">
                        <label>In case of Sick Leave:</label>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="checkbox" id="inHospital">
                            <label class="form-check-label me-2" for="inHospital">
                                In Hospital (Specify Illness):
                            </label>
                            <input type="text" class="form-control form-control-sm" id="inHospital-details" placeholder="Specify Illness" style="max-width: 300px;" disabled oninput="this.value = this.value.toUpperCase();">
                        </div>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="checkbox" id="outPatient">
                            <label class="form-check-label me-2" for="utPatient">
                                Out Patient (Specify Illness):
                            </label>
                            <input type="text" class="form-control form-control-sm" id="outPatient-details" placeholder="Specify Illness" style="max-width: 300px;" disabled oninput="this.value = this.value.toUpperCase();">
                        </div>
                    </div>

                    <div id="special" class="mb-3" style="display: none;">
                        <label>In case of Special Leave Benefits for Women (Specify Illness):</label>
                        <div class="d-flex align-items-center">
                            <input type="text" class="form-control form-control-sm" id="special-details" placeholder="Specify Illness" style="max-width: 300px;" oninput="this.value = this.value.toUpperCase();">
                        </div>
                    </div>

                    <div id="study" class="mb-3" style="display: none;">
                        <label>In case of Study Leave:</label>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="checkbox" id="study1">
                            <label class="form-check-label me-2" for="study1">
                                Completion of Master's Degree
                            </label>
                        </div>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="checkbox" id="study2">
                            <label class="form-check-label me-2" for="study2">
                                BAR/Board Exam Review
                            </label>
                        </div>
                    </div>

                    <div id="others" class="mb-3" style="display: none;">
                    <div class="mt-2" id="other-specify" style="display: none;">
                            <label for="otherDetails">Please specify:</label>
                            <input type="text" id="otherDetails" name="others" class="form-control form-control-sm" placeholder="Enter details" oninput="this.value = this.value.toUpperCase();">
                    </div>
                    <label>Other Purpose:</label>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="checkbox" id="money">
                            <label class="form-check-label me-2" for="money">
                                Monetization of Leave Credits:
                            </label>
                        </div>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="checkbox" id="terminal">
                            <label class="form-check-label me-2" for="terminal">
                                Terminal Leave:
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="inclusiveDates">Inclusive Dates <i style="font-size: 12px;">(For date range select the start date then open the date picker again and hold shift before selecting the end date)</i></label>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" id="openCalendar" class="btn btn-outline-secondary">
                                <i class="bi bi-calendar3"></i>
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

                    <div id="commutation" class="mb-3">
                        <label>Commutation:</label>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="radio" name="commutation" id="not-req" value="Not Requested">
                            <label class="form-check-label me-2" for="not-req">Not Requested</label>
                        </div>
                        <div class="form-check d-flex align-items-center">
                            <input class="form-check-input me-2" type="radio" name="commutation" id="req" value="Requested">
                            <label class="form-check-label me-2" for="req">Requested</label>
                        </div>
                    </div>

                    <button class="btn btn-secondary" onclick="prevStep(2)">Previous</button>
                    <button class="btn btn-success float-end" onclick="nextStep(2)">Next</button>
                </div>

                <!-- Step 3: Additional Information -->
                <div class="step" id="step-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5>Step 3: Additional Information</h5>
                        <button class="btn btn-info btn-sm" id="toggle-guideline">Show Guidelines</button>
                    </div>

                    <div class="mb-3" id="reco-container">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="reco-officer-1">Recommending Officer 1</label>
                                <select class="form-select" id="reco-officer-1"></select>
                                <input type="hidden" id="reco-keyname1" value="">
                            </div>
                            <div class="col-md-6" id="reco-officer-2-wrapper">
                                <label for="reco-officer-2">Recommending Officer 2</label>
                                <select class="form-select" id="reco-officer-2"></select>
                                <input type="hidden" id="reco-keyname2" value="">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>Approving Officer</label>
                        <select class="form-select" id="appro-officer"></select>
                        <input type="hidden" id="appro-keyname" value="">
                        <input type="hidden" id="lwop_confirmed" value="0">
                    </div>

                    <button class="btn btn-secondary" onclick="prevStep(3)">Previous</button>
                    <button id="preview-leave" class="btn btn-warning">Preview</button>
                    <button class="btn btn-primary float-end" id="generate-leave">Submit</button>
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

<!-- Balance warning and submission logic is handled entirely by script4.js -->
</body>
</html>