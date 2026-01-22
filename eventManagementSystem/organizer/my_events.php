<?php
include '../config/db.php';
// Role Security Check
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'organizer') {
    header("Location: ../auth/login.php");
    exit();
}

$oid = $_SESSION['user_id'];

// Handle event update
if(isset($_POST['update_event'])) {
    $event_id = $_POST['event_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $venue = mysqli_real_escape_string($conn, $_POST['venue']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];

    $sql = "UPDATE events SET title='$title', description='$description', venue='$venue',
            event_date='$event_date', event_time='$event_time'
            WHERE id=$event_id AND organizer_id=$oid";
    mysqli_query($conn, $sql);
    header("Location: my_events.php");
    exit();
}

// Handle event deletion
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $event_id = $_GET['delete'];
    // Verify the event belongs to the current organizer
    $check = mysqli_query($conn, "SELECT id FROM events WHERE id=$event_id AND organizer_id=$oid");
    if(mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "DELETE FROM events WHERE id=$event_id");
        header("Location: my_events.php");
        exit();
    }
}

// Fetch organizer's events with registration counts
$events = mysqli_query($conn, "
    SELECT e.*,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id) as registration_count,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status='Confirmed') as confirmed_count,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.payment_status='Paid') as paid_count
    FROM events e
    WHERE e.organizer_id = $oid
    ORDER BY e.event_date DESC, e.event_time DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Events | Organizer Dashboard</title>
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
        .stats-badge {
            font-size: 0.75em;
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
            <a class="nav-link active" href="my_events.php"><i class="fa-solid fa-calendar-days me-2"></i> My Events</a>
            <a class="nav-link" href="reports.php"><i class="fa-solid fa-chart-line me-2"></i> Reports</a>
            <hr class="mx-3 text-secondary">
            <a class="nav-link text-danger mt-auto" href="../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">My Events</h2>
                <p class="text-muted">Manage your organized events</p>
            </div>
            <a href="manage_events.php" class="btn btn-primary">
                <i class="fa-solid fa-plus me-2"></i>Create New Event
            </a>
        </header>

        <?php if(mysqli_num_rows($events) > 0): ?>
        <div class="row g-4">
            <?php while($event = mysqli_fetch_assoc($events)):
                $event_datetime = $event['event_date'] . ' ' . $event['event_time'];
                $is_past = strtotime($event_datetime) < time();
                $is_upcoming = strtotime($event_datetime) > time();
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card event-card shadow-sm border-0 rounded-4 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($event['title']); ?></h5>
                            <span class="badge status-badge
                                <?php echo $is_past ? 'bg-secondary' : 'bg-success'; ?>">
                                <?php echo $is_past ? 'Past' : 'Upcoming'; ?>
                            </span>
                        </div>

                        <?php if($event['description']): ?>
                        <p class="card-text text-muted small mb-3"><?php echo htmlspecialchars(substr($event['description'], 0, 100)); ?>...</p>
                        <?php endif; ?>

                        <div class="mb-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <small class="text-muted d-block">Date</small>
                                    <strong><?php echo date('M d, Y', strtotime($event['event_date'])); ?></strong>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Time</small>
                                    <strong><?php echo date('H:i', strtotime($event['event_time'])); ?></strong>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted d-block">Venue</small>
                            <strong><?php echo htmlspecialchars($event['venue']); ?></strong>
                        </div>

                        <!-- Registration Stats -->
                        <div class="mb-3">
                            <div class="row g-2">
                                <div class="col-4 text-center">
                                    <span class="badge stats-badge bg-primary"><?php echo $event['registration_count']; ?></span>
                                    <br><small class="text-muted">Total</small>
                                </div>
                                <div class="col-4 text-center">
                                    <span class="badge stats-badge bg-success"><?php echo $event['confirmed_count']; ?></span>
                                    <br><small class="text-muted">Confirmed</small>
                                </div>
                                <div class="col-4 text-center">
                                    <span class="badge stats-badge bg-warning text-dark"><?php echo $event['paid_count']; ?></span>
                                    <br><small class="text-muted">Paid</small>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary btn-sm flex-fill" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $event['id']; ?>">
                                <i class="fa-solid fa-edit me-1"></i>Edit
                            </button>
                            <a href="?delete=<?php echo $event['id']; ?>" class="btn btn-outline-danger btn-sm flex-fill"
                               onclick="return confirm('Are you sure you want to delete this event? This will also delete all registrations.')">
                                <i class="fa-solid fa-trash me-1"></i>Delete
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Modal -->
            <div class="modal fade" id="editModal<?php echo $event['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Event</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Event Title</label>
                                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($event['title']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Venue</label>
                                        <input type="text" name="venue" class="form-control" value="<?php echo htmlspecialchars($event['venue']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Event Date</label>
                                        <input type="date" name="event_date" class="form-control" value="<?php echo $event['event_date']; ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Event Time</label>
                                        <input type="time" name="event_time" class="form-control" value="<?php echo $event['event_time']; ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($event['description']); ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="update_event" class="btn btn-primary">Update Event</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <div class="mb-4">
                <i class="fa-solid fa-calendar-xmark fa-4x text-muted"></i>
            </div>
            <h4 class="text-muted mb-3">No Events Yet</h4>
            <p class="text-muted mb-4">You haven't created any events yet. Start by creating your first event!</p>
            <a href="manage_events.php" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-plus me-2"></i>Create Your First Event
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
