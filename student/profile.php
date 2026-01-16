<?php
require_once '../includes/auth_check.php';
requireRole('student');

// Get student information
$stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_info = $stmt->fetch();

// If no student info found, create a default entry
if (!$user_info) {
    // Create a default student entry if it doesn't exist
    try {
        $stmt = $pdo->prepare("INSERT INTO students (user_id, first_name, last_name) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], 'New', 'Student']);
        
        // Re-fetch the student info
        $stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_info = $stmt->fetch();
    } catch (PDOException $e) {
        // Handle error appropriately
        error_log("Error creating default student profile: " . $e->getMessage());
    }
}

$error_message = '';
$success_message = '';

// Handle Only Image Upload
if (isset($_POST['upload_image'])) {
    $profile_image = $user_info['profile_image'] ?? null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $file_ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_types)) {
            if ($_FILES['profile_image']['size'] <= 2000000) { // 2MB max
                $new_filename = 'profile_' . ($user_info['id'] ?? $_SESSION['user_id']) . '_' . uniqid() . '.' . $file_ext;
                $upload_path = '../uploads/profile_images/' . $new_filename;
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                    // Delete old image if exists
                    if ($user_info['profile_image'] && file_exists('../uploads/profile_images/' . $user_info['profile_image'])) {
                        unlink('../uploads/profile_images/' . $user_info['profile_image']);
                    }
                    $profile_image = $new_filename;

                    try {
                         // Update student profile image only
                        $stmt = $pdo->prepare("UPDATE students SET profile_image = ? WHERE user_id = ?");
                        $result = $stmt->execute([$profile_image, $_SESSION['user_id']]);
                        
                        if ($result) {
                            $success_message = 'Profile image updated successfully!';
                            // Refresh user info
                            $stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $user_info = $stmt->fetch();
                        } else {
                            $error_message = 'Error updating profile image in database.';
                        }
                    } catch(PDOException $e) {
                         $error_message = 'Error updating database: ' . $e->getMessage();
                    }

                } else {
                    $error_message = 'Error moving uploaded file.';
                }
            } else {
                $error_message = 'Profile image size exceeds 2MB limit.';
            }
        } else {
            $error_message = 'Invalid image format. Allowed: JPG, JPEG, PNG, GIF.';
        }
    } else {
        $error_message = 'Please select a valid image file.';
    }
}

// Handle profile details update
if (isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $birth_year = (int)$_POST['birth_year'];
    
    // Note: This block no longer handles simultaneous image upload to avoid complexity with the separate forms.
    // If the right form needs to support files, it needs enctype and file input content transfer.
    
    if (empty($error_message)) {
        try {
            // Update user email
            $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            
            // Update student profile
            $stmt = $pdo->prepare("UPDATE students SET first_name = ?, last_name = ?, address = ?, birth_year = ? WHERE user_id = ?");
            $result = $stmt->execute([$first_name, $last_name, $address, $birth_year, $_SESSION['user_id']]);
            
            if ($result) {
                // Refresh user info
                $stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user_info = $stmt->fetch();
                
                $success_message = 'Profile details updated successfully!';
            } else {
                $error_message = 'Error updating profile details.';
            }
        } catch(PDOException $e) {
            $error_message = 'Error updating profile: ' . $e->getMessage();
        }
    }
}

// Check if profile image exists before displaying it and clear invalid references
$profile_image_exists = false;
if (isset($user_info['profile_image']) && !empty($user_info['profile_image'])) {
    $image_path = '../uploads/profile_images/' . $user_info['profile_image'];
    $profile_image_exists = file_exists($image_path);
    
    // If the image file doesn't exist but there's a reference in the database, clear it
    if (!$profile_image_exists) {
        try {
            $stmt = $pdo->prepare("UPDATE students SET profile_image = NULL WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            // Refresh user info
            $stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user_info = $stmt->fetch();
            
            $profile_image_exists = false;
        } catch (PDOException $e) {
            error_log("Error clearing invalid profile image reference: " . $e->getMessage());
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Student Profile</h1>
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
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title">Profile Picture</h5>
                            </div>
                            <div class="card-body text-center">
                                <?php if (isset($user_info['profile_image']) && !empty($user_info['profile_image']) && $profile_image_exists): ?>
                                    <img id="profileImagePreview" src="../uploads/profile_images/<?php echo htmlspecialchars($user_info['profile_image']); ?>?v=<?php echo time(); ?>" alt="Profile Image" class="rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                                <?php else: ?>
                                    <div id="defaultProfileIcon" class="rounded-circle bg-light d-flex align-items-center justify-content-center mb-3" style="width: 150px; height: 150px; border: 2px dashed #ccc; margin: 0 auto;">
                                        <i class="bi bi-person" style="font-size: 4rem; color: #aaa;"></i>
                                    </div>
                                    <img id="profileImagePreview" src="#" alt="Profile Image" class="rounded-circle mb-3 d-none" style="width: 150px; height: 150px; object-fit: cover;">
                                <?php endif; ?>
                                
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <input type="hidden" name="upload_image" value="1">
                                    <div class="mb-3">
                                        <label for="profile_image" class="form-label">Update Profile Image</label>
                                        <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*" onchange="previewImage(this)">
                                        <div class="form-text">JPG, JPEG, PNG, GIF (Max 2MB)</div>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bi bi-upload"></i> Upload
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title">Edit Profile</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="first_name" class="form-label">First Name *</label>
                                                <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user_info['first_name'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="last_name" class="form-label">Last Name *</label>
                                                <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user_info['last_name'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_info['email'] ?? ''); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($user_info['address'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="birth_year" class="form-label">Birth Year</label>
                                                <input type="number" class="form-control" id="birth_year" name="birth_year" min="1900" max="<?php echo date('Y'); ?>" value="<?php echo htmlspecialchars($user_info['birth_year'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <input type="hidden" name="update_profile" value="1">
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        
        reader.onload = function(e) {
            var preview = document.getElementById('profileImagePreview');
            var defaultIcon = document.getElementById('defaultProfileIcon');
            
            if (preview) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
            }
            if (defaultIcon) {
                defaultIcon.classList.add('d-none');
            }
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include '../includes/footer.php'; ?>