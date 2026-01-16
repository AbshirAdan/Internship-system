<?php
require_once '../includes/auth_check.php';
require_once '../includes/db.php';

// Only admin can access this page
if ($role !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

if (!isset($_GET['app_id']) || !isset($_GET['internship_id'])) {
    header('Location: internships.php');
    exit();
}

$app_id = $_GET['app_id'];
$internship_id = $_GET['internship_id'];

try {
    // Get application details
    $stmt = $pdo->prepare("SELECT * FROM applications WHERE id = ?");
    $stmt->execute([$app_id]);
    $app = $stmt->fetch();
    
    if (!$app) {
        header('Location: internships.php');
        exit();
    }
    
    // Update application status to accepted
    $stmt = $pdo->prepare("UPDATE applications SET status = 'accepted' WHERE id = ?");
    $stmt->execute([$app_id]);
    
    // Create assignment
    $stmt = $pdo->prepare("INSERT INTO internship_assignments (student_id, internship_id) VALUES (?, ?)");
    $stmt->execute([$app['student_id'], $internship_id]);
    
    // Update internship status to filled
    $stmt = $pdo->prepare("UPDATE internships SET status = 'filled' WHERE id = ?");
    $stmt->execute([$internship_id]);
    
    header('Location: view_internship.php?id=' . $internship_id);
    exit();
} catch (PDOException $e) {
    error_log('Assignment error: ' . $e->getMessage());
    header('Location: view_internship.php?id=' . $internship_id . '&error=assignment_failed');
    exit();
}
?>
?>