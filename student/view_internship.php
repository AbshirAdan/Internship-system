<?php
require_once '../includes/auth_check.php';
requireRole('student');

if (!isset($_GET['id'])) {
    header('Location: internships.php');
    exit();
}

$internship_id = $_GET['id'];
$internship = null;
$error_message = '';
$success_message = '';
$student_id = null;

// Get student ID
$stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();
if ($student) {
    $student_id = $student['id'];
} else {
    $error_message = 'Student profile not found.';
}

try {
    // Get internship details
    $stmt = $pdo->prepare("
        SELECT i.*, c.company_name, c.industry, c.location as company_location 
        FROM internships i 
        JOIN companies c ON i.company_id = c.id 
        WHERE i.id = ?
    ");
    $stmt->execute([$internship_id]);
    $internship = $stmt->fetch();
    
    if (!$internship) {
        $error_message = 'Internship not found.';
    }
} catch(PDOException $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
}

// Application logic has been moved to apply_internship.php
if (isset($_POST['apply'])) {
    header('Location: apply_internship.php?id=' . $internship_id);
    exit();
}

// Check if student already applied
$already_applied = false;
if ($student_id && $internship) {
    $stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND internship_id = ?");
    $stmt->execute([$student_id, $internship_id]);
    $already_applied = $stmt->fetch() !== false;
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

                <?php if ($success_message): ?>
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
                                            <span class="badge <?php echo $internship['status'] === 'active' ? 'bg-success' : ($internship['status'] === 'inactive' ? 'bg-secondary' : ($internship['status'] === 'filled' ? 'bg-warning' : 'bg-info')); ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $internship['status'])); ?>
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
                                    <h5 class="card-title">Application</h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($internship['application_deadline'] < date('Y-m-d')): ?>
                                        <div class="alert alert-warning">
                                            <i class="bi bi-exclamation-triangle"></i> Application deadline has passed
                                        </div>
                                    <?php elseif ($already_applied): ?>
                                        <div class="alert alert-info">
                                            <i class="bi bi-check-circle"></i> You have already applied
                                        </div>
                                    <?php else: ?>
                                        <a href="apply_internship.php?id=<?php echo $internship['id']; ?>" class="btn btn-primary btn-lg w-100">
                                            <i class="bi bi-send me-2"></i> Apply Now
                                        </a>
                                    <?php endif; ?>
                                    
                                    <div class="mt-3">
                                        <h6>Details</h6>
                                        <ul class="list-unstyled">
                                            <li><i class="bi bi-building me-2"></i> <?php echo htmlspecialchars($internship['company_name']); ?></li>
                                            <li><i class="bi bi-geo-alt me-2"></i> <?php echo htmlspecialchars($internship['location']); ?></li>
                                            <li><i class="bi bi-clock me-2"></i> <?php echo $internship['duration']; ?> weeks</li>
                                            <li><i class="bi bi-people me-2"></i> <?php echo $internship['positions_available']; ?> positions</li>
                                            <li><i class="bi bi-currency-dollar me-2"></i> <?php echo $internship['stipend'] ? '$' . number_format($internship['stipend'], 2) : 'Not specified'; ?></li>
                                            <li><i class="bi bi-calendar me-2"></i> Ends: <?php echo date('M j, Y', strtotime($internship['end_date'])); ?></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    

                    
                <?php endif; ?>

<?php include '../includes/footer.php'; ?>