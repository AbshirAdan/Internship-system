<?php
require_once '../includes/auth_check.php';
requireAnyRole(['company', 'admin']);

$app_id = $_GET['id'] ?? 0;

if (!$app_id) {
    header('Location: applicants.php');
    exit();
}

// Get application details
try {
    $stmt = $pdo->prepare("
        SELECT a.resume_file, s.first_name, s.last_name, i.title as internship_title, i.company_id
        FROM applications a
        JOIN internships i ON a.internship_id = i.id
        JOIN students s ON a.student_id = s.id
        WHERE a.id = ?
    ");
    $stmt->execute([$app_id]);
    $app = $stmt->fetch();

    if (!$app || empty($app['resume_file'])) {
        $_SESSION['error_message'] = "Resume not found.";
        header('Location: applicants.php');
        exit();
    }

    // Security check for companies
    if ($role === 'company' && $app['company_id'] != $user_info['id']) {
        $_SESSION['error_message'] = "You don't have permission to view this resume.";
        header('Location: applicants.php');
        exit();
    }

    // Clean up filename in case it has path info from previous bugs
    $filename = basename($app['resume_file']);
    $file_path = "../uploads/resumes/" . $filename;

    if (!file_exists($file_path)) {
        die("Error: Resume file not found on server at " . $file_path);
    }

    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $mime_types = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png'
    ];

    $mime_type = $mime_types[$file_ext] ?? 'application/octet-stream';

    // Clear buffer to prevent unwanted output
    if (ob_get_length()) ob_end_clean();

    // Set headers for inline viewing
    header("Content-Type: " . $mime_type);
    header("Content-Length: " . filesize($file_path));
    header("Content-Disposition: inline; filename=\"" . basename($filename) . "\"");
    header("Cache-Control: public, max-age=3600");
    header("Pragma: public");

    // Read and output the file
    readfile($file_path);
    exit();

} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
