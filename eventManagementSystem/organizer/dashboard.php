<?php
include '../config/db.php';
// Role Security Check
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'organizer') {
    header("Location: ../auth/login.php");
    exit();
}
$oid = $_SESSION['user_id'];

// Fetch Statistics
$my_events = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM events WHERE organizer_id = $oid"));
$total_registrations = mysqli_num_rows(mysqli_query($conn, "SELECT r.id FROM registrations r JOIN events e ON r.event_id = e.id WHERE e.organizer_id = $oid"));
$upcoming_events = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM events WHERE organizer_id = $oid AND event_date >= CURDATE()"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Dashboard | Event Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; }

        /* Sidebar Styling */
        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            background: #1e293b; /* Deep slate */
            color: white;
            transition: all 0.3s;
        }
        .sidebar .nav-link {
            color: #cbd5e1;
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: #334155;
            color: #38bdf8; /* Sky blue */
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 40px;
        }

        /* Modern Stats Cards */
        .stat-card {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .icon-box {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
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
            <a class="nav-link active" href="dashboard.php"><i class="fa-solid fa-gauge me-2"></i> Dashboard</a>
            <a class="nav-link" href="manage_events.php"><i class="fa-solid fa-calendar-plus me-2"></i> Manage Events</a>
            <a class="nav-link" href="my_events.php"><i class="fa-solid fa-calendar-days me-2"></i> My Events</a>
            <a class="nav-link" href="reports.php"><i class="fa-solid fa-chart-line me-2"></i> Reports</a>
            <hr class="mx-3 text-secondary">
            <a class="nav-link text-danger mt-auto" href="../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold text-dark">Organizer Dashboard</h2>
                <p class="text-muted">Welcome back, Event Organizer.</p>
            </div>
            <div class="dropdown">
                <button class="btn btn-white shadow-sm border rounded-pill px-4 py-2" type="button">
                    <i class="fa-solid fa-user-tie me-2 text-success"></i> Organizer Profile
                </button>
            </div>
        </header>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card stat-card p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted fw-bold">MY EVENTS</h6>
                            <h2 class="fw-bold mb-0"><?php echo $my_events; ?></h2>
                        </div>
                        <div class="icon-box bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-calendar-star"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-success small"><i class="fa-solid fa-arrow-up"></i> Active Events</span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card stat-card p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted fw-bold">TOTAL REGISTRATIONS</h6>
                            <h2 class="fw-bold mb-0"><?php echo $total_registrations; ?></h2>
                        </div>
                        <div class="icon-box bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-success small"><i class="fa-solid fa-arrow-up"></i> Participants</span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card stat-card p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted fw-bold">UPCOMING EVENTS</h6>
                            <h2 class="fw-bold mb-0"><?php echo $upcoming_events; ?></h2>
                        </div>
                        <div class="icon-box bg-warning bg-opacity-10 text-warning">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-info small"><i class="fa-solid fa-calendar"></i> Scheduled</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-12">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Quick Actions</h5>
                        <div class="d-flex gap-3">
                            <a href="manage_events.php" class="btn btn-outline-primary rounded-3 px-4">Create New Event</a>
                            <a href="my_events.php" class="btn btn-outline-success rounded-3 px-4">View My Events</a>
                            <a href="reports.php" class="btn btn-outline-dark rounded-3 px-4">View Reports</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
