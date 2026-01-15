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

// Get staff members
$query = "SELECT * FROM hospital_staff WHERE hospital_id = :hospital_id ORDER BY role";
$stmt = $db->prepare($query);
$stmt->bindParam(':hospital_id', $hospital['id']);
$stmt->execute();
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle staff member addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $shift = $_POST['shift'];
    
    try {
        $query = "INSERT INTO hospital_staff (hospital_id, full_name, email, phone, role, shift) 
                 VALUES (:hospital_id, :full_name, :email, :phone, :role, :shift)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':hospital_id', $hospital['id']);
        $stmt->bindParam(':full_name', $full_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':shift', $shift);
        
        if ($stmt->execute()) {
            $success = "Staff member added successfully!";
            // Refresh staff list
            $query = "SELECT * FROM hospital_staff WHERE hospital_id = :hospital_id ORDER BY role";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':hospital_id', $hospital['id']);
            $stmt->execute();
            $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to add staff member.";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle staff member deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_staff'])) {
    $staff_id = $_POST['staff_id'];
    
    $query = "DELETE FROM hospital_staff WHERE id = :id AND hospital_id = :hospital_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $staff_id);
    $stmt->bindParam(':hospital_id', $hospital['id']);
    
    if ($stmt->execute()) {
        $success = "Staff member removed successfully!";
        // Refresh staff list
        $query = "SELECT * FROM hospital_staff WHERE hospital_id = :hospital_id ORDER BY role";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':hospital_id', $hospital['id']);
        $stmt->execute();
        $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error = "Failed to remove staff member.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management - Hospital Panel</title>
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
        }
        .staff-card {
            transition: transform 0.2s;
        }
        .staff-card:hover {
            transform: translateY(-5px);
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
            <a class="nav-link" href="dashboard.php">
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
            <a class="nav-link" href="profile.php">
                <i class="fas fa-user me-2"></i>Profile
            </a>
            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">Staff Management</h2>
                <p class="text-muted">Manage hospital staff members</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                <i class="fas fa-plus me-2"></i>Add Staff Member
            </button>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Staff Grid -->
        <div class="row g-4">
            <?php foreach ($staff as $member): ?>
                <div class="col-md-4">
                    <div class="card staff-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-3">
                                <h5 class="card-title mb-0"><?php echo $member['full_name']; ?></h5>
                                <span class="badge bg-primary"><?php echo ucfirst($member['role']); ?></span>
                            </div>
                            <div class="mb-3">
                                <p class="mb-1"><i class="fas fa-envelope me-2"></i><?php echo $member['email']; ?></p>
                                <p class="mb-1"><i class="fas fa-phone me-2"></i><?php echo $member['phone']; ?></p>
                                <p class="mb-1">
                                    <i class="fas fa-clock me-2"></i>
                                    Shift: <?php echo ucfirst($member['shift']); ?>
                                </p>
                            </div>
                            <div class="d-flex justify-content-end">
                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to remove this staff member?');">
                                    <input type="hidden" name="staff_id" value="<?php echo $member['id']; ?>">
                                    <button type="submit" name="delete_staff" class="btn btn-outline-danger btn-sm">
                                        <i class="fas fa-trash me-1"></i>Remove
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Add Staff Modal -->
    <div class="modal fade" id="addStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Staff Member</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select" required>
                                <option value="doctor">Doctor</option>
                                <option value="nurse">Nurse</option>
                                <option value="receptionist">Receptionist</option>
                                <option value="technician">Technician</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Shift</label>
                            <select name="shift" class="form-select" required>
                                <option value="morning">Morning</option>
                                <option value="evening">Evening</option>
                                <option value="night">Night</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_staff" class="btn btn-primary">Add Staff Member</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
