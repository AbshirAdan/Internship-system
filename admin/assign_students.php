<?php
require_once '../includes/auth_check.php';
requireRole('admin');

$error_message = '';
$success_message = '';

// Get all pending applications with student and internship details
try {
    $stmt = $pdo->query("
        SELECT 
            a.id as application_id,
            a.status as application_status,
            a.motivation,
            a.applied_at,
            s.first_name,
            s.last_name,
            u.email,
            s.university,
            s.major,
            i.title as internship_title,
            i.location as internship_location,
            c.company_name,
            i.positions_available,
            i.status as internship_status,
            a.internship_id
        FROM applications a
        JOIN students s ON a.student_id = s.id
        JOIN users u ON s.user_id = u.id
        JOIN internships i ON a.internship_id = i.id
        JOIN companies c ON i.company_id = c.id
        WHERE a.status = 'pending'
        ORDER BY a.applied_at DESC
    ");
    $applications = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = 'Error fetching applications: ' . $e->getMessage();
    $applications = [];
}

// Get statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'pending'");
    $pending_applications = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'accepted'");
    $accepted_applications = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'rejected'");
    $rejected_applications = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM internship_assignments");
    $total_assignments = $stmt->fetchColumn();
} catch(PDOException $e) {
    $pending_applications = 0;
    $accepted_applications = 0;
    $rejected_applications = 0;
    $total_assignments = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Students - Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="main-content-inner">
        <div class="container-fluid">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Assign Students to Internships</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="internships.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-briefcase"></i> Manage Internships
                        </a>
                        <a href="students.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-people"></i> Manage Students
                        </a>
                    </div>
                </div>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success" role="alert">
                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-person-check text-success" style="font-size: 2rem;"></i>
                            </div>
                            <h3 class="text-success"><?php echo $accepted_applications; ?></h3>
                            <p class="text-muted mb-0">Accepted</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-clock text-warning" style="font-size: 2rem;"></i>
                            </div>
                            <h3 class="text-warning"><?php echo $pending_applications; ?></h3>
                            <p class="text-muted mb-0">Pending</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-x-circle text-danger" style="font-size: 2rem;"></i>
                            </div>
                            <h3 class="text-danger"><?php echo $rejected_applications; ?></h3>
                            <p class="text-muted mb-0">Rejected</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-people-fill text-primary" style="font-size: 2rem;"></i>
                            </div>
                            <h3 class="text-primary"><?php echo $total_assignments; ?></h3>
                            <p class="text-muted mb-0">Total Assignments</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Applications Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-send-check text-primary me-2"></i>
                        Pending Applications
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($applications)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                            <h5 class="mt-3">No pending applications</h5>
                            <p class="text-muted">There are no pending applications to assign.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Internship</th>
                                        <th>Company</th>
                                        <th>Applied Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $application): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 35px; height: 35px;">
                                                        <i class="bi bi-person text-white fs-6"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($application['email']); ?></small>
                                                        <div class="small">
                                                            <?php echo htmlspecialchars($application['university']); ?> - <?php echo htmlspecialchars($application['major']); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-medium"><?php echo htmlspecialchars($application['internship_title']); ?></div>
                                                <div class="small text-muted">
                                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($application['internship_location']); ?>
                                                </div>
                                                <div class="small">
                                                    <span class="badge bg-info"><?php echo $application['positions_available']; ?> positions</span>
                                                    <span class="badge bg-secondary"><?php echo ucfirst($application['internship_status']); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-medium"><?php echo htmlspecialchars($application['company_name']); ?></div>
                                            </td>
                                            <td>
                                                <div><?php echo date('M j, Y', strtotime($application['applied_at'])); ?></div>
                                                <small class="text-muted"><?php echo date('g:i A', strtotime($application['applied_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="view_internship.php?id=<?php echo $application['internship_id']; ?>" class="btn btn-sm btn-outline-primary" title="View Internship">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="assign_from_app.php?app_id=<?php echo $application['application_id']; ?>&internship_id=<?php echo $application['internship_id']; ?>" 
                                                       class="btn btn-sm btn-outline-success" 
                                                       title="Assign Student" 
                                                       onclick="return confirm('Are you sure you want to assign this student to the internship? This will accept their application and create an assignment record.')">
                                                        <i class="bi bi-check-circle"></i> Assign
                                                    </a>
                                                    <a href="javascript:void(0)" 
                                                       class="btn btn-sm btn-outline-danger" 
                                                       title="Reject Application" 
                                                       onclick="rejectApplication(<?php echo $application['application_id']; ?>)">
                                                        <i class="bi bi-x-circle"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        function rejectApplication(appId) {
            if (confirm('Are you sure you want to reject this application?')) {
                window.location.href = 'reject_application.php?id=' + appId;
            }
        }
    </script>
</body>
</html>