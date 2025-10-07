<?php
// Simple test script to verify team management setup
require_once("database_connection.php");

echo "<h2>Team Management Setup Test</h2>";

// Test 1: Check if team_members table exists
$table_check = "SHOW TABLES LIKE 'team_members'";
$result = mysqli_query($database_connection, $table_check);

if(mysqli_num_rows($result) > 0) {
    echo "✅ Team members table exists<br>";
    
    // Test 2: Check if there are any team members
    $count_query = "SELECT COUNT(*) as count FROM team_members";
    $count_result = mysqli_query($database_connection, $count_query);
    $count = mysqli_fetch_assoc($count_result)['count'];
    
    echo "✅ Found $count team members in database<br>";
    
    // Test 3: Display team members
    $team_query = "SELECT * FROM team_members ORDER BY member_id ASC";
    $team_result = mysqli_query($database_connection, $team_query);
    
    if(mysqli_num_rows($team_result) > 0) {
        echo "<h3>Current Team Members:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Position</th><th>Status</th><th>Image</th></tr>";
        
        while($member = mysqli_fetch_assoc($team_result)) {
            echo "<tr>";
            echo "<td>" . $member['member_id'] . "</td>";
            echo "<td>" . $member['member_name'] . "</td>";
            echo "<td>" . $member['member_position'] . "</td>";
            echo "<td>" . $member['member_status'] . "</td>";
            echo "<td>" . $member['member_image'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} else {
    echo "❌ Team members table does not exist<br>";
    echo "Please run the setup first by visiting about.php<br>";
}

echo "<br><h3>Quick Links:</h3>";
echo "<a href='about.php'>View About Page (with team section)</a><br>";
echo "<a href='manage_team.php'>Manage Team (Admin Panel)</a><br>";
echo "<a href='dashboard.php'>Dashboard</a><br>";
?>
