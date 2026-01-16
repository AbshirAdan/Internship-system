<?php
/**
 * Notification Helper Functions
 */

function addNotification($pdo, $user_id, $title, $message, $type = 'info', $related_to = null, $related_id = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, related_to, related_id) VALUES (?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$user_id, $title, $message, $type, $related_to, $related_id]);
        return $result;
    } catch(PDOException $e) {
        error_log("Database error in addNotification: " . $e->getMessage());
        return false;
    }
}

function getUnreadNotificationsCount($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch();
        return $row ? $row['count'] : 0;
    } catch(PDOException $e) {
        error_log("Database error in getUnreadNotificationsCount: " . $e->getMessage());
        return 0;
    }
}

function getUserNotifications($pdo, $user_id, $limit = 10, $offset = 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->execute([$user_id, $limit, $offset]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Database error in getUserNotifications: " . $e->getMessage());
        return [];
    }
}

function markNotificationAsRead($pdo, $notification_id, $user_id = null) {
    try {
        if ($user_id) {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$notification_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
            $stmt->execute([$notification_id]);
        }
        return true;
    } catch(PDOException $e) {
        error_log("Database error in markNotificationAsRead: " . $e->getMessage());
        return false;
    }
}

function markAllNotificationsAsRead($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        return true;
    } catch(PDOException $e) {
        error_log("Database error in markAllNotificationsAsRead: " . $e->getMessage());
        return false;
    }
}

function createApplicationNotification($pdo, $application_id) {
    try {
        // Get application details
        $stmt = $pdo->prepare(
            "SELECT a.*, s.user_id as student_user_id, s.first_name, s.last_name, i.title as internship_title, c.company_name
            FROM applications a
            JOIN students s ON a.student_id = s.id
            JOIN internships i ON a.internship_id = i.id
            JOIN companies c ON i.company_id = c.id
            WHERE a.id = ?"
        );
        
        $stmt->execute([$application_id]);
        $application = $stmt->fetch();
        
        if ($application) {
            // Notify student about application submission
            addNotification(
                $pdo,
                $application['student_user_id'],
                'Application Submitted',
                'Your application for ' . $application['internship_title'] . ' at ' . $application['company_name'] . ' has been submitted successfully.',
                'success',
                'application',
                $application_id
            );
            
            // Notify company about new application
            $stmt = $pdo->prepare("SELECT user_id FROM companies WHERE id = ?");
            $stmt->execute([$application['company_id']]);
            $company = $stmt->fetch();
            
            if ($company) {
                addNotification(
                    $pdo,
                    $company['user_id'],
                    'New Application Received',
                    $application['first_name'] . ' ' . $application['last_name'] . ' has applied for ' . $application['internship_title'],
                    'info',
                    'application',
                    $application_id
                );
            }
            
            // Notify admin about new application
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
            $stmt->execute();
            $admin_result = $stmt->fetch();
            
            if ($admin_result) {
                addNotification(
                    $pdo,
                    $admin_result['id'],
                    'New Application Received',
                    $application['first_name'] . ' ' . $application['last_name'] . ' has applied for ' . $application['internship_title'] . ' at ' . $application['company_name'],
                    'info',
                    'application',
                    $application_id
                );
            }
        }
    } catch(PDOException $e) {
        error_log("Database error in createApplicationNotification: " . $e->getMessage());
    }
}

function createApplicationStatusChangeNotification($pdo, $application_id, $new_status) {
    try {
        // Get application details
        $stmt = $pdo->prepare(
            "SELECT a.*, s.user_id as student_user_id, s.first_name, s.last_name, i.title as internship_title, c.company_name
            FROM applications a
            JOIN students s ON a.student_id = s.id
            JOIN internships i ON a.internship_id = i.id
            JOIN companies c ON i.company_id = c.id
            WHERE a.id = ?"
        );
        
        $stmt->execute([$application_id]);
        $application = $stmt->fetch();
        
        if ($application) {
            $status_messages = [
                'accepted' => 'Congratulations! Your application for ' . $application['internship_title'] . ' at ' . $application['company_name'] . ' has been accepted.',
                'rejected' => 'We regret to inform you that your application for ' . $application['internship_title'] . ' at ' . $application['company_name'] . ' has been rejected.'
            ];
            
            $message = $status_messages[$new_status] ?? 'Your application status for ' . $application['internship_title'] . ' has been updated to ' . ucfirst($new_status) . '.';
            $type = $new_status === 'accepted' ? 'success' : ($new_status === 'rejected' ? 'warning' : 'info');
            
            addNotification(
                $pdo,
                $application['student_user_id'],
                'Application Status Updated',
                $message,
                $type,
                'application',
                $application_id
            );
        }
    } catch(PDOException $e) {
        error_log("Database error in createApplicationStatusChangeNotification: " . $e->getMessage());
    }
}

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = [
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    ];
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>