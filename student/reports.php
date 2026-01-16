<?php
require_once '../includes/auth_check.php';

// Only student can access this page
if ($role !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

$error_message = '';
$success_message = '';

// Handle report submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_report'])) {
    $report_type = $_POST['report_type'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    // Handle file upload if provided
    $file_path = null;
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['file']['tmp_name'];
        $file_name = $_FILES['file']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png'])) {
            $file_path = '../uploads/reports/' . uniqid() . '.' . $file_ext;
            if (!move_uploaded_file($file_tmp, $file_path)) {
                $file_path = null;
                $error_message = 'Error uploading file.';
            }
        } else {
            $error_message = 'Invalid file type. Only PDF, DOC, DOCX, TXT, JPG, JPEG, PNG files are allowed.';
        }
    }
    
    if (empty($title) || empty($description)) {
        $error_message = 'Title and description are required.';
    } elseif (!empty($error_message)) {
        // Error already set from file upload
    } else {
        try {
            // Get the student ID from the students table
            $stmt_student = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
            $stmt_student->execute([$_SESSION['user_id']]);
            $student = $stmt_student->fetch();
            
            if (!$student) {
                $error_message = 'Student profile not found.';
            } else {
                // Get the active internship for the student
                $stmt_internship = $pdo->prepare("SELECT id FROM internships WHERE id IN (SELECT internship_id FROM applications WHERE student_id = ? AND status = 'accepted') LIMIT 1");
                $stmt_internship->execute([$student['id']]);
                $internship = $stmt_internship->fetch();
                
                if ($internship) {
                    // Insert into reports table (not progress_reports)
                    $stmt = $pdo->prepare("INSERT INTO reports (student_id, internship_id, report_type, title, content, file_path) VALUES (?, ?, ?, ?, ?, ?)");
                    $result = $stmt->execute([$student['id'], $internship['id'], $report_type, $title, $description, $file_path]);
                    
                    if ($result) {
                        $success_message = 'Report submitted successfully!';
                    } else {
                        $error_message = 'Error submitting report.';
                    }
                } else {
                    $error_message = 'No active internship found.';
                }
            }
        } catch(PDOException $e) {
            $error_message = 'Error submitting report: ' . $e->getMessage();
        }
    }
}

// Get student's reports
try {
    // Get student ID first
    $stmt_student = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt_student->execute([$_SESSION['user_id']]);
    $student = $stmt_student->fetch();
    
    if ($student) {
        $stmt = $pdo->prepare("SELECT r.*, i.title as internship_title FROM reports r JOIN internships i ON r.internship_id = i.id WHERE r.student_id = ? ORDER BY r.submitted_at DESC");
        $stmt->execute([$student['id']]);
        $reports = $stmt->fetchAll();
    } else {
        $error_message = 'Student profile not found.';
        $reports = [];
    }
} catch(PDOException $e) {
    $error_message = "Error fetching reports: " . $e->getMessage();
    $reports = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Progress Reports</h1>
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

                <div class="row">
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title">Submit Report</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <input type="hidden" name="submit_report" value="1">
                                    
                                    <div class="mb-3">
                                        <label for="report_type" class="form-label">Report Type *</label>
                                        <select class="form-control" id="report_type" name="report_type" required>
                                            <option value="weekly">Weekly</option>
                                            <option value="monthly">Monthly</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description *</label>
                                        <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="file" class="form-label">File Upload (Optional)</label>
                                        <input type="file" class="form-control" id="file" name="file" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png">
                                        <div class="form-text">PDF, DOC, DOCX, TXT, JPG, JPEG, PNG files allowed</div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-send"></i> Submit Report
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title">Report History</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($reports)): ?>
                                    <p class="text-muted">No reports submitted yet.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Type</th>
                                                    <th>Title</th>
                                                    <th>Internship</th>
                                                    <th>Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($reports as $report): ?>
                                                    <tr>
                                                        <td><span class="badge bg-primary"><?php echo ucfirst($report['report_type']); ?></span></td>
                                                        <td><?php echo htmlspecialchars($report['title']); ?></td>
                                                        <td><?php echo htmlspecialchars($report['internship_title']); ?></td>
                                                        <td><?php echo date('M j, Y', strtotime($report['submitted_at'])); ?></td>
                                                        <td>
                                                            <?php if (!empty($report['file_path'])): ?>
                                                                <a href="<?php echo htmlspecialchars($report['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                                    <i class="bi bi-download"></i> Download
                                                                </a>
                                                            <?php else: ?>
                                                                <span class="text-muted">No file</span>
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
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>