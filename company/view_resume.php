<?php
require_once '../includes/auth_check.php';
requireAnyRole(['company', 'admin']);

$app_id = $_GET['id'] ?? 0;

if (!$app_id) {
    header('Location: applicants.php');
    exit();
}

// Get application details and ensure it belongs to this company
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
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}

$file_ext = strtolower(pathinfo($app['resume_file'], PATHINFO_EXTENSION));
// Use the new viewer script for consistent file delivery
$viewer_url = "view_resume_file.php?id=" . $app_id;
$is_modal = isset($_GET['modal']) && $_GET['modal'] == 1;
?>

<?php if (!$is_modal) include '../includes/header.php'; else { ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background: transparent; padding: 0 !important; margin: 0 !important; overflow: hidden; }
        .card { border: none !important; border-radius: 0 !important; height: 100vh !important; }
        .card-body { padding: 0 !important; }
    </style>
</head>
<body>
<?php } ?>

<?php if (!$is_modal): ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="applicants.php">Applicants</a></li>
                    <li class="breadcrumb-item active" aria-current="page">View Resume</li>
                </ol>
            </nav>
            <h2 class="h3 mb-0 text-primary">Resume: <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></h2>
            <p class="text-muted mb-0">Applied for: <strong><?php echo htmlspecialchars($app['internship_title']); ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo $viewer_url; ?>&download=1" class="btn btn-primary shadow-sm" download>
                <i class="bi bi-download me-2"></i> Download Resume
            </a>
            <a href="applicants.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-2"></i> Back to Applicants
            </a>
        </div>
    </div>
<?php endif; ?>

    <div class="card shadow border-0 overflow-hidden">
        <div class="card-body p-0" style="<?php echo $is_modal ? 'height: 100vh;' : 'height: calc(100vh - 250px); min-height: 600px;'; ?> background-color: #f8f9fa;">
            <?php if ($file_ext === 'pdf'): ?>
                <iframe src="<?php echo $viewer_url; ?>" width="100%" height="100%" style="border: none;"></iframe>
            <?php elseif (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                <div class="d-flex align-items-center justify-content-center h-100 p-4">
                    <img src="<?php echo $viewer_url; ?>" class="img-fluid shadow-sm" style="max-height: 100%; border: 1px solid #dee2e6;" alt="Resume Image">
                </div>
            <?php elseif (in_array($file_ext, ['doc', 'docx'])): ?>
                <div class="d-flex flex-column align-items-center justify-content-center h-100 text-center p-5">
                    <i class="bi bi-file-earmark-word text-primary mb-3" style="font-size: 5rem;"></i>
                    <h4 class="mb-3">Word Document (<?php echo strtoupper($file_ext); ?>)</h4>
                    <p class="text-muted mb-4" style="max-width: 500px;">Direct browser preview for Word documents is not possible for privacy and technical reasons. Please download the file to view it on your device.</p>
                    <div class="d-flex gap-3">
                        <a href="<?php echo $viewer_url; ?>" download class="btn btn-primary btn-lg px-4">
                            <i class="bi bi-download me-2"></i> Download Document
                        </a>
                        <a href="https://view.officeapps.live.com/op/view.aspx?src=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . str_replace('view_resume.php', $viewer_url, $_SERVER['REQUEST_URI'])); ?>" target="_blank" class="btn btn-outline-primary btn-lg px-4">
                            <i class="bi bi-eye me-2"></i> Try View Online
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column align-items-center justify-content-center h-100 text-center p-5">
                    <i class="bi bi-file-earmark-text text-muted mb-3" style="font-size: 5rem;"></i>
                    <h4>File Format: <?php echo strtoupper($file_ext); ?></h4>
                    <p class="text-muted mb-4">A direct preview for this file type is not available.</p>
                    <a href="<?php echo $viewer_url; ?>" download class="btn btn-primary btn-lg">
                        <i class="bi bi-download me-2"></i> Download to View
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php if (!$is_modal): ?>
</div>

<style>
    .main-content { background-color: #f0f2f5; }
    .card { border-radius: 12px; }
    .breadcrumb-item a { text-decoration: none; color: #6c757d; }
    .breadcrumb-item a:hover { color: var(--bs-primary); }
</style>

<?php include '../includes/footer.php'; ?>
<?php else: ?>
</body>
</html>
<?php endif; ?>
