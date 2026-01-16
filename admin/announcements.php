<?php
require_once '../includes/auth_check.php';
requireRole('admin');

$error_message = '';
$success_message = '';

// Handle announcement submission
if (isset($_POST['submit_announcement'])) {
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $recipient_role = $_POST['recipient_role'] ?? 'all';
    
    if (empty($title) || empty($message)) {
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            // Insert announcement
            $stmt = $pdo->prepare("INSERT INTO announcements (title, message, created_by, recipient_role) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$title, $message, $_SESSION['user_id'], $recipient_role]);
            
            if ($result) {
                // Create notifications for recipients
                if ($recipient_role === 'all') {
                    $stmt = $pdo->query("SELECT id FROM users WHERE role IN ('student', 'company')");
                } else {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ?");
                    $stmt->execute([$recipient_role]);
                }
                
                $users = $stmt->fetchAll();
                foreach ($users as $user) {
                    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$user['id'], $title, $message, 'info']);
                }
                
                $success_message = 'Announcement sent successfully!';
            } else {
                $error_message = 'Error sending announcement.';
            }
        } catch(PDOException $e) {
            $error_message = 'Error sending announcement: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Announcement - Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Send Announcement</h1>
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
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title">Send New Announcement</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <input type="hidden" name="submit_announcement" value="1">
                                    
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="message" class="form-label">Message *</label>
                                        <textarea class="form-control" id="message" name="message" rows="6" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                                        <div class="form-text">Enter the announcement message here</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="recipient_role" class="form-label">Send To</label>
                                        <select class="form-control" id="recipient_role" name="recipient_role">
                                            <option value="all" <?php echo (isset($_POST['recipient_role']) && $_POST['recipient_role'] === 'all') ? 'selected' : ''; ?>>All Users</option>
                                            <option value="student" <?php echo (isset($_POST['recipient_role']) && $_POST['recipient_role'] === 'student') ? 'selected' : ''; ?>>Students Only</option>
                                            <option value="company" <?php echo (isset($_POST['recipient_role']) && $_POST['recipient_role'] === 'company') ? 'selected' : ''; ?>>Companies Only</option>
                                        </select>
                                        <div class="form-text">Select who should receive this announcement</div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-send"></i> Send Announcement
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title">Announcement Guidelines</h5>
                            </div>
                            <div class="card-body">
                                <h6>Best Practices:</h6>
                                <ul>
                                    <li>Use clear and concise titles</li>
                                    <li>Include important dates and deadlines</li>
                                    <li>Be professional in tone</li>
                                    <li>Specify the target audience if needed</li>
                                </ul>
                                
                                <h6 class="mt-3">Notification Delivery:</h6>
                                <p class="text-muted">Announcements will be stored in the database and appear in user notifications.</p>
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