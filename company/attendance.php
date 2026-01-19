<?php
require_once '../includes/auth_check.php';
requireRole('company');

$error_message = '';
$success_message = '';

// Get internships owned by this company
try {
    $stmt = $pdo->prepare("SELECT id, title FROM internships WHERE company_id = ? ORDER BY title");
    $stmt->execute([$user_info['id']]);
    $internships = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching internships: " . $e->getMessage());
}

$selected_internship_id = $_GET['internship_id'] ?? ($internships[0]['id'] ?? null);
$attendance_date = $_GET['attendance_date'] ?? date('Y-m-d');

// Fetch students assigned to selected internship
$students = [];
if ($selected_internship_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.id as student_id, s.first_name, s.last_name, a.id as application_id,
                   (SELECT status FROM attendance WHERE student_id = s.id AND internship_id = ? AND attendance_date = ?) as current_status,
                   (SELECT remarks FROM attendance WHERE student_id = s.id AND internship_id = ? AND attendance_date = ?) as current_remarks
            FROM students s
            JOIN applications a ON s.id = a.student_id
            WHERE a.internship_id = ? AND a.status = 'accepted'
            ORDER BY s.last_name, s.first_name
        ");
        $stmt->execute([$selected_internship_id, $attendance_date, $selected_internship_id, $attendance_date, $selected_internship_id]);
        $students = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error_message = "Error fetching students: " . $e->getMessage();
    }
}

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $date = $_POST['attendance_date'];
    $internship_id = $_POST['internship_id'];
    $attendance_data = $_POST['attendance'] ?? []; // student_id => ['status' => 'present/absent', 'remarks' => '...']

    if (!$date || !$internship_id) {
        $error_message = "Please select date and internship.";
    } else {
        $pdo->beginTransaction();
        try {
            foreach ($attendance_data as $student_id => $data) {
                $status = $data['status'] ?? 'absent';
                $remarks = trim($data['remarks'] ?? '');

                // Check for existing record
                $stmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND internship_id = ? AND attendance_date = ?");
                $stmt->execute([$student_id, $internship_id, $date]);
                $existing = $stmt->fetch();

                if ($existing) {
                    $stmt = $pdo->prepare("UPDATE attendance SET status = ?, remarks = ?, marked_by = ? WHERE id = ?");
                    $stmt->execute([$status, $remarks, $_SESSION['user_id'], $existing['id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO attendance (student_id, internship_id, company_id, attendance_date, status, remarks, marked_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$student_id, $internship_id, $user_info['id'], $date, $status, $remarks, $_SESSION['user_id']]);
                }
            }
            $pdo->commit();
            $success_message = "Attendance saved successfully for " . date('M d, Y', strtotime($date));
            
            // Refresh student data after save
            $stmt = $pdo->prepare("
                SELECT s.id as student_id, s.first_name, s.last_name, a.id as application_id,
                       (SELECT status FROM attendance WHERE student_id = s.id AND internship_id = ? AND attendance_date = ?) as current_status,
                       (SELECT remarks FROM attendance WHERE student_id = s.id AND internship_id = ? AND attendance_date = ?) as current_remarks
                FROM students s
                JOIN applications a ON s.id = a.student_id
                WHERE a.internship_id = ? AND a.status = 'accepted'
                ORDER BY s.last_name, s.first_name
            ");
            $stmt->execute([$selected_internship_id, $date, $selected_internship_id, $date, $selected_internship_id]);
            $students = $stmt->fetchAll();
            $attendance_date = $date;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 mb-0 text-primary fw-bold">
            <i class="bi bi-calendar-check me-2"></i>Daily Attendance Management
        </h2>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Selection Filters -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form method="GET" id="filterForm" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-bold small text-uppercase">Select Internship</label>
                    <select name="internship_id" class="form-select border-2" onchange="this.form.submit()">
                        <?php foreach ($internships as $intern): ?>
                            <option value="<?php echo $intern['id']; ?>" <?php echo $selected_internship_id == $intern['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($intern['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small text-uppercase">Attendance Date</label>
                    <input type="date" name="attendance_date" class="form-control border-2" value="<?php echo $attendance_date; ?>" onchange="this.form.submit()">
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-outline-primary w-100 rounded-pill" onclick="window.location.href='attendance.php'">
                        <i class="bi bi-arrow-clockwise me-2"></i>Reset View
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Attendance Sheet -->
    <?php if ($selected_internship_id && !empty($students)): ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 border-0">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title text-dark fw-bold mb-0">Students List (<?php echo count($students); ?>)</h5>
                    <div class="text-muted small">Mark attendance for <?php echo date('F d, Y', strtotime($attendance_date)); ?></div>
                </div>
            </div>
            <div class="card-body p-0">
                <form method="POST">
                    <input type="hidden" name="attendance_date" value="<?php echo $attendance_date; ?>">
                    <input type="hidden" name="internship_id" value="<?php echo $selected_internship_id; ?>">
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4">Student Name</th>
                                    <th class="text-center">Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                                            <div class="small text-muted">ID: #<?php echo $student['student_id']; ?></div>
                                        </td>
                                        <td class="text-center" style="width: 250px;">
                                            <div class="btn-group w-100" role="group">
                                                <input type="radio" class="btn-check" name="attendance[<?php echo $student['student_id']; ?>][status]" 
                                                       id="p_<?php echo $student['student_id']; ?>" value="present" 
                                                       <?php echo $student['current_status'] === 'present' || !$student['current_status'] ? 'checked' : ''; ?>>
                                                <label class="btn btn-outline-success border-2 py-2" for="p_<?php echo $student['student_id']; ?>">
                                                    <i class="bi bi-check-circle me-1"></i> Present
                                                </label>

                                                <input type="radio" class="btn-check" name="attendance[<?php echo $student['student_id']; ?>][status]" 
                                                       id="a_<?php echo $student['student_id']; ?>" value="absent"
                                                       <?php echo $student['current_status'] === 'absent' ? 'checked' : ''; ?>>
                                                <label class="btn btn-outline-danger border-2 py-2" for="a_<?php echo $student['student_id']; ?>">
                                                    <i class="bi bi-x-circle me-1"></i> Absent
                                                </label>
                                            </div>
                                        </td>
                                        <td class="pe-4">
                                            <input type="text" name="attendance[<?php echo $student['student_id']; ?>][remarks]" 
                                                   class="form-control border-2" placeholder="Optional remarks..." 
                                                   value="<?php echo htmlspecialchars($student['current_remarks'] ?? ''); ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="p-4 bg-light border-top text-end">
                        <button type="submit" name="save_attendance" class="btn btn-primary btn-lg rounded-pill px-5 shadow-sm">
                            <i class="bi bi-cloud-upload me-2"></i>Save All Attendance
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php elseif ($selected_internship_id): ?>
        <div class="card border-0 shadow-sm rounded-4 py-5 text-center">
            <div class="card-body">
                <i class="bi bi-people fs-1 text-muted opacity-25 d-block mb-3"></i>
                <h5 class="fw-bold">No Students Assigned</h5>
                <p class="text-muted">There are no accepted students for this internship yet.</p>
                <a href="applicants.php" class="btn btn-primary rounded-pill px-4">Review Applications</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
    .rounded-4 { border-radius: 1rem !important; }
    .border-2 { border-width: 2px !important; }
    .btn-check:checked + .btn-outline-success { background-color: #d1e7dd; color: #0f5132; border-color: #198754; }
    .btn-check:checked + .btn-outline-danger { background-color: #f8d7da; color: #842029; border-color: #dc3545; }
    .table td { border-bottom: 1px solid #f8f9fa; }
</style>

<?php require_once '../includes/footer.php'; ?>