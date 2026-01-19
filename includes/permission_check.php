<?php
require_once 'auth_check.php';

/**
 * Check if user has required role
 * @param string $required_role The role required to access the page
 * @param bool $redirect Whether to redirect unauthorized users to login
 * @return bool True if user has required role, false otherwise
 */
function requireRole($required_role, $redirect = true) {
    global $role;
    
    if ($role === $required_role) {
        return true;
    }
    
    if ($redirect) {
        // Log unauthorized access attempt
        if (isset($GLOBALS['pdo'])) {
            logAuditTrail($GLOBALS['pdo'], $_SESSION['user_id'], 'Unauthorized Access Attempt', "Attempted to access $required_role section with $role role");
        }
        
        header('Location: ../auth/login.php');
        exit();
    }
    
    return false;
}

/**
 * Check if user has any of the allowed roles
 * @param array $allowed_roles Array of roles that are allowed to access the page
 * @param bool $redirect Whether to redirect unauthorized users to login
 * @return bool True if user has any of the allowed roles, false otherwise
 */
function requireAnyRole($allowed_roles, $redirect = true) {
    global $role;
    
    if (in_array($role, $allowed_roles)) {
        return true;
    }
    
    if ($redirect) {
        // Log unauthorized access attempt
        if (isset($GLOBALS['pdo'])) {
            logAuditTrail($GLOBALS['pdo'], $_SESSION['user_id'], 'Unauthorized Access Attempt', "Attempted to access page with allowed roles " . implode(',', $allowed_roles) . " but has $role role");
        }
        
        header('Location: ../auth/login.php');
        exit();
    }
    
    return false;
}

/**
 * Check if user has admin role
 * @return bool True if user is admin
 */
function isAdmin() {
    global $role;
    return $role === 'admin';
}

/**
 * Check if user has student role
 * @return bool True if user is student
 */
function isStudent() {
    global $role;
    return $role === 'student';
}

/**
 * Check if user has company role
 * @return bool True if user is company
 */
function isCompany() {
    global $role;
    return $role === 'company';
}

/**
 * Get user's role
 * @return string User's role
 */
function getUserRole() {
    global $role;
    return $role;
}

/**
 * Check if user can access specific resource
 * For example, a student accessing their own profile vs another student's profile
 */
function canAccessResource($resource_owner_id, $resource_type = 'user') {
    global $role, $user_info;
    
    // Admin can access anything
    if ($role === 'admin') {
        return true;
    }
    
    // User can access their own resources
    if ($resource_type === 'user' || $resource_type === 'student') {
        return $user_info['id'] == $resource_owner_id || $user_info['user_id'] == $resource_owner_id;
    } elseif ($resource_type === 'company') {
        return $user_info['id'] == $resource_owner_id || $user_info['user_id'] == $resource_owner_id;
    } elseif ($resource_type === 'internship') {
        // For internships, company can access their own internships
        if ($role === 'company') {
            // Check if the internship belongs to this company
            global $pdo;
            $stmt = $pdo->prepare("SELECT company_id FROM internships WHERE id = ?");
            $stmt->execute([$resource_owner_id]);
            $internship = $stmt->fetch();
            return $internship && $internship['company_id'] == $user_info['id'];
        }
        return false;
    }
    
    return false;
}

/**
 * Log an action for audit purposes
 */
function logAction($action, $details = null) {
    global $pdo, $user_info;
    
    if (isset($user_info['id'])) {
        logAuditTrail($pdo, $user_info['id'], $action, $details);
    }
}

/**
 * Log audit trail for security purposes
 */
function logAuditTrail($pdo, $user_id, $action, $details = null) {
    try {
        // Check if audit_trail table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'audit_trail'");
        if ($stmt->rowCount() > 0) {
            $stmt = $pdo->prepare("INSERT INTO audit_trail (user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$user_id, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
        }
    } catch (Exception $e) {
        // Silently fail if audit logging fails
        error_log("Audit logging failed: " . $e->getMessage());
    }
}
?>