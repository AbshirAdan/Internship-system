<?php
require_once '../includes/auth_check.php';
requireRole('admin');

$company_id = $_GET['id'] ?? 0;

if (!$company_id) {
    header('Location: companies.php');
    exit();
}

// Get company details
$stmt = $pdo->prepare("
    SELECT c.*, u.email, u.created_at as user_created_at, u.is_approved
    FROM companies c
    JOIN users u ON c.user_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$company_id]);
$company = $stmt->fetch();

if (!$company) {
    header('Location: companies.php');
    exit();
}

// Get company internships
$stmt = $pdo->prepare("
    SELECT i.*, COUNT(a.id) as application_count
    FROM internships i
    LEFT JOIN applications a ON i.id = a.internship_id
    WHERE i.company_id = ?
    GROUP BY i.id
    ORDER BY i.created_at DESC
");
$stmt->execute([$company_id]);
$internships = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Company - Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content-inner">
        <div class="col-12 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Company Profile</h1>
                <a href="companies.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Companies
                </a>
            </div>

            <!-- Company Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title">Company Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 text-center mb-3">
                            <div class="border rounded p-3">
                                <i class="bi bi-building" style="font-size: 5rem;"></i>
                                <p class="mt-2 mb-0"><strong><?php echo htmlspecialchars($company['company_name']); ?></strong></p>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%"><strong>Email:</strong></td>
                                    <td><?php echo htmlspecialchars($company['email']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Industry:</strong></td>
                                    <td><?php echo htmlspecialchars($company['industry'] ?: 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Location:</strong></td>
                                    <td><?php echo htmlspecialchars($company['location'] ?: 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Years in Business:</strong></td>
                                    <td><?php echo htmlspecialchars($company['years_active'] ?: 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <span class="badge <?php echo $company['status'] === 'approved' ? 'bg-success' : ($company['status'] === 'pending' ? 'bg-warning' : 'bg-danger'); ?>">
                                            <?php echo ucfirst($company['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Registration Date:</strong></td>
                                    <td><?php echo date('M j, Y', strtotime($company['user_created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Description:</strong></td>
                                    <td><?php echo nl2br(htmlspecialchars($company['description'] ?: 'N/A')); ?></td>
                                </tr>
                            </table>

                            <?php if ($company['document']): 
                                $doc_path = $company['document'];
                                $file_ext = strtolower(pathinfo($doc_path, PATHINFO_EXTENSION));
                                $icon = match($file_ext) {
                                    'pdf' => 'bi-file-earmark-pdf text-danger',
                                    'doc', 'docx' => 'bi-file-earmark-word text-primary',
                                    'jpg', 'jpeg', 'png' => 'bi-file-earmark-image text-success',
                                    default => 'bi-file-earmark-check text-primary'
                                };
                                // Handle legacy path storage if needed
                                $doc_url = (strpos($doc_path, '../') === 0) ? $doc_path : '../uploads/documents/' . $doc_path;
                            ?>
                                <div class="mt-4 p-4 border rounded-3 bg-light shadow-sm">
                                    <h6 class="fw-bold d-flex align-items-center mb-3">
                                        <i class="bi <?php echo $icon; ?> fs-4 me-2"></i>
                                        Verification Document (<?php echo strtoupper($file_ext); ?>)
                                    </h6>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="<?php echo htmlspecialchars($doc_url); ?>" target="_blank" class="btn btn-primary shadow-sm px-4">
                                            <i class="bi bi-eye me-2"></i> View Full Document
                                        </a>
                                        <a href="<?php echo htmlspecialchars($doc_url); ?>" download class="btn btn-outline-dark shadow-sm px-4">
                                            <i class="bi bi-download me-2"></i> Download File
                                        </a>
                                    </div>
                                    <div class="mt-3 small text-muted">
                                        <i class="bi bi-info-circle me-1"></i> File: <?php echo htmlspecialchars(basename($doc_path)); ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="mt-4 p-4 border rounded-3 bg-light-subtle">
                                    <p class="text-muted mb-0">
                                        <i class="bi bi-exclamation-circle me-2"></i> No verification document uploaded.
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Company Internships -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Posted Internships</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($internships)): ?>
                        <p class="text-muted">No internships posted by this company.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Location</th>
                                        <th>Duration</th>
                                        <th>Start Date</th>
                                        <th>Applications</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($internships as $internship): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($internship['title']); ?></td>
                                            <td><?php echo htmlspecialchars($internship['location']); ?></td>
                                            <td><?php echo htmlspecialchars($internship['duration']); ?> weeks</td>
                                            <td><?php echo date('M j, Y', strtotime($internship['start_date'])); ?></td>
                                            <td><?php echo $internship['application_count']; ?></td>
                                            <td>
                                                <span class="badge <?php echo $internship['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                                    <?php echo ucfirst($internship['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>