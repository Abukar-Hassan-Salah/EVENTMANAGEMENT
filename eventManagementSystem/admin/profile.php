<?php
include '../config/db.php';
// Role Security Check
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle profile update
if(isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);

    // Check if email is already taken by another user
    $email_check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email' AND id != $uid");
    if(mysqli_num_rows($email_check) > 0) {
        $message = "Email is already taken by another user.";
        $message_type = "danger";
    } else {
        // Check if username is already taken by another user
        $username_check = mysqli_query($conn, "SELECT id FROM users WHERE username='$username' AND id != $uid");
        if(mysqli_num_rows($username_check) > 0) {
            $message = "Username is already taken by another user.";
            $message_type = "danger";
        } else {
            // Update profile
            $sql = "UPDATE users SET full_name='$full_name', email='$email', username='$username' WHERE id=$uid";
            if(mysqli_query($conn, $sql)) {
                $message = "Profile updated successfully!";
                $message_type = "success";
                // Update session data
                $_SESSION['username'] = $username;
            } else {
                $message = "Error updating profile. Please try again.";
                $message_type = "danger";
            }
        }
    }
}

// Handle password change
if(isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Get current password hash
    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT password FROM users WHERE id=$uid"));

    if(password_verify($current_password, $user['password'])) {
        if($new_password === $confirm_password) {
            if(strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET password='$hashed_password' WHERE id=$uid";
                if(mysqli_query($conn, $sql)) {
                    $message = "Password changed successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error changing password. Please try again.";
                    $message_type = "danger";
                }
            } else {
                $message = "New password must be at least 6 characters long.";
                $message_type = "danger";
            }
        } else {
            $message = "New passwords do not match.";
            $message_type = "danger";
        }
    } else {
        $message = "Current password is incorrect.";
        $message_type = "danger";
    }
}

// Fetch user data
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$uid"));

// Fetch admin statistics
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM events) as total_events,
        (SELECT COUNT(*) FROM registrations) as total_registrations,
        (SELECT COUNT(*) FROM users WHERE role='admin') as admin_count,
        (SELECT COUNT(*) FROM users WHERE role='organizer') as organizer_count,
        (SELECT COUNT(*) FROM users WHERE role='participant') as participant_count
"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile | Admin Dashboard</title>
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
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: bold;
        }
        .stat-card {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-5px); }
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
            <a class="nav-link" href="reports.php"><i class="fa-solid fa-chart-line me-2"></i> Reports</a>
            <hr class="mx-3 text-secondary">
            <a class="nav-link text-danger mt-auto" href="../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">Admin Profile</h2>
                <p class="text-muted">Manage your administrator account</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </header>

        <?php if($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show mb-4" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Profile Overview -->
            <div class="col-lg-4">
                <div class="card stat-card p-4 text-center mb-4">
                    <div class="profile-avatar mx-auto mb-3">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                    <p class="text-muted mb-2">@<?php echo htmlspecialchars($user['username']); ?></p>
                    <span class="badge bg-danger"><?php echo ucfirst($user['role']); ?></span>
                    <hr>
                    <div class="row g-2">
                        <div class="col-4">
                            <strong><?php echo $stats['total_users']; ?></strong>
                            <br><small class="text-muted">Users</small>
                        </div>
                        <div class="col-4">
                            <strong><?php echo $stats['total_events']; ?></strong>
                            <br><small class="text-muted">Events</small>
                        </div>
                        <div class="col-4">
                            <strong><?php echo $stats['total_registrations']; ?></strong>
                            <br><small class="text-muted">Regs</small>
                        </div>
                    </div>
                </div>

                <div class="card stat-card p-4">
                    <h6 class="fw-bold mb-3">System Overview</h6>
                    <div class="mb-2">
                        <small class="text-muted d-block">Administrator Since</small>
                        <strong><?php echo date('F Y', strtotime($user['created_at'])); ?></strong>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block">Email</small>
                        <strong><?php echo htmlspecialchars($user['email']); ?></strong>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block">User Distribution</small>
                        <div class="row g-1">
                            <div class="col-4 text-center">
                                <strong><?php echo $stats['admin_count']; ?></strong>
                                <br><small class="text-muted">Admins</small>
                            </div>
                            <div class="col-4 text-center">
                                <strong><?php echo $stats['organizer_count']; ?></strong>
                                <br><small class="text-muted">Orgs</small>
                            </div>
                            <div class="col-4 text-center">
                                <strong><?php echo $stats['participant_count']; ?></strong>
                                <br><small class="text-muted">Parts</small>
                            </div>
                        </div>
                    </div>
                    <div class="mb-0">
                        <small class="text-muted d-block">Last Login</small>
                        <strong><?php echo date('M d, Y H:i'); ?></strong>
                    </div>
                </div>
            </div>

            <!-- Profile Settings -->
            <div class="col-lg-8">
                <!-- Update Profile -->
                <div class="card stat-card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-user-edit me-2"></i>Update Profile Information</h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fa-solid fa-save me-2"></i>Update Profile
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="card stat-card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fa-solid fa-key me-2"></i>Change Password</h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" class="form-control" required minlength="6">
                                    <small class="form-text text-muted">Minimum 6 characters</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="fa-solid fa-lock me-2"></i>Change Password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Admin Privileges Info -->
                <div class="card stat-card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-shield-alt me-2"></i>Administrator Privileges</h5>
                    </div>
                    <div class="card-body p-4">
                        <p class="mb-3">As a system administrator, you have full access to all platform features and data.</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="border rounded p-3">
                                    <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-users me-2"></i>User Management</h6>
                                    <ul class="list-unstyled small mb-0">
                                        <li>• View all users</li>
                                        <li>• Edit user profiles</li>
                                        <li>• Change user roles</li>
                                        <li>• Delete users</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded p-3">
                                    <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-calendar-days me-2"></i>Event Management</h6>
                                    <ul class="list-unstyled small mb-0">
                                        <li>• View all events</li>
                                        <li>• Create events</li>
                                        <li>• Edit any event</li>
                                        <li>• Delete events</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded p-3">
                                    <h6 class="fw-bold text-warning mb-2"><i class="fa-solid fa-chart-line me-2"></i>Analytics & Reports</h6>
                                    <ul class="list-unstyled small mb-0">
                                        <li>• System-wide analytics</li>
                                        <li>• Generate reports</li>
                                        <li>• Export data</li>
                                        <li>• Performance metrics</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded p-3">
                                    <h6 class="fw-bold text-info mb-2"><i class="fa-solid fa-cogs me-2"></i>System Administration</h6>
                                    <ul class="list-unstyled small mb-0">
                                        <li>• Database access</li>
                                        <li>• System monitoring</li>
                                        <li>• Security management</li>
                                        <li>• Platform configuration</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
