<?php
require_once '../includes/auth_check.php';
requireRole('company');

// Get company information
$stmt = $pdo->prepare("SELECT c.*, u.email FROM companies c JOIN users u ON c.user_id = u.id WHERE c.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_info = $stmt->fetch();

// If no company info found, create a default entry
if (!$user_info) {
    // Create a default company entry if it doesn't exist
    try {
        $stmt = $pdo->prepare("INSERT INTO companies (user_id, company_name) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], 'New Company']);
        
        // Re-fetch the company info
        $stmt = $pdo->prepare("SELECT c.*, u.email FROM companies c JOIN users u ON c.user_id = u.id WHERE c.user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_info = $stmt->fetch();
    } catch (PDOException $e) {
        // Handle error appropriately
        error_log("Error creating default company profile: " . $e->getMessage());
    }
}

$error_message = '';
$success_message = '';

// Handle profile update
if (isset($_POST['update_profile'])) {
    $company_name = trim($_POST['company_name']);
    $industry = trim($_POST['industry']);
    $location = trim($_POST['location']);
    $years_active = (int)$_POST['years_active'];
    $description = trim($_POST['description']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
    // Handle document upload
    $document_path = $user_info['document'] ?? null;
    if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
        $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $file_ext = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_types)) {
            if ($_FILES['document']['size'] <= 5000000) { // 5MB max
                $new_filename = 'doc_' . ($user_info['id'] ?? $_SESSION['user_id']) . '_' . uniqid() . '.' . $file_ext;
                $upload_path = '../uploads/documents/' . $new_filename;
                
                if (move_uploaded_file($_FILES['document']['tmp_name'], $upload_path)) {
                    // Delete old document if exists
                    if (isset($user_info['document']) && $user_info['document'] && file_exists('../uploads/documents/' . $user_info['document'])) {
                        unlink('../uploads/documents/' . $user_info['document']);
                    }
                    $document_path = $new_filename;
                } else {
                    $error_message = 'Error uploading document.';
                }
            } else {
                $error_message = 'Document size exceeds 5MB limit.';
            }
        } else {
            $error_message = 'Invalid document format. Allowed: PDF, DOC, DOCX, JPG, PNG.';
        }
    }
    
    if (empty($error_message)) {
        try {
            // Update user email
            $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            
            // Update company profile
            $stmt = $pdo->prepare("UPDATE companies SET company_name = ?, industry = ?, location = ?, years_active = ?, phone = ?, description = ?, document = ? WHERE user_id = ?");
            $result = $stmt->execute([$company_name, $industry, $location, $years_active, $phone, $description, $document_path, $_SESSION['user_id']]);
            
            if ($result) {
                // Refresh user info
                $stmt = $pdo->prepare("SELECT c.*, u.email FROM companies c JOIN users u ON c.user_id = u.id WHERE c.user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user_info = $stmt->fetch();
                
                $success_message = 'Profile updated successfully!';
            } else {
                $error_message = 'Error updating profile.';
            }
        } catch(PDOException $e) {
            $error_message = 'Error updating profile: ' . $e->getMessage();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Company Profile</h1>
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
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 shadow-sm border-0">
                                <div class="card-header bg-white border-0 pt-4 pb-0">
                                    <h5 class="card-title text-center text-primary fw-bold">Company Information</h5>
                                </div>
                                <div class="card-body text-center">
                                    <div class="mb-4">
                                        <div class="avatar-circle mx-auto mb-3 bg-light d-flex align-items-center justify-content-center rounded-circle" style="width: 100px; height: 100px;">
                                            <i class="bi bi-building text-primary" style="font-size: 3rem;"></i>
                                        </div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($user_info['company_name'] ?? 'No Company Name'); ?></h5>
                                        <p class="text-muted small mb-0">Member since <?php echo isset($user_info['user_created_at']) ? date('M Y', strtotime($user_info['user_created_at'])) : date('M Y'); ?></p>
                                    </div>
                                    
                                    <hr class="my-4">
                                    
                                    <div class="text-start px-3">
                                        <div class="mb-3">
                                            <small class="text-muted d-block text-uppercase fw-bold mb-1">Industry</small>
                                            <span><?php echo htmlspecialchars($user_info['industry'] ?? '') ?: '<span class="text-muted fst-italic">Not specified</span>'; ?></span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <small class="text-muted d-block text-uppercase fw-bold mb-1">Location</small>
                                            <span><?php echo htmlspecialchars($user_info['location'] ?? '') ?: '<span class="text-muted fst-italic">Not specified</span>'; ?></span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <small class="text-muted d-block text-uppercase fw-bold mb-1">Years in Business</small>
                                            <span><?php echo htmlspecialchars($user_info['years_active'] ?? '') ?: '<span class="text-muted fst-italic">Not specified</span>'; ?></span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <small class="text-muted d-block text-uppercase fw-bold mb-1">Description</small>
                                            <p class="small mb-0 text-muted"><?php echo htmlspecialchars($user_info['description'] ?? '') ?: '<span class="fst-italic">No description provided</span>'; ?></p>
                                        </div>

                                        <div class="mb-3">
                                            <small class="text-muted d-block text-uppercase fw-bold mb-1">Phone</small>
                                            <span><?php echo htmlspecialchars($user_info['phone'] ?? '') ?: '<span class="text-muted fst-italic">Not specified</span>'; ?></span>
                                        </div>
                                    </div>
                                    
                                    <?php if (isset($user_info['document']) && ($user_info['document'] ?? '') !== ''): ?>
                                        <div class="mt-4">
                                            <a href="../uploads/documents/<?php echo htmlspecialchars($user_info['document']); ?>" target="_blank" class="btn btn-outline-primary w-100">
                                                <i class="bi bi-file-earmark-pdf me-2"></i> View Document
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-8 mb-4">
                            <div class="card h-100 shadow-sm border-0">
                                <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                                    <h5 class="card-title text-primary fw-bold">Edit Profile</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="" enctype="multipart/form-data">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label for="company_name" class="form-label fw-bold">Company Name *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-building"></i></span>
                                                    <input type="text" class="form-control" id="company_name" name="company_name" value="<?php echo htmlspecialchars($user_info['company_name'] ?? ''); ?>" required>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="industry" class="form-label fw-bold">Industry</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-briefcase"></i></span>
                                                    <input type="text" class="form-control" id="industry" name="industry" value="<?php echo htmlspecialchars($user_info['industry'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="location" class="form-label fw-bold">Location</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-geo-alt"></i></span>
                                                    <input type="text" class="form-control" id="location" name="location" value="<?php echo htmlspecialchars($user_info['location'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="years_active" class="form-label fw-bold">Years in Business</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-calendar"></i></span>
                                                    <input type="number" class="form-control" id="years_active" name="years_active" min="0" value="<?php echo htmlspecialchars($user_info['years_active'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="email" class="form-label fw-bold">Email Address *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_info['email'] ?? ''); ?>" required>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <label for="phone" class="form-label fw-bold">Phone Number *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-telephone"></i></span>
                                                    <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user_info['phone'] ?? ''); ?>" required>
                                                </div>
                                            </div>
                                            
                                            <div class="col-12">
                                                <label for="description" class="form-label fw-bold">Company Description</label>
                                                <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($user_info['description'] ?? ''); ?></textarea>
                                            </div>
                                            
                                            <div class="col-12">
                                                <label for="document" class="form-label fw-bold">Verification Document</label>
                                                <input type="file" class="form-control" id="document" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                                <div class="form-text text-muted small">Upload company verification document (PDF, DOC, JPG, PNG - max 5MB)</div>
                                                <?php if (isset($user_info['document']) && ($user_info['document'] ?? '') !== ''): ?>
                                                    <div class="mt-2 p-2 bg-light rounded d-inline-block">
                                                        <small class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Current document: <strong><?php echo htmlspecialchars(basename($user_info['document'])); ?></strong></small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="col-12 mt-4">
                                                <input type="hidden" name="update_profile" value="1">
                                                <button type="submit" class="btn btn-primary px-4 py-2">
                                                    <i class="bi bi-save me-2"></i> Save Changes
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>