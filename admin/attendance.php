<?php
require_once '../includes/auth_check.php';
requireRole('admin');

// Filters
$student_id = $_GET['student_id'] ?? '';
$company_id = $_GET['company_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$where = ["1=1"];
$params = [];

if ($student_id) { $where[] = "a.student_id = ?"; $params[] = $student_id; }
if ($company_id) { $where[] = "a.company_id = ?"; $params[] = $company_id; }
if ($date_from) { $where[] = "a.attendance_date >= ?"; $params[] = $date_from; }
if ($date_to) { $where[] = "a.attendance_date <= ?"; $params[] = $date_to; }

$where_clause = implode(" AND ", $where);

try {
    // Fetch records
    $stmt = $pdo->prepare("
        SELECT a.*, s.first_name, s.last_name, c.company_name, i.title as internship_title
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        JOIN companies c ON a.company_id = c.id
        JOIN internships i ON a.internship_id = i.id
        WHERE $where_clause
        ORDER BY a.attendance_date DESC, a.created_at DESC
    ");
    $stmt->execute($params);
    $records = $stmt->fetchAll();

    // Fetch lists for filters
    $students_list = $pdo->query("SELECT id, first_name, last_name FROM students ORDER BY last_name")->fetchAll();
    $companies_list = $pdo->query("SELECT id, company_name FROM companies ORDER BY company_name")->fetchAll();

    // Summary logic
    $total_records = count($records);
    $present_count = 0;
    $breakdown_student = [];
    $breakdown_company = [];

    foreach ($records as $r) {
        if ($r['status'] == 'present') $present_count++;
        
        $s_name = $r['first_name'] . ' ' . $r['last_name'];
        if (!isset($breakdown_student[$s_name])) $breakdown_student[$s_name] = ['total' => 0, 'present' => 0];
        $breakdown_student[$s_name]['total']++;
        if ($r['status'] == 'present') $breakdown_student[$s_name]['present']++;

        $c_name = $r['company_name'];
        if (!isset($breakdown_company[$c_name])) $breakdown_company[$c_name] = ['total' => 0, 'present' => 0];
        $breakdown_company[$c_name]['total']++;
        if ($r['status'] == 'present') $breakdown_company[$c_name]['present']++;
    }

    $absent_count = $total_records - $present_count;
    $avg_rate = $total_records > 0 ? ($present_count / $total_records) * 100 : 0;

} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}

require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 mb-0 text-primary fw-bold"><i class="bi bi-shield-check me-2"></i>Global Attendance Monitor</h2>
        <div class="badge bg-primary rounded-pill px-3 py-2">Total Records: <?php echo $total_records; ?></div>
    </div>

    <!-- Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 d-flex flex-row align-items-center h-100">
                <div class="bg-success-subtle text-success rounded-circle p-3 me-3">
                    <i class="bi bi-person-check fs-2"></i>
                </div>
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Present</div>
                    <div class="fs-3 fw-bold"><?php echo $present_count; ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 d-flex flex-row align-items-center h-100">
                <div class="bg-danger-subtle text-danger rounded-circle p-3 me-3">
                    <i class="bi bi-person-x fs-2"></i>
                </div>
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Absent</div>
                    <div class="fs-3 fw-bold"><?php echo $absent_count; ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 d-flex flex-row align-items-center h-100">
                <div class="bg-primary-subtle text-primary rounded-circle p-3 me-3" style="background-color: #cfe2ff !important; color: #0d6efd !important;">
                    <i class="bi bi-graph-up fs-2"></i>
                </div>
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Avg Attendance</div>
                    <div class="fs-3 fw-bold"><?php echo number_format($avg_rate, 1); ?>%</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Breakdown by Student -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold mb-0">Student Performance Breakdown</h6>
                </div>
                <div class="card-body p-0" style="max-height: 250px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="bg-light x-small text-uppercase">
                            <tr>
                                <th class="ps-3">Student</th>
                                <th class="text-center">Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($breakdown_student as $name => $stats): 
                                $rate = ($stats['present'] / $stats['total']) * 100;
                                $color = $rate >= 75 ? 'success' : ($rate >= 60 ? 'warning' : 'danger');
                            ?>
                                <tr>
                                    <td class="ps-3 small"><?php echo htmlspecialchars($name); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-<?php echo $color; ?>-subtle text-<?php echo $color; ?> rounded-pill">
                                            <?php echo number_format($rate, 1); ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- Breakdown by Company -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold mb-0">Company Compliance Breakdown</h6>
                </div>
                <div class="card-body p-0" style="max-height: 250px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="bg-light x-small text-uppercase">
                            <tr>
                                <th class="ps-3">Company</th>
                                <th class="text-center">Marking Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($breakdown_company as $name => $stats): 
                                $rate = ($stats['present'] / $stats['total']) * 100;
                            ?>
                                <tr>
                                    <td class="ps-3 small"><?php echo htmlspecialchars($name); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill">
                                            <?php echo $stats['total']; ?> entries
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Student</label>
                    <select name="student_id" class="form-select border-2">
                        <option value="">All Students</option>
                        <?php foreach ($students_list as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $student_id == $s['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Company</label>
                    <select name="company_id" class="form-select border-2">
                        <option value="">All Companies</option>
                        <?php foreach ($companies_list as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $company_id == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['company_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">From</label>
                    <input type="date" name="date_from" class="form-control border-2" value="<?php echo $date_from; ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">To</label>
                    <input type="date" name="date_to" class="form-control border-2" value="<?php echo $date_to; ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 rounded-pill">Filter Results</button>
                    <?php if ($student_id || $company_id || $date_from || $date_to): ?>
                        <a href="attendance.php" class="ms-2 text-muted small py-2">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Student</th>
                            <th>Company & Internship</th>
                            <th class="text-center">Status</th>
                            <th>Remarks</th>
                            <th class="pe-4 text-end">Marked By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($records)): ?>
                            <tr><td colspan="6" class="text-center py-5">No records found matching your filters.</td></tr>
                        <?php else: ?>
                            <?php foreach ($records as $r): ?>
                                <tr>
                                    <td class="ps-4 fw-bold small text-dark"><?php echo date('M d, Y', strtotime($r['attendance_date'])); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></td>
                                    <td class="small">
                                        <div class="fw-bold"><?php echo htmlspecialchars($r['company_name']); ?></div>
                                        <div class="text-muted"><?php echo htmlspecialchars($r['internship_title']); ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill <?php echo $r['status'] == 'present' ? 'bg-success' : 'bg-danger'; ?> px-3">
                                            <?php echo ucfirst($r['status']); ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted italic"><?php echo htmlspecialchars($r['remarks'] ?: '-'); ?></td>
                                    <td class="pe-4 text-end small text-muted">User ID: #<?php echo $r['marked_by']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-success-subtle { background-color: #d1e7dd !important; color: #0f5132 !important; }
    .bg-danger-subtle { background-color: #f8d7da !important; color: #842029 !important; }
    .bg-primary-subtle { background-color: #cfe2ff !important; color: #084298 !important; }
    .bg-secondary-subtle { background-color: #f8f9fa !important; color: #6c757d !important; }
    .rounded-4 { border-radius: 1rem !important; }
    .x-small { font-size: 0.65rem; }
    .italic { font-style: italic; }
</style>

<?php require_once '../includes/footer.php'; ?>
