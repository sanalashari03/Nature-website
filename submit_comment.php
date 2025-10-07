<?php
session_start();
require_once("database_connection.php");

// Check if post data exists
if (!isset($_POST['post_id']) || !isset($_POST['comment'])) {
    header("Location: view_posts.php");
    exit();
}

$post_id = mysqli_real_escape_string($database_connection, $_POST['post_id']);
$comment = mysqli_real_escape_string($database_connection, $_POST['comment']);

// Determine user context: logged-in or guest
$user_id = null;
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user']['user_id'];
}

// Optional guest info
$guest_name = isset($_POST['guest_name']) ? mysqli_real_escape_string($database_connection, $_POST['guest_name']) : null;
$guest_email = isset($_POST['guest_email']) ? mysqli_real_escape_string($database_connection, $_POST['guest_email']) : null;

// Check if post exists and comments are allowed
$post_query = "SELECT is_comment_allowed FROM post WHERE post_id = '$post_id' AND post_status = 'Active'";
$post_result = mysqli_query($database_connection, $post_query);

if (mysqli_num_rows($post_result) == 0) {
    header("Location: view_posts.php");
    exit();
}

$post = mysqli_fetch_assoc($post_result);
if (!$post['is_comment_allowed']) {
    header("Location: view_post.php?id=$post_id&msg=Comments are not allowed on this post&color=red");
    exit();
}

// Insert comment (support guest comments when user_id is null)
if ($user_id) {
    $query = "INSERT INTO post_comment (post_id, user_id, comment, is_active, created_at) 
              VALUES ('$post_id', '$user_id', '$comment', 'Active', NOW())";
} else {
    $guest_name_sql = $guest_name ? "'{$guest_name}'" : "NULL";
    $guest_email_sql = $guest_email ? "'{$guest_email}'" : "NULL";
    $query = "INSERT INTO post_comment (post_id, comment, guest_name, guest_email, is_active, created_at) 
              VALUES ('$post_id', '$comment', $guest_name_sql, $guest_email_sql, 'Active', NOW())";
}

if (mysqli_query($database_connection, $query)) {
    header("Location: view_post.php?id=$post_id&msg=Comment posted successfully&color=green");
} else {
    header("Location: view_post.php?id=$post_id&msg=Error posting comment&color=red");
}
exit(); 