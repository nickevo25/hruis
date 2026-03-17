<?php
// Load path and DB connection from centralized config
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

 header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");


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
<title>HRUIS | Home</title>


<style>
    .navbar {
        background-color: green;
        padding: 10px 10px 10px 0px;
        color: white;
        border: none;
        font-size: 18px;
    }
    .scrolling-text-container {
        overflow: hidden; /* Ensure the container hides overflow */
    }

    .scrolling-text {
        display: inline-block;
        white-space: nowrap;
        box-sizing: border-box;
        animation: marquee 10s linear infinite;
    }

    @keyframes marquee {
        from {
            transform: translateX(100%);
        }
        to {
            transform: translateX(-100%);
        }
    }
    .profile-header {
        display:inline-flex;
    }
    .profile-headers {
        float: right;
    }
#searchob .modal-dialog  {
    max-width: 85vw; /* or 3000px if you really want a fixed width */
    width: 85vw; /* fallback for older browsers */
}
.modal-body-size  {
    font-size: 13px; /* Adjust this value as needed */
}

.ob-modal {
    max-height: 80vh;
}
.forms a {
    color: white; /* Change link color */
    text-decoration: none; /* Remove underline */
}

.forms a:hover {
    color:rgb(14, 172, 22); /* Change color on hover */
    text-decoration: none;
}
.nav .btn:hover {
    border-color: white;
}
/* Scrollable container for the table */
.table-container {
    max-height: 450px;   /* Limit modal body scroll area */
    overflow-y: auto;    /* Enable vertical scrolling */
}

/* Sticky search bar */
#searchob .search-bar {
    position: sticky;
    top: 0;
    z-index: 1055;
    background: #fff;
}

/* Sticky table header */
thead th {
    text-align: center;
    vertical-align: middle;
    position: sticky;
    top: 0; /* Now relative to the table-container scroll */
    z-index: 2;
    background-color: #f8f9fa;
    font-family: 'Poppins', sans-serif;
    font-size: 15px;
    font-weight: 450;
}

/* Table cell styling */
#obbody tr td {
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
}

/* Sticky pagination */
#pagination {
    position: sticky;
    bottom: 0;
    z-index: 3;
    background-color: #fff;
    padding: 10px 0;
    text-align: center;
    border-top: 1px solid #dee2e6;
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

    <nav class="navbar">
        <div class="container-fluid ms-3 me-3">
            <div class="navbar-header">
                <a class="navbar-brand navbar-link" href="#"> <img src="<?= asset('images/Philogo.png'); ?>" id="logo"><strong style="color:white;">PRO 8 Human Resource Unit</strong> <span class="badge bg-dark" style="font-size:10px; margin-left:5px;">V1.1</span></a>
            </div>
            <div>
                <div class="nav">
                    <div class="me-3">
                        <button class="btn" data-bs-target="#modal" data-bs-toggle="modal" style="color:white">User Login</button>
                    </div>
                    <div>
                        <button class="btn open-ob-modal" data-bs-target="#obmodal" data-type="1" data-bs-toggle="modal" style="color:white">OB Slip</button>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="modal fade" tabindex="-1" id="modal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-center w-100">USER LOG IN</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                    <form action="<?php echo CONTROLLER_URL; ?>/adminreg.php" method="POST">
                        <?php if (isset($error_msg)) { echo $error_msg; } ?>
                        
                        <div class="scrolling-text-container mb-3">
                            <div class="scrolling-text">
                                <span class="text-success">Please enter correct login credentials otherwise you will be redirected to homepage</span>
                            </div>
                        </div>
                        
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label text-end">Username:</label>
                            <div class="col-sm-6">
                                <input type="text" class="form-control" name="UN" placeholder="Enter your username"required>
                            </div>
                        </div>
                        
                        <div class="mb-3 row">
                            <label class="col-sm-4 col-form-label text-end">Password:</label>

                            <!-- parent stays the same -->
                            <div class="col-sm-6 position-relative">
                                <input type="password" class="form-control pe-5 js-password" name="PW" placeholder="Enter your password" required>
                                <i class="bi bi-eye position-absolute top-50 end-0 translate-middle-y me-4 js-toggle-password"
                                    style="cursor:pointer;"></i>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="login">Login</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>



