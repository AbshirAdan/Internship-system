<?php
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin') {
        header('Location: ../admin/dashboard.php');
    } elseif ($role === 'student') {
        header('Location: ../student/dashboard.php');
    } elseif ($role === 'company') {
        header('Location: ../company/dashboard.php');
    }
    exit();
}

require_once '../includes/db.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = $_POST['role'];
    
    if ($role === 'student') {
        // Student registration
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);
        $birth_year = (int)$_POST['birth_year'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate inputs
        if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($confirm_password)) {
            $error_message = 'Please fill in all required fields.';
        } elseif ($password !== $confirm_password) {
            $error_message = 'Passwords do not match.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Invalid email format.';
        } else {
            try {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $existing_user = $stmt->fetch();
                
                if ($existing_user) {
                    $error_message = 'Email already exists.';
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Insert user
                    $stmt = $pdo->prepare("INSERT INTO users (email, password, role, is_approved) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$email, $hashed_password, 'student', true]);
                    $user_id = $pdo->lastInsertId();
                    
                    // Handle profile image upload
                    $profile_image = null;
                    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                        $file_ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
                        
                        if (in_array($file_ext, $allowed_types)) {
                            if ($_FILES['profile_image']['size'] <= 2000000) { // 2MB max
                                $new_filename = 'profile_' . $user_id . '_' . uniqid() . '.' . $file_ext;
                                $upload_path = '../uploads/profile_images/' . $new_filename;
                                
                                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                                    $profile_image = $new_filename;
                                }
                            }
                        }
                    }
                    
                    // Insert student
                    $stmt = $pdo->prepare("INSERT INTO students (user_id, first_name, last_name, address, birth_year, profile_image) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$user_id, $first_name, $last_name, $address, $birth_year, $profile_image]);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    $success_message = 'Registration successful! You can now login.';
                    
                    // Redirect to login page after a short delay
                    echo '<script>setTimeout(function(){ window.location.href = "login.php"; }, 2000);</script>';
                }
            } catch(PDOException $e) {
                $pdo->rollback();
                $error_message = 'Registration failed. Please try again.';
            }
        }
    } elseif ($role === 'company') {
        // Company registration
        $company_name = trim($_POST['company_name']);
        $industry = trim($_POST['industry']);
        $location = trim($_POST['location']);
        $years_active = (int)$_POST['years_active'];
        $description = trim($_POST['description']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Handle file upload
        $document_path = null;
        if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
            $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            $file_ext = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_ext, $allowed_types)) {
                if ($_FILES['document']['size'] <= 5000000) { // 5MB max
                    $document_path = '../uploads/documents/' . uniqid() . '.' . $file_ext;
                    if (!move_uploaded_file($_FILES['document']['tmp_name'], $document_path)) {
                        $error_message = 'Error uploading document.';
                    }
                } else {
                    $error_message = 'Document size exceeds 5MB limit.';
                }
            } else {
                $error_message = 'Invalid document format. Allowed: PDF, DOC, DOCX, JPG, PNG.';
            }
        } else {
            $error_message = 'Please upload a verification document.';
        }
        
        // Validate inputs
        if (empty($company_name) || empty($email) || empty($password) || empty($confirm_password)) {
            $error_message = 'Please fill in all required fields.';
        } elseif ($password !== $confirm_password) {
            $error_message = 'Passwords do not match.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Invalid email format.';
        } elseif (!$document_path) {
            // Error already set above
        } else {
            try {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $existing_user = $stmt->fetch();
                
                if ($existing_user) {
                    $error_message = 'Email already exists.';
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Insert user (not approved yet)
                    $stmt = $pdo->prepare("INSERT INTO users (email, password, role, is_approved) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$email, $hashed_password, 'company', false]);
                    $user_id = $pdo->lastInsertId();
                    
                    // Insert company
                    $stmt = $pdo->prepare("INSERT INTO companies (user_id, company_name, industry, location, years_active, description, document) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$user_id, $company_name, $industry, $location, $years_active, $description, substr($document_path, 3)]); // Remove '../'
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    $success_message = 'Registration successful! Your account is pending approval.';
                    
                    // Redirect to login page after a short delay
                    echo '<script>setTimeout(function(){ window.location.href = "login.php"; }, 2000);</script>';
                }
            } catch(PDOException $e) {
                $pdo->rollback();
                $error_message = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-8 col-lg-7">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h3 class="mb-0"><i class="bi bi-person-plus"></i> Register</h3>
                        <p class="mb-0">Internship Management System</p>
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
                        
                        <ul class="nav nav-tabs" id="roleTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="student-tab" data-bs-toggle="tab" data-bs-target="#student" type="button" role="tab">Register as Student</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="company-tab" data-bs-toggle="tab" data-bs-target="#company" type="button" role="tab">Register as Company</button>
                            </li>
                        </ul>
                        
                        <div class="tab-content" id="roleTabContent">
                            <!-- Student Registration Form -->
                            <div class="tab-pane fade show active" id="student" role="tabpanel">
                                <form method="POST" action="">
                                    <input type="hidden" name="role" value="student">
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="first_name" class="form-label">First Name *</label>
                                                <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="last_name" class="form-label">Last Name *</label>
                                                <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="2"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="birth_year" class="form-label">Birth Year</label>
                                                <input type="number" class="form-control" id="birth_year" name="birth_year" min="1900" max="<?php echo date('Y'); ?>" value="<?php echo isset($_POST['birth_year']) ? htmlspecialchars($_POST['birth_year']) : ''; ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="password" class="form-label">Password *</label>
                                                <input type="password" class="form-control" id="password" name="password" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="profile_image" class="form-label">Profile Image (Optional)</label>
                                        <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                                        <div class="form-text">JPG, JPEG, PNG, GIF (Max 2MB)</div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-person-plus"></i> Register as Student
                                        </button>
                                    </div>
                                </form>
                            </div>
                            
                            <!-- Company Registration Form -->
                            <div class="tab-pane fade" id="company" role="tabpanel">
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <input type="hidden" name="role" value="company">
                                    
                                    <div class="mb-3">
                                        <label for="company_name" class="form-label">Company Name *</label>
                                        <input type="text" class="form-control" id="company_name" name="company_name" value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="industry" class="form-label">Industry</label>
                                                <input type="text" class="form-control" id="industry" name="industry" value="<?php echo isset($_POST['industry']) ? htmlspecialchars($_POST['industry']) : ''; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="location" class="form-label">Location</label>
                                                <input type="text" class="form-control" id="location" name="location" value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="years_active" class="form-label">Years in Business</label>
                                                <input type="number" class="form-control" id="years_active" name="years_active" min="1" value="<?php echo isset($_POST['years_active']) ? htmlspecialchars($_POST['years_active']) : ''; ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Company Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="company_email" class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" id="company_email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="document" class="form-label">Verification Document *</label>
                                        <input type="file" class="form-control" id="document" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                                        <div class="form-text">Upload company verification document (PDF, DOC, JPG, PNG - max 5MB)</div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="company_password" class="form-label">Password *</label>
                                                <input type="password" class="form-control" id="company_password" name="password" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="company_confirm_password" class="form-label">Confirm Password *</label>
                                                <input type="password" class="form-control" id="company_confirm_password" name="confirm_password" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-building"></i> Register as Company
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <div class="text-center mt-3">
                            <p>Already have an account? <a href="login.php">Login here</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>