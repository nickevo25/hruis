<?php require_once dirname(__DIR__, 2) . '/config/path.php';?>
<!-- toast.php -->
<div id="toast" class="toast-notification">
    <strong>🔔 New Feedback Received!</strong><br>
    <small>Check the Feedback tab for details.</small>
</div>

<style>
.toast-notification {
    display: none;
    position: fixed;
    top: 20px;
    right: 20px;
    background-color: #28a745;
    color: white;
    padding: 15px 20px;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0,0,0,0.2);
    z-index: 9999;
    font-size: 14px;
    opacity: 1;
    transition: opacity 0.3s ease-in-out;
}
</style>

<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script>
function showToast() {
    const toast = document.getElementById('toast');
    toast.style.display = 'block';

    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => {
            toast.style.display = 'none';
            toast.style.opacity = '1';
        }, 300);
    }, 5000);
}

function checkForNewFeedback() {
    $.ajax({
        url: '../controllers/OBfetch.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response && response.new_feedback === true) {
                showToast();
                console.log(url('app/controllers/OBfetch.php'));
            }
        },
        error: function(xhr, status, error) {
            console.error('Error checking for new feedback:', error);
            console.log(url('app/controllers/OBfetch.php'));
        }
    });
}
// Check once after page load
checkForNewFeedback();
// Optional: Check every 60 seconds
setInterval(checkForNewFeedback, 60000);
</script>
