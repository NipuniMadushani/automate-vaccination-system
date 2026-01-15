<?php
require_once '../config/session.php';
require_once '../config/database.php';
redirectIfNotParent();

$database = new Database();
$db = $database->getConnection();

// Get child ID from query parameter
$child_id = isset($_GET['child_id']) ? $_GET['child_id'] : null;

// Get parent's children
$query = "SELECT * FROM children WHERE parent_id = :parent_id ORDER BY name";
$stmt = $db->prepare($query);
$stmt->bindParam(':parent_id', $_SESSION['user_id']);
$stmt->execute();
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get vaccination data for selected child or all children
$vaccination_data = [];
if ($child_id) {
    // Single child report
    $query = "SELECT vs.*, v.name as vaccine_name, v.recommended_age_months, 
                     h.name as hospital_name, c.name as child_name,
                     c.date_of_birth, c.gender, c.blood_group
              FROM vaccination_schedule vs
              JOIN vaccines v ON vs.vaccine_id = v.id
              LEFT JOIN hospitals h ON vs.hospital_id = h.id
              JOIN children c ON vs.child_id = c.id
              WHERE vs.child_id = :child_id 
              AND c.parent_id = :parent_id
              ORDER BY vs.scheduled_date ASC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':child_id', $child_id);
    $stmt->bindParam(':parent_id', $_SESSION['user_id']);
    $stmt->execute();
    $vaccination_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // All children report
    $child_ids = array_column($children, 'id');
    if (!empty($child_ids)) {
        $placeholders = implode(',', array_fill(0, count($child_ids), '?'));
        $query = "SELECT vs.*, v.name as vaccine_name, v.recommended_age_months, 
                         h.name as hospital_name, c.name as child_name,
                         c.date_of_birth, c.gender, c.blood_group
                  FROM vaccination_schedule vs
                  JOIN vaccines v ON vs.vaccine_id = v.id
                  LEFT JOIN hospitals h ON vs.hospital_id = h.id
                  JOIN children c ON vs.child_id = c.id
                  WHERE vs.child_id IN ($placeholders)
                  ORDER BY c.name, vs.scheduled_date ASC";
        $stmt = $db->prepare($query);
        $stmt->execute($child_ids);
        $vaccination_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Export functionality
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    $report_type = $_GET['report'] ?? 'vaccinations';
    
    if ($export_type === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="child_vaccination_report_' . date('Y-m-d') . '.pdf"');
        
        // Generate comprehensive PDF content with all vaccination data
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
        $pdf_content .= "<< /Length 2000 >>\n";
        $pdf_content .= "stream\n";
        $pdf_content .= "BT\n";
        $pdf_content .= "/F1 12 Tf\n";
        
        // Report header
        $pdf_content .= "50 750 Td\n";
        $pdf_content .= "(Child Vaccination Report) Tj\n";
        $pdf_content .= "50 730 Td\n";
        $pdf_content .= "(Generated on: " . date('Y-m-d H:i:s') . ") Tj\n";
        $pdf_content .= "50 710 Td\n";
        $pdf_content .= "(Total Records: " . count($vaccination_data) . ") Tj\n";
        $pdf_content .= "50 690 Td\n";
        $pdf_content .= "() Tj\n"; // Empty line
        
        // Column headers
        $pdf_content .= "50 670 Td\n";
        $pdf_content .= "(Child Name | DOB | Gender | Vaccine | Scheduled Date | Status | Hospital | Completed Date) Tj\n";
        
        $y_position = 650;
        foreach ($vaccination_data as $record) {
            $child_name = htmlspecialchars($record['child_name']);
            $dob = date('M d, Y', strtotime($record['date_of_birth']));
            $gender = ucfirst($record['gender']);
            $vaccine = htmlspecialchars($record['vaccine_name']);
            $scheduled_date = date('M d, Y', strtotime($record['scheduled_date']));
            $status = ucfirst($record['status']);
            $hospital = $record['hospital_name'] ? htmlspecialchars($record['hospital_name']) : 'N/A';
            $completed_date = $record['completed_date'] ? date('M d, Y', strtotime($record['completed_date'])) : 'N/A';
            
            $pdf_content .= "50 " . $y_position . " Td\n";
            $pdf_content .= "(" . $child_name . " | " . $dob . " | " . $gender . " | " . $vaccine . " | " . $scheduled_date . " | " . $status . " | " . $hospital . " | " . $completed_date . ") Tj\n";
            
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
                $pdf_content .= "<< /Length 1000 >>\n";
                $pdf_content .= "stream\n";
                $pdf_content .= "BT\n";
                $pdf_content .= "/F1 12 Tf\n";
            }
        }
        
        // Statistics summary
        $pdf_content .= "50 " . ($y_position - 40) . " Td\n";
        $pdf_content .= "(Summary Statistics:) Tj\n";
        $pdf_content .= "50 " . ($y_position - 60) . " Td\n";
        $pdf_content .= "(Total Vaccinations: " . $stats['total'] . ") Tj\n";
        $pdf_content .= "50 " . ($y_position - 80) . " Td\n";
        $pdf_content .= "(Completed: " . $stats['completed'] . ") Tj\n";
        $pdf_content .= "50 " . ($y_position - 100) . " Td\n";
        $pdf_content .= "(Pending: " . $stats['pending'] . ") Tj\n";
        $pdf_content .= "50 " . ($y_position - 120) . " Td\n";
        $pdf_content .= "(Missed: " . $stats['missed'] . ") Tj\n";
        $completion_rate = $stats['total'] > 0 ? round(($stats['completed'] / $stats['total'] * 100), 1) : 0;
        $pdf_content .= "50 " . ($y_position - 140) . " Td\n";
        $pdf_content .= "(Completion Rate: " . $completion_rate . "%) Tj\n";
        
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
        $pdf_content .= "2500\n";
        $pdf_content .= "%%EOF\n";
        
        echo $pdf_content;
        exit;
        
    } elseif ($export_type === 'excel') {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="child_vaccination_report_' . date('Y-m-d') . '.xls"');
        
        echo "<html>";
        echo "<head>";
        echo "<style>";
        echo "table { border-collapse: collapse; width: 100%; }";
        echo "th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }";
        echo "th { background-color: #f2f2f2; }";
        echo "</style>";
        echo "</head>";
        echo "<body>";
        echo "<h2>Child Vaccination Report</h2>";
        echo "<p>Generated on: " . date('Y-m-d H:i:s') . "</p>";
        echo "<p>Total Records: " . count($vaccination_data) . "</p>";
        
        echo "<table>";
        echo "<tr>";
        echo "<th>Child Name</th>";
        echo "<th>Date of Birth</th>";
        echo "<th>Gender</th>";
        echo "<th>Vaccine</th>";
        echo "<th>Scheduled Date</th>";
        echo "<th>Status</th>";
        echo "<th>Hospital</th>";
        echo "<th>Completed Date</th>";
        echo "</tr>";
        
        foreach ($vaccination_data as $record) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($record['child_name']) . "</td>";
            echo "<td>" . date('M d, Y', strtotime($record['date_of_birth'])) . "</td>";
            echo "<td>" . ucfirst($record['gender']) . "</td>";
            echo "<td>" . htmlspecialchars($record['vaccine_name']) . "</td>";
            echo "<td>" . date('M d, Y', strtotime($record['scheduled_date'])) . "</td>";
            echo "<td>" . ucfirst($record['status']) . "</td>";
            echo "<td>" . ($record['hospital_name'] ? htmlspecialchars($record['hospital_name']) : 'N/A') . "</td>";
            echo "<td>" . ($record['completed_date'] ? date('M d, Y', strtotime($record['completed_date'])) : 'N/A') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        echo "</body>";
        echo "</html>";
        exit;
    }
}

