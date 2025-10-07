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
            case 'update_subscriber_status':
                $subscriber_id = (int)$_POST['subscriber_id'];
                $status = $_POST['status'];
                
                $update_sql = "UPDATE subscribers SET subscription_status = ? WHERE subscriber_id = ?";
                $stmt = mysqli_prepare($database_connection, $update_sql);
                mysqli_stmt_bind_param($stmt, "si", $status, $subscriber_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Subscriber status updated successfully!";
                } else {
                    $error_message = "Error updating subscriber status: " . mysqli_error($database_connection);
                }
                break;
                
            case 'delete_subscriber':
                $subscriber_id = (int)$_POST['subscriber_id'];
                
                $delete_sql = "DELETE FROM subscribers WHERE subscriber_id = ?";
                $stmt = mysqli_prepare($database_connection, $delete_sql);
                mysqli_stmt_bind_param($stmt, "i", $subscriber_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Subscriber deleted successfully!";
                } else {
                    $error_message = "Error deleting subscriber: " . mysqli_error($database_connection);
                }
                break;
        }
    }
}

// Fetch subscribers with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total count
$count_query = "SELECT COUNT(*) as total FROM subscribers";
$count_result = mysqli_query($database_connection, $count_query);
$total_subscribers = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_subscribers / $limit);

// Fetch subscribers
$subscribers_query = "SELECT s.*, u.first_name, u.last_name, u.email as user_email 
                     FROM subscribers s 
                     LEFT JOIN user u ON s.user_id = u.user_id 
                     ORDER BY s.created_at DESC 
                     LIMIT $limit OFFSET $offset";
$subscribers_result = mysqli_query($database_connection, $subscribers_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subscribers - Admin Panel</title>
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
        .subscriber-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 1px solid #dee2e6;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .status-badge {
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
                <a class="nav-link" href="manage_footer.php"><i class='bx bxs-footer'></i> Manage Footer</a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage_subscribers.php"><i class='bx bxs-envelope'></i> Subscribers</a>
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
                <h1>Manage Subscribers</h1>
                <div class="text-muted">
                    Total Subscribers: <strong><?php echo $total_subscribers; ?></strong>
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

            <!-- Subscribers List -->
            <div class="row">
                <?php if (mysqli_num_rows($subscribers_result) > 0): ?>
                    <?php while ($subscriber = mysqli_fetch_assoc($subscribers_result)): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="subscriber-card">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($subscriber['subscriber_name']); ?></h6>
                                    <span class="badge <?php echo $subscriber['subscription_status'] == 'Active' ? 'bg-success' : 'bg-secondary'; ?> status-badge">
                                        <?php echo $subscriber['subscription_status']; ?>
                                    </span>
                                </div>
                                
                                <p class="text-muted mb-2">
                                    <i class='bx bxs-envelope'></i> 
                                    <?php echo htmlspecialchars($subscriber['subscriber_email']); ?>
                                </p>
                                <?php if (!empty($subscriber['contact_phone'])): ?>
                                <p class="text-muted mb-2">
                                    <i class='bx bxs-phone'></i> 
                                    <?php echo htmlspecialchars($subscriber['contact_phone']); ?>
                                </p>
                                <?php endif; ?>
                                
                                <?php if ($subscriber['user_id']): ?>
                                    <p class="text-info mb-2">
                                        <i class='bx bxs-user'></i> 
                                        Registered User: <?php echo htmlspecialchars(($subscriber['first_name'] ?? '') . ' ' . ($subscriber['last_name'] ?? '')); ?>
                                    </p>
                                <?php else: ?>
                                    <p class="text-muted mb-2">
                                        <i class='bx bxs-user-x'></i> 
                                        Guest Subscriber
                                    </p>
                                <?php endif; ?>
                                
                                <p class="text-muted small mb-3">
                                    <i class='bx bxs-calendar'></i> 
                                    Subscribed: <?php echo date('M j, Y', strtotime($subscriber['created_at'])); ?>
                                </p>
                                
                                <div class="d-flex gap-2">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="update_subscriber_status">
                                        <input type="hidden" name="subscriber_id" value="<?php echo $subscriber['subscriber_id']; ?>">
                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                            <option value="Active" <?php echo $subscriber['subscription_status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="InActive" <?php echo $subscriber['subscription_status'] == 'InActive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </form>
                                    
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="delete_subscriber">
                                        <input type="hidden" name="subscriber_id" value="<?php echo $subscriber['subscriber_id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" 
                                                onclick="return confirm('Are you sure you want to delete this subscriber?')">
                                            <i class='bx bxs-trash'></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class='bx bxs-envelope-open' style="font-size: 4rem; color: #6c757d;"></i>
                            <h4 class="mt-3 text-muted">No subscribers found</h4>
                            <p class="text-muted">Subscribers will appear here when people subscribe to your newsletter.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Subscribers pagination">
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
