<?php
session_start();
require_once("database_connection.php");

echo "<h2>Authentication Test</h2>";

// Check session
if(isset($_SESSION['user'])) {
    echo "✅ User session exists<br>";
    echo "User ID: " . $_SESSION['user']['user_id'] . "<br>";
    echo "Role ID: " . $_SESSION['user']['role_id'] . "<br>";
    echo "Email: " . $_SESSION['user']['email'] . "<br>";
    
    if($_SESSION['user']['role_id'] == 1) {
        echo "<strong style='color: green;'>✅ User is Admin - Can access team management</strong><br>";
        echo "<a href='manage_team.php'>Go to Team Management</a><br>";
    } else {
        echo "<strong style='color: red;'>❌ User is not Admin - Cannot access team management</strong><br>";
    }
} else {
    echo "<strong style='color: red;'>❌ No user session found</strong><br>";
    echo "<a href='login.php'>Please login first</a><br>";
}

echo "<br><a href='dashboard.php'>Go to Dashboard</a><br>";
echo "<a href='debug_session.php'>Debug Session</a><br>";
?>
