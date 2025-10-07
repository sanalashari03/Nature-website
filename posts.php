<?php
session_start();
require_once("config/database.php");

// // Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
//     header("Location: index.php");
//     exit();
// }

$database = new Database();
$db = $database->getConnection();

// Fetch posts with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$blog_id = isset($_GET['blog_id']) ? $_GET['blog_id'] : '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.post_title LIKE :search OR p.post_description LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status)) {
    $where_conditions[] = "p.post_status = :status";
    $params[':status'] = $status;
}

if (!empty($blog_id)) {
    $where_conditions[] = "p.blog_id = :blog_id";
    $params[':blog_id'] = $blog_id;
}

$where_clause = !empty($where_conditions) ? " WHERE " . implode(" AND ", $where_conditions) : "";

try {
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM post p" . $where_clause;
    $stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $total_posts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_posts / $per_page);

    // Get posts
    $query = "SELECT p.*, b.blog_title, 
                     CONCAT(u.first_name, ' ', u.last_name) as author_name,
                     (SELECT COUNT(*) FROM post_comment WHERE post_id = p.post_id) as comment_count
              FROM post p
              LEFT JOIN blog b ON p.blog_id = b.blog_id
              LEFT JOIN user u ON b.user_id = u.user_id" . 
              $where_clause . 
              " ORDER BY p.created_at DESC LIMIT :offset, :per_page";

    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch blogs for filter
    $stmt = $db->query("SELECT blog_id, blog_title FROM blog WHERE blog_status = 'Active' ORDER BY blog_title");
    $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $posts = [];
    $blogs = [];
    $total_pages = 0;
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'activate':
                $query = "UPDATE post SET post_status = 'Active' WHERE post_id = :id";
                break;
            case 'deactivate':
                $query = "UPDATE post SET post_status = 'InActive' WHERE post_id = :id";
                break;
            // ... existing code ...
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Posts - Admin Dashboard</title>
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
        .post-image {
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
            <h5 class="text-white"></h5>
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
                <a class="nav-link active" href="posts.php">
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
            <h2>Posts Management</h2>
            <a href="add_post.php" class="btn btn-primary">
                <i class='bx bx-plus'></i> Add New Post
            </a>
        </div>

        <!-- Search Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search posts..." 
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
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="Active" <?php echo $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="InActive" <?php echo $status === 'InActive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary me-2">Search</button>
                        <?php if (!empty($search) || !empty($status) || !empty($blog_id)): ?>
                            <a href="posts.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Posts Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Post</th>
                                <th>Blog</th>
                                <th>Author</th>
                                <th>Comments</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($posts as $post): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo !empty($post['featured_image']) ? 'uploads/posts/' . $post['featured_image'] : 'https://via.placeholder.com/60'; ?>" 
                                             class="post-image me-2" alt="Post image">
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($post['post_title']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars(substr(strip_tags($post['post_description']), 0, 50)) . '...'; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($post['blog_title']); ?></td>
                                <td><?php echo htmlspecialchars($post['author_name']); ?></td>
                                <td><?php echo $post['comment_count']; ?></td>
                                <td>
                                    <span id="status-badge-post-<?php echo $post['post_id']; ?>" 
                                          class="badge bg-<?php echo $post['post_status'] === 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo $post['post_status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($post['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <!-- Edit disabled -->
                                        <button type="button" 
                                                class="btn btn-sm btn-<?php echo $post['post_status'] === 'Active' ? 'success' : 'danger'; ?>"
                                                data-post-id="<?php echo $post['post_id']; ?>"
                                                data-status="<?php echo $post['post_status']; ?>"
                                                onclick="updateStatus('post', <?php echo $post['post_id']; ?>, '<?php echo $post['post_status']; ?>')"
                                                title="Toggle Status">
                                            <i class='bx bx-power-off'></i> <?php echo $post['post_status']; ?>
                                        </button>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/status-handler.js"></script>
</body>
</html> 