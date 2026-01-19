<?php
require_once 'db.php';

// Simple HTML to PDF converter using DOMPDF approach (since TCPDF installation can be complex)
// For this implementation, I'll create a function that generates PDF using fpdf library

// First, let me check if we have fpdf installed or need to create our own basic solution
// Since we can't assume external libraries are installed, I'll create a basic PDF generator

function generateStudentInternshipReport($pdo, $student_id = null) {
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="student_internship_report_' . date('Y-m-d') . '.pdf"');
    
    // For this implementation, I'll create a workaround since we need to install FPDF/TCPDF
    // Let me create a temporary HTML report and suggest conversion to PDF
    
    ob_start();
    
    echo '<!DOCTYPE html>';
    echo '<html>';
    echo '<head>';
    echo '<title>Student Internship Report</title>';
    echo '<style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 20px; }
        .logo { width: 100px; height: auto; margin-bottom: 10px; }
        .report-title { font-size: 24px; margin: 10px 0; color: #333; }
        .generated-date { font-size: 14px; color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
    </style>';
    echo '</head>';
    echo '<body>';
    
    echo '<div class="header">';
    echo '<h1 class="report-title">Student Internship Report</h1>';
    echo '<div class="generated-date">Generated on: ' . date('Y-m-d H:i:s') . '</div>';
    echo '</div>';
    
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
    
    echo '<table>';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Student Name</th>';
    echo '<th>Email</th>';
    echo '<th>Internship Title</th>';
    echo '<th>Location</th>';
    echo '<th>Start Date</th>';
    echo '<th>End Date</th>';
    echo '<th>Status</th>';
    echo '<th>Applied At</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($results as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['email']) . '</td>';
        echo '<td>' . htmlspecialchars($row['internship_title']) . '</td>';
        echo '<td>' . htmlspecialchars($row['location']) . '</td>';
        echo '<td>' . htmlspecialchars($row['start_date']) . '</td>';
        echo '<td>' . htmlspecialchars($row['end_date']) . '</td>';
        echo '<td>' . htmlspecialchars($row['application_status']) . '</td>';
        echo '<td>' . htmlspecialchars($row['applied_at']) . '</td>';
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
    
    echo '<div class="footer">';
    echo '<p>Internship Management System - Generated Report</p>';
    echo '</div>';
    
    echo '</body>';
    echo '</html>';
    
    $html_content = ob_get_clean();
    
    // For a real implementation, we would convert this HTML to PDF using TCPDF or FPDF
    // For now, let's create a placeholder function that would normally generate the PDF
    // Since we can't assume PDF libraries are installed, I'll create a fallback
    
    // For demonstration purposes, I'll simulate a PDF generation
    // In a real scenario, we would need to install TCPDF or FPDF
    
    // Let's try to include FPDF if it exists, otherwise provide a simple solution
    if (@include_once('fpdf/fpdf.php')) {
        // Use FPDF if available
        $pdf = new FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial','B',16);
        $pdf->Cell(40,10,'Student Internship Report');
        $pdf->Ln();
        $pdf->SetFont('Arial','',12);
        $pdf->Cell(40,10,'Generated on: ' . date('Y-m-d H:i:s'));
        $pdf->Ln(10);
        
        // Add table headers
        $pdf->SetFont('Arial','B',10);
        $pdf->Cell(40,10,'Student Name',1);
        $pdf->Cell(30,10,'Email',1);
        $pdf->Cell(50,10,'Internship',1);
        $pdf->Cell(30,10,'Location',1);
        $pdf->Cell(25,10,'Start',1);
        $pdf->Cell(25,10,'End',1);
        $pdf->Cell(20,10,'Status',1);
        $pdf->Ln();
        
        // Add data
        $pdf->SetFont('Arial','',10);
        foreach ($results as $row) {
            $pdf->Cell(40,10,substr($row['first_name'] . ' ' . $row['last_name'], 0, 20),1);
            $pdf->Cell(30,10,substr($row['email'], 0, 20),1);
            $pdf->Cell(50,10,substr($row['internship_title'], 0, 25),1);
            $pdf->Cell(30,10,$row['location'],1);
            $pdf->Cell(25,10,$row['start_date'],1);
            $pdf->Cell(25,10,$row['end_date'],1);
            $pdf->Cell(20,10,$row['application_status'],1);
            $pdf->Ln();
        }
        
        $pdf->Output('D', 'student_internship_report_' . date('Y-m-d') . '.pdf');
    } else {
        // Since FPDF is not available, we'll output a HTML page that can be printed as PDF
        // Or create a basic implementation using wkhtmltopdf if available
        echo $html_content;
        exit(); // Stop here to prevent further execution
    }
}

function generateCompanyInternshipReport($pdo, $company_id = null) {
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="company_internship_report_' . date('Y-m-d') . '.pdf"');
    
    ob_start();
    
    echo '<!DOCTYPE html>';
    echo '<html>';
    echo '<head>';
    echo '<title>Company Internship Participation Report</title>';
    echo '<style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 20px; }
        .report-title { font-size: 24px; margin: 10px 0; color: #333; }
        .generated-date { font-size: 14px; color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
    </style>';
    echo '</head>';
    echo '<body>';
    
    echo '<div class="header">';
    echo '<h1 class="report-title">Company Internship Participation Report</h1>';
    echo '<div class="generated-date">Generated on: ' . date('Y-m-d H:i:s') . '</div>';
    echo '</div>';
    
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
    
    echo '<table>';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Company Name</th>';
    echo '<th>Internship Title</th>';
    echo '<th>Location</th>';
    echo '<th>Start Date</th>';
    echo '<th>End Date</th>';
    echo '<th>Status</th>';
    echo '<th>Applications</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($results as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['company_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['title']) . '</td>';
        echo '<td>' . htmlspecialchars($row['location']) . '</td>';
        echo '<td>' . htmlspecialchars($row['start_date']) . '</td>';
        echo '<td>' . htmlspecialchars($row['end_date']) . '</td>';
        echo '<td>' . htmlspecialchars($row['status']) . '</td>';
        echo '<td>' . htmlspecialchars($row['applications_count']) . '</td>';
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
    
    echo '<div class="footer">';
    echo '<p>Internship Management System - Generated Report</p>';
    echo '</div>';
    
    echo '</body>';
    echo '</html>';
    
    $html_content = ob_get_clean();
    
    echo $html_content;
    exit();
}

function generateAttendanceSummaryReport($pdo, $student_id = null) {
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="attendance_summary_report_' . date('Y-m-d') . '.pdf"');
    
    ob_start();
    
    echo '<!DOCTYPE html>';
    echo '<html>';
    echo '<head>';
    echo '<title>Attendance Summary Report</title>';
    echo '<style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 20px; }
        .report-title { font-size: 24px; margin: 10px 0; color: #333; }
        .generated-date { font-size: 14px; color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
    </style>';
    echo '</head>';
    echo '<body>';
    
    echo '<div class="header">';
    echo '<h1 class="report-title">Attendance Summary Report</h1>';
    echo '<div class="generated-date">Generated on: ' . date('Y-m-d H:i:s') . '</div>';
    echo '</div>';
    
    // Query to get attendance data
    $sql = "SELECT s.first_name, s.last_name, i.title as internship_title, a.attendance_date as date, a.status, a.remarks as notes, a.created_at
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
    
    echo '<table>';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Student Name</th>';
    echo '<th>Internship</th>';
    echo '<th>Date</th>';
    echo '<th>Status</th>';
    echo '<th>Notes</th>';
    echo '<th>Recorded At</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($results as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['internship_title']) . '</td>';
        echo '<td>' . htmlspecialchars($row['date']) . '</td>';
        echo '<td>' . htmlspecialchars($row['status']) . '</td>';
        echo '<td>' . htmlspecialchars($row['notes']) . '</td>';
        echo '<td>' . htmlspecialchars($row['created_at']) . '</td>';
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
    
    echo '<div class="footer">';
    echo '<p>Internship Management System - Generated Report</p>';
    echo '</div>';
    
    echo '</body>';
    echo '</html>';
    
    $html_content = ob_get_clean();
    
    echo $html_content;
    exit();
}

function generatePerformanceEvaluationReport($pdo, $student_id = null) {
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="performance_evaluation_report_' . date('Y-m-d') . '.pdf"');
    
    ob_start();
    
    echo '<!DOCTYPE html>';
    echo '<html>';
    echo '<head>';
    echo '<title>Internship Performance & Evaluation Report</title>';
    echo '<style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 20px; }
        .report-title { font-size: 24px; margin: 10px 0; color: #333; }
        .generated-date { font-size: 14px; color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
    </style>';
    echo '</head>';
    echo '<body>';
    
    echo '<div class="header">';
    echo '<h1 class="report-title">Internship Performance & Evaluation Report</h1>';
    echo '<div class="generated-date">Generated on: ' . date('Y-m-d H:i:s') . '</div>';
    echo '</div>';
    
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
    
    echo '<table>';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Student Name</th>';
    echo '<th>Internship</th>';
    echo '<th>Evaluation Type</th>';
    echo '<th>Score</th>';
    echo '<th>Feedback</th>';
    echo '<th>Evaluated At</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($results as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['internship_title']) . '</td>';
        echo '<td>' . htmlspecialchars($row['evaluation_type']) . '</td>';
        echo '<td>' . htmlspecialchars($row['score']) . '</td>';
        echo '<td>' . htmlspecialchars($row['feedback']) . '</td>';
        echo '<td>' . htmlspecialchars($row['evaluated_at']) . '</td>';
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
    
    echo '<div class="footer">';
    echo '<p>Internship Management System - Generated Report</p>';
    echo '</div>';
    
    echo '</body>';
    echo '</html>';
    
    $html_content = ob_get_clean();
    
    echo $html_content;
    exit();
}

// Function to create a more robust PDF using HTML2PDF approach
function createPdfReport($title, $data, $headers) {
    // Since we can't assume PDF libraries are installed, we'll create an HTML report
    // that can be easily converted to PDF by the browser's print functionality
    
    header('Content-Type: text/html');
    header('Content-Disposition: inline; filename="' . str_replace(' ', '_', strtolower($title)) . '_' . date('Y-m-d') . '.html"');
    
    echo '<!DOCTYPE html>';
    echo '<html>';
    echo '<head>';
    echo '<title>' . htmlspecialchars($title) . '</title>';
    echo '<style>
        @media print {
            body { margin: 0; }
            .print-btn { display: none; }
        }
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .report-title { font-size: 24px; margin: 10px 0; color: #333; }
        .generated-date { font-size: 14px; color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; border-top: 1px solid #ccc; padding-top: 10px; }
        .print-btn { background-color: #007bff; color: white; padding: 10px 20px; border: none; cursor: pointer; margin-bottom: 20px; }
        .print-btn:hover { background-color: #0056b3; }
    </style>';
    echo '</head>';
    echo '<body>';
    
    echo '<button class="print-btn" onclick="window.print()">Print as PDF</button>';
    
    echo '<div class="header">';
    echo '<h1 class="report-title">' . htmlspecialchars($title) . '</h1>';
    echo '<div class="generated-date">Generated on: ' . date('Y-m-d H:i:s') . '</div>';
    echo '</div>';
    
    echo '<table>';
    echo '<thead>';
    echo '<tr>';
    foreach ($headers as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
    
    echo '<div class="footer">';
    echo '<p>Internship Management System - Generated Report</p>';
    echo '</div>';
    
    echo '</body>';
    echo '</html>';
    
    exit();
}
?>