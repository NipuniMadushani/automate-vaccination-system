<?php
require_once '../config/session.php';
require_once '../config/database.php';
redirectIfNotParent();

$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_child'])) {
        // Add new child
        $name = $_POST['name'];
        $date_of_birth = $_POST['date_of_birth'];
        $gender = $_POST['gender'];
        $birth_weight = $_POST['birth_weight'];
        $blood_group = $_POST['blood_group'];

        $query = "INSERT INTO children (parent_id, name, date_of_birth, gender, birth_weight, blood_group) 
                  VALUES (:parent_id, :name, :date_of_birth, :gender, :birth_weight, :blood_group)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':parent_id', $_SESSION['user_id']);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':date_of_birth', $date_of_birth);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':birth_weight', $birth_weight);
        $stmt->bindParam(':blood_group', $blood_group);

        if ($stmt->execute()) {
            $success = "Child added successfully!";
            // Generate vaccination schedule
            generateVaccinationSchedule($db, $db->lastInsertId(), $date_of_birth);
        } else {
            $error = "Failed to add child. Please try again.";
        }
    } elseif (isset($_POST['update_child'])) {
        // Update child
        $id = $_POST['child_id'];
        $name = $_POST['name'];
        $date_of_birth = $_POST['date_of_birth'];
        $gender = $_POST['gender'];
        $birth_weight = $_POST['birth_weight'];
        $blood_group = $_POST['blood_group'];

        $query = "UPDATE children SET name = :name, date_of_birth = :date_of_birth, 
                  gender = :gender, birth_weight = :birth_weight, blood_group = :blood_group 
                  WHERE id = :id AND parent_id = :parent_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':parent_id', $_SESSION['user_id']);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':date_of_birth', $date_of_birth);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':birth_weight', $birth_weight);
        $stmt->bindParam(':blood_group', $blood_group);

        if ($stmt->execute()) {
            $success = "Child updated successfully!";
        } else {
            $error = "Failed to update child. Please try again.";
        }
    }
}

// Function to generate vaccination schedule
function generateVaccinationSchedule($db, $child_id, $date_of_birth) {
    // Get all vaccines
    $query = "SELECT * FROM vaccines ORDER BY recommended_age_months";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $vaccines = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($vaccines as $vaccine) {
        $scheduled_date = date('Y-m-d', strtotime($date_of_birth . " + " . $vaccine['recommended_age_months'] . " months"));
        
        $query = "INSERT INTO vaccination_schedule (child_id, vaccine_id, scheduled_date) 
                  VALUES (:child_id, :vaccine_id, :scheduled_date)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':child_id', $child_id);
        $stmt->bindParam(':vaccine_id', $vaccine['id']);
        $stmt->bindParam(':scheduled_date', $scheduled_date);
        $stmt->execute();
    }
}

