<?php
session_start();
require_once("config/database.php");

// Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
//     header("Location: index.php");
//     exit();
// }

$database = new Database();
$db = $database->getConnection();

// Handle blog actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'activate':
                $query = "UPDATE blog SET blog_status = 'Active' WHERE blog_id = :id";
                break;
            case 'deactivate':
                $query = "UPDATE blog SET blog_status = 'InActive' WHERE blog_id = :id";
                break;
            case 'delete':
                // Check if blog has any posts
                try {
                    $check_stmt = $db->prepare("SELECT COUNT(*) as post_count FROM post WHERE blog_id = :id");
                    $check_stmt->bindParam(":id", $_POST['blog_id']);
                    $check_stmt->execute();
                    $count = $check_stmt->fetch(PDO::FETCH_ASSOC)['post_count'];
                    
                    if ($count > 0) {
                        $_SESSION['error'] = "Cannot delete blog: It has existing posts";
                    } else {
                        $query = "DELETE FROM blog WHERE blog_id = :id";
                    }
                } catch(PDOException $e) {
                    $_SESSION['error'] = "Error checking blog data: " . $e->getMessage();
                }
                break;
        }

        if (isset($query) && !isset($_SESSION['error'])) {
            try {
                $stmt = $db->prepare($query);
                $stmt->bindParam(":id", $_POST['blog_id']);
                $stmt->execute();
                $_SESSION['success'] = "Blog updated successfully!";
            } catch(PDOException $e) {
                $_SESSION['error'] = "Error: " . $e->getMessage();
            }
        }
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

$search_conditions = [];
$params = [];

if (!empty($search)) {
    $search_conditions[] = "(b.blog_title LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status)) {
    $search_conditions[] = "b.blog_status = :status";
    $params[':status'] = $status;
}

$where_clause = !empty($search_conditions) ? " WHERE " . implode(" AND ", $search_conditions) : "";

// Fetch blogs with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$count_query = "SELECT COUNT(*) as total 
                FROM blog b 
                LEFT JOIN user u ON b.user_id = u.user_id" . $where_clause;

$blogs_query = "SELECT b.blog_id, b.blog_title, b.blog_status, b.blog_background_image, b.created_at, 
                       b.post_per_page, u.first_name, u.last_name,
                       (SELECT COUNT(*) FROM post WHERE blog_id = b.blog_id) as post_count,
                       (SELECT COUNT(*) FROM following_blog WHERE blog_id = b.blog_id) as follower_count
                FROM blog b
                LEFT JOIN user u ON b.user_id = u.user_id" . 
                $where_clause . 
                " ORDER BY b.created_at DESC LIMIT :offset, :per_page";

try {
    // Get total count
    $stmt = $db->prepare($count_query);
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();
    $total_blogs = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_blogs / $per_page);

    // Get blogs
    $stmt = $db->prepare($blogs_query);
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $blogs = [];
    $total_pages = 0;
}

// Get blog statistics
try {
    $stats_query = "SELECT 
                        COUNT(*) as total_blogs,
                        SUM(CASE WHEN blog_status = 'Active' THEN 1 ELSE 0 END) as active_count,
                        SUM(CASE WHEN blog_status = 'InActive' THEN 1 ELSE 0 END) as inactive_count,
                        (SELECT COUNT(*) FROM post) as total_posts
                    FROM blog";
    $stmt = $db->query($stats_query);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $stats = [
        'total_blogs' => 0,
        'active_count' => 0,
        'inactive_count' => 0,
        'total_posts' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Management - Admin Dashboard</title>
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
        .blog-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white">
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
                <a class="nav-link" href="posts.php">
                    <i class='bx bxs-file'></i> Posts
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="blogs.php">
                    <i class='bx bxs-blog'></i> Blogs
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Blog Management</h2>
            <a href="add_blog.php" class="btn btn-primary">
                <i class='bx bx-plus'></i> Add New Blog
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card stats-card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Blogs</h5>
                        <h2><?php echo $stats['total_blogs']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Active Blogs</h5>
                        <h2><?php echo $stats['active_count']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-danger text-white">
                    <div class="card-body">
                        <h5 class="card-title">Inactive Blogs</h5>
                        <h2><?php echo $stats['inactive_count']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Posts</h5>
                        <h2><?php echo $stats['total_posts']; ?></h2>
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
                               placeholder="Search blogs..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="Active" <?php echo $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="InActive" <?php echo $status === 'InActive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary me-2">Search</button>
                        <?php if (!empty($search) || !empty($status)): ?>
                            <a href="blogs.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Messages -->
        

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Blogs Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Blog</th>
                                <th>Owner</th>
                                <th>Posts</th>
                                <th>Followers</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($blogs as $blog): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo !empty($blog['blog_background_image']) ? 'uploads/blogs/' . $blog['blog_background_image'] : 'https://via.placeholder.com/60'; ?>" 
                                             class="blog-image me-2" alt="Blog image">
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($blog['blog_title']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($blog['first_name'] . ' ' . $blog['last_name']); ?></td>
                                <td><?php echo $blog['post_count']; ?></td>
                                <td><?php echo $blog['follower_count']; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $blog['blog_status'] === 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo $blog['blog_status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($blog['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="edit_blog.php?id=<?php echo $blog['blog_id']; ?>" 
                                           class="btn btn-sm btn-primary" title="Edit">
                                            <i class='bx bx-edit'></i>
                                        </a>
                                        
                                        <?php if ($blog['blog_status'] === 'Active'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="blog_id" value="<?php echo $blog['blog_id']; ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <button type="submit" class="btn btn-sm btn-warning" title="Deactivate">
                                                <i class='bx bx-power-off'></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="blog_id" value="<?php echo $blog['blog_id']; ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="btn btn-sm btn-success" title="Activate">
                                                <i class='bx bx-power-off'></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>

                                        <?php if ($blog['post_count'] == 0): ?>
                                        <form method="POST" class="d-inline" 
                                              onsubmit="return confirm('Are you sure you want to delete this blog?');">
                                            <input type="hidden" name="blog_id" value="<?php echo $blog['blog_id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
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
                                echo !empty($status) ? '&status=' . urlencode($status) : '';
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