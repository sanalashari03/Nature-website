<?php
require_once("config/database.php");

// Removed session_start and session-based user check

$database = new Database();
$db = $database->getConnection();

// Local variables for messages instead of $_SESSION
$success_message = '';
$error_message = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'activate':
                $query = "UPDATE user SET is_active = 'Active' WHERE user_id = :id";
                break;
            case 'deactivate':
                $query = "UPDATE user SET is_active = 'InActive' WHERE user_id = :id";
                break;
            case 'approve':
                $query = "UPDATE user SET is_approved = 'Approved' WHERE user_id = :id";
                break;
            case 'reject':
                $query = "UPDATE user SET is_approved = 'Rejected' WHERE user_id = :id";
                break;
            case 'delete':
                try {
                    $check_stmt = $db->prepare("
                        SELECT 
                            (SELECT COUNT(*) FROM post WHERE user_id = :id) as post_count,
                            (SELECT COUNT(*) FROM post_comment WHERE user_id = :id) as comment_count
                    ");
                    $check_stmt->bindParam(":id", $_POST['user_id']);
                    $check_stmt->execute();
                    $counts = $check_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($counts['post_count'] > 0 || $counts['comment_count'] > 0) {
                        $error_message = "Cannot delete user: They have existing posts or comments";
                    } else {
                        $query = "DELETE FROM user WHERE user_id = :id";
                    }
                } catch(PDOException $e) {
                    $error_message = "Error checking user data: " . $e->getMessage();
                }
                break;
        }

        if (isset($query) && empty($error_message)) {
            try {
                $stmt = $db->prepare($query);
                $stmt->bindParam(":id", $_POST['user_id']);
                $stmt->execute();
                $success_message = "User updated successfully!";
            } catch(PDOException $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }
}

// Search functionality (unchanged)
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$role_id = isset($_GET['role_id']) ? (int)$_GET['role_id'] : 0;

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status)) {
    $where_conditions[] = "u.is_active = :status";
    $params[':status'] = $status;
}

if ($role_id > 0) {
    $where_conditions[] = "u.role_id = :role_id";
    $params[':role_id'] = $role_id;
}

$where_clause = !empty($where_conditions) ? " WHERE " . implode(" AND ", $where_conditions) : "";

// Fetch users with pagination (unchanged)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

try {
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM user u" . $where_clause;
    $stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_users / $per_page);

    // Get users with role information
    $query = "SELECT u.*, r.role_type,
                     (SELECT COUNT(*) FROM blog b WHERE b.user_id = u.user_id) as blog_count
              FROM user u
              LEFT JOIN role r ON u.role_id = r.role_id" . 
              $where_clause . 
              " ORDER BY u.created_at DESC LIMIT :offset, :per_page";

    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch roles for filter
    $stmt = $db->query("SELECT role_id, role_type FROM role ORDER BY role_type");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
    $users = [];
    $roles = [];
    $total_pages = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <!-- head unchanged -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Admin Dashboard</title>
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
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white">Admin</h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class='bx bxs-dashboard'></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="users.php">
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
            <h2>Users Management</h2>
            <a href="add_user.php" class="btn btn-primary">
                <i class='bx bx-plus'></i> Add New User
            </a>
        </div>

        <!-- Search Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search users..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="role_id">
                            <option value="0">All Roles</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['role_id']; ?>"
                                        <?php echo $role_id == $role['role_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role['role_type']); ?>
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
                        <?php if (!empty($search) || !empty($status) || $role_id > 0): ?>
                            <a href="users.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Users Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Active</th>
                        <th>Approved</th>
                        <th>Blogs</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="9" class="text-center">No users found.</td>
                        </tr>
                    <?php else: ?>
                        <?php $serial = $offset + 1; ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $serial++; ?></td>
                                <td>
                                    <img src="<?php echo htmlspecialchars($user['user_image'] ?: 'https://via.placeholder.com/40'); ?>" 
                                         alt="User Image" class="user-image">
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['role_type']); ?></td>
                                <td><?php echo htmlspecialchars($user['is_active']); ?></td>
                                <td><?php echo htmlspecialchars($user['is_approved']); ?></td>
                                <td><?php echo (int)$user['blog_count']; ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <!-- Activate/Deactivate -->
                                        <?php if ($user['is_active'] === 'Active'): ?>
                                            <form method="POST" style="display:inline-block;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                <input type="hidden" name="action" value="deactivate">
                                                <button class="btn btn-warning btn-sm" type="submit" 
                                                    onclick="return confirm('Deactivate this user?');">
                                                    Deactivate
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display:inline-block;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                <input type="hidden" name="action" value="activate">
                                                <button class="btn btn-success btn-sm" type="submit" 
                                                    onclick="return confirm('Activate this user?');">
                                                    Activate
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <!-- Approve/Reject -->
                                        <?php if ($user['is_approved'] === 'Approved'): ?>
                                            <form method="POST" style="display:inline-block;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button class="btn btn-danger btn-sm" type="submit" 
                                                    onclick="return confirm('Reject this user?');">
                                                    Reject
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display:inline-block;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button class="btn btn-primary btn-sm" type="submit" 
                                                    onclick="return confirm('Approve this user?');">
                                                    Approve
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <!-- Delete -->
                                        <form method="POST" style="display:inline-block;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button class="btn btn-danger btn-sm" type="submit" 
                                                onclick="return confirm('Delete this user? This action cannot be undone.');">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&role_id=<?php echo $role_id; ?>">
                                <?php echo $p; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