// Get parent's children
$query = "SELECT * FROM children WHERE parent_id = :parent_id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':parent_id', $_SESSION['user_id']);
$stmt->execute();
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get child for editing if ID is provided
$edit_child = null;
if (isset($_GET['edit'])) {
    $query = "SELECT * FROM children WHERE id = :id AND parent_id = :parent_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['edit']);
    $stmt->bindParam(':parent_id', $_SESSION['user_id']);
    $stmt->execute();
    $edit_child = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Children - Parent Dashboard</title>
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
        .child-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .child-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center py-4">
            <i class="fas fa-syringe fa-2x mb-2"></i>
            <h5>Vaccination System</h5>
            <small>Parent Panel</small>
        </div>
        <hr>
        <nav class="nav flex-column">
            <a class="nav-link" href="dashboard.php">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </a>
            <a class="nav-link active" href="children.php">
                <i class="fas fa-child me-2"></i>My Children
            </a>
            <a class="nav-link" href="vaccination_schedule.php">
                <i class="fas fa-calendar-alt me-2"></i>Vaccination Schedule
            </a>
            <a class="nav-link" href="book_hospital.php">
                <i class="fas fa-hospital me-2"></i>Book Hospital
            </a>
            <a class="nav-link" href="appointments.php">
                <i class="fas fa-calendar-check me-2"></i>My Appointments
            </a>
            <a class="nav-link" href="reports.php">
                <i class="fas fa-file-medical me-2"></i>Vaccination Reports
            </a>
            <a class="nav-link" href="profile.php">
                <i class="fas fa-user me-2"></i>My Profile
            </a>
            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">My Children</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addChildModal">
                <i class="fas fa-plus me-1"></i>Add New Child
            </button>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Children List -->
        <?php if (count($children) > 0): ?>
            <div class="row g-4">
                <?php foreach ($children as $child): 
                    $age = date_diff(date_create($child['date_of_birth']), date_create('today'))->y;
                    $months = date_diff(date_create($child['date_of_birth']), date_create('today'))->m;
                    // Get vaccination progress
                    $query = "SELECT COUNT(*) as total, 
                             SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                             FROM vaccination_schedule WHERE child_id = :child_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':child_id', $child['id']);
                    $stmt->execute();
                    $progress = $stmt->fetch(PDO::FETCH_ASSOC);
                    $completion_rate = $progress['total'] > 0 ? ($progress['completed'] / $progress['total']) * 100 : 0;
                ?>
                    <div class="col-md-4">
                        <div class="card child-card">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <i class="fas fa-child fa-3x text-<?php echo $child['gender'] === 'male' ? 'primary' : 'danger'; ?>"></i>
                                </div>
                                <h5 class="card-title"><?php echo $child['name']; ?></h5>
                                <p class="text-muted">
                                    <?php echo $age > 0 ? $age . ' years' : $months . ' months'; ?> old • 
                                    <span class="text-<?php echo $child['gender'] === 'male' ? 'primary' : 'danger'; ?>">
                                        <?php echo ucfirst($child['gender']); ?>
                                    </span>
                                </p>
                                
                                <?php if ($child['blood_group']): ?>
                                    <span class="badge bg-info mb-2">Blood Group: <?php echo $child['blood_group']; ?></span>
                                <?php endif; ?>
                                
                                <?php if ($child['birth_weight']): ?>
                                    <div class="mb-2">
                                        <small class="text-muted">Birth Weight: <?php echo $child['birth_weight']; ?> kg</small>
                                    </div>
                                <?php endif; ?>

                                <!-- Vaccination Progress -->
                                <div class="progress mb-3" style="height: 8px;">
                                    <div class="progress-bar bg-success" role="progressbar" 
                                         style="width: <?php echo $completion_rate; ?>%"
                                         aria-valuenow="<?php echo $completion_rate; ?>" 
                                         aria-valuemin="0" aria-valuemax="100">
                                    </div>
                                </div>
                                <small class="text-muted">
                                    Vaccination: <?php echo round($completion_rate); ?>% Complete
                                    (<?php echo $progress['completed']; ?>/<?php echo $progress['total']; ?>)
                                </small>

                                <div class="mt-3">
                                    <button class="btn btn-sm btn-outline-primary me-1" 
                                            onclick="editChild(<?php echo $child['id']; ?>)"
                                            title="Edit Child">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="vaccination_schedule.php?child_id=<?php echo $child['id']; ?>" 
                                       class="btn btn-sm btn-outline-success me-1"
                                       title="Vaccination Schedule">
                                        <i class="fas fa-syringe"></i>
                                    </a>
                                    <a href="book_hospital.php?child_id=<?php echo $child['id']; ?>" 
                                       class="btn btn-sm btn-outline-warning me-1"
                                       title="Book Appointment">
                                        <i class="fas fa-calendar-plus"></i>
                                    </a>
                                    <a href="reports.php?child_id=<?php echo $child['id']; ?>" 
                                       class="btn btn-sm btn-outline-info"
                                       title="View Reports">
                                        <i class="fas fa-file-medical"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-child fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No children registered yet</h5>
                <p class="text-muted">Add your first child to get started with vaccination scheduling.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addChildModal">
                    <i class="fas fa-plus me-1"></i>Add First Child
                </button>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mt-5">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-male fa-2x text-primary mb-2"></i>
                        <h5>Male Children</h5>
                        <h3 class="text-primary">
                            <?php echo count(array_filter($children, fn($c) => $c['gender'] === 'male')); ?>
                        </h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-female fa-2x text-danger mb-2"></i>
                        <h5>Female Children</h5>
                        <h3 class="text-danger">
                            <?php echo count(array_filter($children, fn($c) => $c['gender'] === 'female')); ?>
                        </h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-baby fa-2x text-success mb-2"></i>
                        <h5>Under 1 Year</h5>
                        <h3 class="text-success">
                            <?php echo count(array_filter($children, function($c) {
                                $age = date_diff(date_create($c['date_of_birth']), date_create('today'))->y;
                                return $age < 1;
                            })); ?>
                        </h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-user fa-2x text-warning mb-2"></i>
                        <h5>1-5 Years</h5>
                        <h3 class="text-warning">
                            <?php echo count(array_filter($children, function($c) {
                                $age = date_diff(date_create($c['date_of_birth']), date_create('today'))->y;
                                return $age >= 1 && $age <= 5;
                            })); ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Child Modal -->
    <div class="modal fade" id="addChildModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Child</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Child's Name *</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date of Birth *</label>
                                <input type="date" class="form-control" name="date_of_birth" required max="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Gender *</label>
                                <select class="form-select" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Birth Weight (kg)</label>
                                <input type="number" step="0.01" class="form-control" name="birth_weight" placeholder="3.2">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Blood Group</label>
                                <select class="form-select" name="blood_group">
                                    <option value="">Select Blood Group</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_child" class="btn btn-primary">Add Child</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Child Modal -->
    <?php if ($edit_child): ?>
    <div class="modal fade show" id="editChildModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Child</h5>
                    <a href="children.php" class="btn-close"></a>
                </div>
                <form method="POST">
                    <input type="hidden" name="child_id" value="<?php echo $edit_child['id']; ?>">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Child's Name *</label>
                                <input type="text" class="form-control" name="name" value="<?php echo $edit_child['name']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date of Birth *</label>
                                <input type="date" class="form-control" name="date_of_birth" value="<?php echo $edit_child['date_of_birth']; ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Gender *</label>
                                <select class="form-select" name="gender" required>
                                    <option value="male" <?php echo $edit_child['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $edit_child['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo $edit_child['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Birth Weight (kg)</label>
                                <input type="number" step="0.01" class="form-control" name="birth_weight" value="<?php echo $edit_child['birth_weight']; ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Blood Group</label>
                                <select class="form-select" name="blood_group">
                                    <option value="">Select Blood Group</option>
                                    <option value="A+" <?php echo $edit_child['blood_group'] === 'A+' ? 'selected' : ''; ?>>A+</option>
                                    <option value="A-" <?php echo $edit_child['blood_group'] === 'A-' ? 'selected' : ''; ?>>A-</option>
                                    <option value="B+" <?php echo $edit_child['blood_group'] === 'B+' ? 'selected' : ''; ?>>B+</option>
                                    <option value="B-" <?php echo $edit_child['blood_group'] === 'B-' ? 'selected' : ''; ?>>B-</option>
                                    <option value="AB+" <?php echo $edit_child['blood_group'] === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                    <option value="AB-" <?php echo $edit_child['blood_group'] === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                    <option value="O+" <?php echo $edit_child['blood_group'] === 'O+' ? 'selected' : ''; ?>>O+</option>
                                    <option value="O-" <?php echo $edit_child['blood_group'] === 'O-' ? 'selected' : ''; ?>>O-</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="children.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" name="update_child" class="btn btn-warning">Update Child</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editChild(id) {
            window.location.href = 'children.php?edit=' + id;
        }

        // Show edit modal if editing
        <?php if ($edit_child): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = new bootstrap.Modal(document.getElementById('editChildModal'));
                modal.show();
            });
        <?php endif; ?>
    </script>
</body>
</html>
