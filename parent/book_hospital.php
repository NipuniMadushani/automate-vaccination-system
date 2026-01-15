<?php
require_once '../config/session.php';
require_once '../config/database.php';
redirectIfNotParent();

$database = new Database();
$db = $database->getConnection();

// Get parent's children
$query = "SELECT * FROM children WHERE parent_id = :parent_id ORDER BY name";
$stmt = $db->prepare($query);
$stmt->bindParam(':parent_id', $_SESSION['user_id']);
$stmt->execute();
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all hospitals
$query = "SELECT * FROM hospitals WHERE status = 'active' ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$hospitals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get vaccines
$query = "SELECT * FROM vaccines WHERE status = 'available' ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$vaccines = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $child_id = $_POST['child_id'];
    $hospital_id = $_POST['hospital_id'];
    $vaccine_id = $_POST['vaccine_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $notes = $_POST['notes'];

    // Check if the selected hospital has the vaccine in stock
    $query = "SELECT quantity FROM hospital_vaccines WHERE hospital_id = :hospital_id AND vaccine_id = :vaccine_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':hospital_id', $hospital_id);
    $stmt->bindParam(':vaccine_id', $vaccine_id);
    $stmt->execute();
    $vaccine_stock = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$vaccine_stock || $vaccine_stock['quantity'] <= 0) {
        $error = "Selected vaccine is not available at this hospital. Please choose another hospital or vaccine.";
    } else {
        // Book appointment
        $query = "INSERT INTO appointments (parent_id, child_id, hospital_id, vaccine_id, appointment_date, appointment_time, notes) 
                  VALUES (:parent_id, :child_id, :hospital_id, :vaccine_id, :appointment_date, :appointment_time, :notes)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':parent_id', $_SESSION['user_id']);
        $stmt->bindParam(':child_id', $child_id);
        $stmt->bindParam(':hospital_id', $hospital_id);
        $stmt->bindParam(':vaccine_id', $vaccine_id);
        $stmt->bindParam(':appointment_date', $appointment_date);
        $stmt->bindParam(':appointment_time', $appointment_time);
        $stmt->bindParam(':notes', $notes);

        if ($stmt->execute()) {
            $success = "Appointment booked successfully! It will be reviewed by the hospital.";
        } else {
            $error = "Failed to book appointment. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Hospital Appointment - Parent Dashboard</title>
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
        .booking-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .hospital-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .hospital-card:hover {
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
            <a class="nav-link" href="children.php">
                <i class="fas fa-child me-2"></i>My Children
            </a>
            <a class="nav-link" href="vaccination_schedule.php">
                <i class="fas fa-calendar-alt me-2"></i>Vaccination Schedule
            </a>
            <a class="nav-link active" href="book_hospital.php">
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
            <h2 class="fw-bold">Book Hospital Appointment</h2>
            <a href="appointments.php" class="btn btn-outline-primary">
                <i class="fas fa-calendar me-1"></i>View My Appointments
            </a>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Booking Form -->
        <div class="card booking-card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>New Appointment Booking</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Child *</label>
                            <select class="form-select" name="child_id" required>
                                <option value="">Select Child</option>
                                <?php foreach ($children as $child): ?>
                                    <option value="<?php echo $child['id']; ?>" <?php echo isset($_GET['child_id']) && $_GET['child_id'] == $child['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($child['name']); ?> 
                                        (<?php echo date_diff(date_create($child['date_of_birth']), date_create('today'))->y; ?> years)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($children) === 0): ?>
                                <small class="text-danger">No children registered. <a href="children.php?action=add">Add a child first</a>.</small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Vaccine *</label>
                            <select class="form-select" name="vaccine_id" required>
                                <option value="">Select Vaccine</option>
                                <?php foreach ($vaccines as $vaccine): ?>
                                    <option value="<?php echo $vaccine['id']; ?>">
                                        <?php echo htmlspecialchars($vaccine['name']); ?> 
                                        (<?php echo $vaccine['recommended_age_months']; ?> months)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Hospital *</label>
                            <select class="form-select" name="hospital_id" required>
                                <option value="">Select Hospital</option>
                                <?php foreach ($hospitals as $hospital): ?>
                                    <option value="<?php echo $hospital['id']; ?>">
                                        <?php echo htmlspecialchars($hospital['name']); ?> 
                                        - <?php echo substr($hospital['address'], 0, 30); ?>...
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Appointment Date *</label>
                            <input type="date" class="form-control" name="appointment_date" required 
                                   min="<?php echo date('Y-m-d'); ?>" 
                                   max="<?php echo date('Y-m-d', strtotime('+3 months')); ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Appointment Time *</label>
                            <select class="form-select" name="appointment_time" required>
                                <option value="">Select Time</option>
                                <?php 
                                $start = strtotime('09:00');
                                $end = strtotime('17:00');
                                for ($time = $start; $time <= $end; $time = strtotime('+30 minutes', $time)): ?>
                                    <option value="<?php echo date('H:i:s', $time); ?>">
                                        <?php echo date('h:i A', $time); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Additional Notes</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Any special requirements or notes..."></textarea>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Booking Information:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Appointments are subject to hospital approval</li>
                            <li>You will receive confirmation via email</li>
                            <li>Please arrive 15 minutes before your appointment</li>
                            <li>Bring your child's vaccination card and ID</li>
                        </ul>
                    </div>

                    <button type="submit" name="book_appointment" class="btn btn-primary w-100 py-2" 
                            <?php echo count($children) === 0 ? 'disabled' : ''; ?>>
                        <i class="fas fa-calendar-check me-2"></i>Book Appointment
                    </button>
                </form>
            </div>
        </div>

        <!-- Available Hospitals -->
        <div class="card mt-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-hospital me-2"></i>Available Hospitals</h5>
            </div>
            <div class="card-body">
                <?php if (count($hospitals) > 0): ?>
                    <div class="row g-4">
                        <?php foreach ($hospitals as $hospital): 
                            // Get hospital's vaccine availability
                            $query = "SELECT COUNT(*) as available_vaccines 
                                     FROM hospital_vaccines 
                                     WHERE hospital_id = :hospital_id AND quantity > 0";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(':hospital_id', $hospital['id']);
                            $stmt->execute();
                            $available_vaccines = $stmt->fetch(PDO::FETCH_ASSOC)['available_vaccines'];
                        ?>
                            <div class="col-md-6">
                                <div class="card hospital-card">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($hospital['name']); ?></h6>
                                        <p class="card-text text-muted">
                                            <small>
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?php echo substr($hospital['address'], 0, 50); ?>...
                                            </small>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-info">
                                                <i class="fas fa-syringe me-1"></i>
                                                <?php echo $available_vaccines; ?> vaccines available
                                            </span>
                                            <?php if ($hospital['phone']): ?>
                                                <a href="tel:<?php echo $hospital['phone']; ?>" class="text-decoration-none">
                                                    <i class="fas fa-phone text-primary"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($hospital['contact_person']): ?>
                                            <small class="text-muted">
                                                Contact: <?php echo $hospital['contact_person']; ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No hospitals available for booking</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Vaccination Guidelines -->
        <div class="card mt-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Vaccination Guidelines</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Before Vaccination:</h6>
                        <ul>
                            <li>Ensure your child is healthy and well-rested</li>
                            <li>Bring previous vaccination records</li>
                            <li>Inform about any allergies or medical conditions</li>
                            <li>Dress your child in comfortable clothing</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>After Vaccination:</h6>
                        <ul>
                            <li>Stay at the hospital for 15-30 minutes for observation</li>
                            <li>Apply cool compress if there's swelling</li>
                            <li>Monitor for any adverse reactions</li>
                            <li>Keep the vaccination card updated</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-select child if coming from child page
        <?php if (isset($_GET['child_id'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelector('select[name="child_id"]').value = <?php echo $_GET['child_id']; ?>;
            });
        <?php endif; ?>

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const appointmentDate = new Date(document.querySelector('input[name="appointment_date"]').value);
            const today = new Date();
            
            if (appointmentDate < today) {
                e.preventDefault();
                alert('Please select a future date for the appointment.');
            }
        });
    </script>
</body>
</html>
