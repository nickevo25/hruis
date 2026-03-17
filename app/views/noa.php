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
 /* Transparent Cards */
 .transparent-card {
    background: rgba(255, 255, 255, 0.2); /* White with 20% transparency */
    backdrop-filter: blur(5px); /* Glassmorphism effect */
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s ease-in-out;
}

.transparent-card {
    background: rgba(255, 255, 255, 0.2); /* Semi-transparent white */
    backdrop-filter: blur(10px); /* Frosted glass effect */
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s ease-in-out;
    text-align: center;
}
.transparent-card:hover {
    transform: scale(1.05); /* Zoom effect on hover */
}

.card-title {
    color: #454545;
    font-weight: bold;
    margin-top: 15px;
}
.card-text {
    color: #454545;
}

.card-icon {
    font-size: 3rem;
    color: #454545;
}

.btn-custom {
    background: rgba(255, 255, 255, 0.3);
    border: none;
    color: #454545;
    padding: 10px 15px;
    border-radius: 8px;
    transition: 0.3s;
}

.btn-custom:hover {
    background: rgba(255, 255, 255, 0.5);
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
                <a class="nav-link" data-bs-toggle="modal" data-bs-target="#accountModal" href="#">Manage Account</a>
            </li>
        </ul>
        <!-- User Greeting and Logout -->
      <div class="ms-auto me-5 d-flex align-items-center gap-3">
        <span class="text-white fw-semibold">
          👋 Hello, <?php echo htmlspecialchars($uname); ?>
        </span>
            <!-- Back button for admin/super admin -->
            <a href="home.php"> <!-- Replace with actual back destination -->
                <i class="fas fa-backward" style="color: white;"></i>
            </a>
      </div>
    </div>
  </div>
</nav>

<div class="mt-5" style=" background-image: url('<?= asset('images/sk2.png'); ?>'); background-size: contain; background-repeat: no-repeat; height: 65vh; width: 100%;">
    <div class="container d-flex justify-content-center align-items-center">
        <div class="row g-4 w-75 mt-5">
            <!-- File Leave Application Card -->
            <div class="col-md-6 d-flex">
                <div class="transparent-card w-100">
                    <div>
                        <i class="fa fa-file-alt card-icon"></i>
                        <h2 class="card-title">File Notice of Absence</h2>
                        <p class="card-text">Submit a NoA and check the status of your application.</p>
                    </div>
                    <a href="../views/file_noa.php" class="btn btn-custom mt-3 file-leave">File NoA</a>
                </div>
            </div>
            <!-- View Leave Credits Card -->
            <div class="col-md-6 d-flex">
                <div class="transparent-card w-100">
                    <div>
                        <i class="fa fa-calendar-check card-icon"></i>
                        <h2 class="card-title">View NoA Details</h2>
                        <p class="card-text">Check  track your NoA history.</p>
                    </div>
                    <a href="../views/user_noa_details.php" class="btn btn-custom mt-3">View Details</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="accountModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-width">
        <div class="modal-content">
        <div class="modal-header">
            <h1 class="modal-title fs-5" id="exampleModalLabel">Manage Account</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div class="card text-bg-light p-3">
                <div class="title mb-3 fw-bold fs-5">Account Credentials</div>

                <div class="form-group mb-3 row align-items-center">
                    <label for="username" class="col-sm-3 col-form-label">Username:</label>
                    <div class="col-sm-6">
                        <input type="text" class="form-control" name="username" id="username" placeholder="Username" required>
                        <input type="hidden" name="emp-id" id="emp-id" value="<?php echo $emp_id?>">
                        <input type="hidden" name="user-type" id="user-type" value="<?php echo $user_type?>">
                    </div>
                    <div class="col-sm-3">
                        <button type="button" class="btn btn-sm btn-primary w-100" id="updateUsernameBtn">Edit</button>
                    </div>
                </div>

                <div class="form-group mb-2 row align-items-center">
                    <label for="password" class="col-sm-3 col-form-label">Password:</label>
                    <div class="col-sm-6 position-relative">
                        <input type="password" class="form-control" name="password" id="password" placeholder="Password" required>
                        <input type="hidden" name="emp-id" id="emp-id" value="<?php echo $emp_id?>">
                        <input type="hidden" name="user-type" id="user-type" value="<?php echo $user_type?>">
                        <i class="fas fa-eye position-absolute top-50 end-0 translate-middle-y me-3" id="togglePassword" style="cursor: pointer;"></i>
                    </div>
                    <div class="col-sm-3">
                        <button type="button" class="btn btn-sm btn-warning w-100" id="updatePasswordBtn">Change</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
        </div>
        </div>
    </div>
</div>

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



<script>
    var userEmpId = "<?php echo $_SESSION['emp_id']; ?>"; // Now JavaScript knows your emp_id
</script>
<script src="<?= asset('js/litepicker.js'); ?>"></script>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/script4.js'); ?>"></script>  
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
</body>