<?php
require_once '../includes/auth_check.php';
requireRole('company');

$error_message = '';
$success_message = '';

// Get assigned students for attendance tracking
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.first_name, s.last_name, i.id as internship_id, i.title as internship_title
        FROM students s
        JOIN applications a ON s.id = a.student_id
        JOIN internships i ON a.internship_id = i.id
        WHERE i.company_id = ? AND a.status = 'accepted'
        ORDER BY s.last_name, s.first_name
    ");
    $stmt->execute([$user_info['id']]);
    $assigned_students = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching assigned students: " . $e->getMessage();
    $assigned_students = [];
}

// Handle bulk attendance marking
if (isset($_POST['bulk_attendance'])) {
    $date = $_POST['date'];
    $attendance_data = $_POST['attendance'] ?? []; // Array of student_id => status (if checked)
    
    if (empty($date)) {
        $error_message = 'Please select a date.';
    } else {
        $pdo->beginTransaction();
        try {
            $count = 0;
            // Iterate through ALL assigned students to ensure those unchecked are marked absent
            foreach ($assigned_students as $student) {
                // Unique key for parsing
                $student_id = $student['id'];
                $internship_id = $student['internship_id'];
                // Check if this student was ticked in the form
                // The form uses name="attendance[student_id_internship_id]" value="present"
                $key = $student_id . '_' . $internship_id;
                $status = isset($attendance_data[$key]) ? 'present' : 'absent';
                
                // Check if record exists
                $stmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND internship_id = ? AND date = ?");
                $stmt->execute([$student_id, $internship_id, $date]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // Update
                    $stmt = $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?");
                    $stmt->execute([$status, $existing['id']]);
                } else {
                    // Insert
                    $stmt = $pdo->prepare("INSERT INTO attendance (student_id, internship_id, date, status) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$student_id, $internship_id, $date, $status]);
                }
                $count++;
            }
            $pdo->commit();
            $success_message = "Attendance recorded for $count students for " . date('M j, Y', strtotime($date));
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error_message = 'Error recording attendance: ' . $e->getMessage();
        }
    }
}

// Filter history
$filter_date = $_GET['filter_date'] ?? '';
$where_clause = "WHERE i.company_id = ?";
$params = [$user_info['id']];

if ($filter_date) {
    $where_clause .= " AND a.date = ?";
    $params[] = $filter_date;
}

// Get history
try {
    $query = "
        SELECT a.*, s.first_name, s.last_name, i.title as internship_title
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        JOIN internships i ON a.internship_id = i.id
        $where_clause
        ORDER BY a.date DESC, s.last_name ASC
        LIMIT 50
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $history_records = $stmt->fetchAll();
} catch (PDOException $e) {
    if (empty($error_message)) $error_message = "Error fetching history: " . $e->getMessage();
    $history_records = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management - Internship Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Attendance Management</h1>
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

                <div class="row">
                    <!-- Daily Attendance Sheet -->
                    <div class="col-12 mb-4">
                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Daily Attendance Sheet</h5>
                                <span class="text-muted small">Tick the box for Present students</span>
                            </div>
                            <div class="card-body">
                                <?php if (empty($assigned_students)): ?>
                                    <div class="text-center py-4">
                                        <p class="text-muted mb-0">No active students found to mark attendance for.</p>
                                    </div>
                                <?php else: ?>
                                    <form method="POST" action="">
                                        <input type="hidden" name="bulk_attendance" value="1">
                                        
                                        <div class="row mb-3 align-items-end">
                                            <div class="col-md-4">
                                                <label for="date" class="form-label fw-bold">Select Date</label>
                                                <input type="date" class="form-control" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                                            </div>
                                            <div class="col-md-8 text-end">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="markAll(true)">Mark All Present</button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="markAll(false)">Uncheck All</button>
                                            </div>
                                        </div>

                                        <div class="table-responsive border rounded">
                                            <table class="table table-hover mb-0 align-middle">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th style="width: 50px;">Status</th>
                                                        <th>Student Name</th>
                                                        <th>Internship</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($assigned_students as $student): ?>
                                                        <tr>
                                                            <td class="text-center">
                                                                <div class="form-check d-flex justify-content-center">
                                                                    <input class="form-check-input attendance-checkbox" type="checkbox" 
                                                                           name="attendance[<?php echo $student['id'] . '_' . $student['internship_id']; ?>]" 
                                                                           value="present" 
                                                                           id="check_<?php echo $student['id']; ?>"
                                                                           style="width: 1.5em; height: 1.5em; cursor: pointer;">
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <label class="form-check-label w-100 fw-bold" for="check_<?php echo $student['id']; ?>" style="cursor: pointer;">
                                                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                                </label>
                                                            </td>
                                                            <td class="text-muted">
                                                                <?php echo htmlspecialchars($student['internship_title']); ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <div class="mt-3 text-end">
                                            <button type="submit" class="btn btn-primary px-4">
                                                <i class="bi bi-save"></i> Save Attendance
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Attendance History -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Attendance History</h5>
                        <form class="d-flex gap-2" method="GET">
                            <input type="date" name="filter_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filter_date); ?>">
                            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                            <?php if ($filter_date): ?>
                                <a href="attendance.php" class="btn btn-sm btn-outline-secondary">Clear</a>
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($history_records)): ?>
                            <div class="text-center py-4">
                                <p class="text-muted mb-0">No attendance records found.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Student</th>
                                            <th>Internship</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($history_records as $record): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                                                <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($record['internship_title']); ?></td>
                                                <td>
                                                    <?php 
                                                    $badgeClass = match($record['status']) {
                                                        'present' => 'bg-success',
                                                        'absent' => 'bg-danger',
                                                        'late' => 'bg-warning',
                                                        default => 'bg-secondary'
                                                    };
                                                    ?>
                                                    <span class="badge <?php echo $badgeClass; ?>">
                                                        <?php echo ucfirst($record['status']); ?>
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
    </div>

    <script>
    function markAll(checked) {
        var checkboxes = document.querySelectorAll('.attendance-checkbox');
        checkboxes.forEach(function(checkbox) {
            checkbox.checked = checked;
        });
    }
    </script>
    <?php include '../includes/footer.php'; ?>
</body>
</html>