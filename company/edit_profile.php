<?php
require_once '../includes/auth_check.php';

// Only company can access this page
if ($role !== 'company') {
    header('Location: ../auth/login.php');
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $company_name = trim($_POST['company_name']);
    $industry = trim($_POST['industry']);
    $location = trim($_POST['location']);
    $years_active = (int)$_POST['years_active'];
    $phone = trim($_POST['phone']);
    $description = trim($_POST['description']);
    
    // Handle document upload
    $document = $user_info['document']; // Keep existing document if no new upload
    
    if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['document']['tmp_name'];
        $file_name = $_FILES['document']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'])) {
            $new_filename = uniqid() . '.' . $file_ext;
            $upload_path = '../uploads/documents/' . $new_filename;
            if (move_uploaded_file($file_tmp, $upload_path)) {
                $document = $new_filename; // Store only filename
            } else {
                $error_message = 'Error uploading document.';
            }
        } else {
            $error_message = 'Invalid file type. Only PDF, DOC/DOCX, and image files are allowed.';
        }
    }
    
    if (empty($company_name)) {
        $error_message = 'Company name is required.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE companies SET company_name = ?, industry = ?, location = ?, years_active = ?, description = ?, document = ? WHERE user_id = ?");
            $result = $stmt->execute([$company_name, $industry, $location, $years_active, $description, $document, $user_id]);
            
            if ($result) {
                $success_message = 'Company profile updated successfully!';
                
                // Update user info for the current page
                $stmt = $pdo->prepare("SELECT c.*, u.email FROM companies c JOIN users u ON c.user_id = u.id WHERE c.user_id = ?");
                $stmt->execute([$user_id]);
                $user_info = $stmt->fetch();
            } else {
                $error_message = 'Error updating profile.';
            }
        } catch(PDOException $e) {
            $error_message = 'Error updating profile: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Company Profile - Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Edit Company Profile</h1>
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
                    <div class="col-xl-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Company Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="company_name" class="form-label">Company Name *</label>
                                        <input type="text" class="form-control" id="company_name" name="company_name" value="<?php echo htmlspecialchars($user_info['company_name']); ?>" required>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="industry" class="form-label">Industry</label>
                                                <input type="text" class="form-control" id="industry" name="industry" value="<?php echo htmlspecialchars($user_info['industry'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="location" class="form-label">Location</label>
                                                <input type="text" class="form-control" id="location" name="location" value="<?php echo htmlspecialchars($user_info['location'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="years_active" class="form-label">Years of Operation</label>
                                                <input type="number" class="form-control" id="years_active" name="years_active" min="0" value="<?php echo htmlspecialchars($user_info['years_active'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Phone Number</label>
                                                <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user_info['phone'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Company Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($user_info['description'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="document" class="form-label">Verification Document</label>
                                        <input type="file" class="form-control" id="document" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                        <div class="form-text">Upload business license, certificate, or other verification document (PDF, DOC/DOCX, or Images)</div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Update Profile
                                        </button>
                                    </div>
                                </form>
                                
                                <div class="mt-3">
                                    <a href="profile.php" class="btn btn-secondary">
                                        <i class="bi bi-arrow-left"></i> Back to Profile
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Current Document</h5>
                            </div>
                            <div class="card-body text-center">
                                <?php if (!empty($user_info['document'])): ?>
                                    <div class="mb-3">
                                        <?php 
                                        $doc_path = $user_info['document'];
                                        $file_ext = strtolower(pathinfo($doc_path, PATHINFO_EXTENSION));
                                        $icon = in_array($file_ext, ['doc', 'docx']) ? 'bi-file-earmark-word text-primary' : 'bi-file-earmark-pdf text-danger';
                                        
                                        // Handle legacy path storage if needed
                                        $doc_url = (strpos($doc_path, '../') === 0) ? $doc_path : '../uploads/documents/' . $doc_path;
                                        ?>
                                        <i class="bi <?php echo $icon; ?> display-4"></i>
                                        <p class="mt-2">Current Document (<?php echo strtoupper($file_ext); ?>)</p>
                                    </div>
                                    <a href="<?php echo htmlspecialchars($doc_url); ?>" target="_blank" class="btn btn-sm btn-outline-primary shadow-sm">
                                        <i class="bi bi-eye"></i> View / Download
                                    </a>
                                <?php else: ?>
                                    <div class="mb-3">
                                        <i class="bi bi-file-earmark-text display-4 text-muted"></i>
                                        <p class="mt-2">No Document Uploaded</p>
                                    </div>
                                <?php endif; ?>
                                <p class="text-muted">Verification document</p>
                            </div>
                        </div>
                        
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Company Status</h5>
                            </div>
                            <div class="card-body text-center">
                                <span class="badge <?php echo $user_info['status'] === 'approved' ? 'bg-success' : ($user_info['status'] === 'pending' ? 'bg-warning' : 'bg-danger'); ?> fs-5">
                                    <?php echo ucfirst($user_info['status']); ?>
                                </span>
                                <p class="mt-2">Your account status</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>