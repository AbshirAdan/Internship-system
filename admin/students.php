<?php
require_once '../includes/auth_check.php';
requireRole('admin');

$error_message = '';
$success_message = '';

// Handle delete student
if (isset($_GET['delete_id'])) {
    $student_id = $_GET['delete_id'];
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Get user_id from student record
        $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        
        if ($student) {
            // Delete student record (this will cascade delete the user due to foreign key)
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $result = $stmt->execute([$student_id]);
            
            if ($result) {
                $pdo->commit();
                $success_message = 'Student deleted successfully.';
            } else {
                $pdo->rollback();
                $error_message = 'Error deleting student.';
            }
        } else {
            $pdo->rollback();
            $error_message = 'Student not found.';
        }
    } catch(PDOException $e) {
        $pdo->rollback();
        $error_message = 'Error deleting student: ' . $e->getMessage();
    }
}

// Get all students
try {
    $stmt = $pdo->query("
        SELECT s.*, u.email, u.created_at as user_created_at
        FROM students s
        JOIN users u ON s.user_id = u.id
        ORDER BY u.created_at DESC
    ");
    $students = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = 'Error fetching students: ' . $e->getMessage();
    $students = [];
}
?>

<?php include '../includes/header.php'; ?>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Students</h1>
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
                        <?php if (empty($students)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-people" style="font-size: 3rem; color: #ccc;"></i>
                                <h5 class="mt-3">No students found</h5>
                                <p class="text-muted">There are no registered students in the system.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Birth Year</th>
                                            <th>Registration Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                <td><?php echo htmlspecialchars($student['birth_year']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($student['user_created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="view_student.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-outline-primary" title="View Profile">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="?delete_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this student?')">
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