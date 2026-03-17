<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
session_start();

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
} else {
    $emp_id   = $_SESSION['emp_id'];
    $uname    = $_SESSION['username'];
    $user_type = $_SESSION['Usertype'];
    $type      = $_SESSION['type'];
    $emp_status = $_SESSION['emp_status'];
}  
?>
<!DOCTYPE html>
<html>
<head>
    <title>Employee Overtime</title>
    <!-- Offline Bootstrap -->
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <style>
        @font-face {
            font-family: 'Poppins';
            src: url('<?= asset("fonts/Poppins-Regular.ttf"); ?>') format('truetype');
            font-weight: 400;
            font-style: normal;
        }
        /* Table container scroll */
        .table-container {
            max-height: 500px; /* or whatever height you want */
            overflow-y: auto;
            overflow-x: auto;
            position: relative;
        }

        /* Sticky table header */
        .table-container table thead th {
            position: sticky;
            top: 0;
            background-color: #343a40; /* table-dark */
            color: #fff;
            z-index: 10;
        }

        /* Optional: make table responsive for horizontal scroll */
        .table-container table {
            min-width: 1200px; /* Ensure wide enough for all months */
        }

        /* Fixed bottom-left pagination */
        .pagination-fixed {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 1000;
        }
        .table-container tfoot.totals-row tr {
            position: sticky;
            bottom: 0;
            background-color: #949494ff; /* same as table-secondary */
            z-index: 5;
        }
        #app {
            max-width: 100%;
            font-family: 'Poppins', sans-serif;
        }
        body {
            background-color:#e9ecef;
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
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            backdrop-filter: blur(3px);
        }

        .loader {
            border: 6px solid #ddd;
            border-top: 6px solid #3498db;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-overlay p {
            margin-top: 15px;
            font-size: 16px;
            color: #444;
        }

    </style>
</head>
<body>
<div id="app" class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Employee Overtime</h2>

        <!-- ACTION BUTTONS -->
        <div class="d-flex gap-2">
            <input type="file" id="otFile" @change="handleFileUpload" accept=".csv" class="form-control" style="max-width:250px;">
            <button class="btn btn-primary  " @click="uploadOT" :disabled="uploadingOT">
                {{ uploadingOT ? "Uploading..." : "Upload CSV" }}
            </button>

            <button class="btn btn-success" @click="exportCSV">
                Export CSV
            </button>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center">

            <!-- YEAR DROPDOWN -->
            <div>
                <label class="fw-semibold">Year</label>
                <select v-model="selectedYear" @change="fetchData" class="form-select w-auto">
                    <option v-for="y in years" :value="y">{{ y }}</option>
                </select>
            </div>

            <!-- SEARCH BAR -->
            <div class="flex-grow-1">
                <label class="fw-semibold">Search</label>
                <input type="text" class="form-control" placeholder="Search name or ID..." v-model="searchQuery">
            </div>

            <!-- TABS -->
            <div class="btn-group ms-auto mt-4">
                <button class="btn"
                    :class="activeTab === 'all' ? 'btn-primary' : 'btn-outline-primary'"
                    @click="activeTab = 'all'">All</button>

                <button class="btn"
                    :class="activeTab === 'regular' ? 'btn-primary' : 'btn-outline-primary'"
                    @click="activeTab = 'regular'">Regular</button>

                <button class="btn"
                    :class="activeTab === 'casual' ? 'btn-primary' : 'btn-outline-primary'"
                    @click="activeTab = 'casual'">Casual</button>

                <button class="btn"
                    :class="activeTab === 'joc' ? 'btn-primary' : 'btn-outline-primary'"
                    @click="activeTab = 'joc'">JOC</button>
            </div>

        </div>
    </div>

    <!-- TABLE CONTAINER -->
    <div class="table-container shadow-md border rounded-3">
        <table class="table table-bordered">
            <thead class="table-dark">
            <tr>
                <th>Name</th>
                <th>ID No</th>
                <th>Monthly Rate</th>
                <th>Annual Rate</th>
                <th v-for="m in months">{{ m }}</th>
                <th>Total OT</th>
                <th>Threshold</th>
                <th>Balance</th>
            </tr>
            </thead>

            <tbody>
            <tr v-for="emp in filteredEmployees" :class="{ 'table-danger': Number(emp.remaining) <= 6000 }">
                <td>{{ emp.name }}</td>
                <td>{{ emp.id_no }}</td>
                <td style="background-color: #b9eb6aff; font-weight: bold;">{{ formatNumber(emp.monthlyRate) }}</td>
                <td style="background-color: #b9eb6aff; font-weight: bold;">{{ formatNumber(emp.annual_rate) }}</td>

                <!-- Editable cells -->
                <td v-for="m in months" :key="m" @dblclick="enableEdit(emp, m)">
                    <template v-if="isEditing(emp, m)">
                        <input type="number"
                               v-model.number="emp[m]"
                               @blur="saveEdit(emp, m)"
                               @keyup.enter="saveEdit(emp, m)"
                               class="form-control form-control-sm">
                    </template>
                    <template v-else>
                        {{ formatNumber(emp[m]) }}
                    </template>
                </td>

                <td style="background-color: #6aeb95ff; font-weight: bold;">{{ formatNumber(emp.total_ot) }}</td>
                <td style="background-color: #b9eb6aff; font-weight: bold;">{{ formatNumber(emp.threshold) }}</td>
                <td style="background-color: #e3eb6aff; font-weight: bold;">{{ formatNumber(emp.remaining) }}</td>
            </tr>
            </tbody>

            <!-- TOTAL FOOTER -->
            <tfoot class="table-secondary fw-bold totals-row">
                <tr>
                    <td colspan="4" class="text-end">TOTAL</td>
                    <td v-for="m in months">{{ formatNumber(totals[m]) }}</td>
                    <td>{{ formatNumber(totals.total_ot) }}</td>
                    <td>{{ formatNumber(totals.threshold) }}</td>
                    <td>{{ formatNumber(totals.remaining) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div 
        v-if="alert.show" 
        class="custom-alert-overlay"
    >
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

    <!-- FULLSCREEN LOADING OVERLAY -->
    <div v-if="uploadingOT" class="loading-overlay">
        <div class="loader"></div>
        <p>Uploading OT data... Please wait</p>
    </div>

</div>


<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script src="<?= asset('js/vue.global.prod.js') ?>"></script>
<script src="<?= asset('js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/overtime.js') ?>"></script>
</body>

</html>
