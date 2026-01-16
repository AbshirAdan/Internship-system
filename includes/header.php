<?php
if (!isset($_SESSION)) {
    session_start();
}

// Include database connection if not already included
if (!isset($pdo)) {
    require_once 'db.php';
}

// Ensure $role and $user_info are defined
if (!isset($role)) {
    $role = $_SESSION['role'] ?? null;
}
if (!isset($user_info)) {
    $user_info = [];
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        if ($role === 'student') {
            $stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
            $stmt->execute([$user_id]);
            $user_info = $stmt->fetch();
        } elseif ($role === 'company') {
            $stmt = $pdo->prepare("SELECT c.*, u.email FROM companies c JOIN users u ON c.user_id = u.id WHERE c.user_id = ?");
            $stmt->execute([$user_id]);
            $user_info = $stmt->fetch();
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_info = $stmt->fetch();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container-fluid">
            <!-- Mobile sidebar toggle button -->
            <button class="btn btn-primary d-lg-none me-2" type="button" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            
            <a class="navbar-brand d-flex align-items-center" href="#">
                <i class="bi bi-briefcase me-2"></i>
                <span class="d-none d-sm-inline">Internship Management System</span>
                <span class="d-sm-none">IMS</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Notification dropdown -->
                        <?php if ($role === 'student'): ?>
                        <li class="nav-item dropdown me-3">
                            <a class="nav-link dropdown-toggle d-flex align-items-center position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-bell"></i>
                                <?php
                                $unread_count = 0;
                                if (isset($user_info['id'])) {
                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                                    $stmt->execute([$user_info['id']]);
                                    $unread_count = $stmt->fetchColumn();
                                }
                                if ($unread_count > 0): ?>
                                    <span class="badge bg-danger rounded-pill position-absolute top-0 start-100 translate-middle"><?php echo $unread_count; ?></span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="min-width: 300px;">
                                <li><h6 class="dropdown-header">Notifications</h6></li>
                                <?php
                                // Get recent unread notifications
                                $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
                                $stmt->execute([$user_info['id']]);
                                $recent_notifications = $stmt->fetchAll();
                                
                                if (count($recent_notifications) > 0):
                                    foreach ($recent_notifications as $notification):
                                ?>
                                    <li>
                                        <a class="dropdown-item <?php echo $notification['is_read'] ? '' : 'fw-bold'; ?>" href="#" onclick="showNotificationMessage('<?php echo addslashes(htmlspecialchars($notification['message'])); ?>'); markAsRead(<?php echo $notification['id']; ?>); return false;">
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-envelope me-2 text-<?php echo $notification['type']; ?>"></i>
                                                <div>
                                                    <div class="small"><?php echo htmlspecialchars($notification['title']); ?></div>
                                                    <div class="small text-muted"><?php echo date('M j, g:i A', strtotime($notification['created_at'])); ?></div>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                <?php 
                                    endforeach;
                                else: ?>
                                    <li><a class="dropdown-item text-muted" href="#">No new notifications</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="../student/notifications.php">View All Notifications</a></li>
                            </ul>
                        </li>
                        <?php endif; ?>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-2"></i>
                                <span>
                                    <?php 
                                    if ($role === 'student') {
                                        echo htmlspecialchars($user_info['first_name'] . ' ' . $user_info['last_name']);
                                    } elseif ($role === 'company') {
                                        echo htmlspecialchars($user_info['company_name']);
                                    } else {
                                        echo 'Admin';
                                    }
                                    ?>
                                </span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if ($role === 'student'): ?>
                                    <li><a class="dropdown-item" href="../student/notifications.php"><i class="bi bi-bell me-2"></i> All Notifications
                                        <?php
                                        $unread_count = 0;
                                        if (isset($user_info['id'])) {
                                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                                            $stmt->execute([$user_info['id']]);
                                            $unread_count = $stmt->fetchColumn();
                                        }
                                        if ($unread_count > 0): ?>
                                            <span class="badge bg-danger rounded-pill ms-1"><?php echo $unread_count; ?></span>
                                        <?php endif; ?>
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="../auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Mobile sidebar overlay -->
    <div class="sidebar-overlay d-lg-none"></div>
    
    <div>
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-content">