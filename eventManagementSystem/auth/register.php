<?php include '../config/db.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <title>Register | Event System</title>
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5 card p-4 shadow-sm">
            <h3 class="text-center mb-4">Create Account</h3>
            <form method="POST">
                <input type="text" name="name" class="form-control mb-3" placeholder="Full Name" required>
                <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
                <input type="text" name="username" class="form-control mb-3" placeholder="Username" required>
                <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
                <select name="role" class="form-select mb-3">
                    <option value="participant">Participant</option>
                    <option value="organizer">Organizer</option>
                </select>
                <button type="submit" name="register" class="btn btn-success w-100">Register</button>
            </form>
            <?php
            if(isset($_POST['register'])){
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $user = mysqli_real_escape_string($conn, $_POST['username']);
                $role = mysqli_real_escape_string($conn, $_POST['role']);
                $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

                // Check if email or username already exists
                $check_sql = "SELECT id FROM users WHERE email = ? OR username = ?";
                $stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($stmt, "ss", $email, $user);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);

                if(mysqli_stmt_num_rows($stmt) > 0){
                    echo "<p class='text-danger mt-3'>Email or Username already exists. Please choose different ones.</p>";
                } else {
                    // Insert new user
                    $insert_sql = "INSERT INTO users (full_name, email, username, password, role) VALUES (?, ?, ?, ?, ?)";
                    $insert_stmt = mysqli_prepare($conn, $insert_sql);
                    mysqli_stmt_bind_param($insert_stmt, "sssss", $name, $email, $user, $pass, $role);
                    if(mysqli_stmt_execute($insert_stmt)){
                        echo "<p class='text-success mt-3'>Success! <a href='login.php'>Login here</a></p>";
                    } else {
                        echo "<p class='text-danger mt-3'>Registration failed. Please try again.</p>";
                    }
                    mysqli_stmt_close($insert_stmt);
                }
                mysqli_stmt_close($stmt);
            }
            ?>
        </div>
    </div>
</div>
</body>
</html>