<?php
// session_start();
require_once("config/database.php");

// Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
//     header("Location: index.php");
//     exit();
// }

// Fetch global CSS settings
$database = new Database();
$db = $database->getConnection();
$css_settings = [];
try {
    $query = "SELECT setting_key, setting_value FROM setting WHERE setting_status = 'Active'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $css_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error fetching CSS settings: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <style>
        .sidebar {
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            background: #2c3e50;
            color: white;
            padding-top: 20px;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
            font-size: <?php echo isset($css_settings['font_size']) ? htmlspecialchars($css_settings['font_size']) . 'px' : '16px'; ?>;
            color: <?php echo isset($css_settings['text_color']) ? htmlspecialchars($css_settings['text_color']) : '#000000'; ?>;
        }
        .nav-link {
            color: rgba(255,255,255,0.8);
        }
        .nav-link:hover {
            color: white;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php"><i class='bx bxs-dashboard'></i> Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="settings.php"><i class='bx bxs-cog'></i> Settings</a>
            </li>
        </ul>
    </div>