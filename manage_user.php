<?php
session_start();
require_once("database_connection.php");

// Check if user is admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role_id'] != 1) {
    header("Location: index.php");
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'toggle_status':
                $user_id = (int)$_POST['user_id'];
                $new_status = $_POST['new_status'];
                
                $update_sql = "UPDATE user SET is_active = ? WHERE user_id = ?";
                $stmt = mysqli_prepare($database_connection, $update_sql);
                mysqli_stmt_bind_param($stmt, "si", $new_status, $user_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "User status updated successfully!";
                } else {
                    $error_message = "Error updating user status: " . mysqli_error($database_connection);
                }
                break;
            case 'update_approval':
                $user_id = (int)$_POST['user_id'];
                $new_approval = $_POST['new_approval'];
                
                $update_sql = "UPDATE user SET is_approved = ? WHERE user_id = ?";
                $stmt = mysqli_prepare($database_connection, $update_sql);
                mysqli_stmt_bind_param($stmt, "si", $new_approval, $user_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "User approval status updated successfully!";
                } else {
                    $error_message = "Error updating approval status: " . mysqli_error($database_connection);
                }
                break;
        }
    }
}

// Fetch users with pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_sql = '';
if ($search !== '') {
    $escaped = mysqli_real_escape_string($database_connection, $search);
    $like = "'%$escaped%'";
    $where_sql = " WHERE (first_name LIKE $like OR last_name LIKE $like OR email LIKE $like)";
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM user" . $where_sql;
$count_result = mysqli_query($database_connection, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $limit);

// Fetch users
$users_query = "SELECT * FROM user" . $where_sql . " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$users_result = mysqli_query($database_connection, $users_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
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
        }
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .table thead th {
            background-color: #28a745;
            color: white;
            border: none;
            font-weight: 600;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .search-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .badge {
            font-size: 0.75rem;
        }
        .pagination {
            justify-content: center;
        }
        .page-link {
            color: #28a745;
        }
        .page-link:hover {
            color: #1e7e34;
            background-color: #e9ecef;
        }
        .page-item.active .page-link {
            background-color: #28a745;
            border-color: #28a745;
        }
        .btn-rounded {
            border-radius: 25px !important;
        }
        .btn-sm {
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-sm:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .btn-outline-danger:hover {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
        }
        .btn-outline-secondary:hover {
            background-color: #6c757d;
            border-color: #6c757d;
            color: white;
        }
        .table td {
            vertical-align: middle;
            padding: 1rem 0.75rem;
        }
        .badge {
            font-size: 0.8rem;
            font-weight: 500;
        }
        .table th {
            text-align: center;
            vertical-align: middle;
        }
    </style>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <div class="sidebar">
        <div class="px-3">
            <h4 class="text-white mb-4">
                <i class='bx bxs-leaf'></i> Admin Panel
            </h4>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class='bx bxs-dashboard'></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="manage_user.php">
                        <i class='bx bxs-user'></i> Manage Users
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="manage_feedback.php">
                        <i class='bx bxs-message-dots'></i> Manage Feedback
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="manage_footer.php">
                        <i class='bx bxs-cog'></i> Manage Footer
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="manage_subscribers.php">
                        <i class='bx bxs-envelope'></i> Subscribers
                    </a>
                </li>
                <li class="nav-item mt-4">
                    <a class="nav-link text-danger fw-bold" href="logout.php" style="background-color: rgba(220, 53, 69, 0.1); border-radius: 5px; padding: 8px 12px;">
                        <i class='bx bxs-log-out'></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class='bx bxs-user'></i> Manage Users</h2>
            <div class="text-muted">
                Total Users: <span class="badge bg-primary"><?php echo $total_records; ?></span>
            </div>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class='bx bxs-check-circle'></i> <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Search and Filter -->
        <div class="search-container">
            <form method="GET" class="row g-3">
                <div class="col-md-8">
                    <div class="input-group">
                        <span class="input-group-text"><i class='bx bx-search'></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-success me-2 rounded-pill px-4">
                        <i class='bx bx-search'></i> Search
                    </button>
                    <a href="manage_user.php" class="btn btn-outline-secondary rounded-pill px-4">
                        <i class='bx bx-refresh'></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Approval</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($users_result) > 0): ?>
                        <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                            <tr>
                                <td><?php echo $user['user_id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
                                            <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <div class="d-flex justify-content-center">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <input type="hidden" name="new_status" value="<?php echo $user['is_active'] == 'Active' ? 'Inactive' : 'Active'; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $user['is_active'] == 'Active' ? 'btn-success' : 'btn-outline-secondary'; ?> rounded-pill px-3" title="Click to toggle status">
                                                <i class='bx <?php echo $user['is_active'] == 'Active' ? 'bx-check-circle' : 'bx-x-circle'; ?>'></i>
                                                <?php echo $user['is_active']; ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center">
                                        <span class="badge bg-<?php echo $user['is_approved'] == 'Approved' ? 'success' : ($user['is_approved'] == 'Rejected' ? 'danger' : 'warning'); ?> px-3 py-2">
                                            <i class='bx <?php echo $user['is_approved'] == 'Approved' ? 'bx-check' : ($user['is_approved'] == 'Rejected' ? 'bx-x' : 'bx-time'); ?>'></i>
                                            <?php echo $user['is_approved']; ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-3">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update_approval">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <input type="hidden" name="new_approval" value="Approved">
                                            <button type="submit" class="btn btn-success btn-sm rounded-pill px-3" title="Approve User">
                                                <i class='bx bx-check'></i> Approve
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update_approval">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <input type="hidden" name="new_approval" value="Rejected">
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3" title="Reject User">
                                                <i class='bx bx-x'></i> Reject
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class='bx bx-user-x' style="font-size: 48px; color: #ccc;"></i>
                                <p class="text-muted mt-2">No users found.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Users pagination" class="mt-4">
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">
                                <i class='bx bx-chevron-left'></i> Previous
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">
                                Next <i class='bx bx-chevron-right'></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
