<?php
require_once '../includes/auth_check.php';
require_once '../includes/permission_check.php';
require_once '../includes/pdf_generator.php';

// Only admin can access this page
requireRole('admin');

// Get student ID from GET parameter if provided
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : null;

// Query to get student internship data
$sql = "SELECT s.first_name, s.last_name, s.email, i.title as internship_title, i.description, i.location, i.start_date, i.end_date, a.status as application_status, a.applied_at
        FROM students s
        LEFT JOIN applications a ON s.id = a.student_id
        LEFT JOIN internships i ON a.internship_id = i.id";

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
        'Email' => $row['email'],
        'Internship Title' => $row['internship_title'] ?? 'N/A',
        'Location' => $row['location'] ?? 'N/A',
        'Start Date' => $row['start_date'] ?? 'N/A',
        'End Date' => $row['end_date'] ?? 'N/A',
        'Status' => $row['application_status'] ?? 'N/A',
        'Applied At' => $row['applied_at'] ?? 'N/A'
    ];
}

// Define headers for the table
$headers = ['Student Name', 'Email', 'Internship Title', 'Location', 'Start Date', 'End Date', 'Status', 'Applied At'];

// Log the report generation
logAction('Generate Student Report', 'Student ID: ' . ($student_id ?: 'All'));

// Create the PDF report
createPdfReport('Student Internship Report', $data, $headers);
?>