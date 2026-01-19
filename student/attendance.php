<?php
require_once '../includes/auth_check.php';
requireRole('student');

try {
    // Get student ID
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $student = $stmt->fetch();
    
    if (!$student) {
        die("Student profile not found.");
    }
    $student_id = $student['id'];

    // Fetch all attendance records for this student
    $stmt = $pdo->prepare("
        SELECT a.*, i.title as internship_title, c.company_name
        FROM attendance a
        JOIN internships i ON a.internship_id = i.id
        JOIN companies c ON a.company_id = c.id
        WHERE a.student_id = ?
        ORDER BY a.attendance_date DESC
    ");
    $stmt->execute([$student_id]);
    $records = $stmt->fetchAll();

    // Summary Calculations
    $total_days = count($records);
    $present_days = 0;
    foreach ($records as $rec) {
        if ($rec['status'] == 'present') $present_days++;
    }
    $absent_days = $total_days - $present_days;
    $rate = $total_days > 0 ? ($present_days / $total_days) * 100 : 0;

    // Color logic
    $color = 'danger';
    $label = 'High Risk';
    if ($rate >= 75) { $color = 'success'; $label = 'Excellent'; }
    elseif ($rate >= 60) { $color = 'warning'; $label = 'Warning'; }

} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 mb-0 text-primary fw-bold">
            <i class="bi bi-calendar-check me-2"></i>My Attendance Tracker
        </h2>
    </div>

    <!-- Stats Summary Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                <div class="text-muted small text-uppercase fw-bold mb-1">Total Logs</div>
                <div class="fs-1 fw-bold text-dark"><?php echo $total_days; ?></div>
                <div class="small text-muted">Days Tracked</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center border-bottom border-4 border-success">
                <div class="text-muted small text-uppercase fw-bold mb-1">Present</div>
                <div class="fs-1 fw-bold text-success"><?php echo $present_days; ?></div>
                <div class="small text-muted">Days Attended</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center border-bottom border-4 border-danger">
                <div class="text-muted small text-uppercase fw-bold mb-1">Absent</div>
                <div class="fs-1 fw-bold text-danger"><?php echo $absent_days; ?></div>
                <div class="small text-muted">Days Missed</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                <div class="text-muted small text-uppercase fw-bold mb-1">Attendance Rate</div>
                <div class="fs-1 fw-bold text-<?php echo $color; ?>"><?php echo number_format($rate, 0); ?>%</div>
                <div class="badge bg-<?php echo $color; ?>-subtle text-<?php echo $color; ?> px-3 py-2 rounded-pill"><?php echo $label; ?></div>
            </div>
        </div>
    </div>

    <!-- Attendance Log Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="card-title text-dark fw-bold mb-0">Historical Attendance Log</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Status</th>
                            <th>Remarks & Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($records)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-calendar-x fs-1 opacity-25 d-block mb-3"></i>
                                        Your evaluation has not been submitted yet.
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($records as $record): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></div>
                                        <div class="small text-muted"><?php echo htmlspecialchars($record['company_name']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill <?php echo $record['status'] == 'present' ? 'bg-success' : 'bg-danger'; ?> px-3 py-2">
                                            <i class="bi <?php echo $record['status'] == 'present' ? 'bi-check-circle' : 'bi-x-circle'; ?> me-1"></i>
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small">
                                        <?php if ($record['remarks']): ?>
                                            <i class="bi bi-chat-quote me-1"></i> <?php echo htmlspecialchars($record['remarks']); ?>
                                        <?php else: ?>
                                            <span class="opacity-50">No remarks provided.</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .rounded-4 { border-radius: 1rem !important; }
    .bg-success-subtle { background-color: #d1e7dd !important; color: #0f5132 !important; }
    .bg-warning-subtle { background-color: #fff3cd !important; color: #664d03 !important; }
    .bg-danger-subtle { background-color: #f8d7da !important; color: #842029 !important; }
    .table td { border-bottom: 1px solid #f8f9fa; }
</style>

<?php require_once '../includes/footer.php'; ?>