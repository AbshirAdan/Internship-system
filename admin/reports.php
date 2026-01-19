<?php
require_once '../includes/auth_check.php';
requireRole('admin');

$error_message = '';
$success_message = '';

// Get all progress reports
try {
    $stmt = $pdo->prepare("
        SELECT pr.*, s.first_name, s.last_name, c.company_name, i.title as internship_title
        FROM progress_reports pr
        JOIN students s ON pr.student_id = s.id
        JOIN companies c ON pr.company_id = c.id
        JOIN internships i ON pr.internship_id = i.id
        ORDER BY pr.created_at DESC
    ");
    $stmt->execute();
    $reports = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching reports: " . $e->getMessage();
    $reports = [];
}

// Get statistics
try {
    $stmt = $pdo->query("
        SELECT 
            AVG((work_quality + communication + punctuality)/3) as avg_score,
            MIN((work_quality + communication + punctuality)/3) as min_score,
            MAX((work_quality + communication + punctuality)/3) as max_score,
            COUNT(*) as total_reports
        FROM progress_reports
    ");
    $stats = $stmt->fetch();
    
    // Get top performing students
    $stmt = $pdo->query("
        SELECT s.first_name, s.last_name, AVG((pr.work_quality + pr.communication + pr.punctuality)/3) as avg_score
        FROM progress_reports pr
        JOIN students s ON pr.student_id = s.id
        GROUP BY pr.student_id
        ORDER BY avg_score DESC
        LIMIT 5
    ");
    $top_students = $stmt->fetchAll();
    
    // Get lowest performing students
    $stmt = $pdo->query("
        SELECT s.first_name, s.last_name, AVG((pr.work_quality + pr.communication + pr.punctuality)/3) as avg_score
        FROM progress_reports pr
        JOIN students s ON pr.student_id = s.id
        GROUP BY pr.student_id
        HAVING avg_score < 3.0
        ORDER BY avg_score ASC
        LIMIT 5
    ");
    $weak_students = $stmt->fetchAll();
    
    // Get companies with most reports
    $stmt = $pdo->query("
        SELECT c.company_name, COUNT(pr.id) as report_count
        FROM progress_reports pr
        JOIN companies c ON pr.company_id = c.id
        GROUP BY pr.company_id
        ORDER BY report_count DESC
        LIMIT 5
    ");
    $active_companies = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching statistics: " . $e->getMessage();
    $stats = ['avg_score' => 0, 'min_score' => 0, 'max_score' => 0, 'total_reports' => 0];
    $top_students = [];
    $weak_students = [];
    $active_companies = [];
}
?>
<?php include '../includes/header.php'; ?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Progress Reports</h1>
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

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Reports</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_reports']; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Average Score</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['avg_score'], 2); ?>/5.0</div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-star fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Highest Score</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['max_score'], 2); ?>/5.0</div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-trophy fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Lowest Score</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo number_format($stats['min_score'], 2); ?>/5.0</div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Summary Tables -->
                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Top Performing Students</h6>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($top_students)): ?>
                                        <p class="text-muted">No data available</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>Student</th>
                                                        <th>Average Score</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($top_students as $student): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                                            <td><span class="badge bg-success"><?php echo number_format($student['avg_score'], 2); ?>/5.0</span></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-warning">Companies with Most Reports</h6>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($active_companies)): ?>
                                        <p class="text-muted">No data available</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>Company</th>
                                                        <th>Reports Count</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($active_companies as $company): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($company['company_name']); ?></td>
                                                            <td><span class="badge bg-primary"><?php echo $company['report_count']; ?></span></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-danger">Students Needing Support</h6>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($weak_students)): ?>
                                        <p class="text-muted">No students with low scores</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>Student</th>
                                                        <th>Average Score</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($weak_students as $student): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                                            <td><span class="badge bg-danger"><?php echo number_format($student['avg_score'], 2); ?>/5.0</span></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Recent Reports</h6>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($reports)): ?>
                                        <p class="text-muted">No reports available</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>Student</th>
                                                        <th>Company</th>
                                                        <th>Internship</th>
                                                        <th>Score</th>
                                                        <th>Date</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach (array_slice($reports, 0, 5) as $report): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></td>
                                                            <td><?php echo htmlspecialchars($report['company_name']); ?></td>
                                                            <td><?php echo htmlspecialchars($report['internship_title']); ?></td>
                                                            <td><span class="badge bg-primary"><?php echo round(($report['work_quality'] + $report['communication'] + $report['punctuality'])/3, 2); ?>/5.0</span></td>
                                                            <td><?php echo date('M j, Y', strtotime($report['created_at'])); ?></td>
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

                    <!-- All Reports Table -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">All Progress Reports</h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($reports)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-clipboard-data" style="font-size: 3rem; color: #ccc;"></i>
                                    <h5 class="mt-3">No Progress Reports</h5>
                                    <p class="text-muted">No progress reports have been created yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped" id="reportsTable">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Company</th>
                                                <th>Internship</th>
                                                <th>Type</th>
                                                <th>Score</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reports as $report): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($report['company_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($report['internship_title']); ?></td>
                                                    <td>
                                                        <span class="badge bg-primary"><?php echo ucfirst($report['report_period']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success"><?php echo round(($report['work_quality'] + $report['communication'] + $report['punctuality'])/3, 2); ?>/5.0</span>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($report['created_at'])); ?></td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewReportModal<?php echo $report['id']; ?>">
                                                            <i class="bi bi-eye"></i> View
                                                        </button>
                                                    </td>
                                                </tr>
                                                
                                                <!-- View Report Modal -->
                                                <div class="modal fade" id="viewReportModal<?php echo $report['id']; ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-lg">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Progress Report - <?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="row mb-3">
                                                                    <div class="col-md-6">
                                                                        <strong>Company:</strong> <?php echo htmlspecialchars($report['company_name']); ?><br>
                                                                        <strong>Internship:</strong> <?php echo htmlspecialchars($report['internship_title']); ?><br>
                                                                        <strong>Evaluation Type:</strong> <?php echo ucfirst($report['report_period']); ?><br>
                                                                        <strong>Date:</strong> <?php echo date('F j, Y', strtotime($report['created_at'])); ?>
                                                                    </div>
                                                                    <div class="col-md-6 text-end">
                                                                        <h5>Scores</h5>
                                                                        <div class="row">
                                                                            <div class="col-4">
                                                                                <div class="border p-2 text-center">
                                                                                    <small>Work Quality</small><br>
                                                                                    <strong><?php echo $report['work_quality']; ?>/5</strong>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-4">
                                                                                <div class="border p-2 text-center">
                                                                                    <small>Communication</small><br>
                                                                                    <strong><?php echo $report['communication']; ?>/5</strong>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-4">
                                                                                <div class="border p-2 text-center">
                                                                                    <small>Punctuality</small><br>
                                                                                    <strong><?php echo $report['punctuality']; ?>/5</strong>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                        <div class="mt-2">
                                                                            <strong>Overall Score: <?php echo round(($report['work_quality'] + $report['communication'] + $report['punctuality'])/3, 2); ?>/5.0</strong>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                
                                                                <?php if (!empty($report['tasks_completed'])): ?>
                                                                <div class="mb-3">
                                                                    <h6 class="fw-bold border-bottom pb-2">Tasks Completed</h6>
                                                                    <div class="p-3 bg-light rounded">
                                                                        <?php echo nl2br(htmlspecialchars($report['tasks_completed'])); ?>
                                                                    </div>
                                                                </div>
                                                                <?php endif; ?>
                                                                
                                                                <?php if (!empty($report['skills_gained'])): ?>
                                                                <div class="mb-3">
                                                                    <h6 class="fw-bold border-bottom pb-2">Skills Gained</h6>
                                                                    <div class="p-3 bg-light rounded">
                                                                        <?php echo nl2br(htmlspecialchars($report['skills_gained'])); ?>
                                                                    </div>
                                                                </div>
                                                                <?php endif; ?>
                                                                
                                                                <div class="mb-3">
                                                                    <h6 class="fw-bold border-bottom pb-2">Feedback</h6>
                                                                    <div class="p-3 bg-light rounded">
                                                                        <?php echo nl2br(htmlspecialchars($report['supervisor_feedback'])); ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>