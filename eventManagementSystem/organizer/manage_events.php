<?php include '../config/db.php'; 
if($_SESSION['role'] != 'organizer') header("Location: ../auth/login.php");

// Create Event
if(isset($_POST['add_event'])){
    $title = $_POST['title'];
    $desc = $_POST['desc'];
    $venue = $_POST['venue'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $oid = $_SESSION['user_id'];

    $sql = "INSERT INTO events (title, description, venue, event_date, event_time, organizer_id) 
            VALUES ('$title', '$desc', '$venue', '$date', '$time', '$oid')";
    mysqli_query($conn, $sql);
}
?>

<!DOCTYPE html>
<html>
<head>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <title>Organizer Dashboard</title>
</head>
<body>
<div class="container mt-4">
    <h2 class="mb-4">Manage My Events</h2>
    
    <div class="card p-3 mb-5">
        <h5>Create New Event</h5>
        <form method="POST" class="row g-3">
            <div class="col-md-6"><input type="text" name="title" class="form-control" placeholder="Event Title" required></div>
            <div class="col-md-6"><input type="text" name="venue" class="form-control" placeholder="Venue" required></div>
            <div class="col-md-4"><input type="date" name="date" class="form-control" required></div>
            <div class="col-md-4"><input type="time" name="time" class="form-control" required></div>
            <div class="col-12"><textarea name="desc" class="form-control" placeholder="Description"></textarea></div>
            <div class="col-12"><button name="add_event" class="btn btn-success">Publish Event</button></div>
        </form>
    </div>

    <table class="table table-hover">
        <thead class="table-dark">
            <tr><th>Title</th><th>Date</th><th>Venue</th><th>Registrations</th></tr>
        </thead>
        <tbody>
            <?php
            $oid = $_SESSION['user_id'];
            $res = mysqli_query($conn, "SELECT e.*, (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id) as count 
                                       FROM events e WHERE e.organizer_id='$oid'");
            while($row = mysqli_fetch_assoc($res)){
                echo "<tr>
                    <td>{$row['title']}</td>
                    <td>{$row['event_date']}</td>
                    <td>{$row['venue']}</td>
                    <td><span class='badge bg-info'>{$row['count']} Joined</span></td>
                </tr>";
            }
            ?>
        </tbody>
    </table>
</div>
</body>
</html>