<?php
session_start();
require_once '../includes/db.php';

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    switch ($role) {
        case 'admin':
            header('Location: ../admin/dashboard.php');
            exit();
        case 'student':
            header('Location: ../student/dashboard.php');
            exit();
        case 'company':
            header('Location: ../company/dashboard.php');
            exit();
    }
}

$error_message = '';
$success_message = '';

// Create uploads directory if it doesn't exist
$upload_dir = __DIR__ . '/../uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        // Company registration
        $company_name = trim($_POST['company_name'] ?? '');
        $industry = trim($_POST['industry'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $years_active = $_POST['years_active'] ?? '';
        $job_role = trim($_POST['job_role'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate input
        if (empty($company_name) || empty($industry) || empty($phone) || empty($email) || empty($password) || empty($confirm_password)) {
            $error_message = 'Please fill in all required fields.';
        } elseif ($password !== $confirm_password) {
            $error_message = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $error_message = 'Password must be at least 6 characters long.';
        } else {
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_message = 'Please enter a valid email address.';
            } else {
                // Check if email already exists
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $error_message = 'Email already exists.';
                } else {
                    // Handle verification document upload
                    $verification_doc = null;
                    if (isset($_FILES['verification_doc']) && $_FILES['verification_doc']['error'] == 0) {
                        $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
                        $file_extension = strtolower(pathinfo($_FILES['verification_doc']['name'], PATHINFO_EXTENSION));
                        
                        if (in_array($file_extension, $allowed_extensions)) {
                            $new_filename = 'verification_' . time() . '_' . uniqid() . '.' . $file_extension;
                            $doc_upload_dir = __DIR__ . '/../uploads/documents/';
                            if (!file_exists($doc_upload_dir)) {
                                mkdir($doc_upload_dir, 0755, true);
                            }
                            $target_path = $doc_upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['verification_doc']['tmp_name'], $target_path)) {
                                $verification_doc = $new_filename;
                            } else {
                                $error_message = 'Error uploading verification document.';
                            }
                        } else {
                            $error_message = 'Invalid document format. Please upload PDF, DOC, or image files.';
                        }
                    }
                    
                    if (empty($error_message)) {
                        // Hash the password
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        
                        // Start transaction
                        $conn->begin_transaction();
                        
                        try {
                            // Insert user
                            $stmt = $conn->prepare("INSERT INTO users (email, password, role, is_approved) VALUES (?, ?, 'company', 0)");
                            $stmt->bind_param("ss", $email, $hashed_password);
                            $stmt->execute();
                            $user_id = $conn->insert_id;
                            
                            // Insert company profile
                            $stmt = $conn->prepare("INSERT INTO companies (user_id, company_name, industry, location, years_active, description, document, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
                            $stmt->bind_param("isssiss", $user_id, $company_name, $industry, $location, $years_active, $job_role, $verification_doc);
                            $stmt->execute();
                            
                            // Commit transaction
                            $conn->commit();
                            
                            $success_message = 'Registration successful! Redirecting to login...';
                            // Auto redirect after success message
                            echo '<script>
                                setTimeout(function(){
                                    window.location.href = "login.php";
                                }, 2000);
                            </script>';
                        } catch (Exception $e) {
                            // Rollback transaction
                            $conn->rollback();
                            $error_message = 'Registration failed. Please try again.';
                        }
                    }
                }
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
    <title>Company Registration - Internship Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, var(--indigo-dusk) 0%, #66b3ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
            border: none;
        }
        .card-header {
            background: linear-gradient(135deg, var(--sapphire-blue) 0%, var(--primary-blue) 100%);
            color: white;
            text-align: center;
            padding: 30px 25px;
            border: none;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #ced4da;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
        }
        .input-group-text {
            border-radius: 8px 0 0 8px;
            background-color: var(--soft-blue);
            border-color: #ced4da;
        }
        .btn-primary {
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--light-blue) 100%);
            border: none;
            width: 100%;
            margin-top: 10px;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--light-blue) 0%, var(--primary-blue) 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .text-center a {
            color: var(--sapphire-blue);
            text-decoration: none;
            transition: color 0.3s;
        }
        .text-center a:hover {
            color: var(--primary-blue);
            text-decoration: underline;
        }
        .file-input-wrapper {
            position: relative;
            display: inline-block;
            cursor: pointer;
            margin-bottom: 0;
        }
        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .file-input-button {
            display: block;
            width: 100%;
            padding: 15px;
            background: var(--soft-blue);
            border: 2px dashed #ced4da;
            border-radius: 8px;
            text-align: center;
            transition: all 0.3s;
            color: var(--medium-gray);
        }
        .file-input-button:hover {
            background: var(--primary-blue);
            border-color: var(--primary-blue);
            color: white;
        }
        .file-name {
            margin-top: 8px;
            font-size: 0.875em;
            color: var(--medium-gray);
            font-style: italic;
        }
        .form-label {
            font-weight: 500;
            color: var(--dark-gray);
            margin-bottom: 8px;
        }
        .alert {
            border-radius: 8px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .alert-success {
            background-color: #d4edda;
            color: var(--success-text);
            border-left: 4px solid var(--success);
        }
        .alert-danger {
            background-color: #f8d7da;
            color: var(--error-state);
            border-left: 4px solid var(--danger);
        }
        .card {
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-10 col-lg-8">
                <div class="register-card">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-building"></i> Company Registration</h3>
                        <small>Register your company to offer internships</small>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            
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
                            
                            <div class="mb-3">
                                <label for="company_name" class="form-label">Company Name *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-building"></i></span>
                                    <input type="text" class="form-control" id="company_name" name="company_name" placeholder="Enter company name" value="<?php echo htmlspecialchars($_POST['company_name'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="industry" class="form-label">Industry *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
                                    <input type="text" class="form-control" id="industry" name="industry" placeholder="Enter company industry" value="<?php echo htmlspecialchars($_POST['industry'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="location" class="form-label">Location</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                    <input type="text" class="form-control" id="location" name="location" placeholder="Enter company location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="years_active" class="form-label">Years in Operation</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                                    <input type="number" class="form-control" id="years_active" name="years_active" min="1" placeholder="Enter years in operation" value="<?php echo htmlspecialchars($_POST['years_active'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="job_role" class="form-label">Job Role / Contact Person</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                    <input type="text" class="form-control" id="job_role" name="job_role" placeholder="Enter job role or contact person" value="<?php echo htmlspecialchars($_POST['job_role'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="verification_doc" class="form-label">Verification Document</label>
                                <div class="file-input-wrapper">
                                    <label class="file-input-button">
                                        <i class="bi bi-upload"></i> Choose Verification Document
                                        <input type="file" id="verification_doc" name="verification_doc" accept=".pdf,.doc,.docx">
                                    </label>
                                </div>
                                <div id="verification_doc_name" class="file-name"></div>
                                <div class="form-text">Upload a PDF or DOC file as verification</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" class="form-control" id="phone" name="phone" placeholder="Enter phone number" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Company Email *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" placeholder="Enter company email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Create a password" required>
                                </div>
                                <div class="form-text">Password must be at least 6 characters long.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                                </div>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-building"></i> Register Company
                                </button>
                            </div>
                            
                            <div class="text-center">
                                <p>Already have an account? <a href="login.php">Sign in here</a></p>
                                <p><a href="student_register.php">Register as Student?</a></p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show selected file names
        document.getElementById('verification_doc').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : '';
            document.getElementById('verification_doc_name').textContent = fileName || 'No file chosen';
        });
        
        // Initialize form on page load
        document.addEventListener('DOMContentLoaded', function() {
            // If there's a success message, start the redirect timer
            <?php if ($success_message): ?>
                setTimeout(function() {
                    window.location.href = 'login.php';
                }, 2000);
            <?php endif; ?>
        });
    </script>
</body>
</html>