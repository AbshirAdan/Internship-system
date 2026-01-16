<?php
require_once '../includes/auth_check.php';
require_once '../includes/notifications.php';

// Only company can access this page
if ($role !== 'company') {
    header('Location: ../auth/login.php');
    exit();
}

$error_message = '';
$success_message = '';

// Handle evaluation submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_evaluation'])) {
    $student_id = $_POST['student_id'];
    $internship_id = $_POST['internship_id'];
    $evaluation_type = $_POST['evaluation_type'];
    $score = $_POST['score'];
    $feedback = trim($_POST['feedback']);
    
    if (empty($student_id) || empty($internship_id) || empty($evaluation_type) || empty($score)) {
        $error_message = 'Please fill in all required fields.';
    } elseif ($score < 0 || $score > 5) {
        $error_message = 'Score must be between 0 and 5.';
    } else {
        try {
            // Check if student is assigned to this company's internship
            $stmt = $pdo->prepare("SELECT 1 FROM applications a JOIN internships i ON a.internship_id = i.id WHERE a.student_id = ? AND a.internship_id = ? AND i.company_id = ?");
            $stmt->execute([$student_id, $internship_id, $user_info['id']]);
            $result = $stmt->fetch();
            
            if (!$result) {
                $error_message = 'Invalid student or internship selection.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO evaluations (evaluator_id, student_id, internship_id, evaluation_type, score, feedback) VALUES (?, ?, ?, ?, ?, ?)");
                $result = $stmt->execute([$user_id, $student_id, $internship_id, $evaluation_type, $score, $feedback]);
                
                if ($result) {
                    $success_message = 'Evaluation submitted successfully!';
                    
                    // Create notification for student
                    $stmt = $pdo->prepare("SELECT s.user_id FROM students s WHERE s.id = ?");
                    $stmt->execute([$student_id]);
                    $student = $stmt->fetch();

                    if ($student) {
                        addNotification($pdo, $student['user_id'], 'New Evaluation', 'A new evaluation has been submitted for your internship.', 'info');
                        
                        // Send email notification
                        require_once '../includes/email_helper.php';
                        sendEvaluationNotification($pdo, $student_id, $user_info['id'], $internship_id, $score);
                    }
                } else {
                    $error_message = 'Error submitting evaluation.';
                }
            }
        } catch(PDOException $e) {
            $error_message = 'Error submitting evaluation: ' . $e->getMessage();
        }
    }
}

// Get assigned students for evaluation
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.first_name, s.last_name, i.id as internship_id, i.title as internship_title
        FROM students s
        JOIN applications a ON s.id = a.student_id
        JOIN internships i ON a.internship_id = i.id
        WHERE i.company_id = ? AND a.status = 'accepted'
        ORDER BY s.last_name, s.first_name
    ");
    $stmt->execute([$user_info['id']]);
    $assigned_students = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching assigned students: " . $e->getMessage();
    $assigned_students = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Submit Evaluation</h1>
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
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title">Submit New Evaluation</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <input type="hidden" name="submit_evaluation" value="1">
                                    
                                    <div class="mb-3">
                                        <label for="student_id" class="form-label">Student *</label>
                                        <select class="form-control" id="student_id" name="student_id" required>
                                            <option value="">Select a student...</option>
                                            <?php foreach ($assigned_students as $student): ?>
                                                <option value="<?php echo $student['id']; ?>">
                                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> - <?php echo htmlspecialchars($student['internship_title']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="internship_id" class="form-label">Internship *</label>
                                        <select class="form-control" id="internship_id" name="internship_id" required>
                                            <option value="">Select an internship...</option>
                                            <?php foreach ($assigned_students as $student): ?>
                                                <option value="<?php echo $student['internship_id']; ?>" data-student="<?php echo $student['id']; ?>">
                                                    <?php echo htmlspecialchars($student['internship_title']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="evaluation_type" class="form-label">Evaluation Type *</label>
                                        <select class="form-control" id="evaluation_type" name="evaluation_type" required>
                                            <option value="">Select evaluation type...</option>
                                            <option value="mid-term">Mid-Term</option>
                                            <option value="final">Final</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="score" class="form-label">Score (0-5) *</label>
                                        <input type="number" class="form-control" id="score" name="score" min="0" max="5" step="0.1" placeholder="Enter score (0-5)" required>
                                        <div class="form-text">Enter a score between 0.0 and 5.0</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="feedback" class="form-label">Feedback</label>
                                        <textarea class="form-control" id="feedback" name="feedback" rows="4"></textarea>
                                        <div class="form-text">Provide detailed feedback about the student's performance</div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-send"></i> Submit Evaluation
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title">Evaluation Guidelines</h5>
                            </div>
                            <div class="card-body">
                                <h6>Evaluation Criteria:</h6>
                                <ul>
                                    <li><strong>5.0 - 4.5:</strong> Excellent performance</li>
                                    <li><strong>4.4 - 3.5:</strong> Good performance</li>
                                    <li><strong>3.4 - 2.5:</strong> Satisfactory performance</li>
                                    <li><strong>2.4 - 1.5:</strong> Needs improvement</li>
                                    <li><strong>1.4 - 0.0:</strong> Unsatisfactory</li>
                                </ul>
                                
                                <h6 class="mt-3">Evaluation Types:</h6>
                                <ul>
                                    <li><strong>Mid-Term:</strong> Evaluation during the middle of the internship period</li>
                                    <li><strong>Final:</strong> Evaluation at the end of the internship period</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

    <script>
        // Link student and internship selection
        document.getElementById('student_id').addEventListener('change', function() {
            const selectedStudentId = this.value;
            const internshipSelect = document.getElementById('internship_id');
            
            // Reset internship selection
            internshipSelect.value = '';
            
            // Show only internships for the selected student
            const options = internshipSelect.querySelectorAll('option');
            options.forEach(option => {
                if (option.value === '') {
                    option.style.display = 'block';
                } else if (option.getAttribute('data-student') === selectedStudentId) {
                    option.style.display = 'block';
                } else {
                    option.style.display = 'none';
                }
            });
        });
    </script>

<?php include '../includes/footer.php'; ?>