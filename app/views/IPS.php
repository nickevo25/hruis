<?php
require_once dirname(__DIR__, 2) . '/config/path.php';
require_once DB_CONN;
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
    footer {
        font-family: 'Poppins', sans-serif;
    }
    .nav-profile-photo {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    }
    .perspective-card {
        background: white;
        border-radius: 14px;
        cursor: pointer;
        transition: 0.25s ease-in-out;
        border: 2px solid transparent;
        height: 200px;
        border: 1px solid #e0e0e0;
        justify-content: center;
        align-items: center;    
        box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    }

    .perspective-card:hover {
        transform: translateY(-5px);
        border-color: green;
        box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    }

    .perspective-icon {
        font-size: 50px;
        color: green;
    }
    .perspective-card h5 {
        color: #333;
        font-weight: 600;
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
    .tab-btn {
        border-radius: 6px 6px 0 0;
        border: 1px solid #dee2e6;
        border-bottom: none;
        padding: 8px 16px;
        background: #f8f9fa;
        position: relative;
        margin-right: 4px;
    }

    /* INACTIVE */
    .tab-inactive {
        background: #f1f3f5;
        color: #495057;
    }

    /* ACTIVE = BULGING */
    .tab-active {
        background: #198754; /* success */
        color: #fff;
        font-weight: 600;

        /* the bulge */
        transform: translateY(2px);
        box-shadow: 0 -4px 8px rgba(0, 0, 0, 0.12);

        z-index: 2;
    }

    /* disabled tab still looks like a tab */
    .tab-btn:disabled {
        background: #e9ecef;
        color: #adb5bd;
        border-color: #dee2e6;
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
    /* HEADER CONTAINER */
    .ips-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        min-height: 44px; 
        position: relative;
    }

    /* Fade animation */
    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.10s ease, transform 0.35s ease;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
        transform: translateY(-4px);
    }

    .fade-enter-to,
    .fade-leave-from {
        opacity: 1;
        transform: translateY(0);
    }

    /* Header alert styling */
    .ips-alert {
        font-size: 0.85rem;
        white-space: nowrap;
        border-radius: 6px;
        position: absolute;
        right: 2px;
    }

    /* BACK BUTTON */
    .btn-back {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.875rem;
        padding: 4px 10px;
        border: 1px solid #ced4da;
        background: #ffffff;
        color: #495057;
    }

    .btn-back:hover {
        background: #e9ecef;
    }

    /* TITLE */
    .ips-title {
        display: flex;
        align-items: center;
        gap: 8px;

        font-size: 1.1rem;
        font-weight: 600;
        color: #212529;
    }

    /* ICON EMPHASIS */
    .ips-title i {
        color: #198754; /* match success theme */
        font-size: 1.2rem;
    }
.sup-text {
    font-size: 12px;
}
</style>

