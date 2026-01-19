<!-- Sidebar -->
<nav id="sidebar" class="sidebar">
    <div class="position-sticky pt-3">
        <div class="text-center mb-4 px-3">
            <h5 class="text-primary fw-bold mb-0">
                <?php 
                if ($role === 'student') {
                    echo 'Student Portal';
                } elseif ($role === 'company') {
                    echo 'Company Portal';
                } else {
                    echo 'Admin Panel';
                }
                ?>
            </h5>
        </div>
        <ul class="nav flex-column">
            <?php if ($role === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="students.php">
                        <i class="bi bi-people"></i> <span>Manage Students</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="companies.php">
                        <i class="bi bi-building"></i> <span>Manage Companies</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="internships.php">
                        <i class="bi bi-briefcase"></i> <span>Manage Internships</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="assign_students.php">
                        <i class="bi bi-people-fill"></i> <span>Assign Students</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="attendance.php">
                        <i class="bi bi-calendar-check"></i> <span>Attendance</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="progress_reports.php">
                        <i class="bi bi-file-earmark-bar-graph"></i> <span>Reports</span>
                    </a>
                </li>
            <?php elseif ($role === 'student'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="internships.php">
                        <i class="bi bi-briefcase"></i> <span>Browse Internships</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="my_applications.php">
                        <i class="bi bi-journal-check"></i> <span>My Applications</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="profile.php">
                        <i class="bi bi-person"></i> <span>My Profile</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="attendance.php">
                        <i class="bi bi-calendar-check"></i> <span>Attendance</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="progress_reports.php">
                        <i class="bi bi-file-text"></i> <span>Reports</span>
                    </a>
                </li>
            <?php elseif ($role === 'company'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="internships.php">
                        <i class="bi bi-briefcase"></i> <span>My Internships</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="applicants.php">
                        <i class="bi bi-people"></i> <span>Applicants</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="profile.php">
                        <i class="bi bi-building"></i> <span>Company Profile</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="attendance.php">
                        <i class="bi bi-calendar-check"></i> <span>Attendance</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="progress_reports.php">
                        <i class="bi bi-bar-chart-line"></i> <span>Progress Reports</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>