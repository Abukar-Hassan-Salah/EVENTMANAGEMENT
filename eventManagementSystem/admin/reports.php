<?php
include '../config/db.php';
// Role Security Check
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Fetch statistics
$user_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) as total_users,
        SUM(CASE WHEN role='admin' THEN 1 ELSE 0 END) as admin_count,
        SUM(CASE WHEN role='organizer' THEN 1 ELSE 0 END) as organizer_count,
        SUM(CASE WHEN role='participant' THEN 1 ELSE 0 END) as participant_count
    FROM users
"));

$event_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) as total_events,
        SUM(CASE WHEN event_date >= CURDATE() THEN 1 ELSE 0 END) as upcoming_events,
        SUM(CASE WHEN event_date < CURDATE() THEN 1 ELSE 0 END) as past_events
    FROM events
"));

$registration_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) as total_registrations,
        SUM(CASE WHEN status='Confirmed' THEN 1 ELSE 0 END) as confirmed_registrations,
        SUM(CASE WHEN payment_status='Paid' THEN 1 ELSE 0 END) as paid_registrations
    FROM registrations
"));

// Fetch monthly event data for chart
$monthly_events = mysqli_query($conn, "
    SELECT MONTH(created_at) as month, COUNT(*) as count
    FROM events
    WHERE YEAR(created_at) = YEAR(CURDATE())
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
");

// Fetch monthly registration data for chart
$monthly_registrations = mysqli_query($conn, "
    SELECT MONTH(registration_date) as month, COUNT(*) as count
    FROM registrations
    WHERE YEAR(registration_date) = YEAR(CURDATE())
    GROUP BY MONTH(registration_date)
    ORDER BY MONTH(registration_date)
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | Admin Dashboard</title>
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
            height: 300px;
            width: 100%;
        }
    </style>
</head>
<body>

    <div class="sidebar d-flex flex-column">
        <div class="p-4 mb-4">
            <h4 class="fw-bold text-white"><i class="fa-solid fa-calendar-check me-2"></i>EVENTLY</h4>
            <small class="text-secondary">Admin Control Panel</small>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link" href="dashboard.php"><i class="fa-solid fa-gauge me-2"></i> Dashboard</a>
            <a class="nav-link" href="manage_users.php"><i class="fa-solid fa-users me-2"></i> Manage Users</a>
            <a class="nav-link" href="manage_events.php"><i class="fa-solid fa-calendar-days me-2"></i> Manage Events</a>
            <a class="nav-link active" href="reports.php"><i class="fa-solid fa-chart-line me-2"></i> Reports</a>
            <hr class="mx-3 text-secondary">
            <a class="nav-link text-danger mt-auto" href="../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">Reports & Analytics</h2>
                <p class="text-muted">Generate analytics and system summaries</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-download me-2"></i>Export PDF</button>
        </header>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card stat-card p-4 text-center">
                    <div class="icon-box bg-primary bg-opacity-10 text-primary mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-users fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo $user_stats['total_users']; ?></h3>
                    <p class="text-muted mb-0">Total Users</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-4 text-center">
                    <div class="icon-box bg-success bg-opacity-10 text-success mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-calendar-star fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo $event_stats['total_events']; ?></h3>
                    <p class="text-muted mb-0">Total Events</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-4 text-center">
                    <div class="icon-box bg-warning bg-opacity-10 text-warning mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-ticket fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo $registration_stats['total_registrations']; ?></h3>
                    <p class="text-muted mb-0">Total Registrations</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-4 text-center">
                    <div class="icon-box bg-info bg-opacity-10 text-info mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-calendar-check fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo $event_stats['upcoming_events']; ?></h3>
                    <p class="text-muted mb-0">Upcoming Events</p>
                </div>
            </div>
        </div>

        <!-- Detailed Statistics Tables -->
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-users me-2"></i>User Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="userChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-calendar-days me-2"></i>Event Status</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="eventChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Trends -->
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
                        <h5 class="mb-0"><i class="fa-solid fa-chart-bar me-2"></i>Monthly Registrations</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="monthlyRegistrationsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Table -->
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fa-solid fa-table me-2"></i>System Summary</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th>Metric</th>
                                <th>Value</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Users</strong></td>
                                <td>Total Users</td>
                                <td><?php echo $user_stats['total_users']; ?></td>
                                <td>100%</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>Admins</td>
                                <td><?php echo $user_stats['admin_count']; ?></td>
                                <td><?php echo $user_stats['total_users'] > 0 ? round(($user_stats['admin_count'] / $user_stats['total_users']) * 100, 1) : 0; ?>%</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>Organizers</td>
                                <td><?php echo $user_stats['organizer_count']; ?></td>
                                <td><?php echo $user_stats['total_users'] > 0 ? round(($user_stats['organizer_count'] / $user_stats['total_users']) * 100, 1) : 0; ?>%</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>Participants</td>
                                <td><?php echo $user_stats['participant_count']; ?></td>
                                <td><?php echo $user_stats['total_users'] > 0 ? round(($user_stats['participant_count'] / $user_stats['total_users']) * 100, 1) : 0; ?>%</td>
                            </tr>
                            <tr>
                                <td><strong>Events</strong></td>
                                <td>Total Events</td>
                                <td><?php echo $event_stats['total_events']; ?></td>
                                <td>100%</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>Upcoming Events</td>
                                <td><?php echo $event_stats['upcoming_events']; ?></td>
                                <td><?php echo $event_stats['total_events'] > 0 ? round(($event_stats['upcoming_events'] / $event_stats['total_events']) * 100, 1) : 0; ?>%</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>Past Events</td>
                                <td><?php echo $event_stats['past_events']; ?></td>
                                <td><?php echo $event_stats['total_events'] > 0 ? round(($event_stats['past_events'] / $event_stats['total_events']) * 100, 1) : 0; ?>%</td>
                            </tr>
                            <tr>
                                <td><strong>Registrations</strong></td>
                                <td>Total Registrations</td>
                                <td><?php echo $registration_stats['total_registrations']; ?></td>
                                <td>100%</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>Confirmed</td>
                                <td><?php echo $registration_stats['confirmed_registrations']; ?></td>
                                <td><?php echo $registration_stats['total_registrations'] > 0 ? round(($registration_stats['confirmed_registrations'] / $registration_stats['total_registrations']) * 100, 1) : 0; ?>%</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>Paid</td>
                                <td><?php echo $registration_stats['paid_registrations']; ?></td>
                                <td><?php echo $registration_stats['total_registrations'] > 0 ? round(($registration_stats['paid_registrations'] / $registration_stats['total_registrations']) * 100, 1) : 0; ?>%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // User Distribution Chart
        const userCtx = document.getElementById('userChart').getContext('2d');
        new Chart(userCtx, {
            type: 'doughnut',
            data: {
                labels: ['Admins', 'Organizers', 'Participants'],
                datasets: [{
                    data: [<?php echo $user_stats['admin_count']; ?>, <?php echo $user_stats['organizer_count']; ?>, <?php echo $user_stats['participant_count']; ?>],
                    backgroundColor: ['#dc3545', '#ffc107', '#0dcaf0']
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

        // Event Status Chart
        const eventCtx = document.getElementById('eventChart').getContext('2d');
        new Chart(eventCtx, {
            type: 'pie',
            data: {
                labels: ['Upcoming Events', 'Past Events'],
                datasets: [{
                    data: [<?php echo $event_stats['upcoming_events']; ?>, <?php echo $event_stats['past_events']; ?>],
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
