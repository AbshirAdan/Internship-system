<?php
require_once '../includes/auth_check.php';
requireRole('student');

// Get student's attendance records
try {
    $stmt = $pdo->prepare("
        SELECT a.*, i.title as internship_title
        FROM attendance a
        JOIN internships i ON a.internship_id = i.id
        WHERE a.student_id = ?
        ORDER BY a.date DESC
    ");
    $stmt->execute([$user_info['id']]);
    $attendance_records = $stmt->fetchAll();
} catch(PDOException $e) {
    $attendance_records = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Attendance Records</h1>
                </div>

                <div class="card">
                    <div class="card-body">
                        <?php if (empty($attendance_records)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-calendar-check" style="font-size: 3rem; color: #ccc;"></i>
                                <h5 class="mt-3">No attendance records found</h5>
                                <p class="text-muted">Your attendance will be recorded by your company supervisor.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Internship</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Notes</th>
                                            <th>Recorded At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($attendance_records as $record): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($record['internship_title']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $record['status'] === 'present' ? 'bg-success' : ($record['status'] === 'absent' ? 'bg-danger' : 'bg-warning'); ?>">
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($record['notes'] ?: 'N/A'); ?></td>
                                                <td><?php echo date('M j, Y g:i A', strtotime($record['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Attendance Summary -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="card-title">Attendance Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php
                            $present_count = 0;
                            $absent_count = 0;
                            $late_count = 0;
                            
                            foreach ($attendance_records as $record) {
                                if ($record['status'] === 'present') {
                                    $present_count++;
                                } elseif ($record['status'] === 'absent') {
                                    $absent_count++;
                                } elseif ($record['status'] === 'late') {
                                    $late_count++;
                                }
                            }
                            
                            $total_days = $present_count + $absent_count + $late_count;
                            $attendance_rate = $total_days > 0 ? round(($present_count / $total_days) * 100, 2) : 0;
                            ?>
                            
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3 class="text-success"><?php echo $present_count; ?></h3>
                                        <p class="text-success">Days Present</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3 class="text-danger"><?php echo $absent_count; ?></h3>
                                        <p class="text-danger">Days Absent</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3 class="text-warning"><?php echo $late_count; ?></h3>
                                        <p class="text-warning">Days Late</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3><?php echo $attendance_rate; ?>%</h3>
                                        <p>Attendance Rate</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>