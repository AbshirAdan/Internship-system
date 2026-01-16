<?php
require_once '../includes/auth_check.php';
requireRole('student');

$error_message = '';
$success_message = '';

// Handle internship application
if (isset($_POST['apply'])) {
    $internship_id = $_POST['internship_id'];
    $motivation = trim($_POST['motivation']);
    
    // Handle resume upload
    $resume_path = null;
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
        $allowed_types = ['pdf', 'doc', 'docx'];
        $file_ext = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_types)) {
            if ($_FILES['resume']['size'] <= 5000000) { // 5MB max
                $resume_path = '../uploads/resumes/' . uniqid() . '.' . $file_ext;
                if (!move_uploaded_file($_FILES['resume']['tmp_name'], $resume_path)) {
                    $error_message = 'Error uploading resume.';
                }
            } else {
                $error_message = 'Resume size exceeds 5MB limit.';
            }
        } else {
            $error_message = 'Invalid resume format. Allowed: PDF, DOC, DOCX.';
        }
    } else {
        $error_message = 'Please upload a resume.';
    }
    
    if (empty($motivation)) {
        $error_message = 'Please provide a motivation message.';
    } elseif (!$resume_path) {
        // Error already set above
    } else {
        try {
            // Get student ID
            $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $student = $stmt->fetch();
            
            if (!$student) {
                $error_message = 'Student profile not found.';
            } else {
                // Check if already applied
                $stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND internship_id = ?");
                $stmt->execute([$student['id'], $internship_id]);
                $existing_app = $stmt->fetch();
                
                if ($existing_app) {
                    $error_message = 'You have already applied for this internship.';
                } else {
                    // Insert application
                    $stmt = $pdo->prepare("INSERT INTO applications (student_id, internship_id, motivation, resume) VALUES (?, ?, ?, ?)");
                    $result = $stmt->execute([$student['id'], $internship_id, $motivation, substr($resume_path, 3)]); // Remove '../'
                    
                    if ($result) {
                        $success_message = 'Application submitted successfully!';
                    } else {
                        $error_message = 'Error submitting application.';
                    }
                }
            }
        } catch(PDOException $e) {
            $error_message = 'Error submitting application: ' . $e->getMessage();
        }
    }
}

// Get available internships with filtering
$company_filter = isset($_GET['company']) ? $_GET['company'] : '';
$location_filter = isset($_GET['location']) ? $_GET['location'] : '';
$duration_filter = isset($_GET['duration']) ? $_GET['duration'] : '';