<div class="modal fade" tabindex="-1" id="modal1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-center w-100">Official Business Slip</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body modal-font-size">
                <div class="profile-header mb-3">
                    <h6 class="text-success">Employee Profile (Select an Office first before the names)</h6>
                </div>

                <div class="mb-3">
                    <label class="form-label">🔻 Select Office:</label>
                    <select class="form-control officeDropdown" name="office" id="officeDropdown"></select>
                    <input type="hidden" class="form-control office-code" name="office-code" id="office-code" disabled>
                    <input type="hidden" class="form-control head" name="head" id="head" disabled>
                    <input type="hidden" class="form-control type" name="type" id="type" value="1" disabled>
                    <input type="hidden" class="form-control id" name="emp-id" id="emp-id" disabled>
                </div>

                <div class="mb-3">
                    <label class="form-label">🔻 Select Employee:</label><br>
                    <div class="d-flex gap-2">
                        <select class="form-control name-dropdown w-75" name="name" id="name-dropdown">
                            <option value="" disabled selected>Select Name</option>
                        </select>
                        <button class="btn btn-warning btn-sm btn-adds text-dark">Add Employee</button>
                    </div>
                </div>

                <div class="mb-3">
                    <h5>🏢 <strong>Employees:</strong></h5>
                    <h6>Employees (Max 10):</h6>
                    <table class="table" id="employees" style="border: none;"></table>
                </div>

                <div class="mb-3">
                    <label class="form-label">📅 <strong>OB Date: From and To</strong></label><br>
                    <div class="d-flex gap-2">
                        <input type="date"  class="form-control ob-date-from" name="ob-date-from">
                        <input type="date" class="form-control ob-date-to" name="ob-date-to">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">📅 <strong>Destination and Number of hours</strong></label><br>
                    <div class="d-flex gap-2">
                        <input type="text" placeholder="Destination" class="form-control destination w-75" name="destination" oninput="this.value = this.value.toUpperCase();">
                        <input type="text" placeholder="Hours/Days" class="form-control num_hrs w-25" name="num_hrs" oninput="this.value = this.value.toUpperCase();">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">🎯 <strong>Purpose of Travel:</strong></label>
                    <textarea class="form-control purpose" rows="2" placeholder="Enter purpose here" name="purpose" oninput="this.value = this.value.toUpperCase();"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">🚗 <strong>Mode of Transportation:</strong></label><br>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="mode-of-transport" value="Jeepney/Bus" id="mode1">
                        <label class="form-check-label" for="mode1">Jeepney/Bus</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="mode-of-transport" value="Taxi" id="mode2">
                        <label class="form-check-label" for="mode2">Taxi</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="mode-of-transport" value="Own Car/Vehicle" id="mode3">
                        <label class="form-check-label" for="mode3">Own Car/Vehicle</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="mode-of-transport" value="Government Vehicle" id="mode4">
                        <label class="form-check-label" for="mode4">Gov Vehicle</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger cancel-button" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-generate" type="button">Generate</button>
            </div>
        </div>
    </div>
</div>



