<?php
require_once '../includes/auth_check.php';
require_once '../includes/db.php';

// Only admin can access this page
if ($role !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: assign_students.php');
    exit();
}

$app_id = $_GET['id'];

try {
    // Update application status to rejected
    $stmt = $pdo->prepare("UPDATE applications SET status = 'rejected' WHERE id = ?");
    $result = $stmt->execute([$app_id]);
    
    if ($result) {
        header('Location: assign_students.php?success=application_rejected');
    } else {
        header('Location: assign_students.php?error=update_failed');
    }
    exit();
} catch (PDOException $e) {
    error_log('Rejection error: ' . $e->getMessage());
    header('Location: assign_students.php?error=update_failed');
    exit();
}
?>