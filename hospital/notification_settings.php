<?php
require_once '../config/session.php';
require_once '../config/database.php';
redirectIfNotHospital();

$database = new Database();
$db = $database->getConnection();

// Get hospital information and notification settings
$query = "SELECT h.*, ns.* FROM hospitals h
          LEFT JOIN hospital_notification_settings ns ON h.id = ns.hospital_id
          JOIN users u ON h.id = u.id 
          WHERE u.id = :user_id AND u.user_type = 'hospital'";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

// If no settings exist, create default settings
if (!isset($data['stock_threshold'])) {
    $query = "INSERT INTO hospital_notification_settings (hospital_id) VALUES (:hospital_id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':hospital_id', $_SESSION['user_id']);
    $stmt->execute();
    
    // Fetch the newly created settings
    $query = "SELECT * FROM hospital_notification_settings WHERE hospital_id = :hospital_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':hospital_id', $_SESSION['user_id']);
    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $settings = $data;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    try {
        $query = "UPDATE hospital_notification_settings SET 
                  new_appointment = :new_appointment,
                  appointment_reminder = :appointment_reminder,
                  appointment_cancellation = :appointment_cancellation,
                  vaccination_reminder = :vaccination_reminder,
                  stock_alert = :stock_alert,
                  stock_threshold = :stock_threshold,
                  email_notifications = :email_notifications,
                  sms_notifications = :sms_notifications,
                  reminder_days_before = :reminder_days_before,
                  updated_at = CURRENT_TIMESTAMP
                  WHERE hospital_id = :hospital_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':hospital_id', $_SESSION['user_id']);
        $stmt->bindParam(':new_appointment', isset($_POST['new_appointment']), PDO::PARAM_BOOL);
        $stmt->bindParam(':appointment_reminder', isset($_POST['appointment_reminder']), PDO::PARAM_BOOL);
        $stmt->bindParam(':appointment_cancellation', isset($_POST['appointment_cancellation']), PDO::PARAM_BOOL);
        $stmt->bindParam(':vaccination_reminder', isset($_POST['vaccination_reminder']), PDO::PARAM_BOOL);
        $stmt->bindParam(':stock_alert', isset($_POST['stock_alert']), PDO::PARAM_BOOL);
        $stmt->bindParam(':stock_threshold', $_POST['stock_threshold'], PDO::PARAM_INT);
        $stmt->bindParam(':email_notifications', isset($_POST['email_notifications']), PDO::PARAM_BOOL);
        $stmt->bindParam(':sms_notifications', isset($_POST['sms_notifications']), PDO::PARAM_BOOL);
        $stmt->bindParam(':reminder_days_before', $_POST['reminder_days_before'], PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success = "Notification settings updated successfully!";
            // Refresh settings
            $query = "SELECT * FROM hospital_notification_settings WHERE hospital_id = :hospital_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':hospital_id', $_SESSION['user_id']);
            $stmt->execute();
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to update settings.";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification Settings - Hospital Panel</title>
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
        .setting-card {
            transition: transform 0.2s;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .setting-card:hover {
            transform: translateY(-2px);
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
            <a class="nav-link" href="working_hours.php">
                <i class="fas fa-clock me-2"></i>Working Hours
            </a>
            <a class="nav-link" href="staff_management.php">
                <i class="fas fa-users me-2"></i>Staff Management
            </a>
            <a class="nav-link active" href="notification_settings.php">
                <i class="fas fa-bell me-2"></i>Notifications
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
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Notification Settings</h2>
                    <p class="text-muted">Manage your notification preferences</p>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="row g-4">
                    <!-- Appointment Notifications -->
                    <div class="col-md-6">
                        <div class="card setting-card h-100">
                            <div class="card-body">
                                <h5 class="card-title mb-4">
                                    <i class="fas fa-calendar-check me-2 text-primary"></i>
                                    Appointment Notifications
                                </h5>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="new_appointment" 
                                           name="new_appointment" <?php echo $settings['new_appointment'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="new_appointment">New appointment notifications</label>
                                </div>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="appointment_reminder" 
                                           name="appointment_reminder" <?php echo $settings['appointment_reminder'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="appointment_reminder">Appointment reminders</label>
                                </div>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="appointment_cancellation" 
                                           name="appointment_cancellation" <?php echo $settings['appointment_cancellation'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="appointment_cancellation">Appointment cancellation alerts</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Vaccination Notifications -->
                    <div class="col-md-6">
                        <div class="card setting-card h-100">
                            <div class="card-body">
                                <h5 class="card-title mb-4">
                                    <i class="fas fa-syringe me-2 text-success"></i>
                                    Vaccination Notifications
                                </h5>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="vaccination_reminder" 
                                           name="vaccination_reminder" <?php echo $settings['vaccination_reminder'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="vaccination_reminder">Vaccination schedule reminders</label>
                                </div>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="stock_alert" 
                                           name="stock_alert" <?php echo $settings['stock_alert'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="stock_alert">Low stock alerts</label>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Stock alert threshold</label>
                                    <input type="number" class="form-control" name="stock_threshold" 
                                           value="<?php echo $settings['stock_threshold']; ?>" min="1">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notification Methods -->
                    <div class="col-md-6">
                        <div class="card setting-card h-100">
                            <div class="card-body">
                                <h5 class="card-title mb-4">
                                    <i class="fas fa-envelope me-2 text-warning"></i>
                                    Notification Methods
                                </h5>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="email_notifications" 
                                           name="email_notifications" <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="email_notifications">Email notifications</label>
                                </div>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="sms_notifications" 
                                           name="sms_notifications" <?php echo $settings['sms_notifications'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sms_notifications">SMS notifications</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Timing Settings -->
                    <div class="col-md-6">
                        <div class="card setting-card h-100">
                            <div class="card-body">
                                <h5 class="card-title mb-4">
                                    <i class="fas fa-clock me-2 text-info"></i>
                                    Timing Settings
                                </h5>
                                <div class="mb-3">
                                    <label class="form-label">Send reminders days before appointment</label>
                                    <input type="number" class="form-control" name="reminder_days_before" 
                                           value="<?php echo $settings['reminder_days_before']; ?>" min="1" max="7">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" name="update_settings" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
