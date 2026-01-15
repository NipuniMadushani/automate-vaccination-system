<?php
require_once '../config/session.php';
require_once '../config/database.php';
redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];
$queries = [
    'total_children' => "SELECT COUNT(*) as count FROM children",
    'total_parents' => "SELECT COUNT(*) as count FROM users WHERE user_type = 'parent'",
    'total_hospitals' => "SELECT COUNT(*) as count FROM hospitals",
    'pending_appointments' => "SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'",
    'total_vaccines' => "SELECT COUNT(*) as count FROM vaccines",
    'completed_vaccinations' => "SELECT COUNT(*) as count FROM vaccination_schedule WHERE status = 'completed'"
];

foreach ($queries as $key => $query) {
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Get recent appointments
$recent_appointments = [];
$query = "SELECT a.*, u.full_name as parent_name, c.name as child_name, h.name as hospital_name, v.name as vaccine_name
          FROM appointments a
          JOIN users u ON a.parent_id = u.id
          JOIN children c ON a.child_id = c.id
          JOIN hospitals h ON a.hospital_id = h.id
          JOIN vaccines v ON a.vaccine_id = v.id
          ORDER BY a.created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Vaccination System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background: linear-gradient(135deg, #213bafff 0%, #030005ff 100%);
            color: white;
            height: 100vh;
            position: fixed;
            width: 250px;
        }
        .sidebar .nav-link {
            color: white;
            padding: 15px 20px;
            border-left: 3px solid transparent;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
            min-height: 100vh;
        }
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .row {
            margin: 0;
            width: 100%;
        }
        .col-md-4 {
            margin-bottom: 20px;
        }
        /* Clean dropdown styling */
        .dropdown-menu {
            display: none;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border-radius: 10px;
        }
        
        .dropdown-menu .dropdown-item {
            transition: all 0.3s ease;            
            padding: 10px 15px;
        }
        .dropdown-menu .dropdown-item:hover {
            
            background-color: #276fbcff;
            color: white;
            transform: translateX(5px);
        }
        .dropdown-menu .dropdown-item i {
            transition: transform 0.3s ease;
        }
        .dropdown-menu .dropdown-item:hover i {
            transform: scale(1.2);
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center py-4">
            <i class="fas fa-syringe fa-2x mb-2"></i>
            <h5>Vaccination System</h5>
            <small>Admin Panel</small>
        </div>
        <hr>
        <nav class="nav flex-column">
            <a class="nav-link active" href="dashboard.php">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </a>
            <a class="nav-link" href="children.php">
                <i class="fas fa-child me-2"></i>All Children
            </a>
            <a class="nav-link" href="vaccination_dates.php">
                <i class="fas fa-calendar-alt me-2"></i>Vaccination Dates
            </a>
            <a class="nav-link" href="reports.php">
                <i class="fas fa-chart-bar me-2"></i>Reports
            </a>
            <a class="nav-link" href="vaccines.php">
                <i class="fas fa-syringe me-2"></i>Vaccines List
            </a>
            <a class="nav-link" href="requests.php">
                <i class="fas fa-bell me-2"></i>Parent Requests
            </a>
            <a class="nav-link" href="hospitals.php">
                <i class="fas fa-hospital me-2"></i>Hospitals
            </a>
            <a class="nav-link" href="bookings.php">
                <i class="fas fa-calendar-check me-2"></i>Booking Details
            </a>
            <a class="nav-link" href="database.php">
                <i class="fas fa-database me-2"></i>Database Management
            </a>
            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">Admin Dashboard</h2>
            <div class="d-flex align-items-center">
                <span class="me-3">Welcome, <?php echo $_SESSION['full_name']; ?></span>
                <div class="dropdown me-3">
                    <?php
                    // Get user's profile picture
                    $profile_picture_query = "SELECT profile_picture FROM users WHERE id = :user_id";
                    $profile_stmt = $db->prepare($profile_picture_query);
                    $profile_stmt->bindParam(':user_id', $_SESSION['user_id']);
                    $profile_stmt->execute();
                    $user_profile = $profile_stmt->fetch(PDO::FETCH_ASSOC);
                    ?>
                    <button class="btn btn-outline-primary dropdown-toggle d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                        <?php if (!empty($user_profile['profile_picture'])): ?>
                            <img src="../uploads/profile_pictures/<?php echo htmlspecialchars($user_profile['profile_picture']); ?>" 
                                 class="rounded-circle me-2" 
                                 style="width: 32px; height: 32px; object-fit: cover;"
                                 alt="Profile">
                        <?php else: ?>
                            <i class="fas fa-user me-1"></i>
                        <?php endif; ?>
                        Profile
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>                
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card stat-card text-white " style="background: linear-gradient(135deg, #198754, #20c997);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Children</h6>
                                <h2 class="fw-bold"><?php echo $stats['total_children']; ?></h2>
                            </div>
                            <i class="fas fa-child fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card text-white " style="background: linear-gradient(135deg, #6f42c1, #d63384);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Parents</h6>
                                <h2 class="fw-bold"><?php echo $stats['total_parents']; ?></h2>
                            </div>
                            <i class="fas fa-users fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card text-white " style="background: linear-gradient(135deg, #fd7e14, #dc3545);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Hospitals</h6>
                                <h2 class="fw-bold"><?php echo $stats['total_hospitals']; ?></h2>
                            </div>
                            <i class="fas fa-hospital fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card text-white "  style="background: linear-gradient(135deg, #212529, #0d6efd);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Pending Appointments</h6>
                                <h2 class="fw-bold"><?php echo $stats['pending_appointments']; ?></h2>
                            </div>
                            <i class="fas fa-clock fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card text-white " style="background: linear-gradient(135deg, #8b4513, #fd7e14);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Vaccines</h6>
                                <h2 class="fw-bold"><?php echo $stats['total_vaccines']; ?></h2>
                            </div>
                            <i class="fas fa-syringe fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card text-white "  style="background: linear-gradient(135deg, #dc3545, #d63384);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Completed Vaccinations</h6>
                                <h2 class="fw-bold"><?php echo $stats['completed_vaccinations']; ?></h2>
                            </div>
                            <i class="fas fa-check-circle fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="card">
            <div class="card-header  text-white"  style="background: linear-gradient(135deg, #212529, #0d6efd);">
                <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Recent Appointments</h5>
            </div>
            <div class="card-body">
                <?php if (count($recent_appointments) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Parent</th>
                                    <th>Child</th>
                                    <th>Hospital</th>
                                    <th>Vaccine</th>
                                    <th>Date & Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_appointments as $appointment): ?>
                                    <tr>
                                        <td><?php echo $appointment['parent_name']; ?></td>
                                        <td><?php echo $appointment['child_name']; ?></td>
                                        <td><?php echo $appointment['hospital_name']; ?></td>
                                        <td><?php echo $appointment['vaccine_name']; ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                switch($appointment['status']) {
                                                    case 'pending': echo 'warning'; break;
                                                    case 'approved': echo 'success'; break;
                                                    case 'rejected': echo 'danger'; break;
                                                    case 'completed': echo 'info'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>">
                                                <?php echo ucfirst($appointment['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No recent appointments found.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-plus-circle fa-3x text-primary mb-3"></i>
                        <h5>Add Hospital</h5>
                        <p>Register a new hospital</p>
                        <a href="hospitals.php?action=add" class="btn btn-primary"  style="background: linear-gradient(135deg, #212529, #0d6efd);">Add Now</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-bell fa-3x text-warning mb-3"></i>
                        <h5>View Requests</h5>
                        <p>Check pending requests</p>
                        <a href="requests.php" class="btn btn-warning">View Requests</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-chart-bar fa-3x text-info mb-3"></i>
                        <h5>Generate Reports</h5>
                        <p>Create detailed reports</p>
                        <a href="reports.php" class="btn btn-info">Generate</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
