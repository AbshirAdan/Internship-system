<?php
require_once '../includes/auth_check.php';
requireRole('student');

// Ensure $user_info contains the student ID
if (!$user_info || !isset($user_info['id'])) {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $student = $stmt->fetch();
    $student_id = $student ? $student['id'] : 0;
} else {
    $student_id = $user_info['id'];
}

// Fetch user's applications
try {
    $stmt = $pdo->prepare("
        SELECT a.*, i.title as internship_title, c.company_name
        FROM applications a
        JOIN internships i ON a.internship_id = i.id
        JOIN companies c ON i.company_id = c.id
        WHERE a.student_id = ?
        ORDER BY a.applied_at DESC
    ");
    $stmt->execute([$student_id]);
    $applications = $stmt->fetchAll();
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 text-primary d-flex align-items-center">
            <i class="bi bi-journal-check me-2"></i>My Applications
        </h1>
        <a href="internships.php" class="btn btn-primary d-none d-sm-inline">
            <i class="bi bi-search me-2"></i>Browse Internships
        </a>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Internship</th>
                            <th>Company</th>
                            <th>Date Applied</th>
                            <th>Status</th>
                            <th class="text-center">Resume</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($applications)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                    <p class="mt-3 fs-5 text-muted">You haven't applied for any internships yet.</p>
                                    <a href="internships.php" class="btn btn-outline-primary mt-2">Start Browsing</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($applications as $app): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-dark"><?php echo htmlspecialchars($app['internship_title']); ?></td>
                                    <td><?php echo htmlspecialchars($app['company_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                                    <td>
                                        <?php
                                        $badge_class = 'bg-warning';
                                        if($app['status'] == 'accepted') $badge_class = 'bg-success';
                                        if($app['status'] == 'rejected') $badge_class = 'bg-danger';
                                        if($app['status'] == 'reviewed') $badge_class = 'bg-info text-dark';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?> rounded-pill px-3">
                                            <?php echo ucfirst($app['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="../company/view_resume_file.php?id=<?php echo $app['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="bi bi-file-earmark-text"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
