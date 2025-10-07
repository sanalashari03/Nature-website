<?php
session_start();
require_once("database_connection.php");

// Create subscribers table if it doesn't exist
$create_subscribers_table = "CREATE TABLE IF NOT EXISTS `subscribers` (
    `subscriber_id` int(11) NOT NULL AUTO_INCREMENT,
    `subscriber_name` varchar(255) NOT NULL,
    `subscriber_email` varchar(255) NOT NULL,
    `user_id` int(11) DEFAULT NULL,
    `subscription_status` enum('Active','InActive') DEFAULT 'Active',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
    PRIMARY KEY (`subscriber_id`),
    UNIQUE KEY `subscriber_email` (`subscriber_email`),
    KEY `user_id` (`user_id`),
    CONSTRAINT `subscribers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

mysqli_query($database_connection, $create_subscribers_table);

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subscriber_name = trim($_POST['subscriber_name'] ?? '');
    $subscriber_email = trim($_POST['subscriber_email'] ?? '');
    $contact_phone = trim($_POST['contact_phone'] ?? '');
    $user_id = !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null;
    
    // Validation (email required, name optional)
    if (empty($subscriber_email) || !filter_var($subscriber_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Valid email is required.';
    } else {
        // Ensure contact_phone column exists
        @mysqli_query($database_connection, "ALTER TABLE subscribers ADD COLUMN IF NOT EXISTS contact_phone varchar(30) NULL AFTER subscriber_email");
        // Check if email already exists
        $check_email = "SELECT subscriber_id FROM subscribers WHERE subscriber_email = ?";
        $stmt = mysqli_prepare($database_connection, $check_email);
        mysqli_stmt_bind_param($stmt, "s", $subscriber_email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $error_message = 'This email is already subscribed.';
        } else {
            // Insert new subscriber
            $insert_subscriber = "INSERT INTO subscribers (subscriber_name, subscriber_email, contact_phone, user_id) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($database_connection, $insert_subscriber);
            mysqli_stmt_bind_param($stmt, "sssi", $subscriber_name, $subscriber_email, $contact_phone, $user_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $success_message = 'Thank you for subscribing! You will receive our newsletter soon.';
            } else {
                $error_message = 'Error subscribing. Please try again.';
            }
        }
    }
}

// Redirect back to the page with messages
$redirect_url = $_SERVER['HTTP_REFERER'] ?? 'index.php';
if ($success_message) {
    $redirect_url .= (strpos($redirect_url, '?') !== false ? '&' : '?') . 'subscription_success=1';
} elseif ($error_message) {
    $redirect_url .= (strpos($redirect_url, '?') !== false ? '&' : '?') . 'subscription_error=' . urlencode($error_message);
}

header("Location: " . $redirect_url);
exit();
?>
