<?php
require_once '../includes/auth_check.php';
requireRole('student');

// Get student info
$stmt = $pdo->prepare("SELECT s.first_name, s.last_name FROM students s WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Count applied internships
$stmt = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN students s ON a.student_id = s.id WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$applied_internships = $stmt->fetchColumn();

// Count accepted internships
$stmt = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN students s ON a.student_id = s.id WHERE s.user_id = ? AND a.status = 'accepted'");
$stmt->execute([$_SESSION['user_id']]);
$accepted_internships = $stmt->fetchColumn();

// Count pending applications
$stmt = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN students s ON a.student_id = s.id WHERE s.user_id = ? AND a.status = 'pending'");
$stmt->execute([$_SESSION['user_id']]);
$pending_applications = $stmt->fetchColumn();

// Get recent applications
$stmt = $pdo->prepare("SELECT i.title, a.status, a.applied_at FROM applications a 
                      JOIN internships i ON a.internship_id = i.id 
                      JOIN students s ON a.student_id = s.id
                      WHERE s.user_id = ? 
                      ORDER BY a.applied_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_applications = $stmt->fetchAll();

include '../includes/header.php';
?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Student Dashboard</h1>
                    </div>
                    
                    <!-- Welcome Message -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h5 class="card-title">Welcome, <?php echo htmlspecialchars(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')); ?>!</h5>
                                    <p class="card-text">Manage your internship applications and track your progress.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Dashboard Stats -->
                    <!-- Dashboard Stats -->
                    <div class="dashboard-stats mb-4">
                        <div class="stat-card touch-friendly">
                            <i class="bi bi-briefcase"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $applied_internships; ?></h3>
                                <p>Applications Sent</p>
                            </div>
                        </div>
                        
                        <div class="stat-card touch-friendly">
                            <i class="bi bi-check-circle"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $accepted_internships; ?></h3>
                                <p>Accepted Offers</p>
                            </div>
                        </div>
                        
                        <div class="stat-card touch-friendly">
                            <i class="bi bi-clock"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $pending_applications; ?></h3>
                                <p>Pending Applications</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Applications -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="m-0 font-weight-bold text-primary">Recent Applications</h6>
                                        <a href="my_applications.php" class="btn btn-sm btn-link text-decoration-none">View All</a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <?php if (count($recent_applications) > 0): ?>
                                        <div class="responsive-table-container">
                                            <table class="table table-bordered table-sm">
                                                <thead>
                                                    <tr>
                                                        <th class="d-none d-md-table-cell">Internship</th>
                                                        <th>Status</th>
                                                        <th class="d-none d-lg-table-cell">Applied Date</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($recent_applications as $application): ?>
                                                        <tr>
                                                            <td class="d-none d-md-table-cell text-truncate-mobile" title="<?php echo htmlspecialchars($application['title']); ?>">
                                                                <?php echo htmlspecialchars($application['title']); ?>
                                                            </td>
                                                            <td>
                                                                <span class="badge 
                                                                    <?php 
                                                                    if ($application['status'] === 'accepted') echo 'bg-success';
                                                                    elseif ($application['status'] === 'rejected') echo 'bg-danger';
                                                                    else echo 'bg-warning';
                                                                    ?>
                                                                "><?php echo ucfirst($application['status']); ?></span>
                                                            </td>
                                                            <td class="d-none d-lg-table-cell">
                                                                <?php echo date('M d, Y', strtotime($application['applied_at'])); ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <!-- Mobile-friendly list view -->
                                        <div class="d-md-none">
                                            <?php foreach ($recent_applications as $application): ?>
                                                <div class="card mb-2">
                                                    <div class="card-body py-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <h6 class="mb-1 text-truncate-mobile" title="<?php echo htmlspecialchars($application['title']); ?>">
                                                                    <?php echo htmlspecialchars($application['title']); ?>
                                                                </h6>
                                                                <small class="text-muted">
                                                                    Applied: <?php echo date('M d, Y', strtotime($application['applied_at'])); ?>
                                                                </small>
                                                            </div>
                                                            <span class="badge 
                                                                <?php 
                                                                if ($application['status'] === 'accepted') echo 'bg-success';
                                                                elseif ($application['status'] === 'rejected') echo 'bg-danger';
                                                                else echo 'bg-warning';
                                                                ?>
                                                            "><?php echo ucfirst($application['status']); ?></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p>No recent applications.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
<?php include '../includes/footer.php'; ?>