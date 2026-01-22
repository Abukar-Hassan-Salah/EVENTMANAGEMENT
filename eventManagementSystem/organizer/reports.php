<?php
include '../config/db.php';
// Role Security Check
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'organizer') {
    header("Location: ../auth/login.php");
    exit();
}

$oid = $_SESSION['user_id'];

// Fetch organizer's statistics
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(DISTINCT e.id) as total_events,
        SUM(CASE WHEN e.event_date >= CURDATE() THEN 1 ELSE 0 END) as upcoming_events,
        SUM(CASE WHEN e.event_date < CURDATE() THEN 1 ELSE 0 END) as past_events,
        COUNT(r.id) as total_registrations,
        SUM(CASE WHEN r.status='Confirmed' THEN 1 ELSE 0 END) as confirmed_registrations,
        SUM(CASE WHEN r.payment_status='Paid' THEN 1 ELSE 0 END) as paid_registrations
    FROM events e
    LEFT JOIN registrations r ON e.id = r.event_id
    WHERE e.organizer_id = $oid
"));

// Fetch most popular events
$popular_events = mysqli_query($conn, "
    SELECT e.title, COUNT(r.id) as registrations
    FROM events e
    LEFT JOIN registrations r ON e.id = r.event_id
    WHERE e.organizer_id = $oid
    GROUP BY e.id, e.title
    ORDER BY registrations DESC
    LIMIT 5
");

// Fetch monthly event creation data
$monthly_events = mysqli_query($conn, "
    SELECT MONTH(created_at) as month, COUNT(*) as count
    FROM events
    WHERE organizer_id = $oid AND YEAR(created_at) = YEAR(CURDATE())
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
");

// Fetch monthly registration data
$monthly_registrations = mysqli_query($conn, "
    SELECT MONTH(r.registration_date) as month, COUNT(r.id) as count
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    WHERE e.organizer_id = $oid AND YEAR(r.registration_date) = YEAR(CURDATE())
    GROUP BY MONTH(r.registration_date)
    ORDER BY MONTH(r.registration_date)
");

// Fetch recent registrations
$recent_registrations = mysqli_query($conn, "
    SELECT r.registration_date, e.title, u.full_name as participant_name, r.status, r.payment_status
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    JOIN users u ON r.participant_id = u.id
    WHERE e.organizer_id = $oid
    ORDER BY r.registration_date DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | Organizer Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; }
        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            background: #1e293b;
            color: white;
        }
        .sidebar .nav-link {
            color: #cbd5e1;
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: #334155;
            color: #38bdf8;
        }
        .main-content {
            margin-left: 260px;
            padding: 40px;
        }
        .stat-card {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .chart-container {
            position: relative;
            height: 250px;
            width: 100%;
        }
    </style>
</head>
<body>

    <div class="sidebar d-flex flex-column">
        <div class="p-4 mb-4">
            <h4 class="fw-bold text-white"><i class="fa-solid fa-calendar-check me-2"></i>EVENTLY</h4>
            <small class="text-secondary">Organizer Panel</small>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link" href="dashboard.php"><i class="fa-solid fa-gauge me-2"></i> Dashboard</a>
            <a class="nav-link" href="manage_events.php"><i class="fa-solid fa-calendar-plus me-2"></i> Manage Events</a>
            <a class="nav-link" href="my_events.php"><i class="fa-solid fa-calendar-days me-2"></i> My Events</a>
            <a class="nav-link active" href="reports.php"><i class="fa-solid fa-chart-line me-2"></i> Reports</a>
            <hr class="mx-3 text-secondary">
            <a class="nav-link text-danger mt-auto" href="../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">Reports & Analytics</h2>
                <p class="text-muted">Insights into your event performance</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fa-solid fa-download me-2"></i>Export Report
            </button>
        </header>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card stat-card p-4 text-center">
                    <div class="icon-box bg-primary bg-opacity-10 text-primary mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-calendar-star fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo $stats['total_events'] ?? 0; ?></h3>
                    <p class="text-muted mb-0">Total Events</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-4 text-center">
                    <div class="icon-box bg-success bg-opacity-10 text-success mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-users fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo $stats['total_registrations'] ?? 0; ?></h3>
                    <p class="text-muted mb-0">Total Registrations</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-4 text-center">
                    <div class="icon-box bg-warning bg-opacity-10 text-warning mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-calendar-check fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo $stats['upcoming_events'] ?? 0; ?></h3>
                    <p class="text-muted mb-0">Upcoming Events</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-4 text-center">
                    <div class="icon-box bg-info bg-opacity-10 text-info mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-dollar-sign fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo $stats['paid_registrations'] ?? 0; ?></h3>
                    <p class="text-muted mb-0">Paid Registrations</p>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-chart-pie me-2"></i>Event Status Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="eventStatusChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-chart-bar me-2"></i>Registration Status</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="registrationChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Trends Charts -->
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-chart-line me-2"></i>Monthly Events Created</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="monthlyEventsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-chart-area me-2"></i>Monthly Registrations</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="monthlyRegistrationsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Popular Events and Recent Activity -->
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-trophy me-2"></i>Most Popular Events</h5>
                    </div>
                    <div class="card-body">
                        <?php if(mysqli_num_rows($popular_events) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php
                            $rank = 1;
                            while($event = mysqli_fetch_assoc($popular_events)):
                            ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-primary me-3"><?php echo $rank++; ?></span>
                                    <div>
                                        <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                        <br><small class="text-muted"><?php echo $event['registrations']; ?> registrations</small>
                                    </div>
                                </div>
                                <span class="badge bg-success"><?php echo $event['registrations']; ?></span>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted mb-0">No events with registrations yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-clock me-2"></i>Recent Registrations</h5>
                    </div>
                    <div class="card-body">
                        <?php if(mysqli_num_rows($recent_registrations) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php while($reg = mysqli_fetch_assoc($recent_registrations)): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong><?php echo htmlspecialchars($reg['participant_name']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($reg['title']); ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge
                                            <?php echo $reg['status'] == 'Confirmed' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                            <?php echo $reg['status']; ?>
                                        </span>
                                        <br><small class="text-muted"><?php echo date('M d', strtotime($reg['registration_date'])); ?></small>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted mb-0">No registrations yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Table -->
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fa-solid fa-table me-2"></i>Performance Summary</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Metric</th>
                                <th>Value</th>
                                <th>Percentage</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Event Creation Rate</strong></td>
                                <td><?php echo $stats['total_events'] ?? 0; ?> events</td>
                                <td><?php echo $stats['total_events'] > 0 ? '100%' : '0%'; ?></td>
                                <td><span class="badge bg-success">Active</span></td>
                            </tr>
                            <tr>
                                <td><strong>Registration Success Rate</strong></td>
                                <td><?php echo $stats['confirmed_registrations'] ?? 0; ?>/<?php echo $stats['total_registrations'] ?? 0; ?> confirmed</td>
                                <td><?php echo $stats['total_registrations'] > 0 ? round(($stats['confirmed_registrations'] / $stats['total_registrations']) * 100, 1) : 0; ?>%</td>
                                <td><span class="badge <?php echo ($stats['total_registrations'] > 0 && ($stats['confirmed_registrations'] / $stats['total_registrations']) > 0.8) ? 'bg-success' : 'bg-warning'; ?>">Good</span></td>
                            </tr>
                            <tr>
                                <td><strong>Payment Collection Rate</strong></td>
                                <td><?php echo $stats['paid_registrations'] ?? 0; ?>/<?php echo $stats['total_registrations'] ?? 0; ?> paid</td>
                                <td><?php echo $stats['total_registrations'] > 0 ? round(($stats['paid_registrations'] / $stats['total_registrations']) * 100, 1) : 0; ?>%</td>
                                <td><span class="badge <?php echo ($stats['total_registrations'] > 0 && ($stats['paid_registrations'] / $stats['total_registrations']) > 0.7) ? 'bg-success' : 'bg-warning'; ?>">Excellent</span></td>
                            </tr>
                            <tr>
                                <td><strong>Event Completion Rate</strong></td>
                                <td><?php echo $stats['past_events'] ?? 0; ?>/<?php echo $stats['total_events'] ?? 0; ?> completed</td>
                                <td><?php echo $stats['total_events'] > 0 ? round(($stats['past_events'] / $stats['total_events']) * 100, 1) : 0; ?>%</td>
                                <td><span class="badge bg-info">On Track</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Event Status Chart
        const eventCtx = document.getElementById('eventStatusChart').getContext('2d');
        new Chart(eventCtx, {
            type: 'doughnut',
            data: {
                labels: ['Upcoming Events', 'Past Events'],
                datasets: [{
                    data: [<?php echo $stats['upcoming_events'] ?? 0; ?>, <?php echo $stats['past_events'] ?? 0; ?>],
                    backgroundColor: ['#198754', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });

        // Registration Status Chart
        const regCtx = document.getElementById('registrationChart').getContext('2d');
        new Chart(regCtx, {
            type: 'pie',
            data: {
                labels: ['Confirmed', 'Pending/Cancelled', 'Paid'],
                datasets: [{
                    data: [
                        <?php echo $stats['confirmed_registrations'] ?? 0; ?>,
                        <?php echo ($stats['total_registrations'] ?? 0) - ($stats['confirmed_registrations'] ?? 0); ?>,
                        <?php echo $stats['paid_registrations'] ?? 0; ?>
                    ],
                    backgroundColor: ['#198754', '#ffc107', '#0dcaf0']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });

        // Monthly Events Chart
        const monthlyEventsCtx = document.getElementById('monthlyEventsChart').getContext('2d');
        const monthlyEventsData = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Events Created',
                data: [
                    <?php
                    $eventsData = array_fill(0, 12, 0);
                    while($row = mysqli_fetch_assoc($monthly_events)) {
                        $eventsData[$row['month'] - 1] = $row['count'];
                    }
                    echo implode(',', $eventsData);
                    ?>
                ],
                borderColor: '#0dcaf0',
                backgroundColor: 'rgba(13, 202, 240, 0.1)',
                tension: 0.4
            }]
        };
        new Chart(monthlyEventsCtx, {
            type: 'line',
            data: monthlyEventsData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Monthly Registrations Chart
        const monthlyRegistrationsCtx = document.getElementById('monthlyRegistrationsChart').getContext('2d');
        const monthlyRegistrationsData = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Registrations',
                data: [
                    <?php
                    $registrationsData = array_fill(0, 12, 0);
                    while($row = mysqli_fetch_assoc($monthly_registrations)) {
                        $registrationsData[$row['month'] - 1] = $row['count'];
                    }
                    echo implode(',', $registrationsData);
                    ?>
                ],
                borderColor: '#ffc107',
                backgroundColor: 'rgba(255, 193, 7, 0.1)',
                tension: 0.4
            }]
        };
        new Chart(monthlyRegistrationsCtx, {
            type: 'line',
            data: monthlyRegistrationsData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
