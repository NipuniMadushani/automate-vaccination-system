<?php
require_once '../config/session.php';
require_once '../config/database.php';
redirectIfNotHospital();

$database = new Database();
$db = $database->getConnection();

// Get hospital information
$query = "SELECT h.* FROM hospitals h
          JOIN users u ON h.id = u.id 
          WHERE u.id = :user_id AND u.user_type = 'hospital'";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$hospital = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Hospital Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
             background: linear-gradient(135deg, #213bafff 0%, #030005ff 100%);
            color: white;
            height: 100vh;
            position: fixed;
            width: 250px;
            z-index: 1000;
            padding-top: 1rem;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.8rem 1.5rem;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        .sidebar .nav-link:hover, 
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-left-color: white;
        }
        .sidebar-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin: 1rem 0;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center py-4">
            <i class="fas fa-hospital fa-2x mb-2"></i>
            <h5>Hospital Panel</h5>
        </div>
        <hr>
        <nav class="nav flex-column">
            <!-- Main Features -->
            <div class="sidebar-section mb-2">
                <div class="sidebar-header text-muted mb-2 ps-3">
                    <small>MAIN FEATURES</small>
                </div>
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
                <a class="nav-link active" href="appointments.php">
                    <i class="fas fa-calendar-check me-2"></i>Appointments
                </a>
                <a class="nav-link" href="vaccine_inventory.php">
                    <i class="fas fa-syringe me-2"></i>Vaccine Inventory
                </a>
                <a class="nav-link" href="reports.php">
                    <i class="fas fa-chart-bar me-2"></i>Reports
                </a>
            </div>

            <!-- Schedule Management -->
            <div class="sidebar-section mb-2">
                <div class="sidebar-header text-muted mb-2 ps-3">
                    <small>SCHEDULE MANAGEMENT</small>
                </div>
                <a class="nav-link" href="working_hours.php">
                    <i class="fas fa-clock me-2"></i>Working Hours
                </a>
                <a class="nav-link" href="vaccination_schedule.php">
                    <i class="fas fa-calendar-alt me-2"></i>Vaccination Schedule
                </a>
            </div>

            <!-- Staff & Operations -->
            <div class="sidebar-section mb-2">
                <div class="sidebar-header text-muted mb-2 ps-3">
                    <small>STAFF & OPERATIONS</small>
                </div>
                <a class="nav-link" href="staff_management.php">
                    <i class="fas fa-users me-2"></i>Staff Management
                </a>
                <a class="nav-link" href="notification_settings.php">
                    <i class="fas fa-bell me-2"></i>Notification Settings
                </a>
                <a class="nav-link" href="backup_records.php">
                    <i class="fas fa-database me-2"></i>Backup Records
                </a>
            </div>

            <!-- Account -->
            <div class="sidebar-section">
                <div class="sidebar-header text-muted mb-2 ps-3">
                    <small>ACCOUNT</small>
                </div>
                <a class="nav-link" href="profile.php">
                    <i class="fas fa-user me-2"></i>Profile
                </a>
                <a class="nav-link" href="settings.php">
                    <i class="fas fa-cog me-2"></i>Hospital Settings
                </a>
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Appointments</h2>
                    <p class="text-muted">Manage vaccination appointments</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#filterModal">
                        <i class="fas fa-filter me-2"></i>Filter
                    </button>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Appointments Table -->
            <div class="card">
                <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Parent</th>
                                <th>Child</th>
                                <th>Vaccine</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?></div>
                                        <small class="text-muted"><?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></small>
                                    </td>
                                    <td><?php echo $appointment['parent_name']; ?></td>
                                    <td><?php echo $appointment['child_name']; ?></td>
                                    <td><?php echo $appointment['vaccine_name']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            switch($appointment['status']) {
                                                case 'pending': echo 'warning'; break;
                                                case 'approved': echo 'success'; break;
                                                case 'completed': echo 'info'; break;
                                                case 'cancelled': echo 'danger'; break;
                                                default: echo 'secondary';
                                            }
                                        ?> status-badge">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#updateStatusModal<?php echo $appointment['id']; ?>">
                                                <i class="fas fa-edit me-1"></i>Update Status
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                
                                <!-- Update Status Modal -->
                                <div class="modal fade" id="updateStatusModal<?php echo $appointment['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Update Appointment Status</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">New Status</label>
                                                        <select name="status" class="form-select" required>
                                                            <option value="pending" <?php echo $appointment['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                            <option value="approved" <?php echo $appointment['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                            <option value="completed" <?php echo $appointment['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                            <option value="cancelled" <?php echo $appointment['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Update Status</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
