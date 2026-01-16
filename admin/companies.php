<?php
require_once '../includes/auth_check.php';
requireRole('admin');

$error_message = '';
$success_message = '';

// Handle approve/reject company
if (isset($_GET['approve_id']) || isset($_GET['reject_id'])) {
    $company_id = isset($_GET['approve_id']) ? $_GET['approve_id'] : $_GET['reject_id'];
    $new_status = isset($_GET['approve_id']) ? 'approved' : 'rejected';
    
    try {
        $stmt = $pdo->prepare("UPDATE companies SET status = ? WHERE id = ?");
        $result = $stmt->execute([$new_status, $company_id]);
        
        if ($result) {
            // Also update the user's is_approved status
            $stmt = $pdo->prepare("SELECT user_id FROM companies WHERE id = ?");
            $stmt->execute([$company_id]);
            $company = $stmt->fetch();
            
            if ($company) {
                $stmt = $pdo->prepare("UPDATE users SET is_approved = ? WHERE id = ?");
                $stmt->execute([$new_status === 'approved', $company['user_id']]);
            }
            
            $success_message = 'Company ' . $new_status . ' successfully.';
        } else {
            $error_message = 'Error updating company status.';
        }
    } catch(PDOException $e) {
        $error_message = 'Error updating company status: ' . $e->getMessage();
    }
}

// Handle delete company
if (isset($_GET['delete_id'])) {
    $company_id = $_GET['delete_id'];
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Get user_id from company record
        $stmt = $pdo->prepare("SELECT user_id FROM companies WHERE id = ?");
        $stmt->execute([$company_id]);
        $company = $stmt->fetch();
        
        if ($company) {
            // Delete company record (this will cascade delete the user due to foreign key)
            $stmt = $pdo->prepare("DELETE FROM companies WHERE id = ?");
            $result = $stmt->execute([$company_id]);
            
            if ($result) {
                $pdo->commit();
                $success_message = 'Company deleted successfully.';
            } else {
                $pdo->rollback();
                $error_message = 'Error deleting company.';
            }
        } else {
            $pdo->rollback();
            $error_message = 'Company not found.';
        }
    } catch(PDOException $e) {
        $pdo->rollback();
        $error_message = 'Error deleting company: ' . $e->getMessage();
    }
}

// Get all companies
try {
    $stmt = $pdo->query("
        SELECT c.*, u.email, u.created_at as user_created_at, u.is_approved
        FROM companies c
        JOIN users u ON c.user_id = u.id
        ORDER BY u.created_at DESC
    ");
    $companies = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = 'Error fetching companies: ' . $e->getMessage();
    $companies = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Companies</h1>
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
                        <?php if (empty($companies)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-building" style="font-size: 3rem; color: #ccc;"></i>
                                <h5 class="mt-3">No companies found</h5>
                                <p class="text-muted">There are no registered companies in the system.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Company Name</th>
                                            <th>Industry</th>
                                            <th>Location</th>
                                            <th>Email</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($companies as $company): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($company['company_name'] ?? ''); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($company['industry'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($company['location'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($company['email'] ?? ''); ?></td>
                                                <td>
                                                    <span class="badge <?php echo ($company['status'] ?? '') === 'approved' ? 'bg-success' : (($company['status'] ?? '') === 'pending' ? 'bg-warning' : 'bg-danger'); ?>">
                                                        <?php echo ucfirst($company['status'] ?? ''); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="view_company.php?id=<?php echo $company['id'] ?? ''; ?>" class="btn btn-sm btn-outline-primary" title="View Profile">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <?php if (($company['status'] ?? '') === 'pending'): ?>
                                                            <a href="?approve_id=<?php echo $company['id'] ?? ''; ?>" class="btn btn-sm btn-outline-success" title="Approve" onclick="return confirm('Are you sure you want to approve this company?')">
                                                                <i class="bi bi-check"></i>
                                                            </a>
                                                            <a href="?reject_id=<?php echo $company['id'] ?? ''; ?>" class="btn btn-sm btn-outline-danger" title="Reject" onclick="return confirm('Are you sure you want to reject this company?')">
                                                                <i class="bi bi-x"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="?delete_id=<?php echo $company['id'] ?? ''; ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this company?')">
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