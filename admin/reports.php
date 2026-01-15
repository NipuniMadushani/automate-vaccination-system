<?php
require_once '../config/session.php';
require_once '../config/database.php';
redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// Get report data
$report_type = $_GET['report'] ?? 'overview';

// Overview statistics
$stats = [];
$queries = [
    'total_children' => "SELECT COUNT(*) as count FROM children",
    'total_parents' => "SELECT COUNT(*) as count FROM users WHERE user_type = 'parent' AND status = 'active'",
    'total_hospitals' => "SELECT COUNT(*) as count FROM hospitals WHERE status = 'active'",
    'total_vaccinations' => "SELECT COUNT(*) as count FROM vaccination_schedule",
    'completed_vaccinations' => "SELECT COUNT(*) as count FROM vaccination_schedule WHERE status = 'completed'",
    'pending_vaccinations' => "SELECT COUNT(*) as count FROM vaccination_schedule WHERE status = 'pending'",
    'total_appointments' => "SELECT COUNT(*) as count FROM appointments",
    'completed_appointments' => "SELECT COUNT(*) as count FROM appointments WHERE status = 'completed'"
];

foreach ($queries as $key => $query) {
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Vaccination completion by age group
$age_groups = [
    '0-6 months' => "SELECT COUNT(*) as count FROM vaccination_schedule vs 
                     JOIN children c ON vs.child_id = c.id 
                     WHERE TIMESTAMPDIFF(MONTH, c.date_of_birth, CURDATE()) BETWEEN 0 AND 6 
                     AND vs.status = 'completed'",
    '7-12 months' => "SELECT COUNT(*) as count FROM vaccination_schedule vs 
                      JOIN children c ON vs.child_id = c.id 
                      WHERE TIMESTAMPDIFF(MONTH, c.date_of_birth, CURDATE()) BETWEEN 7 AND 12 
                      AND vs.status = 'completed'",
    '1-2 years' => "SELECT COUNT(*) as count FROM vaccination_schedule vs 
                    JOIN children c ON vs.child_id = c.id 
                    WHERE TIMESTAMPDIFF(MONTH, c.date_of_birth, CURDATE()) BETWEEN 13 AND 24 
                    AND vs.status = 'completed'",
    '2+ years' => "SELECT COUNT(*) as count FROM vaccination_schedule vs 
                   JOIN children c ON vs.child_id = c.id 
                   WHERE TIMESTAMPDIFF(MONTH, c.date_of_birth, CURDATE()) > 24 
                   AND vs.status = 'completed'"
];

$age_stats = [];
foreach ($age_groups as $group => $query) {
    $stmt = $db->prepare($query);
    $stmt->execute();
    $age_stats[$group] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Hospital performance
$hospital_performance = [];
$query = "SELECT h.name, 
                 COUNT(a.id) as total_appointments,
                 SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                 SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending,
                 SUM(CASE WHEN a.status = 'rejected' THEN 1 ELSE 0 END) as rejected
          FROM hospitals h
          LEFT JOIN appointments a ON h.id = a.hospital_id
          WHERE h.status = 'active'
          GROUP BY h.id
          ORDER BY total_appointments DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$hospital_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vaccine usage
$vaccine_usage = [];
$query = "SELECT v.name, 
                 COUNT(vs.id) as total_scheduled,
                 SUM(CASE WHEN vs.status = 'completed' THEN 1 ELSE 0 END) as completed,
                 SUM(CASE WHEN vs.status = 'pending' THEN 1 ELSE 0 END) as pending
          FROM vaccines v
          LEFT JOIN vaccination_schedule vs ON v.id = vs.vaccine_id
          GROUP BY v.id
          ORDER BY total_scheduled DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$vaccine_usage = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle export functionality
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    $report_type = $_GET['report'] ?? 'overview';
    
    if ($export_type === 'pdf') {
        // Set headers for PDF download
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="vaccination_report_' . $report_type . '_' . date('Y-m-d') . '.pdf"');
        
        // Generate comprehensive PDF content with all report data
        $pdf_content = "%PDF-1.4\n";
        $pdf_content .= "1 0 obj\n";
        $pdf_content .= "<< /Type /Catalog /Pages 2 0 R >>\n";
        $pdf_content .= "endobj\n";
        $pdf_content .= "2 0 obj\n";
        $pdf_content .= "<< /Type /Pages /Kids [3 0 R] /Count 1 >>\n";
        $pdf_content .= "endobj\n";
        $pdf_content .= "3 0 obj\n";
        $pdf_content .= "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>\n";
        $pdf_content .= "endobj\n";
        $pdf_content .= "4 0 obj\n";
        $pdf_content .= "<< /Length 1000 >>\n";
        $pdf_content .= "stream\n";
        $pdf_content .= "BT\n";
        $pdf_content .= "/F1 12 Tf\n";
        
        // Report header
        $pdf_content .= "50 750 Td\n";
        $pdf_content .= "(Vaccination System Report - " . ucfirst($report_type) . ") Tj\n";
        $pdf_content .= "50 730 Td\n";
        $pdf_content .= "(Generated on: " . date('Y-m-d H:i:s') . ") Tj\n";
        $pdf_content .= "50 710 Td\n";
        $pdf_content .= "() Tj\n"; // Empty line
        
        if ($report_type === 'overview') {
            // Overview report details
            $pdf_content .= "50 690 Td\n";
            $pdf_content .= "(Total Children: " . $stats['total_children'] . ") Tj\n";
            $pdf_content .= "50 670 Td\n";
            $pdf_content .= "(Registered Parents: " . $stats['total_parents'] . ") Tj\n";
            $pdf_content .= "50 650 Td\n";
            $pdf_content .= "(Active Hospitals: " . $stats['total_hospitals'] . ") Tj\n";
            $pdf_content .= "50 630 Td\n";
            $pdf_content .= "(Total Vaccinations: " . $stats['total_vaccinations'] . ") Tj\n";
            $pdf_content .= "50 610 Td\n";
            $pdf_content .= "(Completed Vaccinations: " . $stats['completed_vaccinations'] . ") Tj\n";
            $pdf_content .= "50 590 Td\n";
            $pdf_content .= "(Pending Vaccinations: " . $stats['pending_vaccinations'] . ") Tj\n";
            $pdf_content .= "50 570 Td\n";
            $pdf_content .= "(Total Appointments: " . $stats['total_appointments'] . ") Tj\n";
            $pdf_content .= "50 550 Td\n";
            $pdf_content .= "(Completed Appointments: " . $stats['completed_appointments'] . ") Tj\n";
            
            // Performance metrics
            $pdf_content .= "50 520 Td\n";
            $pdf_content .= "(Performance Metrics:) Tj\n";
            $pdf_content .= "50 500 Td\n";
            $pdf_content .= "(Vaccination Completion Rate: " . round(($stats['completed_vaccinations'] / max(1, $stats['total_vaccinations'])) * 100) . "%) Tj\n";
            $pdf_content .= "50 480 Td\n";
            $pdf_content .= "(Appointment Success Rate: " . round(($stats['completed_appointments'] / max(1, $stats['total_appointments'])) * 100) . "%) Tj\n";
            
        } elseif ($report_type === 'vaccinations') {
            // Vaccinations report details
            $pdf_content .= "50 690 Td\n";
            $pdf_content .= "(Vaccine Usage Report:) Tj\n";
            $pdf_content .= "50 670 Td\n";
            $pdf_content .= "(Vaccine Name | Total Scheduled | Completed | Pending | Completion Rate) Tj\n";
            
            $y_position = 650;
            foreach ($vaccine_usage as $vaccine) {
                $completion_rate = $vaccine['total_scheduled'] > 0 ? round(($vaccine['completed'] / $vaccine['total_scheduled']) * 100) : 0;
                $pdf_content .= "50 " . $y_position . " Td\n";
                $pdf_content .= "(" . htmlspecialchars($vaccine['name']) . " | " . $vaccine['total_scheduled'] . " | " . $vaccine['completed'] . " | " . $vaccine['pending'] . " | " . $completion_rate . "%) Tj\n";
                $y_position -= 20;
                
                // Add new page if needed
                if ($y_position < 50) {
                    $pdf_content .= "ET\n";
                    $pdf_content .= "endstream\n";
                    $pdf_content .= "endobj\n";
                    // Add new page objects here (simplified for this example)
                    $y_position = 750;
                    $pdf_content .= "5 0 obj\n";
                    $pdf_content .= "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 6 0 R >>\n";
                    $pdf_content .= "endobj\n";
                    $pdf_content .= "6 0 obj\n";
                    $pdf_content .= "<< /Length 500 >>\n";
                    $pdf_content .= "stream\n";
                    $pdf_content .= "BT\n";
                    $pdf_content .= "/F1 12 Tf\n";
                }
            }
            
        } elseif ($report_type === 'hospitals') {
            // Hospitals report details
            $pdf_content .= "50 690 Td\n";
            $pdf_content .= "(Hospital Performance Report:) Tj\n";
            $pdf_content .= "50 670 Td\n";
            $pdf_content .= "(Hospital Name | Total Appointments | Completed | Pending | Rejected | Success Rate) Tj\n";
            
            $y_position = 650;
            foreach ($hospital_performance as $hospital) {
                $success_rate = $hospital['total_appointments'] > 0 ? round(($hospital['completed'] / $hospital['total_appointments']) * 100) : 0;
                $pdf_content .= "50 " . $y_position . " Td\n";
                $pdf_content .= "(" . htmlspecialchars($hospital['name']) . " | " . $hospital['total_appointments'] . " | " . $hospital['completed'] . " | " . $hospital['pending'] . " | " . $hospital['rejected'] . " | " . $success_rate . "%) Tj\n";
                $y_position -= 20;
                
                // Add new page if needed
                if ($y_position < 50) {
                    $pdf_content .= "ET\n";
                    $pdf_content .= "endstream\n";
                    $pdf_content .= "endobj\n";
                    // Add new page objects here (simplified for this example)
                    $y_position = 750;
                    $pdf_content .= "5 0 obj\n";
                    $pdf_content .= "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 6 0 R >>\n";
                    $pdf_content .= "endobj\n";
                    $pdf_content .= "6 0 obj\n";
                    $pdf_content .= "<< /Length 500 >>\n";
                    $pdf_content .= "stream\n";
                    $pdf_content .= "BT\n";
                    $pdf_content .= "/F1 12 Tf\n";
                }
            }
        }
        
        $pdf_content .= "ET\n";
        $pdf_content .= "endstream\n";
        $pdf_content .= "endobj\n";
        $pdf_content .= "xref\n";
        $pdf_content .= "0 7\n";
        $pdf_content .= "0000000000 65535 f \n";
        $pdf_content .= "0000000010 00000 n \n";
        $pdf_content .= "0000000053 00000 n \n";
        $pdf_content .= "0000000110 00000 n \n";
        $pdf_content .= "0000000234 00000 n \n";
        $pdf_content .= "0000001250 00000 n \n";
        $pdf_content .= "0000001350 00000 n \n";
        $pdf_content .= "trailer\n";
        $pdf_content .= "<< /Size 7 /Root 1 0 R >>\n";
        $pdf_content .= "startxref\n";
        $pdf_content .= "1500\n";
        $pdf_content .= "%%EOF";
        
        echo $pdf_content;
        exit;
        
    } elseif ($export_type === 'excel') {
        // Set headers for Excel download
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="vaccination_report_' . $report_type . '_' . date('Y-m-d') . '.xls"');
        
        // Simple Excel content
        echo "<table border='1'>\n";
        echo "<tr><th colspan='5'>Vaccination System Report - " . ucfirst($report_type) . "</th></tr>\n";
        echo "<tr><th colspan='5'>Generated on: " . date('Y-m-d H:i:s') . "</th></tr>\n";
        echo "<tr><td colspan='5'></td></tr>\n";
        
        if ($report_type === 'overview') {
            echo "<tr><th>Metric</th><th>Value</th></tr>\n";
            echo "<tr><td>Total Children</td><td>" . $stats['total_children'] . "</td></tr>\n";
            echo "<tr><td>Registered Parents</td><td>" . $stats['total_parents'] . "</td></tr>\n";
            echo "<tr><td>Active Hospitals</td><td>" . $stats['total_hospitals'] . "</td></tr>\n";
            echo "<tr><td>Total Vaccinations</td><td>" . $stats['total_vaccinations'] . "</td></tr>\n";
            echo "<tr><td>Completed Vaccinations</td><td>" . $stats['completed_vaccinations'] . "</td></tr>\n";
            echo "<tr><td>Pending Vaccinations</td><td>" . $stats['pending_vaccinations'] . "</td></tr>\n";
            echo "<tr><td>Total Appointments</td><td>" . $stats['total_appointments'] . "</td></tr>\n";
            echo "<tr><td>Completed Appointments</td><td>" . $stats['completed_appointments'] . "</td></tr>\n";
            
        } elseif ($report_type === 'vaccinations') {
            echo "<tr><th>Vaccine Name</th><th>Total Scheduled</th><th>Completed</th><th>Pending</th><th>Completion Rate</th></tr>\n";
            foreach ($vaccine_usage as $vaccine) {
                $completion_rate = $vaccine['total_scheduled'] > 0 ? round(($vaccine['completed'] / $vaccine['total_scheduled']) * 100) : 0;
                echo "<tr>\n";
                echo "<td>" . htmlspecialchars($vaccine['name']) . "</td>\n";
                echo "<td>" . $vaccine['total_scheduled'] . "</td>\n";
                echo "<td>" . $vaccine['completed'] . "</td>\n";
                echo "<td>" . $vaccine['pending'] . "</td>\n";
                echo "<td>" . $completion_rate . "%</td>\n";
                echo "</tr>\n";
            }
            
        } elseif ($report_type === 'hospitals') {
            echo "<tr><th>Hospital Name</th><th>Total Appointments</th><th>Completed</th><th>Pending</th><th>Rejected</th><th>Success Rate</th></tr>\n";
            foreach ($hospital_performance as $hospital) {
                $success_rate = $hospital['total_appointments'] > 0 ? round(($hospital['completed'] / $hospital['total_appointments']) * 100) : 0;
                echo "<tr>\n";
                echo "<td>" . htmlspecialchars($hospital['name']) . "</td>\n";
                echo "<td>" . $hospital['total_appointments'] . "</td>\n";
                echo "<td>" . $hospital['completed'] . "</td>\n";
                echo "<td>" . $hospital['pending'] . "</td>\n";
                echo "<td>" . $hospital['rejected'] . "</td>\n";
                echo "<td>" . $success_rate . "%</td>\n";
                echo "</tr>\n";
            }
        }
        
        echo "</table>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Export dropdown hover effects */
        .dropdown-menu {
            display: none;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border-radius: 10px;
        }
        .dropdown:hover > .dropdown-menu {
            display: block;
        }
        .dropdown-menu .dropdown-item {
            transition: all 0.3s ease;
            padding: 10px 15px;
        }
        
        .dropdown-menu .dropdown-item i {
            transition: transform 0.3s ease;
        }
        .dropdown-menu .dropdown-item:hover i {
            transform: scale(1.2);
        }
        .dropdown-menu .dropdown-item[href*="export=pdf"]:hover {
            background-color: #dc3545;
            color: white;
            transform: translateX(5px);
        }
        .dropdown-menu .dropdown-item[href*="export=excel"]:hover {
            background-color: #198754;
            color: white;
            transform: translateX(5px);
        }
        .dropdown-menu .dropdown-item[onclick*="window.print"]:hover {
            background-color: #6c757d;
            color: white;
            transform: translateX(5px);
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
            <a class="nav-link" href="dashboard.php">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </a>
            <a class="nav-link" href="children.php">
                <i class="fas fa-child me-2"></i>All Children
            </a>
            <a class="nav-link" href="vaccination_dates.php">
                <i class="fas fa-calendar-alt me-2"></i>Vaccination Dates
            </a>
            <a class="nav-link active" href="reports.php">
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
            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">System Reports & Analytics</h2>
            <div class="d-flex align-items-center">                             
                <div class="dropdown">
                    <button class="btn btn-outline-success dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-download me-1"></i>Export Reports
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="?export=pdf&report=<?php echo $report_type; ?>"><i class="fas fa-file-pdf me-2"></i>PDF Report</a></li>
                        <li><a class="dropdown-item" href="?export=excel&report=<?php echo $report_type; ?>"><i class="fas fa-file-excel me-2"></i>Excel Report</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="#" onclick="window.print()"><i class="fas fa-print me-2"></i>Print Report</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Report Navigation -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <a href="?report=overview" class="btn btn-<?php echo $report_type === 'overview' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-chart-pie me-1"></i>Overview
                    </a>
                    <a href="?report=vaccinations" class="btn btn-<?php echo $report_type === 'vaccinations' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-syringe me-1"></i>Vaccinations
                    </a>
                    <a href="?report=appointments" class="btn btn-<?php echo $report_type === 'appointments' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-calendar-check me-1"></i>Appointments
                    </a>
                    <a href="?report=hospitals" class="btn btn-<?php echo $report_type === 'hospitals' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-hospital me-1"></i>Hospitals
                    </a>
                </div>
            </div>
        </div>

        <?php if ($report_type === 'overview'): ?>
        <!-- Overview Report -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card stat-card text-white bg-primary">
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
            <div class="col-md-3">
                <div class="card stat-card text-white bg-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Registered Parents</h6>
                                <h2 class="fw-bold"><?php echo $stats['total_parents']; ?></h2>
                            </div>
                            <i class="fas fa-users fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Active Hospitals</h6>
                                <h2 class="fw-bold"><?php echo $stats['total_hospitals']; ?></h2>
                            </div>
                            <i class="fas fa-hospital fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Vaccinations</h6>
                                <h2 class="fw-bold"><?php echo $stats['total_vaccinations']; ?></h2>
                            </div>
                            <i class="fas fa-syringe fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4">
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="mb-3"><i class="fas fa-chart-pie me-2"></i>Vaccination Status</h5>
                    <div style="height: 250px; width: 100%;">
                        <canvas id="vaccinationStatusChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="mb-3"><i class="fas fa-baby me-2"></i>Vaccinations by Age Group</h5>
                    <div style="height: 250px; width: 100%;">
                        <canvas id="ageGroupChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-tachometer-alt me-2"></i>Performance Metrics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="bg-light p-3 rounded">
                                    <h4 class="text-success"><?php echo round(($stats['completed_vaccinations'] / max(1, $stats['total_vaccinations'])) * 100); ?>%</h4>
                                    <small class="text-muted">Vaccination Completion Rate</small>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="bg-light p-3 rounded">
                                    <h4 class="text-primary"><?php echo round(($stats['completed_appointments'] / max(1, $stats['total_appointments'])) * 100); ?>%</h4>
                                    <small class="text-muted">Appointment Success Rate</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Pending Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="bg-light p-3 rounded">
                                    <h4 class="text-warning"><?php echo $stats['pending_vaccinations']; ?></h4>
                                    <small class="text-muted">Pending Vaccinations</small>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="bg-light p-3 rounded">
                                    <h4 class="text-danger"><?php echo $stats['total_appointments'] - $stats['completed_appointments']; ?></h4>
                                    <small class="text-muted">Pending Appointments</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif ($report_type === 'vaccinations'): ?>
        <!-- Vaccinations Report -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-syringe me-2"></i>Vaccine Usage Report</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Vaccine Name</th>
                                <th>Total Scheduled</th>
                                <th>Completed</th>
                                <th>Pending</th>
                                <th>Completion Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vaccine_usage as $vaccine): 
                                $completion_rate = $vaccine['total_scheduled'] > 0 ? round(($vaccine['completed'] / $vaccine['total_scheduled']) * 100) : 0;
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($vaccine['name']); ?></td>
                                    <td><?php echo $vaccine['total_scheduled']; ?></td>
                                    <td>
                                        <span class="badge bg-success"><?php echo $vaccine['completed']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning"><?php echo $vaccine['pending']; ?></span>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" role="progressbar" 
                                                 style="width: <?php echo $completion_rate; ?>%"
                                                 aria-valuenow="<?php echo $completion_rate; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                        <small><?php echo $completion_rate; ?>%</small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php elseif ($report_type === 'hospitals'): ?>
        <!-- Hospitals Report -->
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-hospital me-2"></i>Hospital Performance Report</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Hospital Name</th>
                                <th>Total Appointments</th>
                                <th>Completed</th>
                                <th>Pending</th>
                                <th>Rejected</th>
                                <th>Success Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hospital_performance as $hospital): 
                                $success_rate = $hospital['total_appointments'] > 0 ? round(($hospital['completed'] / $hospital['total_appointments']) * 100) : 0;
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($hospital['name']); ?></td>
                                    <td><?php echo $hospital['total_appointments']; ?></td>
                                    <td>
                                        <span class="badge bg-success"><?php echo $hospital['completed']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning"><?php echo $hospital['pending']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-danger"><?php echo $hospital['rejected']; ?></span>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" role="progressbar" 
                                                 style="width: <?php echo $success_rate; ?>%"
                                                 aria-valuenow="<?php echo $success_rate; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                        <small><?php echo $success_rate; ?>%</small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Vaccination Status Chart
        const statusCtx = document.getElementById('vaccinationStatusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'Pending', 'Missed'],
                datasets: [{
                    data: [
                        <?php echo $stats['completed_vaccinations']; ?>,
                        <?php echo $stats['pending_vaccinations']; ?>,
                        <?php echo $stats['total_vaccinations'] - $stats['completed_vaccinations'] - $stats['pending_vaccinations']; ?>
                    ],
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Age Group Chart
        const ageCtx = document.getElementById('ageGroupChart').getContext('2d');
        new Chart(ageCtx, {
            type: 'bar',
            data: {
                labels: ['0-6 months', '7-12 months', '1-2 years', '2+ years'],
                datasets: [{
                    label: 'Vaccinations Completed',
                    data: [
                        <?php echo $age_stats['0-6 months']; ?>,
                        <?php echo $age_stats['7-12 months']; ?>,
                        <?php echo $age_stats['1-2 years']; ?>,
                        <?php echo $age_stats['2+ years']; ?>
                    ],
                    backgroundColor: '#007bff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
