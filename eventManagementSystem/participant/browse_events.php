<?php include '../config/db.php'; 
if($_SESSION['role'] != 'participant') header("Location: ../auth/login.php");

// Handle Registration
if(isset($_GET['register_id'])){
    $eid = $_GET['register_id'];
    $uid = $_SESSION['user_id'];
    mysqli_query($conn, "INSERT INTO registrations (event_id, participant_id) VALUES ('$eid', '$uid')");
    header("Location: dashboard.php?msg=success");
}
?>

<!DOCTYPE html>
<html>
<head>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <title>Browse Events</title>
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2 class="mb-4">Upcoming Events</h2>
    <div class="row">
        <?php
        $res = mysqli_query($conn, "SELECT * FROM events ORDER BY event_date ASC");
        while($row = mysqli_fetch_assoc($res)){
        ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title"><?php echo $row['title']; ?></h5>
                    <p class="text-muted mb-1 small"><i class="bi bi-geo-alt"></i> <?php echo $row['venue']; ?></p>
                    <p class="card-text"><?php echo substr($row['description'], 0, 100); ?>...</p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-primary"><?php echo $row['event_date']; ?></span>
                        <a href="?register_id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm">Join Event</a>
                    </div>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>
</div>
</body>
</html>