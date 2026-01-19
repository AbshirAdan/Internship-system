<?php
require_once '../includes/auth_check.php';
requireRole('company');

$student_id = $_GET['id'] ?? 0;

if (!$student_id) {
    header('Location: applicants.php');
    exit();
}

// Security Check: Ensure student has applied to this company
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM applications a 
    JOIN internships i ON a.internship_id = i.id 
    WHERE a.student_id = ? AND i.company_id = ?
");
$stmt->execute([$student_id, $user_info['id']]);
$has_access = $stmt->fetchColumn() > 0;

if (!$has_access) {
    $_SESSION['error_message'] = "You do not have permission to view this student.";
    header('Location: applicants.php');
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
    header('Location: applicants.php');
    exit();
}

// Get student applications for THIS company
$stmt = $pdo->prepare("
    SELECT a.*, i.title as internship_title, i.location, i.start_date, i.end_date
    FROM applications a
    JOIN internships i ON a.internship_id = i.id
    WHERE a.student_id = ? AND i.company_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->execute([$student_id, $user_info['id']]);
$applications = $stmt->fetchAll();

// Get student attendance for THIS company
$stmt = $pdo->prepare("
    SELECT a.*, i.title as internship_title
    FROM attendance a
    JOIN internships i ON a.internship_id = i.id
    WHERE a.student_id = ? AND i.company_id = ?
    ORDER BY a.date DESC
");
$stmt->execute([$student_id, $user_info['id']]);
$attendance = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Student Profile</h1>
                <a href="applicants.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Applicants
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
                                    <td width="20%"><strong>Email:</strong></td>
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
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Applications to Company -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title">Applications History</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($applications)): ?>
                        <p class="text-muted">No applications found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Internship</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Date Applied</th>
                                        <th>Cover Letter</th>
                                        <th>Resume</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $app): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($app['internship_title']); ?></td>
                                            <td><?php echo htmlspecialchars($app['location']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $app['status'] === 'pending' ? 'bg-warning' : ($app['status'] === 'accepted' ? 'bg-success' : 'bg-danger'); ?>">
                                                    <?php echo ucfirst($app['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
                                            <td>
                                                <?php if (!empty($app['message'])): ?>
                                                    <button type="button" class="btn btn-sm btn-link" data-bs-toggle="modal" data-bs-target="#letter<?php echo $app['id']; ?>">
                                                        View Letter
                                                    </button>
                                                    <div class="modal fade" id="letter<?php echo $app['id']; ?>" tabindex="-1">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Cover Letter</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <?php echo nl2br(htmlspecialchars($app['message'])); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($app['resume_file'])): ?>
                                                    <div class="btn-group">
                                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                                onclick="viewResume('view_resume.php?id=<?php echo $app['id']; ?>&modal=1', '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')" 
                                                                title="View Resume">
                                                            <i class="bi bi-eye"></i> View
                                                        </button>
                                                        <a href="view_resume_file.php?id=<?php echo $app['id']; ?>" download class="btn btn-sm btn-primary" title="Download Resume">
                                                            <i class="bi bi-download"></i>
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">None</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attendance Records -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Attendance Records</h5>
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
                                            <td><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $record['status'] === 'present' ? 'bg-success' : ($record['status'] === 'absent' ? 'bg-danger' : 'bg-warning'); ?>">
                                                    <?php echo ucfirst($record['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($record['notes'] ?: 'N/A'); ?></td>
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
</div>

<!-- Resume Viewer Modal -->
<div class="modal fade" id="resumeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title d-flex align-items-center">
                    <i class="bi bi-file-earmark-person me-2"></i>
                    Resume: <span id="resumeStudentName" class="ms-1"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" style="height: 80vh;">
                <iframe id="resumeContent" src="" width="100%" height="100%" frameborder="0"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
function viewResume(url, name) {
    document.getElementById('resumeContent').src = url;
    document.getElementById('resumeStudentName').innerText = name;
    new bootstrap.Modal(document.getElementById('resumeModal')).show();
}

// Clear iframe src when modal is closed
document.getElementById('resumeModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('resumeContent').src = '';
});
</script>

<style>
    .modal-xl { max-width: 90%; }
</style>

<?php include '../includes/footer.php'; ?>
