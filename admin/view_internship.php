<?php
require_once '../includes/auth_check.php';

// Only admin can access this page
if ($role !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: internships.php');
    exit();
}

$internship_id = $_GET['id'];

// Fetch internship details
$stmt = $pdo->prepare("
    SELECT i.*, c.company_name, c.industry, c.contact_person, c.phone as company_phone, u.email as company_email
    FROM internships i 
    JOIN companies c ON i.company_id = c.id 
    JOIN users u ON c.user_id = u.id
    WHERE i.id = ?
");
$stmt->execute([$internship_id]);
$internship = $stmt->fetch();

if (!$internship) {
    header('Location: internships.php');
    exit();
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Internship Details</h1>
                    <a href="internships.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Internships
                    </a>
                </div>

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
                                        <p><?php echo htmlspecialchars($internship['location'] ?: 'N/A'); ?></p>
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
                                        <?php
                                        $badge_class = 'bg-secondary';
                                        switch($internship['status']) {
                                            case 'active':
                                                $badge_class = 'bg-success';
                                                break;
                                            case 'filled':
                                                $badge_class = 'bg-warning';
                                                break;
                                            case 'completed':
                                                $badge_class = 'bg-info';
                                                break;
                                            case 'failed':
                                                $badge_class = 'bg-danger';
                                                break;
                                            case 'cancelled':
                                                $badge_class = 'bg-dark';
                                                break;
                                            case 'inactive':
                                                $badge_class = 'bg-secondary';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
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
                                <h5 class="card-title">Company Contact</h5>
                            </div>
                            <div class="card-body">
                                <h6>Contact Information</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Contact Person:</strong></td>
                                        <td><?php echo htmlspecialchars($internship['contact_person'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Phone:</strong></td>
                                        <td><?php echo htmlspecialchars($internship['company_phone'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td><?php echo htmlspecialchars($internship['company_email'] ?: 'N/A'); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Applications</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>University</th>
                                        <th>Major</th>
                                        <th>Applied Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stmt = $pdo->prepare("
                                        SELECT a.*, s.first_name, s.last_name, s.university, s.major
                                        FROM applications a
                                        JOIN students s ON a.student_id = s.id
                                        WHERE a.internship_id = ?
                                        ORDER BY a.applied_at DESC
                                    ");
                                    $stmt->execute([$internship_id]);
                                    $applications = $stmt->fetchAll();
                                    
                                    if (count($applications) > 0):
                                        foreach ($applications as $app):
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($app['university'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($app['major'] ?: 'N/A'); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
                                        <td>
                                            <span class="badge <?php echo $app['status'] === 'pending' ? 'bg-warning' : ($app['status'] === 'accepted' ? 'bg-success' : 'bg-danger'); ?>">
                                                <?php echo ucfirst($app['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($app['status'] === 'pending'): ?>
                                                <a href="assign_from_app.php?app_id=<?php echo $app['id']; ?>&internship_id=<?php echo $internship['id']; ?>" class="btn btn-sm btn-outline-primary" title="Assign Student">
                                                    Assign
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Processed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php
                                        endforeach;
                                    else:
                                    ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No applications</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>