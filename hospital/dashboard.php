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

// Get statistics
$stats = array();

// Total appointments
$query = "SELECT COUNT(*) as total FROM appointments WHERE hospital_id = :hospital_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':hospital_id', $hospital['id']);
$stmt->execute();
$stats['total_appointments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Pending appointments
$query = "SELECT COUNT(*) as total FROM appointments WHERE hospital_id = :hospital_id AND status = 'pending'";
$stmt = $db->prepare($query);
$stmt->bindParam(':hospital_id', $hospital['id']);
$stmt->execute();
$stats['pending_appointments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Approved appointments
$query = "SELECT COUNT(*) as total FROM appointments WHERE hospital_id = :hospital_id AND status = 'approved'";
$stmt = $db->prepare($query);
$stmt->bindParam(':hospital_id', $hospital['id']);
$stmt->execute();
$stats['approved_appointments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Today's appointments
$query = "SELECT COUNT(*) as total FROM appointments 
          WHERE hospital_id = :hospital_id 
          AND DATE(appointment_date) = CURDATE()";
$stmt = $db->prepare($query);
$stmt->bindParam(':hospital_id', $hospital['id']);
$stmt->execute();
$stats['today_appointments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get recent appointments
$query = "SELECT a.*, c.name as child_name, c.date_of_birth, u.full_name as parent_name, v.name as vaccine_name 
          FROM appointments a
          JOIN children c ON a.child_id = c.id
          JOIN users u ON a.parent_id = u.id
          JOIN vaccines v ON a.vaccine_id = v.id
          WHERE a.hospital_id = :hospital_id
          ORDER BY a.appointment_date DESC
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':hospital_id', $hospital['id']);
$stmt->execute();
$recent_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get low stock vaccines
$query = "SELECT hv.*, v.name, v.manufacturer 
          FROM hospital_vaccines hv
          JOIN vaccines v ON hv.vaccine_id = v.id
          WHERE hv.hospital_id = :hospital_id 
          AND hv.quantity <= 10
          ORDER BY hv.quantity ASC
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':hospital_id', $hospital['id']);
$stmt->execute();
$low_stock_vaccines = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hospital Panel</title>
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
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
                <a class="nav-link" href="appointments.php">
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
                    <h2 class="fw-bold">Hospital Dashboard</h2>
                    <p class="text-muted mb-0">Welcome, <?php echo $hospital['name']; ?></p>
                    <small class="text-muted"><?php echo $hospital['address']; ?></small>
                </div>
                <div class="d-flex align-items-center">
                    <span class="me-3">Logged in as: <?php echo $_SESSION['full_name']; ?></span>
                    <div class="dropdown">
                        <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-cog me-1"></i>Hospital Settings
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-hospital me-2"></i>Hospital Profile
                            </a></li>
                            <li><a class="dropdown-item" href="working_hours.php">
                                <i class="fas fa-clock me-2"></i>Set Working Hours
                            </a></li>
                            <li><a class="dropdown-item" href="staff_management.php">
                                <i class="fas fa-users me-2"></i>Staff Management
                            </a></li>
                            <li><a class="dropdown-item" href="notification_settings.php">
                                <i class="fas fa-bell me-2"></i>Notification Settings
                                <span class="badge bg-danger rounded-pill ms-2">New</span>
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="vaccine_schedule.php">
                            <i class="fas fa-calendar me-2"></i>Vaccination Schedule
                        </a></li>
                        <li><a class="dropdown-item" href="backup.php">
                            <i class="fas fa-database me-2"></i>Backup Records
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card stat-card text-white "  style="background: linear-gradient(135deg, #198754, #20c997);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Appointments</h6>
                                <h2 class="fw-bold"><?php echo $stats['total_appointments']; ?></h2>
                            </div>
                            <i class="fas fa-calendar-check fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white " style="background: linear-gradient(135deg, #6f42c1, #d63384);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Pending Approval</h6>
                                <h2 class="fw-bold"><?php echo $stats['pending_appointments']; ?></h2>
                            </div>
                            <i class="fas fa-clock fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white " style="background: linear-gradient(135deg, #fd7e14, #dc3545);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Approved</h6>
                                <h2 class="fw-bold"><?php echo $stats['approved_appointments']; ?></h2>
                            </div>
                            <i class="fas fa-check-circle fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Today's Appointments</h6>
                                <h2 class="fw-bold"><?php echo $stats['today_appointments']; ?></h2>
                            </div>
                            <i class="fas fa-calendar-day fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Appointments and Alerts -->
        <div class="row g-4">
            <!-- Recent Appointments -->
            <div class="col-md-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Recent Appointments</h5>
                        <a href="appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Child Name</th>
                                        <th>Parent</th>
                                        <th>Vaccine</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_appointments as $appointment): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($appointment['child_name']); ?></div>
                                                        <small class="text-muted">
                                                            <?php 
                                                            $dob = new DateTime($appointment['date_of_birth']);
                                                            $now = new DateTime();
                                                            $age = $now->diff($dob);
                                                            echo $age->y . " years, " . $age->m . " months";
                                                            ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($appointment['parent_name']); ?></td>
                                            <td><?php echo htmlspecialchars($appointment['vaccine_name']); ?></td>
                                            <td>
                                                <?php 
                                                $date = new DateTime($appointment['appointment_date']);
                                                echo $date->format('M d, Y h:i A');
                                                ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    switch($appointment['status']) {
                                                        case 'pending': echo 'warning'; break;
                                                        case 'approved': echo 'success'; break;
                                                        case 'completed': echo 'info'; break;
                                                        case 'rejected': echo 'danger'; break;
                                                        default: echo 'secondary';
                                                    }
                                                ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                                                        Action
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li><a class="dropdown-item" href="appointments.php?action=view&id=<?php echo $appointment['id']; ?>">
                                                            <i class="fas fa-eye me-2"></i>View Details
                                                        </a></li>
                                                        <?php if ($appointment['status'] == 'pending'): ?>
                                                            <li><a class="dropdown-item" href="appointments.php?action=approve&id=<?php echo $appointment['id']; ?>">
                                                                <i class="fas fa-check me-2"></i>Approve
                                                            </a></li>
                                                        <?php endif; ?>
                                                        <?php if ($appointment['status'] == 'approved'): ?>
                                                            <li><a class="dropdown-item" href="appointments.php?action=complete&id=<?php echo $appointment['id']; ?>">
                                                                <i class="fas fa-check-double me-2"></i>Mark as Complete
                                                            </a></li>
                                                        <?php endif; ?>
                                                        <?php if ($appointment['status'] != 'rejected' && $appointment['status'] != 'completed'): ?>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item text-danger" href="appointments.php?action=reject&id=<?php echo $appointment['id']; ?>">
                                                                <i class="fas fa-times me-2"></i>Reject
                                                            </a></li>
                                                        <?php endif; ?>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($recent_appointments)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-3 text-muted">No recent appointments found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions & Alerts -->
            <div class="col-md-4">
                <!-- Quick Actions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="appointments.php?action=new" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>New Appointment
                            </a>
                            <a href="vaccine_inventory.php" class="btn btn-outline-primary">
                                <i class="fas fa-syringe me-2"></i>Update Vaccine Stock
                            </a>
                            <a href="working_hours.php" class="btn btn-outline-primary">
                                <i class="fas fa-clock me-2"></i>Set Working Hours
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Alerts -->
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alerts
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($low_stock_vaccines as $vaccine): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($vaccine['name']); ?></h6>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($vaccine['manufacturer']); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php echo $vaccine['quantity'] == 0 ? 'danger' : 'warning'; ?> rounded-pill">
                                            <?php echo $vaccine['quantity']; ?> units left
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($low_stock_vaccines)): ?>
                                <div class="list-group-item text-center py-3 text-success">
                                    <i class="fas fa-check-circle me-2"></i>All vaccines are well stocked
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($low_stock_vaccines)): ?>
                        <div class="card-footer text-center">
                            <a href="vaccine_inventory.php" class="text-warning">
                                <i class="fas fa-arrow-right me-1"></i>Update Inventory
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </div>
</body>
</html>