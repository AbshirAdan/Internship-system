<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

require_once 'db.php';

// Fetch user information based on role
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

// Function to check if user has required role
function requireRole($required_role) {
    global $role;
    
    if ($role !== $required_role) {
        header('Location: ../auth/login.php');
        exit();
    }
}

// Function to check if user has any of the allowed roles
function requireAnyRole($allowed_roles) {
    global $role;
    
    if (!in_array($role, $allowed_roles)) {
        header('Location: ../auth/login.php');
        exit();
    }
}
?>