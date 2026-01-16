<?php
require_once '../includes/auth_check.php';

// Only company can access this page
if ($role !== 'company') {
    header('Location: ../auth/login.php');
    exit();
}

// Get company details
$stmt = $conn->prepare("SELECT * FROM companies WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$company = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Only approved companies can access this page
if (!$company['is_approved']) {
    header('Location: ../auth/logout.php');
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $requirements = trim($_POST['requirements']);
    $duration = $_POST['duration'];
    $location = trim($_POST['location']);
    $stipend = $_POST['stipend'];
    $application_deadline = $_POST['application_deadline'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Validate input
    if (empty($title) || empty($description) || empty($duration) || empty($application_deadline) || empty($start_date) || empty($end_date)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (strtotime($application_deadline) < time()) {
        $error_message = 'Application deadline must be in the future.';
    } elseif (strtotime($start_date) <= time()) {
        $error_message = 'Start date must be in the future.';
    } elseif (strtotime($end_date) <= strtotime($start_date)) {
        $error_message = 'End date must be after start date.';
    } else {
        $stmt = $conn->prepare("INSERT INTO internships (company_id, title, description, requirements, duration, location, stipend, application_deadline, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssiissss", $company['id'], $title, $description, $requirements, $duration, $location, $stipend, $application_deadline, $start_date, $end_date);
        
        if ($stmt->execute()) {
            $success_message = 'Internship posted successfully!';
        } else {
            $error_message = 'Failed to post internship. Please try again.';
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
            <a class="navbar-brand" href="#"><i class="bi bi-journal-text"></i> Post Internship</a>
            
            <div class="ms-auto">
                <div class="dropdown">
                    <a class="user-profile dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-2"></i>
                        <span class="user-name"><?php echo htmlspecialchars($user_info['company_name']); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="../auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-journal-text"></i> Post New Internship</h5>
                        <div class="card-actions">
                            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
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

                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Internship Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" placeholder="Enter internship title" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="location" class="form-label">Location</label>
                                        <input type="text" class="form-control" id="location" name="location" placeholder="Enter location">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="duration" class="form-label">Duration (weeks) *</label>
                                        <input type="number" class="form-control" id="duration" name="duration" placeholder="Enter duration in weeks" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="stipend" class="form-label">Stipend ($)</label>
                                        <input type="number" class="form-control" id="stipend" name="stipend" placeholder="Enter stipend amount" step="0.01">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="application_deadline" class="form-label">Application Deadline *</label>
                                        <input type="date" class="form-control" id="application_deadline" name="application_deadline" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="start_date" class="form-label">Start Date *</label>
                                        <input type="date" class="form-control" id="start_date" name="start_date" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="end_date" class="form-label">End Date *</label>
                                        <input type="date" class="form-control" id="end_date" name="end_date" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="4" placeholder="Enter internship description" required></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="requirements" class="form-label">Requirements</label>
                                <textarea class="form-control" id="requirements" name="requirements" rows="3" placeholder="Enter requirements for the internship"></textarea>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-send"></i> Post Internship
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/sidebar.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    
    sidebarToggle.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('expanded');
    });
});
</script>
</body>
</html>