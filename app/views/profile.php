<?php 
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
session_start();

if (!isset($_SESSION['emp_id'])) {
    header("Location: hris.php"); // Redirect if not logged in
    exit();
} else {
    $emp_id = $_SESSION['emp_id'];
    $uname = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
}

$context = $_GET['context'] ?? '';
 ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HRIS | Super Admin</title>
<link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
<link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
<link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/styles.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/Pretty-Footer.css'); ?>">
<link rel="stylesheet" href="<?= asset('css/cropper.min.css'); ?>">


<style>
.navbar {
    background-color: rgba(255, 255, 255, 1);
    color: black; 
    font-family: 'Poppins';
    src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
    font-weight: 400;
    font-style: normal;
    height: 130px;
}

body {
background-color: rgba(245, 245, 245, 1);
font-family: 'Poppins';
}

@font-face {
    font-family: 'Poppins';
    src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
    font-weight: 400;
    font-style: normal;
}
.muted-line {
  border: 0;
  border-top: 3px solid #ccc;
  opacity: 0.6;
  margin-bottom: 0;
  margin-top: 2rem;
}

</style>

</head>
<body>
<div class="d-flex">
    <?php if ($context != 'solo') {include_once includes_path('sidebar.php'); }?>

<div class="flex-grow-1">
<nav class="navbar navbar-expand-lg flex-column p-0">
  <div class="container-fluid mt-3 d-flex justify-content-between align-items-center">
    <b class="fs-5">Employee</b>
  </div>

  <!-- New flex child, but stacked vertically -->
  <div class="w-100">
    <hr class="muted-line mb-0">
  </div>
  <div class="collapse navbar-collapse me-auto ms-2">
      <ul class="navbar-nav mb-0 ms-2">
        <li class="nav-item me-3">
          <a class="nav-link" href="#">Personal Info</a>
        </li>
        <li class="nav-item me-3">
          <a class="nav-link" href="#">Employee Details</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#">Leave History</a>
        </li>
      </ul>
  </div>
</nav>

<div class="tab-title p-3">
  <h5>Personal info</h5>
</div>

<!-- BASIC INFORMATION CARD -->
<div class="card mx-3 mb-4">
  <div class="card-body position-relative">
    <!-- Edit icon -->
    <button id="editBasicBtn" class="btn position-absolute top-0 end-0 m-2"
            title="Edit Basic Information">
      <i class="fas fa-edit"></i>
    </button>

    <h5 class="card-title mb-4">Basic Information</h5>

    <!-- Flex container with a centered vertical border -->
    <div class="d-md-flex position-relative">
      <!-- LEFT -->
      <div class="flex-fill d-flex">
        <label for="photoInput" class="position-relative" style="cursor:pointer;">
          <img id="empPhoto" src=""
              alt="Profile" class="rounded-circle border"
              style="width:200px; height:200px; object-fit:cover;">
          <!-- hidden file input -->
          <input type="file" id="photoInput" accept="image/*" class="d-none">
        </label>
        <div class="d-flex ms-4 flex-column justify-content-center">
          <h5 id="empName" class="mb-1"></h5>
          <p id="empNumber" class="text-muted mb-3"></p>
          <p id="empGender" data-field="empGender" class="mb-2"><i class="fas fa-venus-mars me-2"></i></p>
          <p id="empEmail" data-field="empEmail" class="mb-2"><i class="fas fa-envelope me-2"></i></p>
          <p id="empPhone" data-field="empPhone" class="mb-0"><i class="fas fa-phone me-2"></i></p>
        </div>
      </div>

      <!-- RIGHT -->
      <div class="flex-fill">
        <div class="row mb-3">
          <div class="col-5 text-muted fw-semibold">Place of Birth</div>
          <div id="empBirthPlace" data-field="empBirthPlace" class="col-7"></div>
        </div>
        <div class="row mb-3">
          <div class="col-5 text-muted fw-semibold">Birthdate</div>
          <div id="empBirthDate" data-field="empBirthDate" class="col-7"></div>
        </div>
        <div class="row mb-3">
          <div class="col-5 text-muted fw-semibold">Blood Type</div>
          <div id="empBloodType" data-field="empBloodType" class="col-7"></div>
        </div>
        <div class="row mb-3">
          <div class="col-5 text-muted fw-semibold">Marital Status</div>
          <div id="empMarital" data-field="empMarital" class="col-7"></div>
        </div>
        <div class="row">
          <div class="col-5 text-muted fw-semibold">Religion</div>
          <div id="empReligion" data-field="empReligion" class="col-7"></div>
        </div>
      </div>

      <!-- Vertical line -->
      <div class="position-absolute top-0 bottom-0 start-50 translate-middle-x"
           style="width:1px; background:rgba(0,0,0,0.2);"></div>
    </div>
  </div>
</div>


<!-- ADDRESS + EMERGENCY CONTACT -->
<div class="row mx-1 mb-4">
  <!-- Address Card -->
  <div class="col-md-6 mb-3 mb-md-0">
    <div class="card h-100">
      <div class="card-body position-relative">
        <button id="editAddressBtn" class="btn position-absolute top-0 end-0 m-2"
                title="Edit Address">
          <i class="fas fa-edit"></i>
        </button>

        <h5 class="card-title mb-4">Address</h5>
        <div class="col-md-10">
          <div class="row mb-4">
            <div class="col-5 text-muted fw-semibold">Home Address</div>
            <div id="empHomeAddress" data-field="empHomeAddress" class="col-7"></div>
          </div>
          <div class="row mb-3">
            <div class="col-5 text-muted fw-semibold">Permanent Address</div>
            <div id="empPermanentAddress" data-field="empPermanentAddress" class="col-7"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Emergency Contact Card -->
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body position-relative">
        <button id="editEmergencyBtn" class="btn position-absolute top-0 end-0 m-2"
                title="Edit Emergency Contact">
          <i class="fas fa-edit"></i>
        </button>

        <h5 class="card-title mb-4">Emergency Contact</h5>
        <div class="col-md-10">
          <div class="row mb-3">
            <div class="col-5 text-muted fw-semibold">Name</div>
            <div id="empEmerName" data-field="empEmerName" class="col-7"></div>
          </div>
          <div class="row mb-3">
            <div class="col-5 text-muted fw-semibold">Relationship</div>
            <div id="empEmerRelation" data-field="empEmerRelation" class="col-7"></div>
          </div>
          <div class="row mb-3">
            <div class="col-5 text-muted fw-semibold">Contact Number</div>
            <div id="empEmerContact" data-field="empEmerContact" class="col-7"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Cropper modal -->
<div class="modal fade" id="cropModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Adjust Profile Photo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <div id="cropContainer" class="position-relative d-inline-block">
          <img id="cropImage" style="max-width:100%; display:block;">
          <!-- circular overlay -->
          <div id="circleOverlay"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="saveCrop">Save</button>
      </div>
    </div>
  </div>
</div>

<!-- Reusable Profile Edit Modal 
<div class="modal fade" id="profileEditModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form id="profileEditForm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="profileEditTitle">Edit</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
        <div class="modal-body" id="profileEditBody">
           JS will inject the correct form fields here 
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
    </div>
  </div>
</div>
    -->




<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<!-- ✅ CropperJS must be here -->
<script src="<?= asset('js/cropper.min.js'); ?>"></script> 
<script src="<?= asset('js/profile_script.js'); ?>"></script>  
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>const VIEW_URL = "<?= VIEW_URL ?>";</script>
<script>const CSV_URL = "<?= CSV_URL ?>";</script>
<script>const ASSET_URL = "<?= ASSET_URL ?>";</script>
</body>