</head>
<body>

    <nav class="navbar">
        <div class="container-fluid ms-2">

            <!-- Logo + Title -->
            <div class="navbar-header d-flex align-items-center">
                <a class="navbar-brand navbar-link d-flex align-items-center" href="#">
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

            </div>
        </div>
    </nav>

    <div id="ipsApp">

    <!-- === PERSPECTIVE SELECTION === -->
    <div v-if="view === 'perspectives'"
        class="container d-flex justify-content-center align-items-center"
        style="min-height:80vh">

        <div class="row g-4">
        <div class="col-md-3"
            v-for="pers in perspectives"
            :key="pers.name">
            <div class="perspective-card text-center p-4"
                @click="selectPerspective(pers.name)">
            <i :class="pers.icon + ' perspective-icon'"></i>
            <h5 class="mt-3">{{ pers.name }}</h5>
            </div>
        </div>
        </div>

    </div>

    <!-- === FORM VIEW === -->
    <div v-if="view === 'form'" class="container mt-4">

        <!-- Header -->
        <div class="ips-header mb-3 d-flex align-items-center">
            <button class="btn btn-back"
                    @click="confirmGoBack">
                <i class="bi bi-arrow-left"></i>
                <span>Back</span>
            </button>

            <!-- CENTER: Title -->
            <div class="ips-title flex-grow-1">
                <i class="bi bi-bullseye"></i>
                <span>{{ currentPerspective }}</span>

                <!-- YEAR SELECT -->
                <select class="form-select form-select-sm w-auto"
                        v-model="performanceYear"
                        @change="onYearChange">
                    <option v-for="y in availableYears" :key="y" :value="y">
                        {{ y }}
                    </option>
                </select>
            </div>

            <transition name="fade">
                <div v-if="headerAlert.show"
                    class="alert ips-alert mb-0 py-2 px-3"
                    :class="`alert-${headerAlert.type}`">
                    {{ headerAlert.message }}
                </div>
            </transition>
        </div>

        
        <!-- Tabs -->
        <div class="d-flex mb-3 border-bottom  position-relative">
                <button class="btn tab-btn"
                        :class="activeTab === 'success' ? 'tab-active' : 'tab-inactive'"
                        @click="changeTab('success')">
                    Success Indicators
                </button>

                <button class="btn tab-btn"
                        :class="activeTab === 'adjustment' ? 'tab-active' : 'tab-inactive'"
                        @click="changeTab('adjustment')"
                        :disabled="!hasSavedSuccess">
                    Target Adjustment
                </button>

                <button class="btn tab-btn"
                        :class="activeTab === 'rating' ? 'tab-active' : 'tab-inactive'"
                        @click="changeTab('rating')"
                        :disabled="!hasSavedSuccess">
                    Target Rating
                </button>

            <div class="row py-0 ms-auto align-items-center">
                   <div class="col-md-6 position-relative">
                        <label class="form-label sup-text mb-1 lh-1 fw-semibold">
                            Direct Supervisor
                        </label>

                        <div class="input-group input-group-sm">
                            <input type="text"
                                class="form-control"
                                placeholder="Type name to search..."
                                v-model="signatories.direct_supervisor_name"
                                :disabled="savedSignatories.direct"
                                @focus="showDirectList = true"
                                @blur="hideDirectList"
                            >

                            <button class="btn btn-outline-secondary px-2"
                                    type="button"
                                    title="Save / Edit"
                                    @click="toggleDirectSupervisor">

                                <i class="bi"
                                :class="savedSignatories.direct
                                        ? 'bi-bookmark-fill text-primary'
                                        : 'bi-bookmark'">
                                </i>
                            </button>
                        </div>

                        <ul v-if="showDirectList && filteredDirectSupervisors.length"
                            class="list-group position-absolute w-100 z-3">
                            <li class="list-group-item list-group-item-action"
                                v-for="e in filteredDirectSupervisors"
                                :key="e.id"
                                @click="selectDirectSupervisor(e)">
                                {{ e.full_name }}
                            </li>
                        </ul>
                    </div>

                    <div class="col-md-6 position-relative">
                        <label class="form-label sup-text mb-1 lh-1 fw-semibold">
                            Next Higher Supervisor
                        </label>

                        <div class="input-group input-group-sm">
                            <input type="text"
                                class="form-control"
                                placeholder="Type name to search..."
                                v-model="signatories.higher_supervisor_name"
                                :disabled="savedSignatories.higher"
                                @focus="showHigherList = true"
                                @blur="hideHigherList"
                            >

                            <button class="btn btn-outline-secondary px-2"
                                    type="button"
                                    title="Save / Edit"
                                    @click="toggleHigherSupervisor">

                                <i class="bi"
                                :class="savedSignatories.higher
                                        ? 'bi-bookmark-fill text-primary'
                                        : 'bi-bookmark'">
                                </i>
                            </button>
                        </div>

                        <ul v-if="showHigherList && filteredHigherSupervisors.length"
                            class="list-group position-absolute w-100 z-3">
                            <li class="list-group-item list-group-item-action"
                                v-for="e in filteredHigherSupervisors"
                                :key="e.id"
                                @click="selectHigherSupervisor(e)">
                                {{ e.full_name }}
                            </li>
                        </ul>
                    </div>
            </div>
        </div>
        

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-2">
            <p class="mb-0 text-muted fst-italic">Note: Always save in Success Indicators Tab before proceeding to the other tabs, <b>only when the row is newly added</b></p>

            <button class="btn btn-sm btn-primary"
                    @click="addRow"
                    :disabled="activeTab !== 'success'">
                + Add
            </button>
        </div>

        <div class="table-responsive" v-if="measures.length">
            <table class="table table-bordered table-sm align-middle">

                <colgroup v-if="!isRatingPhase">
                    <col style="width: 18%">
                    <col style="width: 18%">
                    <col style="width: 10%">
                    <col style="width: 8%">
                    <col style="width: 8%">
                    <col style="width: 18%">
                    <col style="width: 8%">
                    <col style="width: 6%">
                    <col style="width: 6%">
                </colgroup>

                <colgroup v-else>
                    <col style="width: 15%">
                    <col style="width: 15%">
                    <col style="width: 15%">
                    <col style="width: 5%">
                </colgroup>

                <!-- ================= THEAD ================= -->
                <thead class="table-light">

                <!-- SUCCESS + ADJUSTMENT -->
                <tr v-if="!isRatingPhase">
                    <th>Measure</th>
                    <th>Objective</th>
                    <th>Responsible</th>
                    <th>Target</th>
                    <th>Weight</th>
                    <th>Scenario</th>
                    <th>Rating</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <!-- TARGET RATING -->
                <tr v-else>
                    <th class="text-center" colspan="2">Performance Rating</th>
                    <th class="text-center">Initial</th>
                    <th class="text-center">Action</th>
                </tr>

                </thead>

                <!-- ================= TBODY ================= -->
                <tbody>
                <tr v-for="(row, i) in measures"
                    :key="row.id || `tmp-${i}`"
                    :class="{ 'table-warning': row._editing }">

                    <!-- ================================================= -->
                    <!-- ============ SUCCESS / ADJUSTMENT =============== -->
                    <!-- ================================================= -->
                    <template v-if="!isRatingPhase">

                    <!-- MEASURE -->
                    <td>
                        <textarea v-if="row._editing && isSuccessPhase"
                        v-model="row.measure"
                        class="form-control form-control-sm"
                        rows="2"
                        @input="row._dirty.success = true"></textarea>

                        <textarea v-else-if="row._editing && isAdjustmentPhase"
                        v-model="row.adjusted_measure"
                        class="form-control form-control-sm"
                        rows="2"
                        @input="row._dirty.adjustment = true"></textarea>

                        <span v-else>
                        {{ isSuccessPhase ? (row.measure || '—') : (row.adjusted_measure || '—') }}
                        </span>
                    </td>

                    <!-- OBJECTIVE -->
                    <td>
                        <select v-if="row._editing && isSuccessPhase"
                        v-model="row.objective"
                        class="form-control form-control-sm"
                        @change="row._dirty.success = true">
                        <option value="">Select Objective</option>
                        <option v-for="obj in currentObjectiveOptions"
                            :key="obj"
                            :value="obj">{{ obj }}</option>
                        </select>
                        <span v-else>{{ row.objective || '—' }}</span>
                    </td>

                    <!-- RESPONSIBLE -->
                    <td>
                        <input v-if="row._editing && isSuccessPhase"
                        v-model="row.responsible"
                        class="form-control form-control-sm"
                        @input="row._dirty.success = true">
                        <span v-else>{{ row.responsible || '—' }}</span>
                    </td>

                    <!-- TARGET -->
                    <td>
                        <textarea v-if="row._editing && isSuccessPhase"
                        v-model="row.target"
                        class="form-control form-control-sm"
                        @input="row._dirty.success = true"></textarea>

                        <textarea v-else-if="row._editing && isAdjustmentPhase"
                        v-model="row.adjusted_target"
                        class="form-control form-control-sm"
                        @input="row._dirty.adjustment = true"></textarea>

                        <span v-else>
                        {{ isSuccessPhase ? (row.target || '—') : (row.adjusted_target || '—') }}
                        </span>
                    </td>

                    <!-- WEIGHT -->
                    <td>
                        <input v-if="row._editing && isSuccessPhase"
                        v-model="row.weight"
                        class="form-control form-control-sm"
                        @input="row._dirty.success = true">

                        <input v-else-if="row._editing && isAdjustmentPhase"
                        v-model="row.adjusted_weight"
                        class="form-control form-control-sm"
                        @input="row._dirty.adjustment = true">

                        <span v-else>
                        {{ isSuccessPhase ? (row.weight || '—') : (row.adjusted_weight || '—') }}
                        </span>
                    </td>

                    <!-- SCENARIO -->
                    <td>
                        <textarea v-if="row._editing && isSuccessPhase"
                        v-model="row.scenario"
                        class="form-control form-control-sm"
                        rows="2"
                        @input="row._dirty.success = true"></textarea>

                        <textarea v-else-if="row._editing && isAdjustmentPhase"
                        v-model="row.adjusted_scenario"
                        class="form-control form-control-sm"
                        rows="2"
                        @input="row._dirty.adjustment = true"></textarea>

                        <span v-else>
                        {{ isSuccessPhase ? (row.scenario || '—') : (row.adjusted_scenario || '—') }}
                        </span>
                    </td>

                    <!-- RATING -->
                    <td>
                        <select v-if="row._editing && isSuccessPhase"
                        v-model="row.adj_rating"
                        class="form-control form-control-sm"
                        @change="row._dirty.success = true">
                        <option value="">Select</option>
                        <option v-for="a in adj_ratingOptions"
                            :key="a.value"
                            :value="a.value">{{ a.label }}</option>
                        </select>

                        <select v-else-if="row._editing && isAdjustmentPhase"
                        v-model="row.adjusted_rating"
                        class="form-control form-control-sm"
                        @change="row._dirty.adjustment = true">
                        <option value="">Select</option>
                        <option v-for="a in adj_ratingOptions"
                            :key="a.value"
                            :value="a.value">{{ a.label }}</option>
                        </select>

                        <span v-else>
                        {{ isSuccessPhase ? (row.adj_rating || '—') : (row.adjusted_rating || '—') }}
                        </span>
                    </td>

                    <!-- STATUS -->
                    <td class="text-center">
                        <span v-if="row.id" class="badge bg-success">Saved</span>
                        <span v-else class="badge bg-warning text-dark">New</span>
                    </td>

                    <!-- ACTION -->
                    <td>
                        <button v-if="!row._editing"
                        class="btn btn-sm btn-outline-primary w-100 mb-1"
                        @click="row._editing = true">Edit</button>

                        <button v-if="row._editing"
                        class="btn btn-sm btn-outline-success w-100 mb-1"
                        @click="row._editing = false">Done</button>

                        <button v-if="isSuccessPhase && !row._editing"
                        class="btn btn-sm btn-danger w-100"
                        @click="confirmDelete(row, i)">Delete</button>
                    </td>

                    </template>

                    <!-- ================================================= -->
                    <!-- ================= TARGET RATING ================= -->
                    <!-- ================================================= -->
                    <template v-else>

                    <!-- PERFORMANCE RATING -->
                    <td>
                        <select v-if="row._editing"
                        v-model="row.result_rating"
                        class="form-control form-control-sm"
                        @change="row._dirty.rating = true">
                        <option value="">Select</option>
                        <option v-for="a in adj_ratingOptions"
                            :key="a.value"
                            :value="a.value">{{ a.label }}</option>
                        </select>
                        <span v-else>{{ row.result_rating || '—' }}</span>
                    </td>

                    <!-- % -->
                    <td class="text-center">
                        <input v-if="row._editing && isRatingPhase"
                        v-model="row.result_percent"
                        class="form-control form-control-sm"
                        @input="row._dirty.rating = true">
                        <span v-else>{{ row.result_percent || '—' }}</span>
                    </td>

                    <!-- INITIAL -->
                    <td class="text-center text-muted">
                        <span v-if="row.result_rating && row.result_percent">
                            {{ row.result_initial }}
                        </span>
                        <span v-else>—</span>
                    </td>

                    <!-- ACTION -->
                    <td>
                        <button v-if="!row._editing"
                            class="btn btn-sm btn-outline-primary w-100 mb-1"
                            :disabled="hasFinalizedRating && !isThisFinalRow(row)"
                            @click="row._editing = true">
                            Edit
                        </button>

                        <button v-if="row._editing"
                        class="btn btn-sm btn-outline-success w-100 mb-1"
                        @click="row._editing = false">Done</button>
                    </td>

                    </template>

                </tr>
                </tbody>
            </table>

            <div class="text-end mt-3">
                <button class="btn btn-warning"
                :disabled="!hasUnsavedChanges"
                @click="saveTab">
                Save
                </button>
            </div>
            </div>


        <!-- EMPTY -->
        <div v-else class="text-center fs-4 text-muted mt-5">
        <i class="bi bi-list-check fs-1"></i><p>No records yet.</p>
        </div>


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

        






<footer class="footer bg-dark text-white mt-4 py-3">
    <div class="container text-center">
        <span>&copy; <?= date('Y'); ?> PRO 8 Human Resource Unit. All rights reserved.</span>
    </div>
</footer>
<script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
<script> const IPS_VIEW_MODE = false; </script>
<script>const EMP_ID = "<?= $emp_id ?>";</script>
<script src="<?= asset('bootstrap/js/bootstrap.bundle.min.js'); ?>"></script> 
<script src="<?= asset('js/vue.global.prod.js') ?>"></script>
<script src="<?= asset('js/jquery.min.js'); ?>"></script>
<script src="<?= asset('js/ips.js'); ?>"></script>  
<script>const USERTYPE = "<?= $user_type ?>";</script>
<script>const USER_OFFICE = "<?= $office ?>";</script>
<script>const PDF_URL = "<?= PDF_URL ?>";</script>
<script>const EXPORT_URL = "<?= EXPORT_URL ?>";</script>
<script> const ASSET_URL = "<?= ASSET_URL ?>";</script>
</body>