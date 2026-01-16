<?php
require_once '../includes/auth_check.php';

// Only company can access this page
if ($role !== 'company') {
    header('Location: ../auth/login.php');
    exit();
}

// Get company details
$stmt = $conn->prepare("SELECT * FROM companies WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$company = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Only approved companies can access this page
if (!$company['is_approved']) {
    header('Location: ../auth/logout.php');
    exit();
}

// Get applications for this company's internships
$sql = "SELECT a.*, i.title as internship_title, s.first_name, s.last_name, s.university, s.major, u.email, s.phone
    FROM applications a
    JOIN internships i ON a.internship_id = i.id
    JOIN students s ON a.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE i.company_id = ?
    ORDER BY a.applied_at DESC";
$stmt = $conn->prepare($sql);

// Check if prepare succeeded
if (!$stmt) {
    error_log('SQL Prepare Error in company application.php: ' . $conn->error . ' SQL: ' . $sql);
    die('An error occurred while fetching applications. Please try again later.');
}
$stmt->bind_param("i", $company['id']);
$stmt->execute();
$applications = $stmt->get_result();
$stmt->close();
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Top Navigation -->
    <nav class="top-navbar navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <a class="navbar-brand" href="#"><i class="bi bi-send"></i> Applications</a>
            
            <div class="ms-auto">
                <div class="dropdown">
                    <a class="user-profile dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-2"></i>
                        <span class="user-name"><?php echo htmlspecialchars($user_info['company_name']); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="../auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-send"></i> Received Applications</h5>
                        <div class="card-actions">
                            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Internship</th>
                                        <th>University</th>
                                        <th>Major</th>
                                        <th>Status</th>
                                        <th>Applied Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($app = $applications->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($app['email']); ?></small><br>
                                            <small class="text-muted">Phone: <?php echo htmlspecialchars($app['phone']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($app['internship_title']); ?></td>
                                        <td><?php echo htmlspecialchars($app['university'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($app['major'] ?: 'N/A'); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $app['status']; ?>">
                                                <?php echo ucfirst($app['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="#viewApplicationModal<?php echo $app['id']; ?>" data-bs-toggle="modal" class="btn btn-sm btn-outline-info" title="View Details">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <?php if ($app['status'] == 'pending'): ?>
                                                    <a href="#acceptApplicationModal<?php echo $app['id']; ?>" data-bs-toggle="modal" class="btn btn-sm btn-outline-success" title="Accept">
                                                        <i class="bi bi-check"></i>
                                                    </a>
                                                    <a href="#rejectApplicationModal<?php echo $app['id']; ?>" data-bs-toggle="modal" class="btn btn-sm btn-outline-danger" title="Reject">
                                                        <i class="bi bi-x"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- View Application Modal -->
                                    <div class="modal fade" id="viewApplicationModal<?php echo $app['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Application Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>Student Information</h6>
                                                            <p><strong>Name:</strong> <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></p>
                                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($app['email']); ?></p>
                                                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($app['phone']); ?></p>
                                                            <p><strong>University:</strong> <?php echo htmlspecialchars($app['university'] ?: 'N/A'); ?></p>
                                                            <p><strong>Major:</strong> <?php echo htmlspecialchars($app['major'] ?: 'N/A'); ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>Application Information</h6>
                                                            <p><strong>Internship:</strong> <?php echo htmlspecialchars($app['internship_title']); ?></p>
                                                            <p><strong>Status:</strong> 
                                                                <span class="status-badge status-<?php echo $app['status']; ?>">
                                                                    <?php echo ucfirst($app['status']); ?>
                                                                </span>
                                                            </p>
                                                            <p><strong>Applied Date:</strong> <?php echo date('M j, Y g:i A', strtotime($app['applied_at'])); ?></p>
                                                        </div>
                                                    </div>
                                                    <?php if ($app['cover_letter']): ?>
                                                    <div class="mt-3">
                                                        <h6>Cover Letter</h6>
                                                        <p><?php echo nl2br(htmlspecialchars($app['cover_letter'])); ?></p>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Accept Application Modal -->
                                    <div class="modal fade" id="acceptApplicationModal<?php echo $app['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Accept Application</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Are you sure you want to accept this application?</p>
                                                    <p><strong>Student:</strong> <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></p>
                                                    <p><strong>Internship:</strong> <?php echo htmlspecialchars($app['internship_title']); ?></p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <a href="applicants.php?accept_id=<?php echo $app['id']; ?>" class="btn btn-success">Accept</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Reject Application Modal -->
                                    <div class="modal fade" id="rejectApplicationModal<?php echo $app['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reject Application</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Are you sure you want to reject this application?</p>
                                                    <p><strong>Student:</strong> <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></p>
                                                    <p><strong>Internship:</strong> <?php echo htmlspecialchars($app['internship_title']); ?></p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <a href="applicants.php?reject_id=<?php echo $app['id']; ?>" class="btn btn-danger">Reject</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                    
                                    <?php if ($applications->num_rows == 0): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No applications received</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/sidebar.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    
    sidebarToggle.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('expanded');
    });
});
</script>
</body>
</html>