try {
    $sql = "SELECT i.*, c.company_name FROM internships i JOIN companies c ON i.company_id = c.id WHERE i.status = 'active' AND i.application_deadline >= CURDATE()";
    $params = [];
    
    if (!empty($company_filter)) {
        $sql .= " AND c.company_name LIKE ?";
        $params[] = "%$company_filter%";
    }
    
    if (!empty($location_filter)) {
        $sql .= " AND i.location LIKE ?";
        $params[] = "%$location_filter%";
    }
    
    if (!empty($duration_filter)) {
        $sql .= " AND i.duration = ?";
        $params[] = $duration_filter;
    }
    
    $sql .= " ORDER BY i.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $internships = $stmt->fetchAll();
    
    // Get unique companies and locations for filter options
    $stmt = $pdo->query("SELECT DISTINCT company_name FROM companies ORDER BY company_name");
    $companies = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $stmt = $pdo->query("SELECT DISTINCT location FROM internships WHERE location IS NOT NULL ORDER BY location");
    $locations = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $stmt = $pdo->query("SELECT DISTINCT duration FROM internships WHERE duration IS NOT NULL ORDER BY duration");
    $durations = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $error_message = "Error fetching internships: " . $e->getMessage();
    $internships = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Available Internships</h1>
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

                    <!-- Filter Form -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" action="">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="company" class="form-label">Company</label>
                                            <select class="form-control" id="company" name="company">
                                                <option value="">All Companies</option>
                                                <?php foreach ($companies as $company): ?>
                                                    <option value="<?php echo htmlspecialchars($company); ?>" <?php echo $company_filter === $company ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($company); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="location" class="form-label">Location</label>
                                            <select class="form-control" id="location" name="location">
                                                <option value="">All Locations</option>
                                                <?php foreach ($locations as $location): ?>
                                                    <option value="<?php echo htmlspecialchars($location); ?>" <?php echo $location_filter === $location ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($location); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="duration" class="form-label">Duration (weeks)</label>
                                            <select class="form-control" id="duration" name="duration">
                                                <option value="">All Durations</option>
                                                <?php foreach ($durations as $duration): ?>
                                                    <option value="<?php echo $duration; ?>" <?php echo $duration_filter == $duration ? 'selected' : ''; ?>>
                                                        <?php echo $duration; ?> weeks
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-search"></i> Filter Internships
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if (empty($internships)): ?>
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="bi bi-briefcase fs-1 text-muted"></i>
                                <h5 class="text-muted">No internships found</h5>
                                <p class="text-muted">No internships match your current filters</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($internships as $internship): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo htmlspecialchars($internship['title']); ?></h5>
                                            <p class="card-text text-muted">by <?php echo htmlspecialchars($internship['company_name']); ?></p>
                                            <p class="card-text"><?php echo htmlspecialchars(substr($internship['description'], 0, 100)) . (strlen($internship['description']) > 100 ? '...' : ''); ?></p>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($internship['location']); ?></small>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted"><i class="bi bi-clock"></i> Duration: <?php echo $internship['duration']; ?> weeks</small>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted"><i class="bi bi-calendar"></i> 
                                                    <?php echo date('M j, Y', strtotime($internship['start_date'])); ?> - 
                                                    <?php echo date('M j, Y', strtotime($internship['end_date'])); ?>
                                                </small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <small class="text-muted"><i class="bi bi-hourglass"></i> 
                                                    Deadline: <?php echo date('M j, Y', strtotime($internship['application_deadline'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="card-footer">
                                            <div class="btn-group w-100" role="group">
                                                <a href="view_internship.php?id=<?php echo $internship['id']; ?>" class="btn btn-outline-primary">
                                                    <i class="bi bi-eye"></i> View Details
                                                </a>
                                                <?php if ($internship['application_deadline'] >= date('Y-m-d')): ?>
                                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#applyModal<?php echo $internship['id']; ?>">
                                                    <i class="bi bi-send"></i> Apply
                                                </button>
                                                <?php else: ?>
                                                <button class="btn btn-secondary" disabled>
                                                    <i class="bi bi-send"></i> Closed
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Apply Modal -->
                                <div class="modal fade" id="applyModal<?php echo $internship['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Apply for <?php echo htmlspecialchars($internship['title']); ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST" action="" enctype="multipart/form-data">
                                                <div class="modal-body">
                                                    <input type="hidden" name="apply" value="1">
                                                    <input type="hidden" name="internship_id" value="<?php echo $internship['id']; ?>">
                                                    
                                                    <div class="mb-3">
                                                        <label for="motivation_<?php echo $internship['id']; ?>" class="form-label">Motivation Message *</label>
                                                        <textarea class="form-control" id="motivation_<?php echo $internship['id']; ?>" name="motivation" rows="4" required></textarea>
                                                        <div class="form-text">Explain why you're interested in this internship and what makes you a good fit.</div>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label for="resume_<?php echo $internship['id']; ?>" class="form-label">Resume *</label>
                                                        <input type="file" class="form-control" id="resume_<?php echo $internship['id']; ?>" name="resume" accept=".pdf,.doc,.docx" required>
                                                        <div class="form-text">Upload your resume (PDF, DOC, DOCX - max 5MB)</div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    <button type="submit" class="btn btn-primary">Submit Application</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

<?php include '../includes/footer.php'; ?>