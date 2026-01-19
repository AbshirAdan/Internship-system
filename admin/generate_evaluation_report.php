<?php
require_once '../includes/auth_check.php';

require_once '../includes/pdf_generator.php';

// Only admin can access this page
requireRole('admin');

// Get student ID from GET parameter if provided
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : null;

// Query to get progress report data
$sql = "SELECT s.first_name, s.last_name, i.title as internship_title, pr.report_period as evaluation_type, pr.overall_status as score, pr.supervisor_feedback as feedback, pr.created_at as evaluated_at, u.email as evaluator_email
        FROM progress_reports pr
        JOIN students s ON pr.student_id = s.id
        JOIN internships i ON pr.internship_id = i.id
        JOIN users u ON pr.company_id = u.id";

if ($student_id) {
    $sql .= " WHERE s.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$student_id]);
} else {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
}

$results = $stmt->fetchAll();

// Prepare data for the PDF report
$data = [];
foreach ($results as $row) {
    $data[] = [
        'Student Name' => $row['first_name'] . ' ' . $row['last_name'],
        'Internship' => $row['internship_title'],
        'Evaluation Type' => $row['evaluation_type'],
        'Score' => $row['score'],
        'Feedback' => $row['feedback'],
        'Evaluated At' => $row['evaluated_at']
    ];
}

// Define headers for the table
$headers = ['Student Name', 'Internship', 'Evaluation Type', 'Score', 'Feedback', 'Evaluated At'];

// Log the report generation
logAction('Generate Evaluation Report', 'Student ID: ' . ($student_id ?: 'All'));

// Create the PDF report
createPdfReport('Internship Performance & Evaluation Report', $data, $headers);
?>