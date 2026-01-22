<?php
session_start();
// If not logged in, go to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
} else {
    // Redirect to the dashboard based on user role
    header("Location: " . $_SESSION['role'] . "/dashboard.php");
    exit();
}
?>