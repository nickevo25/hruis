<!-- sidebar.php -->
<style>
    /* Import Poppins font */
    @font-face {
        font-family: 'Poppins';
        src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
        font-weight: 400;
        font-style: normal;
    }

    /* Apply font to the whole sidebar */
    .sidebar {
        font-family: 'Poppins', sans-serif;
        background-color: rgb(5, 145, 63);
        color: white;
        transition: width 0.3s;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }

    .sidebar.collapsed {
        width: 70px !important;
    }

    .sidebar .nav-link {
        color: white;
        margin-bottom: 10px;
    }

    .sidebar .nav-link:hover,
    .sidebar .nav-link.active,
    .sidebar .nav-link.active:hover {
        background-color: #495057;
        border-radius: 5px;
    }

    .sidebar .logout {
        margin-top: auto;
    }

    .sidebar .logo {
        padding: 10px 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer; /* Logo acts as toggle when collapsed */
    }

    .sidebar .logo img {
        width: 50px;
        height: 50px;
    }

    .sidebar .logo-text {
        margin-left: 10px;
        display: block;
    }

    .sidebar .logo-text .logo-title {
        display: flex;
        align-items: center;
    }

    .sidebar .logo-text b {
        font-size: 16px;
        line-height: 1;
    }

    .sidebar .logo-text i {
        font-size: 10px;
        display: block;
    }

    /* make the badge smaller */
    .sidebar .logo-text .version-badge {
        font-size: 9px;
        padding: 2px 5px;
        margin-left: 5px;
    }

    .sidebar.collapsed .logo-text {
        display: none;
    }

    .toggle-btn {
        background: none;
        border: none;
        color: white;
        font-size: 18px;
        cursor: pointer;
        margin-right: 10px;
    }

    .sidebar.collapsed .toggle-btn {
        display: none; /* Hide toggle button when collapsed */
    }

    .sidebar.collapsed .nav-link span {
        display: none;
    }

    #masterlistSubmenu .nav-link {
        font-size: 14px;
        padding-left: 30px; /* Indent subcategories */
    }

    #masterlistSubmenu .nav-link:hover {
        background-color: #495057;
        border-radius: 5px;
    }

    /* Hide submenus when sidebar is collapsed */
    .sidebar.collapsed #masterlistSubmenu {
        display: none !important;
    }

    .sidebar .nav-link:focus,
    .sidebar .nav-link:active,
    .sidebar .nav-link[aria-expanded="true"] {
        background-color: transparent !important;
        border-radius: 0 !important;
    }
</style>

<?php
$page = basename($_SERVER['PHP_SELF'], ".php");
?>

<div class="sidebar p-2" id="sidebar" style="width:250px;">
    <div class="logo" id="sidebarLogo">
        <div style="display: flex; align-items: center;">
            <img src="<?= asset('images/LOGO.png'); ?>" alt="PhilHealth Logo">
            <div class="logo-text">
                <div class="logo-title">
                    <b>PhilHealth</b>
                    <span class="badge bg-dark version-badge">v1.1</span>
                </div>
                <i>Your Partner in Health</i>
            </div>
        </div>
        <button id="sidebarToggle" class="toggle-btn">
            <i class="bi bi-chevron-left"></i>
        </button>
    </div>
    <hr class="text-secondary">
    <ul class="nav flex-column">
    
    <?php if ($user_type === 'Super Admin'): ?>

        <li class="nav-item">
            <a href="../views/userlogs.php" class="nav-link <?php if($page=='userlogs'){echo 'active';} ?>">
                📋 <span>User Logs</span>
            </a>
        </li>

        <li class="nav-item">
            <?php
            $isMasterlistExpanded = ($page=='201' || $page=='library' || $page=='inventory' || $page=='plantilla' || $page=='plantilla_history');
            ?>
            <a href="#masterlistSubmenu" class="nav-link <?php if($isMasterlistExpanded){echo 'masterlist-open';} ?>" 
               data-bs-toggle="collapse" aria-expanded="<?php echo $isMasterlistExpanded ? 'true' : 'false'; ?>">
                📂 <span>Employee Hub</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>

            <ul class="collapse list-unstyled ps-4 <?php if($isMasterlistExpanded){echo 'show';} ?>" id="masterlistSubmenu">
                <li class="nav-item">
                    <a href="../views/201.php" class="nav-link <?php if($page=='201' || $page=='inventory'){echo 'active';} ?>">
                        👨🏻‍💼 <span>201</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="../views/library.php" class="nav-link <?php if($page=='library'){echo 'active';} ?>">
                        📚 <span>Library</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="../views/plantilla.php" class="nav-link <?php if($page=='plantilla' || $page=='plantilla_history'){echo 'active';} ?>">
                        💼 <span>Plantilla</span>
                    </a>
                </li>
            </ul>
        </li>

        <li class="nav-item">
            <a href="../views/accounts.php" class="nav-link <?php if($page=='accounts'){echo 'active';} ?>">
                💻 <span>Accounts</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="../views/leave_credits.php" class="nav-link <?php if($page=='leave_credits'){echo 'active';} ?>">
                💳 <span>Leave Credits</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="../views/obreport.php" class="nav-link <?php if($page=='obreport'){echo 'active';} ?>">
                📑 <span>OB Report</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="../views/leave_report.php" class="nav-link <?php if($page=='leave_report'){echo 'active';} ?>">
                📅 <span>Leave Report</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="../views/noa_report.php" class="nav-link <?php if($page=='noa_report'){echo 'active';} ?>">
                📅 <span>NOA Report</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="../views/pass_record.php" class="nav-link <?php if($page=='pass_record'){echo 'active';} ?>">
                📝 <span>Pass Slip Records</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="../views/feedback.php" class="nav-link <?php if($page=='feedback'){echo 'active';} ?>">
                💬 <span>Feedback</span>
            </a>
        </li>

    <?php elseif ($user_type === 'Admin'): ?>

        <li class="nav-item">
            <a href="../views/obreport.php" class="nav-link <?php if($page=='obreport'){echo 'active';} ?>">
                📑 <span>OB Report</span>
            </a>
        </li>

    <?php endif; ?>

</ul>
</div>

<script>
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const toggleIcon = toggleBtn.querySelector('i');
    const logo = document.getElementById('sidebarLogo');

    toggleBtn.addEventListener('click', function(e) {
        e.stopPropagation(); // Prevent logo click when toggling
        sidebar.classList.toggle('collapsed');
        if (sidebar.classList.contains('collapsed')) {
            toggleIcon.classList.remove('bi-chevron-left');
            toggleIcon.classList.add('bi-chevron-right');
        } else {
            toggleIcon.classList.remove('bi-chevron-right');
            toggleIcon.classList.add('bi-chevron-left');
        }
    });

    // When collapsed, clicking the logo expands sidebar
    logo.addEventListener('click', function() {
        if (sidebar.classList.contains('collapsed')) {
            sidebar.classList.remove('collapsed');
            toggleIcon.classList.remove('bi-chevron-right');
            toggleIcon.classList.add('bi-chevron-left');
        }
    });
</script>
