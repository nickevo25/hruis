    <?php
    require_once dirname(__DIR__, 2) . '/config/path.php'; 
    session_start();

    if (!isset($_SESSION['emp_id'])) {
        header("Location: hris.php"); // Redirect if not logged in
        exit();
    } elseif (isset($_SESSION['Usertype']) && $_SESSION['Usertype'] === 'User') {
        header("Location: leave.php"); // Redirect if logged in as User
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
        <meta charset="UTF-8">
        <title>Plantilla History</title>
        <link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
        <link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
        <link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
        <link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
        <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
        <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <style>
        @font-face {
            font-family: 'Poppins';
            src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
            font-weight: 400;
            font-style: normal;
        }
        body {
            font-family: 'Poppins', sans-serif;
        }
        .custom-alert-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .custom-alert-box {
            background: white;
            padding: 20px 30px;
            max-width: 400px;
            width: 90%;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 0 15px rgba(0,0,0,0.2);
        }

        .alert-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }

        .alert-message {
            font-size: 18px;
            margin-bottom: 20px;
        }

        .alert-buttons .btn {
            margin: 0 5px;
        }
    </style>
    </head>

    <body>
    <div class="d-flex">
        <?php include_once includes_path('sidebar.php'); ?>
        <div id="app" class="container mt-5">

            <h3 class="mb-3">Plantilla History</h3>

            <!-- Plantilla Info -->
            <div v-if="plantilla" class="mb-4">
                <p><strong>Item No:</strong> {{ plantilla.itemNo }}</p>
                <p><strong>Position:</strong> {{ plantilla.position }}</p>
                <p><strong>Job Grade:</strong> {{ plantilla.jobGrade }}</p>
                <p><strong>Salary Grade:</strong> {{ plantilla.salaryGrade }}</p>
            </div>

            <!-- Holders Table -->
            <table class="table table-striped table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Employee</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="h in history" :key="h.id"
                        :class="{'table-success': h.endDate === 'Present'}">
                        <td>{{ h.fullName }}</td>
                        <td>{{ h.startDate }}</td>
                        <td>{{ h.endDate }}</td>
                        <td>
                            <span v-if="h.endDate === 'Present'" class="badge bg-success">Current</span>
                            <span v-else class="badge bg-secondary">Past</span>
                        </td>
                    </tr>
                </tbody>
            </table>

           <button class="btn btn-secondary" @click="goBack">Back</button> 

            <div v-if="alert.show" class="custom-alert-overlay">
                <div class="custom-alert-box">
                    
                    <div class="alert-icon" v-html="alert.icon"></div>
                    <div class="alert-message">{{ alert.message }}</div>

                    <div class="alert-buttons">

                        <!-- Confirmation Mode -->
                        <template v-if="alert.mode === 'confirm'">
                            <button class="btn btn-success" @click="confirmAlert">Yes</button>
                            <button class="btn btn-secondary" @click="closeAlert">Cancel</button>
                        </template>

                        <!-- Notification Mode -->
                        <template v-else-if="alert.mode === 'notify'">
                            <button class="btn btn-success" @click="confirmAlert">OK</button>
                        </template>

                        <!-- Simple Alert -->
                        <template v-else>
                            <button class="btn btn-success" @click="closeAlert">OK</button>
                        </template>

                    </div>

                </div>
            </div>

        </div>

</div>
    <script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
    <script src="<?= asset('js/vue.global.prod.js') ?>"></script>
    <script src="<?= asset('js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset('js/plantilla.js') ?>"></script>
    </body>
    </html>
