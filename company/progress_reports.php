<?php
require_once '../includes/auth_check.php';
requireRole('company');

// Fetch accepted students for this company's internships
try {
    $stmt = $pdo->prepare("
        SELECT s.id as student_id, s.first_name, s.last_name, i.id as internship_id, i.title as internship_title
        FROM applications a
        JOIN internships i ON a.internship_id = i.id
        JOIN students s ON a.student_id = s.id
        WHERE i.company_id = ? AND a.status = 'accepted'
    ");
    $stmt->execute([$user_info['id']]);
    $assigned_students = $stmt->fetchAll();

    // Fetch existing progress reports
    $stmt = $pdo->prepare("
        SELECT pr.*, s.first_name, s.last_name, i.title as internship_title
        FROM progress_reports pr
        JOIN students s ON pr.student_id = s.id
        JOIN internships i ON pr.internship_id = i.id
        WHERE pr.company_id = ?
        ORDER BY pr.created_at DESC
    ");
    $stmt->execute([$user_info['id']]);
    $reports = $stmt->fetchAll();
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-primary fw-bold">
            <i class="bi bi-bar-chart-line me-2"></i>Progress Reports
        </h1>
        <button class="btn btn-primary d-flex align-items-center shadow-sm" data-bs-toggle="modal" data-bs-target="#reportModal" onclick="prepareAdd()">
            <i class="bi bi-plus-lg me-2"></i>Create New Report
        </button>
    </div>

    <!-- Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary-subtle text-primary p-3 rounded-3 me-3">
                            <i class="bi bi-file-earmark-text fs-4"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-0">Total Reports</h6>
                            <h4 class="fw-bold mb-0"><?php echo count($reports); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-success-subtle text-success p-3 rounded-3 me-3">
                            <i class="bi bi-people fs-4"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-0">Active Students</h6>
                            <h4 class="fw-bold mb-0"><?php echo count($assigned_students); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reports Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="card-title mb-0 fw-bold text-dark">Recent Reports</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Internship</th>
                            <th>Period</th>
                            <th>Status</th>
                            <th>Rating (Avg)</th>
                            <th>Created Date</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-folder2-open fs-1 d-block mb-3"></i>
                                        <p class="mb-0">No progress reports created yet.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report): 
                                $wq = $report['work_quality'] ?? 5;
                                $comm = $report['communication'] ?? 5;
                                $punc = $report['punctuality'] ?? 5;
                                $avg_rating = round(($wq + $comm + $punc) / 3, 1);
                                
                                $status = $report['overall_status'] ?? 'Good';
                                $status_class = match($status) {
                                    'Excellent' => 'bg-success',
                                    'Good' => 'bg-primary',
                                    'Satisfactory' => 'bg-info',
                                    'Needs Improvement' => 'bg-warning',
                                    default => 'bg-secondary'
                                };
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($report['internship_title']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($report['report_period'] ?? 'N/A'); ?></span></td>
                                    <td><span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="fw-bold me-2"><?php echo $avg_rating; ?></span>
                                            <div class="text-warning small">
                                                <?php for($i=1; $i<=5; $i++): ?>
                                                    <i class="bi bi-star<?php echo ($i <= $avg_rating) ? '-fill' : ''; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-primary" onclick="editReport(<?php echo $report['id']; ?>)" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteReport(<?php echo $report['id']; ?>)" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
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

<!-- Add/Edit Report Modal -->
<div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <form id="reportForm">
                <input type="hidden" name="report_id" id="report_id">
                <input type="hidden" name="action" id="formAction" value="create">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="modalTitle">Create Progress Report</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Select Student & Internship</label>
                            <select class="form-select" name="student_internship" id="student_internship" required>
                                <option value=""> Choose Student...</option>
                                <?php foreach($assigned_students as $as): ?>
                                    <option value="<?php echo $as['student_id'] . '|' . $as['internship_id']; ?>">
                                        <?php echo htmlspecialchars($as['first_name'] . ' ' . $as['last_name'] . ' - ' . $as['internship_title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Report Period</label>
                            <select class="form-select" name="report_period" id="report_period" required>
                                <option value="Weekly">Weekly</option>
                                <option value="Monthly">Monthly</option>
                                <option value="Mid-term">Mid-term</option>
                                <option value="Final">Final</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label fw-bold">Tasks Completed</label>
                            <textarea class="form-control" name="tasks_completed" id="tasks_completed" rows="3" placeholder="List the major tasks completed in this period..." required></textarea>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label fw-bold">Skills Gained</label>
                            <textarea class="form-control" name="skills_gained" id="skills_gained" rows="2" placeholder="What technical or soft skills did the student demonstrate?"></textarea>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Work Quality (1-5)</label>
                            <input type="number" class="form-control" name="work_quality" id="work_quality" min="1" max="5" value="5" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Communication (1-5)</label>
                            <input type="number" class="form-control" name="communication" id="communication" min="1" max="5" value="5" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Punctuality (1-5)</label>
                            <input type="number" class="form-control" name="punctuality" id="punctuality" min="1" max="5" value="5" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Overall Progress Status</label>
                            <select class="form-select" name="overall_status" id="overall_status" required>
                                <option value="Excellent">Excellent</option>
                                <option value="Good" selected>Good</option>
                                <option value="Satisfactory">Satisfactory</option>
                                <option value="Needs Improvement">Needs Improvement</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Supervisor Feedback</label>
                            <textarea class="form-control" name="supervisor_feedback" id="supervisor_feedback" rows="3" placeholder="Provide constructive feedback for the student..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4" id="submitBtn">Save Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
const reportModal = new bootstrap.Modal(document.getElementById('reportModal'));

function prepareAdd() {
    $('#reportForm')[0].reset();
    $('#report_id').val('');
    $('#formAction').val('create');
    $('#modalTitle').text('Create Progress Report');
    $('#student_internship').prop('disabled', false);
}

function editReport(id) {
    $.getJSON('ajax/get_report.php', { id: id }, function(data) {
        if(data.success) {
            const r = data.report;
            $('#report_id').val(r.id);
            $('#formAction').val('update');
            $('#modalTitle').text('Edit Progress Report');
            $('#student_internship').val(r.student_id + '|' + r.internship_id).prop('disabled', true);
            $('#report_period').val(r.report_period);
            $('#tasks_completed').val(r.tasks_completed);
            $('#skills_gained').val(r.skills_gained);
            $('#work_quality').val(r.work_quality);
            $('#communication').val(r.communication);
            $('#punctuality').val(r.punctuality);
            $('#overall_status').val(r.overall_status);
            $('#supervisor_feedback').val(r.supervisor_feedback);
            reportModal.show();
        } else {
            alert(data.message || 'Error fetching report details.');
        }
    });
}

function deleteReport(id) {
    if(confirm('Are you sure you want to delete this progress report? This action cannot be undone.')) {
        $.post('ajax/delete_report.php', { id: id }, function(data) {
            if(data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error deleting report.');
            }
        }, 'json');
    }
}

$('#reportForm').on('submit', function(e) {
    e.preventDefault();
    $('#submitBtn').prop('disabled', true).text('Processing...');
    
    // If disabled, the value won't be in serialize(), so we append it if updating
    let formData = $(this).serialize();
    if ($('#formAction').val() === 'update') {
        formData += '&student_internship=' + encodeURIComponent($('#student_internship').val());
    }

    $.ajax({
        url: 'ajax/save_report.php',
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(data) {
            if(data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error saving report.');
                $('#submitBtn').prop('disabled', false).text('Save Report');
            }
        },
        error: function() {
            alert('A server error occurred.');
            $('#submitBtn').prop('disabled', false).text('Save Report');
        }
    });
});
</script>

<style>
    .bg-primary { background-color: #0d6efd !important; }
    .text-primary { color: #0d6efd !important; }
    .card { transition: transform 0.2s; }
    .table th { font-size: 0.85rem; letter-spacing: 0.5px; }
    .badge { padding: 0.5em 1em; font-weight: 500; }
</style>

<?php require_once '../includes/footer.php'; ?>
