<?php
include '../config/db.php';
// Role Security Check
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'participant') {
    header("Location: ../auth/login.php");
    exit();
}

$uid = $_SESSION['user_id'];

// Handle registration cancellation
if(isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $registration_id = $_GET['cancel'];
    // Verify the registration belongs to the current user
    $check = mysqli_query($conn, "SELECT id FROM registrations WHERE id=$registration_id AND participant_id=$uid");
    if(mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "DELETE FROM registrations WHERE id=$registration_id");
        header("Location: my_registrations.php");
        exit();
    }
}

// Fetch user's registrations with event details
$registrations = mysqli_query($conn, "
    SELECT r.*, e.title, e.description, e.venue, e.event_date, e.event_time,
           u.full_name as organizer_name, r.status, r.payment_status
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    LEFT JOIN users u ON e.organizer_id = u.id
    WHERE r.participant_id = $uid
    ORDER BY e.event_date DESC, e.event_time DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Registrations | Participant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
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
        .status-badge {
            font-size: 0.8em;
        }
        .event-card {
            transition: transform 0.2s;
        }
        .event-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

    <div class="sidebar d-flex flex-column">
        <div class="p-4 mb-4">
            <h4 class="fw-bold text-white"><i class="fa-solid fa-calendar-check me-2"></i>EVENTLY</h4>
            <small class="text-secondary">Participant Panel</small>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link" href="dashboard.php"><i class="fa-solid fa-gauge me-2"></i> Dashboard</a>
            <a class="nav-link" href="browse_events.php"><i class="fa-solid fa-search me-2"></i> Browse Events</a>
            <a class="nav-link active" href="my_registrations.php"><i class="fa-solid fa-ticket me-2"></i> My Registrations</a>
            <a class="nav-link" href="profile.php"><i class="fa-solid fa-user me-2"></i> My Profile</a>
            <hr class="mx-3 text-secondary">
            <a class="nav-link text-danger mt-auto" href="../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">My Registrations</h2>
                <p class="text-muted">Manage your event registrations</p>
            </div>
            <a href="browse_events.php" class="btn btn-primary">
                <i class="fa-solid fa-plus me-2"></i>Browse More Events
            </a>
        </header>

        <?php if(mysqli_num_rows($registrations) > 0): ?>
        <div class="row g-4">
            <?php while($reg = mysqli_fetch_assoc($registrations)):
                $event_datetime = $reg['event_date'] . ' ' . $reg['event_time'];
                $is_past = strtotime($event_datetime) < time();
                $is_upcoming = strtotime($event_datetime) > time();
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card event-card shadow-sm border-0 rounded-4 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($reg['title']); ?></h5>
                            <span class="badge status-badge
                                <?php
                                if($reg['status'] == 'Confirmed') echo 'bg-success';
                                elseif($reg['status'] == 'Pending') echo 'bg-warning text-dark';
                                else echo 'bg-danger';
                                ?>">
                                <?php echo $reg['status']; ?>
                            </span>
                        </div>

                        <?php if($reg['description']): ?>
                        <p class="card-text text-muted small mb-3"><?php echo htmlspecialchars(substr($reg['description'], 0, 100)); ?>...</p>
                        <?php endif; ?>

                        <div class="mb-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <small class="text-muted d-block">Date</small>
                                    <strong><?php echo date('M d, Y', strtotime($reg['event_date'])); ?></strong>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Time</small>
                                    <strong><?php echo date('H:i', strtotime($reg['event_time'])); ?></strong>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted d-block">Venue</small>
                            <strong><?php echo htmlspecialchars($reg['venue']); ?></strong>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted d-block">Organizer</small>
                            <strong><?php echo htmlspecialchars($reg['organizer_name'] ?: 'Unknown'); ?></strong>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted d-block">Payment Status</small>
                            <span class="badge
                                <?php
                                if($reg['payment_status'] == 'Paid') echo 'bg-success';
                                else echo 'bg-danger';
                                ?>">
                                <?php echo $reg['payment_status']; ?>
                            </span>
                        </div>

                        <div class="d-flex gap-2">
                            <?php if($is_upcoming && $reg['status'] != 'Cancelled'): ?>
                            <a href="?cancel=<?php echo $reg['id']; ?>" class="btn btn-outline-danger btn-sm flex-fill"
                               onclick="return confirm('Are you sure you want to cancel this registration?')">
                                <i class="fa-solid fa-times me-1"></i>Cancel
                            </a>
                            <?php endif; ?>

                            <div class="btn-group flex-fill">
                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-info-circle me-1"></i>Details
                                </button>
                                <ul class="dropdown-menu">
                                    <li><strong class="dropdown-item-text">Registration ID: <?php echo $reg['id']; ?></strong></li>
                                    <li><span class="dropdown-item-text">Registered: <?php echo date('M d, Y H:i', strtotime($reg['registration_date'])); ?></span></li>
                                    <?php if($is_past): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><span class="dropdown-item-text text-success"><i class="fa-solid fa-check-circle me-1"></i>Event Completed</span></li>
                                    <?php elseif($is_upcoming): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><span class="dropdown-item-text text-info"><i class="fa-solid fa-clock me-1"></i>Upcoming Event</span></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <div class="mb-4">
                <i class="fa-solid fa-ticket fa-4x text-muted"></i>
            </div>
            <h4 class="text-muted mb-3">No Registrations Yet</h4>
            <p class="text-muted mb-4">You haven't registered for any events yet. Browse available events to get started!</p>
            <a href="browse_events.php" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-search me-2"></i>Browse Events
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
