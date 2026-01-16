<?php
require_once '../includes/auth_check.php';
requireRole('admin');

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM students s JOIN users u ON s.user_id = u.id WHERE u.role = 'student'");
$total_students = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM companies c JOIN users u ON c.user_id = u.id WHERE u.role = 'company'");
$total_companies = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM internships");
$total_internships = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM applications");
$total_applications = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'accepted'");
$accepted_applications = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'rejected'");
$rejected_applications = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE status = 'present'");
$total_present = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE status = 'absent'");
$total_absent = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Reports & Analytics</h1>
                </div>

                <!-- Stats Cards -->
                <div class="dashboard-stats">
                    <div class="stat-card">
                        <h3><?php echo $total_students; ?></h3>
                        <p>Total Students</p>
                    </div>
                    
                    <div class="stat-card">
                        <h3><?php echo $total_companies; ?></h3>
                        <p>Total Companies</p>
                    </div>
                    
                    <div class="stat-card">
                        <h3><?php echo $total_internships; ?></h3>
                        <p>Total Internships</p>
                    </div>
                    
                    <div class="stat-card">
                        <h3><?php echo $total_applications; ?></h3>
                        <p>Total Applications</p>
                    </div>
                </div>

                <!-- Application Statistics -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Application Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3 class="text-success"><?php echo $accepted_applications; ?></h3>
                                        <p class="text-success">Accepted Applications</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3 class="text-danger"><?php echo $rejected_applications; ?></h3>
                                        <p class="text-danger">Rejected Applications</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3><?php echo $total_applications - ($accepted_applications + $rejected_applications); ?></h3>
                                        <p>Pending Applications</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attendance Statistics -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Attendance Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3 class="text-success"><?php echo $total_present; ?></h3>
                                        <p class="text-success">Days Present</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3 class="text-danger"><?php echo $total_absent; ?></h3>
                                        <p class="text-danger">Days Absent</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Report Links -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Quick Reports</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <a href="generate_student_report.php" class="btn btn-primary w-100 mb-2">
                                    <i class="bi bi-file-earmark-pdf"></i> Student Report
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="generate_company_report.php" class="btn btn-primary w-100 mb-2">
                                    <i class="bi bi-file-earmark-pdf"></i> Company Report
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="generate_attendance_report.php" class="btn btn-primary w-100 mb-2">
                                    <i class="bi bi-file-earmark-pdf"></i> Attendance Report
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="generate_evaluation_report.php" class="btn btn-primary w-100 mb-2">
                                    <i class="bi bi-file-earmark-pdf"></i> Evaluation Report
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>