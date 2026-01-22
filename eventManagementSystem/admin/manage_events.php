<?php
include '../config/db.php';
// Role Security Check
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Handle event creation
if(isset($_POST['add_event'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $venue = mysqli_real_escape_string($conn, $_POST['venue']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $organizer_id = $_POST['organizer_id'];

    $sql = "INSERT INTO events (title, description, venue, event_date, event_time, organizer_id)
            VALUES ('$title', '$description', '$venue', '$event_date', '$event_time', '$organizer_id')";
    mysqli_query($conn, $sql);
    header("Location: manage_events.php");
    exit();
}

// Handle event update
if(isset($_POST['update_event'])) {
    $event_id = $_POST['event_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $venue = mysqli_real_escape_string($conn, $_POST['venue']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $organizer_id = $_POST['organizer_id'];

    $sql = "UPDATE events SET title='$title', description='$description', venue='$venue',
            event_date='$event_date', event_time='$event_time', organizer_id='$organizer_id'
            WHERE id=$event_id";
    mysqli_query($conn, $sql);
    header("Location: manage_events.php");
    exit();
}

// Handle event deletion
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $event_id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM events WHERE id = $event_id");
    header("Location: manage_events.php");
    exit();
}

// Fetch all events with organizer info
$events = mysqli_query($conn, "
    SELECT e.*, u.full_name as organizer_name, u.username as organizer_username,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id) as registration_count
    FROM events e
    LEFT JOIN users u ON e.organizer_id = u.id
    ORDER BY e.created_at DESC
");

// Fetch organizers for dropdown
$organizers = mysqli_query($conn, "SELECT id, full_name, username FROM users WHERE role='organizer'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events | Admin Dashboard</title>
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
            <a class="nav-link active" href="manage_events.php"><i class="fa-solid fa-calendar-days me-2"></i> Manage Events</a>
            <a class="nav-link" href="reports.php"><i class="fa-solid fa-chart-line me-2"></i> Reports</a>
            <hr class="mx-3 text-secondary">
            <a class="nav-link text-danger mt-auto" href="../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">Manage Events</h2>
                <p class="text-muted">Create and manage all events across the system</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEventModal">
                <i class="fa-solid fa-plus me-2"></i>Add New Event
            </button>
        </header>

        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Organizer</th>
                                <th>Date & Time</th>
                                <th>Venue</th>
                                <th>Registrations</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($event = mysqli_fetch_assoc($events)): ?>
                            <tr>
                                <td><?php echo $event['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                    <?php if($event['description']): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($event['description'], 0, 50)); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($event['organizer_name'] ?: 'Unknown'); ?>
                                    <br><small class="text-muted">@<?php echo htmlspecialchars($event['organizer_username'] ?: 'unknown'); ?></small>
                                </td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                    <br><small class="text-muted"><?php echo date('H:i', strtotime($event['event_time'])); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($event['venue']); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo $event['registration_count']; ?> registered</span>
                                </td>
                                <td>
                                    <?php
                                    $event_datetime = $event['event_date'] . ' ' . $event['event_time'];
                                    $is_past = strtotime($event_datetime) < time();
                                    ?>
                                    <span class="badge status-badge <?php echo $is_past ? 'bg-secondary' : 'bg-success'; ?>">
                                        <?php echo $is_past ? 'Past' : 'Upcoming'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $event['id']; ?>">
                                        <i class="fa-solid fa-edit"></i> Edit
                                    </button>
                                    <a href="?delete=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this event? This will also delete all registrations.')">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>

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
                                                    <div class="col-md-6">
                                                        <label class="form-label">Organizer</label>
                                                        <select name="organizer_id" class="form-select" required>
                                                            <?php
                                                            mysqli_data_seek($organizers, 0);
                                                            while($org = mysqli_fetch_assoc($organizers)): ?>
                                                            <option value="<?php echo $org['id']; ?>" <?php if($org['id'] == $event['organizer_id']) echo 'selected'; ?>>
                                                                <?php echo htmlspecialchars($org['full_name']); ?> (@<?php echo htmlspecialchars($org['username']); ?>)
                                                            </option>
                                                            <?php endwhile; ?>
                                                        </select>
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
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Event Modal -->
    <div class="modal fade" id="addEventModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Event</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Event Title</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Venue</label>
                                <input type="text" name="venue" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Event Date</label>
                                <input type="date" name="event_date" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Event Time</label>
                                <input type="time" name="event_time" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Organizer</label>
                                <select name="organizer_id" class="form-select" required>
                                    <?php
                                    mysqli_data_seek($organizers, 0);
                                    while($org = mysqli_fetch_assoc($organizers)): ?>
                                    <option value="<?php echo $org['id']; ?>">
                                        <?php echo htmlspecialchars($org['full_name']); ?> (@<?php echo htmlspecialchars($org['username']); ?>)
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_event" class="btn btn-success">Create Event</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
