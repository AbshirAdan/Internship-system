<?php
require_once '../includes/auth_check.php';
requireRole('student');

// Fetch progress reports for this student
try {
    $stmt = $pdo->prepare("
        SELECT pr.*, c.company_name, i.title as internship_title
        FROM progress_reports pr
        JOIN companies c ON pr.company_id = c.id
        JOIN internships i ON pr.internship_id = i.id
        JOIN students s ON pr.student_id = s.id
        WHERE s.user_id = ?
        ORDER BY pr.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $reports = $stmt->fetchAll();
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 text-primary fw-bold">My Progress Reports</h1>
            <p class="text-muted small mb-0"><i class="bi bi-info-circle me-1"></i> These reports are read-only and submitted by your company supervisor.</p>
        </div>
        <div class="badge bg-primary-subtle text-primary px-3 py-2 border border-primary-subtle">
            <i class="bi bi-person-check me-2"></i>Performance Tracking
        </div>
    </div>

    <?php if (empty($reports)): ?>
        <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body">
                <i class="bi bi-journal-text text-muted" style="font-size: 4rem;"></i>
                <h4 class="mt-3 text-dark">No reports yet</h4>
                <p class="text-muted">Your supervisor hasn't submitted any progress reports for you yet.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($reports as $report): 
                $wq = $report['work_quality'] ?? 5;
                $comm = $report['communication'] ?? 5;
                $punc = $report['punctuality'] ?? 5;
                $avg_rating = round(($wq + $comm + $punc) / 3, 1);
                
                $status = $report['overall_status'] ?? 'Good';
                $status_class = match($status) {
                    'Excellent' => 'bg-success',
                    'Good' => 'bg-primary',
                    'Satisfactory' => 'bg-info',
                    'Needs Improvement' => 'bg-warning',
                    default => 'bg-secondary'
                };
            ?>
                <div class="col-12 mb-4">
                    <div class="card border-0 shadow-sm overflow-hidden report-card">
                        <div class="row g-0">
                            <div class="col-md-3 bg-light border-end d-flex flex-column justify-content-center p-4 text-center">
                                <span class="badge bg-light text-primary border border-primary mb-2"><?php echo htmlspecialchars($report['report_period'] ?? 'N/A'); ?> Report</span>
                                <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($report['company_name']); ?></h5>
                                <p class="text-muted small mb-3"><?php echo htmlspecialchars($report['internship_title']); ?></p>
                                <hr class="w-25 mx-auto">
                                <div class="mt-2">
                                    <small class="text-muted d-block">Overall Status</small>
                                    <span class="badge <?php echo $status_class; ?> rounded-pill px-3"><?php echo htmlspecialchars($status); ?></span>
                                </div>
                                <div class="mt-4">
                                    <h4 class="fw-bold text-primary mb-0"><?php echo $avg_rating; ?> <span class="text-muted small" style="font-size: 0.8rem;">/ 5</span></h4>
                                    <div class="text-warning small mt-1">
                                        <?php for($i=1; $i<=5; $i++): ?>
                                            <i class="bi bi-star<?php echo ($i <= $avg_rating) ? '-fill' : ''; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <small class="text-muted">Average Rating</small>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <div class="card-body p-4">
                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <h6 class="fw-bold text-primary d-flex align-items-center">
                                                <i class="bi bi-list-check me-2"></i>Tasks Completed
                                            </h6>
                                            <div class="bg-light p-3 rounded" style="min-height: 80px; white-space: pre-wrap;"><?php echo htmlspecialchars($report['tasks_completed']); ?></div>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <h6 class="fw-bold text-primary d-flex align-items-center">
                                                <i class="bi bi-lightning-charge me-2"></i>Skills Gained
                                            </h6>
                                            <div class="bg-light p-3 rounded" style="min-height: 80px; white-space: pre-wrap;"><?php echo htmlspecialchars($report['skills_gained']); ?></div>
                                        </div>
                                        <div class="col-12 mb-4">
                                            <h6 class="fw-bold text-dark d-flex align-items-center gap-2 mb-3">
                                                <i class="bi bi-chat-left-dots-fill text-primary"></i> 
                                                Supervisor Feedback
                                            </h6>
                                            <div class="p-4 rounded-3 border-start border-4 border-primary" style="background-color: #f0f7ff; color: #084298;">
                                                <i class="bi bi-quote fs-4 text-primary opacity-25"></i>
                                                <div class="ms-1" style="white-space: pre-wrap; font-style: italic;"><?php echo !empty($report['supervisor_feedback']) ? htmlspecialchars($report['supervisor_feedback']) : "No specific feedback provided for this period."; ?></div>
                                            </div>
                                        </div>
                                        <div class="col-12 text-end">
                                            <small class="text-muted">Published on: <?php echo date('M d, Y', strtotime($report['created_at'])); ?></small>
                                            <?php if($report['updated_at'] !== $report['created_at']): ?>
                                                <small class="text-muted ms-3">Modified: <?php echo date('M d, Y', strtotime($report['updated_at'])); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
    .text-primary { color: #0056b3 !important; }
    .bg-primary-subtle { background-color: #e7f1ff !important; }
    .report-card { border-radius: 12px; transition: transform 0.3s ease; }
    .report-card:hover { transform: translateY(-5px); }
    .report-card .bg-light { background-color: #f8f9fa !important; }
    .badge { letter-spacing: 0.5px; }
    .report-card h6 { font-size: 0.9rem; margin-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 1px; }
</style>

<?php require_once '../includes/footer.php'; ?>
