<?php
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    switch($role) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'student':
            header('Location: student/dashboard.php');
            break;
        case 'company':
            header('Location: company/dashboard.php');
            break;
        default:
            header('Location: auth/login.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internship Placement & Tracking System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <i class="bi bi-briefcase me-2"></i>
                <span>Internship Management System</span>
            </a>
            <div class="ms-auto">
                <a href="auth/login.php" class="btn btn-outline-light me-2">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </a>
                <a href="auth/register.php" class="btn btn-light">
                    <i class="bi bi-person-plus"></i> Register
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section py-5 bg-gradient">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4 text-primary">Internship Placement & Tracking System</h1>
                    <p class="lead mb-4">Automating student internships from application to evaluation with seamless management for students, companies, and administrators.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="auth/login.php" class="btn btn-primary btn-lg px-4 py-2">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                        <a href="auth/register.php" class="btn btn-outline-primary btn-lg px-4 py-2">
                            <i class="bi bi-person-plus"></i> Get Started
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <div class="hero-illustration p-4">
                        <i class="bi bi-people display-1 text-primary"></i>
                        <p class="mt-3">Connecting Students, Companies, and Administrators</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section py-5 bg-white">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h2 class="fw-bold mb-3">How It Works</h2>
                <p class="text-muted">A complete solution for managing internships efficiently</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 text-center border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="feature-icon mb-4 mx-auto">
                                <i class="bi bi-person-badge fs-1 text-primary"></i>
                            </div>
                            <h4 class="card-title">For Students</h4>
                            <ul class="text-start list-unstyled">
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Browse available internships</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Apply for positions online</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Track application status</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> View attendance records</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Receive notifications</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 text-center border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="feature-icon mb-4 mx-auto">
                                <i class="bi bi-building fs-1 text-primary"></i>
                            </div>
                            <h4 class="card-title">For Companies</h4>
                            <ul class="text-start list-unstyled">
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Post internship opportunities</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Review student applications</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Manage accepted students</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Mark attendance</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Evaluate student performance</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 text-center border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="feature-icon mb-4 mx-auto">
                                <i class="bi bi-shield-lock fs-1 text-primary"></i>
                            </div>
                            <h4 class="card-title">For Administrators</h4>
                            <ul class="text-start list-unstyled">
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Manage all users</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Approve company registrations</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Generate reports</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Send announcements</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Track system performance</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works py-5 bg-light">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h2 class="fw-bold mb-3">Simple Process, Maximum Efficiency</h2>
                <p class="text-muted">A streamlined workflow for all stakeholders</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-3">
                    <div class="text-center p-3">
                        <div class="step-number rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">
                            <span class="fw-bold">1</span>
                        </div>
                        <h5>Register</h5>
                        <p class="text-muted small">Create your account as a student, company, or admin</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="text-center p-3">
                        <div class="step-number rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">
                            <span class="fw-bold">2</span>
                        </div>
                        <h5>Login</h5>
                        <p class="text-muted small">Access your personalized dashboard</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="text-center p-3">
                        <div class="step-number rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">
                            <span class="fw-bold">3</span>
                        </div>
                        <h5>Apply / Post / Manage</h5>
                        <p class="text-muted small">Students apply, companies post, admins manage</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="text-center p-3">
                        <div class="step-number rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">
                            <span class="fw-bold">4</span>
                        </div>
                        <h5>Track & Evaluate</h5>
                        <p class="text-muted small">Monitor progress and performance</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Internship Management System</h5>
                    <p class="text-light-50">Connecting students with industry opportunities</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; 2026 Internship Management System. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>