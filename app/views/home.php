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
    // Still allow access but control menu display below
    $emp_id   = $_SESSION['emp_id'];
    $uname    = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
    $type      = $_SESSION['type'];
    $emp_status = $_SESSION['emp_status'];
    $office = $_SESSION['office_name'];
    $photo_path = $_SESSION['photo_path'];
} else {
    $emp_id   = $_SESSION['emp_id'];
    $uname    = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
    $type      = $_SESSION['type'];
    $emp_status = $_SESSION['emp_status'];
    $office = $_SESSION['office_name'];
    $photo_path = $_SESSION['photo_path'];
}  

// JavaScript to prevent going back to the login page
echo '<script>
    history.pushState(null, null, location.href);
    window.onpopstate = function () {
        history.go(1);
    };
</script>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" href="<?= asset('images/phlogo.png'); ?>">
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
    .logout-btn i {
        color: white;
    }
    .modal-body {
        overflow-y: auto; /* Enable scrolling when content is too long */
        max-height: 80vh; /* Adjust this value as needed */
    }
    .modal-content {
        max-height: 100vh; /* Prevent modal from going off-screen */
        overflow: hidden; /* Prevent content from breaking */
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
    .nav-btn {
        color: white !important;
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
    .dark section {
        font-family: 'Poppins', sans-serif;
    }
    .nav-profile-photo {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    }
</style>

</head>
<body>

    <nav class="navbar">
    <div class="container-fluid ms-2">

        <!-- Logo + Title -->
        <div class="navbar-header d-flex align-items-center">
            <a class="navbar-brand navbar-link d-flex align-items-center" href="home.php">
                <img src="<?= asset('images/Philogo.png'); ?>" id="logo" class="me-2">
                <strong class="text-white">PRO 8 Human Resource Unit</strong>
                <span class="badge bg-dark ms-2 align-middle" style="font-size:10px;">V1.1</span>
            </a>
        </div>

        <!-- NAV ITEMS -->
        <div class="nav d-flex align-items-center">

            <!-- HOME -->
            <div class="me-3">
                <a class="btn nav-btn" href="../views/home.php">Home</a>
            </div>

            <?php if ($user_type === 'Super Admin'): ?>
            <div class="me-3">
                <button class="btn nav-btn open-ob-modal" data-type="2" data-bs-target="#modal1" data-bs-toggle="modal">
                    OB Slip
                </button>
            </div>
            <?php endif; ?>

            <!-- REQUESTS DROPDOWN -->
            <div class="dropdown me-3">
                <button class="btn nav-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    Requests
                </button>

                <ul class="dropdown-menu">

                    <!-- Generate Pass Slip -->
                    <li>
                        <button class="dropdown-item action-btn" 
                            data-action="generate" 
                            data-module="passSlip" 
                            data-empid="<?= htmlspecialchars($_SESSION['emp_id']) ?>">
                            Generate Pass Slip
                        </button>
                    </li>

                    <!-- File Leave (CASUAL/REGULAR) -->
                    <?php if (($user_type === 'User' && ($emp_status === 'CASUAL' || $emp_status === 'REGULAR')) 
                        || ($user_type === 'Super Admin' && ($emp_status === 'CASUAL' || $emp_status === 'REGULAR')) 
                        || ($user_type === 'Admin' && ($emp_status === 'CASUAL' || $emp_status === 'REGULAR'))): ?>
                        <li><a class="dropdown-item" href="../views/leave.php">File Leave</a></li>
                    <?php endif; ?>

                    <!-- File NOA (JOC) -->
                    <?php if (($user_type === 'User' && $emp_status == 'JOC') 
                        || ($user_type === 'Admin' && $emp_status == 'JOC')
                        || ($user_type === 'Super Admin' && ($emp_status === 'JOC'))): ?>
                        <li><a class="dropdown-item" href="../views/noa.php">File NOA</a></li>
                    <?php endif; ?>

                    <!-- OB Slip (Admin/User) -->
                    <li>
                        <button class="dropdown-item open-ob-modal" data-type="1" data-bs-target="#modal1" data-bs-toggle="modal">
                            OB Slip
                        </button>
                    </li>

                    <!-- ✅ NEW: CPO (Travel Authority) -->
                    <?php if ($user_type === 'Super Admin' || $user_type === 'Admin'): ?>
                        <li><a class="dropdown-item" href="../views/cpo_form.php">CPO</a></li>
                    <?php endif; ?>

                    <!-- OB Slip (Admin/Super Admin only) -->
                    <?php if ($user_type === 'Super Admin'): ?>
                        <li><a class="dropdown-item" href="../views/overtime.php">OT</a></li>
                    <?php endif; ?>

                </ul>
            </div>

            <!-- PERFORMANCE DROPDOWN -->
            <div class="dropdown me-3">
                <button class="btn nav-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    SPMS
                </button>

                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="../views/IPS.php">IPS Scorecard</a></li>
                    <li><a class="dropdown-item" href="../views/ips_view.php">View IPS</a></li>
                </ul>
            </div>

            <?php if ($user_type === 'Super Admin'): ?>
            <div class="me-3">
                <a class="btn nav-btn" href="../views/userlogs.php">Admin</a>
            </div>
            <?php endif; ?>

            <?php if ($user_type === 'Admin'): ?>
                    <div class="me-3">
                        <a class="btn nav-btn" href="../views/obreport.php">Admin</a>
                    </div>
            <?php endif; ?>


            <!-- PROFILE DROPDOWN -->
            <div class="dropdown me-3" id="app">
                <button class="btn nav-btn dropdown-toggle bg-transparent" 
                        type="button" data-bs-toggle="dropdown">

                    <!-- If photo exists -->
                    <template v-if="hasPhoto">
                        <img :src="photoPath"
                            @error="handleImageError"
                            style="width:40px;height:40px;border-radius:50%;object-fit:cover;">
                    </template>

                    <!-- If NO photo -->
                    <template v-else>
                        <i class="bi bi-person-circle" style="font-size:1.5rem;"></i>
                    </template>
                </button>

                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="../views/profile.php?empId=<?= $_SESSION['emp_id'] ?>&context=solo">
                            Profile
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#loginCredentialsModal">
                            Login Credentials
                        </a>
                    </li>
                    <li><button class="dropdown-item logout-btn">Log Out</button></li>
                </ul>
            </div>

        </div>
    </div>
</nav>
    
<!-- LOGIN CREDENTIALS MODAL -->
<div class="modal fade" id="loginCredentialsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content shadow-lg border-0">

            <!-- Header -->
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Login Credentials</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <!-- Body -->
            <div class="modal-body">

                <!-- USERNAME SECTION -->
                <div class="mb-4">
                    <label class="form-label fw-semibold">Username</label>

                    <div class="input-group">
                        <input type="text" class="form-control" id="username" name="username"
                               placeholder="Enter new username" required>
                        <button class="btn btn-primary" type="button" id="updateUsernameBtn">
                            Update
                        </button>
                    </div>

                    <!-- Hidden fields (unchanged) -->
                    <input type="hidden" id="emp-id" name="emp-id" value="<?= $emp_id ?>">
                    <input type="hidden" id="user-type" name="user-type" value="<?= $user_type ?>">
                </div>

                <hr>

                <!-- PASSWORD SECTION -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password</label>

                    <div class="input-group position-relative">
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Enter new password">

                        <span class="input-group-text bg-white" style="cursor:pointer;" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </span>

                        <button class="btn btn-warning" type="button" id="updatePasswordBtn">
                            Change
                        </button>
                    </div>

                    <small class="text-muted">
                        Leave blank if you do not want to update the password.
                    </small>
                </div>

            </div>

        </div>
    </div>
</div>


<div class="modal fade" id="modal1" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title w-100 text-center">Official Business Slip</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <div class="profile-header mb-2">
          <h6 class="text-success">Employee Profile (Select an Office first before the names)</h6>
        </div>

        <div class="mb-3">
          <label>🔻 Select Office:</label>
          <select class="form-control officeDropdown" name="office" id="officeDropdown"></select>
          <input type="hidden" class="form-control office-code" name="office-code" id="office-code" disabled>
          <input type="hidden" class="form-control head" name="head" id="head" disabled>
          <input type="hidden" class="form-control id" name="emp-id" id="emp-id" disabled>
        </div>

        <div class="mb-3">
          <label>🔻 Select Employee:</label>
          <div class="d-flex gap-2">
            <select class="form-control name-dropdown" name="name" id="name-dropdown">
              <option value="" disabled selected>Select Name</option>
            </select>
            <button class="btn btn-warning btn-sm btn-adds text-black">Add Employee</button>
          </div>
        </div>

        <div>
          <h6>🏢 <strong>Employees:</strong></h6>
          <p class="mb-1">Employees (Max 10):</p>
          <table class="table table-sm" id="employees" style="border: none;"></table>
        </div>

        <div class="mb-3">
          <label>📅 <strong>OB Date: From and To</strong></label>
          <div class="d-flex gap-2">
            <input type="date" class="form-control ob-date-from" name="ob-date-from">
            <input type="date" class="form-control ob-date-to" name="ob-date-to">
          </div>
          <input type="hidden" class="form-control type" name="type" id="type" value="2" disabled>
        </div>

        <div class="mb-3">
          <label>📌 <strong>Destination and Number of Hours</strong></label>
          <div class="d-flex gap-2">
            <input type="text" placeholder="Destination" class="form-control destination" name="destination" oninput="this.value = this.value.toUpperCase();">
            <input type="text" placeholder="Hours/Days" class="form-control num_hrs" name="num_hrs" oninput="this.value = this.value.toUpperCase();">
          </div>
        </div>

        <div class="mb-3">
          <label>🎯 <strong>Purpose of Travel:</strong></label>
          <textarea class="form-control purpose" rows="2" placeholder="Enter purpose here" name="purpose" oninput="this.value = this.value.toUpperCase();"></textarea>
        </div>

        <div class="mb-3">
          <label>🚗 <strong>Mode of Transportation:</strong></label><br>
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
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary btn-generate">Generate</button>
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
        <!--<button type="button" class="btn btn-success btn-lg" href="addapplicant.php"  style="color:white" disabled>Apply for Job Vacancies</button>-->
                


                

                    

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
                    <p class="company-name">HRUIS © 2024 by John Lloyd F. Garrido Co-Developed by: Danico Insigne</p>
                    <br>
                </div>
                <div class="col-md-4 col-sm-6 footer-contacts">
                    <div><span class="fa fa-map-marker footer-contacts-icon"> </span>
                        <p><span class="new-line-span" style="color:white">Congressman Mate Avenue, Bgrgy 91, Abucay,</span> Tacloban City</p>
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
                    <p>Philhealth MSD-HRU is a ___________________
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
<script src="<?= asset('js/vue.global.prod.js') ?>"></script>
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/script2.js'); ?>"></script>  
<script>const USERTYPE = "<?= $user_type ?>";</script>
<script>const USER_OFFICE = "<?= $office ?>";</script>
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script> const ASSET_URL = "<?= ASSET_URL ?>";</script>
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

    const app = Vue.createApp({
    data() {
        return {
            photoPath: "<?= $_SESSION['photo_path'] ?? '' ?>" 
                ? ASSET_URL + "/<?= $_SESSION['photo_path'] ?>" 
                : "",
        };
    },
    computed: {
        hasPhoto() {
            return this.photoPath !== "";
        }
    },
    methods: {
        handleImageError() {
            // If photo cannot load → switch to icon
            this.photoPath = "";
        }
    }
}).mount("#app");
</script>
</body>