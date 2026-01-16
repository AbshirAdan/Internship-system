<?php
require_once '../includes/auth_check.php';

// Only admin can access this page
if ($role !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

// Get data for the report
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM students");
$stmt->execute();
$students_result = $stmt->get_result();
$students_count = $students_result->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM companies WHERE is_approved = 1");
$stmt->execute();
$companies_result = $stmt->get_result();
$companies_count = $companies_result->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM internships WHERE status = 'active'");
$stmt->execute();
$active_internships_result = $stmt->get_result();
$active_internships_count = $active_internships_result->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM internships WHERE status = 'completed'");
$stmt->execute();
$completed_internships_result = $stmt->get_result();
$completed_internships_count = $completed_internships_result->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM applications WHERE status = 'pending'");
$stmt->execute();
$pending_applications_result = $stmt->get_result();
$pending_applications_count = $pending_applications_result->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM applications WHERE status = 'accepted'");
$stmt->execute();
$accepted_applications_result = $stmt->get_result();
$accepted_applications_count = $accepted_applications_result->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM applications WHERE status = 'rejected'");
$stmt->execute();
$rejected_applications_result = $stmt->get_result();
$rejected_applications_count = $rejected_applications_result->fetch_assoc()['total'];

// Check if TCPDF is available or install it
if (!class_exists('TCPDF')) {
    // If TCPDF is not available, we'll create a simple HTML report that can be saved as PDF
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Internship System Report</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-bottom: 20px; }
            .summary-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
            .stat-card { border: 1px solid #ddd; padding: 15px; text-align: center; border-radius: 5px; background-color: #f8f9fa; }
            .stat-number { font-size: 2em; font-weight: bold; color: #007bff; }
            .stat-label { font-size: 0.9em; color: #666; }
            .section { margin: 20px 0; }
            .section h3 { color: #007bff; border-bottom: 1px solid #eee; padding-bottom: 5px; }
            table { width: 100%; border-collapse: collapse; margin: 10px 0; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Internship Management System Report</h1>
            <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
        
        <div class="summary-stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $students_count; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $companies_count; ?></div>
                <div class="stat-label">Total Companies</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $active_internships_count; ?></div>
                <div class="stat-label">Active Internships</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $completed_internships_count; ?></div>
                <div class="stat-label">Completed Internships</div>
            </div>
        </div>
        
        <div class="section">
            <h3>Application Statistics</h3>
            <table>
                <tr>
                    <th>Status</th>
                    <th>Count</th>
                </tr>
                <tr>
                    <td>Pending Applications</td>
                    <td><?php echo $pending_applications_count; ?></td>
                </tr>
                <tr>
                    <td>Accepted Applications</td>
                    <td><?php echo $accepted_applications_count; ?></td>
                </tr>
                <tr>
                    <td>Rejected Applications</td>
                    <td><?php echo $rejected_applications_count; ?></td>
                </tr>
            </table>
        </div>
        
        <div class="section">
            <h3>Top Companies by Student Assignments</h3>
            <table>
                <tr>
                    <th>Company Name</th>
                    <th>Student Count</th>
                </tr>
                <?php
                $stmt = $conn->prepare("SELECT c.company_name, COUNT(ia.id) as student_count 
                                       FROM companies c 
                                       LEFT JOIN internships i ON c.id = i.company_id 
                                       LEFT JOIN internship_assignments ia ON i.id = ia.internship_id 
                                       GROUP BY c.id, c.company_name 
                                       ORDER BY student_count DESC LIMIT 10");
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['company_name']) . "</td>";
                    echo "<td>" . $row['student_count'] . "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>
        
        <div class="section">
            <h3>Recent Applications (Last 30 Days)</h3>
            <table>
                <tr>
                    <th>Student</th>
                    <th>Internship</th>
                    <th>Status</th>
                    <th>Date Applied</th>
                </tr>
                <?php
                $stmt = $conn->prepare("SELECT s.first_name, s.last_name, i.title, a.status, a.applied_at
                                       FROM applications a
                                       JOIN students s ON a.student_id = s.id
                                       JOIN internships i ON a.internship_id = i.id
                                       WHERE a.applied_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                                       ORDER BY a.applied_at DESC
                                       LIMIT 10");
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                    echo "<td>" . ucfirst($row['status']) . "</td>";
                    echo "<td>" . $row['applied_at'] . "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>
    </body>
    </html>
    <?php
    $html_content = ob_get_clean();
    
    // Set headers for PDF download
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="internship_report_' . date('Y-m-d') . '.html"');
    echo $html_content;
} else {
    // Use TCPDF if available
    // This is a fallback approach if TCPDF is installed
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetTitle('Internship System Report');
    
    // Set margins
    $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
    $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('helvetica', 'B', 20);
    
    // Title
    $pdf->Cell(0, 15, 'Internship Management System Report', 0, 1, 'C');
    
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Ln(10);
    
    // Summary stats
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Summary Statistics', 0, 1);
    $pdf->SetFont('helvetica', '', 12);
    
    $pdf->Cell(0, 6, 'Total Students: ' . $students_count, 0, 1);
    $pdf->Cell(0, 6, 'Total Companies: ' . $companies_count, 0, 1);
    $pdf->Cell(0, 6, 'Active Internships: ' . $active_internships_count, 0, 1);
    $pdf->Cell(0, 6, 'Completed Internships: ' . $completed_internships_count, 0, 1);
    
    // Output the PDF
    $pdf->Output('internship_report_' . date('Y-m-d') . '.pdf', 'D');
}
?>