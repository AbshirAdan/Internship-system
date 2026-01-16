<?php
require_once '../includes/auth_check.php';
require_once '../includes/permission_check.php';
require_once '../includes/pdf_generator.php';

// Only admin can access this page
requireRole('admin');

// Get company ID from GET parameter if provided
$company_id = isset($_GET['company_id']) ? (int)$_GET['company_id'] : null;

// Query to get company internship data
$sql = "SELECT c.company_name, i.title, i.description, i.location, i.start_date, i.end_date, i.status, COUNT(a.id) as applications_count
        FROM companies c
        JOIN internships i ON c.id = i.company_id
        LEFT JOIN applications a ON i.id = a.internship_id
        GROUP BY c.id, i.id";

if ($company_id) {
    $sql .= " HAVING c.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$company_id]);
} else {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
}

$results = $stmt->fetchAll();

// Prepare data for the PDF report
$data = [];
foreach ($results as $row) {
    $data[] = [
        'Company Name' => $row['company_name'],
        'Internship Title' => $row['title'],
        'Location' => $row['location'],
        'Start Date' => $row['start_date'],
        'End Date' => $row['end_date'],
        'Status' => $row['status'],
        'Applications' => $row['applications_count']
    ];
}

// Define headers for the table
$headers = ['Company Name', 'Internship Title', 'Location', 'Start Date', 'End Date', 'Status', 'Applications'];

// Log the report generation
logAction('Generate Company Report', 'Company ID: ' . ($company_id ?: 'All'));

// Create the PDF report
createPdfReport('Company Internship Participation Report', $data, $headers);
?>