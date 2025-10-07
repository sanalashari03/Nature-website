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

// Handle comment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'activate':
                $query = "UPDATE post_comment SET is_active = 'Active' WHERE post_comment_id = :id";
                break;
            case 'deactivate':
                $query = "UPDATE post_comment SET is_active = 'InActive' WHERE post_comment_id = :id";
                break;
            case 'delete':
                $query = "DELETE FROM post_comment WHERE post_comment_id = :id";
                break;
        }

        if (isset($query)) {
            try {
                $stmt = $db->prepare($query);
                $stmt->bindParam(":id", $_POST['comment_id']);
                $stmt->execute();
                $_SESSION['success'] = "Comment updated successfully!";
            } catch(PDOException $e) {
                $_SESSION['error'] = "Error: " . $e->getMessage();
            }
        }
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$search_condition = '';
$params = [];

if (!empty($search)) {
    $search_condition .= " AND (pc.comment LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search OR p.post_title LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status)) {
    $search_condition .= " AND pc.is_active = :status";
    $params[':status'] = $status;
}

// Fetch comments with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$count_query = "SELECT COUNT(*) as total 
                FROM post_comment pc
                LEFT JOIN user u ON pc.user_id = u.user_id
                JOIN post p ON pc.post_id = p.post_id
                WHERE 1=1" . $search_condition;

$comments_query = "SELECT pc.*, 
                         u.first_name, u.last_name, u.email,
                         p.post_title, p.post_id
                  FROM post_comment pc
                  LEFT JOIN user u ON pc.user_id = u.user_id
                  JOIN post p ON pc.post_id = p.post_id
                  WHERE 1=1" . 
                  $search_condition . 
                  " ORDER BY pc.created_at DESC LIMIT :offset, :per_page";

try {
    // Get total count
    $stmt = $db->prepare($count_query);
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
    }
    $stmt->execute();
    $total_comments = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_comments / $per_page);

    // Get comments
    $stmt = $db->prepare($comments_query);
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $comments = [];
    $total_pages = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comment Management - Admin Dashboard</title>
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
        .comment-text {
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <!-- Sidebar (same as dashboard.php) -->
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
                <a class="nav-link active" href="comments.php">
                    <i class='bx bxs-comment'></i> Comments
                </a>
            </li>
            <!-- Other menu items same as dashboard.php -->
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Comment Management</h2>
        </div>

        <!-- Search Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search in comments, users, or posts..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="Active" <?php echo $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="InActive" <?php echo $status === 'InActive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                    <?php if (!empty($search) || !empty($status)): ?>
                        <div class="col-12">
                            <a href="comments.php" class="btn btn-secondary">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Comments Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Post</th>
                                <th>Comment</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($comments as $comment): ?>
                            <tr>
                                <td>
                                    <div><?php echo htmlspecialchars(trim(($comment['first_name'] ?? '') . ' ' . ($comment['last_name'] ?? '')) ?: ($comment['guest_name'] ?? 'Guest')); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($comment['email'] ?? ($comment['guest_email'] ?? '')); ?></small>
                                </td>
                                <td>
                                    <!-- Edit disabled; link to view post instead -->
                                    <a href="view_post.php?id=<?php echo $comment['post_id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($comment['post_title']); ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="comment-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $comment['is_active'] === 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo $comment['is_active']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <?php if ($comment['is_active'] === 'Active'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="comment_id" value="<?php echo $comment['post_comment_id']; ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <button type="submit" class="btn btn-sm btn-warning" title="Deactivate">
                                                <i class='bx bx-power-off'></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="comment_id" value="<?php echo $comment['post_comment_id']; ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="btn btn-sm btn-success" title="Activate">
                                                <i class='bx bx-power-off'></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>

                                        <form method="POST" class="d-inline" 
                                              onsubmit="return confirm('Are you sure you want to delete this comment?');">
                                            <input type="hidden" name="comment_id" value="<?php echo $comment['post_comment_id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                <i class='bx bx-trash'></i>
                                            </button>
                                        </form>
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