<?php
session_start();
require_once("config/database.php");

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle following actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'remove_follower':
                try {
                    $query = "DELETE FROM blog_followers 
                             WHERE blog_id = :blog_id AND user_id = :user_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":blog_id", $_POST['blog_id']);
                    $stmt->bindParam(":user_id", $_POST['user_id']);
                    $stmt->execute();
                    $_SESSION['success'] = "Follower removed successfully!";
                } catch(PDOException $e) {
                    $_SESSION['error'] = "Error: " . $e->getMessage();
                }
                break;
        }
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$blog_id = isset($_GET['blog_id']) ? $_GET['blog_id'] : '';

$search_conditions = [];
$params = [];

if (!empty($search)) {
    $search_conditions[] = "(u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search OR b.blog_title LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($blog_id)) {
    $search_conditions[] = "bf.blog_id = :blog_id";
    $params[':blog_id'] = $blog_id;
}

$where_clause = !empty($search_conditions) ? " WHERE " . implode(" AND ", $search_conditions) : "";

// Fetch following relationships with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$count_query = "SELECT COUNT(*) as total 
                FROM blog_followers bf
                LEFT JOIN user u ON bf.user_id = u.user_id
                LEFT JOIN blog b ON bf.blog_id = b.blog_id" . 
                $where_clause;

$following_query = "SELECT bf.*, 
                          u.first_name, u.last_name, u.email, u.user_image,
                          b.blog_title, b.blog_status,
                          bf.created_at as followed_date
                   FROM blog_followers bf
                   LEFT JOIN user u ON bf.user_id = u.user_id
                   LEFT JOIN blog b ON bf.blog_id = b.blog_id" . 
                   $where_clause . 
                   " ORDER BY bf.created_at DESC LIMIT :offset, :per_page";

try {
    // Get total count
    $stmt = $db->prepare($count_query);
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();
    $total_following = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_following / $per_page);

    // Get following relationships
    $stmt = $db->prepare($following_query);
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $following = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $following = [];
    $total_pages = 0;
}

// Get following statistics
try {
    $stats_query = "SELECT 
                        COUNT(DISTINCT bf.blog_id) as total_followed_blogs,
                        COUNT(DISTINCT bf.user_id) as total_followers,
                        (SELECT COUNT(*) FROM blog_followers bf2 
                         JOIN blog b2 ON bf2.blog_id = b2.blog_id 
                         WHERE b2.blog_status = 'Active') as active_blog_followers,
                        COUNT(*) as total_relationships
                    FROM blog_followers bf";
    $stmt = $db->query($stats_query);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get all blogs for filter dropdown
    $blogs_query = "SELECT blog_id, blog_title FROM blog ORDER BY blog_title";
    $stmt = $db->query($blogs_query);
    $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $stats = [
        'total_followed_blogs' => 0,
        'total_followers' => 0,
        'active_blog_followers' => 0,
        'total_relationships' => 0
    ];
    $blogs = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Following Blogs Management - Admin Dashboard</title>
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
        }
        .nav-link {
            color: rgba(255,255,255,0.8);
        }
        .nav-link:hover {
            color: white;
        }
        .user-image {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
        }
        .stats-card {
            transition: transform 0.3s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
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
                <a class="nav-link" href="dashboard.php">
                    <i class='bx bxs-dashboard'></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="users.php">
                    <i class='bx bxs-user'></i> Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="blogs.php">
                    <i class='bx bxl-blogger'></i> Blogs
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="following_blogs.php">
                    <i class='bx bx-rss'></i> Following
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
                <a class="nav-link" href="feedback.php">
                    <i class='bx bxs-message-dots'></i> Feedback
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="auth/logout.php">
                    <i class='bx bxs-log-out'></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2 class="mb-4">Following Blogs Management</h2>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card stats-card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Followed Blogs</h5>
                        <h2><?php echo $stats['total_followed_blogs']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Followers</h5>
                        <h2><?php echo $stats['total_followers']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Active Blog Followers</h5>
                        <h2><?php echo $stats['active_blog_followers']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-warning text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Relationships</h5>
                        <h2><?php echo $stats['total_relationships']; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search by user or blog..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="blog_id">
                            <option value="">All Blogs</option>
                            <?php foreach ($blogs as $blog): ?>
                                <option value="<?php echo $blog['blog_id']; ?>" 
                                        <?php echo $blog_id == $blog['blog_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($blog['blog_title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary me-2">Search</button>
                        <?php if (!empty($search) || !empty($blog_id)): ?>
                            <a href="following_blogs.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Following Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Blog</th>
                                <th>Blog Status</th>
                                <th>Followed Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($following as $follow): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo !empty($follow['user_image']) ? 'uploads/users/' . $follow['user_image'] : 'https://via.placeholder.com/40'; ?>" 
                                             class="user-image me-2" alt="User image">
                                        <div>
                                            <div><?php echo htmlspecialchars($follow['first_name'] . ' ' . $follow['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($follow['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($follow['blog_title']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $follow['blog_status'] === 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo $follow['blog_status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($follow['followed_date'])); ?></td>
                                <td>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to remove this follower?');">
                                        <input type="hidden" name="blog_id" value="<?php echo $follow['blog_id']; ?>">
                                        <input type="hidden" name="user_id" value="<?php echo $follow['user_id']; ?>">
                                        <input type="hidden" name="action" value="remove_follower">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Remove Follower">
                                            <i class='bx bx-user-x'></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php 
                                echo !empty($search) ? '&search=' . urlencode($search) : '';
                                echo !empty($blog_id) ? '&blog_id=' . urlencode($blog_id) : '';
                            ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 