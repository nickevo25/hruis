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
        <title>Plantilla List</title>
        <link rel="icon" href="<?= asset('images/phlogo.png'); ?>" type="image/x-icon">
        <link rel="stylesheet" href="<?= asset('bootstrap/css/bootstrap.min.css'); ?>">
        <link rel="stylesheet" href="<?= asset('fontawesome/css/all.min.css'); ?>">
        <link rel="stylesheet" href="<?= asset('bootstrap-icons/css/bootstrap-icons.css'); ?>">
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
            background-color: #e9e9e9ff;
        }
        .modal-overlay {
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }
        .modal-box {
            background: white;
            padding: 20px;
            width: 400px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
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

        <div id="app" class="container mt-4">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="mb-3">Plantilla List</h3>
                <button class="btn btn-sm btn-primary mb-3 me-3" @click="showAddModal = true">
                    + New Item
                </button>
            </div>

            <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
            <table class="table table-bordered table-hover mb-0">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>Item No</th>
                        <th>Position</th>
                        <th>Job Grade</th>
                        <th>Salary Grade</th>
                        <th>Type</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in paginatedData" :key="p.id">
                        <td>{{ p.itemNo }}</td>
                        <td>{{ p.position }}</td>
                        <td>{{ p.jobGrade }}</td>
                        <td>{{ p.salaryGrade }}</td>
                        <td class="text-center">
                            <span 
                                :class="{
                                    'badge bg-success': p.empType === 'REGULAR',
                                    'badge bg-warning text-dark': p.empType === 'CASUAL',
                                    'badge bg-info text-dark': p.empType === 'JOB ORDER'
                                }"
                            >
                                {{ p.empType }}
                            </span>
                        </td>
                        <td class="text-center">
                            <!-- View Holder History (Eye icon) -->
                            <button class="btn btn-sm btn-primary me-1" @click="viewHistory(p.id)">
                                <i class="bi bi-eye"></i>
                            </button>

                            <!-- Edit plantilla (Pencil icon) -->
                            <button class="btn btn-sm btn-warning" @click="editPlantilla(p)">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav class="mt-2">
            <ul class="pagination pagination-md mt-2 position-fixed">
                <li class="page-item" :class="{ disabled: currentPage === 1 }">
                    <a class="page-link" href="#" @click.prevent="changePage(currentPage - 1)">Previous</a>
                </li>

                <li class="page-item" 
                    v-for="page in visiblePages" 
                    :key="page" 
                    :class="{ active: currentPage === page }">
                    <a class="page-link" href="#" @click.prevent="changePage(page)">{{ page }}</a>
                </li>

                <li class="page-item" :class="{ disabled: currentPage === totalPages }">
                    <a class="page-link" href="#" @click.prevent="changePage(currentPage + 1)">Next</a>
                </li>
            </ul>
        </nav>

        <div v-if="showAddModal" class="modal-overlay">
        <div class="modal-box">

            <h4>Add New Plantilla Item</h4>

            <div class="form-group mb-2">
                <label>Item No:</label>
                <input type="text" v-model="newItem.item_no" class="form-control">
            </div>

            <div class="form-group mb-2">
                <label>Position:</label>
                <input type="text" v-model="newItem.position" class="form-control">
            </div>

            <div class="form-group mb-2">
                <label>Job Grade:</label>
                <input type="number" v-model="newItem.job_grade" class="form-control">
            </div>

            <div class="form-group mb-2">
                <label>Salary Grade:</label>
                <input type="number" v-model="newItem.salary_grade" class="form-control">
            </div>

            <div class="text-end">
                <button class="btn btn-secondary me-2" @click="showAddModal = false">Cancel</button>
                <button class="btn btn-success" @click="saveNewItem">Save</button>
            </div>

        </div>
        </div> 

        <!-- EDIT PLANTILLA MODAL -->
        <div class="modal fade" id="editModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Edit Plantilla Item</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <div class="mb-2">
                            <label class="form-label">Item No</label>
                            <input type="text" class="form-control" placeholder="Item No"
                                v-model="editForm.item_no">
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Position</label>
                            <input type="text" class="form-control" placeholder="Position"
                                v-model="editForm.position">
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Job Grade</label>
                            <input type="number" class="form-control" placeholder="Job Grade"
                                v-model="editForm.job_grade">
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Salary Grade</label>
                            <input type="number" class="form-control" placeholder="Salary Grade"
                                v-model="editForm.salary_grade">
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-primary" @click="saveEditPlantilla">Save Changes</button>
                    </div>

                </div>
            </div>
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


    <script>const CONTROLLER_URL = "<?= CONTROLLER_URL ?>";</script>
    <script src="<?= asset('js/vue.global.prod.js') ?>"></script>
    <script src="<?= asset('js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset('js/plantilla.js') ?>"></script>
    </body>
    </html>
