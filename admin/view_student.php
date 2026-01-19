<?php
require_once '../includes/auth_check.php';
requireRole('admin');

$student_id = $_GET['id'] ?? 0;

if (!$student_id) {
    header('Location: students.php');
    exit();
}

// Get student details
$stmt = $pdo->prepare("
    SELECT s.*, u.email, u.created_at as user_created_at
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: students.php');
    exit();
}

// Get student applications
$stmt = $pdo->prepare("
    SELECT a.*, i.title as internship_title, i.location, i.start_date, i.end_date, c.company_name
    FROM applications a
    JOIN internships i ON a.internship_id = i.id
    JOIN companies c ON i.company_id = c.id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->execute([$student_id]);
$applications = $stmt->fetchAll();

// Get student attendance
$stmt = $pdo->prepare("
    SELECT a.*, i.title as internship_title
    FROM attendance a
    JOIN internships i ON a.internship_id = i.id
    WHERE a.student_id = ?
    ORDER BY a.attendance_date DESC
");
$stmt->execute([$student_id]);
$attendance = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Student Profile</h1>
                    <a href="students.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Students
                    </a>
                </div>

                <!-- Student Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Student Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center mb-3">
                                <div class="border rounded p-3 d-flex justify-content-center align-items-center" style="height: 200px; width: 200px; margin: 0 auto; overflow: hidden; border-radius: 50% !important;">
                                    <?php if (!empty($student['profile_image']) && file_exists('../uploads/profile_images/' . $student['profile_image'])): ?>
                                        <img src="../uploads/profile_images/<?php echo htmlspecialchars($student['profile_image']); ?>" alt="Profile Image" class="img-fluid" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="bi bi-person-circle" style="font-size: 5rem; color: #ccc;"></i>
                                    <?php endif; ?>
                                </div>
                                <p class="mt-2 mb-0"><strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong></p>
                            </div>
                            <div class="col-md-9">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Birth Year:</strong></td>
                                        <td><?php echo htmlspecialchars($student['birth_year']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Address:</strong></td>
                                        <td><?php echo htmlspecialchars($student['address'] ?: 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Registration Date:</strong></td>
                                        <td><?php echo date('M j, Y', strtotime($student['user_created_at'])); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Applications -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title">Applications</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($applications)): ?>
                            <p class="text-muted">No applications found for this student.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Internship</th>
                                            <th>Company</th>
                                            <th>Location</th>
                                            <th>Status</th>
                                            <th>Date Applied</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($applications as $app): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($app['internship_title']); ?></td>
                                                <td><?php echo htmlspecialchars($app['company_name']); ?></td>
                                                <td><?php echo htmlspecialchars($app['location']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $app['status'] === 'pending' ? 'bg-warning' : ($app['status'] === 'accepted' ? 'bg-success' : 'bg-danger'); ?>">
                                                        <?php echo ucfirst($app['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Attendance -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Attendance</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($attendance)): ?>
                            <p class="text-muted">No attendance records found for this student.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Internship</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($attendance as $record): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($record['internship_title']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($record['attendance_date'])); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $record['status'] === 'present' ? 'bg-success' : ($record['status'] === 'absent' ? 'bg-danger' : 'bg-warning'); ?>">
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($record['remarks'] ?? $record['notes'] ?? 'N/A'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>