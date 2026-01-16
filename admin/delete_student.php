<?php
require_once '../includes/auth_check.php';

// Only admin can access this page
if ($role !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

if (isset($_GET['id'])) {
    $student_id = $_GET['id'];
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Get user_id from student record
        $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        
        if ($student) {
            $user_id = $student['user_id'];
            
            // Delete student record
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            
            // Delete user record (this will cascade delete related records)
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            // Commit transaction
            $pdo->commit();
            
            $_SESSION['success_message'] = 'Student deleted successfully.';
        } else {
            $_SESSION['error_message'] = 'Student not found.';
        }
    } catch(PDOException $e) {
        $pdo->rollback();
        $_SESSION['error_message'] = 'Error deleting student: ' . $e->getMessage();
    }
}

header('Location: students.php');
exit();
?>