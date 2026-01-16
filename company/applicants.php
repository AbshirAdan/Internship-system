<?php
require_once '../includes/auth_check.php';
requireRole('company');

$error_message = '';
$success_message = '';

// Ensure company profile exists
if (!$user_info) {
    header('Location: profile.php');
    exit();
}

// Handle accept/reject applications
if (isset($_GET['accept_id']) || isset($_GET['reject_id'])) {
    $app_id = isset($_GET['accept_id']) ? $_GET['accept_id'] : $_GET['reject_id'];
    $new_status = isset($_GET['accept_id']) ? 'accepted' : 'rejected';
    
    try {
        $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $result = $stmt->execute([$new_status, $app_id]);
        
        if ($result) {
            // Get application details for notification
            $stmt = $pdo->prepare("
                SELECT a.student_id, a.internship_id, s.user_id, s.first_name, s.last_name, i.title
                FROM applications a
                JOIN students s ON a.student_id = s.id
                JOIN internships i ON a.internship_id = i.id
                WHERE a.id = ?
            ");
            $stmt->execute([$app_id]);
            $app_details = $stmt->fetch();
            
            if ($app_details) {
                // Create notification for student
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $app_details['user_id'],
                    "Application " . ucfirst($new_status),
                    "Your application for " . $app_details['title'] . " has been " . $new_status . ".",
                    $new_status === 'accepted' ? 'success' : 'info'
                ]);
            }
            
            $success_message = 'Application ' . $new_status . ' successfully.';
        } else {
            $error_message = 'Error updating application.';
        }
    } catch(PDOException $e) {
        $error_message = 'Error updating application: ' . $e->getMessage();
    }
}

// Get applications for this company's internships
try {
    $stmt = $pdo->prepare("
        SELECT a.*, s.first_name, s.last_name, u.email, i.title as internship_title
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
    $error_message = "Error fetching applications: " . $e->getMessage();
    $applications = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Applicants</h1>
                    </div>

                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <?php if (empty($applications)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-people" style="font-size: 3rem; color: #ccc;"></i>
                                    <h5 class="mt-3">No applications received</h5>
                                    <p class="text-muted">You don't have any applications for your internships yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Internship</th>
                                                <th>Email</th>
                                                <th>Resume</th>
                                                <th>Letter</th>
                                                <th>Date Applied</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($applications as $app): ?>
                                                <tr>
                                                    <td>
                                                        <strong><a href="view_student.php?id=<?php echo $app['student_id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></a></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($app['internship_title']); ?></td>
                                                    <td><?php echo htmlspecialchars($app['email']); ?></td>
                                                    <td>
                                                        <?php if (!empty($app['resume'])): ?>
                                                            <a href="../uploads/<?php echo htmlspecialchars($app['resume']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                                <i class="bi bi-file-earmark-text"></i> View Resume
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">No Resume</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#viewLetterModal<?php echo $app['id']; ?>">
                                                            <i class="bi bi-envelope-open"></i> View Letters
                                                        </button>
                                                        
                                                        <!-- View Letter Modal -->
                                                        <div class="modal fade" id="viewLetterModal<?php echo $app['id']; ?>" tabindex="-1" aria-hidden="true">
                                                            <div class="modal-dialog modal-lg">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">Application Details - <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></h5>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <div class="mb-4">
                                                                            <h6 class="fw-bold border-bottom pb-2">Cover Letter</h6>
                                                                            <div class="p-3 bg-light rounded">
                                                                                <?php echo nl2br(htmlspecialchars($app['motivation'] ?? 'No cover letter provided.')); ?>
                                                                            </div>
                                                                        </div>
                                                                        
                                                                        <div>
                                                                            <h6 class="fw-bold border-bottom pb-2">Resume / CV</h6>
                                                                            <div class="mt-2">
                                                                                <?php if (!empty($app['resume'])): ?>
                                                                                    <a href="../uploads/<?php echo htmlspecialchars($app['resume']); ?>" target="_blank" class="btn btn-primary">
                                                                                        <i class="bi bi-file-earmark-text me-2"></i> Download/View Resume
                                                                                    </a>
                                                                                <?php else: ?>
                                                                                    <p class="text-muted fst-italic">No resume uploaded.</p>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $app['status'] === 'pending' ? 'bg-warning' : ($app['status'] === 'accepted' ? 'bg-success' : 'bg-danger'); ?>">
                                                            <?php echo ucfirst($app['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($app['status'] === 'pending'): ?>
                                                            <div class="btn-group" role="group">
                                                                <a href="?accept_id=<?php echo $app['id']; ?>" class="btn btn-sm btn-success" title="Accept" onclick="return confirm('Are you sure you want to accept this applicant?')">
                                                                    <i class="bi bi-check"></i>
                                                                </a>
                                                                <a href="?reject_id=<?php echo $app['id']; ?>" class="btn btn-sm btn-danger" title="Reject" onclick="return confirm('Are you sure you want to reject this applicant?')">
                                                                    <i class="bi bi-x"></i>
                                                                </a>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted">Processed</span>
                                                        <?php endif; ?>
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

<?php include '../includes/footer.php'; ?>