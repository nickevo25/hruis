<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['emp_id'])) {
    header("Location: hris.php");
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
<title>HRIS | Leave</title>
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
    color: white ;
    transition: all 0.3s ease-in-out;
}
.nav-link:hover, 
.nav-link:focus {
    background-color: white ;
    color: black ;
}
.nav-link.active, 
.nav-link[aria-current="page"]{
    background-color: white ;
    color: black ;
}
.modal-header {
    background-color: green;
    color: white;
}
.modal-footer {
    background-color: green;
    color: white;
}
 .transparent-card {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(5px);
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s ease-in-out;
}
.transparent-card {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s ease-in-out;
    text-align: center;
}
.transparent-card:hover {
    transform: scale(1.05);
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
.nav-btn:hover {
    border-color: white;
    background-color: white;
    color: black !important;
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
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
  <div class="container-fluid ms-5">
        <div class="navbar-header d-flex align-items-center">
            <a class="navbar-brand navbar-link d-flex align-items-center" href="#">
                <img src="<?= asset('images/Philogo.png'); ?>" id="logo" class="me-2">
                <strong class="text-white">PRO 8 Human Resource Unit</strong>
                <span class="badge bg-dark ms-2 align-middle" style="font-size:10px;">V1.1</span>
            </a>
        </div>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <div class="ms-auto me-5 d-flex align-items-center gap-3">
            <a class="btn nav-btn" href="../views/home.php">Home</a>
      </div>
    </div>
  </div>
</nav>
<div class="mt-5" style=" background-image: url('<?= asset('images/sk2.png'); ?>'); background-size: contain; background-repeat: no-repeat; height: 65vh; width: 100%;">
    <div class="container d-flex justify-content-center align-items-center">
        <div class="row g-4 w-75 mt-5">
            <div class="col-md-6 d-flex">
                <div class="transparent-card w-100">
                    <div>
                        <i class="fa fa-file-alt card-icon"></i>
                        <h2 class="card-title">File Leave Application</h2>
                        <p class="card-text">Submit a leave request and check the status of your application.</p>
                    </div>
                    <a href="../views/file_leave.php" class="btn btn-custom mt-3 file-leave">File Leave</a>
                </div>
            </div>
            <div class="col-md-6 d-flex">
                <div class="transparent-card w-100">
                    <div>
                        <i class="fa fa-calendar-check card-icon"></i>
                        <h2 class="card-title">View Leave Details</h2>
                        <p class="card-text">Check your available leave credits and track your leave history.</p>
                    </div>
                    <a href="../views/user_leave_details.php" class="btn btn-custom mt-3">View Details</a>
                </div>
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
    var userEmpId = "<?php echo $_SESSION['emp_id']; ?>";
</script>
<script src="<?= asset('js/litepicker.js'); ?>"></script>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/script4.js'); ?>"></script>  
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
</body>