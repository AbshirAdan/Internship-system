<?php
require_once '../includes/auth_check.php';
require_once '../includes/notifications.php';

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

// Get notifications for company
$notifications = getUserNotifications($user_id, 20, 0);
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Top Navigation -->
    <nav class="top-navbar navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <a class="navbar-brand" href="#"><i class="bi bi-bell"></i> Notifications</a>
            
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
                        <h5><i class="bi bi-bell"></i> Notifications</h5>
                        <div class="card-actions">
                            <a href="dashboard.php" class="btn btn-sm btn-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-bell" style="font-size: 3rem; color: #ccc;"></i>
                                <h5 class="mt-3">No notifications yet</h5>
                                <p class="text-muted">You'll see updates about applications, reports, and system events here.</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($notifications as $notification): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">
                                                <?php 
                                                switch ($notification['type']) {
                                                    case 'info':
                                                        echo '<i class="bi bi-info-circle text-primary"></i> ';
                                                        break;
                                                    case 'success':
                                                        echo '<i class="bi bi-check-circle text-success"></i> ';
                                                        break;
                                                    case 'warning':
                                                        echo '<i class="bi bi-exclamation-triangle text-warning"></i> ';
                                                        break;
                                                    case 'error':
                                                        echo '<i class="bi bi-x-circle text-danger"></i> ';
                                                        break;
                                                    default:
                                                        echo '<i class="bi bi-bell text-secondary"></i> ';
                                                        break;
                                                }
                                                echo htmlspecialchars($notification['title']); 
                                                ?>
                                            </h6>
                                            <small><?php echo time_elapsed_string($notification['created_at']); ?></small>
                                        </div>
                                        <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <?php if ($notification['is_read'] == 0): ?>
                                            <span class="badge bg-primary">New</span>
                                        <?php endif; ?>
                                        <span class="status-badge status-<?php echo $notification['type']; ?> mt-1">
                                            <?php echo ucfirst($notification['type']); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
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

function markNotificationAsRead(notificationId) {
    // Send AJAX request to mark notification as read
    fetch('../includes/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'notification_id=' + notificationId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update UI to reflect read status
            const notificationElement = document.querySelector(`[onclick*="${notificationId}"]`);
            if (notificationElement) {
                notificationElement.classList.remove('fw-bold');
            }
        }
    })
    .catch(error => console.error('Error:', error));
}

function markAllNotificationsAsRead(userId) {
    // Send AJAX request to mark all notifications as read
    fetch('../includes/mark_all_notifications_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'user_id=' + userId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    })
    .catch(error => console.error('Error:', error));
}
</script>
</body>
</html>