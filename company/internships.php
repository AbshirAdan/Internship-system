<?php
require_once '../includes/auth_check.php';
requireRole('company');

// Ensure company profile exists
if (!$user_info) {
    header('Location: profile.php');
    exit();
}

$error_message = '';
$success_message = '';

// Check for flash messages
if (isset($_SESSION['flash_success'])) {
    $success_message = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_message = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Handle create internship
if (isset($_POST['create_internship'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $requirements = trim($_POST['requirements']);
    $location = trim($_POST['location']);
    $duration = (int)$_POST['duration'];
    $positions_available = (int)$_POST['positions_available'];
    $stipend = !empty($_POST['stipend']) ? (float)$_POST['stipend'] : null;
    $status = $_POST['status'] ?? 'active';
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $deadline = $_POST['application_deadline'];
    
    if (empty($title) || empty($description) || empty($location) || empty($start_date) || empty($end_date) || empty($deadline)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (strtotime($start_date) > strtotime($end_date)) {
        $error_message = 'Start date must be before end date.';
    } elseif (strtotime($deadline) >= strtotime($start_date)) {
        $error_message = 'Application deadline must be before start date.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO internships (company_id, title, description, requirements, location, duration, positions_available, stipend, status, start_date, end_date, application_deadline) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$user_info['id'], $title, $description, $requirements, $location, $duration, $positions_available, $stipend, $status, $start_date, $end_date, $deadline]);
            
            if ($result) {
                $_SESSION['flash_success'] = 'Internship created successfully!';
                header('Location: internships.php');
                exit();
            } else {
                $error_message = 'Error creating internship.';
            }
        } catch(PDOException $e) {
            $error_message = 'Error creating internship: ' . $e->getMessage();
        }
    }
}

// Handle update internship
if (isset($_POST['update_internship'])) {
    $id = $_POST['id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $requirements = trim($_POST['requirements']);
    $location = trim($_POST['location']);
    $duration = (int)$_POST['duration'];
    $positions_available = (int)$_POST['positions_available'];
    $stipend = !empty($_POST['stipend']) ? (float)$_POST['stipend'] : null;
    $status = $_POST['status'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $deadline = $_POST['application_deadline'];
    
    if (empty($title) || empty($description) || empty($location) || empty($start_date) || empty($end_date) || empty($deadline)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (strtotime($start_date) > strtotime($end_date)) {
        $error_message = 'Start date must be before end date.';
    } elseif (strtotime($deadline) >= strtotime($start_date)) {
        $error_message = 'Application deadline must be before start date.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE internships SET title = ?, description = ?, requirements = ?, location = ?, duration = ?, positions_available = ?, stipend = ?, status = ?, start_date = ?, end_date = ?, application_deadline = ? WHERE id = ? AND company_id = ?");
            $result = $stmt->execute([$title, $description, $requirements, $location, $duration, $positions_available, $stipend, $status, $start_date, $end_date, $deadline, $id, $user_info['id']]);
            
            if ($result) {
                $_SESSION['flash_success'] = 'Internship updated successfully!';
                header('Location: internships.php');
                exit();
            } else {
                $error_message = 'Error updating internship.';
            }
        } catch(PDOException $e) {
            $error_message = 'Error updating internship: ' . $e->getMessage();
        }
    }
}

// Handle delete internship
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM internships WHERE id = ? AND company_id = ?");
        $result = $stmt->execute([$id, $user_info['id']]);
        
        if ($result) {
            $_SESSION['flash_success'] = 'Internship deleted successfully!';
            header('Location: internships.php');
            exit();
        } else {
            $_SESSION['flash_error'] = 'Error deleting internship.';
            header('Location: internships.php');
            exit();
        }
    } catch(PDOException $e) {
        $_SESSION['flash_error'] = 'Error deleting internship: ' . $e->getMessage();
        header('Location: internships.php');
        exit();
    }
}

// Get company's internships
try {
    $stmt = $pdo->prepare("SELECT * FROM internships WHERE company_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_info['id']]);
    $internships = $stmt->fetchAll();
} catch(PDOException $e) {
    if ($error_message) {
         // Keep existing error
    } else {
         $error_message = "Error fetching internships: " . $e->getMessage();
    }
    $internships = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Manage Internships</h1>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createInternshipModal">
                            <i class="bi bi-plus-circle"></i> Create New Internship
                        </button>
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
                        <?php if (empty($internships)): ?>
                            <div class="col-12">
                                <div class="card shadow-sm border-0">
                                    <div class="card-body text-center py-5">
                                        <div class="mb-3">
                                            <i class="bi bi-briefcase text-muted" style="font-size: 4rem;"></i>
                                        </div>
                                        <h4 class="text-muted">No internships found</h4>
                                        <p class="text-muted mb-4">Create your first internship opportunity to start receiving applications.</p>
                                        <button type="button" class="btn btn-primary px-4 py-2" data-bs-toggle="modal" data-bs-target="#createInternshipModal">
                                            <i class="bi bi-plus-circle me-2"></i> Create Internship
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($internships as $internship): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100 shadow-sm border-0 transition-hover">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h5 class="card-title fw-bold text-primary mb-0"><?php echo htmlspecialchars($internship['title']); ?></h5>
                                                <span class="badge rounded-pill <?php echo $internship['status'] === 'active' ? 'bg-success' : ($internship['status'] === 'filled' ? 'bg-warning text-dark' : ($internship['status'] === 'completed' ? 'bg-secondary' : 'bg-danger')); ?>">
                                                    <?php echo ucfirst($internship['status']); ?>
                                                </span>
                                            </div>
                                            
                                            <p class="card-text text-muted small mb-3"><?php echo htmlspecialchars(substr($internship['description'], 0, 100)) . (strlen($internship['description']) > 100 ? '...' : ''); ?></p>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted d-flex align-items-center"><i class="bi bi-geo-alt me-2 text-secondary"></i> <?php echo htmlspecialchars($internship['location']); ?></small>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted d-flex align-items-center"><i class="bi bi-clock me-2 text-secondary"></i> <?php echo $internship['duration']; ?> weeks</small>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted d-flex align-items-center"><i class="bi bi-currency-dollar me-2 text-secondary"></i> <?php echo $internship['stipend'] ? '$' . number_format($internship['stipend'], 2) : 'Unpaid'; ?></small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <small class="text-muted d-flex align-items-center"><i class="bi bi-calendar-event me-2 text-secondary"></i> 
                                                    <?php echo date('M j, Y', strtotime($internship['start_date'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-white border-top-0 pt-0 pb-3">
                                            <div class="d-flex justify-content-between">
                                                <button class="btn btn-sm btn-outline-primary" onclick="window.location.href='view_internship.php?id=<?php echo $internship['id']; ?>'">
                                                    <i class="bi bi-eye"></i> View
                                                </button>
                                                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editInternshipModal<?php echo $internship['id']; ?>">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </button>
                                                <a href="?delete_id=<?php echo $internship['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this internship? This action cannot be undone.')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Edit Internship Modal -->
                                <div class="modal fade" id="editInternshipModal<?php echo $internship['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Internship</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST" action="">
                                                <div class="modal-body">
                                                    <input type="hidden" name="update_internship" value="1">
                                                    <input type="hidden" name="id" value="<?php echo $internship['id']; ?>">
                                                    
                                                    <div class="mb-3">
                                                        <label for="edit_title_<?php echo $internship['id']; ?>" class="form-label">Title *</label>
                                                        <input type="text" class="form-control" id="edit_title_<?php echo $internship['id']; ?>" name="title" value="<?php echo htmlspecialchars($internship['title']); ?>" required>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label for="edit_description_<?php echo $internship['id']; ?>" class="form-label">Description *</label>
                                                        <textarea class="form-control" id="edit_description_<?php echo $internship['id']; ?>" name="description" rows="3" required><?php echo htmlspecialchars($internship['description']); ?></textarea>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label for="edit_requirements_<?php echo $internship['id']; ?>" class="form-label">Requirements</label>
                                                        <textarea class="form-control" id="edit_requirements_<?php echo $internship['id']; ?>" name="requirements" rows="2"><?php echo htmlspecialchars($internship['requirements']); ?></textarea>
                                                    </div>
                                                    
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_location_<?php echo $internship['id']; ?>" class="form-label">Location *</label>
                                                                <input type="text" class="form-control" id="edit_location_<?php echo $internship['id']; ?>" name="location" value="<?php echo htmlspecialchars($internship['location']); ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_duration_<?php echo $internship['id']; ?>" class="form-label">Duration (weeks) *</label>
                                                                <input type="number" class="form-control" id="edit_duration_<?php echo $internship['id']; ?>" name="duration" min="1" value="<?php echo $internship['duration']; ?>" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_positions_<?php echo $internship['id']; ?>" class="form-label">Positions Available</label>
                                                                <input type="number" class="form-control" id="edit_positions_<?php echo $internship['id']; ?>" name="positions_available" min="1" value="<?php echo $internship['positions_available'] ?? 1; ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_stipend_<?php echo $internship['id']; ?>" class="form-label">Stipend</label>
                                                                <input type="number" class="form-control" id="edit_stipend_<?php echo $internship['id']; ?>" name="stipend" min="0" step="0.01" value="<?php echo $internship['stipend'] ?? 0; ?>" placeholder="0.00">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label for="edit_status_<?php echo $internship['id']; ?>" class="form-label">Status</label>
                                                        <select class="form-control" id="edit_status_<?php echo $internship['id']; ?>" name="status">
                                                            <option value="active" <?php echo $internship['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                            <option value="inactive" <?php echo $internship['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                            <option value="filled" <?php echo $internship['status'] === 'filled' ? 'selected' : ''; ?>>Filled</option>
                                                            <option value="completed" <?php echo $internship['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                            <option value="cancelled" <?php echo $internship['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                        </select>
                                                    </div>
                                                    
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_start_date_<?php echo $internship['id']; ?>" class="form-label">Start Date *</label>
                                                                <input type="date" class="form-control" id="edit_start_date_<?php echo $internship['id']; ?>" name="start_date" value="<?php echo $internship['start_date']; ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_end_date_<?php echo $internship['id']; ?>" class="form-label">End Date *</label>
                                                                <input type="date" class="form-control" id="edit_end_date_<?php echo $internship['id']; ?>" name="end_date" value="<?php echo $internship['end_date']; ?>" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label for="edit_deadline_<?php echo $internship['id']; ?>" class="form-label">Application Deadline *</label>
                                                        <input type="date" class="form-control" id="edit_deadline_<?php echo $internship['id']; ?>" name="application_deadline" value="<?php echo $internship['application_deadline']; ?>" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    <button type="submit" class="btn btn-primary">Update Internship</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

    <!-- Create Internship Modal -->
    <div class="modal fade" id="createInternshipModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Internship</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="create_internship" value="1">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="requirements" class="form-label">Requirements</label>
                            <textarea class="form-control" id="requirements" name="requirements" rows="2"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="location" class="form-label">Location *</label>
                                    <input type="text" class="form-control" id="location" name="location" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="duration" class="form-label">Duration (weeks) *</label>
                                    <input type="number" class="form-control" id="duration" name="duration" min="1" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="positions" class="form-label">Positions Available</label>
                                    <input type="number" class="form-control" id="positions" name="positions_available" min="1" value="50" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="stipend" class="form-label">Stipend</label>
                                    <input type="number" class="form-control" id="stipend" name="stipend" min="0" step="0.01" placeholder="0.00">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="filled">Filled</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="start_date" class="form-label">Start Date *</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_date" class="form-label">End Date *</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="application_deadline" class="form-label">Application Deadline *</label>
                            <input type="date" class="form-control" id="application_deadline" name="application_deadline" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Create Internship</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>