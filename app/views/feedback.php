<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nick']) && isset($_POST['feedback'])) {
    // Handle AJAX feedback submission

    $name = trim($_POST['nick']);
    $feedback = trim($_POST['feedback']);

    if (strlen($feedback) > 255) {
        http_response_code(400);
        echo "Feedback must be 255 characters or less.";
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO feedback (Name, feedback) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $feedback);

    if ($stmt->execute()) {
        echo "Thank you for your feedback!";
    } else {
        http_response_code(500);
        echo "Something went wrong.";
    }

    $stmt->close();
    $conn->close();
    exit; // Stop further output
}

$updateSeen = $conn->query("UPDATE feedback SET seen = 1 WHERE seen = 0");

if (!$updateSeen) {
    error_log("Failed to update feedback seen status: " . $conn->error);
}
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


<style>
.navbar {
    background-color: rgb(56, 56, 56);
}
.brand {
    color: white;
    padding: 10px;
}
.container {
    margin-top: 5px;
    padding: 20px;
    max-width: 800px;
    max-height: 600px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
}
.scroll-container {
    max-width: 800px;
    max-height: 500px;
    overflow-y: auto;
    border-radius: 10px;
    padding: 20px;
    background-color:rgb(38, 146, 53);
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
}

.card {
    border: none;
    border-radius: 12px;
    background-color: #ffffff;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.08);
    transition: transform 0.2s ease;
}

.card:hover {
    transform: scale(1.01);
}

.card-title {
    font-size: 1.1rem;
    font-weight: bold;
    color: #333;
}

.card-text {
    font-size: 1rem;
    color: #444;
}

.text-muted {
    font-size: 0.85rem;
    margin-top: 10px;
}

h3.mb-3 {
    color: #198754; /* Bootstrap green */
    border-bottom: 2px solid #198754;
    padding-bottom: 5px;
    font-weight: bold;
}
body {
    background: url('<?= asset('images/sk3.png'); ?>') no-repeat;
    background-size:100%;
}
.div {
    background-color: white;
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
        <b style="font-family: 'Poppins', sans-serif;">Feedback</b>
    </div>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <div class="ms-auto me-5">
            <a href="home.php"> <!-- Replace with actual back destination -->
                    <i class="fas fa-backward" style="color: white;"></i>
            </a>
        </div>
    </div>
  </div>
</nav>



<div class="container div">
    <h3 class="mb-3">User Feedback</h3>
    <div class="scroll-container">
        <?php
        $sql = "SELECT Name, feedback, time_stamp FROM feedback ORDER BY time_stamp DESC";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $name = htmlspecialchars($row['Name']);
                $feedback = nl2br(htmlspecialchars($row['feedback']));
                $time = date("F j, Y - g:i A", strtotime($row['time_stamp']));
                echo "
                <div class='card mb-3'>
                    <div class='card-body'>
                        <h5 class='card-title mb-1'><i class='bi bi-person-circle'></i> $name</h5>
                        <p class='card-text'>$feedback</p>
                        <p class='text-muted' style='font-size: 0.85rem;'>$time</p>
                    </div>
                </div>
                ";
            }
        } else {
            echo "<div class='alert alert-info'>No feedback available.</div>";
        }

        $conn->close();
        ?>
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
<script src="<?= asset('js/script3.js'); ?>"></script>  
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script>const VIEW_URL = "<?= VIEW_URL ?>";</script>
<script>const CSV_URL = "<?= CSV_URL ?>";</script>
</body>