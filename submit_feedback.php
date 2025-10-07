<?php
session_start();
require_once("database_connection.php");

// Validate form submission
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: feedback.php");
    exit();
}

// Get and sanitize input data
$user_name = mysqli_real_escape_string($database_connection, $_POST['user_name']);
$user_email = mysqli_real_escape_string($database_connection, $_POST['user_email']);
$subject = isset($_POST['subject']) ? mysqli_real_escape_string($database_connection, $_POST['subject']) : '';
$feedback = mysqli_real_escape_string($database_connection, $_POST['feedback']);

// For registered users
$user_id = null;
if (isset($_POST['user_id']) && isset($_SESSION['user']) && $_SESSION['user']['user_id'] == $_POST['user_id']) {
    $user_id = mysqli_real_escape_string($database_connection, $_POST['user_id']);
}

// Validate required fields
if (empty($user_name) || empty($user_email) || empty($subject) || empty($feedback)) {
    header("Location: feedback.php?msg=All fields are required&color=red");
    exit();
}

// Validate email format
if (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
    header("Location: feedback.php?msg=Invalid email format&color=red");
    exit();
}

// Validate subject and feedback length
if (strlen($subject) < 3) {
    header("Location: feedback.php?msg=Subject must be at least 3 characters long&color=red");
    exit();
}
// Validate feedback length
if (strlen($feedback) < 10) {
    header("Location: feedback.php?msg=Feedback must be at least 10 characters long&color=red");
    exit();
}

// Ensure subject column exists (safe no-op if already there)
@mysqli_query($database_connection, "ALTER TABLE user_feedback ADD COLUMN IF NOT EXISTS subject varchar(150) NULL AFTER user_email");

// Insert feedback into database (with subject)
$query = "INSERT INTO user_feedback (user_id, user_name, user_email, subject, feedback, created_at) 
          VALUES (" . ($user_id ? "'$user_id'" : "NULL") . ", '$user_name', '$user_email', '$subject', '$feedback', NOW())";

if (mysqli_query($database_connection, $query)) {
    // Get the feedback ID
    $feedback_id = mysqli_insert_id($database_connection);
    
    // Send email notification to admin
    $to = "admin@example.com"; // Replace with actual admin email
    $subject = "New Feedback Received (#$feedback_id)";
    $message = "New feedback received:\n\n";
    $message .= "Feedback ID: #$feedback_id\n";
    $message .= "Name: $user_name\n";
    $message .= "Email: $user_email\n";
    $message .= "User Type: " . ($user_id ? "Registered User (ID: $user_id)" : "Guest User") . "\n";
    $message .= "Subject: $subject\n\n";
    $message .= "Feedback:\n$feedback\n";
    $message .= "\nSubmitted on: " . date('Y-m-d H:i:s');
    
    $headers = "From: $user_email\r\n";
    $headers .= "Reply-To: $user_email\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    @mail($to, $subject, $message, $headers);

    // Different messages for registered and unregistered users
    $successMsg = $user_id 
        ? "Thank you for your feedback! We value our registered users' input."
        : "Thank you for your feedback! Consider registering to track your feedback and get responses.";
    
    header("Location: feedback.php?msg=" . urlencode($successMsg) . "&color=green");
} else {
    header("Location: feedback.php?msg=Error submitting feedback. Please try again.&color=red");
}
exit(); 