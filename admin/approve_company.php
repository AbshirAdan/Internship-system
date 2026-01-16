<?php
require_once '../includes/auth_check.php';

// Only admin can access this page
if ($role !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

if (isset($_GET['id']) && isset($_GET['action'])) {
    $company_id = $_GET['id'];
    $action = $_GET['action'];
    
    $status = '';
    if ($action === 'approve') {
        $status = 'approved';
    } elseif ($action === 'reject') {
        $status = 'rejected';
    } else {
        $_SESSION['error_message'] = 'Invalid action.';
        header('Location: companies.php');
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE companies SET status = ? WHERE id = ?");
        $result = $stmt->execute([$status, $company_id]);
        
        if ($result) {
            $_SESSION['success_message'] = 'Company ' . $status . ' successfully.';
        } else {
            $_SESSION['error_message'] = 'Error updating company status.';
        }
    } catch(PDOException $e) {
        $_SESSION['error_message'] = 'Error updating company: ' . $e->getMessage();
    }
}

header('Location: companies.php');
exit();
?>