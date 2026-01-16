<?php
require_once 'db.php';
require_once 'smtp/config.php';

// Function to send email using PHPMailer
function sendEmail($to_email, $to_name, $subject, $body) {
    // Load PHPMailer
    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        // Since PHPMailer may not be installed, let's create a simple fallback
        // For now, we'll use the built-in mail() function as fallback
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: ' . SENDER_EMAIL . "\r\n";
        
        // Try to send the email using mail() function, but suppress errors and return true to prevent system failure
        $result = @mail($to_email, $subject, $body, $headers);
        if (!$result) {
            // Log the error but don't fail the operation
            error_log("Failed to send email using mail() function to: $to_email, subject: $subject");
        }
        return true; // Always return true to prevent system failure due to email issues
    }
    
    try {
        // Create a new PHPMailer instance
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Recipients
        $mail->setFrom(SENDER_EMAIL, SENDER_NAME);
        $mail->addAddress($to_email, $to_name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body); // Plain text version

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// Function to send application notification email
function sendApplicationNotification($pdo, $student_id, $internship_id) {
    try {
        // Get student and internship details
        $stmt = $pdo->prepare("
            SELECT s.user_id, s.first_name, s.last_name, u.email as student_email, i.title, c.company_name, c.user_id as company_user_id
            FROM students s 
            JOIN users u ON s.user_id = u.id 
            JOIN applications a ON s.id = a.student_id 
            JOIN internships i ON a.internship_id = i.id 
            JOIN companies c ON i.company_id = c.id 
            WHERE s.id = ?
        ");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        
        if (!$student) {
            return false;
        }
        
        // Send email to student
        $subject = "Application Submitted - " . $student['title'];
        $body = "
        <html>
        <head>
            <title>Application Submitted</title>
        </head>
        <body>
            <h2>Application Submitted Successfully</h2>
            <p>Hello " . $student['first_name'] . " " . $student['last_name'] . ",</p>
            <p>Your application for the internship <strong>" . $student['title'] . "</strong> at <strong>" . $student['company_name'] . "</strong> has been submitted successfully.</p>
            <p>You will be notified once the company reviews your application.</p>
            <p>Best regards,<br>Internship Management System</p>
        </body>
        </html>
        ";
        
        sendEmail($student['student_email'], $student['first_name'] . " " . $student['last_name'], $subject, $body);
        
        // Create notification for student
        addNotification($pdo, $student['user_id'], "Application Submitted", "Your application for " . $student['title'] . " has been submitted successfully.", 'success');
        
        // Get company email
        $stmt = $pdo->prepare("SELECT u.email, u.id FROM users u JOIN companies c ON u.id = c.user_id WHERE c.id = ?");
        $stmt->execute([findCompanyIdByInternship($pdo, $internship_id)]);
        $company = $stmt->fetch();
        
        if (!$company) {
            return false;
        }
        
        // Send email to company
        $company_subject = "New Internship Application - " . $student['title'];
        $company_body = "
        <html>
        <head>
            <title>New Application</title>
        </head>
        <body>
            <h2>New Internship Application</h2>
            <p>Hello,</p>
            <p>A new application has been submitted for your internship position: <strong>" . $student['title'] . "</strong>.</p>
            <p>Please log in to your dashboard to review the application.</p>
            <p>Applicant: " . $student['first_name'] . " " . $student['last_name'] . "</p>
            <p>Best regards,<br>Internship Management System</p>
        </body>
        </html>
        ";
        
        sendEmail($company['email'], "Company", $company_subject, $company_body);
        
        // Create notification for company
        addNotification($pdo, $company['id'], "New Application Received", "A new application has been received for " . $student['title'] . " from " . $student['first_name'] . " " . $student['last_name'] . ".", 'info');
        
        return true;
    } catch (Exception $e) {
        error_log("Error sending application notification: " . $e->getMessage());
        return false;
    }
}

// Function to send application status notification
function sendApplicationStatusNotification($pdo, $application_id, $status) {
    try {
        // Get application details
        $stmt = $pdo->prepare("
            SELECT a.status, s.user_id, s.first_name, s.last_name, u.email as student_email, i.title, c.company_name
            FROM applications a
            JOIN students s ON a.student_id = s.id
            JOIN users u ON s.user_id = u.id
            JOIN internships i ON a.internship_id = i.id
            JOIN companies c ON i.company_id = c.id
            WHERE a.id = ?
        ");
        $stmt->execute([$application_id]);
        $application = $stmt->fetch();
        
        if (!$application) {
            return false;
        }
        
        $status_text = ucfirst($status);
        $subject = "Application " . $status_text . " - " . $application['title'];
        $body = "
        <html>
        <head>
            <title>Application Status Update</title>
        </head>
        <body>
            <h2>Application Status Update</h2>
            <p>Hello " . $application['first_name'] . " " . $application['last_name'] . ",</p>
            <p>Your application for the internship <strong>" . $application['title'] . "</strong> at <strong>" . $application['company_name'] . "</strong> has been <strong>" . $status_text . "</strong>.</p>
            <p>Thank you for your interest in our program.</p>
            <p>Best regards,<br>Internship Management System</p>
        </body>
        </html>
        ";
        
        sendEmail($application['student_email'], $application['first_name'] . " " . $application['last_name'], $subject, $body);
        
        // Create notification for student
        addNotification($pdo, $application['user_id'], "Application Status Update", "Your application for " . $application['title'] . " has been " . $status_text . ".", $status === 'accepted' ? 'success' : ($status === 'rejected' ? 'danger' : 'info'));
        
        return true;
    } catch (Exception $e) {
        error_log("Error sending application status notification: " . $e->getMessage());
        return false;
    }
}

// Helper function to find company ID by internship
function findCompanyIdByInternship($pdo, $internship_id) {
    try {
        $stmt = $pdo->prepare("SELECT company_id FROM internships WHERE id = ?");
        $stmt->execute([$internship_id]);
        $result = $stmt->fetch();
        return $result ? $result['company_id'] : null;
    } catch (PDOException $e) {
        error_log("Error finding company ID: " . $e->getMessage());
        return null;
    }
}

// Function to send evaluation notification
function sendEvaluationNotification($pdo, $student_id, $evaluator_id, $internship_id, $score) {
    try {
        // Get student details
        $stmt = $pdo->prepare("SELECT s.user_id, s.first_name, s.last_name, u.email as student_email, i.title FROM students s JOIN users u ON s.user_id = u.id JOIN internships i ON ? = i.id WHERE s.id = ?");
        $stmt->execute([$internship_id, $student_id]);
        $student = $stmt->fetch();
        
        if (!$student) {
            return false;
        }
        
        $subject = "New Evaluation Received - " . $student['title'];
        $body = "
        <html>
        <head>
            <title>New Evaluation</title>
        </head>
        <body>
            <h2>New Evaluation Received</h2>
            <p>Hello " . $student['first_name'] . " " . $student['last_name'] . ",</p>
            <p>A new evaluation has been submitted for your internship: <strong>" . $student['title'] . "</strong>.</p>
            <p>Score: " . $score . "</p>
            <p>Please log in to your dashboard to view the complete evaluation.</p>
            <p>Best regards,<br>Internship Management System</p>
        </body>
        </html>
        ";
        
        sendEmail($student['student_email'], $student['first_name'] . " " . $student['last_name'], $subject, $body);
        
        // Create notification for student
        addNotification($pdo, $student['user_id'], "New Evaluation Received", "A new evaluation has been received for your " . $student['title'] . " internship. Score: " . $score, 'info');
        
        return true;
    } catch (Exception $e) {
        error_log("Error sending evaluation notification: " . $e->getMessage());
        return false;
    }
}

// Function to send announcement notification
function sendAnnouncementNotification($pdo, $title, $message, $recipient_role = null) {
    try {
        // Get all users based on role or all users if no role specified
        $sql = "SELECT u.email, u.role, u.id, s.first_name, s.last_name, c.company_name FROM users u LEFT JOIN students s ON u.id = s.user_id LEFT JOIN companies c ON u.id = c.user_id WHERE u.role != 'admin'";
        
        if ($recipient_role) {
            $sql .= " AND u.role = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$recipient_role]);
        } else {
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
        }
        
        $users = $stmt->fetchAll();
        
        foreach ($users as $user) {
            $name = '';
            if ($user['role'] === 'student' && !empty($user['first_name']) && !empty($user['last_name'])) {
                $name = $user['first_name'] . ' ' . $user['last_name'];
            } elseif ($user['role'] === 'company' && !empty($user['company_name'])) {
                $name = $user['company_name'];
            } else {
                $name = 'User';
            }
            
            $subject = "New Announcement: " . $title;
            $body = "
            <html>
            <head>
                <title>New Announcement</title>
            </head>
            <body>
                <h2>New Announcement</h2>
                <p>Hello " . $name . ",</p>
                <h3>" . $title . "</h3>
                <p>" . nl2br(htmlspecialchars($message)) . "</p>
                <p>Best regards,<br>Internship Management System</p>
            </body>
            </html>
            ";
            
            sendEmail($user['email'], $name, $subject, $body);
            
            // Create notification for user
            addNotification($pdo, $user['id'], "New Announcement: " . $title, $message, 'info');
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error sending announcement notification: " . $e->getMessage());
        return false;
    }
}
?>