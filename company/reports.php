<?php
require_once '../includes/auth_check.php';
requireRole('company');

$error_message = '';
$success_message = '';

// Get internships for this company
try {
    $stmt = $pdo->prepare("SELECT * FROM internships WHERE company_id = ? ORDER BY title");
    $stmt->execute([$user_info['id']]);
    $internships = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching internships: " . $e->getMessage();
    $internships = [];
}

// Get students assigned to company's internships
try {
    $stmt = $pdo->prepare(
        "SELECT DISTINCT s.id, s.first_name, s.last_name, s.address, s.birth_year, s.profile_image
        FROM students s 
        JOIN applications a ON s.id = a.student_id 
        JOIN internships i ON a.internship_id = i.id 
        WHERE i.company_id = ? AND a.status = 'accepted'
        ORDER BY s.first_name, s.last_name
    ");
    $stmt->execute([$user_info['id']]);
    $students = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching students: " . $e->getMessage();
    $students = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_report'])) {
    $student_id = (int)$_POST['student_id'];
    $internship_id = (int)$_POST['internship_id'];
    $report_period = $_POST['report_period'];
    $tasks_completed = trim($_POST['tasks_completed']);
    $skills_gained = trim($_POST['skills_gained']);
    $work_quality = (int)$_POST['work_quality'];
    $communication = (int)$_POST['communication'];
    $punctuality = (int)$_POST['punctuality'];
    $supervisor_feedback = trim($_POST['supervisor_feedback']);

    // Validate inputs
    if (empty($student_id) || empty($internship_id) || empty($report_period)) {
        $error_message = 'Please fill in all required fields.';
    } elseif ($work_quality < 1 || $work_quality > 5 || $communication < 1 || $communication > 5 || $punctuality < 1 || $punctuality > 5) {
        $error_message = 'Scores must be between 1 and 5.';
    } else {
        // Calculate overall score
        $overall_score = round(($work_quality + $communication + $punctuality) / 3, 2);

        try {
            $status_map = [5 => 'Excellent', 4 => 'Good', 3 => 'Satisfactory', 2 => 'Needs Improvement', 1 => 'Needs Improvement'];
            $overall_status = $status_map[(int)round($overall_score)] ?? 'Good';

            $stmt = $pdo->prepare("
                INSERT INTO progress_reports 
                (company_id, student_id, internship_id, report_period, tasks_completed, skills_gained, work_quality, communication, punctuality, overall_status, supervisor_feedback) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $user_info['id'], $student_id, $internship_id, $report_period, $tasks_completed, 
                $skills_gained, $work_quality, $communication, $punctuality, $overall_status, $supervisor_feedback
            ]);

            if ($result) {
                $success_message = 'Progress report created successfully!';
                
                // Refresh data
                $stmt = $pdo->prepare("
                    SELECT pr.*, s.first_name, s.last_name, i.title as internship_title
                    FROM progress_reports pr
                    JOIN students s ON pr.student_id = s.id
                    JOIN internships i ON pr.internship_id = i.id
                    WHERE pr.company_id = ?
                    ORDER BY pr.created_at DESC
                ");
                $stmt->execute([$user_info['id']]);
                $reports = $stmt->fetchAll();
            } else {
                $error_message = 'Error creating report.';
            }
        } catch(PDOException $e) {
            $error_message = 'Error creating report: ' . $e->getMessage();
        }
    }
}

// Get existing reports for this company
try {
    $stmt = $pdo->prepare("
        SELECT pr.*, s.first_name, s.last_name, i.title as internship_title
        FROM progress_reports pr
        JOIN students s ON pr.student_id = s.id
        JOIN internships i ON pr.internship_id = i.id
        WHERE pr.company_id = ?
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

                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Create New Report</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <input type="hidden" name="create_report" value="1">
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="student_id" class="form-label">Student *</label>
                                                    <select class="form-select" id="student_id" name="student_id" required>
                                                        <option value="">Select Student</option>
                                                        <?php foreach ($students as $student): ?>
                                                            <option value="<?php echo $student['id']; ?>">
                                                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="internship_id" class="form-label">Internship *</label>
                                                    <select class="form-select" id="internship_id" name="internship_id" required>
                                                        <option value="">Select Internship</option>
                                                        <?php foreach ($internships as $internship): ?>
                                                            <option value="<?php echo $internship['id']; ?>">
                                                                <?php echo htmlspecialchars($internship['title']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="report_period" class="form-label">Report Period *</label>
                                            <select class="form-select" id="report_period" name="report_period" required>
                                                <option value="">Select Period</option>
                                                <option value="weekly">Weekly</option>
                                                <option value="monthly">Monthly</option>
                                                <option value="mid-term">Mid-Term</option>
                                                <option value="final">Final</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="tasks_completed" class="form-label">Tasks Completed</label>
                                            <textarea class="form-control" id="tasks_completed" name="tasks_completed" rows="3" placeholder="Describe the tasks completed by the student..."></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="skills_gained" class="form-label">Skills Gained</label>
                                            <textarea class="form-control" id="skills_gained" name="skills_gained" rows="3" placeholder="Describe the skills the student has gained..."></textarea>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="work_quality" class="form-label">Work Quality (1-5) *</label>
                                                    <input type="number" class="form-control" id="work_quality" name="work_quality" min="1" max="5" required>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="communication" class="form-label">Communication (1-5) *</label>
                                                    <input type="number" class="form-control" id="communication" name="communication" min="1" max="5" required>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="punctuality" class="form-label">Punctuality (1-5) *</label>
                                                    <input type="number" class="form-control" id="punctuality" name="punctuality" min="1" max="5" required>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="supervisor_feedback" class="form-label">Supervisor Feedback *</label>
                                            <textarea class="form-control" id="supervisor_feedback" name="supervisor_feedback" rows="4" required placeholder="Provide detailed feedback about the student's performance..."></textarea>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-save"></i> Create Report
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">My Reports</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($reports)): ?>
                                        <div class="text-center py-3">
                                            <i class="bi bi-clipboard-data" style="font-size: 3rem; color: #ccc;"></i>
                                            <p class="mt-2 text-muted">No reports created yet</p>
                                        </div>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php foreach ($reports as $report): ?>
                                                <div class="list-group-item">
                                                    <div class="d-flex justify-content-between">
                                                        <div>
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($report['internship_title']); ?></h6>
                                                            <small class="text-muted">
                                                                <?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?>
                                                                <span class="badge bg-primary ms-1"><?php echo ucfirst($report['report_period'] ?? 'Unknown'); ?></span>
                                                            </small>
                                                        </div>
                                                        <div class="text-end">
                                                            <small class="text-muted"><?php echo date('M j', strtotime($report['created_at'])); ?></small>
                                                            <div class="mt-1">
                                                                <span class="badge bg-success">Score: <?php echo $report['overall_status'] ?? '0.00'; ?></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>