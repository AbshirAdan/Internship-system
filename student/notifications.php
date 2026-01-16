<?php
require_once '../includes/auth_check.php';
requireRole('student');

// Mark notification as read if requested
if (isset($_GET['read_id'])) {
    $notification_id = $_GET['read_id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $_SESSION['user_id']]);
    } catch(PDOException $e) {
        // Error handling can be added if needed
    }
}

// Get all notifications for this user
try {
    $stmt = $pdo->prepare("
        SELECT n.*, u.email as sender_email
        FROM notifications n
        LEFT JOIN users u ON n.user_id = u.id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $notifications = $stmt->fetchAll();
} catch(PDOException $e) {
    $notifications = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Notifications</h1>
                    <a href="#" class="btn btn-sm btn-outline-secondary" onclick="markAllAsRead(); return false;">
                        <i class="bi bi-check-all"></i> Mark All Read
                    </a>
                </div>

                <?php if (empty($notifications)): ?>
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="bi bi-bell fs-1 text-muted"></i>
                            <h5 class="text-muted">No notifications</h5>
                            <p class="text-muted">You don't have any notifications yet</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="list-group">
                                <?php foreach ($notifications as $notification): ?>
                                    <div class="list-group-item <?php echo $notification['is_read'] ? '' : 'list-group-item-info'; ?>">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                            <small><?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?></small>
                                        </div>
                                        <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge <?php echo $notification['type'] === 'success' ? 'bg-success' : ($notification['type'] === 'warning' ? 'bg-warning' : ($notification['type'] === 'error' ? 'bg-danger' : 'bg-info')); ?>">
                                                <?php echo ucfirst($notification['type']); ?>
                                            </span>
                                            <?php if (!$notification['is_read']): ?>
                                                <a href="?read_id=<?php echo $notification['id']; ?>" class="btn btn-sm btn-outline-primary" title="Mark as read">
                                                    <i class="bi bi-check"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

<?php include '../includes/footer.php'; ?>