<?php
require_once '../includes/auth_check.php';
requireRole('company');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('HTTP/1.0 400 Bad Request');
    die('Invalid application ID');
}

$app_id = (int)$_GET['id'];

try {
    // Get the application details including cover letter
    $stmt = $pdo->prepare("
        SELECT a.message, a.applied_at, s.first_name, s.last_name, i.title as internship_title
        FROM applications a
        JOIN students s ON a.student_id = s.id
        JOIN internships i ON a.internship_id = i.id
        WHERE a.id = ? AND i.company_id = ?
    ");
    
    $stmt->execute([$app_id, $user_info['id']]);
    $application = $stmt->fetch();
    
    if (!$application) {
        header('HTTP/1.0 404 Not Found');
        die('Application not found or access denied');
    }
    
    if (empty($application['message'])) {
        header('HTTP/1.0 404 Not Found');
        die('No cover letter available for this application');
    }
    
    // Prepare the cover letter content
    $cover_letter_content = "COVER LETTER\n";
    $cover_letter_content .= "=============\n\n";
    $cover_letter_content .= "Student: " . $application['first_name'] . " " . $application['last_name'] . "\n";
    $cover_letter_content .= "Internship: " . $application['internship_title'] . "\n";
    $cover_letter_content .= "Applied on: " . date('F j, Y', strtotime($application['applied_at'])) . "\n";
    $cover_letter_content .= "========================================\n\n";
    $cover_letter_content .= $application['message'];
    
    // Set headers for file download
    $filename = "cover_letter_" . $application['first_name'] . "_" . $application['last_name'] . "_" . date('Y-m-d', strtotime($application['applied_at'])) . ".txt";
    
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($cover_letter_content));
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');
    
    // Output the content
    echo $cover_letter_content;
    exit();
    
} catch(PDOException $e) {
    header('HTTP/1.0 500 Internal Server Error');
    error_log("Error downloading cover letter: " . $e->getMessage());
    die('An error occurred while processing your request');
}
?>