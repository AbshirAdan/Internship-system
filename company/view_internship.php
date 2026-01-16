<?php
require_once '../includes/auth_check.php';
requireRole('company');

if (!isset($_GET['id'])) {
    header('Location: internships.php');
    exit();
}

$internship_id = $_GET['id'];
$internship = null;
$applications = [];
$error_message = '';

try {
    // Get internship details - check if the internship belongs to the logged-in company
    // First, get the company ID from the companies table using the user_id
    $stmt = $pdo->prepare("SELECT id FROM companies WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $company = $stmt->fetch();
    
    if (!$company) {
        $error_message = 'Company profile not found.';
    } else {
        // Now get the internship with the correct company ID
        $stmt = $pdo->prepare("SELECT i.*, c.company_name, c.industry FROM internships i JOIN companies c ON i.company_id = c.id WHERE i.id = ? AND i.company_id = ?");
        $stmt->execute([$internship_id, $company['id']]);
        $internship = $stmt->fetch();
        
        if (!$internship) {
            $error_message = 'Internship not found or you do not have permission to view it.';
        } else {
            // Get applications for this internship with student and user information
            $stmt = $pdo->prepare("
                SELECT a.*, s.first_name, s.last_name, s.university, s.major, u.email
                FROM applications a
                JOIN students s ON a.student_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE a.internship_id = ?
                ORDER BY a.applied_at DESC
            ");
            $stmt->execute([$internship_id]);
            $applications = $stmt->fetchAll();
        }
    }
} catch(PDOException $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
}

// Handle accept/reject applications
if (isset($_GET['accept_id']) || isset($_GET['reject_id'])) {
    $app_id = isset($_GET['accept_id']) ? $_GET['accept_id'] : $_GET['reject_id'];
    $new_status = isset($_GET['accept_id']) ? 'accepted' : 'rejected';
    
    try {
        // Get internship ID from application to redirect properly
        $stmt = $pdo->prepare("SELECT a.internship_id, i.positions_available FROM applications a JOIN internships i ON a.internship_id = i.id WHERE a.id = ?");
        $stmt->execute([$app_id]);
        $app_details = $stmt->fetch();
        $redirect_id = $app_details['internship_id'] ?? $internship_id;
        $positions_available = $app_details['positions_available'] ?? 1;
        
        if ($new_status === 'accepted') {
            // Count how many applications are already accepted for this internship
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE internship_id = ? AND status = 'accepted'");
            $stmt->execute([$redirect_id]);
            $accepted_count = $stmt->fetchColumn();
            
            // Only accept if we haven't reached the positions limit
            if ($accepted_count >= $positions_available) {
                $error_message = 'Cannot accept more applications. Positions limit (' . $positions_available . ') has been reached.';
            } else {
                $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
                $result = $stmt->execute([$new_status, $app_id]);
                
                if ($result) {
                    // Update internship status based on number of accepted applications
                    if ($accepted_count + 1 >= $positions_available) {
                        $stmt = $pdo->prepare("UPDATE internships SET status = 'filled' WHERE id = ?");
                        $stmt->execute([$redirect_id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE internships SET status = 'active' WHERE id = ?");
                        $stmt->execute([$redirect_id]);
                    }
                    
                    $success_message = 'Application accepted successfully.';
                    header("Location: view_internship.php?id=$redirect_id");
                    exit();
                } else {
                    $error_message = 'Error updating application.';
                }
            }
        } else {
            $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
            $result = $stmt->execute([$new_status, $app_id]);
            
            if ($result) {
                $success_message = 'Application rejected successfully.';
                header("Location: view_internship.php?id=$redirect_id");
                exit();
            } else {
                $error_message = 'Error updating application.';
            }
        }
    } catch(PDOException $e) {
        $error_message = 'Error updating application: ' . $e->getMessage();
    }
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Internship Details</h1>
                    <a href="internships.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Internships
                    </a>
                </div>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($internship): ?>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="card-title"><?php echo htmlspecialchars($internship['title']); ?></h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <h6>Company</h6>
                                            <p><?php echo htmlspecialchars($internship['company_name']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Industry</h6>
                                            <p><?php echo htmlspecialchars($internship['industry'] ?? 'N/A'); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <h6>Location</h6>
                                            <p><?php echo htmlspecialchars($internship['location']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Duration</h6>
                                            <p><?php echo $internship['duration']; ?> weeks</p>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <h6>Start Date</h6>
                                            <p><?php echo date('M j, Y', strtotime($internship['start_date'])); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>End Date</h6>
                                            <p><?php echo date('M j, Y', strtotime($internship['end_date'])); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <h6>Application Deadline</h6>
                                            <p><?php echo date('M j, Y', strtotime($internship['application_deadline'])); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Status</h6>
                                            <span class="badge <?php echo $internship['status'] === 'active' ? 'bg-success' : ($internship['status'] === 'filled' ? 'bg-warning' : ($internship['status'] === 'completed' ? 'bg-secondary' : 'bg-danger')); ?>">
                                                <?php echo ucfirst($internship['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <h6>Positions Available</h6>
                                            <p><?php echo $internship['positions_available']; ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Stipend</h6>
                                            <p><?php echo $internship['stipend'] ? '$' . number_format($internship['stipend'], 2) : 'Not specified'; ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <h6>Description</h6>
                                        <p><?php echo nl2br(htmlspecialchars($internship['description'])); ?></p>
                                    </div>
                                    
                                    <?php if (!empty($internship['requirements'])): ?>
                                        <div class="mb-3">
                                            <h6>Requirements</h6>
                                            <p><?php echo nl2br(htmlspecialchars($internship['requirements'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="card-title">Statistics</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Total Applications:</span>
                                        <strong><?php echo count($applications); ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Pending:</span>
                                        <strong>
                                            <?php 
                                            $pending = 0;
                                            foreach ($applications as $app) {
                                                if ($app['status'] === 'pending') $pending++;
                                            }
                                            echo $pending;
                                            ?>
                                        </strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Accepted:</span>
                                        <strong>
                                            <?php 
                                            $accepted = 0;
                                            foreach ($applications as $app) {
                                                if ($app['status'] === 'accepted') $accepted++;
                                            }
                                            echo $accepted;
                                            ?>
                                        </strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Rejected:</span>
                                        <strong>
                                            <?php 
                                            $rejected = 0;
                                            foreach ($applications as $app) {
                                                if ($app['status'] === 'rejected') $rejected++;
                                            }
                                            echo $rejected;
                                            ?>
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Applications</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($applications)): ?>
                                <p class="text-muted">No applications received for this internship yet.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>University</th>
                                                <th>Major</th>
                                                <th>Email</th>
                                                <th>Date Applied</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($applications as $app): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($app['university'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($app['major'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($app['email'] ?? 'N/A'); ?></td>
                                                    <td><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $app['status'] === 'pending' ? 'bg-warning' : ($app['status'] === 'accepted' ? 'bg-success' : 'bg-danger'); ?>">
                                                            <?php echo ucfirst($app['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($app['status'] === 'pending'): ?>
                                                            <div class="btn-group" role="group">
                                                                <a href="?id=<?php echo $internship_id; ?>&accept_id=<?php echo $app['id']; ?>" class="btn btn-sm btn-success" title="Accept" onclick="return confirm('Are you sure you want to accept this application?')">
                                                                    <i class="bi bi-check"></i>
                                                                </a>
                                                                <a href="?id=<?php echo $internship_id; ?>&reject_id=<?php echo $app['id']; ?>" class="btn btn-sm btn-danger" title="Reject" onclick="return confirm('Are you sure you want to reject this application?')">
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
                <?php endif; ?>

<?php include '../includes/footer.php'; ?>