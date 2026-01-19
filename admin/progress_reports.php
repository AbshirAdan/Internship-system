<?php
require_once '../includes/auth_check.php';
requireRole('admin');

// Handle Filters
$company_filter = $_GET['company_id'] ?? '';
$student_filter = $_GET['student_id'] ?? '';
$status_filter = $_GET['status'] ?? '';
$period_filter = $_GET['period'] ?? '';

// Base Query
$sql = "SELECT pr.*, s.first_name, s.last_name, c.company_name, i.title as internship_title
        FROM progress_reports pr
        JOIN students s ON pr.student_id = s.id
        JOIN companies c ON pr.company_id = c.id
        JOIN internships i ON pr.internship_id = i.id
        WHERE 1=1";

$params = [];
if ($company_filter) {
    $sql .= " AND pr.company_id = ?";
    $params[] = $company_filter;
}
if ($student_filter) {
    $sql .= " AND pr.student_id = ?";
    $params[] = $student_filter;
}
if ($status_filter) {
    $sql .= " AND pr.overall_status = ?";
    $params[] = $status_filter;
}
if ($period_filter) {
    $sql .= " AND pr.report_period = ?";
    $params[] = $period_filter;
}

$sql .= " ORDER BY pr.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();

    // Stats
    $total_reports = count($reports);
    
    // Calculate Average Ratings
    $avg_sql = "SELECT AVG(work_quality) as avg_wq, AVG(communication) as avg_comm, AVG(punctuality) as avg_punc FROM progress_reports";
    if ($company_filter) $avg_sql .= " WHERE company_id = " . (int)$company_filter;
    $stats = $pdo->query($avg_sql)->fetch();
    
    $overall_avg = 0;
    if($stats) {
        $overall_avg = round(($stats['avg_wq'] + $stats['avg_comm'] + $stats['avg_punc']) / 3, 1);
    }

    // Students needing improvement
    $improvement_stmt = $pdo->query("SELECT COUNT(*) FROM progress_reports WHERE overall_status = 'Needs Improvement'");
    $needs_improvement = $improvement_stmt->fetchColumn();

    // Fetch Lists for Filters
    $companies = $pdo->query("SELECT id, company_name FROM companies ORDER BY company_name")->fetchAll();
    $students = $pdo->query("SELECT id, first_name, last_name FROM students ORDER BY first_name")->fetchAll();

} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-primary fw-bold">Monitoring: Progress Reports</h1>
        <div>
            <button class="btn btn-outline-primary border-2 shadow-sm" onclick="window.print()">
                <i class="bi bi-file-pdf me-2"></i>Export PDF (Print)
            </button>
        </div>
    </div>

    <!-- Analytics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm border-start border-4 border-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold">Total Reports Filed</p>
                            <h2 class="mb-0 fw-bold"><?php echo $total_reports; ?></h2>
                        </div>
                        <div class="bg-primary-subtle p-3 rounded-circle">
                            <i class="bi bi-file-earmark-text text-primary fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm border-start border-4 border-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold">Average Quality Score</p>
                            <h2 class="mb-0 fw-bold text-warning"><?php echo $overall_avg; ?> <span class="text-muted small fs-6">/ 5.0</span></h2>
                        </div>
                        <div class="bg-warning-subtle p-3 rounded-circle">
                            <i class="bi bi-star-fill text-warning fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm border-start border-4 border-danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold">Needs Improvement</p>
                            <h2 class="mb-0 fw-bold text-danger"><?php echo $needs_improvement; ?> <span class="text-muted small fs-6">Students</span></h2>
                        </div>
                        <div class="bg-danger-subtle p-3 rounded-circle">
                            <i class="bi bi-exclamation-triangle text-danger fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold">By Company</label>
                    <select class="form-select border-0 bg-light" name="company_id">
                        <option value="">All Companies</option>
                        <?php foreach($companies as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($company_filter == $c['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['company_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">By Student</label>
                    <select class="form-select border-0 bg-light" name="student_id">
                        <option value="">All Students</option>
                        <?php foreach($students as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo ($student_filter == $s['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Status</label>
                    <select class="form-select border-0 bg-light" name="status">
                        <option value="">Any Status</option>
                        <option value="Excellent" <?php echo ($status_filter == 'Excellent') ? 'selected' : ''; ?>>Excellent</option>
                        <option value="Good" <?php echo ($status_filter == 'Good') ? 'selected' : ''; ?>>Good</option>
                        <option value="Satisfactory" <?php echo ($status_filter == 'Satisfactory') ? 'selected' : ''; ?>>Satisfactory</option>
                        <option value="Needs Improvement" <?php echo ($status_filter == 'Needs Improvement') ? 'selected' : ''; ?>>Needs Improvement</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Period</label>
                    <select class="form-select border-0 bg-light" name="period">
                        <option value="">Any Period</option>
                        <option value="Weekly" <?php echo ($period_filter == 'Weekly') ? 'selected' : ''; ?>>Weekly</option>
                        <option value="Monthly" <?php echo ($period_filter == 'Monthly') ? 'selected' : ''; ?>>Monthly</option>
                        <option value="Mid-term" <?php echo ($period_filter == 'Mid-term') ? 'selected' : ''; ?>>Mid-term</option>
                        <option value="Final" <?php echo ($period_filter == 'Final') ? 'selected' : ''; ?>>Final</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1 shadow-sm">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    <a href="progress_reports.php" class="btn btn-light border shadow-sm" title="Reset">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-dark text-white">
                    <tr>
                        <th class="ps-4 py-3">Student Name</th>
                        <th>Company</th>
                        <th>Internship Role</th>
                        <th>Period</th>
                        <th>Status</th>
                        <th>Quality Avg</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reports)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <p class="text-muted mb-0">No reports match your filters.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reports as $report): 
                            $wq = $report['work_quality'] ?? 5;
                            $comm = $report['communication'] ?? 5;
                            $punc = $report['punctuality'] ?? 5;
                            $avg = round(($wq + $comm + $punc) / 3, 1);
                            
                            $status = $report['overall_status'] ?? 'Good';
                            $badge_class = match($status) {
                                'Excellent' => 'bg-success',
                                'Good' => 'bg-primary',
                                'Satisfactory' => 'bg-info',
                                'Needs Improvement' => 'bg-warning',
                                default => 'bg-secondary'
                            };
                        ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($report['company_name']); ?></td>
                                <td><?php echo htmlspecialchars($report['internship_title']); ?></td>
                                <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($report['report_period'] ?? 'N/A'); ?></span></td>
                                <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress flex-grow-1 me-2" style="height: 6px; width: 60px;">
                                            <div class="progress-bar <?php echo $avg >= 4 ? 'bg-success' : ($avg >= 3 ? 'bg-primary' : 'bg-warning'); ?>" 
                                                 role="progressbar" style="width: <?php echo ($avg/5)*100; ?>%;"></div>
                                        </div>
                                        <span class="small fw-bold"><?php echo $avg; ?></span>
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $report['id']; ?>">
                                        <i class="bi bi-eye"></i> View Detail
                                    </button>
                                </td>
                            </tr>

                            <!-- View Modal -->
                            <div class="modal fade" id="viewModal<?php echo $report['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header bg-dark text-white">
                                            <h5 class="modal-title">Progress Report Detail</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="row g-4">
                                                <div class="col-md-6">
                                                    <h6 class="text-muted small text-uppercase fw-bold">Student</h6>
                                                    <p class="fs-5 fw-bold mb-0"><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></p>
                                                    <small class="text-muted"><?php echo htmlspecialchars($report['internship_title']); ?> at <?php echo htmlspecialchars($report['company_name']); ?></small>
                                                </div>
                                                <div class="col-md-3">
                                                    <h6 class="text-muted small text-uppercase fw-bold">Period</h6>
                                                    <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($report['report_period'] ?? 'N/A'); ?></span>
                                                </div>
                                                <div class="col-md-3 text-end">
                                                    <h6 class="text-muted small text-uppercase fw-bold">Status</h6>
                                                    <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                                                </div>
                                                
                                                <div class="col-12 mt-4">
                                                    <div class="p-3 bg-light rounded-3">
                                                        <h6 class="fw-bold mb-3 d-flex align-items-center"><i class="bi bi-star-fill text-warning me-2"></i>Performance Scores</h6>
                                                        <div class="row text-center">
                                                            <div class="col-4">
                                                                <div class="fs-3 fw-bold"><?php echo $report['work_quality']; ?></div>
                                                                <small class="text-muted d-block uppercase">Work Quality</small>
                                                            </div>
                                                            <div class="col-4 border-start">
                                                                <div class="fs-3 fw-bold"><?php echo $report['communication']; ?></div>
                                                                <small class="text-muted d-block uppercase">Communication</small>
                                                            </div>
                                                            <div class="col-4 border-start">
                                                                <div class="fs-3 fw-bold"><?php echo $report['punctuality']; ?></div>
                                                                <small class="text-muted d-block uppercase">Punctuality</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-6 mt-4">
                                                    <h6 class="fw-bold text-primary">Tasks Completed</h6>
                                                    <div class="p-3 bg-light rounded" style="white-space: pre-wrap; font-size: 0.9rem;"><?php echo htmlspecialchars($report['tasks_completed']); ?></div>
                                                </div>
                                                <div class="col-md-6 mt-4">
                                                    <h6 class="fw-bold text-primary">Skills Gained</h6>
                                                    <div class="p-3 bg-light rounded" style="white-space: pre-wrap; font-size: 0.9rem;"><?php echo htmlspecialchars($report['skills_gained']); ?></div>
                                                </div>
                                                
                                                <div class="col-12">
                                                    <h6 class="fw-bold text-dark">Supervisor Feedback</h6>
                                                    <blockquote class="p-3 border-start border-4 border-primary bg-primary-subtle" style="font-style: italic;">
                                                        <?php echo nl2br(htmlspecialchars($report['supervisor_feedback'])); ?>
                                                    </blockquote>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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

<style>
    @media print {
        .sidebar, .navbar, .btn, .card:not(.overflow-hidden), form { display: none !important; }
        .container-fluid { width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .table { width: 100% !important; border: 1px solid #dee2e6; }
    }
    .bg-primary-subtle { background-color: #e7f1ff !important; }
    .bg-warning-subtle { background-color: #fff3cd !important; }
    .bg-danger-subtle { background-color: #f8d7da !important; }
    .table th { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; }
    .badge { font-weight: 500; }
</style>

<?php require_once '../includes/footer.php'; ?>
