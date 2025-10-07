<?php
session_start();
require_once("database_connection.php");

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php?msg=Please login to follow blogs&color=red");
    exit();
}

// Check if blog_id exists
if (!isset($_POST['blog_id'])) {
    header("Location: view_posts.php");
    exit();
}

$blog_id = mysqli_real_escape_string($database_connection, $_POST['blog_id']);
$user_id = $_SESSION['user']['user_id'];

// Check if blog exists
$blog_query = "SELECT blog_id FROM blog WHERE blog_id = '$blog_id' AND blog_status = 'Active'";
$blog_result = mysqli_query($database_connection, $blog_query);

if (mysqli_num_rows($blog_result) == 0) {
    header("Location: view_posts.php");
    exit();
}

// Check if already following
$follow_query = "SELECT status FROM following_blog 
                WHERE follower_id = '$user_id' 
                AND blog_following_id = '$blog_id'";
$follow_result = mysqli_query($database_connection, $follow_query);

if (mysqli_num_rows($follow_result) > 0) {
    $follow = mysqli_fetch_assoc($follow_result);
    
    if ($follow['status'] == 'Followed') {
        // Update to unfollow
        $query = "UPDATE following_blog 
                 SET status = 'Unfollowed', updated_at = NOW() 
                 WHERE follower_id = '$user_id' 
                 AND blog_following_id = '$blog_id'";
        $message = "Blog unfollowed successfully";
    } else {
        // Update to follow
        $query = "UPDATE following_blog 
                 SET status = 'Followed', updated_at = NOW() 
                 WHERE follower_id = '$user_id' 
                 AND blog_following_id = '$blog_id'";
        $message = "Blog followed successfully";
    }
} else {
    // Insert new follow
    $query = "INSERT INTO following_blog (follower_id, blog_following_id, status, created_at, updated_at) 
              VALUES ('$user_id', '$blog_id', 'Followed', NOW(), NOW())";
    $message = "Blog followed successfully";
}

if (mysqli_query($database_connection, $query)) {
    header("Location: " . $_SERVER['HTTP_REFERER'] . "&msg=$message&color=green");
} else {
    header("Location: " . $_SERVER['HTTP_REFERER'] . "&msg=Error following blog&color=red");
}
exit(); 