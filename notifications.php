<?php
require_once 'includes/auth_check.php';
require_once 'includes/notifications.php';

// Determine the correct notifications page based on role
switch ($role) {
    case 'admin':
        header('Location: admin/notifications.php');
        break;
    case 'student':
        header('Location: student/notifications.php');
        break;
    case 'company':
        header('Location: company/notifications.php');
        break;
    default:
        header('Location: auth/login.php');
        break;
}
exit();
?>