<?php
require_once '../includes/auth_check.php';
requireRole('admin');

$error_message = '';
$success_message = '';

// Handle delete internship
if (isset($_GET['delete_id'])) {
    $internship_id = $_GET['delete_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM internships WHERE id = ?");
        $result = $stmt->execute([$internship_id]);
        
        if ($result) {
            $success_message = 'Internship deleted successfully.';
        } else {
            $error_message = 'Error deleting internship.';
        }
    } catch(PDOException $e) {
        $error_message = 'Error deleting internship: ' . $e->getMessage();
    }
}

// Handle update internship status
if (isset($_POST['update_status'])) {
    $internship_id = $_POST['internship_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE internships SET status = ? WHERE id = ?");
        $result = $stmt->execute([$new_status, $internship_id]);
        
        if ($result) {
            $success_message = 'Internship status updated successfully.';
        } else {
            $error_message = 'Error updating internship status.';
        }
    } catch(PDOException $e) {
        $error_message = 'Error updating internship status: ' . $e->getMessage();
    }
}

// Get all internships with company information
try {
    $stmt = $pdo->query("
        SELECT i.*, c.company_name, c.industry
        FROM internships i
        JOIN companies c ON i.company_id = c.id
        ORDER BY i.created_at DESC
    ");
    $internships = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = 'Error fetching internships: ' . $e->getMessage();
    $internships = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Internships</h1>
                </div>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success_message): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <?php if (empty($internships)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-briefcase" style="font-size: 3rem; color: #ccc;"></i>
                                <h5 class="mt-3">No internships found</h5>
                                <p class="text-muted">There are no internships in the system.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Company</th>
                                            <th>Industry</th>
                                            <th>Location</th>
                                            <th>Duration</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Deadline</th>
                                            <th>Positions</th>
                                            <th>Stipend</th>
                                            <th>Status</th>
                                            <th>Applications</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($internships as $internship): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($internship['title']); ?></td>
                                                <td><?php echo htmlspecialchars($internship['company_name']); ?></td>
                                                <td><?php echo htmlspecialchars($internship['industry'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($internship['location']); ?></td>
                                                <td><?php echo htmlspecialchars($internship['duration']); ?> weeks</td>
                                                <td><?php echo date('M j, Y', strtotime($internship['start_date'])); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($internship['end_date'])); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($internship['application_deadline'])); ?></td>
                                                <td><?php echo $internship['positions_available']; ?></td>
                                                <td><?php echo $internship['stipend'] ? '$' . number_format($internship['stipend'], 2) : 'Not specified'; ?></td>
                                                <td>
                                                    <form method="POST" class="d-inline" action="">
                                                        <input type="hidden" name="update_status" value="1">
                                                        <input type="hidden" name="internship_id" value="<?php echo $internship['id']; ?>">
                                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                            <option value="active" <?php echo $internship['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                            <option value="inactive" <?php echo $internship['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                            <option value="filled" <?php echo $internship['status'] === 'filled' ? 'selected' : ''; ?>>Filled</option>
                                                            <option value="failed" <?php echo $internship['status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                                            <option value="completed" <?php echo $internship['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                            <option value="cancelled" <?php echo $internship['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                        </select>
                                                    </form>
                                                </td>
                                                <td>
                                                    <?php
                                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE internship_id = ?");
                                                    $stmt->execute([$internship['id']]);
                                                    echo $stmt->fetchColumn();
                                                    ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="view_internship.php?id=<?php echo $internship['id']; ?>" class="btn btn-sm btn-outline-primary" title="View Details">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="?delete_id=<?php echo $internship['id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete Internship" onclick="return confirm('Are you sure you want to delete this internship? This action cannot be undone.')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

<?php include '../includes/footer.php'; ?>