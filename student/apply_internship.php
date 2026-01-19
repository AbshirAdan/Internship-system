<?php
require_once '../includes/auth_check.php';
requireRole('student');

// Ensure $user_info contains the student ID
if (!$user_info || !isset($user_info['id'])) {
    // Re-fetch if necessary
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $student = $stmt->fetch();
    if ($student) {
        $student_id = $student['id'];
    } else {
        die("Error: Student profile not found. Please complete your profile first.");
    }
} else {
    $student_id = $user_info['id'];
}

$internship_id = $_GET['id'] ?? 0;

if (!$internship_id) {
    header('Location: internships.php');
    exit();
}

// Get internship details
$stmt = $pdo->prepare("
    SELECT i.*, c.company_name
    FROM internships i
    JOIN companies c ON i.company_id = c.id
    WHERE i.id = ?
");
$stmt->execute([$internship_id]);
$internship = $stmt->fetch();

if (!$internship) {
    header('Location: internships.php');
    exit();
}

// Check if already applied
$stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND internship_id = ?");
$stmt->execute([$student_id, $internship_id]);
$applied = $stmt->fetch();

if ($applied) {
    $_SESSION['error_message'] = 'You already applied for this internship';
    header('Location: internships.php');
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_application'])) {
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($message)) {
        $error_message = 'Please provide a cover letter/message.';
    }
    
    // Handle resume upload
    $resume_file = null;
    if (empty($error_message)) {
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
            $allowed_exts = ['pdf', 'docx'];
            $file_info = pathinfo($_FILES['resume']['name']);
            $extension = strtolower($file_info['extension']);
            
            // Validate extension
            if (!in_array($extension, $allowed_exts)) {
                $error_message = 'Invalid file format. Only PDF and DOCX are allowed.';
            } 
            // Validate size (5MB = 5 * 1024 * 1024)
            elseif ($_FILES['resume']['size'] > 5242880) {
                $error_message = 'File size exceeds 5MB limit.';
            }
            else {
                // Generate unique filename
                $new_filename = 'resume_' . $student_id . '_' . uniqid() . '.' . $extension;
                $upload_dir = '../uploads/resumes/';
                
                // Create directory if not exists
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $target_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['resume']['tmp_name'], $target_path)) {
                    $resume_file = $new_filename;
                } else {
                    $error_message = 'Error saving uploaded file.';
                }
            }
        } else {
            $error_message = 'Please upload your resume.';
        }
    }
    
    if (empty($error_message)) {
        try {
            // Insert application
            $stmt = $pdo->prepare("
                INSERT INTO applications (student_id, internship_id, message, resume_file, status) 
                VALUES (?, ?, ?, ?, 'pending')
            ");
            $result = $stmt->execute([$student_id, $internship_id, $message, $resume_file]);
            
            if ($result) {
                $_SESSION['success_message'] = 'Your application has been submitted successfully';
                header("Location: my_applications.php");
                exit();
            } else {
                $error_message = 'Error submitting application to database.';
            }
        } catch(PDOException $e) {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-10 offset-md-1">
            <div class="card shadow">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-send-fill me-2"></i>Apply for Internship</h5>
                    <a href="internships.php" class="btn btn-sm btn-light text-primary">Back to List</a>
                </div>
                <div class="card-body p-4">
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="mb-4 bg-light p-3 rounded border">
                        <h4 class="text-primary"><?php echo htmlspecialchars($internship['title']); ?></h4>
                        <p class="mb-1"><strong>Company:</strong> <?php echo htmlspecialchars($internship['company_name']); ?></p>
                        <p class="mb-0 text-muted"><strong>Location:</strong> <?php echo htmlspecialchars($internship['location'] ?? 'N/A'); ?></p>
                    </div>

                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="mb-4">
                            <label for="message" class="form-label fw-bold">Message / Cover Letter <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="message" name="message" rows="6" placeholder="Tell the company why you're a good fit for this role..." required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                            <div class="form-text">Briefly explain your skills and interest in this position.</div>
                        </div>

                        <div class="mb-4">
                            <label for="resume" class="form-label fw-bold">Resume Upload <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-file-earmark-arrow-up"></i></span>
                                <input type="file" class="form-control" id="resume" name="resume" accept=".pdf,.docx" required>
                            </div>
                            <div class="form-text mt-2">
                                <span class="badge bg-info text-dark">Required formats: PDF, DOCX</span>
                                <span class="badge bg-secondary ms-1">Max size: 5MB</span>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="reset" class="btn btn-outline-secondary px-4 me-md-2">Reset Form</button>
                            <button type="submit" name="submit_application" class="btn btn-primary btn-lg px-5">
                                <i class="bi bi-check2-circle me-2"></i>Submit Application
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>