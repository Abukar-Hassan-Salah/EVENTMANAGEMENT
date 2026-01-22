<?php include '../config/db.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <title>Login | Event System</title>
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-4 card p-4 shadow-sm">
            <h3 class="text-center mb-4 text-primary">Sign In</h3>
            <form method="POST">
                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
            </form>
            <?php
            if (isset($_POST['login'])) {
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $pass = $_POST['password'];

                // Use prepared statement to prevent SQL injection
                $stmt = mysqli_prepare($conn, "SELECT id, password, role FROM users WHERE email = ?");
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);

                if (mysqli_stmt_num_rows($stmt) > 0) {
                    mysqli_stmt_bind_result($stmt, $user_id, $hashed_password, $role);
                    mysqli_stmt_fetch($stmt);

                    if (password_verify($pass, $hashed_password) || $pass === $hashed_password) {
                        $_SESSION['user_id'] = $user_id;
                        $_SESSION['role'] = $role;
                        header("Location: ../" . $role . "/dashboard.php");
                        exit();
                    } else {
                        echo "<div class='alert alert-danger mt-3'>Invalid credentials</div>";
                    }
                } else {
                    echo "<div class='alert alert-danger mt-3'>Invalid credentials</div>";
                }
                mysqli_stmt_close($stmt);
            }
            ?>
        </div>
    </div>
</div>
</body>
</html>