<div class="modal fade" tabindex="-1" id="obmodal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                <h5 class="modal-title text-center w-100">OFFICIAL BUSINESS SLIP</h5>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="scrolling-text-container">
                        <div class="scrolling-text">
                            <font color="green">
                                Please choose an option: Generate a new OB slip or search for an existing one.
                            </font>
                        </div>
                    </div>
                </div>
                <div class="row text-center mt-3">
                    <div class="d-grid gap-2 mb-3">
                        <button class="btn btn-success btn-block" data-bs-target="#modal1" data-bs-toggle="modal" data-bs-dismiss="modal">Generate OB Slip</button>
                    </div>
                    <div class="d-grid gap-2 mb-3">
                        <button class="btn btn-primary btn-block" data-bs-target="#searchob" data-bs-toggle="modal" data-bs-dismiss="modal">Search OB Slip</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger" type="button" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" tabindex="-1" id="searchob">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title w-100 text-center">OFFICIAL BUSINESS SLIP SEARCH</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="ob-modal modal-body modal-body-size">

                <!-- Search Bar -->
                <div class="input-group mb-1 gap-2 d-flex align-items-center search-bar">
                    <!-- Search Icon Button -->
                    <button class="btn btn-success search-ob">
                        <i class="fa fa-search"></i>
                    </button>

                    <input type="text" class="form-control" id="searchInput" placeholder="Enter Employee Name or any credentials">

                    <!-- Date Range Pickers -->
                    <input type="date" class="form-control" id="date-from" name="date-from">
                    <input type="date" class="form-control" id="date-to" name="date-to">
                </div>

                <!-- Table -->
                <div class="table-container">
                    <table class="table table-striped table-hover align-middle" id="ob-profile">
                        <thead class="table-success align-middle">
                            <tr>
                                <th class="text-center" style="width: 9%;">OB No.</th>
                                <th class="text-center" style="width: 6%;">ID</th>
                                <th class="text-center" style="width: 15%;">Name</th>
                                <th class="text-center">Office</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center" style="width: 15%;">Destination</th>
                                <th class="text-center">Date from</th>
                                <th class="text-center">Date to</th>
                                <th class="text-center" style="width: 25%;">Purpose</th>
                            </tr>
                        </thead>
                        <tbody id="obbody">
                            <!-- Dynamic rows will be added here -->
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <nav class="text-center">
                    <ul class="pagination justify-content-center" id="pagination"></ul>
                </nav>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

    <br><br>

    <div id="promo" style="background-image: url('<?= asset('images/sk.png'); ?>'); background-size: cover; background-position: center; background-repeat: no-repeat;">
        <div class="jumbotron">
            <h1>PRO 8 Human Resource Unit Information System</h1>
            <br>
            <p>An Information System of Philhealth RO8 MSD-HRU </p>
            <p> that aims to collectively enhance the efficiency and effectiveness of HR operations of Philhealth Regional Office VIII. </p>
            <br>
        <!-- Trigger the modal with a button -->
        <!--<button type="button" class="btn btn-success btn-lg" data-toggle="modal" data-target="#myModal" disabled>Apply for a JOB</button> -->
        
        <!-- Modal -->
        <div class="modal fade" id="myModal" role="dialog">
            <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Welcome Applicant!</h4>
                </div>
                <div class="modal-body">


                  <form action="addapplicant.php" method="POST">
                   <?php if(isset($error_msg)){ echo $error_msg; } ?>
                    <div class="scrolling-text-container">
                    <div class="scrolling-text">
                        <marquee behavior="scroll" direction="left"><font color="green"> If you wish to continue on your Application, please click "Proceed" </marquee>
                    </div>
                    
                    </div>

                    
                </div>
                
                <div class="modal-footer">
                    <button class="btn btn-default" type="button" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-default" data-toggle="modal" data-target="#applicationPeriodModal" data-dismiss="modal">
                        Proceed
                    </button>
                </div>
                </form>
            </div>
            </div>
        </div>
        </div>
    </div>

    <!-- The Modal -->
    <div class="modal" id="applicationPeriodModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <!-- Modal Header -->
                    <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Select Application Period</h4>
                    </div>
                    <!-- Modal Body -->
                    <div class="modal-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                </tr>
                            </thead>
                            <tbody id="applicationPeriods">
                                <!-- Application periods will be inserted here dynamically -->
                            </tbody>
                        </table>
                    </div>
                    <!-- Modal Footer -->
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        </div>

    <br><br>

    <div class="dark-section">
        <div class="container site-section" id="why">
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

    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4 col-sm-6 footer-navigation">
                    <h3>PRO8 Human Resources Unit Information System </h3>
                    <p class="company-name">HRUIS © 2024 by John Lloyd F. Garrido Co-Developed by:Danico Insigne</p>
                    <br>
                </div>
                <div class="col-md-4 col-sm-6 footer-contacts">
                    <div><span class="fa fa-map-marker footer-contacts-icon"> </span>
                        <p><span class="new-line-span" style="color:white">Congressman Mate Avenue, Brgy 91, Abucay,</span> Tacloban City</p>
                    </div>
                    <div><i class="fa fa-phone footer-contacts-icon"></i>
                        <p class="footer-center-info text-left"> 09317611500</p>
                    </div>
                    <div><i class="fa fa-globe footer-contacts-icon"></i>
                        <p>pro8hru@gmail.com</p>
                    </div>
                    <div><i class="fa fa-facebook footer-contacts-icon"></i>
                        <p>facebook.com/PhilHealthRegion8</p>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6 footer-contacts forms">
                    <div>
                        <h4>HRU Forms</h4>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('ApplicationForm.pdf') ?>"  target="_blank">Application Form (Annex D)</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/PersonalDataSheet.zip'); ?>" download>Personal Data Sheet (PDS)</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/WorkExperienceSheet.zip'); ?>" download>Work Experience Sheet</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/SwornDeclarationofRelativesinPhilHealth(2024ISO).pdf'); ?>" target="_blank">Sworn Declaration / identification of Relatives</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/DeclarationofNoConflictofInterest(2024ISO).pdf'); ?>" target="_blank">Declaration of No Conflict of Interest</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/Non-DisclosureAgreement(2024ISO).pdf'); ?>" target="_blank">Non-Disclosure Agreement</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/DTCF-Form-6.zip'); ?>" target="_blank">DTCF Form</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/Explanation-on-Failure-to-Register-Attendance-in-the-Biometrics.pdf'); ?>" target="_blank">Explanation on Failure to Register Attendance in the Biometrics</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/Request-to-Update-Personnel-Records-Form-09042023.zip'); ?>" target="_blank">Request-to-Update-Personnel-Records-Form-</a>
                    </div>
                    <div class="mb-1 ms-1">
                        <a href="<?= form_asset('/Breaktime Pass Slip Form.pdf'); ?>" target="_blank">Breaktime Pass Slip Form</a>
                    </div>
                </div>
                <div class="clearfix visible-sm-block"></div>
                <div class="col-md-4 footer-about">
                    <h4>About Philhealth MSD-HRU</h4>
                    <p>Philhealth MSD-HRU is a unit under the Administrative Services Section of the Management Services Division of Philhealth Regional Office VIII
                    </p>
                </div>

                <form id="feedbackForm">
                    <div class="col-md-4 footer-about">
                        <h4>User Feedback</h4>
                        <h5>Name:</h5>
                        <textarea style="height: 30px; width: 360px; font-size: 15px; color: black;" 
                                name="nick" required></textarea>

                        <h5>Feedback:</h5>
                        <textarea id="feedbackInput" maxlength="255"
                                style="height: 80px; width: 360px; font-size: 12px; color: black;" 
                                name="feedback" required></textarea>
                        <small><span id="charCount">0</span>/255</small>

                        <br><br>
                        <input class="btn btn-primary" type="submit" value="Send">
                    </div>
                </form>

                <div id="responseMessage" style="margin-top: 10px;"></div>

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

<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/script2.js'); ?>"></script> 
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>
    document.getElementById("feedbackInput").addEventListener("input", function () {
        document.getElementById("charCount").textContent = this.value.length;
    });

    document.getElementById("feedbackForm").addEventListener("submit", function (e) {
        e.preventDefault();

        const formData = new FormData(this);

        fetch("<?= url('app/views/feedback.php'); ?>", {
            method: "POST",
            body: formData,
        })
        .then(res => res.text())
        .then(response => {
            document.getElementById("responseMessage").innerHTML =
                `<div style="color:green;">${response}</div>`;
            document.getElementById("feedbackForm").reset();
            document.getElementById("charCount").textContent = "0";
        })
        .catch(error => {
            document.getElementById("responseMessage").innerHTML =
                `<div style="color:red;">Error submitting feedback. Please try again.</div>`;
            console.error("Error:", error);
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