// Calculate statistics
$stats = [
    'total' => count($vaccination_data),
    'completed' => count(array_filter($vaccination_data, fn($v) => $v['status'] === 'completed')),
    'pending' => count(array_filter($vaccination_data, fn($v) => $v['status'] === 'pending')),
    'missed' => count(array_filter($vaccination_data, fn($v) => $v['status'] === 'missed'))
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vaccination Reports - Parent Dashboard</title>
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
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .progress {
            height: 8px;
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
            <a class="nav-link" href="book_hospital.php">
                <i class="fas fa-hospital me-2"></i>Book Hospital
            </a>
            <a class="nav-link" href="appointments.php">
                <i class="fas fa-calendar-check me-2"></i>My Appointments
            </a>
            <a class="nav-link active" href="reports.php">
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
            <h2 class="fw-bold">Vaccination Reports</h2>
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-download me-1"></i>Export Reports
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="?export=pdf&report=vaccinations<?php echo $child_id ? '&child_id=' . $child_id : ''; ?>">
                        <i class="fas fa-file-pdf me-2"></i>PDF Report
                    </a></li>
                    <li><a class="dropdown-item" href="?export=excel&report=vaccinations<?php echo $child_id ? '&child_id=' . $child_id : ''; ?>">
                        <i class="fas fa-file-excel me-2"></i>Excel Report
                    </a></li>
                </ul>
            </div>
        </div>

        <!-- Child Selection -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Select Child</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <select class="form-select" name="child_id" onchange="this.form.submit()">
                            <option value="">All Children</option>
                            <?php foreach ($children as $child): ?>
                                <option value="<?php echo $child['id']; ?>" <?php echo $child_id == $child['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($child['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card stat-card text-white bg-primary">
                    <div class="card-body text-center">
                        <i class="fas fa-syringe fa-2x mb-2"></i>
                        <h6>Total Vaccinations</h6>
                        <h2 class="fw-bold"><?php echo $stats['total']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-success">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                        <h6>Completed</h6>
                        <h2 class="fw-bold"><?php echo $stats['completed']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-warning">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                        <h6>Pending</h6>
                        <h2 class="fw-bold"><?php echo $stats['pending']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-danger">
                    <div class="card-body text-center">
                        <i class="fas fa-times-circle fa-2x mb-2"></i>
                        <h6>Missed</h6>
                        <h2 class="fw-bold"><?php echo $stats['missed']; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vaccination Report -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                    <i class="fas fa-file-medical me-2"></i>
                    <?php echo $child_id ? 'Child Vaccination Report' : 'All Children Vaccination Report'; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (count($vaccination_data) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Child Name</th>
                                    <th>Date of Birth</th>
                                    <th>Gender</th>
                                    <th>Vaccine</th>
                                    <th>Scheduled Date</th>
                                    <th>Status</th>
                                    <th>Hospital</th>
                                    <th>Completed Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vaccination_data as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['child_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($record['date_of_birth'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $record['gender'] === 'male' ? 'primary' : 'danger'; ?>">
                                                <?php echo ucfirst($record['gender']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($record['vaccine_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($record['scheduled_date'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                switch($record['status']) {
                                                    case 'completed': echo 'success'; break;
                                                    case 'pending': echo 'warning'; break;
                                                    case 'missed': echo 'danger'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $record['hospital_name'] ? htmlspecialchars($record['hospital_name']) : 'N/A'; ?></td>
                                        <td><?php echo $record['completed_date'] ? date('M d, Y', strtotime($record['completed_date'])) : 'N/A'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-file-medical fa-4x text-muted mb-3"></i>
                        <h5 class="text-muted">No vaccination records found</h5>
                        <p class="text-muted">
                            <?php echo $child_id ? 'This child has no vaccination records yet.' : 'No children have vaccination records yet.'; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Progress Summary -->
        <?php if (count($vaccination_data) > 0): ?>
        <div class="card mt-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Progress Summary</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Completion Rate</h6>
                        <div class="progress mb-3">
                            <div class="progress-bar bg-success" 
                                 style="width: <?php echo $stats['total'] > 0 ? ($stats['completed'] / $stats['total'] * 100) : 0; ?>%">
                            </div>
                        </div>
                        <small class="text-muted">
                            <?php echo $stats['total'] > 0 ? round($stats['completed'] / $stats['total'] * 100, 1) : 0; ?>% Complete
                            (<?php echo $stats['completed']; ?> of <?php echo $stats['total']; ?> vaccinations)
                        </small>
                    </div>
                    <div class="col-md-6">
                        <h6>Status Distribution</h6>
                        <div class="d-flex justify-content-between">
                            <span class="badge bg-success">Completed: <?php echo $stats['completed']; ?></span>
                            <span class="badge bg-warning">Pending: <?php echo $stats['pending']; ?></span>
                            <span class="badge bg-danger">Missed: <?php echo $stats['missed']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
