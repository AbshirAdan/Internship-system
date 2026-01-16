<?php
require_once '../includes/auth_check.php';
requireRole('student');

$error_message = '';
$success_message = '';

try {
    // Get student ID
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $student = $stmt->fetch();
    
    if (!$student) {
        $error_message = 'Student profile not found.';
    } else {
        // Get evaluations for this student
        $stmt = $pdo->prepare("
            SELECT e.*, i.title as internship_title, c.company_name, COALESCE(comp.company_name, c.company_name) as evaluator_name
            FROM evaluations e
            JOIN internships i ON e.internship_id = i.id
            JOIN companies c ON i.company_id = c.id
            LEFT JOIN companies comp ON e.evaluator_id = comp.user_id
            JOIN students s ON e.student_id = s.id
            WHERE s.user_id = ?
            ORDER BY e.evaluated_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $evaluations = $stmt->fetchAll();
    }
} catch(PDOException $e) {
    $error_message = 'Error fetching evaluations: ' . $e->getMessage();
    $evaluations = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Evaluations</h1>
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

                <?php if (empty($evaluations)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-file-text" style="font-size: 3rem; color: #ccc;"></i>
                            <h5 class="mt-3">No Evaluations Found</h5>
                            <p class="text-muted">You have not received any evaluations yet.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($evaluations as $evaluation): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">
                                            <?php echo ucfirst($evaluation['evaluation_type']); ?> Evaluation
                                            <span class="badge <?php echo $evaluation['evaluation_type'] === 'mid-term' ? 'bg-warning' : 'bg-info'; ?> float-end">
                                                <?php echo $evaluation['score']; ?>/5.0
                                            </span>
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <h6><?php echo htmlspecialchars($evaluation['internship_title']); ?></h6>
                                        <p class="text-muted small mb-1">Company: <?php echo htmlspecialchars($evaluation['company_name']); ?></p>
                                        <p class="text-muted small mb-2">Evaluator: <?php echo htmlspecialchars($evaluation['evaluator_name'] ?? 'System'); ?></p>
                                        <p class="small mb-0"><i class="bi bi-calendar"></i> <?php echo date('M j, Y', strtotime($evaluation['evaluated_at'])); ?></p>
                                    </div>
                                    <div class="card-footer">
                                        <details>
                                            <summary class="fw-bold">View Feedback</summary>
                                            <div class="mt-2">
                                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($evaluation['feedback'] ?? 'No detailed feedback provided.')); ?></p>
                                            </div>
                                        </details>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

<?php include '../includes/footer.php'; ?>