<?php
require_once '../includes/auth_check.php';

// Only admin can access this page
if ($role !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

// Get all applications with related info
try {
    $stmt = $pdo->query("
        SELECT a.*, s.first_name, s.last_name, i.title as internship_title, c.company_name
        FROM applications a
        JOIN students s ON a.student_id = s.id
        JOIN internships i ON a.internship_id = i.id
        JOIN companies c ON i.company_id = c.id
        ORDER BY a.applied_at DESC
    ");
    $applications = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching applications: " . $e->getMessage();
    $applications = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applications - Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light-subtle">
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content-inner">
        <div class="col-12 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2 text-primary d-flex align-items-center">
                    <i class="bi bi-file-earmark-text me-2"></i>Manage Applications
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                    </div>
                </div>
            </div>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-body p-0">
                    <?php if (empty($applications)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-send-x text-muted" style="font-size: 4rem;"></i>
                            <h5 class="mt-3 fw-bold text-dark">No Applications Found</h5>
                            <p class="text-muted">No applications have been submitted to the system yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-dark text-white">
                                    <tr>
                                        <th class="ps-4 py-3">Student</th>
                                        <th>Internship</th>
                                        <th>Company</th>
                                        <th>Status</th>
                                        <th>Date Applied</th>
                                        <th class="text-end pe-4">Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $app): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; font-weight: bold;">
                                                        <?php echo strtoupper(substr($app['first_name'], 0, 1) . substr($app['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div class="fw-bold text-dark">
                                                        <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-dark fw-medium"><?php echo htmlspecialchars($app['internship_title']); ?></span>
                                            </td>
                                            <td>
                                                <span class="text-muted"><i class="bi bi-building me-1"></i><?php echo htmlspecialchars($app['company_name']); ?></span>
                                            </td>
                                            <td>
                                                <?php
                                                $status_color = match($app['status']) {
                                                    'accepted' => 'success',
                                                    'rejected' => 'danger',
                                                    'pending' => 'warning',
                                                    default => 'info'
                                                };
                                                ?>
                                                <span class="badge bg-<?php echo $status_color; ?>-subtle text-<?php echo $status_color; ?> border border-<?php echo $status_color; ?>-subtle rounded-pill px-3">
                                                    <?php echo ucfirst($app['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="text-dark small"><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></div>
                                                <div class="text-muted smaller"><?php echo date('h:i A', strtotime($app['applied_at'])); ?></div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-sm btn-outline-dark" title="View Application">
                                                    <i class="bi bi-eye"></i>
                                                </button>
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

    <?php include '../includes/footer.php'; ?>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
