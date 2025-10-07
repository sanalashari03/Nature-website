<?php
session_start();
require_once("database_connection.php");

// Check if user is logged in and is admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role_id'] != 1) {
    header("Location: index.php");
    exit();
}

// Debug: Check session data (remove this after testing)
// echo "<pre>Session data: "; print_r($_SESSION); echo "</pre>";

// Fetch dashboard statistics
$stats = [];
$queries = [
    'users' => "SELECT COUNT(*) as count FROM user",
    'posts' => "SELECT COUNT(*) as count FROM post",
    'comments' => "SELECT COUNT(*) as count FROM post_comment",
    'categories' => "SELECT COUNT(*) as count FROM category",
    'pending_users' => "SELECT COUNT(*) as count FROM user WHERE is_approved = 'Pending'",
    'active_blogs' => "SELECT COUNT(*) as count FROM blog WHERE blog_status = 'Active'",
    'recent_feedback' => "SELECT COUNT(*) as count FROM user_feedback WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
];

foreach ($queries as $key => $query) {
    $result = mysqli_query($database_connection, $query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats[$key] = $row['count'];
    } else {
        $stats[$key] = 0;
    }
}

// Fetch recent activities
$recent_activities_query = "
    (SELECT 'New User' as type, first_name as title, created_at, user_id as id FROM user ORDER BY created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'New Post' as type, post_title as title, created_at, post_id as id FROM post ORDER BY created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'New Comment' as type, comment as title, created_at, post_comment_id as id FROM post_comment ORDER BY created_at DESC LIMIT 5)
    ORDER BY created_at DESC LIMIT 10
";

// Fetch recent feedback
$recent_feedback = [];
$feedback_query = "SELECT feedback_id, user_name, subject, LEFT(feedback, 80) AS preview, created_at FROM user_feedback ORDER BY created_at DESC LIMIT 5";
$feedback_result = mysqli_query($database_connection, $feedback_query);
if ($feedback_result) {
    while ($row = mysqli_fetch_assoc($feedback_result)) {
        $recent_feedback[] = $row;
    }
}

// Fetch recent activities
$recent_activities = [];
$activities_result = mysqli_query($database_connection, $recent_activities_query);
if ($activities_result) {
    while ($row = mysqli_fetch_assoc($activities_result)) {
        $recent_activities[] = $row;
    }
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
            overflow-y: auto;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .nav-link {
            color: rgba(255,255,255,0.8);
        }
        .nav-link:hover {
            color: white;
        }
        .nav-link.text-danger {
            color: #dc3545 !important;
        }
        .nav-link.text-danger:hover {
            color: #fff !important;
            background-color: #dc3545;
        }
        .stat-card {
            border-radius: 10px;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .activity-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white">
                <?php 
                echo isset($_SESSION['user_name']) 
                    ? htmlspecialchars($_SESSION['user_name']) 
                    : 'Admin'; 
            ?>
        </h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class='bx bxs-dashboard'></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="users.php">
                    <i class='bx bxs-user'></i> Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="posts.php">
                    <i class='bx bxs-file'></i> Posts
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="categories.php">
                    <i class='bx bxs-category'></i> Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="comments.php">
                    <i class='bx bxs-comment'></i> Comments
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="add_slider.php">
                    <i class='bx bxs-image-add'></i> Slider
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage_team.php">
                    <i class='bx bxs-group'></i> Team Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage_feedback.php">
                    <i class='bx bxs-message'></i> Manage Feedback
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage_footer.php">
                    <i class='bx bxs-footer'></i> Footer Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage_subscribers.php">
                    <i class='bx bxs-envelope'></i> Subscribers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="settings.php">
                    <i class='bx bxs-cog'></i> Settings
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-danger fw-bold" href="logout.php" style="background-color: rgba(220, 53, 69, 0.1); border-radius: 5px; padding: 8px 12px;">
                    <i class='bx bxs-log-out'></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Dashboard Overview</h2>
            <div>
                <span class="text-muted me-3">Welcome, <?php echo htmlspecialchars($_SESSION['user']['first_name'] ?? 'Admin'); ?>!</span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class='bx bxs-log-out'></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card stat-card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Users</h5>
                        <h2><?php echo $stats['users']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Active Posts</h5>
                        <h2><?php echo $stats['posts']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Comments</h5>
                        <h2><?php echo $stats['comments']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-warning text-white">
                    <div class="card-body">
                        <h5 class="card-title">Categories</h5>
                        <h2><?php echo $stats['categories']; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Activities -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Recent Activities</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($recent_activities as $activity): ?>
                        <div class="activity-item">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong><?php echo htmlspecialchars($activity['type']); ?>:</strong>
                                    <?php echo htmlspecialchars($activity['title']); ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Quick Stats</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="text-muted">Pending Users</label>
                            <h4><?php echo $stats['pending_users']; ?></h4>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted">Active Blogs</label>
                            <h4><?php echo $stats['active_blogs']; ?></h4>
                        </div>
                        <div>
                            <label class="text-muted">Recent Feedback (7 days)</label>
                            <h4><?php echo $stats['recent_feedback']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Feedback -->
        <div class="row mt-4" id="recent-feedback">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Recent Feedback</h5>
                        <a href="feedback.php" class="btn btn-sm btn-outline-primary">Open Feedback Page</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_feedback)): ?>
                            <p class="text-muted mb-0">No feedback yet.</p>
                        <?php else: ?>
                            <?php foreach ($recent_feedback as $fb): ?>
                                <div class="activity-item">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?php echo htmlspecialchars($fb['subject'] ?: 'Feedback'); ?></strong>
                                            <div class="text-muted small">by <?php echo htmlspecialchars($fb['user_name'] ?: 'Guest'); ?></div>
                                            <div><?php echo htmlspecialchars($fb['preview']); ?>...</div>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo date('M d, Y H:i', strtotime($fb['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 