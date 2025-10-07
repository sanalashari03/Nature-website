<?php
session_start();
require_once("database_connection.php");



$email = $_POST['email'];
$password = $_POST['password'];

// Use prepared statement to avoid SQL Injection
$stmt = $database_connection->prepare("SELECT * FROM user WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $row = $result->fetch_assoc();

    $approved = strtolower($row['is_approved']);
    $active = strtolower($row['is_active']);
    $role = $row['role_id'];

    if (!password_verify($password, $row['password'])) {
        header("location:login.php?msg=Incorrect Password!&color=red");
        exit();
    }

    // Approval and Activation Checks
    if ($approved === 'pending') {
        header("location:login.php?msg=Your account is pending approval.&color=orange");
        exit();
    } elseif ($approved === 'rejected') {
        header("location:login.php?msg=Your account has been rejected.&color=red");
        exit();
    } elseif ($approved === 'approved') {
        if ($active !== 'active') {
            header("location:login.php?msg=Your account is not active. Please contact admin.&color=darkred");
            exit();
        }

        $_SESSION['user'] = $row;
        
        // Simplified redirects: admin -> dashboard, user -> index
        if ($role == 1) {
            header("location: dashboard.php");
        } else {
            header("location: index.php");
        }
        exit();
    } else {
        header("location:login.php?msg=Unknown approval status. Contact admin.&color=gray");
        exit();
    }

} else {
    header("location:login.php?msg=Email Not Found!&color=red");
    exit();
}
?>
