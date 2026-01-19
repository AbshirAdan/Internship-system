<?php
require_once '../includes/auth_check.php';
requireRole('company');

$error_message = '';
$success_message = '';

// Handle status updates
if (isset($_GET['update_status']) && isset($_GET['app_id'])) {
    $new_status = $_GET['update_status'];
    $app_id = $_GET['app_id'];
    $allowed_statuses = ['pending', 'reviewed', 'accepted', 'rejected'];
    
    if (in_array($new_status, $allowed_statuses)) {
        try {
            // Check if application belongs to this company's internship
            $stmt = $pdo->prepare("
                SELECT a.id, s.user_id as student_user_id, i.title as internship_title
                FROM applications a
                JOIN internships i ON a.internship_id = i.id
                JOIN students s ON a.student_id = s.id
                WHERE a.id = ? AND i.company_id = ?
            ");
            $stmt->execute([$app_id, $user_info['id']]);
            $app_record = $stmt->fetch();
            
            if ($app_record) {
                $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
                if ($stmt->execute([$new_status, $app_id])) {
                    // Create notification for student
                    require_once '../includes/notifications.php';
                    $notif_title = "Application Updated";
                    $notif_message = "Your application for '" . $app_record['internship_title'] . "' is now " . ucfirst($new_status) . ".";
                    $notif_type = ($new_status == 'accepted') ? 'success' : (($new_status == 'rejected') ? 'danger' : 'info');
                    
                    // Note: Ensure addNotification function exists or matches your notification system
                    // If addNotification is not available, we'll skip or use manual insert
                    try {
                        $stmtNotify = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
                        $stmtNotify->execute([$app_record['student_user_id'], $notif_title, $notif_message, $notif_type]);
                    } catch (Exception $e) { /* ignore if notification fails */ }
                    
                    $success_message = "Application status updated to " . ucfirst($new_status) . ".";
                }
            } else {
                $error_message = "Unauthorized action or application not found.";
            }
        } catch(PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Fetch applications for this company
try {
    $stmt = $pdo->prepare("
        SELECT a.*, s.first_name, s.last_name, s.profile_image, u.email as student_email, i.title as internship_title,
        (SELECT COUNT(*) FROM progress_reports WHERE student_id = a.student_id AND internship_id = a.internship_id AND report_period IN ('mid-term', 'mid')) as mid_term_exists,
        (SELECT COUNT(*) FROM progress_reports WHERE student_id = a.student_id AND internship_id = a.internship_id AND report_period IN ('final', 'end-term')) as final_exists
        FROM applications a
        JOIN internships i ON a.internship_id = i.id
        JOIN students s ON a.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE i.company_id = ?
        ORDER BY a.applied_at DESC
    ");
    $stmt->execute([$user_info['id']]);
    $applications = $stmt->fetchAll();
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 text-primary d-flex align-items-center">
            <i class="bi bi-people-fill me-2"></i>Internship Applications
        </h1>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-dark text-white">
                        <tr>
                            <th class="ps-4 py-3">Student Name</th>
                            <th>Internship Role</th>
                            <th>Date Applied</th>
                            <th>App Status</th>
                            <th>Resume</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($applications)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-envelope-open text-muted" style="font-size: 3rem;"></i>
                                    <p class="mt-3 fs-5 text-muted">No applications received yet.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($applications as $app): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="student-avatar me-3">
                                                <?php if (!empty($app['profile_image']) && file_exists('../uploads/profile_images/' . $app['profile_image'])): ?>
                                                    <img src="../uploads/profile_images/<?php echo $app['profile_image']; ?>" class="rounded-circle shadow-sm" style="width: 45px; height: 45px; object-fit: cover;" alt="Avatar">
                                                <?php else: ?>
                                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm fw-bold" style="width: 45px; height: 45px; font-size: 0.9rem;">
                                                        <?php echo strtoupper(substr($app['first_name'], 0, 1) . substr($app['last_name'], 0, 1)); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></div>
                                                <small class="text-muted d-block small mt-n1 text-lowercase"><i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($app['student_email']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-medium"><?php echo htmlspecialchars($app['internship_title']); ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                                    <td>
                                        <?php
                                        $status_color = 'warning';
                                        if($app['status'] == 'accepted') $status_color = 'success';
                                        if($app['status'] == 'rejected') $status_color = 'danger';
                                        if($app['status'] == 'reviewed') $status_color = 'info';
                                        ?>
                                        <span class="badge bg-<?php echo $status_color; ?> rounded-pill px-3">
                                            <?php echo ucfirst($app['status']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="btn-group shadow-sm">
                                            <button type="button" class="btn btn-sm btn-light border" 
                                                    onclick="viewResume('view_resume.php?id=<?php echo $app['id']; ?>&modal=1', '<?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>')" 
                                                    title="View Resume">
                                                <i class="bi bi-eye text-primary"></i>
                                            </button>
                                            <a href="view_resume_file.php?id=<?php echo $app['id']; ?>" class="btn btn-sm btn-light border" download title="Download">
                                                <i class="bi bi-download text-dark"></i>
                                            </a>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end align-items-center gap-2">
                                            <button class="btn btn-sm btn-outline-primary fw-medium px-3" data-bs-toggle="modal" data-bs-target="#msgModal<?php echo $app['id']; ?>">
                                                Message
                                            </button>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-primary dropdown-toggle fw-medium px-3" type="button" data-bs-toggle="dropdown">
                                                    Status
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                                                    <li><h6 class="dropdown-header text-uppercase small fw-bold">Update to:</h6></li>
                                                    <li><a class="dropdown-item py-2" href="?app_id=<?php echo $app['id']; ?>&update_status=reviewed">
                                                        <i class="bi bi-check-circle text-info me-2"></i> Reviewed</a></li>
                                                    <li><a class="dropdown-item py-2" href="?app_id=<?php echo $app['id']; ?>&update_status=accepted">
                                                        <i class="bi bi-person-check text-success me-2"></i> Accepted</a></li>
                                                    <li><a class="dropdown-item py-2" href="?app_id=<?php echo $app['id']; ?>&update_status=rejected">
                                                        <i class="bi bi-person-x text-danger me-2"></i> Rejected</a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item py-2" href="?app_id=<?php echo $app['id']; ?>&update_status=pending">
                                                        <i class="bi bi-clock-history text-warning me-2"></i> Pending</a></li>
                                                </ul>
                                            </div>
                                            <?php if ($app['status'] == 'accepted'): ?>
                                                <a href="progress_reports.php" class="btn btn-sm btn-dark fw-medium px-3" title="Evaluation">
                                                    Evaluate
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Message Modal -->
                                <div class="modal fade" id="msgModal<?php echo $app['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header bg-light">
                                                <h5 class="modal-title">Application Message</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="d-flex align-items-center mb-4">
                                                    <div class="bg-primary-subtle text-primary rounded-circle p-3 me-3">
                                                        <i class="bi bi-person-fill fs-4"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></h6>
                                                        <small class="text-muted">Applied for: <?php echo htmlspecialchars($app['internship_title']); ?></small>
                                                    </div>
                                                </div>
                                                <h6 class="fw-bold mb-2">Student's Message:</h6>
                                                <div class="p-3 bg-light rounded text-dark" style="white-space: pre-wrap;"><?php echo htmlspecialchars($app['message']); ?></div>
                                            </div>
                                            <div class="modal-footer border-0">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <a href="view_resume_file.php?id=<?php echo $app['id']; ?>" class="btn btn-primary" download>
                                                    <i class="bi bi-download me-2"></i>Download Resume
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Resume Viewer Modal -->
<div class="modal fade" id="resumeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title d-flex align-items-center">
                    <i class="bi bi-file-earmark-person me-2"></i>
                    Resume: <span id="resumeStudentName" class="ms-1"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" style="height: 80vh;">
                <iframe id="resumeContent" src="" width="100%" height="100%" frameborder="0"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
function viewResume(url, name) {
    document.getElementById('resumeContent').src = url;
    document.getElementById('resumeStudentName').innerText = name;
    new bootstrap.Modal(document.getElementById('resumeModal')).show();
}

// Clear iframe src when modal is closed to stop any potential issues
document.getElementById('resumeModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('resumeContent').src = '';
});
</script>

<style>
    .student-avatar { font-weight: bold; font-size: 1.2rem; }
    .table th { font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
    .btn-group .btn { border-radius: 4px; }
    .modal-xl { max-width: 90%; }
</style>

<?php require_once '../includes/footer.php'; ?>