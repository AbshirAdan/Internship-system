<?php
require_once '../includes/auth_check.php';
requireRole('student');

$error_message = '';
$success_message = '';

// Get progress reports for this student
try {
    $stmt = $pdo->prepare("
        SELECT pr.*, c.company_name, i.title as internship_title
        FROM progress_reports pr
        JOIN companies c ON pr.company_id = c.id
        JOIN internships i ON pr.internship_id = i.id
        WHERE pr.student_id = ?
        ORDER BY pr.created_at DESC
    ");
    $stmt->execute([$user_info['id']]);
    $reports = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching reports: " . $e->getMessage();
    $reports = [];
}
?>
<?php include '../includes/header.php'; ?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">My Progress Reports</h1>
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
                            <?php if (empty($reports)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-clipboard-data" style="font-size: 3rem; color: #ccc;"></i>
                                    <h5 class="mt-3">No Progress Reports</h5>
                                    <p class="text-muted">You haven't received any progress reports yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Internship</th>
                                                <th>Company</th>
                                                <th>Evaluation Type</th>
                                                <th>Scores</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reports as $report): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($report['internship_title']); ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($report['company_name']); ?></td>
                                                    <td>
                                                        <span class="badge bg-primary"><?php echo ucfirst($report['report_period']); ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="small">
                                                            <span class="text-muted">WQ:</span> <?php echo $report['work_quality']; ?>/5<br>
                                                            <span class="text-muted">CM:</span> <?php echo $report['communication']; ?>/5<br>
                                                            <span class="text-muted">PU:</span> <?php echo $report['punctuality']; ?>/5<br>
                                                            <strong>Total: <?php echo round(($report['work_quality'] + $report['communication'] + $report['punctuality'])/3, 2); ?>/5.0</strong>
                                                        </div>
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
                                                                <h5 class="modal-title">Progress Report - <?php echo htmlspecialchars($report['internship_title']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="row mb-3">
                                                                    <div class="col-md-6">
                                                                        <strong>Company:</strong> <?php echo htmlspecialchars($report['company_name']); ?><br>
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
                                
                                <nav aria-label="Page navigation">
                                    <ul class="pagination justify-content-center">
                                        <li class="page-item disabled">
                                            <span class="page-link">Previous</span>
                                        </li>
                                        <li class="page-item active">
                                            <span class="page-link">1</span>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="#">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>