<?php
require_once '../includes/auth_check.php';
require_once '../includes/permission_check.php';
require_once '../includes/pdf_generator.php';

// Only admin can access this page
requireRole('admin');

// Get student ID from GET parameter if provided
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : null;

// Query to get attendance data
$sql = "SELECT s.first_name, s.last_name, i.title as internship_title, a.date, a.status, a.notes, a.created_at
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        JOIN internships i ON a.internship_id = i.id";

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
        'Date' => $row['date'],
        'Status' => $row['status'],
        'Notes' => $row['notes'] ?? 'N/A',
        'Recorded At' => $row['created_at']
    ];
}

// Define headers for the table
$headers = ['Student Name', 'Internship', 'Date', 'Status', 'Notes', 'Recorded At'];

// Log the report generation
logAction('Generate Attendance Report', 'Student ID: ' . ($student_id ?: 'All'));

// Create the PDF report
createPdfReport('Attendance Summary Report', $data, $headers);
?>