<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// Count total students
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
$total_students = $stmt->fetchColumn();

// Count total companies
$stmt = $pdo->query("SELECT COUNT(*) FROM companies");
$total_companies = $stmt->fetchColumn();

// Count total internships
$stmt = $pdo->query("SELECT COUNT(*) FROM internships");
$total_internships = $stmt->fetchColumn();

// Count pending applications
$stmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'pending'");
$pending_applications = $stmt->fetchColumn();

include '../includes/header.php';
?>

                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Admin Dashboard</h1>
                    </div>
                    
                    <!-- Dashboard Stats -->
                    <div class="dashboard-stats">
                        <div class="stat-card">
                            <i class="bi bi-people"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $total_students; ?></h3>
                                <p>Total Students</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <i class="bi bi-building"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $total_companies; ?></h3>
                                <p>Total Companies</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <i class="bi bi-briefcase"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $total_internships; ?></h3>
                                <p>Total Internships</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <i class="bi bi-clipboard"></i>
                            <div class="stat-card-info">
                                <h3><?php echo $pending_applications; ?></h3>
                                <p>Pending Applications</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Charts Section -->
                    <div class="row mb-4">
                        <!-- Applications Trend Chart -->
                        <div class="col-lg-8 mb-4 mb-lg-0">
                            <div class="card shadow h-100">
                                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                    <h6 class="m-0 font-weight-bold text-primary">Application Trends (Last 6 Months)</h6>
                                </div>
                                <div class="card-body">
                                    <div style="height: 250px; position: relative;">
                                        <canvas id="applicationsChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- User Distribution Chart -->
                        <div class="col-lg-4">
                            <div class="card shadow h-100">
                                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                    <h6 class="m-0 font-weight-bold text-primary">Top Companies by Applications</h6>
                                </div>
                                <div class="card-body">
                                    <div class="chart-pie pt-2 pb-2" style="height: 250px; position: relative;">
                                        <canvas id="usersChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Recent Activity</h6>
                                </div>
                                <div class="card-body">
                                    <p>No recent activity to display.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

<?php 
// Prepare data for charts
// 1. Applications over last 6 months
$months = [];
$app_counts = [];
for ($i = 5; $i >= 0; $i--) {
    $month_label = date('M', strtotime("-$i months"));
    $month_query = date('Y-m', strtotime("-$i months"));
    
    $months[] = $month_label;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE DATE_FORMAT(applied_at, '%Y-%m') = ?");
    $stmt->execute([$month_query]);
    $app_counts[] = $stmt->fetchColumn();
}

// 2. Top Companies by Applications
$stmt = $pdo->query("
    SELECT c.company_name, COUNT(a.id) as app_count 
    FROM companies c 
    JOIN internships i ON c.id = i.company_id 
    JOIN applications a ON i.id = a.internship_id 
    GROUP BY c.id 
    ORDER BY app_count DESC 
    LIMIT 5
");
$top_companies = $stmt->fetchAll();

$company_names = [];
$company_app_counts = [];

if (empty($top_companies)) {
    // Fallback if no data
    $company_names[] = "No Data";
    $company_app_counts[] = 1; 
} else {
    foreach ($top_companies as $company) {
        $company_names[] = $company['company_name'];
        $company_app_counts[] = $company['app_count'];
    }
}
?>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Set new default font family and font color to mimic Bootstrap's default styling
    Chart.defaults.font.family = 'Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
    Chart.defaults.color = '#858796';

    // Application Trends Chart (Area Chart)
    const ctxApp = document.getElementById('applicationsChart').getContext('2d');
    
    // Create gradient
    let gradient = ctxApp.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(37, 99, 235, 0.2)'); // Brand primary color low opacity
    gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

    const appChart = new Chart(ctxApp, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                label: "Applications",
                tension: 0.3, // Smooth curves
                backgroundColor: gradient,
                borderColor: "#2563eb", // Brand primary
                pointRadius: 2,
                pointBackgroundColor: "#2563eb",
                pointBorderColor: "#2563eb",
                pointHoverRadius: 3,
                pointHoverBackgroundColor: "#2563eb",
                pointHoverBorderColor: "#2563eb",
                pointHitRadius: 10,
                pointBorderWidth: 2,
                data: <?php echo json_encode($app_counts); ?>,
                fill: true,
            }],
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            layout: {
                padding: {
                    left: 5,
                    right: 10,
                    top: 10,
                    bottom: 5
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                        drawBorder: false
                    },
                    ticks: {
                        maxTicksLimit: 6,
                        fontSize: 10
                    }
                },
                y: {
                    ticks: {
                        maxTicksLimit: 4,
                        padding: 5,
                        fontSize: 10,
                        callback: function(value, index, values) {
                            return value;
                        }
                    },
                    grid: {
                        color: "rgb(234, 236, 244)",
                        zeroLineColor: "rgb(234, 236, 244)",
                        drawBorder: false,
                        borderDash: [2],
                        zeroLineBorderDash: [2]
                    }
                },
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: "rgb(255,255,255)",
                    bodyColor: "#858796",
                    titleMarginBottom: 8,
                    titleColor: '#6e707e',
                    titleFont: {
                        size: 12,
                    },
                    borderColor: '#dddfeb',
                    borderWidth: 1,
                    xPadding: 10,
                    yPadding: 10,
                    displayColors: false,
                    intersect: false,
                    mode: 'index',
                    caretPadding: 8,
                }
            }
        }
    });

    // Top Companies by Applications Chart (Doughnut)
    const ctxUser = document.getElementById('usersChart').getContext('2d');
    const userChart = new Chart(ctxUser, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($company_names); ?>,
            datasets: [{
                data: <?php echo json_encode($company_app_counts); ?>,
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'],
                hoverBackgroundColor: ['#2e59d9', '#17a673', '#2c9faf', '#dda20a', '#be2617'],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                },
                tooltip: {
                    backgroundColor: "rgb(255,255,255)",
                    bodyColor: "#858796",
                    borderColor: '#dddfeb',
                    borderWidth: 1,
                    xPadding: 15,
                    yPadding: 15,
                    displayColors: true,
                    caretPadding: 10,
                }
            },
            cutout: '70%',
        },
    });
</script>

<?php include '../includes/footer.php'; ?>