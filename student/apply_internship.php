<?php
require_once '../includes/auth_check.php';

// Only student can access this page
if ($role !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

$internship_id = $_GET['id'] ?? 0;

if (!$internship_id) {
    header('Location: internships.php');
    exit();
}

// Get student details
$stmt = $conn->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get internship details
$stmt = $conn->prepare("
    SELECT i.*, c.company_name
    FROM internships i
    JOIN companies c ON i.company_id = c.id
    WHERE i.id = ?
");
$stmt->bind_param("i", $internship_id);
$stmt->execute();
$internship = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$internship) {
    header('Location: internships.php');
    exit();
}

// Check if already applied
$stmt = $conn->prepare("SELECT id FROM applications WHERE student_id = ? AND internship_id = ?");
$stmt->bind_param("ii", $student['id'], $internship_id);
$stmt->execute();
$applied = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($applied) {
    $_SESSION['error_message'] = 'You already applied for this internship';
    header('Location: internships.php');
    exit();
}

// Initialize variables to use session messages
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cover_letter = trim($_POST['cover_letter'] ?? '');
    
    // Handle resume upload
    $resume = null;
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $file_type = $_FILES['resume']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_extension = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
            $new_filename = 'resume_' . time() . '_' . uniqid() . '.' . $file_extension;
            $target_path = __DIR__ . '/../uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $target_path)) {
                $resume = $new_filename;
            } else {
                $_SESSION['error_message'] = 'Error uploading resume.';
                header("Location: internships.php");
                exit();
            }
        } else {
            $_SESSION['error_message'] = 'Invalid file format. Please upload PDF or DOC files.';
            header("Location: internships.php");
            exit();
        }
    }
    
    if (empty($error_message)) {
        // Insert application
        $stmt = $conn->prepare("INSERT INTO applications (student_id, internship_id, cover_letter, resume, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->bind_param("iiss", $student['id'], $internship_id, $cover_letter, $resume);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'Your internship application has been submitted successfully';
            
            // Create notification for the student
            require_once '../includes/notifications.php';
            addNotification(
                $user_id,
                'Application Submitted',
                'Your application for ' . $internship['title'] . ' at ' . $internship['company_name'] . ' has been submitted successfully.',
                'success',
                'application',
                $conn->insert_id
            );
            
            // Create notification for admin
            $admin_stmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
            if ($admin_stmt) {
                $admin_stmt->execute();
                $admin_result = $admin_stmt->get_result();
                if ($admin_row = $admin_result->fetch_assoc()) {
                    addNotification(
                        $admin_row['id'],
                        'New Application Received',
                        'A new application has been received from ' . $student['first_name'] . ' ' . $student['last_name'] . ' for ' . $internship['title'],
                        'info',
                        'application',
                        $conn->insert_id
                    );
                }
                $admin_stmt->close();
            }
            
            // Redirect to prevent resubmission on refresh
            header("Location: internships.php");
            exit();
        } else {
            $_SESSION['error_message'] = 'Error submitting application. Please try again.';
            header("Location: internships.php");
            exit();
        }
        $stmt->close();
    }
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Top Navigation -->
    <nav class="top-navbar navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <a class="navbar-brand" href="#"><i class="bi bi-journal-plus"></i> Apply for Internship</a>
            
            <div class="ms-auto">
                <!-- Notifications Dropdown -->
                <div class="dropdown me-3">
                    <a class="position-relative text-decoration-none dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell fs-5"></i>
                        <?php if ($unread_notifications_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unread_notifications_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" style="min-width: 350px;">
                        <li><h6 class="dropdown-header">Notifications</h6></li>
                        <?php 
                        $notifications = getUserNotifications($user_id, 5);
                        if (empty($notifications)): 
                        ?>
                            <li><a class="dropdown-item text-muted" href="#">No notifications</a></li>
                        <?php else: 
                            foreach ($notifications as $notification):
                        ?>
                            <li>
                                <a class="dropdown-item <?php echo !$notification['is_read'] ? 'fw-bold' : ''; ?>" href="#" onclick="markNotificationAsRead(<?php echo $notification['id']; ?>); window.location.href='<?php echo getNotificationLink($notification); ?>'; return false;">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                        <small><?php echo time_elapsed_string($notification['created_at']); ?></small>
                                    </div>
                                    <p class="mb-1"><?php echo htmlspecialchars(substr($notification['message'], 0, 60)); ?><?php echo strlen($notification['message']) > 60 ? '...' : ''; ?></p>
                                    <small class="text-muted">Type: <?php echo ucfirst($notification['type']); ?></small>
                                </a>
                            </li>
                        <?php endforeach; endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../notifications.php"><i class="bi bi-envelope"></i> View All Notifications</a></li>
                        <li><a class="dropdown-item" href="#" onclick="markAllNotificationsAsRead(<?php echo $user_id; ?>); location.reload(); return false;"><i class="bi bi-check-all"></i> Mark All as Read</a></li>
                    </ul>
                </div>
                
                <div class="dropdown">
                    <a class="user-profile dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-2"></i>
                        <span class="user-name"><?php echo htmlspecialchars($user_info['first_name'] . ' ' . $user_info['last_name']); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="../auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="row">
        <!-- Sidebar -->
        <?php require_once '../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="col-md-10 col-lg-10 col-xl-10 main-content">
            <div class="row">
                <div class="col-md-8 mx-auto">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="bi bi-journal-plus"></i> Apply for Internship</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($success_message): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle-fill"></i> <strong>Congratulations!</strong> <?php echo htmlspecialchars($success_message); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    <div class="mt-3">
                                        <a href="internships.php" class="btn btn-primary me-2"><i class="bi bi-arrow-left"></i> Back to Internships</a>
                                        <a href="dashboard.php" class="btn btn-outline-primary"><i class="bi bi-house-door"></i> Go to Dashboard</a>
                                    </div>
                                </div>
                                <?php unset($_SESSION['success_message']); ?>
                            <?php else: ?>
                                <?php if ($error_message): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>
                                    <?php unset($_SESSION['error_message']); ?>
                                <?php endif; ?>
                                
                                <div class="mb-4">
                                    <h5><?php echo htmlspecialchars($internship['title']); ?></h5>
                                    <p class="text-muted"><?php echo htmlspecialchars($internship['company_name']); ?></p>
                                    <p><?php echo htmlspecialchars($internship['description']); ?></p>
                                </div>
                                
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="cover_letter" class="form-label">Cover Letter</label>
                                        <textarea class="form-control" id="cover_letter" name="cover_letter" rows="5" placeholder="Write your cover letter here..."></textarea>
                                        <div class="form-text">Explain why you're interested in this internship and what makes you a good fit.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="resume" class="form-label">Resume</label>
                                        <input type="file" class="form-control" id="resume" name="resume" accept=".pdf,.doc,.docx">
                                        <div class="form-text">Upload your resume (PDF or DOC format)</div>
                                    </div>
                                    
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="internships.php" class="btn btn-secondary me-md-2">
                                            <i class="bi bi-arrow-left"></i> Back to Internships
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-send"></i> Submit Application
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>