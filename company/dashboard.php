<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// Get company info
$stmt = $pdo->prepare("SELECT c.* FROM companies c WHERE c.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$company = $stmt->fetch();

// Count active internships
$stmt = $pdo->prepare("SELECT COUNT(*) FROM internships WHERE company_id = ?");
$stmt->execute([$company['id']]);
$active_internships = $stmt->fetchColumn();

// Count received applications
$stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE internship_id IN (SELECT id FROM internships WHERE company_id = ?)");
$stmt->execute([$company['id']]);
$received_applications = $stmt->fetchColumn();

// Count accepted applications
$stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE status = 'accepted' AND internship_id IN (SELECT id FROM internships WHERE company_id = ?)");
$stmt->execute([$company['id']]);
$accepted_applications = $stmt->fetchColumn();

// Get recent applications
$stmt = $pdo->prepare("SELECT i.title, s.first_name, s.last_name, a.status, a.applied_at FROM applications a 
                      JOIN internships i ON a.internship_id = i.id 
                      JOIN students s ON a.student_id = s.id 
                      WHERE i.company_id = ? 
                      ORDER BY a.applied_at DESC LIMIT 5");
$stmt->execute([$company['id']]);
$recent_applications = $stmt->fetchAll();

include '../includes/header.php';
?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Company Dashboard</h1>
                    </div>
                    
                    <!-- Welcome Message -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card bg-light border-0 shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title text-primary"><i class="bi bi-building me-2"></i>Welcome, <?php echo htmlspecialchars($company['company_name']); ?>!</h5>
                                    <p class="card-text text-muted">Manage your internships, track applications, and find the best talent.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Dashboard Stats -->
                    <div class="dashboard-stats mb-4">
                        <div class="stat-card">
                            <i class="bi bi-briefcase"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $active_internships; ?></h3>
                                <p>Active Internships</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <i class="bi bi-people"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $received_applications; ?></h3>
                                <p>Received Applications</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <i class="bi bi-check-circle"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $accepted_applications; ?></h3>
                                <p>Accepted Applications</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Charts Section -->
                    <div class="row mb-4">
                        <!-- Applications per Internship Chart -->
                        <div class="col-lg-8 mb-4 mb-lg-0">
                            <div class="card shadow h-100">
                                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                    <h6 class="m-0 font-weight-bold text-primary">Applications by Internship</h6>
                                </div>
                                <div class="card-body">
                                    <div style="height: 300px; position: relative;">
                                        <canvas id="internshipAppsChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Application Status Chart -->
                        <div class="col-lg-4">
                            <div class="card shadow h-100">
                                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                    <h6 class="m-0 font-weight-bold text-primary">Application Status</h6>
                                </div>
                                <div class="card-body">
                                    <div style="height: 250px; position: relative;" class="d-flex justify-content-center">
                                        <canvas id="statusChart"></canvas>
                                    </div>
                                    <div class="mt-3 text-center small">
                                        <span class="mr-2">
                                            <i class="bi bi-circle-fill text-warning"></i> Pending
                                        </span>
                                        <span class="mr-2">
                                            <i class="bi bi-circle-fill text-success"></i> Accepted
                                        </span>
                                        <span class="mr-2">
                                            <i class="bi bi-circle-fill text-danger"></i> Rejected
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Applications -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card shadow">
                                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                    <h6 class="m-0 font-weight-bold text-primary">Recent Applications</h6>
                                    <a href="applicants.php" class="btn btn-sm btn-primary">View All</a>
                                </div>
                                <div class="card-body">
                                    <?php if (count($recent_applications) > 0): ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Applicant</th>
                                                        <th>Internship</th>
                                                        <th>Status</th>
                                                        <th>Applied Date</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($recent_applications as $application): ?>
                                                        <tr>
                                                            <td>
                                                                <div class="d-flex align-items-center">
                                                                    <div class="bg-light rounded-circle p-2 me-2">
                                                                        <i class="bi bi-person text-primary"></i>
                                                                    </div>
                                                                    <div>
                                                                        <div class="fw-bold"><?php echo htmlspecialchars((($application['first_name'] ?? '') . ' ' . ($application['last_name'] ?? ''))); ?></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td><?php echo htmlspecialchars($application['title']); ?></td>
                                                            <td>
                                                                <span class="badge rounded-pill 
                                                                    <?php 
                                                                    if ($application['status'] === 'accepted') echo 'bg-success';
                                                                    elseif ($application['status'] === 'rejected') echo 'bg-danger';
                                                                    else echo 'bg-warning text-dark';
                                                                    ?>">
                                                                    <?php echo ucfirst($application['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M d, Y', strtotime($application['applied_at'])); ?></td>
                                                            <td>
                                                                <a href="applicants.php" class="btn btn-sm btn-outline-secondary">
                                                                    <i class="bi bi-eye"></i> Details
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                            <p class="mt-3 text-muted">No recent applications found.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

<?php 
// Prepare data for charts

// 1. Applications per Internship (Top 5)
$stmt = $pdo->prepare("
    SELECT i.title, COUNT(a.id) as count 
    FROM internships i 
    LEFT JOIN applications a ON i.id = a.internship_id 
    WHERE i.company_id = ? 
    GROUP BY i.id 
    ORDER BY count DESC 
    LIMIT 5
");
$stmt->execute([$company['id']]);
$internship_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$internship_labels = [];
$internship_counts = [];
foreach ($internship_data as $data) {
    // Truncate long titles
    $title = strlen($data['title']) > 15 ? substr($data['title'], 0, 15) . '...' : $data['title'];
    $internship_labels[] = $title;
    $internship_counts[] = $data['count'];
}

// 2. Application Status
$stmt = $pdo->prepare("
    SELECT a.status, COUNT(*) as count 
    FROM applications a 
    JOIN internships i ON a.internship_id = i.id 
    WHERE i.company_id = ? 
    GROUP BY a.status
");
$stmt->execute([$company['id']]);
$status_data = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$pending_count = $status_data['pending'] ?? 0;
$accepted_count = $status_data['accepted'] ?? 0;
$rejected_count = $status_data['rejected'] ?? 0;
?>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    Chart.defaults.font.family = 'Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
    Chart.defaults.color = '#858796';

    // Internship Applications Chart (Bar)
    const ctxInt = document.getElementById('internshipAppsChart').getContext('2d');
    const intChart = new Chart(ctxInt, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($internship_labels); ?>,
            datasets: [{
                label: "Applications",
                backgroundColor: "#2563eb",
                hoverBackgroundColor: "#1d4ed8",
                borderColor: "#4e73df",
                data: <?php echo json_encode($internship_counts); ?>,
                barPercentage: 0.5,
                borderRadius: 5,
            }],
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            layout: { padding: { left: 10, right: 25, top: 25, bottom: 0 } },
            scales: {
                x: { grid: { display: false, drawBorder: false }, ticks: { maxTicksLimit: 6 } },
                y: { 
                    ticks: { maxTicksLimit: 5, padding: 10, stepSize: 1, beginAtZero: true }, 
                    grid: { color: "rgb(234, 236, 244)", zeroLineColor: "rgb(234, 236, 244)", drawBorder: false, borderDash: [2], zeroLineBorderDash: [2] } 
                },
            },
            plugins: { legend: { display: false } }
        }
    });

    // Status Chart (Doughnut)
    const ctxStatus = document.getElementById('statusChart').getContext('2d');
    const statusChart = new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: ["Pending", "Accepted", "Rejected"],
            datasets: [{
                data: [<?php echo $pending_count; ?>, <?php echo $accepted_count; ?>, <?php echo $rejected_count; ?>],
                backgroundColor: ['#f6c23e', '#198754', '#dc3545'],
                hoverBackgroundColor: ['#dfa820', '#157347', '#bb2d3b'],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            plugins: { legend: { display: false } },
            cutout: '70%',
        },
    });
</script>

<?php include '../includes/footer.php'; ?>