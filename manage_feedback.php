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
            case 'delete_feedback':
                $feedback_id = (int)$_POST['feedback_id'];
                
                $delete_sql = "DELETE FROM user_feedback WHERE feedback_id = ?";
                $stmt = mysqli_prepare($database_connection, $delete_sql);
                mysqli_stmt_bind_param($stmt, "i", $feedback_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Feedback deleted successfully!";
                } else {
                    $error_message = "Error deleting feedback: " . mysqli_error($database_connection);
                }
                break;
        }
    }
}

// Fetch feedback with pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_sql = '';
if ($search !== '') {
    $escaped = mysqli_real_escape_string($database_connection, $search);
    $like = "'%$escaped%'";
    $where_sql = " WHERE (f.user_name LIKE $like OR f.user_email LIKE $like OR f.subject LIKE $like OR f.feedback LIKE $like)";
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM user_feedback f" . $where_sql;
$count_result = mysqli_query($database_connection, $count_query);
$total_feedback = $count_result ? (int)mysqli_fetch_assoc($count_result)['total'] : 0;
$total_pages = $limit > 0 ? (int)ceil($total_feedback / $limit) : 0;

// Fetch feedback
$feedback_query = "SELECT f.*, u.first_name, u.last_name, u.email as registered_email 
                  FROM user_feedback f 
                  LEFT JOIN user u ON f.user_id = u.user_id "
                  . $where_sql .
                  " ORDER BY f.created_at DESC 
                  LIMIT $limit OFFSET $offset";
$feedback_result = mysqli_query($database_connection, $feedback_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feedback - Admin Panel</title>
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
        .feedback-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .feedback-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .feedback-meta {
            font-size: 0.9em;
            color: #6c757d;
        }
        .feedback-content {
            line-height: 1.6;
        }
        .subject-badge {
            font-size: 0.8em;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="d-flex flex-column align-items-center mb-4">
            <img src="https://via.placeholder.com/80" class="rounded-circle mb-2" alt="Admin">
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user']['first_name'] ?? 'Admin'); ?></h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php"><i class='bx bxs-dashboard'></i> Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage_feedback.php"><i class='bx bxs-message'></i> Manage Feedback</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage_footer.php"><i class='bx bxs-footer'></i> Manage Footer</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage_subscribers.php"><i class='bx bxs-envelope'></i> Subscribers</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php"><i class='bx bxs-home'></i> View Site</a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="mb-0">Manage Feedback</h1>
                <div class="text-muted">Total: <strong><?php echo $total_feedback; ?></strong></div>
            </div>

            <!-- Search -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-10">
                            <input type="text" class="form-control" name="search" placeholder="Search by name, email, subject or feedback..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Search</button>
                        </div>
                        <?php if ($search !== ''): ?>
                        <div class="col-12">
                            <a href="manage_feedback.php" class="btn btn-secondary">Clear</a>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Feedback Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Subject</th>
                                    <th>Feedback</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($feedback_result && mysqli_num_rows($feedback_result) > 0): ?>
                                    <?php while ($feedback = mysqli_fetch_assoc($feedback_result)): ?>
                                        <tr>
                                            <td>
                                                <?php if (!empty($feedback['user_id'])): ?>
                                                    <div><?php echo htmlspecialchars(trim(($feedback['first_name'] ?? '') . ' ' . ($feedback['last_name'] ?? '')) ?: $feedback['user_name']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($feedback['registered_email'] ?? $feedback['user_email']); ?></small>
                                                    <span class="badge bg-success ms-2">Registered</span>
                                                <?php else: ?>
                                                    <div><?php echo htmlspecialchars($feedback['user_name'] ?: 'Guest'); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($feedback['user_email'] ?: ''); ?></small>
                                                    <span class="badge bg-secondary ms-2">Guest</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($feedback['subject'])): ?>
                                                    <span class="badge bg-primary"><?php echo htmlspecialchars($feedback['subject']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="max-width: 420px;">
                                                <div class="text-truncate" style="max-width: 420px;" title="<?php echo htmlspecialchars($feedback['feedback']); ?>">
                                                    <?php echo htmlspecialchars($feedback['feedback']); ?>
                                                </div>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($feedback['created_at'])); ?></td>
                                            <td>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this feedback?');">
                                                    <input type="hidden" name="action" value="delete_feedback">
                                                    <input type="hidden" name="feedback_id" value="<?php echo $feedback['feedback_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                        <i class='bx bx-trash'></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-5">No feedback found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Feedback pagination" class="mt-3">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search !== '' ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Feedback pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
